<?php
/**
 * Curtiss POS - Branch Inventory Controller (Stage 3 & 17 Special User Support)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Inventory.php';
require_once __DIR__ . '/core/Brand.php';
require_once __DIR__ . '/core/Category.php';
require_once __DIR__ . '/core/Product.php';
require_once __DIR__ . '/core/MaskingHelper.php';

Auth::requireAuth();

if (!Auth::hasPermission('inventory.view') && !Auth::hasPermission('products.view')) {
    View::renderBlank('errors/403');
    exit();
}

$user = Auth::user();
$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);

$successMsg = null;
$errorMsg = null;

if (isset($_GET['created'])) {
    if (isset($_GET['no_print_zero'])) {
        $successMsg = 'Product created successfully. Barcode printing was skipped because opening stock is zero.';
    } elseif (isset($_GET['print_barcode_id'])) {
        $successMsg = 'Product created successfully. Preparing barcode label printing...';
    } else {
        $successMsg = 'Product created successfully.';
    }
} elseif (isset($_GET['updated'])) {
    $successMsg = 'Product updated successfully.';
} elseif (isset($_GET['toggled'])) {
    $successMsg = 'Product status updated successfully.';
} elseif (isset($_GET['deleted'])) {
    $successMsg = 'Product moved to trash bin successfully.';
} elseif (isset($_GET['restored'])) {
    $successMsg = 'Product restored from trash bin successfully.';
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // Action 1: Add Opening Stock Lot
    if ($action === 'add_lot') {
        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? null)) {
            $errorMsg = 'Invalid or expired session security token. Please refresh and try again.';
        } elseif (!Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER) || Auth::isSpecialUser()) {
            $errorMsg = 'Unauthorized action. Special User is strictly view-only.';
        } else {
            $productId = (int)($_POST['product_id'] ?? 0);
            $cost = (float)($_POST['cost'] ?? 0);
            $sellingPrice = (float)($_POST['selling_price'] ?? 0);
            $quantity = (float)($_POST['quantity'] ?? 0);
            $lotNumber = trim($_POST['lot_number'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            $res = Inventory::addStockLot(
                $activeBranchId,
                $productId,
                $cost,
                $sellingPrice,
                $quantity,
                $lotNumber ?: null,
                'INIT-STOCK-BR' . $activeBranchId,
                $notes ?: 'Manual opening stock lot addition'
            );

            if ($res['success']) {
                $successMsg = $res['message'];

                // Chart of Accounts Double-Entry Journal Posting for Manual Opening Stock Lot
                $totalVal = $quantity * $cost;
                if ($quantity > 0 && $totalVal > 0) {
                    try {
                        require_once __DIR__ . '/core/Accounting.php';
                        $invAccId = Accounting::getAccountIdByCode(Accounting::CODE_INVENTORY_ASSET); // 1200
                        $equityAccId = Accounting::getAccountIdByCode(Accounting::CODE_EQUITY); // 3010

                        $prod = Database::fetchOne("SELECT name, sku FROM products WHERE id = :id", [':id' => $productId]);
                        $prodName = $prod['name'] ?? "Product #$productId";
                        $prodSku = $prod['sku'] ?? 'N/A';

                        $jeHeader = [
                            'branch_id'   => $activeBranchId,
                            'entry_date'  => date('Y-m-d'),
                            'source_type' => 'opening_balance',
                            'source_id'   => (int)$res['lot_id'],
                            'description' => "Opening Stock for {$prodName} ({$prodSku}) - Qty: {$quantity} @ LKR " . number_format($cost, 2),
                            'created_by'  => (int)($_SESSION['user_id'] ?? 1)
                        ];

                        $jeLines = [
                            [
                                'account_id' => $invAccId,
                                'debit'      => $totalVal,
                                'credit'     => 0.00,
                                'memo'       => "Opening Stock asset addition for {$prodName}"
                            ],
                            [
                                'account_id' => $equityAccId,
                                'debit'      => 0.00,
                                'credit'     => $totalVal,
                                'memo'       => "Opening Stock equity offset for {$prodName}"
                            ]
                        ];

                        Accounting::postJournalEntry($jeHeader, $jeLines);
                    } catch (Throwable $jeEx) {
                        Logger::error("Failed to post opening stock journal entry for lot #" . ($res['lot_id'] ?? 0) . ": " . $jeEx->getMessage(), $jeEx);
                    }
                }
            } else {
                $errorMsg = $res['message'];
            }
        }
    }

    // Action 2: Toggle Product Status (Active <-> Inactive)
    elseif ($action === 'toggle') {
        if (!Auth::hasPermission('products.status') && !Auth::hasPermission('products.edit') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
            $errorMsg = 'Permission denied: You do not have permission to change product status.';
        } elseif (Auth::isSpecialUser()) {
            $errorMsg = 'Unauthorized action. Special User is strictly view-only.';
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $res = Product::toggleStatus($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        }
    }

    // Action 3: Soft-Delete Product to Trash Bin
    elseif ($action === 'delete') {
        if (!Auth::hasPermission('products.delete') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
            $errorMsg = 'Permission denied: You do not have permission to delete products.';
        } elseif (Auth::isSpecialUser()) {
            $errorMsg = 'Unauthorized action. Special User is strictly view-only.';
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $res = Product::delete($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        }
    }

    // Action 4: Restore Product from Trash Bin
    elseif ($action === 'restore') {
        if (!Auth::hasPermission('products.delete') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
            $errorMsg = 'Permission denied: You do not have permission to restore products.';
        } elseif (Auth::isSpecialUser()) {
            $errorMsg = 'Unauthorized action. Special User is strictly view-only.';
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $res = Product::restore($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        }
    }

    // Action 5: Bulk Operations (Activate, Deactivate, Apply Category, Apply Brand, Apply Supplier, Delete)
    elseif ($action === 'bulk_action') {
        $bulkType = $_POST['bulk_type'] ?? '';
        $ids = $_POST['product_ids'] ?? [];
        if (!is_array($ids)) {
            $ids = explode(',', (string)$ids);
        }

        $canBulk = false;
        if ($bulkType === 'delete') {
            $canBulk = Auth::hasPermission('products.delete') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER);
        } elseif ($bulkType === 'activate' || $bulkType === 'deactivate') {
            $canBulk = Auth::hasPermission('products.status') || Auth::hasPermission('products.edit') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER);
        } else {
            $canBulk = Auth::hasPermission('products.edit') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER);
        }

        if (!$canBulk) {
            $errorMsg = 'Permission denied: You do not have permission to perform this bulk operation.';
        } elseif (Auth::isSpecialUser()) {
            $errorMsg = 'Unauthorized action. Special User is strictly view-only.';
        } else {
            $extraData = [
                'category_id'         => (int)($_POST['bulk_category_id'] ?? 0),
                'brand_id'            => (int)($_POST['bulk_brand_id'] ?? 0),
                'supplier_id'         => (int)($_POST['bulk_supplier_id'] ?? 0),
                'low_stock_threshold' => (float)($_POST['bulk_low_stock_threshold'] ?? 10.00)
            ];

            $res = Product::bulkAction($ids, $bulkType, $extraData, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        }
    }
}

$viewMode = trim($_GET['view'] ?? 'active');

$filters = [
    'search'       => trim($_GET['search'] ?? ''),
    'brand_id'     => (int)($_GET['brand_id'] ?? 0),
    'category_id'  => (int)($_GET['category_id'] ?? 0),
    'supplier_id'  => (int)($_GET['supplier_id'] ?? 0),
    'status'       => trim($_GET['status'] ?? ''),
    'stock_status' => trim($_GET['stock_status'] ?? ''),
    'sort'         => trim($_GET['sort'] ?? 'a_z'),
    'view'         => $viewMode
];

$page = max(1, (int)($_GET['page'] ?? 1));
$rawLimit = (int)($_GET['limit'] ?? 25);
$limit = in_array($rawLimit, [25, 50, 75, 100, 500], true) ? $rawLimit : 25;

$result = Inventory::getInventoryList($activeBranchId, $filters, $page, $limit);
$summary = Inventory::getInventorySummary($activeBranchId);
$deletedCount = Inventory::getDeletedCount($activeBranchId);

// Batch fetch active product lots for the products on this page to render them always expanded
$productIds = array_column($result['items'], 'product_id');
$pageLots = [];
if (!empty($productIds)) {
    $inList = implode(',', array_map('intval', $productIds));
    $rawLots = Database::fetchAll("
        SELECT pl.*, p.name AS product_name 
        FROM product_lots pl
        JOIN products p ON pl.product_id = p.id
        WHERE pl.product_id IN ($inList) 
          AND pl.branch_id = :bid 
          AND pl.remaining_quantity > 0 
          AND pl.status = 'active'
        ORDER BY pl.product_id ASC, pl.id ASC
    ", [':bid' => $activeBranchId]);
    foreach ($rawLots as $lot) {
        $pageLots[(int)$lot['product_id']][] = $lot;
    }
}
foreach ($result['items'] as &$it) {
    $it['lots'] = $pageLots[(int)$it['product_id']] ?? [];
}
unset($it);

if (Auth::isSpecialUser()) {
    foreach ($result['items'] as &$it) {
        $todayStock = (float)($it['today_stock_qty'] ?? 0);
        $totalStock = (float)$it['available_quantity'];
        $it['available_quantity'] = MaskingHelper::maskTotalWithToday($totalStock, $todayStock);
        $it['default_cost']       = MaskingHelper::maskValue((float)$it['default_cost']);
        if (!empty($it['lots'])) {
            foreach ($it['lots'] as &$lot) {
                $lot['cost'] = MaskingHelper::maskValue((float)$lot['cost']);
            }
            unset($lot);
        }
    }
    unset($it);
    $summary['total_sellable_qty']     = MaskingHelper::maskTotalWithToday((float)$summary['total_sellable_qty'], (float)($summary['today_sellable_qty'] ?? 0));
    $summary['total_cost_valuation']   = MaskingHelper::maskTotalWithToday((float)$summary['total_cost_valuation'], (float)($summary['today_cost_valuation'] ?? 0));
    $summary['total_retail_valuation'] = MaskingHelper::maskValue((float)$summary['total_retail_valuation']);
}

require_once __DIR__ . '/core/Supplier.php';
$suppliers = Supplier::allUnique(false, $activeBranchId);
$brands = Brand::all(false, $activeBranchId);
$categories = Category::all(false, $activeBranchId);
$products = Database::fetchAll("
    SELECT id, name, barcode, sku, cost, selling_price 
    FROM products 
    WHERE branch_id = :b AND deleted_at IS NULL AND status = 'active' 
    ORDER BY name ASC
", [':b' => $activeBranchId]);

$printBarcodeProduct = null;
$printBarcodeQty = max(1, (int)($_GET['print_qty'] ?? 1));
if (!empty($_GET['print_barcode_id'])) {
    $pId = (int)$_GET['print_barcode_id'];
    $printBarcodeProduct = Database::fetchOne("
        SELECT id, id AS product_id, name AS product_name, barcode, selling_price AS default_price, cost AS default_cost, has_expiry
        FROM products 
        WHERE id = :id AND branch_id = :b AND deleted_at IS NULL
    ", [':id' => $pId, ':b' => $activeBranchId]);
}

View::render('inventory/index', [
    'inventory'           => $result['items'],
    'summary'             => $summary,
    'totalItems'          => $result['totalItems'],
    'page'                => $result['page'],
    'limit'               => $limit,
    'totalPages'          => $result['totalPages'],
    'filters'             => $filters,
    'brands'              => $brands,
    'categories'          => $categories,
    'suppliers'           => $suppliers,
    'products'            => $products,
    'viewMode'            => $viewMode,
    'deletedCount'        => $deletedCount,
    'activeBranchName'    => $user['active_branch_name'],
    'activeBranchId'      => $activeBranchId,
    'printBarcodeProduct' => $printBarcodeProduct,
    'printBarcodeQty'     => $printBarcodeQty,
    'successMsg'          => $successMsg,
    'errorMsg'            => $errorMsg
], 'Inventory - Curtiss POS');
