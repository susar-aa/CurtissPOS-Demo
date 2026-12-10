-- =============================================================================
-- CURTISS POS - ONLINE STORE CONSOLIDATED LIVE DEPLOYMENT SQL (STAGES 01-11)
-- Generated: 2026-12-10 13:44:21
-- Safe & Idempotent: Does NOT alter or delete existing physical POS data.
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `online_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(50) NOT NULL DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_online_setting_key` (`setting_key`),
  KEY `idx_online_setting_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `icon_svg` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cat_slug` (`slug`),
  KEY `idx_cat_parent` (`parent_id`),
  KEY `idx_cat_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_brands` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_attributes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_online_attr_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_attribute_values` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `attribute_id` int(10) unsigned NOT NULL,
  `value` varchar(100) NOT NULL,
  `color_code` varchar(30) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_online_attr_val` (`attribute_id`,`value`),
  KEY `idx_oav_attr` (`attribute_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pos_product_id` int(10) unsigned DEFAULT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `brand_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `short_description` text DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `gallery_images` text DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_bestseller` tinyint(1) NOT NULL DEFAULT 0,
  `is_new_arrival` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `main_category_id` int(10) unsigned DEFAULT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `barcode` varchar(100) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `seo_title` varchar(255) DEFAULT NULL,
  `seo_description` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_prod_slug` (`slug`),
  KEY `idx_prod_category` (`category_id`),
  KEY `idx_prod_brand` (`brand_id`),
  KEY `idx_prod_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_product_category_mappings` (
  `product_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `is_main` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`product_id`,`category_id`),
  KEY `idx_opcm_cat` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_product_variants` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `online_product_id` int(10) unsigned NOT NULL,
  `sku` varchar(100) NOT NULL,
  `variant_title` varchar(150) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `compare_at_price` decimal(12,2) DEFAULT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `reserved_quantity` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `product_id` int(10) unsigned DEFAULT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `attribute_summary` varchar(255) DEFAULT NULL,
  `combination_hash` varchar(64) DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_var_sku` (`sku`),
  KEY `idx_var_product` (`online_product_id`),
  KEY `idx_var_status` (`status`),
  CONSTRAINT `fk_var_product` FOREIGN KEY (`online_product_id`) REFERENCES `online_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_variant_attribute_values` (
  `variant_id` int(10) unsigned NOT NULL,
  `attribute_id` int(10) unsigned NOT NULL,
  `attribute_value_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`variant_id`,`attribute_id`),
  KEY `idx_ovav_val` (`attribute_value_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_product_images` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_inventory` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `online_product_id` int(10) unsigned NOT NULL,
  `online_variant_id` int(10) unsigned DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reserved_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `in_transit_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `low_stock_threshold` decimal(12,2) NOT NULL DEFAULT 5.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_inv_prod_var` (`online_product_id`,`online_variant_id`),
  KEY `idx_onl_inv_variant` (`online_variant_id`),
  CONSTRAINT `fk_onl_inv_product` FOREIGN KEY (`online_product_id`) REFERENCES `online_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_onl_inv_variant` FOREIGN KEY (`online_variant_id`) REFERENCES `online_product_variants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_stock_lots` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `online_product_id` int(10) unsigned NOT NULL,
  `online_variant_id` int(10) unsigned DEFAULT NULL,
  `lot_number` varchar(100) NOT NULL,
  `batch_number` varchar(100) DEFAULT NULL,
  `source_lot_id` int(10) unsigned DEFAULT NULL,
  `source_branch_id` int(10) unsigned DEFAULT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `initial_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reserved_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expiry_date` date DEFAULT NULL,
  `status` enum('active','depleted','expired') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_onl_lot_prod` (`online_product_id`),
  KEY `idx_onl_lot_var` (`online_variant_id`),
  KEY `idx_onl_lot_src_lot` (`source_lot_id`),
  KEY `idx_onl_lot_src_br` (`source_branch_id`),
  KEY `idx_onl_lot_status` (`status`),
  CONSTRAINT `fk_onl_lot_prod` FOREIGN KEY (`online_product_id`) REFERENCES `online_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_onl_lot_var` FOREIGN KEY (`online_variant_id`) REFERENCES `online_product_variants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_inventory_movements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `online_product_id` int(10) unsigned NOT NULL,
  `online_variant_id` int(10) unsigned DEFAULT NULL,
  `lot_id` int(10) unsigned DEFAULT NULL,
  `movement_type` enum('transfer_in','transfer_shortage','transfer_damage','transfer_rejected','order_reserved','order_released','order_dispatched','order_returned','manual_adjustment') NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `balance_after` decimal(12,2) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reference_type` varchar(50) NOT NULL DEFAULT 'stock_transfer',
  `reference_id` int(10) unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_onl_mov_prod` (`online_product_id`),
  KEY `idx_onl_mov_var` (`online_variant_id`),
  KEY `idx_onl_mov_lot` (`lot_id`),
  KEY `idx_onl_mov_type` (`movement_type`),
  KEY `idx_onl_mov_ref` (`reference_type`,`reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_stock_transfers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `transfer_number` varchar(100) NOT NULL,
  `source_branch_id` int(10) unsigned NOT NULL,
  `transfer_date` date NOT NULL,
  `status` enum('draft','approved','dispatched','received','partially_received','rejected','cancelled') NOT NULL DEFAULT 'draft',
  `total_items` int(11) NOT NULL DEFAULT 0,
  `total_requested_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_dispatched_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_received_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_discrepancy_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `dispatched_by` int(10) unsigned DEFAULT NULL,
  `dispatched_at` datetime DEFAULT NULL,
  `received_by` int(10) unsigned DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `rejected_by` int(10) unsigned DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ost_number` (`transfer_number`),
  KEY `idx_ost_source_br` (`source_branch_id`),
  KEY `idx_ost_status` (`status`),
  KEY `idx_ost_date` (`transfer_date`),
  CONSTRAINT `fk_ost_source_br` FOREIGN KEY (`source_branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_stock_transfer_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `transfer_id` int(10) unsigned NOT NULL,
  `source_product_id` int(10) unsigned NOT NULL,
  `source_lot_id` int(10) unsigned NOT NULL,
  `source_lot_number` varchar(100) NOT NULL,
  `target_online_product_id` int(10) unsigned NOT NULL,
  `target_online_variant_id` int(10) unsigned DEFAULT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `source_selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `online_selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `requested_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `dispatched_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `received_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shortage_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `damage_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rejected_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discrepancy_reason` text DEFAULT NULL,
  `target_online_lot_id` int(10) unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_osti_transfer` (`transfer_id`),
  KEY `idx_osti_src_prod` (`source_product_id`),
  KEY `idx_osti_src_lot` (`source_lot_id`),
  KEY `idx_osti_tgt_prod` (`target_online_product_id`),
  KEY `idx_osti_tgt_var` (`target_online_variant_id`),
  KEY `idx_osti_tgt_lot` (`target_online_lot_id`),
  CONSTRAINT `fk_osti_src_lot` FOREIGN KEY (`source_lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `fk_osti_src_prod` FOREIGN KEY (`source_product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_osti_tgt_prod` FOREIGN KEY (`target_online_product_id`) REFERENCES `online_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_osti_transfer` FOREIGN KEY (`transfer_id`) REFERENCES `online_stock_transfers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_customer_otps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `phone` varchar(30) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `action` varchar(30) NOT NULL DEFAULT 'login',
  `expires_at` datetime NOT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verified_at` datetime DEFAULT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_phone_code` (`phone`,`otp_code`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_customer_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `session_token` varchar(64) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_activity_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_sess_token` (`session_token`),
  KEY `idx_onl_sess_cust` (`customer_id`),
  KEY `idx_onl_sess_expires` (`expires_at`),
  CONSTRAINT `fk_onl_sess_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_customer_addresses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `label` varchar(50) NOT NULL DEFAULT 'Home',
  `recipient_name` varchar(150) NOT NULL,
  `recipient_phone` varchar(30) NOT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `district` varchar(100) NOT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `delivery_instructions` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_onl_addr_cust` (`customer_id`,`deleted_at`),
  KEY `idx_onl_addr_default` (`customer_id`,`is_default`),
  CONSTRAINT `fk_onl_addr_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_cart` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `session_token` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cart_cust` (`customer_id`),
  KEY `idx_cart_token` (`session_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_cart_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` bigint(20) unsigned NOT NULL,
  `online_product_id` int(10) unsigned NOT NULL,
  `online_variant_id` int(10) unsigned DEFAULT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cart_items_cart` (`cart_id`),
  KEY `idx_cart_items_prod` (`online_product_id`,`online_variant_id`),
  CONSTRAINT `fk_cart_items_parent` FOREIGN KEY (`cart_id`) REFERENCES `online_cart` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(50) NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `customer_email` varchar(100) DEFAULT NULL,
  `delivery_address` text NOT NULL,
  `district` varchar(50) NOT NULL,
  `city` varchar(100) NOT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `delivery_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `delivery_rule_applied` varchar(50) NOT NULL DEFAULT 'standard_flat',
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cod','bank_transfer','card','koko') NOT NULL DEFAULT 'cod',
  `payment_status` enum('pending','awaiting_verification','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `order_status` enum('pending_payment','processing','packed','dispatched','delivered','cancelled','returned') NOT NULL DEFAULT 'processing',
  `bank_slip_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `reserved_until` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_number` (`order_number`),
  KEY `idx_customer_phone` (`customer_phone`),
  KEY `idx_order_status` (`order_status`),
  KEY `idx_payment_status` (`payment_status`),
  KEY `idx_customer_id` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `online_product_id` int(10) unsigned NOT NULL,
  `variant_id` int(10) unsigned DEFAULT NULL,
  `product_title` varchar(255) NOT NULL,
  `variant_title` varchar(150) DEFAULT '',
  `sku` varchar(100) DEFAULT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_item_order` (`order_id`),
  KEY `idx_item_variant` (`variant_id`),
  CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `online_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_order_status_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `status_from` varchar(50) DEFAULT NULL,
  `status_to` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` varchar(100) DEFAULT 'system',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_hist_order` (`order_id`),
  CONSTRAINT `fk_hist_order` FOREIGN KEY (`order_id`) REFERENCES `online_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_stock_reservations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `online_product_id` int(10) unsigned NOT NULL,
  `online_variant_id` int(10) unsigned DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1.00,
  `reserved_until` datetime NOT NULL,
  `status` enum('active','released','consumed','cancelled') NOT NULL DEFAULT 'active',
  `release_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `released_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_res_order` (`order_id`),
  KEY `idx_res_prod_var` (`online_product_id`,`online_variant_id`),
  KEY `idx_res_status` (`status`),
  KEY `idx_res_until` (`reserved_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `payment_method` enum('cod','bank_transfer','card','gateway','koko') NOT NULL,
  `status` enum('pending','awaiting_verification','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(10) NOT NULL DEFAULT 'LKR',
  `provider` varchar(50) NOT NULL DEFAULT 'manual_cod',
  `provider_reference` varchar(100) DEFAULT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `callback_payload` longtext DEFAULT NULL,
  `verified_by` varchar(100) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pay_idempotency` (`idempotency_key`),
  KEY `idx_pay_order` (`order_id`),
  KEY `idx_pay_status` (`status`),
  KEY `idx_pay_method` (`payment_method`),
  KEY `idx_pay_prov_ref` (`provider_reference`),
  CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `online_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_bank_slips` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` int(10) unsigned NOT NULL DEFAULT 0,
  `mime_type` varchar(50) NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending_review','approved','rejected') NOT NULL DEFAULT 'pending_review',
  `reviewed_by` varchar(100) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_slip_order` (`order_id`),
  KEY `idx_slip_status` (`status`),
  KEY `idx_slip_payment` (`payment_id`),
  CONSTRAINT `fk_slip_order` FOREIGN KEY (`order_id`) REFERENCES `online_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_couriers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) NOT NULL,
  `contact_phone` varchar(30) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `tracking_url_template` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_courier_code` (`code`),
  KEY `idx_onl_courier_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_shipments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `courier_id` int(10) unsigned DEFAULT NULL,
  `courier_name` varchar(100) NOT NULL,
  `tracking_number` varchar(100) NOT NULL,
  `tracking_url` varchar(255) DEFAULT NULL,
  `shipment_status` enum('manifested','picked_up','in_transit','out_for_delivery','delivered','failed_attempt','returned','cancelled') NOT NULL DEFAULT 'manifested',
  `dispatched_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `delivery_attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `recipient_name` varchar(150) DEFAULT NULL,
  `delivery_notes` text DEFAULT NULL,
  `cod_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cod_collected_status` enum('not_applicable','pending','collected','remitted') NOT NULL DEFAULT 'not_applicable',
  `cod_collected_at` datetime DEFAULT NULL,
  `cod_remitted_at` datetime DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_onl_ship_order` (`order_id`),
  KEY `idx_onl_ship_tracking` (`tracking_number`),
  KEY `idx_onl_ship_status` (`shipment_status`),
  KEY `idx_onl_ship_cod_status` (`cod_collected_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_order_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_number` varchar(50) NOT NULL,
  `order_id` bigint(20) unsigned NOT NULL,
  `return_type` enum('customer_return','delivery_failure','exchange','cancellation_post_dispatch') NOT NULL DEFAULT 'customer_return',
  `status` enum('requested','received','inspected','completed','rejected') NOT NULL DEFAULT 'received',
  `return_reason` text NOT NULL,
  `refund_status` enum('none','pending','refunded','store_credit') NOT NULL DEFAULT 'none',
  `refund_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `processed_by` varchar(100) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_ret_number` (`return_number`),
  KEY `idx_onl_ret_order` (`order_id`),
  KEY `idx_onl_ret_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_order_return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_id` bigint(20) unsigned NOT NULL,
  `order_item_id` bigint(20) unsigned NOT NULL,
  `online_product_id` int(10) unsigned NOT NULL,
  `online_variant_id` int(10) unsigned DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1.00,
  `condition_status` enum('reusable','damaged','rejected') NOT NULL DEFAULT 'reusable',
  `restock_action` enum('restocked','scrapped','none') NOT NULL DEFAULT 'none',
  `inspection_notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_onl_ret_item_ret` (`return_id`),
  KEY `idx_onl_ret_item_prod` (`online_product_id`),
  KEY `idx_onl_ret_item_cond` (`condition_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_coa` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `account_code` varchar(20) NOT NULL,
  `account_name` varchar(150) NOT NULL,
  `account_type` enum('asset','liability','equity','revenue','expense') NOT NULL,
  `normal_balance` enum('debit','credit') NOT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_coa_code` (`account_code`),
  KEY `idx_onl_coa_type` (`account_type`),
  KEY `idx_onl_coa_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_bank_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `account_name` varchar(150) NOT NULL,
  `bank_name` varchar(100) NOT NULL,
  `account_number` varchar(50) NOT NULL,
  `branch_name` varchar(100) DEFAULT NULL,
  `swift_code` varchar(30) DEFAULT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'LKR',
  `opening_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `current_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `gl_account_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_bank_acc_num` (`account_number`),
  KEY `idx_onl_bank_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_journal_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `entry_number` varchar(50) NOT NULL,
  `entry_date` date NOT NULL,
  `source_type` enum('order_sale','order_cogs','payment_clearing','cod_remittance','gateway_settlement','order_refund','order_return','expense','manual','reversal') NOT NULL,
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `description` text NOT NULL,
  `total_debit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_credit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `is_reversed` tinyint(1) NOT NULL DEFAULT 0,
  `reversal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reversed_by` varchar(100) DEFAULT NULL,
  `reversal_reason` text DEFAULT NULL,
  `created_by` varchar(100) NOT NULL DEFAULT 'System',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_je_number` (`entry_number`),
  KEY `idx_onl_je_source` (`source_type`,`source_id`),
  KEY `idx_onl_je_ref` (`reference_no`),
  KEY `idx_onl_je_date` (`entry_date`),
  KEY `idx_onl_je_reversed` (`is_reversed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_journal_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `journal_entry_id` bigint(20) unsigned NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `account_code` varchar(20) NOT NULL,
  `debit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `memo` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_onl_jl_entry` (`journal_entry_id`),
  KEY `idx_onl_jl_acc` (`account_id`),
  KEY `idx_onl_jl_code` (`account_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_bank_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bank_account_id` int(10) unsigned NOT NULL,
  `transaction_date` date NOT NULL,
  `transaction_type` enum('deposit','withdrawal','transfer_in','transfer_out','gateway_settlement','cod_remittance','expense_payment','fee','refund') NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `is_reconciled` tinyint(1) NOT NULL DEFAULT 0,
  `reconciliation_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` varchar(100) NOT NULL DEFAULT 'System',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_onl_bt_bank` (`bank_account_id`),
  KEY `idx_onl_bt_date` (`transaction_date`),
  KEY `idx_onl_bt_recon` (`is_reconciled`,`reconciliation_id`),
  KEY `idx_onl_bt_je` (`journal_entry_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_bank_reconciliations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reconciliation_number` varchar(50) NOT NULL,
  `bank_account_id` int(10) unsigned NOT NULL,
  `statement_date` date NOT NULL,
  `statement_opening_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `statement_ending_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `gl_calculated_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `difference` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','reconciled') NOT NULL DEFAULT 'draft',
  `reconciled_transactions_count` int(10) unsigned NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `reconciled_by` varchar(100) DEFAULT NULL,
  `reconciled_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_rec_number` (`reconciliation_number`),
  KEY `idx_onl_rec_bank` (`bank_account_id`),
  KEY `idx_onl_rec_date` (`statement_date`),
  KEY `idx_onl_rec_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_expenses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `expense_number` varchar(50) NOT NULL,
  `expense_date` date NOT NULL,
  `category` enum('packaging','courier_fee','gateway_fee','marketing_ads','hosting_software','admin_general','other') NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `payment_method` enum('bank_transfer','card','cash','cod_deduction') NOT NULL DEFAULT 'bank_transfer',
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `payee` varchar(150) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `description` text NOT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` varchar(100) NOT NULL DEFAULT 'Staff',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onl_exp_number` (`expense_number`),
  KEY `idx_onl_exp_date` (`expense_date`),
  KEY `idx_onl_exp_cat` (`category`),
  KEY `idx_onl_exp_je` (`journal_entry_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_homepage_sections` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `section_key` varchar(60) NOT NULL,
  `title` varchar(150) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `section_type` enum('banners','categories','brands','best_sellers','new_arrivals','special_offers','featured_products','recommended_products','mother_care','baby_care','custom') NOT NULL DEFAULT 'custom',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `max_items` int(10) unsigned NOT NULL DEFAULT 8,
  `config_json` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `section_key` (`section_key`),
  KEY `idx_ohs_visible_sort` (`is_visible`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_banners` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `badge_text` varchar(80) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `mobile_image_path` varchar(255) DEFAULT NULL,
  `cta_label` varchar(60) DEFAULT NULL,
  `cta_url` varchar(255) DEFAULT NULL,
  `position` enum('hero','promo_strip','mid_banner') NOT NULL DEFAULT 'hero',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ob_pos_active` (`position`,`is_active`,`sort_order`),
  KEY `idx_ob_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_product_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `online_product_id` int(10) unsigned NOT NULL,
  `online_variant_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `order_id` bigint(20) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `review_text` text NOT NULL,
  `is_verified_purchase` tinyint(1) NOT NULL DEFAULT 1,
  `moderation_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `moderation_reason` varchar(255) DEFAULT NULL,
  `moderated_by` varchar(100) DEFAULT NULL,
  `moderated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_review_order_product` (`order_id`,`online_product_id`),
  KEY `idx_opr_prod_status` (`online_product_id`,`moderation_status`,`deleted_at`),
  KEY `idx_opr_cust` (`customer_id`),
  KEY `idx_opr_status` (`moderation_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_whatsapp_templates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_key` varchar(60) NOT NULL,
  `template_name` varchar(120) NOT NULL,
  `recipient_type` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `message_body` text NOT NULL,
  `provider_template_id` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_key` (`event_key`),
  KEY `idx_owt_event` (`event_key`),
  KEY `idx_owt_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `online_whatsapp_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_key` varchar(60) NOT NULL,
  `template_id` int(10) unsigned DEFAULT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `recipient_phone` varchar(30) NOT NULL,
  `recipient_type` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `message_rendered` text NOT NULL,
  `provider_name` varchar(60) NOT NULL DEFAULT 'unconfigured',
  `provider_message_id` varchar(120) DEFAULT NULL,
  `status` enum('queued','sent','failed','skipped_opt_out','skipped_unconfigured') NOT NULL DEFAULT 'queued',
  `retry_count` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `error_message` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_owl_event` (`event_key`),
  KEY `idx_owl_order` (`order_id`),
  KEY `idx_owl_status` (`status`),
  KEY `idx_owl_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shared Customer Identity Columns on `customers` (run if not already present)
SET @col_reg := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customers' AND COLUMN_NAME = 'online_registered_at');
SET @sql_reg := IF(@col_reg = 0, 'ALTER TABLE `customers` ADD COLUMN `online_registered_at` DATETIME NULL DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @sql_reg; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_pn := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customers' AND COLUMN_NAME = 'phone_normalized');
SET @sql_pn := IF(@col_pn = 0, 'ALTER TABLE `customers` ADD COLUMN `phone_normalized` VARCHAR(20) NULL DEFAULT NULL, ADD INDEX `idx_cust_phone_norm` (`phone_normalized`)', 'SELECT 1');
PREPARE stmt FROM @sql_pn; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_wa := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customers' AND COLUMN_NAME = 'whatsapp_opt_in');
SET @sql_wa := IF(@col_wa = 0, 'ALTER TABLE `customers` ADD COLUMN `whatsapp_opt_in` TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql_wa; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Seed Foundation Settings
INSERT IGNORE INTO `online_settings` (`setting_key`, `setting_value`) VALUES
('store_name', 'Kandy Kids Online Store'),
('store_domain', 'kandykids.lk'),
('store_status', 'active'),
('stock_reservation_days', '3'),
('islandwide_delivery_enabled', '1'),
('default_delivery_fee', '450.00'),
('free_delivery_threshold', '10000.00'),
('promo_free_delivery_enabled', '0'),
('seo_default_title', 'Kandy Kids — Baby, Mother & Child Care Online Store Sri Lanka'),
('seo_default_description', 'Shop genuine baby care, mother care, feeding, clothing, and nursery essentials online in Sri Lanka with island-wide delivery from Kandy Kids.'),
('seo_robots_directive', 'index, follow'),
('review_auto_publish', '0'),
('whatsapp_enabled', '0'),
('whatsapp_provider', 'meta_cloud_api');

SET FOREIGN_KEY_CHECKS = 1;
