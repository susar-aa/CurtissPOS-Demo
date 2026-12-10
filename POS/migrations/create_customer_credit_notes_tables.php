<?php
/**
 * Migration: Create customer_credit_notes and customer_credit_redemptions tables
 */
require_once __DIR__ . '/../config/config.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "Running migration: create customer_credit_notes...\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS customer_credit_notes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            credit_note_no VARCHAR(50) NOT NULL UNIQUE,
            sales_return_id BIGINT UNSIGNED NOT NULL,
            branch_id INT UNSIGNED NOT NULL,
            customer_id INT UNSIGNED NOT NULL DEFAULT 1,
            original_sale_id BIGINT UNSIGNED NULL,
            total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            redeemed_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            remaining_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            status ENUM('available', 'partially_redeemed', 'fully_redeemed', 'cancelled') NOT NULL DEFAULT 'available',
            notes TEXT NULL,
            created_by INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_ccn_branch (branch_id),
            INDEX idx_ccn_customer (customer_id),
            INDEX idx_ccn_status (status),
            INDEX idx_ccn_return (sales_return_id),
            INDEX idx_ccn_original_sale (original_sale_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    echo "Running migration: create customer_credit_redemptions...\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS customer_credit_redemptions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            credit_note_id BIGINT UNSIGNED NOT NULL,
            sale_id BIGINT UNSIGNED NOT NULL,
            payment_id BIGINT UNSIGNED NULL,
            branch_id INT UNSIGNED NOT NULL,
            redeemed_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            previous_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            balance_after DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            user_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ccr_note (credit_note_id),
            INDEX idx_ccr_sale (sale_id),
            INDEX idx_ccr_branch (branch_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    echo "Backfilling existing unrefunded completed sales returns...\n";
    $inserted = $db->exec("
        INSERT INTO customer_credit_notes (
            credit_note_no, sales_return_id, branch_id, customer_id, original_sale_id,
            total_amount, redeemed_amount, remaining_balance, status, notes, created_by, created_at
        )
        SELECT 
            sr.return_no,
            sr.id,
            sr.branch_id,
            COALESCE(sr.customer_id, 1),
            sr.sale_id,
            sr.total_return_amount,
            0.00,
            sr.total_return_amount,
            'available',
            COALESCE(sr.notes, 'Customer Return Credit Note'),
            sr.created_by,
            sr.created_at
        FROM sales_returns sr
        LEFT JOIN customer_credit_notes ccn ON sr.id = ccn.sales_return_id
        LEFT JOIN refunds rf ON sr.id = rf.sales_return_id AND rf.refund_method IN ('cash', 'cash_drawer', 'bank')
        WHERE ccn.id IS NULL 
          AND sr.status = 'completed'
          AND sr.total_return_amount > 0
          AND rf.id IS NULL;
    ");

    echo "Migration completed successfully. Backfilled rows: {$inserted}\n";

} catch (Throwable $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

