<?php
/**
 * Curtiss POS - Card Machine Core Model
 * Manages physical and virtual card payment terminal machines, bank linking,
 * fee rates, branch scoping, and audit logs.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';

class CardMachine
{
    /**
     * Get all card machines with optional branch, active, and deleted filters.
     */
    public static function getAll(?int $branchId = null, bool $activeOnly = false, bool $deletedOnly = false): array
    {
        try {
            $where = [];
            $params = [];

            if ($deletedOnly) {
                $where[] = "cm.deleted_at IS NOT NULL";
            } else {
                $where[] = "cm.deleted_at IS NULL";
                if ($activeOnly) {
                    $where[] = "cm.status = 'active'";
                }
            }

            if ($branchId !== null && $branchId > 0) {
                $where[] = "(cm.branch_id = :branch_id OR cm.branch_id IS NULL)";
                $params[':branch_id'] = $branchId;
            }

            $whereSql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

            return Database::fetchAll("
                SELECT 
                    cm.id,
                    cm.branch_id,
                    cm.name,
                    cm.terminal_id,
                    cm.bank_account_id,
                    cm.bank_provider,
                    cm.fee_percentage,
                    cm.fixed_fee,
                    cm.status,
                    cm.created_at,
                    cm.updated_at,
                    cm.deleted_at,
                    ba.bank_name,
                    ba.account_name,
                    ba.account_number,
                    ba.account_id AS coa_account_id,
                    coa.account_code,
                    coa.account_name AS coa_account_name,
                    b.name AS branch_name
                FROM card_machines cm
                LEFT JOIN bank_accounts ba ON cm.bank_account_id = ba.id
                LEFT JOIN chart_of_accounts coa ON ba.account_id = coa.id
                LEFT JOIN branches b ON cm.branch_id = b.id
                $whereSql
                ORDER BY cm.id ASC
            ", $params);
        } catch (Throwable $e) {
            Logger::error("CardMachine::getAll failed: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Get single card machine by ID.
     */
    public static function getById(int $id): ?array
    {
        try {
            return Database::fetchOne("
                SELECT 
                    cm.id,
                    cm.branch_id,
                    cm.name,
                    cm.terminal_id,
                    cm.bank_account_id,
                    cm.bank_provider,
                    cm.fee_percentage,
                    cm.fixed_fee,
                    cm.status,
                    cm.created_at,
                    cm.updated_at,
                    cm.deleted_at,
                    ba.bank_name,
                    ba.account_name,
                    ba.account_number,
                    ba.account_id AS coa_account_id,
                    coa.account_code,
                    coa.account_name AS coa_account_name,
                    b.name AS branch_name
                FROM card_machines cm
                LEFT JOIN bank_accounts ba ON cm.bank_account_id = ba.id
                LEFT JOIN chart_of_accounts coa ON ba.account_id = coa.id
                LEFT JOIN branches b ON cm.branch_id = b.id
                WHERE cm.id = :id
            ", [':id' => $id]);
        } catch (Throwable $e) {
            Logger::error("CardMachine::getById failed for #{$id}: " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * Get active card machines for POS terminal cashier selection.
     */
    public static function getActiveByBranch(int $branchId): array
    {
        return self::getAll($branchId, true, false);
    }

    /**
     * Create a new card machine.
     */
    public static function create(array $data, int $userId): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $name          = trim($data['name'] ?? '');
            $terminalId    = trim($data['terminal_id'] ?? '');
            $bankAccountId = !empty($data['bank_account_id']) ? (int)$data['bank_account_id'] : 0;
            $bankProvider  = trim($data['bank_provider'] ?? '');
            $feePercentage = round(max(0.00, (float)($data['fee_percentage'] ?? 0.00)), 2);
            $fixedFee      = round(max(0.00, (float)($data['fixed_fee'] ?? 0.00)), 2);
            $branchId      = !empty($data['branch_id']) ? (int)$data['branch_id'] : 1;
            $status        = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

            if (empty($name)) {
                return ['success' => false, 'message' => 'Machine name is required.'];
            }
            if (empty($terminalId)) {
                return ['success' => false, 'message' => 'Terminal ID / Number is required.'];
            }
            if ($bankAccountId <= 0) {
                return ['success' => false, 'message' => 'Please select a linked bank account.'];
            }

            // Verify bank account exists and has a linked COA account
            $bankAcc = Database::fetchOne("
                SELECT id, bank_name, account_name, account_number, account_id 
                FROM bank_accounts 
                WHERE id = :id AND deleted_at IS NULL
            ", [':id' => $bankAccountId]);

            if (!$bankAcc) {
                return ['success' => false, 'message' => 'Selected bank account is invalid or deleted.'];
            }

            if (empty($bankProvider)) {
                $bankProvider = $bankAcc['bank_name'];
            }

            // Case-insensitive duplicate check for name and terminal_id
            $dup = Database::fetchOne("
                SELECT id FROM card_machines 
                WHERE (LOWER(name) = LOWER(:name) OR LOWER(terminal_id) = LOWER(:tid)) 
                  AND branch_id = :b AND deleted_at IS NULL
            ", [':name' => $name, ':tid' => $terminalId, ':b' => $branchId]);

            if ($dup) {
                return ['success' => false, 'message' => 'A card machine with this name or terminal ID already exists in this branch.'];
            }

            $stmt = $db->prepare("
                INSERT INTO card_machines (
                    branch_id, name, terminal_id, bank_account_id, bank_provider,
                    fee_percentage, fixed_fee, status, created_at
                ) VALUES (
                    :branch_id, :name, :terminal_id, :bank_account_id, :bank_provider,
                    :fee_percentage, :fixed_fee, :status, CURRENT_TIMESTAMP
                )
            ");

            $stmt->execute([
                ':branch_id'       => $branchId,
                ':name'            => $name,
                ':terminal_id'     => $terminalId,
                ':bank_account_id' => $bankAccountId,
                ':bank_provider'   => $bankProvider,
                ':fee_percentage'  => $feePercentage,
                ':fixed_fee'       => $fixedFee,
                ':status'          => $status
            ]);

            $newId = (int)$db->lastInsertId();

            Audit::log('CREATE', 'card_machines', (string)$newId, null, [
                'name'            => $name,
                'terminal_id'     => $terminalId,
                'bank_account_id' => $bankAccountId,
                'fee_percentage'  => $feePercentage,
                'fixed_fee'       => $fixedFee,
                'branch_id'       => $branchId,
                'status'          => $status
            ]);

            return ['success' => true, 'message' => "Card Machine '{$name}' created successfully.", 'id' => $newId];
        } catch (Throwable $e) {
            Logger::error("CardMachine::create failed: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error creating card machine: ' . $e->getMessage()];
        }
    }

    /**
     * Update an existing card machine.
     * Note: Updating fee percentage only affects future transactions; historical transactions remain intact.
     */
    public static function update(int $id, array $data, int $userId): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $existing = self::getById($id);
            if (!$existing) {
                return ['success' => false, 'message' => 'Card machine not found.'];
            }

            $name          = trim($data['name'] ?? $existing['name']);
            $terminalId    = trim($data['terminal_id'] ?? $existing['terminal_id']);
            $bankAccountId = !empty($data['bank_account_id']) ? (int)$data['bank_account_id'] : (int)$existing['bank_account_id'];
            $bankProvider  = trim($data['bank_provider'] ?? $existing['bank_provider']);
            $feePercentage = isset($data['fee_percentage']) ? round(max(0.00, (float)$data['fee_percentage']), 2) : (float)$existing['fee_percentage'];
            $fixedFee      = isset($data['fixed_fee']) ? round(max(0.00, (float)$data['fixed_fee']), 2) : (float)$existing['fixed_fee'];
            $branchId      = !empty($data['branch_id']) ? (int)$data['branch_id'] : (int)$existing['branch_id'];

            if (empty($name)) {
                return ['success' => false, 'message' => 'Machine name is required.'];
            }
            if (empty($terminalId)) {
                return ['success' => false, 'message' => 'Terminal ID is required.'];
            }

            // Verify bank account exists
            $bankAcc = Database::fetchOne("
                SELECT id, bank_name FROM bank_accounts WHERE id = :id AND deleted_at IS NULL
            ", [':id' => $bankAccountId]);

            if (!$bankAcc) {
                return ['success' => false, 'message' => 'Selected bank account is invalid or deleted.'];
            }

            if (empty($bankProvider)) {
                $bankProvider = $bankAcc['bank_name'];
            }

            // Duplicate check excluding self
            $dup = Database::fetchOne("
                SELECT id FROM card_machines 
                WHERE (LOWER(name) = LOWER(:name) OR LOWER(terminal_id) = LOWER(:tid)) 
                  AND branch_id = :b AND id != :id AND deleted_at IS NULL
            ", [':name' => $name, ':tid' => $terminalId, ':b' => $branchId, ':id' => $id]);

            if ($dup) {
                return ['success' => false, 'message' => 'Another machine with this name or terminal ID already exists in this branch.'];
            }

            $stmt = $db->prepare("
                UPDATE card_machines SET
                    branch_id       = :branch_id,
                    name            = :name,
                    terminal_id     = :terminal_id,
                    bank_account_id = :bank_account_id,
                    bank_provider   = :bank_provider,
                    fee_percentage  = :fee_percentage,
                    fixed_fee       = :fixed_fee,
                    updated_at      = CURRENT_TIMESTAMP
                WHERE id = :id
            ");

            $stmt->execute([
                ':branch_id'       => $branchId,
                ':name'            => $name,
                ':terminal_id'     => $terminalId,
                ':bank_account_id' => $bankAccountId,
                ':bank_provider'   => $bankProvider,
                ':fee_percentage'  => $feePercentage,
                ':fixed_fee'       => $fixedFee,
                ':id'              => $id
            ]);

            Audit::log('UPDATE', 'card_machines', (string)$id, $existing, [
                'name'            => $name,
                'terminal_id'     => $terminalId,
                'bank_account_id' => $bankAccountId,
                'bank_provider'   => $bankProvider,
                'fee_percentage'  => $feePercentage,
                'fixed_fee'       => $fixedFee,
                'branch_id'       => $branchId
            ]);

            return ['success' => true, 'message' => "Card Machine '{$name}' updated successfully."];
        } catch (Throwable $e) {
            Logger::error("CardMachine::update failed for #{$id}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error updating card machine: ' . $e->getMessage()];
        }
    }

    /**
     * Toggle machine active/inactive status directly.
     */
    public static function toggleStatus(int $id, int $userId): array
    {
        try {
            $machine = self::getById($id);
            if (!$machine) {
                return ['success' => false, 'message' => 'Card machine not found.'];
            }

            $newStatus = ($machine['status'] === 'active') ? 'inactive' : 'active';

            Database::execute("
                UPDATE card_machines SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id
            ", [':status' => $newStatus, ':id' => $id]);

            Audit::log('STATUS_TOGGLE', 'card_machines', (string)$id, ['status' => $machine['status']], ['status' => $newStatus]);

            return ['success' => true, 'message' => "Card Machine status changed to {$newStatus}.", 'new_status' => $newStatus];
        } catch (Throwable $e) {
            Logger::error("CardMachine::toggleStatus failed for #{$id}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error toggling machine status: ' . $e->getMessage()];
        }
    }

    /**
     * Soft delete card machine (preserves historical transaction references).
     */
    public static function delete(int $id, int $userId): array
    {
        try {
            $machine = self::getById($id);
            if (!$machine) {
                return ['success' => false, 'message' => 'Card machine not found.'];
            }

            Database::execute("
                UPDATE card_machines SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id
            ", [':id' => $id]);

            Audit::log('DELETE', 'card_machines', (string)$id, ['deleted_at' => null], ['deleted_at' => date('Y-m-d H:i:s')]);

            return ['success' => true, 'message' => "Card Machine '{$machine['name']}' moved to Trash Bin."];
        } catch (Throwable $e) {
            Logger::error("CardMachine::delete failed for #{$id}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error deleting card machine: ' . $e->getMessage()];
        }
    }

    /**
     * Restore soft-deleted card machine.
     */
    public static function restore(int $id, int $userId): array
    {
        try {
            $machine = self::getById($id);
            if (!$machine) {
                return ['success' => false, 'message' => 'Card machine not found.'];
            }

            Database::execute("
                UPDATE card_machines SET deleted_at = NULL WHERE id = :id
            ", [':id' => $id]);

            Audit::log('RESTORE', 'card_machines', (string)$id, ['deleted_at' => $machine['deleted_at']], ['deleted_at' => null]);

            return ['success' => true, 'message' => "Card Machine '{$machine['name']}' restored successfully."];
        } catch (Throwable $e) {
            Logger::error("CardMachine::restore failed for #{$id}: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Error restoring card machine: ' . $e->getMessage()];
        }
    }

    /**
     * Calculate card fee breakdown for a given machine and gross amount.
     */
    public static function calculateFee(int $machineId, float $grossAmount): array
    {
        $machine = self::getById($machineId);
        if (!$machine || $machine['status'] !== 'active' || !empty($machine['deleted_at'])) {
            return [
                'success'        => false,
                'message'        => 'Invalid or inactive card machine.',
                'fee_percentage' => 0.00,
                'fixed_fee'      => 0.00,
                'fee_amount'     => 0.00,
                'net_amount'     => $grossAmount
            ];
        }

        $gross = round(max(0.00, $grossAmount), 2);
        $feePct = (float)$machine['fee_percentage'];
        $fixedFee = (float)$machine['fixed_fee'];

        $pctFeeAmount = round(($gross * $feePct) / 100.0, 2);
        $totalFeeAmount = round($pctFeeAmount + $fixedFee, 2);
        $netAmount = round(max(0.00, $gross - $totalFeeAmount), 2);

        return [
            'success'        => true,
            'machine_id'     => (int)$machine['id'],
            'machine_name'   => $machine['name'],
            'terminal_id'    => $machine['terminal_id'],
            'bank_name'      => $machine['bank_name'] ?? $machine['bank_provider'],
            'coa_account_id' => (int)($machine['coa_account_id'] ?? 0),
            'gross_amount'   => $gross,
            'fee_percentage' => $feePct,
            'fixed_fee'      => $fixedFee,
            'fee_amount'     => $totalFeeAmount,
            'net_amount'     => $netAmount
        ];
    }
}

