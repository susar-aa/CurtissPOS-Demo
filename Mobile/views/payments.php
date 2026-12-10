<?php
/**
 * Curtiss POS Mobile - Admin Payments View (Read-Only)
 * iOS Liquid Glass UI showing both Customer Invoice Payments & Supplier Payments
 */
$pageTitle = 'Payments';
$activePage = 'payments';
require_once __DIR__ . '/header.php';
?>

<style>
/* ── Liquid Glass Ambient Canvas for Payments Page ── */
body {
    background:
        radial-gradient(120% 80% at 10% 6%, #dbeafe 0%, rgba(219, 234, 254, 0) 56%),
        radial-gradient(95% 75% at 92% 14%, #e0e7ff 0%, rgba(224, 231, 255, 0) 54%),
        radial-gradient(100% 80% at 84% 88%, #fce7f3 0%, rgba(252, 231, 243, 0) 52%),
        linear-gradient(160deg, #f5f8ff 0%, #ebf1fc 55%, #f4f7fc 100%);
    background-attachment: fixed;
}

.pay-glass-stage {
    position: relative;
    padding-bottom: calc(var(--bottom-nav-height) + var(--safe-bottom) + 22px);
}

/* ── Header ── */
.pay-page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.pay-page-title-wrap {
    display: flex;
    align-items: center;
    gap: 9px;
}

.pay-title-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #0f172a;
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
    flex-shrink: 0;
}

.pay-page-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #050507;
    margin: 0;
    letter-spacing: -0.025em;
}

.pay-count-pill {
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
.pay-search-wrap {
    position: relative;
    display: flex;
    align-items: center;
    margin-bottom: 10px;
}

.pay-search-wrap .search-icon {
    position: absolute;
    left: 15px;
    color: #64748b;
    font-size: 13.5px;
    pointer-events: none;
    z-index: 2;
}

.pay-search-input {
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

.pay-search-input::placeholder {
    color: #64748b;
}

.pay-search-input:focus {
    background: rgba(255, 255, 255, 0.92);
    box-shadow:
        0 10px 26px -10px rgba(2, 132, 199, 0.2),
        0 0 0 3px rgba(2, 132, 199, 0.12),
        inset 0 1px 0 rgba(255, 255, 255, 1);
}

.pay-clear-btn {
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

/* ── Segmented Type Filter Pills ── */
.pay-type-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 4px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.62);
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 6px 16px -8px rgba(15, 23, 42, 0.1);
    margin-bottom: 12px;
}

.pay-type-tab {
    flex: 1;
    height: 34px;
    border-radius: 999px;
    border: none;
    background: transparent;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: background-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
    white-space: nowrap;
}

.pay-type-tab.active {
    background: #2f2f32;
    color: #ffffff;
    box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.35);
}

/* ── Liquid Glass Payment Cards ── */
.pay-card {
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

.pay-card:active {
    background: rgba(255, 255, 255, 0.9);
    transform: scale(0.985);
}

.pay-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 8px;
}

.pay-badge-group {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}

.pay-source-badge {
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

.pay-source-badge--customer {
    background: rgba(220, 252, 231, 0.85);
    color: #15803d;
    border: 1px solid rgba(134, 239, 172, 0.8);
}

.pay-source-badge--supplier {
    background: rgba(254, 226, 226, 0.85);
    color: #b91c1c;
    border: 1px solid rgba(252, 165, 165, 0.8);
}

.pay-no-pill {
    font-size: 11px;
    font-weight: 800;
    color: #1e293b;
    padding: 3px 8px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.06);
}

.pay-amount {
    font-size: 15px;
    font-weight: 800;
    letter-spacing: -0.02em;
    white-space: nowrap;
}

.pay-amount--in {
    color: #15803d;
}

.pay-amount--out {
    color: #b91c1c;
}

.pay-card-mid {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.pay-party-name {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.pay-method-pill {
    font-size: 10.5px;
    font-weight: 700;
    color: #0369a1;
    background: rgba(224, 242, 254, 0.8);
    border: 1px solid rgba(186, 230, 253, 0.85);
    padding: 2px 8px;
    border-radius: 999px;
    text-transform: capitalize;
    flex-shrink: 0;
}

.pay-card-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    font-size: 11px;
    color: #475569;
    border-top: 1px solid rgba(15, 23, 42, 0.06);
    padding-top: 8px;
}

.pay-doc-ref {
    font-weight: 700;
    color: #0284c7;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* ── Empty / Loading Card ── */
.pay-state-card {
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
.pay-pagination-dock {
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

.pay-page-btn {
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

.pay-page-btn:disabled {
    opacity: 0.42;
    cursor: not-allowed;
    box-shadow: none;
}

.pay-page-indicator {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
}

/* ── Invoice / Supplier Detail List inside Swipe-Up Sheet ── */
.pay-detail-items-card {
    background: #ffffff;
    border: 1px solid #f1f5f9;
    border-radius: 22px;
    padding: 12px 15px;
    box-shadow: 0 8px 24px -10px rgba(15, 23, 42, 0.08);
    margin-bottom: 16px;
}

.pay-item-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #f1f5f9;
}

.pay-item-row:last-child {
    border-bottom: none;
    padding-bottom: 2px;
}

.pay-item-row:first-child {
    padding-top: 2px;
}

.pay-item-name {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.3;
}

.pay-item-sub {
    font-size: 11.5px;
    color: #64748b;
    margin-top: 2px;
}

.pay-item-total {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
}
</style>

<div class="mobile-content pay-glass-stage">
    <!-- Header -->
    <div class="pay-page-head">
        <div class="pay-page-title-wrap">
            <div class="pay-title-dot"></div>
            <h2 class="pay-page-title">Payments</h2>
        </div>
        <span class="pay-count-pill" id="payCountPill">Loading...</span>
    </div>

    <!-- Search Bar -->
    <div class="pay-search-wrap">
        <i class="fa-solid fa-magnifying-glass search-icon"></i>
        <input type="text" id="paymentSearchInput" class="pay-search-input" placeholder="Search payment #, invoice #, customer, supplier..." oninput="handlePaymentSearch(this.value)">
        <button type="button" id="paymentClearBtn" class="pay-clear-btn" onclick="clearPaymentSearch()" aria-label="Clear search">&times;</button>
    </div>

    <!-- Segmented Filter (All / Customer Invoices / Supplier Payments) -->
    <div class="pay-type-tabs" role="tablist" aria-label="Payment Type Filter">
        <button type="button" class="pay-type-tab active" id="tabPayAll" onclick="setPaymentType('all')">All</button>
        <button type="button" class="pay-type-tab" id="tabPayCustomer" onclick="setPaymentType('customer')">Invoices</button>
        <button type="button" class="pay-type-tab" id="tabPaySupplier" onclick="setPaymentType('supplier')">Suppliers</button>
    </div>

    <!-- Payments List -->
    <div id="paymentsContainer">
        <div class="pay-state-card">
            <i class="fa-solid fa-spinner fa-spin" style="font-size: 24px; color: #0f172a;"></i>
            <div style="margin-top: 10px; font-size: 12.5px; font-weight: 600; color: #475569;">Loading payments...</div>
        </div>
    </div>

    <!-- Pagination -->
    <div class="pay-pagination-dock">
        <button type="button" class="pay-page-btn" id="btnPayPrev" onclick="changePayPage(-1)" disabled>
            <i class="fa-solid fa-chevron-left"></i> Prev
        </button>
        <span class="pay-page-indicator" id="payPageIndicator">Page 1</span>
        <button type="button" class="pay-page-btn" id="btnPayNext" onclick="changePayPage(1)" disabled>
            Next <i class="fa-solid fa-chevron-right"></i>
        </button>
    </div>
</div>

<!-- Floating Rounded-Card Swipe-Up Modal for Invoice / Supplier Payment Details -->
<div class="modal-backdrop" id="paymentDetailModal" onclick="if (event.target === this) closePaymentDetailModal();">
    <div class="modal-sheet">
        <div class="sheet-handle"></div>
        <div class="sheet-body" id="paymentDetailBody" style="max-height: 78dvh; overflow-y: auto;">
        </div>
    </div>
</div>

<script>
    let currentPayPage = 1;
    let totalPayPages = 1;
    let currentPaySearch = '';
    let currentPayType = 'all';

    document.addEventListener('DOMContentLoaded', () => {
        loadPayments();

        // Silent background sync when new payments are posted
        window.addEventListener('curtiss:sync', () => {
            if (currentPayPage === 1 && !currentPaySearch) {
                loadPayments(true);
            }
        });
    });

    function setPaymentType(type) {
        currentPayType = type;
        currentPayPage = 1;
        document.getElementById('tabPayAll').classList.toggle('active', type === 'all');
        document.getElementById('tabPayCustomer').classList.toggle('active', type === 'customer');
        document.getElementById('tabPaySupplier').classList.toggle('active', type === 'supplier');
        loadPayments();
    }

    let paySearchTimer = null;
    function handlePaymentSearch(val) {
        currentPaySearch = (val || '').trim();
        document.getElementById('paymentClearBtn').style.display = currentPaySearch ? 'inline-flex' : 'none';
        clearTimeout(paySearchTimer);
        paySearchTimer = setTimeout(() => {
            currentPayPage = 1;
            loadPayments();
        }, 300);
    }

    function clearPaymentSearch() {
        document.getElementById('paymentSearchInput').value = '';
        currentPaySearch = '';
        document.getElementById('paymentClearBtn').style.display = 'none';
        currentPayPage = 1;
        loadPayments();
    }

    async function loadPayments(isSilent = false) {
        if (!isSilent) {
            CurtissMobile.showLoading('Loading payments...');
        }
        const res = await CurtissMobile.request('get_payments', {
            page: currentPayPage,
            type: currentPayType,
            search: currentPaySearch
        }, 'GET');
        if (!isSilent) {
            CurtissMobile.hideLoading();
        }

        const container = document.getElementById('paymentsContainer');
        const countPill = document.getElementById('payCountPill');

        if (!res.success || !res.payments || res.payments.length === 0) {
            container.innerHTML = `
                <div class="pay-state-card">
                    <i class="fa-solid fa-receipt" style="font-size: 30px; color: #94a3b8; margin-bottom: 10px;"></i>
                    <div style="font-size: 13.5px; font-weight: 700; color: #1e293b;">No payments recorded</div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Try switching filters or clearing your search.</div>
                </div>
            `;
            countPill.textContent = '0 entries';
            document.getElementById('btnPayPrev').disabled = true;
            document.getElementById('btnPayNext').disabled = true;
            return;
        }

        totalPayPages = res.totalPages || 1;
        const totalItems = Number(res.totalItems || res.payments.length);
        countPill.textContent = `${totalItems.toLocaleString()} ${totalItems === 1 ? 'entry' : 'entries'}`;
        document.getElementById('payPageIndicator').textContent = `Page ${currentPayPage} of ${totalPayPages}`;
        document.getElementById('btnPayPrev').disabled = (currentPayPage <= 1);
        document.getElementById('btnPayNext').disabled = (currentPayPage >= totalPayPages);

        container.innerHTML = res.payments.map(p => {
            const isSupplier = (p.payment_source === 'supplier');
            const badgeClass = isSupplier ? 'pay-source-badge--supplier' : 'pay-source-badge--customer';
            const badgeLabel = isSupplier ? 'Supplier' : 'Invoice';
            const amtClass = isSupplier ? 'pay-amount--out' : 'pay-amount--in';
            const amtSign = isSupplier ? '-' : '+';
            const docLabel = isSupplier
                ? (p.doc_no ? 'Code: ' + CurtissMobile.escapeHtml(p.doc_no) : 'Supplier Payment')
                : ('Invoice: ' + CurtissMobile.escapeHtml(p.doc_no || ('#' + p.ref_id)));

            return `
                <div class="pay-card" onclick="openPaymentDetail('${isSupplier ? 'supplier' : 'customer'}', ${Number(p.id)})">
                    <div class="pay-card-top">
                        <div class="pay-badge-group">
                            <span class="pay-source-badge ${badgeClass}">${badgeLabel}</span>
                            <span class="pay-no-pill">${CurtissMobile.escapeHtml(p.payment_no || ('#' + p.id))}</span>
                        </div>
                        <div class="pay-amount ${amtClass}">
                            ${amtSign} LKR ${CurtissMobile.formatMoney(p.amount)}
                        </div>
                    </div>

                    <div class="pay-card-mid">
                        <div class="pay-party-name">
                            <i class="fa-solid ${isSupplier ? 'fa-truck-field' : 'fa-user'}" style="font-size: 11px; color: #94a3b8; margin-right: 5px;"></i>
                            ${CurtissMobile.escapeHtml(p.party_name || (isSupplier ? 'Supplier' : 'Walk-in Customer'))}
                        </div>
                        <span class="pay-method-pill">${CurtissMobile.escapeHtml((p.payment_method || 'cash').replace(/_/g, ' '))}</span>
                    </div>

                    <div class="pay-card-foot">
                        <span class="pay-doc-ref">
                            ${docLabel} <i class="fa-solid fa-chevron-right" style="font-size: 9px;"></i>
                        </span>
                        <span>${CurtissMobile.formatDateTime(p.created_at)}</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function openPaymentDetail(source, id) {
        CurtissMobile.showLoading(source === 'supplier' ? 'Loading supplier payment...' : 'Loading invoice...');
        const res = await CurtissMobile.request('get_payment_detail', { source, id }, 'GET');
        CurtissMobile.hideLoading();

        if (!res || !res.success) {
            CurtissMobile.toast((res && res.message) || 'Unable to load payment details', 'error');
            return;
        }

        const body = document.getElementById('paymentDetailBody');
        if (res.source === 'customer') {
            const sale = res.sale || {};
            const pay = res.payment || {};
            const items = res.items || [];
            const splits = res.payments || [];
            const discountTotal = Number(sale.discount_amount || 0) + Number(sale.promo_discount_amount || 0);

            body.innerHTML = `
                <div class="profile-hero-centered" style="padding-bottom: 14px;">
                    <div class="profile-eyebrow">Customer Invoice</div>
                    <div class="profile-hero-name">LKR ${CurtissMobile.formatMoney(sale.total_amount || pay.amount)}</div>
                    <div class="profile-handle-pill">
                        <span class="profile-handle-avatar"><i class="fa-solid fa-receipt" style="font-size: 11px;"></i></span>
                        <span class="profile-handle-text">${CurtissMobile.escapeHtml(sale.invoice_no || ('#' + pay.sale_id))}</span>
                    </div>
                </div>

                <div class="profile-summary-card">
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Customer</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(sale.customer_name || 'Walk-in Customer')}</span>
                    </div>
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Payment #</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(pay.payment_no || ('#' + pay.id))}</span>
                    </div>
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Method</span>
                        <span class="profile-summary-val" style="text-transform: capitalize;">${CurtissMobile.escapeHtml((pay.payment_method || '').replace(/_/g, ' '))}</span>
                    </div>
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Cashier</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(sale.cashier_name || 'System')}</span>
                    </div>
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Date</span>
                        <span class="profile-summary-val">${CurtissMobile.formatDateTime(sale.created_at || pay.created_at)}</span>
                    </div>
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Subtotal</span>
                        <span class="profile-summary-val">LKR ${CurtissMobile.formatMoney(sale.subtotal || pay.amount)}</span>
                    </div>
                    ${discountTotal > 0 ? `
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Discounts</span>
                        <span class="profile-summary-val" style="color: #dc2626;">- LKR ${CurtissMobile.formatMoney(discountTotal)}</span>
                    </div>` : ''}
                    <div class="profile-summary-row profile-summary-row--total">
                        <span class="profile-summary-label">Invoice Total</span>
                        <span class="profile-summary-val">LKR ${CurtissMobile.formatMoney(sale.total_amount || pay.amount)}</span>
                    </div>
                </div>

                <div class="profile-section-label">Invoice Items (${items.length})</div>
                <div class="pay-detail-items-card">
                    ${items.length > 0 ? items.map(it => `
                        <div class="pay-item-row">
                            <div>
                                <div class="pay-item-name">${CurtissMobile.escapeHtml(it.product_name || 'Item')}</div>
                                <div class="pay-item-sub">${Number(it.quantity)} &times; LKR ${CurtissMobile.formatMoney(it.unit_price)}</div>
                            </div>
                            <div class="pay-item-total">LKR ${CurtissMobile.formatMoney(it.line_total)}</div>
                        </div>
                    `).join('') : '<div style="text-align:center; color:#64748b; font-size:12px;">No line items found</div>'}
                </div>

                ${splits.length > 1 ? `
                    <div class="profile-section-label">Payment Breakdown</div>
                    <div class="pay-detail-items-card">
                        ${splits.map(sp => `
                            <div class="pay-item-row">
                                <div>
                                    <div class="pay-item-name" style="text-transform: capitalize;">${CurtissMobile.escapeHtml((sp.payment_method || '').replace(/_/g, ' '))}</div>
                                    <div class="pay-item-sub">${CurtissMobile.escapeHtml(sp.payment_no || '')}</div>
                                </div>
                                <div class="pay-item-total">LKR ${CurtissMobile.formatMoney(sp.amount)}</div>
                            </div>
                        `).join('')}
                    </div>
                ` : ''}

                <button type="button" class="profile-logout-pill" onclick="closePaymentDetailModal()">
                    Close
                </button>
            `;
        } else {
            const sp = res.payment || {};
            const allocs = res.allocations || [];
            const bankDisplay = sp.account_bank_name
                ? `${sp.account_bank_name} (${sp.account_number || sp.account_name || ''})`
                : (sp.bank_name || '—');

            body.innerHTML = `
                <div class="profile-hero-centered" style="padding-bottom: 14px;">
                    <div class="profile-eyebrow">Supplier Payment</div>
                    <div class="profile-hero-name">LKR ${CurtissMobile.formatMoney(sp.total_amount)}</div>
                    <div class="profile-handle-pill">
                        <span class="profile-handle-avatar"><i class="fa-solid fa-truck-field" style="font-size: 11px;"></i></span>
                        <span class="profile-handle-text">${CurtissMobile.escapeHtml(sp.supplier_name || 'Supplier')}</span>
                    </div>
                </div>

                <div class="profile-summary-card">
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Payment #</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(sp.payment_no || ('#' + sp.id))}</span>
                    </div>
                    ${sp.supplier_code ? `
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Supplier Code</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(sp.supplier_code)}</span>
                    </div>` : ''}
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Payment Date</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(sp.payment_date || CurtissMobile.formatDateTime(sp.created_at))}</span>
                    </div>
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Method</span>
                        <span class="profile-summary-val" style="text-transform: capitalize;">${CurtissMobile.escapeHtml((sp.payment_method || '').replace(/_/g, ' '))}</span>
                    </div>
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Bank / Account</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(bankDisplay)}</span>
                    </div>
                    ${sp.reference_no ? `
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Reference #</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(sp.reference_no)}</span>
                    </div>` : ''}
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Recorded By</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(sp.operator_name || 'System')}</span>
                    </div>
                    ${sp.notes ? `
                    <div class="profile-summary-row">
                        <span class="profile-summary-label">Notes</span>
                        <span class="profile-summary-val">${CurtissMobile.escapeHtml(sp.notes)}</span>
                    </div>` : ''}
                    <div class="profile-summary-row profile-summary-row--total">
                        <span class="profile-summary-label">Total Paid</span>
                        <span class="profile-summary-val" style="color: #b91c1c;">LKR ${CurtissMobile.formatMoney(sp.total_amount)}</span>
                    </div>
                </div>

                ${allocs.length > 0 ? `
                    <div class="profile-section-label">Allocated GRNs (${allocs.length})</div>
                    <div class="pay-detail-items-card">
                        ${allocs.map(a => `
                            <div class="pay-item-row">
                                <div>
                                    <div class="pay-item-name">${CurtissMobile.escapeHtml(a.grn_number || ('GRN #' + a.grn_id))}</div>
                                    <div class="pay-item-sub">${CurtissMobile.escapeHtml(a.grn_status || 'Approved')}</div>
                                </div>
                                <div class="pay-item-total">LKR ${CurtissMobile.formatMoney(a.allocated_amount)}</div>
                            </div>
                        `).join('')}
                    </div>
                ` : ''}

                <button type="button" class="profile-logout-pill" onclick="closePaymentDetailModal()">
                    Close
                </button>
            `;
        }

        document.getElementById('paymentDetailModal').classList.add('active');
    }

    function closePaymentDetailModal() {
        document.getElementById('paymentDetailModal').classList.remove('active');
    }

    function changePayPage(delta) {
        currentPayPage += delta;
        loadPayments();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
</script>

<?php require_once __DIR__ . '/nav.php'; ?>
