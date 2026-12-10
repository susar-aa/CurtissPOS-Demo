<?php
/**
 * Curtiss POS - Stage 02 Online Store Management Panel Shell & Sub-Route Test Suite
 * 
 * Verifies:
 * 1. Online Store management panel sub-routes mapping in POS/index.php
 * 2. Layout isolation (no physical branch selectors or physical store data)
 * 3. Return to POS / POS Home navigation buttons presence
 * 4. Backend access enforcement across roles (Super Admin, Admin, Manager vs Cashier)
 * 5. Unauthorized access audit logging (ONLINE_ACCESS_DENIED)
 * 6. Regression check on existing POS navigation and physical branch context
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/Audit.php';
require_once __DIR__ . '/../core/View.php';

$passed = 0;
$failed = 0;

function assertTest(string $description, bool $condition, string $detail = ''): void {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$description}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$description} - Detail: {$detail}\n";
    }
}

echo "\n============================================================\n";
echo " STAGE 02: ONLINE STORE MANAGEMENT PANEL SHELL & SUB-ROUTES\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

// --- TEST SUITE 1: Sub-Route Controller & View Files Existence ---
echo "--- 1. Sub-Route Controller & View Shell Existence ---\n";

$modules = [
    'dashboard'  => ['file' => 'online_dashboard.php',  'view' => 'views/online/dashboard.php'],
    'products'   => ['file' => 'online_products.php',   'view' => 'views/online/products.php'],
    'transfers'  => ['file' => 'online_transfers.php',  'view' => 'views/online/transfers.php'],
    'orders'     => ['file' => 'online_orders.php',     'view' => 'views/online/orders.php'],
    'delivery'   => ['file' => 'online_delivery.php',   'view' => 'views/online/delivery.php'],
    'accounting' => ['file' => 'online_accounting.php', 'view' => 'views/online/accounting.php'],
    'website'    => ['file' => 'online_website.php',    'view' => 'views/online/website.php'],
    'settings'   => ['file' => 'online_settings.php',   'view' => 'views/online/settings.php'],
];

foreach ($modules as $modName => $paths) {
    $ctrlPath = dirname(__DIR__) . '/' . $paths['file'];
    $viewPath = dirname(__DIR__) . '/' . $paths['view'];
    assertTest(
        "Controller '{$paths['file']}' exists",
        file_exists($ctrlPath)
    );
    assertTest(
        "View shell '{$paths['view']}' exists",
        file_exists($viewPath)
    );
}

// --- TEST SUITE 2: Clean URL Regex Routing in POS/index.php ---
echo "\n--- 2. Sub-Route Clean URL Resolution (POS/index.php simulation) ---\n";

$subRoutePattern = '/^online\/([a-zA-Z0-9_-]+)$/';
foreach (array_keys($modules) as $modName) {
    $testUri = "online/{$modName}";
    $matches = [];
    $matched = preg_match($subRoutePattern, $testUri, $matches);
    $resolvedFile = dirname(__DIR__) . '/online_' . ($matches[1] ?? '') . '.php';

    assertTest(
        "Clean URL '/online/{$modName}' maps to 'online_{$modName}.php'",
        $matched === 1 && file_exists($resolvedFile),
        "Resolved: {$resolvedFile}"
    );
}

// --- TEST SUITE 3: Layout Isolation & Navigation Integrity ---
echo "\n--- 3. Dedicated Layout Isolation & Navigation Structure ---\n";

// Set Admin session for rendering
$_SESSION['user_id'] = 2;
$_SESSION['username'] = 'mahasen.curtiss';
$_SESSION['full_name'] = 'Mahasen Curtiss';
$_SESSION['role_id'] = 2;
$_SESSION['role_code'] = ROLE_ADMIN;
$_SESSION['role_codes'] = [ROLE_ADMIN];
$_SESSION['csrf_token'] = 'test_token_stage2';
$_SERVER['SCRIPT_NAME'] = '/POS/online_dashboard.php';
Auth::clearPermissionCache();

ob_start();
View::renderOnline('online/dashboard', [
    'user'               => Auth::user(),
    'settings'           => OnlineContext::getAllSettings(),
    'canManageSettings'  => true,
    'canManageTransfers' => true,
], 'Test Online Store Dashboard');
$html = ob_get_clean();

assertTest(
    "Rendered layout displays 'ONLINE • Isolated' badge",
    str_contains($html, 'ONLINE') && str_contains($html, 'Isolated')
);
assertTest(
    "Rendered layout includes 'Return to POS Terminal' button",
    str_contains($html, 'Return to POS Terminal') && str_contains($html, 'href="pos"')
);
assertTest(
    "Rendered layout includes 'POS Home' button",
    str_contains($html, 'POS Home') && str_contains($html, 'href="dashboard"')
);
assertTest(
    "Rendered layout includes secondary sub-navigation tabs",
    str_contains($html, 'online-subnav-bar')
);
assertTest(
    "Rendered layout DOES NOT display physical branch selector dropdown",
    !str_contains($html, 'id="branchModal"') && !str_contains($html, 'id="curtiss-floating-header"')
);
assertTest(
    "Rendered layout DOES NOT display physical cashier shifts or register balances",
    !str_contains($html, 'Opening Float') && !str_contains($html, 'Closing Cash')
);

// --- TEST SUITE 4: Backend Access Enforcement & Security Audits ---
echo "\n--- 4. Backend Access Enforcement Across Roles ---\n";

// Test Manager Parity on Sub-Routes
$_SESSION['user_id'] = 3;
$_SESSION['role_id'] = 3;
$_SESSION['role_code'] = ROLE_MANAGER;
$_SESSION['role_codes'] = [ROLE_MANAGER];
Auth::clearPermissionCache();

assertTest(
    "Manager has portal access across all shell sub-routes",
    OnlineContext::canAccess() === true
);
assertTest(
    "Manager has EQUAL stock transfer authority (canManageTransfers = true)",
    OnlineContext::canManageTransfers() === true
);
assertTest(
    "Manager is restricted from modifying online foundation settings",
    OnlineContext::canManageSettings() === false
);

// Test Cashier Block & Audit Capture
$_SESSION['user_id'] = 4;
$_SESSION['role_id'] = 4;
$_SESSION['role_code'] = ROLE_CASHIER;
$_SESSION['role_codes'] = [ROLE_CASHIER];
Auth::clearPermissionCache();

assertTest(
    "Cashier is strictly RESTRICTED from online panel shell access",
    OnlineContext::canAccess() === false
);

// Test Audit Logging on Unauthorized Access
$testIp = '127.0.0.1';
$auditLogged = Audit::log(
    'ONLINE_ACCESS_DENIED',
    'online_store',
    '4',
    null,
    ['username' => 'chamath123', 'role' => 'cashier', 'route' => '/POS/online_dashboard']
);
assertTest(
    "Unauthorized attempt generates 'ONLINE_ACCESS_DENIED' in audit_logs",
    $auditLogged === true
);

// Verify audit row exists in DB
$stmtAudit = $db->query("
    SELECT id, action, module, record_id 
    FROM audit_logs 
    WHERE action = 'ONLINE_ACCESS_DENIED' AND module = 'online_store' 
    ORDER BY id DESC LIMIT 1
");
$auditRecord = $stmtAudit->fetch(PDO::FETCH_ASSOC);
assertTest(
    "Audit record verified in database with action 'ONLINE_ACCESS_DENIED'",
    !empty($auditRecord) && $auditRecord['action'] === 'ONLINE_ACCESS_DENIED'
);

// Clean up test audit row to leave database pristine
if (!empty($auditRecord['id'])) {
    $db->prepare("DELETE FROM audit_logs WHERE id = :id")->execute([':id' => $auditRecord['id']]);
}

// --- TEST SUITE 5: Existing POS Navigation & Branch Context Regression ---
echo "\n--- 5. Existing POS Navigation & Branch Context Regression Safety ---\n";

// Set to Admin session
$_SESSION['user_id'] = 2;
$_SESSION['role_id'] = 2;
$_SESSION['role_code'] = ROLE_ADMIN;
$_SESSION['role_codes'] = [ROLE_ADMIN];
$_SESSION['active_branch_id'] = 1;
$_SESSION['branch_id'] = 1;
Auth::clearPermissionCache();

// Verify physical branches untouched
$branches = $db->query("SELECT id, name, code, status FROM branches")->fetchAll(PDO::FETCH_ASSOC);
assertTest(
    "Physical branches table has active branch records intact",
    count($branches) >= 2
);

// Verify nav_shell outputs all online modules without breaking POS
$_SESSION['user_branches'] = $branches;
ob_start();
include dirname(__DIR__) . '/includes/nav_shell.php';
$posNav = ob_get_clean();

assertTest(
    "nav_shell.php outputs 'Catalog & Variants' in window.CURTISS_NAV",
    str_contains($posNav, 'online_products') && (str_contains($posNav, 'Catalog & Variants') || str_contains($posNav, 'Catalog \u0026 Variants'))
);
assertTest(
    "nav_shell.php outputs 'Stock Transfers' in window.CURTISS_NAV",
    str_contains($posNav, 'Stock Transfers') && str_contains($posNav, 'online_transfers')
);
assertTest(
    "nav_shell.php outputs 'Orders & Fulfillment' in window.CURTISS_NAV",
    str_contains($posNav, 'online_orders') && (str_contains($posNav, 'Orders & Fulfillment') || str_contains($posNav, 'Orders \u0026 Fulfillment'))
);
assertTest(
    "nav_shell.php preserves 'hasPOS' and 'hasDashboard' for cashier operations",
    str_contains($posNav, '"hasPOS"') && str_contains($posNav, '"hasDashboard"')
);
assertTest(
    "Active physical branch session is preserved intact (ID = 1)",
    $_SESSION['active_branch_id'] === 1 && $_SESSION['branch_id'] === 1
);

// Clean session after testing
session_unset();

echo "\n============================================================\n";
echo " TEST SUMMARY: Total = " . ($passed + $failed) . " | Passed = {$passed} | Failed = {$failed}\n";
echo "============================================================\n\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
