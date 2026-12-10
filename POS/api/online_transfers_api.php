<?php
/**
 * Curtiss POS - Online Stock Transfers & Inventory API
 * Stage 04: REST-like AJAX API for Physical-to-Online Transfers, Lots, In-Transit and Online Balances
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineTransfer.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Enforce Authentication
if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.'], JSON_UNESCAPED_SLASHES);
    exit();
}

// 2. Enforce Transfer Management Permissions (Super Admin, Admin, Manager have equal full operational access)
if (!OnlineContext::canManageTransfers()) {
    OnlineContext::logUnauthorizedAccess('ONLINE_TRANSFER_API_DENIED');
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Permission denied: Requires Super Admin, Admin, or Manager role.'], JSON_UNESCAPED_SLASHES);
    exit();
}

// 3. Resolve Request Data & Action
$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
$data = is_array($jsonInput) ? $jsonInput : $_POST;
$action = trim($_GET['action'] ?? ($data['action'] ?? ''));

if ($action === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Action parameter is required.'], JSON_UNESCAPED_SLASHES);
    exit();
}

// 4. CSRF Check for Mutating Actions
$mutatingActions = [
    'create_transfer',
    'approve_transfer',
    'dispatch_transfer',
    'receive_transfer',
    'cancel_transfer',
];

if (in_array($action, $mutatingActions, true) || $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (in_array($action, $mutatingActions, true)) {
        $csrfToken = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
        if (empty($csrfToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Security token invalid or expired (CSRF).'], JSON_UNESCAPED_SLASHES);
            exit();
        }
    }
}

$user = Auth::user();
$userId = (int)($user['id'] ?? ($_SESSION['user_id'] ?? 1));

try {
    switch ($action) {
        // =====================================================================
        // TRANSFERS LIST & DETAILS
        // =====================================================================
        case 'get_transfers':
            $filters = [
                'status'           => $_GET['status'] ?? ($data['status'] ?? ''),
                'source_branch_id' => $_GET['source_branch_id'] ?? ($data['source_branch_id'] ?? ''),
                'search'           => $_GET['search'] ?? ($data['search'] ?? ''),
                'limit'            => $_GET['limit'] ?? ($data['limit'] ?? 25),
                'offset'           => $_GET['offset'] ?? ($data['offset'] ?? 0),
            ];
            $result = OnlineTransfer::getTransfers($filters);
            echo json_encode(array_merge(['success' => true], $result), JSON_UNESCAPED_SLASHES);
            break;

        case 'get_transfer':
            $trfId = (int)($_GET['id'] ?? ($data['id'] ?? 0));
            if ($trfId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Transfer ID is required.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $trf = OnlineTransfer::getTransfer($trfId);
            if (!$trf) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Transfer not found.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            echo json_encode(['success' => true, 'transfer' => $trf], JSON_UNESCAPED_SLASHES);
            break;

        case 'get_source_lots':
            $branchId = (int)($_GET['branch_id'] ?? ($data['branch_id'] ?? 0));
            $search = $_GET['search'] ?? ($data['search'] ?? null);
            if ($branchId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Source branch ID is required.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $lots = OnlineTransfer::getSourceBranchLots($branchId, $search);
            echo json_encode(['success' => true, 'lots' => $lots], JSON_UNESCAPED_SLASHES);
            break;

        case 'get_online_catalog':
            $catalog = OnlineTransfer::getOnlineTargetCatalog();
            echo json_encode(['success' => true, 'catalog' => $catalog], JSON_UNESCAPED_SLASHES);
            break;

        // =====================================================================
        // TRANSFER LIFECYCLE MUTATIONS
        // =====================================================================
        case 'create_transfer':
            $result = OnlineTransfer::createTransfer($data, $userId);
            if (!$result['success']) {
                http_response_code(422);
            }
            echo json_encode($result, JSON_UNESCAPED_SLASHES);
            break;

        case 'approve_transfer':
            $trfId = (int)($data['transfer_id'] ?? 0);
            if ($trfId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Transfer ID is required.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $result = OnlineTransfer::approveTransfer($trfId, $userId);
            if (!$result['success']) {
                http_response_code(422);
            }
            echo json_encode($result, JSON_UNESCAPED_SLASHES);
            break;

        case 'dispatch_transfer':
            $trfId = (int)($data['transfer_id'] ?? 0);
            if ($trfId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Transfer ID is required.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $result = OnlineTransfer::dispatchTransfer($trfId, $userId);
            if (!$result['success']) {
                http_response_code(422);
            }
            echo json_encode($result, JSON_UNESCAPED_SLASHES);
            break;

        case 'receive_transfer':
            $trfId = (int)($data['transfer_id'] ?? 0);
            if ($trfId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Transfer ID is required.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $result = OnlineTransfer::receiveTransfer($trfId, $data, $userId);
            if (!$result['success']) {
                http_response_code(422);
            }
            echo json_encode($result, JSON_UNESCAPED_SLASHES);
            break;

        case 'cancel_transfer':
            $trfId = (int)($data['transfer_id'] ?? 0);
            $reason = trim((string)($data['reason'] ?? 'Cancelled by user'));
            if ($trfId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Transfer ID is required.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $result = OnlineTransfer::cancelTransfer($trfId, $reason, $userId);
            if (!$result['success']) {
                http_response_code(422);
            }
            echo json_encode($result, JSON_UNESCAPED_SLASHES);
            break;

        // =====================================================================
        // ONLINE INVENTORY & LOT BALANCES
        // =====================================================================
        case 'get_online_inventory':
            $filters = [
                'search' => $_GET['search'] ?? ($data['search'] ?? ''),
            ];
            $inv = OnlineTransfer::getOnlineInventory($filters);
            echo json_encode(['success' => true, 'inventory' => $inv], JSON_UNESCAPED_SLASHES);
            break;

        case 'get_online_lots':
            $filters = [
                'search' => $_GET['search'] ?? ($data['search'] ?? ''),
                'status' => $_GET['status'] ?? ($data['status'] ?? ''),
            ];
            $lots = OnlineTransfer::getOnlineLots($filters);
            echo json_encode(['success' => true, 'lots' => $lots], JSON_UNESCAPED_SLASHES);
            break;

        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => "Unknown action '{$action}'."], JSON_UNESCAPED_SLASHES);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()], JSON_UNESCAPED_SLASHES);
}
