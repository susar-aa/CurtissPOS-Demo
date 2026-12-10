<?php
/**
 * Curtiss POS - Central Reporting Engine (Stage 16 & 17)
 * Single source of truth for all Sales, Purchasing, Inventory, Customer,
 * Supplier, Cash & Banking, Accounting GL Financial Statements (P&L, Balance Sheet, Trial Balance),
 * and KPI Performance dashboards with server-side Special User presentation masking.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Accounting.php';
require_once __DIR__ . '/Banking.php';
require_once __DIR__ . '/MaskingHelper.php';

class ReportsEngine
{
    /**
     * Build WHERE SQL clause and parameters from common filter inputs
     */
    public static function buildFilterWhere(array $filters, string $tableAlias = ''): array
    {
        $prefix = !empty($tableAlias) ? $tableAlias . '.' : '';
        $where = [];
        $params = [];

        // Branch filter
        if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
            $where[] = "{$prefix}branch_id = :branch_id";
            $params[':branch_id'] = (int)$filters['branch_id'];
        }

        // Date range filter
        if (!empty($filters['date_from'])) {
            $dateCol = !empty($filters['date_column']) ? $filters['date_column'] : "{$prefix}created_at";
            $where[] = "{$dateCol} >= :date_from";
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $dateCol = !empty($filters['date_column']) ? $filters['date_column'] : "{$prefix}created_at";
            $where[] = "{$dateCol} <= :date_to";
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        return ['where' => $where, 'params' => $params];
    }

    // =========================================================================
    // 1. SALES REPORTS
    // =========================================================================

    public static function getSalesSummary(array $filters): array
    {
        try {
            $where = ["s.status = 'completed'"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "s.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }

            if (!empty($filters['date_to'])) {
                $where[] = "s.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            $whereSql = implode(' AND ', $where);

            $todayDate = MaskingHelper::getTodayDate(isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int)$filters['branch_id'] : null);
            $params1 = array_merge($params, [
                ':today_date1' => $todayDate,
                ':today_date2' => $todayDate,
                ':today_date3' => $todayDate,
            ]);

            $salesRow = Database::fetchOne("
                SELECT 
                    COUNT(s.id) AS invoice_count,
                    COALESCE(SUM(s.subtotal), 0.00) AS gross_sales,
                    COALESCE(SUM(s.discount_amount), 0.00) AS total_discounts,
                    COALESCE(SUM(s.total_amount), 0.00) AS net_sales,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date1 THEN s.subtotal ELSE 0 END), 0.00) AS today_gross_sales,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date2 THEN s.discount_amount ELSE 0 END), 0.00) AS today_discounts,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date3 THEN s.total_amount ELSE 0 END), 0.00) AS today_net_sales
                FROM sales s
                WHERE $whereSql
            ", $params1);

            $params2 = array_merge($params, [
                ':today_date4' => $todayDate,
                ':today_date5' => $todayDate,
                ':today_date6' => $todayDate,
            ]);

            // Calculate cost of goods sold based ONLY on exact sale_items.unit_cost / sold lot cost, and separate gift card liability
            $cogsRow = Database::fetchOne("
                SELECT 
                    COALESCE(SUM(CASE WHEN si.is_gift_card = 0 THEN (si.quantity * si.unit_cost) ELSE 0 END), 0.00) AS total_cogs,
                    COALESCE(SUM(CASE WHEN si.is_gift_card = 0 THEN si.quantity ELSE 0 END), 0.00) AS total_units_sold,
                    COALESCE(SUM(CASE WHEN si.is_gift_card = 1 THEN si.line_total ELSE 0 END), 0.00) AS gift_card_issuance_sales,
                    COALESCE(SUM(CASE WHEN si.is_gift_card = 0 AND DATE(s.created_at) = :today_date4 THEN (si.quantity * si.unit_cost) ELSE 0 END), 0.00) AS today_cogs,
                    COALESCE(SUM(CASE WHEN si.is_gift_card = 0 AND DATE(s.created_at) = :today_date5 THEN si.quantity ELSE 0 END), 0.00) AS today_units_sold,
                    COALESCE(SUM(CASE WHEN si.is_gift_card = 1 AND DATE(s.created_at) = :today_date6 THEN si.line_total ELSE 0 END), 0.00) AS today_gift_card_issuance_sales
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                WHERE $whereSql
            ", $params2);

            $invCount          = (int)($salesRow['invoice_count'] ?? 0);
            $rawGross          = round((float)($salesRow['gross_sales'] ?? 0), 2);
            $discounts         = round((float)($salesRow['total_discounts'] ?? 0), 2);
            $rawNet            = round((float)($salesRow['net_sales'] ?? 0), 2);
            $cogs              = round((float)($cogsRow['total_cogs'] ?? 0), 2);
            $unitsSold         = round((float)($cogsRow['total_units_sold'] ?? 0), 2);
            $giftCardIssuance  = round((float)($cogsRow['gift_card_issuance_sales'] ?? 0), 2);

            // Deduct unearned gift card liabilities from recognized merchandise sales revenue (IFRS 15)
            $grossSales   = max(0.00, round($rawGross - $giftCardIssuance, 2));
            $netSales     = max(0.00, round($rawNet - $giftCardIssuance, 2));

            $todayGrossRaw = round((float)($salesRow['today_gross_sales'] ?? 0), 2);
            $todayNetRaw   = round((float)($salesRow['today_net_sales'] ?? 0), 2);
            $todayGc       = round((float)($cogsRow['today_gift_card_issuance_sales'] ?? 0), 2);
            $todayGross    = max(0.00, round($todayGrossRaw - $todayGc, 2));
            $todayNet      = max(0.00, round($todayNetRaw - $todayGc, 2));
            $todayDisc     = round((float)($salesRow['today_discounts'] ?? 0), 2);
            $todayCogs     = round((float)($cogsRow['today_cogs'] ?? 0), 2);
            $todayUnits    = round((float)($cogsRow['today_units_sold'] ?? 0), 2);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                $grossSales   = MaskingHelper::maskTotalWithToday($grossSales, $todayGross);
                $discounts    = MaskingHelper::maskTotalWithToday($discounts, $todayDisc);
                $netSales     = MaskingHelper::maskTotalWithToday($netSales, $todayNet);
                $cogs         = MaskingHelper::maskTotalWithToday($cogs, $todayCogs);
                $unitsSold    = MaskingHelper::maskTotalWithToday($unitsSold, $todayUnits);
            }

            $grossProfit  = round($netSales - $cogs, 2);
            $marginPct    = $netSales > 0 ? round(($grossProfit / $netSales) * 100, 2) : 0.00;
            $avgInvoice   = $invCount > 0 ? round($netSales / $invCount, 2) : 0.00;

            return [
                'invoice_count'      => $invCount,
                'gross_sales'        => $grossSales,
                'total_discounts'    => $discounts,
                'net_sales'          => $netSales,
                'cogs'               => $cogs,
                'units_sold'         => $unitsSold,
                'gross_profit'       => $grossProfit,
                'gross_margin_pct'   => $marginPct,
                'profit_margin'      => $marginPct,
                'avg_invoice_value'  => $avgInvoice,
                'gift_card_issuance' => $giftCardIssuance,
                'total_collected'    => round($netSales + $giftCardIssuance, 2)
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch sales summary report: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function getSalesByProduct(array $filters): array
    {
        try {
            $where = [
                "s.status = 'completed'", 
                "p.deleted_at IS NULL", 
                "si.is_gift_card = 0", 
                "(p.sku IS NULL OR (p.sku != 'SYS-GIFTCARD' AND p.barcode != 'SYS-GIFTCARD'))"
            ];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "s.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }

            if (!empty($filters['date_to'])) {
                $where[] = "s.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            if (!empty($filters['category_id'])) {
                $where[] = "p.category_id = :category_id";
                $params[':category_id'] = (int)$filters['category_id'];
            }

            if (!empty($filters['brand_id'])) {
                $where[] = "p.brand_id = :brand_id";
                $params[':brand_id'] = (int)$filters['brand_id'];
            }

            $whereSql = implode(' AND ', $where);

            $todayDate = MaskingHelper::getTodayDate(isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int)$filters['branch_id'] : null);
            $params[':today_date1'] = $todayDate;
            $params[':today_date2'] = $todayDate;
            $params[':today_date3'] = $todayDate;

            $items = Database::fetchAll("
                SELECT 
                    p.id AS product_id,
                    p.name AS product_name,
                    p.barcode AS sku,
                    COALESCE(cat.name, 'Uncategorized') AS category_name,
                    COALESCE(brd.name, 'No Brand') AS brand_name,
                    SUM(si.quantity) AS total_units,
                    SUM(si.line_total) AS total_sales,
                    SUM(si.line_cost) AS total_cost,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date1 THEN si.quantity ELSE 0 END), 0.00) AS today_units,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date2 THEN si.line_total ELSE 0 END), 0.00) AS today_sales,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date3 THEN si.line_cost ELSE 0 END), 0.00) AS today_cost
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                JOIN products p ON si.product_id = p.id
                LEFT JOIN categories cat ON p.category_id = cat.id
                LEFT JOIN brands brd ON p.brand_id = brd.id
                WHERE $whereSql
                GROUP BY p.id
                ORDER BY total_sales DESC
            ", $params);

            foreach ($items as &$it) {
                $rev  = (float)$it['total_sales'];
                $cost = (float)$it['total_cost'];
                $units= (float)$it['total_units'];

                $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
                if ($isSpecial) {
                    $rev   = MaskingHelper::maskTotalWithToday($rev, (float)$it['today_sales']);
                    $cost  = MaskingHelper::maskTotalWithToday($cost, (float)$it['today_cost']);
                    $units = MaskingHelper::maskTotalWithToday($units, (float)$it['today_units']);
                }

                $prof = round($rev - $cost, 2);
                $it['total_units']   = $units;
                $it['total_sales']   = $rev;
                $it['total_cost']    = $cost;
                $it['gross_profit']  = $prof;
                $it['profit_margin'] = $rev > 0 ? round(($prof / $rev) * 100, 2) : 0.00;
            }

            return $items;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch sales by product report: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function getSalesByCategory(array $filters): array
    {
        try {
            $where = [
                "s.status = 'completed'", 
                "p.deleted_at IS NULL", 
                "si.is_gift_card = 0", 
                "(p.sku IS NULL OR (p.sku != 'SYS-GIFTCARD' AND p.barcode != 'SYS-GIFTCARD'))"
            ];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "s.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }

            if (!empty($filters['date_to'])) {
                $where[] = "s.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            $whereSql = implode(' AND ', $where);

            $todayDate = MaskingHelper::getTodayDate(isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int)$filters['branch_id'] : null);
            $params[':today_date1'] = $todayDate;
            $params[':today_date2'] = $todayDate;
            $params[':today_date3'] = $todayDate;

            $items = Database::fetchAll("
                SELECT 
                    COALESCE(cat.id, 0) AS category_id,
                    COALESCE(cat.name, 'Uncategorized') AS category_name,
                    SUM(si.quantity) AS total_units,
                    SUM(si.line_total) AS total_sales,
                    SUM(si.line_cost) AS total_cost,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date1 THEN si.quantity ELSE 0 END), 0.00) AS today_units,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date2 THEN si.line_total ELSE 0 END), 0.00) AS today_sales,
                    COALESCE(SUM(CASE WHEN DATE(s.created_at) = :today_date3 THEN si.line_cost ELSE 0 END), 0.00) AS today_cost
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                JOIN products p ON si.product_id = p.id
                LEFT JOIN categories cat ON p.category_id = cat.id
                WHERE $whereSql
                GROUP BY cat.id
                ORDER BY total_sales DESC
            ", $params);

            foreach ($items as &$it) {
                $rev  = (float)$it['total_sales'];
                $cost = (float)$it['total_cost'];
                $units= (float)$it['total_units'];

                $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
                if ($isSpecial) {
                    $rev   = MaskingHelper::maskTotalWithToday($rev, (float)$it['today_sales']);
                    $cost  = MaskingHelper::maskTotalWithToday($cost, (float)$it['today_cost']);
                    $units = MaskingHelper::maskTotalWithToday($units, (float)$it['today_units']);
                }

                $prof = round($rev - $cost, 2);
                $it['total_units']   = $units;
                $it['total_sales']   = $rev;
                $it['total_cost']    = $cost;
                $it['gross_profit']  = $prof;
                $it['profit_margin'] = $rev > 0 ? round(($prof / $rev) * 100, 2) : 0.00;
            }

            return $items;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch sales by category report: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function getSalesByPaymentMethod(array $filters): array
    {
        try {
            $where = ["s.status = 'completed'"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "s.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }

            if (!empty($filters['date_to'])) {
                $where[] = "s.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            $whereSql = implode(' AND ', $where);

            $todayDate = MaskingHelper::getTodayDate(isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int)$filters['branch_id'] : null);
            $params[':today_date'] = $todayDate;

            $rows = Database::fetchAll("
                SELECT 
                    p.payment_method,
                    COUNT(p.id) AS transaction_count,
                    SUM(p.amount) AS total_amount,
                    COALESCE(SUM(CASE WHEN DATE(p.created_at) = :today_date THEN p.amount ELSE 0 END), 0.00) AS today_amount
                FROM payments p
                JOIN sales s ON p.sale_id = s.id
                WHERE $whereSql
                GROUP BY p.payment_method
                ORDER BY total_amount DESC
            ", $params);

            foreach ($rows as &$r) {
                $amt = (float)$r['total_amount'];
                if (MaskingHelper::isSpecialUser()) {
                    $amt = MaskingHelper::maskTotalWithToday($amt, (float)$r['today_amount']);
                }
                $r['total_amount'] = $amt;
            }

            return $rows;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch sales by payment method report: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Card Machine Performance & Bank Fee Analysis Report
     */
    public static function getCardMachinePerformanceReport(array $filters): array
    {
        try {
            $where = ["s.status = 'completed'", "p.payment_method = 'Card'"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "s.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }

            if (!empty($filters['date_to'])) {
                $where[] = "s.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            if (!empty($filters['machine_id'])) {
                $where[] = "p.card_machine_id = :machine_id";
                $params[':machine_id'] = (int)$filters['machine_id'];
            }

            $whereSql = implode(' AND ', $where);

            $todayDate = MaskingHelper::getTodayDate(isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int)$filters['branch_id'] : null);
            $params[':today_date1'] = $todayDate;
            $params[':today_date2'] = $todayDate;
            $params[':today_date3'] = $todayDate;

            $rows = Database::fetchAll("
                SELECT 
                    COALESCE(cm.id, 0) AS machine_id,
                    COALESCE(cm.name, 'Unassigned / Direct Card') AS machine_name,
                    COALESCE(cm.terminal_id, '-') AS terminal_id,
                    COALESCE(cm.bank_provider, ba.bank_name, 'Unknown Bank') AS bank_provider,
                    ba.account_name,
                    ba.account_number,
                    COUNT(p.id) AS transaction_count,
                    SUM(p.amount) AS gross_card_amount,
                    SUM(p.card_fee_amount) AS total_fee_amount,
                    SUM(COALESCE(NULLIF(p.card_net_amount, 0), p.amount - p.card_fee_amount)) AS net_bank_amount,
                    AVG(p.card_fee_percentage) AS avg_fee_percentage,
                    COALESCE(SUM(CASE WHEN DATE(p.created_at) = :today_date1 THEN p.amount ELSE 0.00 END), 0.00) AS today_gross_amount,
                    COALESCE(SUM(CASE WHEN DATE(p.created_at) = :today_date2 THEN p.card_fee_amount ELSE 0.00 END), 0.00) AS today_fee_amount,
                    COALESCE(SUM(CASE WHEN DATE(p.created_at) = :today_date3 THEN COALESCE(NULLIF(p.card_net_amount, 0), p.amount - p.card_fee_amount) ELSE 0.00 END), 0.00) AS today_net_amount
                FROM payments p
                JOIN sales s ON p.sale_id = s.id
                LEFT JOIN card_machines cm ON p.card_machine_id = cm.id
                LEFT JOIN bank_accounts ba ON cm.bank_account_id = ba.id OR p.bank_account_id = ba.id
                WHERE $whereSql
                GROUP BY p.card_machine_id, cm.name, cm.terminal_id, cm.bank_provider, ba.bank_name, ba.account_name, ba.account_number
                ORDER BY gross_card_amount DESC
            ", $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();

            foreach ($rows as &$r) {
                $gross = (float)$r['gross_card_amount'];
                $fee   = (float)$r['total_fee_amount'];
                $net   = (float)$r['net_bank_amount'];
                $r['avg_fee_percentage'] = round((float)$r['avg_fee_percentage'], 2);

                if ($isSpecial) {
                    $gross = MaskingHelper::maskTotalWithToday($gross, (float)$r['today_gross_amount']);
                    $fee   = MaskingHelper::maskTotalWithToday($fee, (float)$r['today_fee_amount']);
                    $net   = MaskingHelper::maskTotalWithToday($net, (float)$r['today_net_amount']);
                }

                $r['gross_card_amount'] = round($gross, 2);
                $r['total_fee_amount']  = round($fee, 2);
                $r['net_bank_amount']   = round($net, 2);
            }

            return $rows;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch card machine performance report: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function getSalesHistoryReport(array $filters): array
    {
        try {
            $where = ["s.status IN ('completed', 'refunded', 'cancelled')"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "s.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }

            if (!empty($filters['date_to'])) {
                $where[] = "s.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            $whereSql = implode(' AND ', $where);

            $sales = Database::fetchAll("
                SELECT 
                    s.id AS sale_id,
                    s.invoice_no,
                    s.created_at AS sale_date,
                    b.name AS branch_name,
                    COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                    COALESCE(NULLIF(u.full_name, ''), u.username, 'System') AS cashier_name,
                    s.subtotal,
                    s.discount_amount,
                    s.total_amount,
                    s.status,
                    (SELECT GROUP_CONCAT(DISTINCT p.payment_method SEPARATOR ', ') FROM payments p WHERE p.sale_id = s.id) AS payment_method,
                    (SELECT COUNT(*) FROM sale_items si WHERE si.sale_id = s.id AND si.is_gift_card = 1) AS gc_count,
                    (SELECT COUNT(*) FROM sale_items si WHERE si.sale_id = s.id AND si.is_gift_card = 0) AS prod_count
                FROM sales s
                JOIN branches b ON s.branch_id = b.id
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                WHERE $whereSql
                ORDER BY s.created_at DESC, s.id DESC
                LIMIT 500
            ", $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();

            foreach ($sales as &$s) {
                $sub  = (float)$s['subtotal'];
                $disc = (float)$s['discount_amount'];
                $tot  = (float)$s['total_amount'];

                if ($isSpecial) {
                    $saleDate = $s['sale_date'] ?? null;
                    $sub  = MaskingHelper::maskValue($sub, true, $saleDate);
                    $disc = MaskingHelper::maskValue($disc, true, $saleDate);
                    $tot  = MaskingHelper::maskValue($tot, true, $saleDate);
                }

                $s['subtotal']        = round($sub, 2);
                $s['discount_amount'] = round($disc, 2);
                $s['total_amount']    = round($tot, 2);
                $s['payment_method']  = strtoupper($s['payment_method'] ?: 'CASH');

                if (!empty($s['gc_count']) && empty($s['prod_count'])) {
                    $s['invoice_type'] = 'VOUCHER';
                } elseif (!empty($s['gc_count']) && !empty($s['prod_count'])) {
                    $s['invoice_type'] = 'MIXED';
                } else {
                    $s['invoice_type'] = 'MERCHANDISE';
                }
            }

            return $sales;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch sales history report: " . $e->getMessage(), $e);
            return [];
        }
    }

    // =========================================================================
    // 2. PURCHASING & SUPPLIER REPORTS
    // =========================================================================

    public static function getPurchaseSummary(array $filters): array
    {
        try {
            $where = ["g.status = 'Approved'"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "g.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "g.received_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = "g.received_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            if (!empty($filters['supplier_id'])) {
                $where[] = "g.supplier_id = :supplier_id";
                $params[':supplier_id'] = (int)$filters['supplier_id'];
            }

            $whereSql = implode(' AND ', $where);

            $todayDate = MaskingHelper::getTodayDate(isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int)$filters['branch_id'] : null);
            $grnParams = array_merge($params, [
                ':today_date1' => $todayDate,
                ':today_date2' => $todayDate,
            ]);

            $grnRow = Database::fetchOne("
                SELECT 
                    COUNT(g.id) AS grn_count,
                    COALESCE(SUM(g.actual_grn_total), 0.00) AS total_grn_amount,
                    COALESCE(SUM(g.paid_amount), 0.00) AS total_settled_amount,
                    COALESCE(SUM(CASE WHEN g.received_date = :today_date1 THEN g.actual_grn_total ELSE 0.00 END), 0.00) AS today_grn_amount,
                    COALESCE(SUM(CASE WHEN g.received_date = :today_date2 THEN g.paid_amount ELSE 0.00 END), 0.00) AS today_settled_amount
                FROM grns g
                WHERE $whereSql
            ", $grnParams);

            $sretWhere = [];
            $sretParams = [
                ':today_date1' => $todayDate,
                ':today_date2' => $todayDate,
            ];
            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $sretWhere[] = "sr.branch_id = :sr_branch_id";
                $sretParams[':sr_branch_id'] = (int)$filters['branch_id'];
            }
            if (!empty($filters['date_from'])) {
                $sretWhere[] = "sr.return_date >= :sr_date_from";
                $sretParams[':sr_date_from'] = $filters['date_from'];
            }
            if (!empty($filters['date_to'])) {
                $sretWhere[] = "sr.return_date <= :sr_date_to";
                $sretParams[':sr_date_to'] = $filters['date_to'];
            }
            if (!empty($filters['supplier_id'])) {
                $sretWhere[] = "sr.supplier_id = :sr_supplier_id";
                $sretParams[':sr_supplier_id'] = (int)$filters['supplier_id'];
            }
            $sretWhereSql = !empty($sretWhere) ? "WHERE " . implode(' AND ', $sretWhere) : "";

            $sretRow = Database::fetchOne("
                SELECT 
                    COALESCE(SUM(sr.total_return_amount), 0.00) AS total_returns,
                    COALESCE(SUM(sr.applied_to_payable), 0.00) AS total_applied_to_payable,
                    COALESCE(SUM(CASE WHEN sr.return_date = :today_date1 THEN sr.total_return_amount ELSE 0.00 END), 0.00) AS today_returns,
                    COALESCE(SUM(CASE WHEN sr.return_date = :today_date2 THEN sr.applied_to_payable ELSE 0.00 END), 0.00) AS today_applied_to_payable
                FROM supplier_returns sr
                $sretWhereSql
            ", $sretParams);

            // Supplier Opening Balances (Purchasing obligations)
            $obWhere = ["ob.status = 'posted'", "ob.balance_type = 'owe_supplier'"];
            $obParams = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $obWhere[] = "ob.branch_id = :ob_branch_id";
                $obParams[':ob_branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['supplier_id'])) {
                $obWhere[] = "ob.supplier_id = :ob_supplier_id";
                $obParams[':ob_supplier_id'] = (int)$filters['supplier_id'];
            }

            if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
                $obWhere[] = "(
                    (COALESCE(ob.entry_date, DATE(ob.created_at)) >= :ob_date_from AND COALESCE(ob.entry_date, DATE(ob.created_at)) <= :ob_date_to1)
                    OR (COALESCE(ob.entry_date, DATE(ob.created_at)) <= :ob_date_to2 AND (ob.amount - ob.paid_amount) > 0.001)
                )";
                $obParams[':ob_date_from'] = $filters['date_from'];
                $obParams[':ob_date_to1']  = $filters['date_to'];
                $obParams[':ob_date_to2']  = $filters['date_to'];
            } elseif (!empty($filters['date_from'])) {
                $obWhere[] = "(COALESCE(ob.entry_date, DATE(ob.created_at)) >= :ob_date_from OR (ob.amount - ob.paid_amount) > 0.001)";
                $obParams[':ob_date_from'] = $filters['date_from'];
            } elseif (!empty($filters['date_to'])) {
                $obWhere[] = "COALESCE(ob.entry_date, DATE(ob.created_at)) <= :ob_date_to";
                $obParams[':ob_date_to'] = $filters['date_to'];
            }

            $obWhereSql = implode(' AND ', $obWhere);

            $obRowParams = array_merge($obParams, [
                ':today_ob1' => $todayDate,
                ':today_ob2' => $todayDate,
            ]);

            $obRow = Database::fetchOne("
                SELECT 
                    COUNT(ob.id) AS ob_count,
                    COALESCE(SUM(ob.amount), 0.00) AS total_ob_amount,
                    COALESCE(SUM(ob.paid_amount), 0.00) AS total_ob_paid,
                    COALESCE(SUM(CASE WHEN COALESCE(ob.entry_date, DATE(ob.created_at)) = :today_ob1 THEN ob.amount ELSE 0.00 END), 0.00) AS today_ob_amount,
                    COALESCE(SUM(CASE WHEN COALESCE(ob.entry_date, DATE(ob.created_at)) = :today_ob2 THEN ob.paid_amount ELSE 0.00 END), 0.00) AS today_ob_paid
                FROM supplier_opening_balances ob
                WHERE $obWhereSql
            ", $obRowParams);

            // Fetch Itemized List of all GRNs matching the filter
            $grnItems = Database::fetchAll("
                SELECT 
                    g.id,
                    g.grn_number,
                    g.supplier_invoice_no,
                    g.received_date,
                    g.actual_grn_total,
                    g.paid_amount,
                    (g.actual_grn_total - g.paid_amount) AS outstanding_due,
                    g.status,
                    g.notes,
                    s.name AS supplier_name,
                    s.supplier_code,
                    b.name AS branch_name,
                    COALESCE(u.full_name, u.username, 'Admin') AS created_by_name,
                    CASE 
                        WHEN g.notes LIKE '%Quick GRN%' THEN 'Quick GRN'
                        ELSE 'Standard GRN'
                    END AS grn_type,
                    (SELECT COUNT(*) FROM grn_items gi WHERE gi.grn_id = g.id) AS items_count
                FROM grns g
                JOIN suppliers s ON g.supplier_id = s.id
                JOIN branches b ON g.branch_id = b.id
                LEFT JOIN users u ON g.created_by = u.id
                WHERE $whereSql
                ORDER BY g.received_date DESC, g.id DESC
            ", $params);

            // Fetch Itemized List of Supplier Opening Balances matching filter
            $obItems = Database::fetchAll("
                SELECT 
                    ob.id,
                    CONCAT('OB-', LPAD(ob.id, 5, '0')) AS grn_number,
                    COALESCE(ob.reference_no, '-') AS supplier_invoice_no,
                    COALESCE(ob.entry_date, DATE(ob.created_at)) AS received_date,
                    ob.amount AS actual_grn_total,
                    ob.paid_amount,
                    (ob.amount - ob.paid_amount) AS outstanding_due,
                    'Approved' AS status,
                    ob.notes,
                    s.name AS supplier_name,
                    s.supplier_code,
                    b.name AS branch_name,
                    COALESCE(u.full_name, u.username, 'Admin') AS created_by_name,
                    'Opening Balance' AS grn_type,
                    1 AS items_count
                FROM supplier_opening_balances ob
                JOIN suppliers s ON ob.supplier_id = s.id
                JOIN branches b ON ob.branch_id = b.id
                LEFT JOIN users u ON ob.created_by = u.id
                WHERE $obWhereSql
                ORDER BY ob.entry_date DESC, ob.id DESC
            ", $obParams);

            $allItems = array_merge($grnItems, $obItems);
            usort($allItems, function($a, $b) {
                $cmp = strcmp($b['received_date'], $a['received_date']);
                if ($cmp !== 0) return $cmp;
                return ($b['id'] <=> $a['id']);
            });

            $actualTotal  = round((float)($grnRow['total_grn_amount'] ?? 0) + (float)($obRow['total_ob_amount'] ?? 0), 2);
            $settledTotal = round((float)($grnRow['total_settled_amount'] ?? 0) + (float)($obRow['total_ob_paid'] ?? 0), 2);
            $returnsTot   = round((float)($sretRow['total_returns'] ?? 0), 2);
            $returnOffset = round((float)($sretRow['total_applied_to_payable'] ?? 0), 2);

            // Separate actual monetary payments paid from supplier return offsets
            $paidTotal    = max(0.00, round($settledTotal - $returnOffset, 2));
            $dueTotal     = max(0.00, round($actualTotal - $settledTotal, 2));

            $todayGrn       = round((float)($grnRow['today_grn_amount'] ?? 0) + (float)($obRow['today_ob_amount'] ?? 0), 2);
            $todaySettled   = round((float)($grnRow['today_settled_amount'] ?? 0) + (float)($obRow['today_ob_paid'] ?? 0), 2);
            $todayRetOffset = round((float)($sretRow['today_applied_to_payable'] ?? 0), 2);
            $todayPaid      = max(0.00, round($todaySettled - $todayRetOffset, 2));
            $todayDue       = max(0.00, round($todayGrn - $todaySettled, 2));
            $todayReturns   = round((float)($sretRow['today_returns'] ?? 0), 2);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                $actualTotal = MaskingHelper::maskTotalWithToday($actualTotal, $todayGrn);
                $paidTotal   = MaskingHelper::maskTotalWithToday($paidTotal, $todayPaid);
                $dueTotal    = MaskingHelper::maskTotalWithToday($dueTotal, $todayDue);
                $returnsTot  = MaskingHelper::maskTotalWithToday($returnsTot, $todayReturns);
            }

            foreach ($allItems as &$gi) {
                $tot = (float)$gi['actual_grn_total'];
                $pd  = (float)$gi['paid_amount'];
                $due = (float)$gi['outstanding_due'];
                if ($isSpecial) {
                    $tot = MaskingHelper::maskValue($tot, true, $gi['received_date']);
                    $pd  = MaskingHelper::maskValue($pd, true, $gi['received_date']);
                    $due = MaskingHelper::maskValue($due, true, $gi['received_date']);
                }
                $gi['actual_grn_total'] = round($tot, 2);
                $gi['paid_amount']      = round($pd, 2);
                $gi['outstanding_due']  = round($due, 2);
            }
            unset($gi);

            return [
                'summary' => [
                    'grn_count'           => (int)($grnRow['grn_count'] ?? 0) + (int)($obRow['ob_count'] ?? 0),
                    'total_grn_amount'    => $actualTotal,
                    'total_payments_paid' => $paidTotal,
                    'outstanding_due'     => $dueTotal,
                    'total_returns'       => $returnsTot
                ],
                'grn_count'           => (int)($grnRow['grn_count'] ?? 0) + (int)($obRow['ob_count'] ?? 0),
                'total_grn_amount'    => $actualTotal,
                'total_payments_paid' => $paidTotal,
                'outstanding_due'     => $dueTotal,
                'total_returns'       => $returnsTot,
                'items'               => $allItems
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch purchase summary report: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function getSupplierOutstandingReport(array $filters): array
    {
        try {
            $asOfDate = !empty($filters['date_to']) ? $filters['date_to'] : date('Y-m-d');

            $grnWhere = ["g.status = 'Approved'", "(g.actual_grn_total - g.paid_amount) > 0.001"];
            $obWhere  = ["ob.status = 'posted'", "ob.balance_type = 'owe_supplier'", "(ob.amount - ob.paid_amount) > 0.001"];
            $params   = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $grnWhere[] = "g.branch_id = :b_grn";
                $obWhere[]  = "ob.branch_id = :b_ob";
                $params[':b_grn'] = (int)$filters['branch_id'];
                $params[':b_ob']  = (int)$filters['branch_id'];
            }

            if (!empty($filters['supplier_id'])) {
                $grnWhere[] = "g.supplier_id = :s_grn";
                $obWhere[]  = "ob.supplier_id = :s_ob";
                $params[':s_grn'] = (int)$filters['supplier_id'];
                $params[':s_ob']  = (int)$filters['supplier_id'];
            }

            $params[':as_of_1'] = $asOfDate;
            $params[':as_of_2'] = $asOfDate;
            $params[':as_of_3'] = $asOfDate;
            $params[':as_of_4'] = $asOfDate;
            $params[':as_of_5'] = $asOfDate;
            $params[':as_of_6'] = $asOfDate;
            $params[':as_of_7'] = $asOfDate;
            $params[':as_of_8'] = $asOfDate;

            $grnWhereSql = implode(' AND ', $grnWhere);
            $obWhereSql  = implode(' AND ', $obWhere);

            $rows = Database::fetchAll("
                SELECT 
                    s.id AS supplier_id,
                    s.supplier_code,
                    s.name AS supplier_name,
                    s.phone,
                    COALESCE(SUM(sub.due_amount), 0.00) AS total_payable,
                    COALESCE(SUM(sub.current_amount), 0.00) AS current_amount,
                    COALESCE(SUM(sub.days_1_30), 0.00) AS days_1_30,
                    COALESCE(SUM(sub.days_31_60), 0.00) AS days_31_60,
                    COALESCE(SUM(sub.days_60_plus), 0.00) AS days_60_plus,
                    COALESCE(SUM(sub.purchases), 0.00) AS total_grn_amount,
                    COALESCE(SUM(sub.paid), 0.00) AS total_paid
                FROM (
                    SELECT 
                        g.supplier_id,
                        (g.actual_grn_total - g.paid_amount) AS due_amount,
                        g.actual_grn_total AS purchases,
                        g.paid_amount AS paid,
                        CASE WHEN DATEDIFF(:as_of_1, g.received_date) <= 0 THEN (g.actual_grn_total - g.paid_amount) ELSE 0.00 END AS current_amount,
                        CASE WHEN DATEDIFF(:as_of_2, g.received_date) BETWEEN 1 AND 30 THEN (g.actual_grn_total - g.paid_amount) ELSE 0.00 END AS days_1_30,
                        CASE WHEN DATEDIFF(:as_of_3, g.received_date) BETWEEN 31 AND 60 THEN (g.actual_grn_total - g.paid_amount) ELSE 0.00 END AS days_31_60,
                        CASE WHEN DATEDIFF(:as_of_4, g.received_date) > 60 THEN (g.actual_grn_total - g.paid_amount) ELSE 0.00 END AS days_60_plus
                    FROM grns g
                    WHERE $grnWhereSql

                    UNION ALL

                    SELECT 
                        ob.supplier_id,
                        (ob.amount - ob.paid_amount) AS due_amount,
                        ob.amount AS purchases,
                        ob.paid_amount AS paid,
                        CASE WHEN DATEDIFF(:as_of_5, COALESCE(ob.entry_date, DATE(ob.created_at))) <= 0 THEN (ob.amount - ob.paid_amount) ELSE 0.00 END AS current_amount,
                        CASE WHEN DATEDIFF(:as_of_6, COALESCE(ob.entry_date, DATE(ob.created_at))) BETWEEN 1 AND 30 THEN (ob.amount - ob.paid_amount) ELSE 0.00 END AS days_1_30,
                        CASE WHEN DATEDIFF(:as_of_7, COALESCE(ob.entry_date, DATE(ob.created_at))) BETWEEN 31 AND 60 THEN (ob.amount - ob.paid_amount) ELSE 0.00 END AS days_31_60,
                        CASE WHEN DATEDIFF(:as_of_8, COALESCE(ob.entry_date, DATE(ob.created_at))) > 60 THEN (ob.amount - ob.paid_amount) ELSE 0.00 END AS days_60_plus
                    FROM supplier_opening_balances ob
                    WHERE $obWhereSql
                ) sub
                JOIN suppliers s ON sub.supplier_id = s.id
                WHERE s.deleted_at IS NULL
                GROUP BY s.id, s.name, s.supplier_code, s.phone
                HAVING SUM(sub.due_amount) > 0.001
                ORDER BY SUM(sub.due_amount) DESC
            ", $params);

            // Check unallocated supplier credit notes
            $crWhere = "status = 'active' AND remaining_credit_amount > 0.001";
            $crParams = [];
            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $crWhere .= " AND branch_id = :b_cr";
                $crParams[':b_cr'] = (int)$filters['branch_id'];
            }
            $credits = Database::fetchAll("
                SELECT supplier_id, SUM(remaining_credit_amount) AS total_credit
                FROM supplier_credits
                WHERE {$crWhere}
                GROUP BY supplier_id
            ", $crParams);
            $creditMap = [];
            foreach ($credits as $cr) {
                $creditMap[(int)$cr['supplier_id']] = (float)$cr['total_credit'];
            }

            foreach ($rows as &$r) {
                $supId = (int)$r['supplier_id'];
                $cur = (float)$r['current_amount'];
                $d1  = (float)$r['days_1_30'];
                $d2  = (float)$r['days_31_60'];
                $d3  = (float)$r['days_60_plus'];
                $tot = (float)$r['total_payable'];

                if (!empty($creditMap[$supId])) {
                    $cRem = $creditMap[$supId];
                    if ($d3 > 0) {
                        $deduct = min($d3, $cRem);
                        $d3 -= $deduct;
                        $cRem -= $deduct;
                    }
                    if ($cRem > 0 && $d2 > 0) {
                        $deduct = min($d2, $cRem);
                        $d2 -= $deduct;
                        $cRem -= $deduct;
                    }
                    if ($cRem > 0 && $d1 > 0) {
                        $deduct = min($d1, $cRem);
                        $d1 -= $deduct;
                        $cRem -= $deduct;
                    }
                    if ($cRem > 0 && $cur > 0) {
                        $deduct = min($cur, $cRem);
                        $cur -= $deduct;
                        $cRem -= $deduct;
                    }
                    $tot = max(0.00, $cur + $d1 + $d2 + $d3);
                }

                $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
                if ($isSpecial) {
                    // $cur is today's current portion -> 100% actual unmasked
                    $d1  = MaskingHelper::maskValue($d1, true);
                    $d2  = MaskingHelper::maskValue($d2, true);
                    $d3  = MaskingHelper::maskValue($d3, true);
                    $tot = round($cur + $d1 + $d2 + $d3, 2);
                }

                $r['current_amount']       = round($cur, 2);
                $r['days_1_30']            = round($d1, 2);
                $r['days_31_60']           = round($d2, 2);
                $r['days_60_plus']         = round($d3, 2);
                $r['total_payable']        = round($tot, 2);
                $r['outstanding_balance']  = round($tot, 2);
            }
            unset($r);

            return $rows;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch supplier outstanding report: " . $e->getMessage(), $e);
            return [];
        }
    }

    // =========================================================================
    // 3. INVENTORY REPORTS
    // =========================================================================

    public static function getStockValuationReport(array $filters): array
    {
        try {
            $where = ["pl.remaining_quantity > 0 AND pl.status = 'active' AND p.deleted_at IS NULL AND (p.sku IS NULL OR (p.sku != 'SYS-GIFTCARD' AND p.barcode != 'SYS-GIFTCARD'))"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "pl.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['category_id'])) {
                $where[] = "p.category_id = :category_id";
                $params[':category_id'] = (int)$filters['category_id'];
            }

            if (!empty($filters['brand_id'])) {
                $where[] = "p.brand_id = :brand_id";
                $params[':brand_id'] = (int)$filters['brand_id'];
            }

            $whereSql = implode(' AND ', $where);

            // Fetch itemized remaining product lots valuation with exact lot cost
            $items = Database::fetchAll("
                SELECT 
                    pl.id AS lot_id,
                    COALESCE(NULLIF(pl.lot_number, ''), CONCAT('LOT-', pl.id)) AS lot_number,
                    p.id AS product_id,
                    p.name,
                    p.barcode AS sku,
                    COALESCE(cat.name, 'Uncategorized') AS category_name,
                    COALESCE(brd.name, 'No Brand') AS brand_name,
                    pl.remaining_quantity AS remaining_qty,
                    pl.cost AS unit_cost,
                    (pl.remaining_quantity * pl.cost) AS total_lot_valuation,
                    pl.created_at AS lot_date
                FROM product_lots pl
                JOIN products p ON pl.product_id = p.id
                LEFT JOIN categories cat ON p.category_id = cat.id
                LEFT JOIN brands brd ON p.brand_id = brd.id
                WHERE $whereSql
                ORDER BY p.name ASC, pl.id ASC
            ", $params);

            $totQty = 0.00;
            $totVal = 0.00;

            foreach ($items as &$it) {
                $qty  = (float)$it['remaining_qty'];
                $cost = (float)$it['unit_cost'];
                $val  = (float)$it['total_lot_valuation'];

                $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
                if ($isSpecial) {
                    $lotDate = $it['lot_date'] ?? null;
                    $qty  = MaskingHelper::maskQuantity($qty, true, $lotDate);
                    $cost = MaskingHelper::maskValue($cost, true, $lotDate);
                    $val  = round($qty * $cost, 2);
                }

                $it['remaining_qty']      = $qty;
                $it['unit_cost']          = round($cost, 2);
                $it['total_lot_valuation']= round($val, 2);

                $totQty += $qty;
                $totVal += $val;
            }

            return [
                'items'           => $items,
                'total_qty'       => round($totQty, 2),
                'total_valuation' => round($totVal, 2)
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch stock valuation report: " . $e->getMessage(), $e);
            return ['items' => [], 'total_qty' => 0, 'total_valuation' => 0.00];
        }
    }

    public static function getLowStockReport(array $filters): array
    {
        try {
            $branchId = isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all'
                ? (int)$filters['branch_id'] : 1;

            $rows = Database::fetchAll("
                SELECT 
                    p.id AS product_id,
                    p.name,
                    p.barcode AS sku,
                    COALESCE(c.name, 'Uncategorized') AS category_name,
                    COALESCE(SUM(pl.remaining_quantity), 0.00) AS total_stock,
                    p.low_stock_threshold AS reorder_level
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN product_lots pl ON p.id = pl.product_id AND pl.branch_id = :branch_id AND pl.remaining_quantity > 0 AND pl.status = 'active'
                WHERE p.branch_id = :branch_id AND p.deleted_at IS NULL AND p.status = 'active' AND (p.sku IS NULL OR (p.sku != 'SYS-GIFTCARD' AND p.barcode != 'SYS-GIFTCARD'))
                GROUP BY p.id
                HAVING total_stock <= p.low_stock_threshold
                ORDER BY total_stock ASC
            ", [':branch_id' => $branchId]);

            foreach ($rows as &$r) {
                $stock = (float)$r['total_stock'];
                if (MaskingHelper::isSpecialUser()) {
                    $stock = MaskingHelper::maskQuantity($stock);
                }
                $r['total_stock'] = $stock;
            }

            return $rows;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch low stock report: " . $e->getMessage(), $e);
            return [];
        }
    }

    /**
     * Stock Aging Analysis Report
     * Evaluates products by dormancy / inactivity across:
     * - < 30 days (Fresh) - Green
     * - 30 - 60 days (1-2 Months) - Yellow
     * - 60 - 90 days (2-3 Months) - Orange
     * - 90 - 365 days (3-12 Months) - Red
     * - 365+ days (1+ Year) - Critical Red
     * Identifies historical records for safe deactivation vs permanent deletion.
     */
    public static function getStockAgingReport(array $filters): array
    {
        try {
            $where = ["p.deleted_at IS NULL AND (p.sku IS NULL OR (p.sku != 'SYS-GIFTCARD' AND p.barcode != 'SYS-GIFTCARD'))"];
            $params = [];

            // Branch scoping with unique named PDO parameters
            $lotBranchSub    = "";
            $salesBranchSub  = "";
            $grnBranchSub    = "";
            $ledgerBranchSub = "";
            $adjBranchSub    = "";

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $bId = (int)$filters['branch_id'];
                $where[] = "p.branch_id = :b_prod";
                $lotBranchSub    = " AND branch_id = :b_lot ";
                $salesBranchSub  = " WHERE s.branch_id = :b_sales ";
                $grnBranchSub    = " WHERE g.branch_id = :b_grn ";
                $ledgerBranchSub = " AND branch_id = :b_ledger ";
                $adjBranchSub    = " AND branch_id = :b_adj ";

                $params[':b_prod']   = $bId;
                $params[':b_lot']    = $bId;
                $params[':b_sales']  = $bId;
                $params[':b_grn']    = $bId;
                $params[':b_ledger'] = $bId;
                $params[':b_adj']    = $bId;
            }

            // Category filter
            if (!empty($filters['category_id']) && $filters['category_id'] !== 'all') {
                $where[] = "p.category_id = :category_id";
                $params[':category_id'] = (int)$filters['category_id'];
            }

            // Brand filter
            if (!empty($filters['brand_id']) && $filters['brand_id'] !== 'all') {
                $where[] = "p.brand_id = :brand_id";
                $params[':brand_id'] = (int)$filters['brand_id'];
            }

            // Supplier filter
            if (!empty($filters['supplier_id']) && $filters['supplier_id'] !== 'all') {
                $where[] = "p.supplier_id = :supplier_id";
                $params[':supplier_id'] = (int)$filters['supplier_id'];
            }

            // Product Status filter
            if (!empty($filters['status']) && $filters['status'] !== 'all') {
                $where[] = "p.status = :status";
                $params[':status'] = $filters['status'];
            }

            $whereSql = implode(' AND ', $where);

            $sql = "
                SELECT 
                    p.id,
                    p.barcode,
                    p.sku,
                    p.name,
                    p.status,
                    p.cost,
                    p.selling_price,
                    p.created_at AS product_created_at,
                    p.updated_at AS product_updated_at,
                    COALESCE(cat.name, 'Uncategorized') AS category_name,
                    COALESCE(brd.name, 'No Brand') AS brand_name,
                    COALESCE(sup.name, 'No Supplier') AS supplier_name,
                    COALESCE(lots.stock_qty, 0.00) AS stock_qty,
                    COALESCE(lots.stock_valuation, 0.00) AS stock_valuation,
                    lots.oldest_lot_date,
                    lots.newest_lot_date,
                    sales_agg.last_sale_date,
                    COALESCE(sales_agg.sale_count, 0) AS sale_count,
                    grn_agg.last_grn_date,
                    COALESCE(grn_agg.grn_count, 0) AS grn_count,
                    ledger_agg.last_movement_date,
                    COALESCE(ledger_agg.ledger_count, 0) AS ledger_count,
                    COALESCE(adj_agg.adj_count, 0) AS adj_count
                FROM products p
                LEFT JOIN categories cat ON p.category_id = cat.id
                LEFT JOIN brands brd ON p.brand_id = brd.id
                LEFT JOIN suppliers sup ON p.supplier_id = sup.id
                LEFT JOIN (
                    SELECT 
                        product_id,
                        SUM(remaining_quantity) AS stock_qty,
                        SUM(remaining_quantity * cost) AS stock_valuation,
                        MIN(created_at) AS oldest_lot_date,
                        MAX(created_at) AS newest_lot_date
                    FROM product_lots
                    WHERE status = 'active' $lotBranchSub
                    GROUP BY product_id
                ) lots ON p.id = lots.product_id
                LEFT JOIN (
                    SELECT 
                        si.product_id,
                        MAX(s.created_at) AS last_sale_date,
                        COUNT(si.id) AS sale_count
                    FROM sale_items si
                    JOIN sales s ON si.sale_id = s.id
                    $salesBranchSub
                    GROUP BY si.product_id
                ) sales_agg ON p.id = sales_agg.product_id
                LEFT JOIN (
                    SELECT 
                        gi.product_id,
                        MAX(g.created_at) AS last_grn_date,
                        COUNT(gi.id) AS grn_count
                    FROM grn_items gi
                    JOIN grns g ON gi.grn_id = g.id
                    $grnBranchSub
                    GROUP BY gi.product_id
                ) grn_agg ON p.id = grn_agg.product_id
                LEFT JOIN (
                    SELECT 
                        product_id,
                        MAX(created_at) AS last_movement_date,
                        COUNT(id) AS ledger_count
                    FROM stock_ledger
                    WHERE 1=1 $ledgerBranchSub
                    GROUP BY product_id
                ) ledger_agg ON p.id = ledger_agg.product_id
                LEFT JOIN (
                    SELECT 
                        product_id,
                        COUNT(id) AS adj_count
                    FROM stock_adjustments
                    WHERE 1=1 $adjBranchSub
                    GROUP BY product_id
                ) adj_agg ON p.id = adj_agg.product_id
                WHERE $whereSql
                ORDER BY p.name ASC
            ";

            $rows = Database::fetchAll($sql, $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();

            $tierSummary = [
                '0_30'     => ['key' => '0_30',     'label' => '< 30 days (Fresh)',     'color' => '#16a34a', 'bg' => '#dcfce7', 'count' => 0, 'stock_qty' => 0.00, 'valuation' => 0.00],
                '31_60'    => ['key' => '31_60',    'label' => '30–60 days (Normal)',   'color' => '#d97706', 'bg' => '#fef3c7', 'count' => 0, 'stock_qty' => 0.00, 'valuation' => 0.00],
                '61_90'    => ['key' => '61_90',    'label' => '60–90 days (Aging)',    'color' => '#ea580c', 'bg' => '#ffedd5', 'count' => 0, 'stock_qty' => 0.00, 'valuation' => 0.00],
                '91_365'   => ['key' => '91_365',   'label' => '90–365 days (Old)',     'color' => '#dc2626', 'bg' => '#fee2e2', 'count' => 0, 'stock_qty' => 0.00, 'valuation' => 0.00],
                '365_plus' => ['key' => '365_plus', 'label' => '365+ days (Critical)',  'color' => '#991b1b', 'bg' => '#fef2f2', 'count' => 0, 'stock_qty' => 0.00, 'valuation' => 0.00]
            ];

            $totalProducts = 0;
            $totalStockQty = 0.00;
            $totalValuation = 0.00;
            $hasHistoryCount = 0;
            $zeroHistoryCount = 0;

            $items = [];
            $nowTime = time();

            foreach ($rows as $r) {
                $pid = (int)$r['id'];

                // Determine last activity timestamp
                $dates = array_filter([
                    $r['last_sale_date'],
                    $r['last_movement_date'],
                    $r['last_grn_date'],
                    $r['newest_lot_date'],
                    $r['product_updated_at'],
                    $r['product_created_at']
                ]);

                $lastActivity = !empty($dates) ? max($dates) : $r['product_created_at'];
                $lastActivityTs = strtotime($lastActivity ?: 'now');
                $inactiveDays = max(0, (int)floor(($nowTime - $lastActivityTs) / 86400));

                // Assign Aging Tier & Color Group
                if ($inactiveDays <= 30) {
                    $tierKey = '0_30';
                    $tierTitle = '< 30 Days (Fresh)';
                    $colorGroup = 'green';
                } elseif ($inactiveDays <= 60) {
                    $tierKey = '31_60';
                    $tierTitle = '30–60 Days (Normal)';
                    $colorGroup = 'yellow';
                } elseif ($inactiveDays <= 90) {
                    $tierKey = '61_90';
                    $tierTitle = '60–90 Days (Aging)';
                    $colorGroup = 'orange';
                } elseif ($inactiveDays <= 365) {
                    $tierKey = '91_365';
                    $tierTitle = '90–365 Days (Old)';
                    $colorGroup = 'red';
                } else {
                    $tierKey = '365_plus';
                    $tierTitle = '365+ Days (Critical)';
                    $colorGroup = 'critical';
                }

                // Check historical records
                $histSum = (int)$r['sale_count'] + (int)$r['grn_count'] + (int)$r['ledger_count'] + (int)$r['adj_count'];
                $qty = (float)$r['stock_qty'];
                $val = (float)$r['stock_valuation'];
                $cost = (float)$r['cost'];
                $sellingPrice = (float)$r['selling_price'];

                $hasHistory = ($histSum > 0) || ($qty > 0);

                if ($hasHistory) {
                    $hasHistoryCount++;
                } else {
                    $zeroHistoryCount++;
                }

                // Masking for special user
                if ($isSpecial) {
                    $qty = MaskingHelper::maskQuantity($qty, true, $lastActivity);
                    $val = MaskingHelper::maskValue($val, true, $lastActivity);
                    $cost = MaskingHelper::maskValue($cost, true, $lastActivity);
                    $sellingPrice = MaskingHelper::maskValue($sellingPrice, true, $lastActivity);
                }

                $tierSummary[$tierKey]['count']++;
                $tierSummary[$tierKey]['stock_qty'] += $qty;
                $tierSummary[$tierKey]['valuation'] += $val;

                $totalProducts++;
                $totalStockQty += $qty;
                $totalValuation += $val;

                $items[] = [
                    'product_id'        => $pid,
                    'name'              => $r['name'],
                    'barcode'           => $r['barcode'],
                    'sku'               => $r['sku'] ?: $r['barcode'],
                    'status'            => $r['status'],
                    'category_name'     => $r['category_name'],
                    'brand_name'        => $r['brand_name'],
                    'supplier_name'     => $r['supplier_name'],
                    'cost'              => round($cost, 2),
                    'selling_price'     => round($sellingPrice, 2),
                    'stock_qty'         => round($qty, 2),
                    'stock_valuation'   => round($val, 2),
                    'last_sale_date'    => $r['last_sale_date'] ? date('Y-m-d', strtotime($r['last_sale_date'])) : null,
                    'last_activity_date'=> $lastActivity ? date('Y-m-d', strtotime($lastActivity)) : null,
                    'inactive_days'     => $inactiveDays,
                    'tier_key'          => $tierKey,
                    'tier_title'        => $tierTitle,
                    'color_group'       => $colorGroup,
                    'badge_color'       => $tierSummary[$tierKey]['color'],
                    'badge_bg'          => $tierSummary[$tierKey]['bg'],
                    'has_history'       => $hasHistory,
                    'sale_count'        => (int)$r['sale_count'],
                    'ledger_count'      => (int)$r['ledger_count'],
                    'can_delete'        => !$hasHistory
                ];
            }

            // Calculate percentage share for visual bars
            foreach ($tierSummary as &$ts) {
                $ts['stock_qty'] = round($ts['stock_qty'], 2);
                $ts['valuation'] = round($ts['valuation'], 2);
                $ts['percentage'] = $totalProducts > 0 ? round(($ts['count'] / $totalProducts) * 100, 1) : 0;
            }
            unset($ts);

            // Optional client-requested tier filter
            if (!empty($filters['tier']) && $filters['tier'] !== 'all') {
                $requestedTier = $filters['tier'];
                $items = array_values(array_filter($items, function($it) use ($requestedTier) {
                    return $it['tier_key'] === $requestedTier;
                }));
            }

            // Optional history filter
            if (!empty($filters['has_history']) && $filters['has_history'] !== 'all') {
                $wantHist = ($filters['has_history'] === 'yes');
                $items = array_values(array_filter($items, function($it) use ($wantHist) {
                    return $it['has_history'] === $wantHist;
                }));
            }

            // Default sort: highest inactivity days first (oldest/dead stock on top)
            $sortBy = $filters['sort_by'] ?? 'inactive_days_desc';
            usort($items, function($a, $b) use ($sortBy) {
                if ($sortBy === 'inactive_days_asc') {
                    return $a['inactive_days'] <=> $b['inactive_days'];
                } elseif ($sortBy === 'stock_qty_desc') {
                    return $b['stock_qty'] <=> $a['stock_qty'];
                } elseif ($sortBy === 'valuation_desc') {
                    return $b['stock_valuation'] <=> $a['stock_valuation'];
                } elseif ($sortBy === 'name_asc') {
                    return strcasecmp($a['name'], $b['name']);
                }
                return $b['inactive_days'] <=> $a['inactive_days'];
            });

            return [
                'summary' => [
                    'total_products'     => $totalProducts,
                    'total_stock_qty'    => round($totalStockQty, 2),
                    'total_valuation'    => round($totalValuation, 2),
                    'has_history_count'  => $hasHistoryCount,
                    'zero_history_count' => $zeroHistoryCount,
                    'tiers'              => array_values($tierSummary)
                ],
                'items' => $items
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to generate stock aging report: " . $e->getMessage(), $e);
            return [
                'summary' => [
                    'total_products' => 0, 'total_stock_qty' => 0.00, 'total_valuation' => 0.00,
                    'has_history_count' => 0, 'zero_history_count' => 0, 'tiers' => []
                ],
                'items' => []
            ];
        }
    }

    /**
     * Safely resolve an aging product:
     * - If it has historical records: Deactivates product (status = 'inactive')
     * - If it has NO historical records: Completely deletes record from database
     */
    public static function retireStockAgingProduct(int $productId, int $userId): array
    {
        try {
            $product = Database::fetchOne("SELECT * FROM products WHERE id = :id AND deleted_at IS NULL", [':id' => $productId]);
            if (!$product) {
                return ['success' => false, 'message' => 'Product record not found or already deleted.'];
            }

            // Comprehensive check for historical references
            $hasSaleItems = (bool)Database::fetchOne("SELECT 1 FROM sale_items WHERE product_id = :id LIMIT 1", [':id' => $productId]);
            $hasGrnItems  = (bool)Database::fetchOne("SELECT 1 FROM grn_items WHERE product_id = :id LIMIT 1", [':id' => $productId]);
            $hasLedger    = (bool)Database::fetchOne("SELECT 1 FROM stock_ledger WHERE product_id = :id LIMIT 1", [':id' => $productId]);
            $hasReturns   = (bool)Database::fetchOne("SELECT 1 FROM sales_return_items WHERE product_id = :id LIMIT 1", [':id' => $productId]);
            $hasSuppRet   = (bool)Database::fetchOne("SELECT 1 FROM supplier_return_items WHERE product_id = :id LIMIT 1", [':id' => $productId]);
            $hasAdj       = (bool)Database::fetchOne("SELECT 1 FROM stock_adjustments WHERE product_id = :id LIMIT 1", [':id' => $productId]);
            $hasTransfers = (bool)Database::fetchOne("SELECT 1 FROM stock_transfer_items WHERE product_id = :id LIMIT 1", [':id' => $productId]);
            $hasLots      = (bool)Database::fetchOne("SELECT 1 FROM product_lots WHERE product_id = :id AND (initial_quantity > 0 OR remaining_quantity > 0) LIMIT 1", [':id' => $productId]);

            $hasHistory = $hasSaleItems || $hasGrnItems || $hasLedger || $hasReturns || $hasSuppRet || $hasAdj || $hasTransfers || $hasLots;

            $db = Database::getInstance()->getConnection();

            if ($hasHistory) {
                // Has historical records: Deactivate safely
                $stmt = $db->prepare("UPDATE products SET status = 'inactive', updated_at = NOW() WHERE id = :id");
                $stmt->execute([':id' => $productId]);

                Audit::log('PRODUCT_AGING_DEACTIVATED', 'products', (string)$productId, [
                    'status' => $product['status']
                ], [
                    'status'  => 'inactive',
                    'reason'  => 'Stock Aging resolution: Deactivated because historical transactions exist',
                    'user_id' => $userId
                ]);

                return [
                    'success' => true,
                    'status'  => 'success',
                    'action'  => 'deactivated',
                    'product_id' => $productId,
                    'message' => "Product '{$product['name']}' has historical transaction records (sales/movements). It was safely DEACTIVATED to preserve accounting & audit integrity."
                ];
            } else {
                // Zero historical records: Completely delete from database
                $db->beginTransaction();

                $db->prepare("DELETE FROM branch_inventory WHERE product_id = :id")->execute([':id' => $productId]);
                $db->prepare("DELETE FROM product_lots WHERE product_id = :id")->execute([':id' => $productId]);
                $db->prepare("DELETE FROM products WHERE id = :id")->execute([':id' => $productId]);

                $db->commit();

                Audit::log('PRODUCT_AGING_DELETED', 'products', (string)$productId, $product, [
                    'deleted_by' => $userId,
                    'reason'     => 'Stock Aging resolution: Permanently deleted because product had zero historical records'
                ]);

                return [
                    'success' => true,
                    'status'  => 'success',
                    'action'  => 'deleted',
                    'product_id' => $productId,
                    'message' => "Product '{$product['name']}' had zero historical transactions. It has been PERMANENTLY DELETED from the database."
                ];
            }
        } catch (Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to retire aging product #{$productId}: " . $e->getMessage(), $e);
            return ['success' => false, 'status' => 'error', 'message' => 'Error resolving product: ' . $e->getMessage()];
        }
    }

    /**
     * Bulk resolve aging products:
     * Deactivates those with history, and permanently deletes those with zero history.
     */
    public static function bulkRetireStockAgingProducts(array $productIds, int $userId): array
    {
        $deactivated = 0;
        $deleted = 0;
        $failed = 0;
        $errors = [];

        foreach ($productIds as $pid) {
            $res = self::retireStockAgingProduct((int)$pid, $userId);
            if (!empty($res['success'])) {
                if ($res['action'] === 'deactivated') {
                    $deactivated++;
                } else {
                    $deleted++;
                }
            } else {
                $failed++;
                $errors[] = "ID #$pid: " . ($res['message'] ?? 'Failed');
            }
        }

        return [
            'success'     => true,
            'status'      => 'success',
            'deactivated' => $deactivated,
            'deleted'     => $deleted,
            'failed'      => $failed,
            'errors'      => $errors,
            'message'     => "Aging Resolution Complete: {$deactivated} deactivated (had history), {$deleted} permanently deleted (zero history)" . ($failed > 0 ? ", {$failed} failed." : ".")
        ];
    }

    // =========================================================================
    // 4. ACCOUNTING FINANCIAL STATEMENTS (Directly from Journal Entries/Lines)
    // =========================================================================

    public static function getTrialBalance(array $filters): array
    {
        try {
            $where = ["je.posting_status IN ('posted', 'reversed')"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "je.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = "je.entry_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    coa.id AS account_id,
                    coa.account_code,
                    coa.account_name,
                    coa.account_type,
                    SUM(jl.debit) AS total_debit,
                    SUM(jl.credit) AS total_credit
                FROM journal_lines jl
                JOIN journal_entries je ON jl.journal_entry_id = je.id
                JOIN chart_of_accounts coa ON jl.account_id = coa.id
                WHERE $whereSql
                GROUP BY coa.id
                ORDER BY coa.account_code ASC
            ", $params);

            $sumDebit = 0.00;
            $sumCredit = 0.00;
            $accounts = [];

            foreach ($rows as $r) {
                $d = round((float)$r['total_debit'], 2);
                $c = round((float)$r['total_credit'], 2);

                $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
                if ($isSpecial) {
                    $d = MaskingHelper::maskValue($d, true);
                    $c = MaskingHelper::maskValue($c, true);
                }

                $net = round($d - $c, 2);
                $balDebit = ($net > 0.001) ? $net : 0.00;
                $balCredit = ($net < -0.001) ? abs($net) : 0.00;

                $accounts[] = [
                    'account_id'   => $r['account_id'],
                    'account_code' => $r['account_code'],
                    'account_name' => $r['account_name'],
                    'account_type' => $r['account_type'],
                    'debit'        => $balDebit,
                    'credit'       => $balCredit,
                    'net_balance'  => $net
                ];

                $sumDebit += $balDebit;
                $sumCredit += $balCredit;
            }

            return [
                'accounts'     => $accounts,
                'total_debit'  => round($sumDebit, 2),
                'total_credit' => round($sumCredit, 2),
                'is_balanced'  => abs($sumDebit - $sumCredit) < 0.01
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to generate Trial Balance: " . $e->getMessage(), $e);
            return ['accounts' => [], 'total_debit' => 0, 'total_credit' => 0, 'is_balanced' => true];
        }
    }

    public static function getProfitAndLoss(array $filters): array
    {
        try {
            $where = ["je.posting_status IN ('posted', 'reversed')"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "je.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "je.entry_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = "je.entry_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            $whereSql = implode(' AND ', $where);

            $todayDate = MaskingHelper::getTodayDate(isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int)$filters['branch_id'] : null);
            $params[':today_date1'] = $todayDate;
            $params[':today_date2'] = $todayDate;

            // Fetch income and expense account movement totals
            $rows = Database::fetchAll("
                SELECT 
                    coa.account_code,
                    coa.account_name,
                    coa.account_type,
                    SUM(jl.debit) AS total_debit,
                    SUM(jl.credit) AS total_credit,
                    SUM(CASE WHEN je.entry_date = :today_date1 THEN jl.debit ELSE 0.00 END) AS today_debit,
                    SUM(CASE WHEN je.entry_date = :today_date2 THEN jl.credit ELSE 0.00 END) AS today_credit
                FROM journal_lines jl
                JOIN journal_entries je ON jl.journal_entry_id = je.id
                JOIN chart_of_accounts coa ON jl.account_id = coa.id
                WHERE $whereSql AND coa.account_type IN ('income', 'expense')
                GROUP BY coa.id
                ORDER BY coa.account_code ASC
            ", $params);

            $salesRevenue      = 0.00;
            $todaySalesRevenue = 0.00;
            $otherIncome       = 0.00;
            $todayOtherIncome  = 0.00;
            $salesReturns      = 0.00;
            $todaySalesReturns = 0.00;
            $cogs              = 0.00;
            $todayCogs         = 0.00;
            $expenses          = [];
            $totalExpenses     = 0.00;
            $todayExpenses     = 0.00;

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();

            foreach ($rows as $r) {
                $code = $r['account_code'];
                $type = $r['account_type'];
                $debit = (float)$r['total_debit'];
                $credit = (float)$r['total_credit'];
                $tDebit = (float)$r['today_debit'];
                $tCredit = (float)$r['today_credit'];

                if ($type === 'income') {
                    if ($code === '4010') {
                        $salesRevenue      += ($credit - $debit);
                        $todaySalesRevenue += ($tCredit - $tDebit);
                    } elseif ($code === '4020') { // Sales returns contra-revenue
                        $salesReturns      += ($debit - $credit);
                        $todaySalesReturns += ($tDebit - $tCredit);
                    } else {
                        $otherIncome      += ($credit - $debit);
                        $todayOtherIncome += ($tCredit - $tDebit);
                    }
                } elseif ($type === 'expense') {
                    $netExp = ($debit - $credit);
                    $tExp   = ($tDebit - $tCredit);
                    if ($code === '5010') {
                        $cogs      += $netExp;
                        $todayCogs += $tExp;
                    } else {
                        $totalExpenses += $netExp;
                        $todayExpenses += $tExp;
                        $expAmt = $isSpecial ? MaskingHelper::maskTotalWithToday($netExp, $tExp) : $netExp;
                        $expenses[] = [
                            'account_code' => $code,
                            'account_name' => $r['account_name'],
                            'amount'       => round($expAmt, 2)
                        ];
                    }
                }
            }

            $salesRevenue = round($salesRevenue, 2);
            $otherIncome  = round($otherIncome, 2);
            $salesReturns = round($salesReturns, 2);
            $netRevenue   = round($salesRevenue - $salesReturns, 2);
            $cogs         = round($cogs, 2);
            $grossProfit  = round($netRevenue - $cogs, 2);
            $totalExpenses= round($totalExpenses, 2);
            $netProfit    = round($grossProfit + $otherIncome - $totalExpenses, 2);

            if ($isSpecial) {
                $salesRevenue = MaskingHelper::maskTotalWithToday($salesRevenue, $todaySalesRevenue);
                $otherIncome  = MaskingHelper::maskTotalWithToday($otherIncome, $todayOtherIncome);
                $salesReturns = MaskingHelper::maskTotalWithToday($salesReturns, $todaySalesReturns);
                $netRevenue   = round($salesRevenue - $salesReturns, 2);
                $cogs         = MaskingHelper::maskTotalWithToday($cogs, $todayCogs);
                $grossProfit  = round($netRevenue - $cogs, 2);
                $totalExpenses= MaskingHelper::maskTotalWithToday($totalExpenses, $todayExpenses);
                $netProfit    = round($grossProfit + $otherIncome - $totalExpenses, 2);
            }

            return [
                'gross_sales'     => $salesRevenue,
                'other_income'    => $otherIncome,
                'sales_returns'   => $salesReturns,
                'net_revenue'     => $netRevenue,
                'net_sales'       => $netRevenue,
                'cogs'            => $cogs,
                'gross_profit'    => $grossProfit,
                'operating_expenses' => $expenses,
                'total_expenses'  => $totalExpenses,
                'net_profit'      => $netProfit
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to generate P&L: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function getBalanceSheet(array $filters): array
    {
        try {
            $where = ["je.posting_status IN ('posted', 'reversed')"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "je.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = "je.entry_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    coa.account_code,
                    coa.account_name,
                    coa.account_type,
                    SUM(jl.debit) AS total_debit,
                    SUM(jl.credit) AS total_credit
                FROM journal_lines jl
                JOIN journal_entries je ON jl.journal_entry_id = je.id
                JOIN chart_of_accounts coa ON jl.account_id = coa.id
                WHERE $whereSql AND coa.account_type IN ('asset', 'liability', 'equity')
                GROUP BY coa.id
                ORDER BY coa.account_code ASC
            ", $params);

            $assets = [];
            $liabilities = [];
            $equity = [];

            $totalAssets = 0.00;
            $totalLiabilities = 0.00;
            $totalEquity = 0.00;

            foreach ($rows as $r) {
                $code  = $r['account_code'];
                $type  = $r['account_type'];
                $debit = (float)$r['total_debit'];
                $credit = (float)$r['total_credit'];

                // Operational bank accounts (codes starting with 102 except structural parent 1020) stay REAL
                $isBankAccount = ($code !== '1020' && (strpos($code, '102') === 0 || (stripos($r['account_name'], 'bank') !== false && strpos($code, '10') === 0)));

                $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
                if ($type === 'asset') {
                    $net = round($debit - $credit, 2);
                    if ($isSpecial && !$isBankAccount) {
                        $net = MaskingHelper::maskValue($net);
                    }
                    $totalAssets += (is_numeric($net) ? $net : 0);
                    $assets[] = ['account_code' => $code, 'account_name' => $r['account_name'], 'balance' => $net];
                } elseif ($type === 'liability') {
                    $net = round($credit - $debit, 2);
                    if ($isSpecial) {
                        $net = MaskingHelper::maskValue($net);
                    }
                    $totalLiabilities += (is_numeric($net) ? $net : 0);
                    $liabilities[] = ['account_code' => $code, 'account_name' => $r['account_name'], 'balance' => $net];
                } elseif ($type === 'equity') {
                    $net = round($credit - $debit, 2);
                    if ($isSpecial) {
                        $net = MaskingHelper::maskValue($net);
                    }
                    $totalEquity += (is_numeric($net) ? $net : 0);
                    $equity[] = ['account_code' => $code, 'account_name' => $r['account_name'], 'balance' => $net];
                }
            }

            // Calculate Net Profit from P&L to include in Equity (Retained Earnings)
            $pnl = self::getProfitAndLoss($filters);
            $netProfit = (float)($pnl['net_profit'] ?? 0.00);

            $totalAssets                = round($totalAssets, 2);
            $totalLiabilities            = round($totalLiabilities, 2);
            $totalEquity                = round($totalEquity + $netProfit, 2);
            $totalLiabEquity            = round($totalLiabilities + $totalEquity, 2);

            return [
                'assets'                      => ['accounts' => $assets, 'total' => $totalAssets],
                'liabilities'                 => ['accounts' => $liabilities, 'total' => $totalLiabilities],
                'equity'                      => ['accounts' => $equity, 'total' => $totalEquity],
                'retained_earnings'          => round($netProfit, 2),
                'total_liabilities_and_equity'=> $totalLiabEquity,
                'is_balanced'                 => abs($totalAssets - $totalLiabEquity) < 0.01
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to generate Balance Sheet: " . $e->getMessage(), $e);
            return [];
        }
    }

    // =========================================================================
    // 5. KPI DASHBOARD
    // =========================================================================

    public static function getKPIPerformance(array $filters): array
    {
        try {
            $salesSummary  = self::getSalesSummary($filters);
            $purchSummary  = self::getPurchaseSummary($filters);
            $stockVal      = self::getStockValuationReport($filters);
            $lowStock      = self::getLowStockReport($filters);
            $supOut        = self::getSupplierOutstandingReport($filters);
            $pnl           = self::getProfitAndLoss($filters);
            $bs            = self::getBalanceSheet($filters);
            $tb            = self::getTrialBalance($filters);

            // Compute total supplier outstanding
            $totalSupDue = 0.00;
            foreach ($supOut as $so) {
                $totalSupDue += (float)($so['outstanding_balance'] ?? 0);
            }

            return [
                'sales' => [
                    'gross_sales'     => $salesSummary['gross_sales'] ?? 0.00,
                    'net_sales'       => $salesSummary['net_sales'] ?? 0.00,
                    'total_discounts' => $salesSummary['total_discounts'] ?? 0.00,
                    'cogs'            => $salesSummary['cogs'] ?? 0.00,
                    'gross_profit'    => $salesSummary['gross_profit'] ?? 0.00,
                    'profit_margin'   => $salesSummary['profit_margin'] ?? 0.00,
                    'invoice_count'   => $salesSummary['invoice_count'] ?? 0,
                ],
                'inventory' => [
                    'total_valuation' => $stockVal['total_valuation'] ?? 0.00,
                    'total_qty'       => $stockVal['total_qty'] ?? 0,
                    'low_stock_count' => count($lowStock)
                ],
                'purchases' => [
                    'total_grn'                  => $purchSummary['total_grn_amount'] ?? 0.00,
                    'total_supplier_outstanding' => $totalSupDue,
                    'supplier_count'             => count($supOut)
                ],
                'financials' => [
                    'net_profit'             => $pnl['net_profit'] ?? 0.00,
                    'trial_balance_balanced' => $tb['is_balanced'] ?? true,
                    'balance_sheet_balanced' => $bs['is_balanced'] ?? true
                ]
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to generate KPI performance dashboard: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function getCustomerOutstandingReport(array $filters): array
    {
        try {
            $asOfDate = !empty($filters['date_to']) ? $filters['date_to'] : date('Y-m-d');

            $where = ["c.credit_balance > 0.001", "c.deleted_at IS NULL"];
            $params = [];

            if (!empty($filters['customer_id'])) {
                $where[] = "c.id = :customer_id";
                $params[':customer_id'] = (int)$filters['customer_id'];
            }

            $whereSql = implode(' AND ', $where);

            $customers = Database::fetchAll("
                SELECT 
                    c.id AS customer_id,
                    c.customer_code,
                    c.name AS customer_name,
                    c.phone,
                    c.credit_balance AS total_receivable
                FROM customers c
                WHERE $whereSql
                ORDER BY c.credit_balance DESC
            ", $params);

            // Fetch recent debit ledger transactions in batch to prevent N+1 queries
            $custIds = array_column($customers, 'customer_id');
            $chargesByCustomer = [];

            if (!empty($custIds)) {
                $inCust = implode(',', array_map('intval', $custIds));
                $allCharges = Database::fetchAll("
                    SELECT customer_id, amount_due, created_at
                    FROM customer_credit_ledger
                    WHERE customer_id IN ({$inCust})
                      AND transaction_type IN ('credit_sale', 'opening_balance', 'adjustment', 'cheque_return')
                      AND amount_due > 0.001
                    ORDER BY created_at DESC, id DESC
                ");
                foreach ($allCharges as $chg) {
                    $chargesByCustomer[(int)$chg['customer_id']][] = $chg;
                }
            }

            $totalCurrent    = 0.00;
            $totalDays1_30   = 0.00;
            $totalDays31_60  = 0.00;
            $totalDays60Plus = 0.00;
            $totalOutstanding= 0.00;

            foreach ($customers as &$c) {
                $debt = (float)$c['total_receivable'];
                $debtToAllocate = $debt;
                $cur = 0.00;
                $d1  = 0.00;
                $d2  = 0.00;
                $d3  = 0.00;

                $cCharges = $chargesByCustomer[(int)$c['customer_id']] ?? [];
                foreach ($cCharges as $chg) {
                    if ($debtToAllocate <= 0.001) break;
                    $amt = min($debtToAllocate, (float)$chg['amount_due']);
                    $debtToAllocate -= $amt;

                    $days = floor((strtotime($asOfDate) - strtotime(date('Y-m-d', strtotime($chg['created_at'])))) / 86400);
                    if ($days <= 0) {
                        $cur += $amt;
                    } elseif ($days <= 30) {
                        $d1 += $amt;
                    } elseif ($days <= 60) {
                        $d2 += $amt;
                    } else {
                        $d3 += $amt;
                    }
                }

                // If any historical debt remains unallocated, it belongs to 60+ days bucket
                if ($debtToAllocate > 0.001) {
                    $d3 += $debtToAllocate;
                }

                $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
                if ($isSpecial) {
                    // $cur is today's current receivables -> 100% actual unmasked
                    $d1   = MaskingHelper::maskValue($d1, true);
                    $d2   = MaskingHelper::maskValue($d2, true);
                    $d3   = MaskingHelper::maskValue($d3, true);
                    $debt = round($cur + $d1 + $d2 + $d3, 2);
                }

                $c['current_amount']       = round($cur, 2);
                $c['days_1_30']            = round($d1, 2);
                $c['days_31_60']           = round($d2, 2);
                $c['days_60_plus']         = round($d3, 2);
                $c['total_receivable']     = round($debt, 2);
                $c['outstanding_balance']  = round($debt, 2);

                $totalCurrent    += $cur;
                $totalDays1_30   += $d1;
                $totalDays31_60  += $d2;
                $totalDays60Plus += $d3;
                $totalOutstanding+= $debt;
            }
            unset($c);

            return [
                'customers'          => $customers,
                'total_current'      => round($totalCurrent, 2),
                'total_days_1_30'    => round($totalDays1_30, 2),
                'total_days_31_60'   => round($totalDays31_60, 2),
                'total_days_60_plus' => round($totalDays60Plus, 2),
                'total_outstanding'  => round($totalOutstanding, 2)
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch customer outstanding report: " . $e->getMessage(), $e);
            return ['customers' => [], 'total_outstanding' => 0.00];
        }
    }

    public static function getDamagedStockReport(array $filters): array
    {
        try {
            $where = ["ds.status = 'active'", "p.deleted_at IS NULL"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "ds.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    ds.id,
                    b.name AS branch_name,
                    p.name AS product_name,
                    p.barcode AS sku,
                    ds.stock_type,
                    ds.quantity,
                    ds.cost,
                    (ds.quantity * ds.cost) AS total_cost_loss,
                    ds.reason,
                    ds.created_at AS logged_date
                FROM damaged_stock ds
                JOIN products p ON ds.product_id = p.id
                JOIN branches b ON ds.branch_id = b.id
                WHERE $whereSql
                ORDER BY ds.created_at DESC, ds.id DESC
            ", $params);

            $totalQty = 0.00;
            $totalLoss = 0.00;

            foreach ($rows as &$r) {
                $q = (float)$r['quantity'];
                $c = (float)$r['cost'];
                $l = (float)$r['total_cost_loss'];

                if (MaskingHelper::isSpecialUser()) {
                    $q = MaskingHelper::maskQuantity($q);
                    $c = MaskingHelper::maskValue($c);
                    $l = MaskingHelper::maskValue($l);
                }

                $r['quantity']        = round($q, 2);
                $r['cost']            = round($c, 2);
                $r['total_cost_loss'] = round($l, 2);

                $totalQty += $q;
                $totalLoss += $l;
            }

            return [
                'items'      => $rows,
                'total_qty'  => round($totalQty, 2),
                'total_loss' => round($totalLoss, 2)
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch damaged stock report: " . $e->getMessage(), $e);
            return ['items' => [], 'total_qty' => 0, 'total_loss' => 0.00];
        }
    }

    public static function getInTransitStockReport(array $filters): array
    {
        try {
            $rows = Database::fetchAll("
                SELECT 
                    st.id AS transfer_id,
                    st.transfer_number,
                    fb.name AS from_branch,
                    tb.name AS to_branch,
                    p.name AS product_name,
                    p.barcode AS sku,
                    sti.quantity,
                    sti.cost AS unit_cost,
                    (sti.quantity * sti.cost) AS transfer_value,
                    st.sent_at
                FROM stock_transfers st
                JOIN stock_transfer_items sti ON st.id = sti.transfer_id
                JOIN products p ON sti.product_id = p.id
                JOIN branches fb ON st.from_branch_id = fb.id
                JOIN branches tb ON st.to_branch_id = tb.id
                WHERE st.status = 'sent' AND p.deleted_at IS NULL
                ORDER BY st.sent_at DESC, st.id DESC
            ");

            $totalVal = 0.00;
            foreach ($rows as &$r) {
                $v = (float)$r['transfer_value'];
                if (MaskingHelper::isSpecialUser()) {
                    $v = MaskingHelper::maskValue($v);
                }
                $r['transfer_value'] = round($v, 2);
                $totalVal += $v;
            }

            return [
                'items'       => $rows,
                'total_value' => round($totalVal, 2)
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch in-transit stock report: " . $e->getMessage(), $e);
            return ['items' => [], 'total_value' => 0.00];
        }
    }

    public static function getPettyCashRegisterReport(array $filters): array
    {
        try {
            $pcAccId = Accounting::getAccountIdByCode(Accounting::CODE_PETTY_CASH);
            if (!$pcAccId) {
                return ['items' => []];
            }

            $where = [
                "jl.account_id = :acc_id",
                "je.posting_status IN ('posted', 'reversed')"
            ];
            $params = [':acc_id' => $pcAccId];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "je.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "je.entry_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = "je.entry_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            if (!empty($filters['search'])) {
                $searchTerm = '%' . trim($filters['search']) . '%';
                $where[] = "(je.entry_number LIKE :s1 OR je.description LIKE :s2 OR jl.memo LIKE :s3 OR b.name LIKE :s4)";
                $params[':s1'] = $searchTerm;
                $params[':s2'] = $searchTerm;
                $params[':s3'] = $searchTerm;
                $params[':s4'] = $searchTerm;
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    je.entry_number AS id,
                    b.name AS branch_name,
                    CASE WHEN jl.debit > 0 THEN 'deposit' ELSE 'expense' END AS movement_type,
                    GREATEST(jl.debit, jl.credit) AS amount,
                    CONCAT(je.description, CASE WHEN jl.memo IS NOT NULL AND jl.memo != '' THEN CONCAT(' (', jl.memo, ')') ELSE '' END) AS reason,
                    je.created_at
                FROM journal_lines jl
                JOIN journal_entries je ON jl.journal_entry_id = je.id
                JOIN branches b ON je.branch_id = b.id
                WHERE $whereSql
                ORDER BY je.entry_date DESC, je.id DESC
                LIMIT 200
            ", $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                foreach ($rows as &$r) {
                    $r['amount'] = MaskingHelper::maskValue((float)$r['amount'], true);
                }
            }

            return ['items' => $rows];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch petty cash register report: " . $e->getMessage(), $e);
            return ['items' => []];
        }
    }

    public static function getBankRegisterReport(array $filters): array
    {
        try {
            require_once __DIR__ . '/Banking.php';

            $where = [
                "ba.status = 'active'",
                "je.posting_status IN ('posted', 'reversed')"
            ];
            $params = [];

            $bankAccountId = !empty($filters['bank_account_id']) && $filters['bank_account_id'] !== 'all' ? (int)$filters['bank_account_id'] : 0;
            if ($bankAccountId > 0) {
                $where[] = "ba.id = :bank_acc_id";
                $params[':bank_acc_id'] = $bankAccountId;
            }

            if (!empty($filters['branch_id']) && $filters['branch_id'] !== 'all') {
                $where[] = "(je.branch_id = :branch_id OR je.branch_id IS NULL)";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "je.entry_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = "je.entry_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            if (!empty($filters['search'])) {
                $searchTerm = '%' . trim($filters['search']) . '%';
                $where[] = "(je.entry_number LIKE :s1 OR je.description LIKE :s2 OR ba.bank_name LIKE :s3 OR ba.account_number LIKE :s4)";
                $params[':s1'] = $searchTerm;
                $params[':s2'] = $searchTerm;
                $params[':s3'] = $searchTerm;
                $params[':s4'] = $searchTerm;
            }

            $whereSql = implode(' AND ', $where);

            $branchFilter = !empty($filters['branch_id']) && $filters['branch_id'] !== 'all' ? (int)$filters['branch_id'] : null;
            $bankAccounts = Banking::getBankAccounts($branchFilter, true);

            $selectedBankAccount = null;
            $openingBalance = 0.00;

            if ($bankAccountId > 0) {
                $selectedBankAccount = Banking::getBankAccount($bankAccountId);
                if ($selectedBankAccount) {
                    $openingBalance = (float)$selectedBankAccount['opening_balance'];
                    if (!empty($filters['date_from'])) {
                        $priorParams = [':chart_acc_id' => (int)$selectedBankAccount['account_id'], ':date_from' => $filters['date_from']];
                        $priorBranchSql = "";
                        if (!empty($filters['branch_id']) && $filters['branch_id'] !== 'all') {
                            $priorBranchSql = "AND (je.branch_id = :branch_id OR je.branch_id IS NULL)";
                            $priorParams[':branch_id'] = (int)$filters['branch_id'];
                        }
                        $priorRow = Database::fetchOne("
                            SELECT SUM(jl.debit) - SUM(jl.credit) AS prior_net
                            FROM journal_lines jl
                            INNER JOIN journal_entries je ON jl.journal_entry_id = je.id
                            WHERE jl.account_id = :chart_acc_id
                              AND je.posting_status = 'posted'
                              AND je.entry_date < :date_from
                              $priorBranchSql
                        ", $priorParams);
                        $openingBalance += (float)($priorRow['prior_net'] ?? 0.00);
                    }
                }
            } else {
                foreach ($bankAccounts as $bAcc) {
                    $openingBalance += (float)$bAcc['opening_balance'];
                }
                if (!empty($filters['date_from'])) {
                    $chartIds = array_column($bankAccounts, 'account_id');
                    if (!empty($chartIds)) {
                        $inPlaceholders = implode(',', array_map('intval', $chartIds));
                        $priorParams = [':date_from' => $filters['date_from']];
                        $priorBranchSql = "";
                        if (!empty($filters['branch_id']) && $filters['branch_id'] !== 'all') {
                            $priorBranchSql = "AND (je.branch_id = :branch_id OR je.branch_id IS NULL)";
                            $priorParams[':branch_id'] = (int)$filters['branch_id'];
                        }
                        $priorRow = Database::fetchOne("
                            SELECT SUM(jl.debit) - SUM(jl.credit) AS prior_net
                            FROM journal_lines jl
                            INNER JOIN journal_entries je ON jl.journal_entry_id = je.id
                            WHERE jl.account_id IN ($inPlaceholders)
                              AND je.posting_status = 'posted'
                              AND je.entry_date < :date_from
                              $priorBranchSql
                        ", $priorParams);
                        $openingBalance += (float)($priorRow['prior_net'] ?? 0.00);
                    }
                }
            }

            $rows = Database::fetchAll("
                SELECT 
                    jl.id,
                    je.id AS journal_entry_id,
                    je.entry_date,
                    je.entry_number,
                    je.description,
                    jl.debit,
                    jl.credit,
                    (jl.debit - jl.credit) AS net_change,
                    ba.id AS bank_account_id,
                    ba.bank_name,
                    ba.account_name,
                    ba.account_number
                FROM journal_lines jl
                INNER JOIN journal_entries je ON jl.journal_entry_id = je.id
                INNER JOIN bank_accounts ba ON jl.account_id = ba.account_id
                WHERE $whereSql
                ORDER BY je.entry_date ASC, je.id ASC
            ", $params);

            $runningBalance = $openingBalance;
            $totalDebit = 0.00;
            $totalCredit = 0.00;

            foreach ($rows as &$r) {
                $net = (float)$r['net_change'];
                $totalDebit += (float)$r['debit'];
                $totalCredit += (float)$r['credit'];
                $runningBalance += $net;
                $r['running_balance'] = round($runningBalance, 2);
            }
            unset($r);

            // Re-order rows so the latest records appear on top (DESC)
            $rows = array_values(array_reverse($rows));

            return [
                'bank_accounts'    => $bankAccounts,
                'selected_bank_id' => $bankAccountId > 0 ? (string)$bankAccountId : 'all',
                'bank_account'     => $selectedBankAccount,
                'opening_balance'  => round($openingBalance, 2),
                'total_debit'      => round($totalDebit, 2),
                'total_credit'     => round($totalCredit, 2),
                'items'            => $rows,
                'current_balance'  => round($runningBalance, 2)
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch bank register report: " . $e->getMessage(), $e);
            return ['bank_accounts' => [], 'bank_account' => null, 'items' => []];
        }
    }

    public static function getCustomerChequeReport(array $filters): array
    {
        try {
            $where = ["1=1"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "cq.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['status'])) {
                $where[] = "cq.status = :status";
                $params[':status'] = $filters['status'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    cq.id,
                    cq.cheque_no AS cheque_number,
                    cq.bank_name,
                    cq.cheque_date,
                    cq.amount,
                    cq.status,
                    c.name AS customer_name,
                    b.name AS branch_name
                FROM customer_cheques cq
                JOIN customers c ON cq.customer_id = c.id
                JOIN branches b ON cq.branch_id = b.id
                WHERE $whereSql
                ORDER BY cq.cheque_date DESC, cq.id DESC
            ", $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                foreach ($rows as &$r) {
                    $r['amount'] = MaskingHelper::maskValue((float)$r['amount'], true);
                }
            }

            return ['items' => $rows];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch customer cheque report: " . $e->getMessage(), $e);
            return ['items' => []];
        }
    }

    public static function getSupplierChequeReport(array $filters): array
    {
        try {
            $where = ["1=1"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "sc.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['status'])) {
                $where[] = "sc.status = :status";
                $params[':status'] = $filters['status'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    sc.id,
                    sc.cheque_number,
                    sc.cheque_date,
                    sc.amount,
                    sc.status,
                    s.name AS supplier_name,
                    b.name AS branch_name
                FROM supplier_cheques sc
                JOIN suppliers s ON sc.supplier_id = s.id
                JOIN branches b ON sc.branch_id = b.id
                WHERE $whereSql
                ORDER BY sc.cheque_date DESC, sc.id DESC
            ", $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                foreach ($rows as &$r) {
                    $r['amount'] = MaskingHelper::maskValue((float)$r['amount'], true);
                }
            }

            return ['items' => $rows];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch supplier cheque report: " . $e->getMessage(), $e);
            return ['items' => []];
        }
    }

    // =========================================================================
    // 7. CARD SETTLEMENT & RECONCILIATION REPORTS (SECTION 17)
    // =========================================================================

    /**
     * Unsettled Card Payment Report
     */
    public static function getUnsettledCardReport(array $filters): array
    {
        try {
            require_once __DIR__ . '/CardSettlement.php';

            $items = CardSettlement::getUnsettledCardPayments($filters);
            $totalUnsettled = 0.00;

            foreach ($items as $item) {
                $totalUnsettled += (float)$item['unsettled_amount'];
            }

            $totalUnsettled = round($totalUnsettled, 2);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                foreach ($items as &$r) {
                    $r = MaskingHelper::maskCardSettlement($r, true);
                }
                $totalUnsettled = MaskingHelper::maskValue($totalUnsettled, true);
            }

            return [
                'items'           => $items,
                'total_count'     => count($items),
                'total_unsettled' => $totalUnsettled
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch unsettled card report: " . $e->getMessage(), $e);
            return ['items' => [], 'total_count' => 0, 'total_unsettled' => 0.00];
        }
    }

    /**
     * Card Receivable Aging Report (0-1, 2-3, 4-7, 8+ days)
     */
    public static function getCardAgingReport(array $filters): array
    {
        try {
            require_once __DIR__ . '/CardSettlement.php';

            $items = CardSettlement::getUnsettledCardPayments($filters);

            $buckets = [
                'days_0_1'   => ['label' => '0-1 Days',   'count' => 0, 'total_amount' => 0.00, 'items' => []],
                'days_2_3'   => ['label' => '2-3 Days',   'count' => 0, 'total_amount' => 0.00, 'items' => []],
                'days_4_7'   => ['label' => '4-7 Days',   'count' => 0, 'total_amount' => 0.00, 'items' => []],
                'days_8_plus'=> ['label' => '8+ Days',    'count' => 0, 'total_amount' => 0.00, 'items' => []]
            ];

            $grandTotal = 0.00;
            $today = new DateTime(date('Y-m-d'));

            foreach ($items as $item) {
                $pmtDate = new DateTime(date('Y-m-d', strtotime($item['payment_date'])));
                $ageDays = (int)$today->diff($pmtDate)->format('%a');
                $unsettled = (float)$item['unsettled_amount'];

                if ($ageDays <= 1) {
                    $key = 'days_0_1';
                } elseif ($ageDays <= 3) {
                    $key = 'days_2_3';
                } elseif ($ageDays <= 7) {
                    $key = 'days_4_7';
                } else {
                    $key = 'days_8_plus';
                }

                $item['age_days'] = $ageDays;
                $buckets[$key]['count']++;
                $buckets[$key]['total_amount'] += $unsettled;
                $buckets[$key]['items'][] = $item;
                $grandTotal += $unsettled;
            }

            foreach ($buckets as &$b) {
                $b['total_amount'] = round($b['total_amount'], 2);
            }
            $grandTotal = round($grandTotal, 2);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                foreach ($buckets as &$b) {
                    $b['total_amount'] = MaskingHelper::maskValue($b['total_amount'], true);
                    foreach ($b['items'] as &$it) {
                        $it = MaskingHelper::maskCardSettlement($it, true);
                    }
                }
                $grandTotal = MaskingHelper::maskValue($grandTotal, true);
            }

            return [
                'buckets'         => $buckets,
                'total_count'     => count($items),
                'total_unsettled' => $grandTotal
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch card aging report: " . $e->getMessage(), $e);
            return ['buckets' => [], 'total_count' => 0, 'total_unsettled' => 0.00];
        }
    }

    /**
     * Card Settlement Register Report
     */
    public static function getCardSettlementRegister(array $filters, int $page = 1, int $limit = 20): array
    {
        try {
            require_once __DIR__ . '/CardSettlement.php';

            $result = CardSettlement::getSettlements($filters, $page, $limit);
            $items  = $result['items'] ?? [];

            $totalGross = 0.00;
            $totalFee   = 0.00;
            $totalNet   = 0.00;

            foreach ($items as $cs) {
                if ($cs['status'] === 'posted') {
                    $totalGross += (float)$cs['gross_amount'];
                    $totalFee   += (float)$cs['processing_fee'];
                    $totalNet   += (float)$cs['net_bank_amount'];
                }
            }

            $totalGross = round($totalGross, 2);
            $totalFee   = round($totalFee, 2);
            $totalNet   = round($totalNet, 2);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                foreach ($items as &$cs) {
                    $cs = MaskingHelper::maskCardSettlement($cs, true);
                }
                $totalGross = MaskingHelper::maskValue($totalGross, true);
                $totalFee   = MaskingHelper::maskValue($totalFee, true);
                $totalNet   = MaskingHelper::maskValue($totalNet, true);
            }

            $result['items']       = $items;
            $result['total_gross'] = $totalGross;
            $result['total_fee']   = $totalFee;
            $result['total_net']   = $totalNet;

            return $result;
        } catch (Throwable $e) {
            Logger::error("Failed to fetch card settlement register report: " . $e->getMessage(), $e);
            return ['items' => [], 'totalItems' => 0, 'page' => 1, 'limit' => $limit, 'totalPages' => 1, 'total_gross' => 0, 'total_fee' => 0, 'total_net' => 0];
        }
    }

    public static function getCashierPerformanceReport(array $filters): array
    {
        try {
            $where = ["1=1"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "bd.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
                $where[] = "(
                    (bd.status = 'closed' AND DATE(bd.closed_at) >= :df_c AND DATE(bd.closed_at) <= :dt_c)
                    OR
                    (bd.status = 'open' AND DATE(bd.opened_at) >= :df_o AND DATE(bd.opened_at) <= :dt_o)
                    OR
                    (bd.business_date >= :df_b AND bd.business_date <= :dt_b)
                )";
                $params[':df_c'] = $filters['date_from'];
                $params[':dt_c'] = $filters['date_to'];
                $params[':df_o'] = $filters['date_from'];
                $params[':dt_o'] = $filters['date_to'];
                $params[':df_b'] = $filters['date_from'];
                $params[':dt_b'] = $filters['date_to'];
            } elseif (!empty($filters['date_from'])) {
                $where[] = "(
                    (bd.status = 'closed' AND DATE(bd.closed_at) >= :df_c)
                    OR
                    (bd.status = 'open' AND DATE(bd.opened_at) >= :df_o)
                    OR
                    (bd.business_date >= :df_b)
                )";
                $params[':df_c'] = $filters['date_from'];
                $params[':df_o'] = $filters['date_from'];
                $params[':df_b'] = $filters['date_from'];
            } elseif (!empty($filters['date_to'])) {
                $where[] = "(
                    (bd.status = 'closed' AND DATE(bd.closed_at) <= :dt_c)
                    OR
                    (bd.status = 'open' AND DATE(bd.opened_at) <= :dt_o)
                    OR
                    (bd.business_date <= :dt_b)
                )";
                $params[':dt_c'] = $filters['date_to'];
                $params[':dt_o'] = $filters['date_to'];
                $params[':dt_b'] = $filters['date_to'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    bd.id AS day_id,
                    b.name AS branch_name,
                    COALESCE(NULLIF(u.full_name, ''), u.username, 'System User') AS opened_by,
                    bd.opened_at,
                    bd.closed_at,
                    bd.opening_cash,
                    COALESCE(bd.actual_cash, bd.expected_cash, 0.00) AS closing_cash,
                    bd.status,
                    COALESCE((SELECT SUM(cdm.amount) FROM cash_drawer_movements cdm WHERE cdm.business_day_id = bd.id AND (cdm.source_type = 'sales' OR cdm.movement_type = 'sale')), 0.00) AS total_sales,
                    COALESCE((SELECT SUM(cdm.amount) FROM cash_drawer_movements cdm WHERE cdm.business_day_id = bd.id AND cdm.movement_type IN ('deposit', 'manual_in')), 0.00) AS total_deposits
                FROM business_days bd
                JOIN branches b ON bd.branch_id = b.id
                LEFT JOIN users u ON bd.opened_by = u.id
                WHERE $whereSql
                ORDER BY bd.opened_at DESC, bd.id DESC
                LIMIT 200
            ", $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();

            foreach ($rows as &$r) {
                $op  = (float)$r['opening_cash'];
                $cl  = (float)$r['closing_cash'];
                $sal = (float)$r['total_sales'];
                $dep = (float)$r['total_deposits'];

                if ($isSpecial) {
                    $op  = MaskingHelper::maskValue($op, true);
                    $cl  = MaskingHelper::maskValue($cl, true);
                    $sal = MaskingHelper::maskValue($sal, true);
                    $dep = MaskingHelper::maskValue($dep, true);
                }

                $r['opening_cash']   = round($op, 2);
                $r['closing_cash']   = round($cl, 2);
                $r['total_sales']    = round($sal, 2);
                $r['total_deposits'] = round($dep, 2);
            }

            return ['items' => $rows];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch cashier performance report: " . $e->getMessage(), $e);
            return ['items' => []];
        }
    }

    public static function getSupplierReturnsReport(array $filters): array
    {
        try {
            $where = ["1=1"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "sr.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "sr.return_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = "sr.return_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            if (!empty($filters['supplier_id'])) {
                $where[] = "sr.supplier_id = :supplier_id";
                $params[':supplier_id'] = (int)$filters['supplier_id'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    sr.id,
                    sr.return_number,
                    sr.return_date,
                    b.name AS branch_name,
                    COALESCE(sup.name, 'Supplier') AS supplier_name,
                    COALESCE(sup.supplier_code, '') AS supplier_code,
                    COALESCE(sup.name, 'Supplier') AS party_name,
                    'Supplier Return' AS return_type,
                    COALESCE(g.grn_number, '-') AS grn_number,
                    sr.total_return_amount,
                    sr.total_return_amount AS amount,
                    sr.applied_to_payable,
                    sr.credit_amount,
                    COALESCE(sr.notes, '') AS notes,
                    COALESCE(u.full_name, 'System') AS created_by_name,
                    'Completed' AS status
                FROM supplier_returns sr
                JOIN branches b ON sr.branch_id = b.id
                LEFT JOIN suppliers sup ON sr.supplier_id = sup.id
                LEFT JOIN grns g ON sr.grn_id = g.id
                LEFT JOIN users u ON sr.created_by = u.id
                WHERE $whereSql
                ORDER BY sr.return_date DESC, sr.id DESC
                LIMIT 500
            ", $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                foreach ($rows as &$r) {
                    $r['total_return_amount'] = MaskingHelper::maskValue((float)$r['total_return_amount'], true);
                    $r['amount']              = MaskingHelper::maskValue((float)$r['amount'], true);
                    $r['applied_to_payable']  = MaskingHelper::maskValue((float)$r['applied_to_payable'], true);
                    $r['credit_amount']       = MaskingHelper::maskValue((float)$r['credit_amount'], true);
                }
            }

            $totalReturnAmount = 0.00;
            $totalPayableOffset = 0.00;
            $totalCreditAmount  = 0.00;
            foreach ($rows as $r) {
                $totalReturnAmount += (float)$r['total_return_amount'];
                $totalPayableOffset += (float)$r['applied_to_payable'];
                $totalCreditAmount  += (float)$r['credit_amount'];
            }

            return [
                'items' => $rows,
                'summary' => [
                    'count'                => count($rows),
                    'total_return_amount'  => round($totalReturnAmount, 2),
                    'total_payable_offset' => round($totalPayableOffset, 2),
                    'total_credit_amount'  => round($totalCreditAmount, 2),
                ]
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch supplier returns report: " . $e->getMessage(), $e);
            return ['items' => [], 'summary' => []];
        }
    }

    public static function getStockAdjustmentsReport(array $filters): array
    {
        try {
            $where = ["p.deleted_at IS NULL"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "sa.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "DATE(sa.created_at) >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $where[] = "DATE(sa.created_at) <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            if (!empty($filters['product_id'])) {
                $where[] = "sa.product_id = :product_id";
                $params[':product_id'] = (int)$filters['product_id'];
            }

            if (!empty($filters['adjustment_type']) && in_array($filters['adjustment_type'], ['increase', 'decrease'])) {
                $where[] = "sa.adjustment_type = :adj_type";
                $params[':adj_type'] = $filters['adjustment_type'];
            }

            $whereSql = implode(' AND ', $where);

            $hasStockCols = class_exists('AdvancedInventory')
                ? AdvancedInventory::hasAdjustmentStockColumns()
                : !empty(Database::fetchOne("SHOW COLUMNS FROM stock_adjustments LIKE 'stock_before'"));
            $stockBeforeExpr = $hasStockCols
                ? "COALESCE(sa.stock_before, CASE WHEN sl.id IS NOT NULL THEN ROUND(sl.balance_after - sl.quantity, 2) ELSE NULL END)"
                : "CASE WHEN sl.id IS NOT NULL THEN ROUND(sl.balance_after - sl.quantity, 2) ELSE NULL END";
            $stockAfterExpr = $hasStockCols
                ? "COALESCE(sa.stock_after, sl.balance_after)"
                : "sl.balance_after";

            $rows = Database::fetchAll("
                SELECT 
                    sa.id,
                    sa.adjustment_number,
                    DATE(sa.created_at) AS adjustment_date,
                    b.name AS branch_name,
                    p.name AS product_name,
                    p.sku,
                    COALESCE(pl.lot_number, '-') AS lot_number,
                    {$stockBeforeExpr} AS stock_before,
                    sa.adjustment_type,
                    sa.quantity,
                    {$stockAfterExpr} AS stock_after,
                    sa.cost AS unit_cost,
                    ROUND(sa.quantity * sa.cost, 2) AS total_value,
                    sa.reason,
                    COALESCE(sa.notes, '') AS notes,
                    COALESCE(u.full_name, 'System') AS adjusted_by
                FROM stock_adjustments sa
                JOIN branches b ON sa.branch_id = b.id
                JOIN products p ON sa.product_id = p.id
                LEFT JOIN product_lots pl ON sa.lot_id = pl.id
                LEFT JOIN users u ON sa.created_by = u.id
                LEFT JOIN stock_ledger sl ON sl.reference_no = sa.adjustment_number AND sl.branch_id = sa.branch_id AND sl.product_id = sa.product_id AND sl.movement_type = 'adjustment'
                WHERE $whereSql
                ORDER BY sa.created_at DESC, sa.id DESC
                LIMIT 500
            ", $params);

            $isSpecial = !empty($filters['special_user']) || MaskingHelper::isSpecialUser();
            if ($isSpecial) {
                foreach ($rows as &$r) {
                    $r['unit_cost']   = MaskingHelper::maskValue((float)$r['unit_cost'], true);
                    $r['total_value'] = MaskingHelper::maskValue((float)$r['total_value'], true);
                }
            }

            $totalIncreasesQty   = 0.00;
            $totalDecreasesQty   = 0.00;
            $totalNetQtyChange   = 0.00;
            $totalNetValueChange = 0.00;

            foreach ($rows as $r) {
                $q = (float)$r['quantity'];
                $v = (float)$r['total_value'];
                if ($r['adjustment_type'] === 'increase') {
                    $totalIncreasesQty += $q;
                    $totalNetQtyChange += $q;
                    $totalNetValueChange += $v;
                } else {
                    $totalDecreasesQty += $q;
                    $totalNetQtyChange -= $q;
                    $totalNetValueChange -= $v;
                }
            }

            return [
                'items' => $rows,
                'summary' => [
                    'count'                  => count($rows),
                    'total_increases_qty'    => round($totalIncreasesQty, 2),
                    'total_decreases_qty'    => round($totalDecreasesQty, 2),
                    'total_net_qty_change'   => round($totalNetQtyChange, 2),
                    'total_net_value_change' => round($totalNetValueChange, 2),
                ]
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch stock adjustments report: " . $e->getMessage(), $e);
            return ['items' => [], 'summary' => []];
        }
    }

    public static function getReturnsAdjustmentsReport(array $filters): array
    {
        return self::getSupplierReturnsReport($filters);
    }

    /**
     * Centralized Expense Register Report
     */
    public static function getExpenseRegisterReport(array $filters): array
    {
        try {
            $where = ["e.deleted_at IS NULL", "e.status != 'reversed'"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "e.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }
            if (!empty($filters['date_from'])) {
                $where[] = "e.expense_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            if (!empty($filters['date_to'])) {
                $where[] = "e.expense_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            if (!empty($filters['category_id'])) {
                $where[] = "e.category_id = :category_id";
                $params[':category_id'] = (int)$filters['category_id'];
            }
            if (!empty($filters['payment_method'])) {
                $where[] = "e.payment_method = :payment_method";
                $params[':payment_method'] = $filters['payment_method'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    e.id,
                    e.expense_no,
                    e.expense_date,
                    b.name AS branch_name,
                    COALESCE(ec.name, 'General Expense') AS category_name,
                    coa.account_code,
                    coa.account_name,
                    e.payee,
                    e.description,
                    e.payment_method,
                    ba.bank_name,
                    e.amount,
                    e.paid_amount,
                    (e.amount - e.paid_amount) AS outstanding_amount,
                    e.status,
                    COALESCE(u.full_name, 'System') AS created_by_name,
                    je.entry_number AS journal_entry_number
                FROM expenses e
                LEFT JOIN expense_categories ec ON e.category_id = ec.id
                LEFT JOIN chart_of_accounts coa ON e.account_id = coa.id
                LEFT JOIN bank_accounts ba ON e.bank_account_id = ba.id
                LEFT JOIN branches b ON e.branch_id = b.id
                LEFT JOIN users u ON e.created_by = u.id
                LEFT JOIN journal_entries je ON e.journal_entry_id = je.id
                WHERE $whereSql
                ORDER BY e.expense_date DESC, e.id DESC
            ", $params);

            $isSpecial = MaskingHelper::isSpecialUser();
            $totAmount = 0.00;
            $totDrawer = 0.00;
            $totBank   = 0.00;
            $totSafe   = 0.00;
            $totPetty  = 0.00;
            $totUnpaid = 0.00;

            foreach ($rows as &$r) {
                $amt = (float)$r['amount'];
                $paid = (float)$r['paid_amount'];
                $out = (float)$r['outstanding_amount'];

                if ($isSpecial) {
                    $expDate = $r['expense_date'] ?? null;
                    $amt  = MaskingHelper::maskValue($amt, true, $expDate);
                    $paid = MaskingHelper::maskValue($paid, true, $expDate);
                    $out  = MaskingHelper::maskValue($out, true, $expDate);
                }

                $totAmount += $amt;
                if ($r['payment_method'] === 'cash_drawer') {
                    $totDrawer += $amt;
                } elseif ($r['payment_method'] === 'bank') {
                    $totBank += $amt;
                } elseif ($r['payment_method'] === 'cash_in_hand') {
                    $totSafe += $amt;
                } elseif ($r['payment_method'] === 'petty_cash') {
                    $totPetty += $amt;
                } elseif ($r['payment_method'] === 'unpaid') {
                    $totUnpaid += $out;
                }

                $r['amount']             = round($amt, 2);
                $r['paid_amount']        = round($paid, 2);
                $r['outstanding_amount'] = round($out, 2);
            }

            return [
                'items' => $rows,
                'summary' => [
                    'count'        => count($rows),
                    'total_amount' => round($totAmount, 2),
                    'cash_drawer'  => round($totDrawer, 2),
                    'bank'         => round($totBank, 2),
                    'cash_in_hand' => round($totSafe, 2),
                    'petty_cash'   => round($totPetty, 2),
                    'unpaid'       => round($totUnpaid, 2)
                ]
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch expense register report: " . $e->getMessage(), $e);
            return ['items' => [], 'summary' => []];
        }
    }

    /**
     * Expense Summary By Category Report
     */
    public static function getExpensesByCategoryReport(array $filters): array
    {
        try {
            $where = ["e.deleted_at IS NULL", "e.status != 'reversed'"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "e.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }
            if (!empty($filters['date_from'])) {
                $where[] = "e.expense_date >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            if (!empty($filters['date_to'])) {
                $where[] = "e.expense_date <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }

            $whereSql = implode(' AND ', $where);

            $todayDate = MaskingHelper::getTodayDate(isset($filters['branch_id']) && is_numeric($filters['branch_id']) ? (int)$filters['branch_id'] : null);
            $params[':today_date1'] = $todayDate;
            $params[':today_date2'] = $todayDate;
            $params[':today_date3'] = $todayDate;
            $params[':today_date4'] = $todayDate;
            $params[':today_date5'] = $todayDate;
            $params[':today_date6'] = $todayDate;

            $rows = Database::fetchAll("
                SELECT 
                    ec.id AS category_id,
                    COALESCE(ec.name, 'General Expense') AS category_name,
                    coa.account_code,
                    coa.account_name,
                    COUNT(e.id) AS transaction_count,
                    COALESCE(SUM(e.amount), 0.00) AS total_amount,
                    COALESCE(SUM(CASE WHEN e.payment_method = 'cash_drawer' THEN e.amount ELSE 0 END), 0.00) AS cash_drawer_amount,
                    COALESCE(SUM(CASE WHEN e.payment_method = 'bank' THEN e.amount ELSE 0 END), 0.00) AS bank_amount,
                    COALESCE(SUM(CASE WHEN e.payment_method = 'cash_in_hand' THEN e.amount ELSE 0 END), 0.00) AS cash_in_hand_amount,
                    COALESCE(SUM(CASE WHEN e.payment_method = 'petty_cash' THEN e.amount ELSE 0 END), 0.00) AS petty_cash_amount,
                    COALESCE(SUM(CASE WHEN e.payment_method = 'unpaid' THEN (e.amount - e.paid_amount) ELSE 0 END), 0.00) AS unpaid_amount,
                    COALESCE(SUM(CASE WHEN e.expense_date = :today_date1 THEN e.amount ELSE 0.00 END), 0.00) AS today_amount,
                    COALESCE(SUM(CASE WHEN e.expense_date = :today_date2 AND e.payment_method = 'cash_drawer' THEN e.amount ELSE 0 END), 0.00) AS today_cash_drawer,
                    COALESCE(SUM(CASE WHEN e.expense_date = :today_date3 AND e.payment_method = 'bank' THEN e.amount ELSE 0 END), 0.00) AS today_bank,
                    COALESCE(SUM(CASE WHEN e.expense_date = :today_date4 AND e.payment_method = 'cash_in_hand' THEN e.amount ELSE 0 END), 0.00) AS today_cash_in_hand,
                    COALESCE(SUM(CASE WHEN e.expense_date = :today_date5 AND e.payment_method = 'petty_cash' THEN e.amount ELSE 0 END), 0.00) AS today_petty_cash,
                    COALESCE(SUM(CASE WHEN e.expense_date = :today_date6 AND e.payment_method = 'unpaid' THEN (e.amount - e.paid_amount) ELSE 0 END), 0.00) AS today_unpaid
                FROM expenses e
                LEFT JOIN expense_categories ec ON e.category_id = ec.id
                LEFT JOIN chart_of_accounts coa ON e.account_id = coa.id
                WHERE $whereSql
                GROUP BY ec.id, ec.name, coa.account_code, coa.account_name
                ORDER BY total_amount DESC
            ", $params);

            $isSpecial = MaskingHelper::isSpecialUser();

            foreach ($rows as &$r) {
                $amt = (float)$r['total_amount'];
                if ($isSpecial) {
                    $amt = MaskingHelper::maskTotalWithToday($amt, (float)$r['today_amount']);
                    $r['cash_drawer_amount']  = MaskingHelper::maskTotalWithToday((float)$r['cash_drawer_amount'], (float)$r['today_cash_drawer']);
                    $r['bank_amount']         = MaskingHelper::maskTotalWithToday((float)$r['bank_amount'], (float)$r['today_bank']);
                    $r['cash_in_hand_amount'] = MaskingHelper::maskTotalWithToday((float)$r['cash_in_hand_amount'], (float)$r['today_cash_in_hand']);
                    $r['petty_cash_amount']   = MaskingHelper::maskTotalWithToday((float)$r['petty_cash_amount'], (float)$r['today_petty_cash']);
                    $r['unpaid_amount']       = MaskingHelper::maskTotalWithToday((float)$r['unpaid_amount'], (float)$r['today_unpaid']);
                }
                $r['total_amount'] = round($amt, 2);
            }
            unset($r);

            $grandTotal = 0.00;
            foreach ($rows as $r) {
                $grandTotal += (float)$r['total_amount'];
            }

            foreach ($rows as &$r) {
                $amt = (float)$r['total_amount'];
                $r['percentage'] = $grandTotal > 0 ? round(($amt / $grandTotal) * 100, 2) : 0.00;
            }
            unset($r);

            return [
                'items' => $rows,
                'summary' => [
                    'category_count' => count($rows),
                    'grand_total'    => round($grandTotal, 2)
                ]
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch expenses by category report: " . $e->getMessage(), $e);
            return ['items' => [], 'summary' => []];
        }
    }

    /**
     * Discount Usage Report (Section 18.1)
     */
    public static function getDiscountUsageReport(array $filters, int $page = 1, int $limit = 25): array
    {
        try {
            $page = max(1, $page);
            $limit = in_array($limit, [25, 50, 75, 100, 500]) ? $limit : 25;
            $offset = ($page - 1) * $limit;

            $where = ["s.status = 'completed'"];
            $params = [];

            if (!empty($filters['branch_id']) && $filters['branch_id'] !== 'all') {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }

            if (!empty($filters['date_from'])) {
                $where[] = "s.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }

            if (!empty($filters['date_to'])) {
                $where[] = "s.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            if (!empty($filters['search'])) {
                $st = '%' . trim($filters['search']) . '%';
                $where[] = "(
                    s.invoice_no LIKE :s1 OR
                    c.name LIKE :s2 OR
                    sd.discount_name LIKE :s3 OR
                    sd.coupon_code LIKE :s4 OR
                    u.full_name LIKE :s5 OR
                    b.name LIKE :s6 OR
                    CAST(sd.discount_amount AS CHAR) LIKE :s7 OR
                    CONCAT('LKR ', FORMAT(sd.discount_amount, 2)) LIKE :s8 OR
                    CONCAT('Rs. ', FORMAT(sd.discount_amount, 2)) LIKE :s9
                )";
                for ($i = 1; $i <= 9; $i++) {
                    $params[":s{$i}"] = $st;
                }
            }

            $whereSql = "WHERE " . implode(' AND ', $where);

            $countSql = "
                SELECT COUNT(*) 
                FROM sale_discounts sd
                JOIN sales s ON sd.sale_id = s.id
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                LEFT JOIN branches b ON s.branch_id = b.id
                {$whereSql}
            ";
            $totalCount = (int)Database::fetchColumn($countSql, $params);

            $sql = "
                SELECT 
                    sd.id,
                    sd.sale_id,
                    s.invoice_no,
                    s.created_at AS sale_date,
                    b.name AS branch_name,
                    COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                    sd.discount_name,
                    sd.rule_type,
                    sd.discount_mode,
                    sd.discount_rate,
                    sd.discount_amount,
                    sd.coupon_code,
                    u.full_name AS cashier_name,
                    p.name AS product_name
                FROM sale_discounts sd
                JOIN sales s ON sd.sale_id = s.id
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                LEFT JOIN branches b ON s.branch_id = b.id
                LEFT JOIN sale_items si ON sd.sale_item_id = si.id
                LEFT JOIN products p ON si.product_id = p.id
                {$whereSql}
                ORDER BY s.created_at DESC, sd.id DESC
                LIMIT :limit OFFSET :offset
            ";

            $stmt = Database::getInstance()->getConnection()->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $totalSavings = Database::fetchColumn("
                SELECT COALESCE(SUM(sd.discount_amount), 0.00)
                FROM sale_discounts sd
                JOIN sales s ON sd.sale_id = s.id
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                LEFT JOIN branches b ON s.branch_id = b.id
                {$whereSql}
            ", $params);

            return [
                'items'       => $items,
                'total_count' => $totalCount,
                'page'        => $page,
                'limit'       => $limit,
                'total_pages' => ceil($totalCount / $limit) ?: 1,
                'summary'     => [
                    'total_discounts_granted' => round((float)$totalSavings, 2),
                    'total_records'           => $totalCount
                ]
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch discount usage report: " . $e->getMessage(), $e);
            return ['items' => [], 'total_count' => 0, 'page' => 1, 'limit' => 25, 'total_pages' => 1, 'summary' => []];
        }
    }

    /**
     * Promotion Campaign Performance Report (Section 18.2)
     */
    public static function getPromotionPerformanceReport(array $filters): array
    {
        try {
            $where = ["s.status = 'completed'"];
            $params = [];

            if (!empty($filters['branch_id']) && $filters['branch_id'] !== 'all') {
                $where[] = "s.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }
            if (!empty($filters['date_from'])) {
                $where[] = "s.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }
            if (!empty($filters['date_to'])) {
                $where[] = "s.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            $whereSql = "WHERE " . implode(' AND ', $where);

            $sql = "
                SELECT 
                    dr.id AS rule_id,
                    dr.rule_code,
                    dr.name AS rule_name,
                    dr.rule_type,
                    dr.discount_mode,
                    dr.discount_value,
                    COUNT(DISTINCT sd.id) AS redemptions_count,
                    COUNT(DISTINCT sd.sale_id) AS distinct_invoices_count,
                    COALESCE(SUM(sd.discount_amount), 0.00) AS total_discount_given,
                    COALESCE(SUM(s.total_amount), 0.00) AS sales_revenue_generated
                FROM discount_rules dr
                JOIN sale_discounts sd ON dr.id = sd.rule_id
                JOIN sales s ON sd.sale_id = s.id
                {$whereSql}
                GROUP BY dr.id, dr.rule_code, dr.name, dr.rule_type, dr.discount_mode, dr.discount_value
                ORDER BY total_discount_given DESC
            ";

            $rows = Database::fetchAll($sql, $params);
            $totalSavings = array_sum(array_column($rows, 'total_discount_given'));
            $totalRevenue = array_sum(array_column($rows, 'sales_revenue_generated'));
            $totalRedemptions = array_sum(array_column($rows, 'redemptions_count'));

            return [
                'items'   => $rows,
                'summary' => [
                    'active_rules_used' => count($rows),
                    'total_redemptions' => $totalRedemptions,
                    'total_savings'     => round($totalSavings, 2),
                    'total_revenue'     => round($totalRevenue, 2)
                ]
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch promotion performance report: " . $e->getMessage(), $e);
            return ['items' => [], 'summary' => []];
        }
    }

    /**
     * Customer Returns & Refunds Audit Report
     */
    public static function getCustomerReturnsReport(array $filters): array
    {
        try {
            $where = ["sr.status != 'cancelled'"];
            $params = [];

            if (isset($filters['branch_id']) && $filters['branch_id'] !== '' && $filters['branch_id'] !== 'all') {
                $where[] = "sr.branch_id = :branch_id";
                $params[':branch_id'] = (int)$filters['branch_id'];
            }
            if (!empty($filters['date_from'])) {
                $where[] = "DATE(sr.created_at) >= :date_from";
                $params[':date_from'] = $filters['date_from'];
            }
            if (!empty($filters['date_to'])) {
                $where[] = "DATE(sr.created_at) <= :date_to";
                $params[':date_to'] = $filters['date_to'];
            }
            if (!empty($filters['return_type'])) {
                $where[] = "sr.return_type = :return_type";
                $params[':return_type'] = $filters['return_type'];
            }

            $whereSql = implode(' AND ', $where);

            $rows = Database::fetchAll("
                SELECT 
                    sr.id,
                    sr.return_no,
                    sr.created_at AS return_date,
                    s.invoice_no,
                    COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                    c.phone AS customer_phone,
                    b.name AS branch_name,
                    sr.return_type,
                    sr.total_return_amount,
                    sr.total_exchange_amount,
                    sr.net_difference,
                    sr.status,
                    sr.notes,
                    COALESCE(u.full_name, u.username, 'Cashier') AS created_by_name,
                    rf.refund_method,
                    rf.reference_no AS refund_ref
                FROM sales_returns sr
                JOIN sales s ON sr.sale_id = s.id
                JOIN branches b ON sr.branch_id = b.id
                LEFT JOIN customers c ON sr.customer_id = c.id
                LEFT JOIN users u ON sr.created_by = u.id
                LEFT JOIN refunds rf ON rf.sales_return_id = sr.id
                WHERE $whereSql
                ORDER BY sr.created_at DESC, sr.id DESC
            ", $params);

            $isSpecial = MaskingHelper::isSpecialUser();
            $totReturns = 0.00;
            $totExchange = 0.00;
            $totRefunded = 0.00;

            foreach ($rows as &$r) {
                $retAmt = (float)$r['total_return_amount'];
                $excAmt = (float)$r['total_exchange_amount'];
                $netDiff = (float)$r['net_difference'];

                if ($isSpecial) {
                    $retDate = substr($r['return_date'], 0, 10);
                    $retAmt = MaskingHelper::maskValue($retAmt, true, $retDate);
                    $excAmt = MaskingHelper::maskValue($excAmt, true, $retDate);
                    $netDiff = MaskingHelper::maskValue($netDiff, true, $retDate);
                }

                $totReturns += $retAmt;
                $totExchange += $excAmt;
                $totRefunded += max(0.00, $netDiff);

                $r['total_return_amount'] = round($retAmt, 2);
                $r['total_exchange_amount'] = round($excAmt, 2);
                $r['net_difference'] = round($netDiff, 2);
            }
            unset($r);

            return [
                'items' => $rows,
                'summary' => [
                    'total_returns_count' => count($rows),
                    'total_return_amount' => round($totReturns, 2),
                    'total_exchange_amount' => round($totExchange, 2),
                    'net_refunded_amount' => round($totRefunded, 2)
                ]
            ];
        } catch (Throwable $e) {
            Logger::error("Failed to fetch customer returns report: " . $e->getMessage(), $e);
            return ['items' => [], 'summary' => []];
        }
    }
}

