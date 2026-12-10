<?php
/**
 * Curtiss POS Mobile - Application Router & Entry Point
 * Routes between role-based views (Cashier, Manager, Admin)
 * and maintains session authentication and branch context.
 */

$posBasePath = file_exists(__DIR__ . '/../POS/config/config.php') ? __DIR__ . '/../POS' : __DIR__ . '/..';
require_once $posBasePath . '/config/config.php';
require_once $posBasePath . '/core/Auth.php';

// Ensure PWA / browser never serves stale cached HTML/PHP views
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$page = trim($_GET['page'] ?? '');

// 1. Unauthenticated Routing
if (!Auth::isLoggedIn()) {
    if ($page === 'login') {
        require __DIR__ . '/views/login.php';
        exit;
    }
    // Default to intro animation on first launch
    require __DIR__ . '/views/intro.php';
    exit;
}

// 2. Authenticated User Resolution
$currentUser = Auth::user();
$userRole = strtolower($currentUser['role_code'] ?? 'cashier');

// 3. Default Page Resolution by Role
if (empty($page) || $page === 'login' || $page === 'intro') {
    if (in_array($userRole, ['super_admin', 'admin', 'manager'])) {
        $page = 'dashboard';
    } else {
        $page = 'pos';
    }
}

// 4. Role Authorization & View Dispatch
switch ($page) {
    case 'pos':
        // Accessible by Cashier, Manager, Admin, Super Admin
        require __DIR__ . '/views/pos.php';
        break;

    case 'stock_adjust':
        // Accessible by Cashier, Manager, Admin, Super Admin
        require __DIR__ . '/views/stock_adjust.php';
        break;

    case 'dashboard':
        if (!in_array($userRole, ['super_admin', 'admin', 'manager'])) {
            header('Location: index.php?page=pos');
            exit;
        }
        require __DIR__ . '/views/dashboard.php';
        break;

    case 'audit_logs':
        if (!in_array($userRole, ['super_admin', 'admin'])) {
            header('Location: index.php?page=pos');
            exit;
        }
        require __DIR__ . '/views/audit_logs.php';
        break;

    case 'payments':
        if (!in_array($userRole, ['super_admin', 'admin'])) {
            header('Location: index.php?page=pos');
            exit;
        }
        require __DIR__ . '/views/payments.php';
        break;

    case 'grns':
        if (!in_array($userRole, ['super_admin', 'admin'])) {
            header('Location: index.php?page=pos');
            exit;
        }
        require __DIR__ . '/views/grns.php';
        break;

    case 'day_end':
        if (!in_array($userRole, ['super_admin', 'admin', 'manager'])) {
            header('Location: index.php?page=pos');
            exit;
        }
        require __DIR__ . '/views/day_end.php';
        break;

    default:
        // Fallback to default page
        $fallback = in_array($userRole, ['super_admin', 'admin', 'manager']) ? 'dashboard' : 'pos';
        header('Location: index.php?page=' . $fallback);
        exit;
}

