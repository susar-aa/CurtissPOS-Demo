<?php
/**
 * Curtiss POS - Monthly Sales Target Service
 * Manages monthly sales target configuration, branch isolation, and real-time dashboard progress calculation.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/MaskingHelper.php';

class SalesTarget
{
    /**
     * Get target configuration and achieved performance for all 12 months of a given year
     */
    public static function getTargetsForYear(int $branchId, int $year): array
    {
        $months = [];
        $monthNames = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
        ];

        // Fetch configured targets from database (Fail-safe against missing table)
        $targets = [];
        try {
            $targets = Database::fetchAll("
                SELECT mst.id, mst.branch_id, mst.year, mst.month, mst.target_amount, mst.notes,
                       mst.updated_at, COALESCE(u.full_name, u.username) AS updated_by_name
                FROM monthly_sales_targets mst
                LEFT JOIN users u ON mst.updated_by = u.id
                WHERE mst.branch_id = :b AND mst.year = :y
                ORDER BY mst.month ASC
            ", [':b' => $branchId, ':y' => $year]);
        } catch (Throwable $e) {
            $targets = [];
        }

        $targetsByMonth = [];
        foreach ($targets as $t) {
            $targetsByMonth[(int)$t['month']] = $t;
        }

        // Fetch sales achievements for the months of this year
        // Net sales = completed sales total - completed returns total
        $startDate = sprintf('%04d-01-01 00:00:00', $year);
        $endDate   = sprintf('%04d-12-31 23:59:59', $year);

        $salesByMonth = [];
        $salesRows = Database::fetchAll("
            SELECT MONTH(s.created_at) AS m, COALESCE(SUM(s.total_amount), 0.00) AS total_sales
            FROM sales s
            WHERE s.branch_id = :b AND s.status = 'completed'
              AND s.created_at >= :start_dt AND s.created_at <= :end_dt
            GROUP BY MONTH(s.created_at)
        ", [':b' => $branchId, ':start_dt' => $startDate, ':end_dt' => $endDate]);

        foreach ($salesRows as $sr) {
            $salesByMonth[(int)$sr['m']] = (float)$sr['total_sales'];
        }

        $returnsByMonth = [];
        $returnRows = Database::fetchAll("
            SELECT MONTH(sr.created_at) AS m, COALESCE(SUM(sr.total_return_amount), 0.00) AS total_returns
            FROM sales_returns sr
            WHERE sr.branch_id = :b AND sr.status = 'completed'
              AND sr.created_at >= :start_dt AND sr.created_at <= :end_dt
            GROUP BY MONTH(sr.created_at)
        ", [':b' => $branchId, ':start_dt' => $startDate, ':end_dt' => $endDate]);

        foreach ($returnRows as $rr) {
            $returnsByMonth[(int)$rr['m']] = (float)$rr['total_returns'];
        }

        $isSpecialUser = MaskingHelper::isSpecialUser();

        for ($m = 1; $m <= 12; $m++) {
            $tRow = $targetsByMonth[$m] ?? null;
            $targetAmt = $tRow ? (float)$tRow['target_amount'] : 0.00;

            $grossM = $salesByMonth[$m] ?? 0.00;
            $retM   = $returnsByMonth[$m] ?? 0.00;
            $netSales = max(0.00, round($grossM - $retM, 2));

            if ($isSpecialUser) {
                $netSales = MaskingHelper::maskValue($netSales, false);
            }

            $pct = $targetAmt > 0 ? round(($netSales / $targetAmt) * 100, 2) : 0.00;
            $isAchieved = ($targetAmt > 0 && $netSales >= $targetAmt);

            $months[$m] = [
                'month'           => $m,
                'month_name'      => $monthNames[$m],
                'target_id'       => $tRow['id'] ?? null,
                'target_amount'   => $targetAmt,
                'notes'           => $tRow['notes'] ?? '',
                'achieved_sales'  => $netSales,
                'achievement_pct' => $pct,
                'is_achieved'     => $isAchieved,
                'status'          => $targetAmt <= 0 ? 'unconfigured' : ($isAchieved ? 'achieved' : 'in_progress'),
                'updated_at'      => $tRow['updated_at'] ?? null,
                'updated_by_name' => $tRow['updated_by_name'] ?? null
            ];
        }

        return $months;
    }

    /**
     * Save/update targets for a given branch and year (Admin and Super Admin only)
     * Handles 12 months with upsert and duplicate prevention.
     */
    public static function saveYearTargets(int $branchId, int $year, array $monthlyTargets, int $userId): array
    {
        if (!Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)) {
            return [
                'success' => false,
                'message' => 'Unauthorized: Only Administrators and Super Admins can manage monthly sales targets.'
            ];
        }

        if ($branchId <= 0) {
            return ['success' => false, 'message' => 'Invalid branch selected.'];
        }

        if ($year < 2000 || $year > 2100) {
            return ['success' => false, 'message' => 'Invalid year specified.'];
        }

        $pdo = Database::getInstance()->getConnection();
        self::ensureTableExists($pdo);
        $pdo->beginTransaction();

        try {
            // Fetch old targets for audit trail
            $oldRows = Database::fetchAll("
                SELECT month, target_amount, notes 
                FROM monthly_sales_targets 
                WHERE branch_id = :b AND year = :y
            ", [':b' => $branchId, ':y' => $year]);

            $oldMap = [];
            foreach ($oldRows as $r) {
                $oldMap[(int)$r['month']] = [
                    'target_amount' => (float)$r['target_amount'],
                    'notes'         => $r['notes']
                ];
            }

            $stmt = $pdo->prepare("
                INSERT INTO monthly_sales_targets 
                    (branch_id, year, month, target_amount, notes, created_by, updated_by, updated_at)
                VALUES 
                    (:b, :y, :m, :amt, :notes, :cb, :ub, NOW())
                ON DUPLICATE KEY UPDATE
                    target_amount = VALUES(target_amount),
                    notes = VALUES(notes),
                    updated_by = VALUES(updated_by),
                    updated_at = NOW()
            ");

            $newMap = [];
            for ($m = 1; $m <= 12; $m++) {
                $rawAmt = $monthlyTargets[$m]['amount'] ?? ($monthlyTargets[$m] ?? 0.00);
                if (is_array($rawAmt)) {
                    $notes = trim($rawAmt['notes'] ?? '');
                    $amt = (float)($rawAmt['amount'] ?? 0.00);
                } else {
                    $amt = (float)$rawAmt;
                    $notes = trim($monthlyTargets[$m]['notes'] ?? '');
                }

                $amt = max(0.00, round($amt, 2));

                $stmt->execute([
                    ':b'     => $branchId,
                    ':y'     => $year,
                    ':m'     => $m,
                    ':amt'   => $amt,
                    ':notes' => !empty($notes) ? $notes : null,
                    ':cb'    => $userId,
                    ':ub'    => $userId
                ]);

                $newMap[$m] = [
                    'target_amount' => $amt,
                    'notes'         => $notes
                ];
            }

            $pdo->commit();

            Audit::log('SALES_TARGETS_UPDATED', 'sales_targets', null, [
                'branch_id' => $branchId,
                'year'      => $year,
                'targets'   => $oldMap
            ], [
                'branch_id' => $branchId,
                'year'      => $year,
                'targets'   => $newMap,
                'user_id'   => $userId
            ]);

            return [
                'success' => true,
                'message' => 'Monthly sales targets saved successfully!'
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            Logger::error("SalesTarget::saveYearTargets error: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Failed to save sales targets: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Calculate comprehensive monthly sales target progress for the dashboard
     * 
     * @param int|string|null $branchId Branch ID or 'all'/null for consolidated
     * @param int|null $year Specific year or null for current business year
     * @param int|null $month Specific month or null for current business month
     * @param bool $isSpecialUser Special user masking status
     * @return array Calculated metrics adhering to requirements
     */
    public static function getCurrentMonthProgress($branchId = null, ?int $year = null, ?int $month = null, bool $isSpecialUser = false): array
    {
        $todayDate = MaskingHelper::getTodayDate(is_numeric($branchId) ? (int)$branchId : null);
        $currYear  = $year ?? (int)date('Y', strtotime($todayDate));
        $currMonth = $month ?? (int)date('n', strtotime($todayDate));

        $monthNames = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
        ];
        $monthName = $monthNames[$currMonth] ?? date('F', mktime(0, 0, 0, $currMonth, 10));

        // Total days in this month (respects leap years)
        $totalDaysInMonth = (int)date('t', strtotime(sprintf('%04d-%02d-01', $currYear, $currMonth)));

        // Days elapsed & remaining calculation
        $systemNowYear  = (int)date('Y', strtotime($todayDate));
        $systemNowMonth = (int)date('n', strtotime($todayDate));
        $systemNowDay   = (int)date('j', strtotime($todayDate));

        if ($currYear < $systemNowYear || ($currYear === $systemNowYear && $currMonth < $systemNowMonth)) {
            // Past month: full month elapsed, 0 remaining
            $daysElapsed = $totalDaysInMonth;
            $daysRemaining = 0;
        } elseif ($currYear > $systemNowYear || ($currYear === $systemNowYear && $currMonth > $systemNowMonth)) {
            // Future month: 0 days elapsed, all remaining
            $daysElapsed = 0;
            $daysRemaining = $totalDaysInMonth;
        } else {
            // Current active month
            $daysElapsed = min($systemNowDay, $totalDaysInMonth);
            $daysRemaining = max(0, $totalDaysInMonth - $daysElapsed);
        }

        // Fetch monthly target amount (Fail-safe against unmigrated live database)
        $targetAmount = 0.00;
        try {
            if ($branchId === 'all' || empty($branchId)) {
                $row = Database::fetchOne("
                    SELECT COALESCE(SUM(target_amount), 0.00) AS total_target
                    FROM monthly_sales_targets
                    WHERE year = :y AND month = :m
                ", [':y' => $currYear, ':m' => $currMonth]);
                $targetAmount = (float)($row['total_target'] ?? 0.00);
            } else {
                $row = Database::fetchOne("
                    SELECT COALESCE(target_amount, 0.00) AS target_amount
                    FROM monthly_sales_targets
                    WHERE branch_id = :b AND year = :y AND month = :m
                ", [':b' => (int)$branchId, ':y' => $currYear, ':m' => $currMonth]);
                $targetAmount = (float)($row['target_amount'] ?? 0.00);
            }
        } catch (Throwable $e) {
            $targetAmount = 0.00;
        }

        // Fetch achieved sales for this month
        $fromDt = sprintf('%04d-%02d-01 00:00:00', $currYear, $currMonth);
        $toDt   = sprintf('%04d-%02d-%02d 23:59:59', $currYear, $currMonth, $totalDaysInMonth);

        $salesParams = [':from_dt' => $fromDt, ':to_dt' => $toDt];
        $salesWhere = ["s.status = 'completed'", "s.created_at >= :from_dt", "s.created_at <= :to_dt"];

        if ($branchId !== 'all' && !empty($branchId) && is_numeric($branchId)) {
            $salesWhere[] = "s.branch_id = :b_id";
            $salesParams[':b_id'] = (int)$branchId;
        }

        $salesRow = Database::fetchOne("
            SELECT COALESCE(SUM(s.total_amount), 0.00) AS gross_sales_total
            FROM sales s
            WHERE " . implode(' AND ', $salesWhere) . "
        ", $salesParams);

        $grossSales = (float)($salesRow['gross_sales_total'] ?? 0.00);

        // Fetch completed returns for this month
        $retParams = [':from_dt' => $fromDt, ':to_dt' => $toDt];
        $retWhere = ["sr.status = 'completed'", "sr.created_at >= :from_dt", "sr.created_at <= :to_dt"];

        if ($branchId !== 'all' && !empty($branchId) && is_numeric($branchId)) {
            $retWhere[] = "sr.branch_id = :b_id";
            $retParams[':b_id'] = (int)$branchId;
        }

        $retRow = Database::fetchOne("
            SELECT COALESCE(SUM(sr.total_return_amount), 0.00) AS returns_total
            FROM sales_returns sr
            WHERE " . implode(' AND ', $retWhere) . "
        ", $retParams);

        $returnsTotal = (float)($retRow['returns_total'] ?? 0.00);
        $achievedSales = max(0.00, round($grossSales - $returnsTotal, 2));

        // Apply Special User masking if applicable
        if ($isSpecialUser) {
            $achievedSales = MaskingHelper::maskValue($achievedSales, false);
        }

        // Core Calculations:
        $configured = ($targetAmount > 0.00);
        $isAchieved = ($configured && $achievedSales >= $targetAmount);

        // Remaining Amount = Monthly Target - Sales Achieved (zero if achieved)
        $remainingAmount = $isAchieved ? 0.00 : max(0.00, round($targetAmount - $achievedSales, 2));

        // Achievement Percentage = Sales Achieved / Monthly Target * 100
        $achievementPct = $targetAmount > 0.00 ? round(($achievedSales / $targetAmount) * 100, 2) : 0.00;

        // Actual Daily Average = Sales Achieved / Days Elapsed
        $actualDailyAverage = $daysElapsed > 0 ? round($achievedSales / $daysElapsed, 2) : $achievedSales;

        // Required Daily Average = Remaining Amount / Days Remaining (0 if achieved or no days remaining)
        $requiredDailyAverage = 0.00;
        if (!$isAchieved && $daysRemaining > 0 && $remainingAmount > 0.00) {
            $requiredDailyAverage = round($remainingAmount / $daysRemaining, 2);
        }

        // Projected Month-End Sales = Actual Daily Average * Total Days in Month
        $projectedMonthEndSales = round($actualDailyAverage * $totalDaysInMonth, 2);

        // Progress bar percentage (capped at 100% for visual width, but value keeps true pct)
        $progressBarPct = min(100.0, max(0.0, $achievementPct));

        return [
            'configured'                 => $configured,
            'year'                       => $currYear,
            'month'                      => $currMonth,
            'month_name'                 => $monthName,
            'total_days_in_month'        => $totalDaysInMonth,
            'days_elapsed'               => $daysElapsed,
            'days_remaining'             => $daysRemaining,
            'monthly_target'             => $targetAmount,
            'sales_achieved'             => $achievedSales,
            'remaining_amount'           => $remainingAmount,
            'achievement_percentage'     => $achievementPct,
            'progress_bar_pct'           => $progressBarPct,
            'is_achieved'                => $isAchieved,
            'actual_daily_average'       => $actualDailyAverage,
            'required_daily_average'     => $requiredDailyAverage,
            'projected_month_end_sales'  => $projectedMonthEndSales,
            'branch_id'                  => $branchId,
        ];
    }

    /**
     * Ensure table exists on active database connection
     */
    public static function ensureTableExists(?PDO $pdo = null): void
    {
        try {
            $db = $pdo ?? Database::getInstance()->getConnection();
            $db->exec("CREATE TABLE IF NOT EXISTS `monthly_sales_targets` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL,
                `year` SMALLINT UNSIGNED NOT NULL,
                `month` TINYINT UNSIGNED NOT NULL,
                `target_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `notes` VARCHAR(255) DEFAULT NULL,
                `created_by` INT UNSIGNED NOT NULL,
                `updated_by` INT UNSIGNED DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_branch_year_month` (`branch_id`, `year`, `month`),
                KEY `idx_mst_branch_year` (`branch_id`, `year`),
                CONSTRAINT `fk_mst_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        } catch (Throwable $e) {}
    }
}
