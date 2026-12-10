<?php
/**
 * Curtiss POS - Special User Masking Engine (Stage 17)
 * Centralized service for presentation-layer masking of sensitive financial & stock values.
 * CRITICAL: Must NEVER mutate database values, transactions, accounting journals, or stock quantities.
 */

require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Settings.php';

class MaskingHelper
{
    private static ?float $cachedPercentage = null;

    /**
     * Clear memory cache (useful for CLI tests when setting is updated in runtime)
     */
    public static function clearCache(): void
    {
        self::$cachedPercentage = null;
    }

    /**
     * Get configured display percentage value (e.g. 60.00)
     */
    public static function getPercentage(): float
    {
        if (self::$cachedPercentage !== null) {
            return self::$cachedPercentage;
        }

        $pctStr = Settings::get('special_user_display_percentage');
        if ($pctStr === null || $pctStr === '') {
            $pctStr = Settings::get('special_user_visibility_pct', '60.00');
        }
        $pct = (float)$pctStr;
        if ($pct <= 0 || $pct > 100) {
            $pct = 60.00;
        }

        self::$cachedPercentage = $pct;
        return $pct;
    }

    /**
     * Get configured masking percentage as a decimal factor (e.g. 60% -> 0.60)
     */
    public static function getFactor(): float
    {
        return self::getPercentage() / 100.0;
    }

    /**
     * Check if active session user is a Special User requiring masked output
     */
    public static function isSpecialUser(): bool
    {
        return Auth::isSpecialUser();
    }

