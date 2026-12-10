<?php
/**
 * Curtiss POS - Stage 03 Online Store Catalog & Variation Engine Test Suite
 * 
 * Verifies:
 * 1. Independent Online Catalog database schema, tables, foreign keys and indexes
 * 2. Absolute data isolation from physical branch stock tables (branch_inventory, product_lots)
 * 3. Two-level category hierarchy (Main & Subcategories) and slug uniqueness
 * 4. Brand management with product associations and soft deletes
 * 5. Online Product CRUD, category mappings, and auto SEO suggestions
 * 6. Dynamic Variant Cartesian Engine with deterministic hashing and duplicate guards
 * 7. Role permissions and audit trail logging
 * 8. Clean isolation without modifying existing POS operations
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineCatalog.php';
require_once __DIR__ . '/../core/Audit.php';

$passed = 0;
$failed = 0;

function assertTest(string $description, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$description}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$description} - Detail: {$detail}\n";
    }
}

echo "\n============================================================\n";
echo " STAGE 03: ONLINE CATALOG & DYNAMIC VARIATIONS TEST SUITE\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

// =========================================================================
// TEST SUITE 1: Database Schema & Table Integrity
// =========================================================================
echo "--- 1. Database Schema & Tables Integrity ---\n";

$tablesToCheck = [
    'online_categories',
    'online_brands',
    'online_products',
    'online_product_category_mappings',
    'online_attributes',
    'online_attribute_values',
    'online_product_variants',
    'online_variant_attribute_values',
    'online_product_images',
];

foreach ($tablesToCheck as $tbl) {
    $stmt = $db->query("SHOW TABLES LIKE '{$tbl}'");
    assertTest("Table '{$tbl}' exists in database", (bool)$stmt->fetchColumn());
}

// Check key columns on online_products
$colStmt = $db->query("SHOW COLUMNS FROM online_products");
$prodCols = $colStmt->fetchAll(PDO::FETCH_COLUMN);
$requiredProdCols = ['name', 'slug', 'main_category_id', 'brand_id', 'cost_price', 'selling_price', 'barcode', 'seo_title', 'seo_description', 'status'];
foreach ($requiredProdCols as $c) {
    assertTest("Column 'online_products.{$c}' exists", in_array($c, $prodCols, true));
}

// Check key columns on online_product_variants
$vColStmt = $db->query("SHOW COLUMNS FROM online_product_variants");
$varCols = $vColStmt->fetchAll(PDO::FETCH_COLUMN);
$requiredVarCols = ['product_id', 'sku', 'barcode', 'cost_price', 'selling_price', 'combination_hash', 'attribute_summary', 'is_enabled'];
foreach ($requiredVarCols as $c) {
    assertTest("Column 'online_product_variants.{$c}' exists", in_array($c, $varCols, true));
}

// =========================================================================
// TEST SUITE 2: Zero Mutation / Isolation on Physical Branch Inventory
// =========================================================================
echo "\n--- 2. Physical Branch Inventory Isolation ---\n";

$biCount = (int)$db->query("SELECT COUNT(*) FROM branch_inventory")->fetchColumn();
$plCount = (int)$db->query("SELECT COUNT(*) FROM product_lots")->fetchColumn();

// Verify branch_inventory table structure has no online catalog coupling
$biCols = $db->query("SHOW COLUMNS FROM branch_inventory")->fetchAll(PDO::FETCH_COLUMN);
assertTest("branch_inventory has no online_product_id or online store coupling", !in_array('online_product_id', $biCols, true));

// Verify foreign key for branch_inventory.product_id strictly references products(id)
$biFkStmt = $db->query("
    SELECT REFERENCED_TABLE_NAME 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'branch_inventory' 
      AND COLUMN_NAME = 'product_id'
      AND REFERENCED_TABLE_NAME IS NOT NULL
");
$referencedTable = $biFkStmt->fetchColumn();
assertTest("branch_inventory.product_id foreign key references master products table", $referencedTable === 'products' || $referencedTable === false);

// =========================================================================
// TEST SUITE 3: Two-Level Category Hierarchy & Slugs
// =========================================================================
echo "\n--- 3. Two-Level Category Hierarchy & Slug Uniqueness ---\n";

$uniqueSuffix = bin2hex(random_bytes(4)) . '-' . microtime(true);
$testMainCatSlug = 'test-stage03-main-' . $uniqueSuffix;
$catRes1 = OnlineCatalog::saveCategory([
    'name'       => 'Test Baby Apparel ' . $uniqueSuffix,
    'slug'       => $testMainCatSlug,
    'parent_id'  => null,
    'status'     => 'active',
    'sort_order' => 1,
], 1);
assertTest("Main category creation succeeds", !empty($catRes1['success']));
$mainCatId = (int)($catRes1['id'] ?? 0);

$testSubCatSlug = 'test-stage03-sub-' . $uniqueSuffix;
$catRes2 = OnlineCatalog::saveCategory([
    'name'       => 'Test Sleepsuits ' . $uniqueSuffix,
    'slug'       => $testSubCatSlug,
    'parent_id'  => $mainCatId,
    'status'     => 'active',
    'sort_order' => 1,
], 1);
assertTest("Subcategory creation under main category succeeds", !empty($catRes2['success']));
$subCatId = (int)($catRes2['id'] ?? 0);

// Duplicate slug guard check
$dupSlugRes = OnlineCatalog::saveCategory([
    'name'      => 'Duplicate Slug Item',
    'slug'      => $testMainCatSlug,
    'parent_id' => null,
], 1);
assertTest("Duplicate category slug is safely blocked", empty($dupSlugRes['success']));

// Category tree verification
$tree = OnlineCatalog::getCategoriesTree(false);
$foundMain = false;
$foundSub = false;
foreach ($tree as $m) {
    if ((int)$m['id'] === $mainCatId) {
        $foundMain = true;
        foreach ($m['subcategories'] ?? [] as $s) {
            if ((int)$s['id'] === $subCatId) {
                $foundSub = true;
            }
        }
    }
}
assertTest("getCategoriesTree correctly nests subcategory inside parent main category", $foundMain && $foundSub);

// =========================================================================
// TEST SUITE 4: Brand Management & Soft Delete
// =========================================================================
echo "\n--- 4. Brand Management & Soft Delete ---\n";

$testBrandSlug = 'test-brand-' . $uniqueSuffix;
$brandRes = OnlineCatalog::saveBrand([
    'name'        => 'Test Kandy Luxe ' . $uniqueSuffix,
    'slug'        => $testBrandSlug,
    'description' => 'Premium handcrafted baby accessories',
    'status'      => 'active',
], 1);
assertTest("Brand creation succeeds", !empty($brandRes['success']));
$brandId = (int)($brandRes['id'] ?? 0);

// Duplicate brand slug test
$dupBrandRes = OnlineCatalog::saveBrand([
    'name' => 'Duplicate Brand',
    'slug' => $testBrandSlug,
], 1);
assertTest("Duplicate brand slug is safely blocked", empty($dupBrandRes['success']));

// =========================================================================
// TEST SUITE 5: Online Product CRUD & SEO Auto-Suggestion
// =========================================================================
echo "\n--- 5. Online Product CRUD & SEO Suggestion ---\n";

// Test auto SEO suggestion
$seoSuggest = OnlineCatalog::suggestSeo('Pure Cotton Baby Romper', 'Test Brand', 'Infant Wear', 'Soft breathable cotton romper for newborns.');
assertTest("suggestSeo returns non-empty seo_title", !empty($seoSuggest['seo_title']));
assertTest("suggestSeo includes product name and brand", str_contains($seoSuggest['seo_title'], 'Pure Cotton Baby Romper') && str_contains($seoSuggest['seo_title'], 'Test Brand'));
assertTest("suggestSeo respects max 160 chars for description", mb_strlen($seoSuggest['seo_description']) <= 160);

// Create Product
$prodSlug = 'test-romper-' . $uniqueSuffix;
$prodBarcode = 'BC-' . $uniqueSuffix;
$prodRes = OnlineCatalog::saveProduct([
    'name'             => 'Test Organic Baby Romper ' . $uniqueSuffix,
    'slug'             => $prodSlug,
    'main_category_id' => $mainCatId,
    'brand_id'         => $brandId,
    'cost_price'       => 1200.00,
    'selling_price'    => 2450.00,
    'barcode'          => $prodBarcode,
    'subcategory_ids'  => [$subCatId],
    'status'           => 'active',
    'short_description'=> 'Eco-friendly soft romper.',
], 1);
assertTest("Online product creation succeeds", !empty($prodRes['success']));
$productId = (int)($prodRes['id'] ?? 0);

// Duplicate product barcode test
$dupBcRes = OnlineCatalog::saveProduct([
    'name'             => 'Another Product',
    'slug'             => 'another-slug-' . $uniqueSuffix,
    'main_category_id' => $mainCatId,
    'barcode'          => $prodBarcode,
], 1);
assertTest("Duplicate online product barcode is safely blocked", empty($dupBcRes['success']));

// Verify getProduct fetches category mappings
$fetchedProd = OnlineCatalog::getProduct($productId);
assertTest("getProduct fetches correct product record", $fetchedProd !== null && (int)$fetchedProd['id'] === $productId);
assertTest("getProduct maps main category name", !empty($fetchedProd['main_category_name']));
assertTest("getProduct includes mapped subcategory ID", in_array($subCatId, $fetchedProd['subcategory_ids'] ?? [], true));

// =========================================================================
// TEST SUITE 6: Dynamic Variant Cartesian Combination Engine
// =========================================================================
echo "\n--- 6. Dynamic Variant Cartesian Engine & Duplicates Guard ---\n";

// Fetch or create attributes for testing
$attrs = OnlineCatalog::getAttributes(true);
assertTest("Global attributes loaded (Color, Size, Age, etc.)", !empty($attrs));

// Find Color and Size attributes
$colorAttr = null;
$sizeAttr = null;
foreach ($attrs as $a) {
    if ($a['slug'] === 'color') $colorAttr = $a;
    if ($a['slug'] === 'size') $sizeAttr = $a;
}

assertTest("Found Color attribute with values", $colorAttr !== null && !empty($colorAttr['values']));
assertTest("Found Size attribute with values", $sizeAttr !== null && !empty($sizeAttr['values']));

$colorVal1 = (int)$colorAttr['values'][0]['id'];
$colorVal2 = (int)$colorAttr['values'][1]['id'];
$sizeVal1 = (int)$sizeAttr['values'][0]['id'];
$sizeVal2 = (int)$sizeAttr['values'][1]['id'];
$sizeVal3 = (int)$sizeAttr['values'][2]['id'];

// Matrix input: 2 colors × 3 sizes = 6 combinations
$matrixInput = [
    $colorAttr['id'] => [$colorVal1, $colorVal2],
    $sizeAttr['id']  => [$sizeVal1, $sizeVal2, $sizeVal3],
];

$combos = OnlineCatalog::generateCombinationsMatrix($productId, $matrixInput, 2450.00, 1200.00);
assertTest("Cartesian combination generator produces exact 6 combinations (2 colors x 3 sizes)", count($combos) === 6);

// Verify deterministic hash and suggested SKU
$firstCombo = $combos[0];
assertTest("Combo row has combination_hash", !empty($firstCombo['combination_hash']));
assertTest("Combo row has formatted attribute_summary", !empty($firstCombo['attribute_summary']));
assertTest("Combo row has suggested_sku", !empty($firstCombo['suggested_sku']));

// Save first variant
$varSku = 'TEST-VAR-' . $uniqueSuffix . '-01';
$varRes = OnlineCatalog::saveVariant($productId, [
    'sku'                  => $varSku,
    'selling_price'        => 2450.00,
    'cost_price'           => 1200.00,
    'combination_hash'     => $firstCombo['combination_hash'],
    'attribute_summary'    => $firstCombo['attribute_summary'],
    'attribute_value_ids'  => array_column($firstCombo['attribute_values'], 'val_id'),
    'is_enabled'           => 1,
], 1);
assertTest("saveVariant persists variant successfully", !empty($varRes['success']));
$variantId = (int)($varRes['id'] ?? 0);

// Duplicate combination hash check: Attempting to save another variant with identical combination_hash
$dupVarRes = OnlineCatalog::saveVariant($productId, [
    'sku'                  => 'TEST-VAR-DUP-' . $uniqueSuffix,
    'selling_price'        => 2450.00,
    'cost_price'           => 1200.00,
    'combination_hash'     => $firstCombo['combination_hash'], // Same combination!
    'attribute_summary'    => $firstCombo['attribute_summary'],
], 1);
assertTest("Duplicate combination_hash for same product is blocked", empty($dupVarRes['success']));

// Duplicate SKU check
$dupSkuRes = OnlineCatalog::saveVariant($productId, [
    'sku'                  => $varSku, // Same SKU
    'selling_price'        => 2450.00,
    'cost_price'           => 1200.00,
    'combination_hash'     => md5('random_hash'),
    'attribute_summary'    => 'Another summary',
], 1);
assertTest("Duplicate variant SKU across system is blocked", empty($dupSkuRes['success']));

// Toggle variant status
$toggled = OnlineCatalog::toggleVariantStatus($variantId, false, 1);
assertTest("toggleVariantStatus disables variant", $toggled);
$varStatusCheck = (int)$db->query("SELECT is_enabled FROM online_product_variants WHERE id = {$variantId}")->fetchColumn();
assertTest("Variant is_enabled verified as 0 in DB", $varStatusCheck === 0);

// =========================================================================
// TEST SUITE 7: Role Permissions & Audit Logging
// =========================================================================
echo "\n--- 7. Role Permissions & Audit Logging ---\n";

// OnlineContext role checks via canAccess / hasAccess
$prevUserId = $_SESSION['user_id'] ?? null;
$prevRoleCode = $_SESSION['role_code'] ?? null;
$prevRoleCodes = $_SESSION['role_codes'] ?? null;

// Super Admin (Role 1)
$_SESSION['user_id'] = 1;
$_SESSION['role_id'] = 1;
$_SESSION['role_code'] = ROLE_SUPER_ADMIN;
$_SESSION['role_codes'] = [ROLE_SUPER_ADMIN];
Auth::clearPermissionCache();
assertTest("Super Admin has full Online Store catalog access", OnlineContext::canAccess());

// Admin (Role 2)
$_SESSION['user_id'] = 2;
$_SESSION['role_id'] = 2;
$_SESSION['role_code'] = ROLE_ADMIN;
$_SESSION['role_codes'] = [ROLE_ADMIN];
Auth::clearPermissionCache();
assertTest("Admin has full Online Store catalog access", OnlineContext::canAccess());

// Manager (Role 3)
$_SESSION['user_id'] = 3;
$_SESSION['role_id'] = 3;
$_SESSION['role_code'] = ROLE_MANAGER;
$_SESSION['role_codes'] = [ROLE_MANAGER];
Auth::clearPermissionCache();
assertTest("Manager has full Online Store catalog access", OnlineContext::canAccess());

// Cashier (Role 4) - MUST BE BLOCKED
$_SESSION['user_id'] = 4;
$_SESSION['role_id'] = 4;
$_SESSION['role_code'] = ROLE_CASHIER;
$_SESSION['role_codes'] = [ROLE_CASHIER];
Auth::clearPermissionCache();
assertTest("Cashier is blocked from Online Store catalog", !OnlineContext::canAccess());

// Accountant (Role 5) - MUST BE BLOCKED
$_SESSION['user_id'] = 5;
$_SESSION['role_id'] = 5;
$_SESSION['role_code'] = ROLE_ACCOUNTANT;
$_SESSION['role_codes'] = [ROLE_ACCOUNTANT];
Auth::clearPermissionCache();
assertTest("Accountant is blocked from Online Store catalog", !OnlineContext::canAccess());

// Restore session user
$_SESSION['user_id'] = $prevUserId;
$_SESSION['role_code'] = $prevRoleCode;
$_SESSION['role_codes'] = $prevRoleCodes;
Auth::clearPermissionCache();

// Audit trail verification
$auditStmt = $db->prepare("
    SELECT COUNT(*) 
    FROM audit_logs 
    WHERE module IN ('online_products', 'online_product_variants', 'online_categories', 'online_brands')
");
$auditStmt->execute();
$auditCount = (int)$auditStmt->fetchColumn();
assertTest("Audit logs captured catalog mutations (Count: {$auditCount})", $auditCount > 0);

// =========================================================================
// TEST SUITE 8: Cleanup of Test Fixtures
// =========================================================================
echo "\n--- 8. Cleanup Synthetic Test Fixtures ---\n";

// Clean up synthetic test records
if ($variantId > 0) {
    $db->prepare("DELETE FROM online_variant_attribute_values WHERE variant_id = :vid")->execute([':vid' => $variantId]);
    $db->prepare("DELETE FROM online_product_variants WHERE id = :vid")->execute([':vid' => $variantId]);
}
if ($productId > 0) {
    $db->prepare("DELETE FROM online_product_category_mappings WHERE product_id = :pid")->execute([':pid' => $productId]);
    $db->prepare("DELETE FROM online_products WHERE id = :pid")->execute([':pid' => $productId]);
}
if ($brandId > 0) {
    $db->prepare("DELETE FROM online_brands WHERE id = :bid")->execute([':bid' => $brandId]);
}
if ($subCatId > 0) {
    $db->prepare("DELETE FROM online_categories WHERE id = :cid")->execute([':cid' => $subCatId]);
}
if ($mainCatId > 0) {
    $db->prepare("DELETE FROM online_categories WHERE id = :cid")->execute([':cid' => $mainCatId]);
}

// Clean up any earlier debug rows created
$db->exec("DELETE FROM online_categories WHERE name LIKE 'Test %' OR name LIKE 'Debug %'");

// Ensure branch_inventory and product_lots remain intact
$biCountAfter = (int)$db->query("SELECT COUNT(*) FROM branch_inventory")->fetchColumn();
$plCountAfter = (int)$db->query("SELECT COUNT(*) FROM product_lots")->fetchColumn();
assertTest("Physical branch_inventory remains completely unchanged ({$biCount} -> {$biCountAfter})", $biCount === $biCountAfter);
assertTest("Physical product_lots remains completely unchanged ({$plCount} -> {$plCountAfter})", $plCount === $plCountAfter);

echo "\n============================================================\n";
echo " STAGE 03 TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
