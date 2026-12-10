<?php
/**
 * Curtiss POS - Bulk GRN API Endpoint
 * Handles asynchronous supplier product loading, price lots retrieval, barcode validation, and AJAX GRN submission.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/BulkGRN.php';
require_once __DIR__ . '/core/Supplier.php';
require_once __DIR__ . '/core/Product.php';
require_once __DIR__ . '/core/Brand.php';
require_once __DIR__ . '/core/Category.php';
require_once __DIR__ . '/core/Audit.php';

Auth::requireAuth();

if (!Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$user = Auth::user();
$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);

$rawInput = file_get_contents('php://input');
$jsonPayload = !empty($rawInput) ? json_decode($rawInput, true) : null;
$action = $_GET['action'] ?? $_POST['action'] ?? ($jsonPayload['action'] ?? '');

// Action 1: Get all active products for a supplier with lots & stock
if ($action === 'get_supplier_products') {
    $supplierId = (int)($_GET['supplier_id'] ?? 0);
    if ($supplierId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid supplier selected.']);
        exit();
    }

    $supplier = Supplier::find($supplierId, $activeBranchId);
    if (!$supplier) {
        echo json_encode(['success' => false, 'message' => 'Supplier not found.']);
        exit();
    }

    $products = BulkGRN::getSupplierProductsWithLots($supplierId, $activeBranchId);

    $summary = class_exists('SupplierPayment') ? SupplierPayment::getSupplierOutstandingSummary($supplierId) : null;
    $outstandingPayable = (float)($summary['total_outstanding'] ?? 0);

    echo json_encode([
        'success'  => true,
        'supplier' => [
            'id'                  => (int)$supplier['id'],
            'name'                => $supplier['name'],
            'code'                => $supplier['supplier_code'] ?? '',
            'phone'               => $supplier['phone'] ?? '',
            'whatsapp'            => $supplier['whatsapp'] ?? '',
            'address'             => $supplier['address'] ?? '',
            'outstanding_payable' => $outstandingPayable
        ],
        'count'    => count($products),
        'products' => $products
    ]);
    exit();
}

// Action 2: Generate unique barcode
if ($action === 'generate_barcode') {
    $prefix = 'B' . date('ymd');
    $barcode = $prefix . rand(1000, 9999);
    while (Database::fetchOne("SELECT id FROM products WHERE barcode = :b AND branch_id = :branch_id", [':b' => $barcode, ':branch_id' => $activeBranchId])) {
        $barcode = $prefix . rand(1000, 9999);
    }

    echo json_encode(['success' => true, 'barcode' => $barcode]);
    exit();
}

// Action 3: Check barcode uniqueness
if ($action === 'check_barcode') {
    $barcode = trim($_GET['barcode'] ?? '');
    if (empty($barcode)) {
        echo json_encode(['success' => true, 'available' => false, 'message' => 'Barcode cannot be empty.']);
        exit();
    }

    $exists = Database::fetchOne("SELECT id, name FROM products WHERE barcode = :b AND branch_id = :branch_id AND deleted_at IS NULL", [
        ':b'         => $barcode,
        ':branch_id' => $activeBranchId
    ]);
    if ($exists) {
        echo json_encode([
            'success'   => true,
            'available' => false,
            'product'   => ['id' => $exists['id'], 'name' => $exists['name']],
            'message'   => "Barcode already in use by product '{$exists['name']}' in this branch."
        ]);
    } else {
        echo json_encode(['success' => true, 'available' => true, 'message' => 'Barcode is available.']);
    }
    exit();
}

// Action 3.5: Update Product Name in Product Master (Name ONLY)
if ($action === 'update_product_name') {
    $productId = (int)($_POST['product_id'] ?? ($jsonPayload['product_id'] ?? 0));
    $name = trim($_POST['name'] ?? ($jsonPayload['name'] ?? ''));

    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
        exit();
    }

    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Product name cannot be empty.']);
        exit();
    }

    $product = Database::fetchOne("SELECT id, name FROM products WHERE id = :id AND branch_id = :branch_id AND deleted_at IS NULL", [
        ':id'        => $productId,
        ':branch_id' => $activeBranchId
    ]);
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found in this branch or has been deleted.']);
        exit();
    }

    $oldName = $product['name'];
    if ($oldName === $name) {
        echo json_encode(['success' => true, 'message' => 'Product name is already up to date.', 'name' => $name]);
        exit();
    }

    Database::execute("UPDATE products SET name = :name, updated_at = NOW() WHERE id = :id AND branch_id = :branch_id", [
        ':name'      => $name,
        ':id'        => $productId,
        ':branch_id' => $activeBranchId
    ]);

    if (class_exists('Audit')) {
        Audit::log('PRODUCT_NAME_UPDATED', 'products', (string)$productId, ['name' => $oldName], ['name' => $name, 'branch_id' => $activeBranchId]);
    }

    echo json_encode([
        'success'    => true,
        'message'    => 'Product name successfully updated in Product Master.',
        'product_id' => $productId,
        'name'       => $name
    ]);
    exit();
}

// Action 4: Intelligent Product Search (Code/SKU, Barcode, Name) for Grid Autocomplete
if ($action === 'search_products') {
    $q = trim($_GET['q'] ?? $_POST['q'] ?? ($jsonPayload['q'] ?? ''));
    $limit = (int)($_GET['limit'] ?? 15);
    $products = BulkGRN::searchProducts($q, $activeBranchId, $limit);
    echo json_encode(['success' => true, 'data' => $products]);
    exit();
}

// Action 5: Lookup exact Product Code / Barcode (returns product details + active price lots)
if ($action === 'lookup_product_code') {
    $code = trim($_GET['code'] ?? $_POST['code'] ?? ($jsonPayload['code'] ?? ''));
    $prod = BulkGRN::lookupProductCode($code, $activeBranchId);
    if ($prod) {
        echo json_encode(['success' => true, 'found' => true, 'product' => $prod]);
    } else {
        echo json_encode(['success' => true, 'found' => false, 'product' => null]);
    }
    exit();
}

// Action 6: Check Price-Lot match for a product
if ($action === 'check_price_lot') {
    $productId = (int)($_GET['product_id'] ?? $_POST['product_id'] ?? ($jsonPayload['product_id'] ?? 0));
    $cost = (float)($_GET['cost'] ?? $_POST['cost'] ?? ($jsonPayload['cost'] ?? 0));
    $sellingPrice = (float)($_GET['selling_price'] ?? $_POST['selling_price'] ?? ($jsonPayload['selling_price'] ?? 0));
    $expiryDate = trim($_GET['expiry_date'] ?? $_POST['expiry_date'] ?? ($jsonPayload['expiry_date'] ?? ''));
    $batchNumber = trim($_GET['batch_number'] ?? $_POST['batch_number'] ?? ($jsonPayload['batch_number'] ?? ''));

    $match = BulkGRN::checkPriceLotMatch($productId, $activeBranchId, $cost, $sellingPrice, $expiryDate ?: null, $batchNumber ?: null);
    echo json_encode(['success' => true, 'match' => $match]);
    exit();
}

// Action 7: Submit Bulk GRN via AJAX
if ($action === 'save_bulk_grn') {
    $payload = $jsonPayload ?? $_POST;

    $header = [
        'supplier_id'             => (int)($payload['supplier_id'] ?? 0),
        'branch_id'               => $activeBranchId,
        'supplier_invoice_no'     => trim($payload['supplier_invoice_no'] ?? ''),
        'supplier_invoice_date'   => trim($payload['supplier_invoice_date'] ?? ''),
        'payment_due_date'        => !empty($payload['payment_due_date']) ? trim($payload['payment_due_date']) : null,
        'received_date'           => trim($payload['received_date'] ?? date('Y-m-d')),
        'supplier_invoice_amount' => (float)($payload['supplier_invoice_amount'] ?? 0),
        'difference_reason'       => trim($payload['difference_reason'] ?? 'None'),
        'notes'                   => trim($payload['notes'] ?? ''),
        'user_id'                 => (int)$user['id']
    ];

    $existingItems = $payload['existing_items'] ?? [];
    $newProducts = $payload['new_products'] ?? [];

    if (!empty($payload['approve_immediately']) && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)) {
        echo json_encode([
            'success' => false,
            'message' => 'Permission denied: Managers are only authorized to save GRNs as Draft. Only Admin and Super Admin can approve and post GRNs to stock.'
        ]);
        exit();
    }
    $approveImmediately = !empty($payload['approve_immediately']) && Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN);

    $result = BulkGRN::process($header, $existingItems, $newProducts, $approveImmediately);
    echo json_encode($result);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
