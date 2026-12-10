<?php
/**
 * Curtiss POS - Gift Voucher Enhancements Migration
 * Adds soft-delete column deleted_at, payment_method, bank_account_id,
 * and composite indexes to gift_vouchers table.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "Starting Gift Voucher schema enhancements migration...\n";

    // 1. Check & Add deleted_at column
    $colDeleted = Database::fetchOne("
        SHOW COLUMNS FROM gift_vouchers LIKE 'deleted_at'
    ");
    if (!$colDeleted) {
        $db->exec("ALTER TABLE gift_vouchers ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER notes");
        echo "[OK] Added 'deleted_at' column to gift_vouchers table.\n";
    } else {
        echo "[INFO] Column 'deleted_at' already exists on gift_vouchers table.\n";
    }

    // 2. Check & Add payment_method column
    $colPaymentMethod = Database::fetchOne("
        SHOW COLUMNS FROM gift_vouchers LIKE 'payment_method'
    ");
    if (!$colPaymentMethod) {
        $db->exec("ALTER TABLE gift_vouchers ADD COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash Drawer' AFTER amount");
        echo "[OK] Added 'payment_method' column to gift_vouchers table.\n";
    } else {
        echo "[INFO] Column 'payment_method' already exists on gift_vouchers table.\n";
    }

    // 3. Check & Add bank_account_id column
    $colBankAccountId = Database::fetchOne("
        SHOW COLUMNS FROM gift_vouchers LIKE 'bank_account_id'
    ");
    if (!$colBankAccountId) {
        $db->exec("ALTER TABLE gift_vouchers ADD COLUMN bank_account_id INT UNSIGNED NULL DEFAULT NULL AFTER payment_method");
        echo "[OK] Added 'bank_account_id' column to gift_vouchers table.\n";
    } else {
        echo "[INFO] Column 'bank_account_id' already exists on gift_vouchers table.\n";
    }

    // 4. Check & Add composite index idx_gv_del_status_id
    $indexes = Database::fetchAll("SHOW INDEX FROM gift_vouchers");
    $indexNames = array_column($indexes, 'Key_name');

    if (!in_array('idx_gv_del_status_id', $indexNames, true)) {
        $db->exec("ALTER TABLE gift_vouchers ADD INDEX idx_gv_del_status_id (deleted_at, status, id)");
        echo "[OK] Added composite index 'idx_gv_del_status_id' to gift_vouchers table.\n";
    } else {
        echo "[INFO] Composite index 'idx_gv_del_status_id' already exists.\n";
    }

    if (!in_array('idx_gv_code_del', $indexNames, true)) {
        $db->exec("ALTER TABLE gift_vouchers ADD INDEX idx_gv_code_del (voucher_code, deleted_at)");
        echo "[OK] Added composite index 'idx_gv_code_del' to gift_vouchers table.\n";
    } else {
        echo "[INFO] Composite index 'idx_gv_code_del' already exists.\n";
    }

    // 5. Ensure journal_entries source_type supports 'gift_voucher_issuance'
    $colSourceType = Database::fetchOne("SHOW COLUMNS FROM journal_entries LIKE 'source_type'");
    if ($colSourceType && stripos($colSourceType['Type'], 'enum') !== false) {
        $db->exec("ALTER TABLE journal_entries MODIFY COLUMN source_type VARCHAR(50) NOT NULL DEFAULT 'manual'");
        echo "[OK] Updated journal_entries.source_type to VARCHAR(50) to support all posting types seamlessly.\n";
    } else {
        echo "[INFO] journal_entries.source_type already supports arbitrary source types.\n";
    }

    echo "Migration completed successfully!\n";

} catch (Throwable $e) {
    echo "[-] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
