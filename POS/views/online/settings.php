<?php
/**
 * Curtiss POS - Online Store Settings View
 * Stage 02: Dedicated Settings Management Interface
 */

$csrfToken = $_SESSION['csrf_token'] ?? '';
$storeName = $settings['store_name'] ?? 'CurtissPOS Online Store';
$storeDomain = $settings['store_domain'] ?? 'demo.trycurtiss.com';
$storeStatus = $settings['store_status'] ?? 'active';
$contactPhone = $settings['store_contact_phone'] ?? '0770000000';
$contactEmail = $settings['store_contact_email'] ?? 'trycurtiss@gmail.com';
$reservationDays = $settings['stock_reservation_days'] ?? '3';
$deliveryEnabled = ($settings['islandwide_delivery_enabled'] ?? '1') === '1';
$deliveryFee = (float)($settings['default_delivery_fee'] ?? 450);
$freeThreshold = (float)($settings['free_delivery_threshold'] ?? 10000);
?>

<div style="max-width: 1380px; margin: 0 auto; display: flex; flex-direction: column; gap: 24px;">

    <!-- Shell Module Header -->
    <div class="online-shell-banner">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 8px; background: #0f172a; color: #ffffff;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0 .33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                </span>
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">Online Store Configuration & Policies</h1>
                <span style="display: inline-flex; align-items: center; gap: 5px; background: #dcfce7; color: #15803d; font-size: 11px; font-weight: 800; padding: 3px 10px; border-radius: 999px; text-transform: uppercase;">
                    Active System Settings
                </span>
            </div>
            <p style="font-size: 13px; color: #64748b; margin: 0; max-width: 780px; line-height: 1.5;">
                Centralized operational parameters stored in <code>online_settings</code>. All modifications are strictly audited in <code>audit_logs</code>.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <a href="online_dashboard" class="online-action-btn btn-outline" style="text-decoration:none;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                <span>Back to Overview</span>
            </a>
        </div>
    </div>

    <!-- Main Settings Form Container -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px 32px; box-shadow: 0 2px 8px rgba(15,23,42,0.04);">
        <form id="onlineSettingsForm" onsubmit="handleSettingsSave(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <!-- Group 1: Identity & Domain -->
            <div style="margin-bottom: 28px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    <span style="width: 7px; height: 7px; border-radius: 50%; background: #0f172a;"></span>
                    <h3 style="font-size: 13.5px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">Storefront Identity & Operations</h3>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Store Title</label>
                        <input type="text" name="store_name" value="<?= htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8') ?>" <?= !$canManageSettings ? 'disabled' : '' ?> required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Primary Storefront Domain</label>
                        <input type="text" name="store_domain" value="<?= htmlspecialchars($storeDomain, ENT_QUOTES, 'UTF-8') ?>" <?= !$canManageSettings ? 'disabled' : '' ?> required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Operational State</label>
                        <select name="store_status" <?= !$canManageSettings ? 'disabled' : '' ?> style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                            <option value="active" <?= $storeStatus === 'active' ? 'selected' : '' ?>>Active (Public Storefront Live)</option>
                            <option value="maintenance" <?= $storeStatus === 'maintenance' ? 'selected' : '' ?>>Maintenance Mode (Under Construction)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Group 2: Customer Support & Contact -->
            <div style="margin-bottom: 28px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    <span style="width: 7px; height: 7px; border-radius: 50%; background: #0f172a;"></span>
                    <h3 style="font-size: 13.5px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">Customer Support Channels</h3>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Support Hotline</label>
                        <input type="text" name="store_contact_phone" value="<?= htmlspecialchars($contactPhone, ENT_QUOTES, 'UTF-8') ?>" <?= !$canManageSettings ? 'disabled' : '' ?> required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Support Email</label>
                        <input type="email" name="store_contact_email" value="<?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?>" <?= !$canManageSettings ? 'disabled' : '' ?> required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                    </div>
                </div>
            </div>

            <!-- Group 3: Inventory Hold & Shipping Rules -->
            <div style="margin-bottom: 28px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    <span style="width: 7px; height: 7px; border-radius: 50%; background: #0f172a;"></span>
                    <h3 style="font-size: 13.5px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">Inventory Reservation & Shipping Rates</h3>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Cart Hold Window (Days)</label>
                        <input type="number" min="1" max="30" name="stock_reservation_days" value="<?= htmlspecialchars($reservationDays, ENT_QUOTES, 'UTF-8') ?>" <?= !$canManageSettings ? 'disabled' : '' ?> required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Island-Wide Delivery</label>
                        <select name="islandwide_delivery_enabled" <?= !$canManageSettings ? 'disabled' : '' ?> style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                            <option value="1" <?= $deliveryEnabled ? 'selected' : '' ?>>Enabled (All Sri Lanka Districts)</option>
                            <option value="0" <?= !$deliveryEnabled ? 'selected' : '' ?>>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Standard Courier Rate (LKR)</label>
                        <input type="number" step="0.01" min="0" name="default_delivery_fee" value="<?= htmlspecialchars((string)$deliveryFee, ENT_QUOTES, 'UTF-8') ?>" <?= !$canManageSettings ? 'disabled' : '' ?> required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Free Delivery Threshold (LKR)</label>
                        <input type="number" step="0.01" min="0" name="free_delivery_threshold" value="<?= htmlspecialchars((string)$freeThreshold, ENT_QUOTES, 'UTF-8') ?>" <?= !$canManageSettings ? 'disabled' : '' ?> required style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 14px; font-size: 13px; box-sizing: border-box; background: <?= !$canManageSettings ? '#f8fafc' : '#ffffff' ?>;">
                    </div>
                </div>
            </div>

            <?php if ($canManageSettings): ?>
            <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; padding-top: 18px; border-top: 1px solid #f1f5f9;">
                <button type="submit" id="saveBtn" class="online-action-btn btn-dark" style="height: 38px; padding: 0 24px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    <span>Save Configurations</span>
                </button>
            </div>
            <?php else: ?>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; font-size: 12.5px; color: #64748b;">
                <strong>Notice:</strong> Your current user role (Manager) has viewing permission. Configuration changes require Admin or Super Admin authorization.
            </div>
            <?php endif; ?>
        </form>
    </div>

</div>

<script>
async function handleSettingsSave(e) {
    e.preventDefault();
    const btn = document.getElementById('saveBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = 'Saving...';
    }

    const form = document.getElementById('onlineSettingsForm');
    const formData = new FormData(form);
    const payload = {};
    formData.forEach((val, key) => { payload[key] = val; });

    try {
        const res = await fetch('api/online_settings_update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (data.success) {
            alert('Settings updated successfully!');
            window.location.reload();
        } else {
            alert('Error: ' + (data.error || (data.errors ? data.errors.join(', ') : 'Failed to update settings.')));
        }
    } catch (err) {
        alert('Communication error: ' + err.message);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = 'Save Configurations';
        }
    }
}
</script>
