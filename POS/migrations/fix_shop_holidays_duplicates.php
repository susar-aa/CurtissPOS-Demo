<?php
/**
 * Migration: Deduplicate shop_holidays and enforce branch_id NOT NULL DEFAULT 0
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

$db = Database::getInstance()->getConnection();

try {
    // 1. Delete duplicates keeping the lowest ID
    $deleted = $db->exec("
        DELETE h1 FROM shop_holidays h1
        INNER JOIN shop_holidays h2 
        WHERE h1.id > h2.id 
          AND h1.holiday_date = h2.holiday_date 
          AND COALESCE(h1.branch_id, 0) = COALESCE(h2.branch_id, 0)
    ");
    echo "✔ Cleaned up duplicate holidays: {$deleted} rows deleted\n";

    // 2. Set NULL branch_id to 0 (0 = applicable to all branches)
    $db->exec("UPDATE `shop_holidays` SET `branch_id` = 0 WHERE `branch_id` IS NULL");
    echo "✔ Updated NULL branch_id to 0\n";

    // 3. Alter branch_id column to INT(10) UNSIGNED NOT NULL DEFAULT 0
    $db->exec("ALTER TABLE `shop_holidays` MODIFY `branch_id` INT(10) UNSIGNED NOT NULL DEFAULT 0");
    echo "✔ Altered branch_id to INT(10) UNSIGNED NOT NULL DEFAULT 0\n";

    // 4. Verify unique key
    $keys = Database::fetchAll("SHOW INDEX FROM `shop_holidays` WHERE Key_name = 'uk_date_branch'");
    if (empty($keys)) {
        $db->exec("ALTER TABLE `shop_holidays` ADD UNIQUE KEY `uk_date_branch` (`holiday_date`, `branch_id`)");
        echo "✔ Added uk_date_branch unique key\n";
    }

} catch (Throwable $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
