<?php
/**
 * Migration: Create Employee Attendance Management System
 * Includes attendance exceptions, holidays, payroll attendance snapshot columns, and permissions.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

echo "Running Migration: Employee Attendance Management System...\n";

$db = Database::getInstance()->getConnection();

try {
    // 1. Create employee_attendance_exceptions table
    // Stores only deviations from Present (absent, half_day, approved_leave, unapproved_leave)
    $db->exec("
        CREATE TABLE IF NOT EXISTS `employee_attendance_exceptions` (
            `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `employee_id` INT(10) UNSIGNED NOT NULL,
            `branch_id` INT(10) UNSIGNED NOT NULL,
            `attendance_date` DATE NOT NULL,
            `exception_type` ENUM('absent', 'half_day', 'approved_leave', 'unapproved_leave') NOT NULL DEFAULT 'absent',
            `reason` VARCHAR(255) NULL,
            `notes` TEXT NULL,
            `is_excused` TINYINT(1) NOT NULL DEFAULT 0,
            `deduction_multiplier` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
            `recorded_by` INT(10) UNSIGNED NOT NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_emp_date` (`employee_id`, `attendance_date`),
            KEY `idx_branch_date` (`branch_id`, `attendance_date`),
            KEY `idx_date_type` (`attendance_date`, `exception_type`),
            CONSTRAINT `fk_att_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "✔ Created table: employee_attendance_exceptions\n";

    // 2. Create shop_holidays table
    // For Poya days, public holidays, mercantile holidays
    $db->exec("
        CREATE TABLE IF NOT EXISTS `shop_holidays` (
            `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `holiday_date` DATE NOT NULL,
            `title` VARCHAR(150) NOT NULL,
            `holiday_type` ENUM('poya', 'public_holiday', 'mercantile', 'special') NOT NULL DEFAULT 'public_holiday',
            `branch_id` INT(10) UNSIGNED NULL, -- NULL means applicable to all branches
            `notes` VARCHAR(255) NULL,
            `created_by` INT(10) UNSIGNED NOT NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_date_branch` (`holiday_date`, `branch_id`),
            KEY `idx_holiday_date` (`holiday_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "✔ Created table: shop_holidays\n";

    // 3. Add attendance snapshot columns to payroll_entries
    $peCols = Database::fetchAll("DESCRIBE payroll_entries");
    $existingCols = array_column($peCols, 'Field');

    if (!in_array('working_days_in_period', $existingCols, true)) {
        $db->exec("ALTER TABLE `payroll_entries` ADD COLUMN `working_days_in_period` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `basic_salary`");
        echo "✔ Added working_days_in_period to payroll_entries\n";
    }
    if (!in_array('attendance_days_present', $existingCols, true)) {
        $db->exec("ALTER TABLE `payroll_entries` ADD COLUMN `attendance_days_present` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `working_days_in_period`");
        echo "✔ Added attendance_days_present to payroll_entries\n";
    }
    if (!in_array('attendance_days_absent', $existingCols, true)) {
        $db->exec("ALTER TABLE `payroll_entries` ADD COLUMN `attendance_days_absent` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `attendance_days_present`");
        echo "✔ Added attendance_days_absent to payroll_entries\n";
    }
    if (!in_array('attendance_days_half', $existingCols, true)) {
        $db->exec("ALTER TABLE `payroll_entries` ADD COLUMN `attendance_days_half` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `attendance_days_absent`");
        echo "✔ Added attendance_days_half to payroll_entries\n";
    }
    if (!in_array('attendance_days_leave', $existingCols, true)) {
        $db->exec("ALTER TABLE `payroll_entries` ADD COLUMN `attendance_days_leave` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `attendance_days_half`");
        echo "✔ Added attendance_days_leave to payroll_entries\n";
    }
    if (!in_array('attendance_deduction', $existingCols, true)) {
        $db->exec("ALTER TABLE `payroll_entries` ADD COLUMN `attendance_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `attendance_days_leave`");
        echo "✔ Added attendance_deduction to payroll_entries\n";
    }
    if (!in_array('earned_basic_salary', $existingCols, true)) {
        $db->exec("ALTER TABLE `payroll_entries` ADD COLUMN `earned_basic_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `attendance_deduction`");
        echo "✔ Added earned_basic_salary to payroll_entries\n";
    }

    // 4. Add attendance permissions to permissions table
    $permSql = "INSERT IGNORE INTO `permissions` (`permission_code`, `module`, `description`, `created_at`) VALUES
        ('attendance.view', 'attendance', 'View Daily Attendance & Exception Records', NOW()),
        ('attendance.record', 'attendance', 'Record & Revert Employee Absences, Half Days & Leaves', NOW()),
        ('attendance.manage', 'attendance', 'Manage Attendance Settings & Holiday Calendar', NOW()),
        ('attendance.reports', 'attendance', 'View & Export Attendance Reports & Payroll Summaries', NOW())
    ";
    $db->exec($permSql);
    echo "✔ Seeded attendance permissions\n";

    // 5. Seed default system_settings for attendance
    $settingsSql = "INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`, `description`, `updated_at`) VALUES
        ('attendance_leave_deduction_rate', '100', 'hr', 'Approved Leave Deduction Percentage of Daily Rate (100 = full day deduction)', NOW()),
        ('attendance_half_day_deduction_rate', '50', 'hr', 'Half Day Deduction Percentage of Daily Rate (50 = half day deduction)', NOW()),
        ('attendance_absent_deduction_rate', '100', 'hr', 'Unapproved Absent Deduction Percentage of Daily Rate (100 = full day deduction)', NOW())
    ";
    $db->exec($settingsSql);
    echo "✔ Seeded system settings for attendance deduction rates\n";

    // 6. Seed Sri Lanka Poya & Public Holidays for 2026/2027
    $holidays = [
        // 2026
        ['2026-01-01', 'New Year\'s Day', 'public_holiday'],
        ['2026-01-03', 'Duruthu Full Moon Poya Day', 'poya'],
        ['2026-01-15', 'Tamil Thai Pongal Day', 'public_holiday'],
        ['2026-02-01', 'Navam Full Moon Poya Day', 'poya'],
        ['2026-02-04', 'National Independence Day', 'public_holiday'],
        ['2026-02-15', 'Maha Shivaratri Day', 'public_holiday'],
        ['2026-03-03', 'Medin Full Moon Poya Day', 'poya'],
        ['2026-03-21', 'Id-Ul-Fitr (Ramazan Festival Day)', 'public_holiday'],
        ['2026-04-01', 'Bak Full Moon Poya Day', 'poya'],
        ['2026-04-03', 'Good Friday', 'public_holiday'],
        ['2026-04-13', 'Day prior to Sinhala & Tamil New Year Day', 'public_holiday'],
        ['2026-04-14', 'Sinhala & Tamil New Year Day', 'public_holiday'],
        ['2026-05-01', 'May Day (International Workers\' Day)', 'public_holiday'],
        ['2026-05-01', 'Vesak Full Moon Poya Day', 'poya'],
        ['2026-05-02', 'Day following Vesak Full Moon Poya Day', 'public_holiday'],
        ['2026-05-27', 'Id-Ul-Alha (Hadji Festival Day)', 'public_holiday'],
        ['2026-05-30', 'Poson Full Moon Poya Day', 'poya'],
        ['2026-06-29', 'Esala Full Moon Poya Day', 'poya'],
        ['2026-07-28', 'Nikini Full Moon Poya Day', 'poya'],
        ['2026-08-25', 'Milad-Un-Nabi (Holy Prophet\'s Birthday)', 'public_holiday'],
        ['2026-08-27', 'Binara Full Moon Poya Day', 'poya'],
        ['2026-09-25', 'Vap Full Moon Poya Day', 'poya'],
        ['2026-10-25', 'Il Full Moon Poya Day', 'poya'],
        ['2026-11-08', 'Deepavali Festival Day', 'public_holiday'],
        ['2026-11-23', 'Unduvap Full Moon Poya Day', 'poya'],
        ['2026-12-23', 'Duruthu Full Moon Poya Day', 'poya'],
        ['2026-12-25', 'Christmas Day', 'public_holiday'],
        // 2027 sample
        ['2027-01-01', 'New Year\'s Day', 'public_holiday'],
        ['2027-01-14', 'Tamil Thai Pongal Day', 'public_holiday'],
        ['2027-01-22', 'Duruthu Full Moon Poya Day', 'poya'],
        ['2027-02-04', 'National Independence Day', 'public_holiday']
    ];

    $stmtH = $db->prepare("
        INSERT IGNORE INTO `shop_holidays` (`holiday_date`, `title`, `holiday_type`, `branch_id`, `created_by`, `created_at`)
        VALUES (:hdate, :title, :htype, NULL, 1, NOW())
    ");
    foreach ($holidays as $h) {
        $stmtH->execute([
            ':hdate' => $h[0],
            ':title' => $h[1],
            ':htype' => $h[2]
        ]);
    }
    echo "✔ Seeded Poya & Public Holidays for Sri Lanka calendar\n";

    echo "Migration completed successfully!\n";

} catch (Throwable $e) {
    echo "Migration Failed: " . $e->getMessage() . "\n";
    exit(1);
}
