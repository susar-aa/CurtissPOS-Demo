<?php
/**
 * Curtiss POS - Sales & POS Billing Core Component (Stage 6)
 * Handles continuous invoice numbering, lot selection, discount parsing, and draft/hold workflows.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';

class Sale
{
    /**
     * Generate continuous integer invoice number (0001, 0002 ... 9999, 10000...)
     * Continuous across branches and time; never resets.
     */
    public static function generateInvoiceNumber(): string
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->query("SELECT MAX(CAST(invoice_no AS UNSIGNED)) AS max_inv FROM sales");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $nextNum = ((int)($row['max_inv'] ?? 0)) + 1;
            return sprintf('%04d', $nextNum);
        } catch (Throwable $e) {
            Logger::error("Failed to generate invoice number: " . $e->getMessage(), $e);
            return sprintf('%04d', rand(1000, 9999));
        }
    }

    /**
     * Parse discount input strings (e.g. '10', '10%', '10%+0.75')
     */
    public static function parseDiscount(?string $discountStr, float $baseAmount): array
    {
        $discountStr = trim((string)$discountStr);
        if ($discountStr === '' || $baseAmount <= 0) {
            return [
                'type'                 => 'none',
                'raw_value'            => '',
                'discount_amount'      => 0.00,
                'roundup_amount'       => 0.00,
                'total_discount'       => 0.00,
                'customer_facing_text' => ''
            ];
        }

        // Check round-up / added or deducted amount format e.g. "10%+25", "11%-12", "10+25", "10-25"
        if (preg_match('/^(.+?)\s*([+-])\s*([0-9]+(?:\.[0-9]+)?)$/', $discountStr, $matches)) {
            $basePart = trim($matches[1]);
            $operator = $matches[2];
            $offsetVal = (float)trim($matches[3]);

            $baseParsed = self::parseDiscount($basePart, $baseAmount);

            if ($operator === '+') {
                // Cashier entered +: ADD to the discount amount (e.g. 10%+25 or 100+25)
                $netDiscount = round($baseParsed['discount_amount'] + $offsetVal, 2);
                $roundupAmount = $offsetVal;
            } else {
                // Cashier entered -: DEDUCT from the discount amount (e.g. 10%-25 or 100-25)
                $netDiscount = round($baseParsed['discount_amount'] - $offsetVal, 2);
                $roundupAmount = -$offsetVal;
            }

            $finalDiscount = max(0.00, min($netDiscount, $baseAmount));

            return [
                'type'                 => 'roundup',
                'raw_value'            => $discountStr,
                'discount_amount'      => $finalDiscount,
                'roundup_amount'       => $roundupAmount,
                'total_discount'       => $finalDiscount,
                'customer_facing_text' => sprintf('%.2f', $finalDiscount)
            ];
        }

        // Percentage discount e.g. "10%"
        if (substr($discountStr, -1) === '%') {
            $pctVal = (float)rtrim($discountStr, '%');
            $discAmount = round($baseAmount * ($pctVal / 100), 2);
            $formattedPct = (floor($pctVal) == $pctVal) ? (string)(int)$pctVal : (string)$pctVal;
            return [
                'type'                 => 'percentage',
                'raw_value'            => $discountStr,
                'discount_amount'      => $discAmount,
                'roundup_amount'       => 0.00,
                'total_discount'       => $discAmount,
                'customer_facing_text' => $formattedPct . '%'
            ];
        }

        // Fixed numeric discount e.g. "10" or "50.00"
        $fixedVal = (float)$discountStr;
        $discAmount = round(min($fixedVal, $baseAmount), 2);
        return [
            'type'                 => 'fixed',
            'raw_value'            => $discountStr,
            'discount_amount'      => $discAmount,
            'roundup_amount'       => 0.00,
            'total_discount'       => $discAmount,
            'customer_facing_text' => sprintf('%.2f', $fixedVal)
        ];
    }

    /**
     * Calculate round-up suggestion for next sensible 10-value amount
     */
    public static function calculateRoundupSuggestion(float $payableAmount): ?array
    {
        if ($payableAmount <= 0) {
            return null;
        }

        $nextTen = ceil($payableAmount / 10.00) * 10.00;
        $diff = round($nextTen - $payableAmount, 2);

        if ($diff > 0.00 && $diff < 10.00) {
            return [
                'suggested_roundup' => $diff,
                'suggested_total'   => $nextTen
            ];
        }

        return null;
    }

    /**
     * Get or create a default lot for product on branch (supports negative stock sales)
     */
    public static function getOrCreateDefaultProductLot(int $productId, int $branchId): array
    {
        $existing = Database::fetchOne("
            SELECT id, lot_number, product_id, branch_id, cost, selling_price, remaining_quantity, expiry_date, batch_number, status
            FROM product_lots 
            WHERE product_id = :pid AND branch_id = :bid
            ORDER BY (remaining_quantity > 0) DESC, (status = 'active') DESC, id DESC
            LIMIT 1
        ", [':pid' => $productId, ':bid' => $branchId]);

        if ($existing) {
            return $existing;
        }

        $prod = Database::fetchOne("
            SELECT id, name, cost, selling_price 
            FROM products 
            WHERE id = :id
        ", [':id' => $productId]);

        $cost = $prod ? (float)$prod['cost'] : 0.00;
        $price = $prod ? (float)$prod['selling_price'] : 0.00;
        $lotNumber = 'LOT-INIT-' . str_pad((string)$productId, 5, '0', STR_PAD_LEFT);

        Database::execute("
            INSERT INTO product_lots (lot_number, product_id, branch_id, cost, selling_price, initial_quantity, remaining_quantity, source_type, status)
            VALUES (:lot_no, :pid, :bid, :cost, :price, 0.00, 0.00, 'adjustment', 'active')
        ", [
            ':lot_no' => $lotNumber,
            ':pid'    => $productId,
            ':bid'    => $branchId,
            ':cost'   => $cost,
            ':price'  => $price
        ]);

        $lotId = (int)Database::lastInsertId();

        return [
            'id'                 => $lotId,
            'lot_id'             => $lotId,
            'lot_number'         => $lotNumber,
            'product_id'         => $productId,
            'branch_id'          => $branchId,
            'cost'               => $cost,
            'selling_price'      => $price,
            'remaining_quantity' => 0.00,
            'expiry_date'        => null,
            'batch_number'       => null,
            'status'             => 'active'
        ];
    }

    /**
     * Fetch active lots for product in branch (supports negative stock sales)
     */
    public static function getAvailableLotsForProduct(int $productId, int $branchId): array
    {
        try {
            $lots = Database::fetchAll("
                SELECT 
                    id AS lot_id,
                    lot_number,
                    product_id,
                    branch_id,
                    cost,
                    selling_price,
                    remaining_quantity,
                    expiry_date,
                    batch_number
                FROM product_lots
                WHERE product_id = :product_id 
                  AND branch_id = :branch_id 
                  AND status IN ('active', 'depleted')
                  AND (expiry_date IS NULL OR expiry_date >= CURRENT_DATE())
                ORDER BY 
                  (remaining_quantity > 0) DESC,
                  CASE WHEN expiry_date IS NOT NULL THEN 0 ELSE 1 END ASC,
                  expiry_date ASC,
                  id DESC
            ", [':product_id' => $productId, ':branch_id' => $branchId]);

            if (empty($lots)) {
                $defaultLot = self::getOrCreateDefaultProductLot($productId, $branchId);
                $lots[] = [
                    'lot_id'             => (int)$defaultLot['id'],
                    'lot_number'         => $defaultLot['lot_number'],
                    'product_id'         => $productId,
                    'branch_id'          => $branchId,
                    'cost'               => (float)$defaultLot['cost'],
                    'selling_price'      => (float)$defaultLot['selling_price'],
                    'remaining_quantity' => (float)$defaultLot['remaining_quantity'],
                    'expiry_date'        => null,
                    'batch_number'       => null
                ];
            }

            return $lots;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch available lots for product #{$productId}: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Search products for POS cashier interface with lot auto-selection capability
     */
    public static function searchProducts(int $branchId, string $query, bool $inStockOnly = false): array
    {
        try {
            $query = trim($query);
            if ($query === '') {
                return [];
            }

            $params = [
                ':branch_id'      => $branchId,
                ':branch_id_prod' => $branchId,
                ':branch_id_lots' => $branchId,
                ':exact_bc'       => $query,
                ':exact_sku'      => $query,
                ':order_bc'       => $query,
                ':order_sku'      => $query
            ];
            $where = ["p.branch_id = :branch_id_prod AND p.deleted_at IS NULL AND p.status = 'active' AND (p.sku IS NULL OR p.sku != 'SYS-GIFTCARD')"];

            $where[] = "(
                p.barcode = :exact_bc OR 
                p.sku = :exact_sku OR 
                p.barcode LIKE :q1 OR 
                p.sku LIKE :q2 OR 
                p.name LIKE :q3 OR 
                b.name LIKE :q4 OR 
                c.name LIKE :q5 OR 
                CAST(p.selling_price AS CHAR) LIKE :q6 OR 
                CONCAT('LKR ', FORMAT(p.selling_price, 2)) LIKE :q7 OR 
                CONCAT('Rs. ', FORMAT(p.selling_price, 2)) LIKE :q8
            )";
            $term = '%' . $query . '%';
            for ($i = 1; $i <= 8; $i++) {
                $params[":q{$i}"] = $term;
            }

            $whereSql = implode(' AND ', $where);
            $havingSql = $inStockOnly ? "HAVING (COALESCE(SUM(pl.remaining_quantity), 0) > 0 OR COALESCE(MAX(bi.quantity), 0) > 0)" : "";

            $products = Database::fetchAll("
                SELECT 
                    p.id AS product_id,
                    p.sku,
                    p.barcode,
                    p.name AS product_name,
                    p.cost AS default_cost,
                    p.selling_price AS default_price,
                    p.has_expiry,
                    MAX(b.name) AS brand_name,
                    MAX(c.name) AS category_name,
                    COALESCE(MAX(bi.quantity), 0.00) AS total_branch_stock
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :branch_id
                LEFT JOIN product_lots pl ON p.id = pl.product_id AND pl.branch_id = :branch_id_lots 
                     AND pl.status IN ('active', 'depleted') 
                     AND (pl.expiry_date IS NULL OR pl.expiry_date >= CURRENT_DATE())
                WHERE $whereSql
                GROUP BY p.id
                $havingSql
                ORDER BY 
                    (CASE WHEN p.barcode = :order_bc OR p.sku = :order_sku THEN 0 ELSE 1 END) ASC,
                    (COALESCE(SUM(pl.remaining_quantity), 0) > 0 OR COALESCE(MAX(bi.quantity), 0) > 0) DESC, 
                    p.name ASC
                LIMIT 20
            ", $params);

            // Batch fetch available active lots for all returned products (Prevents N+1 query loop)
            $productIds = array_column($products, 'product_id');
            $lotsByProduct = [];
            if (!empty($productIds)) {
                $inSql = implode(',', array_map('intval', $productIds));
                $allLots = Database::fetchAll("
                    SELECT 
                        id AS lot_id,
                        lot_number,
                        product_id,
                        branch_id,
                        cost,
                        selling_price,
                        remaining_quantity,
                        expiry_date,
                        batch_number
                    FROM product_lots
                    WHERE product_id IN ($inSql) 
                      AND branch_id = :branch_id 
                      AND status IN ('active', 'depleted')
                      AND (expiry_date IS NULL OR expiry_date >= CURRENT_DATE())
                    ORDER BY 
                      (remaining_quantity > 0) DESC,
                      CASE WHEN expiry_date IS NOT NULL THEN 0 ELSE 1 END ASC,
                      expiry_date ASC,
                      id DESC
                ", [':branch_id' => $branchId]);

                foreach ($allLots as $l) {
                    $lotsByProduct[$l['product_id']][] = $l;
                }
            }

            $filteredProducts = [];
            foreach ($products as $prod) {
                $pid = (int)$prod['product_id'];
                $lots = $lotsByProduct[$pid] ?? [];
                $prod['lots'] = $lots;
                $prod['active_lots_count'] = count($lots);
                $prod['auto_selected_lot'] = (count($lots) === 1) ? $lots[0] : null;

                // Accurately sum total available stock across all active non-expired lots
                if (!empty($lots)) {
                    $totalLotStock = 0.0;
                    foreach ($lots as $lot) {
                        $totalLotStock += (float)($lot['remaining_quantity'] ?? 0);
                    }
                    $prod['total_branch_stock'] = $totalLotStock;
                } else {
                    $prod['total_branch_stock'] = (float)($prod['total_branch_stock'] ?? 0);
                    $prod['auto_selected_lot'] = [
                        'lot_id'             => 0,
                        'lot_number'         => 'LOT-DEFAULT',
                        'product_id'         => $pid,
                        'branch_id'          => $branchId,
                        'cost'               => (float)($prod['default_cost'] ?? 0),
                        'selling_price'      => (float)($prod['default_price'] ?? 0),
                        'remaining_quantity' => 0.00,
                        'expiry_date'        => null,
                        'batch_number'       => null
                    ];
                }

                if ($inStockOnly && $prod['total_branch_stock'] <= 0.0001) {
                    continue; // Skip out-of-stock products for this branch
                }

                $filteredProducts[] = $prod;
            }

            return $filteredProducts;
        } catch (Throwable $e) {
            Logger::error("POS product search error: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Get or create the system product and lot for gift cards on a branch
     */
    public static function getOrCreateGiftCardSystemProduct(int $branchId): array
    {
        $prod = Database::fetchOne("SELECT id, name, sku, barcode FROM products WHERE sku = 'SYS-GIFTCARD' AND branch_id = :b LIMIT 1", [':b' => $branchId]);
        if (!$prod) {
            $gcCat = Database::fetchOne("SELECT id FROM categories WHERE name = 'Gift Cards & Vouchers' AND branch_id = :b LIMIT 1", [':b' => $branchId]);
            if (!$gcCat) {
                Database::execute("INSERT INTO categories (name, status, branch_id) VALUES ('Gift Cards & Vouchers', 'active', :b)", [':b' => $branchId]);
                $catId = (int)Database::lastInsertId();
            } else {
                $catId = (int)$gcCat['id'];
            }
            $brandId = (int)(Database::fetchOne("SELECT id FROM brands WHERE branch_id = :b ORDER BY id ASC LIMIT 1", [':b' => $branchId])['id'] ?? 1);
            $suppId  = (int)(Database::fetchOne("SELECT id FROM suppliers WHERE branch_id = :b ORDER BY id ASC LIMIT 1", [':b' => $branchId])['id'] ?? 1);

            Database::execute("
                INSERT INTO products (branch_id, barcode, sku, brand_id, category_id, name, supplier_id, cost, selling_price, opening_stock, low_stock_threshold, has_expiry, status)
                VALUES (:branch_id, 'SYS-GIFTCARD', 'SYS-GIFTCARD', :b, :c, 'Gift Voucher', :s, 0.00, 0.00, 999999.00, 0.00, 0, 'active')
            ", [':branch_id' => $branchId, ':b' => $brandId, ':c' => $catId, ':s' => $suppId]);

            $prodId = (int)Database::lastInsertId();
            $prod = Database::fetchOne("SELECT id, name, sku, barcode FROM products WHERE id = :id", [':id' => $prodId]);
        } else {
            $prodId = (int)$prod['id'];
        }

        $lot = Database::fetchOne("SELECT id, lot_number FROM product_lots WHERE product_id = :p AND branch_id = :b AND status = 'active' LIMIT 1", [':p' => $prodId, ':b' => $branchId]);
        if (!$lot) {
            Database::execute("
                INSERT INTO product_lots (lot_number, product_id, branch_id, cost, selling_price, initial_quantity, remaining_quantity, source_type, status)
                VALUES ('LOT-SYS-GC', :p, :b, 0.00, 0.00, 999999.00, 999999.00, 'opening_stock', 'active')
            ", [':p' => $prodId, ':b' => $branchId]);
            $lotId = (int)Database::lastInsertId();
            $lot = Database::fetchOne("SELECT id, lot_number FROM product_lots WHERE id = :id", [':id' => $lotId]);
        } else {
            $lotId = (int)$lot['id'];
        }

        return [
            'product_id' => $prodId,
            'lot_id'     => $lotId,
            'product'    => $prod,
            'lot'        => $lot
        ];
    }

    /**
     * Hold/Park an invoice transaction (Stock is NOT deducted during hold)
     */
    public static function holdInvoice(array $data, int $userId, int $branchId): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();

            $saleId = !empty($data['sale_id']) ? (int)$data['sale_id'] : null;
            $customerId = !empty($data['customer_id']) ? (int)$data['customer_id'] : 1; // Default Walk-in
            $salesRepId = !empty($data['sales_rep_id']) ? (int)$data['sales_rep_id'] : null;
            $heldNotes = !empty($data['held_notes']) ? trim($data['held_notes']) : 'POS Cashier Parked Invoice';
            $items = $data['items'] ?? [];

            if (empty($items)) {
                $db->rollBack();
                return ['success' => false, 'message' => 'Cannot hold an empty cart.'];
            }

            // Calculate totals
            $subtotal = 0.00;
            $totalCost = 0.00;
            $processedItems = [];

            foreach ($items as $item) {
                $isGiftCard = (!empty($item['is_gift_voucher']) || !empty($item['is_gift_card']) || ($item['sku'] ?? '') === 'SYS-GIFTCARD') ? 1 : 0;
                $giftCardCode = $isGiftCard ? trim($item['voucher_code'] ?? $item['gift_card_code'] ?? '') : null;
                $giftCardExpiry = $isGiftCard ? trim($item['expiry_date'] ?? $item['gift_card_expiry'] ?? date('Y-m-d', strtotime('+1 year'))) : null;

                if ($isGiftCard) {
                    $gcSys = self::getOrCreateGiftCardSystemProduct($branchId);
                    $productId = $gcSys['product_id'];
                    $lotId = $gcSys['lot_id'];
                    $quantity = 1.00;
                    $unitPrice = (float)$item['unit_price'];
                    $originalPrice = $unitPrice;
                    $discountStr = '';
                    $unitCost = 0.00;
                    $lineSubtotal = $unitPrice;
                    $itemDiscount = ['type' => 'none', 'total_discount' => 0.00];
                    $lineTotal = $unitPrice;
                    $lineCost = 0.00;
                } else {
                    $productId = (int)$item['product_id'];
                    $lotId = (int)$item['lot_id'];
                    $quantity = (float)$item['quantity'];
                    $unitPrice = (float)$item['unit_price'];
                    $originalPrice = max((float)($item['original_price'] ?? $unitPrice), $unitPrice);
                    $discountStr = $item['discount_value'] ?? '';

                    if ($quantity <= 0) {
                        $db->rollBack();
                        return ['success' => false, 'message' => "Invalid quantity for item ID {$productId}."];
                    }

                    // Resolve lot details (supports negative stock)
                    $lot = null;
                    if ($lotId > 0) {
                        $lot = Database::fetchOne("
                            SELECT id, cost, remaining_quantity, selling_price 
                            FROM product_lots 
                            WHERE id = :lot_id AND branch_id = :branch_id
                        ", [':lot_id' => $lotId, ':branch_id' => $branchId]);
                    }
                    if (!$lot) {
                        $defaultLot = self::getOrCreateDefaultProductLot($productId, $branchId);
                        $lotId = (int)$defaultLot['id'];
                        $lot = [
                            'cost' => $defaultLot['cost'],
                            'remaining_quantity' => $defaultLot['remaining_quantity'],
                            'selling_price' => $defaultLot['selling_price']
                        ];
                    }

                    $unitCost = (float)$lot['cost'];
                    $lineSubtotal = round($unitPrice * $quantity, 2);
                    $itemDiscount = self::parseDiscount($discountStr, $lineSubtotal);

                    $lineTotal = round($lineSubtotal - $itemDiscount['total_discount'], 2);
                    $lineCost = round($unitCost * $quantity, 2);
                }

                $subtotal += $lineTotal;
                $totalCost += $lineCost;

                $processedItems[] = [
                    'product_id'       => $productId,
                    'lot_id'           => $lotId,
                    'quantity'         => $quantity,
                    'original_price'   => $originalPrice,
                    'unit_price'       => $unitPrice,
                    'unit_cost'        => $unitCost,
                    'discount_type'    => $itemDiscount['type'] ?? 'none',
                    'discount_value'   => $discountStr ?? '',
                    'discount_amount'  => (float)($itemDiscount['total_discount'] ?? 0.00),
                    'line_total'       => $lineTotal,
                    'line_cost'        => $lineCost,
                    'is_gift_card'     => $isGiftCard,
                    'gift_card_code'   => $giftCardCode,
                    'gift_card_expiry' => $giftCardExpiry
                ];

                // Audit manual price override if price changed
                if (abs($unitPrice - $originalPrice) > 0.001) {
                    Audit::log('SALES_PRICE_OVERRIDE', 'pos', (string)$productId, null, [
                        'original_price' => $originalPrice,
                        'new_price'      => $unitPrice,
                        'lot_id'         => $lotId
                    ]);
                }
            }

            // Invoice level discount - exclude items with item-wise discount, promo discount, or gift cards
            $eligibleSubtotal = 0.00;
            foreach ($processedItems as $pi) {
                $hasItemDisc = !empty($pi['discount_value']) || (float)($pi['discount_amount'] ?? 0) > 0;
                $hasPromoDisc = !empty($pi['applied_rule_id']) || (float)($pi['promo_discount_amount'] ?? 0) > 0;
                $isGift = !empty($pi['is_gift_card']);
                if (!$hasItemDisc && !$hasPromoDisc && !$isGift) {
                    $eligibleSubtotal += (float)$pi['line_total'];
                }
            }
            $eligibleSubtotal = max(0.00, round($eligibleSubtotal, 2));

            $invoiceDiscountStr = $data['discount_value'] ?? '';
            $invDiscount = self::parseDiscount($invoiceDiscountStr, $eligibleSubtotal);
            $totalAmount = round($subtotal - $invDiscount['total_discount'], 2);

            if ($saleId) {
                // Update existing held invoice
                $sale = Database::fetchOne("SELECT invoice_no FROM sales WHERE id = :id AND branch_id = :branch_id", [':id' => $saleId, ':branch_id' => $branchId]);
                if (!$sale) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'Invoice record not found.'];
                }
                $invoiceNo = $sale['invoice_no'];

                $stmt = $db->prepare("
                    UPDATE sales SET
                        customer_id = :customer_id,
                        sales_rep_id = :sales_rep_id,
                        user_id = :user_id,
                        subtotal = :subtotal,
                        discount_type = :discount_type,
                        discount_value = :discount_value,
                        discount_amount = :discount_amount,
                        roundup_amount = :roundup_amount,
                        total_amount = :total_amount,
                        total_cost = :total_cost,
                        status = 'held',
                        held_at = CURRENT_TIMESTAMP,
                        held_notes = :held_notes
                    WHERE id = :id
                ");

                $stmt->execute([
                    ':customer_id'    => $customerId,
                    ':sales_rep_id'   => $salesRepId,
                    ':user_id'        => $userId,
                    ':subtotal'       => $subtotal,
                    ':discount_type'  => $invDiscount['type'],
                    ':discount_value' => $invoiceDiscountStr,
                    ':discount_amount'=> $invDiscount['discount_amount'],
                    ':roundup_amount' => $invDiscount['roundup_amount'],
                    ':total_amount'   => $totalAmount,
                    ':total_cost'     => $totalCost,
                    ':held_notes'     => $heldNotes,
                    ':id'             => $saleId
                ]);

                // Clear previous items
                $db->prepare("DELETE FROM sale_items WHERE sale_id = :sale_id")->execute([':sale_id' => $saleId]);
            } else {
                // Create new held invoice
                $invoiceNo = self::generateInvoiceNumber();
                $stmt = $db->prepare("
                    INSERT INTO sales (
                        invoice_no, branch_id, customer_id, sales_rep_id, user_id, subtotal, 
                        discount_type, discount_value, discount_amount, roundup_amount, 
                        total_amount, total_cost, status, held_at, held_notes
                    ) VALUES (
                        :invoice_no, :branch_id, :customer_id, :sales_rep_id, :user_id, :subtotal,
                        :discount_type, :discount_value, :discount_amount, :roundup_amount,
                        :total_amount, :total_cost, 'held', CURRENT_TIMESTAMP, :held_notes
                    )
                ");

                $stmt->execute([
                    ':invoice_no'     => $invoiceNo,
                    ':branch_id'      => $branchId,
                    ':customer_id'    => $customerId,
                    ':sales_rep_id'   => $salesRepId,
                    ':user_id'        => $userId,
                    ':subtotal'       => $subtotal,
                    ':discount_type'  => $invDiscount['type'],
                    ':discount_value' => $invoiceDiscountStr,
                    ':discount_amount'=> $invDiscount['discount_amount'],
                    ':roundup_amount' => $invDiscount['roundup_amount'],
                    ':total_amount'   => $totalAmount,
                    ':total_cost'     => $totalCost,
                    ':held_notes'     => $heldNotes
                ]);

                $saleId = (int)$db->lastInsertId();
            }

            // Insert sale items
            $itemStmt = $db->prepare("
                INSERT INTO sale_items (
                    sale_id, product_id, lot_id, quantity, original_price, unit_price, 
                    unit_cost, discount_type, discount_value, discount_amount, line_total, line_cost,
                    is_gift_card, gift_card_code, gift_card_expiry
                ) VALUES (
                    :sale_id, :product_id, :lot_id, :quantity, :original_price, :unit_price,
                    :unit_cost, :discount_type, :discount_value, :discount_amount, :line_total, :line_cost,
                    :is_gift_card, :gift_card_code, :gift_card_expiry
                )
            ");

            foreach ($processedItems as $pi) {
                $pi['sale_id'] = $saleId;
                $itemStmt->execute($pi);
            }

            $db->commit();

            Audit::log('SALES_HOLD_INVOICE', 'pos', (string)$saleId, null, [
                'invoice_no'   => $invoiceNo,
                'total_amount' => $totalAmount,
                'items_count'  => count($processedItems)
            ]);

            return [
                'success'    => true,
                'message'    => "Invoice {$invoiceNo} placed on hold successfully.",
                'sale_id'    => $saleId,
                'invoice_no' => $invoiceNo
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to hold invoice: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while holding invoice: ' . $e->getMessage()];
        }
    }

    /**
     * Fetch all held invoices for branch
     */
    public static function getHeldInvoices(int $branchId): array
    {
        try {
            return Database::fetchAll("
                SELECT 
                    s.id AS sale_id,
                    s.invoice_no,
                    s.subtotal,
                    s.discount_amount,
                    s.total_amount,
                    s.status,
                    COALESCE(s.held_at, s.created_at) AS held_at,
                    s.held_notes,
                    s.sales_rep_id,
                    rep.full_name AS sales_rep_name,
                    rep.employee_code AS sales_rep_code,
                    c.name AS customer_name,
                    u.full_name AS cashier_name,
                    (SELECT COUNT(*) FROM sale_items si WHERE si.sale_id = s.id) AS item_count
                FROM sales s
                JOIN customers c ON s.customer_id = c.id
                JOIN users u ON s.user_id = u.id
                LEFT JOIN employees rep ON s.sales_rep_id = rep.id
                WHERE s.branch_id = :branch_id AND s.status IN ('held', 'draft')
                ORDER BY COALESCE(s.held_at, s.created_at) DESC
            ", [':branch_id' => $branchId]);
        } catch (Throwable $e) {
            Logger::error("Failed to fetch held invoices: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Fetch sale details with line items for billing screen / resume
     */
    public static function getSaleWithItems(int $saleId, int $branchId): ?array
    {
        try {
            $sale = Database::fetchOne("
                SELECT 
                    s.*,
                    c.name AS customer_name,
                    c.phone AS customer_phone,
                    c.card_barcode AS customer_card_barcode,
                    c.credit_balance AS customer_credit_balance,
                    u.full_name AS cashier_name,
                    b.name AS branch_name,
                    rep.full_name AS sales_rep_name,
                    rep.employee_code AS sales_rep_code
                FROM sales s
                JOIN customers c ON s.customer_id = c.id
                JOIN users u ON s.user_id = u.id
                JOIN branches b ON s.branch_id = b.id
                LEFT JOIN employees rep ON s.sales_rep_id = rep.id
                WHERE s.id = :id AND s.branch_id = :branch_id
            ", [':id' => $saleId, ':branch_id' => $branchId]);

            if (!$sale) {
                return null;
            }

            $items = Database::fetchAll("
                SELECT 
                    si.*,
                    p.name AS product_name,
                    p.barcode,
                    pl.lot_number,
                    pl.remaining_quantity AS lot_remaining_stock
                FROM sale_items si
                JOIN products p ON si.product_id = p.id
                JOIN product_lots pl ON si.lot_id = pl.id
                WHERE si.sale_id = :sale_id
                ORDER BY si.id ASC
            ", [':sale_id' => $saleId]);

            $sale['items'] = $items;
            return $sale;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch sale with items #{$saleId}: " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * Cancel an active or held sale
     */
    public static function cancelInvoice(int $saleId, int $userId, int $branchId, string $reason = 'Cancelled by Cashier'): array
    {
        try {
            $sale = Database::fetchOne("
                SELECT invoice_no, status 
                FROM sales 
                WHERE id = :id AND branch_id = :branch_id
            ", [':id' => $saleId, ':branch_id' => $branchId]);

            if (!$sale) {
                return ['success' => false, 'message' => 'Invoice not found.'];
            }

            if ($sale['status'] === 'completed') {
                return self::deleteCompletedSale($saleId, $userId, $branchId, $reason);
            }

            Database::execute("
                UPDATE sales SET status = 'cancelled', updated_at = CURRENT_TIMESTAMP 
                WHERE id = :id
            ", [':id' => $saleId]);

            require_once __DIR__ . '/CustomerCreditNote.php';
            CustomerCreditNote::restoreOnSaleCancel($saleId, $userId);

            Audit::log('SALES_CANCEL_INVOICE', 'pos', (string)$saleId, null, [
                'invoice_no' => $sale['invoice_no'],
                'reason'     => $reason
            ]);

            return ['success' => true, 'message' => "Invoice {$sale['invoice_no']} has been cancelled."];
        } catch (Throwable $e) {
            Logger::error("Failed to cancel invoice #{$saleId}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error cancelling invoice: ' . $e->getMessage()];
        }
    }

    /**
     * Safely delete / void a completed sale invoice with complete inventory restoration,
     * cash drawer reversal, customer credit reversal, double-entry accounting reversal, and audit logging.
     */
    public static function deleteCompletedSale(int $saleId, int $userId, int $branchId, string $reason): array
    {
        if (empty(trim($reason))) {
            return ['success' => false, 'message' => 'A valid reason is required to delete/cancel a completed invoice.'];
        }

        $db = Database::getInstance()->getConnection();
        $inTransaction = $db->inTransaction();
        if (!$inTransaction) {
            $db->beginTransaction();
        }

        try {
            // 1. Fetch & Lock Sale Record
            $sale = Database::fetchOne("
                SELECT s.*, c.name AS customer_name 
                FROM sales s
                JOIN customers c ON s.customer_id = c.id
                WHERE s.id = :id AND s.branch_id = :b FOR UPDATE
            ", [':id' => $saleId, ':b' => $branchId]);

            if (!$sale) {
                if (!$inTransaction) $db->rollBack();
                return ['success' => false, 'message' => 'Sale invoice record not found for this branch.'];
            }

            if ($sale['status'] === 'cancelled') {
                if (!$inTransaction) $db->rollBack();
                return ['success' => false, 'message' => 'This invoice has already been cancelled/deleted.'];
            }

            // 2. Prevent deletion if any sales return has already been processed against this sale
            $existingReturn = Database::fetchOne("
                SELECT id, return_no FROM sales_returns 
                WHERE sale_id = :sid AND status != 'cancelled' 
                LIMIT 1
            ", [':sid' => $saleId]);

            if ($existingReturn) {
                if (!$inTransaction) $db->rollBack();
                return [
                    'success' => false, 
                    'message' => "Cannot delete Invoice #{$sale['invoice_no']} because a Sales Return (#{$existingReturn['return_no']}) has already been processed against it. Please cancel or reverse the return first."
                ];
            }

            // 3. Restore Stock Lots & Branch Inventory
            $items = Database::fetchAll("
                SELECT * FROM sale_items WHERE sale_id = :sid FOR UPDATE
            ", [':sid' => $saleId]);

            foreach ($items as $item) {
                if (!empty($item['is_gift_card'])) {
                    // Cancel issued gift voucher
                    if (!empty($item['gift_card_code'])) {
                        $db->prepare("
                            UPDATE gift_vouchers 
                            SET status = 'cancelled', 
                                notes = CONCAT(COALESCE(notes, ''), ' [Cancelled due to Invoice #', :inv, ' deletion]') 
                            WHERE voucher_code = :code
                        ")->execute([
                            ':inv'  => $sale['invoice_no'],
                            ':code' => trim($item['gift_card_code'])
                        ]);
                    }
                    continue;
                }

                $lotId = (int)$item['lot_id'];
                $productId = (int)$item['product_id'];
                $qty = (float)$item['quantity'];

                if ($lotId > 0 && $qty > 0) {
                    // Return stock to product lot
                    $db->prepare("
                        UPDATE product_lots 
                        SET remaining_quantity = remaining_quantity + :qty,
                            status = IF(remaining_quantity + :qty2 > 0, 'active', status)
                        WHERE id = :lot_id
                    ")->execute([
                        ':qty'    => $qty,
                        ':qty2'   => $qty,
                        ':lot_id' => $lotId
                    ]);

                    // Return stock to branch inventory
                    $db->prepare("
                        UPDATE branch_inventory 
                        SET quantity = quantity + :qty 
                        WHERE branch_id = :bid AND product_id = :pid
                    ")->execute([
                        ':qty' => $qty,
                        ':bid' => $branchId,
                        ':pid' => $productId
                    ]);

                    $bi = Database::fetchOne("
                        SELECT quantity FROM branch_inventory 
                        WHERE branch_id = :bid AND product_id = :pid
                    ", [':bid' => $branchId, ':pid' => $productId]);
                    $newBiQty = $bi ? (float)$bi['quantity'] : 0.00;

                    // Append-only stock ledger restoration record
                    $db->prepare("
                        INSERT INTO stock_ledger (branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id)
                        VALUES (:bid, :pid, :lot_id, 'customer_return', :qty, :bal, :ref, :notes, :uid)
                    ")->execute([
                        ':bid'    => $branchId,
                        ':pid'    => $productId,
                        ':lot_id' => $lotId,
                        ':qty'    => $qty,
                        ':bal'    => $newBiQty,
                        ':ref'    => $sale['invoice_no'],
                        ':notes'  => "Stock restored from deleted Invoice #{$sale['invoice_no']}. Reason: " . trim($reason),
                        ':uid'    => $userId
                    ]);
                }
            }

            // 4. Reverse Cash Drawer Tenderness
            $payments = Database::fetchAll("SELECT * FROM payments WHERE sale_id = :sid", [':sid' => $saleId]);
            $cashTotal = 0.00;
            $creditTotal = 0.00;

            foreach ($payments as $pmt) {
                $m = strtolower(trim($pmt['payment_method']));
                if ($m === 'cash' || $m === 'cash in hand' || $m === 'cash drawer') {
                    $cashTotal += (float)$pmt['amount'];
                } elseif ($m === 'credit' || $m === 'on_account') {
                    $creditTotal += (float)$pmt['amount'];
                }
            }

            if ($cashTotal > 0.00) {
                require_once __DIR__ . '/BusinessDay.php';
                $activeDay = BusinessDay::getActiveDay($branchId);
                if ($activeDay) {
                    BusinessDay::recordDrawerMovement([
                        'business_day_id' => (int)$activeDay['id'],
                        'branch_id'       => $branchId,
                        'movement_type'   => 'sale_cancellation',
                        'source_type'     => 'sales',
                        'source_id'       => $saleId,
                        'amount'          => $cashTotal,
                        'direction'       => 'out',
                        'reason'          => "Cash reversal for deleted Invoice #{$sale['invoice_no']}",
                        'notes'           => "Invoice deleted/cancelled. Reason: " . trim($reason),
                        'user_id'         => $userId
                    ]);
                }
            }

            // 5. Reverse Customer Credit (if on account)
            if ($creditTotal > 0.00 && (int)$sale['customer_id'] > 1) {
                $custId = (int)$sale['customer_id'];
                $db->prepare("
                    UPDATE customers 
                    SET credit_balance = GREATEST(0.00, credit_balance - :amt) 
                    WHERE id = :id
                ")->execute([':amt' => $creditTotal, ':id' => $custId]);

                $custRow = Database::fetchOne("SELECT credit_balance FROM customers WHERE id = :id", [':id' => $custId]);
                $newBal = $custRow ? (float)$custRow['credit_balance'] : 0.00;

                $db->prepare("
                    INSERT INTO customer_credit_ledger (
                        customer_id, transaction_type, reference_no, invoice_total,
                        amount_paid, amount_due, balance_after, notes, branch_id, user_id
                    ) VALUES (
                        :cid, 'credit_adjustment', :ref, :total,
                        :paid, 0.00, :bal, :notes, :bid, :uid
                    )
                ")->execute([
                    ':cid'   => $custId,
                    ':ref'   => $sale['invoice_no'],
                    ':total' => (float)$sale['total_amount'],
                    ':paid'  => $creditTotal,
                    ':bal'   => $newBal,
                    ':notes' => "Credit reversed from deleted Invoice #{$sale['invoice_no']}. Reason: " . trim($reason),
                    ':bid'   => $branchId,
                    ':uid'   => $userId
                ]);
            }

            // 6. Reverse Accounting Double-Entry Journal
            require_once __DIR__ . '/Accounting.php';
            $je = Database::fetchOne("
                SELECT id FROM journal_entries 
                WHERE source_type = 'sale' AND source_id = :sid AND posting_status = 'posted' 
                ORDER BY id DESC LIMIT 1
            ", [':sid' => $saleId]);

            if ($je) {
                $revRes = Accounting::reverseJournalEntry((int)$je['id'], "Cancelled Invoice #{$sale['invoice_no']}: " . trim($reason), $userId);
                if (!$revRes['success']) {
                    if (!$inTransaction) $db->rollBack();
                    return ['success' => false, 'message' => 'Accounting Reversal Error: ' . ($revRes['message'] ?? 'Failed to reverse journal entry.')];
                }
            }

            // 7. Update Sale & Payments Status to Cancelled
            $cancellationNote = "Deleted/Cancelled on " . date('Y-m-d H:i:s') . ". Reason: " . trim($reason);
            $db->prepare("
                UPDATE sales 
                SET status = 'cancelled', 
                    held_notes = :notes, 
                    updated_at = CURRENT_TIMESTAMP 
                WHERE id = :id
            ")->execute([':notes' => $cancellationNote, ':id' => $saleId]);

            $db->prepare("
                UPDATE payments 
                SET settlement_status = 'unsettled' 
                WHERE sale_id = :sid
            ")->execute([':sid' => $saleId]);

            // Restore any applied credit notes
            require_once __DIR__ . '/CustomerCreditNote.php';
            CustomerCreditNote::restoreOnSaleCancel($saleId, $userId);

            // 8. Capture Audit Log
            Audit::log('SALE_DELETED', 'sales', (string)$saleId, $sale, [
                'invoice_no'   => $sale['invoice_no'],
                'total_amount' => $sale['total_amount'],
                'reason'       => trim($reason),
                'cancelled_by' => $userId
            ]);

            if (!$inTransaction) {
                $db->commit();
            }

            return [
                'success'    => true,
                'message'    => "Invoice #{$sale['invoice_no']} has been successfully deleted/cancelled. Stock and accounting entries have been reversed.",
                'sale_id'    => $saleId,
                'invoice_no' => $sale['invoice_no']
            ];
        } catch (Throwable $e) {
            if (!$inTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to delete completed sale #{$saleId}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Transaction Error deleting sale: ' . $e->getMessage()];
        }
    }

    /**
     * Safely update invoice payment method allocations, customer, or sales rep for a completed sale,
     * maintaining balanced double-entry accounting journals, cash drawer reconciliations, and audit trails.
     */
    public static function updateSalePayment(int $saleId, array $data, int $userId, int $branchId): array
    {
        $newPayments = $data['payments'] ?? [];
        $reason = trim($data['reason'] ?? '');

        if (empty($newPayments)) {
            return ['success' => false, 'message' => 'Payment allocation data is required.'];
        }

        if (empty($reason)) {
            return ['success' => false, 'message' => 'Reason for payment modification is required for audit compliance.'];
        }

        $db = Database::getInstance()->getConnection();
        $inTransaction = $db->inTransaction();
        if (!$inTransaction) {
            $db->beginTransaction();
        }

        try {
            // 1. Fetch & Lock Sale Record
            $sale = Database::fetchOne("
                SELECT s.*, c.name AS customer_name 
                FROM sales s
                JOIN customers c ON s.customer_id = c.id
                WHERE s.id = :id AND s.branch_id = :b FOR UPDATE
            ", [':id' => $saleId, ':b' => $branchId]);

            if (!$sale) {
                if (!$inTransaction) $db->rollBack();
                return ['success' => false, 'message' => 'Sale invoice record not found for this branch.'];
            }

            if ($sale['status'] !== 'completed') {
                if (!$inTransaction) $db->rollBack();
                return ['success' => false, 'message' => "Cannot edit payment of an invoice with status '{$sale['status']}'. Only completed invoices can be adjusted."];
            }

            // Prevent edit if sales return exists
            $existingReturn = Database::fetchOne("
                SELECT id, return_no FROM sales_returns 
                WHERE sale_id = :sid AND status != 'cancelled' 
                LIMIT 1
            ", [':sid' => $saleId]);

            if ($existingReturn) {
                if (!$inTransaction) $db->rollBack();
                return [
                    'success' => false, 
                    'message' => "Cannot edit payment for Invoice #{$sale['invoice_no']} because a Sales Return (#{$existingReturn['return_no']}) is attached to it."
                ];
            }

            $totalPayable = (float)$sale['total_amount'];
            $newCustomerId = !empty($data['customer_id']) ? (int)$data['customer_id'] : (int)$sale['customer_id'];
            $newSalesRepId = isset($data['sales_rep_id']) ? (empty($data['sales_rep_id']) ? null : (int)$data['sales_rep_id']) : $sale['sales_rep_id'];

            // 2. Validate Payment Total Matches Total Payable
            $newAllocatedTotal = 0.00;
            $newCashTotal = 0.00;
            $newCreditTotal = 0.00;
            $processedNewPayments = [];

            require_once __DIR__ . '/CardMachine.php';

            foreach ($newPayments as $p) {
                $method = trim($p['payment_method'] ?? 'Cash');
                $amount = round(max(0.00, (float)($p['amount'] ?? 0)), 2);
                if ($amount <= 0) continue;

                $newAllocatedTotal += $amount;
                $cardMachineId = null;
                $cardFeePct = 0.00;
                $cardFeeAmt = 0.00;
                $cardNetAmt = $amount;
                $bankAccountId = null;
                $refNo = trim($p['reference_no'] ?? '');

                if ($method === 'Cash') {
                    $newCashTotal += $amount;
                } elseif ($method === 'Credit') {
                    $custIsWalkin = (int)Database::fetchValue("SELECT is_walkin FROM customers WHERE id = :id", [':id' => $newCustomerId]);
                    if ($custIsWalkin === 1 || $newCustomerId === 1) {
                        if (!$inTransaction) $db->rollBack();
                        return ['success' => false, 'message' => 'Credit payment requires a registered customer. Cannot assign credit to Walk-in Customer.'];
                    }
                    $newCreditTotal += $amount;
                } elseif ($method === 'Card') {
                    $cardMachineId = !empty($p['card_machine_id']) ? (int)$p['card_machine_id'] : 0;
                    if ($cardMachineId > 0) {
                        $calc = CardMachine::calculateFee($cardMachineId, $amount);
                        if ($calc['success']) {
                            $cardFeePct = $calc['fee_percentage'];
                            $cardFeeAmt = $calc['fee_amount'];
                            $cardNetAmt = $calc['net_amount'];
                            $bankAccountId = !empty($calc['bank_account_id']) ? (int)$calc['bank_account_id'] : null;
                        }
                    }
                } elseif ($method === 'Bank') {
                    $bankAccountId = !empty($p['bank_account_id']) ? (int)$p['bank_account_id'] : 0;
                    if ($bankAccountId <= 0) {
                        if (!$inTransaction) $db->rollBack();
                        return ['success' => false, 'message' => 'Bank transfer payment requires selecting an active bank account.'];
                    }
                }

                $processedNewPayments[] = [
                    'payment_method'      => $method,
                    'amount'              => $amount,
                    'card_machine_id'     => $cardMachineId,
                    'card_fee_percentage' => $cardFeePct,
                    'card_fee_amount'     => $cardFeeAmt,
                    'card_net_amount'     => $cardNetAmt,
                    'bank_account_id'     => $bankAccountId,
                    'reference_no'        => $refNo,
                    'voucher_id'          => !empty($p['voucher_id']) ? (int)$p['voucher_id'] : null,
                    'credit_note_id'      => !empty($p['credit_note_id']) ? (int)$p['credit_note_id'] : null
                ];
            }

            if (round($newAllocatedTotal, 2) !== round($totalPayable, 2)) {
                if (!$inTransaction) $db->rollBack();
                $diff = round($totalPayable - $newAllocatedTotal, 2);
                return [
                    'success' => false,
                    'message' => "Total payment allocation (LKR " . number_format($newAllocatedTotal, 2) . ") must exactly equal invoice total (LKR " . number_format($totalPayable, 2) . "). Difference: LKR " . number_format($diff, 2)
                ];
            }

            // 3. Compare with Existing Payments for Cash Drawer & Credit Reconciliations
            $oldPayments = Database::fetchAll("SELECT * FROM payments WHERE sale_id = :sid", [':sid' => $saleId]);
            $oldCashTotal = 0.00;
            $oldCreditTotal = 0.00;
            $oldNonCashTotal = 0.00;

            foreach ($oldPayments as $op) {
                $m = strtolower(trim($op['payment_method']));
                if ($m === 'cash' || $m === 'cash in hand' || $m === 'cash drawer') {
                    $oldCashTotal += (float)$op['amount'];
                } elseif ($m === 'credit' || $m === 'on_account') {
                    $oldCreditTotal += (float)$op['amount'];
                } else {
                    $oldNonCashTotal += (float)$op['amount'];
                }
            }

            // Net cash actually received in drawer for this invoice (excluding customer change given back)
            $oldNetCash = min($oldCashTotal, max(0.00, $totalPayable - $oldNonCashTotal));

            // Cash Drawer difference
            $cashDiff = round($newCashTotal - $oldNetCash, 2);
            if (abs($cashDiff) > 0.001) {
                require_once __DIR__ . '/BusinessDay.php';
                $activeDay = BusinessDay::getActiveDay($branchId);
                if ($activeDay) {
                    if ($cashDiff > 0) {
                        // Adding cash to drawer
                        BusinessDay::recordDrawerMovement([
                            'business_day_id' => (int)$activeDay['id'],
                            'branch_id'       => $branchId,
                            'movement_type'   => 'adjustment',
                            'source_type'     => 'sales',
                            'source_id'       => $saleId,
                            'amount'          => $cashDiff,
                            'direction'       => 'in',
                            'reason'          => "Payment adjusted to Cash for Invoice #{$sale['invoice_no']}",
                            'notes'           => "Adjustment reason: " . trim($reason),
                            'user_id'         => $userId
                        ]);
                    } else {
                        // Removing cash from drawer
                        BusinessDay::recordDrawerMovement([
                            'business_day_id' => (int)$activeDay['id'],
                            'branch_id'       => $branchId,
                            'movement_type'   => 'adjustment',
                            'source_type'     => 'sales',
                            'source_id'       => $saleId,
                            'amount'          => abs($cashDiff),
                            'direction'       => 'out',
                            'reason'          => "Payment adjusted from Cash for Invoice #{$sale['invoice_no']}",
                            'notes'           => "Adjustment reason: " . trim($reason),
                            'user_id'         => $userId
                        ]);
                    }
                }
            }

            // Customer Credit difference
            $creditDiff = round($newCreditTotal - $oldCreditTotal, 2);
            if (abs($creditDiff) > 0.001 && $newCustomerId > 1) {
                $db->prepare("
                    UPDATE customers 
                    SET credit_balance = GREATEST(0.00, credit_balance + :diff) 
                    WHERE id = :cid
                ")->execute([':diff' => $creditDiff, ':cid' => $newCustomerId]);

                $custRow = Database::fetchOne("SELECT credit_balance FROM customers WHERE id = :cid", [':cid' => $newCustomerId]);
                $newBal = $custRow ? (float)$custRow['credit_balance'] : 0.00;

                $db->prepare("
                    INSERT INTO customer_credit_ledger (
                        customer_id, transaction_type, reference_no, invoice_total,
                        amount_paid, amount_due, balance_after, notes, branch_id, user_id
                    ) VALUES (
                        :cid, 'credit_adjustment', :ref, :total,
                        0.00, :diff, :bal, :notes, :bid, :uid
                    )
                ")->execute([
                    ':cid'   => $newCustomerId,
                    ':ref'   => $sale['invoice_no'],
                    ':total' => $totalPayable,
                    ':diff'  => $creditDiff,
                    ':bal'   => $newBal,
                    ':notes' => "Payment method adjusted on Invoice #{$sale['invoice_no']}. Reason: " . trim($reason),
                    ':bid'   => $branchId,
                    ':uid'   => $userId
                ]);
            }

            // 4. Update Sale Header (Customer & Sales Rep)
            $db->prepare("
                UPDATE sales 
                SET customer_id = :cid, 
                    sales_rep_id = :rid, 
                    updated_at = CURRENT_TIMESTAMP 
                WHERE id = :id
            ")->execute([
                ':cid' => $newCustomerId,
                ':rid' => $newSalesRepId,
                ':id'  => $saleId
            ]);

            // 5. Replace Payment Records
            $db->prepare("DELETE FROM payments WHERE sale_id = :sid")->execute([':sid' => $saleId]);

            $payStmt = $db->prepare("
                INSERT INTO payments (
                    payment_no, sale_id, branch_id, customer_id, payment_method, amount,
                    reference_no, card_machine_id, card_fee_percentage, card_fee_amount,
                    card_net_amount, bank_account_id, voucher_id, user_id
                ) VALUES (
                    :payment_no, :sale_id, :branch_id, :customer_id, :payment_method, :amount,
                    :reference_no, :card_machine_id, :card_fee_percentage, :card_fee_amount,
                    :card_net_amount, :bank_account_id, :voucher_id, :user_id
                )
            ");

            foreach ($processedNewPayments as $p) {
                $paymentNo = 'PAY-' . date('Ymd') . '-' . sprintf('%04d', rand(1000, 9999)) . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 4);
                $payStmt->execute([
                    ':payment_no'         => $paymentNo,
                    ':sale_id'            => $saleId,
                    ':branch_id'          => $branchId,
                    ':customer_id'        => $newCustomerId,
                    ':payment_method'     => $p['payment_method'],
                    ':amount'             => $p['amount'],
                    ':reference_no'       => $p['reference_no'],
                    ':card_machine_id'    => $p['card_machine_id'],
                    ':card_fee_percentage'=> $p['card_fee_percentage'],
                    ':card_fee_amount'    => $p['card_fee_amount'],
                    ':card_net_amount'    => $p['card_net_amount'],
                    ':bank_account_id'    => $p['bank_account_id'],
                    ':voucher_id'         => $p['voucher_id'],
                    ':user_id'            => $userId
                ]);
            }

            // 6. Reverse Existing Journal Entry & Post Fresh Journal
            require_once __DIR__ . '/Accounting.php';
            $oldJe = Database::fetchOne("
                SELECT id FROM journal_entries 
                WHERE source_type = 'sale' AND source_id = :sid AND posting_status = 'posted' 
                ORDER BY id DESC LIMIT 1
            ", [':sid' => $saleId]);

            if ($oldJe) {
                $revRes = Accounting::reverseJournalEntry((int)$oldJe['id'], "Payment adjustment for Invoice #{$sale['invoice_no']}: " . trim($reason), $userId);
                if (!$revRes['success']) {
                    if (!$inTransaction) $db->rollBack();
                    return ['success' => false, 'message' => 'Accounting Reversal Error: ' . ($revRes['message'] ?? 'Failed to reverse previous journal entry.')];
                }
            }

            // Post fresh journal entry reflecting updated payment methods and customer
            $postRes = Accounting::postPOSSale($saleId);
            if (empty($postRes['success'])) {
                if (!$inTransaction) $db->rollBack();
                return ['success' => false, 'message' => 'Accounting Posting Error: ' . ($postRes['message'] ?? 'Failed to post updated journal entry.')];
            }

            // 7. Capture Audit Log
            Audit::log('SALE_PAYMENT_EDITED', 'sales', (string)$saleId, [
                'payments'     => $oldPayments,
                'customer_id'  => $sale['customer_id'],
                'sales_rep_id' => $sale['sales_rep_id']
            ], [
                'payments'     => $processedNewPayments,
                'customer_id'  => $newCustomerId,
                'sales_rep_id' => $newSalesRepId,
                'reason'       => trim($reason),
                'edited_by'    => $userId
            ]);

            if (!$inTransaction) {
                $db->commit();
            }

            return [
                'success'    => true,
                'message'    => "Payment method for Invoice #{$sale['invoice_no']} has been successfully updated.",
                'sale_id'    => $saleId,
                'invoice_no' => $sale['invoice_no']
            ];
        } catch (Throwable $e) {
            if (!$inTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to update payment for sale #{$saleId}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Transaction Error updating payment: ' . $e->getMessage()];
        }
    }

    /**
     * Prepare POS Sale Transaction Data (Draft status for Stage 7 handoff)
     */
    public static function prepareDraftSale(array $data, int $userId, int $branchId): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();

            $saleId = !empty($data['sale_id']) ? (int)$data['sale_id'] : null;
            $customerId = !empty($data['customer_id']) ? (int)$data['customer_id'] : 1;
            $salesRepId = !empty($data['sales_rep_id']) ? (int)$data['sales_rep_id'] : null;
            $items = $data['items'] ?? [];

            if ($customerId > 1) {
                $cust = Database::fetchOne("SELECT name, status FROM customers WHERE id = :id AND deleted_at IS NULL", [':id' => $customerId]);
                if (!$cust || $cust['status'] === 'inactive') {
                    $db->rollBack();
                    return ['success' => false, 'message' => "Customer '" . ($cust['name'] ?? 'Selected') . "' is inactive. Cannot create sales for inactive customers."];
                }
            }

            if (empty($items)) {
                $db->rollBack();
                return ['success' => false, 'message' => 'Cart is empty.'];
            }

            $subtotal = 0.00;
            $totalCost = 0.00;
            $processedItems = [];

            // Batch fetch all product lots in a single query (prevents N+1 query loop on multi-item carts)
            $lotIds = array_unique(array_filter(array_map(function($it) {
                return (!empty($it['is_gift_voucher']) || !empty($it['is_gift_card'])) ? 0 : (int)($it['lot_id'] ?? 0);
            }, $items)));

            $lotsById = [];
            if (!empty($lotIds)) {
                $inSql = implode(',', array_map('intval', $lotIds));
                $lotsRows = Database::fetchAll("
                    SELECT id, cost, remaining_quantity, expiry_date 
                    FROM product_lots 
                    WHERE id IN ($inSql) AND branch_id = :branch_id AND status = 'active'
                ", [':branch_id' => $branchId]);
                foreach ($lotsRows as $lr) {
                    $lotsById[(int)$lr['id']] = $lr;
                }
            }

            foreach ($items as $item) {
                $isGiftCard = (!empty($item['is_gift_voucher']) || !empty($item['is_gift_card']) || ($item['sku'] ?? '') === 'SYS-GIFTCARD') ? 1 : 0;
                $giftCardCode = $isGiftCard ? trim($item['voucher_code'] ?? $item['gift_card_code'] ?? '') : null;
                $giftCardExpiry = $isGiftCard ? trim($item['expiry_date'] ?? $item['gift_card_expiry'] ?? date('Y-m-d', strtotime('+1 year'))) : null;

                if ($isGiftCard) {
                    $gcSys = self::getOrCreateGiftCardSystemProduct($branchId);
                    $productId = $gcSys['product_id'];
                    $lotId = $gcSys['lot_id'];
                    $quantity = 1.00;
                    $unitPrice = (float)$item['unit_price'];
                    $originalPrice = $unitPrice;
                    $discountStr = '';
                    $unitCost = 0.00;
                    $lineSubtotal = $unitPrice;
                    $itemDiscount = ['type' => 'none', 'total_discount' => 0.00, 'discount_amount' => 0.00];
                    $savedItemDiscountAmount = 0.00;
                    $itemPromoDisc = 0.00;
                    $appliedRuleId = null;
                    $promoName = null;
                    $lineTotal = $unitPrice;
                    $lineCost = 0.00;
                } else {
                    $productId = (int)$item['product_id'];
                    $lotId = (int)$item['lot_id'];
                    $quantity = (float)$item['quantity'];
                    $unitPrice = (float)$item['unit_price'];
                    $originalPrice = max((float)($item['original_price'] ?? $unitPrice), $unitPrice);
                    $discountStr = $item['discount_value'] ?? '';

                    if ($quantity <= 0) {
                        $db->rollBack();
                        return ['success' => false, 'message' => 'Quantity must be greater than zero.'];
                    }

                    // Resolve lot details (supports negative stock)
                    $lot = $lotsById[$lotId] ?? null;
                    if (!$lot) {
                        $defaultLot = self::getOrCreateDefaultProductLot($productId, $branchId);
                        $lotId = (int)$defaultLot['id'];
                        $lot = $defaultLot;
                        $lotsById[$lotId] = $lot;
                    }

                    if (!empty($lot['expiry_date']) && $lot['expiry_date'] < date('Y-m-d')) {
                        $db->rollBack();
                        return [
                            'success' => false, 
                            'message' => "Selected lot for product ID {$productId} expired on {$lot['expiry_date']} and cannot be sold."
                        ];
                    }

                    $unitCost = (float)$lot['cost'];
                    $lineSubtotal = round($unitPrice * $quantity, 2);
                    $itemDiscount = self::parseDiscount($discountStr, $lineSubtotal);
                    $itemPromoDisc = (float)($item['promo_discount_amount'] ?? 0);
                    $appliedRuleId = !empty($item['applied_rule_id']) ? (int)$item['applied_rule_id'] : null;
                    $promoName     = !empty($item['promo_name']) ? trim($item['promo_name']) : null;

                    // If discount is driven by an applied promotional rule
                    if ($appliedRuleId && $itemPromoDisc > 0 && abs($itemDiscount['total_discount'] - $itemPromoDisc) < 0.01) {
                        $effectiveItemDisc = $itemPromoDisc;
                        $savedItemDiscountAmount = 0.00;
                    } else {
                        $effectiveItemDisc = $itemDiscount['total_discount'] + $itemPromoDisc;
                        $savedItemDiscountAmount = $itemDiscount['total_discount'];
                    }

                    $lineTotal = round(max(0.00, $lineSubtotal - $effectiveItemDisc), 2);
                    $lineCost = round($unitCost * $quantity, 2);
                }

                $subtotal += $lineTotal;
                $totalCost += $lineCost;

                $processedItems[] = [
                    'product_id'            => $productId,
                    'lot_id'                => $lotId,
                    'quantity'              => $quantity,
                    'original_price'        => $originalPrice,
                    'unit_price'            => $unitPrice,
                    'unit_cost'             => $unitCost,
                    'discount_type'         => $itemDiscount['type'] ?? 'none',
                    'discount_value'        => $discountStr ?? '',
                    'discount_amount'       => (float)($savedItemDiscountAmount ?? $itemDiscount['total_discount'] ?? 0.00),
                    'applied_rule_id'       => $appliedRuleId,
                    'promo_discount_amount' => (float)($itemPromoDisc ?? 0.00),
                    'promo_name'            => $promoName,
                    'line_total'            => $lineTotal,
                    'line_cost'             => $lineCost,
                    'is_gift_card'          => $isGiftCard,
                    'gift_card_code'        => $giftCardCode,
                    'gift_card_expiry'      => $giftCardExpiry
                ];
            }

            // Invoice level discount - exclude items with item-wise discount, promo discount, or gift cards
            $eligibleSubtotal = 0.00;
            foreach ($processedItems as $pi) {
                $hasItemDisc = !empty($pi['discount_value']) || (float)($pi['discount_amount'] ?? 0) > 0;
                $hasPromoDisc = !empty($pi['applied_rule_id']) || (float)($pi['promo_discount_amount'] ?? 0) > 0;
                $isGift = !empty($pi['is_gift_card']);
                if (!$hasItemDisc && !$hasPromoDisc && !$isGift) {
                    $eligibleSubtotal += (float)$pi['line_total'];
                }
            }
            $eligibleSubtotal = max(0.00, round($eligibleSubtotal, 2));

            $invoiceDiscountStr = $data['discount_value'] ?? '';
            $invDiscount = self::parseDiscount($invoiceDiscountStr, $eligibleSubtotal);
            $invoicePromoDisc = (float)($data['invoice_promo_discount'] ?? 0);
            $totalItemPromoDisc = array_sum(array_column($processedItems, 'promo_discount_amount'));
            $totalPromoDisc = (float)($data['promo_discount_amount'] ?? ($totalItemPromoDisc + $invoicePromoDisc));
            $totalAmount = round(max(0.00, $subtotal - $invDiscount['total_discount'] - $invoicePromoDisc), 2);

            if ($saleId) {
                $sale = Database::fetchOne("SELECT invoice_no FROM sales WHERE id = :id AND branch_id = :branch_id", [':id' => $saleId, ':branch_id' => $branchId]);
                if (!$sale) {
                    $db->rollBack();
                    return ['success' => false, 'message' => 'Sale record not found.'];
                }
                $invoiceNo = $sale['invoice_no'];

                $stmt = $db->prepare("
                    UPDATE sales SET
                        customer_id = :customer_id,
                        sales_rep_id = :sales_rep_id,
                        user_id = :user_id,
                        subtotal = :subtotal,
                        discount_type = :discount_type,
                        discount_value = :discount_value,
                        discount_amount = :discount_amount,
                        promo_discount_amount = :promo_discount_amount,
                        roundup_amount = :roundup_amount,
                        total_amount = :total_amount,
                        total_cost = :total_cost,
                        status = 'draft',
                        updated_at = :updated_at
                    WHERE id = :id
                ");

                $stmt->execute([
                    ':customer_id'           => $customerId,
                    ':sales_rep_id'          => $salesRepId,
                    ':user_id'               => $userId,
                    ':subtotal'              => $subtotal,
                    ':discount_type'         => $invDiscount['type'],
                    ':discount_value'        => $invoiceDiscountStr,
                    ':discount_amount'       => $invDiscount['discount_amount'],
                    ':promo_discount_amount' => $totalPromoDisc,
                    ':roundup_amount'        => $invDiscount['roundup_amount'],
                    ':total_amount'          => $totalAmount,
                    ':total_cost'            => $totalCost,
                    ':updated_at'            => date('Y-m-d H:i:s'),
                    ':id'                    => $saleId
                ]);

                $db->prepare("DELETE FROM sale_items WHERE sale_id = :sale_id")->execute([':sale_id' => $saleId]);
            } else {
                $invoiceNo = self::generateInvoiceNumber();
                $stmt = $db->prepare("
                    INSERT INTO sales (
                        invoice_no, branch_id, customer_id, sales_rep_id, user_id, subtotal, 
                        discount_type, discount_value, discount_amount, promo_discount_amount, roundup_amount, 
                        total_amount, total_cost, status, created_at, updated_at
                    ) VALUES (
                        :invoice_no, :branch_id, :customer_id, :sales_rep_id, :user_id, :subtotal,
                        :discount_type, :discount_value, :discount_amount, :promo_discount_amount, :roundup_amount,
                        :total_amount, :total_cost, 'draft', :created_at, :updated_at
                    )
                ");

                $nowTime = date('Y-m-d H:i:s');
                $stmt->execute([
                    ':invoice_no'            => $invoiceNo,
                    ':branch_id'             => $branchId,
                    ':customer_id'           => $customerId,
                    ':sales_rep_id'          => $salesRepId,
                    ':user_id'               => $userId,
                    ':subtotal'              => $subtotal,
                    ':discount_type'         => $invDiscount['type'],
                    ':discount_value'        => $invoiceDiscountStr,
                    ':discount_amount'       => $invDiscount['discount_amount'],
                    ':promo_discount_amount' => $totalPromoDisc,
                    ':roundup_amount'        => $invDiscount['roundup_amount'],
                    ':total_amount'          => $totalAmount,
                    ':total_cost'            => $totalCost,
                    ':created_at'            => $nowTime,
                    ':updated_at'            => $nowTime
                ]);

                $saleId = (int)$db->lastInsertId();
            }

            $itemStmt = $db->prepare("
                INSERT INTO sale_items (
                    sale_id, product_id, lot_id, quantity, original_price, unit_price, 
                    unit_cost, discount_type, discount_value, discount_amount,
                    applied_rule_id, promo_discount_amount, promo_name, line_total, line_cost,
                    is_gift_card, gift_card_code, gift_card_expiry
                ) VALUES (
                    :sale_id, :product_id, :lot_id, :quantity, :original_price, :unit_price,
                    :unit_cost, :discount_type, :discount_value, :discount_amount,
                    :applied_rule_id, :promo_discount_amount, :promo_name, :line_total, :line_cost,
                    :is_gift_card, :gift_card_code, :gift_card_expiry
                )
            ");

            foreach ($processedItems as $pi) {
                $pi['sale_id'] = $saleId;
                $itemStmt->execute($pi);
            }

            $db->commit();

            return [
                'success'      => true,
                'message'      => 'Sale draft prepared successfully.',
                'sale_id'      => $saleId,
                'invoice_no'   => $invoiceNo,
                'subtotal'     => $subtotal,
                'total_amount' => $totalAmount,
                'total_cost'   => $totalCost
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to prepare draft sale: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error preparing draft sale: ' . $e->getMessage()];
        }
    }

    /**
     * Atomic Sale Finalization (Stage 7)
     * Revalidates stock, posts stock ledger, processes customer credit, redeems gift vouchers, creates payment records.
     * All enclosed in ONE strict database transaction with automatic rollback on failure.
     */
    public static function finalizeSale(int $saleId, array $payments, int $userId, int $branchId, ?int $newCustomerId = null): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            if (!$db->inTransaction()) {
                $db->beginTransaction();
            }

            // 1. Fetch & Lock Sale Record
            $sale = Database::fetchOne("
                SELECT s.*, c.name AS customer_name, c.is_walkin, c.status AS customer_status 
                FROM sales s 
                JOIN customers c ON s.customer_id = c.id
                WHERE s.id = :id AND s.branch_id = :branch_id FOR UPDATE
            ", [':id' => $saleId, ':branch_id' => $branchId]);

            if (!$sale) {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => 'Sale transaction record not found.'];
            }

            $effectiveCustomerId = $newCustomerId !== null ? (int)$newCustomerId : (!empty($payments['customer_id']) ? (int)$payments['customer_id'] : null);
            if ($effectiveCustomerId !== null && $effectiveCustomerId > 0 && (int)$sale['customer_id'] !== $effectiveCustomerId) {
                $newCust = Database::fetchOne("
                    SELECT id, name, is_walkin, status 
                    FROM customers 
                    WHERE id = :id AND deleted_at IS NULL
                ", [':id' => $effectiveCustomerId]);

                if (!$newCust) {
                    if ($db->inTransaction()) $db->rollBack();
                    return ['success' => false, 'message' => 'Selected customer record was not found or is deleted.'];
                }

                if ((int)$newCust['id'] > 1 && $newCust['status'] === 'inactive') {
                    if ($db->inTransaction()) $db->rollBack();
                    return ['success' => false, 'message' => "Customer '{$newCust['name']}' is inactive. Cannot complete sales for inactive customers."];
                }

                $db->prepare("UPDATE sales SET customer_id = :cid WHERE id = :sid")->execute([
                    ':cid' => $effectiveCustomerId,
                    ':sid' => $saleId
                ]);

                $sale['customer_id'] = $effectiveCustomerId;
                $sale['customer_name'] = $newCust['name'];
                $sale['is_walkin'] = (int)$newCust['is_walkin'];
                $sale['customer_status'] = $newCust['status'];
            }

            if ($sale['customer_id'] > 1 && $sale['customer_status'] === 'inactive') {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => "Customer '{$sale['customer_name']}' is inactive. Cannot complete sales for inactive customers."];
            }

            if ($sale['status'] === 'completed') {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => 'Double-finalization prevented: Sale is already completed.'];
            }

            if ($sale['status'] === 'cancelled') {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => 'Cannot finalize a cancelled sale invoice.'];
            }

            require_once __DIR__ . '/BusinessDay.php';
            $activeDay = BusinessDay::getOrCreateActiveDay($branchId, $userId, true);

            $totalPayable = (float)$sale['total_amount'];
            $customerId = (int)$sale['customer_id'];
            $isWalkin = (int)$sale['is_walkin'] === 1 || $customerId === 1;

            if (empty($payments)) {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => 'No payment allocation provided.'];
            }

            // 2. Validate Payment Allocations & Gift Vouchers
            $validMethods = ['Cash', 'Card', 'Bank', 'Credit', 'Voucher', 'Koko', 'Credit Note'];
            $allocatedTotal = 0.00;
            $cashAllocated = 0.00;
            $creditAllocated = 0.00;
            $nonCashTotal = 0.00;
            $processedPayments = [];
            $usedVoucherCodes = [];

            $appliedPromos = $payments['applied_promotions'] ?? [];
            $passedSalesRepId = !empty($payments['sales_rep_id']) ? (int)$payments['sales_rep_id'] : null;

            if (isset($payments['applied_promotions'])) {
                unset($payments['applied_promotions']);
            }
            if (isset($payments['sales_rep_id'])) {
                unset($payments['sales_rep_id']);
            }

            if (isset($payments['payments']) && is_array($payments['payments'])) {
                $rawPaymentList = $payments['payments'];
            } else {
                $rawPaymentList = $payments;
            }

            // Isolate ONLY valid payment allocation objects and purge any metadata elements
            $payments = [];
            foreach ($rawPaymentList as $item) {
                if (is_array($item) && isset($item['payment_method']) && trim($item['payment_method']) !== '') {
                    $payments[] = $item;
                }
            }

            // Sort payments to validate fixed-value gift vouchers first against full invoice payable
            usort($payments, function($a, $b) {
                if (!is_array($a) || !is_array($b)) return 0;
                $aMethod = strtolower($a['payment_method'] ?? '');
                $bMethod = strtolower($b['payment_method'] ?? '');
                if ($aMethod === 'voucher' && $bMethod !== 'voucher') return -1;
                if ($bMethod === 'voucher' && $aMethod !== 'voucher') return 1;
                return 0;
            });

            foreach ($payments as $k => $p) {
                if ($k === 'applied_promotions' || $k === 'sales_rep_id' || !is_array($p)) {
                    continue;
                }
                $rawMethod = trim($p['payment_method'] ?? '');
                $methodMap = [
                    'cash'          => 'Cash',
                    'card'          => 'Card',
                    'bank'          => 'Bank',
                    'bank_transfer' => 'Bank',
                    'cheque'        => 'Bank',
                    'credit'        => 'Credit',
                    'on_account'    => 'Credit',
                    'voucher'       => 'Voucher',
                    'credit_note'   => 'Credit Note',
                    'credit note'   => 'Credit Note',
                    'return_note'   => 'Credit Note',
                    'return note'   => 'Credit Note',
                    'koko'          => 'Koko',
                    'kokopay'       => 'Koko',
                    'koko_pay'      => 'Koko'
                ];
                $methodKey = strtolower($rawMethod);
                $method = $methodMap[$methodKey] ?? ucfirst($methodKey);

                if (!in_array($method, $validMethods, true)) {
                    if ($db->inTransaction()) $db->rollBack();
                    return ['success' => false, 'message' => "Invalid payment method '{$rawMethod}'. Allowed methods: Cash, Card, Bank, Credit, Voucher, Koko, Credit Note."];
                }

                $amount = (float)($p['amount'] ?? 0);
                $refNo = trim($p['reference_no'] ?? '');
                $bankAccountId = !empty($p['bank_account_id']) ? (int)$p['bank_account_id'] : null;

                if ($amount <= 0) {
                    if ($db->inTransaction()) $db->rollBack();
                    return ['success' => false, 'message' => "Invalid payment amount for method {$method}."];
                }

                // Credit Payment Rule: Requires registered customer & within available credit limit
                if ($method === 'Credit') {
                    if ($isWalkin) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => 'Credit payment requires a registered customer. Walk-in Customer cannot receive credit.'];
                    }

                    $custRow = Database::fetchOne("
                        SELECT id, name, credit_limit, credit_balance, status 
                        FROM customers 
                        WHERE id = :id FOR UPDATE
                    ", [':id' => $customerId]);

                    if (!$custRow) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => 'Customer record not found for credit allocation.'];
                    }

                    $cLimitRaw = $custRow['credit_limit'];
                    $cBalance = (float)$custRow['credit_balance'];

                    if ($cLimitRaw !== null) {
                        $cLimit = (float)$cLimitRaw;
                        $cAvailable = max(0.00, round($cLimit - $cBalance, 2));

                        if ($cLimit <= 0.00) {
                            if ($db->inTransaction()) $db->rollBack();
                            return [
                                'success' => false, 
                                'message' => "Customer '{$custRow['name']}' has credit limit set to LKR 0.00. Credit billing is not permitted."
                            ];
                        }

                        if (round($creditAllocated + $amount, 2) > $cAvailable) {
                            if ($db->inTransaction()) $db->rollBack();
                            $formattedAvail = number_format($cAvailable, 2);
                            $formattedLimit = number_format($cLimit, 2);
                            $formattedBal = number_format($cBalance, 2);
                            $formattedReq = number_format($creditAllocated + $amount, 2);
                            return [
                                'success' => false, 
                                'message' => "Credit limit exceeded for customer '{$custRow['name']}'. Available Credit: LKR {$formattedAvail} (Limit: LKR {$formattedLimit}, Outstanding: LKR {$formattedBal}). Cannot allocate LKR {$formattedReq}."
                            ];
                        }
                    }

                    $creditAllocated += $amount;
                    $nonCashTotal += $amount;
                } elseif ($method === 'Card') {
                    $cardMachineId = !empty($p['card_machine_id']) ? (int)$p['card_machine_id'] : 0;
                    if ($cardMachineId > 0) {
                        require_once __DIR__ . '/CardMachine.php';
                        $calc = CardMachine::calculateFee($cardMachineId, $amount);
                        if (!$calc['success']) {
                            if ($db->inTransaction()) $db->rollBack();
                            return ['success' => false, 'message' => 'Invalid or inactive card machine selected for card payment.'];
                        }
                        $cardFeePct = $calc['fee_percentage'];
                        $cardFeeAmt = $calc['fee_amount'];
                        $cardNetAmt = $calc['net_amount'];
                        $bankAccountId = (int)($calc['bank_account_id'] ?? 0);
                        if (empty($bankAccountId)) {
                            $mRow = Database::fetchOne("SELECT bank_account_id FROM card_machines WHERE id = :id", [':id' => $cardMachineId]);
                            $bankAccountId = $mRow ? (int)$mRow['bank_account_id'] : null;
                        }
                    } else {
                        // If no card machine selected, check if any active machines exist for branch
                        $activeMachines = Database::fetchAll("SELECT id FROM card_machines WHERE (branch_id = :b OR branch_id IS NULL) AND status = 'active' AND deleted_at IS NULL", [':b' => $branchId]);
                        if (!empty($activeMachines)) {
                            if ($db->inTransaction()) $db->rollBack();
                            return ['success' => false, 'message' => 'Please select a card payment machine for card payment.'];
                        }
                        $cardFeePct = 0.00;
                        $cardFeeAmt = 0.00;
                        $cardNetAmt = $amount;
                    }
                    $nonCashTotal += $amount;
                } elseif ($method === 'Koko') {
                    require_once __DIR__ . '/Settings.php';
                    $kokoFeePct = (float)Settings::get('koko_fee_percentage', '9.00');
                    if ($kokoFeePct < 0) $kokoFeePct = 9.00;
                    $kokoFeeAmt = round(($amount * $kokoFeePct) / 100.0, 2);
                    $kokoNetAmt = round($amount - $kokoFeeAmt, 2);

                    $cardFeePct = $kokoFeePct;
                    $cardFeeAmt = $kokoFeeAmt;
                    $cardNetAmt = $kokoNetAmt;

                    $kokoBankAccountId = (int)Settings::get('koko_bank_account_id', '0');
                    if ($kokoBankAccountId > 0) {
                        $bankAccountId = $kokoBankAccountId;
                    }

                    $nonCashTotal += $amount;
                } elseif ($method === 'Bank') {
                    if (empty($bankAccountId)) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => 'Bank payment requires selecting an active bank account.'];
                    }

                    $bankAcc = Database::fetchOne("
                        SELECT id FROM bank_accounts 
                        WHERE id = :id AND status = 'active' AND (branch_id IS NULL OR branch_id = :branch_id)
                    ", [':id' => $bankAccountId, ':branch_id' => $branchId]);

                    if (!$bankAcc) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => 'Selected bank account is invalid, inactive, or not accessible for this branch.'];
                    }

                    $nonCashTotal += $amount;
                }

                $voucherId = null;
                // Gift Voucher Rule: Validate voucher code, expiration, status, duplicate code & remaining payable
                if ($method === 'Voucher') {
                    $codeKey = strtolower($refNo);
                    if (empty($refNo)) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => 'Gift voucher code is required.'];
                    }

                    if (in_array($codeKey, $usedVoucherCodes, true)) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => "Duplicate gift voucher '{$refNo}' specified in the same transaction."];
                    }

                    require_once __DIR__ . '/GiftVoucher.php';
                    $valRes = GiftVoucher::validateVoucher($refNo, 0.00);
                    if (!$valRes['valid']) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => "Gift Voucher Error: " . $valRes['message']];
                    }

                    $voucherId = (int)$valRes['voucher']['id'];
                    $voucherAmount = (float)$valRes['voucher']['amount'];

                    if (round($voucherAmount, 2) !== round($amount, 2)) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => "Gift Voucher amount mismatch for '{$refNo}'. Voucher fixed value is LKR " . number_format($voucherAmount, 2) . "."];
                    }

                    $remainingPayableBeforeVoucher = round($totalPayable - $nonCashTotal, 2);
                    if ($voucherAmount > $remainingPayableBeforeVoucher) {
                        if ($db->inTransaction()) $db->rollBack();
                        return [
                            'success' => false, 
                            'message' => "Voucher value (LKR " . number_format($voucherAmount, 2) . ") exceeds remaining invoice payable (LKR " . number_format($remainingPayableBeforeVoucher, 2) . "). Fixed-value vouchers cannot be partially consumed or converted to cash change."
                        ];
                    }

                    $usedVoucherCodes[] = $codeKey;
                    $nonCashTotal += $amount;

                    // Mark voucher redeemed inside this transaction
                    $vStmt = $db->prepare("
                        UPDATE gift_vouchers SET 
                            status = 'redeemed', 
                            redeemed_sale_id = :sale_id, 
                            redeemed_at = CURRENT_TIMESTAMP 
                        WHERE id = :vid AND status = 'active'
                    ");
                    $vStmt->execute([':sale_id' => $saleId, ':vid' => $voucherId]);

                    if ($vStmt->rowCount() === 0) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => "Gift Voucher '{$refNo}' could not be redeemed. It may already be redeemed or inactive."];
                    }
                }

                $creditNoteId = null;
                // Customer Return Credit Note Rule: Validate note existence, branch, balance & row-level locking
                if ($method === 'Credit Note') {
                    if (empty($refNo)) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => 'Credit Note number / barcode reference is required.'];
                    }

                    require_once __DIR__ . '/CustomerCreditNote.php';
                    $valRes = CustomerCreditNote::validateForRedemption($refNo, $branchId, $amount);
                    if (!$valRes['valid']) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => "Credit Note Error: " . $valRes['message']];
                    }

                    $creditNoteId = (int)$valRes['credit_note_id'];
                    $nonCashTotal += $amount;
                }

                if ($method === 'Cash') {
                    $cashAllocated += $amount;
                }

                $allocatedTotal += $amount;

                $processedPayments[] = [
                    'payment_method'       => $method,
                    'amount'               => $amount,
                    'reference_no'         => $refNo,
                    'bank_account_id'      => $bankAccountId,
                    'card_machine_id'      => !empty($cardMachineId) ? $cardMachineId : null,
                    'card_fee_percentage'  => !empty($cardFeePct) ? $cardFeePct : 0.00,
                    'card_fee_amount'      => !empty($cardFeeAmt) ? $cardFeeAmt : 0.00,
                    'card_net_amount'      => isset($cardNetAmt) ? $cardNetAmt : $amount,
                    'koko_fee_percentage'  => ($method === 'Koko' && !empty($kokoFeePct)) ? $kokoFeePct : 0.00,
                    'koko_fee_amount'      => ($method === 'Koko' && !empty($kokoFeeAmt)) ? $kokoFeeAmt : 0.00,
                    'koko_net_amount'      => ($method === 'Koko' && isset($kokoNetAmt)) ? $kokoNetAmt : 0.00,
                    'voucher_id'           => $voucherId,
                    'credit_note_id'       => $creditNoteId,
                    'processor_id'         => !empty($p['processor_id']) ? (int)$p['processor_id'] : null
                ];
            }

            // Check non-cash overpayment rule (Card, Bank, Credit, Voucher overpayment is rejected)
            if (round($nonCashTotal, 2) > round($totalPayable, 2)) {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => "Non-cash payment total (LKR " . number_format($nonCashTotal, 2) . ") exceeds total invoice payable (LKR " . number_format($totalPayable, 2) . "). Overpayment is only permitted for Cash."];
            }

            if ($cashAllocated > 0 && !$activeDay) {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => 'Cannot complete cash sale. No active business day is currently open for this branch.'];
            }

            if (round($allocatedTotal, 2) < round($totalPayable, 2)) {
                if ($db->inTransaction()) $db->rollBack();
                $diff = $totalPayable - $allocatedTotal;
                return ['success' => false, 'message' => "Insufficient payment. Remaining due: LKR " . number_format($diff, 2)];
            }

            $changeAmount = max(0.00, round($allocatedTotal - $totalPayable, 2));

            // 3. Fetch Line Items and Revalidate Stock Lots
            $items = Database::fetchAll("
                SELECT * FROM sale_items WHERE sale_id = :sale_id FOR UPDATE
            ", [':sale_id' => $saleId]);

            if (empty($items)) {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => 'Sale invoice has no line items.'];
            }

            foreach ($items as $item) {
                if (!empty($item['is_gift_card'])) {
                    // Activate / Issue Gift Card only upon successful payment finalization!
                    $voucherCode = trim($item['gift_card_code']);
                    $voucherAmount = (float)$item['line_total'];
                    $expiryDate = !empty($item['gift_card_expiry']) ? $item['gift_card_expiry'] : date('Y-m-d', strtotime('+1 year'));

                    $existingVoucher = Database::fetchOne("
                        SELECT id, status FROM gift_vouchers WHERE voucher_code = :c AND deleted_at IS NULL
                    ", [':c' => $voucherCode]);

                    if (!$existingVoucher) {
                        $primaryPaymentMethod = !empty($processedPayments[0]['payment_method']) ? $processedPayments[0]['payment_method'] : 'Cash Drawer';
                        $db->prepare("
                            INSERT INTO gift_vouchers (voucher_code, amount, payment_method, issue_date, expiry_date, status, created_by, sale_id, notes)
                            VALUES (:code, :amount, :pm, CURRENT_DATE(), :exp, 'active', :uid, :sale_id, :notes)
                        ")->execute([
                            ':code'    => $voucherCode,
                            ':amount'  => $voucherAmount,
                            ':pm'      => $primaryPaymentMethod,
                            ':exp'     => $expiryDate,
                            ':uid'     => $userId,
                            ':sale_id' => $saleId,
                            ':notes'   => "Issued via POS Sale Invoice #{$sale['invoice_no']}"
                        ]);
                        $newVoucherId = (int)$db->lastInsertId();
                        Audit::log('VOUCHER_ISSUED', 'vouchers', (string)$newVoucherId, null, [
                            'voucher_code' => $voucherCode,
                            'amount'       => $voucherAmount,
                            'sale_id'      => $saleId,
                            'invoice_no'   => $sale['invoice_no']
                        ]);
                    }
                    // Skip regular inventory deduction and stock ledger for gift cards
                    continue;
                }

                $lotId = (int)$item['lot_id'];
                $productId = (int)$item['product_id'];
                $qty = (float)$item['quantity'];

                // Revalidate product lot stock (supports negative stock)
                if ($lotId <= 0) {
                    $defaultLot = self::getOrCreateDefaultProductLot($productId, $branchId);
                    $lotId = (int)$defaultLot['id'];
                }

                $lot = Database::fetchOne("
                    SELECT id, remaining_quantity, expiry_date 
                    FROM product_lots 
                    WHERE id = :lot_id AND branch_id = :branch_id FOR UPDATE
                ", [':lot_id' => $lotId, ':branch_id' => $branchId]);

                if (!$lot) {
                    $defaultLot = self::getOrCreateDefaultProductLot($productId, $branchId);
                    $lotId = (int)$defaultLot['id'];
                    $lot = Database::fetchOne("
                        SELECT id, remaining_quantity, expiry_date 
                        FROM product_lots 
                        WHERE id = :lot_id FOR UPDATE
                    ", [':lot_id' => $lotId]);
                }

                if (!empty($lot['expiry_date']) && $lot['expiry_date'] < date('Y-m-d')) {
                    if ($db->inTransaction()) $db->rollBack();
                    return ['success' => false, 'message' => "Stock lot #{$lotId} for product #{$productId} expired on {$lot['expiry_date']}. Expired stock cannot be sold."];
                }

                // Deduct Product Lot Stock (allows negative balance)
                $newLotQty = (float)$lot['remaining_quantity'] - $qty;
                $lotStatus = 'active'; // keep active so further transactions can attach cleanly
                $db->prepare("
                    UPDATE product_lots SET remaining_quantity = :rem, status = :status WHERE id = :id
                ")->execute([':rem' => $newLotQty, ':status' => $lotStatus, ':id' => $lotId]);

                // Deduct Branch Inventory Stock (allows negative balance)
                $bi = Database::fetchOne("
                    SELECT quantity FROM branch_inventory WHERE branch_id = :branch_id AND product_id = :product_id FOR UPDATE
                ", [':branch_id' => $branchId, ':product_id' => $productId]);

                if ($bi) {
                    $currentBiQty = (float)$bi['quantity'];
                    $newBiQty = round($currentBiQty - $qty, 2);
                    $db->prepare("
                        UPDATE branch_inventory SET quantity = :qty WHERE branch_id = :branch_id AND product_id = :product_id
                    ")->execute([':qty' => $newBiQty, ':branch_id' => $branchId, ':product_id' => $productId]);
                } else {
                    $newBiQty = round(-$qty, 2);
                    $db->prepare("
                        INSERT INTO branch_inventory (branch_id, product_id, quantity)
                        VALUES (:branch_id, :product_id, :qty)
                    ")->execute([':branch_id' => $branchId, ':product_id' => $productId, ':qty' => $newBiQty]);
                }

                // Record Stock Movement Ledger Entry (Append-only)
                $db->prepare("
                    INSERT INTO stock_ledger (branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id)
                    VALUES (:branch_id, :product_id, :lot_id, 'sale', :quantity, :balance_after, :reference_no, :notes, :user_id)
                ")->execute([
                    ':branch_id'    => $branchId,
                    ':product_id'   => $productId,
                    ':lot_id'       => $lotId,
                    ':quantity'     => -$qty,
                    ':balance_after'=> $newBiQty,
                    ':reference_no' => $sale['invoice_no'],
                    ':notes'        => "POS Sale Finalization Invoice #{$sale['invoice_no']}",
                    ':user_id'      => $userId
                ]);
            }

            // 4. Record Customer Outstanding for Credit Portion
            if ($creditAllocated > 0) {
                $cust = Database::fetchOne("
                    SELECT credit_balance FROM customers WHERE id = :id FOR UPDATE
                ", [':id' => $customerId]);

                $currentBal = $cust ? (float)$cust['credit_balance'] : 0.00;
                $newBal = $currentBal + $creditAllocated;

                $db->prepare("
                    UPDATE customers SET credit_balance = :bal WHERE id = :id
                ")->execute([':bal' => $newBal, ':id' => $customerId]);

                $nonCreditPaid = $totalPayable - $creditAllocated;

                $db->prepare("
                    INSERT INTO customer_credit_ledger (
                        customer_id, transaction_type, reference_no, invoice_total, 
                        amount_paid, amount_due, balance_after, notes, branch_id, user_id
                    ) VALUES (
                        :customer_id, 'credit_sale', :reference_no, :invoice_total,
                        :amount_paid, :amount_due, :balance_after, :notes, :branch_id, :user_id
                    )
                ")->execute([
                    ':customer_id'  => $customerId,
                    ':reference_no' => $sale['invoice_no'],
                    ':invoice_total'=> $totalPayable,
                    ':amount_paid'  => $nonCreditPaid,
                    ':amount_due'   => $creditAllocated,
                    ':balance_after'=> $newBal,
                    ':notes'        => "POS Credit Sale Invoice #{$sale['invoice_no']}",
                    ':branch_id'    => $branchId,
                    ':user_id'      => $userId
                ]);
            }

            // 5. Create Payment Records (Dynamic schema-safe insert)
            static $paymentCols = null;
            if ($paymentCols === null) {
                try {
                    $colRows = $db->query("SHOW COLUMNS FROM payments")->fetchAll(PDO::FETCH_COLUMN);
                    $paymentCols = array_flip($colRows);
                } catch (Exception $e) {
                    $paymentCols = [
                        'payment_no' => true, 'sale_id' => true, 'branch_id' => true,
                        'customer_id' => true, 'payment_method' => true, 'amount' => true,
                        'reference_no' => true, 'voucher_id' => true, 'user_id' => true
                    ];
                }
            }

            $fields = ['payment_no', 'sale_id', 'branch_id', 'customer_id', 'payment_method', 'amount', 'reference_no', 'voucher_id', 'user_id'];
            $optionalCols = [
                'bank_account_id', 'processor_id', 'card_machine_id',
                'card_fee_percentage', 'card_fee_amount', 'card_net_amount',
                'koko_fee_percentage', 'koko_fee_amount', 'koko_net_amount',
                'settlement_status', 'settled_amount', 'refunded_amount'
            ];
            foreach ($optionalCols as $optCol) {
                if (isset($paymentCols[$optCol])) {
                    $fields[] = $optCol;
                }
            }

            $colList = implode(', ', $fields);
            $paramList = ':' . implode(', :', $fields);
            $payStmt = $db->prepare("INSERT INTO payments ({$colList}) VALUES ({$paramList})");

            foreach ($processedPayments as $pp) {
                $paymentNo = 'PAY-' . date('Ymd') . '-' . sprintf('%04d', rand(1000, 9999)) . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 4);
                
                $data = [
                    ':payment_no'     => $paymentNo,
                    ':sale_id'        => $saleId,
                    ':branch_id'      => $branchId,
                    ':customer_id'    => $customerId,
                    ':payment_method' => $pp['payment_method'],
                    ':amount'         => $pp['amount'],
                    ':reference_no'   => $pp['reference_no'],
                    ':voucher_id'     => $pp['voucher_id'],
                    ':user_id'        => $userId
                ];

                if (isset($paymentCols['bank_account_id']))     $data[':bank_account_id'] = $pp['bank_account_id'] ?? null;
                if (isset($paymentCols['processor_id']))        $data[':processor_id'] = $pp['processor_id'] ?? null;
                if (isset($paymentCols['card_machine_id']))     $data[':card_machine_id'] = $pp['card_machine_id'] ?? null;
                if (isset($paymentCols['card_fee_percentage'])) $data[':card_fee_percentage'] = $pp['card_fee_percentage'] ?? 0.00;
                if (isset($paymentCols['card_fee_amount']))     $data[':card_fee_amount'] = $pp['card_fee_amount'] ?? 0.00;
                if (isset($paymentCols['card_net_amount']))     $data[':card_net_amount'] = $pp['card_net_amount'] ?? $pp['amount'];
                if (isset($paymentCols['koko_fee_percentage'])) $data[':koko_fee_percentage'] = $pp['koko_fee_percentage'] ?? 0.00;
                if (isset($paymentCols['koko_fee_amount']))     $data[':koko_fee_amount'] = $pp['koko_fee_amount'] ?? 0.00;
                if (isset($paymentCols['koko_net_amount']))     $data[':koko_net_amount'] = $pp['koko_net_amount'] ?? $pp['amount'];
                if (isset($paymentCols['settlement_status']))   $data[':settlement_status'] = ($pp['payment_method'] === 'Koko' && !empty($pp['bank_account_id'])) ? 'settled' : 'unsettled';
                if (isset($paymentCols['settled_amount']))      $data[':settled_amount'] = ($pp['payment_method'] === 'Koko' && !empty($pp['bank_account_id'])) ? ($pp['koko_net_amount'] ?? $pp['amount']) : 0.00;
                if (isset($paymentCols['refunded_amount']))     $data[':refunded_amount'] = 0.00;

                $payStmt->execute($data);
                $insertedPaymentId = (int)$db->lastInsertId();

                // If Credit Note payment, atomically execute credit note redemption
                if ($pp['payment_method'] === 'Credit Note' && !empty($pp['credit_note_id'])) {
                    require_once __DIR__ . '/CustomerCreditNote.php';
                    $cnRedeemRes = CustomerCreditNote::redeem(
                        (int)$pp['credit_note_id'],
                        $saleId,
                        (float)$pp['amount'],
                        $userId,
                        $branchId,
                        $insertedPaymentId,
                        $db
                    );
                    if (!$cnRedeemRes['success']) {
                        if ($db->inTransaction()) $db->rollBack();
                        return ['success' => false, 'message' => "Credit Note Error: " . $cnRedeemRes['message']];
                    }
                }

                // If Koko payment, synchronize transaction record if one was created
                if ($pp['payment_method'] === 'Koko' && !empty($pp['reference_no'])) {
                    $kokoRef = trim($pp['reference_no']);
                    $isKokoSettled = !empty($pp['bank_account_id']) ? 1 : 0;
                    $kokoBankId = !empty($pp['bank_account_id']) ? (int)$pp['bank_account_id'] : null;
                    Database::execute("
                        UPDATE koko_transactions 
                        SET sale_id = :sale_id,
                            status = 'paid',
                            paid_at = COALESCE(paid_at, NOW()),
                            is_settled = :is_settled,
                            settled_at = IF(:is_settled_flag = 1, COALESCE(settled_at, NOW()), settled_at),
                            settlement_bank_account_id = :bank_id
                        WHERE koko_order_id = :ref_no OR invoice_no = :inv_no
                    ", [
                        ':sale_id'         => $saleId,
                        ':is_settled'      => $isKokoSettled,
                        ':is_settled_flag' => $isKokoSettled,
                        ':bank_id'         => $kokoBankId,
                        ':ref_no'          => $kokoRef,
                        ':inv_no'          => $sale['invoice_no']
                    ]);
                }
            }


            // 5.5 Record Cash Drawer Movement for Cash Portion (net retained cash)
            $netCash = round(max(0.00, $cashAllocated - $changeAmount), 2);
            if ($netCash > 0 && $activeDay) {
                BusinessDay::recordDrawerMovement([
                    'business_day_id' => (int)$activeDay['id'],
                    'branch_id'       => $branchId,
                    'movement_type'   => 'pos_sale',
                    'source_type'     => 'sales',
                    'source_id'       => $saleId,
                    'amount'          => $netCash,
                    'direction'       => 'in',
                    'reason'          => "POS Cash Sale Invoice #{$sale['invoice_no']}",
                    'user_id'         => $userId
                ]);
            }

            // 6. Mark Invoice Completed (preserve or update sales_rep_id if passed)
            $finalSalesRepId = !empty($passedSalesRepId) ? $passedSalesRepId : (!empty($sale['sales_rep_id']) ? (int)$sale['sales_rep_id'] : null);
            $finalizedAt = date('Y-m-d H:i:s');
            $db->prepare("
                UPDATE sales SET 
                    status = 'completed', 
                    sales_rep_id = :sales_rep_id,
                    created_at = IF(DATE(created_at) < CURRENT_DATE(), :created_at, created_at),
                    ended_at = :ended_at,
                    updated_at = :updated_at 
                WHERE id = :id
            ")->execute([
                ':sales_rep_id' => $finalSalesRepId,
                ':created_at'   => $finalizedAt,
                ':ended_at'     => $finalizedAt,
                ':updated_at'   => $finalizedAt,
                ':id'           => $saleId
            ]);

            // 6.5 Record Promotional Discounts snapshot and update rule usage counts
            require_once __DIR__ . '/DiscountEngine.php';
            $appliedPromosToSave = !empty($appliedPromos) ? $appliedPromos : [];
            if (!empty($appliedPromosToSave) && is_array($appliedPromosToSave)) {
                DiscountEngine::recordSaleDiscounts($saleId, $appliedPromosToSave, $db);
            }

            // 7. Atomic Accounting Posting inside transaction before commit
            require_once __DIR__ . '/Accounting.php';
            $accRes = Accounting::postPOSSale($saleId);

            if (empty($accRes['success'])) {
                if ($db->inTransaction()) $db->rollBack();
                return ['success' => false, 'message' => 'Accounting Journal Error: ' . ($accRes['message'] ?? 'Failed to post accounting journal.')];
            }

            $db->commit();

            Audit::log('SALES_FINALIZED', 'pos', (string)$saleId, null, [
                'invoice_no'    => $sale['invoice_no'],
                'total_amount'  => $totalPayable,
                'allocated'     => $allocatedTotal,
                'change_amount' => $changeAmount,
                'credit_amount' => $creditAllocated
            ]);

            return [
                'success'       => true,
                'message'       => "Sale invoice {$sale['invoice_no']} finalized successfully.",
                'sale_id'       => $saleId,
                'invoice_no'    => $sale['invoice_no'],
                'total_amount'  => $totalPayable,
                'change_amount' => $changeAmount
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to finalize sale #{$saleId}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Transaction Rollback Error: ' . $e->getMessage()];
        }
    }

    /**
     * Get 88mm Xprinter-friendly receipt view data
     */
    public static function getReceiptData(int $saleId): ?array
    {
        try {
            $sale = Database::fetchOne("
                SELECT 
                    s.*,
                    c.name AS customer_name,
                    c.phone AS customer_phone,
                    c.card_barcode AS customer_card_barcode,
                    u.full_name AS cashier_name,
                    b.name AS branch_name,
                    b.address AS branch_address,
                    b.phone AS branch_phone,
                    rep.full_name AS sales_rep_name,
                    rep.employee_code AS sales_rep_code
                FROM sales s
                JOIN customers c ON s.customer_id = c.id
                JOIN users u ON s.user_id = u.id
                JOIN branches b ON s.branch_id = b.id
                LEFT JOIN employees rep ON s.sales_rep_id = rep.id
                WHERE s.id = :id
            ", [':id' => $saleId]);

            if (!$sale) {
                return null;
            }

            $items = Database::fetchAll("
                SELECT 
                    si.*,
                    p.name AS product_name,
                    p.barcode
                FROM sale_items si
                JOIN products p ON si.product_id = p.id
                WHERE si.sale_id = :sale_id
                ORDER BY si.id ASC
            ", [':sale_id' => $saleId]);

            $payments = Database::fetchAll("
                SELECT * FROM payments WHERE sale_id = :sale_id ORDER BY id ASC
            ", [':sale_id' => $saleId]);

            $totalAllocated = 0.00;
            foreach ($payments as $p) {
                $totalAllocated += (float)$p['amount'];
            }

            $changeAmount = max(0.00, $totalAllocated - (float)$sale['total_amount']);

            // Compute detailed gross, item savings, invoice discount, and total savings
            $grossSubtotal = 0.00;
            $itemDiscountTotal = 0.00;
            foreach ($items as $it) {
                $origP = (float)($it['original_price'] ?? 0);
                $unitP = (float)($it['unit_price'] ?? 0);
                $baseP = $origP > 0 ? $origP : $unitP;
                $qty = (float)($it['quantity'] ?? 1);
                $lineGross = round($baseP * $qty, 2);
                $grossSubtotal += $lineGross;

                $lineDisc = (float)($it['discount_amount'] ?? 0) + (float)($it['promo_discount_amount'] ?? 0);
                if ($lineDisc <= 0.0001 && $origP > $unitP) {
                    $lineDisc = round(($origP - $unitP) * $qty, 2);
                }
                $itemDiscountTotal += $lineDisc;
            }

            $invDiscountTotal = (float)($sale['discount_amount'] ?? 0) + (float)($sale['promo_discount_amount'] ?? 0);
            $totalSavings = max(0.00, round(($grossSubtotal - (float)$sale['total_amount']), 2));
            if ($totalSavings <= 0.0001 && ($itemDiscountTotal + $invDiscountTotal) > 0) {
                $totalSavings = round($itemDiscountTotal + $invDiscountTotal, 2);
            }

            // Format customer facing discount text (preserves percentage part only)
            $invDiscountParsed = self::parseDiscount($sale['discount_value'], (float)$sale['subtotal']);

            return [
                'sale'                    => $sale,
                'items'                   => $items,
                'payments'                => $payments,
                'customer_facing_discount'=> $invDiscountParsed['customer_facing_text'],
                'gross_subtotal'          => $grossSubtotal,
                'item_discount_total'     => $itemDiscountTotal,
                'invoice_discount_total'  => $invDiscountTotal,
                'total_savings'           => $totalSavings,
                'total_allocated'         => $totalAllocated,
                'change_amount'           => $changeAmount
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch receipt data for sale #{$saleId}: " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * @deprecated Offline synchronization has been removed. Terminal operates online only.
     */
    public static function syncOfflineSale(array $payload, int $userId, int $branchId): array
    {
        return [
            'success' => false,
            'status'  => 'Failed',
            'message' => 'Offline synchronization has been removed. The terminal operates strictly in online mode.'
        ];
    }

    /**
     * Get paginated sales list for Sales History view
     */
    public static function getList(int $branchId, array $filters = [], int $page = 1, int $limit = 25): array
    {
        try {
            $where = [];
            $params = [];

            // Date preset resolution
            if (!empty($filters['date_preset']) && empty($filters['date_from']) && empty($filters['date_to'])) {
                $today = date('Y-m-d');
                if ($filters['date_preset'] === 'today') {
                    $filters['date_from'] = $today;
                    $filters['date_to'] = $today;
                } elseif ($filters['date_preset'] === 'yesterday') {
                    $yesterday = date('Y-m-d', strtotime('-1 day'));
                    $filters['date_from'] = $yesterday;
                    $filters['date_to'] = $yesterday;
                } elseif ($filters['date_preset'] === 'week') {
                    $filters['date_from'] = date('Y-m-d', strtotime('-7 days'));
                    $filters['date_to'] = $today;
                } elseif ($filters['date_preset'] === 'month') {
                    $filters['date_from'] = date('Y-m-01');
                    $filters['date_to'] = $today;
                }
            }

            // Branch filter
            if ($branchId > 0 && empty($filters['all_branches'])) {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = $branchId;
            }

            // Status filter
            if (!empty($filters['status'])) {
                $where[] = "s.status = :status";
                $params[':status'] = $filters['status'];
            }

            // Date Range
            if (!empty($filters['date_from'])) {
                $where[] = "COALESCE(s.ended_at, s.created_at) >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }
            if (!empty($filters['date_to'])) {
                $where[] = "COALESCE(s.ended_at, s.created_at) <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            // Customer filter
            if (!empty($filters['customer_id'])) {
                $where[] = "s.customer_id = :customer_id";
                $params[':customer_id'] = (int)$filters['customer_id'];
            }

            $joinPayments = false;
            if (!empty($filters['payment_method'])) {
                $joinPayments = true;
                $where[] = "pmt.payment_method = :pmt_method";
                $params[':pmt_method'] = $filters['payment_method'];
            }

            // Universal multi-column search across every displayed data column
            if (!empty($filters['search'])) {
                $joinPayments = true;
                $search = trim($filters['search']);
                $cleanSearch = ltrim($search, '#');
                $like = '%' . $search . '%';
                $cleanLike = '%' . $cleanSearch . '%';
                $where[] = "(
                    s.invoice_no LIKE :s1 OR
                    c.name LIKE :s2 OR
                    c.phone LIKE :s3 OR
                    u.username LIKE :s4 OR
                    u.full_name LIKE :s5 OR
                    b.name LIKE :s6 OR
                    b.code LIKE :s7 OR
                    s.status LIKE :s8 OR
                    pmt.payment_method LIKE :s9 OR
                    DATE_FORMAT(s.created_at, '%Y-%m-%d') LIKE :s10 OR
                    DATE_FORMAT(s.created_at, '%h:%i %p') LIKE :s11 OR
                    CAST(s.subtotal AS CHAR) LIKE :s12 OR
                    CONCAT('LKR ', FORMAT(s.subtotal, 2)) LIKE :s13 OR
                    FORMAT(s.subtotal, 2) LIKE :s14 OR
                    CAST(s.discount_amount AS CHAR) LIKE :s15 OR
                    CONCAT('LKR ', FORMAT(s.discount_amount, 2)) LIKE :s16 OR
                    FORMAT(s.discount_amount, 2) LIKE :s17 OR
                    CAST(s.total_amount AS CHAR) LIKE :s18 OR
                    CONCAT('LKR ', FORMAT(s.total_amount, 2)) LIKE :s19 OR
                    FORMAT(s.total_amount, 2) LIKE :s20
                )";
                $params[':s1']  = $cleanLike;
                $params[':s2']  = $like;
                $params[':s3']  = $like;
                $params[':s4']  = $like;
                $params[':s5']  = $like;
                $params[':s6']  = $like;
                $params[':s7']  = $like;
                $params[':s8']  = $like;
                $params[':s9']  = $like;
                $params[':s10'] = $like;
                $params[':s11'] = $like;
                $params[':s12'] = $like;
                $params[':s13'] = $like;
                $params[':s14'] = $like;
                $params[':s15'] = $like;
                $params[':s16'] = $like;
                $params[':s17'] = $like;
                $params[':s18'] = $like;
                $params[':s19'] = $like;
                $params[':s20'] = $like;
            }

            $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            $pmtJoinSql = $joinPayments ? "LEFT JOIN payments pmt ON pmt.sale_id = s.id" : "";

            // Count total items
            $countSql = "
                SELECT COUNT(" . ($joinPayments ? "DISTINCT s.id" : "s.id") . ") AS total
                FROM sales s
                INNER JOIN branches b ON s.branch_id = b.id
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                $pmtJoinSql
                $whereSql
            ";
            $totalRow = Database::fetchOne($countSql, $params);
            $totalItems = (int)($totalRow['total'] ?? 0);

            $page = max(1, $page);
            $limit = in_array($limit, [25, 50, 75, 100, 500, 1000, 5000], true) ? $limit : 25;
            $totalPages = max(1, (int)ceil($totalItems / $limit));
            if ($page > $totalPages && $totalPages > 0) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $limit;

            // Fetch paginated sales
            $dataSql = "
                SELECT 
                    s.id,
                    s.invoice_no,
                    s.branch_id,
                    s.customer_id,
                    s.user_id,
                    s.subtotal,
                    s.discount_amount,
                    s.roundup_amount,
                    s.total_amount,
                    s.total_cost,
                    s.status,
                    s.created_at,
                    b.name AS branch_name,
                    b.code AS branch_code,
                    COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                    c.phone AS customer_phone,
                    COALESCE(NULLIF(u.full_name, ''), u.username, 'System') AS cashier_name
                FROM sales s
                INNER JOIN branches b ON s.branch_id = b.id
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                $pmtJoinSql
                $whereSql
                " . ($joinPayments ? "GROUP BY s.id" : "") . "
                ORDER BY s.id DESC
                LIMIT :limit OFFSET :offset
            ";

            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare($dataSql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Relational batch loading for total items and payment methods (avoids N+1)
            if (!empty($items)) {
                $saleIds = array_column($items, 'id');
                $placeholders = implode(',', array_fill(0, count($saleIds), '?'));

                // Item quantities batch
                $itemStmt = $db->prepare("
                    SELECT sale_id, SUM(quantity) AS total_items
                    FROM sale_items
                    WHERE sale_id IN ($placeholders)
                    GROUP BY sale_id
                ");
                $itemStmt->execute($saleIds);
                $itemCounts = [];
                while ($r = $itemStmt->fetch(PDO::FETCH_ASSOC)) {
                    $itemCounts[$r['sale_id']] = (float)$r['total_items'];
                }

                // Payment methods batch
                $pmtStmt = $db->prepare("
                    SELECT sale_id, GROUP_CONCAT(DISTINCT payment_method SEPARATOR ', ') AS payment_methods
                    FROM payments
                    WHERE sale_id IN ($placeholders)
                    GROUP BY sale_id
                ");
                $pmtStmt->execute($saleIds);
                $pmtMethods = [];
                while ($r = $pmtStmt->fetch(PDO::FETCH_ASSOC)) {
                    $pmtMethods[$r['sale_id']] = $r['payment_methods'];
                }

                $isSpecial = MaskingHelper::isSpecialUser();
                foreach ($items as &$it) {
                    $sid = $it['id'];
                    $it['total_items'] = $itemCounts[$sid] ?? 0;
                    $it['payment_methods'] = !empty($pmtMethods[$sid]) ? $pmtMethods[$sid] : 'Cash in Hand';

                    if ($isSpecial) {
                        $saleDate = $it['created_at'] ?? null;
                        $it['subtotal']        = MaskingHelper::maskValue((float)$it['subtotal'], true, $saleDate);
                        $it['discount_amount'] = MaskingHelper::maskValue((float)$it['discount_amount'], true, $saleDate);
                        $it['total_amount']    = MaskingHelper::maskValue((float)$it['total_amount'], true, $saleDate);
                        $it['total_cost']      = MaskingHelper::maskValue((float)$it['total_cost'], true, $saleDate);
                    }
                }
            }

            return [
                'items'       => $items,
                'totalItems'  => $totalItems,
                'page'        => $page,
                'limit'       => $limit,
                'totalPages'  => $totalPages
            ];

        } catch (Throwable $e) {
            Logger::error("Sale::getList failed: " . $e->getMessage(), $e);
            return [
                'items'       => [],
                'totalItems'  => 0,
                'page'        => 1,
                'limit'       => $limit,
                'totalPages'  => 1
            ];
        }
    }

    /**
     * Get complete sale details for Drawer/Modal view
     */
    public static function getSaleDetails(int $saleId): ?array
    {
        try {
            $sale = Database::fetchOne("
                SELECT 
                    s.id,
                    s.invoice_no,
                    s.branch_id,
                    s.customer_id,
                    s.user_id,
                    s.sales_rep_id,
                    s.subtotal,
                    s.discount_type,
                    s.discount_value,
                    s.discount_amount,
                    s.roundup_amount,
                    s.total_amount,
                    s.total_cost,
                    s.status,
                    s.held_notes,
                    s.created_at,
                    s.updated_at,
                    b.name AS branch_name,
                    b.address AS branch_address,
                    b.phone AS branch_phone,
                    COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                    c.phone AS customer_phone,
                    c.customer_code,
                    c.address AS customer_address,
                    COALESCE(NULLIF(u.full_name, ''), u.username, 'System') AS cashier_name,
                    rep.full_name AS sales_rep_name
                FROM sales s
                INNER JOIN branches b ON s.branch_id = b.id
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                LEFT JOIN employees rep ON s.sales_rep_id = rep.id
                WHERE s.id = :id
            ", [':id' => $saleId]);

            if (!$sale) {
                return null;
            }

            // Items
            $items = Database::fetchAll("
                SELECT 
                    si.id,
                    si.sale_id,
                    si.product_id,
                    si.lot_id,
                    si.quantity,
                    si.original_price,
                    si.unit_price,
                    si.discount_amount,
                    si.line_total,
                    COALESCE(p.name, CONCAT('Product #', si.product_id)) AS product_name,
                    COALESCE(p.sku, '—') AS sku,
                    COALESCE(p.barcode, '—') AS barcode,
                    l.lot_number,
                    l.expiry_date
                FROM sale_items si
                LEFT JOIN products p ON si.product_id = p.id
                LEFT JOIN product_lots l ON si.lot_id = l.id
                WHERE si.sale_id = :sale_id
                ORDER BY si.id ASC
            ", [':sale_id' => $saleId]);

            // Payments
            $payments = Database::fetchAll("
                SELECT 
                    p.id,
                    p.payment_no,
                    p.payment_method,
                    p.amount,
                    p.reference_no,
                    p.card_machine_id,
                    p.bank_account_id,
                    p.created_at
                FROM payments p
                WHERE p.sale_id = :sale_id
                ORDER BY p.id ASC
            ", [':sale_id' => $saleId]);

            $isSpecial = MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                $saleDate = $sale['created_at'] ?? null;
                $sale['subtotal']        = MaskingHelper::maskValue((float)$sale['subtotal'], true, $saleDate);
                $sale['discount_amount'] = MaskingHelper::maskValue((float)$sale['discount_amount'], true, $saleDate);
                $sale['total_amount']    = MaskingHelper::maskValue((float)$sale['total_amount'], true, $saleDate);
                foreach ($items as &$it) {
                    $it['unit_price'] = MaskingHelper::maskValue((float)$it['unit_price'], true, $saleDate);
                    $it['line_total'] = MaskingHelper::maskValue((float)$it['line_total'], true, $saleDate);
                }
                foreach ($payments as &$pm) {
                    $pmDate = $pm['created_at'] ?? $saleDate;
                    $pm['amount'] = MaskingHelper::maskValue((float)$pm['amount'], true, $pmDate);
                }
            }

            return [
                'sale'     => $sale,
                'items'    => $items,
                'payments' => $payments
            ];

        } catch (Throwable $e) {
            Logger::error("Sale::getSaleDetails failed: " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * Export Sales CSV
     */
    public static function exportList(array $filters = [], int $branchId = 0): void
    {
        $res = self::getList($branchId, $filters, 1, 5000);
        $sales = $res['items'];

        $filename = 'Sales_History_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fputcsv($output, [
            'Invoice No',
            'Date & Time',
            'Branch',
            'Customer',
            'Phone',
            'Cashier',
            'Items Qty',
            'Payment Method',
            'Subtotal (LKR)',
            'Discount (LKR)',
            'Total Amount (LKR)',
            'Status'
        ]);

        foreach ($sales as $s) {
            fputcsv($output, [
                $s['invoice_no'],
                $s['created_at'],
                $s['branch_name'],
                $s['customer_name'],
                $s['customer_phone'] ?? '',
                $s['cashier_name'],
                $s['total_items'],
                $s['payment_methods'],
                number_format((float)$s['subtotal'], 2, '.', ''),
                number_format((float)$s['discount_amount'], 2, '.', ''),
                number_format((float)$s['total_amount'], 2, '.', ''),
                strtoupper($s['status'])
            ]);
        }

        fclose($output);
        exit();
    }
}

