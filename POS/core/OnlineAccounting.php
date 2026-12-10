<?php
/**
 * Curtiss POS - Online Store Accounting & Double-Entry Financial Engine
 * Stage 09: Online Store Chart of Accounts, Journals, Reconciliations & Dedicated Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/OnlineContext.php';

class OnlineAccounting
{
    // -------------------------------------------------------------------------
    // STANDARD SYSTEM COA CODES
    // -------------------------------------------------------------------------
    const CODE_CASH_CLEARING             = '1010';
    const CODE_BANK_OPERATIONS           = '1020';
    const CODE_GATEWAY_CLEARING          = '1021';
    const CODE_COD_CLEARING              = '1022';
    const CODE_KOKO_CLEARING             = '1023';
    const CODE_BANK_DEPOSIT_CLEARING     = '1024';
    const CODE_ACCOUNTS_RECEIVABLE       = '1040';
    const CODE_INVENTORY_ASSET           = '1200';
    const CODE_DAMAGED_LOSS              = '1250';
    const CODE_REFUND_LIABILITY          = '2010';
    const CODE_COURIER_PAYABLE           = '2020';
    const CODE_UNEARNED_REVENUE          = '2030';
    const CODE_RETAINED_EARNINGS         = '3010';
    const CODE_SALES_REVENUE             = '4010';
    const CODE_DELIVERY_REVENUE          = '4020';
    const CODE_RETURNS_ALLOWANCES        = '4030';
    const CODE_COGS                      = '5010';
    const CODE_INVENTORY_SHRINKAGE       = '5020';
    const CODE_PROMOTIONAL_DISCOUNTS     = '5030';
    const CODE_PACKAGING_EXPENSE         = '5110';
    const CODE_COURIER_FEES_EXPENSE      = '5120';
    const CODE_GATEWAY_FEES_EXPENSE      = '5130';
    const CODE_MARKETING_EXPENSE         = '5140';
    const CODE_HOSTING_EXPENSE           = '5150';
    const CODE_GENERAL_ADMIN_EXPENSE     = '5160';

    // -------------------------------------------------------------------------
    // 1. CHART OF ACCOUNTS RESOLUTION & QUERIES
    // -------------------------------------------------------------------------

    public static function getAccountByCode(string $code): ?array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `online_coa` WHERE `account_code` = :code LIMIT 1");
        $stmt->execute([':code' => trim($code)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function getAccountIdByCode(string $code): int
    {
        $acc = self::getAccountByCode($code);
        if (!$acc) {
            throw new RuntimeException("Online COA account code '{$code}' not found.");
        }
        return (int)$acc['id'];
    }

    public static function getAllAccounts(bool $activeOnly = true): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT * FROM `online_coa`" . ($activeOnly ? " WHERE `status` = 'active'" : "") . " ORDER BY `account_code` ASC";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function resolvePaymentClearingAccount(string $method): string
    {
        $m = strtolower(trim($method));
        return match ($m) {
            'cod'           => self::CODE_COD_CLEARING,
            'bank_transfer' => self::CODE_BANK_DEPOSIT_CLEARING,
            'koko'          => self::CODE_KOKO_CLEARING,
            'card', 'gateway', 'online' => self::CODE_GATEWAY_CLEARING,
            default         => self::CODE_GATEWAY_CLEARING
        };
    }

    // -------------------------------------------------------------------------
    // 2. DOUBLE-ENTRY JOURNAL ENGINE (POSTING & CONTROLLED REVERSAL)
    // -------------------------------------------------------------------------

    /**
     * Create a balanced double-entry journal entry atomically.
     * Enforces SUM(debit) == SUM(credit).
     */
    public static function createJournalEntry(array $entryData, array $lines, string $actor = 'Staff'): array
    {
        if (count($lines) < 2) {
            return ['success' => false, 'message' => 'Journal entry requires at least 2 lines (debit and credit).'];
        }

        $totalDebit = 0.00;
        $totalCredit = 0.00;
        $cleanLines = [];

        foreach ($lines as $ln) {
            $code = trim((string)($ln['account_code'] ?? ''));
            $accId = (int)($ln['account_id'] ?? 0);

            if ($accId <= 0 && $code !== '') {
                $acc = self::getAccountByCode($code);
                if ($acc) {
                    $accId = (int)$acc['id'];
                }
            } elseif ($accId > 0 && $code === '') {
                $db = Database::getInstance()->getConnection();
                $cStmt = $db->prepare("SELECT `account_code` FROM `online_coa` WHERE `id` = :id LIMIT 1");
                $cStmt->execute([':id' => $accId]);
                $code = (string)($cStmt->fetchColumn() ?: '');
            }

            if ($accId <= 0 || $code === '') {
                return ['success' => false, 'message' => "Invalid or unresolvable COA account on line."];
            }

            $debit = round((float)($ln['debit'] ?? 0.00), 2);
            $credit = round((float)($ln['credit'] ?? 0.00), 2);

            if ($debit < 0 || $credit < 0) {
                return ['success' => false, 'message' => 'Debit and credit amounts cannot be negative.'];
            }
            if ($debit == 0 && $credit == 0) {
                continue; // Skip zero value lines
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            $cleanLines[] = [
                'account_id'   => $accId,
                'account_code' => $code,
                'debit'        => $debit,
                'credit'       => $credit,
                'memo'         => trim((string)($ln['memo'] ?? ''))
            ];
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);

        if (count($cleanLines) < 2) {
            return ['success' => false, 'message' => 'Journal entry must have at least 2 non-zero lines.'];
        }

        if (abs($totalDebit - $totalCredit) > 0.001) {
            return [
                'success' => false,
                'message' => "Unbalanced journal entry: Total Debit (LKR {$totalDebit}) does not equal Total Credit (LKR {$totalCredit})."
            ];
        }

        $db = Database::getInstance()->getConnection();
        $needsCommit = false;
        if (!$db->inTransaction()) {
            $db->beginTransaction();
            $needsCommit = true;
        }

        try {
            $entryNumber = 'JE-ONL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $entryDate = !empty($entryData['entry_date']) ? $entryData['entry_date'] : date('Y-m-d');
            $sourceType = $entryData['source_type'] ?? 'manual';
            $sourceId = !empty($entryData['source_id']) ? (int)$entryData['source_id'] : null;
            $refNo = trim((string)($entryData['reference_no'] ?? ''));
            $desc = trim((string)($entryData['description'] ?? 'Online Store Journal Entry'));

            $jeStmt = $db->prepare("
                INSERT INTO `online_journal_entries` (
                    `entry_number`, `entry_date`, `source_type`, `source_id`,
                    `reference_no`, `description`, `total_debit`, `total_credit`,
                    `is_reversed`, `created_by`, `created_at`
                ) VALUES (
                    :enum, :edate, :stype, :sid,
                    :ref, :desc, :tdeb, :tcred,
                    0, :actor, NOW()
                )
            ");
            $jeStmt->execute([
                ':enum'  => $entryNumber,
                ':edate' => $entryDate,
                ':stype' => $sourceType,
                ':sid'   => $sourceId,
                ':ref'   => $refNo ?: null,
                ':desc'  => $desc,
                ':tdeb'  => $totalDebit,
                ':tcred' => $totalCredit,
                ':actor' => $actor
            ]);
            $journalEntryId = (int)$db->lastInsertId();

            $jlStmt = $db->prepare("
                INSERT INTO `online_journal_lines` (
                    `journal_entry_id`, `account_id`, `account_code`, `debit`, `credit`, `memo`, `created_at`
                ) VALUES (
                    :jid, :aid, :code, :deb, :cred, :memo, NOW()
                )
            ");

            foreach ($cleanLines as $cl) {
                $jlStmt->execute([
                    ':jid'  => $journalEntryId,
                    ':aid'  => $cl['account_id'],
                    ':code' => $cl['account_code'],
                    ':deb'  => $cl['debit'],
                    ':cred' => $cl['credit'],
                    ':memo' => $cl['memo'] ?: null
                ]);
            }

            if ($needsCommit) {
                $db->commit();
            }

            Audit::log('ONLINE_JOURNAL_POSTED', 'OnlineJournalEntry', $journalEntryId, null, [
                'entry_number' => $entryNumber,
                'source_type'  => $sourceType,
                'source_id'    => $sourceId,
                'total_amount' => $totalDebit,
                'actor'        => $actor
            ]);

            return [
                'success'        => true,
                'journal_id'     => $journalEntryId,
                'entry_number'   => $entryNumber,
                'total_amount'   => $totalDebit,
                'message'        => "Journal entry #{$entryNumber} successfully posted."
            ];

        } catch (Throwable $e) {
            if ($needsCommit && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to post online journal: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Failed to create journal entry: ' . $e->getMessage()];
        }
    }

    /**
     * Controlled Reversal: Inverts an existing posted journal entry.
     * Posted historical entries are NEVER deleted.
     */
    public static function reverseJournalEntry(int $entryId, string $reason, string $actor = 'Staff'): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['success' => false, 'message' => 'Mandatory reversal reason must be provided.'];
        }

        $db = Database::getInstance()->getConnection();
        $needsCommit = false;
        if (!$db->inTransaction()) {
            $db->beginTransaction();
            $needsCommit = true;
        }

        try {
            $stmt = $db->prepare("SELECT * FROM `online_journal_entries` WHERE `id` = :id FOR UPDATE");
            $stmt->execute([':id' => $entryId]);
            $original = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$original) {
                $db->rollBack();
                return ['success' => false, 'message' => 'Journal entry not found.'];
            }

            if ((int)$original['is_reversed'] === 1) {
                $db->rollBack();
                return ['success' => false, 'message' => "Journal entry #{$original['entry_number']} has already been reversed."];
            }

            // Fetch original lines
            $lineStmt = $db->prepare("SELECT * FROM `online_journal_lines` WHERE `journal_entry_id` = :jid ORDER BY `id` ASC");
            $lineStmt->execute([':jid' => $entryId]);
            $originalLines = $lineStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($originalLines)) {
                $db->rollBack();
                return ['success' => false, 'message' => 'Original journal has no lines to reverse.'];
            }

            // Create offsetting reversed lines: debit becomes credit, credit becomes debit
            $revLines = [];
            foreach ($originalLines as $ol) {
                $revLines[] = [
                    'account_id'   => (int)$ol['account_id'],
                    'account_code' => $ol['account_code'],
                    'debit'        => (float)$ol['credit'],
                    'credit'       => (float)$ol['debit'],
                    'memo'         => "Reversal of #{$original['entry_number']}: " . ($ol['memo'] ?? '')
                ];
            }

            // Post reversal entry
            $revNumber = 'JE-ONL-REV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $revStmt = $db->prepare("
                INSERT INTO `online_journal_entries` (
                    `entry_number`, `entry_date`, `source_type`, `source_id`,
                    `reference_no`, `description`, `total_debit`, `total_credit`,
                    `is_reversed`, `reversal_entry_id`, `created_by`, `created_at`
                ) VALUES (
                    :enum, CURDATE(), 'reversal', :orig_id,
                    :ref, :desc, :tdeb, :tcred,
                    0, NULL, :actor, NOW()
                )
            ");
            $revStmt->execute([
                ':enum'    => $revNumber,
                ':orig_id' => $entryId,
                ':ref'     => $original['entry_number'],
                ':desc'    => "Reversal of #{$original['entry_number']}: {$reason}",
                ':tdeb'    => $original['total_debit'],
                ':tcred'   => $original['total_credit'],
                ':actor'   => $actor
            ]);
            $revEntryId = (int)$db->lastInsertId();

            $jlStmt = $db->prepare("
                INSERT INTO `online_journal_lines` (
                    `journal_entry_id`, `account_id`, `account_code`, `debit`, `credit`, `memo`, `created_at`
                ) VALUES (
                    :jid, :aid, :code, :deb, :cred, :memo, NOW()
                )
            ");
            foreach ($revLines as $rl) {
                $jlStmt->execute([
                    ':jid'  => $revEntryId,
                    ':aid'  => $rl['account_id'],
                    ':code' => $rl['account_code'],
                    ':deb'  => $rl['debit'],
                    ':cred' => $rl['credit'],
                    ':memo' => $rl['memo']
                ]);
            }

            // Mark original entry as reversed
            $db->prepare("
                UPDATE `online_journal_entries`
                SET `is_reversed` = 1,
                    `reversal_entry_id` = :rev_id,
                    `reversed_at` = NOW(),
                    `reversed_by` = :actor,
                    `reversal_reason` = :reason,
                    `updated_at` = NOW()
                WHERE `id` = :id
            ")->execute([
                ':rev_id' => $revEntryId,
                ':actor'  => $actor,
                ':reason' => $reason,
                ':id'     => $entryId
            ]);

            $db->commit();

            Audit::log('ONLINE_JOURNAL_REVERSED', 'OnlineJournalEntry', $entryId, [
                'is_reversed' => 0
            ], [
                'is_reversed'        => 1,
                'reversal_entry_id'  => $revEntryId,
                'reversal_number'    => $revNumber,
                'reason'             => $reason,
                'actor'              => $actor
            ]);

            return [
                'success'           => true,
                'reversal_entry_id' => $revEntryId,
                'reversal_number'   => $revNumber,
                'message'           => "Journal entry #{$original['entry_number']} reversed via #{$revNumber}."
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            Logger::error("Failed to reverse online journal: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Failed to reverse entry: ' . $e->getMessage()];
        }
    }

    public static function getJournalEntry(int $id): ?array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `online_journal_entries` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $lineStmt = $db->prepare("
            SELECT jl.*, c.`account_name`
            FROM `online_journal_lines` jl
            LEFT JOIN `online_coa` c ON jl.`account_id` = c.`id`
            WHERE jl.`journal_entry_id` = :jid
            ORDER BY jl.`id` ASC
        ");
        $lineStmt->execute([':jid' => $id]);
        $row['lines'] = $lineStmt->fetchAll(PDO::FETCH_ASSOC);

        return $row;
    }

    public static function getJournalEntries(array $filters = [], int $page = 1, int $limit = 25): array
    {
        $db = Database::getInstance()->getConnection();
        $where = [];
        $params = [];

        if (!empty($filters['source_type'])) {
            $where[] = "j.`source_type` = :stype";
            $params[':stype'] = $filters['source_type'];
        }
        if (isset($filters['is_reversed']) && $filters['is_reversed'] !== '') {
            $where[] = "j.`is_reversed` = :is_rev";
            $params[':is_rev'] = (int)$filters['is_reversed'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "j.`entry_date` >= :dfrom";
            $params[':dfrom'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "j.`entry_date` <= :dto";
            $params[':dto'] = $filters['date_to'];
        }
        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = "(j.`entry_number` LIKE :s1 OR j.`reference_no` LIKE :s2 OR j.`description` LIKE :s3)";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $db->prepare("SELECT COUNT(*) FROM `online_journal_entries` j {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $limit);
        $sql = "
            SELECT j.*, 
                   COUNT(jl.`id`) AS `line_count`
            FROM `online_journal_entries` j
            LEFT JOIN `online_journal_lines` jl ON j.`id` = jl.`journal_entry_id`
            {$whereClause}
            GROUP BY j.`id`
            ORDER BY j.`id` DESC
            LIMIT {$limit} OFFSET {$offset}
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'entries' => $entries,
            'total'   => $total,
            'page'    => $page,
            'limit'   => $limit,
            'pages'   => ceil($total / max(1, $limit))
        ];
    }

    // -------------------------------------------------------------------------
    // 3. AUTOMATED ONLINE BUSINESS TRANSACTION POSTINGS
    // -------------------------------------------------------------------------

    /**
     * Post Online Merchandise & Delivery Revenue on Order Confirmation
     */
    public static function postOrderSale(int $orderId, string $actor = 'System'): array
    {
        $db = Database::getInstance()->getConnection();

        // Check if already posted
        $existing = $db->prepare("SELECT `id`, `entry_number` FROM `online_journal_entries` WHERE `source_type` = 'order_sale' AND `source_id` = :oid AND `is_reversed` = 0 LIMIT 1");
        $existing->execute([':oid' => $orderId]);
        $row = $existing->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return ['success' => true, 'already_posted' => true, 'journal_id' => (int)$row['id'], 'entry_number' => $row['entry_number']];
        }

        $ordStmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $ordStmt->execute([':id' => $orderId]);
        $order = $ordStmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        $clearingCode = self::resolvePaymentClearingAccount((string)$order['payment_method']);
        $totalAmount = (float)$order['total_amount'];
        $subtotal = (float)$order['subtotal'];
        $deliveryFee = (float)$order['delivery_fee'];
        $discountAmount = (float)($order['discount_amount'] ?? 0.00);

        // Lines:
        // 1. Debit Clearing Account for Total Amount
        // 2. Credit 4010 (Online Merchandise Sales) for Subtotal
        // 3. Credit 4020 (Online Delivery Fee) for Delivery Fee
        // 4. (If discount was applied): Debit 5030 (Discounts) and adjust gross merchandise
        $lines = [];

        $lines[] = [
            'account_code' => $clearingCode,
            'debit'        => $totalAmount,
            'credit'       => 0.00,
            'memo'         => "Order #{$order['order_number']} customer payment hold"
        ];

        if ($subtotal > 0) {
            $lines[] = [
                'account_code' => self::CODE_SALES_REVENUE,
                'debit'        => 0.00,
                'credit'       => $subtotal,
                'memo'         => "Order #{$order['order_number']} merchandise sales"
            ];
        }

        if ($deliveryFee > 0) {
            $lines[] = [
                'account_code' => self::CODE_DELIVERY_REVENUE,
                'debit'        => 0.00,
                'credit'       => $deliveryFee,
                'memo'         => "Order #{$order['order_number']} island-wide delivery fee"
            ];
        }

        return self::createJournalEntry([
            'entry_date'   => date('Y-m-d', strtotime($order['created_at'])),
            'source_type'  => 'order_sale',
            'source_id'    => $orderId,
            'reference_no' => $order['order_number'],
            'description'  => "Online Sale Revenue - Order #{$order['order_number']} ({$order['payment_method']})"
        ], $lines, $actor);
    }

    /**
     * Post Cost of Goods Sold (COGS) on Order Dispatch
     */
    public static function postOrderCogs(int $orderId, float $cogsCost, string $actor = 'System'): array
    {
        if ($cogsCost <= 0) {
            return ['success' => true, 'message' => 'Zero COGS amount.'];
        }

        $db = Database::getInstance()->getConnection();

        // Check if already posted
        $existing = $db->prepare("SELECT `id`, `entry_number` FROM `online_journal_entries` WHERE `source_type` = 'order_cogs' AND `source_id` = :oid AND `is_reversed` = 0 LIMIT 1");
        $existing->execute([':oid' => $orderId]);
        $row = $existing->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return ['success' => true, 'already_posted' => true, 'journal_id' => (int)$row['id'], 'entry_number' => $row['entry_number']];
        }

        $ordStmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $ordStmt->execute([':id' => $orderId]);
        $order = $ordStmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        // Lines:
        // Debit: 5010 (Online COGS)
        // Credit: 1200 (Online Inventory Asset)
        $lines = [
            [
                'account_code' => self::CODE_COGS,
                'debit'        => $cogsCost,
                'credit'       => 0.00,
                'memo'         => "COGS recognition for dispatched Order #{$order['order_number']}"
            ],
            [
                'account_code' => self::CODE_INVENTORY_ASSET,
                'debit'        => 0.00,
                'credit'       => $cogsCost,
                'memo'         => "Inventory relief for dispatched Order #{$order['order_number']}"
            ]
        ];

        return self::createJournalEntry([
            'entry_date'   => date('Y-m-d'),
            'source_type'  => 'order_cogs',
            'source_id'    => $orderId,
            'reference_no' => $order['order_number'],
            'description'  => "Online COGS Issue - Order #{$order['order_number']}"
        ], $lines, $actor);
    }

    /**
     * Post Online Order Return / Refund Reversal & Inventory Restock/Loss
     */
    public static function postOrderReturn(int $orderId, float $refundAmount, float $reusableCost = 0.00, float $damagedCost = 0.00, string $actor = 'System'): array
    {
        if ($refundAmount <= 0 && $reusableCost <= 0 && $damagedCost <= 0) {
            return ['success' => true, 'message' => 'Zero return accounting impact.'];
        }

        $db = Database::getInstance()->getConnection();

        $existing = $db->prepare("SELECT `id`, `entry_number` FROM `online_journal_entries` WHERE `source_type` = 'order_return' AND `source_id` = :oid AND `is_reversed` = 0 LIMIT 1");
        $existing->execute([':oid' => $orderId]);
        $row = $existing->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return ['success' => true, 'already_posted' => true, 'journal_id' => (int)$row['id'], 'entry_number' => $row['entry_number']];
        }

        $ordStmt = $db->prepare("SELECT `id`, `order_number` FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $ordStmt->execute([':id' => $orderId]);
        $order = $ordStmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        $lines = [];
        if ($refundAmount > 0) {
            $lines[] = [
                'account_code' => self::CODE_RETURNS_ALLOWANCES,
                'debit'        => $refundAmount,
                'credit'       => 0.00,
                'memo'         => "Sales return allowance for Order #{$order['order_number']}"
            ];
            $lines[] = [
                'account_code' => self::CODE_REFUND_LIABILITY,
                'debit'        => 0.00,
                'credit'       => $refundAmount,
                'memo'         => "Customer refund liability for Order #{$order['order_number']}"
            ];
        }

        $totalRestockCogs = round($reusableCost + $damagedCost, 2);
        if ($reusableCost > 0) {
            $lines[] = [
                'account_code' => self::CODE_INVENTORY_ASSET,
                'debit'        => $reusableCost,
                'credit'       => 0.00,
                'memo'         => "Reusable stock returned for Order #{$order['order_number']}"
            ];
        }
        if ($damagedCost > 0) {
            $lines[] = [
                'account_code' => self::CODE_DAMAGED_LOSS,
                'debit'        => $damagedCost,
                'credit'       => 0.00,
                'memo'         => "Damaged/quarantined return for Order #{$order['order_number']}"
            ];
        }
        if ($totalRestockCogs > 0) {
            $lines[] = [
                'account_code' => self::CODE_COGS,
                'debit'        => 0.00,
                'credit'       => $totalRestockCogs,
                'memo'         => "COGS reversal on returned items for Order #{$order['order_number']}"
            ];
        }

        return self::createJournalEntry([
            'entry_date'   => date('Y-m-d'),
            'source_type'  => 'order_return',
            'source_id'    => $orderId,
            'reference_no' => $order['order_number'],
            'description'  => "Online Order Return - Order #{$order['order_number']}"
        ], $lines, $actor);
    }

    /**
     * Post Courier COD Remittance into Bank Account
     */
    public static function postCodRemittance(int $bankAccountId, float $grossAmount, float $courierFeeDeducted, string $refNo, string $notes = '', string $actor = 'Staff'): array
    {
        if ($grossAmount <= 0) {
            return ['success' => false, 'message' => 'Remittance amount must be greater than zero.'];
        }

        $db = Database::getInstance()->getConnection();
        $bank = self::getBankAccount($bankAccountId);
        if (!$bank) {
            return ['success' => false, 'message' => 'Bank account not found.'];
        }

        $netBankDeposit = round($grossAmount - $courierFeeDeducted, 2);
        if ($netBankDeposit <= 0) {
            return ['success' => false, 'message' => 'Net remittance to bank must be greater than zero.'];
        }

        // Lines:
        // Debit: 1020 (Bank Account) for Net Bank Deposit
        // Debit: 5120 (Courier Fees Expense) for Deducted Fee (if > 0)
        // Credit: 1022 (Courier COD Clearing) for Gross Amount
        $lines = [
            [
                'account_code' => self::CODE_BANK_OPERATIONS,
                'debit'        => $netBankDeposit,
                'credit'       => 0.00,
                'memo'         => "COD Remittance from courier (Ref: {$refNo})"
            ]
        ];

        if ($courierFeeDeducted > 0) {
            $lines[] = [
                'account_code' => self::CODE_COURIER_FEES_EXPENSE,
                'debit'        => $courierFeeDeducted,
                'credit'       => 0.00,
                'memo'         => "Courier delivery charges deducted at source"
            ];
        }

        $lines[] = [
            'account_code' => self::CODE_COD_CLEARING,
            'debit'        => 0.00,
            'credit'       => $grossAmount,
            'memo'         => "Clearance of COD courier receivables"
        ];

        $jeRes = self::createJournalEntry([
            'entry_date'   => date('Y-m-d'),
            'source_type'  => 'cod_remittance',
            'reference_no' => $refNo,
            'description'  => "Courier COD Settlement to {$bank['bank_name']} ({$bank['account_number']}) - Ref: {$refNo}"
        ], $lines, $actor);

        if (!$jeRes['success']) {
            return $jeRes;
        }

        // Record Bank Transaction
        self::recordBankTransaction($bankAccountId, [
            'transaction_date' => date('Y-m-d'),
            'transaction_type' => 'cod_remittance',
            'amount'           => $netBankDeposit,
            'reference_no'     => $refNo,
            'description'      => "COD Remittance - Ref: {$refNo}" . ($notes ? " ({$notes})" : ""),
            'source_type'      => 'online_shipments',
            'journal_entry_id' => $jeRes['journal_id']
        ], $actor);

        return $jeRes;
    }

    /**
     * Post Payment Gateway Settlement (PayHere / WebXPay / KOKO payout to Bank)
     */
    public static function postGatewaySettlement(int $bankAccountId, string $clearingAccountCode, float $grossAmount, float $feeDeducted, string $refNo, string $actor = 'Staff'): array
    {
        if ($grossAmount <= 0) {
            return ['success' => false, 'message' => 'Gross settlement amount must be greater than zero.'];
        }

        $bank = self::getBankAccount($bankAccountId);
        if (!$bank) {
            return ['success' => false, 'message' => 'Bank account not found.'];
        }

        $netDeposit = round($grossAmount - $feeDeducted, 2);
        if ($netDeposit <= 0) {
            return ['success' => false, 'message' => 'Net payout to bank must be greater than zero.'];
        }

        // Lines:
        // Debit: 1020 (Bank Account) for Net Deposit
        // Debit: 5130 (Gateway Processing Fees) for Fee
        // Credit: Clearing Account for Gross Amount
        $lines = [
            [
                'account_code' => self::CODE_BANK_OPERATIONS,
                'debit'        => $netDeposit,
                'credit'       => 0.00,
                'memo'         => "Net gateway payout deposit (Ref: {$refNo})"
            ]
        ];

        if ($feeDeducted > 0) {
            $lines[] = [
                'account_code' => self::CODE_GATEWAY_FEES_EXPENSE,
                'debit'        => $feeDeducted,
                'credit'       => 0.00,
                'memo'         => "Gateway processing commission deducted"
            ];
        }

        $lines[] = [
            'account_code' => $clearingAccountCode,
            'debit'        => 0.00,
            'credit'       => $grossAmount,
            'memo'         => "Settlement clearing of online gateway receivables"
        ];

        $jeRes = self::createJournalEntry([
            'entry_date'   => date('Y-m-d'),
            'source_type'  => 'gateway_settlement',
            'reference_no' => $refNo,
            'description'  => "Gateway Settlement Payout to {$bank['bank_name']} - Ref: {$refNo}"
        ], $lines, $actor);

        if (!$jeRes['success']) {
            return $jeRes;
        }

        self::recordBankTransaction($bankAccountId, [
            'transaction_date' => date('Y-m-d'),
            'transaction_type' => 'gateway_settlement',
            'amount'           => $netDeposit,
            'reference_no'     => $refNo,
            'description'      => "Gateway Settlement Payout - Ref: {$refNo}",
            'source_type'      => 'gateway_payout',
            'journal_entry_id' => $jeRes['journal_id']
        ], $actor);

        return $jeRes;
    }

    // -------------------------------------------------------------------------
    // 4. BANK ACCOUNT MANAGEMENT & BANK TRANSACTIONS
    // -------------------------------------------------------------------------

    public static function getBankAccounts(bool $activeOnly = true): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT b.*, c.`account_code`, c.`account_name` AS `gl_account_name`
                FROM `online_bank_accounts` b
                LEFT JOIN `online_coa` c ON b.`gl_account_id` = c.`id`"
             . ($activeOnly ? " WHERE b.`is_active` = 1" : "")
             . " ORDER BY b.`id` ASC";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getBankAccount(int $id): ?array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT b.*, c.`account_code`, c.`account_name` AS `gl_account_name`
            FROM `online_bank_accounts` b
            LEFT JOIN `online_coa` c ON b.`gl_account_id` = c.`id`
            WHERE b.`id` = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function recordBankTransaction(int $bankAccountId, array $data, string $actor = 'Staff'): array
    {
        $db = Database::getInstance()->getConnection();
        $bank = self::getBankAccount($bankAccountId);
        if (!$bank) {
            return ['success' => false, 'message' => 'Bank account not found.'];
        }

        $amount = round((float)($data['amount'] ?? 0.00), 2);
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Transaction amount must be greater than zero.'];
        }

        $type = $data['transaction_type'] ?? 'deposit';
        $tDate = !empty($data['transaction_date']) ? $data['transaction_date'] : date('Y-m-d');
        $desc = trim((string)($data['description'] ?? 'Bank Transaction'));
        $refNo = trim((string)($data['reference_no'] ?? ''));
        $sourceType = $data['source_type'] ?? null;
        $sourceId = !empty($data['source_id']) ? (int)$data['source_id'] : null;
        $journalId = !empty($data['journal_entry_id']) ? (int)$data['journal_entry_id'] : null;

        $needsCommit = false;
        if (!$db->inTransaction()) {
            $db->beginTransaction();
            $needsCommit = true;
        }

        try {
            $stmt = $db->prepare("
                INSERT INTO `online_bank_transactions` (
                    `bank_account_id`, `transaction_date`, `transaction_type`, `amount`,
                    `reference_no`, `description`, `source_type`, `source_id`,
                    `journal_entry_id`, `is_reconciled`, `created_by`, `created_at`
                ) VALUES (
                    :bid, :tdate, :ttype, :amt,
                    :ref, :desc, :stype, :sid,
                    :jid, 0, :actor, NOW()
                )
            ");
            $stmt->execute([
                ':bid'   => $bankAccountId,
                ':tdate' => $tDate,
                ':ttype' => $type,
                ':amt'   => $amount,
                ':ref'   => $refNo ?: null,
                ':desc'  => $desc,
                ':stype' => $sourceType,
                ':sid'   => $sourceId,
                ':jid'   => $journalId,
                ':actor' => $actor
            ]);
            $transId = (int)$db->lastInsertId();

            // Adjust bank current_balance
            $isPositive = in_array($type, ['deposit', 'transfer_in', 'gateway_settlement', 'cod_remittance', 'interest'], true);
            $sign = $isPositive ? '+' : '-';

            $db->prepare("
                UPDATE `online_bank_accounts`
                SET `current_balance` = `current_balance` {$sign} :amt, `updated_at` = NOW()
                WHERE `id` = :id
            ")->execute([':amt' => $amount, ':id' => $bankAccountId]);

            if ($needsCommit) {
                $db->commit();
            }

            return ['success' => true, 'transaction_id' => $transId];

        } catch (Throwable $e) {
            if ($needsCommit && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to record online bank transaction: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Failed to record bank transaction: ' . $e->getMessage()];
        }
    }

    public static function getBankTransactions(int $bankAccountId, array $filters = []): array
    {
        $db = Database::getInstance()->getConnection();
        $where = ["`bank_account_id` = :bid"];
        $params = [':bid' => $bankAccountId];

        if (!empty($filters['unreconciled_only'])) {
            $where[] = "`is_reconciled` = 0";
        }
        if (!empty($filters['start_date'])) {
            $where[] = "`transaction_date` >= :sdate";
            $params[':sdate'] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $where[] = "`transaction_date` <= :edate";
            $params[':edate'] = $filters['end_date'];
        }

        $sql = "SELECT * FROM `online_bank_transactions` WHERE " . implode(' AND ', $where) . " ORDER BY `transaction_date` DESC, `id` DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // -------------------------------------------------------------------------
    // 5. BANK RECONCILIATION WORKFLOW
    // -------------------------------------------------------------------------

    public static function createBankReconciliation(
        int $bankAccountId,
        string $statementDate,
        float $statementEndingBalance,
        array $clearedTransactionIds,
        ?string $notes = null,
        string $actor = 'Staff'
    ): array {
        $bank = self::getBankAccount($bankAccountId);
        if (!$bank) {
            return ['success' => false, 'message' => 'Bank account not found.'];
        }

        $db = Database::getInstance()->getConnection();

        // Fetch cleared transactions
        $clearedDeposits = 0.00;
        $clearedWithdrawals = 0.00;
        $clearedCount = 0;

        if (!empty($clearedTransactionIds)) {
            $inIds = implode(',', array_map('intval', $clearedTransactionIds));
            $txRows = $db->query("
                SELECT `id`, `transaction_type`, `amount`
                FROM `online_bank_transactions`
                WHERE `bank_account_id` = {$bankAccountId} AND `id` IN ({$inIds}) AND `is_reconciled` = 0
            ")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($txRows as $tx) {
                $clearedCount++;
                $amt = (float)$tx['amount'];
                if (in_array($tx['transaction_type'], ['deposit', 'transfer_in', 'gateway_settlement', 'cod_remittance', 'interest'], true)) {
                    $clearedDeposits += $amt;
                } else {
                    $clearedWithdrawals += $amt;
                }
            }
        }

        // GL balance calculation
        $currentGLBalance = (float)$bank['current_balance'];
        $reconciledCalc = $currentGLBalance; // Book balance
        $difference = round($statementEndingBalance - $reconciledCalc, 2);

        $recNumber = 'REC-ONL-' . date('Ym') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $status = (abs($difference) < 0.01) ? 'reconciled' : 'draft';

        $db->beginTransaction();

        try {
            $stmt = $db->prepare("
                INSERT INTO `online_bank_reconciliations` (
                    `reconciliation_number`, `bank_account_id`, `statement_date`,
                    `statement_opening_balance`, `statement_ending_balance`, `gl_calculated_balance`,
                    `difference`, `status`, `reconciled_transactions_count`,
                    `notes`, `reconciled_by`, `reconciled_at`, `created_at`
                ) VALUES (
                    :rnum, :bid, :sdate,
                    :open_bal, :end_bal, :gl_bal,
                    :diff, :st, :rcnt,
                    :notes, :actor, " . ($status === 'reconciled' ? "NOW()" : "NULL") . ", NOW()
                )
            ");
            $stmt->execute([
                ':rnum'     => $recNumber,
                ':bid'      => $bankAccountId,
                ':sdate'    => $statementDate,
                ':open_bal' => (float)$bank['opening_balance'],
                ':end_bal'  => $statementEndingBalance,
                ':gl_bal'   => $currentGLBalance,
                ':diff'     => $difference,
                ':st'       => $status,
                ':rcnt'     => $clearedCount,
                ':notes'    => $notes,
                ':actor'    => $actor
            ]);
            $recId = (int)$db->lastInsertId();

            // Mark transactions as reconciled
            if (!empty($clearedTransactionIds)) {
                $inIds = implode(',', array_map('intval', $clearedTransactionIds));
                $db->exec("
                    UPDATE `online_bank_transactions`
                    SET `is_reconciled` = 1, `reconciliation_id` = {$recId}
                    WHERE `id` IN ({$inIds})
                ");
            }

            $db->commit();

            Audit::log('ONLINE_BANK_RECONCILED', 'OnlineBankReconciliation', $recId, null, [
                'reconciliation_number' => $recNumber,
                'bank_account'          => $bank['account_name'],
                'difference'            => $difference,
                'status'                => $status,
                'actor'                 => $actor
            ]);

            return [
                'success'               => true,
                'reconciliation_id'     => $recId,
                'reconciliation_number' => $recNumber,
                'status'                => $status,
                'difference'            => $difference,
                'message'               => ($status === 'reconciled')
                    ? "Bank reconciliation #{$recNumber} fully reconciled with zero difference."
                    : "Bank reconciliation #{$recNumber} saved as draft (difference: LKR {$difference})."
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            Logger::error("Failed to save bank reconciliation: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Failed to save reconciliation: ' . $e->getMessage()];
        }
    }

    // -------------------------------------------------------------------------
    // 6. ONLINE EXPENSES MANAGEMENT
    // -------------------------------------------------------------------------

    public static function recordExpense(array $data, string $actor = 'Staff'): array
    {
        $amount = round((float)($data['amount'] ?? 0.00), 2);
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Expense amount must be greater than zero.'];
        }

        $category = trim((string)($data['category'] ?? 'admin_general'));
        $validCategories = ['packaging', 'courier_fee', 'gateway_fee', 'marketing_ads', 'hosting_software', 'admin_general', 'other'];
        if (!in_array($category, $validCategories, true)) {
            $category = 'admin_general';
        }

        $payee = trim((string)($data['payee'] ?? ''));
        if ($payee === '') {
            return ['success' => false, 'message' => 'Payee / Supplier name is required.'];
        }

        $desc = trim((string)($data['description'] ?? ''));
        if ($desc === '') {
            return ['success' => false, 'message' => 'Expense description is required.'];
        }

        $method = trim((string)($data['payment_method'] ?? 'bank_transfer'));
        $bankAccountId = !empty($data['bank_account_id']) ? (int)$data['bank_account_id'] : null;
        $expDate = !empty($data['expense_date']) ? $data['expense_date'] : date('Y-m-d');
        $refNo = trim((string)($data['reference_no'] ?? ''));

        // Resolve expense COA account code
        $expenseCoaCode = match ($category) {
            'packaging'        => self::CODE_PACKAGING_EXPENSE,
            'courier_fee'      => self::CODE_COURIER_FEES_EXPENSE,
            'gateway_fee'      => self::CODE_GATEWAY_FEES_EXPENSE,
            'marketing_ads'    => self::CODE_MARKETING_EXPENSE,
            'hosting_software' => self::CODE_HOSTING_EXPENSE,
            default            => self::CODE_GENERAL_ADMIN_EXPENSE
        };

        // Resolve payment credit account code
        $paymentCoaCode = match ($method) {
            'cash'          => self::CODE_CASH_CLEARING,
            'cod_deduction' => self::CODE_COD_CLEARING,
            default         => self::CODE_BANK_OPERATIONS
        };

        $db = Database::getInstance()->getConnection();
        $needsCommit = false;
        if (!$db->inTransaction()) {
            $db->beginTransaction();
            $needsCommit = true;
        }

        try {
            $expNumber = 'EXP-ONL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

            // 1. Post Journal Entry
            $lines = [
                [
                    'account_code' => $expenseCoaCode,
                    'debit'        => $amount,
                    'credit'       => 0.00,
                    'memo'         => "Expense: {$category} - {$payee}"
                ],
                [
                    'account_code' => $paymentCoaCode,
                    'debit'        => 0.00,
                    'credit'       => $amount,
                    'memo'         => "Payment for {$expNumber} ({$method})"
                ]
            ];

            $jeRes = self::createJournalEntry([
                'entry_date'   => $expDate,
                'source_type'  => 'expense',
                'reference_no' => $expNumber,
                'description'  => "Online Expense: [{$category}] {$payee} - {$desc}"
            ], $lines, $actor);

            $journalId = $jeRes['success'] ? (int)$jeRes['journal_id'] : null;

            // 2. Insert expense record
            $stmt = $db->prepare("
                INSERT INTO `online_expenses` (
                    `expense_number`, `expense_date`, `category`, `amount`,
                    `payment_method`, `bank_account_id`, `payee`, `reference_no`,
                    `description`, `journal_entry_id`, `created_by`, `created_at`
                ) VALUES (
                    :enum, :edate, :cat, :amt,
                    :pmeth, :bid, :payee, :ref,
                    :desc, :jid, :actor, NOW()
                )
            ");
            $stmt->execute([
                ':enum'  => $expNumber,
                ':edate' => $expDate,
                ':cat'   => $category,
                ':amt'   => $amount,
                ':pmeth' => $method,
                ':bid'   => $bankAccountId,
                ':payee' => $payee,
                ':ref'   => $refNo ?: null,
                ':desc'  => $desc,
                ':jid'   => $journalId,
                ':actor' => $actor
            ]);
            $expenseId = (int)$db->lastInsertId();

            // 3. Update Bank Account if paid via Bank
            if ($method === 'bank_transfer' && $bankAccountId) {
                self::recordBankTransaction($bankAccountId, [
                    'transaction_date' => $expDate,
                    'transaction_type' => 'expense_payment',
                    'amount'           => $amount,
                    'reference_no'     => $expNumber,
                    'description'      => "Expense: {$payee} ({$category})",
                    'source_type'      => 'online_expenses',
                    'source_id'        => $expenseId,
                    'journal_entry_id' => $journalId
                ], $actor);
            }

            if ($needsCommit) {
                $db->commit();
            }

            Audit::log('ONLINE_EXPENSE_RECORDED', 'OnlineExpense', $expenseId, null, [
                'expense_number' => $expNumber,
                'category'       => $category,
                'amount'         => $amount,
                'payee'          => $payee,
                'actor'          => $actor
            ]);

            return [
                'success'        => true,
                'expense_id'     => $expenseId,
                'expense_number' => $expNumber,
                'journal_id'     => $journalId,
                'message'        => "Expense #{$expNumber} (LKR " . number_format($amount, 2) . ") successfully recorded."
            ];

        } catch (Throwable $e) {
            if ($needsCommit && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to record online expense: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Failed to record expense: ' . $e->getMessage()];
        }
    }

    public static function getExpenses(array $filters = [], int $page = 1, int $limit = 25): array
    {
        $db = Database::getInstance()->getConnection();
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $where = ["1=1"];
        $params = [];

        if (!empty($filters['category'])) {
            $where[] = "`category` = :cat";
            $params[':cat'] = $filters['category'];
        }
        if (!empty($filters['start_date'])) {
            $where[] = "`expense_date` >= :sdate";
            $params[':sdate'] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $where[] = "`expense_date` <= :edate";
            $params[':edate'] = $filters['end_date'];
        }
        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = "(`expense_number` LIKE :s1 OR `payee` LIKE :s2 OR `description` LIKE :s3 OR `reference_no` LIKE :s4)";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }

        $whereSql = implode(' AND ', $where);

        $cntStmt = $db->prepare("SELECT COUNT(*) FROM `online_expenses` WHERE {$whereSql}");
        $cntStmt->execute($params);
        $totalItems = (int)$cntStmt->fetchColumn();

        $sql = "SELECT e.*, b.`bank_name`, b.`account_number` AS `bank_account_no`
                FROM `online_expenses` e
                LEFT JOIN `online_bank_accounts` b ON e.`bank_account_id` = b.`id`
                WHERE {$whereSql}
                ORDER BY e.`expense_date` DESC, e.`id` DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'expenses'    => $items,
            'total_items' => $totalItems,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => (int)ceil($totalItems / $limit)
        ];
    }

    // -------------------------------------------------------------------------
    // 7. FINANCIAL REPORTS: TRIAL BALANCE & INCOME STATEMENT (P&L)
    // -------------------------------------------------------------------------

    public static function getTrialBalance(?string $asOfDate = null): array
    {
        $db = Database::getInstance()->getConnection();
        $dateLimit = $asOfDate ? " AND je.`entry_date` <= :asof" : "";

        $sql = "
            SELECT 
                c.`id`,
                c.`account_code`,
                c.`account_name`,
                c.`account_type`,
                c.`normal_balance`,
                COALESCE(SUM(jl.`debit`), 0.00) AS `total_debit`,
                COALESCE(SUM(jl.`credit`), 0.00) AS `total_credit`
            FROM `online_coa` c
            LEFT JOIN `online_journal_lines` jl ON c.`id` = jl.`account_id`
            LEFT JOIN `online_journal_entries` je ON jl.`journal_entry_id` = je.`id` AND je.`is_reversed` = 0 {$dateLimit}
            WHERE c.`status` = 'active'
            GROUP BY c.`id`, c.`account_code`, c.`account_name`, c.`account_type`, c.`normal_balance`
            ORDER BY c.`account_code` ASC
        ";

        $stmt = $db->prepare($sql);
        if ($asOfDate) {
            $stmt->execute([':asof' => $asOfDate]);
        } else {
            $stmt->execute();
        }

        $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grandDebit = 0.00;
        $grandCredit = 0.00;

        foreach ($accounts as &$acc) {
            $deb = (float)$acc['total_debit'];
            $cred = (float)$acc['total_credit'];
            $net = round($deb - $cred, 2);

            if ($acc['normal_balance'] === 'debit') {
                $acc['ending_debit'] = max(0.00, $net);
                $acc['ending_credit'] = max(0.00, -$net);
            } else {
                $acc['ending_debit'] = max(0.00, -$net);
                $acc['ending_credit'] = max(0.00, $net);
            }

            $grandDebit += $deb;
            $grandCredit += $cred;
        }

        return [
            'as_of_date'   => $asOfDate ?: date('Y-m-d'),
            'accounts'     => $accounts,
            'total_debit'  => round($grandDebit, 2),
            'total_credit' => round($grandCredit, 2),
            'is_balanced'  => (abs($grandDebit - $grandCredit) < 0.01)
        ];
    }

    public static function getIncomeStatement(?string $startDate = null, ?string $endDate = null): array
    {
        $db = Database::getInstance()->getConnection();
        $startDate = $startDate ?: date('Y-01-01');
        $endDate = $endDate ?: date('Y-m-d');

        $sql = "
            SELECT 
                c.`account_code`,
                c.`account_name`,
                c.`account_type`,
                c.`normal_balance`,
                COALESCE(SUM(jl.`debit`), 0.00) AS `total_debit`,
                COALESCE(SUM(jl.`credit`), 0.00) AS `total_credit`
            FROM `online_coa` c
            LEFT JOIN `online_journal_lines` jl ON c.`id` = jl.`account_id`
            LEFT JOIN `online_journal_entries` je ON jl.`journal_entry_id` = je.`id` 
                 AND je.`is_reversed` = 0 
                 AND je.`entry_date` BETWEEN :sdate AND :edate
            WHERE c.`account_type` IN ('revenue', 'expense') AND c.`status` = 'active'
            GROUP BY c.`account_code`, c.`account_name`, c.`account_type`, c.`normal_balance`
            ORDER BY c.`account_code` ASC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([':sdate' => $startDate, ':edate' => $endDate]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grossSales = 0.00;
        $deliveryRevenue = 0.00;
        $salesReturns = 0.00;
        $cogs = 0.00;
        $discounts = 0.00;
        $operatingExpenses = [];
        $totalOperatingExpenses = 0.00;

        foreach ($rows as $r) {
            $code = $r['account_code'];
            $deb = (float)$r['total_debit'];
            $cred = (float)$r['total_credit'];
            $net = ($r['normal_balance'] === 'credit') ? ($cred - $deb) : ($deb - $cred);

            if ($code === self::CODE_SALES_REVENUE) {
                $grossSales += $net;
            } elseif ($code === self::CODE_DELIVERY_REVENUE) {
                $deliveryRevenue += $net;
            } elseif ($code === self::CODE_RETURNS_ALLOWANCES) {
                $salesReturns += $net;
            } elseif ($code === self::CODE_COGS) {
                $cogs += $net;
            } elseif ($code === self::CODE_PROMOTIONAL_DISCOUNTS) {
                $discounts += $net;
            } elseif ($r['account_type'] === 'expense') {
                $operatingExpenses[] = [
                    'account_code' => $code,
                    'account_name' => $r['account_name'],
                    'amount'       => $net
                ];
                $totalOperatingExpenses += $net;
            }
        }

        $netRevenue = round($grossSales + $deliveryRevenue - $salesReturns - $discounts, 2);
        $grossProfit = round($netRevenue - $cogs, 2);
        $netOperatingIncome = round($grossProfit - $totalOperatingExpenses, 2);

        return [
            'period_start'             => $startDate,
            'period_end'               => $endDate,
            'gross_sales'              => round($grossSales, 2),
            'delivery_revenue'         => round($deliveryRevenue, 2),
            'sales_returns'            => round($salesReturns, 2),
            'promotional_discounts'    => round($discounts, 2),
            'net_revenue'              => $netRevenue,
            'cogs'                     => round($cogs, 2),
            'gross_profit'             => $grossProfit,
            'operating_expenses'       => $operatingExpenses,
            'total_operating_expenses' => round($totalOperatingExpenses, 2),
            'net_profit'               => $netOperatingIncome
        ];
    }

    // -------------------------------------------------------------------------
    // 8. SERVER-CALCULATED ONLINE STORE DASHBOARD METRICS
    // -------------------------------------------------------------------------

    public static function getDashboardMetrics(): array
    {
        $db = Database::getInstance()->getConnection();

        // 1. Order Pipeline Counts
        $orderCounts = $db->query("
            SELECT 
                COUNT(*) AS `total_orders`,
                COALESCE(SUM(CASE WHEN DATE(`created_at`) = CURDATE() THEN 1 ELSE 0 END), 0) AS `today_orders`,
                COALESCE(SUM(CASE WHEN `order_status` = 'pending_payment' THEN 1 ELSE 0 END), 0) AS `pending_payment_count`,
                COALESCE(SUM(CASE WHEN `order_status` = 'processing' THEN 1 ELSE 0 END), 0) AS `processing_count`,
                COALESCE(SUM(CASE WHEN `order_status` = 'packed' THEN 1 ELSE 0 END), 0) AS `packed_count`,
                COALESCE(SUM(CASE WHEN `order_status` = 'dispatched' THEN 1 ELSE 0 END), 0) AS `dispatched_count`,
                COALESCE(SUM(CASE WHEN `order_status` = 'delivered' THEN 1 ELSE 0 END), 0) AS `delivered_count`,
                COALESCE(SUM(CASE WHEN `order_status` = 'returned' THEN 1 ELSE 0 END), 0) AS `returned_count`,
                COALESCE(SUM(CASE WHEN `order_status` = 'cancelled' THEN 1 ELSE 0 END), 0) AS `cancelled_count`
            FROM `online_orders`
        ")->fetch(PDO::FETCH_ASSOC);

        // 2. Pending Bank Slips Verification
        $pendingBankSlips = (int)$db->query("
            SELECT COUNT(*) FROM `online_bank_slips` WHERE `status` = 'pending_review'
        ")->fetchColumn();

        // 3. Financial Metrics (Today & All-Time)
        $salesMetrics = $db->query("
            SELECT 
                COALESCE(SUM(`total_amount`), 0.00) AS `total_sales`,
                COALESCE(SUM(CASE WHEN DATE(`created_at`) = CURDATE() THEN `total_amount` ELSE 0 END), 0.00) AS `today_sales`,
                COALESCE(SUM(`delivery_fee`), 0.00) AS `total_delivery_fees`,
                COALESCE(SUM(`discount_amount`), 0.00) AS `total_discounts`
            FROM `online_orders`
            WHERE `order_status` NOT IN ('cancelled')
        ")->fetch(PDO::FETCH_ASSOC);

        // 4. Clearing Accounts Balances (Uncleared Gateway & COD receivables)
        $clearingBalances = $db->query("
            SELECT 
                c.`account_code`,
                c.`account_name`,
                COALESCE(SUM(jl.`debit` - jl.`credit`), 0.00) AS `clearing_balance`
            FROM `online_coa` c
            LEFT JOIN `online_journal_lines` jl ON c.`id` = jl.`account_id`
            LEFT JOIN `online_journal_entries` je ON jl.`journal_entry_id` = je.`id` AND je.`is_reversed` = 0
            WHERE c.`account_code` IN ('1021', '1022', '1023', '1024')
            GROUP BY c.`account_code`, c.`account_name`
            ORDER BY c.`account_code` ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $gatewayClearing = 0.00;
        $codClearing = 0.00;
        foreach ($clearingBalances as $cb) {
            if ($cb['account_code'] === '1021' || $cb['account_code'] === '1023') {
                $gatewayClearing += (float)$cb['clearing_balance'];
            } elseif ($cb['account_code'] === '1022') {
                $codClearing += (float)$cb['clearing_balance'];
            }
        }

        // 5. Online Inventory Status
        $invMetrics = $db->query("
            SELECT 
                COUNT(*) AS `total_skus`,
                COALESCE(SUM(`quantity`), 0.00) AS `total_quantity`,
                COALESCE(SUM(`reserved_quantity`), 0.00) AS `reserved_quantity`,
                COALESCE(SUM(CASE WHEN `quantity` <= 5.00 AND `quantity` > 0.00 THEN 1 ELSE 0 END), 0) AS `low_stock_count`,
                COALESCE(SUM(CASE WHEN `quantity` = 0.00 THEN 1 ELSE 0 END), 0) AS `out_of_stock_count`
            FROM `online_inventory`
        ")->fetch(PDO::FETCH_ASSOC);

        // 6. Top Selling Online Products
        $topProducts = $db->query("
            SELECT 
                p.`id`,
                p.`name`,
                p.`title`,
                p.`selling_price`,
                COALESCE(SUM(oi.`quantity`), 0) AS `units_sold`,
                COALESCE(SUM(oi.`subtotal`), 0.00) AS `revenue`
            FROM `online_order_items` oi
            JOIN `online_products` p ON oi.`online_product_id` = p.`id`
            JOIN `online_orders` o ON oi.`order_id` = o.`id`
            WHERE o.`order_status` NOT IN ('cancelled')
            GROUP BY p.`id`, p.`name`, p.`title`, p.`selling_price`
            ORDER BY `units_sold` DESC, `revenue` DESC
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 7. Payment Methods Breakdown
        $paymentBreakdown = $db->query("
            SELECT 
                `payment_method`,
                COUNT(*) AS `order_count`,
                COALESCE(SUM(`total_amount`), 0.00) AS `total_volume`
            FROM `online_orders`
            WHERE `order_status` NOT IN ('cancelled')
            GROUP BY `payment_method`
            ORDER BY `total_volume` DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 8. Accounting Summary (Income Statement Summary for Current Year)
        $incomeSummary = self::getIncomeStatement(date('Y-01-01'), date('Y-m-d'));

        return [
            'orders'             => $orderCounts,
            'pending_bank_slips' => $pendingBankSlips,
            'sales'              => $salesMetrics,
            'clearing'           => [
                'gateway_clearing' => round($gatewayClearing, 2),
                'cod_clearing'     => round($codClearing, 2),
                'details'          => $clearingBalances
            ],
            'inventory'          => $invMetrics,
            'top_products'       => $topProducts,
            'payment_breakdown'  => $paymentBreakdown,
            'income_summary'     => $incomeSummary
        ];
    }
}
