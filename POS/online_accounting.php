<?php
/**
 * Curtiss POS - Online Store Accounting & Financial Reconciliations Controller
 * Stage 09: Online Store Chart of Accounts, Journals, Reconciliations & Dedicated Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/OnlineContext.php';
require_once __DIR__ . '/core/OnlineAccounting.php';
require_once __DIR__ . '/core/View.php';

// Enforce backend access boundary (Super Admin, Admin, Manager)
OnlineContext::requireAccess();

$pageTitle = 'Online Store Financials & Reconciliations';
$user = Auth::user();
$csrfToken = $_SESSION['csrf_token'] ?? '';

// Tab handling: journals, banks, expenses, settlements, reports, coa
$tab = $_GET['tab'] ?? 'journals';
$validTabs = ['journals', 'banks', 'expenses', 'settlements', 'reports', 'coa'];
if (!in_array($tab, $validTabs, true)) {
    $tab = 'journals';
}

$accounts = OnlineAccounting::getAllAccounts();
$bankAccounts = OnlineAccounting::getBankAccounts();

// Pre-load data based on active tab
$tabData = [];

if ($tab === 'journals') {
    $db = Database::getInstance()->getConnection();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 25;
    $offset = ($page - 1) * $limit;

    $where = ["1=1"];
    $params = [];
    $search = trim((string)($_GET['search'] ?? ''));
    $sourceType = trim((string)($_GET['source_type'] ?? ''));

    if ($sourceType !== '') {
        $where[] = "`source_type` = :stype";
        $params[':stype'] = $sourceType;
    }
    if ($search !== '') {
        $where[] = "(`entry_number` LIKE :s1 OR `description` LIKE :s2 OR `reference_no` LIKE :s3)";
        $params[':s1'] = "%{$search}%";
        $params[':s2'] = "%{$search}%";
        $params[':s3'] = "%{$search}%";
    }

    $whereSql = implode(' AND ', $where);
    $cntStmt = $db->prepare("SELECT COUNT(*) FROM `online_journal_entries` WHERE {$whereSql}");
    $cntStmt->execute($params);
    $totalItems = (int)$cntStmt->fetchColumn();

    $stmt = $db->prepare("
        SELECT * FROM `online_journal_entries`
        WHERE {$whereSql}
        ORDER BY `entry_date` DESC, `id` DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($entries as &$e) {
        $lnStmt = $db->prepare("
            SELECT jl.*, c.`account_name`
            FROM `online_journal_lines` jl
            JOIN `online_coa` c ON jl.`account_id` = c.`id`
            WHERE jl.`journal_entry_id` = :jid
            ORDER BY jl.`id` ASC
        ");
        $lnStmt->execute([':jid' => $e['id']]);
        $e['lines'] = $lnStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $tabData['entries'] = $entries;
    $tabData['totalItems'] = $totalItems;
    $tabData['page'] = $page;
    $tabData['totalPages'] = (int)ceil($totalItems / $limit);
    $tabData['filters'] = ['search' => $search, 'source_type' => $sourceType];

} elseif ($tab === 'banks') {
    $selectedBankId = !empty($_GET['bank_id']) ? (int)$_GET['bank_id'] : ($bankAccounts[0]['id'] ?? 0);
    $tabData['selectedBankId'] = $selectedBankId;
    $tabData['selectedBank'] = $selectedBankId ? OnlineAccounting::getBankAccount($selectedBankId) : null;
    $tabData['transactions'] = $selectedBankId ? OnlineAccounting::getBankTransactions($selectedBankId) : [];

} elseif ($tab === 'expenses') {
    $expPage = max(1, (int)($_GET['page'] ?? 1));
    $expFilters = [
        'category' => $_GET['category'] ?? null,
        'search'   => $_GET['search'] ?? null
    ];
    $tabData['expensesResult'] = OnlineAccounting::getExpenses($expFilters, $expPage, 25);
    $tabData['filters'] = $expFilters;

} elseif ($tab === 'reports') {
    $tabData['trialBalance'] = OnlineAccounting::getTrialBalance();
    $tabData['incomeStatement'] = OnlineAccounting::getIncomeStatement(date('Y-01-01'), date('Y-m-d'));
}

// Clearing Summary Balances for Top Banner
$db = Database::getInstance()->getConnection();
$clearingRows = $db->query("
    SELECT 
        c.`account_code`,
        c.`account_name`,
        COALESCE(SUM(jl.`debit` - jl.`credit`), 0.00) AS `clearing_balance`
    FROM `online_coa` c
    LEFT JOIN `online_journal_lines` jl ON c.`id` = jl.`account_id`
    LEFT JOIN `online_journal_entries` je ON jl.`journal_entry_id` = je.`id` AND je.`is_reversed` = 0
    WHERE c.`account_code` IN ('1021', '1022', '1023', '1024')
    GROUP BY c.`account_code`, c.`account_name`
")->fetchAll(PDO::FETCH_ASSOC);

$clearingSummary = [
    'gateway' => 0.00,
    'cod'     => 0.00,
    'koko'    => 0.00,
    'bank'    => 0.00
];
foreach ($clearingRows as $cr) {
    if ($cr['account_code'] === '1021') $clearingSummary['gateway'] = (float)$cr['clearing_balance'];
    if ($cr['account_code'] === '1022') $clearingSummary['cod'] = (float)$cr['clearing_balance'];
    if ($cr['account_code'] === '1023') $clearingSummary['koko'] = (float)$cr['clearing_balance'];
    if ($cr['account_code'] === '1024') $clearingSummary['bank'] = (float)$cr['clearing_balance'];
}

View::renderOnline('online/accounting', [
    'user'            => $user,
    'csrfToken'       => $csrfToken,
    'tab'             => $tab,
    'tabData'         => $tabData,
    'accounts'        => $accounts,
    'bankAccounts'    => $bankAccounts,
    'clearingSummary' => $clearingSummary
], $pageTitle);
