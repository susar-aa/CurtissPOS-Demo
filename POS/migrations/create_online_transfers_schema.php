<?php
/**
 * Curtiss POS - Online Store Stock Transfer & Online Inventory Migration
 * Stage 04: Dedicated Online Inventory, Lot Tracking & Physical-to-Online Multi-Branch Transfer Engine
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

echo "Running Migration: Stage 04 Physical-to-Online Transfers & Online Inventory...\n";

$db = Database::getInstance()->getConnection();

try {
    // 1. Create online_inventory table
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_inventory` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `online_product_id` INT UNSIGNED NOT NULL,
            `online_variant_id` INT UNSIGNED NULL DEFAULT NULL,
            `quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `reserved_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `in_transit_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `low_stock_threshold` DECIMAL(12,2) NOT NULL DEFAULT 5.00,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_onl_inv_prod_var` (`online_product_id`, `online_variant_id`),
            KEY `idx_onl_inv_variant` (`online_variant_id`),
            CONSTRAINT `fk_onl_inv_product` FOREIGN KEY (`online_product_id`) REFERENCES `online_products` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_onl_inv_variant` FOREIGN KEY (`online_variant_id`) REFERENCES `online_product_variants` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_inventory' created or already exists.\n";

    // 2. Create online_stock_lots table
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_stock_lots` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `online_product_id` INT UNSIGNED NOT NULL,
            `online_variant_id` INT UNSIGNED NULL DEFAULT NULL,
            `lot_number` VARCHAR(100) NOT NULL,
            `batch_number` VARCHAR(100) NULL DEFAULT NULL,
            `source_lot_id` INT UNSIGNED NULL DEFAULT NULL,
            `source_branch_id` INT UNSIGNED NULL DEFAULT NULL,
            `unit_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `selling_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `initial_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `remaining_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `reserved_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `expiry_date` DATE NULL DEFAULT NULL,
            `status` ENUM('active', 'depleted', 'expired') NOT NULL DEFAULT 'active',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_onl_lot_prod` (`online_product_id`),
            KEY `idx_onl_lot_var` (`online_variant_id`),
            KEY `idx_onl_lot_src_lot` (`source_lot_id`),
            KEY `idx_onl_lot_src_br` (`source_branch_id`),
            KEY `idx_onl_lot_status` (`status`),
            CONSTRAINT `fk_onl_lot_prod` FOREIGN KEY (`online_product_id`) REFERENCES `online_products` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_onl_lot_var` FOREIGN KEY (`online_variant_id`) REFERENCES `online_product_variants` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_stock_lots' created or already exists.\n";

    // 3. Create online_inventory_movements table
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_inventory_movements` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `online_product_id` INT UNSIGNED NOT NULL,
            `online_variant_id` INT UNSIGNED NULL DEFAULT NULL,
            `lot_id` INT UNSIGNED NULL DEFAULT NULL,
            `movement_type` ENUM('transfer_in', 'transfer_shortage', 'transfer_damage', 'transfer_rejected', 'order_reserved', 'order_released', 'order_dispatched', 'manual_adjustment') NOT NULL,
            `quantity` DECIMAL(12,2) NOT NULL,
            `balance_after` DECIMAL(12,2) NOT NULL,
            `unit_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `reference_type` VARCHAR(50) NOT NULL DEFAULT 'stock_transfer',
            `reference_id` INT UNSIGNED NULL DEFAULT NULL,
            `reference_no` VARCHAR(100) NULL DEFAULT NULL,
            `notes` TEXT NULL DEFAULT NULL,
            `created_by` INT UNSIGNED NULL DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_onl_mov_prod` (`online_product_id`),
            KEY `idx_onl_mov_var` (`online_variant_id`),
            KEY `idx_onl_mov_lot` (`lot_id`),
            KEY `idx_onl_mov_type` (`movement_type`),
            KEY `idx_onl_mov_ref` (`reference_type`, `reference_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_inventory_movements' created or already exists.\n";

    // 4. Create online_stock_transfers table
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_stock_transfers` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `transfer_number` VARCHAR(100) NOT NULL,
            `source_branch_id` INT UNSIGNED NOT NULL,
            `transfer_date` DATE NOT NULL,
            `status` ENUM('draft', 'approved', 'dispatched', 'received', 'partially_received', 'rejected', 'cancelled') NOT NULL DEFAULT 'draft',
            `total_items` INT NOT NULL DEFAULT 0,
            `total_requested_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `total_dispatched_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `total_received_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `total_discrepancy_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `notes` TEXT NULL DEFAULT NULL,
            `created_by` INT UNSIGNED NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `approved_by` INT UNSIGNED NULL DEFAULT NULL,
            `approved_at` DATETIME NULL DEFAULT NULL,
            `dispatched_by` INT UNSIGNED NULL DEFAULT NULL,
            `dispatched_at` DATETIME NULL DEFAULT NULL,
            `received_by` INT UNSIGNED NULL DEFAULT NULL,
            `received_at` DATETIME NULL DEFAULT NULL,
            `rejected_by` INT UNSIGNED NULL DEFAULT NULL,
            `rejected_at` DATETIME NULL DEFAULT NULL,
            `rejection_reason` TEXT NULL DEFAULT NULL,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            `deleted_at` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_ost_number` (`transfer_number`),
            KEY `idx_ost_source_br` (`source_branch_id`),
            KEY `idx_ost_status` (`status`),
            KEY `idx_ost_date` (`transfer_date`),
            CONSTRAINT `fk_ost_source_br` FOREIGN KEY (`source_branch_id`) REFERENCES `branches` (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_stock_transfers' created or already exists.\n";

    // 5. Create online_stock_transfer_items table
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_stock_transfer_items` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `transfer_id` INT UNSIGNED NOT NULL,
            `source_product_id` INT UNSIGNED NOT NULL,
            `source_lot_id` INT UNSIGNED NOT NULL,
            `source_lot_number` VARCHAR(100) NOT NULL,
            `target_online_product_id` INT UNSIGNED NOT NULL,
            `target_online_variant_id` INT UNSIGNED NULL DEFAULT NULL,
            `unit_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `source_selling_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `online_selling_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `requested_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `dispatched_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `received_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `shortage_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `damage_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `rejected_quantity` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `discrepancy_reason` TEXT NULL DEFAULT NULL,
            `target_online_lot_id` INT UNSIGNED NULL DEFAULT NULL,
            `notes` VARCHAR(255) NULL DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_osti_transfer` (`transfer_id`),
            KEY `idx_osti_src_prod` (`source_product_id`),
            KEY `idx_osti_src_lot` (`source_lot_id`),
            KEY `idx_osti_tgt_prod` (`target_online_product_id`),
            KEY `idx_osti_tgt_var` (`target_online_variant_id`),
            KEY `idx_osti_tgt_lot` (`target_online_lot_id`),
            CONSTRAINT `fk_osti_transfer` FOREIGN KEY (`transfer_id`) REFERENCES `online_stock_transfers` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_osti_src_prod` FOREIGN KEY (`source_product_id`) REFERENCES `products` (`id`),
            CONSTRAINT `fk_osti_src_lot` FOREIGN KEY (`source_lot_id`) REFERENCES `product_lots` (`id`),
            CONSTRAINT `fk_osti_tgt_prod` FOREIGN KEY (`target_online_product_id`) REFERENCES `online_products` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_stock_transfer_items' created or already exists.\n";

    echo "Migration completed successfully with zero physical branch schema alterations!\n";
} catch (Throwable $e) {
    echo "Migration Error: " . $e->getMessage() . "\n";
    exit(1);
}
