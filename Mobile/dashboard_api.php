<?php
/**
 * Curtiss POS Mobile - Dashboard API Gateway
 * Delegates to POS/dashboard_api.php for 100% feature and calculation parity.
 */
$posBasePath = file_exists(__DIR__ . '/../POS/dashboard_api.php') ? __DIR__ . '/../POS' : __DIR__ . '/..';
require_once $posBasePath . '/dashboard_api.php';

