<?php
/**
 * Curtiss POS - Storefront Customer Order Tracking
 * Stage 08: Order Fulfillment, Dispatching, Courier Tracking & Returns/Cancellations
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/../POS/core/OnlineFulfillment.php';
require_once __DIR__ . '/../POS/core/OnlineCustomerProfile.php';

$customer = WebAuth::getCustomer();
$customerId = $customer ? (int)$customer['id'] : null;

$orderNumber = trim((string)($_GET['order_number'] ?? ''));
$phone = trim((string)($_GET['phone'] ?? ($customer['phone'] ?? '')));

$trackingResult = null;
if ($orderNumber !== '' && $phone !== '') {
    $trackingResult = OnlineFulfillment::trackPublicShipment($orderNumber, $phone);
}

// Recent orders for logged-in customer for quick tracking
$myRecentOrders = [];
if ($customerId) {
    $recentData = OnlineCustomerProfile::getCustomerOnlineOrders($customerId, 1, 5);
    $myRecentOrders = $recentData['orders'] ?? [];
}

$pageTitle = "Track Your Order — CurtissPOS";
require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 760px; margin: 32px auto; display: flex; flex-direction: column; gap: 24px;">

    <!-- Track Order Hero Header -->
    <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 32px 28px; text-align: center; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; align-items: center; gap: 12px;">
        <div style="width: 52px; height: 52px; border-radius: 50%; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center;">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="1" y="3" width="15" height="13"></rect>
                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                <circle cx="5.5" cy="18.5" r="2.5"></circle>
                <circle cx="18.5" cy="18.5" r="2.5"></circle>
            </svg>
        </div>

        <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">
            Track Your Delivery
        </h1>
        <p style="font-size: 13.5px; color: #64748b; margin: 0; max-width: 480px; line-height: 1.5;">
            Enter your order reference and the phone number used at checkout to view real-time courier updates.
        </p>

        <!-- Search Form -->
        <form method="GET" action="track.php" style="width: 100%; max-width: 520px; display: flex; flex-direction: column; gap: 12px; margin-top: 10px;">
            <div style="display: flex; flex-direction: column; gap: 4px; text-align: left;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Order Number *</label>
                <input type="text" name="order_number" value="<?= htmlspecialchars($orderNumber, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. ORD-ONL-20261130-A1B2" required
                       style="padding: 11px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: monospace; font-weight: 700; outline: none;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 4px; text-align: left;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Phone Number (or last 4 digits) *</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 0771234567" required
                       style="padding: 11px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600; outline: none;">
            </div>

            <button type="submit" class="kk-btn kk-btn-primary" style="height: 44px; font-size: 14px; border-radius: 12px; margin-top: 4px;">
                <span>Track Package</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </button>
        </form>

        <?php if (!empty($myRecentOrders) && empty($orderNumber)): ?>
            <div style="margin-top: 8px; width: 100%; max-width: 520px; text-align: left; border-top: 1px solid var(--kk-border); padding-top: 14px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Or select a recent order:</span>
                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px;">
                    <?php foreach ($myRecentOrders as $ro): ?>
                        <a href="track.php?order_number=<?= urlencode($ro['order_number']) ?>&phone=<?= urlencode($customer['phone'] ?? '') ?>"
                           style="padding: 5px 12px; border-radius: 999px; background: #f1f5f9; color: #0f172a; font-size: 11.5px; font-weight: 700; text-decoration: none; border: 1px solid var(--kk-border);">
                            <?= htmlspecialchars($ro['order_number']) ?> (<?= htmlspecialchars($ro['order_status']) ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Tracking Results Card -->
    <?php if ($trackingResult !== null): ?>
        <?php if ($trackingResult['success']): ?>
            <?php
            $st = $trackingResult['order_status'];
            $ship = $trackingResult['shipment'];
            $steps = ['processing', 'packed', 'dispatched', 'delivered'];
            $stIdx = array_search($st, $steps, true);
            if ($stIdx === false) {
                $stIdx = ($st === 'cancelled' || $st === 'returned') ? -1 : 0;
            }
            ?>
            <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 28px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 20px;">
                
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--kk-border); padding-bottom: 14px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <div style="font-size: 11.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">Order Reference</div>
                        <h2 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 2px 0 0 0; font-family: monospace;">
                            <?= htmlspecialchars($trackingResult['order_number']) ?>
                        </h2>
                    </div>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <span class="kk-badge kk-badge-gray" style="text-transform: uppercase;">
                            <?= htmlspecialchars($trackingResult['payment_method']) ?>
                        </span>
                        <?php
                        $stPillCls = 'kk-badge-gray';
                        if ($st === 'delivered') $stPillCls = 'kk-badge-green';
                        elseif ($st === 'dispatched' || $st === 'packed') $stPillCls = 'kk-badge-yellow';
                        elseif ($st === 'cancelled' || $st === 'returned') $stPillCls = 'kk-badge-red';
                        ?>
                        <span class="kk-badge <?= $stPillCls ?>" style="text-transform: capitalize; font-size: 12px; padding: 4px 12px;">
                            <?= htmlspecialchars(str_replace('_', ' ', $st)) ?>
                        </span>
                    </div>
                </div>

                <!-- Courier Waybill Details Banner (If Dispatched) -->
                <?php if ($ship): ?>
                    <div style="background: #f8fafc; border: 1px solid var(--kk-border); border-radius: 14px; padding: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <div style="width: 44px; height: 44px; border-radius: 12px; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center;">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon></svg>
                            </div>
                            <div>
                                <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Courier Partner</div>
                                <div style="font-size: 14px; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($ship['courier_name']) ?></div>
                                <div style="font-size: 12px; color: #64748b; font-family: monospace;">Waybill: <strong><?= htmlspecialchars($ship['tracking_number']) ?></strong></div>
                            </div>
                        </div>

                        <?php if (!empty($ship['tracking_url'])): ?>
                            <a href="<?= htmlspecialchars($ship['tracking_url']) ?>" target="_blank" rel="noopener noreferrer" class="kk-btn kk-btn-primary" style="padding: 8px 16px; font-size: 12px; text-decoration: none;">
                                <span>Track on Courier Site</span>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Progress Stepper Timeline -->
                <?php if ($st !== 'cancelled' && $st !== 'returned'): ?>
                    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 10px 0; position: relative;">
                        <?php
                        $stepLabels = [
                            ['key' => 'processing', 'label' => 'Order Placed & Verified'],
                            ['key' => 'packed',     'label' => 'Packed in Warehouse'],
                            ['key' => 'dispatched', 'label' => 'Dispatched with Courier'],
                            ['key' => 'delivered',  'label' => 'Delivered to Recipient']
                        ];
                        foreach ($stepLabels as $i => $step):
                            $isDone = ($stIdx >= $i);
                            $isCurrent = ($stIdx === $i);
                        ?>
                            <div style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; transition: all 0.2s ease;
                                            <?= $isDone ? 'background: #0f172a; color: #ffffff;' : 'background: #f1f5f9; color: #94a3b8; border: 1px solid var(--kk-border);' ?>">
                                    <?= $isDone ? '✓' : ($i + 1) ?>
                                </div>
                                <span style="font-size: 11.5px; font-weight: <?= $isCurrent ? '800' : '600' ?>; color: <?= $isDone ? '#0f172a' : '#94a3b8' ?>;">
                                    <?= $step['label'] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Order Items Summary -->
                <div style="border-top: 1px solid var(--kk-border); padding-top: 14px;">
                    <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Package Contents</div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <?php foreach ($trackingResult['items'] as $it): ?>
                            <div style="display: flex; justify-content: space-between; font-size: 12.5px; color: #334155;">
                                <span style="font-weight: 600;"><?= htmlspecialchars($it['product_title']) ?></span>
                                <span style="color: #64748b;">Qty: <?= (int)$it['quantity'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Status Timeline Log -->
                <div style="background: #f8fafc; border-radius: 12px; padding: 14px; font-size: 12px;">
                    <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Activity Log</div>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ($trackingResult['timeline'] as $tl): ?>
                            <div style="display: flex; justify-content: space-between; gap: 12px; border-bottom: 1px dashed #e2e8f0; padding-bottom: 6px;">
                                <span style="color: #334155;"><?= htmlspecialchars($tl['notes']) ?></span>
                                <span style="color: #94a3b8; white-space: nowrap; font-size: 11px;"><?= date('d M Y, h:i A', strtotime($tl['created_at'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        <?php else: ?>
            <div style="background: #fee2e2; border: 1px solid #fca5a5; border-radius: 16px; padding: 20px; text-align: center; color: #b91c1c; font-size: 13.5px; font-weight: 600;">
                <?= htmlspecialchars($trackingResult['message'] ?? 'Could not find order tracking information.') ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
