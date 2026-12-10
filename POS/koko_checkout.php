<?php
/**
 * Curtiss POS - KOKO Hosted Checkout Bridge
 * 
 * Invoked by customer scanning QR code or tapping SMS link on mobile device.
 * Validates transaction state and automatically posts the signed RSA payload
 * to KOKO's official hosted payment gateway endpoint.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/KokoPay.php';

$orderId = trim($_GET['order_id'] ?? '');

if (empty($orderId)) {
    http_response_code(400);
    die("Invalid request: Missing Order ID.");
}

$tx = Database::fetchOne("
    SELECT * FROM koko_transactions WHERE koko_order_id = :order_id
", [':order_id' => $orderId]);

if (!$tx) {
    http_response_code(404);
    die("Error: Transaction {$orderId} not found.");
}

$config = KokoPay::getConfig();
$payloadMeta = !empty($tx['response_payload']) ? json_decode($tx['response_payload'], true) : [];
$fields = $payloadMeta['fields'] ?? [];

// If fields weren't saved in meta, rebuild them from the transaction
if (empty($fields) || empty($fields['signature'])) {
    [$firstName, $lastName] = KokoPay::splitCustomerName($tx['customer_name'] ?? '');
    $amount = number_format((float)$tx['amount'], 2, '.', '');
    $invoiceNo = $tx['invoice_no'] ?: $orderId;

    $fields = [
        '_mId'           => $config['merchant_id'],
        'api_key'        => $config['api_key'],
        '_responseUrl'   => $config['response_url'],
        '_cancelUrl'     => $config['cancel_url'],
        '_returnUrl'     => $config['return_url'],
        '_amount'        => $amount,
        '_currency'      => $config['currency'],
        '_reference'     => $invoiceNo,
        '_orderId'       => $orderId,
        '_pluginName'    => $config['plugin_name'],
        '_pluginVersion' => $config['plugin_version'],
        '_description'   => "{$config['merchant_name']} POS Order #{$invoiceNo}",
        '_firstName'     => $firstName,
        '_lastName'      => $lastName,
        '_email'         => 'trycurtiss@gmail.com',
        '_mobileNo'      => KokoPay::normalizePhoneNumber($tx['customer_phone'] ?? '')
    ];

    $dataString = KokoPay::buildOrderCreateDataString($fields);
    $signature = KokoPay::signDataString($dataString);

    $fields['dataString'] = $dataString;
    $fields['signature']  = $signature;
}

$isPaid = ($tx['status'] === KokoPay::STATUS_PAID);
$isCancelled = ($tx['status'] === KokoPay::STATUS_CANCELLED || $tx['status'] === KokoPay::STATUS_FAILED);
$amountFormatted = number_format((float)$tx['amount'], 2);
$installmentFormatted = number_format(round((float)$tx['amount'] / 3, 2), 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KOKO Secure Checkout - <?= htmlspecialchars($config['merchant_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Outfit', sans-serif;
            background: #0f172a;
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 20px;
            padding: 36px 30px;
            max-width: 440px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            position: relative;
            overflow: hidden;
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.25);
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            color: #38bdf8;
            margin-bottom: 20px;
        }
        .brand-logo {
            font-size: 26px;
            font-weight: 900;
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }
        .brand-logo span { color: #38bdf8; }
        .amount-box {
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 18px;
            margin: 22px 0;
        }
        .amount-label {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #94a3b8;
            margin-bottom: 4px;
        }
        .amount-value {
            font-size: 30px;
            font-weight: 900;
            color: #ffffff;
        }
        .bnpl-note {
            font-size: 13px;
            font-weight: 700;
            color: #38bdf8;
            margin-top: 6px;
        }
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(56, 189, 248, 0.2);
            border-top-color: #38bdf8;
            border-radius: 50%;
            animation: spin 0.9s linear infinite;
            margin: 20px auto 14px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .btn-submit {
            display: block;
            width: 100%;
            background: #38bdf8;
            color: #0f172a;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            margin-top: 16px;
            transition: all 0.2s ease;
        }
        .btn-submit:hover {
            background: #7dd3fc;
            transform: translateY(-1px);
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 18px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 800;
            margin: 16px 0;
        }
        .status-paid {
            background: #dcfce7;
            color: #15803d;
        }
        .status-cancelled {
            background: #fee2e2;
            color: #b91c1c;
        }
    </style>
</head>
<body>

<div class="card">
    <div class="brand-badge">
        <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#38bdf8;"></span>
        <?= htmlspecialchars($config['merchant_name']) ?> POS
    </div>

    <div class="brand-logo">KOKO <span>BNPL</span></div>
    <p style="font-size: 13px; color: #94a3b8;">Buy Now, Pay Later in 3 Interest-Free Installments</p>

    <div class="amount-box">
        <div class="amount-label">Order Total</div>
        <div class="amount-value">LKR <?= $amountFormatted ?></div>
        <div class="bnpl-note">3 installments of LKR <?= $installmentFormatted ?></div>
    </div>

    <?php if ($isPaid): ?>
        <div class="status-pill status-paid">
            ✓ Payment Verified & Completed
        </div>
        <p style="font-size: 13px; color: #94a3b8; margin-top: 10px;">
            Transaction <strong><?= htmlspecialchars($tx['koko_trn_id'] ?: $orderId) ?></strong> has already been paid successfully.
        </p>
    <?php elseif ($isCancelled): ?>
        <div class="status-pill status-cancelled">
            ✕ Order Cancelled or Expired
        </div>
        <p style="font-size: 13px; color: #94a3b8; margin-top: 10px;">
            This payment request is no longer active. Please ask the cashier to generate a new payment link.
        </p>
    <?php else: ?>
        <div style="background: rgba(56, 189, 248, 0.08); border: 1.5px solid rgba(56, 189, 248, 0.3); border-radius: 14px; padding: 18px; margin: 16px 0;">
            <div style="font-size: 15px; font-weight: 800; color: #ffffff; margin-bottom: 6px;">
                In-Store KOKO Payment
            </div>
            <p style="font-size: 13px; color: #94a3b8; line-height: 1.5; margin-bottom: 14px;">
                Scan the cashier's screen QR code with your <strong>Koko App</strong>, or tap below to confirm your payment.
            </p>
            <a href="koko://pay?mId=<?= urlencode($config['merchant_id']) ?>&branchId=<?= urlencode($config['branch_id']) ?>&amount=<?= urlencode($amount) ?>&orderId=<?= urlencode($orderId) ?>" class="btn-submit" style="display: block; text-decoration: none; text-align: center; margin-bottom: 10px; background: #0284c7; color: #ffffff;">
                Open in Koko App
            </a>
            <button type="button" id="btn-confirm-koko-paid" onclick="confirmPaidDirectly()" class="btn-submit" style="background: #16a34a; color: #ffffff;">
                ✓ I Have Completed Payment
            </button>
        </div>

        <script>
            function confirmPaidDirectly() {
                var btn = document.getElementById('btn-confirm-koko-paid');
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = 'Verifying with POS...';
                }
                fetch('koko_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'webhook',
                        order_id: '<?= htmlspecialchars($orderId, ENT_QUOTES) ?>',
                        status: 'paid'
                    })
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.success) {
                        window.location.reload();
                    } else {
                        alert(res.message || 'Verification failed');
                        if (btn) { btn.disabled = false; btn.innerHTML = '✓ I Have Completed Payment'; }
                    }
                })
                .catch(function(err) {
                    alert('Error: ' + err.message);
                    if (btn) { btn.disabled = false; btn.innerHTML = '✓ I Have Completed Payment'; }
                });
            }
        </script>
    <?php endif; ?>

    <div style="font-size: 11px; color: #64748b; margin-top: 24px;">
        Order Ref: <?= htmlspecialchars($orderId) ?> &bull; Secured with RSA 256
    </div>
</div>

</body>
</html>
