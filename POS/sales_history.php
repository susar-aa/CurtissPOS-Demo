<?php
/**
 * Curtiss POS - Sales History Controller
 * Provides searchable, paginated sales transaction logs, receipt drawer, and export.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Sale.php';
require_once __DIR__ . '/core/Customer.php';

if (!defined('ROLE_SUPER_ADMIN')) define('ROLE_SUPER_ADMIN', 'super_admin');
if (!defined('ROLE_ADMIN')) define('ROLE_ADMIN', 'admin');
if (!defined('ROLE_MANAGER')) define('ROLE_MANAGER', 'manager');
if (!defined('ROLE_ACCOUNTANT')) define('ROLE_ACCOUNTANT', 'accountant');
if (!defined('ROLE_CASHIER')) define('ROLE_CASHIER', 'cashier');
if (!defined('ROLE_SPECIAL_USER')) define('ROLE_SPECIAL_USER', 'special_user');

Auth::requireAuth();

if (!Auth::hasPermission('sales.view') && !Auth::hasPermission('pos.access') && !Auth::hasPermission('sales.create')) {
    View::renderBlank('errors/403');
    exit();
}

$user = Auth::user();
$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);

// Superadmin dynamic branch switching
if (Auth::hasRole(ROLE_SUPER_ADMIN) && isset($_GET['branch_id'])) {
    if ($_GET['branch_id'] === 'all' || (int)$_GET['branch_id'] === 0) {
        $activeBranchId = 0;
        $_SESSION['branch_id'] = 0;
    } else {
        $activeBranchId = (int)$_GET['branch_id'];
        $_SESSION['branch_id'] = $activeBranchId;
    }
}

$canEdit = Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER) || Auth::hasPermission('sales.edit') || Auth::hasPermission('sales.create');
$canDelete = Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER) || Auth::hasPermission('sales.delete');

// AJAX: Get Sale Details for Drawer/Modal
if (isset($_GET['action']) && $_GET['action'] === 'get_sale_details') {
    header('Content-Type: application/json');
    $saleId = (int)($_GET['id'] ?? 0);
    $details = Sale::getSaleDetails($saleId);
    if ($details) {
        echo json_encode(['success' => true, 'data' => $details]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Sales record not found.']);
    }
    exit();
}

// AJAX: Get Sale and Metadata for Edit Modal
if (isset($_GET['action']) && $_GET['action'] === 'get_sale_for_edit') {
    header('Content-Type: application/json');
    if (!$canEdit) {
        echo json_encode(['success' => false, 'message' => 'Permission denied to edit sales invoices.']);
        exit();
    }
    $saleId = (int)($_GET['id'] ?? 0);
    $sale = Database::fetchOne("
        SELECT s.id, s.invoice_no, s.branch_id, s.customer_id, s.sales_rep_id, s.total_amount, s.status,
               COALESCE(c.name, 'Walk-in Customer') AS customer_name,
               COALESCE(c.is_walkin, 1) AS is_walkin
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.id = :id
    ", [':id' => $saleId]);

    if (!$sale) {
        echo json_encode(['success' => false, 'message' => 'Sale record not found.']);
        exit();
    }
    $saleBranchId = (int)$sale['branch_id'];

    $payments = Database::fetchAll("
        SELECT id, payment_no, payment_method, amount, reference_no, card_machine_id, bank_account_id 
        FROM payments 
        WHERE sale_id = :sid 
        ORDER BY id ASC
    ", [':sid' => $saleId]);

    $skipMeta = !empty($_GET['skip_meta']);
    $bankAccounts = [];
    $cardMachines = [];
    $customers = [];
    $salesReps = [];

    if (!$skipMeta) {
        // Bank accounts for branch
        $bankAccounts = Database::fetchAll("
            SELECT id, bank_name, account_name, account_number 
            FROM bank_accounts 
            WHERE status = 'active' AND deleted_at IS NULL AND show_on_pos = 1 
              AND (branch_id IS NULL OR branch_id = :b)
            ORDER BY bank_name ASC, account_name ASC
        ", [':b' => $saleBranchId]);

        // Active Card machines for branch
        require_once __DIR__ . '/core/CardMachine.php';
        $cardMachines = CardMachine::getActiveByBranch($saleBranchId);

        // Active customers
        $customers = Database::fetchAll("
            SELECT id, name, phone, customer_code, is_walkin 
            FROM customers 
            WHERE deleted_at IS NULL AND (status = 'active' OR id = 1) 
            ORDER BY is_walkin DESC, name ASC 
            LIMIT 250
        ");

        // Active sales reps / employees for branch
        $salesReps = Database::fetchAll("
            SELECT id, full_name, employee_code 
            FROM employees 
            WHERE status = 'active' AND (branch_id = :b OR branch_id IS NULL)
            ORDER BY full_name ASC
        ", [':b' => $saleBranchId]);
    }

    echo json_encode([
        'success' => true,
        'data'    => [
            'sale'          => $sale,
            'payments'      => $payments,
            'bank_accounts' => $bankAccounts,
            'card_machines' => $cardMachines,
            'customers'     => $customers,
            'sales_reps'    => $salesReps
        ]
    ]);
    exit();
}

// AJAX: Update Sale Payment Allocations & Metadata
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) && $_POST['action'] === 'update_sale_payment' || (isset($_GET['action']) && $_GET['action'] === 'update_sale_payment'))) {
    header('Content-Type: application/json');
    if (!$canEdit) {
        echo json_encode(['success' => false, 'message' => 'Permission denied to edit sales invoices.']);
        exit();
    }

    $rawInput = file_get_contents('php://input');
    $inputData = json_decode($rawInput, true) ?? $_POST;

    $saleId = (int)($inputData['sale_id'] ?? 0);
    $payments = $inputData['payments'] ?? [];
    $reason = trim($inputData['reason'] ?? '');
    $customerId = !empty($inputData['customer_id']) ? (int)$inputData['customer_id'] : null;
    $salesRepId = isset($inputData['sales_rep_id']) ? (empty($inputData['sales_rep_id']) ? null : (int)$inputData['sales_rep_id']) : null;

    if ($saleId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid sale ID.']);
        exit();
    }

    $saleRec = Database::fetchOne("SELECT branch_id FROM sales WHERE id = :id", [':id' => $saleId]);
    if (!$saleRec) {
        echo json_encode(['success' => false, 'message' => 'Sale record not found.']);
        exit();
    }
    $targetBranchId = (int)$saleRec['branch_id'];

    $payload = [
        'payments'     => $payments,
        'customer_id'  => $customerId,
        'sales_rep_id' => $salesRepId,
        'reason'       => $reason
    ];

    $res = Sale::updateSalePayment($saleId, $payload, (int)$user['id'], $targetBranchId);
    echo json_encode($res);
    exit();
}

// AJAX: Delete / Void Completed Sale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) && $_POST['action'] === 'delete_sale' || (isset($_GET['action']) && $_GET['action'] === 'delete_sale'))) {
    header('Content-Type: application/json');
    if (!$canDelete) {
        echo json_encode(['success' => false, 'message' => 'Permission denied. Only managers and administrators can delete sales invoices.']);
        exit();
    }

    $rawInput = file_get_contents('php://input');
    $inputData = json_decode($rawInput, true) ?? $_POST;

    $saleId = (int)($inputData['sale_id'] ?? 0);
    $reason = trim($inputData['reason'] ?? '');

    if ($saleId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid sale ID.']);
        exit();
    }

    if (empty($reason)) {
        echo json_encode(['success' => false, 'message' => 'A valid cancellation reason is required.']);
        exit();
    }

    $saleRec = Database::fetchOne("SELECT branch_id FROM sales WHERE id = :id", [':id' => $saleId]);
    if (!$saleRec) {
        echo json_encode(['success' => false, 'message' => 'Sale record not found.']);
        exit();
    }
    $targetBranchId = (int)$saleRec['branch_id'];

    $res = Sale::deleteCompletedSale($saleId, (int)$user['id'], $targetBranchId, $reason);
    echo json_encode($res);
    exit();
}

// Date preset handling
$preset = trim($_GET['date_preset'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

if (!empty($preset)) {
    $today = date('Y-m-d');
    if ($preset === 'today') {
        $dateFrom = $today;
        $dateTo = $today;
    } elseif ($preset === 'yesterday') {
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $dateFrom = $yesterday;
        $dateTo = $yesterday;
    } elseif ($preset === 'week') {
        $dateFrom = date('Y-m-d', strtotime('-7 days'));
        $dateTo = $today;
    } elseif ($preset === 'month') {
        $dateFrom = date('Y-m-01');
        $dateTo = $today;
    } elseif ($preset === 'all') {
        $dateFrom = '';
        $dateTo = '';
    }
}

$filters = [
    'search'      => trim($_GET['search'] ?? ''),
    'status'      => trim($_GET['status'] ?? ''),
    'date_from'   => $dateFrom,
    'date_to'     => $dateTo,
    'date_preset' => $preset,
    'customer_id' => (int)($_GET['customer_id'] ?? 0),
];

$page = max(1, (int)($_GET['page'] ?? 1));
$requestedLimit = (int)($_GET['limit'] ?? 25);
$limit = in_array($requestedLimit, [25, 50, 75, 100, 500], true) ? $requestedLimit : 25;

$result = Sale::getList($activeBranchId, $filters, $page, $limit);

View::render('sales/sales_history', [
    'sales'            => $result['items'],
    'totalItems'       => $result['totalItems'],
    'page'             => $result['page'],
    'totalPages'       => $result['totalPages'],
    'limit'            => $result['limit'],
    'filters'          => $filters,
    'activeBranchId'   => $activeBranchId,
    'canEdit'          => $canEdit,
    'canDelete'        => $canDelete
]);
