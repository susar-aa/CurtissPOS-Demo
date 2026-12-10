<?php
/**
 * Curtiss POS - Stage 08 Automated CLI Test Suite
 * Order Fulfillment, Dispatching, Courier Tracking & Returns/Cancellations
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineOrder.php';
require_once __DIR__ . '/../core/OnlinePayment.php';
require_once __DIR__ . '/../core/OnlineFulfillment.php';
require_once __DIR__ . '/../core/Audit.php';

echo "============================================================\n";
echo " STAGE 08: ORDER FULFILLMENT, DISPATCH & RETURNS TEST SUITE\n";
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

// Track synthetic IDs for clean teardown
$cleanupOrderIds = [];
$cleanupShipmentIds = [];
$cleanupReturnIds = [];
$cleanupProductIds = [];
$cleanupCustomerIds = [];

// Record physical baseline to prove strict zero-mutation isolation
$initialPhysicalInvCount = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
$initialPhysicalLotsCount = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

try {
    // -----------------------------------------------------------------
    // 1. Schema & Migration Verification
    // -----------------------------------------------------------------
    echo "--- 1. Schema & Migration Verification ---\n";

    // A. online_couriers
    $stmt = $db->query("SHOW TABLES LIKE 'online_couriers'");
    assertTest($stmt->rowCount() === 1, "'online_couriers' table exists in database");

    $cols = $db->query("SHOW COLUMNS FROM `online_couriers`")->fetchAll(PDO::FETCH_COLUMN);
    $reqCourierCols = ['id', 'name', 'code', 'tracking_url_template', 'is_active'];
    $hasCourierCols = count(array_intersect($reqCourierCols, $cols)) === count($reqCourierCols);
    assertTest($hasCourierCols, "'online_couriers' contains all required columns");

    // B. online_shipments
    $stmt = $db->query("SHOW TABLES LIKE 'online_shipments'");
    assertTest($stmt->rowCount() === 1, "'online_shipments' table exists in database");

    $cols = $db->query("SHOW COLUMNS FROM `online_shipments`")->fetchAll(PDO::FETCH_COLUMN);
    $reqShipCols = ['id', 'order_id', 'courier_id', 'courier_name', 'tracking_number', 'shipment_status', 'cod_collected_status', 'cod_amount', 'dispatched_at', 'delivered_at'];
    $hasShipCols = count(array_intersect($reqShipCols, $cols)) === count($reqShipCols);
    assertTest($hasShipCols, "'online_shipments' contains all tracking, courier, and COD columns");

    // C. online_order_returns & online_order_return_items
    $stmt1 = $db->query("SHOW TABLES LIKE 'online_order_returns'");
    $stmt2 = $db->query("SHOW TABLES LIKE 'online_order_return_items'");
    assertTest($stmt1->rowCount() === 1 && $stmt2->rowCount() === 1, "'online_order_returns' and 'online_order_return_items' tables exist");

    $cols = $db->query("SHOW COLUMNS FROM `online_order_returns`")->fetchAll(PDO::FETCH_COLUMN);
    $reqReturnCols = ['id', 'return_number', 'order_id', 'return_type', 'status', 'return_reason', 'refund_status'];
    $hasReturnCols = count(array_intersect($reqReturnCols, $cols)) === count($reqReturnCols);
    assertTest($hasReturnCols, "'online_order_returns' contains required status and refund columns");

    $colsItems = $db->query("SHOW COLUMNS FROM `online_order_return_items`")->fetchAll(PDO::FETCH_COLUMN);
    $reqReturnItemCols = ['id', 'return_id', 'order_item_id', 'online_product_id', 'quantity', 'condition_status', 'restock_action'];
    $hasReturnItemCols = count(array_intersect($reqReturnItemCols, $colsItems)) === count($reqReturnItemCols);
    assertTest($hasReturnItemCols, "'online_order_return_items' contains condition_status and restock_action columns");

    // D. Verify Enum extensions
    $orderStatusCol = $db->query("SHOW COLUMNS FROM `online_orders` LIKE 'order_status'")->fetch(PDO::FETCH_ASSOC);
    assertTest(str_contains($orderStatusCol['Type'] ?? '', "'returned'"), "'online_orders.order_status' enum contains 'returned'");

    $movementTypeCol = $db->query("SHOW COLUMNS FROM `online_inventory_movements` LIKE 'movement_type'")->fetch(PDO::FETCH_ASSOC);
    assertTest(str_contains($movementTypeCol['Type'] ?? '', "'order_returned'"), "'online_inventory_movements.movement_type' enum contains 'order_returned'");

    // E. Sri Lankan couriers seeded
    $couriers = OnlineFulfillment::getCouriers();
    assertTest(count($couriers) >= 5, "Default couriers seeded (found " . count($couriers) . " couriers)");
    $courierCodes = array_column($couriers, 'code');
    assertTest(in_array('domex', $courierCodes, true) && in_array('koombiyo', $courierCodes, true), "Includes key couriers (Domex, Koombiyo, etc.)");

    // -----------------------------------------------------------------
    // 2. Synthetic Test Environment Setup
    // -----------------------------------------------------------------
    echo "\n--- 2. Setting Up Test Environment ---\n";

    // Customer
    $testPhone = '07799' . str_pad((string)mt_rand(10000, 99999), 5, '0', STR_PAD_LEFT);
    $custCode = 'CUST-S08-' . time() . '-' . mt_rand(100, 999);
    $stmt = $db->prepare("INSERT INTO `customers` (`customer_code`, `name`, `phone`, `email`, `created_at`) VALUES (:code, 'Stage08 Tester', :phone, 'stage08@example.com', NOW())");
    $stmt->execute([':code' => $custCode, ':phone' => $testPhone]);
    $custId = (int)$db->lastInsertId();
    $cleanupCustomerIds[] = $custId;

    // Online Product
    $prodSlug = 'stage08-fulfillment-toy-' . time();
    $stmt = $db->prepare("
        INSERT INTO `online_products` (
            `name`, `title`, `slug`, `brand_id`, `category_id`, `main_category_id`, `selling_price`, `cost_price`, `barcode`, `status`, `created_at`
        ) VALUES (
            'Stage 08 Toy', 'Stage 08 Toy Title', :slug, 1, 1, 1, 2500.00, 1500.00, :barcode, 'active', NOW()
        )
    ");
    $stmt->execute([':slug' => $prodSlug, ':barcode' => 'BAR-STG08-' . time()]);
    $prodId = (int)$db->lastInsertId();
    $cleanupProductIds[] = $prodId;

    // Online Inventory: 30 units available
    $stmt = $db->prepare("
        INSERT INTO `online_inventory` (
            `online_product_id`, `online_variant_id`, `quantity`, `reserved_quantity`, `in_transit_quantity`, `created_at`
        ) VALUES (
            :pid, NULL, 30.00, 0.00, 0.00, NOW()
        )
    ");
    $stmt->execute([':pid' => $prodId]);

    // FIFO Stock Lot: 30 units at 1500.00 cost
    $stmt = $db->prepare("
        INSERT INTO `online_stock_lots` (
            `online_product_id`, `online_variant_id`, `lot_number`, `batch_number`,
            `initial_quantity`, `remaining_quantity`, `unit_cost`, `selling_price`, `status`, `created_at`
        ) VALUES (
            :pid, NULL, :lot, 'BATCH-STG08', 30.00, 30.00, 1500.00, 2500.00, 'active', NOW()
        )
    ");
    $stmt->execute([':pid' => $prodId, ':lot' => 'LOT-STG08-' . time()]);

    assertTest($prodId > 0 && $custId > 0, "Synthetic customer, product, inventory (30 units), and FIFO lot initialized");

    // -----------------------------------------------------------------
    // 3. Create Order 1 (COD, 5 units) & Verify Reservation
    // -----------------------------------------------------------------
    echo "\n--- 3. Order 1 Creation & Reservation Baseline ---\n";

    $order1Res = OnlineOrder::createOrder([
        'customer_id'      => $custId,
        'customer_name'    => 'Stage08 Tester',
        'customer_phone'   => $testPhone,
        'customer_email'   => 'stage08@example.com',
        'delivery_address' => '42 Peradeniya Road',
        'city'             => 'Kandy',
        'district'         => 'Kandy',
        'postal_code'      => '20000',
        'payment_method'   => 'cod',
        'items'            => [
            [
                'product_id'    => $prodId,
                'variant_id'    => null,
                'product_title' => 'Stage 08 Toy Title',
                'variant_title' => '',
                'sku'           => 'SKU-STG08-' . time(),
                'unit_price'    => 2500.00,
                'quantity'      => 5
            ]
        ]
    ]);

    assertTest($order1Res['success'] === true, "Order 1 created successfully via COD");
    $order1Id = (int)$order1Res['order_id'];
    $order1 = OnlineOrder::getOrder($order1Id);
    $order1Number = $order1['order_number'];
    $cleanupOrderIds[] = $order1Id;

    // Verify inventory state before dispatch: quantity 30, reserved 5
    $inv = $db->query("SELECT quantity, reserved_quantity FROM `online_inventory` WHERE online_product_id = {$prodId}")->fetch(PDO::FETCH_ASSOC);
    assertTest((float)$inv['quantity'] == 30.00 && (float)$inv['reserved_quantity'] == 5.00, "Pre-dispatch inventory: quantity = 30, reserved = 5 (available = 25)");

    // -----------------------------------------------------------------
    // 4. Packing Workflow
    // -----------------------------------------------------------------
    echo "\n--- 4. Packing Workflow ---\n";

    $packRes = OnlineFulfillment::packOrder($order1Id, 'Staff Tester');
    assertTest($packRes['success'] === true, "packOrder() succeeded for Order 1");

    $ord1 = $db->query("SELECT order_status FROM `online_orders` WHERE id = {$order1Id}")->fetch(PDO::FETCH_ASSOC);
    assertTest($ord1['order_status'] === 'packed', "Order 1 status transitioned to 'packed'");

    // -----------------------------------------------------------------
    // 5. Dispatch Workflow & Atomic Reservation Consumption
    // -----------------------------------------------------------------
    echo "\n--- 5. Dispatch Workflow & Atomic Stock Consumption ---\n";

    $domexId = (int)$db->query("SELECT id FROM `online_couriers` WHERE code = 'domex'")->fetchColumn();
    $trk1 = 'DMX-TEST-' . time() . '-' . mt_rand(100, 999);
    $dispatchRes = OnlineFulfillment::dispatchOrder($order1Id, [
        'courier_id'      => $domexId,
        'courier_name'    => 'Domex Express',
        'tracking_number' => $trk1,
        'notes'           => 'Packed securely in bubble wrap'
    ], 'Warehouse Manager');

    assertTest($dispatchRes['success'] === true, "dispatchOrder() succeeded for Order 1");
    $shipmentId = (int)$dispatchRes['shipment_id'];
    $cleanupShipmentIds[] = $shipmentId;

    // Check order status
    $ord1 = $db->query("SELECT order_status FROM `online_orders` WHERE id = {$order1Id}")->fetch(PDO::FETCH_ASSOC);
    assertTest($ord1['order_status'] === 'dispatched', "Order 1 status transitioned to 'dispatched'");

    // Check shipment record
    $shipment = $db->query("SELECT * FROM `online_shipments` WHERE id = {$shipmentId}")->fetch(PDO::FETCH_ASSOC);
    assertTest($shipment['tracking_number'] === $trk1 && $shipment['shipment_status'] === 'in_transit', "Shipment record created with tracking number & status 'in_transit'");
    assertTest((float)$shipment['cod_amount'] > 0 && $shipment['cod_collected_status'] === 'pending', "Shipment COD amount recorded with 'pending' collection status");
    assertTest(!empty($shipment['tracking_url']), "Tracking URL populated from courier template: " . $shipment['tracking_url']);

    // Check reservation consumption
    $resRow = $db->query("SELECT status FROM `online_stock_reservations` WHERE order_id = {$order1Id}")->fetch(PDO::FETCH_ASSOC);
    assertTest($resRow['status'] === 'consumed', "3-day stock reservation transitioned from 'active' to 'consumed'");

    // Check online inventory decrements: both reserved_quantity AND quantity decreased by 5
    $invAfter = $db->query("SELECT quantity, reserved_quantity FROM `online_inventory` WHERE online_product_id = {$prodId}")->fetch(PDO::FETCH_ASSOC);
    assertTest((float)$invAfter['reserved_quantity'] == 0.00, "Online reserved_quantity decremented from 5 to 0");
    assertTest((float)$invAfter['quantity'] == 25.00, "Online inventory quantity decremented from 30 to 25");

    // Check lot deduction
    $lotAfter = $db->query("SELECT remaining_quantity FROM `online_stock_lots` WHERE online_product_id = {$prodId}")->fetch(PDO::FETCH_ASSOC);
    assertTest((float)$lotAfter['remaining_quantity'] == 25.00, "FIFO stock lot remaining_quantity decremented from 30 to 25");

    // Check movement log
    $move = $db->query("SELECT * FROM `online_inventory_movements` WHERE online_product_id = {$prodId} AND movement_type = 'order_dispatched'")->fetch(PDO::FETCH_ASSOC);
    assertTest($move !== false && abs((float)$move['quantity']) == 5.00, "Inventory movement logged: movement_type = 'order_dispatched', qty = 5");

    // -----------------------------------------------------------------
    // 6. Public Shipment Tracking & Customer Privacy Protection
    // -----------------------------------------------------------------
    echo "\n--- 6. Public Tracking Endpoint & Privacy Check ---\n";

    // Negative check: wrong phone fails
    $wrongTrack = OnlineFulfillment::trackPublicShipment($order1Number, '0711111111');
    assertTest($wrongTrack['success'] === false, "Public tracking fails with wrong phone number (privacy preserved)");

    // Positive check: correct phone passes
    $correctTrack = OnlineFulfillment::trackPublicShipment($order1Number, $testPhone);
    assertTest($correctTrack['success'] === true, "Public tracking succeeds with correct phone number");
    assertTest(($correctTrack['shipment']['tracking_number'] ?? '') === $trk1, "Correct tracking number returned to customer");
    assertTest(($correctTrack['shipment']['courier_name'] ?? '') === 'Domex Express', "Courier name resolved properly: " . ($correctTrack['shipment']['courier_name'] ?? ''));

    // Positive check: last 4 digits also pass
    $last4 = substr($testPhone, -4);
    $last4Track = OnlineFulfillment::trackPublicShipment($order1Number, $last4);
    assertTest($last4Track['success'] === true, "Public tracking succeeds using last 4 phone digits ({$last4})");

    // -----------------------------------------------------------------
    // 7. Delivery Confirmation & COD Payment Auto-Collection
    // -----------------------------------------------------------------
    echo "\n--- 7. Delivery Confirmation & COD Auto-Collection ---\n";

    $deliverRes = OnlineFulfillment::deliverOrder($order1Id, [
        'recipient_name' => 'Mrs. Perera (Spouse)',
        'delivery_notes' => 'Delivered to gate, cash received'
    ], 'Rider 12');

    assertTest($deliverRes['success'] === true, "deliverOrder() succeeded for Order 1");

    // Order status should be delivered
    $ord1Delivered = $db->query("SELECT order_status, payment_status FROM `online_orders` WHERE id = {$order1Id}")->fetch(PDO::FETCH_ASSOC);
    assertTest($ord1Delivered['order_status'] === 'delivered', "Order 1 status transitioned to 'delivered'");
    assertTest($ord1Delivered['payment_status'] === 'paid', "COD order payment_status automatically marked 'paid' on delivery confirmation");

    // Shipment status and COD collection
    $shipmentDelivered = $db->query("SELECT shipment_status, cod_collected_status, recipient_name FROM `online_shipments` WHERE id = {$shipmentId}")->fetch(PDO::FETCH_ASSOC);
    assertTest($shipmentDelivered['shipment_status'] === 'delivered', "Shipment status updated to 'delivered'");
    assertTest($shipmentDelivered['cod_collected_status'] === 'collected', "Shipment cod_collected_status automatically marked 'collected'");
    assertTest($shipmentDelivered['recipient_name'] === 'Mrs. Perera (Spouse)', "Recipient name recorded accurately");

    // Payment record should be paid
    $payRow = $db->query("SELECT status FROM `online_payments` WHERE order_id = {$order1Id}")->fetch(PDO::FETCH_ASSOC);
    assertTest($payRow['status'] === 'paid', "Online payment record updated to 'paid'");

    // -----------------------------------------------------------------
    // 8. COD Courier Remittance Workflow
    // -----------------------------------------------------------------
    echo "\n--- 8. COD Courier Remittance Workflow ---\n";

    $remitRes = OnlineFulfillment::remitCodPayment($shipmentId, 'Finance Officer', 'DOMEX-REMIT-KND-009: Cheque deposit received in bank account');

    assertTest($remitRes['success'] === true, "remitCodPayment() succeeded");

    $shipmentRemitted = $db->query("SELECT cod_collected_status, cod_remitted_at FROM `online_shipments` WHERE id = {$shipmentId}")->fetch(PDO::FETCH_ASSOC);
    assertTest($shipmentRemitted['cod_collected_status'] === 'remitted' && !empty($shipmentRemitted['cod_remitted_at']), "Shipment cod_collected_status moved to 'remitted' with timestamp");

    // -----------------------------------------------------------------
    // 9. Post-Dispatch Return Workflow - Reusable / Restocked
    // -----------------------------------------------------------------
    echo "\n--- 9. Post-Dispatch Return: Reusable Condition (Restocked) ---\n";

    $returnRes = OnlineFulfillment::createOrderReturn($order1Id, [
        'condition_status' => 'reusable',
        'return_reason'    => 'Customer wanted different color variant',
        'restock_location' => 'Kandy Return Rack A'
    ], 'Customer Care');

    assertTest($returnRes['success'] === true, "createOrderReturn() succeeded with reusable condition");
    $returnId = (int)$returnRes['return_id'];
    $cleanupReturnIds[] = $returnId;

    // Check order status changed to returned
    $ord1Return = $db->query("SELECT order_status FROM `online_orders` WHERE id = {$order1Id}")->fetch(PDO::FETCH_ASSOC);
    assertTest($ord1Return['order_status'] === 'returned', "Order status moved to 'returned'");

    // Check inventory restored from 25 back to 30
    $invReturned = $db->query("SELECT quantity FROM `online_inventory` WHERE online_product_id = {$prodId}")->fetch(PDO::FETCH_ASSOC);
    assertTest((float)$invReturned['quantity'] == 30.00, "Online inventory restored: quantity incremented from 25 back to 30");

    // Check restock lot created
    $restockLot = $db->query("SELECT * FROM `online_stock_lots` WHERE online_product_id = {$prodId} AND lot_number LIKE '%RET-%'")->fetch(PDO::FETCH_ASSOC);
    assertTest($restockLot !== false && (float)$restockLot['remaining_quantity'] == 5.00, "New restocked lot created for reusable return (5 units)");

    // Check inventory movement logged
    $moveReturn = $db->query("SELECT * FROM `online_inventory_movements` WHERE online_product_id = {$prodId} AND movement_type = 'order_returned'")->fetch(PDO::FETCH_ASSOC);
    assertTest($moveReturn !== false && (float)$moveReturn['quantity'] == 5.00, "Inventory movement logged: movement_type = 'order_returned', qty = +5");

    // -----------------------------------------------------------------
    // 10. Post-Dispatch Return Workflow - Damaged / Quarantine (Zero Restock)
    // -----------------------------------------------------------------
    echo "\n--- 10. Post-Dispatch Return: Damaged Condition (Zero Restock) ---\n";

    // Create Order 2 (3 units)
    $order2Res = OnlineOrder::createOrder([
        'customer_id'      => $custId,
        'customer_name'    => 'Stage08 Tester 2',
        'customer_phone'   => $testPhone,
        'customer_email'   => 'stage08_2@example.com',
        'delivery_address' => '10 Katugastota Road',
        'city'             => 'Kandy',
        'district'         => 'Kandy',
        'postal_code'      => '20000',
        'payment_method'   => 'cod',
        'items'            => [
            [
                'product_id'    => $prodId,
                'variant_id'    => null,
                'product_title' => 'Stage 08 Toy Title',
                'variant_title' => '',
                'sku'           => 'SKU-STG08-' . time(),
                'unit_price'    => 2500.00,
                'quantity'      => 3
            ]
        ]
    ]);
    $order2Id = (int)$order2Res['order_id'];
    $cleanupOrderIds[] = $order2Id;

    // Inventory now: 30 total, 3 reserved (available 27)
    // Dispatch Order 2
    $trk2 = 'DMX-TEST2-' . time() . '-' . mt_rand(100, 999);
    $disp2 = OnlineFulfillment::dispatchOrder($order2Id, [
        'courier_id'      => $domexId,
        'courier_name'    => 'Domex Express',
        'tracking_number' => $trk2
    ], 'Warehouse Staff');
    $cleanupShipmentIds[] = (int)$disp2['shipment_id'];

    // Inventory now: 27 total, 0 reserved
    $invBeforeDamage = (float)$db->query("SELECT quantity FROM `online_inventory` WHERE online_product_id = {$prodId}")->fetchColumn();
    assertTest($invBeforeDamage == 27.00, "Inventory before damaged return: quantity = 27");

    // Process DAMAGED return for Order 2
    $damagedReturn = OnlineFulfillment::createOrderReturn($order2Id, [
        'condition_status' => 'damaged',
        'return_reason'    => 'Item cracked during rough transit'
    ], 'Warehouse QA');

    assertTest($damagedReturn['success'] === true, "createOrderReturn() succeeded with 'damaged' condition");
    $cleanupReturnIds[] = (int)$damagedReturn['return_id'];

    // Inventory MUST remain 27 (Damaged items must NEVER be restored to sellable inventory!)
    $invAfterDamage = (float)$db->query("SELECT quantity FROM `online_inventory` WHERE online_product_id = {$prodId}")->fetchColumn();
    assertTest($invAfterDamage == 27.00, "CRITICAL: Damaged return was NOT restocked into sellable inventory (quantity remains 27)");

    // Return item & status history logged as damaged/scrapped without restocking
    $retItemDamage = $db->query("SELECT * FROM `online_order_return_items` WHERE return_id = " . (int)$damagedReturn['return_id'] . " AND condition_status = 'damaged'")->fetch(PDO::FETCH_ASSOC);
    $retHistDamage = $db->query("SELECT * FROM `online_order_status_history` WHERE order_id = {$order2Id} AND status_to = 'returned' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assertTest($retItemDamage !== false && $retItemDamage['restock_action'] === 'scrapped' && $retHistDamage !== false && str_contains($retHistDamage['notes'], 'Scrapped/Loss'), "Damaged return item logged with 'scrapped' action and Scrapped/Loss history note");

    // -----------------------------------------------------------------
    // 11. Delivery Management Dashboard & Query Metrics
    // -----------------------------------------------------------------
    echo "\n--- 11. Delivery Metrics & Logistics Queries ---\n";

    $metrics = OnlineFulfillment::getDeliveryMetrics();
    assertTest(isset($metrics['active_dispatches']), "getDeliveryMetrics() returns valid active_dispatches count");
    assertTest(isset($metrics['delivered_count']), "getDeliveryMetrics() returns valid delivered_count");
    assertTest(isset($metrics['returned_count']) && $metrics['returned_count'] >= 2, "getDeliveryMetrics() counts returned shipments (at least 2)");

    $shipmentsList = OnlineFulfillment::getShipmentsList([], 1, 10);
    assertTest(isset($shipmentsList['shipments']) && count($shipmentsList['shipments']) >= 2, "getShipmentsList() returns paginated shipment records");

    // -----------------------------------------------------------------
    // 12. Strict Physical POS Isolation Verification
    // -----------------------------------------------------------------
    echo "\n--- 12. Physical POS Isolation Verification ---\n";

    $currentPhysicalInvCount = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
    $currentPhysicalLotsCount = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

    assertTest($currentPhysicalInvCount === $initialPhysicalInvCount, "Zero mutation to physical store inventory ('branch_inventory' count identical: {$currentPhysicalInvCount})");
    assertTest($currentPhysicalLotsCount === $initialPhysicalLotsCount, "Zero mutation to physical store lots ('product_lots' count identical: {$currentPhysicalLotsCount})");

} catch (Throwable $e) {
    echo "  [FAIL] Uncaught Exception: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $testsFailed++;
} finally {
    // -----------------------------------------------------------------
    // 13. Clean Teardown
    // -----------------------------------------------------------------
    echo "\n--- 13. Teardown & Synthetic Fixture Cleanup ---\n";

    try {
        if (!empty($cleanupReturnIds)) {
            $inRet = implode(',', array_map('intval', $cleanupReturnIds));
            $db->exec("DELETE FROM `online_order_return_items` WHERE return_id IN ({$inRet})");
            $db->exec("DELETE FROM `online_order_returns` WHERE id IN ({$inRet})");
        }
        if (!empty($cleanupShipmentIds)) {
            $inShip = implode(',', array_map('intval', $cleanupShipmentIds));
            $db->exec("DELETE FROM `online_shipments` WHERE id IN ({$inShip})");
        }
        if (!empty($cleanupOrderIds)) {
            $inOrd = implode(',', array_map('intval', $cleanupOrderIds));
            $db->exec("DELETE FROM `online_stock_reservations` WHERE order_id IN ({$inOrd})");
            $db->exec("DELETE FROM `online_payments` WHERE order_id IN ({$inOrd})");
            $db->exec("DELETE FROM `online_order_status_history` WHERE order_id IN ({$inOrd})");
            $db->exec("DELETE FROM `online_order_items` WHERE order_id IN ({$inOrd})");
            $db->exec("DELETE FROM `online_orders` WHERE id IN ({$inOrd})");
        }
        if (!empty($cleanupProductIds)) {
            $inProd = implode(',', array_map('intval', $cleanupProductIds));
            $db->exec("DELETE FROM `online_inventory_movements` WHERE online_product_id IN ({$inProd})");
            $db->exec("DELETE FROM `online_stock_lots` WHERE online_product_id IN ({$inProd})");
            $db->exec("DELETE FROM `online_inventory` WHERE online_product_id IN ({$inProd})");
            $db->exec("DELETE FROM `online_products` WHERE id IN ({$inProd})");
        }
        if (!empty($cleanupCustomerIds)) {
            $inCust = implode(',', array_map('intval', $cleanupCustomerIds));
            $db->exec("DELETE FROM `customers` WHERE id IN ({$inCust})");
        }
        echo "  [PASS] Synthetic test data cleaned up safely.\n";
    } catch (Throwable $te) {
        echo "  [WARN] Teardown cleanup warning: " . $te->getMessage() . "\n";
    }
}

echo "\n============================================================\n";
echo " STAGE 08 TEST RESULTS: {$testsPassed} PASSED, {$testsFailed} FAILED\n";
echo "============================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
exit(0);
