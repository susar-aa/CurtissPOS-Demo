<?php
/**
 * Curtiss POS - Petty Cash & Expense Management Controller (Stage 12 Redesign & Optimization)
 * Clean MVC controller delegating view rendering to views/petty_cash/index.php.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/PettyCash.php';
require_once __DIR__ . '/core/Accounting.php';
require_once __DIR__ . '/core/Banking.php';
require_once __DIR__ . '/core/MaskingHelper.php';

Auth::requireLogin();
if (!Auth::hasPermission('view_petty_cash')) {
    header('Location: ' . Auth::getDefaultRedirectUrl());
    exit;
}

$user = Auth::user();
$userId = (int)$user['id'];
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

$summary = PettyCash::getDashboardSummary($branchId);
$categories = PettyCash::getCategories(true);
$allCategories = PettyCash::getCategories(false);
$deletedCategories = PettyCash::getDeletedCategories();
$vouchersRes = PettyCash::getVouchersList($branchId, [], 1, 50);
$reimbursements = PettyCash::getReimbursementsList($branchId, 50);
$adjustments = PettyCash::getAdjustmentsList($branchId, 50);
$coaExpenseAccounts = Accounting::getCOA(['type' => 'expense', 'status' => 'active', 'branch_id' => $branchId]);
$bankAccounts = Banking::getBankAccounts($branchId, true);
$cashAccounts = Accounting::getCashAccounts($branchId);

$branches = Database::fetchAll("SELECT id, name, code FROM branches WHERE status = 'active' ORDER BY id ASC");
$accountTransactions = PettyCash::getAccountTransactions($branchId);
$pcAccount = Database::fetchOne("SELECT id, account_code, account_name, account_type FROM chart_of_accounts WHERE account_code = :code", [':code' => Accounting::CODE_PETTY_CASH]);

if (MaskingHelper::isSpecialUser()) {
    $todayDate = MaskingHelper::getTodayDate();
    // Query today's petty cash GL movement
    $pcAccId = Accounting::getAccountIdByCode(Accounting::CODE_PETTY_CASH);
    $todayGL = (float)(Database::fetchOne("
        SELECT COALESCE(SUM(jl.debit) - SUM(jl.credit), 0.00) AS today_net
        FROM journal_lines jl
        JOIN journal_entries je ON jl.journal_entry_id = je.id
        WHERE jl.account_id = :acc_id 
          AND je.branch_id = :branch_id 
          AND je.posting_status = 'posted'
          AND DATE(je.entry_date) = :today_date
    ", [':acc_id' => $pcAccId, ':branch_id' => $branchId, ':today_date' => $todayDate])['today_net'] ?? 0.00);

    // Query today's expenses, reimbursements, adjustments
    $todayExp = (float)(Database::fetchOne("SELECT COALESCE(SUM(amount), 0.00) AS tot FROM petty_cash_vouchers WHERE branch_id = :b AND status = 'posted' AND DATE(voucher_date) = :t", [':b' => $branchId, ':t' => $todayDate])['tot'] ?? 0.00);
    $todayReimb = (float)(Database::fetchOne("SELECT COALESCE(SUM(amount), 0.00) AS tot FROM petty_cash_reimbursements WHERE branch_id = :b AND DATE(reimbursement_date) = :t", [':b' => $branchId, ':t' => $todayDate])['tot'] ?? 0.00);
    $todayAdjRow = Database::fetchOne("SELECT COALESCE(SUM(CASE WHEN adjustment_type = 'positive' THEN amount ELSE -amount END), 0.00) AS tot FROM petty_cash_adjustments WHERE branch_id = :b AND DATE(adjustment_date) = :t", [':b' => $branchId, ':t' => $todayDate]);
    $todayAdj = (float)($todayAdjRow['tot'] ?? 0.00);

    $summary['current_balance']      = MaskingHelper::maskTotalWithToday($summary['current_balance'], $todayGL);
    $summary['total_expenses']       = MaskingHelper::maskTotalWithToday($summary['total_expenses'], $todayExp);
    $summary['total_reimbursements'] = MaskingHelper::maskTotalWithToday($summary['total_reimbursements'], $todayReimb);
    $summary['net_adjustments']      = MaskingHelper::maskTotalWithToday($summary['net_adjustments'], $todayAdj);

    if (!empty($accountTransactions['transactions'])) {
        $runBal = 0.00;
        foreach ($accountTransactions['transactions'] as &$tx) {
            $txDate = $tx['entry_date'] ?? null;
            $tx['debit']           = MaskingHelper::maskValue((float)$tx['debit'], false, $txDate);
            $tx['credit']          = MaskingHelper::maskValue((float)$tx['credit'], false, $txDate);
            $runBal += ((float)$tx['debit'] - (float)$tx['credit']);
            $tx['running_balance'] = $runBal;
        }
        unset($tx);
    }
    if (!empty($accountTransactions['summary'])) {
        $accountTransactions['summary']['current_balance'] = $summary['current_balance'];
        $accountTransactions['summary']['total_inflow']    = MaskingHelper::maskTotalWithToday((float)$accountTransactions['summary']['total_inflow'], $todayReimb);
        $accountTransactions['summary']['total_outflow']   = MaskingHelper::maskTotalWithToday((float)$accountTransactions['summary']['total_outflow'], $todayExp);
    }
    if (!empty($vouchersRes['items'])) {
        foreach ($vouchersRes['items'] as &$v) {
            $v['amount'] = MaskingHelper::maskValue((float)$v['amount'], false, $v['voucher_date'] ?? null);
        }
        unset($v);
    }
    if (!empty($reimbursements)) {
        foreach ($reimbursements as &$r) {
            $r['amount'] = MaskingHelper::maskValue((float)$r['amount'], false, $r['reimbursement_date'] ?? null);
        }
        unset($r);
    }
    if (!empty($adjustments)) {
        foreach ($adjustments as &$a) {
            $a['amount'] = MaskingHelper::maskValue((float)$a['amount'], false, $a['adjustment_date'] ?? null);
        }
        unset($a);
    }
}

View::render('petty_cash/index', [
    'user'                => $user,
    'userId'              => $userId,
    'branchId'            => $branchId,
    'branches'            => $branches,
    'summary'             => $summary,
    'accountTransactions' => $accountTransactions,
    'pcAccount'           => $pcAccount,
    'categories'          => $categories,
    'allCategories'       => $allCategories,
    'deletedCategories'   => $deletedCategories,
    'vouchersRes'         => $vouchersRes,
    'reimbursements'      => $reimbursements,
    'adjustments'         => $adjustments,
    'coaExpenseAccounts'  => $coaExpenseAccounts,
    'bankAccounts'        => $bankAccounts,
    'cashAccounts'        => $cashAccounts
], 'Petty Cash & Expense Management - Curtiss POS');
