<?php
/**
 * Curtiss POS - Administrative Online Orders Management API
 * Stage 06: Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineOrder.php';
require_once __DIR__ . '/../core/OnlineFulfillment.php';
require_once __DIR__ . '/../core/Audit.php';

// Authenticate session and enforce backend access (Super Admin, Admin, Manager)
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthenticated']);
    exit();
}

$user = Auth::user();
if (!OnlineContext::canAccess($user)) {
    http_response_code(403);
    Audit::log('ONLINE_ACCESS_DENIED', 'OnlineOrdersApi', null, null, [
        'user_id' => $user['id'] ?? null,
        'role_id' => $user['role_id'] ?? null
    ]);
    echo json_encode(['success' => false, 'message' => 'Access Denied: You do not have permission to manage Online Store orders.']);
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

    switch ($action) {
        case 'cancel_order':
            $orderId = (int)($data['order_id'] ?? 0);
            $reason = trim((string)($data['reason'] ?? ''));

            if ($orderId <= 0 || $reason === '') {
                echo json_encode(['success' => false, 'message' => 'Order ID and mandatory cancellation reason are required.']);
                exit();
            }

            $actorName = $user['name'] ?? 'Staff User';
            $res = OnlineOrder::cancelOrder($orderId, $reason, "Admin: " . $actorName);
            echo json_encode($res);
            break;

        case 'pack_order':
            $orderId = (int)($data['order_id'] ?? 0);
            if ($orderId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Valid Order ID is required.']);
                exit();
            }
            $actorName = $user['name'] ?? 'Staff User';
            $res = OnlineFulfillment::packOrder($orderId, $actorName);
            echo json_encode($res);
            break;

        case 'dispatch_order':
            $orderId = (int)($data['order_id'] ?? 0);
            if ($orderId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Valid Order ID is required.']);
                exit();
            }
            $actorName = $user['name'] ?? 'Staff User';
            $res = OnlineFulfillment::dispatchOrder($orderId, $data, $actorName);
            echo json_encode($res);
            break;

        case 'deliver_order':
            $orderId = (int)($data['order_id'] ?? 0);
            if ($orderId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Valid Order ID is required.']);
                exit();
            }
            $actorName = $user['name'] ?? 'Staff User';
            $res = OnlineFulfillment::deliverOrder($orderId, $data, $actorName);
            echo json_encode($res);
            break;

        case 'remit_cod':
            $shipmentId = (int)($data['shipment_id'] ?? 0);
            if ($shipmentId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Valid Shipment ID is required.']);
                exit();
            }
            $actorName = $user['name'] ?? 'Staff User';
            $notes = !empty($data['notes']) ? (string)$data['notes'] : null;
            $res = OnlineFulfillment::remitCodPayment($shipmentId, $actorName, $notes);
            echo json_encode($res);
            break;

        case 'create_return':
            $orderId = (int)($data['order_id'] ?? 0);
            $reason = trim((string)($data['reason'] ?? ''));
            if ($orderId <= 0 || $reason === '') {
                echo json_encode(['success' => false, 'message' => 'Order ID and mandatory return reason are required.']);
                exit();
            }
            $actorName = $user['name'] ?? 'Staff User';
            $res = OnlineFulfillment::createOrderReturn($orderId, $data, $actorName);
            echo json_encode($res);
            break;

        case 'release_expired':
            $released = OnlineOrder::releaseExpiredReservations();
            echo json_encode([
                'success'        => true,
                'released_count' => $released,
                'message'        => "Processed 3-day reservation check: {$released} expired reservation(s) released."
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
            break;
    }
    exit();
}

// GET queries
$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 25)));
        $filters = [
            'status'         => !empty($_GET['status']) ? trim($_GET['status']) : '',
            'payment_status' => !empty($_GET['payment_status']) ? trim($_GET['payment_status']) : '',
            'search'         => !empty($_GET['search']) ? trim($_GET['search']) : ''
        ];

        // Automatic run of expiry check before listing
        OnlineOrder::releaseExpiredReservations();

        $result = OnlineOrder::getOrders($filters, $page, $limit);
        $metrics = OnlineOrder::getOrderMetrics();

        echo json_encode([
            'success' => true,
            'data'    => $result,
            'metrics' => $metrics
        ]);
        break;

    case 'get':
        $orderId = (int)($_GET['id'] ?? 0);
        if ($orderId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid order ID.']);
            exit();
        }

        $order = OnlineOrder::getOrder($orderId);
        if (!$order) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Order not found.']);
            exit();
        }

        $order['shipment'] = OnlineFulfillment::getOrderShipment($orderId);
        $order['returns'] = OnlineFulfillment::getOrderReturns($orderId);

        echo json_encode(['success' => true, 'order' => $order]);
        break;

    case 'get_couriers':
        $couriers = OnlineFulfillment::getCouriers();
        echo json_encode(['success' => true, 'couriers' => $couriers]);
        break;

    case 'get_shipment':
        $orderId = (int)($_GET['order_id'] ?? 0);
        $shipment = OnlineFulfillment::getOrderShipment($orderId);
        echo json_encode(['success' => true, 'shipment' => $shipment]);
        break;

    case 'get_returns':
        $orderId = (int)($_GET['order_id'] ?? 0);
        $returns = OnlineFulfillment::getOrderReturns($orderId);
        echo json_encode(['success' => true, 'returns' => $returns]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
        break;
}
