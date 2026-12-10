<?php
/**
 * Curtiss POS - Quick GRN API Endpoint
 * Handles product autocomplete search, live price lot matching, and atomic Quick GRN creation.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/QuickGRN.php';

Auth::requireAuth();

if (Auth::isSpecialUser()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Special User is strictly view-only.']);
    exit();
}

if (!Auth::hasPermission('grn.create') && !Auth::hasPermission('inventory.manage')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Missing permission to create Goods Received Notes.']);
    exit();
}

$user = Auth::user();
$userId = (int)($user['id'] ?? 1);
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);

$rawInput = file_get_contents('php://input');
$jsonPayload = !empty($rawInput) ? json_decode($rawInput, true) : null;
$action = $_GET['action'] ?? $_POST['action'] ?? ($jsonPayload['action'] ?? '');

try {
    switch ($action) {
        // 1. Search products by Barcode, Code (SKU), or Name
        case 'search_products':
            $q = trim($_GET['q'] ?? $_POST['q'] ?? ($jsonPayload['q'] ?? ''));
            $limit = min(50, max(1, (int)($_GET['limit'] ?? 15)));
            $products = QuickGRN::searchProducts($q, $branchId, $limit);
            echo json_encode(['success' => true, 'data' => $products]);
            break;

        // 2. Check live Price-Lot match for a product
        case 'check_lot':
            $productId = (int)($_GET['product_id'] ?? $_POST['product_id'] ?? ($jsonPayload['product_id'] ?? 0));
            $cost = (float)($_GET['cost'] ?? $_POST['cost'] ?? ($jsonPayload['cost'] ?? 0));
            $sellingPrice = (float)($_GET['selling_price'] ?? $_POST['selling_price'] ?? ($jsonPayload['selling_price'] ?? 0));
            $expiryDate = trim($_GET['expiry_date'] ?? $_POST['expiry_date'] ?? ($jsonPayload['expiry_date'] ?? ''));
            $batchNumber = trim($_GET['batch_number'] ?? $_POST['batch_number'] ?? ($jsonPayload['batch_number'] ?? ''));

            $match = QuickGRN::checkPriceLotMatch($productId, $branchId, $cost, $sellingPrice, $expiryDate ?: null, $batchNumber ?: null);
            echo json_encode(['success' => true, 'match' => $match]);
            break;

        // 3. Save Quick GRN and Post to Stock & Accounting
        case 'save_quick_grn':
            $payload = $jsonPayload ?? $_POST;
            $result = QuickGRN::process($payload, $userId, $branchId);
            echo json_encode($result);
            break;

        // 4. Get active suppliers
        case 'get_suppliers':
            $suppliers = Supplier::all(true);
            echo json_encode(['success' => true, 'suppliers' => $suppliers]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => "Invalid or unrecognized action '{$action}'."]);
            break;
    }
} catch (Throwable $e) {
    Logger::error("Quick GRN API Exception: " . $e->getMessage(), $e);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
exit();

