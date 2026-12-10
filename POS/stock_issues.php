<?php
/**
 * Curtiss POS - Stock Usage & Internal Issues Controller
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/View.php';
require_once __DIR__ . '/core/StockIssue.php';
require_once __DIR__ . '/core/Settings.php';

Auth::requireAuth();

if (!Auth::hasPermission('stock_issues.view') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
    View::renderBlank('errors/403');
    exit();
}

$user = Auth::user();
$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);
$branchId = Auth::isSuperAdmin() && !empty($_GET['branch_id']) ? (int)$_GET['branch_id'] : $activeBranchId;

$branchInfo = Settings::getBranchInfo($branchId);
$activeBranchName = $branchInfo['branch_name'] ?? 'Main Branch - Kurunegala';

$typeFilter = trim($_GET['issue_type'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$deptFilter = trim($_GET['department'] ?? '');
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');
$search = trim($_GET['search'] ?? '');

$rawLimit = (int)($_GET['limit'] ?? 25);
$limit = in_array($rawLimit, [25, 50, 75, 100, 500], true) ? $rawLimit : 25;
$page = max(1, (int)($_GET['page'] ?? 1));

$filters = [
    'issue_type'  => $typeFilter,
    'status'      => $statusFilter,
    'department'  => $deptFilter,
    'start_date'  => $startDate,
    'end_date'    => $endDate,
    'search'      => $search
];

$listData = StockIssue::list($filters, $page, $limit, $branchId);
$departments = StockIssue::getDistinctDepartments($branchId);
$applicableAccounts = StockIssue::getApplicableAccounts();
$typeLabels = StockIssue::getTypeLabels();

$canCreate = Auth::hasPermission('stock_issues.create') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER);
$canReverse = Auth::hasPermission('stock_issues.reverse') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN);
$canPrint = Auth::hasPermission('stock_issues.print') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER);

View::render('stock_issues/index', [
    'issues'             => $listData['items'],
    'totalItems'         => $listData['totalItems'],
    'page'               => $listData['page'],
    'limit'              => $listData['limit'],
    'totalPages'         => $listData['totalPages'],
    'totalQtyConfirmed'  => $listData['totalQtyConfirmed'],
    'totalCostConfirmed' => $listData['totalCostConfirmed'],
    'totalCostReversed'  => $listData['totalCostReversed'],
    'filters'            => $filters,
    'departments'        => $departments,
    'applicableAccounts' => $applicableAccounts,
    'typeLabels'         => $typeLabels,
    'branchId'           => $branchId,
    'activeBranchName'   => $activeBranchName,
    'canCreate'          => $canCreate,
    'canReverse'         => $canReverse,
    'canPrint'           => $canPrint
], 'Stock Usage & Internal Issues - Curtiss POS');
