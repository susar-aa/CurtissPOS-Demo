<?php
/**
 * Curtiss POS - Gift Card Issue in POS Migration
 * Adds is_gift_card, gift_card_code, gift_card_expiry to sale_items,
 * adds sale_id to gift_vouchers, and ensures SYS-GIFTCARD product exists.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "Starting Gift Card POS Issue System migration...\n";

    // 1. Add columns to sale_items
    $colIsGc = Database::fetchOne("SHOW COLUMNS FROM sale_items LIKE 'is_gift_card'");
    if (!$colIsGc) {
        $db->exec("ALTER TABLE sale_items ADD COLUMN is_gift_card TINYINT(1) NOT NULL DEFAULT 0 AFTER line_cost");
        echo "[OK] Added 'is_gift_card' column to sale_items table.\n";
    } else {
        echo "[INFO] Column 'is_gift_card' already exists on sale_items table.\n";
    }

    $colGcCode = Database::fetchOne("SHOW COLUMNS FROM sale_items LIKE 'gift_card_code'");
    if (!$colGcCode) {
        $db->exec("ALTER TABLE sale_items ADD COLUMN gift_card_code VARCHAR(100) NULL DEFAULT NULL AFTER is_gift_card");
        echo "[OK] Added 'gift_card_code' column to sale_items table.\n";
    } else {
        echo "[INFO] Column 'gift_card_code' already exists on sale_items table.\n";
    }

    $colGcExp = Database::fetchOne("SHOW COLUMNS FROM sale_items LIKE 'gift_card_expiry'");
    if (!$colGcExp) {
        $db->exec("ALTER TABLE sale_items ADD COLUMN gift_card_expiry DATE NULL DEFAULT NULL AFTER gift_card_code");
        echo "[OK] Added 'gift_card_expiry' column to sale_items table.\n";
    } else {
        echo "[INFO] Column 'gift_card_expiry' already exists on sale_items table.\n";
    }

    // Add index on sale_items gift card columns
    $siIndexes = Database::fetchAll("SHOW INDEX FROM sale_items");
    $siIndexNames = array_column($siIndexes, 'Key_name');
    if (!in_array('idx_si_gift_card', $siIndexNames, true)) {
        $db->exec("ALTER TABLE sale_items ADD INDEX idx_si_gift_card (is_gift_card, gift_card_code)");
        echo "[OK] Added composite index 'idx_si_gift_card' to sale_items table.\n";
    } else {
        echo "[INFO] Index 'idx_si_gift_card' already exists on sale_items table.\n";
    }

    // 2. Add sale_id column to gift_vouchers
    $colSaleId = Database::fetchOne("SHOW COLUMNS FROM gift_vouchers LIKE 'sale_id'");
    if (!$colSaleId) {
        $db->exec("ALTER TABLE gift_vouchers ADD COLUMN sale_id BIGINT UNSIGNED NULL DEFAULT NULL AFTER created_by");
        echo "[OK] Added 'sale_id' column to gift_vouchers table.\n";
    } else {
        echo "[INFO] Column 'sale_id' already exists on gift_vouchers table.\n";
    }

    $gvIndexes = Database::fetchAll("SHOW INDEX FROM gift_vouchers");
    $gvIndexNames = array_column($gvIndexes, 'Key_name');
    if (!in_array('idx_gv_sale_id', $gvIndexNames, true)) {
        $db->exec("ALTER TABLE gift_vouchers ADD INDEX idx_gv_sale_id (sale_id)");
        echo "[OK] Added index 'idx_gv_sale_id' to gift_vouchers table.\n";
    } else {
        echo "[INFO] Index 'idx_gv_sale_id' already exists on gift_vouchers table.\n";
    }

    // 3. Ensure system product SYS-GIFTCARD exists
    $prod = Database::fetchOne("SELECT id FROM products WHERE sku = 'SYS-GIFTCARD' LIMIT 1");
    if (!$prod) {
        $brandId = (int)(Database::fetchOne("SELECT id FROM brands ORDER BY id ASC LIMIT 1")['id'] ?? 1);
        $catId   = (int)(Database::fetchOne("SELECT id FROM categories ORDER BY id ASC LIMIT 1")['id'] ?? 1);
        $suppId  = (int)(Database::fetchOne("SELECT id FROM suppliers ORDER BY id ASC LIMIT 1")['id'] ?? 1);

        $db->prepare("
            INSERT INTO products (barcode, sku, brand_id, category_id, name, supplier_id, cost, selling_price, opening_stock, low_stock_threshold, has_expiry, status)
            VALUES ('SYS-GIFTCARD', 'SYS-GIFTCARD', :b, :c, 'Gift Voucher', :s, 0.00, 0.00, 999999.00, 0.00, 0, 'active')
        ")->execute([':b' => $brandId, ':c' => $catId, ':s' => $suppId]);

        $prodId = (int)$db->lastInsertId();
        echo "[OK] Created system product 'SYS-GIFTCARD' (ID: {$prodId}).\n";
    } else {
        $prodId = (int)$prod['id'];
        echo "[INFO] System product 'SYS-GIFTCARD' already exists (ID: {$prodId}).\n";
    }

    // 4. Ensure lot and branch_inventory exist for all active branches
    $branches = Database::fetchAll("SELECT id FROM branches WHERE status = 'active'");
    if (empty($branches)) {
        $branches = [['id' => 1]];
    }

    foreach ($branches as $br) {
        $branchId = (int)$br['id'];

        $bi = Database::fetchOne("SELECT product_id FROM branch_inventory WHERE branch_id = :b AND product_id = :p", [':b' => $branchId, ':p' => $prodId]);
        if (!$bi) {
            $db->prepare("
                INSERT INTO branch_inventory (branch_id, product_id, quantity, low_stock_threshold)
                VALUES (:b, :p, 999999.00, 0.00)
            ")->execute([':b' => $branchId, ':p' => $prodId]);
            echo "[OK] Added branch_inventory for product {$prodId} on branch {$branchId}.\n";
        }

        $lot = Database::fetchOne("SELECT id FROM product_lots WHERE product_id = :p AND branch_id = :b AND status = 'active' LIMIT 1", [':p' => $prodId, ':b' => $branchId]);
        if (!$lot) {
            $db->prepare("
                INSERT INTO product_lots (lot_number, product_id, branch_id, cost, selling_price, initial_quantity, remaining_quantity, source_type, status)
                VALUES ('LOT-SYS-GC', :p, :b, 0.00, 0.00, 999999.00, 999999.00, 'opening_stock', 'active')
            ")->execute([':p' => $prodId, ':b' => $branchId]);
            echo "[OK] Created active stock lot 'LOT-SYS-GC' for branch {$branchId}.\n";
        }
    }

    echo "Migration completed successfully!\n";
} catch (Throwable $e) {
    echo "[-] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
