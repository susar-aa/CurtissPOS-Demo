<?php
/**
 * Curtiss POS Mobile - Shared Navigation & Footer Component
 */

$userRole = strtolower(Auth::user()['role_code'] ?? 'cashier');
$activePage = $activePage ?? 'pos';
?>

    <!-- Role-Based Floating Liquid Dock Navigation Bar -->
    <nav class="mobile-bottom-nav" aria-label="Main Navigation">
        <?php if ($userRole === 'cashier'): ?>
            <!-- Cashier: POS Terminal, Stock Adjustment, Profile -->
            <a href="index.php?page=pos" class="nav-tab-item <?= $activePage === 'pos' ? 'active' : '' ?>" title="POS" aria-label="POS">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="4" y="3" width="16" height="10" rx="2.5"></rect>
                    <path d="M3 16h18v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3Z"></path>
                    <path d="M8 8h8"></path>
                </svg>
            </a>
            <a href="index.php?page=stock_adjust" class="nav-tab-item <?= $activePage === 'stock_adjust' ? 'active' : '' ?>" title="Adjust Stock" aria-label="Adjust Stock">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    <path d="m3.3 7 8.7 5 8.7-5"></path>
                    <path d="M12 22V12"></path>
                </svg>
            </a>
            <button type="button" id="navProfileBtn" class="nav-tab-item" onclick="openUserProfileSheet()" title="Profile" aria-label="Profile">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="8.5" r="3.5"></circle>
                    <path d="M5 19.5a7 7 0 0 1 14 0"></path>
                </svg>
            </button>

        <?php elseif ($userRole === 'manager'): ?>
            <!-- Manager: Dashboard, POS, Stock Adjustment, Day End, Profile -->
            <a href="index.php?page=dashboard" class="nav-tab-item <?= $activePage === 'dashboard' ? 'active' : '' ?>" title="Dashboard" aria-label="Dashboard">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3.5" y="3.5" width="7" height="7" rx="2"></rect>
                    <rect x="13.5" y="3.5" width="7" height="7" rx="2"></rect>
                    <rect x="3.5" y="13.5" width="7" height="7" rx="2"></rect>
                    <rect x="13.5" y="13.5" width="7" height="7" rx="2"></rect>
                </svg>
            </a>
            <a href="index.php?page=pos" class="nav-tab-item <?= $activePage === 'pos' ? 'active' : '' ?>" title="POS" aria-label="POS">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="4" y="3" width="16" height="10" rx="2.5"></rect>
                    <path d="M3 16h18v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3Z"></path>
                    <path d="M8 8h8"></path>
                </svg>
            </a>
            <a href="index.php?page=stock_adjust" class="nav-tab-item <?= $activePage === 'stock_adjust' ? 'active' : '' ?>" title="Adjust Stock" aria-label="Adjust Stock">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    <path d="m3.3 7 8.7 5 8.7-5"></path>
                    <path d="M12 22V12"></path>
                </svg>
            </a>
            <a href="index.php?page=day_end" class="nav-tab-item <?= $activePage === 'day_end' ? 'active' : '' ?>" title="Day End" aria-label="Day End">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3.5" y="3.5" width="17" height="17" rx="5"></rect>
                    <path d="M8.5 16v-3"></path>
                    <path d="M12 16v-6"></path>
                    <path d="M15.5 16v-8"></path>
                </svg>
            </a>
            <button type="button" id="navProfileBtn" class="nav-tab-item" onclick="openUserProfileSheet()" title="Profile" aria-label="Profile">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="8.5" r="3.5"></circle>
                    <path d="M5 19.5a7 7 0 0 1 14 0"></path>
                </svg>
            </button>

        <?php else: ?>
            <!-- Admin / Super Admin: Dashboard, Audit Logs, Payments, GRNs, Day End -->
            <a href="index.php?page=dashboard" class="nav-tab-item <?= $activePage === 'dashboard' ? 'active' : '' ?>" title="Dashboard" aria-label="Dashboard">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3.5" y="3.5" width="7" height="7" rx="2"></rect>
                    <rect x="13.5" y="3.5" width="7" height="7" rx="2"></rect>
                    <rect x="3.5" y="13.5" width="7" height="7" rx="2"></rect>
                    <rect x="13.5" y="13.5" width="7" height="7" rx="2"></rect>
                </svg>
            </a>
            <a href="index.php?page=audit_logs" class="nav-tab-item <?= $activePage === 'audit_logs' ? 'active' : '' ?>" title="Audits" aria-label="Audits">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 21s7.5-3.6 7.5-9.5V5.5L12 3 4.5 5.5v6c0 5.9 7.5 9.5 7.5 9.5Z"></path>
                    <circle cx="12" cy="10.5" r="2"></circle>
                    <path d="M12 12.5v3"></path>
                </svg>
            </a>
            <a href="index.php?page=payments" class="nav-tab-item <?= $activePage === 'payments' ? 'active' : '' ?>" title="Payments" aria-label="Payments">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5.5" width="18" height="13" rx="3"></rect>
                    <path d="M3 10h18"></path>
                    <path d="M7.5 14.5h3"></path>
                </svg>
            </a>
            <a href="index.php?page=grns" class="nav-tab-item <?= $activePage === 'grns' ? 'active' : '' ?>" title="GRNs" aria-label="GRNs">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    <path d="m3.3 7 8.7 5 8.7-5"></path>
                    <path d="M12 22V12"></path>
                </svg>
            </a>
            <a href="index.php?page=day_end" class="nav-tab-item <?= $activePage === 'day_end' ? 'active' : '' ?>" title="Day End" aria-label="Day End">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3.5" y="3.5" width="17" height="17" rx="5"></rect>
                    <path d="M8.5 16v-3"></path>
                    <path d="M12 16v-6"></path>
                    <path d="M15.5 16v-8"></path>
                </svg>
            </a>
            <button type="button" id="navProfileBtn" class="nav-tab-item" onclick="openUserProfileSheet()" title="Profile" aria-label="Profile">
                <svg class="nav-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="8.5" r="3.5"></circle>
                    <path d="M5 19.5a7 7 0 0 1 14 0"></path>
                </svg>
            </button>
        <?php endif; ?>
    </nav>

