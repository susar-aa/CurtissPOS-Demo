<?php
/**
 * Curtiss POS - Unified Inventory CSV Exporter
 * Combines Product Master and Branch Stock data into a complete export.
 * Preserves SKU & Barcode leading zeros for seamless Excel spreadsheet viewing.
 * Enforces Special User presentation masking for sensitive cost fields.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Inventory.php';
require_once __DIR__ . '/core/MaskingHelper.php';

Auth::requireAuth();

if (!Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER, ROLE_ACCOUNTANT, ROLE_CASHIER, ROLE_SPECIAL_USER)) {
    View::renderBlank('errors/403');
    exit();
}

$user = Auth::user();
$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);
$activeBranchName = $user['active_branch_name'] ?? ('Branch #' . $activeBranchId);

$selectedIds = trim($_GET['ids'] ?? '');

$filters = [
    'search'       => trim($_GET['search'] ?? ''),
    'brand_id'     => (int)($_GET['brand_id'] ?? 0),
    'category_id'  => (int)($_GET['category_id'] ?? 0),
    'supplier_id'  => (int)($_GET['supplier_id'] ?? 0),
    'status'       => trim($_GET['status'] ?? ''),
    'stock_status' => trim($_GET['stock_status'] ?? ''),
    'view'         => trim($_GET['view'] ?? 'active')
];

if (!empty($selectedIds)) {
    $idsArr = array_filter(array_map('intval', explode(',', $selectedIds)));
    if (!empty($idsArr)) {
        $inSql = implode(',', $idsArr);
        $todayDate = MaskingHelper::getTodayDate($activeBranchId);
        $items = Database::fetchAll("
            SELECT 
                p.id AS product_id,
                p.sku,
                p.barcode,
                p.name AS product_name,
                p.status AS product_status,
                COALESCE(b.name, 'Unassigned') AS brand_name,
                COALESCE(c.name, 'Uncategorized') AS category_name,
                p.cost AS default_cost,
                p.selling_price AS default_price,
                p.supplier_id,
                COALESCE(s.name, 'Unassigned') AS supplier_name,
                p.description,
                p.deleted_at,
                p.has_expiry,
                COALESCE(bi.quantity, 0.00) AS available_quantity,
                COALESCE(bi.low_stock_threshold, p.low_stock_threshold) AS low_stock_threshold,
                (SELECT COUNT(*) FROM product_lots pl WHERE pl.product_id = p.id AND pl.branch_id = :b2 AND pl.remaining_quantity > 0 AND pl.status = 'active') AS active_lots_count,
                COALESCE((SELECT SUM(pl.remaining_quantity) FROM product_lots pl WHERE pl.product_id = p.id AND pl.branch_id = :b3 AND pl.remaining_quantity > 0 AND pl.status = 'active' AND DATE(pl.created_at) = :today_date), 0.00) AS today_stock_qty
            FROM products p
            LEFT JOIN brands b ON p.brand_id = b.id
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :b1
            WHERE p.id IN ($inSql) AND p.branch_id = :b_prod
            ORDER BY p.name ASC
        ", [
            ':b1' => $activeBranchId,
            ':b2' => $activeBranchId,
            ':b3' => $activeBranchId,
            ':b_prod' => $activeBranchId,
            ':today_date' => $todayDate
        ]);
    } else {
        $res = Inventory::getInventoryList($activeBranchId, $filters, 1, 10000);
        $items = $res['items'];
    }
} else {
    $res = Inventory::getInventoryList($activeBranchId, $filters, 1, 10000);
    $items = $res['items'];
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=curtiss_inventory_branch_' . $activeBranchId . '_' . date('Y-m-d_H-i-s') . '.csv');

// Print UTF-8 BOM so Excel opens with proper encoding
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

// Headers
fputcsv($output, [
    'SKU',
    'Barcode',
    'Product Name',
    'Brand',
    'Category',
    'Supplier',
    'Cost (LKR)',
    'Selling Price (LKR)',
    'Available Stock',
    'Low Stock Alert',
    'Stock Status',
    'Product Status',
    'Active Lots Count'
]);

foreach ($items as $it) {
    $cost = (float)$it['default_cost'];
    $price = (float)$it['default_price'];
    $qty = (float)$it['available_quantity'];
    $threshold = (float)$it['low_stock_threshold'];
    $stockStatus = ($qty <= 0) ? 'Out of Stock' : (($qty <= $threshold) ? 'Low Stock' : 'In Stock');
    $prodStatus = ucfirst($it['product_status'] ?? 'active');

    if (MaskingHelper::isSpecialUser()) {
        $cost = MaskingHelper::maskValue($cost);
        $qty = MaskingHelper::maskTotalWithToday($qty, (float)($it['today_stock_qty'] ?? 0), true);
    }

    $skuFormatted = '="' . (string)($it['sku'] ?? '') . '"';
    $barcodeFormatted = '="' . (string)($it['barcode'] ?? '') . '"';

    fputcsv($output, [
        $skuFormatted,
        $barcodeFormatted,
        $it['product_name'],
        $it['brand_name'] ?? 'Unassigned',
        $it['category_name'] ?? 'Uncategorized',
        $it['supplier_name'] ?? 'Unassigned',
        is_numeric($cost) ? number_format($cost, 2, '.', '') : $cost,
        number_format($price, 2, '.', ''),
        is_numeric($qty) ? number_format($qty, 2, '.', '') : $qty,
        number_format($threshold, 2, '.', ''),
        $stockStatus,
        $prodStatus,
        (int)$it['active_lots_count']
    ]);
}

fclose($output);
exit();
