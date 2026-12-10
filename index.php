<?php
/**
 * CurtissPOS Root Router
 * Automatically forwards to POS application.
 */
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
header('Location: ' . $base . '/POS/index.php');
exit;
