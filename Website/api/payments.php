<?php
/**
 * Curtiss POS - Storefront Customer Payments API
 * Stage 07: Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../../POS/core/OnlinePayment.php';
require_once __DIR__ . '/../../POS/core/OnlineOrder.php';
require_once __DIR__ . '/../../POS/core/Database.php';

$customer = WebAuth::getCustomer();
$customerId = $customer ? (int)$customer['id'] : null;

// Support both JSON payloads and multipart/form-data for file uploads
$action = $_POST['action'] ?? '';
$csrfToken = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

if (empty($action) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $jsonData = json_decode($rawInput, true);
    if (is_array($jsonData)) {
        $action = $jsonData['action'] ?? '';
        $csrfToken = $jsonData['csrf_token'] ?? $csrfToken;
        $_POST = array_merge($_POST, $jsonData);
    }
}

// -------------------------------------------------------------------------
// POST ACTIONS
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!WebAuth::verifyCsrfToken($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh the page.']);
        exit();
    }

    switch ($action) {
        // Upload Customer Bank Deposit Slip
        case 'upload_slip':
            $orderId = (int)($_POST['order_id'] ?? 0);
            $orderNumber = trim((string)($_POST['order_number'] ?? ''));

            if ($orderId <= 0 && $orderNumber !== '') {
                $db = Database::getInstance()->getConnection();
                $st = $db->prepare("SELECT `id`, `customer_id` FROM `online_orders` WHERE `order_number` = :ord LIMIT 1");
                $st->execute([':ord' => $orderNumber]);
                $oRow = $st->fetch(PDO::FETCH_ASSOC);
                if ($oRow) {
                    $orderId = (int)$oRow['id'];
                }
            }

            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Valid Order ID or Order Number is required.']);
                exit();
            }

            // Verify order ownership if customer is logged in or order has customer_id
            $order = OnlineOrder::getOrder($orderId);
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Order not found.']);
                exit();
            }

            if (!empty($order['customer_id'])) {
                if (!$customerId || (int)$order['customer_id'] !== $customerId) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Unauthorized access to this order.']);
                    exit();
                }
            }

            if (!isset($_FILES['slip_file'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No receipt file was selected. Please attach a JPG, PNG, or PDF proof.']);
                exit();
            }

            $res = OnlinePayment::uploadBankSlip($orderId, $_FILES['slip_file'], $customerId);
            echo json_encode($res);
            break;

        // Initialize Gateway or KOKO Payment
        case 'init_gateway':
            $orderId = (int)($_POST['order_id'] ?? 0);
            $provider = trim((string)($_POST['provider'] ?? 'mock'));

            if ($orderId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Valid Order ID is required.']);
                exit();
            }

            $order = OnlineOrder::getOrder($orderId);
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Order not found.']);
                exit();
            }

            if (!empty($order['customer_id'])) {
                if (!$customerId || (int)$order['customer_id'] !== $customerId) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Unauthorized access to this order.']);
                    exit();
                }
            }

            $res = OnlinePayment::initializeGatewayPayment($orderId, $provider);
            echo json_encode($res);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid payment action requested.']);
            break;
    }
    exit();
}

// -------------------------------------------------------------------------
// GET QUERIES
// -------------------------------------------------------------------------
$action = $_GET['action'] ?? 'get_status';

switch ($action) {
    case 'get_status':
        $orderId = (int)($_GET['order_id'] ?? 0);
        $orderNumber = trim((string)($_GET['order_number'] ?? ''));

        if ($orderId <= 0 && $orderNumber !== '') {
            $db = Database::getInstance()->getConnection();
            $st = $db->prepare("SELECT `id`, `customer_id` FROM `online_orders` WHERE `order_number` = :ord LIMIT 1");
            $st->execute([':ord' => $orderNumber]);
            $oRow = $st->fetch(PDO::FETCH_ASSOC);
            if ($oRow) {
                $orderId = (int)$oRow['id'];
            }
        }

        if ($orderId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid Order ID or Order Number is required.']);
            exit();
        }

        $order = OnlineOrder::getOrder($orderId);
        if (!$order) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Order not found.']);
            exit();
        }

        if (!empty($order['customer_id'])) {
            if (!$customerId || (int)$order['customer_id'] !== $customerId) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Unauthorized access to this order.']);
                exit();
            }
        }

        $payments = OnlinePayment::getOrderPayments($orderId);
        $slips = OnlinePayment::getOrderBankSlips($orderId);

        echo json_encode([
            'success'        => true,
            'order_id'       => $orderId,
            'order_number'   => $order['order_number'],
            'order_status'   => $order['order_status'],
            'payment_status' => $order['payment_status'],
            'payment_method' => $order['payment_method'],
            'bank_slip_path' => $order['bank_slip_path'],
            'payments'       => $payments,
            'bank_slips'     => $slips
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid GET query action.']);
        break;
}
