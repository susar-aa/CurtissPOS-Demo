<?php
/**
 * Curtiss POS - Stock Usage & Internal Issues Core Component
 * Handles internal product issues (Company, Owner Personal, Staff, Other),
 * lot-level inventory deductions, FIFO allocation, append-only stock ledger,
 * balanced double-entry COA journal postings, and safe reversals.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Accounting.php';

class StockIssue
{
    const TYPE_COMPANY_USAGE = 'company_usage';
    const TYPE_OWNER_PERSONAL = 'owner_personal';
    const TYPE_STAFF_USAGE = 'staff_usage';
    const TYPE_OTHER_INTERNAL = 'other_internal';

    /**
     * Map issue types to human-readable labels
     */
    public static function getTypeLabels(): array
    {
        return [
            self::TYPE_COMPANY_USAGE  => 'Company Usage',
            self::TYPE_OWNER_PERSONAL => 'Owner Personal Usage',
            self::TYPE_STAFF_USAGE    => 'Staff Usage',
            self::TYPE_OTHER_INTERNAL => 'Other Internal Usage',
        ];
    }

    /**
     * Get label for an issue type
     */
    public static function getTypeLabel(string $type): string
    {
        $labels = self::getTypeLabels();
        return $labels[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    /**
     * Get default account code for a given issue type
     */
    public static function getDefaultAccountCode(string $type): string
    {
        switch ($type) {
            case self::TYPE_OWNER_PERSONAL:
                return '3020'; // Owner Drawings / Personal Withdrawals
            case self::TYPE_STAFF_USAGE:
                return '5230'; // Staff Welfare & Consumables Expense
            case self::TYPE_COMPANY_USAGE:
                return '5160'; // General Office Expenses
            case self::TYPE_OTHER_INTERNAL:
            default:
                return '5100'; // General Operating Expenses
        }
    }

    /**
     * Get applicable destination COA accounts for a specific issue type (or all applicable)
     */
    public static function getApplicableAccounts(string $issueType = ''): array
    {
        try {
            $types = ['expense'];
            if ($issueType === self::TYPE_OWNER_PERSONAL) {
                $types = ['equity'];
            } elseif ($issueType === self::TYPE_STAFF_USAGE) {
                // Include staff welfare expense and employee salary advance asset
                $sql = "
                    SELECT id, account_code, account_name, account_type 
                    FROM chart_of_accounts 
                    WHERE status = 'active' 
                      AND (account_type = 'expense' OR account_code IN ('1048', '3020'))
                    ORDER BY account_code ASC
                ";
                return Database::fetchAll($sql);
            } elseif ($issueType === '') {
                // All applicable accounts for filter
                $types = ['expense', 'equity', 'asset'];
            }

            $inClause = "'" . implode("','", array_map('addslashes', $types)) . "'";
            $sql = "
                SELECT id, account_code, account_name, account_type 
                FROM chart_of_accounts 
                WHERE status = 'active' AND account_type IN ({$inClause})
                ORDER BY account_code ASC
            ";
            return Database::fetchAll($sql);
        } catch (Throwable $e) {
            Logger::error("Failed to fetch applicable accounts for stock issue: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Generate atomic unique issue number: ISS-YYYYMM-XXXX
     */
    public static function generateIssueNumber(int $branchId): string
    {
        $prefix = 'ISS-' . date('Ym') . '-';
        $max = Database::fetchOne("
            SELECT MAX(CAST(SUBSTRING(issue_number, 12) AS UNSIGNED)) AS max_seq
            FROM stock_issues
            WHERE issue_number LIKE :pattern
        ", [':pattern' => $prefix . '%']);

        $seq = (int)($max['max_seq'] ?? 0) + 1;
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get active FIFO lots for a product at a branch with remaining stock
     */
    public static function getAvailableLotsForProduct(int $productId, int $branchId): array
    {
        try {
            return Database::fetchAll("
                SELECT id, lot_number, cost, selling_price, remaining_quantity, expiry_date, batch_number
                FROM product_lots
                WHERE product_id = :p 
                  AND branch_id = :b 
                  AND remaining_quantity > 0.00
                  AND status = 'active'
                ORDER BY (expiry_date IS NOT NULL AND expiry_date != '') DESC, expiry_date ASC, id ASC
            ", [':p' => $productId, ':b' => $branchId]);
        } catch (Throwable $e) {
            Logger::error("Failed to get available lots for product #$productId: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Create and confirm a Stock Issue document
     */
    public static function create(array $data, int $userId, int $branchId): array
    {
        $db = Database::getInstance()->getConnection();
        $isNested = $db->inTransaction();

        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            $issueDate = !empty($data['issue_date']) ? trim($data['issue_date']) : date('Y-m-d');
            $issueType = trim($data['issue_type'] ?? self::TYPE_COMPANY_USAGE);
            $department = !empty($data['department']) ? trim($data['department']) : null;
            $recipientName = !empty($data['recipient_name']) ? trim($data['recipient_name']) : null;
            $reason = trim($data['reason'] ?? '');
            $notes = !empty($data['notes']) ? trim($data['notes']) : null;
            $accountId = (int)($data['account_id'] ?? 0);
            $items = !empty($data['items']) && is_array($data['items']) ? $data['items'] : [];

            // Validation
            if (!in_array($issueType, [self::TYPE_COMPANY_USAGE, self::TYPE_OWNER_PERSONAL, self::TYPE_STAFF_USAGE, self::TYPE_OTHER_INTERNAL], true)) {
                throw new InvalidArgumentException("Invalid issue type '{$issueType}'.");
            }

            if (empty($reason)) {
                throw new InvalidArgumentException("Issue reason/description is required.");
            }

            if (empty($items)) {
                throw new InvalidArgumentException("At least one product item must be specified.");
            }

            // Resolve Destination Account
            if ($accountId <= 0) {
                $defCode = self::getDefaultAccountCode($issueType);
                $defAcc = Accounting::getAccountByCode($defCode);
                if (!$defAcc) {
                    throw new RuntimeException("Default COA account [{$defCode}] for issue type '{$issueType}' not found.");
                }
                $accountId = (int)$defAcc['id'];
            } else {
                $targetAcc = Database::fetchOne("SELECT id, account_code, account_name, account_type FROM chart_of_accounts WHERE id = :id AND status = 'active'", [':id' => $accountId]);
                if (!$targetAcc) {
                    throw new InvalidArgumentException("Selected destination account #{$accountId} is invalid or inactive.");
                }
            }

            $issueNumber = self::generateIssueNumber($branchId);
            $totalQty = 0.00;
            $totalCost = 0.00;
            $processedItems = [];

            // Inventory Asset Account ID (1200)
            $invAssetAcc = Accounting::getAccountByCode(Accounting::CODE_INVENTORY_ASSET);
            if (!$invAssetAcc) {
                throw new RuntimeException("Chart of Accounts Inventory Asset account (1200) not found.");
            }
            $invAssetAccountId = (int)$invAssetAcc['id'];

            // Process each line item
            foreach ($items as $idx => $line) {
                $productId = (int)($line['product_id'] ?? 0);
                $qty = (float)($line['quantity'] ?? 0);
                $lotId = (int)($line['lot_id'] ?? 0);
                $lineNotes = !empty($line['notes']) ? trim($line['notes']) : null;

                if ($productId <= 0) {
                    throw new InvalidArgumentException("Item #" . ($idx + 1) . " has an invalid product.");
                }

                if ($qty <= 0.0001) {
                    throw new InvalidArgumentException("Item #" . ($idx + 1) . " quantity must be greater than zero.");
                }

                // Lock product row to prevent concurrency races
                $prod = Database::fetchOne("SELECT id, name, barcode, sku FROM products WHERE id = :id FOR UPDATE", [':id' => $productId]);
                if (!$prod) {
                    throw new RuntimeException("Product #{$productId} not found.");
                }

                // If lotId not provided or <= 0, automatically allocate via FIFO
                if ($lotId <= 0) {
                    $availableLots = Database::fetchAll("
                        SELECT id, lot_number, cost, remaining_quantity 
                        FROM product_lots 
                        WHERE product_id = :p AND branch_id = :b AND remaining_quantity > 0.00 AND status = 'active'
                        ORDER BY (expiry_date IS NOT NULL AND expiry_date != '') DESC, expiry_date ASC, id ASC
                        FOR UPDATE
                    ", [':p' => $productId, ':b' => $branchId]);

                    if (empty($availableLots)) {
                        throw new RuntimeException("No available active stock lots found for product '{$prod['name']}'. Cannot issue without stock.");
                    }

                    // Pick the first FIFO lot that can satisfy (or partial allocation)
                    $selectedLot = null;
                    foreach ($availableLots as $l) {
                        if ((float)$l['remaining_quantity'] >= $qty) {
                            $selectedLot = $l;
                            break;
                        }
                    }
                    if (!$selectedLot) {
                        $selectedLot = $availableLots[0]; // oldest lot
                    }
                    $lotId = (int)$selectedLot['id'];
                }

                // Lock selected lot
                $lot = Database::fetchOne("
                    SELECT id, lot_number, cost, remaining_quantity, status 
                    FROM product_lots 
                    WHERE id = :id AND product_id = :p AND branch_id = :b 
                    FOR UPDATE
                ", [':id' => $lotId, ':p' => $productId, ':b' => $branchId]);

                if (!$lot) {
                    throw new RuntimeException("Stock lot #{$lotId} not found for product '{$prod['name']}' in branch #{$branchId}.");
                }

                $availableLotQty = (float)$lot['remaining_quantity'];
                if ($qty > $availableLotQty) {
                    throw new RuntimeException("Insufficient stock in lot '{$lot['lot_number']}' for product '{$prod['name']}'. Requested: {$qty}, Available: {$availableLotQty}. Stock issues cannot create negative stock.");
                }

                // Lock branch inventory
                $bi = Database::fetchOne("
                    SELECT quantity FROM branch_inventory 
                    WHERE branch_id = :b AND product_id = :p 
                    FOR UPDATE
                ", [':b' => $branchId, ':p' => $productId]);

                $invBefore = $bi ? (float)$bi['quantity'] : 0.00;
                if ($qty > $invBefore) {
                    throw new RuntimeException("Insufficient branch inventory for product '{$prod['name']}'. Requested: {$qty}, Available: {$invBefore}.");
                }

                $lotCost = (float)$lot['cost'];
                $lineTotalCost = round($qty * $lotCost, 2);

                $lotAfter = round($availableLotQty - $qty, 4);
                $lotStatus = $lotAfter <= 0.0001 ? 'depleted' : 'active';

                // Deduct lot remaining quantity
                $db->prepare("
                    UPDATE product_lots 
                    SET remaining_quantity = :rem, status = :st, updated_at = NOW() 
                    WHERE id = :id
                ")->execute([':rem' => $lotAfter, ':st' => $lotStatus, ':id' => $lotId]);

                // Deduct branch inventory
                $invAfter = round($invBefore - $qty, 4);
                $db->prepare("
                    UPDATE branch_inventory 
                    SET quantity = :q, updated_at = NOW() 
                    WHERE branch_id = :b AND product_id = :p
                ")->execute([':q' => $invAfter, ':b' => $branchId, ':p' => $productId]);

                // Append to Stock Ledger
                $db->prepare("
                    INSERT INTO stock_ledger (
                        branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id
                    ) VALUES (
                        :b, :p, :lot, 'stock_issue', :q, :bal, :ref, :notes, :u
                    )
                ")->execute([
                    ':b'     => $branchId,
                    ':p'     => $productId,
                    ':lot'   => $lotId,
                    ':q'     => -$qty, // negative quantity representing deduction
                    ':bal'   => $invAfter,
                    ':ref'   => $issueNumber,
                    ':notes' => "Stock Issue (" . self::getTypeLabel($issueType) . "): " . $reason,
                    ':u'     => $userId
                ]);

                $totalQty += $qty;
                $totalCost += $lineTotalCost;

                $processedItems[] = [
                    'product_id'   => $productId,
                    'lot_id'       => $lotId,
                    'quantity'     => $qty,
                    'unit_cost'    => $lotCost,
                    'total_cost'   => $lineTotalCost,
                    'stock_before' => $invBefore,
                    'stock_after'  => $invAfter,
                    'notes'        => $lineNotes
                ];
            }

            $totalCost = round($totalCost, 2);

            // Insert stock_issues header
            $stmtHeader = $db->prepare("
                INSERT INTO stock_issues (
                    issue_number, branch_id, issue_date, issue_type, department, recipient_name,
                    account_id, reason, notes, total_qty, total_cost, status,
                    created_by, approved_by, approved_at
                ) VALUES (
                    :no, :b, :dt, :type, :dept, :recip,
                    :acc, :reason, :notes, :tqty, :tcost, 'confirmed',
                    :u, :u_app, NOW()
                )
            ");

            $stmtHeader->execute([
                ':no'     => $issueNumber,
                ':b'      => $branchId,
                ':dt'     => $issueDate,
                ':type'   => $issueType,
                ':dept'   => $department,
                ':recip'  => $recipientName,
                ':acc'    => $accountId,
                ':reason' => $reason,
                ':notes'  => $notes,
                ':tqty'   => $totalQty,
                ':tcost'  => $totalCost,
                ':u'      => $userId,
                ':u_app'  => $userId // approved immediately by the creating authorized user
            ]);

            $issueId = (int)$db->lastInsertId();

            // Insert line items
            $stmtItem = $db->prepare("
                INSERT INTO stock_issue_items (
                    stock_issue_id, product_id, lot_id, quantity, unit_cost, total_cost,
                    stock_before, stock_after, notes
                ) VALUES (
                    :iss_id, :p, :lot, :q, :ucost, :tcost,
                    :sb, :sa, :notes
                )
            ");

            foreach ($processedItems as $pItem) {
                $stmtItem->execute([
                    ':iss_id' => $issueId,
                    ':p'      => $pItem['product_id'],
                    ':lot'    => $pItem['lot_id'],
                    ':q'      => $pItem['quantity'],
                    ':ucost'  => $pItem['unit_cost'],
                    ':tcost'  => $pItem['total_cost'],
                    ':sb'     => $pItem['stock_before'],
                    ':sa'     => $pItem['stock_after'],
                    ':notes'  => $pItem['notes']
                ]);
            }

            // Double-Entry Accounting Entry
            $journalEntryId = null;
            if ($totalCost > 0.00) {
                $typeLabel = self::getTypeLabel($issueType);
                $lines = [
                    // Debit: Destination Account (Expense / Owner Drawings / Staff Advance)
                    [
                        'account_id' => $accountId,
                        'debit'      => $totalCost,
                        'credit'     => 0.00,
                        'memo'       => "Stock Issue #{$issueNumber} ({$typeLabel}) - {$reason}"
                    ],
                    // Credit: Inventory Asset (1200)
                    [
                        'account_id' => $invAssetAccountId,
                        'debit'      => 0.00,
                        'credit'     => $totalCost,
                        'memo'       => "Inventory Issued #{$issueNumber} - {$reason}"
                    ]
                ];

                $jeHeader = [
                    'branch_id'   => $branchId,
                    'entry_date'  => $issueDate,
                    'source_type' => 'stock_issue',
                    'source_id'   => $issueId,
                    'description' => "Stock Issue #{$issueNumber} ({$typeLabel}): {$reason}",
                    'created_by'  => $userId
                ];

                $jeRes = Accounting::postJournalEntry($jeHeader, $lines);
                if ($jeRes['success']) {
                    $journalEntryId = (int)($jeRes['journal_id'] ?? $jeRes['journal_entry_id'] ?? 0);
                    $db->prepare("UPDATE stock_issues SET journal_entry_id = :je WHERE id = :id")
                       ->execute([':je' => $journalEntryId, ':id' => $issueId]);
                } else {
                    throw new RuntimeException("Accounting entry failure: " . ($jeRes['message'] ?? 'Could not post balanced journal lines.'));
                }
            }

            if (!$isNested) {
                $db->commit();
            }

            Audit::log(
                'STOCK_ISSUE_CREATED',
                'inventory',
                (string)$issueId,
                null,
                [
                    'issue_number'     => $issueNumber,
                    'branch_id'        => $branchId,
                    'issue_type'       => $issueType,
                    'total_qty'        => $totalQty,
                    'total_cost'       => $totalCost,
                    'account_id'       => $accountId,
                    'journal_entry_id' => $journalEntryId
                ]
            );

            return [
                'success'      => true,
                'id'           => $issueId,
                'issue_number' => $issueNumber,
                'total_qty'    => $totalQty,
                'total_cost'   => $totalCost,
                'message'      => "Stock Issue #{$issueNumber} created and confirmed successfully."
            ];

        } catch (Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to create stock issue: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Reverse / Cancel an existing Stock Issue
     */
    public static function reverse(int $issueId, string $reversalReason, int $userId, int $branchId): array
    {
        $db = Database::getInstance()->getConnection();
        $isNested = $db->inTransaction();

        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            if (empty(trim($reversalReason))) {
                throw new InvalidArgumentException("Reversal reason is required.");
            }

            // Lock stock_issue record
            $issue = Database::fetchOne("
                SELECT * FROM stock_issues 
                WHERE id = :id AND branch_id = :b 
                FOR UPDATE
            ", [':id' => $issueId, ':b' => $branchId]);

            if (!$issue) {
                throw new RuntimeException("Stock issue #{$issueId} not found in this branch.");
            }

            if ($issue['status'] === 'reversed') {
                throw new RuntimeException("Stock issue #{$issue['issue_number']} has already been reversed.");
            }

            $items = Database::fetchAll("
                SELECT * FROM stock_issue_items 
                WHERE stock_issue_id = :id
            ", [':id' => $issueId]);

            if (empty($items)) {
                throw new RuntimeException("No items found for stock issue #{$issue['issue_number']}.");
            }

            // Restore inventory & lots
            foreach ($items as $item) {
                $productId = (int)$item['product_id'];
                $lotId = (int)$item['lot_id'];
                $qty = (float)$item['quantity'];

                // Restore Lot
                $lot = Database::fetchOne("
                    SELECT id, remaining_quantity 
                    FROM product_lots 
                    WHERE id = :id 
                    FOR UPDATE
                ", [':id' => $lotId]);

                if ($lot) {
                    $newLotQty = round((float)$lot['remaining_quantity'] + $qty, 4);
                    $db->prepare("
                        UPDATE product_lots 
                        SET remaining_quantity = :rem, status = 'active', updated_at = NOW() 
                        WHERE id = :id
                    ")->execute([':rem' => $newLotQty, ':id' => $lotId]);
                }

                // Restore Branch Inventory
                $bi = Database::fetchOne("
                    SELECT quantity FROM branch_inventory 
                    WHERE branch_id = :b AND product_id = :p 
                    FOR UPDATE
                ", [':b' => $branchId, ':p' => $productId]);

                $currentInv = $bi ? (float)$bi['quantity'] : 0.00;
                $newInvQty = round($currentInv + $qty, 4);

                if ($bi) {
                    $db->prepare("
                        UPDATE branch_inventory 
                        SET quantity = :q, updated_at = NOW() 
                        WHERE branch_id = :b AND product_id = :p
                    ")->execute([':q' => $newInvQty, ':b' => $branchId, ':p' => $productId]);
                } else {
                    $db->prepare("
                        INSERT INTO branch_inventory (branch_id, product_id, quantity) 
                        VALUES (:b, :p, :q)
                    ")->execute([':b' => $branchId, ':p' => $productId, ':q' => $newInvQty]);
                }

                // Append Reversal Entry to Stock Ledger
                $db->prepare("
                    INSERT INTO stock_ledger (
                        branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id
                    ) VALUES (
                        :b, :p, :lot, 'stock_issue_reversal', :q, :bal, :ref, :notes, :u
                    )
                ")->execute([
                    ':b'     => $branchId,
                    ':p'     => $productId,
                    ':lot'   => $lotId,
                    ':q'     => $qty, // positive quantity representing restoration
                    ':bal'   => $newInvQty,
                    ':ref'   => $issue['issue_number'] . '-REV',
                    ':notes' => "Reversal of Issue #{$issue['issue_number']}: " . $reversalReason,
                    ':u'     => $userId
                ]);
            }

            // Post Reversing Journal Entry
            $revJournalId = null;
            $totalCost = (float)$issue['total_cost'];
            if ($totalCost > 0.00) {
                $invAssetAcc = Accounting::getAccountByCode(Accounting::CODE_INVENTORY_ASSET);
                $invAssetAccountId = (int)$invAssetAcc['id'];
                $destAccountId = (int)$issue['account_id'];

                $lines = [
                    // Debit: Inventory Asset (1200) - Inventory restored
                    [
                        'account_id' => $invAssetAccountId,
                        'debit'      => $totalCost,
                        'credit'     => 0.00,
                        'memo'       => "Stock Reversal #{$issue['issue_number']} - {$reversalReason}"
                    ],
                    // Credit: Destination Account (Expense / Drawings) - Offset previous debit
                    [
                        'account_id' => $destAccountId,
                        'debit'      => 0.00,
                        'credit'     => $totalCost,
                        'memo'       => "Issue Offset #{$issue['issue_number']} - {$reversalReason}"
                    ]
                ];

                $jeHeader = [
                    'branch_id'   => $branchId,
                    'entry_date'  => date('Y-m-d'),
                    'source_type' => 'stock_issue_reversal',
                    'source_id'   => $issueId,
                    'description' => "Reversal of Stock Issue #{$issue['issue_number']}: {$reversalReason}",
                    'created_by'  => $userId
                ];

                $jeRes = Accounting::postJournalEntry($jeHeader, $lines);
                if ($jeRes['success']) {
                    $revJournalId = (int)($jeRes['journal_id'] ?? $jeRes['journal_entry_id'] ?? 0);
                } else {
                    throw new RuntimeException("Accounting reversal failure: " . ($jeRes['message'] ?? 'Could not post balanced reversal journal lines.'));
                }
            }

            // Update issue status
            $db->prepare("
                UPDATE stock_issues 
                SET status = 'reversed',
                    reversal_journal_entry_id = :rje,
                    reversal_reason = :rr,
                    reversed_by = :ru,
                    reversed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ")->execute([
                ':rje' => $revJournalId,
                ':rr'  => $reversalReason,
                ':ru'  => $userId,
                ':id'  => $issueId
            ]);

            if (!$isNested) {
                $db->commit();
            }

            Audit::log(
                'STOCK_ISSUE_REVERSED',
                'inventory',
                (string)$issueId,
                ['status' => 'confirmed'],
                [
                    'status'                    => 'reversed',
                    'reversal_reason'           => $reversalReason,
                    'reversed_by'               => $userId,
                    'reversal_journal_entry_id' => $revJournalId
                ]
            );

            return [
                'success' => true,
                'message' => "Stock Issue #{$issue['issue_number']} reversed successfully. Stock and accounting reconciled."
            ];

        } catch (Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to reverse stock issue #$issueId: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Find single issue with full details and item lines
     */
    public static function find(int $id, ?int $branchId = null): ?array
    {
        try {
            $params = [':id' => $id];
            $branchSql = "";
            if ($branchId !== null && $branchId > 0) {
                $branchSql = "AND si.branch_id = :b";
                $params[':b'] = $branchId;
            }

            $issue = Database::fetchOne("
                SELECT si.*,
                       b.name AS branch_name,
                       b.code AS branch_code,
                       coa.account_code,
                       coa.account_name,
                       coa.account_type,
                       u_cre.full_name AS creator_name,
                       u_cre.username AS creator_username,
                       u_app.full_name AS approver_name,
                       u_rev.full_name AS reverser_name,
                       je.entry_number AS journal_entry_number,
                       rje.entry_number AS reversal_journal_number
                FROM stock_issues si
                JOIN branches b ON si.branch_id = b.id
                JOIN chart_of_accounts coa ON si.account_id = coa.id
                LEFT JOIN users u_cre ON si.created_by = u_cre.id
                LEFT JOIN users u_app ON si.approved_by = u_app.id
                LEFT JOIN users u_rev ON si.reversed_by = u_rev.id
                LEFT JOIN journal_entries je ON si.journal_entry_id = je.id
                LEFT JOIN journal_entries rje ON si.reversal_journal_entry_id = rje.id
                WHERE si.id = :id {$branchSql}
            ", $params);

            if (!$issue) {
                return null;
            }

            // Fetch items
            $items = Database::fetchAll("
                SELECT sii.*,
                       p.name AS product_name,
                       p.barcode,
                       COALESCE(p.sku, p.barcode) AS sku,
                       pl.lot_number,
                       pl.selling_price AS lot_selling_price,
                       pl.expiry_date
                FROM stock_issue_items sii
                JOIN products p ON sii.product_id = p.id
                JOIN product_lots pl ON sii.lot_id = pl.id
                WHERE sii.stock_issue_id = :iss_id
                ORDER BY sii.id ASC
            ", [':iss_id' => $id]);

            $issue['items'] = $items;
            $issue['type_label'] = self::getTypeLabel($issue['issue_type']);

            return $issue;
        } catch (Throwable $e) {
            Logger::error("Failed to find stock issue #$id: " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * Paginated and filtered list of Stock Issues with summary statistics
     */
    public static function list(array $filters = [], int $page = 1, int $limit = 25, ?int $branchId = null): array
    {
        try {
            $where = ["1=1"];
            $params = [];

            if ($branchId !== null && $branchId > 0) {
                $where[] = "si.branch_id = :b";
                $params[':b'] = $branchId;
            }

            // Filter: Issue Type
            if (!empty($filters['issue_type'])) {
                $where[] = "si.issue_type = :itype";
                $params[':itype'] = trim($filters['issue_type']);
            }

            // Filter: Status
            if (!empty($filters['status'])) {
                $where[] = "si.status = :status";
                $params[':status'] = trim($filters['status']);
            }

            // Filter: Department
            if (!empty($filters['department'])) {
                $where[] = "si.department = :dept";
                $params[':dept'] = trim($filters['department']);
            }

            // Filter: Recipient
            if (!empty($filters['recipient_name'])) {
                $where[] = "si.recipient_name LIKE :recip";
                $params[':recip'] = '%' . trim($filters['recipient_name']) . '%';
            }

            // Filter: Date Range
            if (!empty($filters['start_date'])) {
                $where[] = "si.issue_date >= :sdate";
                $params[':sdate'] = trim($filters['start_date']);
            }
            if (!empty($filters['end_date'])) {
                $where[] = "si.issue_date <= :edate";
                $params[':edate'] = trim($filters['end_date']);
            }

            // Filter: Account ID
            if (!empty($filters['account_id'])) {
                $where[] = "si.account_id = :acc_id";
                $params[':acc_id'] = (int)$filters['account_id'];
            }

            // Universal Floating Real-Time Search across all columns
            if (!empty($filters['search'])) {
                $searchTerm = '%' . trim($filters['search']) . '%';
                $cleanNum = preg_replace('/[^0-9.]/', '', $filters['search']);

                $searchConditions = [
                    "si.issue_number LIKE :s1",
                    "si.reason LIKE :s2",
                    "si.department LIKE :s3",
                    "si.recipient_name LIKE :s4",
                    "coa.account_code LIKE :s5",
                    "coa.account_name LIKE :s6",
                    "u_cre.full_name LIKE :s7",
                    "u_cre.username LIKE :s8",
                    "b.name LIKE :s9",
                    "si.notes LIKE :s10"
                ];

                for ($i = 1; $i <= 10; $i++) {
                    $params[":s{$i}"] = $searchTerm;
                }

                if ($cleanNum !== '' && is_numeric($cleanNum)) {
                    $searchConditions[] = "CAST(si.total_qty AS CHAR) LIKE :s_num1";
                    $searchConditions[] = "CAST(si.total_cost AS CHAR) LIKE :s_num2";
                    $searchConditions[] = "CONCAT('LKR ', FORMAT(si.total_cost, 2)) LIKE :s_num3";
                    $searchConditions[] = "CONCAT('Rs. ', FORMAT(si.total_cost, 2)) LIKE :s_num4";
                    $searchConditions[] = "CONCAT(FORMAT(si.total_cost, 2)) LIKE :s_num5";

                    $numTerm = '%' . $cleanNum . '%';
                    $params[':s_num1'] = $numTerm;
                    $params[':s_num2'] = $numTerm;
                    $params[':s_num3'] = $searchTerm;
                    $params[':s_num4'] = $searchTerm;
                    $params[':s_num5'] = $searchTerm;
                }

                $where[] = "(" . implode(" OR ", $searchConditions) . ")";
            }

            $whereSql = "WHERE " . implode(" AND ", $where);

            // Summary Stats Query
            $summarySql = "
                SELECT 
                    COUNT(*) AS total_records,
                    COALESCE(SUM(CASE WHEN si.status = 'confirmed' THEN si.total_qty ELSE 0 END), 0) AS total_qty_confirmed,
                    COALESCE(SUM(CASE WHEN si.status = 'confirmed' THEN si.total_cost ELSE 0 END), 0) AS total_cost_confirmed,
                    COALESCE(SUM(CASE WHEN si.status = 'reversed' THEN si.total_cost ELSE 0 END), 0) AS total_cost_reversed
                FROM stock_issues si
                JOIN branches b ON si.branch_id = b.id
                JOIN chart_of_accounts coa ON si.account_id = coa.id
                LEFT JOIN users u_cre ON si.created_by = u_cre.id
                {$whereSql}
            ";
            $summaryRow = Database::fetchOne($summarySql, $params);

            $totalItems = (int)($summaryRow['total_records'] ?? 0);
            $limit = in_array($limit, [25, 50, 75, 100, 500], true) ? $limit : 25;
            $totalPages = max(1, (int)ceil($totalItems / $limit));
            $page = max(1, min($page, $totalPages));
            $offset = (int)(($page - 1) * $limit);

            // Data Query with Explicit Columns
            $dataSql = "
                SELECT 
                    si.id,
                    si.issue_number,
                    si.branch_id,
                    si.issue_date,
                    si.issue_type,
                    si.department,
                    si.recipient_name,
                    si.account_id,
                    si.reason,
                    si.total_qty,
                    si.total_cost,
                    si.status,
                    si.journal_entry_id,
                    si.created_by,
                    si.created_at,
                    b.name AS branch_name,
                    coa.account_code,
                    coa.account_name,
                    u_cre.full_name AS creator_name,
                    (SELECT COUNT(*) FROM stock_issue_items WHERE stock_issue_id = si.id) AS item_count
                FROM stock_issues si
                JOIN branches b ON si.branch_id = b.id
                JOIN chart_of_accounts coa ON si.account_id = coa.id
                LEFT JOIN users u_cre ON si.created_by = u_cre.id
                {$whereSql}
                ORDER BY si.id DESC
                LIMIT {$limit} OFFSET {$offset}
            ";

            $items = Database::fetchAll($dataSql, $params);

            // Format type labels
            foreach ($items as &$it) {
                $it['type_label'] = self::getTypeLabel($it['issue_type']);
            }

            return [
                'items'               => $items,
                'totalItems'          => $totalItems,
                'page'                => $page,
                'limit'               => $limit,
                'totalPages'          => $totalPages,
                'totalQtyConfirmed'   => (float)($summaryRow['total_qty_confirmed'] ?? 0),
                'totalCostConfirmed'  => (float)($summaryRow['total_cost_confirmed'] ?? 0),
                'totalCostReversed'   => (float)($summaryRow['total_cost_reversed'] ?? 0),
            ];

        } catch (Throwable $e) {
            Logger::error("Failed to list stock issues: " . $e->getMessage(), $e);
            return [
                'items'              => [],
                'totalItems'         => 0,
                'page'               => 1,
                'limit'              => $limit,
                'totalPages'         => 1,
                'totalQtyConfirmed'  => 0,
                'totalCostConfirmed' => 0,
                'totalCostReversed'  => 0
            ];
        }
    }

    /**
     * Distinct departments for filter dropdown
     */
    public static function getDistinctDepartments(?int $branchId = null): array
    {
        try {
            $params = [];
            $branchSql = "";
            if ($branchId !== null && $branchId > 0) {
                $branchSql = "WHERE branch_id = :b";
                $params[':b'] = $branchId;
            }
            $rows = Database::fetchAll("
                SELECT DISTINCT department 
                FROM stock_issues 
                {$branchSql} 
                AND department IS NOT NULL AND department != '' 
                ORDER BY department ASC
            ", $params);
            return array_column($rows, 'department');
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Comprehensive reports & analytics breakdown
     */
    public static function getReports(array $filters = [], ?int $branchId = null): array
    {
        try {
            $where = ["si.status = 'confirmed'"];
            $params = [];

            if ($branchId !== null && $branchId > 0) {
                $where[] = "si.branch_id = :b";
                $params[':b'] = $branchId;
            }

            if (!empty($filters['start_date'])) {
                $where[] = "si.issue_date >= :sdate";
                $params[':sdate'] = trim($filters['start_date']);
            }
            if (!empty($filters['end_date'])) {
                $where[] = "si.issue_date <= :edate";
                $params[':edate'] = trim($filters['end_date']);
            }
            if (!empty($filters['issue_type'])) {
                $where[] = "si.issue_type = :itype";
                $params[':itype'] = trim($filters['issue_type']);
            }
            if (!empty($filters['department'])) {
                $where[] = "si.department = :dept";
                $params[':dept'] = trim($filters['department']);
            }

            $whereSql = "WHERE " . implode(" AND ", $where);

            // 1. Breakdown by Issue Type
            $byType = Database::fetchAll("
                SELECT 
                    si.issue_type,
                    COUNT(*) AS issue_count,
                    COALESCE(SUM(si.total_qty), 0) AS total_qty,
                    COALESCE(SUM(si.total_cost), 0) AS total_cost
                FROM stock_issues si
                {$whereSql}
                GROUP BY si.issue_type
                ORDER BY total_cost DESC
            ", $params);

            foreach ($byType as &$bt) {
                $bt['type_label'] = self::getTypeLabel($bt['issue_type']);
            }

            // 2. Breakdown by Department
            $byDept = Database::fetchAll("
                SELECT 
                    COALESCE(NULLIF(si.department, ''), 'General / Unassigned') AS dept_name,
                    COUNT(*) AS issue_count,
                    COALESCE(SUM(si.total_qty), 0) AS total_qty,
                    COALESCE(SUM(si.total_cost), 0) AS total_cost
                FROM stock_issues si
                {$whereSql}
                GROUP BY dept_name
                ORDER BY total_cost DESC
            ", $params);

            // 3. Breakdown by Destination Account
            $byAccount = Database::fetchAll("
                SELECT 
                    coa.account_code,
                    coa.account_name,
                    COUNT(*) AS issue_count,
                    COALESCE(SUM(si.total_cost), 0) AS total_cost
                FROM stock_issues si
                JOIN chart_of_accounts coa ON si.account_id = coa.id
                {$whereSql}
                GROUP BY coa.id
                ORDER BY total_cost DESC
            ", $params);

            // 4. Top Issued Products
            $byProduct = Database::fetchAll("
                SELECT 
                    p.id AS product_id,
                    p.name AS product_name,
                    p.barcode,
                    COALESCE(p.sku, p.barcode) AS sku,
                    COALESCE(SUM(sii.quantity), 0) AS total_qty,
                    COALESCE(SUM(sii.total_cost), 0) AS total_cost
                FROM stock_issue_items sii
                JOIN stock_issues si ON sii.stock_issue_id = si.id
                JOIN products p ON sii.product_id = p.id
                {$whereSql}
                GROUP BY p.id
                ORDER BY total_cost DESC
                LIMIT 15
            ", $params);

            // 5. Monthly Trend
            $monthlyTrend = Database::fetchAll("
                SELECT 
                    DATE_FORMAT(si.issue_date, '%Y-%m') AS ym,
                    COUNT(*) AS issue_count,
                    COALESCE(SUM(si.total_qty), 0) AS total_qty,
                    COALESCE(SUM(si.total_cost), 0) AS total_cost
                FROM stock_issues si
                {$whereSql}
                GROUP BY ym
                ORDER BY ym DESC
                LIMIT 12
            ", $params);

            return [
                'byType'        => $byType,
                'byDept'        => $byDept,
                'byAccount'     => $byAccount,
                'byProduct'     => $byProduct,
                'monthlyTrend'  => $monthlyTrend
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to generate stock issue reports: " . $e->getMessage(), $e);
            return [
                'byType'        => [],
                'byDept'        => [],
                'byAccount'     => [],
                'byProduct'     => [],
                'monthlyTrend'  => []
            ];
        }
    }
}
