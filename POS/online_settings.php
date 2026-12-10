<?php
/**
 * Curtiss POS - Online Store Dedicated Settings Panel Controller
 * Stage 02: Full Settings Management Terminal
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/OnlineContext.php';
require_once __DIR__ . '/core/View.php';

// Enforce backend access boundary (Super Admin, Admin, Manager)
OnlineContext::requireAccess();

$pageTitle = 'Online Store Configuration & Policies';
$user = Auth::user();
$settings = OnlineContext::getAllSettings();
$canManageSettings = OnlineContext::canManageSettings();

View::renderOnline('online/settings', [
    'user'              => $user,
    'settings'          => $settings,
    'canManageSettings' => $canManageSettings,
], $pageTitle);
