<?php
/**
 * Curtiss POS - Stage 05 Migration: Customer Identity, Phone OTP Authentication & Customer Profiles
 * 
 * Safely creates or updates:
 * - online_customer_otps (single-use expiring OTP codes with attempt tracking & rate limiting)
 * - online_customer_sessions (secure 64-char persistent customer session tokens)
 * - online_customer_addresses (multiple delivery addresses per customer with default address handling)
 * - customers table enhancements (phone_normalized index and online_registered_at column if missing)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

echo "============================================================\n";
echo " MIGRATION: STAGE 05 CUSTOMER IDENTITY & OTP SCHEMA\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

try {
    // 1. Ensure `customers` table has `phone_normalized` and `online_registered_at`
    echo "--- Checking customers table columns ---\n";
    $custCols = $db->query("SHOW COLUMNS FROM `customers`")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('phone_normalized', $custCols, true)) {
        echo "  Adding 'phone_normalized' column to `customers`...\n";
        $db->exec("ALTER TABLE `customers` ADD COLUMN `phone_normalized` VARCHAR(30) NULL AFTER `phone`");
        $db->exec("ALTER TABLE `customers` ADD INDEX `idx_customers_phone_normalized` (`phone_normalized`)");
    }

    if (!in_array('online_registered_at', $custCols, true)) {
        echo "  Adding 'online_registered_at' column to `customers`...\n";
        $db->exec("ALTER TABLE `customers` ADD COLUMN `online_registered_at` DATETIME NULL AFTER `updated_at`");
    }

    // 2. Create `online_customer_otps` table
    echo "--- Creating table: online_customer_otps ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_customer_otps` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `phone` VARCHAR(30) NOT NULL,
            `otp_code` VARCHAR(10) NOT NULL,
            `action` VARCHAR(30) NOT NULL DEFAULT 'login',
            `expires_at` DATETIME NOT NULL,
            `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
            `verified_at` DATETIME NULL,
            `attempts` INT NOT NULL DEFAULT 0,
            `ip_address` VARCHAR(45) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_cust_otp_phone` (`phone`),
            INDEX `idx_cust_otp_expires` (`expires_at`),
            INDEX `idx_cust_otp_verified` (`is_verified`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_customer_otps' is ready.\n";

    // 3. Create `online_customer_sessions` table
    echo "--- Creating table: online_customer_sessions ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_customer_sessions` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `customer_id` INT UNSIGNED NOT NULL,
            `session_token` VARCHAR(64) NOT NULL UNIQUE,
            `phone` VARCHAR(30) NOT NULL,
            `ip_address` VARCHAR(45) NULL,
            `user_agent` VARCHAR(255) NULL,
            `expires_at` DATETIME NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `last_activity_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_cust_sess_cid` (`customer_id`),
            INDEX `idx_cust_sess_expires` (`expires_at`),
            CONSTRAINT `fk_cust_sess_cid` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_customer_sessions' is ready.\n";

    // 4. Create `online_customer_addresses` table
    echo "--- Creating table: online_customer_addresses ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_customer_addresses` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `customer_id` INT UNSIGNED NOT NULL,
            `label` VARCHAR(50) NOT NULL DEFAULT 'Home',
            `recipient_name` VARCHAR(150) NOT NULL,
            `recipient_phone` VARCHAR(30) NOT NULL,
            `address_line1` VARCHAR(255) NOT NULL,
            `address_line2` VARCHAR(255) NULL,
            `city` VARCHAR(100) NOT NULL,
            `district` VARCHAR(100) NOT NULL,
            `postal_code` VARCHAR(20) NULL,
            `is_default` TINYINT(1) NOT NULL DEFAULT 0,
            `delivery_instructions` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            `deleted_at` DATETIME NULL,
            INDEX `idx_cust_addr_cid` (`customer_id`),
            INDEX `idx_cust_addr_default` (`is_default`),
            INDEX `idx_cust_addr_deleted` (`deleted_at`),
            CONSTRAINT `fk_cust_addr_cid` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_customer_addresses' is ready.\n";

    echo "\n============================================================\n";
    echo " STAGE 05 MIGRATION COMPLETED SUCCESSFULLY\n";
    echo "============================================================\n";

} catch (Throwable $e) {
    echo "  [ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
