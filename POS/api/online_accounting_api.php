<?php
/**
 * Curtiss POS - Online Store Accounting & Financial Management API
 * Stage 09: Online Store Chart of Accounts, Journals, Reconciliations & Dedicated Dashboard
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineAccounting.php';
require_once __DIR__ . '/../core/Audit.php';

// 1. Authenticate user session
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthenticated']);
    exit();
}

$user = Auth::user();

// 2. Enforce Online Store portal access boundary (Super Admin, Admin, Manager)
if (!OnlineContext::canAccess($user)) {
    http_response_code(403);
    Audit::log('ONLINE_ACCESS_DENIED', 'OnlineAccountingApi', null, null, [
        'user_id' => $user['id'] ?? null,
        'role_id' => $user['role_id'] ?? null
    ]);
    echo json_encode(['success' => false, 'message' => 'Access Denied: You do not have permission to manage Online Store financials.']);
    exit();
}

$actorName = $user['name'] ?? 'Staff User';

// -----------------------------------------------------------------------------
// POST MUTATION ACTIONS
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $action = $data['action'] ?? '';
    $csrfToken = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    // CSRF validation
    $sessionCsrf = $_SESSION['csrf_token'] ?? '';
    if (empty($csrfToken) || !hash_equals($sessionCsrf, $csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token.']);
        exit();
    }

    switch ($action) {
        case 'create_journal':
            $entryData = [
                'entry_date'   => $data['entry_date'] ?? date('Y-m-d'),
                'source_type'  => $data['source_type'] ?? 'manual',
                'reference_no' => $data['reference_no'] ?? null,
                'description'  => $data['description'] ?? 'Manual Online Journal'
            ];
            $lines = $data['lines'] ?? [];
            $res = OnlineAccounting::createJournalEntry($entryData, $lines, $actorName);
            echo json_encode($res);
            break;

        case 'reverse_journal':
            $entryId = (int)($data['entry_id'] ?? 0);
            $reason = trim((string)($data['reason'] ?? ''));
            if ($entryId <= 0 || $reason === '') {
                echo json_encode(['success' => false, 'message' => 'Valid entry ID and mandatory reversal reason are required.']);
                exit();
            }
            $res = OnlineAccounting::reverseJournalEntry($entryId, $reason, $actorName);
            echo json_encode($res);
            break;

        case 'record_expense':
            $res = OnlineAccounting::recordExpense($data, $actorName);
            echo json_encode($res);
            break;

        case 'settle_gateway':
            $bankId = (int)($data['bank_account_id'] ?? 0);
            $clearingCode = trim((string)($data['clearing_code'] ?? OnlineAccounting::CODE_GATEWAY_CLEARING));
            $gross = (float)($data['gross_amount'] ?? 0.00);
            $fee = (float)($data['fee_amount'] ?? 0.00);
            $ref = trim((string)($data['reference_no'] ?? ''));

            if ($bankId <= 0 || $gross <= 0 || $ref === '') {
                echo json_encode(['success' => false, 'message' => 'Bank account, settlement gross amount, and reference number are required.']);
                exit();
            }

            $res = OnlineAccounting::postGatewaySettlement($bankId, $clearingCode, $gross, $fee, $ref, $actorName);
            echo json_encode($res);
            break;

        case 'settle_cod':
            $bankId = (int)($data['bank_account_id'] ?? 0);
            $gross = (float)($data['gross_amount'] ?? 0.00);
            $fee = (float)($data['courier_fee'] ?? 0.00);
            $ref = trim((string)($data['reference_no'] ?? ''));
            $notes = trim((string)($data['notes'] ?? ''));

            if ($bankId <= 0 || $gross <= 0 || $ref === '') {
                echo json_encode(['success' => false, 'message' => 'Bank account, gross COD amount, and remittance reference number are required.']);
                exit();
            }

            $res = OnlineAccounting::postCodRemittance($bankId, $gross, $fee, $ref, $notes, $actorName);
            echo json_encode($res);
            break;

        case 'reconcile_bank':
            $bankId = (int)($data['bank_account_id'] ?? 0);
            $sDate = trim((string)($data['statement_date'] ?? date('Y-m-d')));
            $endBal = (float)($data['statement_ending_balance'] ?? 0.00);
            $txIds = is_array($data['cleared_transaction_ids'] ?? null) ? $data['cleared_transaction_ids'] : [];
            $notes = trim((string)($data['notes'] ?? ''));

            if ($bankId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Valid bank account is required.']);
                exit();
            }

            $res = OnlineAccounting::createBankReconciliation($bankId, $sDate, $endBal, $txIds, $notes, $actorName);
            echo json_encode($res);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Invalid POST action '{$action}'."]);
            break;
    }
    exit();
}

// -----------------------------------------------------------------------------
// GET QUERY ACTIONS
// -----------------------------------------------------------------------------
$action = $_GET['action'] ?? 'get_dashboard_metrics';

switch ($action) {
    case 'get_dashboard_metrics':
        $metrics = OnlineAccounting::getDashboardMetrics();
        echo json_encode(['success' => true, 'metrics' => $metrics]);
        break;

    case 'get_coa':
        $accounts = OnlineAccounting::getAllAccounts();
        echo json_encode(['success' => true, 'accounts' => $accounts]);
        break;

    case 'get_bank_accounts':
        $banks = OnlineAccounting::getBankAccounts();
        echo json_encode(['success' => true, 'bank_accounts' => $banks]);
        break;

    case 'get_bank_transactions':
        $bankId = (int)($_GET['bank_account_id'] ?? 0);
        if ($bankId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Bank account ID is required.']);
            exit();
        }
        $filters = [
            'unreconciled_only' => !empty($_GET['unreconciled_only']),
            'start_date'        => $_GET['start_date'] ?? null,
            'end_date'          => $_GET['end_date'] ?? null
        ];
        $txs = OnlineAccounting::getBankTransactions($bankId, $filters);
        echo json_encode(['success' => true, 'transactions' => $txs]);
        break;

    case 'get_expenses':
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 25);
        $filters = [
            'category'   => $_GET['category'] ?? null,
            'start_date' => $_GET['start_date'] ?? null,
            'end_date'   => $_GET['end_date'] ?? null,
            'search'     => $_GET['search'] ?? null
        ];
        $res = OnlineAccounting::getExpenses($filters, $page, $limit);
        echo json_encode(array_merge(['success' => true], $res));
        break;

    case 'get_trial_balance':
        $asOf = !empty($_GET['as_of_date']) ? (string)$_GET['as_of_date'] : null;
        $tb = OnlineAccounting::getTrialBalance($asOf);
        echo json_encode(['success' => true, 'trial_balance' => $tb]);
        break;

    case 'get_income_statement':
        $start = !empty($_GET['start_date']) ? (string)$_GET['start_date'] : date('Y-01-01');
        $end = !empty($_GET['end_date']) ? (string)$_GET['end_date'] : date('Y-m-d');
        $is = OnlineAccounting::getIncomeStatement($start, $end);
        echo json_encode(['success' => true, 'income_statement' => $is]);
        break;

    case 'get_journal_entries':
        $db = Database::getInstance()->getConnection();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $where = ["1=1"];
        $params = [];

        if (!empty($_GET['source_type'])) {
            $where[] = "`source_type` = :stype";
            $params[':stype'] = $_GET['source_type'];
        }
        if (!empty($_GET['search'])) {
            $term = '%' . trim((string)$_GET['search']) . '%';
            $where[] = "(`entry_number` LIKE :s1 OR `description` LIKE :s2 OR `reference_no` LIKE :s3)";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
        }

        $whereSql = implode(' AND ', $where);
        $cntStmt = $db->prepare("SELECT COUNT(*) FROM `online_journal_entries` WHERE {$whereSql}");
        $cntStmt->execute($params);
        $totalItems = (int)$cntStmt->fetchColumn();

        $sql = "SELECT * FROM `online_journal_entries` WHERE {$whereSql} ORDER BY `entry_date` DESC, `id` DESC LIMIT :limit OFFSET :offset";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch lines for each entry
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

        echo json_encode([
            'success'     => true,
            'entries'     => $entries,
            'total_items' => $totalItems,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => (int)ceil($totalItems / $limit)
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Invalid action '{$action}'."]);
        break;
}
