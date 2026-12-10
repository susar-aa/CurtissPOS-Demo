<?php
/**
 * Curtiss POS - Online Store Management Dashboard Controller
 * Stage 02: Initial Online Store Dashboard Shell & Foundation Management
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/OnlineContext.php';
require_once __DIR__ . '/core/OnlineAccounting.php';
require_once __DIR__ . '/core/View.php';

// 1. Enforce backend authorization boundary (Super Admin, Admin, Manager)
OnlineContext::requireAccess();

// 2. Prepare View Data
$pageTitle = 'Online Store Dashboard';
$user = Auth::user();
$settings = OnlineContext::getAllSettings();
$canManageSettings = OnlineContext::canManageSettings();
$canManageTransfers = OnlineContext::canManageTransfers();
$metrics = OnlineAccounting::getDashboardMetrics();

// 3. Render View via View::renderOnline
View::renderOnline('online/dashboard', [
    'user'               => $user,
    'settings'           => $settings,
    'canManageSettings'  => $canManageSettings,
    'canManageTransfers' => $canManageTransfers,
    'metrics'            => $metrics,
], $pageTitle);
