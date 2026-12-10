<?php
/**
 * Curtiss POS - Stock Usage & Internal Issues CSV Export Handler
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/StockIssue.php';

Auth::requireAuth();

if (!Auth::hasPermission('stock_issues.view') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
    http_response_code(403);
    die('Forbidden: Insufficient permissions.');
}

$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
$branchId = Auth::isSuperAdmin() && !empty($_GET['branch_id']) ? (int)$_GET['branch_id'] : $activeBranchId;

$filters = [
    'search'         => trim($_GET['search'] ?? ''),
    'issue_type'     => trim($_GET['issue_type'] ?? ''),
    'status'         => trim($_GET['status'] ?? ''),
    'department'     => trim($_GET['department'] ?? ''),
    'start_date'     => trim($_GET['start_date'] ?? ''),
    'end_date'       => trim($_GET['end_date'] ?? ''),
];

$res = StockIssue::list($filters, 1, 5000, $branchId);
$items = $res['items'];

$filename = 'stock_issues_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// UTF-8 BOM for Excel
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($out, [
    'Voucher #',
    'Date',
    'Branch',
    'Issue Type',
    'Department',
    'Recipient',
    'Account Code',
    'Account Name',
    'Reason',
    'Item Count',
    'Total Qty',
    'Total Cost (LKR)',
    'Status',
    'Created By',
    'Created At'
]);

foreach ($items as $row) {
    fputcsv($out, [
        $row['issue_number'],
        $row['issue_date'],
        $row['branch_name'],
        $row['type_label'],
        $row['department'] ?: 'N/A',
        $row['recipient_name'] ?: 'N/A',
        $row['account_code'],
        $row['account_name'],
        $row['reason'],
        $row['item_count'],
        number_format((float)$row['total_qty'], 2, '.', ''),
        number_format((float)$row['total_cost'], 2, '.', ''),
        ucfirst($row['status']),
        $row['creator_name'],
        $row['created_at']
    ]);
}

fclose($out);
exit();
