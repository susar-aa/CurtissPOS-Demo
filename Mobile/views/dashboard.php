<?php
/**
 * Curtiss POS Mobile - Executive Dashboard View
 * Renders the exact existing POS desktop dashboard, reusing 100% of the components,
 * analytics, calculations, filters, charts, KPIs, role permissions, and special user masking.
 */

if (!isset($posBasePath) || !file_exists($posBasePath . '/core/Auth.php')) {
    if (file_exists(__DIR__ . '/../../POS/core/Auth.php')) {
        $posBasePath = __DIR__ . '/../../POS';
    } elseif (file_exists(__DIR__ . '/../../core/Auth.php')) {
        $posBasePath = __DIR__ . '/../..';
    } elseif (file_exists(__DIR__ . '/../POS/core/Auth.php')) {
        $posBasePath = __DIR__ . '/../POS';
    } else {
        $posBasePath = __DIR__ . '/..';
    }
}
require_once $posBasePath . '/core/Auth.php';
require_once $posBasePath . '/core/Database.php';
require_once $posBasePath . '/core/MaskingHelper.php';
require_once $posBasePath . '/core/DashboardAnalytics.php';
require_once $posBasePath . '/core/ExpiryManager.php';
require_once $posBasePath . '/core/SalesTarget.php';

if (!Auth::hasPermission('dashboard.view') && !Auth::hasRole('super_admin', 'admin', 'manager')) {
    header('Location: index.php?page=pos');
    exit;
}

$user = Auth::user();
$branchIdCtx = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? ($user['active_branch_id'] ?? 1));
$isAllBranches = !empty($_SESSION['all_branches_view']);
$currencySymbol = 'LKR';

// ── Summary metrics ──────────────────────────────────────────────────────────
$branchCount = Database::fetchOne("SELECT COUNT(*) AS total FROM branches WHERE status = 'active' AND deleted_at IS NULL")['total'] ?? 0;
$userCount = Database::fetchOne("SELECT COUNT(*) AS total FROM users WHERE status = 'active' AND deleted_at IS NULL")['total'] ?? 0;
$auditCount = Auth::isSpecialUser() ? 0 : (Database::fetchOne("SELECT COUNT(*) AS total FROM audit_logs")['total'] ?? 0);
$productCount = Database::fetchOne("SELECT COUNT(*) AS total FROM products WHERE status = 'active' AND deleted_at IS NULL")['total'] ?? 0;
$brandCount = Database::fetchOne("SELECT COUNT(*) AS total FROM brands WHERE status = 'active' AND deleted_at IS NULL")['total'] ?? 0;

