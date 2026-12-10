<?php
/**
 * Curtiss POS - Storefront Cart API
 * Stage 06: Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../../POS/core/OnlineOrder.php';

$customer = WebAuth::getCustomer();
$customerId = $customer ? (int)$customer['id'] : null;
$sessionToken = WebAuth::getToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $action = $data['action'] ?? '';
    $csrfToken = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (!WebAuth::verifyCsrfToken($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token. Please refresh the page.']);
        exit();
    }

    switch ($action) {
        case 'add':
            $productId = (int)($data['product_id'] ?? 0);
            $variantId = !empty($data['variant_id']) ? (int)$data['variant_id'] : null;
            $quantity = max(1, (int)($data['quantity'] ?? 1));

            $res = OnlineOrder::addToCart($customerId, $sessionToken, $productId, $variantId, $quantity);
            echo json_encode($res);
            break;

        case 'update':
            $cartItemId = (int)($data['cart_item_id'] ?? 0);
            $quantity = (int)($data['quantity'] ?? 1);

            $res = OnlineOrder::updateCartItem($customerId, $sessionToken, $cartItemId, $quantity);
            echo json_encode($res);
            break;

        case 'remove':
            $cartItemId = (int)($data['cart_item_id'] ?? 0);
            $res = OnlineOrder::removeFromCart($customerId, $sessionToken, $cartItemId);
            echo json_encode($res);
            break;

        case 'clear':
            OnlineOrder::clearCart($customerId, $sessionToken);
            echo json_encode(['success' => true, 'message' => 'Cart cleared.']);
            break;

        case 'calculate_delivery':
            $subtotal = (float)($data['subtotal'] ?? 0.00);
            $district = !empty($data['district']) ? trim((string)$data['district']) : null;
            $res = OnlineOrder::calculateDeliveryFee($subtotal, $district);
            echo json_encode(['success' => true, 'delivery' => $res]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
            break;
    }
    exit();
}

// GET cart details
$cart = OnlineOrder::getCart($customerId, $sessionToken);
echo json_encode(['success' => true, 'cart' => $cart]);
