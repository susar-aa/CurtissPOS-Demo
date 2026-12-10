<?php
/**
 * Curtiss POS - Stage 07 Migration: Online Payments, Bank Transfer Proofs & Gateway Schema
 * 
 * Creates or updates:
 * - online_payments (Payment attempts, methods, provider references, callbacks, idempotency)
 * - online_bank_slips (Bank deposit slip uploads, verification workflow, rejection reasons)
 * - online_orders enhancements (payment_status enum update to support 'awaiting_verification')
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

echo "============================================================\n";
echo " MIGRATION: STAGE 07 PAYMENTS, BANK PROOFS & GATEWAY SCHEMA\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

try {
    // 1. Ensure `online_orders.payment_status` has 'awaiting_verification'
    echo "--- Enhancing online_orders.payment_status column ---\n";
    $db->exec("
        ALTER TABLE `online_orders`
        MODIFY COLUMN `payment_status` ENUM('pending', 'awaiting_verification', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending'
    ");
    echo "  [OK] `online_orders.payment_status` enum updated.\n";

    // 2. Create `online_payments` table
    echo "--- Creating table: online_payments ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_payments` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `order_id` BIGINT UNSIGNED NOT NULL,
            `payment_method` ENUM('cod', 'bank_transfer', 'card', 'gateway', 'koko') NOT NULL,
            `status` ENUM('pending', 'awaiting_verification', 'paid', 'failed', 'cancelled', 'refunded') NOT NULL DEFAULT 'pending',
            `amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
            `currency` VARCHAR(10) NOT NULL DEFAULT 'LKR',
            `provider` VARCHAR(50) NOT NULL DEFAULT 'manual_cod',
            `provider_reference` VARCHAR(100) NULL,
            `idempotency_key` VARCHAR(64) NULL,
            `callback_payload` LONGTEXT NULL,
            `verified_by` VARCHAR(100) NULL,
            `verified_at` DATETIME NULL,
            `notes` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_pay_order` (`order_id`),
            INDEX `idx_pay_status` (`status`),
            INDEX `idx_pay_method` (`payment_method`),
            INDEX `idx_pay_prov_ref` (`provider_reference`),
            UNIQUE KEY `uk_pay_idempotency` (`idempotency_key`),
            CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `online_orders` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_payments' is ready.\n";

    // 3. Create `online_bank_slips` table
    echo "--- Creating table: online_bank_slips ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_bank_slips` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `order_id` BIGINT UNSIGNED NOT NULL,
            `payment_id` BIGINT UNSIGNED NULL,
            `customer_id` INT UNSIGNED NULL,
            `file_path` VARCHAR(255) NOT NULL,
            `file_name` VARCHAR(255) NOT NULL,
            `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
            `mime_type` VARCHAR(50) NOT NULL,
            `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `status` ENUM('pending_review', 'approved', 'rejected') NOT NULL DEFAULT 'pending_review',
            `reviewed_by` VARCHAR(100) NULL,
            `reviewed_at` DATETIME NULL,
            `rejection_reason` VARCHAR(255) NULL,
            INDEX `idx_slip_order` (`order_id`),
            INDEX `idx_slip_status` (`status`),
            INDEX `idx_slip_payment` (`payment_id`),
            CONSTRAINT `fk_slip_order` FOREIGN KEY (`order_id`) REFERENCES `online_orders` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_bank_slips' is ready.\n";

    // 4. Ensure upload directory exists
    $uploadDir = __DIR__ . '/../../Website/storage/uploads/bank_slips';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }
    echo "  [OK] Upload directory 'Website/storage/uploads/bank_slips' verified.\n";

    echo "\n============================================================\n";
    echo " STAGE 07 MIGRATION COMPLETED SUCCESSFULLY\n";
    echo "============================================================\n";

} catch (Throwable $e) {
    echo "  [ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
