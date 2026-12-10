<?php
/**
 * Curtiss POS Mobile - Admin System Audit Logs View
 * iOS Liquid Glass UI + Full Compliance & Real-Time Security Audit Trail
 */
$pageTitle = 'Audit Logs';
$activePage = 'audit_logs';
require_once __DIR__ . '/header.php';

$isSuperAdmin = Auth::hasRole('super_admin');
?>

<style>
/* ── Liquid Glass Ambient Canvas for Audit Page ── */
body {
    background:
        radial-gradient(120% 80% at 10% 6%, #dbeafe 0%, rgba(219, 234, 254, 0) 56%),
        radial-gradient(95% 75% at 92% 14%, #e0e7ff 0%, rgba(224, 231, 255, 0) 54%),
        radial-gradient(100% 80% at 84% 88%, #fce7f3 0%, rgba(252, 231, 243, 0) 52%),
        linear-gradient(160deg, #f5f8ff 0%, #ebf1fc 55%, #f4f7fc 100%);
    background-attachment: fixed;
}

.audit-glass-stage {
    position: relative;
    padding-bottom: calc(var(--bottom-nav-height) + var(--safe-bottom) + 22px);
}

/* ── Top Header Row ── */
.audit-page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.audit-page-title-wrap {
    display: flex;
    align-items: center;
    gap: 9px;
}

.audit-title-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #0f172a;
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
    flex-shrink: 0;
}

.audit-page-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #050507;
    margin: 0;
    letter-spacing: -0.025em;
}

/* Live Pulse Pill (Frosted Liquid Glass) */
.live-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding: 5px 11px;
    border-radius: 999px;
    background: rgba(220, 252, 231, 0.72);
    backdrop-filter: blur(14px) saturate(160%);
    -webkit-backdrop-filter: blur(14px) saturate(160%);
    color: #15803d;
    border: 1px solid rgba(134, 239, 172, 0.78);
    box-shadow: 0 4px 12px -4px rgba(22, 163, 74, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.8);
    flex-shrink: 0;
}

.live-dot-pulse {
    width: 6.5px;
    height: 6.5px;
    border-radius: 50%;
    background: #16a34a;
    box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7);
    animation: livePulse 2s infinite cubic-bezier(0.66, 0, 0, 1);
}

@keyframes livePulse {
    0%   { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7); }
    70%  { transform: scale(1); box-shadow: 0 0 0 6px rgba(22, 163, 74, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
}

/* ── Liquid Glass Search Bar ── */
.audit-search-wrap {
    position: relative;
    display: flex;
    align-items: center;
    margin-bottom: 10px;
}

.audit-search-wrap .search-icon {
    position: absolute;
    left: 15px;
    color: #64748b;
    font-size: 13.5px;
    pointer-events: none;
    z-index: 2;
}

.audit-search-input {
    width: 100%;
    height: 44px;
    padding: 0 38px 0 40px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: blur(20px) saturate(180%);
    -webkit-backdrop-filter: blur(20px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.92);
    box-shadow:
        0 8px 22px -10px rgba(15, 23, 42, 0.12),
        inset 0 1px 0 rgba(255, 255, 255, 0.96);
    font-size: 13px;
    font-weight: 500;
    color: #0f172a;
    outline: none;
    transition: background-color 0.16s ease, box-shadow 0.16s ease;
}

.audit-search-input::placeholder {
    color: #64748b;
}

.audit-search-input:focus {
    background: rgba(255, 255, 255, 0.9);
    box-shadow:
        0 10px 26px -10px rgba(2, 132, 199, 0.2),
        0 0 0 3px rgba(2, 132, 199, 0.12),
        inset 0 1px 0 rgba(255, 255, 255, 1);
}

.audit-clear-btn {
    position: absolute;
    right: 10px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    border: none;
    background: rgba(15, 23, 42, 0.08);
    color: #475569;
    font-size: 15px;
    line-height: 1;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

/* ── Filter Pills Row ── */
.audit-filter-scroll {
    display: flex;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
    padding: 2px 2px 10px 2px;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
}
.audit-filter-scroll::-webkit-scrollbar { display: none; }

.audit-filter-select {
    height: 34px;
    padding: 0 13px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.92);
    background: rgba(255, 255, 255, 0.68);
    backdrop-filter: blur(16px) saturate(180%);
    -webkit-backdrop-filter: blur(16px) saturate(180%);
    box-shadow:
        0 4px 12px -6px rgba(15, 23, 42, 0.12),
        inset 0 1px 0 rgba(255, 255, 255, 0.95);
    font-size: 11.5px;
    font-weight: 700;
    color: #1e293b;
    outline: none;
    flex-shrink: 0;
    cursor: pointer;
}
.audit-filter-select:focus {
    background: rgba(255, 255, 255, 0.94);
    border-color: rgba(2, 132, 199, 0.45);
}

/* ── Meta Counter Row ── */
.audit-meta-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 2px 4px 10px 4px;
    font-size: 11.5px;
    color: #475569;
    font-weight: 600;
}

