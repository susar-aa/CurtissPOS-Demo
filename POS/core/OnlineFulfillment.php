<?php
/**
 * Curtiss POS - Online Store Fulfillment, Courier Tracking & Returns Service
 * Stage 08: Order Fulfillment, Dispatching, Courier Tracking & Returns/Cancellations
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/OnlineOrder.php';
require_once __DIR__ . '/OnlinePayment.php';

class OnlineFulfillment
{
    // -------------------------------------------------------------------------
    // 1. ORDER PACKING WORKFLOW
    // -------------------------------------------------------------------------

    /**
     * Mark an order as packed and ready for courier pickup
     */
    public static function packOrder(int $orderId, string $actor = 'Staff'): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        if ($order['order_status'] === 'cancelled' || $order['order_status'] === 'returned') {
            return ['success' => false, 'message' => "Cannot pack an order with status '{$order['order_status']}'."];
        }

        if ($order['order_status'] === 'dispatched' || $order['order_status'] === 'delivered') {
            return ['success' => false, 'message' => "Order #{$order['order_number']} is already {$order['order_status']}."];
        }

        if ($order['order_status'] === 'packed') {
            return ['success' => true, 'message' => "Order #{$order['order_number']} is already marked as packed."];
        }

        $db->beginTransaction();

        try {
            $db->prepare("
                UPDATE `online_orders`
                SET `order_status` = 'packed', `updated_at` = NOW()
                WHERE `id` = :id
            ")->execute([':id' => $orderId]);

            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, :st_from, 'packed', 'Order items packed into parcel. Ready for courier handover.', :actor, NOW()
                )
            ")->execute([
                ':oid'     => $orderId,
                ':st_from' => $order['order_status'],
                ':actor'   => $actor
            ]);

            $db->commit();

            Audit::log('ONLINE_ORDER_PACKED', 'OnlineOrder', $orderId, [
                'status' => $order['order_status']
            ], [
                'status' => 'packed',
                'actor'  => $actor
            ]);

            try {
                require_once __DIR__ . '/OnlineWhatsApp.php';
                OnlineWhatsApp::dispatchEvent('order_packed', (string)$order['customer_phone'], [
                    'customer_name' => $order['customer_name'],
                    'order_number'  => $order['order_number'],
                ], $orderId, !empty($order['customer_id']) ? (int)$order['customer_id'] : null);
            } catch (Throwable $waErr) {
                Logger::error('OnlineFulfillment packOrder WhatsApp warning: ' . $waErr->getMessage(), $waErr);
            }

            return [
                'success' => true,
                'message' => "Order #{$order['order_number']} is now marked as Packed & Ready for Dispatch."
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to pack order: ' . $e->getMessage()];
        }
    }

    // -------------------------------------------------------------------------
    // 2. ORDER DISPATCH & STOCK RESERVATION CONSUMPTION
    // -------------------------------------------------------------------------

    /**
     * Dispatch an order with courier details
     * ATOMICALLY CONVERTS 3-day stock reservations into consumed inventory.
     * Decrements online_inventory.reserved_quantity AND online_inventory.quantity.
     * Decrements FIFO lots in online_stock_lots and logs online_inventory_movements.
     * ZERO TOUCH to physical branch_inventory or physical product_lots.
     */
    public static function dispatchOrder(int $orderId, array $shipmentData, string $actor = 'Staff'): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        if (in_array($order['order_status'], ['dispatched', 'delivered'], true)) {
            return ['success' => false, 'message' => "Order #{$order['order_number']} has already been dispatched."];
        }

        if ($order['order_status'] === 'cancelled' || $order['order_status'] === 'returned') {
            return ['success' => false, 'message' => "Cannot dispatch an order with status '{$order['order_status']}'."];
        }

        // Validate courier info
        $courierName = trim((string)($shipmentData['courier_name'] ?? 'PromptX Courier'));
        $courierId = !empty($shipmentData['courier_id']) ? (int)$shipmentData['courier_id'] : null;
        $trackingNumber = trim((string)($shipmentData['tracking_number'] ?? ''));

        if ($trackingNumber === '') {
            // Generate standard waybill if not manually provided
            $trackingNumber = 'WB-ONL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        }

        $trackingUrl = trim((string)($shipmentData['tracking_url'] ?? ''));
        if ($trackingUrl === '' && $courierId) {
            $cRow = $db->prepare("SELECT `tracking_url_template` FROM `online_couriers` WHERE `id` = :id LIMIT 1");
            $cRow->execute([':id' => $courierId]);
            $tpl = $cRow->fetchColumn();
            if ($tpl) {
                $trackingUrl = str_replace(
                    ['{tracking_number}', '{order_number}'],
                    [urlencode($trackingNumber), urlencode($order['order_number'])],
                    (string)$tpl
                );
            }
        }

        $notes = trim((string)($shipmentData['notes'] ?? ''));

        // COD handling
        $isCod = ($order['payment_method'] === 'cod');
        $codAmount = ($isCod && $order['payment_status'] !== 'paid') ? (float)$order['total_amount'] : 0.00;
        $codStatus = ($isCod && $order['payment_status'] !== 'paid') ? 'pending' : 'not_applicable';

        $db->beginTransaction();

        try {
            // 1. Find active reservations for this order
            $resStmt = $db->prepare("
                SELECT * FROM `online_stock_reservations`
                WHERE `order_id` = :oid AND `status` = 'active'
                FOR UPDATE
            ");
            $resStmt->execute([':oid' => $orderId]);
            $reservations = $resStmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch order items if reservations are empty (defensive fallback)
            if (empty($reservations)) {
                $itemStmt = $db->prepare("SELECT * FROM `online_order_items` WHERE `order_id` = :oid");
                $itemStmt->execute([':oid' => $orderId]);
                $orderItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $orderItems = [];
            }

            // 2. ATOMIC STOCK CONSUMPTION
            // Convert reservations into actual online stock deductions
            if (!empty($reservations)) {
                foreach ($reservations as $res) {
                    $pid = (int)$res['online_product_id'];
                    $vid = !empty($res['online_variant_id']) ? (int)$res['online_variant_id'] : null;
                    $qty = (float)$res['quantity'];

                    // A. Mark reservation as consumed
                    $db->prepare("
                        UPDATE `online_stock_reservations`
                        SET `status` = 'consumed', `released_at` = NOW(), `release_reason` = 'Order dispatched via courier'
                        WHERE `id` = :rid
                    ")->execute([':rid' => $res['id']]);

                    // B. Decrement online_inventory reserved_quantity AND actual quantity
                    if ($vid) {
                        $invUpdate = $db->prepare("
                            UPDATE `online_inventory`
                            SET `reserved_quantity` = GREATEST(0.00, `reserved_quantity` - :rq),
                                `quantity` = GREATEST(0.00, `quantity` - :q),
                                `updated_at` = NOW()
                            WHERE `online_product_id` = :pid AND `online_variant_id` = :vid
                        ");
                        $invUpdate->execute([':rq' => $qty, ':q' => $qty, ':pid' => $pid, ':vid' => $vid]);
                    } else {
                        $invUpdate = $db->prepare("
                            UPDATE `online_inventory`
                            SET `reserved_quantity` = GREATEST(0.00, `reserved_quantity` - :rq),
                                `quantity` = GREATEST(0.00, `quantity` - :q),
                                `updated_at` = NOW()
                            WHERE `online_product_id` = :pid AND (`online_variant_id` IS NULL OR `online_variant_id` = 0)
                        ");
                        $invUpdate->execute([':rq' => $qty, ':q' => $qty, ':pid' => $pid]);
                    }

                    // Get balance after deduction
                    $balStmt = $db->prepare("
                        SELECT `quantity` FROM `online_inventory`
                        WHERE `online_product_id` = :pid AND " . ($vid ? "`online_variant_id` = :vid" : "(`online_variant_id` IS NULL OR `online_variant_id` = 0)") . "
                        LIMIT 1
                    ");
                    $balParams = [':pid' => $pid];
                    if ($vid) $balParams[':vid'] = $vid;
                    $balStmt->execute($balParams);
                    $balanceAfter = (float)($balStmt->fetchColumn() ?: 0.00);

                    // C. Deduct FIFO lots in online_stock_lots
                    $lotStmt = $db->prepare("
                        SELECT * FROM `online_stock_lots`
                        WHERE `online_product_id` = :pid " . ($vid ? "AND `online_variant_id` = :vid" : "") . "
                          AND `remaining_quantity` > 0 AND `status` = 'active'
                        ORDER BY `id` ASC FOR UPDATE
                    ");
                    $lotParams = [':pid' => $pid];
                    if ($vid) $lotParams[':vid'] = $vid;
                    $lotStmt->execute($lotParams);
                    $lots = $lotStmt->fetchAll(PDO::FETCH_ASSOC);

                    $remainingToDeduct = $qty;
                    $unitCostLogged = 0.00;
                    $usedLotId = null;

                    foreach ($lots as $lot) {
                        if ($remainingToDeduct <= 0) break;
                        $lotRemaining = (float)$lot['remaining_quantity'];
                        $deductThis = min($remainingToDeduct, $lotRemaining);

                        $newLotRemaining = $lotRemaining - $deductThis;
                        $newStatus = ($newLotRemaining <= 0) ? 'depleted' : 'active';

                        $db->prepare("
                            UPDATE `online_stock_lots`
                            SET `remaining_quantity` = :rem, `status` = :st, `updated_at` = NOW()
                            WHERE `id` = :lid
                        ")->execute([
                            ':rem' => $newLotRemaining,
                            ':st'  => $newStatus,
                            ':lid' => $lot['id']
                        ]);

                        $remainingToDeduct -= $deductThis;
                        $unitCostLogged = (float)$lot['unit_cost'];
                        $usedLotId = (int)$lot['id'];
                    }

                    // D. Append online_inventory_movements log
                    $db->prepare("
                        INSERT INTO `online_inventory_movements` (
                            `online_product_id`, `online_variant_id`, `lot_id`, `movement_type`,
                            `quantity`, `balance_after`, `unit_cost`, `reference_type`, `reference_id`, `reference_no`,
                            `notes`, `created_by`, `created_at`
                        ) VALUES (
                            :pid, :vid, :lid, 'order_dispatched',
                            :qty, :bal, :cost, 'online_order', :ref_id, :ref_no,
                            :notes, NULL, NOW()
                        )
                    ")->execute([
                        ':pid'    => $pid,
                        ':vid'    => $vid,
                        ':lid'    => $usedLotId,
                        ':qty'    => $qty,
                        ':bal'    => $balanceAfter,
                        ':cost'   => $unitCostLogged,
                        ':ref_id' => $orderId,
                        ':ref_no' => $order['order_number'],
                        ':notes'  => "Order #{$order['order_number']} dispatched via {$courierName} (Waybill: {$trackingNumber})"
                    ]);
                }
            }

            // 3. Create or update online_shipments record
            $shipStmt = $db->prepare("
                INSERT INTO `online_shipments` (
                    `order_id`, `courier_id`, `courier_name`, `tracking_number`, `tracking_url`,
                    `shipment_status`, `dispatched_at`, `delivery_notes`,
                    `cod_amount`, `cod_collected_status`, `created_by`, `created_at`
                ) VALUES (
                    :oid, :cid, :cname, :track_num, :track_url,
                    'in_transit', NOW(), :notes,
                    :cod_amt, :cod_st, :actor, NOW()
                )
            ");
            $shipStmt->execute([
                ':oid'       => $orderId,
                ':cid'       => $courierId,
                ':cname'     => $courierName,
                ':track_num' => $trackingNumber,
                ':track_url' => $trackingUrl ?: null,
                ':notes'     => $notes ?: null,
                ':cod_amt'   => $codAmount,
                ':cod_st'    => $codStatus,
                ':actor'     => $actor
            ]);
            $shipmentId = (int)$db->lastInsertId();

            // 4. Update order status to dispatched
            $db->prepare("
                UPDATE `online_orders`
                SET `order_status` = 'dispatched', `updated_at` = NOW()
                WHERE `id` = :id
            ")->execute([':id' => $orderId]);

            // 5. Append status history
            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, :st_from, 'dispatched', :notes, :actor, NOW()
                )
            ")->execute([
                ':oid'     => $orderId,
                ':st_from' => $order['order_status'],
                ':notes'   => "Dispatched with {$courierName} (Waybill/Tracking: {$trackingNumber}). Stock reservations consumed.",
                ':actor'   => $actor
            ]);

            $db->commit();

            Audit::log('ONLINE_ORDER_DISPATCHED', 'OnlineOrder', $orderId, [
                'status' => $order['order_status']
            ], [
                'status'          => 'dispatched',
                'shipment_id'     => $shipmentId,
                'courier_name'    => $courierName,
                'tracking_number' => $trackingNumber,
                'cod_amount'      => $codAmount,
                'actor'           => $actor
            ]);

            // Post COGS accounting entry based on order items unit_cost * quantity
            try {
                require_once __DIR__ . '/OnlineAccounting.php';
                $cogsStmt = $db->prepare("SELECT COALESCE(SUM(`unit_cost` * `quantity`), 0.00) FROM `online_order_items` WHERE `order_id` = :oid");
                $cogsStmt->execute([':oid' => $orderId]);
                $totalCogs = round((float)$cogsStmt->fetchColumn(), 2);
                if ($totalCogs > 0) {
                    OnlineAccounting::postOrderCogs($orderId, $totalCogs, $actor);
                }
            } catch (Throwable $accErr) {
                Logger::error('OnlineFulfillment dispatchOrder COGS warning: ' . $accErr->getMessage(), $accErr);
            }

            try {
                require_once __DIR__ . '/OnlineWhatsApp.php';
                OnlineWhatsApp::dispatchEvent('order_dispatched', (string)$order['customer_phone'], [
                    'customer_name'   => $order['customer_name'],
                    'order_number'    => $order['order_number'],
                    'courier_name'    => $courierName,
                    'tracking_number' => $trackingNumber,
                    'tracking_url'    => $trackingUrl ?: 'https://demo.trycurtiss.com/Website/track.php',
                ], $orderId, !empty($order['customer_id']) ? (int)$order['customer_id'] : null);
            } catch (Throwable $waErr) {
                Logger::error('OnlineFulfillment dispatchOrder WhatsApp warning: ' . $waErr->getMessage(), $waErr);
            }

            return [
                'success'         => true,
                'shipment_id'     => $shipmentId,
                'tracking_number' => $trackingNumber,
                'tracking_url'    => $trackingUrl,
                'message'         => "Order #{$order['order_number']} successfully dispatched via {$courierName}."
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to dispatch order: ' . $e->getMessage()];
        }
    }

    // -------------------------------------------------------------------------
    // 3. DELIVERY CONFIRMATION & COD RECOGNITION
    // -------------------------------------------------------------------------

    /**
     * Confirm delivery of order to customer
     * For COD orders, automatically marks payment_status as paid and shipment COD as collected.
     */
    public static function deliverOrder(int $orderId, array $deliveryData = [], string $actor = 'Courier/Staff'): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        if ($order['order_status'] === 'delivered') {
            return ['success' => true, 'message' => 'Order is already marked as delivered.'];
        }

        if ($order['order_status'] !== 'dispatched') {
            return ['success' => false, 'message' => "Order must be in 'dispatched' status to be marked as delivered. Current: '{$order['order_status']}'."];
        }

        $recipientName = trim((string)($deliveryData['recipient_name'] ?? ($order['customer_name'] ?? '')));
        $deliveryNotes = trim((string)($deliveryData['delivery_notes'] ?? ''));

        $isCod = ($order['payment_method'] === 'cod');
        $wasPaid = ($order['payment_status'] === 'paid');

        $db->beginTransaction();

        try {
            // Update order status
            $newPaymentStatus = $wasPaid ? 'paid' : ($isCod ? 'paid' : $order['payment_status']);

            $db->prepare("
                UPDATE `online_orders`
                SET `order_status` = 'delivered',
                    `payment_status` = :pst,
                    `updated_at` = NOW()
                WHERE `id` = :id
            ")->execute([
                ':pst' => $newPaymentStatus,
                ':id'  => $orderId
            ]);

            // Update shipment record
            $db->prepare("
                UPDATE `online_shipments`
                SET `shipment_status` = 'delivered',
                    `delivered_at` = NOW(),
                    `recipient_name` = :rname,
                    `delivery_notes` = :notes,
                    `cod_collected_status` = " . ($isCod ? "'collected'" : "`cod_collected_status`") . ",
                    `cod_collected_at` = " . ($isCod ? "NOW()" : "`cod_collected_at`") . "
                WHERE `order_id` = :oid
            ")->execute([
                ':rname' => $recipientName,
                ':notes' => $deliveryNotes ?: null,
                ':oid'   => $orderId
            ]);

            // If COD, mark payment attempt as paid
            if ($isCod && !$wasPaid) {
                $db->prepare("
                    UPDATE `online_payments`
                    SET `status` = 'paid', `verified_by` = :actor, `verified_at` = NOW(), `notes` = 'COD collected upon delivery'
                    WHERE `order_id` = :oid AND `payment_method` = 'cod'
                ")->execute([
                    ':actor' => $actor,
                    ':oid'   => $orderId
                ]);
            }

            // Append status history
            $histNote = "Delivered to recipient: {$recipientName}." . ($isCod ? " COD cash collected (LKR " . number_format((float)$order['total_amount'], 2) . ")." : "");
            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, 'dispatched', 'delivered', :notes, :actor, NOW()
                )
            ")->execute([
                ':oid'   => $orderId,
                ':notes' => $histNote,
                ':actor' => $actor
            ]);

            $db->commit();

            Audit::log('ONLINE_ORDER_DELIVERED', 'OnlineOrder', $orderId, [
                'status'         => 'dispatched',
                'payment_status' => $order['payment_status']
            ], [
                'status'         => 'delivered',
                'payment_status' => $newPaymentStatus,
                'recipient'      => $recipientName,
                'actor'          => $actor
            ]);

            try {
                require_once __DIR__ . '/OnlineWhatsApp.php';
                OnlineWhatsApp::dispatchEvent('order_delivered', (string)$order['customer_phone'], [
                    'customer_name' => $order['customer_name'],
                    'order_number'  => $order['order_number'],
                ], $orderId, !empty($order['customer_id']) ? (int)$order['customer_id'] : null);
            } catch (Throwable $waErr) {
                Logger::error('OnlineFulfillment deliverOrder WhatsApp warning: ' . $waErr->getMessage(), $waErr);
            }

            return [
                'success' => true,
                'message' => "Order #{$order['order_number']} marked as Delivered successfully."
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to deliver order: ' . $e->getMessage()];
        }
    }

    // -------------------------------------------------------------------------
    // 4. COD REMITTANCE CONFIRMATION
    // -------------------------------------------------------------------------

    /**
     * Mark COD money collected by courier as remitted to store account
     */
    public static function remitCodPayment(int $shipmentId, string $actor = 'Staff', ?string $notes = null): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_shipments` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $shipmentId]);
        $shipment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$shipment) {
            return ['success' => false, 'message' => 'Shipment record not found.'];
        }

        if ($shipment['cod_collected_status'] === 'remitted') {
            return ['success' => true, 'message' => 'COD payment has already been marked as remitted.'];
        }

        if ($shipment['cod_collected_status'] === 'not_applicable') {
            return ['success' => false, 'message' => 'This shipment is not a COD collection.'];
        }

        $db->prepare("
            UPDATE `online_shipments`
            SET `cod_collected_status` = 'remitted',
                `cod_remitted_at` = NOW(),
                `delivery_notes` = CONCAT(COALESCE(`delivery_notes`, ''), '\n[Remittance confirmed by ', :actor, ' on ', NOW(), ']')
            WHERE `id` = :id
        ")->execute([':id' => $shipmentId, ':actor' => $actor]);

        Audit::log('ONLINE_COD_REMITTED', 'OnlineShipment', $shipmentId, [
            'cod_collected_status' => $shipment['cod_collected_status']
        ], [
            'cod_collected_status' => 'remitted',
            'actor'                => $actor,
            'notes'                => $notes
        ]);

        return [
            'success' => true,
            'message' => "COD payment for shipment #{$shipmentId} (LKR " . number_format((float)$shipment['cod_amount'], 2) . ") marked as Remitted."
        ];
    }

    // -------------------------------------------------------------------------
    // 5. CONTROLLED POST-DISPATCH RETURNS & STOCK CLASSIFICATION
    // -------------------------------------------------------------------------

    /**
     * Process an order return or post-dispatch delivery failure
     * STRICT CONDITION CLASSIFICATION:
     * - 'reusable': stock is returned to online_inventory and lot.
     * - 'damaged': stock is quarantined/written off as loss; NEVER returned to available inventory.
     * - 'rejected': return rejected / no stock restocked.
     */
    public static function createOrderReturn(int $orderId, array $returnData, string $actor = 'Staff'): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        if (!in_array($order['order_status'], ['dispatched', 'delivered'], true)) {
            return ['success' => false, 'message' => "Only dispatched or delivered orders can be processed for returns. Current: '{$order['order_status']}'."];
        }

        $reason = trim((string)($returnData['reason'] ?? ($returnData['return_reason'] ?? '')));
        if ($reason === '') {
            return ['success' => false, 'message' => 'A mandatory return reason must be provided.'];
        }

        $returnType = trim((string)($returnData['return_type'] ?? 'customer_return'));
        if (!in_array($returnType, ['customer_return', 'delivery_failure', 'exchange', 'cancellation_post_dispatch'], true)) {
            $returnType = 'customer_return';
        }

        $items = $returnData['items'] ?? [];
        if (empty($items)) {
            // Default to returning all order line items
            $itemStmt = $db->prepare("SELECT * FROM `online_order_items` WHERE `order_id` = :oid");
            $itemStmt->execute([':oid' => $orderId]);
            $rawItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rawItems as $ri) {
                $items[] = [
                    'order_item_id'    => (int)$ri['id'],
                    'product_id'       => (int)$ri['online_product_id'],
                    'variant_id'       => !empty($ri['variant_id']) ? (int)$ri['variant_id'] : null,
                    'quantity'         => (float)$ri['quantity'],
                    'condition_status' => $returnData['condition_status'] ?? 'reusable'
                ];
            }
        }

        // Generate return number: RET-ONL-YYYYMMDD-XXXX
        $returnNumber = 'RET-ONL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $refundAmount = isset($returnData['refund_amount']) ? (float)$returnData['refund_amount'] : (float)$order['total_amount'];
        $refundStatus = ($order['payment_status'] === 'paid') ? 'pending' : 'none';

        $db->beginTransaction();

        try {
            // 1. Insert return header
            $retStmt = $db->prepare("
                INSERT INTO `online_order_returns` (
                    `return_number`, `order_id`, `return_type`, `status`,
                    `return_reason`, `refund_status`, `refund_amount`,
                    `processed_by`, `processed_at`, `notes`, `created_at`
                ) VALUES (
                    :rnum, :oid, :rtype, 'completed',
                    :reason, :ref_st, :ref_amt,
                    :actor, NOW(), :notes, NOW()
                )
            ");
            $retStmt->execute([
                ':rnum'    => $returnNumber,
                ':oid'     => $orderId,
                ':rtype'   => $returnType,
                ':reason'  => $reason,
                ':ref_st'  => $refundStatus,
                ':ref_amt' => $refundAmount,
                ':actor'   => $actor,
                ':notes'   => $returnData['notes'] ?? null
            ]);
            $returnId = (int)$db->lastInsertId();

            $restockedItemsCount = 0;
            $damagedItemsCount = 0;

            // 2. Process return items with condition check
            $itemIns = $db->prepare("
                INSERT INTO `online_order_return_items` (
                    `return_id`, `order_item_id`, `online_product_id`, `online_variant_id`,
                    `quantity`, `condition_status`, `restock_action`, `inspection_notes`, `created_at`
                ) VALUES (
                    :rid, :oi_id, :pid, :vid,
                    :qty, :cond, :action, :inotes, NOW()
                )
            ");

            foreach ($items as $it) {
                $oiId = (int)($it['order_item_id'] ?? 0);
                $pid = (int)($it['product_id'] ?? 0);
                $vid = !empty($it['variant_id']) ? (int)$it['variant_id'] : null;
                $qty = (float)($it['quantity'] ?? 1.00);
                $condition = strtolower(trim((string)($it['condition_status'] ?? 'reusable')));

                if (!in_array($condition, ['reusable', 'damaged', 'rejected'], true)) {
                    $condition = 'reusable';
                }

                $restockAction = ($condition === 'reusable') ? 'restocked' : (($condition === 'damaged') ? 'scrapped' : 'none');

                $itemIns->execute([
                    ':rid'    => $returnId,
                    ':oi_id'  => $oiId,
                    ':pid'    => $pid,
                    ':vid'    => $vid,
                    ':qty'    => $qty,
                    ':cond'   => $condition,
                    ':action' => $restockAction,
                    ':inotes' => $it['inspection_notes'] ?? null
                ]);

                // ONLY RESTOCK REUSABLE STOCK
                if ($condition === 'reusable') {
                    $restockedItemsCount++;

                    // A. Increment online_inventory.quantity
                    if ($vid) {
                        $db->prepare("
                            UPDATE `online_inventory`
                            SET `quantity` = `quantity` + :qty, `updated_at` = NOW()
                            WHERE `online_product_id` = :pid AND `online_variant_id` = :vid
                        ")->execute([':qty' => $qty, ':pid' => $pid, ':vid' => $vid]);
                    } else {
                        $db->prepare("
                            UPDATE `online_inventory`
                            SET `quantity` = `quantity` + :qty, `updated_at` = NOW()
                            WHERE `online_product_id` = :pid AND (`online_variant_id` IS NULL OR `online_variant_id` = 0)
                        ")->execute([':qty' => $qty, ':pid' => $pid]);
                    }

                    // Read current balance
                    $balStmt = $db->prepare("
                        SELECT `quantity` FROM `online_inventory`
                        WHERE `online_product_id` = :pid AND " . ($vid ? "`online_variant_id` = :vid" : "(`online_variant_id` IS NULL OR `online_variant_id` = 0)") . "
                        LIMIT 1
                    ");
                    $balParams = [':pid' => $pid];
                    if ($vid) $balParams[':vid'] = $vid;
                    $balStmt->execute($balParams);
                    $balanceAfter = (float)($balStmt->fetchColumn() ?: 0.00);

                    // B. Restock or create returned stock lot
                    $lotNumber = "ONL-RET-" . date('Ymd') . "-O{$orderId}";
                    $db->prepare("
                        INSERT INTO `online_stock_lots` (
                            `online_product_id`, `online_variant_id`, `lot_number`,
                            `initial_quantity`, `remaining_quantity`, `status`, `created_at`
                        ) VALUES (
                            :pid, :vid, :lno, :init_q, :rem_q, 'active', NOW()
                        )
                    ")->execute([
                        ':pid'    => $pid,
                        ':vid'    => $vid,
                        ':lno'    => $lotNumber,
                        ':init_q' => $qty,
                        ':rem_q'  => $qty
                    ]);
                    $newLotId = (int)$db->lastInsertId();

                    // C. Append online_inventory_movements log
                    $db->prepare("
                        INSERT INTO `online_inventory_movements` (
                            `online_product_id`, `online_variant_id`, `lot_id`, `movement_type`,
                            `quantity`, `balance_after`, `reference_type`, `reference_id`, `reference_no`,
                            `notes`, `created_by`, `created_at`
                        ) VALUES (
                            :pid, :vid, :lid, 'order_returned',
                            :qty, :bal, 'order_return', :ref_id, :ref_no,
                            :notes, NULL, NOW()
                        )
                    ")->execute([
                        ':pid'    => $pid,
                        ':vid'    => $vid,
                        ':lid'    => $newLotId,
                        ':qty'    => $qty,
                        ':bal'    => $balanceAfter,
                        ':ref_id' => $returnId,
                        ':ref_no' => $returnNumber,
                        ':notes'  => "Restocked from Return #{$returnNumber} (Order #{$order['order_number']})"
                    ]);

                } else {
                    $damagedItemsCount++;
                    // Damaged stock is NOT added back to sellable online_inventory
                }
            }

            // 3. Update order status to returned
            $db->prepare("
                UPDATE `online_orders`
                SET `order_status` = 'returned',
                    `cancellation_reason` = :reason,
                    `cancelled_at` = NOW(),
                    `updated_at` = NOW()
                WHERE `id` = :id
            ")->execute([':reason' => "Returned: {$reason}", ':id' => $orderId]);

            // 4. Update shipment status to returned
            $db->prepare("
                UPDATE `online_shipments`
                SET `shipment_status` = 'returned',
                    `delivery_notes` = CONCAT(COALESCE(`delivery_notes`, ''), '\n[Return processed: ', :reason, ']')
                WHERE `order_id` = :oid
            ")->execute([':reason' => $reason, ':oid' => $orderId]);

            // 5. Append status history
            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, :st_from, 'returned', :notes, :actor, NOW()
                )
            ")->execute([
                ':oid'     => $orderId,
                ':st_from' => $order['order_status'],
                ':notes'   => "Return #{$returnNumber} processed ({$reason}). Restocked: {$restockedItemsCount} items, Scrapped/Loss: {$damagedItemsCount} items.",
                ':actor'   => $actor
            ]);

            $db->commit();

            Audit::log('ONLINE_ORDER_RETURNED', 'OnlineOrder', $orderId, [
                'status' => $order['order_status']
            ], [
                'status'        => 'returned',
                'return_number' => $returnNumber,
                'restocked'     => $restockedItemsCount,
                'damaged'       => $damagedItemsCount,
                'actor'         => $actor
            ]);

            // Post return accounting entry (refund liability + reusable/damaged cost)
            try {
                require_once __DIR__ . '/OnlineAccounting.php';
                $costStmt = $db->prepare("
                    SELECT ri.`condition_status`, COALESCE(SUM(oi.`unit_cost` * ri.`quantity`), 0.00) AS `cost_val`
                    FROM `online_order_return_items` ri
                    LEFT JOIN `online_order_items` oi ON oi.`id` = ri.`order_item_id`
                    WHERE ri.`return_id` = :rid
                    GROUP BY ri.`condition_status`
                ");
                $costStmt->execute([':rid' => $returnId]);
                $reusableCost = 0.00;
                $damagedCost = 0.00;
                foreach ($costStmt->fetchAll(PDO::FETCH_ASSOC) as $cr) {
                    if ($cr['condition_status'] === 'reusable') {
                        $reusableCost += (float)$cr['cost_val'];
                    } else {
                        $damagedCost += (float)$cr['cost_val'];
                    }
                }
                OnlineAccounting::postOrderReturn($orderId, $refundAmount, round($reusableCost, 2), round($damagedCost, 2), $actor);
            } catch (Throwable $accErr) {
                Logger::error('OnlineFulfillment createOrderReturn accounting warning: ' . $accErr->getMessage(), $accErr);
            }

            return [
                'success'         => true,
                'return_id'       => $returnId,
                'return_number'   => $returnNumber,
                'restocked_count' => $restockedItemsCount,
                'damaged_count'   => $damagedItemsCount,
                'message'         => "Return #{$returnNumber} processed successfully. {$restockedItemsCount} item(s) restocked, {$damagedItemsCount} damaged item(s) quarantined."
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to process return: ' . $e->getMessage()];
        }
    }

    // -------------------------------------------------------------------------
    // 6. RETRIEVAL & QUERY HELPERS
    // -------------------------------------------------------------------------

    public static function getCouriers(bool $activeOnly = true): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT * FROM `online_couriers`" . ($activeOnly ? " WHERE `is_active` = 1" : "") . " ORDER BY `name` ASC";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getOrderShipment(int $orderId): ?array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `online_shipments` WHERE `order_id` = :oid ORDER BY `id` DESC LIMIT 1");
        $stmt->execute([':oid' => $orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function getOrderReturns(int $orderId): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `online_order_returns` WHERE `order_id` = :oid ORDER BY `id` DESC");
        $stmt->execute([':oid' => $orderId]);
        $returns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($returns as &$ret) {
            $itemStmt = $db->prepare("
                SELECT ri.*, p.`name` AS `product_name`, p.`title` AS `product_title`
                FROM `online_order_return_items` ri
                JOIN `online_products` p ON ri.`online_product_id` = p.`id`
                WHERE ri.`return_id` = :rid
            ");
            $itemStmt->execute([':rid' => $ret['id']]);
            $ret['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $returns;
    }

    public static function getShipmentsList(array $filters = [], int $page = 1, int $limit = 25): array
    {
        $db = Database::getInstance()->getConnection();
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $where = ["1=1"];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = "s.`shipment_status` = :st";
            $params[':st'] = $filters['status'];
        }

        if (!empty($filters['cod_status'])) {
            $where[] = "s.`cod_collected_status` = :cod_st";
            $params[':cod_st'] = $filters['cod_status'];
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = "(
                s.`tracking_number` LIKE :s1 OR
                s.`courier_name` LIKE :s2 OR
                o.`order_number` LIKE :s3 OR
                o.`customer_name` LIKE :s4 OR
                o.`customer_phone` LIKE :s5 OR
                o.`city` LIKE :s6
            )";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
            $params[':s5'] = $term;
            $params[':s6'] = $term;
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $db->prepare("
            SELECT COUNT(*)
            FROM `online_shipments` s
            JOIN `online_orders` o ON s.`order_id` = o.`id`
            WHERE {$whereSql}
        ");
        $countStmt->execute($params);
        $totalItems = (int)$countStmt->fetchColumn();

        $sql = "
            SELECT s.*,
                   o.`order_number`, o.`customer_name`, o.`customer_phone`, o.`city`, o.`district`,
                   o.`payment_method`, o.`payment_status`, o.`total_amount` AS `order_total_amount`
            FROM `online_shipments` s
            JOIN `online_orders` o ON s.`order_id` = o.`id`
            WHERE {$whereSql}
            ORDER BY s.`id` DESC
            LIMIT {$limit} OFFSET {$offset}
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $shipments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'shipments'   => $shipments,
            'total_items' => $totalItems,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => (int)ceil($totalItems / $limit)
        ];
    }

    public static function getDeliveryMetrics(): array
    {
        $db = Database::getInstance()->getConnection();

        $activeDispatches = (int)$db->query("SELECT COUNT(*) FROM `online_shipments` WHERE `shipment_status` IN ('manifested', 'picked_up', 'in_transit', 'out_for_delivery')")->fetchColumn();
        $pendingCod = (float)$db->query("SELECT COALESCE(SUM(`cod_amount`), 0.00) FROM `online_shipments` WHERE `cod_collected_status` = 'pending'")->fetchColumn();
        $deliveredCount = (int)$db->query("SELECT COUNT(*) FROM `online_shipments` WHERE `shipment_status` = 'delivered'")->fetchColumn();
        $returnedCount = (int)$db->query("SELECT COUNT(*) FROM `online_shipments` WHERE `shipment_status` = 'returned'")->fetchColumn();

        return [
            'active_dispatches' => $activeDispatches,
            'pending_cod'       => $pendingCod,
            'delivered_count'   => $deliveredCount,
            'returned_count'    => $returnedCount
        ];
    }

    // -------------------------------------------------------------------------
    // 7. PUBLIC STOREFRONT TRACKING LOOKUP (PRIVACY PRESERVED)
    // -------------------------------------------------------------------------

    /**
     * Public tracking lookup: verifies order number AND customer phone (or last 4 digits)
     * Returns sanitized tracking timeline without exposing sensitive internal costs or staff notes.
     */
    public static function trackPublicShipment(string $orderNumber, string $phoneOrLast4): array
    {
        $orderNumber = trim($orderNumber);
        $phoneInput = preg_replace('/\D+/', '', $phoneOrLast4);

        if ($orderNumber === '' || strlen($phoneInput) < 4) {
            return [
                'success' => false,
                'message' => 'Please provide a valid Order Number and the phone number used when placing the order.'
            ];
        }

        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `order_number` = :ord LIMIT 1");
        $stmt->execute([':ord' => $orderNumber]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return [
                'success' => false,
                'message' => 'No order found matching the provided reference.'
            ];
        }

        // Verify phone number (full match or last 4 digits match)
        $cleanOrderPhone = preg_replace('/\D+/', '', (string)$order['customer_phone']);
        $last4Order = substr($cleanOrderPhone, -4);
        $last4Input = substr($phoneInput, -4);

        if ($cleanOrderPhone !== $phoneInput && $last4Order !== $last4Input) {
            return [
                'success' => false,
                'message' => 'Phone verification failed for this order. Please verify your phone number.'
            ];
        }

        // Fetch shipment
        $shipment = self::getOrderShipment((int)$order['id']);

        // Fetch public status timeline
        $histStmt = $db->prepare("
            SELECT `status_to`, `notes`, `created_at`
            FROM `online_order_status_history`
            WHERE `order_id` = :oid
            ORDER BY `id` ASC
        ");
        $histStmt->execute([':oid' => $order['id']]);
        $timeline = $histStmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch line items (title and quantity only)
        $itemStmt = $db->prepare("SELECT `product_title`, `quantity` FROM `online_order_items` WHERE `order_id` = :oid");
        $itemStmt->execute([':oid' => $order['id']]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'success'          => true,
            'order_number'     => $order['order_number'],
            'order_date'       => $order['created_at'],
            'order_status'     => $order['order_status'],
            'payment_method'   => $order['payment_method'],
            'payment_status'   => $order['payment_status'],
            'delivery_city'    => $order['city'],
            'delivery_district'=> $order['district'],
            'items'            => $items,
            'shipment'         => $shipment ? [
                'courier_name'    => $shipment['courier_name'],
                'tracking_number' => $shipment['tracking_number'],
                'tracking_url'    => $shipment['tracking_url'],
                'shipment_status' => $shipment['shipment_status'],
                'dispatched_at'   => $shipment['dispatched_at'],
                'delivered_at'    => $shipment['delivered_at']
            ] : null,
            'timeline'         => $timeline
        ];
    }
}

