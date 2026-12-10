<?php
/**
 * Curtiss POS - Online Store Catalog Database Migration
 * Stage 03: Categories, Subcategories, Brands, Products & Variants Schema
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "Starting Online Store Catalog migration (Stage 03)...\n";

    // 1. Upgrade online_categories table
    $db->exec("CREATE TABLE IF NOT EXISTS `online_categories` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `parent_id` int(10) unsigned DEFAULT NULL,
        `name` varchar(150) NOT NULL,
        `slug` varchar(160) NOT NULL,
        `image_path` varchar(255) DEFAULT NULL,
        `icon_svg` text DEFAULT NULL,
        `sort_order` int(11) NOT NULL DEFAULT 0,
        `is_featured` tinyint(1) NOT NULL DEFAULT 0,
        `status` enum('active','inactive') NOT NULL DEFAULT 'active',
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
        `deleted_at` datetime DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_online_cat_slug` (`slug`),
        KEY `idx_online_cat_parent` (`parent_id`),
        KEY `idx_online_cat_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Add image_path or updated_at if missing
    $catCols = $db->query("SHOW COLUMNS FROM `online_categories`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('image_path', $catCols, true)) {
        $db->exec("ALTER TABLE `online_categories` ADD COLUMN `image_path` varchar(255) DEFAULT NULL AFTER `slug`");
        if (in_array('image', $catCols, true)) {
            $db->exec("UPDATE `online_categories` SET `image_path` = `image` WHERE `image_path` IS NULL");
        }
    }
    if (!in_array('updated_at', $catCols, true)) {
        $db->exec("ALTER TABLE `online_categories` ADD COLUMN `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp() AFTER `created_at`");
    }
    echo "[OK] online_categories table verified.\n";

    // 2. Create online_brands table
    $db->exec("CREATE TABLE IF NOT EXISTS `online_brands` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `name` varchar(150) NOT NULL,
        `slug` varchar(160) NOT NULL,
        `logo_path` varchar(255) DEFAULT NULL,
        `description` text DEFAULT NULL,
        `status` enum('active','inactive') NOT NULL DEFAULT 'active',
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
        `deleted_at` datetime DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_online_brand_slug` (`slug`),
        KEY `idx_online_brand_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Seed default brands if empty
    $brandCount = (int)$db->query("SELECT COUNT(*) FROM `online_brands`")->fetchColumn();
    if ($brandCount === 0) {
        $defaultBrands = [
            ['name' => 'Kandy Kids', 'slug' => 'kandy-kids', 'desc' => 'Official Kandy Kids Signature Collection'],
            ['name' => 'Philips Avent', 'slug' => 'philips-avent', 'desc' => 'Clinical feeding and infant care products'],
            ['name' => 'Chicco', 'slug' => 'chicco', 'desc' => 'Italian baby care, strollers, and nursery gear'],
            ['name' => 'Farlin', 'slug' => 'farlin', 'desc' => 'Trusted feeding and baby hygiene accessories'],
            ['name' => 'Pigeon', 'slug' => 'pigeon', 'desc' => 'Japanese maternal care, nursing bottles and teats'],
            ['name' => "Johnson's Baby", 'slug' => 'johnsons-baby', 'desc' => 'Gentle skincare and bath essentials for newborns'],
        ];
        $insertBrand = $db->prepare("INSERT INTO `online_brands` (`name`, `slug`, `description`, `status`) VALUES (:name, :slug, :desc, 'active')");
        foreach ($defaultBrands as $b) {
            $insertBrand->execute([':name' => $b['name'], ':slug' => $b['slug'], ':desc' => $b['desc']]);
        }
        echo "[OK] Seeded 6 initial online brands.\n";
    } else {
        echo "[OK] online_brands table already contains records.\n";
    }

    // 3. Upgrade online_products table
    $db->exec("CREATE TABLE IF NOT EXISTS `online_products` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `pos_product_id` int(10) unsigned DEFAULT NULL,
        `brand_id` int(10) unsigned DEFAULT NULL,
        `main_category_id` int(10) unsigned DEFAULT NULL,
        `name` varchar(255) NOT NULL,
        `slug` varchar(260) NOT NULL,
        `short_description` text DEFAULT NULL,
        `description` longtext DEFAULT NULL,
        `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
        `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
        `barcode` varchar(100) DEFAULT NULL,
        `expiry_date` date DEFAULT NULL,
        `seo_title` varchar(255) DEFAULT NULL,
        `seo_description` text DEFAULT NULL,
        `featured_image` varchar(255) DEFAULT NULL,
        `is_featured` tinyint(1) NOT NULL DEFAULT 0,
        `is_bestseller` tinyint(1) NOT NULL DEFAULT 0,
        `is_new_arrival` tinyint(1) NOT NULL DEFAULT 0,
        `status` enum('draft','active','inactive') NOT NULL DEFAULT 'draft',
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
        `deleted_at` datetime DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_online_prod_slug` (`slug`),
        KEY `idx_op_brand` (`brand_id`),
        KEY `idx_op_main_cat` (`main_category_id`),
        KEY `idx_op_status` (`status`),
        KEY `idx_op_barcode` (`barcode`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $prodCols = $db->query("SHOW COLUMNS FROM `online_products`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('name', $prodCols, true)) {
        $db->exec("ALTER TABLE `online_products` ADD COLUMN `name` varchar(255) DEFAULT NULL");
    }
    if (!in_array('main_category_id', $prodCols, true)) {
        $db->exec("ALTER TABLE `online_products` ADD COLUMN `main_category_id` int(10) unsigned DEFAULT NULL");
    }
    if (!in_array('cost_price', $prodCols, true)) {
        $db->exec("ALTER TABLE `online_products` ADD COLUMN `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00");
    }
    if (!in_array('selling_price', $prodCols, true)) {
        $db->exec("ALTER TABLE `online_products` ADD COLUMN `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00");
    }
    if (!in_array('barcode', $prodCols, true)) {
        $db->exec("ALTER TABLE `online_products` ADD COLUMN `barcode` varchar(100) DEFAULT NULL");
    }
    if (!in_array('expiry_date', $prodCols, true)) {
        $db->exec("ALTER TABLE `online_products` ADD COLUMN `expiry_date` date DEFAULT NULL");
    }
    if (!in_array('seo_title', $prodCols, true)) {
        $db->exec("ALTER TABLE `online_products` ADD COLUMN `seo_title` varchar(255) DEFAULT NULL");
    }
    if (!in_array('seo_description', $prodCols, true)) {
        $db->exec("ALTER TABLE `online_products` ADD COLUMN `seo_description` text DEFAULT NULL");
    }

    // Sync legacy column values if present
    if (in_array('title', $prodCols, true)) {
        $db->exec("UPDATE `online_products` SET `name` = `title` WHERE `name` IS NULL OR `name` = ''");
    }
    if (in_array('category_id', $prodCols, true)) {
        $db->exec("UPDATE `online_products` SET `main_category_id` = `category_id` WHERE `main_category_id` IS NULL");
    }
    echo "[OK] online_products table verified and upgraded.\n";

    // 4. Create online_product_category_mappings (Product to Subcategories mapping)
    $db->exec("CREATE TABLE IF NOT EXISTS `online_product_category_mappings` (
        `product_id` int(10) unsigned NOT NULL,
        `category_id` int(10) unsigned NOT NULL,
        `is_main` tinyint(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (`product_id`, `category_id`),
        KEY `idx_opcm_cat` (`category_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Populate initial mappings from main_category_id if empty
    $mapCount = (int)$db->query("SELECT COUNT(*) FROM `online_product_category_mappings`")->fetchColumn();
    if ($mapCount === 0) {
        $db->exec("INSERT IGNORE INTO `online_product_category_mappings` (`product_id`, `category_id`, `is_main`)
                   SELECT `id`, `main_category_id`, 1 FROM `online_products` WHERE `main_category_id` IS NOT NULL");
        echo "[OK] Initial product category mappings populated.\n";
    } else {
        echo "[OK] online_product_category_mappings already exists.\n";
    }

    // 5. Create online_attributes table (Global Variation Attributes)
    $db->exec("CREATE TABLE IF NOT EXISTS `online_attributes` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `slug` varchar(100) NOT NULL,
        `sort_order` int(11) NOT NULL DEFAULT 0,
        `status` enum('active','inactive') NOT NULL DEFAULT 'active',
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_online_attr_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // 6. Create online_attribute_values table (Global Values)
    $db->exec("CREATE TABLE IF NOT EXISTS `online_attribute_values` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `attribute_id` int(10) unsigned NOT NULL,
        `value` varchar(100) NOT NULL,
        `color_code` varchar(30) DEFAULT NULL,
        `sort_order` int(11) NOT NULL DEFAULT 0,
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_online_attr_val` (`attribute_id`, `value`),
        KEY `idx_oav_attr` (`attribute_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Seed global attributes if empty
    $attrCount = (int)$db->query("SELECT COUNT(*) FROM `online_attributes`")->fetchColumn();
    if ($attrCount === 0) {
        $seedAttributes = [
            'Color' => [
                'slug' => 'color',
                'values' => [
                    ['value' => 'White', 'color' => '#ffffff'],
                    ['value' => 'Black', 'color' => '#000000'],
                    ['value' => 'Pastel Pink', 'color' => '#f472b6'],
                    ['value' => 'Mint Blue', 'color' => '#38bdf8'],
                    ['value' => 'Sunshine Yellow', 'color' => '#facc15'],
                    ['value' => 'Gentle Grey', 'color' => '#9ca3af'],
                    ['value' => 'Navy Blue', 'color' => '#1e3a8a'],
                ]
            ],
            'Size' => [
                'slug' => 'size',
                'values' => [
                    ['value' => 'Newborn (0M)', 'color' => null],
                    ['value' => '0-3 Months', 'color' => null],
                    ['value' => '3-6 Months', 'color' => null],
                    ['value' => '6-12 Months', 'color' => null],
                    ['value' => '1-2 Years', 'color' => null],
                    ['value' => '2-3 Years', 'color' => null],
                    ['value' => '3-4 Years', 'color' => null],
                ]
            ],
            'Age' => [
                'slug' => 'age',
                'values' => [
                    ['value' => '0-6 Months', 'color' => null],
                    ['value' => '6-12 Months', 'color' => null],
                    ['value' => '1-3 Years', 'color' => null],
                    ['value' => '3+ Years', 'color' => null],
                ]
            ],
            'Weight' => [
                'slug' => 'weight',
                'values' => [
                    ['value' => '100g', 'color' => null],
                    ['value' => '200g', 'color' => null],
                    ['value' => '300ml', 'color' => null],
                    ['value' => '500ml', 'color' => null],
                    ['value' => '1kg', 'color' => null],
                ]
            ],
            'Pack Size' => [
                'slug' => 'pack-size',
                'values' => [
                    ['value' => 'Single Pack', 'color' => null],
                    ['value' => 'Twin Pack (2 pcs)', 'color' => null],
                    ['value' => 'Value Pack (3 pcs)', 'color' => null],
                ]
            ],
        ];

        $stmtInsAttr = $db->prepare("INSERT INTO `online_attributes` (`name`, `slug`, `sort_order`, `status`) VALUES (:name, :slug, :sort, 'active')");
        $stmtInsVal = $db->prepare("INSERT INTO `online_attribute_values` (`attribute_id`, `value`, `color_code`, `sort_order`) VALUES (:attr_id, :val, :color, :sort)");

        $sortAttr = 0;
        foreach ($seedAttributes as $attrName => $attrInfo) {
            $stmtInsAttr->execute([':name' => $attrName, ':slug' => $attrInfo['slug'], ':sort' => $sortAttr++]);
            $attrId = (int)$db->lastInsertId();

            $sortVal = 0;
            foreach ($attrInfo['values'] as $v) {
                $stmtInsVal->execute([
                    ':attr_id' => $attrId,
                    ':val'     => $v['value'],
                    ':color'   => $v['color'],
                    ':sort'    => $sortVal++,
                ]);
            }
        }
        echo "[OK] Seeded 5 global attributes and 26 attribute values.\n";
    } else {
        echo "[OK] Global attributes already initialized.\n";
    }

    // 7. Upgrade online_product_variants table
    $db->exec("CREATE TABLE IF NOT EXISTS `online_product_variants` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `product_id` int(10) unsigned NOT NULL,
        `sku` varchar(100) NOT NULL,
        `barcode` varchar(100) DEFAULT NULL,
        `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
        `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
        `compare_at_price` decimal(12,2) DEFAULT NULL,
        `attribute_summary` varchar(255) NOT NULL,
        `combination_hash` varchar(64) DEFAULT NULL,
        `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
        `deleted_at` datetime DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_online_var_sku` (`sku`),
        KEY `idx_opv_prod` (`product_id`),
        KEY `idx_opv_barcode` (`barcode`),
        KEY `idx_opv_combo` (`product_id`, `combination_hash`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $varCols = $db->query("SHOW COLUMNS FROM `online_product_variants`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('product_id', $varCols, true)) {
        $db->exec("ALTER TABLE `online_product_variants` ADD COLUMN `product_id` int(10) unsigned DEFAULT NULL");
    }
    if (!in_array('barcode', $varCols, true)) {
        $db->exec("ALTER TABLE `online_product_variants` ADD COLUMN `barcode` varchar(100) DEFAULT NULL");
    }
    if (!in_array('cost_price', $varCols, true)) {
        $db->exec("ALTER TABLE `online_product_variants` ADD COLUMN `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00");
    }
    if (!in_array('selling_price', $varCols, true)) {
        $db->exec("ALTER TABLE `online_product_variants` ADD COLUMN `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00");
    }
    if (!in_array('attribute_summary', $varCols, true)) {
        $db->exec("ALTER TABLE `online_product_variants` ADD COLUMN `attribute_summary` varchar(255) DEFAULT NULL");
    }
    if (!in_array('combination_hash', $varCols, true)) {
        $db->exec("ALTER TABLE `online_product_variants` ADD COLUMN `combination_hash` varchar(64) DEFAULT NULL");
    }
    if (!in_array('is_enabled', $varCols, true)) {
        $db->exec("ALTER TABLE `online_product_variants` ADD COLUMN `is_enabled` tinyint(1) NOT NULL DEFAULT 1");
    }

    // Sync legacy columns
    if (in_array('online_product_id', $varCols, true)) {
        $db->exec("UPDATE `online_product_variants` SET `product_id` = `online_product_id` WHERE `product_id` IS NULL");
    }
    if (in_array('price', $varCols, true)) {
        $db->exec("UPDATE `online_product_variants` SET `selling_price` = `price` WHERE `selling_price` = 0.00");
    }
    if (in_array('variant_title', $varCols, true)) {
        $db->exec("UPDATE `online_product_variants` SET `attribute_summary` = `variant_title` WHERE `attribute_summary` IS NULL");
    }
    echo "[OK] online_product_variants table upgraded.\n";

    // 8. Create online_variant_attribute_values table
    $db->exec("CREATE TABLE IF NOT EXISTS `online_variant_attribute_values` (
        `variant_id` int(10) unsigned NOT NULL,
        `attribute_id` int(10) unsigned NOT NULL,
        `attribute_value_id` int(10) unsigned NOT NULL,
        PRIMARY KEY (`variant_id`, `attribute_id`),
        KEY `idx_ovav_val` (`attribute_value_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "[OK] online_variant_attribute_values table verified.\n";

    // 9. Create online_product_images table (Galleries for product & variant)
    $db->exec("CREATE TABLE IF NOT EXISTS `online_product_images` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `product_id` int(10) unsigned NOT NULL,
        `variant_id` int(10) unsigned DEFAULT NULL,
        `image_path` varchar(255) NOT NULL,
        `sort_order` int(11) NOT NULL DEFAULT 0,
        `is_featured` tinyint(1) NOT NULL DEFAULT 0,
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_opi_prod` (`product_id`),
        KEY `idx_opi_var` (`variant_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "[OK] online_product_images table verified.\n";

    echo "Online Store Catalog migration (Stage 03) completed successfully.\n";

} catch (Throwable $e) {
    echo "[ERROR] Catalog Migration Failed: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
