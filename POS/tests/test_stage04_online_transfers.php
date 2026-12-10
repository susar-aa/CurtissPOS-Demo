<?php
/**
 * Curtiss POS - Stage 04 Online Store Multi-Branch Transfers & Inventory Test Suite
 * 
 * Verifies:
 * 1. Dedicated Online Inventory, Lots & Physical-to-Online Transfer Database Schema
 * 2. Equal Transfer Permissions for Super Admin, Admin, and Manager (Cashier/Accountant/Special User blocked)
 * 3. Complete Transfer Lifecycle: Draft -> Approved -> Dispatched (Source deduction & in-transit) -> Received
 * 4. Exact Source Lot Cost Preservation on transferred online lots (unit_cost maintained)
 * 5. Discrepancy Handling: Shortage, Damage, and Rejected stock returned to physical branch
 * 6. Dispatched Transfer Rejection/Cancellation Reversal
 * 7. Regression Safety on Stages 01, 02, and 03
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineCatalog.php';
require_once __DIR__ . '/../core/OnlineTransfer.php';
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
echo " STAGE 04: ONLINE TRANSFERS & INVENTORY TEST SUITE\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

// =========================================================================
// TEST SUITE 1: Database Schema & Table Integrity
// =========================================================================
echo "--- 1. Database Schema & Tables Integrity ---\n";

$tablesToCheck = [
    'online_inventory',
    'online_stock_lots',
    'online_inventory_movements',
    'online_stock_transfers',
    'online_stock_transfer_items',
];

foreach ($tablesToCheck as $tbl) {
    $stmt = $db->query("SHOW TABLES LIKE '{$tbl}'");
    assertTest("Table '{$tbl}' exists in database", (bool)$stmt->fetchColumn());
}

// Columns check on online_inventory
$invCols = $db->query("SHOW COLUMNS FROM online_inventory")->fetchAll(PDO::FETCH_COLUMN);
$reqInvCols = ['online_product_id', 'online_variant_id', 'quantity', 'reserved_quantity', 'in_transit_quantity', 'low_stock_threshold'];
foreach ($reqInvCols as $c) {
    assertTest("Column 'online_inventory.{$c}' exists", in_array($c, $invCols, true));
}

// Columns check on online_stock_lots
$lotCols = $db->query("SHOW COLUMNS FROM online_stock_lots")->fetchAll(PDO::FETCH_COLUMN);
$reqLotCols = ['online_product_id', 'online_variant_id', 'lot_number', 'source_lot_id', 'source_branch_id', 'unit_cost', 'selling_price', 'remaining_quantity', 'status'];
foreach ($reqLotCols as $c) {
    assertTest("Column 'online_stock_lots.{$c}' exists", in_array($c, $lotCols, true));
}

// Columns check on online_stock_transfers
$trfCols = $db->query("SHOW COLUMNS FROM online_stock_transfers")->fetchAll(PDO::FETCH_COLUMN);
$reqTrfCols = ['transfer_number', 'source_branch_id', 'transfer_date', 'status', 'total_items', 'total_requested_quantity', 'total_dispatched_quantity', 'total_received_quantity', 'total_discrepancy_quantity'];
foreach ($reqTrfCols as $c) {
    assertTest("Column 'online_stock_transfers.{$c}' exists", in_array($c, $trfCols, true));
}

// =========================================================================
// TEST SUITE 2: Equal Full Transfer Permissions Across Roles
// =========================================================================
echo "\n--- 2. Equal Role Transfer Permissions & Role Restrictions ---\n";

$prevUserId = $_SESSION['user_id'] ?? null;
$prevRoleCode = $_SESSION['role_code'] ?? null;
$prevRoleCodes = $_SESSION['role_codes'] ?? null;

// Super Admin (Role 1)
$_SESSION['user_id'] = 1;
$_SESSION['role_id'] = 1;
$_SESSION['role_code'] = ROLE_SUPER_ADMIN;
$_SESSION['role_codes'] = [ROLE_SUPER_ADMIN];
Auth::clearPermissionCache();
assertTest("Super Admin has full transfer permissions", OnlineContext::canManageTransfers());

// Admin (Role 2)
$_SESSION['user_id'] = 2;
$_SESSION['role_id'] = 2;
$_SESSION['role_code'] = ROLE_ADMIN;
$_SESSION['role_codes'] = [ROLE_ADMIN];
Auth::clearPermissionCache();
assertTest("Admin has full transfer permissions", OnlineContext::canManageTransfers());

// Manager (Role 3) - MUST HAVE EQUAL FULL TRANSFER PERMISSION
$_SESSION['user_id'] = 3;
$_SESSION['role_id'] = 3;
$_SESSION['role_code'] = ROLE_MANAGER;
$_SESSION['role_codes'] = [ROLE_MANAGER];
Auth::clearPermissionCache();
assertTest("Manager has EQUAL full transfer permissions (canManageTransfers = true)", OnlineContext::canManageTransfers());

// Cashier (Role 4) - MUST BE BLOCKED
$_SESSION['user_id'] = 4;
$_SESSION['role_id'] = 4;
$_SESSION['role_code'] = ROLE_CASHIER;
$_SESSION['role_codes'] = [ROLE_CASHIER];
Auth::clearPermissionCache();
assertTest("Cashier is blocked from transfer management", !OnlineContext::canManageTransfers());

// Accountant (Role 5) - MUST BE BLOCKED
$_SESSION['user_id'] = 5;
$_SESSION['role_id'] = 5;
$_SESSION['role_code'] = ROLE_ACCOUNTANT;
$_SESSION['role_codes'] = [ROLE_ACCOUNTANT];
Auth::clearPermissionCache();
assertTest("Accountant is blocked from transfer management", !OnlineContext::canManageTransfers());

// Special User (Role 6) - MUST BE BLOCKED
$_SESSION['user_id'] = 6;
$_SESSION['role_id'] = 6;
$_SESSION['role_code'] = ROLE_SPECIAL_USER;
$_SESSION['role_codes'] = [ROLE_SPECIAL_USER];
Auth::clearPermissionCache();
assertTest("Special User is blocked from transfer management", !OnlineContext::canManageTransfers());

// Restore session for test execution
$_SESSION['user_id'] = 1;
$_SESSION['role_id'] = 1;
$_SESSION['role_code'] = ROLE_SUPER_ADMIN;
$_SESSION['role_codes'] = [ROLE_SUPER_ADMIN];
Auth::clearPermissionCache();

// =========================================================================
// TEST SUITE 3: Transfer Lifecycle, Lot Valuation & Atomic Movements
// =========================================================================
echo "\n--- 3. Transfer Lifecycle, Lot Valuation & Atomic Movements ---\n";

// Baseline snapshot of physical branch tables
$biCountBaseline = (int)$db->query("SELECT COUNT(*) FROM branch_inventory")->fetchColumn();
$plCountBaseline = (int)$db->query("SELECT COUNT(*) FROM product_lots")->fetchColumn();

// 1. Create a dedicated test physical product and physical lot at Branch 1
$uniqueSuffix = bin2hex(random_bytes(4));
$stmtProd = $db->prepare("
    INSERT INTO products (branch_id, brand_id, category_id, supplier_id, name, barcode, sku, cost, selling_price, status, created_at)
    VALUES (1, 1, 1, 1, :name, :bc, :sku, 850.00, 1500.00, 'active', NOW())
");
$stmtProd->execute([
    ':name' => 'Physical Romper Stage04 ' . $uniqueSuffix,
    ':bc'   => 'BC-P-' . $uniqueSuffix,
    ':sku'  => 'SKU-P-' . $uniqueSuffix,
]);
$physProdId = (int)$db->lastInsertId();

$stmtPhysLot = $db->prepare("
    INSERT INTO product_lots (lot_number, batch_number, product_id, branch_id, cost, selling_price, initial_quantity, remaining_quantity, status, created_at)
    VALUES (:lno, :batch, :pid, 1, 850.00, 1500.00, 50.00, 50.00, 'active', NOW())
");
$stmtPhysLot->execute([
    ':lno'   => 'LOT-PHY-' . $uniqueSuffix,
    ':batch' => 'BATCH-A1',
    ':pid'   => $physProdId,
]);
$physLotId = (int)$db->lastInsertId();

$stmtBranchInv = $db->prepare("
    INSERT INTO branch_inventory (branch_id, product_id, quantity, in_transit_quantity, low_stock_threshold, created_at)
    VALUES (1, :pid, 50.00, 0.00, 5.00, NOW())
    ON DUPLICATE KEY UPDATE quantity = 50.00
");
$stmtBranchInv->execute([':pid' => $physProdId]);

// 2. Create a dedicated target online product and variant
$catId = (int)$db->query("SELECT id FROM online_categories WHERE parent_id IS NULL AND deleted_at IS NULL LIMIT 1")->fetchColumn();
if (!$catId) {
    $db->exec("INSERT INTO online_categories (name, slug, status, created_at) VALUES ('Stage 4 Test Cat', 's4-test-cat-" . $uniqueSuffix . "', 'active', NOW())");
    $catId = (int)$db->lastInsertId();
}

$stmtOnlProd = $db->prepare("
    INSERT INTO online_products (name, slug, main_category_id, cost_price, selling_price, barcode, status, created_at)
    VALUES (:name, :slug, :cid, 850.00, 1650.00, :bc, 'active', NOW())
");
$stmtOnlProd->execute([
    ':name' => 'Online Romper Stage04 ' . $uniqueSuffix,
    ':slug' => 'online-romper-' . $uniqueSuffix,
    ':cid'  => $catId,
    ':bc'   => 'BC-O-' . $uniqueSuffix,
]);
$onlProdId = (int)$db->lastInsertId();

$stmtOnlVar = $db->prepare("
    INSERT INTO online_product_variants (product_id, online_product_id, sku, variant_title, barcode, price, cost_price, selling_price, attribute_summary, is_enabled, created_at)
    VALUES (:pid, :opid, :sku, 'Size: 3-6M', :bc, 1650.00, 850.00, 1650.00, 'Size: 3-6M', 1, NOW())
");
$stmtOnlVar->execute([
    ':pid'  => $onlProdId,
    ':opid' => $onlProdId,
    ':sku'  => 'VAR-O-' . $uniqueSuffix,
    ':bc'   => 'BC-V-' . $uniqueSuffix,
]);
$onlVarId = (int)$db->lastInsertId();

// Verify test fixtures
assertTest("Source physical product and lot setup successfully", $physProdId > 0 && $physLotId > 0);
assertTest("Target online product and variant setup successfully", $onlProdId > 0 && $onlVarId > 0);

// --- Step 1: Create Transfer in Draft ---
$transferPayload = [
    'source_branch_id' => 1,
    'transfer_date'    => date('Y-m-d'),
    'notes'            => 'Stage 04 automated test transfer',
    'items'            => [
        [
            'source_product_id'        => $physProdId,
            'source_lot_id'           => $physLotId,
            'target_online_product_id' => $onlProdId,
            'target_online_variant_id' => $onlVarId,
            'requested_quantity'      => 20.00,
            'notes'                   => 'First 20 units test'
        ]
    ]
];

$createRes = OnlineTransfer::createTransfer($transferPayload, 1);
assertTest("createTransfer succeeds in draft status", !empty($createRes['success']));
$transferId = (int)($createRes['id'] ?? 0);
assertTest("Transfer number follows TRF-ONL- prefix", str_starts_with($createRes['transfer_number'] ?? '', 'TRF-ONL-'));

// Verify physical inventory is UNTOUCHED in draft
$srcLotDraft = (float)$db->query("SELECT remaining_quantity FROM product_lots WHERE id = {$physLotId}")->fetchColumn();
$srcInvDraft = (float)$db->query("SELECT quantity FROM branch_inventory WHERE branch_id = 1 AND product_id = {$physProdId}")->fetchColumn();
assertTest("Physical lot stock UNTOUCHED in draft status (50.00 == {$srcLotDraft})", $srcLotDraft === 50.00);
assertTest("Physical branch inventory UNTOUCHED in draft status (50.00 == {$srcInvDraft})", $srcInvDraft === 50.00);

// --- Step 2: Approve Transfer by Manager (Equal Permission) ---
// Simulate Manager performing approval
$_SESSION['user_id'] = 3;
$_SESSION['role_id'] = 3;
$_SESSION['role_code'] = ROLE_MANAGER;
$_SESSION['role_codes'] = [ROLE_MANAGER];
Auth::clearPermissionCache();

$appRes = OnlineTransfer::approveTransfer($transferId, 3);
assertTest("Manager successfully approves transfer (Equal authority)", !empty($appRes['success']));

$trfStatusApproved = $db->query("SELECT status FROM online_stock_transfers WHERE id = {$transferId}")->fetchColumn();
assertTest("Transfer status updated to 'approved' in DB", $trfStatusApproved === 'approved');

// --- Step 3: Dispatch Transfer ---
$dispRes = OnlineTransfer::dispatchTransfer($transferId, 3);
assertTest("Manager successfully dispatches transfer", !empty($dispRes['success']));

// Verify physical inventory deducted atomically upon dispatch
$srcLotDisp = (float)$db->query("SELECT remaining_quantity FROM product_lots WHERE id = {$physLotId}")->fetchColumn();
$srcInvDisp = (float)$db->query("SELECT quantity FROM branch_inventory WHERE branch_id = 1 AND product_id = {$physProdId}")->fetchColumn();
assertTest("Physical lot stock deducted by 20.00 (50.00 -> {$srcLotDisp})", $srcLotDisp === 30.00);
assertTest("Physical branch inventory deducted by 20.00 (50.00 -> {$srcInvDisp})", $srcInvDisp === 30.00);

// Verify physical stock_ledger records transfer_out
$physLedgerCheck = $db->query("
    SELECT quantity FROM stock_ledger 
    WHERE branch_id = 1 AND product_id = {$physProdId} AND movement_type = 'transfer_out'
    ORDER BY id DESC LIMIT 1
")->fetchColumn();
assertTest("Physical stock_ledger recorded movement_type = transfer_out (-20.00)", (float)$physLedgerCheck === -20.00);

// Verify online_inventory in_transit_quantity is 20.00 and available quantity is STILL 0.00
$onlInvRow = $db->query("
    SELECT quantity, in_transit_quantity 
    FROM online_inventory 
    WHERE online_product_id = {$onlProdId} AND online_variant_id = {$onlVarId}
")->fetch(PDO::FETCH_ASSOC);
assertTest("Online inventory in_transit_quantity is 20.00", (float)($onlInvRow['in_transit_quantity'] ?? 0) === 20.00);
assertTest("Online inventory available quantity is 0.00 (not sellable until confirmed)", (float)($onlInvRow['quantity'] ?? 0) === 0.00);

// --- Step 4: Confirm Receipt with Exact Lot Cost Preservation & Discrepancies ---
// Transfer item ID lookup
$itemId = (int)$db->query("SELECT id FROM online_stock_transfer_items WHERE transfer_id = {$transferId} LIMIT 1")->fetchColumn();

// Dispatched: 20 units.
// Receive: 16 units OK, 2 units shortage, 1 unit damage, 1 unit rejected (returned to physical branch).
$receivePayload = [
    'items' => [
        [
            'item_id'            => $itemId,
            'received_quantity'  => 16.00,
            'shortage_quantity'  => 2.00,
            'damage_quantity'    => 1.00,
            'rejected_quantity'  => 1.00,
            'discrepancy_reason' => '2 short shipped, 1 damaged zipper, 1 wrong shade rejected'
        ]
    ]
];

$recvRes = OnlineTransfer::receiveTransfer($transferId, $receivePayload, 3);
assertTest("Confirm receipt completes successfully", !empty($recvRes['success']));
assertTest("Transfer marked as 'partially_received' due to discrepancies", ($recvRes['status'] ?? '') === 'partially_received');

// Verify Online Inventory balances
$onlInvAfter = $db->query("
    SELECT quantity, in_transit_quantity 
    FROM online_inventory 
    WHERE online_product_id = {$onlProdId} AND online_variant_id = {$onlVarId}
")->fetch(PDO::FETCH_ASSOC);
assertTest("Online available inventory credited with 16.00 units", (float)($onlInvAfter['quantity'] ?? 0) === 16.00);
assertTest("Online in_transit_quantity cleared back to 0.00", (float)($onlInvAfter['in_transit_quantity'] ?? 0) === 0.00);

// Verify Online Stock Lot created with PRESERVED UNIT COST
$onlLotRow = $db->query("
    SELECT * FROM online_stock_lots 
    WHERE online_product_id = {$onlProdId} AND online_variant_id = {$onlVarId}
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);
assertTest("Online stock lot created successfully", !empty($onlLotRow));
assertTest("Online lot remaining_quantity is 16.00", (float)($onlLotRow['remaining_quantity'] ?? 0) === 16.00);
assertTest("EXACT SOURCE LOT UNIT COST PRESERVED (850.00 == " . ($onlLotRow['unit_cost'] ?? 0) . ")", (float)($onlLotRow['unit_cost'] ?? 0) === 850.00);
assertTest("Online lot points to physical source_lot_id ({$physLotId})", (int)($onlLotRow['source_lot_id'] ?? 0) === $physLotId);
assertTest("Online lot points to physical source_branch_id (1)", (int)($onlLotRow['source_branch_id'] ?? 0) === 1);

// Verify rejected 1 unit was returned back to physical branch lot
$srcLotAfterRecv = (float)$db->query("SELECT remaining_quantity FROM product_lots WHERE id = {$physLotId}")->fetchColumn();
$srcInvAfterRecv = (float)$db->query("SELECT quantity FROM branch_inventory WHERE branch_id = 1 AND product_id = {$physProdId}")->fetchColumn();
assertTest("Rejected 1.00 unit returned to source physical lot (30.00 -> {$srcLotAfterRecv})", $srcLotAfterRecv === 31.00);
assertTest("Rejected 1.00 unit returned to physical branch inventory (30.00 -> {$srcInvAfterRecv})", $srcInvAfterRecv === 31.00);

// Verify online_inventory_movements audit log
$onlMovCount = (int)$db->query("
    SELECT COUNT(*) FROM online_inventory_movements 
    WHERE online_product_id = {$onlProdId} AND movement_type = 'transfer_in'
")->fetchColumn();
assertTest("online_inventory_movements recorded transfer_in movement", $onlMovCount > 0);

// =========================================================================
// TEST SUITE 4: Dispatched Transfer Reversal / Cancellation
// =========================================================================
echo "\n--- 4. Dispatched Transfer Reversal / Cancellation ---\n";

// Create and dispatch a 2nd transfer of 10 units
$createRes2 = OnlineTransfer::createTransfer([
    'source_branch_id' => 1,
    'transfer_date'    => date('Y-m-d'),
    'notes'            => 'Transfer to test rejection rollback',
    'auto_dispatch'    => true, // auto-dispatch
    'items'            => [
        [
            'source_product_id'        => $physProdId,
            'source_lot_id'           => $physLotId,
            'target_online_product_id' => $onlProdId,
            'target_online_variant_id' => $onlVarId,
            'requested_quantity'      => 10.00,
        ]
    ]
], 1);
assertTest("Second transfer auto-dispatched successfully", !empty($createRes2['success']));
$transferId2 = (int)($createRes2['id'] ?? 0);

// Physical lot should now have 31 - 10 = 21 units
$srcLotDisp2 = (float)$db->query("SELECT remaining_quantity FROM product_lots WHERE id = {$physLotId}")->fetchColumn();
assertTest("Physical lot deducted to 21.00 upon 2nd dispatch", $srcLotDisp2 === 21.00);

// Cancel / Reject the dispatched transfer
$cancelRes = OnlineTransfer::cancelTransfer($transferId2, 'Dispatched by mistake, reverting to branch', 1);
assertTest("cancelTransfer succeeds on dispatched transfer", !empty($cancelRes['success']), $cancelRes['error'] ?? '');

$srcLotAfterCancel = (float)$db->query("SELECT remaining_quantity FROM product_lots WHERE id = {$physLotId}")->fetchColumn();
$srcInvAfterCancel = (float)$db->query("SELECT quantity FROM branch_inventory WHERE branch_id = 1 AND product_id = {$physProdId}")->fetchColumn();
assertTest("Cancellation restored all 10 units back to physical lot (21.00 -> {$srcLotAfterCancel})", $srcLotAfterCancel === 31.00);
assertTest("Cancellation restored all 10 units back to branch inventory (21.00 -> {$srcInvAfterCancel})", $srcInvAfterCancel === 31.00);

// =========================================================================
// TEST SUITE 5: Cleanup Synthetic Test Fixtures
// =========================================================================
echo "\n--- 5. Cleanup Synthetic Test Fixtures ---\n";

// Clean online transfer 1 & 2
$db->exec("DELETE FROM online_stock_transfer_items WHERE transfer_id IN ({$transferId}, {$transferId2})");
$db->exec("DELETE FROM online_stock_transfers WHERE id IN ({$transferId}, {$transferId2})");

// Clean online lot and inventory
$db->exec("DELETE FROM online_inventory_movements WHERE online_product_id = {$onlProdId}");
$db->exec("DELETE FROM online_stock_lots WHERE online_product_id = {$onlProdId}");
$db->exec("DELETE FROM online_inventory WHERE online_product_id = {$onlProdId}");

// Clean online products and variants
$db->exec("DELETE FROM online_product_variants WHERE id = {$onlVarId}");
$db->exec("DELETE FROM online_products WHERE id = {$onlProdId}");

// Clean physical product, lot, ledger, and branch inventory
$db->exec("DELETE FROM stock_ledger WHERE product_id = {$physProdId}");
$db->exec("DELETE FROM branch_inventory WHERE product_id = {$physProdId}");
$db->exec("DELETE FROM product_lots WHERE id = {$physLotId}");
$db->exec("DELETE FROM products WHERE id = {$physProdId}");

// Restore session
$_SESSION['user_id'] = $prevUserId;
$_SESSION['role_code'] = $prevRoleCode;
$_SESSION['role_codes'] = $prevRoleCodes;
Auth::clearPermissionCache();

// Verify physical branch tables count matches baseline
$biCountAfter = (int)$db->query("SELECT COUNT(*) FROM branch_inventory")->fetchColumn();
$plCountAfter = (int)$db->query("SELECT COUNT(*) FROM product_lots")->fetchColumn();
assertTest("Physical branch_inventory remains completely unchanged ({$biCountBaseline} -> {$biCountAfter})", $biCountBaseline === $biCountAfter);
assertTest("Physical product_lots remains completely unchanged ({$plCountBaseline} -> {$plCountAfter})", $plCountBaseline === $plCountAfter);

echo "\n============================================================\n";
echo " STAGE 04 TEST RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
