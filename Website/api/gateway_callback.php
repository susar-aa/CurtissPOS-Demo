<?php
/**
 * Curtiss POS - Storefront Payment Gateway & KOKO Webhook / Callback Handler
 * Stage 07: Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 *
 * Enforces IDEMPOTENCY: Duplicate or delayed callbacks for an already-paid order are safely acknowledged.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../POS/core/OnlinePayment.php';
require_once __DIR__ . '/../../POS/core/Logger.php';

$provider = trim($_GET['provider'] ?? ($_POST['provider'] ?? 'mock'));

// Read payload from POST json or raw body or form fields
$rawPayload = file_get_contents('php://input');
$data = json_decode($rawPayload, true);
if (!is_array($data)) {
    $data = !empty($_POST) ? $_POST : $_GET;
}

if (empty($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Empty callback payload received.']);
    exit();
}

$res = OnlinePayment::handleGatewayCallback($provider, $data);

// Log callback receipt for audit and gateway debugging
Logger::log('gateway_callback.log', sprintf(
    "[%s] Provider: %s | Result: %s | Message: %s | Idempotent: %s",
    date('Y-m-d H:i:s'),
    $provider,
    $res['success'] ? 'SUCCESS' : 'FAILED',
    $res['message'] ?? '',
    ($res['idempotent'] ?? false) ? 'YES' : 'NO'
));

if (!$res['success']) {
    http_response_code(400);
    echo json_encode($res);
    exit();
}

// Return 200 OK acknowledging receipt to gateway
echo json_encode([
    'status'     => 'OK',
    'idempotent' => $res['idempotent'] ?? false,
    'is_paid'    => $res['is_paid'] ?? false,
    'order_id'   => $res['order_id'] ?? null,
    'message'    => $res['message'] ?? 'Callback successfully processed.'
]);
