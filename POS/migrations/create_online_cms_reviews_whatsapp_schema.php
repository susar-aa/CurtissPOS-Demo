<?php
/**
 * Curtiss POS - Stage 10 Database Migration
 * Storefront CMS, Homepage Sections, Banners, SEO Settings,
 * Verified-Purchaser Reviews & WhatsApp Notification Templates/Logs
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

echo "============================================================\n";
echo " MIGRATION: STAGE 10 STOREFRONT CMS, REVIEWS & WHATSAPP\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

try {
    // 1. Create `online_homepage_sections`
    echo "--- Creating table: online_homepage_sections ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_homepage_sections` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `section_key` VARCHAR(60) NOT NULL UNIQUE,
            `title` VARCHAR(150) NOT NULL,
            `subtitle` VARCHAR(255) NULL,
            `section_type` ENUM('banners', 'categories', 'brands', 'best_sellers', 'new_arrivals', 'special_offers', 'featured_products', 'recommended_products', 'mother_care', 'baby_care', 'custom') NOT NULL DEFAULT 'custom',
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
            `max_items` INT UNSIGNED NOT NULL DEFAULT 8,
            `config_json` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_ohs_visible_sort` (`is_visible`, `sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_homepage_sections' is ready.\n";

    // Seed the 10 configurable homepage sections from Master Plan Section 6.1
    $secCount = (int)$db->query("SELECT COUNT(*) FROM `online_homepage_sections`")->fetchColumn();
    if ($secCount === 0) {
        $defaultSections = [
            ['banners',              'Main Promotional Banners', 'Curated seasonal highlights & essentials',       'banners',              1, 1, 5],
            ['shop_by_category',     'Shop by Category',         'Explore essentials by age and care need',       'categories',           2, 1, 8],
            ['shop_by_brand',        'Shop by Brand',            'Trusted international and local baby brands',   'brands',               3, 1, 8],
            ['best_sellers',         'Best Sellers',             'Most loved by parents across Sri Lanka',        'best_sellers',         4, 1, 8],
            ['new_arrivals',         'New Arrivals',             'Freshly stocked baby & mother essentials',      'new_arrivals',         5, 1, 8],
            ['special_offers',       'Special Offers',           'Value deals & limited-time savings',            'special_offers',       6, 1, 8],
            ['featured_products',    'Featured Products',        'Handpicked quality picks for your little one',  'featured_products',    7, 1, 8],
            ['recommended_products', 'Recommended Products',     'Selected essentials for everyday care',         'recommended_products', 8, 1, 8],
            ['mother_care',          'Mother Care',              'Maternity, nursing & postpartum essentials',    'mother_care',          9, 1, 8],
            ['baby_care',            'Baby Care',                'Gentle bath, skincare, feeding & nursery gear', 'baby_care',           10, 1, 8],
        ];
        $insSec = $db->prepare("
            INSERT INTO `online_homepage_sections` (`section_key`, `title`, `subtitle`, `section_type`, `sort_order`, `is_visible`, `max_items`)
            VALUES (:key, :title, :sub, :type, :sort, :vis, :max)
        ");
        foreach ($defaultSections as $s) {
            $insSec->execute([
                ':key'   => $s[0],
                ':title' => $s[1],
                ':sub'   => $s[2],
                ':type'  => $s[3],
                ':sort'  => $s[4],
                ':vis'   => $s[5],
                ':max'   => $s[6],
            ]);
        }
        echo "  [OK] Seeded 10 default homepage sections.\n";
    }

    // 2. Create `online_banners`
    echo "--- Creating table: online_banners ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_banners` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(150) NOT NULL,
            `subtitle` VARCHAR(255) NULL,
            `badge_text` VARCHAR(80) NULL,
            `image_path` VARCHAR(255) NULL,
            `mobile_image_path` VARCHAR(255) NULL,
            `cta_label` VARCHAR(60) NULL,
            `cta_url` VARCHAR(255) NULL,
            `position` ENUM('hero', 'promo_strip', 'mid_banner') NOT NULL DEFAULT 'hero',
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `starts_at` DATETIME NULL,
            `ends_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `deleted_at` DATETIME NULL,
            INDEX `idx_ob_pos_active` (`position`, `is_active`, `sort_order`),
            INDEX `idx_ob_deleted` (`deleted_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_banners' is ready.\n";

    $bannerCount = (int)$db->query("SELECT COUNT(*) FROM `online_banners`")->fetchColumn();
    if ($bannerCount === 0) {
        $db->prepare("
            INSERT INTO `online_banners` (`title`, `subtitle`, `badge_text`, `cta_label`, `cta_url`, `position`, `sort_order`, `is_active`)
            VALUES
            ('Gentle Care for Every Little Milestone', 'Authentic baby, mother & newborn essentials delivered island-wide from Kandy Kids.', 'NEW COLLECTION', 'Shop Now', 'shop.php', 'hero', 1, 1),
            ('Free Island-Wide Delivery on Orders Over LKR 10,000', 'Fast dispatch across all 25 districts in Sri Lanka with live tracking.', 'ISLAND-WIDE DELIVERY', 'Explore Offers', 'shop.php?sort=featured', 'promo_strip', 2, 1)
        ")->execute();
        echo "  [OK] Seeded 2 default promotional banners.\n";
    }

    // 3. Create `online_product_reviews` (Verified-Purchaser Reviews)
    echo "--- Creating table: online_product_reviews ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_product_reviews` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `online_product_id` INT UNSIGNED NOT NULL,
            `online_variant_id` INT UNSIGNED NULL,
            `customer_id` INT UNSIGNED NOT NULL,
            `order_id` BIGINT UNSIGNED NOT NULL,
            `rating` TINYINT UNSIGNED NOT NULL,
            `title` VARCHAR(150) NULL,
            `review_text` TEXT NOT NULL,
            `is_verified_purchase` TINYINT(1) NOT NULL DEFAULT 1,
            `moderation_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            `moderation_reason` VARCHAR(255) NULL,
            `moderated_by` VARCHAR(100) NULL,
            `moderated_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `deleted_at` DATETIME NULL,
            UNIQUE KEY `uk_review_order_product` (`order_id`, `online_product_id`),
            INDEX `idx_opr_prod_status` (`online_product_id`, `moderation_status`, `deleted_at`),
            INDEX `idx_opr_cust` (`customer_id`),
            INDEX `idx_opr_status` (`moderation_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_product_reviews' is ready.\n";

    // 4. Create `online_whatsapp_templates`
    echo "--- Creating table: online_whatsapp_templates ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_whatsapp_templates` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `event_key` VARCHAR(60) NOT NULL UNIQUE,
            `template_name` VARCHAR(120) NOT NULL,
            `recipient_type` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
            `message_body` TEXT NOT NULL,
            `provider_template_id` VARCHAR(100) NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_owt_event` (`event_key`),
            INDEX `idx_owt_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_whatsapp_templates' is ready.\n";

    $tplCount = (int)$db->query("SELECT COUNT(*) FROM `online_whatsapp_templates`")->fetchColumn();
    if ($tplCount === 0) {
        $defaultTemplates = [
            ['order_placed',            'Order Placed Confirmation',       'customer', 'Hi {{customer_name}}, thank you for your Kandy Kids order #{{order_number}} (LKR {{total_amount}}). Stock is reserved for 3 days.'],
            ['order_approved',          'Order Confirmed / Approved',      'customer', 'Hi {{customer_name}}, your order #{{order_number}} has been confirmed and is now being prepared for packing.'],
            ['payment_approved',        'Payment Proof Approved',          'customer', 'Hi {{customer_name}}, your payment of LKR {{total_amount}} for order #{{order_number}} has been verified and approved.'],
            ['payment_rejected',        'Payment Proof Rejected',          'customer', 'Hi {{customer_name}}, your payment proof for order #{{order_number}} could not be verified: {{reason}}. Please re-upload before reservation expiry.'],
            ['order_packed',            'Order Packed Ready for Courier',  'customer', 'Hi {{customer_name}}, great news! Your order #{{order_number}} has been packed and is awaiting courier pickup.'],
            ['order_dispatched',        'Order Dispatched & Tracking',     'customer', 'Hi {{customer_name}}, your order #{{order_number}} has been dispatched via {{courier_name}}. Tracking No: {{tracking_number}}. Track here: {{tracking_url}}'],
            ['order_delivered',         'Order Delivered Confirmation',    'customer', 'Hi {{customer_name}}, your order #{{order_number}} has been delivered! Thank you for shopping with Kandy Kids.'],
            ['order_cancelled',         'Order Cancelled / Refunded',      'customer', 'Hi {{customer_name}}, your order #{{order_number}} has been cancelled. Reason: {{reason}}.'],
            ['admin_new_order',         'Admin Alert: New Online Order',   'admin',    '[Kandy Kids Online] New order #{{order_number}} placed by {{customer_name}} ({{customer_phone}}) for LKR {{total_amount}} via {{payment_method}}.'],
            ['admin_payment_exception', 'Admin Alert: Payment Exception',  'admin',    '[Kandy Kids Online] Payment review/exception on order #{{order_number}}: {{reason}}.'],
        ];
        $insTpl = $db->prepare("
            INSERT INTO `online_whatsapp_templates` (`event_key`, `template_name`, `recipient_type`, `message_body`, `is_active`)
            VALUES (:key, :name, :rtype, :body, 1)
        ");
        foreach ($defaultTemplates as $t) {
            $insTpl->execute([
                ':key'   => $t[0],
                ':name'  => $t[1],
                ':rtype' => $t[2],
                ':body'  => $t[3],
            ]);
        }
        echo "  [OK] Seeded 10 default WhatsApp notification templates.\n";
    }

    // 5. Create `online_whatsapp_logs`
    echo "--- Creating table: online_whatsapp_logs ---\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_whatsapp_logs` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `event_key` VARCHAR(60) NOT NULL,
            `template_id` INT UNSIGNED NULL,
            `order_id` BIGINT UNSIGNED NULL,
            `customer_id` INT UNSIGNED NULL,
            `recipient_phone` VARCHAR(30) NOT NULL,
            `recipient_type` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
            `message_rendered` TEXT NOT NULL,
            `provider_name` VARCHAR(60) NOT NULL DEFAULT 'unconfigured',
            `provider_message_id` VARCHAR(120) NULL,
            `status` ENUM('queued', 'sent', 'failed', 'skipped_opt_out', 'skipped_unconfigured') NOT NULL DEFAULT 'queued',
            `retry_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `error_message` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `sent_at` DATETIME NULL,
            INDEX `idx_owl_event` (`event_key`),
            INDEX `idx_owl_order` (`order_id`),
            INDEX `idx_owl_status` (`status`),
            INDEX `idx_owl_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_whatsapp_logs' is ready.\n";

    // 6. Add `whatsapp_opt_in` to `customers` if missing
    echo "--- Checking customers.whatsapp_opt_in column ---\n";
    $custCols = $db->query("SHOW COLUMNS FROM `customers`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('whatsapp_opt_in', $custCols, true)) {
        $db->exec("ALTER TABLE `customers` ADD COLUMN `whatsapp_opt_in` TINYINT(1) NOT NULL DEFAULT 1");
        echo "  [OK] Added 'whatsapp_opt_in' column to `customers`.\n";
    } else {
        echo "  [OK] 'whatsapp_opt_in' already exists on `customers`.\n";
    }

    // 7. Seed SEO & WhatsApp settings into `online_settings` (never hardcoding live credentials)
    echo "--- Verifying SEO & WhatsApp settings in online_settings ---\n";
    $existingKeys = $db->query("SELECT `setting_key` FROM `online_settings`")->fetchAll(PDO::FETCH_COLUMN);
    $newSettings = [
        'seo_default_title'       => 'Kandy Kids — Baby, Mother & Child Care Online Store Sri Lanka',
        'seo_default_description' => 'Shop genuine baby care, mother care, feeding, clothing, and nursery essentials online in Sri Lanka with island-wide delivery from Kandy Kids.',
        'seo_robots_directive'    => 'index, follow',
        'review_auto_publish'     => '0',
        'whatsapp_enabled'        => '0',
        'whatsapp_provider'       => 'meta_cloud_api',
        'whatsapp_api_url'        => '',
        'whatsapp_phone_number_id'=> '',
        'whatsapp_access_token'   => '',
        'whatsapp_admin_phones'   => '',
    ];
    $insSet = $db->prepare("INSERT INTO `online_settings` (`setting_key`, `setting_value`, `created_at`) VALUES (:k, :v, NOW())");
    foreach ($newSettings as $k => $v) {
        if (!in_array($k, $existingKeys, true)) {
            $insSet->execute([':k' => $k, ':v' => $v]);
        }
    }
    echo "  [OK] SEO, Review & WhatsApp settings verified.\n";

    echo "\nStage 10 migration completed successfully.\n";
} catch (Throwable $e) {
    echo "\n[ERROR] Stage 10 Migration Failed: " . $e->getMessage() . "\n";
    exit(1);
}
