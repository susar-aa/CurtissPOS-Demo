<?php
/**
 * Curtiss POS - Stage 06 Automated CLI Test Suite
 * Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineOrder.php';
require_once __DIR__ . '/../core/Audit.php';

echo "============================================================\n";
echo " STAGE 06: CART, ORDERS & 3-DAY RESERVATIONS TEST SUITE\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();
$testsPassed = 0;
$testsFailed = 0;

function assertTest(bool $condition, string $message): void {
    global $testsPassed, $testsFailed;
    if ($condition) {
        echo "  [PASS] {$message}\n";
        $testsPassed++;
    } else {
        echo "  [FAIL] {$message}\n";
        $testsFailed++;
    }
}

// Track synthetic IDs for cleanup
$cleanupOrderIds = [];
$cleanupProductIds = [];
$cleanupCartIds = [];
$cleanupCustomerIds = [];

// Record physical baseline
$initialPhysicalInvCount = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
$initialPhysicalLotsCount = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

try {
    // -----------------------------------------------------------------
    // 1. Delivery Rule Engine & Deterministic Priority
    // -----------------------------------------------------------------
    echo "--- 1. Delivery Rule Engine & Deterministic Priority ---\n";

    // Set standard settings: default 450, threshold 10000, promo 0
    OnlineContext::setSetting('default_delivery_fee', '450.00');
    OnlineContext::setSetting('free_delivery_threshold', '10000.00');
    OnlineContext::setSetting('promo_free_delivery_enabled', '0');

    // Rule A: Under threshold -> standard flat fee 450.00
    $deliv1 = OnlineOrder::calculateDeliveryFee(4500.00);
    assertTest($deliv1['delivery_fee'] === 450.00, "Under threshold (LKR 4,500) applies standard flat fee (450.00)");
    assertTest($deliv1['rule_applied'] === 'standard_flat', "Rule identified as 'standard_flat'");
    assertTest($deliv1['qualifies_for_free'] === false, "qualifies_for_free is false");
    assertTest($deliv1['amount_needed_for_free'] === 5500.00, "Calculates amount needed for free delivery (LKR 5,500.00)");

    // Rule B: Exactly or above threshold -> free delivery (0.00)
    $deliv2 = OnlineOrder::calculateDeliveryFee(10000.00);
    assertTest($deliv2['delivery_fee'] === 0.00, "At threshold (LKR 10,000) applies free delivery (0.00)");
    assertTest($deliv2['rule_applied'] === 'free_threshold', "Rule identified as 'free_threshold'");
    assertTest($deliv2['qualifies_for_free'] === true, "qualifies_for_free is true");

    $deliv3 = OnlineOrder::calculateDeliveryFee(15000.00);
    assertTest($deliv3['delivery_fee'] === 0.00, "Above threshold (LKR 15,000) applies free delivery (0.00)");

    // Rule C: Promotional Free Delivery Override (Priority 1)
    OnlineContext::setSetting('promo_free_delivery_enabled', '1');
    $delivPromo = OnlineOrder::calculateDeliveryFee(2500.00);
    assertTest($delivPromo['delivery_fee'] === 0.00, "Promotional free delivery overrides standard fee even for small orders (LKR 2,500)");
    assertTest($delivPromo['rule_applied'] === 'promotional_free', "Rule identified as 'promotional_free'");

    // Restore promo setting
    OnlineContext::setSetting('promo_free_delivery_enabled', '0');

    // -----------------------------------------------------------------
    // 2. Synthetic Test Product & Online Inventory Setup
    // -----------------------------------------------------------------
    echo "\n--- 2. Online Product & Stock Inventory Fixtures ---\n";

    $db->prepare("
        INSERT INTO `online_products` (
            `title`, `name`, `slug`, `brand_id`, `category_id`, `main_category_id`, `selling_price`, `cost_price`, `barcode`, `status`, `created_at`
        ) VALUES (
            'Stage 06 Test Baby Stroller', 'Stage 06 Test Baby Stroller', 'stage-06-test-stroller', 1, 1, 1, 12500.00, 8500.00, 'SKU-STG6-STROLLER', 'active', NOW()
        )
    ")->execute();
    $testProdId = (int)$db->lastInsertId();
    $cleanupProductIds[] = $testProdId;

    // Seed online_inventory with 10 units in stock, 0 reserved
    $db->prepare("
        INSERT INTO `online_inventory` (
            `online_product_id`, `online_variant_id`, `quantity`, `reserved_quantity`, `in_transit_quantity`, `created_at`
        ) VALUES (
            :pid, NULL, 10.00, 0.00, 0.00, NOW()
        )
    ")->execute([':pid' => $testProdId]);

    $avail = OnlineOrder::getAvailableStock($testProdId, null);
    assertTest($avail === 10.00, "Initial available online stock is 10.00 units");

    // -----------------------------------------------------------------
    // 3. Cart Operations & Stock Validation
    // -----------------------------------------------------------------
    echo "\n--- 3. Cart Operations & Oversell Prevention ---\n";

    $testSessionToken = 'test_sess_' . bin2hex(random_bytes(16));

    // Add within stock limit: 2 units
    $addRes1 = OnlineOrder::addToCart(null, $testSessionToken, $testProdId, null, 2);
    assertTest($addRes1['success'] === true, "Added 2 units to cart successfully");
    $cartId = (int)$addRes1['cart_id'];
    $cleanupCartIds[] = $cartId;

    // Verify cart contents
    $cartDetails = OnlineOrder::getCart(null, $testSessionToken);
    assertTest($cartDetails['total_items'] === 2, "Cart total items count is 2");
    assertTest($cartDetails['subtotal'] === 25000.00, "Cart subtotal is LKR 25,000.00 (2 × 12,500)");
    assertTest($cartDetails['delivery']['delivery_fee'] === 0.00, "Cart qualifies for free delivery (subtotal > 10,000)");

    // Attempt to add more than remaining available stock (e.g. 15 units when total is 10)
    $addOver = OnlineOrder::addToCart(null, $testSessionToken, $testProdId, null, 15);
    assertTest($addOver['success'] === false, "Adding 15 units (exceeding stock) is properly rejected");
    assertTest(str_contains($addOver['message'], 'available in stock'), "Error informs customer of remaining available units");

    // Update quantity in cart to 3
    $cartItemId = $cartDetails['items'][0]['cart_item_id'];
    $updateRes = OnlineOrder::updateCartItem(null, $testSessionToken, $cartItemId, 3);
    assertTest($updateRes['success'] === true, "Updated cart item quantity to 3");

    $cartUpdated = OnlineOrder::getCart(null, $testSessionToken);
    assertTest($cartUpdated['total_items'] === 3, "Cart item count is now 3");

    // -----------------------------------------------------------------
    // 4. Atomic Order Creation & 3-Day Stock Reservation
    // -----------------------------------------------------------------
    echo "\n--- 4. Atomic Order Creation & 3-Day Stock Reservation ---\n";

    $orderPayload = [
        'cart_id'          => $cartId,
        'customer_name'    => 'Saman Kumara',
        'customer_phone'   => '0775556677',
        'customer_email'   => 'saman@example.com',
        'delivery_address' => 'No. 45, Temple Road',
        'district'         => 'Kandy',
        'city'             => 'Kandy',
        'payment_method'   => 'cod',
        'notes'            => 'Please ring gate bell',
        'items'            => [
            [
                'product_id'    => $testProdId,
                'variant_id'    => null,
                'product_title' => 'Stage 06 Test Baby Stroller',
                'sku'           => 'SKU-STG6-STROLLER',
                'unit_price'    => 12500.00,
                'quantity'      => 3
            ]
        ]
    ];

    $orderRes = OnlineOrder::createOrder($orderPayload);
    if (!($orderRes['success'] ?? false)) {
        echo "CREATE ORDER ERROR: " . ($orderRes['message'] ?? 'Unknown') . "\n";
    }
    assertTest(($orderRes['success'] ?? false) === true, "Order created successfully");
    $testOrderId = (int)($orderRes['order_id'] ?? 0);
    $cleanupOrderIds[] = $testOrderId;

    assertTest(str_starts_with($orderRes['order_number'], 'ORD-ONL-'), "Order number starts with 'ORD-ONL-' ({$orderRes['order_number']})");
    assertTest($orderRes['total_amount'] === 37500.00, "Total amount is LKR 37,500.00");

    // Verify 3-day reservation in online_inventory
    $invAfterOrder = $db->query("SELECT `quantity`, `reserved_quantity` FROM `online_inventory` WHERE `online_product_id` = {$testProdId}")->fetch(PDO::FETCH_ASSOC);
    assertTest((float)$invAfterOrder['reserved_quantity'] === 3.00, "Online inventory reserved_quantity atomically incremented to 3.00");
    assertTest((float)$invAfterOrder['quantity'] === 10.00, "Online inventory physical quantity remains 10.00 (not decremented until fulfillment)");

    $availAfterOrder = OnlineOrder::getAvailableStock($testProdId, null);
    assertTest($availAfterOrder === 7.00, "Available stock correctly reduced to 7.00 (10.00 - 3.00 reserved)");

    // Verify online_stock_reservations record
    $resRecord = $db->query("SELECT * FROM `online_stock_reservations` WHERE `order_id` = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    assertTest(!empty($resRecord), "Stock reservation record created in `online_stock_reservations`");
    assertTest($resRecord['status'] === 'active', "Reservation status is 'active'");
    assertTest((float)$resRecord['quantity'] === 3.00, "Reserved quantity is 3.00");

    $reservedUntil = strtotime($resRecord['reserved_until']);
    $expectedUntil = strtotime('+3 days');
    assertTest(abs($reservedUntil - $expectedUntil) < 120, "Reservation window is configured for 3 days ({$resRecord['reserved_until']})");

    // Verify snapshots in online_order_items
    $itemSnap = $db->query("SELECT * FROM `online_order_items` WHERE `order_id` = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    assertTest($itemSnap['product_title'] === 'Stage 06 Test Baby Stroller', "Product title snapshot stored: '{$itemSnap['product_title']}'");
    assertTest((float)$itemSnap['unit_price'] === 12500.00, "Unit price snapshot stored: LKR 12,500.00");
    assertTest((float)$itemSnap['unit_cost'] === 8500.00, "Lot-traceable unit cost snapshot stored: LKR 8,500.00");

    // Verify initial status history
    $histRecord = $db->query("SELECT * FROM `online_order_status_history` WHERE `order_id` = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    assertTest($histRecord['status_to'] === 'processing', "Initial status recorded in status history as 'processing'");

    // -----------------------------------------------------------------
    // 5. Concurrent / Oversell Protection
    // -----------------------------------------------------------------
    echo "\n--- 5. Concurrent / Oversell Protection ---\n";

    // Attempt to order 8 units when only 7 are available (10 total - 3 reserved = 7)
    $excessOrderPayload = [
        'customer_name'    => 'Other Customer',
        'customer_phone'   => '0771112233',
        'delivery_address' => 'No. 99, Galle Road',
        'district'         => 'Colombo',
        'city'             => 'Colombo',
        'payment_method'   => 'cod',
        'items'            => [
            [
                'product_id'    => $testProdId,
                'variant_id'    => null,
                'product_title' => 'Stage 06 Test Baby Stroller',
                'unit_price'    => 12500.00,
                'quantity'      => 8
            ]
        ]
    ];

    $excessRes = OnlineOrder::createOrder($excessOrderPayload);
    assertTest($excessRes['success'] === false, "Order for 8 units (when only 7 available) is rejected");
    assertTest(str_contains($excessRes['message'], 'Insufficient online stock'), "Error message explicitly indicates insufficient stock");

    // Confirm inventory was not corrupted
    $invAfterExcess = $db->query("SELECT `reserved_quantity` FROM `online_inventory` WHERE `online_product_id` = {$testProdId}")->fetch(PDO::FETCH_ASSOC);
    assertTest((float)$invAfterExcess['reserved_quantity'] === 3.00, "Reserved quantity preserved at 3.00 (transaction rolled back safely)");

    // -----------------------------------------------------------------
    // 6. 3-Day Reservation Expiry & Safe Release
    // -----------------------------------------------------------------
    echo "\n--- 6. 3-Day Reservation Expiry & Safe Release ---\n";

    // Artificially backdate the reservation to 1 hour in the past
    $db->prepare("
        UPDATE `online_stock_reservations`
        SET `reserved_until` = DATE_SUB(NOW(), INTERVAL 1 HOUR)
        WHERE `order_id` = :oid
    ")->execute([':oid' => $testOrderId]);

    // Run expiration check
    $releasedCount = OnlineOrder::releaseExpiredReservations();
    assertTest($releasedCount === 1, "releaseExpiredReservations() identified and released 1 expired reservation");

    // Verify reservation status changed to released
    $resExpired = $db->query("SELECT * FROM `online_stock_reservations` WHERE `order_id` = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    assertTest($resExpired['status'] === 'released', "Reservation status changed to 'released'");
    assertTest($resExpired['release_reason'] === '3_day_reservation_expired', "Release reason recorded as '3_day_reservation_expired'");

    // Verify online inventory reserved_quantity restored to 0
    $invAfterExpiry = $db->query("SELECT `reserved_quantity` FROM `online_inventory` WHERE `online_product_id` = {$testProdId}")->fetch(PDO::FETCH_ASSOC);
    assertTest((float)$invAfterExpiry['reserved_quantity'] === 0.00, "Online inventory reserved_quantity safely decremented back to 0.00");

    $availAfterExpiry = OnlineOrder::getAvailableStock($testProdId, null);
    assertTest($availAfterExpiry === 10.00, "Available stock fully restored to 10.00 units");

    // Verify order was marked cancelled
    $ordExpired = $db->query("SELECT `order_status` FROM `online_orders` WHERE `id` = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    assertTest($ordExpired['order_status'] === 'cancelled', "Unpaid order marked as 'cancelled' upon reservation expiry");

    // -----------------------------------------------------------------
    // 7. Pre-Dispatch Order Cancellation with Mandatory Reason
    // -----------------------------------------------------------------
    echo "\n--- 7. Pre-Dispatch Cancellation & Safe Release ---\n";

    // Create a new order for 4 units
    $order2Payload = [
        'customer_name'    => 'Anura Silva',
        'customer_phone'   => '0712223344',
        'delivery_address' => 'No. 88, Lake Road',
        'district'         => 'Kandy',
        'city'             => 'Kandy',
        'payment_method'   => 'cod',
        'items'            => [
            [
                'product_id'    => $testProdId,
                'variant_id'    => null,
                'product_title' => 'Stage 06 Test Baby Stroller',
                'unit_price'    => 12500.00,
                'quantity'      => 4
            ]
        ]
    ];

    $order2Res = OnlineOrder::createOrder($order2Payload);
    $order2Id = (int)$order2Res['order_id'];
    $cleanupOrderIds[] = $order2Id;

    assertTest((float)OnlineOrder::getAvailableStock($testProdId, null) === 6.00, "Stock reserved for Order 2 (Available: 6.00)");

    // Cancellation without reason should be rejected
    $cancelNoReason = OnlineOrder::cancelOrder($order2Id, '');
    assertTest($cancelNoReason['success'] === false, "Cancellation without reason is rejected");

    // Cancellation with mandatory reason
    $cancelSuccess = OnlineOrder::cancelOrder($order2Id, 'Customer called to cancel order before delivery', 'Staff: Chaminda');
    assertTest($cancelSuccess['success'] === true, "Pre-dispatch cancellation with reason succeeds");

    $ord2AfterCancel = $db->query("SELECT * FROM `online_orders` WHERE `id` = {$order2Id}")->fetch(PDO::FETCH_ASSOC);
    assertTest($ord2AfterCancel['order_status'] === 'cancelled', "Order status updated to 'cancelled'");
    assertTest($ord2AfterCancel['cancellation_reason'] === 'Customer called to cancel order before delivery', "Cancellation reason persisted on order header");

    $res2AfterCancel = $db->query("SELECT * FROM `online_stock_reservations` WHERE `order_id` = {$order2Id}")->fetch(PDO::FETCH_ASSOC);
    assertTest($res2AfterCancel['status'] === 'cancelled', "Reservation status updated to 'cancelled'");

    // Verify stock safely restored
    assertTest((float)OnlineOrder::getAvailableStock($testProdId, null) === 10.00, "All 4 reserved units safely returned to available online stock (10.00)");

    // -----------------------------------------------------------------
    // 8. Rejection of Cancellation for Dispatched Orders
    // -----------------------------------------------------------------
    echo "\n--- 8. Dispatched Order Cancellation Guard ---\n";

    // Create an order and artificially advance it to 'dispatched'
    $order3Payload = [
        'customer_name'    => 'Nimal Fernando',
        'customer_phone'   => '0779990011',
        'delivery_address' => 'No. 3, Beach Road',
        'district'         => 'Matara',
        'city'             => 'Matara',
        'payment_method'   => 'cod',
        'items'            => [
            [
                'product_id'    => $testProdId,
                'variant_id'    => null,
                'product_title' => 'Stage 06 Test Baby Stroller',
                'unit_price'    => 12500.00,
                'quantity'      => 2
            ]
        ]
    ];
    $order3Res = OnlineOrder::createOrder($order3Payload);
    $order3Id = (int)$order3Res['order_id'];
    $cleanupOrderIds[] = $order3Id;

    // Advance status to dispatched
    $db->prepare("UPDATE `online_orders` SET `order_status` = 'dispatched' WHERE `id` = :id")->execute([':id' => $order3Id]);

    // Attempt cancellation
    $cancelDispatched = OnlineOrder::cancelOrder($order3Id, 'Customer changed mind', 'Admin');
    assertTest($cancelDispatched['success'] === false, "Direct cancellation of dispatched order is strictly rejected");
    assertTest(str_contains($cancelDispatched['message'], 'has already been dispatched'), "Error informs user that order has already been dispatched");

    // -----------------------------------------------------------------
    // 9. Physical POS Inventory Isolation Verification
    // -----------------------------------------------------------------
    echo "\n--- 9. Physical POS Inventory Isolation Verification ---\n";

    $finalPhysicalInvCount = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
    $finalPhysicalLotsCount = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

    assertTest($initialPhysicalInvCount === $finalPhysicalInvCount, "Physical branch_inventory row count completely untouched ({$initialPhysicalInvCount} == {$finalPhysicalInvCount})");
    assertTest($initialPhysicalLotsCount === $finalPhysicalLotsCount, "Physical product_lots row count completely untouched ({$initialPhysicalLotsCount} == {$finalPhysicalLotsCount})");

} finally {
    // -----------------------------------------------------------------
    // 10. Pristine Cleanup of Synthetic Test Data
    // -----------------------------------------------------------------
    echo "\n--- 10. Cleanup Synthetic Test Fixtures ---\n";

    if (!empty($cleanupOrderIds)) {
        $inOrders = implode(',', array_map('intval', $cleanupOrderIds));
        $db->exec("DELETE FROM `online_stock_reservations` WHERE `order_id` IN ({$inOrders})");
        $db->exec("DELETE FROM `online_order_status_history` WHERE `order_id` IN ({$inOrders})");
        $db->exec("DELETE FROM `online_order_items` WHERE `order_id` IN ({$inOrders})");
        $db->exec("DELETE FROM `online_orders` WHERE `id` IN ({$inOrders})");
        echo "  [OK] Cleaned up synthetic orders and reservations.\n";
    }

    if (!empty($cleanupCartIds)) {
        $inCarts = implode(',', array_map('intval', $cleanupCartIds));
        $db->exec("DELETE FROM `online_cart_items` WHERE `cart_id` IN ({$inCarts})");
        $db->exec("DELETE FROM `online_cart` WHERE `id` IN ({$inCarts})");
        echo "  [OK] Cleaned up synthetic carts.\n";
    }

    if (!empty($cleanupProductIds)) {
        $inProds = implode(',', array_map('intval', $cleanupProductIds));
        $db->exec("DELETE FROM `online_inventory` WHERE `online_product_id` IN ({$inProds})");
        $db->exec("DELETE FROM `online_products` WHERE `id` IN ({$inProds})");
        echo "  [OK] Cleaned up synthetic online products and inventory.\n";
    }
}

echo "\n============================================================\n";
echo " STAGE 06 TEST RESULTS: {$testsPassed} PASSED, {$testsFailed} FAILED\n";
echo "============================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
