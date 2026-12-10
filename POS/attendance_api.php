<?php
/**
 * Curtiss POS - Employee Attendance AJAX API
 * Provides endpoints for Daily Attendance, Exception Marking, Bulk Marking,
 * Exception Clearing, History & Monthly Summaries, and Holiday Management.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Attendance.php';
require_once __DIR__ . '/core/Settings.php';

if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Please log in.']);
    exit();
}

$user = Auth::user();
$userId = (int)($user['id'] ?? 1);
$currentBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

$mutatingActions = ['record_exception', 'record_bulk_exceptions', 'clear_exception', 'save_holiday', 'delete_holiday', 'sync_holidays', 'save_settings'];
if (in_array($action, $mutatingActions, true)) {
    if (!Auth::hasPermission('attendance.record') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Forbidden: You do not have permission to modify attendance records.']);
        exit();
    }
}

switch ($action) {
    case 'get_daily_attendance':
        $date = !empty($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : date('Y-m-d');
        // Strictly scope to the active assigned branch from the top-left corner
        $branchId = $currentBranchId;

        $filters = [
            'search'     => trim($_GET['search'] ?? ''),
            'department' => trim($_GET['department'] ?? ''),
            'status'     => trim($_GET['status'] ?? 'all')
        ];

        $res = Attendance::getDailyAttendance($date, $branchId, $filters);
        echo json_encode($res);
        break;

    case 'record_exception':
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $res = Attendance::recordException($input, $userId);
        echo json_encode($res);
        break;

    case 'record_bulk_exceptions':
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $res = Attendance::recordBulkExceptions($input, $userId);
        echo json_encode($res);
        break;

    case 'clear_exception':
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $employeeId = (int)($input['employee_id'] ?? 0);
        $date = !empty($input['date']) ? date('Y-m-d', strtotime($input['date'])) : date('Y-m-d');

        if ($employeeId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid employee ID.']);
            exit();
        }

        $res = Attendance::clearException($employeeId, $date, $userId);
        echo json_encode($res);
        break;

    case 'get_employee_history':
        $employeeId = (int)($_GET['employee_id'] ?? 0);
        $year       = !empty($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $month      = !empty($_GET['month']) ? (int)$_GET['month'] : (int)date('m');

        if ($employeeId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid employee ID.']);
            exit();
        }

        $res = Attendance::getEmployeeHistory($employeeId, $year, $month);
        echo json_encode($res);
        break;

    case 'get_holidays':
        $year     = !empty($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $month    = !empty($_GET['month']) ? (int)$_GET['month'] : null;
        $branchId = $currentBranchId;

        $holidays = Attendance::getHolidays($year, $month, $branchId);
        echo json_encode(['success' => true, 'holidays' => $holidays]);
        break;

    case 'sync_holidays':
        if (!Auth::hasPermission('attendance.manage') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden: Only administrators can sync holidays.']);
            exit();
        }

        $year = !empty($_GET['year'] ?? $_POST['year']) ? (int)($_GET['year'] ?? $_POST['year']) : (int)date('Y');
        $res = Attendance::syncSriLankanHolidays($year, $userId);
        echo json_encode($res);
        break;

    case 'save_holiday':
        if (!Auth::hasPermission('attendance.manage') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden: Only administrators can manage shop holidays.']);
            exit();
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $res = Attendance::saveHoliday($input, $userId);
        echo json_encode($res);
        break;

    case 'delete_holiday':
        if (!Auth::hasPermission('attendance.manage') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden: Only administrators can delete shop holidays.']);
            exit();
        }

        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid holiday ID.']);
            exit();
        }

        $res = Attendance::deleteHoliday($id, $userId);
        echo json_encode($res);
        break;

    case 'get_settings':
        $absentRule = Attendance::getDeductionRule(Attendance::TYPE_ABSENT);
        $halfRule   = Attendance::getDeductionRule(Attendance::TYPE_HALF_DAY);
        $leaveRule  = Attendance::getDeductionRule(Attendance::TYPE_APPROVED_LEAVE);

        echo json_encode([
            'success'  => true,
            'settings' => [
                'attendance_absent_deduction_type'   => $absentRule['type'],
                'attendance_absent_deduction_val'    => $absentRule['value'],
                'attendance_half_day_deduction_type' => $halfRule['type'],
                'attendance_half_day_deduction_val'  => $halfRule['value'],
                'attendance_leave_deduction_type'    => $leaveRule['type'],
                'attendance_leave_deduction_val'     => $leaveRule['value'],
                'attendance_absent_deduction_rate'   => $absentRule['value'],
                'attendance_half_day_deduction_rate' => $halfRule['value'],
                'attendance_leave_deduction_rate'    => $leaveRule['value']
            ]
        ]);
        break;

    case 'save_settings':
        if (!Auth::hasPermission('attendance.manage') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden: Only administrators can configure attendance deduction settings.']);
            exit();
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $absentType = ($input['attendance_absent_deduction_type'] ?? 'percentage') === 'amount' ? 'amount' : 'percentage';
        $absentVal  = max(0.0, (float)($input['attendance_absent_deduction_val'] ?? $input['attendance_absent_deduction_rate'] ?? 100));

        $halfType   = ($input['attendance_half_day_deduction_type'] ?? 'percentage') === 'amount' ? 'amount' : 'percentage';
        $halfVal    = max(0.0, (float)($input['attendance_half_day_deduction_val'] ?? $input['attendance_half_day_deduction_rate'] ?? 50));

        $leaveType  = ($input['attendance_leave_deduction_type'] ?? 'percentage') === 'amount' ? 'amount' : 'percentage';
        $leaveVal   = max(0.0, (float)($input['attendance_leave_deduction_val'] ?? $input['attendance_leave_deduction_rate'] ?? 100));

        Settings::set('attendance_absent_deduction_type', $absentType, $userId, 'hr');
        Settings::set('attendance_absent_deduction_val', (string)$absentVal, $userId, 'hr');
        Settings::set('attendance_absent_deduction_rate', (string)($absentType === 'percentage' ? min(100, $absentVal) : 100), $userId, 'hr');

        Settings::set('attendance_half_day_deduction_type', $halfType, $userId, 'hr');
        Settings::set('attendance_half_day_deduction_val', (string)$halfVal, $userId, 'hr');
        Settings::set('attendance_half_day_deduction_rate', (string)($halfType === 'percentage' ? min(100, $halfVal) : 50), $userId, 'hr');

        Settings::set('attendance_leave_deduction_type', $leaveType, $userId, 'hr');
        Settings::set('attendance_leave_deduction_val', (string)$leaveVal, $userId, 'hr');
        Settings::set('attendance_leave_deduction_rate', (string)($leaveType === 'percentage' ? min(100, $leaveVal) : 100), $userId, 'hr');

        Audit::log('ATTENDANCE_SETTINGS_UPDATED', 'attendance', null, null, [
            'absent' => ['type' => $absentType, 'value' => $absentVal],
            'half'   => ['type' => $halfType, 'value' => $halfVal],
            'leave'  => ['type' => $leaveType, 'value' => $leaveVal]
        ]);

        echo json_encode(['success' => true, 'message' => 'Attendance deduction settings saved successfully.']);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Invalid or unknown action '{$action}'."]);
        break;
}
