<?php
/**
 * Curtiss POS - Gift Voucher Management Core Component (Stage 7 & CURTISS_MASTER_RULES Enforced)
 * Manages gift voucher creation, validation, single-use redemption logic,
 * soft-delete Trash Bin & restore lifecycle, double-entry GL accounting,
 * and presentation-layer Special User masking.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/MaskingHelper.php';
require_once __DIR__ . '/Accounting.php';

class GiftVoucher
{
    /**
     * Create/Issue a new Gift Voucher (Super Admin, Admin, Manager)
     * Automatically integrates with double-entry Accounting & BusinessDay cash movements.
     */
    public static function createVoucher(float $amount, string $expiryDate, ?string $notes = null, ?int $userId = null, string $paymentMethod = 'Cash Drawer', ?int $bankAccountId = null): array
    {
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Voucher amount must be greater than zero.'];
        }

        if (empty($expiryDate) || strtotime($expiryDate) < strtotime(date('Y-m-d'))) {
            return ['success' => false, 'message' => 'Expiry date must be today or in the future.'];
        }

        try {
            $userId = $userId ?? ($_SESSION['user_id'] ?? 1);
            $branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
            $voucherCode = 'GV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

            $sql = "
                INSERT INTO gift_vouchers (voucher_code, amount, payment_method, bank_account_id, issue_date, expiry_date, status, created_by, notes)
                VALUES (:voucher_code, :amount, :payment_method, :bank_account_id, :issue_date, :expiry_date, 'active', :created_by, :notes)
            ";

            Database::execute($sql, [
                ':voucher_code'    => $voucherCode,
                ':amount'          => $amount,
                ':payment_method'  => $paymentMethod,
                ':bank_account_id' => $bankAccountId,
                ':issue_date'      => date('Y-m-d'),
                ':expiry_date'     => $expiryDate,
                ':created_by'      => $userId,
                ':notes'           => $notes
            ]);

            $voucherId = (int)Database::lastInsertId();

            // Record drawer movement if cash method
            if (in_array($paymentMethod, ['Cash Drawer', 'Cash in Hand'], true)) {
                try {
                    require_once __DIR__ . '/BusinessDay.php';
                    $activeDay = BusinessDay::getOrCreateActiveDay($branchId, $userId, true);
                    if ($activeDay) {
                        BusinessDay::recordDrawerMovement([
                            'business_day_id' => (int)$activeDay['id'],
                            'branch_id'       => $branchId,
                            'movement_type'   => 'voucher_sale',
                            'source_type'     => 'gift_vouchers',
                            'source_id'       => $voucherId,
                            'amount'          => $amount,
                            'direction'       => 'in',
                            'reason'          => "Gift Voucher Issuance ({$voucherCode})",
                            'user_id'         => $userId
                        ]);
                    }
                } catch (Throwable $e) {
                    Logger::warning("Could not record drawer movement for voucher {$voucherCode}: " . $e->getMessage());
                }
            }

            // Post double-entry GL journal
            $acctRes = Accounting::postVoucherIssuance($voucherId, $paymentMethod, $bankAccountId);
            if (empty($acctRes['success'])) {
                Logger::warning("Voucher #{$voucherId} journal posting warning: " . json_encode($acctRes));
            }

            Audit::log('VOUCHER_CREATED', 'vouchers', (string)$voucherId, null, [
                'voucher_code'   => $voucherCode,
                'amount'         => $amount,
                'payment_method' => $paymentMethod,
                'expiry_date'    => $expiryDate
            ]);

            return [
                'success'      => true,
                'message'      => "Gift Voucher {$voucherCode} issued successfully.",
                'voucher_id'   => $voucherId,
                'voucher_code' => $voucherCode,
                'amount'       => $amount,
                'expiry_date'  => $expiryDate
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to create gift voucher: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error issuing gift voucher: ' . $e->getMessage()];
        }
    }

    /**
     * Validate gift voucher code during POS payment
     */
    public static function validateVoucher(string $code, float $payableTotal = 0.00): array
    {
        $code = trim($code);
        if (empty($code)) {
            return ['valid' => false, 'message' => 'Please enter a valid gift voucher barcode.'];
        }

        try {
            $voucher = Database::fetchOne("
                SELECT * FROM gift_vouchers WHERE voucher_code = :code AND deleted_at IS NULL
            ", [':code' => $code]);

            if (!$voucher) {
                return ['valid' => false, 'message' => 'Gift voucher code not found.'];
            }

            if ($voucher['status'] === 'redeemed') {
                return ['valid' => false, 'message' => "Gift voucher {$code} has already been redeemed."];
            }

            if ($voucher['status'] === 'cancelled') {
                return ['valid' => false, 'message' => "Gift voucher {$code} has been cancelled."];
            }

            if ($voucher['status'] !== 'active') {
                return ['valid' => false, 'message' => "Gift voucher {$code} is not active."];
            }

            if (strtotime($voucher['expiry_date']) < strtotime(date('Y-m-d'))) {
                // Update status to expired if overdue
                Database::execute("UPDATE gift_vouchers SET status = 'expired' WHERE id = :id", [':id' => $voucher['id']]);
                return ['valid' => false, 'message' => "Gift voucher {$code} expired on {$voucher['expiry_date']}."];
            }

            $voucherAmount = (float)$voucher['amount'];

            // Rule: No partial voucher use & prevent invalid overpayment if voucher > total
            if ($payableTotal > 0 && $voucherAmount > $payableTotal) {
                return [
                    'valid'   => false, 
                    'message' => "Voucher value (LKR " . number_format($voucherAmount, 2) . ") exceeds total payable (LKR " . number_format($payableTotal, 2) . "). Partial voucher usage is not permitted."
                ];
            }

            return [
                'valid'   => true,
                'voucher' => [
                    'id'           => (int)$voucher['id'],
                    'voucher_code' => $voucher['voucher_code'],
                    'amount'       => $voucherAmount,
                    'expiry_date'  => $voucher['expiry_date']
                ],
                'message' => 'Gift voucher validated successfully.'
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to validate voucher: " . $e->getMessage(), $e);
            return ['valid' => false, 'message' => 'Error validating gift voucher: ' . $e->getMessage()];
        }
    }

    /**
     * Fetch paginated list of gift vouchers
     * Whitelisted limits [25, 50, 75, 100, 500], universal multi-column search,
     * Trash Bin view (view=deleted), and Special User presentation masking.
     */
    public static function all(array $filters = [], int $page = 1, int $limit = 25): array
    {
        $allowedLimits = [25, 50, 75, 100, 500];
        if (!in_array($limit, $allowedLimits, true)) {
            $limit = 25;
        }

        try {
            $where = [];
            $params = [];

            // Trash Bin vs Active view
            $isTrashView = !empty($filters['view']) && $filters['view'] === 'deleted';
            if ($isTrashView) {
                $where[] = "gv.deleted_at IS NOT NULL";
            } else {
                $where[] = "gv.deleted_at IS NULL";
            }

            if (!empty($filters['status'])) {
                $where[] = "gv.status = :status";
                $params[':status'] = $filters['status'];
            }

            // Universal multi-column search across every displayed data column
            if (!empty($filters['search'])) {
                $search = trim($filters['search']);
                $cleanSearch = ltrim($search, '#');
                $searchTerm = '%' . $search . '%';
                $cleanSearchTerm = '%' . $cleanSearch . '%';

                $where[] = "(
                    gv.voucher_code LIKE :s1
                    OR CAST(gv.id AS CHAR) = :s2
                    OR u.username LIKE :s3
                    OR u.full_name LIKE :s4
                    OR gv.notes LIKE :s5
                    OR s.invoice_no LIKE :s6
                    OR s_issued.invoice_no LIKE :s15
                    OR CAST(gv.amount AS CHAR) LIKE :s7
                    OR CONCAT('LKR ', FORMAT(gv.amount, 2)) LIKE :s8
                    OR FORMAT(gv.amount, 2) LIKE :s9
                    OR CAST(gv.issue_date AS CHAR) LIKE :s10
                    OR CAST(gv.expiry_date AS CHAR) LIKE :s11
                    OR gv.status LIKE :s12
                    OR gv.payment_method LIKE :s13
                    OR CAST(gv.id AS CHAR) LIKE :s14
                )";

                $params[':s1']  = $searchTerm;
                $params[':s2']  = $cleanSearch;
                $params[':s3']  = $searchTerm;
                $params[':s4']  = $searchTerm;
                $params[':s5']  = $searchTerm;
                $params[':s6']  = $searchTerm;
                $params[':s7']  = $searchTerm;
                $params[':s8']  = $searchTerm;
                $params[':s9']  = $searchTerm;
                $params[':s10'] = $searchTerm;
                $params[':s11'] = $searchTerm;
                $params[':s12'] = $searchTerm;
                $params[':s13'] = $searchTerm;
                $params[':s14'] = $cleanSearchTerm;
                $params[':s15'] = $searchTerm;
            }

            $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            $countRow = Database::fetchOne("
                SELECT COUNT(*) AS total 
                FROM gift_vouchers gv 
                LEFT JOIN users u ON gv.created_by = u.id 
                LEFT JOIN sales s ON gv.redeemed_sale_id = s.id 
                LEFT JOIN sales s_issued ON gv.sale_id = s_issued.id
                $whereSql
            ", $params);
            $totalItems = (int)($countRow['total'] ?? 0);
            $offset = ($page - 1) * $limit;

            $items = Database::fetchAll("
                SELECT gv.*, u.full_name AS creator_name, s.invoice_no AS redeemed_invoice_no, s_issued.invoice_no AS issued_invoice_no
                FROM gift_vouchers gv
                LEFT JOIN users u ON gv.created_by = u.id
                LEFT JOIN sales s ON gv.redeemed_sale_id = s.id
                LEFT JOIN sales s_issued ON gv.sale_id = s_issued.id
                $whereSql
                ORDER BY gv.id DESC
                LIMIT $limit OFFSET $offset
            ", $params);

            // Special User presentation-layer masking
            if (Auth::isSpecialUser()) {
                foreach ($items as &$item) {
                    if (isset($item['amount'])) {
                        $vDate = $item['created_at'] ?? $item['issue_date'] ?? null;
                        $item['amount'] = MaskingHelper::maskValue((float)$item['amount'], false, $vDate);
                    }
                }
            }

            return [
                'items'      => $items,
                'totalItems' => $totalItems,
                'page'       => $page,
                'limit'      => $limit,
                'totalPages' => max(1, ceil($totalItems / $limit))
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch vouchers list: " . $e->getMessage(), $e);
            return ['items' => [], 'totalItems' => 0, 'page' => 1, 'limit' => $limit, 'totalPages' => 1];
        }
    }

    /**
     * Get Overall Gift Voucher Summary Statistics
     */
    public static function getSummaryStats(): array
    {
        try {
            $todayDate = MaskingHelper::getTodayDate();
            $row = Database::fetchOne("
                SELECT 
                    COUNT(*) AS total_vouchers,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_vouchers,
                    COALESCE(SUM(CASE WHEN status = 'active' THEN amount ELSE 0 END), 0.00) AS active_amount,
                    COALESCE(SUM(CASE WHEN status = 'active' AND DATE(created_at) = :today_date THEN amount ELSE 0 END), 0.00) AS today_active_amount,
                    SUM(CASE WHEN status = 'redeemed' THEN 1 ELSE 0 END) AS redeemed_vouchers,
                    COALESCE(SUM(CASE WHEN status = 'redeemed' THEN amount ELSE 0 END), 0.00) AS redeemed_amount,
                    COALESCE(SUM(CASE WHEN status = 'redeemed' AND DATE(updated_at) = :today_date THEN amount ELSE 0 END), 0.00) AS today_redeemed_amount,
                    SUM(CASE WHEN status IN ('expired', 'cancelled') THEN 1 ELSE 0 END) AS expired_vouchers
                FROM gift_vouchers
                WHERE deleted_at IS NULL
            ", [':today_date' => $todayDate]);

            $stats = $row ?: [
                'total_vouchers'    => 0,
                'active_vouchers'   => 0,
                'active_amount'     => 0.00,
                'redeemed_vouchers' => 0,
                'redeemed_amount'   => 0.00,
                'expired_vouchers'  => 0
            ];

            if (Auth::isSpecialUser()) {
                $stats['active_amount']   = MaskingHelper::maskTotalWithToday((float)$stats['active_amount'], (float)($row['today_active_amount'] ?? 0));
                $stats['redeemed_amount'] = MaskingHelper::maskTotalWithToday((float)$stats['redeemed_amount'], (float)($row['today_redeemed_amount'] ?? 0));
            }

            return $stats;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch gift voucher summary stats: " . $e->getMessage(), $e);
            return [
                'total_vouchers'    => 0,
                'active_vouchers'   => 0,
                'active_amount'     => 0.00,
                'redeemed_vouchers' => 0,
                'redeemed_amount'   => 0.00,
                'expired_vouchers'  => 0
            ];
        }
    }

    /**
     * Cancel an active gift voucher
     */
    public static function cancelVoucher(int $id): array
    {
        try {
            $voucher = Database::fetchOne("SELECT * FROM gift_vouchers WHERE id = :id AND deleted_at IS NULL", [':id' => $id]);
            if (!$voucher) {
                return ['success' => false, 'message' => 'Gift voucher not found.'];
            }
            if ($voucher['status'] !== 'active') {
                return ['success' => false, 'message' => "Cannot cancel voucher with status '{$voucher['status']}'."];
            }

            Database::execute("UPDATE gift_vouchers SET status = 'cancelled' WHERE id = :id", [':id' => $id]);
            Accounting::postVoucherCancellation($id);

            Audit::log('VOUCHER_CANCELLED', 'vouchers', (string)$id, $voucher, ['status' => 'cancelled']);

            return ['success' => true, 'message' => "Gift Voucher {$voucher['voucher_code']} cancelled successfully."];
        } catch (Throwable $e) {
            Logger::error("Failed to cancel gift voucher #{$id}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error cancelling voucher: ' . $e->getMessage()];
        }
    }

    /**
     * Soft-delete a gift voucher (Move to Trash Bin)
     */
    public static function delete(int $id): array
    {
        try {
            $voucher = Database::fetchOne("SELECT * FROM gift_vouchers WHERE id = :id AND deleted_at IS NULL", [':id' => $id]);
            if (!$voucher) {
                return ['success' => false, 'message' => 'Gift voucher not found.'];
            }
            if ($voucher['status'] === 'redeemed') {
                return ['success' => false, 'message' => 'Redeemed gift vouchers cannot be deleted.'];
            }

            Database::execute("UPDATE gift_vouchers SET deleted_at = NOW(), status = 'cancelled' WHERE id = :id", [':id' => $id]);
            Accounting::postVoucherCancellation($id);

            Audit::log('VOUCHER_DELETED', 'vouchers', (string)$id, ['status' => $voucher['status']], ['deleted_at' => date('Y-m-d H:i:s'), 'status' => 'cancelled']);

            return ['success' => true, 'message' => "Gift voucher {$voucher['voucher_code']} moved to Trash Bin."];
        } catch (Throwable $e) {
            Logger::error("Failed to delete voucher #{$id}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while deleting voucher: ' . $e->getMessage()];
        }
    }

    /**
     * Restore soft-deleted gift voucher from Trash Bin
     */
    public static function restore(int $id): array
    {
        try {
            $voucher = Database::fetchOne("SELECT * FROM gift_vouchers WHERE id = :id AND deleted_at IS NOT NULL", [':id' => $id]);
            if (!$voucher) {
                return ['success' => false, 'message' => 'Deleted gift voucher not found.'];
            }

            Database::execute("UPDATE gift_vouchers SET deleted_at = NULL, status = 'active' WHERE id = :id", [':id' => $id]);
            Accounting::postVoucherIssuance($id, $voucher['payment_method'] ?? 'Cash Drawer', !empty($voucher['bank_account_id']) ? (int)$voucher['bank_account_id'] : null);

            Audit::log('VOUCHER_RESTORED', 'vouchers', (string)$id, ['deleted_at' => $voucher['deleted_at']], ['deleted_at' => null, 'status' => 'active']);

            return ['success' => true, 'message' => "Gift voucher {$voucher['voucher_code']} restored successfully."];
        } catch (Throwable $e) {
            Logger::error("Failed to restore voucher #{$id}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while restoring voucher: ' . $e->getMessage()];
        }
    }
}
