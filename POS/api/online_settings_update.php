<?php
/**
 * Curtiss POS - Online Store Foundation Settings Update API
 * Stage 01: Securely updates online_settings with CSRF verification and audit logging.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/Database.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Enforce authentication and permissions
if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.'], JSON_UNESCAPED_SLASHES);
    exit();
}

if (!OnlineContext::canManageSettings()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Permission denied: Requires Admin or Super Admin role.'], JSON_UNESCAPED_SLASHES);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed. POST required.'], JSON_UNESCAPED_SLASHES);
    exit();
}

// 2. Validate CSRF Token
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data)) {
    $data = $_POST;
}

$csrfToken = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (empty($csrfToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Security token invalid or expired (CSRF).'], JSON_UNESCAPED_SLASHES);
    exit();
}

// 3. Process Settings Updates
$allowedKeys = [
    'store_name',
    'store_domain',
    'store_status',
    'store_contact_phone',
    'store_contact_email',
    'stock_reservation_days',
    'islandwide_delivery_enabled',
    'default_delivery_fee',
    'free_delivery_threshold',
];

$updated = [];
$errors = [];
$userId = (int)($_SESSION['user_id'] ?? 0);

foreach ($allowedKeys as $key) {
    if (array_key_exists($key, $data)) {
        $val = trim((string)$data[$key]);

        // Validation rules
        if ($key === 'stock_reservation_days' && (!ctype_digit($val) || (int)$val < 1 || (int)$val > 30)) {
            $errors[] = "Stock reservation days must be an integer between 1 and 30.";
            continue;
        }
        if ($key === 'store_status' && !in_array($val, ['active', 'maintenance'], true)) {
            $errors[] = "Store status must be 'active' or 'maintenance'.";
            continue;
        }
        if (($key === 'default_delivery_fee' || $key === 'free_delivery_threshold') && (!is_numeric($val) || (float)$val < 0)) {
            $errors[] = "Amounts must be non-negative numeric values.";
            continue;
        }

        $res = OnlineContext::setSetting($key, $val, $userId);
        if ($res) {
            $updated[$key] = $val;
        }
    }
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors], JSON_UNESCAPED_SLASHES);
    exit();
}

echo json_encode([
    'success' => true,
    'message' => 'Online Store settings updated successfully.',
    'updated' => $updated,
], JSON_UNESCAPED_SLASHES);
