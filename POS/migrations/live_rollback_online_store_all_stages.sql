-- =============================================================================
-- CURTISS POS - ONLINE STORE ROLLBACK SQL (STAGES 01-11)
-- Drops ONLY Online Store tables. Preserves all physical POS data.
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `online_whatsapp_logs`;
DROP TABLE IF EXISTS `online_whatsapp_templates`;
DROP TABLE IF EXISTS `online_product_reviews`;
DROP TABLE IF EXISTS `online_banners`;
DROP TABLE IF EXISTS `online_homepage_sections`;
DROP TABLE IF EXISTS `online_expenses`;
DROP TABLE IF EXISTS `online_bank_reconciliations`;
DROP TABLE IF EXISTS `online_bank_transactions`;
DROP TABLE IF EXISTS `online_journal_lines`;
DROP TABLE IF EXISTS `online_journal_entries`;
DROP TABLE IF EXISTS `online_bank_accounts`;
DROP TABLE IF EXISTS `online_coa`;
DROP TABLE IF EXISTS `online_order_return_items`;
DROP TABLE IF EXISTS `online_order_returns`;
DROP TABLE IF EXISTS `online_shipments`;
DROP TABLE IF EXISTS `online_couriers`;
DROP TABLE IF EXISTS `online_bank_slips`;
DROP TABLE IF EXISTS `online_payments`;
DROP TABLE IF EXISTS `online_stock_reservations`;
DROP TABLE IF EXISTS `online_order_status_history`;
DROP TABLE IF EXISTS `online_order_items`;
DROP TABLE IF EXISTS `online_orders`;
DROP TABLE IF EXISTS `online_cart_items`;
DROP TABLE IF EXISTS `online_cart`;
DROP TABLE IF EXISTS `online_customer_addresses`;
DROP TABLE IF EXISTS `online_customer_sessions`;
DROP TABLE IF EXISTS `online_customer_otps`;
DROP TABLE IF EXISTS `online_stock_transfer_items`;
DROP TABLE IF EXISTS `online_stock_transfers`;
DROP TABLE IF EXISTS `online_inventory_movements`;
DROP TABLE IF EXISTS `online_stock_lots`;
DROP TABLE IF EXISTS `online_inventory`;
DROP TABLE IF EXISTS `online_product_images`;
DROP TABLE IF EXISTS `online_variant_attribute_values`;
DROP TABLE IF EXISTS `online_product_variants`;
DROP TABLE IF EXISTS `online_product_category_mappings`;
DROP TABLE IF EXISTS `online_products`;
DROP TABLE IF EXISTS `online_attribute_values`;
DROP TABLE IF EXISTS `online_attributes`;
DROP TABLE IF EXISTS `online_brands`;
DROP TABLE IF EXISTS `online_categories`;
DROP TABLE IF EXISTS `online_settings`;

SET FOREIGN_KEY_CHECKS = 1;