</div><!-- /.mobile-app-wrapper -->

<!-- User Profile Bottom Sheet -->
<div class="modal-backdrop" id="userProfileModal" onclick="if (event.target === this) closeUserProfileSheet();">
    <div class="modal-sheet profile-modal-sheet">
        <div class="sheet-handle"></div>
        <div class="sheet-body" style="max-height: 78dvh; overflow-y: auto;">
            <!-- Centered Identity Hero (Reference Card Style) -->
            <div class="profile-hero-centered">
                <div class="profile-eyebrow">Active Profile</div>
                <div class="profile-hero-name"><?= $userName ?></div>
                <div class="profile-handle-pill">
                    <span class="profile-handle-avatar"><?= strtoupper(substr($userFullNameRaw ?? $userName, 0, 1)) ?></span>
                    <span class="profile-handle-text">
                        <?= !empty($userUsername) ? '@' . $userUsername : ($userRoleName ?? ucfirst($userRole)) ?>
                    </span>
                </div>
            </div>

            <!-- Inner Floating Summary Card -->
            <div class="profile-summary-card">
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Staff ID</span>
                    <span class="profile-summary-val">#<?= (int)($userId ?? 0) ?></span>
                </div>
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Role</span>
                    <span class="profile-summary-val"><?= $userRoleName ?? ucfirst($userRole) ?></span>
                </div>
                <?php if (!empty($userEmail)): ?>
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Email</span>
                    <span class="profile-summary-val"><?= $userEmail ?></span>
                </div>
                <?php endif; ?>
                <div class="profile-summary-row profile-summary-row--total">
                    <span class="profile-summary-label">Active Branch</span>
                    <span class="profile-summary-val">
                        <?= $branchName ?><?= !empty($branchCode) ? ' (' . $branchCode . ')' : '' ?>
                    </span>
                </div>
            </div>

            <!-- Inline Branch Selector Card -->
            <div class="profile-section-label">Switch Branch</div>
            <div id="profileBranchList" class="profile-branch-list">
                <div class="profile-branch-loading">
                    <i class="fa-solid fa-circle-notch fa-spin"></i> Loading branches...
                </div>
            </div>

            <!-- Actions -->
            <div class="profile-actions-stack">
                <button type="button" class="btn-secondary pwa-install-trigger" style="width: 100%; border-radius: 999px; height: 46px; display: none;" onclick="CurtissPWA.triggerInstall()">
                    <i class="fa-solid fa-download"></i> Install Mobile App
                </button>

                <button type="button" class="profile-logout-pill" onclick="closeUserProfileSheet(); CurtissMobile.logout();">
                    Sign Out
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let _profileBranchesLoaded = false;

    function openUserProfileSheet() {
        const modal = document.getElementById('userProfileModal');
        if (!modal) return;
        modal.classList.add('active');
        const profileBtn = document.getElementById('navProfileBtn');
        if (profileBtn) profileBtn.classList.add('profile-open');
        loadProfileBranches();
    }

    function closeUserProfileSheet() {
        const modal = document.getElementById('userProfileModal');
        if (modal) modal.classList.remove('active');
        const profileBtn = document.getElementById('navProfileBtn');
        if (profileBtn) profileBtn.classList.remove('profile-open');
    }

    async function loadProfileBranches() {
        const listEl = document.getElementById('profileBranchList');
        if (!listEl || _profileBranchesLoaded) return;
        try {
            const res = await CurtissMobile.request('get_user_branches', {}, 'GET');
            if (!res || !res.success || !Array.isArray(res.branches) || res.branches.length === 0) {
                listEl.innerHTML = '<div class="profile-branch-empty">No other branches available</div>';
                return;
            }
            _profileBranchesLoaded = true;
            listEl.innerHTML = res.branches.map(b => {
                const isActive = Number(b.id) === Number(CurtissMobile.currentBranchId);
                return `
                    <button type="button" class="branch-select-row ${isActive ? 'active' : ''}" onclick="CurtissMobile.selectBranch(${Number(b.id)})">
                        <div class="branch-select-info">
                            <div class="branch-select-name">${CurtissMobile.escapeHtml(b.name)}</div>
                            <div class="branch-select-code">${CurtissMobile.escapeHtml(b.code || '')}${b.phone ? ' • ' + CurtissMobile.escapeHtml(b.phone) : ''}</div>
                        </div>
                        ${isActive
                            ? '<i class="fa-solid fa-circle-check" style="color: #0284c7; font-size: 1.05rem;"></i>'
                            : '<i class="fa-regular fa-circle" style="color: #94a3b8;"></i>'}
                    </button>
                `;
            }).join('');
        } catch (e) {
            listEl.innerHTML = '<div class="profile-branch-empty">Unable to load branches</div>';
        }
    }
</script>
</body>
</html>

