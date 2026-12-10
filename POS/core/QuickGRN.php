<?php
/**
 * Curtiss POS - Quick GRN Core Component
 * Enables rapid receiving of small supplier deliveries directly from Branch Inventory.
 * Reuses existing normal GRN, price-lot, stock ledger, accounting journal, and supplier payment systems.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Supplier.php';
require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/Inventory.php';
require_once __DIR__ . '/GRN.php';
require_once __DIR__ . '/Accounting.php';

class QuickGRN
{
    /**
     * Search active products by barcode, code (SKU), or name for Quick GRN autocomplete
     */
    public static function searchProducts(string $query, int $branchId, int $limit = 15): array
    {
        $q = trim($query);
        if ($q === '') {
            return [];
        }

        try {
            $like = '%' . $q . '%';
            $sql = "
                SELECT 
                    p.id,
                    p.sku,
                    p.barcode,
                    p.name,
                    p.brand_id,
                    COALESCE(b.name, 'Unassigned') AS brand_name,
                    p.category_id,
                    COALESCE(c.name, 'Uncategorized') AS category_name,
                    p.cost,
                    p.selling_price,
                    p.has_expiry,
                    COALESCE(bi.quantity, 0.00) AS stock
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :b
                WHERE p.branch_id = :b_prod
                  AND p.deleted_at IS NULL 
                  AND p.status = 'active'
                  AND (p.sku LIKE :q1 OR p.barcode LIKE :q2 OR p.name LIKE :q3)
                ORDER BY (p.barcode = :exact_bc) DESC, (p.sku = :exact_sku) DESC, p.name ASC
                LIMIT " . (int)$limit;

            $items = Database::fetchAll($sql, [
                ':b'         => $branchId,
                ':b_prod'    => $branchId,
                ':q1'        => $like,
                ':q2'        => $like,
                ':q3'        => $like,
                ':exact_sku' => $q,
                ':exact_bc'  => $q
            ]);

            // Also check latest lot cost & selling price for each product in this branch
            if (!empty($items)) {
                $pIds = array_column($items, 'id');
                $inSql = implode(',', array_map('intval', $pIds));
                $lots = Database::fetchAll("
                    SELECT product_id, cost, selling_price, expiry_date, batch_number, remaining_quantity
                    FROM product_lots
                    WHERE branch_id = :b AND product_id IN ($inSql) AND status = 'active'
                    ORDER BY id DESC
                ", [':b' => $branchId]);

                $latestLots = [];
                foreach ($lots as $lot) {
                    $pid = (int)$lot['product_id'];
                    if (!isset($latestLots[$pid])) {
                        $latestLots[$pid] = $lot;
                    }
                }

                foreach ($items as &$item) {
                    $pid = (int)$item['id'];
                    if (isset($latestLots[$pid])) {
                        $item['latest_lot_cost'] = (float)$latestLots[$pid]['cost'];
                        $item['latest_lot_selling_price'] = (float)$latestLots[$pid]['selling_price'];
                        $item['latest_expiry_date'] = $latestLots[$pid]['expiry_date'];
                        $item['latest_batch_number'] = $latestLots[$pid]['batch_number'];
                    } else {
                        $item['latest_lot_cost'] = (float)$item['cost'];
                        $item['latest_lot_selling_price'] = (float)$item['selling_price'];
                        $item['latest_expiry_date'] = null;
                        $item['latest_batch_number'] = null;
                    }
                }
                unset($item);
            }

            return $items;
        } catch (Throwable $e) {
            Logger::error("Failed to search products in QuickGRN: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Check if a given cost & selling price matches an existing lot for a product in this branch
     */
    public static function checkPriceLotMatch(int $productId, int $branchId, float $cost, float $sellingPrice, ?string $expiryDate = null, ?string $batchNumber = null): array
    {
        try {
            $expiryDate = !empty($expiryDate) ? trim($expiryDate) : null;
            $batchNumber = !empty($batchNumber) ? trim($batchNumber) : null;

            $sql = "
                SELECT id, lot_number, cost, selling_price, remaining_quantity, status, expiry_date, batch_number
                FROM product_lots
                WHERE branch_id = :b 
                  AND product_id = :pid 
                  AND ABS(cost - :cost) < 0.001 
                  AND ABS(selling_price - :sp) < 0.001 
                  AND status IN ('active', 'depleted')
            ";
            $params = [
                ':b'    => $branchId,
                ':pid'  => $productId,
                ':cost' => $cost,
                ':sp'   => $sellingPrice
            ];

            if ($expiryDate !== null) {
                $sql .= " AND expiry_date = :expiry";
                $params[':expiry'] = $expiryDate;
            } else {
                $sql .= " AND (expiry_date IS NULL OR expiry_date = '')";
            }

            if ($batchNumber !== null) {
                $sql .= " AND batch_number = :batch";
                $params[':batch'] = $batchNumber;
            } else {
                $sql .= " AND (batch_number IS NULL OR batch_number = '')";
            }

            $sql .= " ORDER BY (status = 'active') DESC, id DESC LIMIT 1";

            $match = Database::fetchOne($sql, $params);

            if ($match) {
                return [
                    'matches_lot' => true,
                    'lot_id'      => (int)$match['id'],
                    'lot_number'  => $match['lot_number'],
                    'lot_stock'   => (float)$match['remaining_quantity'],
                    'message'     => "Reuses existing lot #{$match['lot_number']} (Current stock: {$match['remaining_quantity']})"
                ];
            }

            return [
                'matches_lot' => false,
                'lot_id'      => null,
                'lot_number'  => null,
                'message'     => "New price lot will be created on GRN approval"
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to check price lot match in QuickGRN: " . $e->getMessage(), $e);
            return ['matches_lot' => false, 'lot_id' => null, 'message' => 'Error checking lot'];
        }
    }

    /**
     * Process and create a Quick GRN, approving and posting it immediately to inventory and accounting.
     * Reuses exact existing GRN::create and GRN::approve pipelines.
     */
    public static function process(array $payload, int $userId, int $branchId): array
    {
        $supplierId = (int)($payload['supplier_id'] ?? 0);
        $supplierInvoiceNo = trim($payload['supplier_invoice_no'] ?? '');
        $receivedDate = trim($payload['received_date'] ?? date('Y-m-d'));
        $paymentDueDate = !empty($payload['payment_due_date']) ? trim($payload['payment_due_date']) : null;
        $notes = trim($payload['notes'] ?? '');
        $itemsRaw = $payload['items'] ?? [];
        $postImmediately = isset($payload['post_immediately']) ? (bool)$payload['post_immediately'] : true;

        // 1. Validate Supplier
        if ($supplierId <= 0) {
            return ['success' => false, 'message' => 'Please select a valid supplier.'];
        }

        $supplier = Supplier::find($supplierId, $branchId);
        if (!$supplier || $supplier['status'] !== 'active') {
            return ['success' => false, 'message' => 'Selected supplier is inactive or invalid for this branch.'];
        }

        // 2. Auto-generate supplier invoice number if blank
        if (empty($supplierInvoiceNo)) {
            $supplierInvoiceNo = 'QCK-' . date('Ymd') . '-' . strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 4));
        }

        // 3. Validate Items
        if (empty($itemsRaw) || !is_array($itemsRaw)) {
            return ['success' => false, 'message' => 'Please add at least one product with quantity > 0.'];
        }

        $parsedItems = [];
        $totalGrnAmount = 0.00;

        foreach ($itemsRaw as $idx => $it) {
            $productId = (int)($it['product_id'] ?? 0);
            $qty = (float)($it['quantity'] ?? 0);
            $unitCost = (float)($it['unit_cost'] ?? 0);
            $sellingPrice = (float)($it['selling_price'] ?? 0);
            $expiryDate = !empty($it['expiry_date']) ? trim($it['expiry_date']) : null;
            $batchNumber = !empty($it['batch_number']) ? trim($it['batch_number']) : null;

            if ($productId <= 0) {
                continue;
            }

            if ($qty <= 0) {
                return ['success' => false, 'message' => "Quantity must be greater than 0 for item #" . ($idx + 1) . "."];
            }

            if ($unitCost < 0 || $sellingPrice < 0) {
                return ['success' => false, 'message' => "Cost and selling price cannot be negative for item #" . ($idx + 1) . "."];
            }

            $prod = Database::fetchOne("SELECT id, name, status, has_expiry FROM products WHERE id = :id AND branch_id = :b AND deleted_at IS NULL", [':id' => $productId, ':b' => $branchId]);
            if (!$prod || $prod['status'] !== 'active') {
                $pName = $prod['name'] ?? "#$productId";
                return ['success' => false, 'message' => "Product '{$pName}' is inactive or deleted."];
            }

            if (!empty($prod['has_expiry']) && empty($expiryDate)) {
                return ['success' => false, 'message' => "Expiry Date is required for expiry-controlled product '{$prod['name']}'."];
            }

            $lineTotal = round($qty * $unitCost, 2);
            $totalGrnAmount += $lineTotal;

            $parsedItems[] = [
                'product_id'    => $productId,
                'quantity'      => $qty,
                'unit_cost'     => $unitCost,
                'selling_price' => $sellingPrice,
                'line_total'    => $lineTotal,
                'expiry_date'   => $expiryDate,
                'batch_number'  => $batchNumber
            ];
        }

        if (empty($parsedItems)) {
            return ['success' => false, 'message' => 'No valid products were provided. Please enter at least one product with quantity > 0.'];
        }

        // 4. Construct GRN Header
        $header = [
            'po_id'                   => null,
            'supplier_id'             => $supplierId,
            'branch_id'               => $branchId,
            'supplier_invoice_no'     => $supplierInvoiceNo,
            'supplier_invoice_date'   => $receivedDate,
            'payment_due_date'        => $paymentDueDate,
            'received_date'           => $receivedDate,
            'supplier_invoice_amount' => $totalGrnAmount,
            'difference_reason'       => 'None',
            'notes'                   => !empty($notes) ? "Quick GRN: " . $notes : "Quick GRN created from Branch Inventory",
            'user_id'                 => $userId
        ];

        // 5. Create GRN using core GRN::create (atomic transaction)
        $createRes = GRN::create($header, $parsedItems, true);
        if (!$createRes['success']) {
            return $createRes;
        }

        $grnId = (int)$createRes['grn_id'];
        $grnNumber = $createRes['grn_number'];

        // Ensure supplier is linked to products in product_suppliers table
        try {
            $db = Database::getInstance()->getConnection();
            $stmtPS = $db->prepare("INSERT IGNORE INTO product_suppliers (product_id, supplier_id, is_primary) VALUES (:pid, :sid, 0)");
            foreach ($parsedItems as $pi) {
                $stmtPS->execute([':pid' => $pi['product_id'], ':sid' => $supplierId]);
            }
        } catch (Throwable $ignore) {}

        // 6. Post Immediately if requested (Default = true)
        if ($postImmediately) {
            $approveRes = GRN::approve($grnId, $userId);
            if (!$approveRes['success']) {
                return [
                    'success'    => true,
                    'grn_id'     => $grnId,
                    'grn_number' => $grnNumber,
                    'status'     => 'Draft',
                    'warning'    => "GRN $grnNumber created as Draft, but posting failed: " . $approveRes['message']
                ];
            }

            Audit::log('QUICK_GRN_POSTED', 'inventory', (string)$grnId, null, [
                'grn_number'          => $grnNumber,
                'supplier_name'       => $supplier['name'],
                'supplier_invoice_no' => $supplierInvoiceNo,
                'total_amount'        => $totalGrnAmount,
                'items_count'         => count($parsedItems)
            ]);

            return [
                'success'      => true,
                'grn_id'       => $grnId,
                'grn_number'   => $grnNumber,
                'status'       => 'Approved',
                'total_amount' => $totalGrnAmount,
                'items_count'  => count($parsedItems),
                'message'      => "Quick GRN $grnNumber successfully created and posted to inventory!"
            ];
        }

        return [
            'success'      => true,
            'grn_id'       => $grnId,
            'grn_number'   => $grnNumber,
            'status'       => 'Draft',
            'total_amount' => $totalGrnAmount,
            'items_count'  => count($parsedItems),
            'message'      => "Quick GRN $grnNumber saved successfully as Draft."
        ];
    }
}

