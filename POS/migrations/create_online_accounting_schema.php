<?php
/**
 * Curtiss POS - Migration: Online Store Chart of Accounts, Journals, Bank Reconciliations & Expenses Schema
 * Stage 09: Online Store Chart of Accounts, Journals, Reconciliations & Dedicated Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

$db = Database::getInstance()->getConnection();

echo "Running Migration: Create Online Store Chart of Accounts & Finance Schema...\n";

// 1. Create online_coa table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_coa` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `account_code` VARCHAR(20) NOT NULL,
        `account_name` VARCHAR(150) NOT NULL,
        `account_type` ENUM('asset', 'liability', 'equity', 'revenue', 'expense') NOT NULL,
        `normal_balance` ENUM('debit', 'credit') NOT NULL DEFAULT 'debit',
        `is_system` TINYINT(1) NOT NULL DEFAULT 1,
        `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        `description` VARCHAR(255) NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_onl_coa_code` (`account_code`),
        KEY `idx_onl_coa_type` (`account_type`),
        KEY `idx_onl_coa_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_coa' ready.\n";

// Seed standard Online Store Chart of Accounts if empty
$coaCount = (int)$db->query("SELECT COUNT(*) FROM `online_coa`")->fetchColumn();
if ($coaCount === 0) {
    $coaStmt = $db->prepare("
        INSERT INTO `online_coa` (`account_code`, `account_name`, `account_type`, `normal_balance`, `is_system`, `status`, `description`)
        VALUES (:code, :name, :type, :balance, 1, 'active', :desc)
    ");

    $defaultAccounts = [
        ['1010', 'Online Cash & Safe Clearing', 'asset', 'debit', 'Cash cleared from direct handoffs or internal transfers'],
        ['1020', 'Online Operations Bank Account', 'asset', 'debit', 'Primary commercial operational account for card settlements and courier remittance'],
        ['1021', 'Payment Gateway Clearing (Card / IPG)', 'asset', 'debit', 'Uncleared customer credit/debit card gateway transactions (PayHere/WebXPay)'],
        ['1022', 'Courier COD Clearing', 'asset', 'debit', 'Cash collected by courier partners awaiting weekly store remittance'],
        ['1023', 'KOKO BNPL Clearing', 'asset', 'debit', 'Uncleared KOKO 3-installment buy-now-pay-later settlements'],
        ['1024', 'Direct Bank Deposit Clearing', 'asset', 'debit', 'Verified customer manual bank transfer deposits awaiting statement match'],
        ['1040', 'Online Accounts Receivable', 'asset', 'debit', 'General customer receivables for online store transactions'],
        ['1200', 'Online Inventory Asset', 'asset', 'debit', 'Valuation of dedicated online store stock at FIFO cost'],
        ['1250', 'Damaged Stock / Scrap Loss', 'asset', 'debit', 'Quarantined broken or damaged returned items written off'],
        ['2010', 'Online Customer Refund Liabilities', 'liability', 'credit', 'Pending customer refunds and return allowances payable'],
        ['2020', 'Courier & Logistics Payable', 'liability', 'credit', 'Accrued delivery partner freight fees payable'],
        ['2030', 'Unearned Online Revenue / Prepayments', 'liability', 'credit', 'Customer advance payments for pre-orders or unconfirmed bookings'],
        ['3010', 'Online Store Retained Earnings', 'equity', 'credit', 'Cumulative net earnings attributable to the online store unit'],
        ['4010', 'Online Merchandise Sales Revenue', 'revenue', 'credit', 'Gross retail revenue from fulfilled online products'],
        ['4020', 'Online Delivery Fee Revenue', 'revenue', 'credit', 'Delivery fees charged to customers on orders'],
        ['4030', 'Online Sales Returns & Allowances', 'revenue', 'debit', 'Contra-revenue account for returned goods and credits allowed'],
        ['5010', 'Cost of Goods Sold (Online COGS)', 'expense', 'debit', 'Direct cost of dispatched goods computed via FIFO lot valuation'],
        ['5020', 'Online Inventory Shrinkage & Write-offs', 'expense', 'debit', 'Losses from missing or expired online inventory'],
        ['5030', 'Online Promotional Discounts', 'expense', 'debit', 'Coupon discounts and checkout deductions granted to shoppers'],
        ['5110', 'Packaging & Dispatch Materials Expense', 'expense', 'debit', 'Boxes, bubble wrap, poly-mailers, and waybill printing supplies'],
        ['5120', 'Courier Delivery Fees Expense', 'expense', 'debit', 'Direct delivery fees paid to courier partners'],
        ['5130', 'Payment Gateway Processing Fees Expense', 'expense', 'debit', 'Merchant discount rates (MDR) and transaction fees deducted by IPG/KOKO'],
        ['5140', 'Digital Marketing & Advertising Expense', 'expense', 'debit', 'Meta ads, Google search campaigns, and digital influencer promotions'],
        ['5150', 'Hosting & E-Commerce Infrastructure', 'expense', 'debit', 'Domain renewal, cloud hosting, and SMS gateway credits'],
        ['5160', 'Online General & Administrative Expense', 'expense', 'debit', 'General operational overheads for online sales operations']
    ];

    foreach ($defaultAccounts as $acc) {
        $coaStmt->execute([
            ':code'    => $acc[0],
            ':name'    => $acc[1],
            ':type'    => $acc[2],
            ':balance' => $acc[3],
            ':desc'    => $acc[4]
        ]);
    }
    echo "  [OK] Seeded 25 standard Online Store Chart of Accounts.\n";
}

// 2. Create online_bank_accounts table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_bank_accounts` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `account_name` VARCHAR(150) NOT NULL,
        `bank_name` VARCHAR(100) NOT NULL,
        `account_number` VARCHAR(50) NOT NULL,
        `branch_name` VARCHAR(100) NULL DEFAULT NULL,
        `swift_code` VARCHAR(30) NULL DEFAULT NULL,
        `currency` VARCHAR(10) NOT NULL DEFAULT 'LKR',
        `opening_balance` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `current_balance` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `gl_account_id` INT UNSIGNED NOT NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `notes` TEXT NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_onl_bank_gl` (`gl_account_id`),
        KEY `idx_onl_bank_active` (`is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_bank_accounts' ready.\n";

// Seed default online operational bank account if empty
$bankCount = (int)$db->query("SELECT COUNT(*) FROM `online_bank_accounts`")->fetchColumn();
if ($bankCount === 0) {
    $glId = (int)$db->query("SELECT `id` FROM `online_coa` WHERE `account_code` = '1020' LIMIT 1")->fetchColumn();
    if (!$glId) $glId = 2;

    $db->prepare("
        INSERT INTO `online_bank_accounts` (
            `account_name`, `bank_name`, `account_number`, `branch_name`, `currency`,
            `opening_balance`, `current_balance`, `gl_account_id`, `is_active`, `notes`
        ) VALUES (
            'Kandy Kids Online Operations', 'Commercial Bank of Ceylon', '8009214450', 'Kandy City Centre', 'LKR',
            0.00, 0.00, :gl, 1, 'Primary commercial operational account for card settlements and courier remittance'
        )
    ")->execute([':gl' => $glId]);
    echo "  [OK] Seeded default online operational bank account.\n";
}

// 3. Create online_journal_entries table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_journal_entries` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `entry_number` VARCHAR(50) NOT NULL,
        `entry_date` DATE NOT NULL,
        `source_type` ENUM('order_sale', 'order_cogs', 'payment_clearing', 'cod_remittance', 'gateway_settlement', 'order_refund', 'order_return', 'expense', 'manual', 'reversal') NOT NULL,
        `source_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `reference_no` VARCHAR(100) NULL DEFAULT NULL,
        `description` TEXT NOT NULL,
        `total_debit` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `total_credit` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `is_reversed` TINYINT(1) NOT NULL DEFAULT 0,
        `reversal_entry_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `reversed_at` DATETIME NULL DEFAULT NULL,
        `reversed_by` VARCHAR(100) NULL DEFAULT NULL,
        `reversal_reason` TEXT NULL DEFAULT NULL,
        `created_by` VARCHAR(100) NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_onl_je_number` (`entry_number`),
        KEY `idx_onl_je_date` (`entry_date`),
        KEY `idx_onl_je_source` (`source_type`, `source_id`),
        KEY `idx_onl_je_ref` (`reference_no`),
        KEY `idx_onl_je_reversed` (`is_reversed`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_journal_entries' ready.\n";

// 4. Create online_journal_lines table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_journal_lines` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `journal_entry_id` BIGINT UNSIGNED NOT NULL,
        `account_id` INT UNSIGNED NOT NULL,
        `account_code` VARCHAR(20) NOT NULL,
        `debit` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `credit` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `memo` VARCHAR(255) NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_onl_jl_entry` (`journal_entry_id`),
        KEY `idx_onl_jl_account` (`account_id`),
        KEY `idx_onl_jl_code` (`account_code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_journal_lines' ready.\n";

// 5. Create online_bank_transactions table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_bank_transactions` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `bank_account_id` INT UNSIGNED NOT NULL,
        `transaction_date` DATE NOT NULL,
        `transaction_type` ENUM('deposit', 'withdrawal', 'transfer_in', 'transfer_out', 'gateway_settlement', 'cod_remittance', 'expense_payment', 'fee', 'refund') NOT NULL,
        `amount` DECIMAL(14, 2) NOT NULL,
        `reference_no` VARCHAR(100) NULL DEFAULT NULL,
        `description` VARCHAR(255) NOT NULL,
        `source_type` VARCHAR(50) NULL DEFAULT NULL,
        `source_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `journal_entry_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `is_reconciled` TINYINT(1) NOT NULL DEFAULT 0,
        `reconciliation_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `created_by` VARCHAR(100) NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_onl_bt_account` (`bank_account_id`),
        KEY `idx_onl_bt_date` (`transaction_date`),
        KEY `idx_onl_bt_reconciled` (`is_reconciled`),
        KEY `idx_onl_bt_rec_id` (`reconciliation_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_bank_transactions' ready.\n";

// 6. Create online_bank_reconciliations table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_bank_reconciliations` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `reconciliation_number` VARCHAR(50) NOT NULL,
        `bank_account_id` INT UNSIGNED NOT NULL,
        `statement_date` DATE NOT NULL,
        `statement_opening_balance` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `statement_ending_balance` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `gl_calculated_balance` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `difference` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
        `status` ENUM('draft', 'reconciled') NOT NULL DEFAULT 'draft',
        `reconciled_transactions_count` INT UNSIGNED NOT NULL DEFAULT 0,
        `notes` TEXT NULL DEFAULT NULL,
        `reconciled_by` VARCHAR(100) NULL DEFAULT NULL,
        `reconciled_at` DATETIME NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_onl_br_num` (`reconciliation_number`),
        KEY `idx_onl_br_bank` (`bank_account_id`),
        KEY `idx_onl_br_date` (`statement_date`),
        KEY `idx_onl_br_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_bank_reconciliations' ready.\n";

// 7. Create online_expenses table
$db->exec("
    CREATE TABLE IF NOT EXISTS `online_expenses` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `expense_number` VARCHAR(50) NOT NULL,
        `expense_date` DATE NOT NULL,
        `category` ENUM('packaging', 'courier_fee', 'gateway_fee', 'marketing_ads', 'hosting_software', 'admin_general', 'other') NOT NULL,
        `amount` DECIMAL(14, 2) NOT NULL,
        `payment_method` ENUM('bank_transfer', 'card', 'cash', 'cod_deduction') NOT NULL DEFAULT 'bank_transfer',
        `bank_account_id` INT UNSIGNED NULL DEFAULT NULL,
        `payee` VARCHAR(150) NOT NULL,
        `reference_no` VARCHAR(100) NULL DEFAULT NULL,
        `description` TEXT NOT NULL,
        `journal_entry_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `created_by` VARCHAR(100) NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_onl_exp_num` (`expense_number`),
        KEY `idx_onl_exp_date` (`expense_date`),
        KEY `idx_onl_exp_cat` (`category`),
        KEY `idx_onl_exp_bank` (`bank_account_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "  [OK] Table 'online_expenses' ready.\n";

echo "Online Store Accounting Schema Migration Completed Successfully!\n";
