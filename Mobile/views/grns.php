<?php
/**
 * Curtiss POS Mobile - Admin GRNs View (Read-Only)
 * iOS Liquid Glass UI matching Audit & Payments Screens
 */
$pageTitle = 'Goods Received';
$activePage = 'grns';
require_once __DIR__ . '/header.php';
?>

<style>
/* ── Liquid Glass Ambient Canvas for GRN Page ── */
body {
    background:
        radial-gradient(120% 80% at 10% 6%, #dbeafe 0%, rgba(219, 234, 254, 0) 56%),
        radial-gradient(95% 75% at 92% 14%, #e0e7ff 0%, rgba(224, 231, 255, 0) 54%),
        radial-gradient(100% 80% at 84% 88%, #fce7f3 0%, rgba(252, 231, 243, 0) 52%),
        linear-gradient(160deg, #f5f8ff 0%, #ebf1fc 55%, #f4f7fc 100%);
    background-attachment: fixed;
}

.grn-glass-stage {
    position: relative;
    padding-bottom: calc(var(--bottom-nav-height) + var(--safe-bottom) + 22px);
}

/* ── Header ── */
.grn-page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.grn-page-title-wrap {
    display: flex;
    align-items: center;
    gap: 9px;
}

.grn-title-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #0f172a;
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
    flex-shrink: 0;
}

.grn-page-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #050507;
    margin: 0;
    letter-spacing: -0.025em;
}

.grn-count-pill {
    font-size: 10.5px;
    font-weight: 700;
    color: #334155;
    padding: 5px 11px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.68);
    backdrop-filter: blur(14px) saturate(160%);
    -webkit-backdrop-filter: blur(14px) saturate(160%);
    border: 1px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 4px 12px -6px rgba(15, 23, 42, 0.12);
}

/* ── Liquid Glass Search Bar ── */
.grn-search-wrap {
    position: relative;
    display: flex;
    align-items: center;
    margin-bottom: 12px;
}

.grn-search-wrap .search-icon {
    position: absolute;
    left: 15px;
    color: #64748b;
    font-size: 13.5px;
    pointer-events: none;
    z-index: 2;
}

.grn-search-input {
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

.grn-search-input::placeholder {
    color: #64748b;
}

.grn-search-input:focus {
    background: rgba(255, 255, 255, 0.92);
    box-shadow:
        0 10px 26px -10px rgba(2, 132, 199, 0.2),
        0 0 0 3px rgba(2, 132, 199, 0.12),
        inset 0 1px 0 rgba(255, 255, 255, 1);
}

.grn-clear-btn {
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

/* ── Liquid Glass GRN Cards ── */
.grn-card {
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
    transition: transform 0.16s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.16s ease;
}

.grn-card:active {
    background: rgba(255, 255, 255, 0.9);
    transform: scale(0.985);
}

.grn-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 8px;
}

.grn-badge-group {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}

.grn-no-pill {
    display: inline-flex;
    align-items: center;
    height: 24px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 800;
    color: #0369a1;
    background: rgba(224, 242, 254, 0.85);
    border: 1px solid rgba(186, 230, 253, 0.85);
}

.grn-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 24px;
    padding: 0 9px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.grn-status-pill--approved {
    background: rgba(220, 252, 231, 0.85);
    color: #15803d;
    border: 1px solid rgba(134, 239, 172, 0.8);
}

.grn-status-pill--draft {
    background: rgba(254, 243, 199, 0.88);
    color: #b45309;
    border: 1px solid rgba(252, 211, 77, 0.8);
}

.grn-status-pill--cancelled {
    background: rgba(254, 226, 226, 0.88);
    color: #b91c1c;
    border: 1px solid rgba(252, 165, 165, 0.8);
}

.grn-amount {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.02em;
    white-space: nowrap;
}

.grn-card-mid {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.grn-supplier-name {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.grn-items-pill {
    font-size: 10.5px;
    font-weight: 700;
    color: #334155;
    background: rgba(15, 23, 42, 0.06);
    padding: 3px 9px;
    border-radius: 999px;
    flex-shrink: 0;
}

.grn-card-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    font-size: 11px;
    color: #475569;
    border-top: 1px solid rgba(15, 23, 42, 0.06);
    padding-top: 8px;
}

.grn-view-link {
    font-weight: 700;
    color: #0284c7;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* ── Empty / Loading Card ── */
.grn-state-card {
    text-align: center;
    padding: 44px 18px;
    border-radius: 26px;
    background: rgba(255, 255, 255, 0.65);
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 10px 28px -12px rgba(15, 23, 42, 0.12);
}

/* ── Frosted Pagination Dock ── */
.grn-pagination-dock {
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

.grn-page-btn {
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
}

.grn-page-btn:disabled {
    opacity: 0.42;
    cursor: not-allowed;
    box-shadow: none;
}

.grn-page-indicator {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
}

/* ── GRN Line Items Card inside Swipe-Up Sheet ── */
.grn-detail-items-card {
    background: #ffffff;
    border: 1px solid #f1f5f9;
    border-radius: 22px;
    padding: 12px 15px;
    box-shadow: 0 8px 24px -10px rgba(15, 23, 42, 0.08);
    margin-bottom: 16px;
}

.grn-item-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #f1f5f9;
}

.grn-item-row:last-child {
    border-bottom: none;
    padding-bottom: 2px;
}

.grn-item-row:first-child {
    padding-top: 2px;
}

.grn-item-name {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.3;
}

.grn-item-sub {
    font-size: 11.5px;
    color: #64748b;
    margin-top: 2px;
}

.grn-item-total {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
}
</style>

<div class="mobile-content grn-glass-stage">
    <!-- Header -->
    <div class="grn-page-head">
        <div class="grn-page-title-wrap">
            <div class="grn-title-dot"></div>
            <h2 class="grn-page-title">Goods Received</h2>
        </div>
        <span class="grn-count-pill" id="grnCountPill">Loading...</span>
    </div>

    <!-- Search Bar -->
    <div class="grn-search-wrap">
        <i class="fa-solid fa-magnifying-glass search-icon"></i>
        <input type="text" id="grnSearchInput" class="grn-search-input" placeholder="Search GRN #, supplier, invoice..." oninput="handleGrnSearch(this.value)">
        <button type="button" id="grnClearBtn" class="grn-clear-btn" onclick="clearGrnSearch()" aria-label="Clear search">&times;</button>
    </div>

    <!-- GRN List -->
    <div id="grnsContainer">
        <div class="grn-state-card">
            <i class="fa-solid fa-spinner fa-spin" style="font-size: 24px; color: #0f172a;"></i>
            <div style="margin-top: 10px; font-size: 12.5px; font-weight: 600; color: #475569;">Loading GRNs...</div>
        </div>
    </div>

    <!-- Pagination -->
    <div class="grn-pagination-dock">
        <button type="button" class="grn-page-btn" id="btnGrnPrev" onclick="changeGrnPage(-1)" disabled>
            <i class="fa-solid fa-chevron-left"></i> Prev
        </button>
        <span class="grn-page-indicator" id="grnPageIndicator">Page 1</span>
        <button type="button" class="grn-page-btn" id="btnGrnNext" onclick="changeGrnPage(1)" disabled>
            Next <i class="fa-solid fa-chevron-right"></i>
        </button>
    </div>
</div>

<!-- Floating Rounded-Card Swipe-Up Modal for GRN Details -->
<div class="modal-backdrop" id="grnDetailModal" onclick="if (event.target === this) closeGrnModal();">
    <div class="modal-sheet">
        <div class="sheet-handle"></div>
        <div class="sheet-body" style="max-height: 78dvh; overflow-y: auto;">
            <div class="profile-hero-centered" style="padding-bottom: 14px;">
                <div class="profile-eyebrow">Goods Received Note</div>
                <div class="profile-hero-name" id="grnModalTotal">LKR 0.00</div>
                <div class="profile-handle-pill">
                    <span class="profile-handle-avatar"><i class="fa-solid fa-box" style="font-size: 11px;"></i></span>
                    <span class="profile-handle-text" id="grnModalTitle">GRN</span>
                </div>
            </div>

            <div class="profile-summary-card">
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Supplier</span>
                    <span class="profile-summary-val" id="grnModalSupplier">-</span>
                </div>
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Supplier Invoice</span>
                    <span class="profile-summary-val" id="grnModalInvoice">-</span>
                </div>
                <div class="profile-summary-row">
                    <span class="profile-summary-label">Status</span>
                    <span class="profile-summary-val" id="grnModalStatus">-</span>
                </div>
                <div class="profile-summary-row profile-summary-row--total">
                    <span class="profile-summary-label">Total Cost</span>
                    <span class="profile-summary-val" id="grnModalSummaryTotal">LKR 0.00</span>
                </div>
            </div>

            <div class="profile-section-label" id="grnItemsLabel">Received Items</div>
            <div class="grn-detail-items-card" id="grnModalItemsContainer"></div>

            <button type="button" class="profile-logout-pill" onclick="closeGrnModal()">
                Close
            </button>
        </div>
    </div>
</div>

<script>
    let currentGrnPage = 1;
    let totalGrnPages = 1;
    let currentGrnSearch = '';

    document.addEventListener('DOMContentLoaded', () => {
        loadGrns();

        // Silent background sync when new GRNs are received on desktop
        window.addEventListener('curtiss:sync', () => {
            if (currentGrnPage === 1 && !currentGrnSearch) {
                loadGrns(true);
            }
        });
    });

    let grnSearchTimer = null;
    function handleGrnSearch(val) {
        currentGrnSearch = (val || '').trim();
        document.getElementById('grnClearBtn').style.display = currentGrnSearch ? 'inline-flex' : 'none';
        clearTimeout(grnSearchTimer);
        grnSearchTimer = setTimeout(() => {
            currentGrnPage = 1;
            loadGrns();
        }, 300);
    }

    function clearGrnSearch() {
        document.getElementById('grnSearchInput').value = '';
        currentGrnSearch = '';
        document.getElementById('grnClearBtn').style.display = 'none';
        currentGrnPage = 1;
        loadGrns();
    }

    function getGrnStatusClass(status) {
        const s = (status || '').toLowerCase();
        if (s === 'cancelled') return 'grn-status-pill--cancelled';
        if (s === 'draft') return 'grn-status-pill--draft';
        return 'grn-status-pill--approved';
    }

    async function loadGrns(isSilent = false) {
        if (!isSilent) {
            CurtissMobile.showLoading('Loading GRNs...');
        }
        const res = await CurtissMobile.request('get_grns', {
            page: currentGrnPage,
            search: currentGrnSearch
        }, 'GET');
        if (!isSilent) {
            CurtissMobile.hideLoading();
        }

        const container = document.getElementById('grnsContainer');
        const countPill = document.getElementById('grnCountPill');

        if (!res.success || !res.grns || res.grns.length === 0) {
            container.innerHTML = `
                <div class="grn-state-card">
                    <i class="fa-solid fa-boxes-packing" style="font-size: 30px; color: #94a3b8; margin-bottom: 10px;"></i>
                    <div style="font-size: 13.5px; font-weight: 700; color: #1e293b;">No Goods Received Notes found</div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Try adjusting your search query.</div>
                </div>
            `;
            countPill.textContent = '0 entries';
            document.getElementById('btnGrnPrev').disabled = true;
            document.getElementById('btnGrnNext').disabled = true;
            return;
        }

        totalGrnPages = res.totalPages || 1;
        const totalItems = Number(res.totalItems || res.grns.length);
        countPill.textContent = `${totalItems.toLocaleString()} ${totalItems === 1 ? 'entry' : 'entries'}`;
        document.getElementById('grnPageIndicator').textContent = `Page ${currentGrnPage} of ${totalGrnPages}`;
        document.getElementById('btnGrnPrev').disabled = (currentGrnPage <= 1);
        document.getElementById('btnGrnNext').disabled = (currentGrnPage >= totalGrnPages);

        container.innerHTML = res.grns.map(g => {
            const totalAmt = g.actual_grn_total ?? g.supplier_invoice_amount ?? g.total_cost ?? g.total_amount ?? 0;
            const statusText = g.status || 'Approved';
            const statusCls = getGrnStatusClass(statusText);
            const itemCnt = Number(g.item_count || 1);

            return `
                <div class="grn-card" onclick="viewGrnDetail(${Number(g.id)})">
                    <div class="grn-card-top">
                        <div class="grn-badge-group">
                            <span class="grn-no-pill">${CurtissMobile.escapeHtml(g.grn_number)}</span>
                            <span class="grn-status-pill ${statusCls}">${CurtissMobile.escapeHtml(statusText)}</span>
                        </div>
                        <div class="grn-amount">
                            LKR ${CurtissMobile.formatMoney(totalAmt)}
                        </div>
                    </div>

                    <div class="grn-card-mid">
                        <div class="grn-supplier-name">
                            <i class="fa-solid fa-truck-field" style="font-size: 11px; color: #94a3b8; margin-right: 5px;"></i>
                            ${CurtissMobile.escapeHtml(g.supplier_name || 'General Supplier')}
                        </div>
                        <span class="grn-items-pill">${itemCnt} ${itemCnt === 1 ? 'item' : 'items'}</span>
                    </div>

                    <div class="grn-card-foot">
                        <span class="grn-view-link">
                            View Items <i class="fa-solid fa-chevron-right" style="font-size: 9px;"></i>
                        </span>
                        <span>${CurtissMobile.formatDateTime(g.created_at)}</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    function changeGrnPage(delta) {
        currentGrnPage += delta;
        loadGrns();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function viewGrnDetail(grnId) {
        CurtissMobile.showLoading('Loading GRN items...');
        const res = await CurtissMobile.request('get_grn_details', { id: grnId }, 'GET');
        CurtissMobile.hideLoading();

        if (!res.success || !res.grn) {
            CurtissMobile.toast(res.message || 'Unable to load GRN details', 'error');
            return;
        }

        const g = res.grn;
        const totalFormatted = 'LKR ' + CurtissMobile.formatMoney(g.actual_grn_total ?? g.supplier_invoice_amount ?? g.total_cost ?? g.total_amount ?? 0);
        document.getElementById('grnModalTitle').textContent = g.grn_number;
        document.getElementById('grnModalSupplier').textContent = g.supplier_name || 'N/A';
        document.getElementById('grnModalInvoice').textContent = g.supplier_invoice_no || g.supplier_invoice_number || 'N/A';
        document.getElementById('grnModalStatus').textContent = (g.status || 'Approved').toUpperCase();
        document.getElementById('grnModalTotal').textContent = totalFormatted;
        document.getElementById('grnModalSummaryTotal').textContent = totalFormatted;

        const items = res.items || [];
        document.getElementById('grnItemsLabel').textContent = `Received Items (${items.length})`;
        const itemsContainer = document.getElementById('grnModalItemsContainer');
        if (items.length === 0) {
            itemsContainer.innerHTML = '<div style="font-size: 12px; color: #64748b; text-align: center; padding: 12px;">No line items</div>';
        } else {
            itemsContainer.innerHTML = items.map(item => `
                <div class="grn-item-row">
                    <div>
                        <div class="grn-item-name">${CurtissMobile.escapeHtml(item.product_name)}</div>
                        <div class="grn-item-sub">Qty: ${item.quantity || item.received_quantity || 0} &times; LKR ${CurtissMobile.formatMoney(item.unit_cost)}</div>
                    </div>
                    <div class="grn-item-total">
                        LKR ${CurtissMobile.formatMoney(item.line_total || item.total_cost || ((item.quantity || 0) * (item.unit_cost || 0)))}
                    </div>
                </div>
            `).join('');
        }

        document.getElementById('grnDetailModal').classList.add('active');
    }

    function closeGrnModal() {
        document.getElementById('grnDetailModal').classList.remove('active');
    }
</script>

<?php require_once __DIR__ . '/nav.php'; ?>
