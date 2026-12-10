<?php
/**
 * Curtiss POS - Banking & Bank Reconciliation API Endpoint (Stage 13)
 * Handles AJAX requests for Bank Accounts, Cash Deposits, Activity Register,
 * Bank Reconciliations, and Bank Adjustments.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Logger.php';
require_once __DIR__ . '/core/Banking.php';
require_once __DIR__ . '/core/CardMachine.php';

Auth::requireLogin();
$user = Auth::user();
$userId = (int)$user['id'];
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

$readActions = ['get_accounts', 'get_account', 'get_register', 'get_cheques', 'get_card_machines', 'get_card_machine', 'calculate_card_fee', 'get_transfers', 'get_transfer'];
if (Auth::isSpecialUser() && !in_array($action, $readActions, true)) {
    echo json_encode(['success' => false, 'message' => 'Permission denied: Special User is restricted from bank transactions and mutations.']);
    exit;
}

try {
    switch ($action) {

        case 'get_accounts':
            if (!Auth::hasPermission('view_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view bank accounts.']);
                exit;
            }
            $isDeletedView = (isset($_GET['view']) && $_GET['view'] === 'deleted') || (isset($_GET['deleted']) && $_GET['deleted'] === '1');
            $activeOnly = isset($_GET['all']) && $_GET['all'] === '1' ? false : true;
            $accounts = Banking::getBankAccounts($branchId, $activeOnly, $isDeletedView);
            echo json_encode(['success' => true, 'data' => $accounts]);
            break;

        case 'get_account':
            if (!Auth::hasPermission('view_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view bank accounts.']);
                exit;
            }
            $id = (int)($_GET['id'] ?? 0);
            $account = Banking::getBankAccount($id);
            if ($account) {
                echo json_encode(['success' => true, 'data' => $account]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Bank account not found.']);
            }
            break;

        case 'save_account':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to manage bank accounts.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $res = Banking::saveBankAccount($input, $userId);
            echo json_encode($res);
            break;

        case 'delete_account':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to delete bank accounts.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $res = Banking::deleteBankAccount($id, $userId);
            echo json_encode($res);
            break;

        case 'restore_account':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to restore bank accounts.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $res = Banking::restoreBankAccount($id, $userId);
            echo json_encode($res);
            break;

        case 'toggle_status':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to update bank account status.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $res = Banking::toggleAccountStatus($id, $userId);
            echo json_encode($res);
            break;

        case 'toggle_pos':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to update bank account POS settings.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            $res = Banking::toggleAccountPos($id, $userId);
            echo json_encode($res);
            break;

        case 'create_deposit':
            if (!Auth::hasPermission('make_bank_deposit')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to make cash deposits.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $res = Banking::createDeposit($input, $userId, $branchId);
            echo json_encode($res);
            break;

        case 'get_register':
            if (!Auth::hasPermission('view_bank_register')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view bank register.']);
                exit;
            }
            $bankAccountId = (int)($_GET['bank_account_id'] ?? 0);
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = (int)($_GET['limit'] ?? 25);
            $filters = [
                'start_date' => $_GET['start_date'] ?? null,
                'end_date'   => $_GET['end_date'] ?? null,
                'search'     => $_GET['search'] ?? null
            ];
            $register = Banking::getBankRegister($bankAccountId, $filters, $page, $limit);
            echo json_encode(['success' => true, 'data' => $register]);
            break;

        case 'start_reconciliation':
            if (!Auth::hasPermission('manage_bank_reconciliation')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to manage bank reconciliation.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $res = Banking::startReconciliationSession($input, $userId);
            echo json_encode($res);
            break;

        case 'update_cleared_items':
            if (!Auth::hasPermission('manage_bank_reconciliation')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to manage bank reconciliation.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $reconciliationId = (int)($input['reconciliation_id'] ?? 0);
            $clearedLineIds = $input['cleared_line_ids'] ?? [];
            $res = Banking::updateClearedItems($reconciliationId, $clearedLineIds, $userId);
            echo json_encode($res);
            break;

        case 'post_adjustment':
            if (!Auth::hasPermission('post_bank_adjustment')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to post bank adjustments.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $bankAccountId = (int)($input['bank_account_id'] ?? 0);
            $res = Banking::postBankAdjustment($bankAccountId, $input, $userId);
            echo json_encode($res);
            break;

        case 'complete_reconciliation':
            if (!Auth::hasPermission('manage_bank_reconciliation')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to complete bank reconciliation.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $reconciliationId = (int)($input['reconciliation_id'] ?? 0);
            $res = Banking::completeReconciliation($reconciliationId, $userId);
            echo json_encode($res);
            break;

        case 'get_cheques':
            if (!Auth::hasPermission('view_bank_register')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view cheques register.']);
                exit;
            }
            $bankAccountId = (int)($_GET['bank_account_id'] ?? 0);
            $cheques = Banking::getChequesRegister($bankAccountId);
            echo json_encode(['success' => true, 'data' => $cheques]);
            break;

        case 'get_card_machines':
            if (!Auth::hasPermission('view_bank_accounts') && !Auth::hasPermission('pos.sell') && !Auth::hasPermission('pos_orders_create')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view card machines.']);
                exit;
            }
            $isDeletedView = (isset($_GET['view']) && $_GET['view'] === 'deleted') || (isset($_GET['deleted']) && $_GET['deleted'] === '1');
            $activeOnly = isset($_GET['active_only']) && $_GET['active_only'] === '1';
            $machines = CardMachine::getAll($branchId, $activeOnly, $isDeletedView);
            echo json_encode(['success' => true, 'data' => $machines]);
            break;

        case 'get_card_machine':
            if (!Auth::hasPermission('view_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view card machine.']);
                exit;
            }
            $id = (int)($_GET['id'] ?? 0);
            $machine = CardMachine::getById($id);
            if ($machine) {
                echo json_encode(['success' => true, 'data' => $machine]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Card machine not found.']);
            }
            break;

        case 'save_card_machine':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to manage card machines.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = !empty($input['id']) ? (int)$input['id'] : null;
            if ($id) {
                $res = CardMachine::update($id, $input, $userId);
            } else {
                $input['branch_id'] = $branchId;
                $res = CardMachine::create($input, $userId);
            }
            echo json_encode($res);
            break;

        case 'toggle_card_machine_status':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to manage card machines.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? 0);
            $res = CardMachine::toggleStatus($id, $userId);
            echo json_encode($res);
            break;

        case 'delete_card_machine':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to delete card machines.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? 0);
            $res = CardMachine::delete($id, $userId);
            echo json_encode($res);
            break;

        case 'restore_card_machine':
            if (!Auth::hasPermission('manage_bank_accounts')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to restore card machines.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? 0);
            $res = CardMachine::restore($id, $userId);
            echo json_encode($res);
            break;

        case 'calculate_card_fee':
            $machineId = (int)($_GET['machine_id'] ?? $_POST['machine_id'] ?? 0);
            $amount = (float)($_GET['amount'] ?? $_POST['amount'] ?? 0);
            $calc = CardMachine::calculateFee($machineId, $amount);
            echo json_encode($calc);
            break;

        case 'create_transfer':
            if (!Auth::hasPermission('create_bank_transfer')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to create bank transfers.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $res = Banking::createBankTransfer($input, $userId, $branchId);
            echo json_encode($res);
            break;

        case 'get_transfers':
            if (!Auth::hasPermission('view_bank_transfers')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view bank transfers.']);
                exit;
            }
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = (int)($_GET['limit'] ?? 25);
            $filters = [
                'start_date'      => !empty($_GET['start_date']) ? $_GET['start_date'] : null,
                'end_date'        => !empty($_GET['end_date']) ? $_GET['end_date'] : null,
                'bank_account_id' => !empty($_GET['bank_account_id']) ? (int)$_GET['bank_account_id'] : null,
                'status'          => !empty($_GET['status']) ? trim($_GET['status']) : null,
                'search'          => !empty($_GET['search']) ? trim($_GET['search']) : null
            ];
            $filterBranchId = isset($_GET['branch_id']) && $_GET['branch_id'] !== '' ? (int)$_GET['branch_id'] : $branchId;
            $transfers = Banking::getBankTransfers($filters, $page, $limit, $filterBranchId);
            echo json_encode(['success' => true, 'data' => $transfers]);
            break;

        case 'get_transfer':
            if (!Auth::hasPermission('view_bank_transfers')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view bank transfer details.']);
                exit;
            }
            $id = (int)($_GET['id'] ?? 0);
            $transfer = Banking::getBankTransfer($id);
            if ($transfer) {
                echo json_encode(['success' => true, 'data' => $transfer]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Bank transfer not found.']);
            }
            break;

        case 'reverse_transfer':
            if (!Auth::hasPermission('reverse_bank_transfer')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to reverse bank transfers.']);
                exit;
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? $input['transfer_id'] ?? 0);
            $reason = trim($input['reason'] ?? $input['reversal_reason'] ?? '');
            $res = Banking::reverseBankTransfer($id, $reason, $userId);
            echo json_encode($res);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid or unknown API action.']);
            break;
    }
} catch (Throwable $e) {
    Logger::error("API error in banking_api.php [action={$action}]: " . $e->getMessage(), $e);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
