<?php
/**
 * Curtiss POS - Storefront Customer Orders API
 * Stage 06: Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../../POS/core/OnlineOrder.php';
require_once __DIR__ . '/../../POS/core/OnlineCustomerProfile.php';

$customer = WebAuth::getCustomer();
$customerId = $customer ? (int)$customer['id'] : null;
$sessionToken = WebAuth::getToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $action = $data['action'] ?? 'create_order';
    $csrfToken = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (!WebAuth::verifyCsrfToken($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token. Please refresh the page.']);
        exit();
    }

    switch ($action) {
        case 'create_order':
            // If customer is logged in, attach customer details
            $cname = trim($data['customer_name'] ?? ($customer['name'] ?? ''));
            $cphone = trim($data['customer_phone'] ?? ($customer['phone'] ?? ''));
            $cemail = trim($data['customer_email'] ?? ($customer['email'] ?? ''));

            if ($cname === '' || $cname === 'Online Customer') {
                $cname = trim($data['recipient_name'] ?? $cname);
            }

            // Retrieve items from cart if not provided explicitly
            $cart = OnlineOrder::getCart($customerId, $sessionToken);
            $items = [];
            foreach ($cart['items'] as $ci) {
                $items[] = [
                    'product_id'    => $ci['product_id'],
                    'variant_id'    => $ci['variant_id'],
                    'product_title' => $ci['product_name'],
                    'variant_title' => $ci['variant_id'] ? "Variant #{$ci['variant_id']}" : '',
                    'sku'           => $ci['sku'],
                    'unit_price'    => $ci['unit_price'],
                    'quantity'      => $ci['quantity']
                ];
            }

            if (empty($items)) {
                echo json_encode(['success' => false, 'message' => 'Your cart is empty. Please add items before placing an order.']);
                exit();
            }

            $orderPayload = [
                'cart_id'          => $cart['cart_id'],
                'customer_id'      => $customerId,
                'customer_name'    => $cname,
                'customer_phone'   => $cphone,
                'customer_email'   => $cemail ?: null,
                'delivery_address' => trim($data['delivery_address'] ?? ''),
                'district'         => trim($data['district'] ?? ''),
                'city'             => trim($data['city'] ?? ''),
                'postal_code'      => trim($data['postal_code'] ?? ''),
                'payment_method'   => $data['payment_method'] ?? 'cod',
                'items'            => $items,
                'notes'            => trim($data['notes'] ?? '')
            ];

            $res = OnlineOrder::createOrder($orderPayload);
            if (!empty($res['success']) && !$customerId && !empty($res['order_id'])) {
                $_SESSION['last_guest_order_id'] = (int)$res['order_id'];
            }
            echo json_encode($res);
            break;

        case 'cancel_order':
            if (!$customerId) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Please sign in to cancel your order.']);
                exit();
            }

            $orderId = (int)($data['order_id'] ?? 0);
            $reason = trim((string)($data['reason'] ?? ''));

            // Ownership check
            $order = OnlineOrder::getOrder($orderId);
            if (!$order || (int)$order['customer_id'] !== $customerId) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Order not found or unauthorized access.']);
                exit();
            }

            $res = OnlineOrder::cancelOrder($orderId, $reason, "Customer: " . ($customer['name'] ?? $customer['phone']));
            echo json_encode($res);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
            break;
    }
    exit();
}

// GET order details
$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Order ID is required.']);
    exit();
}

$order = OnlineOrder::getOrder($orderId);
if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit();
}

// Ownership privacy boundary (IDOR protection):
if (!empty($order['customer_id'])) {
    if (!$customerId || (int)$order['customer_id'] !== $customerId) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. You do not have permission to view this order.']);
        exit();
    }
} else {
    if ((int)($_SESSION['last_guest_order_id'] ?? 0) !== (int)$order['id']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Please sign in or use order tracking with your phone number.']);
        exit();
    }
}

echo json_encode(['success' => true, 'order' => $order]);
