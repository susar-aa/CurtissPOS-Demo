<?php
/**
 * Curtiss POS - KOKO Payments Gateway API Controller
 * Provides REST endpoints for POS terminal:
 * - initiate / create_order
 * - check_status
 * - verify_payment
 * - cancel_order
 * - resend_sms
 * - get_config
 * - save_config
 * - webhook
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/KokoPay.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Support JSON body payloads
$rawBody = file_get_contents('php://input');
$jsonBody = [];
if (!empty($rawBody)) {
    $parsed = json_decode($rawBody, true);
    if (is_array($parsed)) {
        $jsonBody = $parsed;
        if (empty($action) && isset($jsonBody['action'])) {
            $action = $jsonBody['action'];
        }
    }
}

// 1. Webhook endpoint (Public callback from Koko server)
if ($action === 'webhook') {
    try {
        $orderId = $jsonBody['order_id'] ?? $jsonBody['koko_order_id'] ?? $_POST['order_id'] ?? $_GET['order_id'] ?? '';
        $paymentId = $jsonBody['payment_id'] ?? $jsonBody['transaction_id'] ?? $_POST['payment_id'] ?? null;
        $status = strtolower($jsonBody['status'] ?? $_POST['status'] ?? '');

        if (empty($orderId)) {
            echo json_encode(['success' => false, 'message' => 'Missing order_id in webhook']);
            exit();
        }

        if (in_array($status, ['success', 'paid', 'approved', 'completed'], true) || empty($status)) {
            $res = KokoPay::verifyAndMarkPaid($orderId, $paymentId);
            echo json_encode($res);
        } else {
            echo json_encode(['success' => true, 'message' => 'Webhook received with status: ' . $status]);
        }
        exit();
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'message' => 'Webhook error: ' . $e->getMessage()]);
        exit();
    }
}

// 2. Public customer browser return & cancel redirects from Koko gateway
if ($action === 'koko_return' || $action === 'koko_cancel') {
    $orderId = $_GET['orderId'] ?? $_GET['order_id'] ?? $_POST['orderId'] ?? $_POST['order_id'] ?? '';
    $trnId = $_GET['trnId'] ?? $_GET['payment_id'] ?? $_POST['trnId'] ?? $_POST['payment_id'] ?? '';
    $status = strtoupper((string)($_GET['status'] ?? $_POST['status'] ?? ''));

    if ($action === 'koko_cancel' || $status === 'CANCELED' || $status === 'CANCELLED') {
        if (!empty($orderId)) {
            KokoPay::cancelOrder($orderId);
        }
        $isSuccess = false;
        $title = "Payment Cancelled";
        $message = "Your KOKO BNPL payment was cancelled. Please notify the cashier at the counter.";
    } elseif ($status === 'SUCCESS' || $status === 'PAID') {
        if (!empty($orderId)) {
            KokoPay::verifyAndMarkPaid($orderId, $trnId ?: null);
        }
        $isSuccess = true;
        $title = "Payment Successful!";
        $message = "Your KOKO BNPL payment has been processed and verified. The POS register has updated automatically.";
    } else {
        $isSuccess = false;
        $title = "Payment Incomplete";
        $message = "Payment status: " . ($status ?: 'Pending') . ". If you completed payment, the cashier can verify it at the counter.";
    }

    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title) ?> - Curtiss POS</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: 'Outfit', sans-serif; background: #0f172a; color: #f8fafc; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
            .card { background: #1e293b; border: 1px solid #334155; border-radius: 20px; padding: 36px 24px; max-width: 420px; width: 100%; text-align: center; box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
            .badge { display: inline-flex; align-items: center; padding: 6px 16px; border-radius: 999px; font-size: 13px; font-weight: 700; margin-bottom: 16px; }
            .badge-success { background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.3); color: #4ade80; }
            .badge-danger { background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); color: #f87171; }
            h1 { font-size: 22px; font-weight: 800; margin-bottom: 10px; }
            p { font-size: 14px; color: #94a3b8; line-height: 1.5; margin-bottom: 20px; }
            .ref-box { background: #0f172a; border: 1px solid #334155; border-radius: 12px; padding: 12px; font-family: monospace; font-size: 12px; color: #cbd5e1; word-break: break-all; }
        </style>
    </head>
    <body>
        <div class="card">
            <div class="badge <?= $isSuccess ? 'badge-success' : 'badge-danger' ?>">
                <?= $isSuccess ? '✓ Payment Approved' : '✕ ' . htmlspecialchars($title) ?>
            </div>
            <h1><?= htmlspecialchars($title) ?></h1>
            <p><?= htmlspecialchars($message) ?></p>
            <?php if (!empty($orderId)): ?>
                <div class="ref-box">Order Ref: <?= htmlspecialchars($orderId) ?></div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Require authenticated session for terminal & admin actions
Auth::requireAuth();
$user = Auth::user();
$userId = (int)($user['id'] ?? 1);
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

try {
    switch ($action) {
        case 'get_config':
            $config = KokoPay::getConfig();
            // Mask secret in public config response
            if (!empty($config['api_secret']) && !Auth::hasRole(ROLE_SUPER_ADMIN)) {
                $config['api_secret'] = '••••••••' . substr($config['api_secret'], -4);
            }
            echo json_encode(['success' => true, 'config' => $config]);
            break;

        case 'save_config':
            if (!Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit();
            }
            $configData = !empty($jsonBody['settings']) ? $jsonBody['settings'] : (!empty($_POST['settings']) ? $_POST['settings'] : $_POST);
            $saved = KokoPay::saveConfig($configData, $userId);
            echo json_encode(['success' => $saved, 'message' => $saved ? 'Configuration saved successfully.' : 'Failed to save configuration.']);
            break;

        case 'create_order':
        case 'initiate':
            $amount = (float)($jsonBody['amount'] ?? $_POST['amount'] ?? 0);
            $invoiceNo = trim($jsonBody['invoice_no'] ?? $_POST['invoice_no'] ?? '');
            $channel = trim($jsonBody['channel'] ?? $_POST['channel'] ?? 'qr');
            $customerPhone = trim($jsonBody['customer_phone'] ?? $_POST['customer_phone'] ?? '');
            $customerName = trim($jsonBody['customer_name'] ?? $_POST['customer_name'] ?? '');
            $saleId = !empty($jsonBody['sale_id']) ? (int)$jsonBody['sale_id'] : (!empty($_POST['sale_id']) ? (int)$_POST['sale_id'] : null);
            $reqBranchId = !empty($jsonBody['branch_id']) ? (int)$jsonBody['branch_id'] : (!empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : $branchId);

            $result = KokoPay::createPaymentOrder([
                'amount'         => $amount,
                'invoice_no'     => $invoiceNo,
                'channel'        => $channel,
                'customer_phone' => $customerPhone,
                'customer_name'  => $customerName,
                'sale_id'        => $saleId,
                'branch_id'      => $reqBranchId,
                'user_id'        => $userId
            ]);

            echo json_encode($result);
            break;

        case 'check_status':
            $orderId = trim($jsonBody['order_id'] ?? $_POST['order_id'] ?? $_GET['order_id'] ?? '');
            if (empty($orderId)) {
                echo json_encode(['success' => false, 'message' => 'Missing order_id']);
                exit();
            }
            $result = KokoPay::checkOrderStatus($orderId);
            echo json_encode($result);
            break;

        case 'verify_payment':
            $orderId = trim($jsonBody['order_id'] ?? $_POST['order_id'] ?? '');
            $paymentId = trim($jsonBody['payment_id'] ?? $_POST['payment_id'] ?? '');
            $saleId = !empty($jsonBody['sale_id']) ? (int)$jsonBody['sale_id'] : null;

            if (empty($orderId)) {
                echo json_encode(['success' => false, 'message' => 'Missing order_id']);
                exit();
            }
            $result = KokoPay::verifyAndMarkPaid($orderId, $paymentId ?: null, $saleId);
            echo json_encode($result);
            break;

        case 'cancel_order':
            $orderId = trim($jsonBody['order_id'] ?? $_POST['order_id'] ?? '');
            if (empty($orderId)) {
                echo json_encode(['success' => false, 'message' => 'Missing order_id']);
                exit();
            }
            $result = KokoPay::cancelOrder($orderId);
            echo json_encode($result);
            break;

        case 'resend_sms':
            $orderId = trim($jsonBody['order_id'] ?? $_POST['order_id'] ?? '');
            $phone = trim($jsonBody['phone'] ?? $_POST['phone'] ?? '');

            if (empty($orderId) || empty($phone)) {
                echo json_encode(['success' => false, 'message' => 'order_id and phone are required']);
                exit();
            }
            $result = KokoPay::resendSms($orderId, $phone);
            echo json_encode($result);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid or unknown action.']);
            break;
    }
} catch (Throwable $e) {
    Logger::error("koko_api.php error: " . $e->getMessage(), $e);
    echo json_encode(['success' => false, 'message' => 'API Server Exception: ' . $e->getMessage()]);
}
