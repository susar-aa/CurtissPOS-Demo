<?php
/**
 * Curtiss POS - Employee Attendance Management Controller
 * Handles Daily Attendance Tracking, Exception Recording (Absent/Half Day/Leave),
 * Holiday Calendars, and Historical Attendance Summaries.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/View.php';
require_once __DIR__ . '/core/Attendance.php';
require_once __DIR__ . '/core/Employee.php';

Auth::requireAuth();

if (!Auth::hasPermission('attendance.view') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER, ROLE_ACCOUNTANT)) {
    View::renderBlank('errors/403');
    exit();
}

$user = Auth::user();
$userId = (int)($user['id'] ?? 1);

// Active assigned operating branch context from top-left selector
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);
$activeBranchName = $user['active_branch_name'] ?? ('Branch #' . $branchId);

// Resolve branch name
$branchRow = Database::fetchOne("SELECT name FROM branches WHERE id = :id", [':id' => $branchId]);
if ($branchRow) {
    $activeBranchName = $branchRow['name'];
}

$selectedDate = !empty($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : date('Y-m-d');

View::render('attendance/index', [
    'selectedDate'      => $selectedDate,
    'branchId'          => $branchId,
    'activeBranchName'  => $activeBranchName,
    'userId'            => $userId
], 'Employee Attendance Management - Curtiss POS');