// ── Inventory metrics ────────────────────────────────────────────────────────
if ($isAllBranches) {
    $branchStockTotal = (float)(Database::fetchOne("
        SELECT COALESCE(SUM(bi.quantity), 0) AS total 
        FROM branch_inventory bi
        JOIN products p ON bi.product_id = p.id
        WHERE p.deleted_at IS NULL
    ")['total'] ?? 0);

    if (MaskingHelper::isSpecialUser()) {
        $branchStockTotal = MaskingHelper::maskQuantity($branchStockTotal);
    }

    $activeLotsCount = Database::fetchOne("
        SELECT COUNT(*) AS total 
        FROM product_lots pl
        JOIN products p ON pl.product_id = p.id
        WHERE pl.remaining_quantity > 0 AND pl.status = 'active' AND p.deleted_at IS NULL
    ")['total'] ?? 0;

    $ledgerEntriesCount = Auth::isSpecialUser() ? 0 : (Database::fetchOne("
        SELECT COUNT(*) AS total 
        FROM stock_ledger sl
        JOIN products p ON sl.product_id = p.id
        WHERE p.deleted_at IS NULL
    ")['total'] ?? 0);

    $lowStockCount = Database::fetchOne("
        SELECT COUNT(*) AS total 
        FROM branch_inventory bi
        JOIN products p ON bi.product_id = p.id
        WHERE bi.quantity <= bi.low_stock_threshold AND p.deleted_at IS NULL AND p.status = 'active'
    ")['total'] ?? 0;
} else {
    $branchStockTotal = (float)(Database::fetchOne("
        SELECT COALESCE(SUM(bi.quantity), 0) AS total 
        FROM branch_inventory bi
        JOIN products p ON bi.product_id = p.id
        WHERE bi.branch_id = :branch_id AND p.deleted_at IS NULL
    ", [':branch_id' => $branchIdCtx])['total'] ?? 0);

    if (MaskingHelper::isSpecialUser()) {
        $branchStockTotal = MaskingHelper::maskQuantity($branchStockTotal);
    }

    $activeLotsCount = Database::fetchOne("
        SELECT COUNT(*) AS total 
        FROM product_lots pl
        JOIN products p ON pl.product_id = p.id
        WHERE pl.branch_id = :branch_id AND pl.remaining_quantity > 0 AND pl.status = 'active' AND p.deleted_at IS NULL
    ", [':branch_id' => $branchIdCtx])['total'] ?? 0;

    $ledgerEntriesCount = Auth::isSpecialUser() ? 0 : (Database::fetchOne("
        SELECT COUNT(*) AS total 
        FROM stock_ledger sl
        JOIN products p ON sl.product_id = p.id
        WHERE sl.branch_id = :branch_id AND p.deleted_at IS NULL
    ", [':branch_id' => $branchIdCtx])['total'] ?? 0);

    $lowStockCount = Database::fetchOne("
        SELECT COUNT(*) AS total 
        FROM branch_inventory bi
        JOIN products p ON bi.product_id = p.id
        WHERE bi.branch_id = :branch_id AND bi.quantity <= bi.low_stock_threshold AND p.deleted_at IS NULL AND p.status = 'active'
    ", [':branch_id' => $branchIdCtx])['total'] ?? 0;
}

$recentAudits = Auth::isSpecialUser() ? [] : Database::fetchAll("
    SELECT * FROM audit_logs 
    ORDER BY id DESC 
    LIMIT 5
");

$expirySummary = ExpiryManager::getExpirySummary($isAllBranches ? null : $branchIdCtx);

// ── Real-Time Sales & Analytics Data Integration ─────────────────────────────
$dashboardFilters = [
    'branch_id'    => $isAllBranches ? 'all' : (int)$branchIdCtx,
    'preset'       => 'today',
    'special_user' => MaskingHelper::isSpecialUser()
];

$monthlyTargetProgress = SalesTarget::getCurrentMonthProgress(
    $isAllBranches ? 'all' : (int)$branchIdCtx,
    null,
    null,
    MaskingHelper::isSpecialUser()
);

$dashboardBundle = DashboardAnalytics::getDashboardBundle($dashboardFilters);
$canViewProfit = Auth::hasRole('super_admin', 'admin');
if (!$canViewProfit && isset($dashboardBundle['analytics'])) {
    if (isset($dashboardBundle['analytics']['current'])) {
        unset(
            $dashboardBundle['analytics']['current']['cogs'],
            $dashboardBundle['analytics']['current']['gross_profit'],
            $dashboardBundle['analytics']['current']['gross_margin_pct'],
            $dashboardBundle['analytics']['current']['net_profit']
        );
    }
    if (isset($dashboardBundle['analytics']['growth'])) {
        unset(
            $dashboardBundle['analytics']['growth']['cogs'],
            $dashboardBundle['analytics']['growth']['gross_profit']
        );
    }
    if (isset($dashboardBundle['analytics']['time_series']['series'])) {
        unset(
            $dashboardBundle['analytics']['time_series']['series']['cogs'],
            $dashboardBundle['analytics']['time_series']['series']['gross_profit']
        );
    }
}
$salesAnalytics      = $dashboardBundle['analytics'] ?? [];
$financialOperations = $dashboardBundle['operations'] ?? [];
$productPerformance  = $dashboardBundle['products'] ?? [];

// Assemble $analyticsBundle and $operationsBundle exactly as expected by POS views/dashboard/index.php
$analyticsBundle = [
    'sales_summary'       => $salesAnalytics['current'] ?? [],
    'growth'              => [
        'net_sales'          => $salesAnalytics['growth']['net_sales']['percentage'] ?? 0,
        'gross_profit'       => $salesAnalytics['growth']['gross_profit']['percentage'] ?? 0,
        'cogs'               => $salesAnalytics['growth']['cogs']['percentage'] ?? 0,
        'operating_expenses' => $salesAnalytics['growth']['operating_expenses']['percentage'] ?? 0,
    ],
    'time_series'         => $salesAnalytics['time_series'] ?? [],
    'payment_methods'     => $salesAnalytics['payment_methods'] ?? [],
    'top_products'        => $productPerformance['top_sellers'] ?? [],
    'slow_movers'         => $productPerformance['slow_movers'] ?? [],
    'category_breakdown'  => $productPerformance['categories'] ?? [],
    'brand_breakdown'     => $productPerformance['brands'] ?? [],
    'cashier_performance'=> $salesAnalytics['cashier_performance'] ?? [],
    'branch_performance' => $salesAnalytics['branch_performance'] ?? [],
    'customer_analytics'  => $salesAnalytics['customer_analytics'] ?? [],
    'returns'             => $salesAnalytics['returns'] ?? [],
    'discounts'           => $salesAnalytics['discounts'] ?? [],
    'hourly_trend'        => $salesAnalytics['hourly_trend'] ?? []
];
$operationsBundle = $financialOperations;

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/header.php';
?>

<!-- Include Chart.js & Curtiss Dashboard Live Engine -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<link rel="stylesheet" href="assets/css/dashboard.css">
<script src="assets/js/curtiss_dashboard.js"></script>

<style>
/* Mobile Responsive Overrides for Desktop Dashboard on Mobile Screens */
body.dashboard-page {
    background: #0f172a;
    padding-bottom: 95px !important;
}

.mobile-app-wrapper {
    padding-bottom: 0 !important;
}

.db-hero {
    min-height: auto !important;
    padding-top: 10px;
    padding-bottom: 24px;
}

.db-hero-controls {
    padding: 8px 12px 0 !important;
    flex-wrap: wrap;
    gap: 8px;
}

.db-period-bar {
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}
.db-period-bar::-webkit-scrollbar {
    display: none;
}

.db-metric-pills {
    padding: 6px 12px !important;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}
.db-metric-pills::-webkit-scrollbar {
    display: none;
}

.db-kpi-amount {
    font-size: clamp(2rem, 7vw, 2.8rem) !important;
}

.db-panels {
    padding: 16px 12px 105px !important;
}

.db-bento {
    gap: 12px !important;
}

.db-bento-row {
    grid-template-columns: 1fr !important;
    gap: 12px !important;
}

.db-glass table {
    width: 100%;
}

.db-glass .db-card-body {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Ensure mobile header stays pinned above hero */
.mobile-top-bar {
    position: sticky;
    top: 0;
    z-index: 100;
    background: #ffffff;
}
</style>

<div class="mobile-dashboard-container">
    <?php
    $dashboardViewPath = $posBasePath . '/views/dashboard/index.php';
    
    if (file_exists($dashboardViewPath)) {
        include $dashboardViewPath;
    } else {
        echo '<div style="color:#ffffff;padding:20px;text-align:center;">Unable to load dashboard template.</div>';
    }
    ?>
</div>

<?php require_once __DIR__ . '/nav.php'; ?>
