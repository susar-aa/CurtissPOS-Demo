<?php
/**
 * Curtiss POS - Customer Profile & Account Management
 * Stage 05: Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';

// Require customer authentication
$customer = WebAuth::requireLogin();
$customerId = (int)$customer['id'];

$pageTitle = 'My Account & Orders — CurtissPOS';
$csrfToken = WebAuth::getCsrfToken();

// Load initial data server-side
$profile = OnlineCustomerProfile::getProfile($customerId) ?? $customer;
$addresses = OnlineCustomerProfile::getAddresses($customerId);
$onlineOrdersData = OnlineCustomerProfile::getCustomerOnlineOrders($customerId, 1, 20);
$posInvoicesData = OnlineCustomerProfile::getCustomerPOSInvoices($customerId, 1, 20);

// Sri Lankan 25 districts
$districts = [
    'Ampara', 'Anuradhapura', 'Badulla', 'Batticaloa', 'Colombo',
    'Galle', 'Gampaha', 'Hambantota', 'Jaffna', 'Kalutara',
    'Kandy', 'Kegalle', 'Kilinochchi', 'Kurunegala', 'Mannar',
    'Matale', 'Matara', 'Monaragala', 'Mullaitivu', 'Nuwara Eliya',
    'Polonnaruwa', 'Puttalam', 'Ratnapura', 'Trincomalee', 'Vavuniya'
];

require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; flex-direction: column; gap: 24px;">

    <!-- Customer Overview Header Card -->
    <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 28px; box-shadow: var(--kk-shadow-sm); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
        <div style="display: flex; align-items: center; gap: 18px;">
            <div style="width: 56px; height: 56px; border-radius: 16px; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 800;">
                <?= strtoupper(substr($profile['name'] !== 'Online Customer' ? $profile['name'] : $profile['phone'], 0, 1)) ?>
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">
                        <?= htmlspecialchars($profile['name'], ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <span class="kk-badge kk-badge-green">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Verified Account</span>
                    </span>
                    <span class="kk-badge kk-badge-gray">
                        Code: <?= htmlspecialchars($profile['customer_code'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <div style="display: flex; align-items: center; gap: 16px; margin-top: 6px; font-size: 13px; color: #64748b; flex-wrap: wrap;">
                    <span style="display: flex; align-items: center; gap: 5px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                        <?= htmlspecialchars($profile['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <?php if (!empty($profile['email'])): ?>
                        <span style="display: flex; align-items: center; gap: 5px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            <?= htmlspecialchars($profile['email'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>
                    <span style="color: #94a3b8;">•</span>
                    <span>Member since <?= date('M Y', strtotime($profile['created_at'])) ?></span>
                </div>
            </div>
        </div>

        <div style="display: flex; gap: 10px;">
            <a href="logout.php" class="kk-btn kk-btn-danger" style="font-size: 12.5px; padding: 7px 16px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Sign Out</span>
            </a>
        </div>
    </div>

    <!-- Segmented Tab Navigation -->
    <div style="display: flex; gap: 8px; border-bottom: 1px solid var(--kk-border); padding-bottom: 2px; overflow-x: auto;">
        <button class="profile-tab-btn active" onclick="switchTab('addresses')" id="tabBtn_addresses">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                <circle cx="12" cy="10" r="3"></circle>
            </svg>
            <span>Delivery Addresses (<?= count($addresses) ?>)</span>
        </button>

        <button class="profile-tab-btn" onclick="switchTab('personal')" id="tabBtn_personal">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span>Personal Profile</span>
        </button>

        <button class="profile-tab-btn" onclick="switchTab('online_orders')" id="tabBtn_online_orders">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line>
            </svg>
            <span>Online Orders (<?= $onlineOrdersData['total_orders'] ?>)</span>
        </button>

        <button class="profile-tab-btn" onclick="switchTab('pos_invoices')" id="tabBtn_pos_invoices">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                <line x1="8" y1="21" x2="16" y2="21"></line>
                <line x1="12" y1="17" x2="12" y2="21"></line>
            </svg>
            <span>In-Store POS Purchases (<?= $posInvoicesData['total_invoices'] ?>)</span>
        </button>
    </div>

    <!-- Alert Banner inside Profile -->
    <div id="profileAlert" style="display: none; padding: 12px 16px; border-radius: 12px; font-size: 13px; font-weight: 600;"></div>

    <!-- TAB 1: SAVED DELIVERY ADDRESSES -->
    <div id="tabContent_addresses" class="profile-tab-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a;">Your Delivery Addresses</h3>
                <p style="font-size: 12.5px; color: #64748b;">Manage shipping addresses for speedy checkout across all 25 Sri Lankan districts.</p>
            </div>
            <button type="button" onclick="openAddressModal()" class="kk-btn kk-btn-primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Add New Address</span>
            </button>
        </div>

        <?php if (empty($addresses)): ?>
            <div style="background: #ffffff; border: 1px dashed var(--kk-border); border-radius: 16px; padding: 48px 24px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 12px;">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                </div>
                <h4 style="font-size: 15px; font-weight: 700; color: #0f172a;">No saved delivery addresses yet</h4>
                <p style="font-size: 13px; color: #64748b; max-width: 360px;">Add your primary delivery address now so you are ready to shop when the store opens.</p>
                <button type="button" onclick="openAddressModal()" class="kk-btn kk-btn-primary" style="margin-top: 8px;">
                    <span>+ Add Your First Address</span>
                </button>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px;" id="addressListGrid">
                <?php foreach ($addresses as $a): ?>
                    <div style="background: #ffffff; border: 1px solid <?= (int)$a['is_default'] === 1 ? '#0f172a' : 'var(--kk-border)' ?>; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 12px; position: relative; box-shadow: var(--kk-shadow-sm);">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 13px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.04em;">
                                    <?= htmlspecialchars($a['label'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ((int)$a['is_default'] === 1): ?>
                                    <span class="kk-badge kk-badge-green">Default</span>
                                <?php endif; ?>
                            </div>
                            <div style="display: flex; gap: 6px;">
                                <?php if ((int)$a['is_default'] !== 1): ?>
                                    <button type="button" onclick="handleSetDefaultAddress(<?= (int)$a['id'] ?>)" class="kk-btn kk-btn-secondary" style="padding: 4px 10px; font-size: 11px;">
                                        Set Default
                                    </button>
                                <?php endif; ?>
                                <button type="button" onclick="handleDeleteAddress(<?= (int)$a['id'] ?>)" class="kk-btn kk-btn-danger" style="padding: 4px 10px; font-size: 11px;" title="Delete Address">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div style="font-size: 13px; color: #334155; line-height: 1.5;">
                            <strong style="color: #0f172a;"><?= htmlspecialchars($a['recipient_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <div style="color: #64748b; font-size: 12px;"><?= htmlspecialchars($a['recipient_phone'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div style="margin-top: 6px;"><?= htmlspecialchars($a['address_line1'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php if (!empty($a['address_line2'])): ?>
                                <div><?= htmlspecialchars($a['address_line2'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                            <div><?= htmlspecialchars($a['city'], ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($a['district'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($a['postal_code'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>

                        <?php if (!empty($a['delivery_instructions'])): ?>
                            <div style="background: #f8fafc; border-radius: 8px; padding: 8px 10px; font-size: 11.5px; color: #64748b;">
                                <em>Note:</em> <?= htmlspecialchars($a['delivery_instructions'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- TAB 2: PERSONAL PROFILE FORM -->
    <div id="tabContent_personal" class="profile-tab-content" style="display: none;">
        <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 28px; box-shadow: var(--kk-shadow-sm); max-width: 600px;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">Update Profile Details</h3>
            <p style="font-size: 12.5px; color: #64748b; margin-bottom: 20px;">Keep your contact details up to date for dispatch alerts and delivery updates.</p>

            <form onsubmit="handleUpdateProfile(event)" style="display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                        Full Name *
                    </label>
                    <input type="text" id="profName" value="<?= htmlspecialchars($profile['name'] !== 'Online Customer' ? $profile['name'] : '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Kamal Perera" required
                           style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; outline: none; font-weight: 600;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                        Verified Mobile Phone
                    </label>
                    <input type="text" value="<?= htmlspecialchars($profile['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" disabled
                           style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; background: #f8fafc; color: #64748b; font-weight: 600;">
                    <span style="font-size: 11px; color: #94a3b8;">Phone number is permanently linked to your verified SMS OTP login.</span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                        Email Address (Optional)
                    </label>
                    <input type="email" id="profEmail" value="<?= htmlspecialchars($profile['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. kamal@example.com"
                           style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; outline: none; font-weight: 600;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                        WhatsApp Number (Optional)
                    </label>
                    <input type="text" id="profWhatsapp" value="<?= htmlspecialchars($profile['whatsapp'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 0771234567"
                           style="padding: 10px 14px; border: 1px solid var(--kk-border); border-radius: 12px; font-size: 13.5px; font-family: inherit; outline: none; font-weight: 600;">
                </div>

                <button type="submit" id="btnSaveProfile" class="kk-btn kk-btn-primary" style="height: 42px; margin-top: 8px; border-radius: 12px;">
                    <span>Save Profile Changes</span>
                </button>
            </form>
        </div>
    </div>

    <!-- TAB 3: ONLINE STORE ORDERS -->
    <div id="tabContent_online_orders" class="profile-tab-content" style="display: none;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a;">Online Store Orders</h3>
                <p style="font-size: 12.5px; color: #64748b;">Orders placed directly on demo.trycurtiss.com with delivery tracking.</p>
            </div>
            <div style="font-size: 13px; font-weight: 700; color: #0f172a;">
                Total Online Spent: <span style="color: #16a34a;">LKR <?= number_format((float)$onlineOrdersData['online_total_spent'], 2) ?></span>
            </div>
        </div>

        <?php if (empty($onlineOrdersData['orders'])): ?>
            <div style="background: #ffffff; border: 1px dashed var(--kk-border); border-radius: 16px; padding: 48px 24px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 12px;">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                    </svg>
                </div>
                <h4 style="font-size: 15px; font-weight: 700; color: #0f172a;">No online store orders yet</h4>
                <p style="font-size: 13px; color: #64748b; max-width: 380px;">
                    Online shopping will unlock in Stage 06. Your future web orders will be listed here with tracking and status updates.
                </p>
            </div>
        <?php else: ?>
            <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 16px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid var(--kk-border); font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b;">
                                <th style="padding: 12px 16px;">Order No</th>
                                <th style="padding: 12px 16px;">Date</th>
                                <th style="padding: 12px 16px;">Delivery City</th>
                                <th style="padding: 12px 16px;">Payment</th>
                                <th style="padding: 12px 16px;">Status</th>
                                <th style="padding: 12px 16px; text-align: right;">Total Amount</th>
                                <th style="padding: 12px 16px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($onlineOrdersData['orders'] as $ord): ?>
                                <tr style="border-bottom: 1px solid var(--kk-border);">
                                    <td style="padding: 14px 16px; font-weight: 700; color: #0f172a;">
                                        <?= htmlspecialchars($ord['order_number'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="padding: 14px 16px; color: #64748b;">
                                        <?= date('d M Y, H:i', strtotime($ord['created_at'])) ?>
                                    </td>
                                    <td style="padding: 14px 16px;">
                                        <?= htmlspecialchars($ord['city'] . ', ' . $ord['district'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="padding: 14px 16px;">
                                        <div style="display: flex; flex-direction: column; gap: 4px; align-items: flex-start;">
                                            <span class="kk-badge kk-badge-gray" style="text-transform: uppercase;">
                                                <?= htmlspecialchars($ord['payment_method'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <?php
                                            $pst = $ord['payment_status'] ?? 'pending';
                                            $badgeCls = 'kk-badge-gray';
                                            if ($pst === 'paid') $badgeCls = 'kk-badge-green';
                                            elseif ($pst === 'awaiting_verification') $badgeCls = 'kk-badge-yellow';
                                            elseif ($pst === 'failed') $badgeCls = 'kk-badge-red';
                                            ?>
                                            <span class="kk-badge <?= $badgeCls ?>" style="font-size: 10px; text-transform: uppercase;">
                                                <?= htmlspecialchars(str_replace('_', ' ', $pst)) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td style="padding: 14px 16px;">
                                        <span class="kk-badge kk-badge-green" style="text-transform: capitalize;">
                                            <?= htmlspecialchars($ord['order_status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td style="padding: 14px 16px; text-align: right; font-weight: 800; color: #0f172a;">
                                        LKR <?= number_format((float)$ord['total_amount'], 2) ?>
                                    </td>
                                    <td style="padding: 14px 16px; text-align: center;">
                                        <div style="display: inline-flex; gap: 6px;">
                                            <a href="order_success.php?order_number=<?= urlencode($ord['order_number']) ?>" class="kk-btn kk-btn-secondary" style="padding: 4px 10px; font-size: 11px; text-decoration: none;">
                                                <?= ($ord['payment_method'] === 'bank_transfer' && $ord['payment_status'] !== 'paid') ? 'Upload Proof' : 'View' ?>
                                            </a>
                                            <?php if (in_array($ord['order_status'], ['dispatched', 'delivered'], true)): ?>
                                                <a href="track.php?order_number=<?= urlencode($ord['order_number']) ?>&phone=<?= urlencode($profile['phone'] ?? '') ?>" class="kk-btn kk-btn-primary" style="padding: 4px 10px; font-size: 11px; text-decoration: none;">
                                                    Track
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- TAB 4: IN-STORE POS PURCHASES (STRICT FINANCIAL ISOLATION) -->
    <div id="tabContent_pos_invoices" class="profile-tab-content" style="display: none;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a;">In-Store Physical Purchases</h3>
                <p style="font-size: 12.5px; color: #64748b;">Receipts billed at Kurunegala or Colombo retail branches using your verified phone number.</p>
            </div>
            <div style="font-size: 13px; font-weight: 700; color: #0f172a;">
                Total In-Store Spent: <span style="color: #0284c7;">LKR <?= number_format((float)$posInvoicesData['pos_total_spent'], 2) ?></span>
            </div>
        </div>

        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; font-size: 12px; color: #1e40af; line-height: 1.5;">
            <strong>Unified Customer History Note:</strong> Your in-store purchases and online store orders share the same customer account through your verified phone number. In-store receipts and online store finances are kept strictly separate.
        </div>

        <?php if (empty($posInvoicesData['invoices'])): ?>
            <div style="background: #ffffff; border: 1px dashed var(--kk-border); border-radius: 16px; padding: 48px 24px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 12px;">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                </div>
                <h4 style="font-size: 15px; font-weight: 700; color: #0f172a;">No in-store purchases on file</h4>
                <p style="font-size: 13px; color: #64748b; max-width: 380px;">
                    When you purchase items at our Kurunegala or Colombo physical stores, simply provide this phone number at the counter to have your receipt recorded here automatically.
                </p>
            </div>
        <?php else: ?>
            <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 16px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid var(--kk-border); font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b;">
                                <th style="padding: 12px 16px;">Invoice No</th>
                                <th style="padding: 12px 16px;">Date & Time</th>
                                <th style="padding: 12px 16px;">Branch</th>
                                <th style="padding: 12px 16px;">Status</th>
                                <th style="padding: 12px 16px; text-align: right;">Amount (LKR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($posInvoicesData['invoices'] as $inv): ?>
                                <tr style="border-bottom: 1px solid var(--kk-border);">
                                    <td style="padding: 14px 16px; font-weight: 700; color: #0f172a;">
                                        #<?= htmlspecialchars($inv['invoice_no'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="padding: 14px 16px; color: #64748b;">
                                        <?= htmlspecialchars($inv['date'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="padding: 14px 16px; font-weight: 600;">
                                        <?= htmlspecialchars($inv['branch_name'] ?? 'Physical Branch', ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="padding: 14px 16px;">
                                        <span class="kk-badge kk-badge-green">
                                            <?= htmlspecialchars(ucfirst($inv['status']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td style="padding: 14px 16px; text-align: right; font-weight: 800; color: #0f172a;">
                                        <?= number_format((float)$inv['total_amount'], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal: Add Delivery Address -->
<div id="addressModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 500px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a;">Add Delivery Address</h3>
            <button type="button" onclick="closeAddressModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <form id="addressForm" onsubmit="handleSaveAddress(event)" style="display: flex; flex-direction: column; gap: 14px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Address Label</label>
                    <select id="addrLabel" style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
                        <option value="Home">Home</option>
                        <option value="Office">Office</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Recipient Phone *</label>
                    <input type="tel" id="addrPhone" value="<?= htmlspecialchars($profile['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required
                           style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Recipient Full Name *</label>
                <input type="text" id="addrRecipient" value="<?= htmlspecialchars($profile['name'] !== 'Online Customer' ? $profile['name'] : '', ENT_QUOTES, 'UTF-8') ?>" required placeholder="e.g. Kamal Perera"
                       style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Address Line 1 *</label>
                <input type="text" id="addrLine1" required placeholder="Street address, house/flat number"
                       style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Address Line 2 (Optional)</label>
                <input type="text" id="addrLine2" placeholder="Apartment, suite, unit, building, landmark"
                       style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">City / Town *</label>
                    <input type="text" id="addrCity" required placeholder="e.g. Kurunegala"
                           style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
                </div>
                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">District *</label>
                    <select id="addrDistrict" required style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
                        <option value="">Select District</option>
                        <?php foreach ($districts as $d): ?>
                            <option value="<?= $d ?>" <?= $d === 'Kurunegala' ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Postal Code (Optional)</label>
                <input type="text" id="addrPostal" placeholder="e.g. 20000"
                       style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Delivery Instructions (Optional)</label>
                <textarea id="addrInstructions" rows="2" placeholder="e.g. Ring the bell, deliver to front porch"
                          style="padding: 9px 12px; border: 1px solid var(--kk-border); border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600; resize: vertical;"></textarea>
            </div>

            <div style="display: flex; align-items: center; gap: 8px; margin-top: 4px;">
                <input type="checkbox" id="addrIsDefault" <?= empty($addresses) ? 'checked' : '' ?> style="width: 16px; height: 16px;">
                <label for="addrIsDefault" style="font-size: 12.5px; font-weight: 600; color: #0f172a; cursor: pointer;">
                    Set as default delivery address
                </label>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 10px;">
                <button type="submit" id="btnSaveAddress" class="kk-btn kk-btn-primary" style="flex: 1; height: 42px; border-radius: 12px;">
                    Save Address
                </button>
                <button type="button" onclick="closeAddressModal()" class="kk-btn kk-btn-secondary" style="height: 42px; border-radius: 12px;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.profile-tab-btn {
    background: none;
    border: none;
    padding: 10px 16px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.profile-tab-btn:hover {
    color: #0f172a;
}
.profile-tab-btn.active {
    color: #0f172a;
    border-bottom-color: #0f172a;
}
</style>

<script>
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

function showProfileAlert(msg, type = 'success') {
    const el = document.getElementById('profileAlert');
    el.style.display = 'block';
    if (type === 'success') {
        el.style.background = '#dcfce7';
        el.style.color = '#15803d';
        el.style.border = '1px solid #86efac';
    } else {
        el.style.background = '#fee2e2';
        el.style.color = '#b91c1c';
        el.style.border = '1px solid #fca5a5';
    }
    el.textContent = msg;
    setTimeout(() => { el.style.display = 'none'; }, 4000);
}

function switchTab(tabName) {
    document.querySelectorAll('.profile-tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.profile-tab-content').forEach(content => content.style.display = 'none');

    const targetBtn = document.getElementById('tabBtn_' + tabName);
    const targetContent = document.getElementById('tabContent_' + tabName);
    if (targetBtn && targetContent) {
        targetBtn.classList.add('active');
        targetContent.style.display = 'block';
    }
}

function openAddressModal() {
    document.getElementById('addressModal').style.display = 'flex';
}

function closeAddressModal() {
    document.getElementById('addressModal').style.display = 'none';
}

async function handleUpdateProfile(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveProfile');
    btn.disabled = true;
    btn.innerHTML = '<span>Saving...</span>';

    try {
        const resp = await fetch('api/profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'update_profile',
                name: document.getElementById('profName').value.trim(),
                email: document.getElementById('profEmail').value.trim(),
                whatsapp: document.getElementById('profWhatsapp').value.trim(),
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            showProfileAlert('Profile updated successfully!', 'success');
            setTimeout(() => { location.reload(); }, 600);
        } else {
            showProfileAlert(res.message || 'Failed to update profile.', 'error');
        }
    } catch (err) {
        showProfileAlert('Network error while updating profile.', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Save Profile Changes</span>';
    }
}

async function handleSaveAddress(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveAddress');
    btn.disabled = true;
    btn.innerHTML = '<span>Saving...</span>';

    try {
        const payload = {
            action: 'save_address',
            label: document.getElementById('addrLabel').value,
            recipient_name: document.getElementById('addrRecipient').value.trim(),
            recipient_phone: document.getElementById('addrPhone').value.trim(),
            address_line1: document.getElementById('addrLine1').value.trim(),
            address_line2: document.getElementById('addrLine2').value.trim(),
            city: document.getElementById('addrCity').value.trim(),
            district: document.getElementById('addrDistrict').value,
            postal_code: document.getElementById('addrPostal').value.trim(),
            delivery_instructions: document.getElementById('addrInstructions').value.trim(),
            is_default: document.getElementById('addrIsDefault').checked ? 1 : 0,
            csrf_token: CSRF_TOKEN
        };

        const resp = await fetch('api/profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();

        if (res.success) {
            closeAddressModal();
            showProfileAlert('Delivery address saved successfully!', 'success');
            setTimeout(() => { location.reload(); }, 600);
        } else {
            alert(res.message || 'Failed to save address.');
        }
    } catch (err) {
        alert('Network error while saving address.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Save Address';
    }
}

async function handleSetDefaultAddress(addressId) {
    try {
        const resp = await fetch('api/profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'set_default_address',
                address_id: addressId,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            location.reload();
        } else {
            alert(res.message || 'Failed to update default address.');
        }
    } catch (err) {
        alert('Network error.');
    }
}

async function handleDeleteAddress(addressId) {
    if (!confirm('Are you sure you want to remove this delivery address?')) {
        return;
    }

    try {
        const resp = await fetch('api/profile.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'delete_address',
                address_id: addressId,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            location.reload();
        } else {
            alert(res.message || 'Failed to delete address.');
        }
    } catch (err) {
        alert('Network error.');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
