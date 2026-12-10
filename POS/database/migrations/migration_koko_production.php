<?php
/**
 * Curtiss POS - Migration: KOKO Payments Production Upgrades
 * Adds fields for official KOKO Developer API:
 * - koko_trn_id (Koko transaction ID returned by gateway)
 * - data_string (Outbound signed payload string)
 * - signature (RSA SHA-256 signature)
 * - response_signature (Inbound signature from Koko)
 * - order_view_response (Raw payload from Order View API)
 * - error_message (Error details if failed)
 * - is_settled, settled_at, settlement_bank_account_id (Accounting reconciliation)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Database.php';

echo "Running Migration: KOKO Production Architecture...\n";

$db = Database::getInstance()->getConnection();

// 1. Check existing columns in koko_transactions
$existingCols = [];
$colsStmt = $db->query("SHOW COLUMNS FROM `koko_transactions`");
while ($row = $colsStmt->fetch(PDO::FETCH_ASSOC)) {
    $existingCols[$row['Field']] = true;
}

$columnsToAdd = [
    'koko_trn_id' => "ALTER TABLE `koko_transactions` ADD COLUMN `koko_trn_id` VARCHAR(100) NULL AFTER `koko_payment_id`",
    'data_string' => "ALTER TABLE `koko_transactions` ADD COLUMN `data_string` TEXT NULL AFTER `qr_data`",
    'signature' => "ALTER TABLE `koko_transactions` ADD COLUMN `signature` TEXT NULL AFTER `data_string`",
    'response_signature' => "ALTER TABLE `koko_transactions` ADD COLUMN `response_signature` TEXT NULL AFTER `signature`",
    'order_view_response' => "ALTER TABLE `koko_transactions` ADD COLUMN `order_view_response` LONGTEXT NULL AFTER `response_payload`",
    'error_message' => "ALTER TABLE `koko_transactions` ADD COLUMN `error_message` TEXT NULL AFTER `order_view_response`",
    'is_settled' => "ALTER TABLE `koko_transactions` ADD COLUMN `is_settled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `error_message`",
    'settled_at' => "ALTER TABLE `koko_transactions` ADD COLUMN `settled_at` DATETIME NULL AFTER `is_settled`",
    'settlement_bank_account_id' => "ALTER TABLE `koko_transactions` ADD COLUMN `settlement_bank_account_id` INT UNSIGNED NULL AFTER `settled_at`",
    'settlement_ref' => "ALTER TABLE `koko_transactions` ADD COLUMN `settlement_ref` VARCHAR(100) NULL AFTER `settlement_bank_account_id`",
    'settlement_journal_id' => "ALTER TABLE `koko_transactions` ADD COLUMN `settlement_journal_id` INT UNSIGNED NULL AFTER `settlement_ref`"
];

foreach ($columnsToAdd as $col => $sql) {
    if (!isset($existingCols[$col])) {
        $db->exec($sql);
        echo "  [+] Added column: {$col}\n";
    } else {
        echo "  [.] Column already exists: {$col}\n";
    }
}

// 2. Add indexes if missing
$indexesStmt = $db->query("SHOW INDEX FROM `koko_transactions`");
$existingIndexes = [];
while ($row = $indexesStmt->fetch(PDO::FETCH_ASSOC)) {
    $existingIndexes[$row['Key_name']] = true;
}

if (!isset($existingIndexes['idx_koko_trn'])) {
    $db->exec("ALTER TABLE `koko_transactions` ADD INDEX `idx_koko_trn` (`koko_trn_id`)");
    echo "  [+] Added index: idx_koko_trn\n";
}

if (!isset($existingIndexes['idx_koko_settled'])) {
    $db->exec("ALTER TABLE `koko_transactions` ADD INDEX `idx_koko_settled` (`is_settled`)");
    echo "  [+] Added index: idx_koko_settled\n";
}

if (!isset($existingIndexes['idx_koko_branch_date'])) {
    $db->exec("ALTER TABLE `koko_transactions` ADD INDEX `idx_koko_branch_date` (`branch_id`, `created_at`)");
    echo "  [+] Added index: idx_koko_branch_date\n";
}

if (!isset($existingIndexes['idx_koko_status_settled'])) {
    $db->exec("ALTER TABLE `koko_transactions` ADD INDEX `idx_koko_status_settled` (`status`, `is_settled`)");
    echo "  [+] Added index: idx_koko_status_settled\n";
}

// 3. Ensure Keys directory exists
$keysDir = __DIR__ . '/../../config/keys';
if (!is_dir($keysDir)) {
    mkdir($keysDir, 0755, true);
    echo "  [+] Created keys directory: {$keysDir}\n";
}

// Also ensure POS/config/keys exists
$posKeysDir = dirname(__DIR__, 2) . '/POS/config/keys';
if (!is_dir($posKeysDir)) {
    mkdir($posKeysDir, 0755, true);
}

// Copy sample private key if not already present
$sampleKeyPath = dirname(__DIR__, 2) . '/koko_sample_php_code/order-create/private_key.pem';
$targetKeyPath = $posKeysDir . '/koko_private_key.pem';
if (file_exists($sampleKeyPath) && !file_exists($targetKeyPath)) {
    copy($sampleKeyPath, $targetKeyPath);
    echo "  [+] Installed default sandbox RSA private key to {$targetKeyPath}\n";
}

// 4. Seed system settings for KOKO production engine
$kokoSettings = [
    'koko_enabled'          => '1',
    'koko_environment'      => 'sandbox',
    'koko_merchant_id'      => 'c8cca514bdfa0582cdc40c9703c71e9d',
    'koko_api_key'          => '83fA5n1xUaj8OKnX23YY5vlni5q39gBi',
    'koko_api_secret'       => 'koko_live_or_sandbox_secret',
    'koko_plugin_name'      => 'customapi',
    'koko_plugin_version'   => '1',
    'koko_private_key_path' => 'config/keys/koko_private_key.pem',
    'koko_sms_enabled'      => '1',
    'koko_merchant_name'    => 'Kandy Kids',
    'koko_currency'         => 'LKR'
];

foreach ($kokoSettings as $key => $val) {
    $check = Database::fetchOne("SELECT id FROM system_settings WHERE setting_key = :k", [':k' => $key]);
    if (!$check) {
        Database::execute("
            INSERT INTO system_settings (setting_key, setting_value, setting_group, updated_at)
            VALUES (:k, :v, 'payment_gateways', NOW())
        ", [':k' => $key, ':v' => $val]);
        echo "  [+] Created system setting: {$key}\n";
    } else {
        // If merchant_id was default sample, update to official sample key
        if ($key === 'koko_merchant_id' && in_array($check['setting_value'] ?? '', ['KOKO_MID_SAMPLE', ''], true)) {
            Database::execute("UPDATE system_settings SET setting_value = :v WHERE setting_key = :k", [':k' => $key, ':v' => $val]);
            echo "  [+] Updated {$key} with developer sample credentials\n";
        }
        if ($key === 'koko_api_key' && in_array($check['setting_value'] ?? '', ['koko_live_or_sandbox_key', ''], true)) {
            Database::execute("UPDATE system_settings SET setting_value = :v WHERE setting_key = :k", [':k' => $key, ':v' => $val]);
            echo "  [+] Updated {$key} with developer sample credentials\n";
        }
    }
}

echo "Migration finished successfully!\n";
