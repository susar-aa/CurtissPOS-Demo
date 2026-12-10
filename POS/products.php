<?php
/**
 * Curtiss POS - Products Route Forwarder
 * Seamlessly consolidates Product Master into unified Inventory page.
 * Safely preserves and forwards query parameters (view=deleted, filters, notifications, pagination).
 */

require_once __DIR__ . '/config/config.php';

Auth::requireAuth();

$qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';

// Build absolute or relative URL to inventory.php
header('Location: inventory.php' . $qs, true, 302);
exit();
