<?php
/**
 * Curtiss POS - Stage 06 Migration: Online Cart, Orders, 3-Day Reservations & Delivery Schema
 * 
 * Creates or updates:
 * - online_cart (Session and customer cart header)
 * - online_cart_items (Cart line items linked to online products & variants)
 * - online_stock_reservations (Active and historical 3-day stock reservations per line item)
 * - online_orders enhancements (lot-traceable unit_cost, reservation tracking)
 * - online_order_items enhancements (cost price snapshot)
 * - online_settings delivery defaults
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

echo "============================================================\n";
echo " MIGRATION: STAGE 06 CART, ORDERS & RESERVATIONS SCHEMA\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

try {
    // 1. Create `online_cart` table
    echo "--- Creating table: online_cart ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_cart` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `customer_id` INT UNSIGNED NULL,
            `session_token` VARCHAR(64) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_cart_cust` (`customer_id`),
            INDEX `idx_cart_token` (`session_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_cart' is ready.\n";

    // 2. Create `online_cart_items` table
    echo "--- Creating table: online_cart_items ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_cart_items` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `cart_id` BIGINT UNSIGNED NOT NULL,
            `online_product_id` INT UNSIGNED NOT NULL,
            `online_variant_id` INT UNSIGNED NULL,
            `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_cart_items_cart` (`cart_id`),
            INDEX `idx_cart_items_prod` (`online_product_id`, `online_variant_id`),
            CONSTRAINT `fk_cart_items_parent` FOREIGN KEY (`cart_id`) REFERENCES `online_cart` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_cart_items' is ready.\n";

    // 3. Create `online_stock_reservations` table
    echo "--- Creating table: online_stock_reservations ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_stock_reservations` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `order_id` BIGINT UNSIGNED NOT NULL,
            `online_product_id` INT UNSIGNED NOT NULL,
            `online_variant_id` INT UNSIGNED NULL,
            `quantity` DECIMAL(12, 2) NOT NULL DEFAULT 1.00,
            `reserved_until` DATETIME NOT NULL,
            `status` ENUM('active', 'released', 'consumed', 'cancelled') NOT NULL DEFAULT 'active',
            `release_reason` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `released_at` DATETIME NULL,
            INDEX `idx_res_order` (`order_id`),
            INDEX `idx_res_prod_var` (`online_product_id`, `online_variant_id`),
            INDEX `idx_res_status` (`status`),
            INDEX `idx_res_until` (`reserved_until`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_stock_reservations' is ready.\n";

    // 4. Ensure `online_order_items` has `unit_cost` for FIFO lot cost snapshot
    echo "--- Checking online_order_items table columns ---\n";
    $itemCols = $db->query("SHOW COLUMNS FROM `online_order_items`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('unit_cost', $itemCols, true)) {
        echo "  Adding 'unit_cost' column to `online_order_items`...\n";
        $db->exec("ALTER TABLE `online_order_items` ADD COLUMN `unit_cost` DECIMAL(12, 2) NOT NULL DEFAULT 0.00 AFTER `unit_price`");
    }
    // Ensure variant_id and variant_title are nullable for simple products
    $db->exec("ALTER TABLE `online_order_items` MODIFY COLUMN `variant_id` INT UNSIGNED NULL DEFAULT NULL");
    $db->exec("ALTER TABLE `online_order_items` MODIFY COLUMN `variant_title` VARCHAR(150) NULL DEFAULT ''");

    // 5. Ensure `online_orders` has `cancellation_reason` and `cancelled_at`
    echo "--- Checking online_orders table columns ---\n";
    $orderCols = $db->query("SHOW COLUMNS FROM `online_orders`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('cancellation_reason', $orderCols, true)) {
        echo "  Adding 'cancellation_reason' column to `online_orders`...\n";
        $db->exec("ALTER TABLE `online_orders` ADD COLUMN `cancellation_reason` VARCHAR(255) NULL AFTER `notes`");
    }
    if (!in_array('cancelled_at', $orderCols, true)) {
        echo "  Adding 'cancelled_at' column to `online_orders`...\n";
        $db->exec("ALTER TABLE `online_orders` ADD COLUMN `cancelled_at` DATETIME NULL AFTER `cancellation_reason`");
    }
    if (!in_array('delivery_rule_applied', $orderCols, true)) {
        echo "  Adding 'delivery_rule_applied' column to `online_orders`...\n";
        $db->exec("ALTER TABLE `online_orders` ADD COLUMN `delivery_rule_applied` VARCHAR(50) NOT NULL DEFAULT 'standard_flat' AFTER `delivery_fee`");
    }

    // 6. Seed delivery settings into `online_settings` if missing
    echo "--- Verifying delivery settings ---\n";
    $settingsStmt = $db->query("SELECT `setting_key` FROM `online_settings`");
    $existingSettings = $settingsStmt->fetchAll(PDO::FETCH_COLUMN);

    $defaultSettings = [
        'default_delivery_fee'        => '450.00',
        'free_delivery_threshold'     => '10000.00',
        'promo_free_delivery_enabled' => '0',
        'stock_reservation_days'      => '3'
    ];

    foreach ($defaultSettings as $key => $val) {
        if (!in_array($key, $existingSettings, true)) {
            echo "  Seeding setting '{$key}' = '{$val}'...\n";
            $db->prepare("INSERT INTO `online_settings` (`setting_key`, `setting_value`, `created_at`) VALUES (:k, :v, NOW())")
               ->execute([':k' => $key, ':v' => $val]);
        }
    }

    echo "\n============================================================\n";
    echo " STAGE 06 MIGRATION COMPLETED SUCCESSFULLY\n";
    echo "============================================================\n";

} catch (Throwable $e) {
    echo "  [ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
