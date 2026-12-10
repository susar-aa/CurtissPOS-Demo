<?php
/**
 * Curtiss POS - Migration: Online Store Fulfillment, Courier Tracking & Returns Schema
 * Stage 08: Order Fulfillment, Dispatching, Courier Tracking & Returns/Cancellations
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

$db = Database::getInstance()->getConnection();

echo "Running Migration: Create Online Store Fulfillment, Courier Tracking & Returns Schema...\n";

// 1. Create online_couriers table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_couriers` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(100) NOT NULL,
        `code` VARCHAR(50) NOT NULL,
        `contact_phone` VARCHAR(30) NULL DEFAULT NULL,
        `contact_email` VARCHAR(100) NULL DEFAULT NULL,
        `tracking_url_template` VARCHAR(255) NULL DEFAULT NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `notes` TEXT NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_onl_courier_code` (`code`),
        KEY `idx_onl_courier_active` (`is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_couriers' ready.\n";

// Seed default Sri Lankan couriers if table is empty
$courierCount = (int)$db->query("SELECT COUNT(*) FROM `online_couriers`")->fetchColumn();
if ($courierCount === 0) {
    $courierStmt = $db->prepare("
        INSERT INTO `online_couriers` (`name`, `code`, `contact_phone`, `tracking_url_template`, `is_active`, `notes`)
        VALUES (:name, :code, :phone, :tpl, 1, :notes)
    ");

    $defaultCouriers = [
        [
            'name'  => 'PromptX Courier',
            'code'  => 'prompt_x',
            'phone' => '0114700700',
            'tpl'   => 'https://promptx.lk/track/{tracking_number}',
            'notes' => 'Island-wide express courier service'
        ],
        [
            'name'  => 'Koombiyo Delivery',
            'code'  => 'koombiyo',
            'phone' => '0117755555',
            'tpl'   => 'https://koombiyodelivery.lk/track/{tracking_number}',
            'notes' => 'COD delivery and tracking partner'
        ],
        [
            'name'  => 'Pronto Lanka',
            'code'  => 'pronto',
            'phone' => '0112444555',
            'tpl'   => 'https://prontolanka.com/track/{tracking_number}',
            'notes' => 'Standard parcel delivery'
        ],
        [
            'name'  => 'Domex Express',
            'code'  => 'domex',
            'phone' => '0117700700',
            'tpl'   => 'https://domex.lk/tracking?wb={tracking_number}',
            'notes' => 'Doorstep parcel and COD delivery'
        ],
        [
            'name'  => 'Certis Lanka Courier',
            'code'  => 'certis',
            'phone' => '0112557777',
            'tpl'   => 'https://certislankacourier.com/track/{tracking_number}',
            'notes' => 'High-value and secure package courier'
        ],
        [
            'name'  => 'In-House Courier Fleet',
            'code'  => 'in_house',
            'phone' => '0812223344',
            'tpl'   => 'track.php?order_number={order_number}',
            'notes' => 'Kandy Kids local internal delivery team'
        ]
    ];

    foreach ($defaultCouriers as $c) {
        $courierStmt->execute([
            ':name'  => $c['name'],
            ':code'  => $c['code'],
            ':phone' => $c['phone'],
            ':tpl'   => $c['tpl'],
            ':notes' => $c['notes']
        ]);
    }
    echo "  [OK] Seeded 6 default Sri Lankan courier partners.\n";
}

// 2. Create online_shipments table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_shipments` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `order_id` BIGINT UNSIGNED NOT NULL,
        `courier_id` INT UNSIGNED NULL DEFAULT NULL,
        `courier_name` VARCHAR(100) NOT NULL,
        `tracking_number` VARCHAR(100) NOT NULL,
        `tracking_url` VARCHAR(255) NULL DEFAULT NULL,
        `shipment_status` ENUM('manifested', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'failed_attempt', 'returned', 'cancelled') NOT NULL DEFAULT 'manifested',
        `dispatched_at` DATETIME NULL DEFAULT NULL,
        `delivered_at` DATETIME NULL DEFAULT NULL,
        `delivery_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
        `recipient_name` VARCHAR(150) NULL DEFAULT NULL,
        `delivery_notes` TEXT NULL DEFAULT NULL,
        `cod_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
        `cod_collected_status` ENUM('not_applicable', 'pending', 'collected', 'remitted') NOT NULL DEFAULT 'not_applicable',
        `cod_collected_at` DATETIME NULL DEFAULT NULL,
        `cod_remitted_at` DATETIME NULL DEFAULT NULL,
        `created_by` VARCHAR(100) NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_onl_ship_order` (`order_id`),
        KEY `idx_onl_ship_tracking` (`tracking_number`),
        KEY `idx_onl_ship_status` (`shipment_status`),
        KEY `idx_onl_ship_cod_status` (`cod_collected_status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_shipments' ready.\n";

// 3. Create online_order_returns table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_order_returns` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `return_number` VARCHAR(50) NOT NULL,
        `order_id` BIGINT UNSIGNED NOT NULL,
        `return_type` ENUM('customer_return', 'delivery_failure', 'exchange', 'cancellation_post_dispatch') NOT NULL DEFAULT 'customer_return',
        `status` ENUM('requested', 'received', 'inspected', 'completed', 'rejected') NOT NULL DEFAULT 'received',
        `return_reason` TEXT NOT NULL,
        `refund_status` ENUM('none', 'pending', 'refunded', 'store_credit') NOT NULL DEFAULT 'none',
        `refund_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
        `processed_by` VARCHAR(100) NULL DEFAULT NULL,
        `processed_at` DATETIME NULL DEFAULT NULL,
        `notes` TEXT NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_onl_ret_number` (`return_number`),
        KEY `idx_onl_ret_order` (`order_id`),
        KEY `idx_onl_ret_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_order_returns' ready.\n";

// 4. Create online_order_return_items table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_order_return_items` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `return_id` BIGINT UNSIGNED NOT NULL,
        `order_item_id` BIGINT UNSIGNED NOT NULL,
        `online_product_id` INT UNSIGNED NOT NULL,
        `online_variant_id` INT UNSIGNED NULL DEFAULT NULL,
        `quantity` DECIMAL(12, 2) NOT NULL DEFAULT 1.00,
        `condition_status` ENUM('reusable', 'damaged', 'rejected') NOT NULL DEFAULT 'reusable',
        `restock_action` ENUM('restocked', 'scrapped', 'none') NOT NULL DEFAULT 'none',
        `inspection_notes` TEXT NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_onl_ret_item_ret` (`return_id`),
        KEY `idx_onl_ret_item_prod` (`online_product_id`),
        KEY `idx_onl_ret_item_cond` (`condition_status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_order_return_items' ready.\n";

// 5. Update online_orders order_status ENUM to include 'returned'
$db->exec("
    ALTER TABLE `online_orders`
    MODIFY COLUMN `order_status` ENUM('pending_payment', 'processing', 'packed', 'dispatched', 'delivered', 'cancelled', 'returned') NOT NULL DEFAULT 'processing';
");
echo "  [OK] 'online_orders.order_status' ENUM updated.\n";

// 6. Update online_inventory_movements movement_type ENUM to include 'order_returned'
$db->exec("
    ALTER TABLE `online_inventory_movements`
    MODIFY COLUMN `movement_type` ENUM('transfer_in', 'transfer_shortage', 'transfer_damage', 'transfer_rejected', 'order_reserved', 'order_released', 'order_dispatched', 'order_returned', 'manual_adjustment') NOT NULL;
");
echo "  [OK] 'online_inventory_movements.movement_type' ENUM updated.\n";

echo "Migration Completed Successfully!\n";
