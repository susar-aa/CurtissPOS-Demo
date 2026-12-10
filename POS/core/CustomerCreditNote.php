<?php
/**
 * Curtiss POS - Customer Credit Note Model
 * Handles issuance, validation, atomic redemption, and lifecycle of customer return credit notes.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';

class CustomerCreditNote
{
    /**
     * Create or retrieve a credit note from a sales return
     */
    public static function createCreditNote(array $data, ?PDO $pdo = null): array
    {
        $db = $pdo ?? Database::getInstance()->getConnection();

        try {
            $salesReturnId = (int)($data['sales_return_id'] ?? 0);
            $branchId = (int)($data['branch_id'] ?? 1);
            $customerId = (int)($data['customer_id'] ?? 1);
            $originalSaleId = !empty($data['original_sale_id']) ? (int)$data['original_sale_id'] : null;
            $totalAmount = round((float)($data['total_amount'] ?? 0), 2);
            $notes = !empty($data['notes']) ? trim($data['notes']) : null;
            $createdBy = (int)($data['created_by'] ?? 1);

            if ($salesReturnId <= 0 || $totalAmount <= 0) {
                return ['success' => false, 'message' => 'Invalid sales return ID or zero credit amount.'];
            }

            // Check if credit note already exists for this sales return
            $existing = Database::fetchOne("
                SELECT * FROM customer_credit_notes WHERE sales_return_id = :srid
            ", [':srid' => $salesReturnId]);

            if ($existing) {
                return [
                    'success' => true,
                    'message' => 'Credit note already exists for this return.',
                    'credit_note' => $existing,
                    'credit_note_id' => (int)$existing['id'],
                    'credit_note_no' => $existing['credit_note_no']
                ];
            }

            // Generate credit note number: reuse return_no if passed, or fetch return_no
            $creditNoteNo = !empty($data['credit_note_no']) ? trim($data['credit_note_no']) : null;
            if (empty($creditNoteNo)) {
                $sr = Database::fetchOne("SELECT return_no FROM sales_returns WHERE id = :id", [':id' => $salesReturnId]);
                $creditNoteNo = $sr ? $sr['return_no'] : ('RET-' . sprintf('%04d', $salesReturnId));
            }

            $stmt = $db->prepare("
                INSERT INTO customer_credit_notes (
                    credit_note_no, sales_return_id, branch_id, customer_id, original_sale_id,
                    total_amount, redeemed_amount, remaining_balance, status, notes, created_by
                ) VALUES (
                    :credit_note_no, :sales_return_id, :branch_id, :customer_id, :original_sale_id,
                    :total_amount, 0.00, :remaining_balance, 'available', :notes, :created_by
                )
            ");

            $stmt->execute([
                ':credit_note_no'   => $creditNoteNo,
                ':sales_return_id'  => $salesReturnId,
                ':branch_id'        => $branchId,
                ':customer_id'      => $customerId,
                ':original_sale_id' => $originalSaleId,
                ':total_amount'     => $totalAmount,
                ':remaining_balance'=> $totalAmount,
                ':notes'            => $notes,
                ':created_by'       => $createdBy
            ]);

            $creditNoteId = (int)$db->lastInsertId();

            Audit::log('CREDIT_NOTE_CREATED', 'returns', (string)$creditNoteId, null, [
                'credit_note_no'   => $creditNoteNo,
                'sales_return_id'  => $salesReturnId,
                'total_amount'     => $totalAmount,
                'branch_id'        => $branchId
            ]);

            $created = Database::fetchOne("SELECT * FROM customer_credit_notes WHERE id = :id", [':id' => $creditNoteId]);

            return [
                'success' => true,
                'message' => 'Credit note generated successfully.',
                'credit_note' => $created,
                'credit_note_id' => $creditNoteId,
                'credit_note_no' => $creditNoteNo
            ];

        } catch (Throwable $e) {
            Logger::error("Failed to create credit note: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => "Credit Note Error: " . $e->getMessage()];
        }
    }

    /**
     * Look up credit note by barcode / note number
     */
    public static function getByNoteNo(string $creditNoteNo, ?int $branchId = null): ?array
    {
        $creditNoteNo = trim($creditNoteNo);
        if (empty($creditNoteNo)) {
            return null;
        }

        $params = [':no1' => $creditNoteNo, ':no2' => $creditNoteNo];
        $branchSql = "";
        if ($branchId !== null && $branchId > 0) {
            $branchSql = " AND ccn.branch_id = :branch_id";
            $params[':branch_id'] = $branchId;
        }

        $sql = "
            SELECT 
                ccn.*,
                COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                COALESCE(c.phone, '') AS customer_phone,
                sr.return_no,
                sr.created_at AS return_date,
                s.invoice_no AS original_invoice_no,
                b.name AS branch_name
            FROM customer_credit_notes ccn
            JOIN sales_returns sr ON ccn.sales_return_id = sr.id
            LEFT JOIN customers c ON ccn.customer_id = c.id
            LEFT JOIN sales s ON ccn.original_sale_id = s.id
            LEFT JOIN branches b ON ccn.branch_id = b.id
            WHERE (ccn.credit_note_no = :no1 OR sr.return_no = :no2)
            {$branchSql}
            LIMIT 1
        ";

        return Database::fetchOne($sql, $params);
    }

    /**
     * Validate credit note for POS redemption
     */
    public static function validateForRedemption(string $creditNoteNo, int $branchId, float $requestedAmount = 0.00): array
    {
        $note = self::getByNoteNo($creditNoteNo, null);

        if (!$note) {
            return [
                'success' => false,
                'valid' => false,
                'message' => "Credit note '{$creditNoteNo}' not found."
            ];
        }

        // Branch isolation check
        if ((int)$note['branch_id'] !== $branchId) {
            return [
                'success' => false,
                'valid' => false,
                'message' => "Credit note '{$creditNoteNo}' was issued at {$note['branch_name']}. It cannot be redeemed at this branch.",
                'note' => $note
            ];
        }

        if ($note['status'] === 'cancelled') {
            return [
                'success' => false,
                'valid' => false,
                'message' => "Credit note '{$creditNoteNo}' has been cancelled.",
                'note' => $note
            ];
        }

        if ($note['status'] === 'fully_redeemed' || (float)$note['remaining_balance'] <= 0.001) {
            return [
                'success' => false,
                'valid' => false,
                'message' => "Credit note '{$creditNoteNo}' has already been fully redeemed (Balance: LKR 0.00).",
                'note' => $note
            ];
        }

        $remaining = (float)$note['remaining_balance'];

        if ($requestedAmount > 0.00 && $requestedAmount > ($remaining + 0.001)) {
            return [
                'success' => false,
                'valid' => false,
                'message' => "Requested redemption amount (LKR " . number_format($requestedAmount, 2) . ") exceeds available credit balance (LKR " . number_format($remaining, 2) . ").",
                'note' => $note
            ];
        }

        return [
            'success' => true,
            'valid' => true,
            'message' => 'Credit note is valid and available for redemption.',
            'note' => $note,
            'remaining_balance' => $remaining,
            'available_balance' => $remaining,
            'credit_note_id' => (int)$note['id'],
            'credit_note_no' => $note['credit_note_no']
        ];
    }

    /**
     * Redeem credit note atomically within a transaction
     */
    public static function redeem(
        int $creditNoteId,
        int $saleId,
        float $amount,
        int $userId,
        int $branchId,
        ?int $paymentId = null,
        ?PDO $pdo = null
    ): array {
        $db = $pdo ?? Database::getInstance()->getConnection();
        $amount = round($amount, 2);

        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Redemption amount must be greater than zero.'];
        }

        // Row lock credit note
        $stmtLock = $db->prepare("
            SELECT * FROM customer_credit_notes 
            WHERE id = :id AND branch_id = :branch_id 
            FOR UPDATE
        ");
        $stmtLock->execute([':id' => $creditNoteId, ':branch_id' => $branchId]);
        $note = $stmtLock->fetch(PDO::FETCH_ASSOC);

        if (!$note) {
            return ['success' => false, 'message' => 'Credit note record not found or inaccessible for this branch.'];
        }

        if ($note['status'] === 'cancelled') {
            return ['success' => false, 'message' => 'Cannot redeem a cancelled credit note.'];
        }

        $currentBalance = (float)$note['remaining_balance'];

        if ($amount > ($currentBalance + 0.001)) {
            return [
                'success' => false,
                'message' => "Redemption amount (LKR " . number_format($amount, 2) . ") exceeds available credit balance (LKR " . number_format($currentBalance, 2) . ")."
            ];
        }

        $newRedeemed = round((float)$note['redeemed_amount'] + $amount, 2);
        $newRemaining = round($currentBalance - $amount, 2);
        $newStatus = ($newRemaining <= 0.001) ? 'fully_redeemed' : 'partially_redeemed';

        // Update credit note record
        $stmtUpd = $db->prepare("
            UPDATE customer_credit_notes 
            SET redeemed_amount = :redeemed,
                remaining_balance = :remaining,
                status = :status,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");
        $stmtUpd->execute([
            ':redeemed'  => $newRedeemed,
            ':remaining' => $newRemaining,
            ':status'    => $newStatus,
            ':id'        => $creditNoteId
        ]);

        // Insert into customer_credit_redemptions
        $stmtRed = $db->prepare("
            INSERT INTO customer_credit_redemptions (
                credit_note_id, sale_id, payment_id, branch_id,
                redeemed_amount, previous_balance, balance_after, user_id
            ) VALUES (
                :credit_note_id, :sale_id, :payment_id, :branch_id,
                :redeemed_amount, :previous_balance, :balance_after, :user_id
            )
        ");
        $stmtRed->execute([
            ':credit_note_id'   => $creditNoteId,
            ':sale_id'          => $saleId,
            ':payment_id'       => $paymentId,
            ':branch_id'        => $branchId,
            ':redeemed_amount'  => $amount,
            ':previous_balance' => $currentBalance,
            ':balance_after'    => $newRemaining,
            ':user_id'          => $userId
        ]);

        $redemptionId = (int)$db->lastInsertId();

        Audit::log('CREDIT_NOTE_REDEEMED', 'pos', (string)$creditNoteId, [
            'previous_balance' => $currentBalance,
            'status'           => $note['status']
        ], [
            'redeemed_amount'  => $amount,
            'balance_after'    => $newRemaining,
            'status'           => $newStatus,
            'sale_id'          => $saleId,
            'redemption_id'    => $redemptionId
        ]);

        return [
            'success'          => true,
            'message'          => 'Credit note redeemed successfully.',
            'redemption_id'    => $redemptionId,
            'redeemed_amount'  => $amount,
            'previous_balance' => $currentBalance,
            'remaining_balance'=> $newRemaining,
            'status'           => $newStatus
        ];
    }

    /**
     * Restore redeemed credit notes when an invoice is cancelled / reversed
     */
    public static function restoreOnSaleCancel(int $saleId, int $userId, ?PDO $pdo = null): array
    {
        $db = $pdo ?? Database::getInstance()->getConnection();

        $redemptions = Database::fetchAll("
            SELECT * FROM customer_credit_redemptions WHERE sale_id = :sale_id FOR UPDATE
        ", [':sale_id' => $saleId]);

        if (empty($redemptions)) {
            return ['success' => true, 'restored_count' => 0];
        }

        $restoredCount = 0;
        foreach ($redemptions as $red) {
            $noteId = (int)$red['credit_note_id'];
            $refundAmt = (float)$red['redeemed_amount'];

            $note = Database::fetchOne("
                SELECT * FROM customer_credit_notes WHERE id = :id FOR UPDATE
            ", [':id' => $noteId]);

            if ($note) {
                $currRemaining = (float)$note['remaining_balance'];
                $currRedeemed = (float)$note['redeemed_amount'];

                $newRemaining = round(min((float)$note['total_amount'], $currRemaining + $refundAmt), 2);
                $newRedeemed = round(max(0.00, $currRedeemed - $refundAmt), 2);
                $newStatus = ($newRedeemed <= 0.001) ? 'available' : 'partially_redeemed';

                $db->prepare("
                    UPDATE customer_credit_notes 
                    SET redeemed_amount = :redeemed,
                        remaining_balance = :remaining,
                        status = :status,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id
                ")->execute([
                    ':redeemed'  => $newRedeemed,
                    ':remaining' => $newRemaining,
                    ':status'    => $newStatus,
                    ':id'        => $noteId
                ]);

                Audit::log('CREDIT_NOTE_RESTORED', 'pos', (string)$noteId, [
                    'remaining_balance' => $currRemaining,
                    'status'            => $note['status']
                ], [
                    'restored_amount'   => $refundAmt,
                    'remaining_balance' => $newRemaining,
                    'status'            => $newStatus,
                    'sale_id'           => $saleId
                ]);

                $restoredCount++;
            }
        }

        $db->prepare("DELETE FROM customer_credit_redemptions WHERE sale_id = :sale_id")->execute([':sale_id' => $saleId]);

        return ['success' => true, 'restored_count' => $restoredCount];
    }

    /**
     * Get detailed receipt printing data for a credit note / return note
     */
    public static function getReceiptData(int $creditNoteIdOrReturnId, bool $isReturnId = false): ?array
    {
        $field = $isReturnId ? 'ccn.sales_return_id' : 'ccn.id';
        $note = Database::fetchOne("
            SELECT 
                ccn.*,
                COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                COALESCE(c.phone, '') AS customer_phone,
                sr.return_no,
                sr.created_at AS return_date,
                sr.notes AS return_notes,
                s.invoice_no AS original_invoice_no,
                s.created_at AS original_invoice_date,
                COALESCE(u.full_name, u.username) AS created_by_name,
                b.name AS branch_name
            FROM customer_credit_notes ccn
            JOIN sales_returns sr ON ccn.sales_return_id = sr.id
            LEFT JOIN customers c ON ccn.customer_id = c.id
            LEFT JOIN sales s ON ccn.original_sale_id = s.id
            LEFT JOIN users u ON ccn.created_by = u.id
            LEFT JOIN branches b ON ccn.branch_id = b.id
            WHERE {$field} = :id
            LIMIT 1
        ", [':id' => $creditNoteIdOrReturnId]);

        if (!$note) {
            return null;
        }

        // Fetch returned items
        $items = Database::fetchAll("
            SELECT 
                sri.*,
                p.name AS product_name,
                p.sku,
                p.barcode,
                pl.batch_number
            FROM sales_return_items sri
            JOIN products p ON sri.product_id = p.id
            LEFT JOIN product_lots pl ON sri.lot_id = pl.id
            WHERE sri.sales_return_id = :srid
            ORDER BY sri.id ASC
        ", [':srid' => (int)$note['sales_return_id']]);

        // Fetch redemption history
        $redemptions = Database::fetchAll("
            SELECT 
                ccr.*,
                s.invoice_no AS sale_invoice_no,
                COALESCE(u.full_name, u.username) AS cashier_name
            FROM customer_credit_redemptions ccr
            JOIN sales s ON ccr.sale_id = s.id
            LEFT JOIN users u ON ccr.user_id = u.id
            WHERE ccr.credit_note_id = :cnid
            ORDER BY ccr.id DESC
        ", [':cnid' => (int)$note['id']]);

        return [
            'note'         => $note,
            'credit_note'  => $note,
            'items'        => $items,
            'return_items' => $items,
            'redemptions'  => $redemptions
        ];
    }

    /**
     * Search and list credit notes for Return Management with server-side pagination
     */
    public static function listCreditNotes(array $filters, int $page = 1, int $limit = 25): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['branch_id'])) {
            $where[] = "ccn.branch_id = :branch_id";
            $params[':branch_id'] = (int)$filters['branch_id'];
        }

        if (!empty($filters['status']) && in_array($filters['status'], ['available', 'partially_redeemed', 'fully_redeemed', 'cancelled'])) {
            $where[] = "ccn.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = "DATE(ccn.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "DATE(ccn.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        if (!empty($filters['search'])) {
            $q = trim($filters['search']);
            $like = '%' . $q . '%';
            $where[] = "(
                ccn.credit_note_no LIKE :s1 OR
                sr.return_no LIKE :s2 OR
                c.name LIKE :s3 OR
                c.phone LIKE :s4 OR
                s.invoice_no LIKE :s5 OR
                CAST(ccn.total_amount AS CHAR) LIKE :s6 OR
                CAST(ccn.remaining_balance AS CHAR) LIKE :s7
            )";
            for ($i = 1; $i <= 7; $i++) {
                $params[":s{$i}"] = $like;
            }
        }

        $whereClause = implode(" AND ", $where);

        $countRow = Database::fetchOne("
            SELECT COUNT(*) AS total
            FROM customer_credit_notes ccn
            JOIN sales_returns sr ON ccn.sales_return_id = sr.id
            LEFT JOIN customers c ON ccn.customer_id = c.id
            LEFT JOIN sales s ON ccn.original_sale_id = s.id
            WHERE {$whereClause}
        ", $params);

        $totalRecords = (int)($countRow['total'] ?? 0);
        $offset = max(0, ($page - 1) * $limit);

        $rows = Database::fetchAll("
            SELECT 
                ccn.*,
                COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                COALESCE(c.phone, '') AS customer_phone,
                sr.return_no,
                sr.created_at AS return_date,
                s.invoice_no AS original_invoice_no,
                b.name AS branch_name,
                COALESCE(u.full_name, u.username) AS created_by_name
            FROM customer_credit_notes ccn
            JOIN sales_returns sr ON ccn.sales_return_id = sr.id
            LEFT JOIN customers c ON ccn.customer_id = c.id
            LEFT JOIN sales s ON ccn.original_sale_id = s.id
            LEFT JOIN branches b ON ccn.branch_id = b.id
            LEFT JOIN users u ON ccn.created_by = u.id
            WHERE {$whereClause}
            ORDER BY ccn.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ", $params);

        return [
            'items'        => $rows,
            'data'         => $rows,
            'total'        => $totalRecords,
            'page'         => $page,
            'limit'        => $limit,
            'total_pages'  => ceil($totalRecords / max(1, $limit))
        ];
    }
}
