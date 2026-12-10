<?php
/**
 * Migration: Add deduction_type & deduction_value to employee_attendance_exceptions
 * and seed new settings for percentage/amount deduction configuration.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

$db = Database::getInstance()->getConnection();

try {
    $cols = array_column(Database::fetchAll("DESCRIBE employee_attendance_exceptions"), 'Field');
    if (!in_array('deduction_type', $cols, true)) {
        $db->exec("ALTER TABLE `employee_attendance_exceptions` ADD COLUMN `deduction_type` ENUM('percentage', 'amount') NOT NULL DEFAULT 'percentage' AFTER `is_excused`");
        echo "✔ Added deduction_type to employee_attendance_exceptions\n";
    }
    if (!in_array('deduction_value', $cols, true)) {
        $db->exec("ALTER TABLE `employee_attendance_exceptions` ADD COLUMN `deduction_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `deduction_type`");
        echo "✔ Added deduction_value to employee_attendance_exceptions\n";
    }

    // Seed new deduction settings
    $settings = [
        ['attendance_absent_deduction_type', 'percentage', 'hr', 'Full Day Absent Deduction Mode (percentage or amount)'],
        ['attendance_absent_deduction_val', '100', 'hr', 'Full Day Absent Deduction Value (percentage 0-100 or fixed LKR amount)'],
        ['attendance_half_day_deduction_type', 'percentage', 'hr', 'Half Day Deduction Mode (percentage or amount)'],
        ['attendance_half_day_deduction_val', '50', 'hr', 'Half Day Deduction Value (percentage 0-100 or fixed LKR amount)'],
        ['attendance_leave_deduction_type', 'percentage', 'hr', 'Approved Leave Deduction Mode (percentage or amount)'],
        ['attendance_leave_deduction_val', '100', 'hr', 'Approved Leave Deduction Value (percentage 0-100 or fixed LKR amount)']
    ];

    $stmtS = $db->prepare("
        INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`, `description`, `updated_at`)
        VALUES (:k, :v, :g, :d, NOW())
        ON DUPLICATE KEY UPDATE `description` = VALUES(`description`)
    ");

    foreach ($settings as $s) {
        $stmtS->execute([':k' => $s[0], ':v' => $s[1], ':g' => $s[2], ':d' => $s[3]]);
    }
    echo "✔ Seeded new deduction mode and value settings\n";

} catch (Throwable $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
