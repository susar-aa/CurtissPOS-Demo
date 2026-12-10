<?php
/**
 * Curtiss POS - Storefront Checkout Page
 * Stage 06: Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/../../POS/core/OnlineOrder.php';
require_once __DIR__ . '/../../POS/core/OnlineCustomerProfile.php';

$customer = WebAuth::getCustomer();
$customerId = $customer ? (int)$customer['id'] : null;
$sessionToken = WebAuth::getToken();

$cart = OnlineOrder::getCart($customerId, $sessionToken);

// If cart is empty, redirect to cart page
if (empty($cart['items'])) {
    header('Location: cart.php');
    exit();
}

$addresses = $customerId ? OnlineCustomerProfile::getAddresses($customerId) : [];
$defaultAddress = null;
foreach ($addresses as $a) {
    if ((int)$a['is_default'] === 1) {
        $defaultAddress = $a;
        break;
    }
}
if (!$defaultAddress && !empty($addresses)) {
    $defaultAddress = $addresses[0];
}

$districts = [
    'Ampara', 'Anuradhapura', 'Badulla', 'Batticaloa', 'Colombo',
    'Galle', 'Gampaha', 'Hambantota', 'Jaffna', 'Kalutara',
    'Kandy', 'Kegalle', 'Kilinochchi', 'Kurunegala', 'Mannar',
    'Matale', 'Matara', 'Monaragala', 'Mullaitivu', 'Nuwara Eliya',
    'Polonnaruwa', 'Puttalam', 'Ratnapura', 'Trincomalee', 'Vavuniya'
];

$pageTitle = 'Secure Checkout — CurtissPOS';
$csrfToken = WebAuth::getCsrfToken();

require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; flex-direction: column; gap: 24px;">

    <div>
        <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">
            Secure Checkout
        </h1>
        <p style="font-size: 13px; color: #64748b;">Complete your order details. Stock is automatically reserved for 3 days once placed.</p>
    </div>

    <!-- Alert Box -->
    <div id="checkoutAlert" style="display: none; padding: 14px 18px; border-radius: 12px; font-size: 13px; font-weight: 600;"></div>

    <form id="checkoutForm" onsubmit="handlePlaceOrder(event)" style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start;">

        <!-- Left Column: Customer & Delivery Details -->
        <div style="display: flex; flex-direction: column; gap: 20px;">

            <!-- Section 1: Customer Contact -->
            <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--kk-border); padding-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 24px; height: 24px; border-radius: 50%; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800;">1</span>
                        <h3 style="font-size: 15px; font-weight: 800; color: #0f172a;">Customer Details</h3>
                    </div>
                    <?php if (!$customer): ?>
                        <a href="login.php?redirect=checkout.php" style="font-size: 12px; font-weight: 700; color: #0284c7; text-decoration: underline;">
                            Sign in with Phone OTP
                        </a>
                    <?php else: ?>
                        <span class="kk-badge kk-badge-green">Verified Account</span>
                    <?php endif; ?>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div style="display: flex; flex-direction: column; gap: 5px;">
                        <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Full Name *</label>
                        <input type="text" id="custName" required placeholder="e.g. Kamal Perera"
                               value="<?= htmlspecialchars($customer['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600;">
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 5px;">
                        <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Mobile Phone Number *</label>
                        <input type="tel" id="custPhone" required placeholder="e.g. 0771234567"
                               value="<?= htmlspecialchars($customer['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600;">
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Email Address (Optional)</label>
                    <input type="email" id="custEmail" placeholder="e.g. kamal@example.com"
                           value="<?= htmlspecialchars($customer['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600;">
                </div>
            </div>

            <!-- Section 2: Delivery Address -->
            <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--kk-border); padding-bottom: 12px;">
                    <span style="width: 24px; height: 24px; border-radius: 50%; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800;">2</span>
                    <h3 style="font-size: 15px; font-weight: 800; color: #0f172a;">Shipping Address (Island-wide)</h3>
                </div>

                <?php if (!empty($addresses)): ?>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Select Saved Delivery Address</label>
                        <select id="savedAddressSelector" onchange="handleSelectSavedAddress(this.value)" style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600;">
                            <?php foreach ($addresses as $a): ?>
                                <option value="<?= (int)$a['id'] ?>"
                                        data-addr1="<?= htmlspecialchars($a['address_line1'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-city="<?= htmlspecialchars($a['city'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-dist="<?= htmlspecialchars($a['district'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-postal="<?= htmlspecialchars($a['postal_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $defaultAddress && (int)$a['id'] === (int)$defaultAddress['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($a['label'] . ': ' . $a['address_line1'] . ', ' . $a['city'] . ' (' . $a['district'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="new">+ Enter a new address</option>
                        </select>
                    </div>
                <?php endif; ?>

                <div id="addressInputsContainer" style="display: flex; flex-direction: column; gap: 14px;">
                    <div style="display: flex; flex-direction: column; gap: 5px;">
                        <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Address Line 1 (Street & Number) *</label>
                        <input type="text" id="delivAddr1" required placeholder="e.g. No. 12, Peradeniya Road"
                               value="<?= htmlspecialchars($defaultAddress['address_line1'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                        <div style="display: flex; flex-direction: column; gap: 5px;">
                            <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">City / Town *</label>
                            <input type="text" id="delivCity" required placeholder="e.g. Kurunegala"
                                   value="<?= htmlspecialchars($defaultAddress['city'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600;">
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 5px;">
                            <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">District *</label>
                            <select id="delivDistrict" required style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600;">
                                <option value="">Select District</option>
                                <?php foreach ($districts as $d): ?>
                                    <option value="<?= $d ?>" <?= ($defaultAddress['district'] ?? 'Kurunegala') === $d ? 'selected' : '' ?>><?= $d ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 5px;">
                        <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Delivery Notes / Instructions</label>
                        <input type="text" id="orderNotes" placeholder="e.g. Please deliver after 2 PM, call before arriving"
                               style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; font-weight: 600;">
                    </div>
                </div>
            </div>

            <!-- Section 3: Payment Method -->
            <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--kk-border); padding-bottom: 12px;">
                    <span style="width: 24px; height: 24px; border-radius: 50%; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800;">3</span>
                    <h3 style="font-size: 15px; font-weight: 800; color: #0f172a;">Payment Method</h3>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <label style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid #0f172a; border-radius: 14px; background: #f8fafc; cursor: pointer;">
                        <input type="radio" name="payment_method" value="cod" checked style="width: 18px; height: 18px;" onchange="updatePaymentMethodHighlight(this)">
                        <div>
                            <div style="font-size: 13.5px; font-weight: 800; color: #0f172a;">Cash on Delivery (COD)</div>
                            <div style="font-size: 12px; color: #64748b;">Pay cash to courier when order arrives. Stock is locked for 3 days.</div>
                        </div>
                    </label>

                    <label style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid var(--kk-border); border-radius: 14px; background: #ffffff; cursor: pointer;">
                        <input type="radio" name="payment_method" value="bank_transfer" style="width: 18px; height: 18px;" onchange="updatePaymentMethodHighlight(this)">
                        <div>
                            <div style="font-size: 13.5px; font-weight: 800; color: #0f172a;">Direct Bank Transfer / Deposit</div>
                            <div style="font-size: 12px; color: #64748b;">Deposit to Commercial Bank / BOC. Upload receipt on confirmation screen to verify.</div>
                        </div>
                    </label>

                    <label style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid var(--kk-border); border-radius: 14px; background: #ffffff; cursor: pointer;">
                        <input type="radio" name="payment_method" value="card" style="width: 18px; height: 18px;" onchange="updatePaymentMethodHighlight(this)">
                        <div>
                            <div style="font-size: 13.5px; font-weight: 800; color: #0f172a;">Visa / Mastercard / IPG Gateway</div>
                            <div style="font-size: 12px; color: #64748b;">Instant online card payment via secure Sri Lankan bank internet payment gateway.</div>
                        </div>
                    </label>

                    <label style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid var(--kk-border); border-radius: 14px; background: #ffffff; cursor: pointer;">
                        <input type="radio" name="payment_method" value="koko" style="width: 18px; height: 18px;" onchange="updatePaymentMethodHighlight(this)">
                        <div>
                            <div style="font-size: 13.5px; font-weight: 800; color: #0f172a;">KOKO — Buy Now, Pay in 3 Installments</div>
                            <div style="font-size: 12px; color: #0284c7; font-weight: 600;">
                                Pay 3 interest-free installments of LKR <?= number_format($cart['total_amount'] / 3, 2) ?> each month.
                            </div>
                        </div>
                    </label>
                </div>
            </div>

        </div>

        <!-- Right Column: Order Summary & Place Order -->
        <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px; position: sticky; top: 88px;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; border-bottom: 1px solid var(--kk-border); padding-bottom: 12px;">
                Order Summary (<?= $cart['total_items'] ?> items)
            </h3>

            <!-- Line Items Mini List -->
            <div style="display: flex; flex-direction: column; gap: 10px; max-height: 220px; overflow-y: auto;">
                <?php foreach ($cart['items'] as $ci): ?>
                    <div style="display: flex; justify-content: space-between; font-size: 12.5px;">
                        <div>
                            <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($ci['product_name']) ?></div>
                            <div style="color: #64748b;">Qty: <?= $ci['quantity'] ?> × LKR <?= number_format($ci['unit_price'], 2) ?></div>
                        </div>
                        <strong style="color: #0f172a;">LKR <?= number_format($ci['subtotal'], 2) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="border-top: 1px solid var(--kk-border); padding-top: 12px; display: flex; flex-direction: column; gap: 8px; font-size: 13.5px; color: #64748b;">
                <div style="display: flex; justify-content: space-between;">
                    <span>Subtotal</span>
                    <strong style="color: #0f172a;">LKR <?= number_format($cart['subtotal'], 2) ?></strong>
                </div>

                <div style="display: flex; justify-content: space-between;">
                    <span>Delivery Fee</span>
                    <strong style="color: <?= $cart['delivery']['delivery_fee'] == 0 ? '#15803d' : '#0f172a' ?>;">
                        <?= $cart['delivery']['delivery_fee'] == 0 ? 'FREE' : 'LKR ' . number_format($cart['delivery']['delivery_fee'], 2) ?>
                    </strong>
                </div>

                <div style="border-top: 1px solid var(--kk-border); padding-top: 12px; display: flex; justify-content: space-between; font-size: 16px; font-weight: 800; color: #0f172a;">
                    <span>Total Amount</span>
                    <span style="font-size: 19px;">LKR <?= number_format($cart['total_amount'], 2) ?></span>
                </div>
            </div>

            <!-- 3-Day Reservation Highlight Banner -->
            <div style="background: #f8fafc; border: 1px solid var(--kk-border); border-radius: 12px; padding: 12px; font-size: 11.5px; color: #64748b; line-height: 1.4;">
                <strong style="color: #0f172a; display: block; margin-bottom: 2px;">3-Day Stock Reservation Guaranteed</strong>
                Upon placing this order, all items are locked exclusively for you for 72 hours.
            </div>

            <button type="submit" id="btnPlaceOrder" class="kk-btn kk-btn-primary" style="height: 48px; font-size: 15px; border-radius: 12px;">
                <span>Place Order & Reserve Stock</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            </button>
        </div>

    </form>

</div>

<script>
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

function updatePaymentMethodHighlight(radio) {
    document.querySelectorAll('input[name="payment_method"]').forEach(r => {
        const parent = r.closest('label');
        if (parent) {
            if (r.checked) {
                parent.style.borderColor = '#0f172a';
                parent.style.background = '#f8fafc';
            } else {
                parent.style.borderColor = 'var(--kk-border)';
                parent.style.background = '#ffffff';
            }
        }
    });
}

function handleSelectSavedAddress(addressId) {
    if (addressId === 'new') {
        document.getElementById('delivAddr1').value = '';
        document.getElementById('delivCity').value = '';
        document.getElementById('delivDistrict').value = '';
        return;
    }

    const select = document.getElementById('savedAddressSelector');
    const option = select.querySelector(`option[value="${addressId}"]`);
    if (option) {
        document.getElementById('delivAddr1').value = option.dataset.addr1 || '';
        document.getElementById('delivCity').value = option.dataset.city || '';
        document.getElementById('delivDistrict').value = option.dataset.dist || '';
    }
}

async function handlePlaceOrder(e) {
    e.preventDefault();

    const alertEl = document.getElementById('checkoutAlert');
    alertEl.style.display = 'none';

    const btn = document.getElementById('btnPlaceOrder');
    btn.disabled = true;
    btn.innerHTML = '<span>Processing Order...</span>';

    const pMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'cod';

    const payload = {
        action: 'create_order',
        customer_name: document.getElementById('custName').value.trim(),
        customer_phone: document.getElementById('custPhone').value.trim(),
        customer_email: document.getElementById('custEmail').value.trim(),
        delivery_address: document.getElementById('delivAddr1').value.trim(),
        city: document.getElementById('delivCity').value.trim(),
        district: document.getElementById('delivDistrict').value,
        notes: document.getElementById('orderNotes').value.trim(),
        payment_method: pMethod,
        csrf_token: CSRF_TOKEN
    };

    try {
        const resp = await fetch('api/orders.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();

        if (res.success && res.order_number) {
            // For Card or KOKO, initiate gateway payment session
            if (pMethod === 'card' || pMethod === 'koko') {
                btn.innerHTML = '<span>Redirecting to Payment Gateway...</span>';
                try {
                    const payResp = await fetch('api/payments.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                        body: JSON.stringify({
                            action: 'init_gateway',
                            order_id: res.order_id,
                            provider: pMethod,
                            csrf_token: CSRF_TOKEN
                        })
                    });
                    const payRes = await payResp.json();
                    if (payRes.success && payRes.checkout_url) {
                        window.location.href = payRes.checkout_url;
                        return;
                    }
                } catch (gErr) {
                    console.warn('Gateway redirect fallback:', gErr);
                }
            }
            window.location.href = 'order_success.php?order_number=' + encodeURIComponent(res.order_number);
        } else {
            alertEl.style.display = 'block';
            alertEl.style.background = '#fee2e2';
            alertEl.style.color = '#b91c1c';
            alertEl.style.border = '1px solid #fca5a5';
            alertEl.textContent = res.message || 'Failed to place order.';
            btn.disabled = false;
            btn.innerHTML = '<span>Place Order & Reserve Stock</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"></polyline></svg>';
        }
    } catch (err) {
        alertEl.style.display = 'block';
        alertEl.style.background = '#fee2e2';
        alertEl.style.color = '#b91c1c';
        alertEl.style.border = '1px solid #fca5a5';
        alertEl.textContent = 'Network error while placing order. Please try again.';
        btn.disabled = false;
        btn.innerHTML = '<span>Place Order & Reserve Stock</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"></polyline></svg>';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
