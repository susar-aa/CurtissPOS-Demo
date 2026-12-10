<?php
/**
 * Curtiss POS - Barcode Label Printing Controller
 * Dedicated thermal label printing page optimized for TSC TE244 (25mm x 40mm, 2 labels per row)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/View.php';
require_once __DIR__ . '/core/Settings.php';
require_once __DIR__ . '/core/Database.php';

Auth::requireAuth();

if (!Auth::hasPermission('barcode_labels.view') && !Auth::hasPermission('barcode_labels.print') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
    View::renderBlank('errors/403');
    exit();
}

$user = Auth::user();
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);
if (isset($_GET['branch_id']) && (int)$_GET['branch_id'] > 0 && Auth::hasRole(ROLE_SUPER_ADMIN)) {
    $branchId = (int)$_GET['branch_id'];
    $_SESSION['branch_id'] = $branchId;
    $_SESSION['active_branch_id'] = $branchId;
}

// Optional initial product selection via URL query e.g. barcode_labels.php?product_id=123
$initialProductId = (int)($_GET['product_id'] ?? 0);
$initialProduct = null;
if ($initialProductId > 0) {
    $initialProduct = Database::fetchOne("
        SELECT id, sku, barcode, name, cost, selling_price 
        FROM products 
        WHERE id = :id AND deleted_at IS NULL
    ", [':id' => $initialProductId]);
}

$branches = Database::fetchAll("SELECT id, name, code FROM branches WHERE status = 'active' AND deleted_at IS NULL ORDER BY name ASC");
$currentBranch = Database::fetchOne("SELECT id, name, code FROM branches WHERE id = :id", [':id' => $branchId]);
$currentBranchName = $currentBranch['name'] ?? 'Main Branch';
$printerSettings = Settings::getBranchPrinterSettings($branchId);

$shopName = $printerSettings['shop_name'];
$currency = $printerSettings['price_prefix'];

View::render('barcode_labels/index', [
    'user'              => $user,
    'branchId'          => $branchId,
    'branches'          => $branches,
    'currentBranch'     => $currentBranch,
    'currentBranchName' => $currentBranchName,
    'printerSettings'   => $printerSettings,
    'shopName'          => $shopName,
    'currency'          => $currency,
    'initialProduct'    => $initialProduct,
    'initialProductId'  => $initialProductId
], 'Barcode Label Printing - Curtiss POS');