.audit-last-time {
    font-size: 10.5px;
    color: #64748b;
}

/* ── POS Theme Color-Coded Action Badges (Liquid Glass) ── */
.audit-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 25px;
    min-height: 25px;
    line-height: 23px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.03em;
    white-space: nowrap;
    box-sizing: border-box;
    user-select: none;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}
.audit-badge .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}

.audit-badge-create  { background: rgba(220, 252, 231, 0.85); color: #15803d; border: 1px solid rgba(134, 239, 172, 0.75); }
.audit-badge-create .dot { background: #16a34a; }

.audit-badge-update  { background: rgba(224, 242, 254, 0.88); color: #0369a1; border: 1px solid rgba(125, 211, 252, 0.75); }
.audit-badge-update .dot { background: #0284c7; }

.audit-badge-delete  { background: rgba(254, 226, 226, 0.88); color: #b91c1c; border: 1px solid rgba(252, 165, 165, 0.8); }
.audit-badge-delete .dot { background: #dc2626; }

.audit-badge-toggle  { background: rgba(254, 243, 199, 0.88); color: #b45309; border: 1px solid rgba(252, 211, 77, 0.8); }
.audit-badge-toggle .dot { background: #d97706; }

.audit-badge-auth    { background: rgba(243, 232, 255, 0.88); color: #6b21a8; border: 1px solid rgba(216, 180, 254, 0.8); }
.audit-badge-auth .dot { background: #9333ea; }

.audit-badge-generic { background: rgba(241, 245, 249, 0.88); color: #475569; border: 1px solid rgba(203, 213, 225, 0.85); }
.audit-badge-generic .dot { background: #64748b; }

/* Module Pill */
.module-pill {
    display: inline-flex;
    align-items: center;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 3px 9px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.06);
    color: #1e293b;
}

/* ── Liquid Glass Audit Cards ── */
.audit-card {
    background: rgba(255, 255, 255, 0.68);
    backdrop-filter: blur(20px) saturate(185%);
    -webkit-backdrop-filter: blur(20px) saturate(185%);
    border: 1px solid rgba(255, 255, 255, 0.92);
    border-radius: 22px;
    padding: 13px 15px;
    margin-bottom: 10px;
    box-shadow:
        0 10px 28px -14px rgba(15, 23, 42, 0.16),
        0 2px 8px -4px rgba(15, 23, 42, 0.06),
        inset 0 1px 0 rgba(255, 255, 255, 0.96);
    cursor: pointer;
    transition: transform 0.16s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.16s ease, box-shadow 0.16s ease;
}

.audit-card:active {
    background: rgba(255, 255, 255, 0.9);
    transform: scale(0.985);
}

.audit-card.is-new {
    animation: cardFlash 1.4s ease-out;
}

@keyframes cardFlash {
    0%   { background: rgba(220, 252, 231, 0.92); border-color: #86efac; }
    100% { background: rgba(255, 255, 255, 0.68); border-color: rgba(255, 255, 255, 0.92); }
}

.audit-card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.audit-card-meta-right {
    display: flex;
    align-items: center;
    gap: 7px;
}

.audit-card-id {
    font-size: 11px;
    font-weight: 800;
    color: #64748b;
}

.audit-card-time {
    font-size: 11px;
    color: #475569;
    font-weight: 600;
}

.audit-card-mid {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 8px;
}

.audit-card-record {
    font-size: 12px;
    font-weight: 800;
    color: #0f172a;
}

.audit-card-link {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    font-weight: 700;
    color: #0284c7;
}

.audit-card-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    font-size: 11px;
    color: #475569;
    border-top: 1px solid rgba(15, 23, 42, 0.06);
    padding-top: 8px;
}

.audit-card-user {
    display: flex;
    align-items: center;
    gap: 5px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.audit-card-ip {
    font-family: 'SFMono-Regular', Consolas, monospace;
    font-size: 10.5px;
    color: #64748b;
    flex-shrink: 0;
}

/* ── Empty / Loading State Card ── */
.audit-state-card {
    text-align: center;
    padding: 44px 18px;
    border-radius: 26px;
    background: rgba(255, 255, 255, 0.65);
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 10px 28px -12px rgba(15, 23, 42, 0.12);
}

/* ── Frosted Pagination Bar ── */
.audit-pagination-dock {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: 14px;
    padding: 6px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.65);
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.92);
    box-shadow: 0 8px 20px -10px rgba(15, 23, 42, 0.14);
}

.audit-page-btn {
    height: 36px;
    padding: 0 16px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.95);
    background: rgba(255, 255, 255, 0.92);
    color: #0f172a;
    font-size: 12px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    box-shadow: 0 3px 8px -4px rgba(15, 23, 42, 0.14);
    transition: transform 0.14s ease, opacity 0.14s ease;
}

.audit-page-btn:active:not(:disabled) {
    transform: scale(0.95);
}

.audit-page-btn:disabled {
    opacity: 0.42;
    cursor: not-allowed;
    box-shadow: none;
}

.audit-page-indicator {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
}

/* ── Modal Payload Box ── */
.audit-json-box {
    background: #0f172a;
    color: #38bdf8;
    font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
    font-size: 11px;
    line-height: 1.45;
    padding: 13px 14px;
    border-radius: 18px;
    overflow-x: auto;
    max-height: 220px;
    white-space: pre-wrap;
    word-break: break-word;
    margin: 0 0 16px 0;
}
</style>

<div class="mobile-content audit-glass-stage">
    <!-- Top Bar with Live Indicator & Title -->
    <div class="audit-page-head">
        <div class="audit-page-title-wrap">
            <div class="audit-title-dot"></div>
            <h2 class="audit-page-title">System Audit Trail</h2>
        </div>
        <span class="live-pill" id="liveSyncStatusBadge" title="Real-time live synchronization active">
            <span class="live-dot-pulse"></span>
            <span>LIVE SYNC</span>
        </span>
    </div>

    <!-- Liquid Glass Search Bar -->
    <div class="audit-search-wrap">
        <i class="fa-solid fa-magnifying-glass search-icon"></i>
        <input type="text" id="auditSearchInput" class="audit-search-input" placeholder="Search action, user, module, record # or IP..." oninput="handleAuditSearch(this.value)">
        <button type="button" id="auditClearBtn" class="audit-clear-btn" onclick="clearAuditSearch()" aria-label="Clear search">&times;</button>
    </div>

    <!-- Filter Controls (Branch, Module, Action) -->
    <div class="audit-filter-scroll">
        <?php if ($isSuperAdmin): ?>
        <select id="filterAuditBranch" class="audit-filter-select" onchange="handleBranchFilterChange(this.value)">
            <option value="">All Branches</option>
            <option value="1">Main Branch - Kurunegala</option>
            <option value="2">Colombo Branch</option>
        </select>
        <?php endif; ?>

        <select id="filterAuditModule" class="audit-filter-select" onchange="handleModuleFilterChange(this.value)">
            <option value="">All Modules</option>
            <option value="auth">Auth & Session</option>
            <option value="pos">POS Terminal</option>
            <option value="sales">Sales & Returns</option>
            <option value="inventory">Inventory & Stock</option>
            <option value="products">Products</option>
            <option value="payments">Payments</option>
            <option value="petty_cash">Petty Cash</option>
            <option value="accounting">Accounting & COA</option>
            <option value="cash_drawer">Cash Drawer</option>
            <option value="grn">GRN & Procurement</option>
            <option value="expenses">Expenses</option>
        </select>

        <select id="filterAuditAction" class="audit-filter-select" onchange="handleActionFilterChange(this.value)">
            <option value="">All Event Types</option>
            <option value="create">Created / Added</option>
            <option value="update">Updated / Edited</option>
            <option value="delete">Deleted / Voided</option>
            <option value="toggle">Status Toggled</option>
            <option value="auth">Auth / Login / Branch</option>
        </select>
    </div>

    <!-- Audit Records Counter & Live Status -->
    <div class="audit-meta-bar">
        <span id="auditCountSummary">Loading audit records...</span>
        <span id="auditLastUpdatedTime" class="audit-last-time"></span>
    </div>

    <!-- Audit Logs List Container -->
    <div id="auditLogsContainer">
        <div class="audit-state-card">
            <i class="fa-solid fa-spinner fa-spin" style="font-size: 24px; color: #0f172a;"></i>
            <div style="margin-top: 10px; font-size: 12.5px; font-weight: 600; color: #475569;">Connecting live audit trail...</div>
        </div>
    </div>

    <!-- Frosted Pagination Dock -->
    <div class="audit-pagination-dock">
        <button type="button" class="audit-page-btn" id="btnAuditPrev" onclick="changeAuditPage(-1)" disabled>
            <i class="fa-solid fa-chevron-left"></i> Prev
        </button>
        <span class="audit-page-indicator" id="auditPageIndicator">Page 1</span>
        <button type="button" class="audit-page-btn" id="btnAuditNext" onclick="changeAuditPage(1)" disabled>
            Next <i class="fa-solid fa-chevron-right"></i>
        </button>
    </div>
</div>

<!-- Floating Rounded-Card Swipe-Up Modal for Audit Payload Details -->
<div class="modal-backdrop" id="auditDetailModal" onclick="if (event.target === this) closeAuditModal();">
    <div class="modal-sheet">
        <div class="sheet-handle"></div>
        <div class="sheet-body" style="max-height: 78dvh; overflow-y: auto;">
            <div class="profile-hero-centered" style="padding-bottom: 14px;">
                <div class="profile-eyebrow" id="auditModalModule">GENERAL</div>
                <div class="profile-hero-name" id="auditDetailTitle" style="font-size: 22px; margin-bottom: 10px;">Audit Details</div>
                <div id="auditModalActionBadge">-</div>
            </div>

            <div class="profile-summary-card">
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Record ID</span>
                    <span class="profile-summary-val" id="auditModalRecord">-</span>
                </div>
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Branch</span>
                    <span class="profile-summary-val" id="auditModalBranch">-</span>
                </div>
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Operator</span>
                    <span class="profile-summary-val" id="auditModalUser">-</span>
                </div>
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Timestamp</span>
                    <span class="profile-summary-val" id="auditModalTime">-</span>
                </div>
                <div class="profile-summary-row profile-summary-row--total">
                    <span class="profile-summary-label">IP & Client</span>
                    <span class="profile-summary-val" id="auditModalIp" style="font-family: monospace; font-size: 11.5px;">-</span>
                </div>
            </div>

            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; margin-bottom: 6px; padding-left: 4px; display: flex; justify-content: space-between; align-items: center;">
                <span>Payload Changes</span>
                <span id="auditPayloadTypeBadge" style="font-size: 10px; font-weight: 700; color: #475569;"></span>
            </div>
            <pre id="auditModalPayload" class="audit-json-box"></pre>

            <button type="button" class="profile-logout-pill" onclick="closeAuditModal()">
                Close
            </button>
        </div>
    </div>
</div>

<script>
    let currentAuditPage = 1;
    let totalAuditPages = 1;
    let currentAuditSearch = '';
    let currentAuditModule = '';
    let currentAuditAction = '';
    let currentAuditBranch = '<?= $isSuperAdmin ? '' : (int)($_SESSION['branch_id'] ?? 1) ?>';
    let lastRenderedMaxId = 0;

    // Track for global pulse query
    window._selectedAuditBranch = currentAuditBranch;

    document.addEventListener('DOMContentLoaded', () => {
        loadAuditLogs();

        // Reactive Real-Time Synchronization Listener (Pulsed every 2.5s)
        const onSyncUpdate = () => {
            if (currentAuditPage === 1 && !currentAuditSearch) {
                loadAuditLogs(true);
            }
        };
        window.addEventListener('curtiss:sync', onSyncUpdate);
        document.addEventListener('curtiss:sync', onSyncUpdate);
    });

    // ── Search & Filter Handlers ──
    let auditSearchTimer = null;
    function handleAuditSearch(val) {
        currentAuditSearch = (val || '').trim();
        document.getElementById('auditClearBtn').style.display = currentAuditSearch ? 'inline-flex' : 'none';
        clearTimeout(auditSearchTimer);
        auditSearchTimer = setTimeout(() => {
            currentAuditPage = 1;
            loadAuditLogs();
        }, 280);
    }

    function clearAuditSearch() {
        document.getElementById('auditSearchInput').value = '';
        currentAuditSearch = '';
        document.getElementById('auditClearBtn').style.display = 'none';
        currentAuditPage = 1;
        loadAuditLogs();
    }

    function handleBranchFilterChange(val) {
        currentAuditBranch = val;
        window._selectedAuditBranch = val;
        currentAuditPage = 1;
        loadAuditLogs();
    }

    function handleModuleFilterChange(val) {
        currentAuditModule = val;
        currentAuditPage = 1;
        loadAuditLogs();
    }

    function handleActionFilterChange(val) {
        currentAuditAction = val;
        currentAuditPage = 1;
        loadAuditLogs();
    }

    // ── Theme Event Action Color Resolver ──
    function getAuditBadgeClass(action) {
        const act = (action || '').toUpperCase();
        if (act.includes('CREATE') || act.includes('ADD') || act.includes('POST') || act.includes('RESTORE') || act.includes('SUCCESS') || act.includes('INSERT') || act.includes('REIMBURSE')) {
            return 'audit-badge-create';
        } else if (act.includes('UPDATE') || act.includes('MODIF') || act.includes('EDIT') || act.includes('ADJUST')) {
            return 'audit-badge-update';
        } else if (act.includes('DELETE') || act.includes('CANCEL') || act.includes('REVERS') || act.includes('FAIL') || act.includes('VOID') || act.includes('SHORTAGE')) {
            return 'audit-badge-delete';
        } else if (act.includes('TOGGLE') || act.includes('STATUS') || act.includes('ACTIVE') || act.includes('DEACTIVE')) {
            return 'audit-badge-toggle';
        } else if (act.includes('LOGIN') || act.includes('LOGOUT') || act.includes('AUTH') || act.includes('SESSION') || act.includes('BRANCH') || act.includes('PIN')) {
            return 'audit-badge-auth';
        }
        return 'audit-badge-generic';
    }

    // ── Data Fetcher & Renderer ──
    async function loadAuditLogs(isSilent = false) {
        if (!isSilent) {
            CurtissMobile.showLoading('Updating audit trail...');
        }

        const params = {
            page: currentAuditPage,
            limit: 25,
            search: currentAuditSearch,
            module: currentAuditModule,
            action_filter: currentAuditAction,
            branch_id: currentAuditBranch
        };

        const res = await CurtissMobile.request('get_audit_logs', params, 'GET');

        if (!isSilent) {
            CurtissMobile.hideLoading();
        }

        const container = document.getElementById('auditLogsContainer');
        const countSummary = document.getElementById('auditCountSummary');
        const lastUpdated = document.getElementById('auditLastUpdatedTime');

        if (!res.success || !res.logs || res.logs.length === 0) {
            container.innerHTML = `
                <div class="audit-state-card">
                    <i class="fa-solid fa-clipboard-check" style="font-size: 30px; color: #94a3b8; margin-bottom: 10px;"></i>
                    <div style="font-size: 13.5px; font-weight: 700; color: #1e293b;">No audit records found</div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Try selecting a different module, action or clearing search filters.</div>
                </div>
            `;
            countSummary.textContent = '0 records found';
            document.getElementById('btnAuditPrev').disabled = true;
            document.getElementById('btnAuditNext').disabled = true;
            return;
        }

        totalAuditPages = res.totalPages || 1;
        const totalItems = res.totalItems || res.logs.length;
        document.getElementById('auditPageIndicator').textContent = `Page ${currentAuditPage} of ${totalAuditPages}`;
        document.getElementById('btnAuditPrev').disabled = (currentAuditPage <= 1);
        document.getElementById('btnAuditNext').disabled = (currentAuditPage >= totalAuditPages);

        countSummary.innerHTML = `Showing <strong>${res.logs.length}</strong> of <strong>${totalItems.toLocaleString()}</strong> entries`;
        lastUpdated.textContent = 'Live • ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });

        const newestId = parseInt(res.logs[0].id, 10) || 0;
        const isFreshArrival = (lastRenderedMaxId > 0 && newestId > lastRenderedMaxId);
        lastRenderedMaxId = Math.max(lastRenderedMaxId, newestId);

        window._cachedAuditLogs = res.logs;

        container.innerHTML = res.logs.map((log, idx) => {
            const badgeClass = getAuditBadgeClass(log.action);
            const isTopNew = isFreshArrival && (parseInt(log.id, 10) > lastRenderedMaxId);
            const recordTxt = log.record_id ? '#' + CurtissMobile.escapeHtml(log.record_id) : '—';
            const userTxt = log.user_name || log.username || 'System';
            const branchTxt = log.branch_name || 'Main Branch';
            const timeTxt = CurtissMobile.formatDateTime(log.created_at);

            return `
                <div class="audit-card ${isTopNew ? 'is-new' : ''}" onclick="viewAuditDetail(${idx})">
                    <div class="audit-card-top">
                        <span class="audit-badge ${badgeClass}">
                            <span class="dot"></span>
                            ${CurtissMobile.escapeHtml(log.action)}
                        </span>
                        <div class="audit-card-meta-right">
                            <span class="audit-card-id">#${log.id}</span>
                            <span class="audit-card-time">${timeTxt}</span>
                        </div>
                    </div>

                    <div class="audit-card-mid">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span class="module-pill">${CurtissMobile.escapeHtml(log.module || 'GENERAL')}</span>
                            ${log.record_id ? `<span class="audit-card-record">${recordTxt}</span>` : ''}
                        </div>
                        <span class="audit-card-link">
                            Payload <i class="fa-solid fa-chevron-right" style="font-size: 9px;"></i>
                        </span>
                    </div>

                    <div class="audit-card-foot">
                        <div class="audit-card-user">
                            <i class="fa-solid fa-user" style="font-size: 10px; color: #94a3b8;"></i>
                            <strong style="color: #0f172a;">${CurtissMobile.escapeHtml(userTxt)}</strong>
                            <span style="color: #cbd5e1;">•</span>
                            <i class="fa-solid fa-shop" style="font-size: 10px; color: #94a3b8;"></i>
                            <span>${CurtissMobile.escapeHtml(branchTxt)}</span>
                        </div>
                        <span class="audit-card-ip">
                            ${CurtissMobile.escapeHtml(log.ip_address || 'CLI')}
                        </span>
                    </div>
                </div>
            `;
        }).join('');
    }

    function changeAuditPage(delta) {
        currentAuditPage += delta;
        loadAuditLogs();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // ── Payload Modal Inspector ──
    function viewAuditDetail(idx) {
        const log = (window._cachedAuditLogs || [])[idx];
        if (!log) return;

        const badgeClass = getAuditBadgeClass(log.action);
        document.getElementById('auditDetailTitle').textContent = `Audit #${log.id}`;
        document.getElementById('auditModalActionBadge').innerHTML = `
            <span class="audit-badge ${badgeClass}">
                <span class="dot"></span>
                ${CurtissMobile.escapeHtml(log.action)}
            </span>
        `;
        document.getElementById('auditModalModule').textContent = (log.module || 'General').toUpperCase();
        document.getElementById('auditModalRecord').textContent = log.record_id ? '#' + log.record_id : '—';
        document.getElementById('auditModalBranch').textContent = log.branch_name || 'Main Branch';
        document.getElementById('auditModalUser').textContent = log.user_name || log.username || 'System';
        document.getElementById('auditModalTime').textContent = CurtissMobile.formatDateTime(log.created_at);
        document.getElementById('auditModalIp').textContent = `${log.ip_address || 'CLI'} ${log.user_agent ? '• ' + log.user_agent : ''}`;

        let oldVal = null;
        let newVal = null;

        try {
            oldVal = log.old_values ? (typeof log.old_values === 'object' ? log.old_values : JSON.parse(log.old_values)) : null;
        } catch (e) {
            oldVal = log.old_values;
        }

        try {
            newVal = log.new_values ? (typeof log.new_values === 'object' ? log.new_values : JSON.parse(log.new_values)) : null;
        } catch (e) {
            newVal = log.new_values;
        }

        const payload = {
            audit_id: log.id,
            action: log.action,
            module: log.module,
            record_id: log.record_id,
            operator: log.user_name || log.username,
            timestamp: log.created_at,
            old_values: oldVal,
            new_values: newVal
        };

        document.getElementById('auditPayloadTypeBadge').textContent = (oldVal && newVal) ? 'State Diff (Old vs New)' : (newVal ? 'Created State' : 'Activity Record');
        document.getElementById('auditModalPayload').textContent = JSON.stringify(payload, null, 2);
        document.getElementById('auditDetailModal').classList.add('active');
    }

    function closeAuditModal() {
        document.getElementById('auditDetailModal').classList.remove('active');
    }
</script>

<?php require_once __DIR__ . '/nav.php'; ?>
