<?php
/**
 * Curtiss POS - Product Master & Catalog Core Engine (Enhanced Section 1)
 * Field Sequence: 1. Barcode, 2. Brand, 3. Category, 4. Name, 5. Supplier, 6. Cost, 7. Selling Price, 8. Opening Stock
 * SKU: Unique, stable string/text identifier preserving leading zeros (e.g. '001', '00001', 'ABC001').
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Brand.php';
require_once __DIR__ . '/Category.php';
require_once __DIR__ . '/Supplier.php';
require_once __DIR__ . '/Inventory.php';

class Product
{
    /**
     * Normalize SKU string without losing leading zeros
     */
    public static function normalizeSku(?string $sku): string
    {
        return trim((string)$sku);
    }

    /**
     * Find product by exact normalized SKU within branch
     */
    public static function findBySku(string $sku, ?int $branchId = null): ?array
    {
        $cleanSku = self::normalizeSku($sku);
        if ($cleanSku === '') {
            return null;
        }

        $activeBranchId = $branchId !== null ? $branchId : (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

        try {
            $where = "p.sku = :sku AND p.deleted_at IS NULL";
            $params = [':sku' => $cleanSku];
            if ($activeBranchId > 0) {
                $where .= " AND p.branch_id = :branch_id";
                $params[':branch_id'] = $activeBranchId;
            }

            return Database::fetchOne("
                SELECT p.*, b.name AS brand_name, c.name AS category_name, s.name AS supplier_name
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN suppliers s ON p.supplier_id = s.id
                WHERE $where
                LIMIT 1
            ", $params);
        } catch (Throwable $e) {
            Logger::error("Failed to find product by SKU '$sku': " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * Find product by exact Barcode within branch
     */
    public static function findByBarcode(string $barcode, ?int $branchId = null): ?array
    {
        $cleanBarcode = trim($barcode);
        if ($cleanBarcode === '') {
            return null;
        }

        $activeBranchId = $branchId !== null ? $branchId : (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

        try {
            $where = "(p.barcode = :barcode OR p.sku = :sku) AND p.deleted_at IS NULL";
            $params = [':barcode' => $cleanBarcode, ':sku' => $cleanBarcode];
            if ($activeBranchId > 0) {
                $where .= " AND p.branch_id = :branch_id";
                $params[':branch_id'] = $activeBranchId;
            }

            return Database::fetchOne("
                SELECT p.*, b.name AS brand_name, c.name AS category_name, s.name AS supplier_name
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN suppliers s ON p.supplier_id = s.id
                WHERE $where
                ORDER BY (p.barcode = :match_exact) DESC, p.id ASC
                LIMIT 1
            ", array_merge($params, [':match_exact' => $cleanBarcode]));
        } catch (Throwable $e) {
            Logger::error("Failed to find product by barcode '$barcode': " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * Fetch products list with filtering, search, sorting, and pagination
     */
    public static function getList(array $filters = [], int $page = 1, int $limit = 15): array
    {
        try {
            $activeBranchId = (int)($filters['branch_id'] ?? ($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1));
            $where = [
                "p.deleted_at IS NULL",
                "p.branch_id = :branch_id_prod",
                "(p.sku IS NULL OR (p.sku != 'SYS-GIFTCARD' AND p.barcode != 'SYS-GIFTCARD'))"
            ];
            $params = [
                ':branch_id_prod' => $activeBranchId,
                ':branch_id_bi'   => $activeBranchId
            ];

            if (!empty($filters['search'])) {
                $rawSearch = trim($filters['search']);
                $searchTerm = '%' . $rawSearch . '%';
                $stripped = preg_replace('/^(rs\.?|lkr)\s*/i', '', $rawSearch);
                $stripped = str_replace([',', ' '], '', $stripped);
                $cleanSearch = '%' . $stripped . '%';
                $where[] = "(
                    p.sku LIKE :s1 OR p.barcode LIKE :s2 OR p.name LIKE :s3 OR
                    b.name LIKE :s4 OR c.name LIKE :s5 OR s.name LIKE :s6 OR
                    p.status LIKE :s7 OR
                    CAST(p.cost AS CHAR) LIKE :s8 OR FORMAT(p.cost, 2) LIKE :s9 OR REPLACE(FORMAT(p.cost, 2), ',', '') LIKE :s10 OR CONCAT('LKR ', FORMAT(p.cost, 2)) LIKE :s11 OR CONCAT('Rs. ', FORMAT(p.cost, 2)) LIKE :s12 OR
                    CAST(p.selling_price AS CHAR) LIKE :s13 OR FORMAT(p.selling_price, 2) LIKE :s14 OR REPLACE(FORMAT(p.selling_price, 2), ',', '') LIKE :s15 OR CONCAT('LKR ', FORMAT(p.selling_price, 2)) LIKE :s16 OR CONCAT('Rs. ', FORMAT(p.selling_price, 2)) LIKE :s17 OR
                    CAST(COALESCE(bi.quantity, 0.00) AS CHAR) LIKE :s18 OR FORMAT(COALESCE(bi.quantity, 0.00), 2) LIKE :s19
                )";
                for ($i = 1; $i <= 7; $i++) {
                    $params[":s{$i}"] = $searchTerm;
                }
                $params[':s8']  = $searchTerm;
                $params[':s9']  = $searchTerm;
                $params[':s10'] = $cleanSearch;
                $params[':s11'] = $searchTerm;
                $params[':s12'] = $searchTerm;
                $params[':s13'] = $searchTerm;
                $params[':s14'] = $searchTerm;
                $params[':s15'] = $cleanSearch;
                $params[':s16'] = $searchTerm;
                $params[':s17'] = $searchTerm;
                $params[':s18'] = $searchTerm;
                $params[':s19'] = $cleanSearch;
            }

            if (!empty($filters['sku'])) {
                $where[] = "p.sku = :exact_sku";
                $params[':exact_sku'] = self::normalizeSku($filters['sku']);
            }

            if (!empty($filters['barcode'])) {
                $where[] = "p.barcode = :exact_barcode";
                $params[':exact_barcode'] = trim($filters['barcode']);
            }

            if (!empty($filters['brand_id']) && $filters['brand_id'] !== 'all') {
                $where[] = "p.brand_id = :brand_id";
                $params[':brand_id'] = (int)$filters['brand_id'];
            }

            if (!empty($filters['category_id']) && $filters['category_id'] !== 'all') {
                $where[] = "p.category_id = :category_id";
                $params[':category_id'] = (int)$filters['category_id'];
            }

            if (!empty($filters['supplier_id']) && $filters['supplier_id'] !== 'all') {
                $where[] = "p.supplier_id = :supplier_id";
                $params[':supplier_id'] = (int)$filters['supplier_id'];
            }

            if (!empty($filters['status']) && $filters['status'] !== 'all') {
                $where[] = "p.status = :status";
                $params[':status'] = $filters['status'];
            }

            $whereSql = implode(" AND ", $where);

            // Count total
            $countRow = Database::fetchOne("
                SELECT COUNT(*) AS total 
                FROM products p 
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN suppliers s ON p.supplier_id = s.id
                LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :branch_id_bi
                WHERE $whereSql
            ", $params);
            $totalItems = (int)($countRow['total'] ?? 0);

            $limit = max(1, min(10000, $limit)); // Cap limit at 10000 for responsive UI and bulk fetching
            $offset = ($page - 1) * $limit;

            // Sort column validation
            $allowedSorts = [
                'id' => 'p.id',
                'sku' => 'p.sku',
                'barcode' => 'p.barcode',
                'name' => 'p.name',
                'cost' => 'p.cost',
                'selling_price' => 'p.selling_price',
                'status' => 'p.status'
            ];
            $sortCol = $allowedSorts[$filters['sort_by'] ?? 'id'] ?? 'p.id';
            $sortDir = (strtoupper($filters['sort_dir'] ?? 'DESC') === 'ASC') ? 'ASC' : 'DESC';

            $sql = "
                SELECT 
                    p.id,
                    COALESCE(p.sku, p.barcode) AS sku,
                    p.barcode,
                    p.brand_id,
                    COALESCE(b.name, 'Unassigned') AS brand_name,
                    p.category_id,
                    COALESCE(c.name, 'Uncategorized') AS category_name,
                    p.name,
                    p.supplier_id,
                    COALESCE(s.name, 'No Supplier') AS supplier_name,
                    p.cost,
                    p.selling_price,
                    COALESCE(bi.quantity, 0.00) AS opening_stock,
                    COALESCE(bi.low_stock_threshold, p.low_stock_threshold) AS low_stock_threshold,
                    p.has_expiry,
                    p.status,
                    p.created_at,
                    p.updated_at
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN suppliers s ON p.supplier_id = s.id
                LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :branch_id_bi
                WHERE $whereSql
                ORDER BY $sortCol $sortDir
                LIMIT $limit OFFSET $offset
            ";

            $items = Database::fetchAll($sql, $params);

            return [
                'items'       => $items,
                'totalItems'  => $totalItems,
                'page'        => $page,
                'limit'       => $limit,
                'totalPages' => max(1, ceil($totalItems / $limit))
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch products list: " . $e->getMessage(), $e);
            return ['items' => [], 'totalItems' => 0, 'page' => 1, 'limit' => $limit, 'totalPages' => 1];
        }
    }

    public static function find(int $id, ?int $branchId = null): ?array
    {
        try {
            $params = [':id' => $id];
            $where = "p.id = :id AND p.deleted_at IS NULL";

            // If $branchId is explicitly 0, allow cross-branch system lookup (e.g. for inter-branch transfer cloning)
            if ($branchId !== 0) {
                $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
                $where .= " AND p.branch_id = :branch_id_prod";
                $params[':branch_id_prod'] = $activeBranchId;
                $biBranchId = $activeBranchId;
            } else {
                $biBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
                $activeBranchId = $biBranchId;
            }

            $params[':branch_id_bi'] = $biBranchId;

            $product = Database::fetchOne("
                SELECT p.*, COALESCE(p.sku, p.barcode) AS sku,
                       b.name AS brand_name, c.name AS category_name, s.name AS supplier_name,
                       COALESCE(bi.quantity, 0.00) AS branch_stock
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN suppliers s ON p.supplier_id = s.id
                LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :branch_id_bi
                WHERE $where
            ", $params);

            if ($product) {
                $product['supplier_ids'] = self::getSupplierIds($id);
                $product['suppliers'] = self::getProductSuppliers($id);

                // Fetch lot expiry date and batch number if available
                $lotInfo = Database::fetchOne("
                    SELECT expiry_date, batch_number 
                    FROM product_lots 
                    WHERE product_id = :id AND branch_id = :branch_id
                    ORDER BY (expiry_date IS NOT NULL AND expiry_date != '') DESC, id DESC 
                    LIMIT 1
                ", [':id' => $id, ':branch_id' => $activeBranchId]);

                if ($lotInfo) {
                    $product['expiry_date'] = $lotInfo['expiry_date'] ?? null;
                    $product['batch_number'] = $lotInfo['batch_number'] ?? null;
                }
            }
            return $product;
        } catch (Throwable $e) {
            Logger::error("Failed to find product #$id: " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * Get all linked supplier IDs for a product
     */
    public static function getSupplierIds(int $productId): array
    {
        try {
            $rows = Database::fetchAll("
                SELECT supplier_id 
                FROM product_suppliers 
                WHERE product_id = :product_id 
                ORDER BY is_primary DESC, id ASC
            ", [':product_id' => $productId]);

            $ids = array_map(fn($r) => (int)$r['supplier_id'], $rows);
            if (empty($ids)) {
                $p = Database::fetchOne("SELECT supplier_id FROM products WHERE id = :id", [':id' => $productId]);
                if (!empty($p['supplier_id'])) {
                    $ids[] = (int)$p['supplier_id'];
                }
            }
            return array_values(array_unique($ids));
        } catch (Throwable $e) {
            Logger::error("Failed to getSupplierIds for product #$productId: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Get all linked supplier objects for a product
     */
    public static function getProductSuppliers(int $productId): array
    {
        try {
            return Database::fetchAll("
                SELECT s.id, s.name, s.phone, ps.is_primary
                FROM product_suppliers ps
                INNER JOIN suppliers s ON ps.supplier_id = s.id
                WHERE ps.product_id = :product_id AND s.deleted_at IS NULL
                ORDER BY ps.is_primary DESC, s.name ASC
            ", [':product_id' => $productId]);
        } catch (Throwable $e) {
            Logger::error("Failed to getProductSuppliers for product #$productId: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Sync multiple suppliers to product_suppliers table
     */
    public static function syncSuppliers(int $productId, array $supplierIds, ?int $primarySupplierId = null): void
    {
        try {
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', $supplierIds))));
            if (empty($cleanIds) && $primarySupplierId) {
                $cleanIds = [$primarySupplierId];
            }
            if (empty($cleanIds)) {
                return;
            }

            if (!$primarySupplierId || !in_array($primarySupplierId, $cleanIds, true)) {
                $primarySupplierId = $cleanIds[0];
            }

            Database::execute("DELETE FROM product_suppliers WHERE product_id = :product_id", [
                ':product_id' => $productId
            ]);

            foreach ($cleanIds as $sid) {
                Database::execute("
                    INSERT INTO product_suppliers (product_id, supplier_id, is_primary)
                    VALUES (:product_id, :supplier_id, :is_primary)
                    ON DUPLICATE KEY UPDATE is_primary = VALUES(is_primary)
                ", [
                    ':product_id'  => $productId,
                    ':supplier_id' => $sid,
                    ':is_primary'  => ($sid === $primarySupplierId) ? 1 : 0
                ]);
            }

            // Keep products.supplier_id in sync with primary supplier
            Database::execute("UPDATE products SET supplier_id = :supplier_id WHERE id = :id", [
                ':supplier_id' => $primarySupplierId,
                ':id'          => $productId
            ]);
        } catch (Throwable $e) {
            Logger::error("Failed to syncSuppliers for product #$productId: " . $e->getMessage(), $e);
        }
    }

    /**
     * Validate product input fields within branch context
     */
    public static function validate(array $data, ?int $ignoreId = null, ?int $branchId = null): array
    {
        $errors = [];

        $activeBranchId = $branchId ?: (int)($data['branch_id'] ?? ($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1));

        $barcode = trim($data['barcode'] ?? '');
        $sku = self::normalizeSku($data['sku'] ?? ($data['barcode'] ?? ''));
        $brandId = (int)($data['brand_id'] ?? 0);
        $categoryId = (int)($data['category_id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $supplierId = (int)($data['supplier_id'] ?? 0);
        $supplierIds = !empty($data['supplier_ids']) ? array_filter(array_map('intval', (array)$data['supplier_ids'])) : [];
        if ($supplierId <= 0 && !empty($supplierIds)) {
            $supplierId = reset($supplierIds);
        }
        $cost = (float)($data['cost'] ?? 0);
        $sellingPrice = (float)($data['selling_price'] ?? 0);
        $openingStock = (float)($data['opening_stock'] ?? 0);

        if (empty($barcode)) {
            $errors[] = 'Barcode is required.';
        } else {
            $sql = "SELECT id FROM products WHERE barcode = :barcode AND branch_id = :branch_id AND deleted_at IS NULL";
            $params = [':barcode' => $barcode, ':branch_id' => $activeBranchId];
            if ($ignoreId) {
                $sql .= " AND id != :ignore_id";
                $params[':ignore_id'] = $ignoreId;
            }
            $existing = Database::fetchOne($sql, $params);
            if ($existing) {
                $errors[] = "Barcode '$barcode' is already assigned to another product in this branch.";
            }
        }

        if (!empty($sku) && $sku !== $barcode) {
            $sqlSku = "SELECT id FROM products WHERE sku = :sku AND branch_id = :branch_id AND deleted_at IS NULL";
            $paramsSku = [':sku' => $sku, ':branch_id' => $activeBranchId];
            if ($ignoreId) {
                $sqlSku .= " AND id != :ignore_id";
                $paramsSku[':ignore_id'] = $ignoreId;
            }
            $existingSku = Database::fetchOne($sqlSku, $paramsSku);
            if ($existingSku) {
                $errors[] = "SKU '$sku' is already assigned to another product in this branch.";
            }
        }

        if ($brandId <= 0 || !Brand::find($brandId, $activeBranchId)) {
            $errors[] = 'Please select a valid Brand for this branch.';
        }

        if ($categoryId <= 0 || !Category::find($categoryId, $activeBranchId)) {
            $errors[] = 'Please select a valid Category for this branch.';
        }

        if (empty($name)) {
            $errors[] = 'Product Name is required.';
        }

        if ($supplierId <= 0 || !Supplier::find($supplierId, $activeBranchId)) {
            $errors[] = 'Please select a valid Supplier for this branch.';
        }

        if ($cost < 0) {
            $errors[] = 'Cost cannot be negative.';
        }

        if ($sellingPrice < 0) {
            $errors[] = 'Selling Price cannot be negative.';
        }

        if ($openingStock < 0) {
            $errors[] = 'Opening Stock cannot be negative.';
        }

        $hasExpiry = !empty($data['has_expiry']) ? 1 : 0;
        if ($hasExpiry) {
            if (!empty($data['opening_batches']) && is_array($data['opening_batches'])) {
                foreach ($data['opening_batches'] as $idx => $b) {
                    $bQty = (float)($b['quantity'] ?? 0);
                    $bCost = (float)($b['cost'] ?? 0);
                    $bPrice = (float)($b['selling_price'] ?? 0);
                    $bExp = trim($b['expiry_date'] ?? '');
                    if ($bQty < 0) {
                        $errors[] = "Batch #" . ($idx + 1) . " quantity cannot be negative.";
                    }
                    if ($bCost < 0 || $bPrice < 0) {
                        $errors[] = "Batch #" . ($idx + 1) . " cost and price cannot be negative.";
                    }
                    if ($bQty > 0 && empty($bExp)) {
                        $errors[] = "Batch #" . ($idx + 1) . " requires an Expiry Date.";
                    }
                }
            } elseif ($openingStock > 0 && empty($data['expiry_date'])) {
                if ($ignoreId) {
                    $hasRemainingStock = (float)Database::fetchValue("
                        SELECT COALESCE(SUM(remaining_quantity), 0) 
                        FROM product_lots 
                        WHERE product_id = :id AND status = 'active'
                    ", [':id' => $ignoreId]);
                    if ($hasRemainingStock > 0) {
                        $errors[] = 'Expiry Date is required for opening stock when expiry tracking is enabled.';
                    }
                } else {
                    $errors[] = 'Expiry Date is required for opening stock when expiry tracking is enabled.';
                }
            }
        }

        return $errors;
    }

    public static function create(array $data): array
    {
        $branchId = (int)($data['branch_id'] ?? ($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1));
        $data['branch_id'] = $branchId;
        $errors = self::validate($data, null, $branchId);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors, 'message' => implode(' ', $errors)];
        }

        $db = Database::getInstance()->getConnection();
        $isNested = $db->inTransaction();

        try {
            if (!$isNested) {
                $db->beginTransaction();
            }

            $barcode = trim($data['barcode']);
            $sku = self::normalizeSku($data['sku'] ?? $barcode);
            if (empty($sku)) {
                $sku = $barcode;
            }
            $brandId = (int)$data['brand_id'];
            $categoryId = (int)$data['category_id'];
            $description = trim($data['description'] ?? '');
            $name = trim($data['name']);
            $supplierId = (int)$data['supplier_id'];
            $cost = (float)$data['cost'];
            $sellingPrice = (float)$data['selling_price'];
            $openingStock = (float)($data['opening_stock'] ?? 0);
            $lowStockThreshold = isset($data['low_stock_threshold']) ? (float)$data['low_stock_threshold'] : 10.00;
            $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
            $hasExpiry = !empty($data['has_expiry']) ? 1 : 0;
            $openingBatches = (!empty($data['opening_batches']) && is_array($data['opening_batches'])) ? $data['opening_batches'] : null;

            if ($hasExpiry && $openingBatches) {
                $openingStock = array_sum(array_map(fn($b) => max(0, (float)($b['quantity'] ?? 0)), $openingBatches));
            }

            $sql = "
                INSERT INTO products (branch_id, sku, barcode, brand_id, category_id, description, name, supplier_id, cost, selling_price, opening_stock, low_stock_threshold, status, has_expiry)
                VALUES (:branch_id, :sku, :barcode, :brand_id, :category_id, :description, :name, :supplier_id, :cost, :selling_price, :opening_stock, :low_stock_threshold, :status, :has_expiry)
            ";

            Database::execute($sql, [
                ':branch_id'           => $branchId,
                ':sku'                 => $sku,
                ':barcode'             => $barcode,
                ':brand_id'            => $brandId,
                ':category_id'         => $categoryId,
                ':description'         => $description,
                ':name'                => $name,
                ':supplier_id'         => $supplierId,
                ':cost'                => $cost,
                ':selling_price'       => $sellingPrice,
                ':opening_stock'       => $openingStock,
                ':low_stock_threshold' => $lowStockThreshold,
                ':status'              => $status,
                ':has_expiry'          => $hasExpiry
            ]);

            $newId = (int)$db->lastInsertId();

            // Sync suppliers to product_suppliers table
            $supplierIds = !empty($data['supplier_ids']) ? array_filter(array_map('intval', (array)$data['supplier_ids'])) : [];
            if ($supplierId > 0 && !in_array($supplierId, $supplierIds, true)) {
                array_unshift($supplierIds, $supplierId);
            }
            if (empty($supplierIds) && $supplierId > 0) {
                $supplierIds = [$supplierId];
            }
            self::syncSuppliers($newId, $supplierIds, $supplierId);

            $userId = (int)($data['user_id'] ?? ($_SESSION['user_id'] ?? 1));

            // Stock Receiving Pipeline for Opening Stock
            // If opening stock > 0, process through the existing standard GRN receipt & approval pipeline.
            // This ensures:
            // 1. A proper stock receipt (GRN) record is stored with supplier invoice reference.
            // 2. The selected supplier is associated with the purchase and payable liability.
            // 3. Accounts Payable (COA 2020) and Inventory Asset (COA 1200) double-entry journals are posted.
            // 4. Supplier outstanding balance, transaction history, and payment summaries update seamlessly.
            // 5. Stock lots, valuation, and inventory history (stock_ledger) update via existing core logic.
            if ($openingStock > 0) {
                require_once __DIR__ . '/GRN.php';

                $grnItems = [];
                $totalOpeningVal = 0.00;

                if ($hasExpiry && !empty($openingBatches)) {
                    foreach ($openingBatches as $b) {
                        $bQty = (float)($b['quantity'] ?? 0);
                        if ($bQty <= 0) continue;
                        $bCost = isset($b['cost']) ? (float)$b['cost'] : $cost;
                        $bPrice = isset($b['selling_price']) ? (float)$b['selling_price'] : $sellingPrice;
                        $bExp = !empty($b['expiry_date']) ? trim($b['expiry_date']) : null;
                        $bBatch = !empty($b['batch_number']) ? trim($b['batch_number']) : null;
                        $lineTotal = round($bQty * $bCost, 2);
                        $totalOpeningVal += $lineTotal;

                        $grnItems[] = [
                            'product_id'    => $newId,
                            'quantity'      => $bQty,
                            'unit_cost'     => $bCost,
                            'selling_price' => $bPrice,
                            'line_total'    => $lineTotal,
                            'expiry_date'   => $bExp,
                            'batch_number'  => $bBatch
                        ];
                    }
                } else {
                    $expDate = (!empty($data['expiry_date'])) ? trim($data['expiry_date']) : null;
                    $batchNo = (!empty($data['batch_number'])) ? trim($data['batch_number']) : null;
                    $lineTotal = round($openingStock * $cost, 2);
                    $totalOpeningVal = $lineTotal;

                    $grnItems[] = [
                        'product_id'    => $newId,
                        'quantity'      => $openingStock,
                        'unit_cost'     => $cost,
                        'selling_price' => $sellingPrice,
                        'line_total'    => $lineTotal,
                        'expiry_date'   => $expDate,
                        'batch_number'  => $batchNo
                    ];
                }

                $supplierInvoiceNo = !empty($data['supplier_invoice_no'])
                    ? trim($data['supplier_invoice_no'])
                    : 'OPN-' . date('Ymd') . '-' . sprintf('%04d', $newId);
                $receivedDate = !empty($data['received_date']) ? trim($data['received_date']) : date('Y-m-d');

                $grnHeader = [
                    'po_id'                   => null,
                    'supplier_id'             => $supplierId,
                    'branch_id'               => $branchId,
                    'supplier_invoice_no'     => $supplierInvoiceNo,
                    'supplier_invoice_date'   => $receivedDate,
                    'payment_due_date'        => null,
                    'received_date'           => $receivedDate,
                    'supplier_invoice_amount' => $totalOpeningVal,
                    'difference_reason'       => 'None',
                    'notes'                   => "Opening Stock Receipt for {$name} ({$sku})",
                    'user_id'                 => $userId
                ];

                $createRes = GRN::create($grnHeader, $grnItems, true);
                if (!$createRes['success']) {
                    throw new Exception("Stock receipt creation failed: " . ($createRes['message'] ?? 'Unknown error'));
                }

                $grnId = (int)$createRes['grn_id'];
                $approveRes = GRN::approve($grnId, $userId);
                if (!$approveRes['success']) {
                    throw new Exception("Stock receipt posting failed: " . ($approveRes['message'] ?? 'Unknown error'));
                }
            } else {
                // If opening stock is 0, initialize an initial zero-quantity depleted lot record without creating any GRN or payable
                Inventory::addStockLot(
                    $branchId,
                    $newId,
                    $cost,
                    $sellingPrice,
                    0.00,
                    null,
                    'INIT-STOCK-BR' . $branchId,
                    'Initial zero-stock product lot',
                    $userId,
                    'opening_stock',
                    null,
                    null,
                    'opening_stock',
                    $newId
                );
            }

            if (!$isNested) {
                $db->commit();
            }

            Audit::log('PRODUCT_CREATED', 'products', (string)$newId, null, [
                'sku' => $sku, 'barcode' => $barcode, 'name' => $name, 'cost' => $cost, 'selling_price' => $sellingPrice, 'opening_stock' => $openingStock, 'has_expiry' => $hasExpiry, 'branch_id' => $branchId
            ]);

            return ['success' => true, 'id' => $newId, 'sku' => $sku, 'message' => 'Product created successfully.'];
        } catch (Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to create product: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error while creating product: ' . $e->getMessage()];
        }
    }

    public static function update(int $id, array $data, ?int $branchId = null): array
    {
        $activeBranchId = $branchId ?: (int)($data['branch_id'] ?? ($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1));
        $product = self::find($id, $activeBranchId);
        if (!$product) {
            return ['success' => false, 'message' => 'Product not found in active branch.'];
        }

        $data['branch_id'] = $activeBranchId;
        $errors = self::validate($data, $id, $activeBranchId);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors, 'message' => implode(' ', $errors)];
        }

        try {
            $barcode = trim($data['barcode']);
            $sku = self::normalizeSku($data['sku'] ?? ($product['sku'] ?: $barcode));
            $brandId = (int)$data['brand_id'];
            $categoryId = (int)$data['category_id'];
            $description = trim($data['description'] ?? ($product['description'] ?? ''));
            $name = trim($data['name']);
            $supplierId = (int)$data['supplier_id'];
            $cost = (float)$data['cost'];
            $sellingPrice = (float)$data['selling_price'];
            $openingStock = (float)($data['opening_stock'] ?? $product['opening_stock']);
            $lowStockThreshold = isset($data['low_stock_threshold']) ? (float)$data['low_stock_threshold'] : (float)$product['low_stock_threshold'];
            $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
            $hasExpiry = isset($data['has_expiry']) ? (!empty($data['has_expiry']) ? 1 : 0) : (int)($product['has_expiry'] ?? 0);
            $expiryDate = !empty($data['expiry_date']) ? trim($data['expiry_date']) : null;
            $batchNumber = !empty($data['batch_number']) ? trim($data['batch_number']) : null;

            $sql = "
                UPDATE products
                SET sku = :sku, barcode = :barcode, brand_id = :brand_id, category_id = :category_id,
                    description = :description, name = :name,
                    supplier_id = :supplier_id, cost = :cost, selling_price = :selling_price, opening_stock = :opening_stock,
                    low_stock_threshold = :low_stock_threshold, status = :status, has_expiry = :has_expiry, updated_at = NOW()
                WHERE id = :id AND branch_id = :branch_id
            ";

            Database::execute($sql, [
                ':sku'                 => $sku,
                ':barcode'             => $barcode,
                ':brand_id'            => $brandId,
                ':category_id'         => $categoryId,
                ':description'         => $description,
                ':name'                => $name,
                ':supplier_id'         => $supplierId,
                ':cost'                => $cost,
                ':selling_price'       => $sellingPrice,
                ':opening_stock'       => $openingStock,
                ':low_stock_threshold' => $lowStockThreshold,
                ':status'              => $status,
                ':has_expiry'          => $hasExpiry,
                ':id'                  => $id,
                ':branch_id'           => $activeBranchId
            ]);

            // If expiry tracking is turned on and an expiry date is provided, update stock lots that lack expiry or opening stock lot
            if ($hasExpiry && !empty($expiryDate)) {
                Database::execute("
                    UPDATE product_lots 
                    SET expiry_date = :expiry_date,
                        batch_number = COALESCE(:batch_number, batch_number),
                        updated_at = NOW()
                    WHERE product_id = :product_id 
                      AND branch_id = :branch_id
                      AND (expiry_date IS NULL OR expiry_date = '' OR source_type = 'opening_stock')
                ", [
                    ':expiry_date'  => $expiryDate,
                    ':batch_number' => $batchNumber,
                    ':product_id'   => $id,
                    ':branch_id'    => $activeBranchId
                ]);
            }

            // Sync suppliers to product_suppliers table
            $supplierIds = !empty($data['supplier_ids']) ? array_filter(array_map('intval', (array)$data['supplier_ids'])) : [];
            if ($supplierId > 0 && !in_array($supplierId, $supplierIds, true)) {
                array_unshift($supplierIds, $supplierId);
            }
            if (!empty($supplierIds)) {
                self::syncSuppliers($id, $supplierIds, $supplierId);
            }

            Audit::log('PRODUCT_UPDATED', 'products', (string)$id, $product, [
                'branch_id' => $activeBranchId, 'sku' => $sku, 'barcode' => $barcode, 'name' => $name, 'cost' => $cost, 'selling_price' => $sellingPrice, 'has_expiry' => $hasExpiry, 'expiry_date' => $expiryDate, 'batch_number' => $batchNumber
            ]);

            return ['success' => true, 'message' => 'Product updated successfully.'];
        } catch (Throwable $e) {
            Logger::error("Failed to update product #$id: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while updating product: ' . $e->getMessage()];
        }
    }

    public static function toggleStatus(int $id, ?int $branchId = null): array
    {
        $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
        $product = self::find($id, $activeBranchId);
        if (!$product) {
            return ['success' => false, 'message' => 'Product not found in active branch.'];
        }

        $newStatus = ($product['status'] === 'active') ? 'inactive' : 'active';
        try {
            Database::execute("UPDATE products SET status = :status WHERE id = :id AND branch_id = :branch_id", [
                ':status'    => $newStatus,
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            Audit::log('PRODUCT_STATUS_TOGGLED', 'products', (string)$id, ['status' => $product['status']], ['status' => $newStatus]);
            return ['success' => true, 'message' => "Product status updated to $newStatus."];
        } catch (Throwable $e) {
            Logger::error("Failed to toggle product status #$id: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error.'];
        }
    }

    /**
     * Check if product can be hard deleted (only permitted if no historical transactions exist)
     */
    public static function canDelete(int $id): array
    {
        try {
            $db = Database::getInstance()->getConnection();

            // Check sales
            $stmt1 = $db->prepare("SELECT COUNT(*) FROM sale_items WHERE product_id = :id");
            $stmt1->execute([':id' => $id]);
            if ((int)$stmt1->fetchColumn() > 0) {
                return ['can_delete' => false, 'reason' => 'Product has historical sales transactions. Deactivate product instead.'];
            }

            // Check GRNs
            $stmt2 = $db->prepare("SELECT COUNT(*) FROM grn_items WHERE product_id = :id");
            $stmt2->execute([':id' => $id]);
            if ((int)$stmt2->fetchColumn() > 0) {
                return ['can_delete' => false, 'reason' => 'Product has historical Goods Received Notes (GRN). Deactivate product instead.'];
            }

            // Check Stock Ledger
            $stmt3 = $db->prepare("SELECT COUNT(*) FROM stock_ledger WHERE product_id = :id");
            $stmt3->execute([':id' => $id]);
            if ((int)$stmt3->fetchColumn() > 0) {
                return ['can_delete' => false, 'reason' => 'Product has stock movement ledger history. Deactivate product instead.'];
            }

            // Check Active Stock Lots
            $stmt4 = $db->prepare("SELECT COUNT(*) FROM product_lots WHERE product_id = :id AND remaining_quantity > 0");
            $stmt4->execute([':id' => $id]);
            if ((int)$stmt4->fetchColumn() > 0) {
                return ['can_delete' => false, 'reason' => 'Product currently has active remaining stock in inventory. Deactivate product instead.'];
            }

            return ['can_delete' => true, 'reason' => 'Product is unused and safe to delete.'];
        } catch (Throwable $e) {
            Logger::error("Failed deletion safety check for product #$id: " . $e->getMessage(), $e);
            return ['can_delete' => false, 'reason' => 'Database check error.'];
        }
    }

    /**
     * Fetch soft-deleted products in Trash Bin for active branch
     */
    public static function deleted(?int $branchId = null): array
    {
        try {
            $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
            return Database::fetchAll("
                SELECT p.*, COALESCE(p.sku, p.barcode) AS sku,
                       COALESCE(b.name, 'Unassigned') AS brand_name,
                       COALESCE(c.name, 'Uncategorized') AS category_name,
                       COALESCE(s.name, 'No Supplier') AS supplier_name,
                       COALESCE(bi.quantity, 0.00) AS opening_stock
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN suppliers s ON p.supplier_id = s.id
                LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :branch_id_bi
                WHERE p.branch_id = :branch_id_prod AND p.deleted_at IS NOT NULL AND (p.sku IS NULL OR (p.sku != 'SYS-GIFTCARD' AND p.barcode != 'SYS-GIFTCARD'))
                ORDER BY p.deleted_at DESC
            ", [':branch_id_bi' => $activeBranchId, ':branch_id_prod' => $activeBranchId]);
        } catch (Throwable $e) {
            Logger::error("Failed to fetch deleted products: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Move product to Trash Bin (Soft Delete preserving all transactions, stock ledger & audit logs)
     */
    public static function delete(int $id, ?int $branchId = null): array
    {
        $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
        $product = self::find($id, $activeBranchId);
        if (!$product) {
            return ['success' => false, 'message' => 'Product not found in active branch.'];
        }

        try {
            Database::execute("UPDATE products SET deleted_at = NOW() WHERE id = :id AND branch_id = :branch_id", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            // Deactivate active stock lots for this product so they are excluded from active stock
            Database::execute("UPDATE product_lots SET status = 'inactive' WHERE product_id = :id AND branch_id = :branch_id AND status = 'active'", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            // Reverse opening stock journal entry if posted so financial statements reflect deleted product
            require_once __DIR__ . '/Accounting.php';
            $invAccId = (int)(Accounting::getAccountIdByCode(Accounting::CODE_INVENTORY_ASSET) ?? 0);
            $openingJe = Database::fetchOne("
                SELECT je.id 
                FROM journal_entries je
                JOIN journal_lines jl ON jl.journal_entry_id = je.id
                WHERE je.branch_id = :branch_id
                  AND je.source_type = 'opening_balance' 
                  AND je.source_id = :id 
                  AND je.posting_status = 'posted'
                  AND jl.account_id = :inv_acc_id
                LIMIT 1
            ", [':id' => $id, ':inv_acc_id' => $invAccId, ':branch_id' => $activeBranchId]);
            if ($openingJe) {
                Accounting::reverseJournalEntry((int)$openingJe['id'], "Product #{$id} ({$product['name']}) moved to Trash Bin", (int)($_SESSION['user_id'] ?? 1));
            }

            Audit::log('PRODUCT_DELETED', 'products', (string)$id, $product, [
                'branch_id'  => $activeBranchId,
                'deleted_at' => date('Y-m-d H:i:s')
            ]);
            return ['success' => true, 'message' => 'Product moved to Trash Bin successfully.'];
        } catch (Throwable $e) {
            Logger::error("Failed to delete product #$id: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while deleting product.'];
        }
    }

    /**
     * Restore soft-deleted product from Trash Bin
     */
    public static function restore(int $id, ?int $branchId = null): array
    {
        try {
            $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
            $product = Database::fetchOne("SELECT * FROM products WHERE id = :id AND branch_id = :branch_id AND deleted_at IS NOT NULL", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);
            if (!$product) {
                return ['success' => false, 'message' => 'Deleted product record not found in active branch.'];
            }

            if (!empty($product['barcode'])) {
                $existingBc = Database::fetchOne("SELECT id FROM products WHERE barcode = :bc AND branch_id = :branch_id AND deleted_at IS NULL AND id != :id", [
                    ':bc'        => $product['barcode'],
                    ':branch_id' => $activeBranchId,
                    ':id'        => $id
                ]);
                if ($existingBc) {
                    return ['success' => false, 'message' => 'Cannot restore: an active product with barcode "' . $product['barcode'] . '" already exists in this branch.'];
                }
            }

            Database::execute("UPDATE products SET deleted_at = NULL WHERE id = :id AND branch_id = :branch_id", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            // Reactivate stock lots with remaining quantity
            Database::execute("UPDATE product_lots SET status = 'active' WHERE product_id = :id AND branch_id = :branch_id AND status = 'inactive' AND remaining_quantity > 0", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            // Restore reversed opening stock journal entry if applicable
            require_once __DIR__ . '/Accounting.php';
            $invAccId = (int)(Accounting::getAccountIdByCode(Accounting::CODE_INVENTORY_ASSET) ?? 0);
            $reversedJe = Database::fetchOne("
                SELECT je.id, je.reversed_journal_id 
                FROM journal_entries je
                JOIN journal_lines jl ON jl.journal_entry_id = je.id
                WHERE je.branch_id = :branch_id
                  AND je.source_type = 'opening_balance' 
                  AND je.source_id = :id 
                  AND je.posting_status = 'reversed'
                  AND jl.account_id = :inv_acc_id
                LIMIT 1
            ", [':id' => $id, ':inv_acc_id' => $invAccId, ':branch_id' => $activeBranchId]);
            if ($reversedJe && !empty($reversedJe['reversed_journal_id'])) {
                Accounting::reverseJournalEntry((int)$reversedJe['reversed_journal_id'], "Product #{$id} restored from Trash Bin", (int)($_SESSION['user_id'] ?? 1));
            }

            Audit::log('PRODUCT_RESTORED', 'products', (string)$id, ['deleted_at' => $product['deleted_at']], ['restored_at' => date('Y-m-d H:i:s')]);
            return ['success' => true, 'message' => 'Product restored successfully from Trash Bin.'];
        } catch (Throwable $e) {
            Logger::error("Failed to restore product #$id: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while restoring product.'];
        }
    }

    /**
     * Execute bulk operations on selected products within active branch
     */
    public static function bulkAction(array $productIds, string $action, array $extraData = [], ?int $branchId = null): array
    {
        $productIds = array_filter(array_map('intval', $productIds));
        if (empty($productIds)) {
            return ['success' => false, 'message' => 'No products selected.'];
        }

        $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
        $count = count($productIds);
        $inSql = implode(',', $productIds);

        try {
            switch ($action) {
                case 'activate':
                    Database::execute("UPDATE products SET status = 'active', updated_at = NOW() WHERE id IN ($inSql) AND branch_id = :branch_id", [
                        ':branch_id' => $activeBranchId
                    ]);
                    Audit::log('BULK_PRODUCT_ACTIVATED', 'products', null, null, ['count' => $count, 'ids' => $productIds, 'branch_id' => $activeBranchId]);
                    return ['success' => true, 'message' => "Successfully activated $count products."];

                case 'deactivate':
                    Database::execute("UPDATE products SET status = 'inactive', updated_at = NOW() WHERE id IN ($inSql) AND branch_id = :branch_id", [
                        ':branch_id' => $activeBranchId
                    ]);
                    Audit::log('BULK_PRODUCT_DEACTIVATED', 'products', null, null, ['count' => $count, 'ids' => $productIds, 'branch_id' => $activeBranchId]);
                    return ['success' => true, 'message' => "Successfully deactivated $count products."];

                case 'update_category':
                    $catId = (int)($extraData['category_id'] ?? 0);
                    if ($catId <= 0 || !Category::find($catId, $activeBranchId)) {
                        return ['success' => false, 'message' => 'Invalid category selected for this branch.'];
                    }
                    Database::execute("UPDATE products SET category_id = :cat_id, updated_at = NOW() WHERE id IN ($inSql) AND branch_id = :branch_id", [
                        ':cat_id'    => $catId,
                        ':branch_id' => $activeBranchId
                    ]);
                    Audit::log('BULK_PRODUCT_CATEGORY_UPDATED', 'products', null, null, ['count' => $count, 'category_id' => $catId, 'branch_id' => $activeBranchId]);
                    return ['success' => true, 'message' => "Successfully updated category for $count products."];

                case 'update_brand':
                    $brandId = (int)($extraData['brand_id'] ?? 0);
                    if ($brandId <= 0 || !Brand::find($brandId, $activeBranchId)) {
                        return ['success' => false, 'message' => 'Invalid brand selected for this branch.'];
                    }
                    Database::execute("UPDATE products SET brand_id = :brand_id, updated_at = NOW() WHERE id IN ($inSql) AND branch_id = :branch_id", [
                        ':brand_id'  => $brandId,
                        ':branch_id' => $activeBranchId
                    ]);
                    Audit::log('BULK_PRODUCT_BRAND_UPDATED', 'products', null, null, ['count' => $count, 'brand_id' => $brandId, 'branch_id' => $activeBranchId]);
                    return ['success' => true, 'message' => "Successfully updated brand for $count products."];

                case 'update_supplier':
                    $supId = (int)($extraData['supplier_id'] ?? 0);
                    if ($supId <= 0 || !Supplier::find($supId, $activeBranchId)) {
                        return ['success' => false, 'message' => 'Invalid supplier selected for this branch.'];
                    }
                    Database::execute("UPDATE products SET supplier_id = :sup_id, updated_at = NOW() WHERE id IN ($inSql) AND branch_id = :branch_id", [
                        ':sup_id'    => $supId,
                        ':branch_id' => $activeBranchId
                    ]);
                    Audit::log('BULK_PRODUCT_SUPPLIER_UPDATED', 'products', null, null, ['count' => $count, 'supplier_id' => $supId, 'branch_id' => $activeBranchId]);
                    return ['success' => true, 'message' => "Successfully updated supplier for $count products."];

                case 'update_low_stock':
                    $thresh = (float)($extraData['low_stock_threshold'] ?? 10.00);
                    if ($thresh < 0) {
                        return ['success' => false, 'message' => 'Threshold cannot be negative.'];
                    }
                    Database::execute("UPDATE products SET low_stock_threshold = :thresh, updated_at = NOW() WHERE id IN ($inSql) AND branch_id = :branch_id", [
                        ':thresh'    => $thresh,
                        ':branch_id' => $activeBranchId
                    ]);
                    Audit::log('BULK_PRODUCT_LOW_STOCK_UPDATED', 'products', null, null, ['count' => $count, 'threshold' => $thresh, 'branch_id' => $activeBranchId]);
                    return ['success' => true, 'message' => "Successfully updated low-stock threshold for $count products."];

                default:
                    return ['success' => false, 'message' => 'Unsupported bulk action.'];
            }
        } catch (Throwable $e) {
            Logger::error("Bulk product action '$action' failed: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error during bulk action.'];
        }
    }
}
