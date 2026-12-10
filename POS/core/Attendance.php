<?php
/**
 * Curtiss POS - Employee Attendance Management Core Model
 * Implements Exception-Based Default-Present Logic, Holiday Filtering,
 * Absence Deductions Configured via System Settings, and Payroll Integration.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Employee.php';

class Attendance
{
    public const TYPE_ABSENT          = 'absent';
    public const TYPE_HALF_DAY        = 'half_day';
    public const TYPE_APPROVED_LEAVE  = 'approved_leave';
    public const TYPE_UNAPPROVED_LEAVE= 'unapproved_leave';

    /**
     * Get attendance deduction rule from System Settings
     * Supports both 'percentage' and 'amount' modes
     * @return array ['type' => 'percentage'|'amount', 'value' => float, 'multiplier' => float]
     */
    public static function getDeductionRule(string $type): array
    {
        switch ($type) {
            case self::TYPE_HALF_DAY:
                $dType = Settings::get('attendance_half_day_deduction_type', 'percentage');
                $dVal  = (float)Settings::get('attendance_half_day_deduction_val', Settings::get('attendance_half_day_deduction_rate', '50'));
                break;

            case self::TYPE_APPROVED_LEAVE:
                $dType = Settings::get('attendance_leave_deduction_type', 'percentage');
                $dVal  = (float)Settings::get('attendance_leave_deduction_val', Settings::get('attendance_leave_deduction_rate', '100'));
                break;

            case self::TYPE_ABSENT:
            case self::TYPE_UNAPPROVED_LEAVE:
            default:
                $dType = Settings::get('attendance_absent_deduction_type', 'percentage');
                $dVal  = (float)Settings::get('attendance_absent_deduction_val', Settings::get('attendance_absent_deduction_rate', '100'));
                break;
        }

        $isAmount = ($dType === 'amount');
        return [
            'type'       => $isAmount ? 'amount' : 'percentage',
            'value'      => max(0.0, $dVal),
            'multiplier' => $isAmount ? 1.00 : max(0.0, min(1.0, round($dVal / 100, 2)))
        ];
    }

    /**
     * Get attendance exception multiplier from System Settings (Backward Compatibility)
     */
    public static function getDeductionMultiplier(string $type): float
    {
        $rule = self::getDeductionRule($type);
        return $rule['multiplier'];
    }

    /**
     * Check if a given date is a Poya day or Public Holiday
     */
    public static function isHoliday(string $date, int $branchId = 0): ?array
    {
        try {
            $sql = "
                SELECT id, holiday_date, title, holiday_type, branch_id, notes 
                FROM shop_holidays 
                WHERE holiday_date = :hdate 
                  AND (branch_id = :bid OR branch_id = 0)
                LIMIT 1
            ";
            return Database::fetchOne($sql, [
                ':hdate' => $date,
                ':bid'   => $branchId
            ]);
        } catch (Throwable $e) {
            Logger::error("Attendance::isHoliday failed: " . $e->getMessage(), $e);
            return null;
        }
    }

    /**
     * Get Daily Attendance for all eligible active employees
     * Default-Present: All active employees joined on or before date are Present unless an exception exists.
     */
    public static function getDailyAttendance(string $date, int $branchId = 0, array $filters = []): array
    {
        try {
            $targetDate = !empty($date) ? date('Y-m-d', strtotime($date)) : date('Y-m-d');
            $holiday = self::isHoliday($targetDate, $branchId);

            // Fetch active employees eligible on this date
            $where = [
                "e.deleted_at IS NULL",
                "e.status = 'active'",
                "e.joining_date <= :tdate"
            ];
            $params = [
                ':tdate'  => $targetDate,
                ':exdate' => $targetDate
            ];

            if ($branchId > 0) {
                $where[] = "e.branch_id = :bid";
                $params[':bid'] = $branchId;
            }

            if (!empty($filters['department'])) {
                $where[] = "e.job_role = :role";
                $params[':role'] = trim($filters['department']);
            }

            if (!empty($filters['search'])) {
                $st = '%' . trim($filters['search']) . '%';
                $where[] = "(e.full_name LIKE :s1 OR e.employee_code LIKE :s2 OR e.job_role LIKE :s3 OR b.name LIKE :s4)";
                $params[':s1'] = $st;
                $params[':s2'] = $st;
                $params[':s3'] = $st;
                $params[':s4'] = $st;
            }

            $whereSql = implode(' AND ', $where);

            $sql = "
                SELECT 
                    e.id AS employee_id,
                    e.employee_code,
                    e.full_name AS employee_name,
                    e.job_role,
                    e.branch_id,
                    e.joining_date,
                    e.basic_salary,
                    b.name AS branch_name,
                    aex.id AS exception_id,
                    aex.exception_type,
                    aex.reason,
                    aex.notes,
                    aex.is_excused,
                    aex.deduction_type,
                    aex.deduction_value,
                    aex.deduction_multiplier,
                    aex.created_at AS exception_recorded_at,
                    u.username AS recorded_by_user
                FROM employees e
                JOIN branches b ON e.branch_id = b.id
                LEFT JOIN employee_attendance_exceptions aex 
                    ON e.id = aex.employee_id AND aex.attendance_date = :exdate
                LEFT JOIN users u ON aex.recorded_by = u.id
                WHERE {$whereSql}
                ORDER BY e.employee_code ASC
            ";

            $rows = Database::fetchAll($sql, $params);

            $totalEligible = count($rows);
            $presentCount  = 0;
            $absentCount   = 0;
            $halfDayCount  = 0;
            $leaveCount    = 0;

            $items = [];
            foreach ($rows as $r) {
                $hasException = !empty($r['exception_id']);
                $exType = $hasException ? $r['exception_type'] : null;

                if ($holiday) {
                    $effectiveStatus = 'holiday';
                } elseif (!$hasException) {
                    $effectiveStatus = 'present';
                    $presentCount++;
                } else {
                    $effectiveStatus = $exType;
                    if ($exType === self::TYPE_ABSENT || $exType === self::TYPE_UNAPPROVED_LEAVE) {
                        $absentCount++;
                    } elseif ($exType === self::TYPE_HALF_DAY) {
                        $halfDayCount++;
                    } elseif ($exType === self::TYPE_APPROVED_LEAVE) {
                        $leaveCount++;
                    }
                }

                // Status filter in PHP if specified
                if (!empty($filters['status']) && $filters['status'] !== 'all') {
                    if ($filters['status'] === 'present' && $effectiveStatus !== 'present') continue;
                    if ($filters['status'] === 'absent' && $effectiveStatus !== 'absent' && $effectiveStatus !== 'unapproved_leave') continue;
                    if ($filters['status'] === 'half_day' && $effectiveStatus !== 'half_day') continue;
                    if ($filters['status'] === 'leave' && $effectiveStatus !== 'approved_leave') continue;
                }

                $items[] = [
                    'employee_id'          => (int)$r['employee_id'],
                    'employee_code'        => $r['employee_code'],
                    'employee_name'        => $r['employee_name'],
                    'job_role'             => $r['job_role'] ?? 'Staff',
                    'branch_id'            => (int)$r['branch_id'],
                    'branch_name'          => $r['branch_name'],
                    'joining_date'         => $r['joining_date'],
                    'basic_salary'         => (float)$r['basic_salary'],
                    'status'               => $effectiveStatus,
                    'is_default_present'   => !$hasException && !$holiday,
                    'exception_id'         => $r['exception_id'] ? (int)$r['exception_id'] : null,
                    'exception_type'       => $r['exception_type'],
                    'reason'               => $r['reason'],
                    'notes'                => $r['notes'],
                    'deduction_type'       => $r['deduction_type'] ?? 'percentage',
                    'deduction_value'      => $r['deduction_value'] !== null ? (float)$r['deduction_value'] : null,
                    'deduction_multiplier' => $r['deduction_multiplier'] !== null ? (float)$r['deduction_multiplier'] : null,
                    'recorded_by'          => $r['recorded_by_user'],
                    'recorded_at'          => $r['exception_recorded_at']
                ];
            }

            $effectivePresent = $presentCount + ($halfDayCount * 0.5);
            $attendancePercentage = $totalEligible > 0 ? round(($effectivePresent / $totalEligible) * 100, 1) : 0.0;

            return [
                'success'               => true,
                'date'                  => $targetDate,
                'is_holiday'            => !empty($holiday),
                'holiday'               => $holiday,
                'total_eligible'        => $totalEligible,
                'present_count'         => $presentCount,
                'absent_count'          => $absentCount,
                'half_day_count'        => $halfDayCount,
                'leave_count'           => $leaveCount,
                'attendance_percentage' => $attendancePercentage,
                'employees'             => $items
            ];
        } catch (Throwable $e) {
            Logger::error("Attendance::getDailyAttendance failed: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Failed to load attendance: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Record an attendance exception (Absent, Half Day, Approved Leave)
     */
    public static function recordException(array $data, int $userId): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $employeeId = (int)($data['employee_id'] ?? 0);
            $date       = !empty($data['date']) ? date('Y-m-d', strtotime($data['date'])) : date('Y-m-d');
            $type       = trim($data['exception_type'] ?? self::TYPE_ABSENT);
            $reason     = trim($data['reason'] ?? '');
            $notes      = trim($data['notes'] ?? '');

            if ($employeeId <= 0) {
                return ['success' => false, 'message' => 'Valid employee selection is required.'];
            }

            $validTypes = [self::TYPE_ABSENT, self::TYPE_HALF_DAY, self::TYPE_APPROVED_LEAVE, self::TYPE_UNAPPROVED_LEAVE];
            if (!in_array($type, $validTypes, true)) {
                return ['success' => false, 'message' => 'Invalid attendance exception type.'];
            }

            // Verify employee
            $emp = Database::fetchOne("
                SELECT id, full_name, employee_code, branch_id, joining_date, status, basic_salary 
                FROM employees 
                WHERE id = :id AND deleted_at IS NULL
            ", [':id' => $employeeId]);

            if (!$emp) {
                return ['success' => false, 'message' => 'Employee record not found.'];
            }

            if ($emp['status'] !== 'active') {
                return ['success' => false, 'message' => "Cannot record attendance for inactive employee '{$emp['full_name']}'."];
            }

            if ($emp['joining_date'] > $date) {
                return ['success' => false, 'message' => "Attendance date is prior to employee's joining date ({$emp['joining_date']})."];
            }

            // Resolve deduction rule (percentage or amount)
            $rule = self::getDeductionRule($type);
            $dType = !empty($data['deduction_type']) && in_array($data['deduction_type'], ['percentage', 'amount'], true)
                ? $data['deduction_type'] 
                : $rule['type'];
            $dVal = isset($data['deduction_value']) && is_numeric($data['deduction_value'])
                ? (float)$data['deduction_value']
                : $rule['value'];
            $multiplier = ($dType === 'percentage') ? max(0.0, min(1.0, round($dVal / 100, 2))) : 1.00;

            if (!$db->inTransaction()) {
                $db->beginTransaction();
            }

            // Check if exception already exists
            $existing = Database::fetchOne("
                SELECT * FROM employee_attendance_exceptions 
                WHERE employee_id = :eid AND attendance_date = :adate
            ", [':eid' => $employeeId, ':adate' => $date]);

            $oldValues = $existing ? [
                'exception_type'       => $existing['exception_type'],
                'reason'               => $existing['reason'],
                'deduction_type'       => $existing['deduction_type'] ?? 'percentage',
                'deduction_value'      => $existing['deduction_value'] ?? 0.00,
                'deduction_multiplier' => $existing['deduction_multiplier']
            ] : null;

            if ($existing) {
                $stmt = $db->prepare("
                    UPDATE employee_attendance_exceptions SET
                        exception_type = :type,
                        reason = :reason,
                        notes = :notes,
                        deduction_type = :dtype,
                        deduction_value = :dval,
                        deduction_multiplier = :multiplier,
                        recorded_by = :user_id,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':type'       => $type,
                    ':reason'     => $reason,
                    ':notes'      => $notes,
                    ':dtype'      => $dType,
                    ':dval'       => $dVal,
                    ':multiplier' => $multiplier,
                    ':user_id'    => $userId,
                    ':id'         => (int)$existing['id']
                ]);
                $recordId = (int)$existing['id'];
                $actionName = 'ATTENDANCE_EXCEPTION_UPDATED';
            } else {
                $stmt = $db->prepare("
                    INSERT INTO employee_attendance_exceptions (
                        employee_id, branch_id, attendance_date, exception_type,
                        reason, notes, is_excused, deduction_type, deduction_value, deduction_multiplier, recorded_by, created_at
                    ) VALUES (
                        :eid, :bid, :adate, :type,
                        :reason, :notes, 0, :dtype, :dval, :multiplier, :user_id, NOW()
                    )
                ");
                $stmt->execute([
                    ':eid'        => $employeeId,
                    ':bid'        => (int)$emp['branch_id'],
                    ':adate'      => $date,
                    ':type'       => $type,
                    ':reason'     => $reason,
                    ':notes'      => $notes,
                    ':dtype'      => $dType,
                    ':dval'       => $dVal,
                    ':multiplier' => $multiplier,
                    ':user_id'    => $userId
                ]);
                $recordId = (int)$db->lastInsertId();
                $actionName = 'ATTENDANCE_EXCEPTION_RECORDED';
            }

            $newValues = [
                'employee_id'          => $employeeId,
                'employee_code'        => $emp['employee_code'],
                'attendance_date'      => $date,
                'exception_type'       => $type,
                'reason'               => $reason,
                'deduction_type'       => $dType,
                'deduction_value'      => $dVal,
                'deduction_multiplier' => $multiplier
            ];

            Audit::log($actionName, 'attendance', $recordId, $oldValues, $newValues);

            $db->commit();

            return [
                'success' => true,
                'message' => "Attendance for {$emp['full_name']} on {$date} recorded as " . ucwords(str_replace('_', ' ', $type)) . "."
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Attendance::recordException failed: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Failed to record attendance: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Bulk Record Attendance Exceptions for Multiple Employees
     */
    public static function recordBulkExceptions(array $data, int $userId): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $employeeIds = $data['employee_ids'] ?? [];
            if (!is_array($employeeIds) || empty($employeeIds)) {
                return ['success' => false, 'message' => 'No employees selected for bulk attendance recording.'];
            }

            $date   = !empty($data['date']) ? date('Y-m-d', strtotime($data['date'])) : date('Y-m-d');
            $type   = trim($data['exception_type'] ?? self::TYPE_ABSENT);
            $reason = trim($data['reason'] ?? '');
            $notes  = trim($data['notes'] ?? '');

            $validTypes = [self::TYPE_ABSENT, self::TYPE_HALF_DAY, self::TYPE_APPROVED_LEAVE, self::TYPE_UNAPPROVED_LEAVE];
            if (!in_array($type, $validTypes, true)) {
                return ['success' => false, 'message' => 'Invalid attendance exception type.'];
            }

            $rule = self::getDeductionRule($type);
            $dType = !empty($data['deduction_type']) && in_array($data['deduction_type'], ['percentage', 'amount'], true)
                ? $data['deduction_type'] 
                : $rule['type'];
            $dVal = isset($data['deduction_value']) && is_numeric($data['deduction_value'])
                ? (float)$data['deduction_value']
                : $rule['value'];
            $multiplier = ($dType === 'percentage') ? max(0.0, min(1.0, round($dVal / 100, 2))) : 1.00;

            if (!$db->inTransaction()) {
                $db->beginTransaction();
            }

            $recordedCount = 0;
            foreach ($employeeIds as $eid) {
                $empId = (int)$eid;
                if ($empId <= 0) continue;

                $emp = Database::fetchOne("
                    SELECT id, full_name, employee_code, branch_id, joining_date, status 
                    FROM employees 
                    WHERE id = :id AND deleted_at IS NULL AND status = 'active'
                ", [':id' => $empId]);

                if (!$emp || $emp['joining_date'] > $date) continue;

                $existing = Database::fetchOne("
                    SELECT id FROM employee_attendance_exceptions 
                    WHERE employee_id = :eid AND attendance_date = :adate
                ", [':eid' => $empId, ':adate' => $date]);

                if ($existing) {
                    $stmt = $db->prepare("
                        UPDATE employee_attendance_exceptions SET
                            exception_type = :type,
                            reason = :reason,
                            notes = :notes,
                            deduction_type = :dtype,
                            deduction_value = :dval,
                            deduction_multiplier = :multiplier,
                            recorded_by = :user_id,
                            updated_at = NOW()
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':type'       => $type,
                        ':reason'     => $reason,
                        ':notes'      => $notes,
                        ':dtype'      => $dType,
                        ':dval'       => $dVal,
                        ':multiplier' => $multiplier,
                        ':user_id'    => $userId,
                        ':id'         => (int)$existing['id']
                    ]);
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO employee_attendance_exceptions (
                            employee_id, branch_id, attendance_date, exception_type,
                            reason, notes, is_excused, deduction_type, deduction_value, deduction_multiplier, recorded_by, created_at
                        ) VALUES (
                            :eid, :bid, :adate, :type,
                            :reason, :notes, 0, :dtype, :dval, :multiplier, :user_id, NOW()
                        )
                    ");
                    $stmt->execute([
                        ':eid'        => $empId,
                        ':bid'        => (int)$emp['branch_id'],
                        ':adate'      => $date,
                        ':type'       => $type,
                        ':reason'     => $reason,
                        ':notes'      => $notes,
                        ':dtype'      => $dType,
                        ':dval'       => $dVal,
                        ':multiplier' => $multiplier,
                        ':user_id'    => $userId
                    ]);
                }
                $recordedCount++;
            }

            Audit::log('ATTENDANCE_BULK_EXCEPTIONS_RECORDED', 'attendance', null, null, [
                'date'           => $date,
                'exception_type' => $type,
                'employee_count' => $recordedCount
            ]);

            $db->commit();

            return [
                'success' => true,
                'message' => "Successfully recorded {$recordedCount} employee(s) as " . ucwords(str_replace('_', ' ', $type)) . " for {$date}."
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Attendance::recordBulkExceptions failed: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Failed to process bulk attendance: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Clear / Revert attendance exception back to default Present
     */
    public static function clearException(int $employeeId, string $date, int $userId): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $date = date('Y-m-d', strtotime($date));

            $existing = Database::fetchOne("
                SELECT * FROM employee_attendance_exceptions 
                WHERE employee_id = :eid AND attendance_date = :adate
            ", [':eid' => $employeeId, ':adate' => $date]);

            if (!$existing) {
                return ['success' => true, 'message' => 'Employee is already marked as Present (default).'];
            }

            if (!$db->inTransaction()) {
                $db->beginTransaction();
            }

            Database::execute("
                DELETE FROM employee_attendance_exceptions 
                WHERE id = :id
            ", [':id' => (int)$existing['id']]);

            Audit::log('ATTENDANCE_EXCEPTION_CLEARED', 'attendance', (int)$existing['id'], [
                'exception_type' => $existing['exception_type'],
                'date'           => $date
            ], [
                'status'         => 'present'
            ]);

            $db->commit();

            return [
                'success' => true,
                'message' => "Attendance exception cleared. Employee restored to Present (default)."
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Attendance::clearException failed: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Failed to clear exception: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Calculate period attendance summary for payroll integration
     * Formula:
     * - Total Calendar Days in period = e.g. 30, 31, 28/29
     * - Daily Rate = Basic Salary / Total Calendar Days
     * - Deducted Days = (Absent Days * absent_rate) + (Leave Days * leave_rate) + (Half Days * half_rate)
     * - Attendance Deduction = round(Daily Rate * Deducted Days, 2)
     * - Earned Basic = max(0, Basic Salary - Attendance Deduction)
     */
    public static function getPeriodAttendanceSummary(int $branchId, string $startDate, string $endDate): array
    {
        try {
            $start = date('Y-m-d', strtotime($startDate));
            $end   = date('Y-m-d', strtotime($endDate));

            $dtStart = new DateTime($start);
            $dtEnd   = new DateTime($end);
            $diff    = $dtStart->diff($dtEnd);
            $totalCalendarDays = $diff->days + 1; // Inclusive

            // Fetch active employees
            $empWhere = ["e.deleted_at IS NULL AND e.status = 'active'"];
            $empParams = [];
            if ($branchId > 0) {
                $empWhere[] = "e.branch_id = :bid";
                $empParams[':bid'] = $branchId;
            }
            $empWhereSql = implode(' AND ', $empWhere);

            $employees = Database::fetchAll("
                SELECT id, employee_code, full_name, branch_id, basic_salary, joining_date 
                FROM employees e
                WHERE {$empWhereSql}
                ORDER BY e.employee_code ASC
            ", $empParams);

            // Fetch all holidays in period
            $holidays = Database::fetchAll("
                SELECT holiday_date, branch_id FROM shop_holidays 
                WHERE holiday_date BETWEEN :sdate AND :edate
            ", [':sdate' => $start, ':edate' => $end]);

            $holidayDates = [];
            foreach ($holidays as $h) {
                $hbid = $h['branch_id'] ? (int)$h['branch_id'] : 0;
                $holidayDates[$h['holiday_date']][$hbid] = true;
            }

            // Fetch all exceptions in period
            $exWhere = ["aex.attendance_date BETWEEN :sdate AND :edate"];
            $exParams = [':sdate' => $start, ':edate' => $end];
            if ($branchId > 0) {
                $exWhere[] = "aex.branch_id = :bid";
                $exParams[':bid'] = $branchId;
            }
            $exWhereSql = implode(' AND ', $exWhere);

            $exceptions = Database::fetchAll("
                SELECT aex.* 
                FROM employee_attendance_exceptions aex 
                WHERE {$exWhereSql}
            ", $exParams);

            $exceptionsByEmp = [];
            foreach ($exceptions as $ex) {
                $exceptionsByEmp[(int)$ex['employee_id']][] = $ex;
            }

            $leaveRate = (float)Settings::get('attendance_leave_deduction_rate', '100') / 100;
            $halfRate  = (float)Settings::get('attendance_half_day_deduction_rate', '50') / 100;
            $absentRate= (float)Settings::get('attendance_absent_deduction_rate', '100') / 100;

            $summary = [];
            foreach ($employees as $emp) {
                $eid = (int)$emp['id'];
                $ebid = (int)$emp['branch_id'];
                $basic = round((float)$emp['basic_salary'], 2);

                // Compute eligible days for this employee in period (respecting joining date)
                $empJoin = $emp['joining_date'];
                $effectiveStart = ($empJoin > $start) ? new DateTime($empJoin) : new DateTime($start);
                
                $empCalendarDays = 0;
                $holidayDays = 0;
                if ($effectiveStart <= $dtEnd) {
                    $cur = clone $effectiveStart;
                    while ($cur <= $dtEnd) {
                        $cDate = $cur->format('Y-m-d');
                        $empCalendarDays++;
                        if (isset($holidayDates[$cDate][0]) || isset($holidayDates[$cDate][$ebid])) {
                            $holidayDays++;
                        }
                        $cur->modify('+1 day');
                    }
                }

                $empExceptions = $exceptionsByEmp[$eid] ?? [];
                $absentCount = 0.0;
                $halfCount   = 0.0;
                $leaveCount  = 0.0;
                $totalAttendanceDeduction = 0.0;
                $totalDeductedDays = 0.0;

                // Prorated daily rate based on total days in period
                $dailyRate = $totalCalendarDays > 0 ? round($basic / $totalCalendarDays, 4) : 0.0;

                foreach ($empExceptions as $ex) {
                    $type = $ex['exception_type'];
                    $rule = self::getDeductionRule($type);

                    $dType = !empty($ex['deduction_type']) ? $ex['deduction_type'] : $rule['type'];
                    $dVal  = (isset($ex['deduction_value']) && (float)$ex['deduction_value'] > 0) ? (float)$ex['deduction_value'] : $rule['value'];

                    if ($type === self::TYPE_ABSENT || $type === self::TYPE_UNAPPROVED_LEAVE) {
                        $absentCount += 1.0;
                    } elseif ($type === self::TYPE_HALF_DAY) {
                        $halfCount += 1.0;
                    } elseif ($type === self::TYPE_APPROVED_LEAVE) {
                        $leaveCount += 1.0;
                    }

                    if ($dType === 'amount') {
                        $dayDeduct = round($dVal, 2);
                        $totalAttendanceDeduction += $dayDeduct;
                        $equivDays = ($dailyRate > 0) ? round($dayDeduct / $dailyRate, 2) : 1.0;
                        $totalDeductedDays += $equivDays;
                    } else {
                        $dayDeduct = round($dailyRate * ($dVal / 100), 2);
                        $totalAttendanceDeduction += $dayDeduct;
                        $totalDeductedDays += round($dVal / 100, 2);
                    }
                }

                $presentDays = max(0.0, (float)$empCalendarDays - $absentCount - ($halfCount * 0.5) - $leaveCount);

                // Handle mid-month joining deduction if employee joined after period start
                $unjoinedDays = max(0, $totalCalendarDays - $empCalendarDays);
                $unjoinedDeduction = round($dailyRate * $unjoinedDays, 2);

                // Attendance deduction
                $attendanceDeduction = round($totalAttendanceDeduction, 2);
                $totalBasicDeduction = round($attendanceDeduction + $unjoinedDeduction, 2);
                $earnedBasic = max(0.00, round($basic - $totalBasicDeduction, 2));

                $summary[$eid] = [
                    'employee_id'          => $eid,
                    'employee_code'        => $emp['employee_code'],
                    'employee_name'        => $emp['full_name'],
                    'basic_salary'         => $basic,
                    'calendar_days'        => $totalCalendarDays,
                    'eligible_days'        => $empCalendarDays,
                    'holiday_days'         => $holidayDays,
                    'present_days'         => $presentDays,
                    'absent_days'          => $absentCount,
                    'half_days'            => $halfCount,
                    'leave_days'           => $leaveCount,
                    'total_deducted_days'  => $totalDeductedDays,
                    'daily_rate'           => round($dailyRate, 2),
                    'attendance_deduction' => $attendanceDeduction,
                    'unjoined_deduction'   => $unjoinedDeduction,
                    'earned_basic'         => $earnedBasic
                ];
            }

            return [
                'success'       => true,
                'calendar_days' => $totalCalendarDays,
                'start_date'    => $start,
                'end_date'      => $end,
                'summary'       => $summary
            ];
        } catch (Throwable $e) {
            Logger::error("Attendance::getPeriodAttendanceSummary failed: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Failed to calculate period attendance summary: ' . $e->getMessage(),
                'summary' => []
            ];
        }
    }

    /**
     * Get attendance history for a single employee
     */
    public static function getEmployeeHistory(int $employeeId, ?int $year = null, ?int $month = null): array
    {
        try {
            $year  = $year ?: (int)date('Y');
            $month = $month ?: (int)date('m');

            $startDate = sprintf('%04d-%02d-01', $year, $month);
            $daysInMonth = (int)date('t', strtotime($startDate));
            $endDate   = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);

            $emp = Database::fetchOne("
                SELECT id, employee_code, full_name, branch_id, basic_salary, joining_date, status 
                FROM employees 
                WHERE id = :id AND deleted_at IS NULL
            ", [':id' => $employeeId]);

            if (!$emp) {
                return ['success' => false, 'message' => 'Employee not found.'];
            }

            $branchId = (int)$emp['branch_id'];

            // Fetch exceptions
            $exceptions = Database::fetchAll("
                SELECT aex.*, u.username AS recorded_by_user
                FROM employee_attendance_exceptions aex
                LEFT JOIN users u ON aex.recorded_by = u.id
                WHERE aex.employee_id = :eid 
                  AND aex.attendance_date BETWEEN :sdate AND :edate
                ORDER BY aex.attendance_date DESC
            ", [
                ':eid'   => $employeeId,
                ':sdate' => $startDate,
                ':edate' => $endDate
            ]);

            // Fetch holidays
            $holidays = Database::fetchAll("
                SELECT * FROM shop_holidays 
                WHERE holiday_date BETWEEN :sdate AND :edate 
                  AND (branch_id = :bid OR branch_id = 0)
                GROUP BY holiday_date, branch_id
                ORDER BY holiday_date ASC
            ", [
                ':sdate' => $startDate,
                ':edate' => $endDate,
                ':bid'   => $branchId
            ]);

            $holidayMap = [];
            foreach ($holidays as $h) {
                $holidayMap[$h['holiday_date']] = $h;
            }

            $absentCount = 0;
            $halfCount   = 0;
            $leaveCount  = 0;
            $exMap = [];
            foreach ($exceptions as $ex) {
                $exMap[$ex['attendance_date']] = $ex;
                if ($ex['exception_type'] === self::TYPE_ABSENT || $ex['exception_type'] === self::TYPE_UNAPPROVED_LEAVE) {
                    $absentCount++;
                } elseif ($ex['exception_type'] === self::TYPE_HALF_DAY) {
                    $halfCount++;
                } elseif ($ex['exception_type'] === self::TYPE_APPROVED_LEAVE) {
                    $leaveCount++;
                }
            }

            // Build full daily timeline
            $timeline = [];
            $presentDays = 0;
            $today = date('Y-m-d');
            $joinDate = $emp['joining_date'];

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $curDate = sprintf('%04d-%02d-%02d', $year, $month, $d);
                if ($curDate > $today) {
                    // Future date
                    $status = 'upcoming';
                    $statusLabel = 'Upcoming';
                } elseif ($curDate < $joinDate) {
                    $status = 'not_employed';
                    $statusLabel = 'Not Employed';
                } elseif (isset($holidayMap[$curDate])) {
                    $status = 'holiday';
                    $statusLabel = $holidayMap[$curDate]['title'];
                } elseif (isset($exMap[$curDate])) {
                    $status = $exMap[$curDate]['exception_type'];
                    $statusLabel = ucwords(str_replace('_', ' ', $status));
                } else {
                    $status = 'present';
                    $statusLabel = 'Present';
                    $presentDays++;
                }

                $timeline[] = [
                    'date'         => $curDate,
                    'day_number'   => $d,
                    'day_name'     => date('D', strtotime($curDate)),
                    'status'       => $status,
                    'status_label' => $statusLabel,
                    'exception'    => $exMap[$curDate] ?? null,
                    'holiday'      => $holidayMap[$curDate] ?? null
                ];
            }

            return [
                'success'        => true,
                'employee'       => $emp,
                'year'           => $year,
                'month'          => $month,
                'days_in_month'  => $daysInMonth,
                'present_days'   => $presentDays,
                'absent_days'    => $absentCount,
                'half_days'      => $halfCount,
                'leave_days'     => $leaveCount,
                'holiday_days'   => count($holidays),
                'timeline'       => $timeline,
                'exceptions'     => $exceptions,
                'holidays'       => $holidays
            ];
        } catch (Throwable $e) {
            Logger::error("Attendance::getEmployeeHistory failed: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Failed to load employee attendance history: ' . $e->getMessage()
            ];
        }
    }

    /**
     * List all shop holidays with optional year/month/branch filter
     * Automatically fetches Sri Lankan holidays if requested year is empty!
     */
    public static function getHolidays(int $year, ?int $month = null, int $branchId = 0): array
    {
        try {
            $where = ["YEAR(holiday_date) = :year"];
            $params = [':year' => $year];

            if ($month !== null && $month >= 1 && $month <= 12) {
                $where[] = "MONTH(holiday_date) = :month";
                $params[':month'] = $month;
            }

            if ($branchId > 0) {
                $where[] = "(h.branch_id = :bid OR h.branch_id = 0)";
                $params[':bid'] = $branchId;
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT h.*, b.name AS branch_name, u.username AS created_by_name
                FROM shop_holidays h
                LEFT JOIN branches b ON h.branch_id = b.id
                LEFT JOIN users u ON h.created_by = u.id
                WHERE {$whereSql}
                GROUP BY h.holiday_date, h.branch_id
                ORDER BY h.holiday_date ASC
            ", $params);

            // If no holidays exist for this year, automatically auto-fetch Sri Lankan holidays!
            if (empty($rows) && $month === null && $year >= 2020 && $year <= 2035) {
                self::syncSriLankanHolidays($year);
                $rows = Database::fetchAll("
                    SELECT h.*, b.name AS branch_name, u.username AS created_by_name
                    FROM shop_holidays h
                    LEFT JOIN branches b ON h.branch_id = b.id
                    LEFT JOIN users u ON h.created_by = u.id
                    WHERE {$whereSql}
                    GROUP BY h.holiday_date, h.branch_id
                    ORDER BY h.holiday_date ASC
                ", $params);
            }

            return $rows;
        } catch (Throwable $e) {
            Logger::error("Attendance::getHolidays failed: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Authoritative Sri Lankan Public Holidays & Full Moon Poya Days Dataset
     */
    public static function getSriLankanHolidaysDataset(int $year): array
    {
        $data = [
            2024 => [
                ['2024-01-15', 'Tamil Thai Pongal Day', 'public_holiday'],
                ['2024-01-25', 'Duruthu Full Moon Poya Day', 'poya'],
                ['2024-02-04', 'National Independence Day', 'public_holiday'],
                ['2024-02-23', 'Navam Full Moon Poya Day', 'poya'],
                ['2024-03-08', 'Maha Shivaratri Day', 'public_holiday'],
                ['2024-03-24', 'Medin Full Moon Poya Day', 'poya'],
                ['2024-03-29', 'Good Friday', 'public_holiday'],
                ['2024-04-11', 'Id-Ul-Fitr (Ramazan Festival Day)', 'public_holiday'],
                ['2024-04-13', 'Day prior to Sinhala & Tamil New Year Day', 'public_holiday'],
                ['2024-04-14', 'Sinhala & Tamil New Year Day', 'public_holiday'],
                ['2024-04-23', 'Bak Full Moon Poya Day', 'poya'],
                ['2024-05-01', 'May Day (International Workers\' Day)', 'public_holiday'],
                ['2024-05-23', 'Vesak Full Moon Poya Day', 'poya'],
                ['2024-05-24', 'Day following Vesak Full Moon Poya Day', 'public_holiday'],
                ['2024-06-17', 'Id-Ul-Alha (Hadji Festival Day)', 'public_holiday'],
                ['2024-06-21', 'Poson Full Moon Poya Day', 'poya'],
                ['2024-07-20', 'Esala Full Moon Poya Day', 'poya'],
                ['2024-08-19', 'Nikini Full Moon Poya Day', 'poya'],
                ['2024-09-16', 'Milad-Un-Nabi (Holy Prophet\'s Birthday)', 'public_holiday'],
                ['2024-09-17', 'Binara Full Moon Poya Day', 'poya'],
                ['2024-10-17', 'Vap Full Moon Poya Day', 'poya'],
                ['2024-10-31', 'Deepavali Festival Day', 'public_holiday'],
                ['2024-11-15', 'Il Full Moon Poya Day', 'poya'],
                ['2024-12-14', 'Unduvap Full Moon Poya Day', 'poya'],
                ['2024-12-25', 'Christmas Day', 'public_holiday']
            ],
            2025 => [
                ['2025-01-01', 'New Year\'s Day', 'public_holiday'],
                ['2025-01-13', 'Duruthu Full Moon Poya Day', 'poya'],
                ['2025-01-14', 'Tamil Thai Pongal Day', 'public_holiday'],
                ['2025-02-04', 'National Independence Day', 'public_holiday'],
                ['2025-02-12', 'Navam Full Moon Poya Day', 'poya'],
                ['2025-02-26', 'Maha Shivaratri Day', 'public_holiday'],
                ['2025-03-13', 'Medin Full Moon Poya Day', 'poya'],
                ['2025-03-31', 'Id-Ul-Fitr (Ramazan Festival Day)', 'public_holiday'],
                ['2025-04-12', 'Bak Full Moon Poya Day', 'poya'],
                ['2025-04-13', 'Day prior to Sinhala & Tamil New Year Day', 'public_holiday'],
                ['2025-04-14', 'Sinhala & Tamil New Year Day', 'public_holiday'],
                ['2025-04-18', 'Good Friday', 'public_holiday'],
                ['2025-05-01', 'May Day (International Workers\' Day)', 'public_holiday'],
                ['2025-05-12', 'Vesak Full Moon Poya Day', 'poya'],
                ['2025-05-13', 'Day following Vesak Full Moon Poya Day', 'public_holiday'],
                ['2025-06-07', 'Id-Ul-Alha (Hadji Festival Day)', 'public_holiday'],
                ['2025-06-10', 'Poson Full Moon Poya Day', 'poya'],
                ['2025-07-10', 'Esala Full Moon Poya Day', 'poya'],
                ['2025-08-08', 'Nikini Full Moon Poya Day', 'poya'],
                ['2025-09-05', 'Milad-Un-Nabi (Holy Prophet\'s Birthday)', 'public_holiday'],
                ['2025-09-07', 'Binara Full Moon Poya Day', 'poya'],
                ['2025-10-06', 'Vap Full Moon Poya Day', 'poya'],
                ['2025-10-20', 'Deepavali Festival Day', 'public_holiday'],
                ['2025-11-05', 'Il Full Moon Poya Day', 'poya'],
                ['2025-12-04', 'Unduvap Full Moon Poya Day', 'poya'],
                ['2025-12-25', 'Christmas Day', 'public_holiday']
            ],
            2026 => [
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
                ['2026-12-25', 'Christmas Day', 'public_holiday']
            ],
            2027 => [
                ['2027-01-01', 'New Year\'s Day', 'public_holiday'],
                ['2027-01-15', 'Tamil Thai Pongal Day', 'public_holiday'],
                ['2027-01-22', 'Duruthu Full Moon Poya Day', 'poya'],
                ['2027-02-04', 'National Independence Day', 'public_holiday'],
                ['2027-02-20', 'Navam Full Moon Poya Day', 'poya'],
                ['2027-03-06', 'Maha Shivaratri Day', 'public_holiday'],
                ['2027-03-10', 'Id-Ul-Fitr (Ramazan Festival Day)', 'public_holiday'],
                ['2027-03-22', 'Medin Full Moon Poya Day', 'poya'],
                ['2027-03-26', 'Good Friday', 'public_holiday'],
                ['2027-04-13', 'Day prior to Sinhala & Tamil New Year Day', 'public_holiday'],
                ['2027-04-14', 'Sinhala & Tamil New Year Day', 'public_holiday'],
                ['2027-04-20', 'Bak Full Moon Poya Day', 'poya'],
                ['2027-05-01', 'May Day (International Workers\' Day)', 'public_holiday'],
                ['2027-05-17', 'Id-Ul-Alha (Hadji Festival Day)', 'public_holiday'],
                ['2027-05-20', 'Vesak Full Moon Poya Day', 'poya'],
                ['2027-05-21', 'Day following Vesak Full Moon Poya Day', 'public_holiday'],
                ['2027-06-19', 'Poson Full Moon Poya Day', 'poya'],
                ['2027-07-18', 'Esala Full Moon Poya Day', 'poya'],
                ['2027-08-15', 'Milad-Un-Nabi (Holy Prophet\'s Birthday)', 'public_holiday'],
                ['2027-08-17', 'Nikini Full Moon Poya Day', 'poya'],
                ['2027-09-15', 'Binara Full Moon Poya Day', 'poya'],
                ['2027-10-15', 'Vap Full Moon Poya Day', 'poya'],
                ['2027-10-29', 'Deepavali Festival Day', 'public_holiday'],
                ['2027-11-13', 'Il Full Moon Poya Day', 'poya'],
                ['2027-12-13', 'Unduvap Full Moon Poya Day', 'poya'],
                ['2027-12-25', 'Christmas Day', 'public_holiday']
            ],
            2028 => [
                ['2028-01-01', 'New Year\'s Day', 'public_holiday'],
                ['2028-01-11', 'Duruthu Full Moon Poya Day', 'poya'],
                ['2028-01-15', 'Tamil Thai Pongal Day', 'public_holiday'],
                ['2028-02-04', 'National Independence Day', 'public_holiday'],
                ['2028-02-10', 'Navam Full Moon Poya Day', 'poya'],
                ['2028-02-24', 'Maha Shivaratri Day', 'public_holiday'],
                ['2028-02-27', 'Id-Ul-Fitr (Ramazan Festival Day)', 'public_holiday'],
                ['2028-03-10', 'Medin Full Moon Poya Day', 'poya'],
                ['2028-04-09', 'Bak Full Moon Poya Day', 'poya'],
                ['2028-04-13', 'Day prior to Sinhala & Tamil New Year Day', 'public_holiday'],
                ['2028-04-14', 'Sinhala & Tamil New Year Day', 'public_holiday'],
                ['2028-04-14', 'Good Friday', 'public_holiday'],
                ['2028-05-01', 'May Day (International Workers\' Day)', 'public_holiday'],
                ['2028-05-05', 'Id-Ul-Alha (Hadji Festival Day)', 'public_holiday'],
                ['2028-05-08', 'Vesak Full Moon Poya Day', 'poya'],
                ['2028-05-09', 'Day following Vesak Full Moon Poya Day', 'public_holiday'],
                ['2028-06-07', 'Poson Full Moon Poya Day', 'poya'],
                ['2028-07-06', 'Esala Full Moon Poya Day', 'poya'],
                ['2028-08-03', 'Milad-Un-Nabi (Holy Prophet\'s Birthday)', 'public_holiday'],
                ['2028-08-05', 'Nikini Full Moon Poya Day', 'poya'],
                ['2028-09-03', 'Binara Full Moon Poya Day', 'poya'],
                ['2028-10-03', 'Vap Full Moon Poya Day', 'poya'],
                ['2028-10-17', 'Deepavali Festival Day', 'public_holiday'],
                ['2028-11-01', 'Il Full Moon Poya Day', 'poya'],
                ['2028-12-01', 'Unduvap Full Moon Poya Day', 'poya'],
                ['2028-12-25', 'Christmas Day', 'public_holiday']
            ]
        ];

        if (isset($data[$year])) {
            return $data[$year];
        }

        // Generic fallback generator for other years
        return [
            ["{$year}-01-01", 'New Year\'s Day', 'public_holiday'],
            ["{$year}-01-15", 'Tamil Thai Pongal Day', 'public_holiday'],
            ["{$year}-02-04", 'National Independence Day', 'public_holiday'],
            ["{$year}-04-13", 'Day prior to Sinhala & Tamil New Year Day', 'public_holiday'],
            ["{$year}-04-14", 'Sinhala & Tamil New Year Day', 'public_holiday'],
            ["{$year}-05-01", 'May Day (International Workers\' Day)', 'public_holiday'],
            ["{$year}-12-25", 'Christmas Day', 'public_holiday']
        ];
    }

    /**
     * Synchronize Sri Lankan Public Holidays & Poya Days automatically
     * Uses comprehensive gazetted astronomical & public holiday data with online enrichment
     */
    public static function syncSriLankanHolidays(int $year, int $userId = 1): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $dataset = self::getSriLankanHolidaysDataset($year);

            // Attempt online API enrichment if available (2s timeout)
            if (function_exists('curl_init')) {
                try {
                    $ch = curl_init("https://date.nager.at/api/v3/PublicHolidays/{$year}/LK");
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
                    curl_setopt($ch, CURLOPT_USERAGENT, "CurtissPOS/Attendance/1.0");
                    $raw = curl_exec($ch);
                    curl_close($ch);
                    if ($raw) {
                        $apiData = json_decode($raw, true);
                        if (is_array($apiData)) {
                            foreach ($apiData as $item) {
                                $date = $item['date'] ?? '';
                                $name = $item['localName'] ?? $item['name'] ?? '';
                                if ($date && $name) {
                                    $isPoya = (stripos($name, 'Poya') !== false || stripos($name, 'Full Moon') !== false);
                                    $type = $isPoya ? 'poya' : 'public_holiday';
                                    $dataset[] = [$date, $name, $type];
                                }
                            }
                        }
                    }
                } catch (Throwable $ignored) {}
            }

            if (empty($dataset)) {
                return ['success' => false, 'message' => "No Sri Lankan holidays dataset available for year {$year}."];
            }

            if (!$db->inTransaction()) {
                $db->beginTransaction();
            }

            $stmt = $db->prepare("
                INSERT INTO shop_holidays (holiday_date, title, holiday_type, branch_id, created_by, created_at)
                VALUES (:hdate, :title, :htype, 0, :user_id, NOW())
                ON DUPLICATE KEY UPDATE 
                    title = VALUES(title),
                    holiday_type = VALUES(holiday_type)
            ");

            $syncedCount = 0;
            $seenDates = [];
            foreach ($dataset as $h) {
                $hdate = $h[0];
                $title = $h[1];
                $htype = $h[2] ?? 'public_holiday';

                if (isset($seenDates[$hdate])) continue;
                $seenDates[$hdate] = true;

                $stmt->execute([
                    ':hdate'   => $hdate,
                    ':title'   => $title,
                    ':htype'   => $htype,
                    ':user_id' => $userId
                ]);
                $syncedCount++;
            }

            Audit::log('SRI_LANKAN_HOLIDAYS_SYNCED', 'attendance', null, null, [
                'year'  => $year,
                'count' => $syncedCount
            ]);

            $db->commit();

            return [
                'success' => true,
                'count'   => $syncedCount,
                'message' => "Successfully synchronized {$syncedCount} Sri Lankan holidays for {$year}."
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Attendance::syncSriLankanHolidays failed: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Failed to synchronize holidays: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Add or update a shop holiday
     */
    public static function saveHoliday(array $data, int $userId): array
    {
        $db = Database::getInstance()->getConnection();
        try {
            $id       = (int)($data['id'] ?? 0);
            $hdate    = !empty($data['holiday_date']) ? date('Y-m-d', strtotime($data['holiday_date'])) : '';
            $title    = trim($data['title'] ?? '');
            $type     = trim($data['holiday_type'] ?? 'public_holiday');
            $branchId = !empty($data['branch_id']) ? (int)$data['branch_id'] : 0;
            $notes    = trim($data['notes'] ?? '');

            if (empty($hdate) || empty($title)) {
                return ['success' => false, 'message' => 'Holiday date and title are required.'];
            }

            if (!$db->inTransaction()) {
                $db->beginTransaction();
            }

            if ($id > 0) {
                $stmt = $db->prepare("
                    UPDATE shop_holidays SET
                        holiday_date = :hdate,
                        title = :title,
                        holiday_type = :htype,
                        branch_id = :bid,
                        notes = :notes
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':hdate' => $hdate,
                    ':title' => $title,
                    ':htype' => $type,
                    ':bid'   => $branchId,
                    ':notes' => $notes,
                    ':id'    => $id
                ]);
                Audit::log('SHOP_HOLIDAY_UPDATED', 'attendance', $id, null, ['date' => $hdate, 'title' => $title]);
            } else {
                $existing = Database::fetchOne("SELECT id FROM shop_holidays WHERE holiday_date = :hdate AND branch_id = :bid", [
                    ':hdate' => $hdate,
                    ':bid'   => $branchId
                ]);
                if ($existing) {
                    $id = (int)$existing['id'];
                    $stmt = $db->prepare("
                        UPDATE shop_holidays SET
                            title = :title,
                            holiday_type = :htype,
                            notes = :notes
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        ':title' => $title,
                        ':htype' => $type,
                        ':notes' => $notes,
                        ':id'    => $id
                    ]);
                    Audit::log('SHOP_HOLIDAY_UPDATED', 'attendance', $id, null, ['date' => $hdate, 'title' => $title]);
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO shop_holidays (holiday_date, title, holiday_type, branch_id, notes, created_by, created_at)
                        VALUES (:hdate, :title, :htype, :bid, :notes, :user_id, NOW())
                    ");
                    $stmt->execute([
                        ':hdate'   => $hdate,
                        ':title'   => $title,
                        ':htype'   => $type,
                        ':bid'     => $branchId,
                        ':notes'   => $notes,
                        ':user_id' => $userId
                    ]);
                    $id = (int)$db->lastInsertId();
                    Audit::log('SHOP_HOLIDAY_CREATED', 'attendance', $id, null, ['date' => $hdate, 'title' => $title]);
                }
            }

            $db->commit();
            return ['success' => true, 'id' => $id, 'message' => "Holiday '{$title}' saved successfully."];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Attendance::saveHoliday failed: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Failed to save holiday: ' . $e->getMessage()];
        }
    }

    /**
     * Delete a shop holiday
     */
    public static function deleteHoliday(int $id, int $userId): array
    {
        try {
            $existing = Database::fetchOne("SELECT * FROM shop_holidays WHERE id = :id", [':id' => $id]);
            if (!$existing) {
                return ['success' => false, 'message' => 'Holiday record not found.'];
            }

            Database::execute("DELETE FROM shop_holidays WHERE id = :id", [':id' => $id]);
            Audit::log('SHOP_HOLIDAY_DELETED', 'attendance', $id, ['title' => $existing['title'], 'date' => $existing['holiday_date']], null);

            return ['success' => true, 'message' => "Holiday '{$existing['title']}' deleted successfully."];
        } catch (Throwable $e) {
            Logger::error("Attendance::deleteHoliday failed: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Failed to delete holiday: ' . $e->getMessage()];
        }
    }
}
