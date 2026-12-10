<?php
/**
 * Curtiss POS - Universal Application Router & Clean URL Engine
 * Handles routing for both Apache (.htaccess) and Nginx web servers.
 */

require_once __DIR__ . '/config/config.php';

// Parse request path
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$posDir = preg_replace('/\/[^\/]+\.php$/', '', $scriptName);
$posDir = rtrim($posDir, '/');

// Strip base directory from request URI if hosted in subdirectory
if (!empty($posDir) && str_starts_with($requestUri, $posDir)) {
    $requestUri = substr($requestUri, strlen($posDir));
}

$path = trim($requestUri, '/');

// 1. Root path redirect (System Intro Gateway)
if (empty($path) || $path === 'index.php') {
    if (Auth::isLoggedIn()) {
        header('Location: ' . Auth::getDefaultRedirectUrl());
    } else {
        header('Location: ' . ($posDir !== '' ? $posDir : '') . '/intro');
    }
    exit();
}

// 2. Handle /reports/{type} routes
if (preg_match('/^reports\/([a-zA-Z0-9_-]+)$/', $path, $matches)) {
    $_GET['type'] = $matches[1];
    require __DIR__ . '/reports.php';
    exit();
}

// 2b. Handle /online and /online/{module} sub-routes (Online Store Management Panel)
if ($path === 'online') {
    header('Location: online_dashboard');
    exit();
}
if (preg_match('/^online\/([a-zA-Z0-9_-]+)$/', $path, $matches)) {
    $onlineModule = $matches[1];
    $onlineFile = __DIR__ . '/online_' . $onlineModule . '.php';
    if (file_exists($onlineFile)) {
        require $onlineFile;
        exit();
    }
}

// 3. Handle direct clean URL to .php file (e.g., /login -> login.php)
$targetFile = __DIR__ . '/' . $path . '.php';
if (file_exists($targetFile)) {
    require $targetFile;
    exit();
}

// 4. Handle static files (css, js, images, fonts)
$staticFile = __DIR__ . '/' . $path;
if (file_exists($staticFile) && !is_dir($staticFile)) {
    return false;
}

// 5. 404 Fallback
http_response_code(404);
include __DIR__ . '/views/errors/404.php';
exit();
