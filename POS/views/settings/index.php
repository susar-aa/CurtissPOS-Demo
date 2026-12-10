<?php
/**
 * Curtiss POS - System Settings View
 * Includes General Business Details, Security Controls, and KOKO Payments API Gateway Config
 */
$kokoWebhookUrl = (isset($_SERVER['HTTP_HOST']) ? (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '') . '/POS/koko_api.php?action=webhook';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">System Configuration</h1>
        <p class="page-subtitle">Central settings repository architecture and payment gateway parameters</p>
    </div>
</div>

<?php if (!empty($successMsg)): ?>
    <div class="alert alert-success">
        <span><?= View::escape($successMsg) ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($errorMsg)): ?>
    <div class="alert alert-danger" style="background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1.25rem;">
        <span><?= View::escape($errorMsg) ?></span>
    </div>
<?php endif; ?>

<!-- Sub Navigation Tabs -->
<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 1.5rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
    <a href="settings.php?tab=general" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 18px; border-radius: 999px; font-size: 13px; font-weight: 700; text-decoration: none; transition: all 0.2s; <?= ($currentTab ?? 'general') !== 'targets' ? 'background: #0f172a; color: #ffffff;' : 'background: #f1f5f9; color: #475569;' ?>">
        <i class="fa-solid fa-sliders"></i> General Configuration
    </a>
    <?php if (!empty($canManageTargets)): ?>
    <a href="settings.php?tab=targets" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 18px; border-radius: 999px; font-size: 13px; font-weight: 700; text-decoration: none; transition: all 0.2s; <?= ($currentTab ?? '') === 'targets' ? 'background: #0f172a; color: #ffffff;' : 'background: #f1f5f9; color: #475569;' ?>">
        <i class="fa-solid fa-bullseye"></i> Monthly Sales Targets
    </a>
    <?php endif; ?>
</div>

