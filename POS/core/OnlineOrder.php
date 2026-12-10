<?php
/**
 * Curtiss POS - Online Store Orders, Cart, Delivery Engine & 3-Day Stock Reservations
 * Stage 06: Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/OnlineContext.php';

class OnlineOrder
{
    public const DEFAULT_RESERVATION_DAYS = 3;
    public const DEFAULT_DELIVERY_FEE     = 450.00;
    public const FREE_DELIVERY_THRESHOLD  = 10000.00;

    // -------------------------------------------------------------------------
    // 1. DELIVERY CALCULATION ENGINE
    // -------------------------------------------------------------------------

    /**
     * Calculate delivery fee based on deterministic rule priority:
     * 1. Promotional Free Delivery (if enabled via setting) -> 0.00
     * 2. Subtotal >= free_delivery_threshold -> 0.00
     * 3. Standard flat delivery fee (default 450.00)
     */
    public static function calculateDeliveryFee(float $subtotal, ?string $district = null): array
    {
        $settings = OnlineContext::getAllSettings();

        $promoEnabled = !empty($settings['promo_free_delivery_enabled']) && (string)$settings['promo_free_delivery_enabled'] === '1';
        $threshold = isset($settings['free_delivery_threshold']) ? (float)$settings['free_delivery_threshold'] : self::FREE_DELIVERY_THRESHOLD;
        $standardFee = isset($settings['default_delivery_fee']) ? (float)$settings['default_delivery_fee'] : self::DEFAULT_DELIVERY_FEE;

        // Rule 1: Promotional Free Delivery
        if ($promoEnabled) {
            return [
                'delivery_fee'          => 0.00,
                'rule_applied'          => 'promotional_free',
                'threshold'             => $threshold,
                'qualifies_for_free'    => true,
                'amount_needed_for_free'=> 0.00,
                'message'               => 'Free delivery applied via limited-time promotion!'
            ];
        }

        // Rule 2: Free Delivery Threshold
        if ($subtotal >= $threshold && $threshold > 0) {
            return [
                'delivery_fee'          => 0.00,
                'rule_applied'          => 'free_threshold',
                'threshold'             => $threshold,
                'qualifies_for_free'    => true,
                'amount_needed_for_free'=> 0.00,
                'message'               => 'Order qualifies for free island-wide delivery!'
            ];
        }

        // Rule 3: Standard Flat Delivery Fee
        $needed = max(0.00, $threshold - $subtotal);
        return [
            'delivery_fee'          => $standardFee,
            'rule_applied'          => 'standard_flat',
            'threshold'             => $threshold,
            'qualifies_for_free'    => false,
            'amount_needed_for_free'=> $needed,
            'message'               => $needed > 0
                ? "Add LKR " . number_format($needed, 2) . " more for free delivery!"
                : "Standard island-wide delivery."
        ];
    }

    // -------------------------------------------------------------------------
    // 2. CART PERSISTENCE & STOCK VALIDATION
    // -------------------------------------------------------------------------

    /**
     * Resolve or create active cart
     */
    public static function getOrCreateCartId(?int $customerId, ?string $sessionToken): int
    {
        $db = Database::getInstance()->getConnection();

        if ($customerId && $customerId > 0) {
            $stmt = $db->prepare("SELECT `id` FROM `online_cart` WHERE `customer_id` = :cid ORDER BY `id` DESC LIMIT 1");
            $stmt->execute([':cid' => $customerId]);
            $cartId = $stmt->fetchColumn();

            if ($cartId) {
                return (int)$cartId;
            }

            $ins = $db->prepare("INSERT INTO `online_cart` (`customer_id`, `created_at`) VALUES (:cid, NOW())");
            $ins->execute([':cid' => $customerId]);
            return (int)$db->lastInsertId();
        }

        $token = $sessionToken ?: 'anon_' . bin2hex(random_bytes(16));
        $stmt = $db->prepare("SELECT `id` FROM `online_cart` WHERE `session_token` = :st ORDER BY `id` DESC LIMIT 1");
        $stmt->execute([':st' => $token]);
        $cartId = $stmt->fetchColumn();

        if ($cartId) {
            return (int)$cartId;
        }

        $ins = $db->prepare("INSERT INTO `online_cart` (`session_token`, `created_at`) VALUES (:st, NOW())");
        $ins->execute([':st' => $token]);
        return (int)$db->lastInsertId();
    }

    /**
     * Get available online stock for a product or variant
     * Formula: Available = quantity - reserved_quantity
     */
    public static function getAvailableStock(int $productId, ?int $variantId = null): float
    {
        $db = Database::getInstance()->getConnection();

        if ($variantId && $variantId > 0) {
            $stmt = $db->prepare("
                SELECT GREATEST(0.00, `quantity` - `reserved_quantity`) AS `available`
                FROM `online_inventory`
                WHERE `online_product_id` = :pid AND `online_variant_id` = :vid
                LIMIT 1
            ");
            $stmt->execute([':pid' => $productId, ':vid' => $variantId]);
        } else {
            $stmt = $db->prepare("
                SELECT GREATEST(0.00, `quantity` - `reserved_quantity`) AS `available`
                FROM `online_inventory`
                WHERE `online_product_id` = :pid AND (`online_variant_id` IS NULL OR `online_variant_id` = 0)
                LIMIT 1
            ");
            $stmt->execute([':pid' => $productId]);
        }

        $val = $stmt->fetchColumn();
        return $val !== false ? (float)$val : 0.00;
    }

    /**
     * Add item to cart with available stock validation
     */
    public static function addToCart(?int $customerId, ?string $sessionToken, int $productId, ?int $variantId, int $quantity): array
    {
        if ($quantity <= 0) {
            return ['success' => false, 'message' => 'Quantity must be at least 1.'];
        }

        // On-the-fly release of expired reservations to ensure maximum stock availability
        self::releaseExpiredReservations();

        $available = self::getAvailableStock($productId, $variantId);
        $cartId = self::getOrCreateCartId($customerId, $sessionToken);

        $db = Database::getInstance()->getConnection();

        // Check if item already in cart
        $checkStmt = $db->prepare("
            SELECT `id`, `quantity` FROM `online_cart_items`
            WHERE `cart_id` = :cid AND `online_product_id` = :pid
              AND " . ($variantId ? "`online_variant_id` = :vid" : "(`online_variant_id` IS NULL OR `online_variant_id` = 0)") . "
            LIMIT 1
        ");
        $params = [':cid' => $cartId, ':pid' => $productId];
        if ($variantId) $params[':vid'] = $variantId;
        $checkStmt->execute($params);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        $currentQty = $existing ? (int)$existing['quantity'] : 0;
        $newTotalQty = $currentQty + $quantity;

        if ($newTotalQty > $available) {
            return [
                'success'   => false,
                'message'   => "Cannot add {$quantity} more. Only " . (int)$available . " unit(s) available in stock (you already have {$currentQty} in cart).",
                'available' => $available
            ];
        }

        if ($existing) {
            $db->prepare("UPDATE `online_cart_items` SET `quantity` = :q, `updated_at` = NOW() WHERE `id` = :id")
               ->execute([':q' => $newTotalQty, ':id' => $existing['id']]);
        } else {
            $ins = $db->prepare("
                INSERT INTO `online_cart_items` (`cart_id`, `online_product_id`, `online_variant_id`, `quantity`, `created_at`)
                VALUES (:cid, :pid, :vid, :q, NOW())
            ");
            $ins->execute([
                ':cid' => $cartId,
                ':pid' => $productId,
                ':vid' => $variantId ?: null,
                ':q'   => $quantity
            ]);
        }

        return [
            'success'   => true,
            'message'   => 'Item added to cart successfully.',
            'cart_id'   => $cartId
        ];
    }

    /**
     * Update quantity of a cart line item
     */
    public static function updateCartItem(?int $customerId, ?string $sessionToken, int $cartItemId, int $quantity): array
    {
        $cartId = self::getOrCreateCartId($customerId, $sessionToken);
        $db = Database::getInstance()->getConnection();

        if ($quantity <= 0) {
            $db->prepare("DELETE FROM `online_cart_items` WHERE `id` = :id AND `cart_id` = :cid")
               ->execute([':id' => $cartItemId, ':cid' => $cartId]);
            return ['success' => true, 'message' => 'Item removed from cart.'];
        }

        $itemStmt = $db->prepare("SELECT * FROM `online_cart_items` WHERE `id` = :id AND `cart_id` = :cid LIMIT 1");
        $itemStmt->execute([':id' => $cartItemId, ':cid' => $cartId]);
        $item = $itemStmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return ['success' => false, 'message' => 'Cart item not found.'];
        }

        $available = self::getAvailableStock((int)$item['online_product_id'], !empty($item['online_variant_id']) ? (int)$item['online_variant_id'] : null);
        if ($quantity > $available) {
            return [
                'success'   => false,
                'message'   => "Requested quantity ({$quantity}) exceeds available stock (" . (int)$available . ").",
                'available' => $available
            ];
        }

        $db->prepare("UPDATE `online_cart_items` SET `quantity` = :q, `updated_at` = NOW() WHERE `id` = :id")
           ->execute([':q' => $quantity, ':id' => $cartItemId]);

        return ['success' => true, 'message' => 'Cart quantity updated.'];
    }

    /**
     * Remove item from cart
     */
    public static function removeFromCart(?int $customerId, ?string $sessionToken, int $cartItemId): array
    {
        $cartId = self::getOrCreateCartId($customerId, $sessionToken);
        $db = Database::getInstance()->getConnection();
        $db->prepare("DELETE FROM `online_cart_items` WHERE `id` = :id AND `cart_id` = :cid")
           ->execute([':id' => $cartItemId, ':cid' => $cartId]);

        return ['success' => true, 'message' => 'Item removed from cart.'];
    }

    /**
     * Clear all items in cart
     */
    public static function clearCart(?int $customerId, ?string $sessionToken): void
    {
        $cartId = self::getOrCreateCartId($customerId, $sessionToken);
        $db = Database::getInstance()->getConnection();
        $db->prepare("DELETE FROM `online_cart_items` WHERE `cart_id` = :cid")->execute([':cid' => $cartId]);
    }

    /**
     * Retrieve full cart details with product snapshots, totals, and delivery calculation
     */
    public static function getCart(?int $customerId, ?string $sessionToken): array
    {
        $cartId = self::getOrCreateCartId($customerId, $sessionToken);
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT ci.`id` AS `cart_item_id`, ci.`quantity`,
                   p.`id` AS `product_id`, COALESCE(p.`title`, p.`name`) AS `product_name`, p.`selling_price` AS `product_price`,
                   p.`cost_price` AS `product_cost`, p.`barcode` AS `product_sku`,
                   v.`id` AS `variant_id`, v.`sku` AS `variant_sku`, COALESCE(v.`selling_price`, v.`price`) AS `variant_price`,
                   v.`cost_price` AS `variant_cost`,
                   COALESCE(v.`selling_price`, v.`price`, p.`selling_price`) AS `effective_price`,
                   COALESCE(v.`cost_price`, p.`cost_price`, 0.00) AS `effective_cost`
            FROM `online_cart_items` ci
            JOIN `online_products` p ON ci.`online_product_id` = p.`id`
            LEFT JOIN `online_product_variants` v ON ci.`online_variant_id` = v.`id`
            WHERE ci.`cart_id` = :cid
            ORDER BY ci.`id` ASC
        ");
        $stmt->execute([':cid' => $cartId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        $subtotal = 0.00;
        $totalItems = 0;

        foreach ($rows as $r) {
            $unitPrice = (float)$r['effective_price'];
            $qty = (int)$r['quantity'];
            $lineSubtotal = round($unitPrice * $qty, 2);
            $subtotal += $lineSubtotal;
            $totalItems += $qty;

            $available = self::getAvailableStock((int)$r['product_id'], !empty($r['variant_id']) ? (int)$r['variant_id'] : null);

            $items[] = [
                'cart_item_id'    => (int)$r['cart_item_id'],
                'product_id'      => (int)$r['product_id'],
                'product_name'    => $r['product_name'],
                'variant_id'      => !empty($r['variant_id']) ? (int)$r['variant_id'] : null,
                'sku'             => !empty($r['variant_sku']) ? $r['variant_sku'] : ($r['product_sku'] ?? ''),
                'unit_price'      => $unitPrice,
                'unit_cost'       => (float)$r['effective_cost'],
                'quantity'        => $qty,
                'subtotal'        => $lineSubtotal,
                'available_stock' => $available,
                'is_in_stock'     => $available >= $qty
            ];
        }

        $deliveryInfo = self::calculateDeliveryFee($subtotal);
        $totalAmount = round($subtotal + $deliveryInfo['delivery_fee'], 2);

        return [
            'cart_id'      => $cartId,
            'items'        => $items,
            'total_items'  => $totalItems,
            'subtotal'     => $subtotal,
            'delivery'     => $deliveryInfo,
            'total_amount' => $totalAmount
        ];
    }

    // -------------------------------------------------------------------------
    // 3. ATOMIC ORDER CREATION & 3-DAY STOCK RESERVATION
    // -------------------------------------------------------------------------

    /**
     * Create an online order and atomically reserve stock for 3 days
     * 
     * $orderData requires:
     * - customer_id, customer_name, customer_phone, customer_email (optional)
     * - delivery_address, district, city, postal_code (optional)
     * - payment_method: 'cod', 'bank_transfer', 'card', 'koko'
     * - items: array of [product_id, variant_id, quantity, unit_price, product_title, variant_title, sku]
     * - notes: (optional)
     */
    public static function createOrder(array $orderData): array
    {
        $db = Database::getInstance()->getConnection();

        // 1. Validate inputs
        $customerName = trim($orderData['customer_name'] ?? '');
        $customerPhone = trim($orderData['customer_phone'] ?? '');
        $deliveryAddress = trim($orderData['delivery_address'] ?? '');
        $district = trim($orderData['district'] ?? '');
        $city = trim($orderData['city'] ?? '');
        $paymentMethod = $orderData['payment_method'] ?? 'cod';
        $items = $orderData['items'] ?? [];

        if ($customerName === '' || $customerPhone === '' || $deliveryAddress === '' || $district === '' || $city === '') {
            return ['success' => false, 'message' => 'Customer name, phone, address, district, and city are required.'];
        }

        if (empty($items)) {
            return ['success' => false, 'message' => 'Cannot create order with an empty item list.'];
        }

        // On-the-fly release of expired reservations before atomic check
        self::releaseExpiredReservations();

        // 2. Start Atomic Transaction
        $db->beginTransaction();

        try {
            $subtotal = 0.00;
            $validatedItems = [];

            // A. Row-level Lock and Stock Validation on `online_inventory`
            foreach ($items as $item) {
                $pid = (int)($item['product_id'] ?? 0);
                $vid = !empty($item['variant_id']) ? (int)$item['variant_id'] : null;
                $reqQty = (int)($item['quantity'] ?? 1);

                if ($pid <= 0 || $reqQty <= 0) {
                    throw new RuntimeException("Invalid product or quantity specified in order items.");
                }

                // Lock inventory record FOR UPDATE
                if ($vid && $vid > 0) {
                    $lockStmt = $db->prepare("
                        SELECT `id`, `quantity`, `reserved_quantity`
                        FROM `online_inventory`
                        WHERE `online_product_id` = :pid AND `online_variant_id` = :vid
                        FOR UPDATE
                    ");
                    $lockStmt->execute([':pid' => $pid, ':vid' => $vid]);
                } else {
                    $lockStmt = $db->prepare("
                        SELECT `id`, `quantity`, `reserved_quantity`
                        FROM `online_inventory`
                        WHERE `online_product_id` = :pid AND (`online_variant_id` IS NULL OR `online_variant_id` = 0)
                        FOR UPDATE
                    ");
                    $lockStmt->execute([':pid' => $pid]);
                }

                $inv = $lockStmt->fetch(PDO::FETCH_ASSOC);
                $currQty = $inv ? (float)$inv['quantity'] : 0.00;
                $currReserved = $inv ? (float)$inv['reserved_quantity'] : 0.00;
                $available = max(0.00, $currQty - $currReserved);

                if ($available < $reqQty) {
                    $prodTitle = $item['product_title'] ?? "Product #{$pid}";
                    throw new RuntimeException("Insufficient online stock for '{$prodTitle}'. Available: " . (int)$available . ", Requested: {$reqQty}.");
                }

                // Fetch product details for snapshot
                $prodStmt = $db->prepare("SELECT `title`, `name`, `selling_price`, `cost_price`, `barcode` FROM `online_products` WHERE `id` = :id");
                $prodStmt->execute([':id' => $pid]);
                $prod = $prodStmt->fetch(PDO::FETCH_ASSOC);

                $unitPrice = isset($item['unit_price']) ? (float)$item['unit_price'] : (float)($prod['selling_price'] ?? 0.00);
                $unitCost = (float)($prod['cost_price'] ?? 0.00);
                $sku = $item['sku'] ?? ($prod['barcode'] ?? '');
                $prodTitle = $item['product_title'] ?? ($prod['title'] ?? ($prod['name'] ?? 'Online Product'));
                $variantTitle = $item['variant_title'] ?? ($vid ? "Variant #{$vid}" : '');

                // Check FIFO lot cost snapshot if lot exists
                $lotStmt = $db->prepare("
                    SELECT `unit_cost` FROM `online_stock_lots`
                    WHERE `online_product_id` = :pid " . ($vid ? "AND `online_variant_id` = :vid" : "") . "
                      AND `remaining_quantity` > 0 AND `status` = 'active'
                    ORDER BY `id` ASC LIMIT 1
                ");
                $lotParams = [':pid' => $pid];
                if ($vid) $lotParams[':vid'] = $vid;
                $lotStmt->execute($lotParams);
                $lotCost = $lotStmt->fetchColumn();
                if ($lotCost !== false && (float)$lotCost > 0) {
                    $unitCost = (float)$lotCost;
                }

                $lineSubtotal = round($unitPrice * $reqQty, 2);
                $subtotal += $lineSubtotal;

                $validatedItems[] = [
                    'inventory_id'   => $inv ? (int)$inv['id'] : null,
                    'product_id'     => $pid,
                    'variant_id'     => $vid,
                    'product_title'  => $prodTitle,
                    'variant_title'  => $variantTitle,
                    'sku'            => $sku,
                    'unit_price'     => $unitPrice,
                    'unit_cost'      => $unitCost,
                    'quantity'       => $reqQty,
                    'subtotal'       => $lineSubtotal
                ];
            }

            // B. Calculate Delivery Snapshot
            $deliveryInfo = self::calculateDeliveryFee($subtotal, $district);
            $deliveryFee = (float)$deliveryInfo['delivery_fee'];
            $ruleApplied = (string)$deliveryInfo['rule_applied'];
            $discountAmount = 0.00;
            $totalAmount = round($subtotal + $deliveryFee - $discountAmount, 2);

            // C. Generate Unique Order Number: ORD-ONL-YYYYMMDD-XXXX
            $orderNumber = 'ORD-ONL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

            // D. Set 3-Day Stock Reservation Window
            $reservationDays = (int)(OnlineContext::getAllSettings()['stock_reservation_days'] ?? self::DEFAULT_RESERVATION_DAYS);
            $reservedUntil = date('Y-m-d H:i:s', strtotime("+{$reservationDays} days"));

            $orderStatus = ($paymentMethod === 'cod') ? 'processing' : 'pending_payment';
            $paymentStatus = 'pending';

            // E. Insert Order Header
            $orderStmt = $db->prepare("
                INSERT INTO `online_orders` (
                    `order_number`, `customer_id`, `customer_name`, `customer_phone`, `customer_email`,
                    `delivery_address`, `district`, `city`, `postal_code`,
                    `subtotal`, `delivery_fee`, `delivery_rule_applied`, `discount_amount`, `total_amount`,
                    `payment_method`, `payment_status`, `order_status`, `reserved_until`,
                    `notes`, `created_at`
                ) VALUES (
                    :ord_num, :cid, :cname, :cphone, :cemail,
                    :daddr, :dist, :city, :postal,
                    :sub, :fee, :rule, :disc, :total,
                    :pmethod, :pstatus, :ostatus, :res_until,
                    :notes, NOW()
                )
            ");
            $orderStmt->execute([
                ':ord_num'   => $orderNumber,
                ':cid'       => !empty($orderData['customer_id']) ? (int)$orderData['customer_id'] : null,
                ':cname'     => $customerName,
                ':cphone'    => $customerPhone,
                ':cemail'    => $orderData['customer_email'] ?? null,
                ':daddr'     => $deliveryAddress,
                ':dist'      => $district,
                ':city'      => $city,
                ':postal'    => $orderData['postal_code'] ?? null,
                ':sub'       => $subtotal,
                ':fee'       => $deliveryFee,
                ':rule'      => $ruleApplied,
                ':disc'      => $discountAmount,
                ':total'     => $totalAmount,
                ':pmethod'   => $paymentMethod,
                ':pstatus'   => $paymentStatus,
                ':ostatus'   => $orderStatus,
                ':res_until' => $reservedUntil,
                ':notes'     => $orderData['notes'] ?? null
            ]);
            $orderId = (int)$db->lastInsertId();

            // F. Insert Order Items, Increment Inventory Reservation & Record Reservation Records
            $insertItemStmt = $db->prepare("
                INSERT INTO `online_order_items` (
                    `order_id`, `online_product_id`, `variant_id`, `product_title`, `variant_title`,
                    `sku`, `unit_price`, `unit_cost`, `quantity`, `subtotal`, `created_at`
                ) VALUES (
                    :oid, :pid, :vid, :ptitle, :vtitle,
                    :sku, :uprice, :ucost, :qty, :sub, NOW()
                )
            ");

            $insertResStmt = $db->prepare("
                INSERT INTO `online_stock_reservations` (
                    `order_id`, `online_product_id`, `online_variant_id`, `quantity`,
                    `reserved_until`, `status`, `created_at`
                ) VALUES (
                    :oid, :pid, :vid, :qty, :until, 'active', NOW()
                )
            ");

            $updateInvStmt = $db->prepare("
                UPDATE `online_inventory`
                SET `reserved_quantity` = `reserved_quantity` + :qty, `updated_at` = NOW()
                WHERE `id` = :id
            ");

            foreach ($validatedItems as $vItem) {
                // Insert item line
                $insertItemStmt->execute([
                    ':oid'    => $orderId,
                    ':pid'    => $vItem['product_id'],
                    ':vid'    => $vItem['variant_id'],
                    ':ptitle' => $vItem['product_title'],
                    ':vtitle' => $vItem['variant_title'],
                    ':sku'    => $vItem['sku'],
                    ':uprice' => $vItem['unit_price'],
                    ':ucost'  => $vItem['unit_cost'],
                    ':qty'    => $vItem['quantity'],
                    ':sub'    => $vItem['subtotal']
                ]);

                // Record 3-day reservation
                $insertResStmt->execute([
                    ':oid'   => $orderId,
                    ':pid'   => $vItem['product_id'],
                    ':vid'   => $vItem['variant_id'],
                    ':qty'   => $vItem['quantity'],
                    ':until' => $reservedUntil
                ]);

                // Increment reserved quantity in online inventory
                if ($vItem['inventory_id']) {
                    $updateInvStmt->execute([
                        ':qty' => $vItem['quantity'],
                        ':id'  => $vItem['inventory_id']
                    ]);
                }
            }

            // G. Status History Initial Record
            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, NULL, :to, :notes, :by, NOW()
                )
            ")->execute([
                ':oid'   => $orderId,
                ':to'    => $orderStatus,
                ':notes' => "Order placed via Online Store with 3-day stock reservation until {$reservedUntil}",
                ':by'    => $customerName
            ]);

            // H. Clear Cart if applicable
            if (!empty($orderData['cart_id'])) {
                $db->prepare("DELETE FROM `online_cart_items` WHERE `cart_id` = :cid")
                   ->execute([':cid' => (int)$orderData['cart_id']]);
            }

            // Commit atomic transaction
            $db->commit();

            // Record initial payment attempt in online_payments
            require_once __DIR__ . '/OnlinePayment.php';
            OnlinePayment::createPaymentAttempt($orderId, $paymentMethod, $totalAmount);

            // Auto-post accounting for COD orders (auto-approved into processing)
            if ($paymentMethod === 'cod') {
                try {
                    require_once __DIR__ . '/OnlineAccounting.php';
                    OnlineAccounting::postOrderSale($orderId, 'System');
                } catch (Throwable $accErr) {
                    Logger::error('OnlineOrder COD accounting hook warning: ' . $accErr->getMessage(), $accErr);
                }
            }

            // Queue/log WhatsApp notifications safely (never fails order creation if unconfigured)
            try {
                require_once __DIR__ . '/OnlineWhatsApp.php';
                $waVars = [
                    'customer_name'  => $customerName,
                    'order_number'   => $orderNumber,
                    'total_amount'   => number_format($totalAmount, 2),
                    'customer_phone' => $customerPhone,
                    'payment_method' => strtoupper($paymentMethod),
                ];
                OnlineWhatsApp::dispatchEvent('order_placed', $customerPhone, $waVars, $orderId, $customerId ?: null);
                OnlineWhatsApp::dispatchAdminAlert('admin_new_order', $waVars, $orderId);
            } catch (Throwable $waErr) {
                Logger::error('OnlineOrder WhatsApp hook warning: ' . $waErr->getMessage(), $waErr);
            }

            Audit::log('ONLINE_ORDER_CREATED', 'OnlineOrder', $orderId, null, [
                'order_number'    => $orderNumber,
                'customer_phone'  => $customerPhone,
                'total_amount'    => $totalAmount,
                'reserved_until'  => $reservedUntil,
                'items_count'     => count($validatedItems)
            ]);

            return [
                'success'        => true,
                'order_id'       => $orderId,
                'order_number'   => $orderNumber,
                'total_amount'   => $totalAmount,
                'delivery_fee'   => $deliveryFee,
                'reserved_until' => $reservedUntil,
                'message'        => 'Order placed successfully. Items reserved for 3 days.'
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    // -------------------------------------------------------------------------
    // 4. RESERVATION EXPIRY & SAFE RELEASE ENGINE
    // -------------------------------------------------------------------------

    /**
     * Safely releases expired 3-day stock reservations without touching physical branch inventory
     */
    public static function releaseExpiredReservations(): int
    {
        $db = Database::getInstance()->getConnection();

        // Find active reservations past their reserved_until timestamp
        $stmt = $db->query("
            SELECT r.*, o.`order_number`, o.`order_status`
            FROM `online_stock_reservations` r
            JOIN `online_orders` o ON r.`order_id` = o.`id`
            WHERE r.`status` = 'active'
              AND r.`reserved_until` < NOW()
              AND o.`order_status` IN ('pending_payment', 'processing')
        ");
        $expired = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($expired)) {
            return 0;
        }

        $releasedCount = 0;
        $affectedOrderIds = [];

        foreach ($expired as $res) {
            $db->beginTransaction();
            try {
                // Decrement online_inventory.reserved_quantity safely
                if (!empty($res['online_variant_id'])) {
                    $decStmt = $db->prepare("
                        UPDATE `online_inventory`
                        SET `reserved_quantity` = GREATEST(0.00, `reserved_quantity` - :qty), `updated_at` = NOW()
                        WHERE `online_product_id` = :pid AND `online_variant_id` = :vid
                    ");
                    $decStmt->execute([
                        ':qty' => $res['quantity'],
                        ':pid' => $res['online_product_id'],
                        ':vid' => $res['online_variant_id']
                    ]);
                } else {
                    $decStmt = $db->prepare("
                        UPDATE `online_inventory`
                        SET `reserved_quantity` = GREATEST(0.00, `reserved_quantity` - :qty), `updated_at` = NOW()
                        WHERE `online_product_id` = :pid AND (`online_variant_id` IS NULL OR `online_variant_id` = 0)
                    ");
                    $decStmt->execute([
                        ':qty' => $res['quantity'],
                        ':pid' => $res['online_product_id']
                    ]);
                }

                // Mark reservation as released
                $db->prepare("
                    UPDATE `online_stock_reservations`
                    SET `status` = 'released', `release_reason` = '3_day_reservation_expired', `released_at` = NOW()
                    WHERE `id` = :id
                ")->execute([':id' => $res['id']]);

                $affectedOrderIds[(int)$res['order_id']] = true;
                $releasedCount++;
                $db->commit();

            } catch (Throwable $e) {
                $db->rollBack();
                Logger::log("Failed to release expired reservation #{$res['id']}: " . $e->getMessage());
            }
        }

        // Cancel orders where reservations were released due to expiry
        foreach (array_keys($affectedOrderIds) as $orderId) {
            $checkStillActive = $db->prepare("
                SELECT COUNT(*) FROM `online_stock_reservations`
                WHERE `order_id` = :oid AND `status` = 'active'
            ");
            $checkStillActive->execute([':oid' => $orderId]);
            if ((int)$checkStillActive->fetchColumn() === 0) {
                $db->prepare("
                    UPDATE `online_orders`
                    SET `order_status` = 'cancelled',
                        `cancellation_reason` = '3-day reservation window expired without payment confirmation',
                        `cancelled_at` = NOW()
                    WHERE `id` = :oid AND `order_status` IN ('pending_payment', 'processing')
                ")->execute([':oid' => $orderId]);

                $db->prepare("
                    INSERT INTO `online_order_status_history` (
                        `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                    ) VALUES (
                        :oid, 'processing', 'cancelled', 'Automated 3-day reservation expiry release', 'system', NOW()
                    )
                ")->execute([':oid' => $orderId]);

                Audit::log('ONLINE_RESERVATION_EXPIRED', 'OnlineOrder', $orderId, null, [
                    'reason' => '3_day_reservation_expired'
                ]);
            }
        }

        return $releasedCount;
    }

    // -------------------------------------------------------------------------
    // 5. PRE-DISPATCH ORDER CANCELLATION ENGINE
    // -------------------------------------------------------------------------

    /**
     * Cancel an order prior to dispatch and safely release all reserved inventory
     * Dispatched and Delivered orders CANNOT be cancelled through this flow.
     */
    public static function cancelOrder(int $orderId, string $reason, string $actor = 'system'): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['success' => false, 'message' => 'A mandatory cancellation reason must be provided.'];
        }

        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return ['success' => false, 'message' => 'Order record not found.'];
        }

        $currentStatus = $order['order_status'];

        if (in_array($currentStatus, ['dispatched', 'delivered'], true)) {
            return [
                'success' => false,
                'message' => "Order #{$order['order_number']} has already been {$currentStatus}. It cannot be cancelled directly; please use the Returns/Recovery workflow."
            ];
        }

        if ($currentStatus === 'cancelled') {
            return ['success' => false, 'message' => 'This order is already cancelled.'];
        }

        $db->beginTransaction();

        try {
            // Find active reservations for this order
            $resStmt = $db->prepare("
                SELECT * FROM `online_stock_reservations`
                WHERE `order_id` = :oid AND `status` = 'active'
                FOR UPDATE
            ");
            $resStmt->execute([':oid' => $orderId]);
            $reservations = $resStmt->fetchAll(PDO::FETCH_ASSOC);

            // Release each reserved line item from online_inventory
            foreach ($reservations as $res) {
                if (!empty($res['online_variant_id'])) {
                    $decStmt = $db->prepare("
                        UPDATE `online_inventory`
                        SET `reserved_quantity` = GREATEST(0.00, `reserved_quantity` - :qty), `updated_at` = NOW()
                        WHERE `online_product_id` = :pid AND `online_variant_id` = :vid
                    ");
                    $decStmt->execute([
                        ':qty' => $res['quantity'],
                        ':pid' => $res['online_product_id'],
                        ':vid' => $res['online_variant_id']
                    ]);
                } else {
                    $decStmt = $db->prepare("
                        UPDATE `online_inventory`
                        SET `reserved_quantity` = GREATEST(0.00, `reserved_quantity` - :qty), `updated_at` = NOW()
                        WHERE `online_product_id` = :pid AND (`online_variant_id` IS NULL OR `online_variant_id` = 0)
                    ");
                    $decStmt->execute([
                        ':qty' => $res['quantity'],
                        ':pid' => $res['online_product_id']
                    ]);
                }

                // Mark reservation record as cancelled
                $db->prepare("
                    UPDATE `online_stock_reservations`
                    SET `status` = 'cancelled', `release_reason` = :reason, `released_at` = NOW()
                    WHERE `id` = :id
                ")->execute([':reason' => $reason, ':id' => $res['id']]);
            }

            // Update order status to cancelled
            $db->prepare("
                UPDATE `online_orders`
                SET `order_status` = 'cancelled',
                    `cancellation_reason` = :reason,
                    `cancelled_at` = NOW()
                WHERE `id` = :id
            ")->execute([':reason' => $reason, ':id' => $orderId]);

            // Add status history entry
            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, :from, 'cancelled', :notes, :by, NOW()
                )
            ")->execute([
                ':oid'   => $orderId,
                ':from'  => $currentStatus,
                ':notes' => "Cancelled: " . $reason,
                ':by'    => $actor
            ]);

            $db->commit();

            Audit::log('ONLINE_ORDER_CANCELLED', 'OnlineOrder', $orderId, [
                'status' => $currentStatus
            ], [
                'status' => 'cancelled',
                'reason' => $reason,
                'actor'  => $actor
            ]);

            // Reverse any posted order_sale accounting journal if present
            try {
                require_once __DIR__ . '/OnlineAccounting.php';
                $jeStmt = $db->prepare("SELECT `id` FROM `online_journal_entries` WHERE `source_type` = 'order_sale' AND `source_id` = :oid AND `is_reversed` = 0 LIMIT 1");
                $jeStmt->execute([':oid' => $orderId]);
                $jeId = (int)$jeStmt->fetchColumn();
                if ($jeId > 0) {
                    OnlineAccounting::reverseJournalEntry($jeId, "Order cancelled: {$reason}", $actor);
                }
            } catch (Throwable $accErr) {
                Logger::error('OnlineOrder cancel accounting hook warning: ' . $accErr->getMessage(), $accErr);
            }

            // Queue WhatsApp cancellation notice
            try {
                require_once __DIR__ . '/OnlineWhatsApp.php';
                OnlineWhatsApp::dispatchEvent('order_cancelled', (string)$order['customer_phone'], [
                    'customer_name' => $order['customer_name'],
                    'order_number'  => $order['order_number'],
                    'reason'        => $reason,
                ], $orderId, !empty($order['customer_id']) ? (int)$order['customer_id'] : null);
            } catch (Throwable $waErr) {
                Logger::error('OnlineOrder cancel WhatsApp hook warning: ' . $waErr->getMessage(), $waErr);
            }

            return [
                'success' => true,
                'message' => "Order #{$order['order_number']} has been cancelled and its stock reservations have been safely released."
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return [
                'success' => false,
                'message' => "Failed to cancel order: " . $e->getMessage()
            ];
        }
    }

    // -------------------------------------------------------------------------
    // 6. ORDER RETRIEVAL & MANAGEMENT QUERIES
    // -------------------------------------------------------------------------

    /**
     * Get paginated orders list with search and filters for Management Panel
     */
    public static function getOrders(array $filters = [], int $page = 1, int $limit = 25): array
    {
        $db = Database::getInstance()->getConnection();
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $where = ["1=1"];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = "o.`order_status` = :st";
            $params[':st'] = $filters['status'];
        }

        if (!empty($filters['payment_status'])) {
            $where[] = "o.`payment_status` = :pst";
            $params[':pst'] = $filters['payment_status'];
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = "(
                o.`order_number` LIKE :s1 OR
                o.`customer_name` LIKE :s2 OR
                o.`customer_phone` LIKE :s3 OR
                o.`city` LIKE :s4 OR
                o.`district` LIKE :s5
            )";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
            $params[':s5'] = $term;
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM `online_orders` o WHERE {$whereSql}");
        $countStmt->execute($params);
        $totalItems = (int)$countStmt->fetchColumn();

        $sql = "
            SELECT o.*,
                   (SELECT COUNT(*) FROM `online_order_items` WHERE `order_id` = o.`id`) AS `items_count`,
                   (SELECT COUNT(*) FROM `online_stock_reservations` WHERE `order_id` = o.`id` AND `status` = 'active') AS `active_reservations_count`
            FROM `online_orders` o
            WHERE {$whereSql}
            ORDER BY o.`id` DESC
            LIMIT {$limit} OFFSET {$offset}
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'orders'       => $orders,
            'total_items'  => $totalItems,
            'page'         => $page,
            'limit'        => $limit,
            'total_pages'  => (int)ceil($totalItems / $limit)
        ];
    }

    /**
     * Get single order details including line items, reservations, and status history
     */
    public static function getOrder(int $orderId): ?array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null;
        }

        // Line items
        $itemStmt = $db->prepare("SELECT * FROM `online_order_items` WHERE `order_id` = :oid ORDER BY `id` ASC");
        $itemStmt->execute([':oid' => $orderId]);
        $order['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        // Reservations
        $resStmt = $db->prepare("SELECT * FROM `online_stock_reservations` WHERE `order_id` = :oid ORDER BY `id` ASC");
        $resStmt->execute([':oid' => $orderId]);
        $order['reservations'] = $resStmt->fetchAll(PDO::FETCH_ASSOC);

        // Status history
        $histStmt = $db->prepare("SELECT * FROM `online_order_status_history` WHERE `order_id` = :oid ORDER BY `id` ASC");
        $histStmt->execute([':oid' => $orderId]);
        $order['status_history'] = $histStmt->fetchAll(PDO::FETCH_ASSOC);

        // Payments & Bank Slips
        $payStmt = $db->prepare("SELECT * FROM `online_payments` WHERE `order_id` = :oid ORDER BY `id` DESC");
        $payStmt->execute([':oid' => $orderId]);
        $order['payments'] = $payStmt->fetchAll(PDO::FETCH_ASSOC);

        $slipStmt = $db->prepare("SELECT * FROM `online_bank_slips` WHERE `order_id` = :oid ORDER BY `id` DESC");
        $slipStmt->execute([':oid' => $orderId]);
        $order['bank_slips'] = $slipStmt->fetchAll(PDO::FETCH_ASSOC);

        return $order;
    }

    /**
     * Get summary metrics for Management Dashboard
     */
    public static function getOrderMetrics(): array
    {
        $db = Database::getInstance()->getConnection();

        $totalOrders = (int)$db->query("SELECT COUNT(*) FROM `online_orders`")->fetchColumn();
        $activeReservations = (int)$db->query("SELECT COUNT(*) FROM `online_stock_reservations` WHERE `status` = 'active'")->fetchColumn();
        $processingCount = (int)$db->query("SELECT COUNT(*) FROM `online_orders` WHERE `order_status` IN ('processing', 'pending_payment')")->fetchColumn();
        $totalOnlineRevenue = (float)$db->query("SELECT COALESCE(SUM(`total_amount`), 0.00) FROM `online_orders` WHERE `order_status` NOT IN ('cancelled')")->fetchColumn();

        return [
            'total_orders'        => $totalOrders,
            'active_reservations' => $activeReservations,
            'processing_count'    => $processingCount,
            'total_revenue'       => $totalOnlineRevenue
        ];
    }
}