    /**
     * Get today's business date (YYYY-MM-DD), checking active open business day for branch if available
     */
    public static function getTodayDate(?int $branchId = null): string
    {
        $bId = $branchId ?? (isset($_SESSION['branch_id']) ? (int)$_SESSION['branch_id'] : (isset($_SESSION['active_branch_id']) ? (int)$_SESSION['active_branch_id'] : null));
        if ($bId !== null && $bId > 0) {
            try {
                $activeDay = Database::fetchOne("
                    SELECT business_date FROM business_days 
                    WHERE branch_id = :b AND status = 'open' 
                    ORDER BY id DESC LIMIT 1
                ", [':b' => $bId]);
                if ($activeDay && !empty($activeDay['business_date'])) {
                    return substr($activeDay['business_date'], 0, 10);
                }
            } catch (Throwable $e) {}
        }
        return date('Y-m-d');
    }

    /**
     * Check if a given date matches today's business date
     */
    public static function isToday(?string $date, ?int $branchId = null): bool
    {
        if (empty($date)) {
            return false;
        }
        $cleanDate = substr(trim($date), 0, 10);
        return $cleanDate === self::getTodayDate($branchId);
    }

    /**
     * Check if a given date is strictly prior to today's business date
     */
    public static function isHistorical(?string $date, ?int $branchId = null): bool
    {
        if (empty($date)) {
            return true;
        }
        $cleanDate = substr(trim($date), 0, 10);
        return $cleanDate < self::getTodayDate($branchId);
    }

    /**
     * Apply masking to a financial numeric value.
     * If $date is provided and represents today's date, it is ALWAYS 100% actual value (unmasked).
     * If historical or undated, configured percentage factor is applied for Special User.
     */
    public static function maskValue(float $value, bool $force = false, ?string $date = null, ?int $branchId = null): float
    {
        if (!$force && !self::isSpecialUser()) {
            return round($value, 2);
        }
        if ($date !== null && self::isToday($date, $branchId)) {
            return round($value, 2);
        }
        return round($value * self::getFactor(), 2);
    }

    /**
     * Apply masking to a stock quantity.
     * If $date is provided and represents today's date, it is ALWAYS 100% actual value (unmasked).
     */
    public static function maskQuantity(float $quantity, bool $force = false, ?string $date = null, ?int $branchId = null): float
    {
        if (!$force && !self::isSpecialUser()) {
            return round($quantity, 2);
        }
        if ($date !== null && self::isToday($date, $branchId)) {
            return round($quantity, 2);
        }
        return round($quantity * self::getFactor(), 2);
    }

    /**
     * Displayed Total = (Historical Total * Percentage / 100) + Today's Actual Total
     */
    public static function maskCombinedTotal(float $historicalTotal, float $todayTotal, bool $force = false): float
    {
        if (!$force && !self::isSpecialUser()) {
            return round($historicalTotal + $todayTotal, 2);
        }
        return round(($historicalTotal * self::getFactor()) + $todayTotal, 2);
    }

    /**
     * Masks an aggregated total when given total actual and today's actual portion.
     * Historical = max(0.00, totalActual - todayActual).
     * Displayed Total = (Historical * factor) + todayActual.
     */
    public static function maskTotalWithToday(float $totalActual, float $todayActual, bool $force = false): float
    {
        if (!$force && !self::isSpecialUser()) {
            return round($totalActual, 2);
        }
        $historical = max(0.00, $totalActual - $todayActual);
        return round(($historical * self::getFactor()) + $todayActual, 2);
    }

    /**
     * Masks a period metric given date_from and date_to range.
     * If period is in the past -> factor * total.
     * If period is today only -> 100% total.
     * If period includes today and todayActual is provided -> maskTotalWithToday.
     */
    public static function maskPeriodMetric(float $totalActual, ?string $dateFrom, ?string $dateTo, ?float $todayActual = null, bool $force = false, ?int $branchId = null): float
    {
        if (!$force && !self::isSpecialUser()) {
            return round($totalActual, 2);
        }
        $today = self::getTodayDate($branchId);
        $dFrom = !empty($dateFrom) ? substr(trim($dateFrom), 0, 10) : null;
        $dTo   = !empty($dateTo) ? substr(trim($dateTo), 0, 10) : null;

        if ($dTo !== null && $dTo < $today) {
            return round($totalActual * self::getFactor(), 2);
        }
        if ($dFrom !== null && $dFrom === $today && ($dTo === null || $dTo === $today)) {
            return round($totalActual, 2);
        }
        if ($todayActual !== null) {
            return self::maskTotalWithToday($totalActual, $todayActual, $force);
        }
        return round($totalActual * self::getFactor(), 2);
    }

    /**
     * Update configured display percentage (Super Admin Only)
     */
    public static function setPercentage(float $percentage, ?int $userId = null): array
    {
        $roleCode = $_SESSION['role_code'] ?? '';
        $currentUserId = $_SESSION['user_id'] ?? null;

        if ($userId !== null && $userId !== $currentUserId) {
            try {
                $userRow = Database::fetchOne("
                    SELECT r.code 
                    FROM users u 
                    JOIN roles r ON u.role_id = r.id 
                    WHERE u.id = :id
                ", [':id' => $userId]);
                if ($userRow) {
                    $roleCode = $userRow['code'];
                }
            } catch (Throwable $e) {}
        }

        if ($roleCode !== ROLE_SUPER_ADMIN) {
            Audit::log('SPECIAL_USER_MASK_PERCENT_UPDATE_BLOCKED', 'settings', null, ['attempted_percentage' => $percentage, 'user_id' => $userId ?? $currentUserId]);
            return ['success' => false, 'message' => 'Only Super Admin can configure Special User display percentage.'];
        }

        if ($percentage <= 0.0 || $percentage > 100.0) {
            return ['success' => false, 'message' => 'Display percentage must be between 0.01% and 100.00%.'];
        }

        $formattedPct = sprintf('%.2f', $percentage);
        $saved = Settings::set('special_user_display_percentage', $formattedPct, $userId ?? $currentUserId);
        if ($saved) {
            self::clearCache();
            Audit::log('SPECIAL_USER_PERCENTAGE_UPDATED', 'settings', null, ['percentage' => $formattedPct]);
            return ['success' => true, 'message' => "Special User display percentage updated to {$formattedPct}%."];
        }

        return ['success' => false, 'message' => 'Failed to persist display percentage setting.'];
    }

    /**
     * Apply masking to product array (Cost & Stock Qty masked; Selling Price REAL).
     * If $date is today, stock & cost remain 100% actual unmasked.
     */
    public static function maskProduct(array $product, bool $force = false, ?string $date = null): array
    {
        if (!$force && !self::isSpecialUser()) {
            return $product;
        }

        $effectiveDate = $date ?? ($product['created_at'] ?? $product['date'] ?? null);

        foreach (['cost', 'unit_cost', 'cost_price', 'total_cost', 'line_cost'] as $k) {
            if (isset($product[$k])) {
                $product[$k] = self::maskValue((float)$product[$k], true, $effectiveDate);
            }
        }

        foreach (['stock_quantity', 'quantity', 'branch_stock', 'stock_qty', 'remaining_quantity', 'in_transit_quantity', 'damaged_quantity'] as $k) {
            if (isset($product[$k])) {
                if (isset($product['today_stock_qty'])) {
                    $product[$k] = self::maskTotalWithToday((float)$product[$k], (float)$product['today_stock_qty'], true);
                } else {
                    $product[$k] = self::maskQuantity((float)$product[$k], true, $effectiveDate);
                }
            }
        }

        return $product;
    }

    /**
     * Apply masking to customer financial balance fields
     */
    public static function maskCustomer(array $customer, bool $force = false, ?string $date = null): array
    {
        if (!$force && !self::isSpecialUser()) {
            return $customer;
        }

        $effectiveDate = $date ?? ($customer['created_at'] ?? $customer['date'] ?? null);

        foreach (['current_balance', 'outstanding_balance', 'credit_limit', 'total_purchases', 'total_payments', 'balance'] as $k) {
            if (isset($customer[$k])) {
                if ($k === 'outstanding_balance' && isset($customer['today_due'])) {
                    $customer[$k] = self::maskTotalWithToday((float)$customer[$k], (float)$customer['today_due'], true);
                } else {
                    $customer[$k] = self::maskValue((float)$customer[$k], true, $effectiveDate);
                }
            }
        }

        return $customer;
    }

    /**
     * Apply masking to supplier financial balance fields
     */
    public static function maskSupplier(array $supplier, bool $force = false, ?string $date = null): array
    {
        if (!$force && !self::isSpecialUser()) {
            return $supplier;
        }

        $effectiveDate = $date ?? ($supplier['created_at'] ?? $supplier['date'] ?? null);

        foreach (['outstanding_balance', 'total_purchases', 'total_payments', 'supplier_credit', 'balance'] as $k) {
            if (isset($supplier[$k])) {
                if ($k === 'outstanding_balance' && isset($supplier['today_payable'])) {
                    $supplier[$k] = self::maskTotalWithToday((float)$supplier[$k], (float)$supplier['today_payable'], true);
                } else {
                    $supplier[$k] = self::maskValue((float)$supplier[$k], true, $effectiveDate);
                }
            }
        }

        return $supplier;
    }

    /**
     * Apply masking to Card Settlement & Card Receivable amounts (Section 17)
     * Keeps dedicated bank balances REAL!
     */
    public static function maskCardSettlement(array $settlement, bool $force = false, ?string $date = null): array
    {
        if (!$force && !self::isSpecialUser()) {
            return $settlement;
        }

        $effectiveDate = $date ?? ($settlement['settlement_date'] ?? $settlement['created_at'] ?? null);

        foreach (['gross_amount', 'processing_fee', 'net_bank_amount', 'unsettled_amount', 'settled_amount', 'gross_payment_amount', 'original_payment_amount'] as $k) {
            if (isset($settlement[$k])) {
                $settlement[$k] = self::maskValue((float)$settlement[$k], true, $effectiveDate);
            }
        }

        if (!empty($settlement['items']) && is_array($settlement['items'])) {
            foreach ($settlement['items'] as &$item) {
                $itemDate = $item['created_at'] ?? $item['payment_date'] ?? $effectiveDate;
                foreach (['gross_amount', 'unsettled_amount', 'settled_amount', 'original_payment_amount', 'payment_total_settled'] as $k) {
                    if (isset($item[$k])) {
                        $item[$k] = self::maskValue((float)$item[$k], true, $itemDate);
                    }
                }
            }
        }

        return $settlement;
    }
}

