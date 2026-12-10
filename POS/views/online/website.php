<?php
/**
 * Curtiss POS - Storefront CMS, SEO, Verified Reviews & WhatsApp Admin View
 * Stage 10: Public E-Commerce Storefront, CMS/SEO, Verified Reviews & WhatsApp Foundation
 */

$csrfToken = $_SESSION['csrf_token'] ?? '';
?>
<div style="max-width: 1380px; margin: 0 auto; display: flex; flex-direction: column; gap: 22px;">

    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px 26px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 8px; background: #0f172a; color: #ffffff;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                </span>
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">Storefront CMS, SEO, Reviews & WhatsApp</h1>
                <span style="display: inline-flex; align-items: center; gap: 5px; background: #dcfce7; color: #15803d; font-size: 11px; font-weight: 800; padding: 3px 10px; border-radius: 999px; text-transform: uppercase;">
                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span>
                    Stage 10 Active
                </span>
            </div>
            <p style="font-size: 13px; color: #64748b; margin: 0; max-width: 780px;">
                Configure public storefront homepage sections, promotional banners, SEO defaults & XML sitemap, moderate verified-purchaser reviews, and manage WhatsApp notification templates.
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <a href="../Website/index.php" target="_blank" class="online-action-btn btn-outline" style="text-decoration: none;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                <span>Open Storefront</span>
            </a>
            <a href="../Website/sitemap.php" target="_blank" class="online-action-btn btn-outline" style="text-decoration: none;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
                <span>XML Sitemap</span>
            </a>
        </div>
    </div>

    <!-- Summary Strip -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Published Active Products</div>
            <div style="font-size: 24px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= (int)$activeProductsCount ?></div>
        </div>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Homepage Sections</div>
            <div style="font-size: 24px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= count($sections) ?></div>
        </div>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Pending Verified Reviews</div>
            <div style="font-size: 24px; font-weight: 800; color: <?= $pendingReviewsCount > 0 ? '#ea580c' : '#0f172a' ?>; margin-top: 4px;"><?= (int)$pendingReviewsCount ?></div>
        </div>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">WhatsApp API Status</div>
            <div style="font-size: 16px; font-weight: 800; color: <?= $waConfig['whatsapp_enabled'] ? '#16a34a' : '#64748b' ?>; margin-top: 8px;">
                <?= $waConfig['whatsapp_enabled'] ? 'Enabled (' . htmlspecialchars($waConfig['whatsapp_provider']) . ')' : 'Not Configured (Safe Log Mode)' ?>
            </div>
        </div>
    </div>

    <!-- Sub-Navigation Tabs -->
    <div style="display: flex; gap: 8px; flex-wrap: wrap; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
        <button type="button" onclick="switchWebsiteTab('sections', this)" class="online-action-btn btn-dark cms-tab-btn">Homepage Sections</button>
        <button type="button" onclick="switchWebsiteTab('banners', this)" class="online-action-btn btn-outline cms-tab-btn">Promotional Banners</button>
        <button type="button" onclick="switchWebsiteTab('seo', this)" class="online-action-btn btn-outline cms-tab-btn">SEO & Sitemap</button>
        <button type="button" onclick="switchWebsiteTab('reviews', this)" class="online-action-btn btn-outline cms-tab-btn">Verified Reviews (<?= (int)$pendingReviewsCount ?> Pending)</button>
        <button type="button" onclick="switchWebsiteTab('whatsapp', this)" class="online-action-btn btn-outline cms-tab-btn">WhatsApp Templates & Logs</button>
    </div>

    <!-- TAB 1: Homepage Sections -->
    <div id="tab-sections" class="cms-tab-panel" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
        <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 14px; text-transform: uppercase;">Homepage Sections Configuration</h2>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                <thead>
                    <tr style="border-bottom: 1px solid #e2e8f0; text-align: left; color: #64748b; font-size: 10.5px; text-transform: uppercase;">
                        <th style="padding: 10px 12px;">Order</th>
                        <th style="padding: 10px 12px;">Key</th>
                        <th style="padding: 10px 12px;">Title</th>
                        <th style="padding: 10px 12px;">Subtitle</th>
                        <th style="padding: 10px 12px;">Max Items</th>
                        <th style="padding: 10px 12px;">Visible</th>
                        <th style="padding: 10px 12px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sections as $sec): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9; height: 48px;">
                            <td style="padding: 6px 12px;">
                                <input type="number" id="sec-sort-<?= (int)$sec['id'] ?>" value="<?= (int)$sec['sort_order'] ?>" style="width: 60px; height: 32px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 8px;">
                            </td>
                            <td style="padding: 6px 12px;"><code><?= htmlspecialchars($sec['section_key']) ?></code></td>
                            <td style="padding: 6px 12px;">
                                <input type="text" id="sec-title-<?= (int)$sec['id'] ?>" value="<?= htmlspecialchars($sec['title']) ?>" style="width: 190px; height: 32px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 8px;">
                            </td>
                            <td style="padding: 6px 12px;">
                                <input type="text" id="sec-sub-<?= (int)$sec['id'] ?>" value="<?= htmlspecialchars((string)$sec['subtitle']) ?>" style="width: 240px; height: 32px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 8px;">
                            </td>
                            <td style="padding: 6px 12px;">
                                <input type="number" min="1" max="24" id="sec-max-<?= (int)$sec['id'] ?>" value="<?= (int)$sec['max_items'] ?>" style="width: 60px; height: 32px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 8px;">
                            </td>
                            <td style="padding: 6px 12px;">
                                <input type="checkbox" id="sec-vis-<?= (int)$sec['id'] ?>" <?= (int)$sec['is_visible'] === 1 ? 'checked' : '' ?>>
                            </td>
                            <td style="padding: 6px 12px; text-align: right;">
                                <button type="button" onclick="saveSection(<?= (int)$sec['id'] ?>)" class="online-action-btn btn-dark" style="height: 30px; padding: 0 12px; font-size: 11.5px; border: none;">Save</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: Promotional Banners -->
    <div id="tab-banners" class="cms-tab-panel" style="display: none; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase;">Promotional Banners</h2>
        </div>

        <!-- Add Banner Form -->
        <form onsubmit="createBanner(event)" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 18px;">
            <input type="text" id="newBanTitle" required placeholder="Banner Headline" style="height: 34px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12.5px;">
            <input type="text" id="newBanSub" placeholder="Subtitle" style="height: 34px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12.5px;">
            <input type="text" id="newBanBadge" placeholder="Badge (e.g. NEW)" style="height: 34px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12.5px;">
            <input type="text" id="newBanCta" placeholder="Button Label (Shop Now)" style="height: 34px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12.5px;">
            <input type="text" id="newBanUrl" placeholder="Target URL (shop.php)" style="height: 34px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12.5px;">
            <select id="newBanPos" style="height: 34px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 12.5px;">
                <option value="hero">Hero Banner</option>
                <option value="promo_strip">Promo Strip</option>
                <option value="mid_banner">Mid-Page Banner</option>
            </select>
            <button type="submit" class="online-action-btn btn-dark" style="height: 34px; border: none;">+ Add Banner</button>
        </form>

        <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
            <thead>
                <tr style="border-bottom: 1px solid #e2e8f0; text-align: left; color: #64748b; font-size: 10.5px; text-transform: uppercase;">
                    <th style="padding: 10px 12px;">Position</th>
                    <th style="padding: 10px 12px;">Title</th>
                    <th style="padding: 10px 12px;">CTA</th>
                    <th style="padding: 10px 12px;">Status</th>
                    <th style="padding: 10px 12px; text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($banners as $b): ?>
                    <tr style="border-bottom: 1px solid #f1f5f9; height: 48px;">
                        <td style="padding: 6px 12px;"><code><?= htmlspecialchars($b['position']) ?></code></td>
                        <td style="padding: 6px 12px; font-weight: 700;"><?= htmlspecialchars($b['title']) ?></td>
                        <td style="padding: 6px 12px;"><?= htmlspecialchars((string)$b['cta_label']) ?> &rarr; <?= htmlspecialchars((string)$b['cta_url']) ?></td>
                        <td style="padding: 6px 12px;">
                            <span style="padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: <?= $b['is_active'] ? '#dcfce7' : '#fee2e2' ?>; color: <?= $b['is_active'] ? '#15803d' : '#b91c1c' ?>;">
                                <?= $b['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td style="padding: 6px 12px; text-align: right;">
                            <button type="button" onclick="deleteBanner(<?= (int)$b['id'] ?>)" style="height: 28px; padding: 0 10px; border-radius: 999px; border: 1px solid #fca5a5; background: #fef2f2; color: #dc2626; font-size: 11px; font-weight: 700; cursor: pointer;">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- TAB 3: SEO & Sitemap -->
    <div id="tab-seo" class="cms-tab-panel" style="display: none; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
        <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 14px; text-transform: uppercase;">SEO Defaults & Robots Directives</h2>
        <form onsubmit="saveSeoSettings(event)" style="display: flex; flex-direction: column; gap: 14px; max-width: 720px;">
            <div>
                <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 5px;">Default Storefront SEO Title</label>
                <input type="text" id="seoDefaultTitle" value="<?= htmlspecialchars($seoDefaults['seo_default_title'], ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px;">
            </div>
            <div>
                <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 5px;">Default Meta Description</label>
                <textarea id="seoDefaultDesc" rows="3" required style="width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 12px; font-size: 13px;"><?= htmlspecialchars($seoDefaults['seo_default_description'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div>
                <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 5px;">Robots Meta Directive</label>
                <select id="seoRobots" style="width: 260px; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-size: 13px;">
                    <option value="index, follow" <?= $seoDefaults['seo_robots_directive'] === 'index, follow' ? 'selected' : '' ?>>index, follow</option>
                    <option value="noindex, nofollow" <?= $seoDefaults['seo_robots_directive'] === 'noindex, nofollow' ? 'selected' : '' ?>>noindex, nofollow</option>
                </select>
            </div>
            <div>
                <button type="submit" class="online-action-btn btn-dark" style="border: none;">Save SEO Settings</button>
            </div>
        </form>
    </div>

    <!-- TAB 4: Verified Reviews Moderation -->
    <div id="tab-reviews" class="cms-tab-panel" style="display: none; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
        <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 14px; text-transform: uppercase;">Verified-Purchaser Product Reviews</h2>
        <?php if (empty($reviewsData['reviews'])): ?>
            <div style="padding: 28px; text-align: center; color: #64748b; border: 1px dashed #cbd5e1; border-radius: 12px; font-size: 13px;">
                No customer product reviews submitted yet.
            </div>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                <thead>
                    <tr style="border-bottom: 1px solid #e2e8f0; text-align: left; color: #64748b; font-size: 10.5px; text-transform: uppercase;">
                        <th style="padding: 10px 12px;">Product</th>
                        <th style="padding: 10px 12px;">Customer / Order</th>
                        <th style="padding: 10px 12px;">Rating & Review</th>
                        <th style="padding: 10px 12px;">Status</th>
                        <th style="padding: 10px 12px; text-align: right;">Moderate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviewsData['reviews'] as $rev): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 10px 12px; font-weight: 700;"><?= htmlspecialchars((string)$rev['product_name']) ?></td>
                            <td style="padding: 10px 12px;"><?= htmlspecialchars((string)$rev['customer_name']) ?><br><code style="font-size: 11px;"><?= htmlspecialchars((string)$rev['order_number']) ?></code></td>
                            <td style="padding: 10px 12px;">
                                <strong><?= (int)$rev['rating'] ?>/5</strong> — <?= htmlspecialchars((string)$rev['title']) ?><br>
                                <span style="color: #64748b;"><?= htmlspecialchars((string)$rev['review_text']) ?></span>
                            </td>
                            <td style="padding: 10px 12px;">
                                <span style="padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #f1f5f9; color: #0f172a;"><?= htmlspecialchars($rev['moderation_status']) ?></span>
                            </td>
                            <td style="padding: 10px 12px; text-align: right;">
                                <button type="button" onclick="moderateReview(<?= (int)$rev['id'] ?>, 'approved')" style="height: 28px; padding: 0 10px; border-radius: 999px; border: 1px solid #86efac; background: #dcfce7; color: #15803d; font-size: 11px; font-weight: 700; cursor: pointer;">Approve</button>
                                <button type="button" onclick="moderateReview(<?= (int)$rev['id'] ?>, 'rejected')" style="height: 28px; padding: 0 10px; border-radius: 999px; border: 1px solid #fca5a5; background: #fef2f2; color: #dc2626; font-size: 11px; font-weight: 700; cursor: pointer;">Reject</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- TAB 5: WhatsApp Templates & Logs -->
    <div id="tab-whatsapp" class="cms-tab-panel" style="display: none; display: flex; flex-direction: column; gap: 20px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
            <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 14px; text-transform: uppercase;">WhatsApp Provider Configuration (Zero Hardcoded Secrets)</h2>
            <form onsubmit="saveWhatsAppConfig(event)" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">Enable WhatsApp API</label>
                    <select id="waEnabled" style="width: 100%; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px;">
                        <option value="0" <?= !$waConfig['whatsapp_enabled'] ? 'selected' : '' ?>>Disabled (Log Only)</option>
                        <option value="1" <?= $waConfig['whatsapp_enabled'] ? 'selected' : '' ?>>Enabled</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">Provider Adapter</label>
                    <input type="text" id="waProvider" value="<?= htmlspecialchars($waConfig['whatsapp_provider'], ENT_QUOTES, 'UTF-8') ?>" style="width: 100%; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px;">
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">API Endpoint URL</label>
                    <input type="text" id="waApiUrl" value="<?= htmlspecialchars($waConfig['whatsapp_api_url'], ENT_QUOTES, 'UTF-8') ?>" placeholder="https://graph.facebook.com/..." style="width: 100%; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px;">
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">Access Token (Leave blank to keep)</label>
                    <input type="password" id="waToken" placeholder="<?= $waConfig['has_access_token'] ? 'Configured (hidden)' : 'Not configured' ?>" style="width: 100%; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px;">
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">Admin Alert Phones (comma-sep)</label>
                    <input type="text" id="waAdminPhones" value="<?= htmlspecialchars($waConfig['whatsapp_admin_phones'], ENT_QUOTES, 'UTF-8') ?>" placeholder="94770000000" style="width: 100%; height: 36px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px;">
                </div>
                <div style="display: flex; align-items: end;">
                    <button type="submit" class="online-action-btn btn-dark" style="height: 36px; border: none;">Save WhatsApp Config</button>
                </div>
            </form>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
            <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 14px; text-transform: uppercase;">Notification Templates</h2>
            <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                <thead>
                    <tr style="border-bottom: 1px solid #e2e8f0; text-align: left; color: #64748b; font-size: 10.5px; text-transform: uppercase;">
                        <th style="padding: 8px 12px;">Event Key</th>
                        <th style="padding: 8px 12px;">Recipient</th>
                        <th style="padding: 8px 12px;">Message Body</th>
                        <th style="padding: 8px 12px;">Active</th>
                        <th style="padding: 8px 12px; text-align: right;">Save</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($waTemplates as $tpl): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 8px 12px;"><code><?= htmlspecialchars($tpl['event_key']) ?></code><br><small style="color:#64748b;"><?= htmlspecialchars($tpl['template_name']) ?></small></td>
                            <td style="padding: 8px 12px; text-transform: uppercase; font-weight: 700; font-size: 11px;"><?= htmlspecialchars($tpl['recipient_type']) ?></td>
                            <td style="padding: 8px 12px;">
                                <textarea id="tpl-body-<?= (int)$tpl['id'] ?>" rows="2" style="width: 100%; min-width: 320px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 8px; font-size: 12px;"><?= htmlspecialchars($tpl['message_body']) ?></textarea>
                            </td>
                            <td style="padding: 8px 12px;">
                                <input type="checkbox" id="tpl-act-<?= (int)$tpl['id'] ?>" <?= (int)$tpl['is_active'] === 1 ? 'checked' : '' ?>>
                            </td>
                            <td style="padding: 8px 12px; text-align: right;">
                                <button type="button" onclick="saveWaTemplate(<?= (int)$tpl['id'] ?>)" class="online-action-btn btn-dark" style="height: 30px; padding: 0 12px; font-size: 11.5px; border: none;">Save</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
            <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 14px; text-transform: uppercase;">Recent Outbound Notification Logs</h2>
            <?php if (empty($waLogsData['logs'])): ?>
                <div style="padding: 20px; text-align: center; color: #64748b; border: 1px dashed #cbd5e1; border-radius: 12px; font-size: 13px;">No notifications logged yet.</div>
            <?php else: ?>
                <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                    <thead>
                        <tr style="border-bottom: 1px solid #e2e8f0; text-align: left; color: #64748b; font-size: 10.5px; text-transform: uppercase;">
                            <th style="padding: 8px 10px;">Event</th>
                            <th style="padding: 8px 10px;">Phone</th>
                            <th style="padding: 8px 10px;">Rendered Message</th>
                            <th style="padding: 8px 10px;">Status</th>
                            <th style="padding: 8px 10px;">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($waLogsData['logs'] as $lg): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 8px 10px;"><code><?= htmlspecialchars($lg['event_key']) ?></code></td>
                                <td style="padding: 8px 10px;"><?= htmlspecialchars($lg['recipient_phone']) ?></td>
                                <td style="padding: 8px 10px;"><?= htmlspecialchars($lg['message_rendered']) ?></td>
                                <td style="padding: 8px 10px;"><span style="padding: 2px 8px; border-radius: 999px; background: #f1f5f9; font-weight: 700;"><?= htmlspecialchars($lg['status']) ?></span></td>
                                <td style="padding: 8px 10px; color: #64748b;"><?= htmlspecialchars($lg['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

</div>

<script>
const cmsCsrf = <?= json_encode($csrfToken) ?>;

function switchWebsiteTab(tabId, btn) {
    document.querySelectorAll('.cms-tab-panel').forEach(p => p.style.display = 'none');
    document.querySelectorAll('.cms-tab-btn').forEach(b => {
        b.classList.remove('btn-dark');
        b.classList.add('btn-outline');
    });
    const target = document.getElementById('tab-' + tabId);
    if (target) target.style.display = tabId === 'whatsapp' ? 'flex' : 'block';
    btn.classList.remove('btn-outline');
    btn.classList.add('btn-dark');
}

document.addEventListener('DOMContentLoaded', () => {
    const waTab = document.getElementById('tab-whatsapp');
    if (waTab) waTab.style.display = 'none';
});

async function postWebsiteApi(payload) {
    payload.csrf_token = cmsCsrf;
    const res = await fetch('api/online_website_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    return await res.json();
}

async function saveSection(id) {
    const data = await postWebsiteApi({
        action: 'save_section',
        id: id,
        sort_order: document.getElementById('sec-sort-' + id).value,
        title: document.getElementById('sec-title-' + id).value,
        subtitle: document.getElementById('sec-sub-' + id).value,
        max_items: document.getElementById('sec-max-' + id).value,
        is_visible: document.getElementById('sec-vis-' + id).checked ? 1 : 0
    });
    alert(data.message || (data.success ? 'Saved' : 'Error'));
}

async function createBanner(e) {
    e.preventDefault();
    const data = await postWebsiteApi({
        action: 'save_banner',
        title: document.getElementById('newBanTitle').value,
        subtitle: document.getElementById('newBanSub').value,
        badge_text: document.getElementById('newBanBadge').value,
        cta_label: document.getElementById('newBanCta').value,
        cta_url: document.getElementById('newBanUrl').value,
        position: document.getElementById('newBanPos').value,
        is_active: 1
    });
    alert(data.message || 'Done');
    if (data.success) window.location.reload();
}

async function deleteBanner(id) {
    if (!confirm('Delete this banner?')) return;
    const data = await postWebsiteApi({ action: 'delete_banner', id: id });
    if (data.success) window.location.reload();
}

async function saveSeoSettings(e) {
    e.preventDefault();
    const data = await postWebsiteApi({
        action: 'save_seo_settings',
        seo_default_title: document.getElementById('seoDefaultTitle').value,
        seo_default_description: document.getElementById('seoDefaultDesc').value,
        seo_robots_directive: document.getElementById('seoRobots').value
    });
    alert(data.message || 'Saved');
}

async function moderateReview(id, status) {
    let reason = '';
    if (status === 'rejected') {
        reason = prompt('Enter rejection reason (required):') || '';
        if (!reason.trim()) return;
    }
    const data = await postWebsiteApi({
        action: 'moderate_review',
        review_id: id,
        status: status,
        reason: reason
    });
    alert(data.message || 'Done');
    if (data.success) window.location.reload();
}

async function saveWhatsAppConfig(e) {
    e.preventDefault();
    const data = await postWebsiteApi({
        action: 'save_whatsapp_config',
        whatsapp_enabled: document.getElementById('waEnabled').value,
        whatsapp_provider: document.getElementById('waProvider').value,
        whatsapp_api_url: document.getElementById('waApiUrl').value,
        whatsapp_access_token: document.getElementById('waToken').value,
        whatsapp_admin_phones: document.getElementById('waAdminPhones').value
    });
    alert(data.message || 'Saved');
}

async function saveWaTemplate(id) {
    const data = await postWebsiteApi({
        action: 'save_whatsapp_template',
        id: id,
        message_body: document.getElementById('tpl-body-' + id).value,
        is_active: document.getElementById('tpl-act-' + id).checked ? 1 : 0
    });
    alert(data.message || 'Saved');
}
</script>
