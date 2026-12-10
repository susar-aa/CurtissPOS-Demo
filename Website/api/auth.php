<?php
/**
 * Curtiss POS - Customer Authentication API
 * Stage 05: Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth_helper.php';

// Enforce POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit();
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!is_array($data)) {
    $data = $_POST;
}

$action = $data['action'] ?? '';
$csrfToken = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

// CSRF check
if (!WebAuth::verifyCsrfToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token. Please refresh the page.']);
    exit();
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? 'CurtissOnlineStore/1.0';

switch ($action) {
    case 'request_otp':
    case 'resend_otp':
        $phone = trim((string)($data['phone'] ?? ''));
        if ($phone === '') {
            echo json_encode(['success' => false, 'message' => 'Phone number is required.']);
            exit();
        }

        $res = OnlineCustomerAuth::requestOtp($phone, $ip);
        echo json_encode($res);
        break;

    case 'verify_otp':
        $phone = trim((string)($data['phone'] ?? ''));
        $otp = trim((string)($data['otp_code'] ?? ''));

        if ($phone === '' || $otp === '') {
            echo json_encode(['success' => false, 'message' => 'Phone number and verification code are required.']);
            exit();
        }

        $res = OnlineCustomerAuth::verifyOtp($phone, $otp, $ip, $ua);
        if ($res['success'] && !empty($res['token'])) {
            WebAuth::setSessionToken($res['token']);
        }

        echo json_encode($res);
        break;

    case 'logout':
        WebAuth::clearSessionToken();
        echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
        break;
}
