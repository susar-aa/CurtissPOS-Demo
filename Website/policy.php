<?php
/**
 * Curtiss POS - Storefront Policies Page
 * Covers Shipping & Delivery, Returns & Refunds, Privacy Policy & Terms
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';

$type = strtolower(trim((string)($_GET['type'] ?? 'shipping')));
$policies = [
    'shipping' => [
        'title' => 'Shipping & Island-Wide Delivery Policy',
        'body'  => [
            'We deliver across all 25 districts in Sri Lanka using trusted courier partners (Domex Express, Koombiyo Delivery, PromptX, and our In-House Courier Fleet).',
            'Standard island-wide delivery fee is LKR 450.00. Orders of LKR 10,000.00 or above qualify for FREE island-wide delivery (unless promotional free delivery is active).',
            'Orders placed before 2:00 PM are typically packed and dispatched the same business day. Estimated delivery time is 1–3 working days within Kurunegala/Colombo and 2–5 working days for other districts.',
            'You can track your parcel anytime on our Track Delivery page using your Order Number and phone number.'
        ]
    ],
    'returns' => [
        'title' => 'Return & Refund Policy',
        'body'  => [
            'Customer satisfaction is our priority. Unopened, unused items in original packaging with tags intact may be requested for return within 7 days of delivery.',
            'Damaged or defective items received on delivery must be reported within 48 hours with your order number and photo proof via WhatsApp or Customer Support.',
            'Returned items undergo quality inspection: reusable unopened items are restocked, while damaged or hygiene-sensitive opened items cannot be resold.',
            'Approved refunds are processed back to your bank account or original payment method within 5–7 business days.'
        ]
    ],
    'privacy' => [
        'title' => 'Privacy Policy',
        'body'  => [
            'CurtissPOS respects your privacy. We collect only the information required to verify your Phone OTP login, process orders, and deliver your parcels.',
            'Your mobile number connects your Online Store profile with our Kurunegala and Colombo store customer records so you can view your complete order history without duplicate accounts.',
            'We never sell your personal data to third parties. Payment card and KOKO transactions are processed through secure, encrypted bank/gateway channels.'
        ]
    ],
    'terms' => [
        'title' => 'Terms & Conditions',
        'body'  => [
            'By placing an order on CurtissPOS Online, you agree to provide accurate delivery details and a valid contact phone number.',
            'Stock for new orders is reserved for 3 days. Bank transfer orders require valid deposit slip upload and verification before dispatch; unpaid orders automatically release stock after the 3-day reservation window.',
            'All prices are listed in Sri Lankan Rupees (LKR) and include applicable local taxes.'
        ]
    ]
];

if (!isset($policies[$type])) {
    $type = 'shipping';
}
$current = $policies[$type];
$seoTitle = $current['title'] . ' — CurtissPOS';

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 860px; margin: 0 auto; display: flex; flex-direction: column; gap: 24px;">
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <?php foreach ($policies as $key => $pol): ?>
            <a href="policy.php?type=<?= $key ?>" class="kk-btn <?= $type === $key ? 'kk-btn-primary' : 'kk-btn-secondary' ?>" style="font-size: 12.5px; padding: 8px 16px;">
                <?= htmlspecialchars(str_replace(' Policy', '', $pol['title']), ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 32px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px;">
        <h1 style="font-size: 24px; font-weight: 800; color: #003b7a;"><?= htmlspecialchars($current['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php foreach ($current['body'] as $para): ?>
            <p style="font-size: 14px; color: #475569; line-height: 1.7;"><?= htmlspecialchars($para, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
