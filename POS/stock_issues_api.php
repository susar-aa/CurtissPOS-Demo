<?php
/**
 * Curtiss POS - Stock Usage & Internal Issues API Endpoint
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/StockIssue.php';
require_once __DIR__ . '/core/Product.php';

Auth::requireAuth();

$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
$userId = (int)($_SESSION['user_id'] ?? 1);

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

try {
    switch ($action) {
        // 1. Search Products for Issue Form
        case 'search_products':
            if (!Auth::hasPermission('stock_issues.view') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit();
            }

            $query = trim($_GET['q'] ?? '');
            if (empty($query)) {
                echo json_encode(['success' => true, 'products' => []]);
                exit();
            }

            $searchTerm = '%' . $query . '%';
            $sql = "
                SELECT 
                    p.id, p.name, p.barcode, COALESCE(p.sku, p.barcode) AS sku,
                    COALESCE(bi.quantity, 0.00) AS branch_stock,
                    (
                        SELECT COUNT(*) 
                        FROM product_lots pl 
                        WHERE pl.product_id = p.id AND pl.branch_id = :b1 AND pl.remaining_quantity > 0 AND pl.status = 'active'
                    ) AS active_lot_count
                FROM products p
                LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :b2
                WHERE p.deleted_at IS NULL
                  AND (p.name LIKE :s1 OR p.barcode LIKE :s2 OR p.sku LIKE :s3)
                ORDER BY p.name ASC
                LIMIT 20
            ";

            $rows = Database::fetchAll($sql, [
                ':b1' => $activeBranchId,
                ':b2' => $activeBranchId,
                ':s1' => $searchTerm,
                ':s2' => $searchTerm,
                ':s3' => $searchTerm
            ]);

            echo json_encode(['success' => true, 'products' => $rows]);
            exit();

        // 2. Get Available Active Lots for a Selected Product (FIFO ordered)
        case 'get_product_lots':
            $productId = (int)($_GET['product_id'] ?? 0);
            if ($productId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
                exit();
            }

            $lots = StockIssue::getAvailableLotsForProduct($productId, $activeBranchId);
            echo json_encode(['success' => true, 'lots' => $lots]);
            exit();

        // 3. Get Applicable COA Accounts for an Issue Type
        case 'get_accounts':
            $type = trim($_GET['issue_type'] ?? '');
            $accounts = StockIssue::getApplicableAccounts($type);
            $defaultCode = StockIssue::getDefaultAccountCode($type);
            echo json_encode([
                'success'      => true,
                'accounts'     => $accounts,
                'default_code' => $defaultCode
            ]);
            exit();

        // 4. Create New Stock Issue
        case 'create':
            if (!Auth::hasPermission('stock_issues.create') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Missing stock_issues.create permission.']);
                exit();
            }

            // Read JSON payload or POST
            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true);
            if (!$data) {
                $data = $_POST;
            }

            $res = StockIssue::create($data, $userId, $activeBranchId);
            echo json_encode($res);
            exit();

        // 5. Reverse Stock Issue
        case 'reverse':
            if (!Auth::hasPermission('stock_issues.reverse') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Only Super Admin / Admin can reverse stock issues.']);
                exit();
            }

            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true) ?: $_POST;

            $issueId = (int)($data['id'] ?? 0);
            $reason = trim($data['reason'] ?? '');

            if ($issueId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid stock issue ID.']);
                exit();
            }

            $res = StockIssue::reverse($issueId, $reason, $userId, $activeBranchId);
            echo json_encode($res);
            exit();

        // 6. View Details of an Issue
        case 'get_details':
            $issueId = (int)($_GET['id'] ?? 0);
            if ($issueId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid stock issue ID.']);
                exit();
            }

            $details = StockIssue::find($issueId, $activeBranchId);
            if (!$details) {
                echo json_encode(['success' => false, 'message' => 'Stock issue not found.']);
                exit();
            }

            echo json_encode(['success' => true, 'issue' => $details]);
            exit();

        // 7. Get Reports & Statistics
        case 'get_report_data':
            if (!Auth::hasPermission('stock_issues.view') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
                exit();
            }

            $filters = [
                'start_date' => $_GET['start_date'] ?? null,
                'end_date'   => $_GET['end_date'] ?? null,
                'issue_type' => $_GET['issue_type'] ?? null,
                'department' => $_GET['department'] ?? null
            ];

            $rep = StockIssue::getReports($filters, $activeBranchId);
            echo json_encode(['success' => true, 'reports' => $rep]);
            exit();

        default:
            echo json_encode(['success' => false, 'message' => "Invalid action '{$action}'."]);
            exit();
    }
} catch (Throwable $e) {
    Logger::error("Stock Issues API Error: " . $e->getMessage(), $e);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit();
}
