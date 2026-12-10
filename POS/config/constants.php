<?php
/**
 * Curtiss POS - System Constants
 */

define('APP_NAME', 'CurtissPOS');
define('APP_VERSION', '2.0.0-Demo');
define('APP_ROOT', dirname(__DIR__));

// Database Configuration (Dynamic Environment Auto-Switching)
$isProductionVPS = isset($_SERVER['HTTP_HOST']) && (
    str_contains($_SERVER['HTTP_HOST'], 'demo.trycurtiss.com') ||
    str_contains($_SERVER['HTTP_HOST'], 'trycurtiss.com')
);

if ($isProductionVPS) {
    // VPS Server Database Credentials (demo.trycurtiss.com)
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'curtiss_pos_demo');
    define('DB_USER', 'curtiss_demo');
    define('DB_PASS', ''); // Set live demo DB password on VPS
} else {
    // Local XAMPP Environment Credentials
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'curtiss_pos_demo');
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

// Session & Security Settings
define('SESSION_NAME', 'CURTISS_DEMO_SESS');
define('DEFAULT_INACTIVITY_TIMEOUT', 3600); // 1 hour (3600 seconds)

// Role Codes
define('ROLE_SUPER_ADMIN', 'super_admin');
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_CASHIER', 'cashier');
define('ROLE_ACCOUNTANT', 'accountant');
define('ROLE_SPECIAL_USER', 'special_user');

// Logging
define('LOG_PATH', APP_ROOT . '/storage/logs/app.log');
