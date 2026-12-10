<?php
/**
 * Curtiss POS - Storefront Shopping Cart Page
 * Stage 06: Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/../../POS/core/OnlineOrder.php';

$customer = WebAuth::getCustomer();
$customerId = $customer ? (int)$customer['id'] : null;
$sessionToken = WebAuth::getToken();

$cart = OnlineOrder::getCart($customerId, $sessionToken);
$pageTitle = 'Shopping Cart — CurtissPOS';
$csrfToken = WebAuth::getCsrfToken();

require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; flex-direction: column; gap: 24px;">

    <!-- Cart Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">
                Shopping Cart
            </h1>
            <p style="font-size: 13px; color: #64748b;">Review your selected items before proceeding to checkout.</p>
        </div>
        <?php if (!empty($cart['items'])): ?>
            <button type="button" onclick="handleClearCart()" class="kk-btn kk-btn-danger" style="font-size: 12px; padding: 6px 14px;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                <span>Clear Cart</span>
            </button>
        <?php endif; ?>
    </div>

    <!-- Free Delivery Progress Banner -->
    <?php if ($cart['delivery']['qualifies_for_free']): ?>
        <div style="background: #dcfce7; border: 1px solid #86efac; border-radius: 14px; padding: 12px 18px; display: flex; align-items: center; gap: 10px; font-size: 13px; font-weight: 700; color: #15803d;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <span><?= htmlspecialchars($cart['delivery']['message'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php elseif ($cart['subtotal'] > 0 && $cart['delivery']['amount_needed_for_free'] > 0): ?>
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 14px; padding: 12px 18px; display: flex; align-items: center; gap: 10px; font-size: 13px; font-weight: 700; color: #1d4ed8;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            <span>Add <strong>LKR <?= number_format($cart['delivery']['amount_needed_for_free'], 2) ?></strong> more for FREE island-wide delivery!</span>
        </div>
    <?php endif; ?>

    <?php if (empty($cart['items'])): ?>
        <div style="background: #ffffff; border: 1px dashed var(--kk-border); border-radius: 20px; padding: 56px 24px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 14px; box-shadow: var(--kk-shadow-sm);">
            <div style="width: 52px; height: 52px; border-radius: 16px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b;">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            </div>
            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a;">Your shopping cart is empty</h3>
            <p style="font-size: 13.5px; color: #64748b; max-width: 380px;">Discover our wide selection of genuine baby and kids care essentials.</p>
            <a href="index.php" class="kk-btn kk-btn-primary" style="margin-top: 6px;">
                <span>Start Shopping</span>
            </a>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start;">
            <!-- Cart Items List -->
            <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
                <div style="padding: 18px 24px; border-bottom: 1px solid var(--kk-border); font-size: 14px; font-weight: 800; color: #0f172a;">
                    Cart Items (<?= $cart['total_items'] ?>)
                </div>

                <div style="display: flex; flex-direction: column;">
                    <?php foreach ($cart['items'] as $item): ?>
                        <div style="padding: 20px 24px; border-bottom: 1px solid var(--kk-border); display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 16px; flex: 1; min-width: 220px;">
                                <div style="width: 48px; height: 48px; border-radius: 12px; background: #f8fafc; border: 1px solid var(--kk-border); display: flex; align-items: center; justify-content: center; color: #0f172a; font-weight: 800; font-size: 15px;">
                                    <?= strtoupper(substr($item['product_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <h4 style="font-size: 14.5px; font-weight: 800; color: #0f172a; line-height: 1.3;">
                                        <?= htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </h4>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                        SKU: <?= htmlspecialchars($item['sku'] ?: 'N/A', ENT_QUOTES, 'UTF-8') ?>
                                        • Price: LKR <?= number_format($item['unit_price'], 2) ?>
                                    </div>
                                    <?php if (!$item['is_in_stock']): ?>
                                        <div style="font-size: 11.5px; font-weight: 700; color: #dc2626; margin-top: 4px;">
                                            Low stock: only <?= (int)$item['available_stock'] ?> remaining
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Quantity Adjuster -->
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="display: inline-flex; align-items: center; border: 1px solid var(--kk-border); border-radius: 10px; background: #ffffff; overflow: hidden;">
                                    <button type="button" onclick="handleUpdateQty(<?= (int)$item['cart_item_id'] ?>, <?= $item['quantity'] - 1 ?>)" style="padding: 6px 12px; background: none; border: none; font-size: 14px; font-weight: 800; color: #0f172a; cursor: pointer;">-</button>
                                    <span style="padding: 6px 12px; font-size: 13px; font-weight: 800; color: #0f172a; min-width: 32px; text-align: center;"><?= $item['quantity'] ?></span>
                                    <button type="button" onclick="handleUpdateQty(<?= (int)$item['cart_item_id'] ?>, <?= $item['quantity'] + 1 ?>)" style="padding: 6px 12px; background: none; border: none; font-size: 14px; font-weight: 800; color: #0f172a; cursor: pointer;">+</button>
                                </div>

                                <div style="min-width: 100px; text-align: right; font-size: 14px; font-weight: 800; color: #0f172a;">
                                    LKR <?= number_format($item['subtotal'], 2) ?>
                                </div>

                                <button type="button" onclick="handleRemoveItem(<?= (int)$item['cart_item_id'] ?>)" class="kk-btn kk-btn-danger" style="padding: 6px 10px; font-size: 11px;" title="Remove from cart">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Order Summary Card -->
            <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px;">
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; border-bottom: 1px solid var(--kk-border); padding-bottom: 12px;">
                    Order Summary
                </h3>

                <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: #64748b;">
                    <span>Subtotal</span>
                    <strong style="color: #0f172a;">LKR <?= number_format($cart['subtotal'], 2) ?></strong>
                </div>

                <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: #64748b;">
                    <span>Delivery Fee</span>
                    <strong style="color: <?= $cart['delivery']['delivery_fee'] == 0 ? '#15803d' : '#0f172a' ?>;">
                        <?= $cart['delivery']['delivery_fee'] == 0 ? 'FREE' : 'LKR ' . number_format($cart['delivery']['delivery_fee'], 2) ?>
                    </strong>
                </div>

                <div style="border-top: 1px solid var(--kk-border); padding-top: 14px; display: flex; justify-content: space-between; font-size: 16px; font-weight: 800; color: #0f172a;">
                    <span>Total Amount</span>
                    <span style="font-size: 18px;">LKR <?= number_format($cart['total_amount'], 2) ?></span>
                </div>

                <!-- 3-Day Reservation Notice -->
                <div style="background: #f8fafc; border: 1px solid var(--kk-border); border-radius: 12px; padding: 12px; font-size: 11.5px; color: #64748b; line-height: 1.4;">
                    <div style="font-weight: 700; color: #0f172a; margin-bottom: 2px;">Automatic 3-Day Stock Reservation</div>
                    When you place this order, items are instantly reserved for 72 hours so no other shopper can take your stock.
                </div>

                <a href="checkout.php" class="kk-btn kk-btn-primary" style="height: 46px; font-size: 14.5px; border-radius: 12px;">
                    <span>Proceed to Checkout</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
            </div>
        </div>
    <?php endif; ?>

</div>

<script>
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

async function handleUpdateQty(cartItemId, qty) {
    try {
        const resp = await fetch('api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ action: 'update', cart_item_id: cartItemId, quantity: qty, csrf_token: CSRF_TOKEN })
        });
        const res = await resp.json();
        if (res.success) {
            location.reload();
        } else {
            alert(res.message || 'Cannot update quantity.');
        }
    } catch (e) {
        alert('Network error.');
    }
}

async function handleRemoveItem(cartItemId) {
    if (!confirm('Remove this item from your cart?')) return;
    try {
        const resp = await fetch('api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ action: 'remove', cart_item_id: cartItemId, csrf_token: CSRF_TOKEN })
        });
        const res = await resp.json();
        if (res.success) {
            location.reload();
        } else {
            alert(res.message || 'Cannot remove item.');
        }
    } catch (e) {
        alert('Network error.');
    }
}

async function handleClearCart() {
    if (!confirm('Are you sure you want to clear your cart?')) return;
    try {
        const resp = await fetch('api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ action: 'clear', csrf_token: CSRF_TOKEN })
        });
        const res = await resp.json();
        if (res.success) {
            location.reload();
        }
    } catch (e) {
        alert('Network error.');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
