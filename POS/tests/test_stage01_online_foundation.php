<?php
/**
 * Curtiss POS - Stage 01 Online Store Foundation Verification Suite
 * 
 * Verifies:
 * 1. OnlineContext identifier & resolution (Never physical branch ID)
 * 2. Database foundation & settings isolation
 * 3. Role and permission enforcement (Super Admin, Admin, Manager parity for transfers)
 * 4. Unauthorized role restriction (Cashier restricted)
 * 5. Audit trail generation on mutations
 * 6. Regression check on existing POS branches, permissions, and session structures
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/Audit.php';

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
echo " STAGE 01: ONLINE STORE FOUNDATION & ISOLATION CLI TESTS\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

// --- TEST SUITE 1: OnlineContext Identifiers & Permanent Scope ---
echo "--- 1. OnlineContext Resolution & Identifiers ---\n";
assertTest(
    "OnlineContext has permanent identifier code 'ONLINE'",
    OnlineContext::getIdentifier() === 'ONLINE'
);
assertTest(
    "OnlineContext has permanent environment ID 'online_store'",
    OnlineContext::ENVIRONMENT_ID === 'online_store'
);
assertTest(
    "OnlineContext has proper display name",
    OnlineContext::getName() === 'Kandy Kids Online Store'
);
assertTest(
    "OnlineContext does NOT equal any numeric physical branch ID",
    !is_numeric(OnlineContext::getIdentifier()) && OnlineContext::getIdentifier() !== '1' && OnlineContext::getIdentifier() !== '2'
);

// --- TEST SUITE 2: Database Schema & Online Settings Isolation ---
echo "\n--- 2. Database Schema & Online Settings Isolation ---\n";
$stmtTable = $db->query("SHOW TABLES LIKE 'online_settings'");
assertTest(
    "Table 'online_settings' exists in database",
    $stmtTable->rowCount() > 0
);

$domain = OnlineContext::getSetting('store_domain');
assertTest(
    "Setting 'store_domain' is seeded as 'kandykids.lk'",
    $domain === 'kandykids.lk',
    "Got: " . var_export($domain, true)
);

$resDays = OnlineContext::getSetting('stock_reservation_days');
assertTest(
    "Setting 'stock_reservation_days' is seeded as '3'",
    $resDays === '3',
    "Got: " . var_export($resDays, true)
);

$allSettings = OnlineContext::getAllSettings();
assertTest(
    "OnlineContext::getAllSettings() returns non-empty configuration array",
    is_array($allSettings) && count($allSettings) >= 8
);

// Test Setting Mutation & Audit Capture
$testKey = 'test_foundation_key';
$testVal = 'stage01_val_' . time();
$setSuccess = OnlineContext::setSetting($testKey, $testVal, 1);
assertTest(
    "OnlineContext::setSetting() successfully persists setting",
    $setSuccess === true
);

$retrieved = OnlineContext::getSetting($testKey);
assertTest(
    "Persisted setting can be read back immediately from cache/DB",
    $retrieved === $testVal,
    "Got: " . var_export($retrieved, true)
);

// Verify audit log captured the mutation
$stmtAudit = $db->prepare("
    SELECT id, action, module, record_id 
    FROM audit_logs 
    WHERE module = 'online_settings' AND record_id = :k 
    ORDER BY id DESC LIMIT 1
");
$stmtAudit->execute([':k' => $testKey]);
$auditRow = $stmtAudit->fetch(PDO::FETCH_ASSOC);
assertTest(
    "Mutation created an audit log record with action 'ONLINE_SETTING_UPDATED'",
    !empty($auditRow) && $auditRow['action'] === 'ONLINE_SETTING_UPDATED'
);

// Clean up test setting
$db->prepare("DELETE FROM online_settings WHERE setting_key = :k")->execute([':k' => $testKey]);
OnlineContext::flushCache();

// --- TEST SUITE 3: Role & Permission Enforcement ---
echo "\n--- 3. Role & Permission Enforcement ---\n";

// Real Super Admin (User ID 1)
Auth::clearPermissionCache();
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'superadmin';
$_SESSION['full_name'] = 'Super Admin';
$_SESSION['email'] = 'superadmin@curtiss.lk';
$_SESSION['role_id'] = 1;
$_SESSION['role_name'] = 'Super Admin';
$_SESSION['role_code'] = ROLE_SUPER_ADMIN;
$_SESSION['role_codes'] = [ROLE_SUPER_ADMIN];

assertTest(
    "Super Admin has portal access (canAccess = true)",
    OnlineContext::canAccess() === true
);
assertTest(
    "Super Admin has stock transfer management access (canManageTransfers = true)",
    OnlineContext::canManageTransfers() === true
);
assertTest(
    "Super Admin has settings management access (canManageSettings = true)",
    OnlineContext::canManageSettings() === true
);

// Real Admin (User ID 2)
Auth::clearPermissionCache();
$_SESSION['user_id'] = 2;
$_SESSION['username'] = 'mahasen.curtiss';
$_SESSION['full_name'] = 'Mahasen Admin';
$_SESSION['email'] = 'admin@curtiss.lk';
$_SESSION['role_id'] = 2;
$_SESSION['role_name'] = 'Admin';
$_SESSION['role_code'] = ROLE_ADMIN;
$_SESSION['role_codes'] = [ROLE_ADMIN];

assertTest(
    "Admin has portal access (canAccess = true)",
    OnlineContext::canAccess() === true
);
assertTest(
    "Admin has stock transfer management access (canManageTransfers = true)",
    OnlineContext::canManageTransfers() === true
);
assertTest(
    "Admin has settings management access (canManageSettings = true)",
    OnlineContext::canManageSettings() === true
);

// Real Manager (User ID 3)
Auth::clearPermissionCache();
$_SESSION['user_id'] = 3;
$_SESSION['username'] = 'manager1';
$_SESSION['full_name'] = 'Manager One';
$_SESSION['email'] = 'manager1@curtiss.lk';
$_SESSION['role_id'] = 3;
$_SESSION['role_name'] = 'Manager';
$_SESSION['role_code'] = ROLE_MANAGER;
$_SESSION['role_codes'] = [ROLE_MANAGER];

assertTest(
    "Manager has portal access (canAccess = true)",
    OnlineContext::canAccess() === true
);
assertTest(
    "Manager has EQUAL stock transfer management access (canManageTransfers = true)",
    OnlineContext::canManageTransfers() === true
);
assertTest(
    "Manager does NOT have foundation settings management access (canManageSettings = false)",
    OnlineContext::canManageSettings() === false
);

// Real Cashier (User ID 4) - Must be strictly restricted
Auth::clearPermissionCache();
$_SESSION['user_id'] = 4;
$_SESSION['username'] = 'chamath123';
$_SESSION['full_name'] = 'Chamath Cashier';
$_SESSION['email'] = 'cashier@curtiss.lk';
$_SESSION['role_id'] = 4;
$_SESSION['role_name'] = 'Cashier';
$_SESSION['role_code'] = ROLE_CASHIER;
$_SESSION['role_codes'] = [ROLE_CASHIER];

assertTest(
    "Cashier is strictly RESTRICTED from portal access (canAccess = false)",
    OnlineContext::canAccess() === false
);
assertTest(
    "Cashier is strictly RESTRICTED from stock transfer management (canManageTransfers = false)",
    OnlineContext::canManageTransfers() === false
);
assertTest(
    "Cashier is strictly RESTRICTED from settings management (canManageSettings = false)",
    OnlineContext::canManageSettings() === false
);

// Real Accountant (User ID 5) - Restricted from Online Store portal
Auth::clearPermissionCache();
$_SESSION['user_id'] = 5;
$_SESSION['username'] = 'accountant';
$_SESSION['full_name'] = 'Accountant User';
$_SESSION['email'] = 'accountant@curtiss.lk';
$_SESSION['role_id'] = 5;
$_SESSION['role_name'] = 'Accountant';
$_SESSION['role_code'] = ROLE_ACCOUNTANT;
$_SESSION['role_codes'] = [ROLE_ACCOUNTANT];

assertTest(
    "Accountant is strictly RESTRICTED from portal access (canAccess = false)",
    OnlineContext::canAccess() === false
);

// --- TEST SUITE 4: Physical Branch Isolation & Zero-Leakage ---
echo "\n--- 4. Physical Branch Isolation Verification ---\n";

// Verify physical branches in branches table remain 100% intact
$stmtBranches = $db->query("SELECT id, name, code, status FROM branches ORDER BY id ASC");
$branches = $stmtBranches->fetchAll(PDO::FETCH_ASSOC);

assertTest(
    "Physical branches table has active records (untouched by online migration)",
    count($branches) >= 2
);

$branchNames = array_column($branches, 'name');
assertTest(
    "Kandy Branch exists in branches table",
    in_array('Kandy Branch', $branchNames, true)
);
assertTest(
    "Rathnapura Branch exists in branches table",
    in_array('Rathnapura Branch', $branchNames, true)
);

// Verify online context never overwrites physical branch ID in session
$_SESSION['active_branch_id'] = 1;
$_SESSION['branch_id'] = 1;
$onlineId = OnlineContext::getIdentifier();

assertTest(
    "Accessing OnlineContext preserves physical branch ID in session intact",
    $_SESSION['active_branch_id'] === 1 && $_SESSION['branch_id'] === 1 && $onlineId === 'ONLINE'
);

// --- TEST SUITE 5: Navigation Config Integration ---
echo "\n--- 5. Navigation Integration Verification ---\n";

// Set to Admin session to verify navigation config
Auth::clearPermissionCache();
$_SESSION['user_id'] = 2;
$_SESSION['role_id'] = 2;
$_SESSION['role_code'] = ROLE_ADMIN;
$_SESSION['role_codes'] = [ROLE_ADMIN];
$_SESSION['user_branches'] = $branches;

ob_start();
include __DIR__ . '/../includes/nav_shell.php';
$navOutput = ob_get_clean();

assertTest(
    "nav_shell.php outputs 'hasOnlineStore' in window.CURTISS_NAV JSON config",
    str_contains($navOutput, '"hasOnlineStore":true')
);
assertTest(
    "nav_shell.php outputs 'Online Store' category in window.CURTISS_NAV JSON config",
    str_contains($navOutput, 'Online Store')
);
assertTest(
    "nav_shell.php still outputs 'hasPOS' and 'hasDashboard' for regression safety",
    str_contains($navOutput, '"hasPOS"') && str_contains($navOutput, '"hasDashboard"')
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
