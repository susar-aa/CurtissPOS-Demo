<?php
/**
 * Curtiss POS - Storefront Order Confirmation / Success Page
 * Stage 06: Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/../../POS/core/OnlineOrder.php';
require_once __DIR__ . '/../../POS/core/OnlinePayment.php';
require_once __DIR__ . '/../../POS/core/Database.php';

$orderNumber = trim($_GET['order_number'] ?? '');
if ($orderNumber === '') {
    header('Location: index.php');
    exit();
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `order_number` = :ord LIMIT 1");
$stmt->execute([':ord' => $orderNumber]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: index.php');
    exit();
}

// Fetch line items
$itemStmt = $db->prepare("SELECT * FROM `online_order_items` WHERE `order_id` = :oid ORDER BY `id` ASC");
$itemStmt->execute([':oid' => $order['id']]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch bank slips if bank transfer order
$bankSlips = OnlinePayment::getOrderBankSlips((int)$order['id']);
$latestSlip = !empty($bankSlips) ? $bankSlips[0] : null;

$pageTitle = "Order Confirmed: #{$order['order_number']} — CurtissPOS";
require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 640px; margin: 32px auto; display: flex; flex-direction: column; gap: 24px;">

    <!-- Success Hero Card -->
    <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 36px 28px; text-align: center; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; align-items: center; gap: 14px;">
        <div style="width: 56px; height: 56px; border-radius: 50%; background: #dcfce7; color: #15803d; display: flex; align-items: center; justify-content: center;">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>

        <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">
            Thank you! Your order has been placed.
        </h1>

        <div style="font-size: 14px; color: #64748b;">
            Order Reference: <strong style="color: #0f172a; font-family: monospace; font-size: 15px;"><?= htmlspecialchars($order['order_number']) ?></strong>
        </div>

        <!-- 3-Day Stock Reservation Pill -->
        <div style="background: #f8fafc; border: 1px solid var(--kk-border); border-radius: 12px; padding: 12px 18px; margin-top: 6px; font-size: 12px; color: #475569; display: flex; align-items: center; gap: 8px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0f172a" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            <span>Stock reserved until <strong><?= date('d M Y, h:i A', strtotime($order['reserved_until'])) ?></strong> (3 days)</span>
        </div>
    </div>

    <!-- Order Details Card -->
    <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px;">
        <h3 style="font-size: 15px; font-weight: 800; color: #0f172a; border-bottom: 1px solid var(--kk-border); padding-bottom: 10px;">
            Order Details & Items
        </h3>

        <div style="display: flex; flex-direction: column; gap: 10px;">
            <?php foreach ($items as $it): ?>
                <div style="display: flex; justify-content: space-between; font-size: 13px;">
                    <div>
                        <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($it['product_title']) ?></div>
                        <div style="font-size: 11.5px; color: #64748b;">Qty: <?= $it['quantity'] ?> × LKR <?= number_format((float)$it['unit_price'], 2) ?></div>
                    </div>
                    <strong style="color: #0f172a;">LKR <?= number_format((float)$it['subtotal'], 2) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="border-top: 1px solid var(--kk-border); padding-top: 12px; display: flex; flex-direction: column; gap: 6px; font-size: 13px; color: #64748b;">
            <div style="display: flex; justify-content: space-between;">
                <span>Subtotal</span>
                <strong style="color: #0f172a;">LKR <?= number_format((float)$order['subtotal'], 2) ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span>Delivery Fee</span>
                <strong style="color: <?= (float)$order['delivery_fee'] == 0 ? '#15803d' : '#0f172a' ?>;">
                    <?= (float)$order['delivery_fee'] == 0 ? 'FREE' : 'LKR ' . number_format((float)$order['delivery_fee'], 2) ?>
                </strong>
            </div>
            <div style="border-top: 1px solid var(--kk-border); padding-top: 10px; display: flex; justify-content: space-between; font-size: 15px; font-weight: 800; color: #0f172a;">
                <span>Total Amount</span>
                <span>LKR <?= number_format((float)$order['total_amount'], 2) ?></span>
            </div>
        </div>
    </div>

    <!-- Shipping & Payment Summary -->
    <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 14px;">
        <h3 style="font-size: 15px; font-weight: 800; color: #0f172a; border-bottom: 1px solid var(--kk-border); padding-bottom: 10px;">
            Shipping & Payment Method
        </h3>

        <div style="font-size: 13px; color: #334155; line-height: 1.5;">
            <div><strong>Deliver to:</strong> <?= htmlspecialchars($order['customer_name']) ?> (<?= htmlspecialchars($order['customer_phone']) ?>)</div>
            <div><?= htmlspecialchars($order['delivery_address']) ?>, <?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['district']) ?></div>
            <div style="margin-top: 8px; display: flex; align-items: center; gap: 8px;">
                <strong>Payment Method:</strong>
                <span class="kk-badge kk-badge-gray" style="text-transform: uppercase;">
                    <?= htmlspecialchars($order['payment_method']) ?>
                </span>
                <?php
                $pStatus = $order['payment_status'];
                $pClass = 'kk-badge-gray';
                if ($pStatus === 'paid') $pClass = 'kk-badge-green';
                elseif ($pStatus === 'awaiting_verification') $pClass = 'kk-badge-yellow';
                elseif ($pStatus === 'failed') $pClass = 'kk-badge-red';
                ?>
                <span class="kk-badge <?= $pClass ?>" style="text-transform: uppercase;">
                    <?= htmlspecialchars(str_replace('_', ' ', $pStatus)) ?>
                </span>
            </div>
        </div>

        <?php if ($order['payment_method'] === 'bank_transfer'): ?>
            <div style="background: #f8fafc; border: 1px solid var(--kk-border); border-radius: 12px; padding: 14px; font-size: 12px; color: #475569; line-height: 1.6;">
                <strong style="color: #0f172a; display: block; margin-bottom: 4px;">Bank Transfer Deposit Accounts:</strong>
                <div>Bank: <strong>Commercial Bank of Ceylon</strong></div>
                <div>Account Name: <strong>CurtissPOS (Pvt) Ltd</strong></div>
                <div>Account Number: <strong>1000 2345 6789</strong></div>
                <div>Branch: <strong>Kurunegala Main Branch</strong></div>
                <div style="margin-top: 6px; color: #b45309; font-weight: 600;">Please mention your Order Number <em><?= htmlspecialchars($order['order_number']) ?></em> as the transfer reference.</div>
            </div>

            <!-- Bank Slip Upload Component -->
            <div style="background: #ffffff; border: 1px dashed var(--kk-border); border-radius: 14px; padding: 18px; display: flex; flex-direction: column; gap: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <strong style="font-size: 13.5px; color: #0f172a;">Bank Deposit Receipt Proof</strong>
                    <?php if ($latestSlip): ?>
                        <?php if ($latestSlip['status'] === 'approved'): ?>
                            <span class="kk-badge kk-badge-green">Payment Approved</span>
                        <?php elseif ($latestSlip['status'] === 'rejected'): ?>
                            <span class="kk-badge kk-badge-red">Receipt Rejected</span>
                        <?php else: ?>
                            <span class="kk-badge kk-badge-yellow">Awaiting Review</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="kk-badge kk-badge-gray">No Receipt Uploaded</span>
                    <?php endif; ?>
                </div>

                <?php if ($latestSlip && $latestSlip['status'] === 'rejected'): ?>
                    <div style="background: #fee2e2; border: 1px solid #fca5a5; border-radius: 10px; padding: 10px 14px; font-size: 12px; color: #b91c1c;">
                        <strong>Rejection Reason:</strong> <?= htmlspecialchars($latestSlip['rejection_reason'] ?? 'Please check deposit amount and re-upload.') ?>
                    </div>
                <?php endif; ?>

                <?php if ($latestSlip && !empty($latestSlip['file_path'])): ?>
                    <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid var(--kk-border); border-radius: 10px; padding: 10px 14px; font-size: 12px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                            <div>
                                <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($latestSlip['file_name']) ?></div>
                                <div style="color: #94a3b8; font-size: 11px;">Uploaded on <?= date('d M Y, H:i', strtotime($latestSlip['uploaded_at'])) ?> (<?= number_format($latestSlip['file_size'] / 1024, 1) ?> KB)</div>
                            </div>
                        </div>
                        <a href="<?= htmlspecialchars($latestSlip['file_path']) ?>" target="_blank" class="kk-btn kk-btn-secondary" style="padding: 4px 10px; font-size: 11.5px; text-decoration: none;">
                            View Proof
                        </a>
                    </div>
                <?php endif; ?>

                <?php if (!$latestSlip || $latestSlip['status'] !== 'approved'): ?>
                    <form id="slipUploadForm" onsubmit="handleUploadBankSlip(event)" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 10px; margin-top: 4px;">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <input type="hidden" name="order_number" value="<?= htmlspecialchars($order['order_number']) ?>">
                        <input type="hidden" name="action" value="upload_slip">

                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            <label style="font-size: 11.5px; font-weight: 700; color: #475569;">
                                <?= $latestSlip ? 'Upload New / Corrected Receipt (JPG, PNG, PDF — Max 5MB):' : 'Select Bank Slip or Transfer Screenshot (JPG, PNG, PDF — Max 5MB):' ?>
                            </label>
                            <input type="file" name="slip_file" id="slipFileInput" accept="image/jpeg,image/png,application/pdf" required
                                   style="font-size: 12px; padding: 8px; border: 1px solid var(--kk-border); border-radius: 8px; background: #ffffff;">
                        </div>

                        <div id="slipUploadMsg" style="display: none; padding: 8px 12px; border-radius: 8px; font-size: 12px;"></div>

                        <button type="submit" id="btnUploadSlip" class="kk-btn kk-btn-primary" style="align-self: flex-start; height: 36px; padding: 0 16px; font-size: 12.5px;">
                            <span><?= $latestSlip ? 'Re-upload Deposit Proof' : 'Upload Bank Deposit Proof' ?></span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Navigation Actions -->
    <div style="display: flex; gap: 12px; justify-content: center; margin-top: 8px; flex-wrap: wrap;">
        <a href="track.php?order_number=<?= urlencode($order['order_number']) ?>&phone=<?= urlencode($order['customer_phone']) ?>" class="kk-btn kk-btn-primary" style="padding: 10px 24px;">
            <span>Track Delivery</span>
        </a>
        <a href="profile.php" class="kk-btn kk-btn-secondary" style="padding: 10px 24px;">
            <span>View in My Account</span>
        </a>
        <a href="index.php" class="kk-btn kk-btn-secondary" style="padding: 10px 24px;">
            <span>Continue Shopping</span>
        </a>
    </div>

</div>

<script>
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

async function handleUploadBankSlip(e) {
    e.preventDefault();

    const form = document.getElementById('slipUploadForm');
    const msgEl = document.getElementById('slipUploadMsg');
    const btn = document.getElementById('btnUploadSlip');
    const fileInput = document.getElementById('slipFileInput');

    if (!fileInput.files || fileInput.files.length === 0) {
        msgEl.style.display = 'block';
        msgEl.style.background = '#fee2e2';
        msgEl.style.color = '#b91c1c';
        msgEl.textContent = 'Please choose a bank receipt file first.';
        return;
    }

    const formData = new FormData(form);
    formData.append('csrf_token', CSRF_TOKEN);

    btn.disabled = true;
    btn.innerHTML = '<span>Uploading Proof...</span>';
    msgEl.style.display = 'none';

    try {
        const resp = await fetch('api/payments.php', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: formData
        });
        const res = await resp.json();

        if (res.success) {
            msgEl.style.display = 'block';
            msgEl.style.background = '#dcfce7';
            msgEl.style.color = '#15803d';
            msgEl.textContent = res.message || 'Receipt uploaded successfully! Refreshing...';
            setTimeout(() => {
                window.location.reload();
            }, 1200);
        } else {
            msgEl.style.display = 'block';
            msgEl.style.background = '#fee2e2';
            msgEl.style.color = '#b91c1c';
            msgEl.textContent = res.message || 'Failed to upload receipt.';
            btn.disabled = false;
            btn.innerHTML = '<span>Upload Bank Deposit Proof</span>';
        }
    } catch (err) {
        msgEl.style.display = 'block';
        msgEl.style.background = '#fee2e2';
        msgEl.style.color = '#b91c1c';
        msgEl.textContent = 'Network error while uploading. Please try again.';
        btn.disabled = false;
        btn.innerHTML = '<span>Upload Bank Deposit Proof</span>';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
