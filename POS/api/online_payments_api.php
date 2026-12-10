<?php
/**
 * Curtiss POS - Administrative Online Payments Management API
 * Stage 07: Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlinePayment.php';
require_once __DIR__ . '/../core/OnlineOrder.php';
require_once __DIR__ . '/../core/Audit.php';

// Enforce authentication & online store permissions
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthenticated']);
    exit();
}

$user = Auth::user();
if (!OnlineContext::canAccess($user)) {
    http_response_code(403);
    Audit::log('ONLINE_ACCESS_DENIED', 'OnlinePaymentsApi', null, null, [
        'user_id' => $user['id'] ?? null,
        'role_id' => $user['role_id'] ?? null
    ]);
    echo json_encode(['success' => false, 'message' => 'Access Denied: You do not have permission to manage Online Store payments.']);
    exit();
}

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

    $actorName = $user['name'] ?? 'Admin Staff';

    switch ($action) {
        // Approve Bank Deposit Slip
        case 'approve_slip':
            $slipId = (int)($data['slip_id'] ?? 0);
            if ($slipId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Valid slip ID is required.']);
                exit();
            }

            $res = OnlinePayment::approveBankSlip($slipId, $actorName);
            echo json_encode($res);
            break;

        // Reject Bank Deposit Slip (Mandatory rejection reason required)
        case 'reject_slip':
            $slipId = (int)($data['slip_id'] ?? 0);
            $reason = trim((string)($data['reason'] ?? ''));

            if ($slipId <= 0 || $reason === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Valid slip ID and a mandatory rejection reason are required.']);
                exit();
            }

            $res = OnlinePayment::rejectBankSlip($slipId, $reason, $actorName);
            echo json_encode($res);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
            break;
    }
    exit();
}

// -------------------------------------------------------------------------
// GET QUERIES
// -------------------------------------------------------------------------
$action = $_GET['action'] ?? 'list_pending';

switch ($action) {
    case 'list_pending':
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 25)));
        $slips = OnlinePayment::getPendingBankSlips($page, $limit);
        echo json_encode(['success' => true, 'slips' => $slips]);
        break;

    case 'get_order_payments':
        $orderId = (int)($_GET['order_id'] ?? 0);
        if ($orderId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid Order ID is required.']);
            exit();
        }

        $payments = OnlinePayment::getOrderPayments($orderId);
        $slips = OnlinePayment::getOrderBankSlips($orderId);
        echo json_encode([
            'success'  => true,
            'payments' => $payments,
            'slips'    => $slips
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid GET query action.']);
        break;
}
