<?php
/**
 * Curtiss POS - Bank to Bank Transfer System Migration
 * Creates bank_transfers table and registers permissions.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "Starting Bank-to-Bank Transfer migration...\n";

    // 1. Create bank_transfers table
    $sql = "CREATE TABLE IF NOT EXISTS `bank_transfers` (
        `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        `transfer_no` varchar(50) NOT NULL,
        `branch_id` int(10) unsigned NOT NULL DEFAULT 1,
        `from_bank_account_id` int(10) unsigned NOT NULL,
        `to_bank_account_id` int(10) unsigned NOT NULL,
        `transfer_date` date NOT NULL,
        `amount` decimal(12,2) NOT NULL,
        `transfer_charges` decimal(12,2) NOT NULL DEFAULT 0.00,
        `charge_account_id` int(10) unsigned DEFAULT NULL,
        `reference_no` varchar(100) DEFAULT NULL,
        `notes` text DEFAULT NULL,
        `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
        `status` enum('completed','reversed') NOT NULL DEFAULT 'completed',
        `reversal_journal_entry_id` bigint(20) unsigned DEFAULT NULL,
        `reversed_at` datetime DEFAULT NULL,
        `reversed_by` int(10) unsigned DEFAULT NULL,
        `reversal_reason` text DEFAULT NULL,
        `created_by` int(10) unsigned NOT NULL,
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_transfer_no` (`transfer_no`),
        KEY `idx_bt_from_bank` (`from_bank_account_id`),
        KEY `idx_bt_to_bank` (`to_bank_account_id`),
        KEY `idx_bt_branch` (`branch_id`),
        KEY `idx_bt_date` (`transfer_date`),
        KEY `idx_bt_status` (`status`),
        KEY `idx_bt_journal_entry` (`journal_entry_id`),
        KEY `idx_bt_created_by` (`created_by`),
        KEY `idx_bt_branch_status_date` (`branch_id`, `status`, `transfer_date`),
        CONSTRAINT `fk_bt_from_bank` FOREIGN KEY (`from_bank_account_id`) REFERENCES `bank_accounts` (`id`),
        CONSTRAINT `fk_bt_to_bank` FOREIGN KEY (`to_bank_account_id`) REFERENCES `bank_accounts` (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sql);
    echo "[OK] bank_transfers table created or already exists.\n";

    // 2. Add permissions
    $permissions = [
        [
            'code' => 'view_bank_transfers',
            'desc' => 'View bank-to-bank transfer history and vouchers'
        ],
        [
            'code' => 'create_bank_transfer',
            'desc' => 'Create bank-to-bank fund transfers'
        ],
        [
            'code' => 'reverse_bank_transfer',
            'desc' => 'Reverse posted bank-to-bank fund transfers'
        ]
    ];

    $rolesToAssign = [1, 2, 5]; // Super Admin (1), Admin (2), Accountant (5)

    foreach ($permissions as $p) {
        $existing = Database::fetchOne("SELECT id FROM permissions WHERE permission_code = :code", [':code' => $p['code']]);
        if (!$existing) {
            $stmt = $db->prepare("INSERT INTO permissions (permission_code, module, description, created_at) VALUES (:code, 'banking', :desc, NOW())");
            $stmt->execute([':code' => $p['code'], ':desc' => $p['desc']]);
            $permId = (int)$db->lastInsertId();
            echo "[OK] Permission '{$p['code']}' added (ID: {$permId}).\n";
        } else {
            $permId = (int)$existing['id'];
            echo "[INFO] Permission '{$p['code']}' already exists (ID: {$permId}).\n";
        }

        // Assign to roles
        foreach ($rolesToAssign as $roleId) {
            $hasRole = Database::fetchOne("SELECT 1 FROM role_permissions WHERE role_id = :rid AND permission_id = :pid", [
                ':rid' => $roleId,
                ':pid' => $permId
            ]);
            if (!$hasRole) {
                $stmt = $db->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (:rid, :pid)");
                $stmt->execute([':rid' => $roleId, ':pid' => $permId]);
                echo "[OK] Assigned permission '{$p['code']}' to role ID {$roleId}.\n";
            }
        }
    }

    echo "Bank-to-Bank Transfer migration completed successfully!\n";
} catch (Throwable $e) {
    echo "[-] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
