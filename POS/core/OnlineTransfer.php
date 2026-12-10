<?php
/**
 * Curtiss POS - Physical-to-Online Multi-Branch Stock Transfer & Online Inventory Core
 * Stage 04: Full Business Logic for Stock Transfers, In-Transit Logistics, Online Lots & Inventory
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/OnlineContext.php';

class OnlineTransfer
{
    // =========================================================================
    // 1. TRANSFER NUMBER GENERATION
    // =========================================================================

    /**
     * Generate sequential unique transfer number: TRF-ONL-YYYYMMDD-XXXX
     */
    public static function generateTransferNumber(): string
    {
        $db = Database::getInstance()->getConnection();
        $datePrefix = date('Ymd');
        $prefix = "TRF-ONL-{$datePrefix}-";

        $stmt = $db->prepare("
            SELECT transfer_number 
            FROM online_stock_transfers 
            WHERE transfer_number LIKE :p 
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmt->execute([':p' => $prefix . '%']);
        $lastNo = $stmt->fetchColumn();

        if ($lastNo && preg_match('/-(\d{4})$/', (string)$lastNo, $matches)) {
            $nextSeq = (int)$matches[1] + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
    }

    // =========================================================================
    // 2. RETRIEVAL & LOOKUPS
    // =========================================================================

    /**
     * Get paginated transfers list with filters.
     */
    public static function getTransfers(array $filters = []): array
    {
        $db = Database::getInstance()->getConnection();
        $params = [];
        $where = ["t.deleted_at IS NULL"];

        if (!empty($filters['status'])) {
            $where[] = "t.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['source_branch_id'])) {
            $where[] = "t.source_branch_id = :s_b";
            $params[':s_b'] = (int)$filters['source_branch_id'];
        }

        if (!empty($filters['search'])) {
            $searchTerm = '%' . trim($filters['search']) . '%';
            $where[] = "(
                t.transfer_number LIKE :s1 OR 
                b.name LIKE :s2 OR 
                u.username LIKE :s3 OR 
                COALESCE(t.notes, '') LIKE :s4
            )";
            $params[':s1'] = $searchTerm;
            $params[':s2'] = $searchTerm;
            $params[':s3'] = $searchTerm;
            $params[':s4'] = $searchTerm;
        }

        $whereClause = implode(' AND ', $where);

        $stmtCount = $db->prepare("
            SELECT COUNT(*) 
            FROM online_stock_transfers t
            LEFT JOIN branches b ON t.source_branch_id = b.id
            LEFT JOIN users u ON t.created_by = u.id
            WHERE {$whereClause}
        ");
        $stmtCount->execute($params);
        $totalRecords = (int)$stmtCount->fetchColumn();

        $limit = isset($filters['limit']) ? max(1, min(500, (int)$filters['limit'])) : 25;
        $offset = isset($filters['offset']) ? max(0, (int)$filters['offset']) : 0;

        $sql = "
            SELECT t.*, 
                   b.name AS source_branch_name, b.code AS source_branch_code,
                   uc.username AS creator_username,
                   ua.username AS approver_username,
                   ud.username AS dispatcher_username,
                   ur.username AS receiver_username
            FROM online_stock_transfers t
            LEFT JOIN branches b ON t.source_branch_id = b.id
            LEFT JOIN users uc ON t.created_by = uc.id
            LEFT JOIN users ua ON t.approved_by = ua.id
            LEFT JOIN users ud ON t.dispatched_by = ud.id
            LEFT JOIN users ur ON t.received_by = ur.id
            WHERE {$whereClause}
            ORDER BY t.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $transfers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'transfers'     => $transfers,
            'total_records' => $totalRecords,
            'limit'         => $limit,
            'offset'        => $offset,
        ];
    }

    /**
     * Get single transfer details with all line items and lot mappings.
     */
    public static function getTransfer(int $id): ?array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT t.*, 
                   b.name AS source_branch_name, b.code AS source_branch_code,
                   uc.username AS creator_username,
                   ua.username AS approver_username,
                   ud.username AS dispatcher_username,
                   ur.username AS receiver_username
            FROM online_stock_transfers t
            LEFT JOIN branches b ON t.source_branch_id = b.id
            LEFT JOIN users uc ON t.created_by = uc.id
            LEFT JOIN users ua ON t.approved_by = ua.id
            LEFT JOIN users ud ON t.dispatched_by = ud.id
            LEFT JOIN users ur ON t.received_by = ur.id
            WHERE t.id = :id AND t.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $transfer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$transfer) {
            return null;
        }

        // Fetch line items
        $stmtItems = $db->prepare("
            SELECT i.*, 
                   sp.name AS source_product_name, sp.barcode AS source_barcode, sp.sku AS source_sku,
                   pl.lot_number AS current_source_lot_number, pl.remaining_quantity AS source_lot_remaining_qty,
                   op.name AS target_online_product_name, op.slug AS target_online_product_slug,
                   ov.sku AS target_online_variant_sku, ov.attribute_summary AS target_online_variant_summary,
                   ol.lot_number AS created_online_lot_number
            FROM online_stock_transfer_items i
            JOIN products sp ON i.source_product_id = sp.id
            JOIN product_lots pl ON i.source_lot_id = pl.id
            JOIN online_products op ON i.target_online_product_id = op.id
            LEFT JOIN online_product_variants ov ON i.target_online_variant_id = ov.id
            LEFT JOIN online_stock_lots ol ON i.target_online_lot_id = ol.id
            WHERE i.transfer_id = :id
            ORDER BY i.id ASC
        ");
        $stmtItems->execute([':id' => $id]);
        $transfer['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        return $transfer;
    }

    /**
     * Fetch active physical lots at a physical branch with remaining stock.
     */
    public static function getSourceBranchLots(int $branchId, ?string $search = null): array
    {
        $db = Database::getInstance()->getConnection();
        $params = [':bid' => $branchId];
        $where = [
            "pl.branch_id = :bid",
            "pl.status = 'active'",
            "pl.remaining_quantity > 0",
            "p.deleted_at IS NULL"
        ];

        if (!empty($search)) {
            $searchTerm = '%' . trim($search) . '%';
            $where[] = "(p.name LIKE :s1 OR p.barcode LIKE :s2 OR p.sku LIKE :s3 OR pl.lot_number LIKE :s4)";
            $params[':s1'] = $searchTerm;
            $params[':s2'] = $searchTerm;
            $params[':s3'] = $searchTerm;
            $params[':s4'] = $searchTerm;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "
            SELECT pl.id AS lot_id, pl.lot_number, pl.batch_number, pl.cost, pl.selling_price,
                   pl.remaining_quantity, pl.expiry_date,
                   p.id AS product_id, p.name AS product_name, p.barcode, p.sku
            FROM product_lots pl
            JOIN products p ON pl.product_id = p.id
            WHERE {$whereSql}
            ORDER BY p.name ASC, pl.expiry_date ASC, pl.id ASC
            LIMIT 200
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch Online catalog products & variants for mapping target items.
     */
    public static function getOnlineTargetCatalog(): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "
            SELECT p.id AS product_id, p.name AS product_name, p.slug, p.selling_price, p.cost_price,
                   v.id AS variant_id, v.sku AS variant_sku, v.attribute_summary, 
                   v.selling_price AS variant_price, v.cost_price AS variant_cost
            FROM online_products p
            LEFT JOIN online_product_variants v ON (p.id = v.product_id OR p.id = v.online_product_id) AND v.deleted_at IS NULL AND v.is_enabled = 1
            WHERE p.deleted_at IS NULL AND p.status = 'active'
            ORDER BY p.name ASC, v.id ASC
        ";

        $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $catalog = [];

        foreach ($rows as $r) {
            $pid = (int)$r['product_id'];
            if (!isset($catalog[$pid])) {
                $catalog[$pid] = [
                    'product_id'    => $pid,
                    'product_name'  => $r['product_name'],
                    'slug'          => $r['slug'],
                    'selling_price' => (float)$r['selling_price'],
                    'cost_price'    => (float)$r['cost_price'],
                    'variants'      => []
                ];
            }
            if (!empty($r['variant_id'])) {
                $catalog[$pid]['variants'][] = [
                    'variant_id'        => (int)$r['variant_id'],
                    'sku'               => $r['variant_sku'],
                    'attribute_summary' => $r['attribute_summary'],
                    'selling_price'     => (float)$r['variant_price'],
                    'cost_price'        => (float)$r['variant_cost'],
                ];
            }
        }

        return array_values($catalog);
    }

    // =========================================================================
    // 3. TRANSFER LIFECYCLE: CREATE, APPROVE, DISPATCH, RECEIVE, CANCEL
    // =========================================================================

    /**
     * Create physical-to-online stock transfer (in 'draft' status).
     * Equal full permission for Super Admin, Admin, and Manager.
     */
    public static function createTransfer(array $data, int $userId): array
    {
        if (!OnlineContext::canManageTransfers()) {
            return ['success' => false, 'error' => 'Permission denied: Requires Super Admin, Admin, or Manager role.'];
        }

        $db = Database::getInstance()->getConnection();

        $sourceBranchId = (int)($data['source_branch_id'] ?? 0);
        $transferDate = !empty($data['transfer_date']) ? trim($data['transfer_date']) : date('Y-m-d');
        $notes = !empty($data['notes']) ? trim($data['notes']) : null;
        $items = $data['items'] ?? [];
        $autoDispatch = !empty($data['auto_dispatch']);

        if ($sourceBranchId <= 0) {
            return ['success' => false, 'error' => 'Valid source physical branch is required.'];
        }

        if (empty($items) || !is_array($items)) {
            return ['success' => false, 'error' => 'Transfer must include at least one product lot item.'];
        }

        // Verify source branch exists
        $stmtBr = $db->prepare("SELECT id, name FROM branches WHERE id = :id AND status = 'active' LIMIT 1");
        $stmtBr->execute([':id' => $sourceBranchId]);
        if (!$stmtBr->fetch()) {
            return ['success' => false, 'error' => 'Selected source physical branch not found or inactive.'];
        }

        try {
            $db->beginTransaction();

            $transferNumber = self::generateTransferNumber();
            $totalReqQty = 0.0;
            $validatedItems = [];

            foreach ($items as $idx => $it) {
                $srcProdId  = (int)($it['source_product_id'] ?? 0);
                $srcLotId   = (int)($it['source_lot_id'] ?? 0);
                $tgtProdId  = (int)($it['target_online_product_id'] ?? 0);
                $tgtVarId   = !empty($it['target_online_variant_id']) ? (int)$it['target_online_variant_id'] : null;
                $reqQty     = max(0.0, (float)($it['requested_quantity'] ?? 0.0));
                $itemNotes  = !empty($it['notes']) ? trim($it['notes']) : null;

                if ($srcProdId <= 0 || $srcLotId <= 0 || $tgtProdId <= 0 || $reqQty <= 0) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Invalid item details at line #" . ($idx + 1) . ". All product mappings and quantities must be positive."];
                }

                // Verify source lot belongs to specified branch and has enough remaining stock
                $stmtLot = $db->prepare("
                    SELECT id, lot_number, cost, selling_price, remaining_quantity 
                    FROM product_lots 
                    WHERE id = :lid AND branch_id = :bid AND product_id = :pid AND status = 'active'
                    LIMIT 1
                ");
                $stmtLot->execute([':lid' => $srcLotId, ':bid' => $sourceBranchId, ':pid' => $srcProdId]);
                $lotRow = $stmtLot->fetch(PDO::FETCH_ASSOC);

                if (!$lotRow) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Source lot #{$srcLotId} not found at source branch."];
                }

                if ((float)$lotRow['remaining_quantity'] < $reqQty) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Insufficient stock in source lot #{$lotRow['lot_number']} (Available: {$lotRow['remaining_quantity']}, Requested: {$reqQty})."];
                }

                // Verify target online product exists
                $stmtOnlineProd = $db->prepare("SELECT id, selling_price FROM online_products WHERE id = :id AND deleted_at IS NULL LIMIT 1");
                $stmtOnlineProd->execute([':id' => $tgtProdId]);
                $onlineProdRow = $stmtOnlineProd->fetch(PDO::FETCH_ASSOC);
                if (!$onlineProdRow) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Target online product #{$tgtProdId} not found or inactive."];
                }

                $onlineSellingPrice = (float)$onlineProdRow['selling_price'];

                // Verify target variant if specified
                if ($tgtVarId !== null) {
                    $stmtVar = $db->prepare("
                        SELECT id, selling_price 
                        FROM online_product_variants 
                        WHERE id = :vid AND (product_id = :pid OR online_product_id = :pid2) AND deleted_at IS NULL 
                        LIMIT 1
                    ");
                    $stmtVar->execute([':vid' => $tgtVarId, ':pid' => $tgtProdId, ':pid2' => $tgtProdId]);
                    $varRow = $stmtVar->fetch(PDO::FETCH_ASSOC);
                    if (!$varRow) {
                        $db->rollBack();
                        return ['success' => false, 'error' => "Target online variant #{$tgtVarId} not found for product #{$tgtProdId}."];
                    }
                    if ((float)$varRow['selling_price'] > 0) {
                        $onlineSellingPrice = (float)$varRow['selling_price'];
                    }
                }

                $totalReqQty += $reqQty;

                $validatedItems[] = [
                    'source_product_id'        => $srcProdId,
                    'source_lot_id'           => $srcLotId,
                    'source_lot_number'       => $lotRow['lot_number'],
                    'target_online_product_id' => $tgtProdId,
                    'target_online_variant_id' => $tgtVarId,
                    'unit_cost'               => (float)$lotRow['cost'], // PRESERVE EXACT SOURCE LOT COST!
                    'source_selling_price'    => (float)$lotRow['selling_price'],
                    'online_selling_price'    => $onlineSellingPrice,
                    'requested_quantity'      => $reqQty,
                    'notes'                   => $itemNotes,
                ];
            }

            // Insert transfer header
            $stmtH = $db->prepare("
                INSERT INTO online_stock_transfers (
                    transfer_number, source_branch_id, transfer_date, status,
                    total_items, total_requested_quantity, notes, created_by, created_at
                ) VALUES (
                    :num, :s_b, :tdate, 'draft',
                    :tot_items, :tot_req, :notes, :user, NOW()
                )
            ");
            $stmtH->execute([
                ':num'       => $transferNumber,
                ':s_b'       => $sourceBranchId,
                ':tdate'     => $transferDate,
                ':tot_items' => count($validatedItems),
                ':tot_req'   => $totalReqQty,
                ':notes'     => $notes,
                ':user'      => $userId,
            ]);
            $transferId = (int)$db->lastInsertId();

            // Insert items
            $stmtItem = $db->prepare("
                INSERT INTO online_stock_transfer_items (
                    transfer_id, source_product_id, source_lot_id, source_lot_number,
                    target_online_product_id, target_online_variant_id,
                    unit_cost, source_selling_price, online_selling_price,
                    requested_quantity, notes, created_at
                ) VALUES (
                    :tid, :spid, :slid, :slno,
                    :topid, :tovid,
                    :cost, :sprice, :oprice,
                    :req_q, :notes, NOW()
                )
            ");

            foreach ($validatedItems as $vi) {
                $stmtItem->execute([
                    ':tid'    => $transferId,
                    ':spid'   => $vi['source_product_id'],
                    ':slid'   => $vi['source_lot_id'],
                    ':slno'   => $vi['source_lot_number'],
                    ':topid'  => $vi['target_online_product_id'],
                    ':tovid'  => $vi['target_online_variant_id'],
                    ':cost'   => $vi['unit_cost'],
                    ':sprice' => $vi['source_selling_price'],
                    ':oprice' => $vi['online_selling_price'],
                    ':req_q'  => $vi['requested_quantity'],
                    ':notes'  => $vi['notes'],
                ]);
            }

            Audit::log('ONLINE_TRANSFER_CREATE', 'online_stock_transfers', (string)$transferId, null, [
                'transfer_number' => $transferNumber,
                'source_branch_id' => $sourceBranchId,
                'total_items' => count($validatedItems),
                'total_requested_quantity' => $totalReqQty,
            ], $userId);

            $db->commit();

            if ($autoDispatch) {
                return self::dispatchTransfer($transferId, $userId);
            }

            return [
                'success'         => true,
                'id'              => $transferId,
                'transfer_number' => $transferNumber,
                'message'         => "Stock transfer {$transferNumber} created in draft status.",
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            Logger::error("Failed creating online stock transfer: " . $e->getMessage(), $e);
            return ['success' => false, 'error' => 'Database error creating stock transfer: ' . $e->getMessage()];
        }
    }

    /**
     * Approve a draft transfer.
     * Equal full permission for Super Admin, Admin, and Manager.
     */
    public static function approveTransfer(int $transferId, int $userId): array
    {
        if (!OnlineContext::canManageTransfers()) {
            return ['success' => false, 'error' => 'Permission denied: Requires Super Admin, Admin, or Manager role.'];
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $stmtTrf = $db->prepare("SELECT * FROM online_stock_transfers WHERE id = :id FOR UPDATE");
            $stmtTrf->execute([':id' => $transferId]);
            $trf = $stmtTrf->fetch(PDO::FETCH_ASSOC);

            if (!$trf) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Transfer record not found.'];
            }

            if ($trf['status'] !== 'draft') {
                $db->rollBack();
                return ['success' => false, 'error' => "Only draft transfers can be approved. (Current: {$trf['status']})"];
            }

            $stmtUpdate = $db->prepare("
                UPDATE online_stock_transfers 
                SET status = 'approved', approved_by = :uid, approved_at = NOW(), updated_at = NOW() 
                WHERE id = :id
            ");
            $stmtUpdate->execute([':uid' => $userId, ':id' => $transferId]);

            Audit::log('ONLINE_TRANSFER_APPROVE', 'online_stock_transfers', (string)$transferId, [
                'status' => 'draft'
            ], [
                'status' => 'approved',
                'approved_by' => $userId
            ], $userId);

            $db->commit();

            return ['success' => true, 'message' => "Transfer {$trf['transfer_number']} approved successfully."];
        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'error' => 'Error approving transfer: ' . $e->getMessage()];
        }
    }

    /**
     * Dispatch stock from physical branch to Online Store (In-Transit).
     * Atomically deducts physical branch lot and inventory, marks in-transit for online store.
     * Equal full permission for Super Admin, Admin, and Manager.
     */
    public static function dispatchTransfer(int $transferId, int $userId): array
    {
        if (!OnlineContext::canManageTransfers()) {
            return ['success' => false, 'error' => 'Permission denied: Requires Super Admin, Admin, or Manager role.'];
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $stmtTrf = $db->prepare("SELECT * FROM online_stock_transfers WHERE id = :id FOR UPDATE");
            $stmtTrf->execute([':id' => $transferId]);
            $trf = $stmtTrf->fetch(PDO::FETCH_ASSOC);

            if (!$trf) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Transfer record not found.'];
            }

            if (!in_array($trf['status'], ['draft', 'approved'], true)) {
                $db->rollBack();
                return ['success' => false, 'error' => "Only draft or approved transfers can be dispatched. (Current: {$trf['status']})"];
            }

            $stmtItems = $db->prepare("SELECT * FROM online_stock_transfer_items WHERE transfer_id = :id FOR UPDATE");
            $stmtItems->execute([':id' => $transferId]);
            $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            if (empty($items)) {
                $db->rollBack();
                return ['success' => false, 'error' => 'No line items found for this transfer.'];
            }

            $sourceBranchId = (int)$trf['source_branch_id'];
            $totalDispatched = 0.0;

            foreach ($items as $item) {
                $itemId     = (int)$item['id'];
                $srcProdId  = (int)$item['source_product_id'];
                $srcLotId   = (int)$item['source_lot_id'];
                $tgtProdId  = (int)$item['target_online_product_id'];
                $tgtVarId   = !empty($item['target_online_variant_id']) ? (int)$item['target_online_variant_id'] : null;
                $reqQty     = (float)$item['requested_quantity'];

                // 1. Lock and deduct physical product lot
                $stmtSrcLot = $db->prepare("SELECT * FROM product_lots WHERE id = :lid AND branch_id = :bid FOR UPDATE");
                $stmtSrcLot->execute([':lid' => $srcLotId, ':bid' => $sourceBranchId]);
                $srcLot = $stmtSrcLot->fetch(PDO::FETCH_ASSOC);

                if (!$srcLot || (float)$srcLot['remaining_quantity'] < $reqQty) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Insufficient stock in physical lot #{$srcLot['lot_number']} (Available: " . ($srcLot['remaining_quantity'] ?? 0) . ", Needed: {$reqQty})."];
                }

                $newLotRemaining = round((float)$srcLot['remaining_quantity'] - $reqQty, 2);
                $lotStatus = $newLotRemaining > 0 ? 'active' : 'depleted';

                $db->prepare("
                    UPDATE product_lots 
                    SET remaining_quantity = :rem_q, status = :st, updated_at = NOW() 
                    WHERE id = :id
                ")->execute([':rem_q' => $newLotRemaining, ':st' => $lotStatus, ':id' => $srcLotId]);

                // 2. Lock and deduct physical branch sellable inventory
                $stmtInv = $db->prepare("SELECT quantity FROM branch_inventory WHERE branch_id = :b AND product_id = :p FOR UPDATE");
                $stmtInv->execute([':b' => $sourceBranchId, ':p' => $srcProdId]);
                $srcInv = $stmtInv->fetch(PDO::FETCH_ASSOC);

                $currentInvQty = (float)($srcInv['quantity'] ?? 0.0);
                $newInvQty = round($currentInvQty - $reqQty, 2);

                if ($newInvQty < 0) {
                    $db->rollBack();
                    return ['success' => false, 'error' => "Physical branch inventory would become negative for product #{$srcProdId}."];
                }

                $db->prepare("
                    UPDATE branch_inventory 
                    SET quantity = :q, updated_at = NOW() 
                    WHERE branch_id = :b AND product_id = :p
                ")->execute([':q' => $newInvQty, ':b' => $sourceBranchId, ':p' => $srcProdId]);

                // 3. Append physical stock_ledger entry
                $db->prepare("
                    INSERT INTO stock_ledger (
                        branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id, created_at
                    ) VALUES (
                        :b, :p, :lot, 'transfer_out', :q, :bal, :ref, :notes, :uid, NOW()
                    )
                ")->execute([
                    ':b'     => $sourceBranchId,
                    ':p'     => $srcProdId,
                    ':lot'   => $srcLotId,
                    ':q'     => -$reqQty,
                    ':bal'   => $newInvQty,
                    ':ref'   => $trf['transfer_number'],
                    ':notes' => "Physical-to-Online Transfer Dispatched",
                    ':uid'   => $userId,
                ]);

                // 4. Update online_inventory in-transit quantity
                $stmtOnlInv = $db->prepare("
                    INSERT INTO online_inventory (
                        online_product_id, online_variant_id, quantity, reserved_quantity, in_transit_quantity, created_at
                    ) VALUES (
                        :pid, :vid, 0.00, 0.00, :itq, NOW()
                    ) ON DUPLICATE KEY UPDATE 
                        in_transit_quantity = in_transit_quantity + VALUES(in_transit_quantity),
                        updated_at = NOW()
                ");
                $stmtOnlInv->execute([
                    ':pid' => $tgtProdId,
                    ':vid' => $tgtVarId,
                    ':itq' => $reqQty,
                ]);

                // 5. Update transfer item dispatched quantity
                $db->prepare("
                    UPDATE online_stock_transfer_items 
                    SET dispatched_quantity = requested_quantity 
                    WHERE id = :id
                ")->execute([':id' => $itemId]);

                $totalDispatched += $reqQty;
            }

            // Update transfer header
            $stmtUpdateH = $db->prepare("
                UPDATE online_stock_transfers 
                SET status = 'dispatched', total_dispatched_quantity = :tot_disp,
                    dispatched_by = :uid, dispatched_at = NOW(), updated_at = NOW()
                WHERE id = :id
            ");
            $stmtUpdateH->execute([
                ':tot_disp' => $totalDispatched,
                ':uid'      => $userId,
                ':id'       => $transferId,
            ]);

            Audit::log('ONLINE_TRANSFER_DISPATCH', 'online_stock_transfers', (string)$transferId, [
                'status' => $trf['status']
            ], [
                'status' => 'dispatched',
                'dispatched_by' => $userId,
                'total_dispatched_quantity' => $totalDispatched
            ], $userId);

            $db->commit();

            return [
                'success'         => true,
                'id'              => $transferId,
                'transfer_number' => $trf['transfer_number'],
                'message'         => "Transfer {$trf['transfer_number']} dispatched. {$totalDispatched} units marked in-transit."
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            Logger::error("Failed dispatching online transfer: " . $e->getMessage(), $e);
            return ['success' => false, 'error' => 'Database error dispatching transfer: ' . $e->getMessage()];
        }
    }

    /**
     * Confirm receipt of transfer into Online Store available inventory and lots.
     * Handles shortages, damages, and rejected stock with mandatory reasons.
     * Equal full permission for Super Admin, Admin, and Manager.
     */
    public static function receiveTransfer(int $transferId, array $receivedData, int $userId): array
    {
        if (!OnlineContext::canManageTransfers()) {
            return ['success' => false, 'error' => 'Permission denied: Requires Super Admin, Admin, or Manager role.'];
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $stmtTrf = $db->prepare("SELECT * FROM online_stock_transfers WHERE id = :id FOR UPDATE");
            $stmtTrf->execute([':id' => $transferId]);
            $trf = $stmtTrf->fetch(PDO::FETCH_ASSOC);

            if (!$trf) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Transfer record not found.'];
            }

            if ($trf['status'] !== 'dispatched') {
                $db->rollBack();
                return ['success' => false, 'error' => "Only dispatched transfers can be received. (Current: {$trf['status']})"];
            }

            $stmtItems = $db->prepare("SELECT * FROM online_stock_transfer_items WHERE transfer_id = :id FOR UPDATE");
            $stmtItems->execute([':id' => $transferId]);
            $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

            $sourceBranchId = (int)$trf['source_branch_id'];
            $itemsInputMap = [];
            foreach ($receivedData['items'] ?? [] as $ri) {
                if (!empty($ri['item_id'])) {
                    $itemsInputMap[(int)$ri['item_id']] = $ri;
                }
            }

            $totalReceived = 0.0;
            $totalDiscrepancy = 0.0;

            foreach ($items as $item) {
                $itemId     = (int)$item['id'];
                $srcProdId  = (int)$item['source_product_id'];
                $srcLotId   = (int)$item['source_lot_id'];
                $tgtProdId  = (int)$item['target_online_product_id'];
                $tgtVarId   = !empty($item['target_online_variant_id']) ? (int)$item['target_online_variant_id'] : null;
                $dispQty    = (float)$item['dispatched_quantity'];
                $unitCost   = (float)$item['unit_cost'];
                $onlinePrice= (float)$item['online_selling_price'];

                $input = $itemsInputMap[$itemId] ?? null;

                // Default if not specified: receive full dispatched quantity
                $recQty   = $input !== null ? max(0.0, (float)($input['received_quantity'] ?? 0.0)) : $dispQty;
                $shortQty = $input !== null ? max(0.0, (float)($input['shortage_quantity'] ?? 0.0)) : 0.0;
                $dmgQty   = $input !== null ? max(0.0, (float)($input['damage_quantity'] ?? 0.0)) : 0.0;
                $rejQty   = $input !== null ? max(0.0, (float)($input['rejected_quantity'] ?? 0.0)) : 0.0;
                $reason   = $input !== null ? trim((string)($input['discrepancy_reason'] ?? '')) : null;

                // Validate arithmetic: recQty + shortQty + dmgQty + rejQty must equal dispQty
                $sum = round($recQty + $shortQty + $dmgQty + $rejQty, 2);
                if (abs($sum - $dispQty) > 0.001) {
                    $db->rollBack();
                    return [
                        'success' => false,
                        'error'   => "Quantity mismatch for item #{$itemId}: Received ({$recQty}) + Shortage ({$shortQty}) + Damage ({$dmgQty}) + Rejected ({$rejQty}) = {$sum}, expected {$dispQty}."
                    ];
                }

                $discrepancySum = $shortQty + $dmgQty + $rejQty;
                if ($discrepancySum > 0 && empty($reason)) {
                    $db->rollBack();
                    return [
                        'success' => false,
                        'error'   => "Discrepancy reason is required for item #{$itemId} when shortages, damages, or rejections occur."
                    ];
                }

                // 1. Relieve in-transit quantity from online_inventory
                $stmtRelieve = $db->prepare("
                    UPDATE online_inventory 
                    SET in_transit_quantity = GREATEST(0.00, in_transit_quantity - :itq), updated_at = NOW()
                    WHERE online_product_id = :pid AND (:vid IS NULL AND online_variant_id IS NULL OR online_variant_id = :vid2)
                ");
                $stmtRelieve->execute([':itq' => $dispQty, ':pid' => $tgtProdId, ':vid' => $tgtVarId, ':vid2' => $tgtVarId]);

                $onlineLotId = null;

                // 2. If received quantity > 0: credit online_inventory and create online_stock_lot
                if ($recQty > 0) {
                    // Credit online_inventory
                    $stmtCreditInv = $db->prepare("
                        INSERT INTO online_inventory (
                            online_product_id, online_variant_id, quantity, reserved_quantity, in_transit_quantity, created_at
                        ) VALUES (
                            :pid, :vid, :q, 0.00, 0.00, NOW()
                        ) ON DUPLICATE KEY UPDATE 
                            quantity = quantity + VALUES(quantity),
                            updated_at = NOW()
                    ");
                    $stmtCreditInv->execute([':pid' => $tgtProdId, ':vid' => $tgtVarId, ':q' => $recQty]);

                    // Sync online_product_variants.stock_quantity if variant
                    if ($tgtVarId !== null) {
                        $db->prepare("
                            UPDATE online_product_variants 
                            SET stock_quantity = stock_quantity + :q, updated_at = NOW() 
                            WHERE id = :vid
                        ")->execute([':q' => $recQty, ':vid' => $tgtVarId]);
                    }

                    // Fetch source lot details to preserve lot provenance, batch & expiry
                    $srcLot = Database::fetchOne("
                        SELECT lot_number, batch_number, expiry_date 
                        FROM product_lots 
                        WHERE id = :id
                    ", [':id' => $srcLotId]);

                    $onlineLotNumber = "ONL-" . ($srcLot['lot_number'] ?? 'LOT') . "-T{$transferId}";
                    $batchNumber = $srcLot['batch_number'] ?? null;
                    $expiryDate = $srcLot['expiry_date'] ?? null;

                    // Insert online_stock_lots (PRESERVING EXACT PHYSICAL LOT COST)
                    $stmtLot = $db->prepare("
                        INSERT INTO online_stock_lots (
                            online_product_id, online_variant_id, lot_number, batch_number,
                            source_lot_id, source_branch_id, unit_cost, selling_price,
                            initial_quantity, remaining_quantity, reserved_quantity,
                            expiry_date, status, created_at
                        ) VALUES (
                            :pid, :vid, :lno, :batch,
                            :src_lid, :src_bid, :cost, :price,
                            :init_q, :rem_q, 0.00,
                            :exp, 'active', NOW()
                        )
                    ");
                    $stmtLot->execute([
                        ':pid'     => $tgtProdId,
                        ':vid'     => $tgtVarId,
                        ':lno'     => $onlineLotNumber,
                        ':batch'   => $batchNumber,
                        ':src_lid' => $srcLotId,
                        ':src_bid' => $sourceBranchId,
                        ':cost'    => $unitCost,
                        ':price'   => $onlinePrice,
                        ':init_q'  => $recQty,
                        ':rem_q'   => $recQty,
                        ':exp'     => $expiryDate,
                    ]);
                    $onlineLotId = (int)$db->lastInsertId();

                    // Read current online inventory balance after credit
                    $balAfter = (float)Database::fetchValue("
                        SELECT quantity FROM online_inventory 
                        WHERE online_product_id = :pid AND (:vid IS NULL AND online_variant_id IS NULL OR online_variant_id = :vid2)
                    ", [':pid' => $tgtProdId, ':vid' => $tgtVarId, ':vid2' => $tgtVarId]);

                    // Append online_inventory_movements
                    $db->prepare("
                        INSERT INTO online_inventory_movements (
                            online_product_id, online_variant_id, lot_id, movement_type,
                            quantity, balance_after, unit_cost, reference_type, reference_id, reference_no,
                            notes, created_by, created_at
                        ) VALUES (
                            :pid, :vid, :lid, 'transfer_in',
                            :q, :bal, :cost, 'stock_transfer', :ref_id, :ref_no,
                            :notes, :uid, NOW()
                        )
                    ")->execute([
                        ':pid'    => $tgtProdId,
                        ':vid'    => $tgtVarId,
                        ':lid'    => $onlineLotId,
                        ':q'      => $recQty,
                        ':bal'    => $balAfter,
                        ':cost'   => $unitCost,
                        ':ref_id' => $transferId,
                        ':ref_no' => $trf['transfer_number'],
                        ':notes'  => "Stock Received from Physical Branch #{$sourceBranchId}",
                        ':uid'    => $userId,
                    ]);
                }

                // 3. If rejected quantity > 0: return stock back to physical branch source lot & inventory
                if ($rejQty > 0) {
                    $db->prepare("
                        UPDATE product_lots 
                        SET remaining_quantity = remaining_quantity + :rq, status = 'active', updated_at = NOW() 
                        WHERE id = :id
                    ")->execute([':rq' => $rejQty, ':id' => $srcLotId]);

                    $db->prepare("
                        UPDATE branch_inventory 
                        SET quantity = quantity + :rq, updated_at = NOW() 
                        WHERE branch_id = :b AND product_id = :p
                    ")->execute([':rq' => $rejQty, ':b' => $sourceBranchId, ':p' => $srcProdId]);

                    $newSrcBal = (float)Database::fetchValue("
                        SELECT quantity FROM branch_inventory WHERE branch_id = :b AND product_id = :p
                    ", [':b' => $sourceBranchId, ':p' => $srcProdId]);

                    $db->prepare("
                        INSERT INTO stock_ledger (
                            branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id, created_at
                        ) VALUES (
                            :b, :p, :lot, 'transfer_in', :q, :bal, :ref, :notes, :uid, NOW()
                        )
                    ")->execute([
                        ':b'     => $sourceBranchId,
                        ':p'     => $srcProdId,
                        ':lot'   => $srcLotId,
                        ':q'     => $rejQty,
                        ':bal'   => $newSrcBal,
                        ':ref'   => $trf['transfer_number'],
                        ':notes' => "Rejected items returned from Online Store. Reason: {$reason}",
                        ':uid'   => $userId,
                    ]);
                }

                // 4. Update line item record
                $db->prepare("
                    UPDATE online_stock_transfer_items SET
                        received_quantity = :rec,
                        shortage_quantity = :short,
                        damage_quantity = :dmg,
                        rejected_quantity = :rej,
                        discrepancy_reason = :reas,
                        target_online_lot_id = :olid
                    WHERE id = :id
                ")->execute([
                    ':rec'   => $recQty,
                    ':short' => $shortQty,
                    ':dmg'   => $dmgQty,
                    ':rej'   => $rejQty,
                    ':reas'  => $reason,
                    ':olid'  => $onlineLotId,
                    ':id'    => $itemId,
                ]);

                $totalReceived += $recQty;
                $totalDiscrepancy += $discrepancySum;
            }

            // Determine final status
            $finalStatus = ($totalDiscrepancy > 0) ? 'partially_received' : 'received';

            $db->prepare("
                UPDATE online_stock_transfers SET
                    status = :st,
                    total_received_quantity = :tot_rec,
                    total_discrepancy_quantity = :tot_disc,
                    received_by = :uid,
                    received_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ")->execute([
                ':st'       => $finalStatus,
                ':tot_rec'  => $totalReceived,
                ':tot_disc' => $totalDiscrepancy,
                ':uid'      => $userId,
                ':id'       => $transferId,
            ]);

            Audit::log('ONLINE_TRANSFER_RECEIVE', 'online_stock_transfers', (string)$transferId, [
                'status' => 'dispatched'
            ], [
                'status' => $finalStatus,
                'total_received_quantity' => $totalReceived,
                'total_discrepancy_quantity' => $totalDiscrepancy,
                'received_by' => $userId,
            ], $userId);

            $db->commit();

            return [
                'success'         => true,
                'id'              => $transferId,
                'transfer_number' => $trf['transfer_number'],
                'status'          => $finalStatus,
                'message'         => "Transfer {$trf['transfer_number']} received successfully with status: {$finalStatus}."
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            Logger::error("Failed receiving online transfer: " . $e->getMessage(), $e);
            return ['success' => false, 'error' => 'Database error receiving transfer: ' . $e->getMessage()];
        }
    }

    /**
     * Cancel / Reject a transfer.
     * Equal full permission for Super Admin, Admin, and Manager.
     */
    public static function cancelTransfer(int $transferId, string $reason, int $userId): array
    {
        if (!OnlineContext::canManageTransfers()) {
            return ['success' => false, 'error' => 'Permission denied: Requires Super Admin, Admin, or Manager role.'];
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $stmtTrf = $db->prepare("SELECT * FROM online_stock_transfers WHERE id = :id FOR UPDATE");
            $stmtTrf->execute([':id' => $transferId]);
            $trf = $stmtTrf->fetch(PDO::FETCH_ASSOC);

            if (!$trf) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Transfer record not found.'];
            }

            if (in_array($trf['status'], ['received', 'partially_received', 'cancelled', 'rejected'], true)) {
                $db->rollBack();
                return ['success' => false, 'error' => "Transfer in '{$trf['status']}' status cannot be cancelled."];
            }

            $sourceBranchId = (int)$trf['source_branch_id'];

            // If already dispatched, revert physical lot and inventory deductions
            if ($trf['status'] === 'dispatched') {
                $stmtItems = $db->prepare("SELECT * FROM online_stock_transfer_items WHERE transfer_id = :id FOR UPDATE");
                $stmtItems->execute([':id' => $transferId]);
                $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

                foreach ($items as $item) {
                    $srcProdId = (int)$item['source_product_id'];
                    $srcLotId  = (int)$item['source_lot_id'];
                    $tgtProdId = (int)$item['target_online_product_id'];
                    $tgtVarId  = !empty($item['target_online_variant_id']) ? (int)$item['target_online_variant_id'] : null;
                    $dispQty   = (float)$item['dispatched_quantity'];

                    // Re-credit physical lot
                    $db->prepare("
                        UPDATE product_lots 
                        SET remaining_quantity = remaining_quantity + :q, status = 'active', updated_at = NOW() 
                        WHERE id = :id
                    ")->execute([':q' => $dispQty, ':id' => $srcLotId]);

                    // Re-credit physical branch inventory
                    $db->prepare("
                        UPDATE branch_inventory 
                        SET quantity = quantity + :q, updated_at = NOW() 
                        WHERE branch_id = :b AND product_id = :p
                    ")->execute([':q' => $dispQty, ':b' => $sourceBranchId, ':p' => $srcProdId]);

                    $newBal = (float)Database::fetchValue("
                        SELECT quantity FROM branch_inventory WHERE branch_id = :b AND product_id = :p
                    ", [':b' => $sourceBranchId, ':p' => $srcProdId]);

                    // Append stock ledger entry
                    $db->prepare("
                        INSERT INTO stock_ledger (
                            branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id, created_at
                        ) VALUES (
                            :b, :p, :lot, 'transfer_in', :q, :bal, :ref, :notes, :uid, NOW()
                        )
                    ")->execute([
                        ':b'     => $sourceBranchId,
                        ':p'     => $srcProdId,
                        ':lot'   => $srcLotId,
                        ':q'     => $dispQty,
                        ':bal'   => $newBal,
                        ':ref'   => $trf['transfer_number'],
                        ':notes' => "Reverted Dispatched Transfer Cancellation. Reason: {$reason}",
                        ':uid'   => $userId,
                    ]);

                    // Relieve in-transit quantity from online_inventory
                    $db->prepare("
                        UPDATE online_inventory 
                        SET in_transit_quantity = GREATEST(0.00, in_transit_quantity - :q), updated_at = NOW() 
                        WHERE online_product_id = :pid AND (:vid IS NULL AND online_variant_id IS NULL OR online_variant_id = :vid2)
                    ")->execute([':q' => $dispQty, ':pid' => $tgtProdId, ':vid' => $tgtVarId, ':vid2' => $tgtVarId]);
                }

                $newStatus = 'rejected';
            } else {
                $newStatus = 'cancelled';
            }

            $db->prepare("
                UPDATE online_stock_transfers SET
                    status = :st,
                    rejected_by = :uid,
                    rejected_at = NOW(),
                    rejection_reason = :reas,
                    updated_at = NOW()
                WHERE id = :id
            ")->execute([
                ':st'   => $newStatus,
                ':uid'  => $userId,
                ':reas' => $reason,
                ':id'   => $transferId,
            ]);

            Audit::log('ONLINE_TRANSFER_CANCEL', 'online_stock_transfers', (string)$transferId, [
                'status' => $trf['status']
            ], [
                'status' => $newStatus,
                'reason' => $reason,
                'rejected_by' => $userId
            ], $userId);

            $db->commit();

            return ['success' => true, 'message' => "Transfer {$trf['transfer_number']} marked as {$newStatus}."];
        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'error' => 'Database error cancelling transfer: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // 4. ONLINE INVENTORY & ONLINE LOT BALANCES
    // =========================================================================

    /**
     * Get aggregate online inventory balances.
     */
    public static function getOnlineInventory(array $filters = []): array
    {
        $db = Database::getInstance()->getConnection();
        $params = [];
        $where = ["p.deleted_at IS NULL"];

        if (!empty($filters['search'])) {
            $searchTerm = '%' . trim($filters['search']) . '%';
            $where[] = "(p.name LIKE :s1 OR p.slug LIKE :s2 OR p.barcode LIKE :s3 OR ov.sku LIKE :s4)";
            $params[':s1'] = $searchTerm;
            $params[':s2'] = $searchTerm;
            $params[':s3'] = $searchTerm;
            $params[':s4'] = $searchTerm;
        }

        $whereClause = implode(' AND ', $where);

        $sql = "
            SELECT p.id AS product_id, p.name AS product_name, p.slug, p.barcode,
                   ov.id AS variant_id, ov.sku AS variant_sku, ov.attribute_summary,
                   COALESCE(inv.quantity, 0.00) AS available_quantity,
                   COALESCE(inv.reserved_quantity, 0.00) AS reserved_quantity,
                   COALESCE(inv.in_transit_quantity, 0.00) AS in_transit_quantity,
                   COALESCE(inv.low_stock_threshold, 5.00) AS low_stock_threshold,
                   COUNT(ol.id) AS active_lots_count
            FROM online_products p
            LEFT JOIN online_product_variants ov ON (p.id = ov.product_id OR p.id = ov.online_product_id) AND ov.deleted_at IS NULL
            LEFT JOIN online_inventory inv ON p.id = inv.online_product_id AND (ov.id IS NULL AND inv.online_variant_id IS NULL OR ov.id = inv.online_variant_id)
            LEFT JOIN online_stock_lots ol ON p.id = ol.online_product_id AND (ov.id IS NULL AND ol.online_variant_id IS NULL OR ov.id = ol.online_variant_id) AND ol.status = 'active' AND ol.remaining_quantity > 0
            WHERE {$whereClause}
            GROUP BY p.id, ov.id
            ORDER BY p.name ASC, ov.id ASC
            LIMIT 250
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get active online stock lots.
     */
    public static function getOnlineLots(array $filters = []): array
    {
        $db = Database::getInstance()->getConnection();
        $params = [];
        $where = ["ol.remaining_quantity > 0"];

        if (!empty($filters['status'])) {
            $where[] = "ol.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $searchTerm = '%' . trim($filters['search']) . '%';
            $where[] = "(ol.lot_number LIKE :s1 OR p.name LIKE :s2 OR ov.sku LIKE :s3 OR b.name LIKE :s4)";
            $params[':s1'] = $searchTerm;
            $params[':s2'] = $searchTerm;
            $params[':s3'] = $searchTerm;
            $params[':s4'] = $searchTerm;
        }

        $whereClause = implode(' AND ', $where);

        $sql = "
            SELECT ol.*,
                   p.name AS product_name, p.slug AS product_slug,
                   ov.sku AS variant_sku, ov.attribute_summary,
                   b.name AS source_branch_name
            FROM online_stock_lots ol
            JOIN online_products p ON ol.online_product_id = p.id
            LEFT JOIN online_product_variants ov ON ol.online_variant_id = ov.id
            LEFT JOIN branches b ON ol.source_branch_id = b.id
            WHERE {$whereClause}
            ORDER BY ol.id DESC
            LIMIT 250
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