<?php if (($currentTab ?? 'general') !== 'targets'): ?>
<form method="POST" action="settings.php" enctype="multipart/form-data" onsubmit="handleFormSubmit(this)">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start;">
        
        <!-- Left Column: Business & Security Settings -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- General Business Settings -->
            <div class="card">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1.25rem;">General Business Details</h3>
                
                <!-- Company Logo Upload -->
                <div class="form-group" style="margin-bottom: 1.25rem; padding-bottom: 1.25rem; border-bottom: 1px dashed #e2e8f0;">
                    <label class="form-label" style="font-weight: 700;">Company Brand Logo (Receipts, Invoices & Prints)</label>
                    <div style="display: flex; align-items: center; gap: 1.25rem; margin-top: 0.5rem; flex-wrap: wrap;">
                        <?php $currentLogo = Settings::get('company_logo', ''); ?>
                        <div style="width: 86px; height: 86px; border: 2px dashed #cbd5e1; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: #f8fafc; overflow: hidden; position: relative; flex-shrink: 0;">
                            <?php if (!empty($currentLogo) && file_exists(__DIR__ . '/../../' . $currentLogo)): ?>
                                <img src="<?= View::escape($currentLogo) ?>" id="logoPreview" alt="Logo" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                <span id="logoPreviewPlaceholder" style="font-size: 0.72rem; color: #94a3b8; font-weight: 700; text-align: center; padding: 4px; display: none;">No Logo</span>
                            <?php else: ?>
                                <span id="logoPreviewPlaceholder" style="font-size: 0.72rem; color: #94a3b8; font-weight: 700; text-align: center; padding: 4px;">No Logo</span>
                                <img src="" id="logoPreview" alt="Logo" style="max-width: 100%; max-height: 100%; object-fit: contain; display: none;">
                            <?php endif; ?>
                        </div>
                        <div style="flex: 1; min-width: 220px;">
                            <input type="file" name="company_logo" id="companyLogoInput" accept="image/png, image/jpeg, image/jpg, image/webp, image/svg+xml" class="form-control" style="padding: 0.4rem 0.6rem; font-size: 0.85rem;" onchange="previewCompanyLogo(this)">
                            <small style="color: var(--color-text-secondary); display: block; margin-top: 0.35rem; font-size: 0.78rem;">
                                Recommended: Transparent PNG, JPG, or SVG (Max 4MB). Auto-scaled for thermal receipts (88mm) and A4 documents.
                            </small>
                            <?php if (!empty($currentLogo)): ?>
                                <div style="margin-top: 0.5rem;">
                                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.82rem; color: #dc2626; cursor: pointer; font-weight: 600;">
                                        <input type="checkbox" name="remove_logo" value="1">
                                        <i class="fa-solid fa-trash-can"></i> Remove Current Logo
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Business Name (Brand) <span style="color: #dc2626;">*</span></label>
                    <input type="text" name="settings[business_name]" class="form-control" value="<?= View::escape(Settings::get('business_name', 'CurtissPOS')) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Currency Symbol <span style="color: #dc2626;">*</span></label>
                    <input type="text" name="settings[currency_symbol]" class="form-control" value="<?= View::escape(Settings::get('currency_symbol', 'LKR')) ?>" required>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fa-solid fa-phone me-1" style="color: #0284c7;"></i> Business Phone (Hotline)
                        </label>
                        <input type="text" name="settings[business_phone]" class="form-control" placeholder="+94 81 222 3344" value="<?= View::escape(Settings::get('business_phone', '+94 81 222 3344')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fa-brands fa-whatsapp me-1" style="color: #16a34a;"></i> WhatsApp Number
                        </label>
                        <input type="text" name="settings[business_whatsapp]" class="form-control" placeholder="+94 77 123 4567" value="<?= View::escape(Settings::get('business_whatsapp', '+94 77 123 4567')) ?>">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fa-solid fa-envelope me-1" style="color: #64748b;"></i> Business Email
                        </label>
                        <input type="email" name="settings[business_email]" class="form-control" placeholder="trycurtiss@gmail.com" value="<?= View::escape(Settings::get('business_email', 'trycurtiss@gmail.com')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="fa-solid fa-globe me-1" style="color: #6366f1;"></i> Website URL
                        </label>
                        <input type="text" name="settings[business_website]" class="form-control" placeholder="trycurtiss.com" value="<?= View::escape(Settings::get('business_website', 'trycurtiss.com')) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-location-dot me-1" style="color: #ef4444;"></i> Physical Business Address
                    </label>
                    <textarea name="settings[business_address]" class="form-control" rows="2" placeholder="e.g. Kurunegala, Sri Lanka"><?= View::escape(Settings::get('business_address', 'Kurunegala, Sri Lanka')) ?></textarea>
                    <small style="color: var(--color-text-secondary); display: block; margin-top: 0.25rem;">
                        Printed on receipts, invoices, day-closing sheets, and official company documentation.
                    </small>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-id-card me-1" style="color: #8b5cf6;"></i> Business Registration / Tax / VAT Number
                    </label>
                    <input type="text" name="settings[business_reg_no]" class="form-control" placeholder="e.g. PV-123456 / VAT123456789" value="<?= View::escape(Settings::get('business_reg_no', '')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-comment-dots me-1" style="color: #f59e0b;"></i> Customer Receipt Footer Note (Return Policy / Greetings)
                    </label>
                    <input type="text" name="settings[receipt_footer_note]" class="form-control" placeholder="e.g. Thank You For Shopping With Us! Exchanges accepted within 7 days." value="<?= View::escape(Settings::get('receipt_footer_note', 'Thank You For Shopping With Us!')) ?>">
                </div>
            </div>

            <!-- Security & Visibility Settings -->
            <div class="card">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1.25rem;">Security & Visibility Controls</h3>
                
                <div class="form-group">
                    <label class="form-label">
                        Special User Financial Display Percentage (%)
                    </label>
                    <input type="number" step="0.01" name="settings[special_user_display_percentage]" class="form-control" min="0" max="100" value="<?= View::escape(Settings::get('special_user_display_percentage', '60.00')) ?>" <?= Auth::hasRole(ROLE_SUPER_ADMIN) ? '' : 'disabled' ?> required>
                    <small style="color: var(--color-text-secondary); display: block; margin-top: 0.25rem;">
                        <?= Auth::hasRole(ROLE_SUPER_ADMIN) ? 'Configures presentation layer display percentage for Special User role without modifying database values.' : 'Only Super Admin can update the Special User display percentage.' ?>
                    </small>
                </div>

                <div class="form-group">
                    <label class="form-label">Session Inactivity Timeout (Seconds)</label>
                    <input type="number" name="settings[session_inactivity_timeout]" class="form-control" min="60" max="86400" value="<?= View::escape(Settings::get('session_inactivity_timeout', '1800')) ?>" required>
                    <small style="color: var(--color-text-secondary); display: block; margin-top: 0.25rem;">
                        Time in seconds before inactive sessions automatically log out (Default 1800 = 30 mins).
                    </small>
                </div>

                <div class="form-group">
                    <label class="form-label">Default Register Opening Cash</label>
                    <input type="text" name="settings[default_opening_cash]" class="form-control" value="<?= View::escape(Settings::get('default_opening_cash', '5000.00')) ?>">
                </div>
            </div>

            <!-- Customer Loyalty Configuration -->
            <div class="card" style="border-left: 4px solid #8b5cf6;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 1.25rem;">
                    <span style="background: #8b5cf6; color: #fff; font-size: 0.75rem; font-weight: 900; padding: 2px 8px; border-radius: 6px;">LOYALTY</span>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0;">Customer Loyalty Configuration</h3>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Default Loyalty Discount Percentage (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="settings[loyalty_discount_percentage]" class="form-control" value="<?= View::escape(Settings::get('loyalty_discount_percentage', '5.00')) ?>" required>
                    <small style="color: var(--color-text-secondary); display: block; margin-top: 0.25rem;">
                        Default bill discount % offered at checkout when a loyalty member is selected on the POS screen.
                    </small>
                </div>
            </div>
        </div>

        <!-- Right Column: KOKO Payment Gateway API Configuration -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="card" style="border: 2px solid #0284c7; background: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.85rem;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="background: #0284c7; color: #fff; font-size: 0.75rem; font-weight: 900; padding: 2px 8px; border-radius: 6px; letter-spacing: 0.5px;">BNPL</span>
                            <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0;">KOKO Payments API Gateway</h3>
                        </div>
                        <small style="color: #64748b; font-size: 0.8rem; display: block; margin-top: 2px;">
                            Configure Sri Lanka Buy Now Pay Later 3-installment gateway credentials & modes
                        </small>
                    </div>
                    <div>
                        <span class="badge" style="background: <?= Settings::get('koko_enabled', '1') === '1' ? '#dcfce7; color: #15803d;' : '#fee2e2; color: #b91c1c;' ?> font-weight: 800; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px;">
                            <?= Settings::get('koko_enabled', '1') === '1' ? 'Active Gateway' : 'Disabled' ?>
                        </span>
                    </div>
                </div>

                <!-- Enable / Disable Toggle -->
                <div class="form-group">
                    <label class="form-label">Enable KOKO Payment Method in POS</label>
                    <select name="settings[koko_enabled]" class="form-control" style="font-weight: 700;">
                        <option value="1" <?= Settings::get('koko_enabled', '1') === '1' ? 'selected' : '' ?>>Enabled (Available in POS Settlement Modal)</option>
                        <option value="0" <?= Settings::get('koko_enabled', '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>

                <!-- KOKO Merchant Fee Rate -->
                <div class="form-group">
                    <label class="form-label">KOKO Merchant Fee Rate (%)</label>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="number" step="0.01" min="0" max="100" name="settings[koko_fee_percentage]" class="form-control" value="<?= View::escape(Settings::get('koko_fee_percentage', '9.00')) ?>" style="font-weight: 800; width: 140px;" required>
                        <span style="font-size: 0.85rem; font-weight: 700; color: #64748b;">% (Default: 9.00% automatically deducted upon payment settlement)</span>
                    </div>
                    <small style="color: #64748b; display: block; margin-top: 0.25rem;">
                        Automatically deducted as transaction fee when posting to Accounting (debits Merchant Processing Fee, net posted directly to bank or KOKO Receivable).
                    </small>
                </div>

                <!-- KOKO Linked Settlement Bank Account -->
                <?php
                if (!isset($activeBankAccounts)) {
                    $activeBankAccounts = Database::fetchAll("
                        SELECT id, bank_name, account_name, account_number 
                        FROM bank_accounts 
                        WHERE deleted_at IS NULL AND status = 'active' 
                        ORDER BY bank_name ASC, account_name ASC
                    ");
                }
                $selectedKokoBankId = (string)Settings::get('koko_bank_account_id', '');
                ?>
                <div class="form-group">
                    <label class="form-label" style="display: flex; align-items: center; justify-content: space-between;">
                        <span><i class="fa-solid fa-building-columns me-1" style="color: #0284c7;"></i> Linked Bank Account (Direct Net Settlement Deposit)</span>
                        <?php if (!empty($activeBankAccounts)): ?>
                            <span style="font-size: 0.72rem; color: #16a34a; font-weight: 700;">● <?= count($activeBankAccounts) ?> Active Accounts Available</span>
                        <?php else: ?>
                            <span style="font-size: 0.72rem; color: #e11d48; font-weight: 700;">No active bank accounts found</span>
                        <?php endif; ?>
                    </label>
                    <select name="settings[koko_bank_account_id]" class="form-control" style="font-weight: 700;">
                        <option value="">-- No Direct Bank Deposit (Retain in KOKO Receivable 1032) --</option>
                        <?php if (!empty($activeBankAccounts)): foreach ($activeBankAccounts as $ba): ?>
                            <option value="<?= (int)$ba['id'] ?>" <?= $selectedKokoBankId === (string)$ba['id'] ? 'selected' : '' ?>>
                                <?= View::escape($ba['bank_name']) ?> — <?= View::escape($ba['account_name']) ?> (<?= View::escape($ba['account_number']) ?>)
                            </option>
                        <?php endforeach; endif; ?>
                    </select>
                    <small style="color: #64748b; display: block; margin-top: 0.25rem;">
                        When selected, KOKO payment net amounts (gross minus KOKO fee) will be automatically deposited into this bank account immediately at the moment of payment.
                    </small>
                </div>

                <!-- Environment: Production Only (Live System) -->
                <input type="hidden" name="settings[koko_environment]" value="production">

                <!-- Merchant Name -->
                <div class="form-group">
                    <label class="form-label">KOKO Merchant Name (Display on SMS & Checkout)</label>
                    <input type="text" name="settings[koko_merchant_name]" class="form-control" value="<?= View::escape(Settings::get('koko_merchant_name', 'CurtissPOS')) ?>" placeholder="e.g. CurtissPOS" required>
                </div>

                <!-- Grid: Merchant ID & Branch ID -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label class="form-label">KOKO Merchant ID (MID)</label>
                        <input type="text" name="settings[koko_merchant_id]" class="form-control" value="<?= View::escape(Settings::get('koko_merchant_id', '63f616c0f0e37f2fd65d14481f32f929')) ?>" placeholder="Enter assigned KOKO Merchant ID" required style="font-family: monospace; font-size: 0.85rem;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label class="form-label">KOKO Branch ID</label>
                        <input type="text" name="settings[koko_branch_id]" class="form-control" value="<?= View::escape(Settings::get('koko_branch_id', '123a299c1dce2349e704413352012743')) ?>" placeholder="Enter KOKO Branch ID" style="font-family: monospace; font-size: 0.85rem;">
                    </div>
                </div>

                <!-- Grid: API Key & Plugin ID -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label class="form-label">KOKO API Key</label>
                        <input type="text" name="settings[koko_api_key]" class="form-control" value="<?= View::escape(Settings::get('koko_api_key', 'R2yonwpC2XVA4BBx4DMY')) ?>" placeholder="Enter KOKO API Key" required style="font-family: monospace; font-size: 0.85rem;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label class="form-label">KOKO Plugin ID</label>
                        <input type="text" name="settings[koko_plugin_id]" class="form-control" value="<?= View::escape(Settings::get('koko_plugin_id', 'rlDp18knBo2NKHC')) ?>" placeholder="Enter Plugin ID" style="font-family: monospace; font-size: 0.85rem;">
                    </div>
                </div>

                <!-- Grid: Admin User & Admin Password -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label class="form-label">Admin Username</label>
                        <input type="text" name="settings[koko_admin_user]" class="form-control" value="<?= View::escape(Settings::get('koko_admin_user', 'KAKI-POS')) ?>" placeholder="e.g. KAKI-POS" style="font-size: 0.85rem;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label class="form-label">Admin Password</label>
                        <div style="position: relative;">
                            <input type="password" id="koko_secret_input" name="settings[koko_admin_pw]" class="form-control" value="<?= View::escape(Settings::get('koko_admin_pw', 'Pos@098')) ?>" placeholder="Enter Password" style="font-size: 0.85rem; padding-right: 40px;">
                            <button type="button" onclick="toggleSecretVisibility()" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #64748b; cursor: pointer; font-size: 0.85rem;">
                                <i id="secret_icon" class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Client Token -->
                <div class="form-group">
                    <label class="form-label">KOKO Client Token (OAuth / POS Authorization)</label>
                    <textarea name="settings[koko_client_token]" class="form-control" rows="2" style="font-family: monospace; font-size: 0.75rem; word-break: break-all;" placeholder="Enter Client Token"><?= View::escape(Settings::get('koko_client_token', 'Qk5QTF9XRUJYUEFZUE9TX0NMSUVOVDokMmEkMTIkU3dPYTYxbE5xenFUUGZmc0ppNGJEdXVqZlJ0LmxZUjRZV3o1TVguLm40SC4vdlB0LndLdWk=')) ?></textarea>
                </div>

                <!-- KOKO Public Key (Primary Cryptographic Key provided by Koko) -->
                <div class="form-group">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center;">
                        <span><i class="fa-solid fa-key me-1" style="color: #0284c7;"></i> KOKO Gateway Public Key (RSA 256 Key System)</span>
                        <span style="font-size: 0.72rem; color: #16a34a; font-weight: 800;">✓ Production Standard</span>
                    </label>
                    <textarea name="settings[koko_public_key_pem]" class="form-control" rows="4" style="font-family: monospace; font-size: 0.75rem;" placeholder="-----BEGIN PUBLIC KEY-----&#10;...&#10;-----END PUBLIC KEY-----"><?= View::escape(Settings::get('koko_public_key_pem', '')) ?></textarea>
                    <small style="color: #64748b; display: block; margin-top: 0.25rem;">
                        Official RSA Public Key provided by KOKO / WebXPay for cryptographic security, payload encryption, and callback verification.
                    </small>
                </div>

                <!-- KOKO Merchant Private Key (Optional Custom Key) -->
                <div class="form-group">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center;">
                        <span><i class="fa-solid fa-lock me-1" style="color: #64748b;"></i> Custom Merchant Private Key (Optional RSA PEM)</span>
                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 600;">Optional</span>
                    </label>
                    <textarea name="settings[koko_private_key_pem]" class="form-control" rows="3" style="font-family: monospace; font-size: 0.75rem;" placeholder="-----BEGIN RSA PRIVATE KEY-----&#10;...&#10;-----END RSA PRIVATE KEY-----"><?= View::escape(Settings::get('koko_private_key_pem', '')) ?></textarea>
                    <small style="color: #64748b; display: block; margin-top: 0.25rem;">
                        Optional: Only used if custom private key signing is explicitly configured. Leave blank to use the standard KOKO Public Key system.
                    </small>
                </div>



                <!-- KOKO URL -->
                <div class="form-group">
                    <label class="form-label">KOKO Production API URL</label>
                    <input type="text" name="settings[koko_url]" class="form-control" value="<?= View::escape(Settings::get('koko_url', 'https://prodapi.paykoko.com/')) ?>" placeholder="https://prodapi.paykoko.com/" style="font-size: 0.85rem;">
                </div>

                <!-- SMS Gateway Configuration for Payment Link Dispatch -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem; margin-top: 0.5rem; margin-bottom: 0.75rem;">
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 0.65rem;">
                        <i class="fa-solid fa-mobile-screen-button" style="color: #0284c7;"></i>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0;">Automated SMS Gateway Configuration</h4>
                    </div>
                    <div class="form-group" style="margin-bottom: 0.65rem;">
                        <label class="form-label">SMS Feature Toggle</label>
                        <select name="settings[koko_sms_enabled]" class="form-control" style="font-weight: 700;">
                            <option value="1" <?= Settings::get('koko_sms_enabled', '1') === '1' ? 'selected' : '' ?>>Enabled (Allow sending payment link to customer phone)</option>
                            <option value="0" <?= Settings::get('koko_sms_enabled', '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0.65rem;">
                        <label class="form-label">SMS Provider Gateway</label>
                        <select name="settings[sms_gateway_provider]" class="form-control" style="font-weight: 700;">
                            <option value="none" <?= Settings::get('sms_gateway_provider', 'none') === 'none' ? 'selected' : '' ?>>None / Manual WhatsApp & Mobile SMS App Only</option>
                            <option value="notify_lk" <?= Settings::get('sms_gateway_provider', 'none') === 'notify_lk' ? 'selected' : '' ?>>Notify.lk (Sri Lanka Automated SMS Gateway)</option>
                            <option value="generic_http" <?= Settings::get('sms_gateway_provider', 'none') === 'generic_http' ? 'selected' : '' ?>>Generic HTTP Gateway (Textware / Mobitel / Dialog / Webhook)</option>
                        </select>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.65rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Notify.lk User ID</label>
                            <input type="text" name="settings[sms_user_id]" class="form-control" value="<?= View::escape(Settings::get('sms_user_id', '')) ?>" placeholder="e.g. 12345" style="font-size: 0.82rem;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">SMS Sender ID</label>
                            <input type="text" name="settings[sms_sender_id]" class="form-control" value="<?= View::escape(Settings::get('sms_sender_id', 'CurtissPOS')) ?>" placeholder="e.g. CurtissPOS or NotifyDEMO" style="font-size: 0.82rem;">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 0.65rem;">
                        <label class="form-label">SMS Gateway API Key</label>
                        <input type="password" name="settings[sms_api_key]" class="form-control" value="<?= View::escape(Settings::get('sms_api_key', '')) ?>" placeholder="Enter SMS Provider API Key" style="font-size: 0.82rem;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Generic SMS URL Template (Optional for other gateways)</label>
                        <input type="text" name="settings[sms_generic_url]" class="form-control" value="<?= View::escape(Settings::get('sms_generic_url', '')) ?>" placeholder="https://api.provider.lk/send?to={to}&msg={message}&key={api_key}" style="font-size: 0.8rem; font-family: monospace;">
                        <small style="color: #64748b; font-size: 0.72rem; display: block; margin-top: 3px;">
                            Placeholders: <code>{to}</code>, <code>{message}</code>, <code>{api_key}</code>, <code>{sender_id}</code>.
                        </small>
                    </div>
                </div>

                <!-- Webhook URL Guide -->
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 0.85rem; margin-top: 0.5rem;">
                    <div style="font-size: 0.75rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 0.25rem;">
                        <i class="fa-solid fa-link me-1"></i> KOKO Callback / Webhook URL
                    </div>
                    <div style="display: flex; gap: 6px;">
                        <input type="text" readonly class="form-control" style="font-size: 0.75rem; background: #fff; cursor: text;" value="<?= View::escape($kokoWebhookUrl) ?>">
                        <button type="button" class="btn btn-secondary" onclick="navigator.clipboard.writeText('<?= View::escape($kokoWebhookUrl) ?>'); alert('Webhook URL copied to clipboard!');" style="font-size: 0.75rem; white-space: nowrap;">
                            Copy
                        </button>
                    </div>
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.35rem;">
                        Provide this Webhook URL in your KOKO Merchant Portal under Webhook Notifications.
                    </small>
                </div>
            </div>

            <!-- TSC Thermal Label Printer Configuration (Branch Separated) -->
            <div class="card" id="barcode_printer_settings" style="border-left: 4px solid #0f172a;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.85rem;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="background: #0f172a; color: #fff; font-size: 0.75rem; font-weight: 900; padding: 2px 8px; border-radius: 6px; letter-spacing: 0.5px;">HARDWARE</span>
                            <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0;">Label Printer Configuration</h3>
                        </div>
                        <small style="color: #64748b; font-size: 0.8rem; display: block; margin-top: 2px;">
                            Configure thermal label printer models, roll dimensions, margin offsets, and element visibility per branch
                        </small>
                    </div>
                    <div>
                        <span class="badge" style="background: #e0f2fe; color: #0284c7; font-weight: 800; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px;">
                            Branch-Specific Hardware Profiles
                        </span>
                    </div>
                </div>

                <!-- Branch Tabs Navigation -->
                <div style="display: flex; gap: 8px; margin-bottom: 1.25rem; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 10px; flex-wrap: wrap;">
                    <?php 
                    $printerBranchList = !empty($branches) ? $branches : [
                        ['id' => 1, 'name' => 'Main Branch', 'code' => 'MAIN']
                    ];
                    foreach ($printerBranchList as $idx => $b): 
                        $bId = (int)$b['id'];
                    ?>
                        <button type="button" 
                                class="btn-branch-printer-tab" 
                                id="btnBranchPrinterTab_<?= $bId ?>" 
                                onclick="switchBranchPrinterTab(<?= $bId ?>)" 
                                style="padding: 7px 16px; border-radius: 999px; font-size: 12px; font-weight: 800; border: 1.5px solid <?= $idx === 0 ? '#0f172a' : '#cbd5e1' ?>; background: <?= $idx === 0 ? '#0f172a' : '#ffffff' ?>; color: <?= $idx === 0 ? '#ffffff' : '#64748b' ?>; cursor: pointer; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fa-solid fa-store" style="font-size: 11px;"></i>
                            <?= View::escape($b['name']) ?> (<?= View::escape($b['code'] ?? 'BR' . $bId) ?>)
                        </button>
                    <?php endforeach; ?>
                </div>

                <?php foreach ($printerBranchList as $idx => $b): 
                    $bId = (int)$b['id'];
                ?>
                <div id="branch_printer_panel_<?= $bId ?>" class="branch-printer-panel" style="display: <?= $idx === 0 ? 'block' : 'none' ?>;">
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px; margin-bottom: 1rem; font-size: 12px; color: #334155; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-print" style="color: #0284c7;"></i>
                        <span>Hardware Profile for <strong><?= View::escape($b['name']) ?></strong> (ID: <?= $bId ?>)</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Thermal Printer Model</label>
                            <input type="text" name="settings[branch_<?= $bId ?>_label_printer_model]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_printer_model', 'TSC TE244')) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Shop Name on Label</label>
                            <input type="text" name="settings[branch_<?= $bId ?>_label_shop_name_custom]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_shop_name_custom', Settings::get('business_name', 'CurtissPOS'))) ?>" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Label Width (mm)</label>
                            <input type="number" step="0.5" min="10" max="100" name="settings[branch_<?= $bId ?>_label_width_mm]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_width_mm', '37')) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Label Height (mm)</label>
                            <input type="number" step="0.5" min="10" max="100" name="settings[branch_<?= $bId ?>_label_height_mm]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_height_mm', '25')) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Labels Per Row</label>
                            <input type="number" step="1" min="1" max="4" name="settings[branch_<?= $bId ?>_labels_per_row]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'labels_per_row', '2')) ?>" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Column Gap (mm)</label>
                            <input type="number" step="0.5" min="0" max="20" name="settings[branch_<?= $bId ?>_label_column_gap_mm]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_column_gap_mm', '2')) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Row Gap (mm)</label>
                            <input type="number" step="0.5" min="0" max="20" name="settings[branch_<?= $bId ?>_label_row_gap_mm]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_row_gap_mm', '2')) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Currency Prefix</label>
                            <input type="text" name="settings[branch_<?= $bId ?>_label_price_prefix]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_price_prefix', 'Rs.')) ?>" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Left Margin Shift (mm)</label>
                            <input type="number" step="0.5" min="-30" max="50" name="settings[branch_<?= $bId ?>_label_margin_left_mm]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_margin_left_mm', '0')) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Top Margin Shift (mm)</label>
                            <input type="number" step="0.5" min="-20" max="50" name="settings[branch_<?= $bId ?>_label_margin_top_mm]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_margin_top_mm', '0')) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Barcode Height (mm)</label>
                            <input type="number" step="1" min="6" max="30" name="settings[branch_<?= $bId ?>_label_barcode_height_mm]" class="form-control" value="<?= View::escape(Settings::getBranchSetting($bId, 'label_barcode_height_mm', '10')) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Print Orientation</label>
                            <select name="settings[branch_<?= $bId ?>_label_rotation_deg]" class="form-control" style="font-weight: 700;">
                                <option value="0" <?= Settings::getBranchSetting($bId, 'label_rotation_deg', '0') === '0' ? 'selected' : '' ?>>Normal (0&deg; Feed Direction)</option>
                                <option value="180" <?= Settings::getBranchSetting($bId, 'label_rotation_deg', '0') === '180' ? 'selected' : '' ?>>Inverted (180&deg; Reverse)</option>
                            </select>
                        </div>
                    </div>

                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; margin-top: 6px;">
                        <div style="font-weight: 800; font-size: 11px; text-transform: uppercase; color: #475569; margin-bottom: 8px;">Print Elements Visibility</div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                            <div>
                                <label class="form-label" style="font-size: 11px;">Shop Header</label>
                                <select name="settings[branch_<?= $bId ?>_label_show_shop_name]" class="form-control" style="font-weight: 700;">
                                    <option value="1" <?= Settings::getBranchSetting($bId, 'label_show_shop_name', '1') === '1' ? 'selected' : '' ?>>Show</option>
                                    <option value="0" <?= Settings::getBranchSetting($bId, 'label_show_shop_name', '1') === '0' ? 'selected' : '' ?>>Hide</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label" style="font-size: 11px;">Product Code</label>
                                <select name="settings[branch_<?= $bId ?>_label_show_product_code]" class="form-control" style="font-weight: 700;">
                                    <option value="1" <?= Settings::getBranchSetting($bId, 'label_show_product_code', '0') === '1' ? 'selected' : '' ?>>Show</option>
                                    <option value="0" <?= Settings::getBranchSetting($bId, 'label_show_product_code', '0') === '0' ? 'selected' : '' ?>>Hide</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label" style="font-size: 11px;">Selling Price</label>
                                <select name="settings[branch_<?= $bId ?>_label_show_price]" class="form-control" style="font-weight: 700;">
                                    <option value="1" <?= Settings::getBranchSetting($bId, 'label_show_price', '1') === '1' ? 'selected' : '' ?>>Show</option>
                                    <option value="0" <?= Settings::getBranchSetting($bId, 'label_show_price', '1') === '0' ? 'selected' : '' ?>>Hide</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <small style="color: #64748b; font-size: 0.78rem; display: block; margin-top: 1rem;">
                    Calibrated for direct thermal transfer continuous label rolls. In browser print dialog, select <strong>Margins: None</strong> and <strong>Scale: 100%</strong>.
                </small>
            </div>

            <!-- Global Submit Button -->
            <div class="card" style="text-align: right; padding: 1.25rem;">
                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.8rem; font-size: 0.95rem; font-weight: 700;">
                    <i class="fa-solid fa-floppy-disk me-2"></i> Save All Settings Configuration
                </button>
            </div>
        </div>
    </div>
</form>

<?php else: ?>
<!-- ═════════════════════════════════════════════════════════════════════════ -->
<!-- MONTHLY SALES TARGETS MANAGEMENT (Admin & Super Admin)                 -->
<!-- ═════════════════════════════════════════════════════════════════════════ -->
<?php
$annualTarget = 0.00;
$annualAchieved = 0.00;
$monthsConfiguredCount = 0;
if (!empty($monthlyTargets)) {
    foreach ($monthlyTargets as $mItem) {
        $annualTarget += (float)($mItem['target_amount'] ?? 0);
        $annualAchieved += (float)($mItem['achieved_sales'] ?? 0);
        if ((float)($mItem['target_amount'] ?? 0) > 0) {
            $monthsConfiguredCount++;
        }
    }
}
$annualPct = $annualTarget > 0 ? round(($annualAchieved / $annualTarget) * 100, 1) : 0.0;
$currentMonthNum = (int)date('n');
$currentYearNum = (int)date('Y');
$isSuperAdmin = Auth::hasRole(ROLE_SUPER_ADMIN);
?>

<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <!-- Top Filter & Context Selector Bar -->
    <div class="card" style="padding: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <?php if ($isSuperAdmin && !empty($branches)): ?>
            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Branch:</label>
                <select id="targetBranchSelect" class="form-control" style="height: 38px; min-width: 190px; font-weight: 700; border-radius: 999px; padding: 0 16px;" onchange="switchTargetBranch(this.value)">
                    <?php foreach ($branches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (int)$selectedBranchId === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= View::escape($b['name']) ?> (<?= View::escape($b['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Year:</label>
                <select id="targetYearSelect" class="form-control" style="height: 38px; min-width: 120px; font-weight: 700; border-radius: 999px; padding: 0 16px;" onchange="switchTargetYear(this.value)">
                    <?php 
                    $curY = (int)date('Y');
                    for ($y = $curY - 1; $y <= $curY + 3; $y++): ?>
                        <option value="<?= $y ?>" <?= (int)$selectedYear === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 12px; color: #64748b; font-weight: 600;">
                <i class="fa-solid fa-calendar-check text-success me-1"></i> Targets for <strong><?= (int)$selectedYear ?></strong>
            </span>
        </div>
    </div>

    <!-- Annual KPI Summary Bento -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
        <div class="card" style="padding: 1.15rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Annual Target (<?= (int)$selectedYear ?>)</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: #0f172a; margin-top: 4px;">LKR <?= number_format($annualTarget, 2) ?></div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Sum of 12 monthly targets</div>
        </div>
        <div class="card" style="padding: 1.15rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Annual Net Sales Achieved</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: #0284c7; margin-top: 4px;">LKR <?= number_format($annualAchieved, 2) ?></div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Completed net sales</div>
        </div>
        <div class="card" style="padding: 1.15rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Annual Progress</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: <?= $annualPct >= 100 ? '#16a34a' : '#475569' ?>; margin-top: 4px;"><?= number_format($annualPct, 1) ?>%</div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;"><?= $monthsConfiguredCount ?> of 12 months configured</div>
        </div>
        <div class="card" style="padding: 1.15rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px;">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Branch Scope</div>
            <?php
            $currentBranchName = 'Current Branch';
            foreach ($branches as $b) {
                if ((int)$b['id'] === (int)$selectedBranchId) {
                    $currentBranchName = $b['name'];
                    break;
                }
            }
            ?>
            <div style="font-size: 1.25rem; font-weight: 800; color: #334155; margin-top: 6px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= View::escape($currentBranchName) ?></div>
            <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Branch-specific targets</div>
        </div>
    </div>

    <!-- 12-Month Targets Form -->
    <form method="POST" action="settings.php?tab=targets" onsubmit="handleFormSubmit(this)" id="salesTargetsForm">
        <input type="hidden" name="save_sales_targets" value="1">
        <input type="hidden" name="year" value="<?= (int)$selectedYear ?>">
        <input type="hidden" name="branch_id" value="<?= (int)$selectedBranchId ?>">

        <div class="card" style="padding: 0; overflow: hidden; border-radius: 12px; border: 1px solid #e2e8f0;">
            <div style="padding: 1.1rem 1.25rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; margin: 0; color: #0f172a;">12-Month Sales Target Schedule (<?= (int)$selectedYear ?>)</h3>
                    <p style="font-size: 12px; color: #64748b; margin: 2px 0 0 0;">Enter monthly targets in Sri Lankan Rupees (LKR). Future months can also be set or adjusted in advance.</p>
                </div>
                <button type="submit" class="btn btn-primary" style="padding: 0.55rem 1.6rem; font-size: 0.88rem; font-weight: 700; border-radius: 999px;">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save All Targets
                </button>
            </div>

            <div style="overflow-x: auto;">
                <table class="prod-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 11px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: left; width: 140px;">Month</th>
                            <th style="padding: 11px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right; width: 220px;">Target Amount (LKR) *</th>
                            <th style="padding: 11px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right; width: 160px;">Net Sales Achieved</th>
                            <th style="padding: 11px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: center; width: 160px;">Attainment</th>
                            <th style="padding: 11px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: left;">Strategic Notes / Remarks</th>
                            <th style="padding: 11px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right; width: 160px;">Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        foreach ($monthlyTargets as $mNum => $mData): 
                            $isCurrentMonth = ($mNum === $currentMonthNum && (int)$selectedYear === $currentYearNum);
                            $targetVal = (float)($mData['target_amount'] ?? 0.00);
                            $achievedVal = (float)($mData['achieved_sales'] ?? 0.00);
                            $pctVal = (float)($mData['achievement_pct'] ?? 0.00);
                            $isAchieved = !empty($mData['is_achieved']);
                            $barWidth = min(100.0, max(0.0, $pctVal));
                        ?>
                        <tr style="height: 52px; border-bottom: 1px solid #f1f5f9; <?= $isCurrentMonth ? 'background: #f0fdf4 !important;' : ($mNum % 2 === 0 ? 'background: rgba(248, 250, 252, 0.6);' : '#ffffff') ?>">
                            <!-- Month Name -->
                            <td style="padding: 0 16px; font-weight: 700; color: #1e293b; vertical-align: middle;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span><?= View::escape($mData['month_name']) ?></span>
                                    <?php if ($isCurrentMonth): ?>
                                        <span style="font-size: 9.5px; font-weight: 800; text-transform: uppercase; background: #dcfce7; color: #15803d; padding: 2px 7px; border-radius: 999px;">Current</span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- Target Amount Input -->
                            <td style="padding: 6px 16px; vertical-align: middle;" class="col-right">
                                <div style="position: relative; display: inline-flex; align-items: center; width: 100%; max-width: 200px;">
                                    <span style="position: absolute; left: 10px; font-size: 11px; font-weight: 800; color: #94a3b8; pointer-events: none;">LKR</span>
                                    <input type="number" 
                                           step="0.01" 
                                           min="0" 
                                           name="targets[<?= $mNum ?>][amount]" 
                                           value="<?= $targetVal > 0 ? number_format($targetVal, 2, '.', '') : '' ?>" 
                                           placeholder="0.00"
                                           class="form-control target-amount-input" 
                                           data-month="<?= $mNum ?>"
                                           style="height: 38px; text-align: right; padding-left: 42px; font-weight: 700; font-size: 13px; border-radius: 8px; width: 100%;">
                                </div>
                            </td>

                            <!-- Net Sales Achieved -->
                            <td style="padding: 0 16px; font-weight: 700; color: #334155; text-align: right; vertical-align: middle;">
                                <?= number_format($achievedVal, 2) ?>
                            </td>

                            <!-- Attainment Progress & Badge -->
                            <td style="padding: 0 16px; vertical-align: middle; text-align: center;">
                                <?php if ($targetVal <= 0): ?>
                                    <span style="display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #f1f5f9; color: #64748b;">Not Set</span>
                                <?php elseif ($isAchieved): ?>
                                    <div style="display: flex; flex-direction: column; align-items: center; gap: 3px;">
                                        <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; background: #dcfce7; color: #15803d;">
                                            <i class="fa-solid fa-check"></i> <?= number_format($pctVal, 1) ?>%
                                        </span>
                                        <div style="width: 100%; max-width: 110px; height: 5px; background: #e2e8f0; border-radius: 999px; overflow: hidden;">
                                            <div style="width: 100%; height: 100%; background: #16a34a; border-radius: 999px;"></div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="display: flex; flex-direction: column; align-items: center; gap: 3px;">
                                        <span style="display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; background: #e0f2fe; color: #0369a1;">
                                            <?= number_format($pctVal, 1) ?>%
                                        </span>
                                        <div style="width: 100%; max-width: 110px; height: 5px; background: #e2e8f0; border-radius: 999px; overflow: hidden;">
                                            <div style="width: <?= $barWidth ?>%; height: 100%; background: #0284c7; border-radius: 999px;"></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- Strategic Notes / Remarks -->
                            <td style="padding: 6px 16px; vertical-align: middle;">
                                <input type="text" 
                                       name="targets[<?= $mNum ?>][notes]" 
                                       value="<?= View::escape($mData['notes'] ?? '') ?>" 
                                       placeholder="Optional focus notes (e.g. Festival Season launch)..." 
                                       class="form-control" 
                                       style="height: 36px; font-size: 12px; border-radius: 8px;">
                            </td>

                            <!-- Last Updated -->
                            <td style="padding: 0 16px; font-size: 11px; color: #64748b; text-align: right; vertical-align: middle;">
                                <?php if (!empty($mData['updated_at'])): ?>
                                    <div><?= date('d M Y', strtotime($mData['updated_at'])) ?></div>
                                    <div style="font-size: 10px; color: #94a3b8;"><?= View::escape($mData['updated_by_name'] ?? 'Admin') ?></div>
                                <?php else: ?>
                                    <span style="color: #cbd5e1;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Bottom Action Footer -->
            <div style="padding: 1.1rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center; gap: 12px;">
                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 2.2rem; font-size: 0.95rem; font-weight: 700; border-radius: 999px;">
                    <i class="fa-solid fa-floppy-disk me-2"></i> Save Monthly Sales Targets
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function switchTargetBranch(branchId) {
    const year = document.getElementById('targetYearSelect').value;
    window.location.href = 'settings.php?tab=targets&branch_id=' + encodeURIComponent(branchId) + '&year=' + encodeURIComponent(year);
}

function switchTargetYear(year) {
    const branchEl = document.getElementById('targetBranchSelect');
    const branchId = branchEl ? branchEl.value : '<?= (int)$selectedBranchId ?>';
    window.location.href = 'settings.php?tab=targets&branch_id=' + encodeURIComponent(branchId) + '&year=' + encodeURIComponent(year);
}

// Full Keyboard Navigation: Enter advances to next month's target input, last one submits form
document.addEventListener('DOMContentLoaded', function() {
    const inputs = Array.from(document.querySelectorAll('.target-amount-input'));
    inputs.forEach((input, index) => {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (index < inputs.length - 1) {
                    inputs[index + 1].focus();
                    inputs[index + 1].select();
                } else {
                    document.getElementById('salesTargetsForm').requestSubmit();
                }
            }
        });
    });
});
</script>
<?php endif; ?>

<script>
function previewCompanyLogo(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('logoPreview');
            const placeholder = document.getElementById('logoPreviewPlaceholder');
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            if (placeholder) {
                placeholder.style.display = 'none';
            }
        };
        reader.readAsDataURL(file);
    }
}

function toggleSecretVisibility() {
    const input = document.getElementById('koko_secret_input');
    const icon = document.getElementById('secret_icon');
    if (!input || !icon) return;
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa-solid fa-eye';
    }
}

function handleFormSubmit(form) {
    const btn = form.querySelector('button[type="submit"]');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Saving...';
    }
}

function switchBranchPrinterTab(branchId) {
    document.querySelectorAll('.branch-printer-panel').forEach(p => p.style.display = 'none');
    document.querySelectorAll('.btn-branch-printer-tab').forEach(b => {
        b.style.background = '#ffffff';
        b.style.color = '#64748b';
        b.style.borderColor = '#cbd5e1';
    });
    const targetPanel = document.getElementById('branch_printer_panel_' + branchId);
    const targetBtn = document.getElementById('btnBranchPrinterTab_' + branchId);
    if (targetPanel) targetPanel.style.display = 'block';
    if (targetBtn) {
        targetBtn.style.background = '#0f172a';
        targetBtn.style.color = '#ffffff';
        targetBtn.style.borderColor = '#0f172a';
    }
}
</script>
