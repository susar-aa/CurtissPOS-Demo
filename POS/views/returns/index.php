<?php
/**
 * Curtiss POS - Sales Returns & Exchanges Master View (Enhanced)
 * Redesigned Layout:
 * 1. Customer & Invoice Omni-Search with Drill-down to Sold Items
 * 2. Real-time Product Autocomplete with Keyboard Nav & Lot Selection Modal
 * 3. Removed Editable Cost Price in Manual Returns
 * 4. COA Account Split Routing & Optional Refund (Store Credit / POS Exchange Default)
 * 5. Modern Fixed Viewport Aesthetics with Sticky Headers & Zebra Striping
 */
?>
<link rel="stylesheet" href="assets/css/curtiss_select.css">
<script src="assets/js/curtiss_select.js"></script>

<style>
    :root {
        --inv-primary: #0f172a;
        --inv-accent: #2563eb;
        --inv-success: #16a34a;
        --inv-warning: #d97706;
        --inv-danger: #dc2626;
        --inv-bg-glass: rgba(255, 255, 255, 0.95);
        --inv-border: #e2e8f0;
        --inv-radius: 14px;
        --inv-shadow: 0 8px 24px -4px rgba(0, 0, 0, 0.05);
    }

    /* Page Header Headline Only (Rule 5) */
    .inv-header {
        margin-bottom: 0.85rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }
    .inv-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.025em;
        line-height: 1.2;
        margin: 0;
    }

    /* Navigation Tabs Bar */
    .returns-tab-container {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        gap: 4px;
    }
    .tab-btn {
        background: transparent;
        border: none;
        font-size: 11.5px;
        font-weight: 700;
        padding: 6px 16px;
        color: #64748b;
        cursor: pointer;
        border-radius: 999px;
        transition: all 0.18s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-family: inherit;
    }
    .tab-btn:hover {
        color: #0f172a;
        background: rgba(255, 255, 255, 0.7);
    }
    .tab-btn.active {
        background: #0f172a;
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.2);
    }

    /* Button System */
    .inv-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 0 16px;
        height: 34px;
        min-height: 34px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
        font-family: inherit;
        box-sizing: border-box;
    }
    .inv-btn-ghost {
        background: #ffffff;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .inv-btn-ghost:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .inv-btn-primary {
        background: #0f172a;
        color: #ffffff;
    }
    .inv-btn-primary:hover {
        background: #1e293b;
    }
    .inv-btn-success {
        background: #16a34a;
        color: #ffffff;
    }
    .inv-btn-success:hover {
        background: #15803d;
    }
    .inv-btn-danger {
        background: #fef2f2;
        color: #dc2626;
        border-color: #fca5a5;
    }
    .inv-btn-danger:hover {
        background: #fee2e2;
    }
    .inv-btn-sm {
        height: 28px;
        min-height: 28px;
        padding: 0 10px;
        font-size: 11px;
    }

    /* Cards & Panels */
    .inv-card {
        background: var(--inv-bg-glass);
        border: 1px solid var(--inv-border);
        border-radius: var(--inv-radius);
        box-shadow: var(--inv-shadow);
        padding: 1.15rem;
        box-sizing: border-box;
        margin-bottom: 1rem;
    }

    /* Form Fields */
    .inv-input, .inv-select {
        height: 34px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 12px;
        font-family: inherit;
        color: #0f172a;
        background: #ffffff;
        box-sizing: border-box;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .inv-input:focus, .inv-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .inv-input-sm {
        height: 30px;
        padding: 0 8px;
        font-size: 11.5px;
    }

    /* Table System with Zebra Striping (Rule 2 & 24) */
    .return-table-wrap {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow-x: auto;
        overflow-y: auto;
        max-height: 360px;
    }
    .return-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
        text-align: left;
    }
    .return-table thead th {
        padding: 10px 14px;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        position: sticky;
        top: 0;
        z-index: 10;
        white-space: nowrap;
        text-align: left;
    }
    .return-table thead th.col-right, .return-table tbody td.col-right {
        text-align: right;
    }
    .return-table thead th.col-center, .return-table tbody td.col-center {
        text-align: center;
    }
    .return-table tbody tr {
        height: 48px;
        min-height: 48px;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.12s ease;
    }
    .return-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
    .return-table tbody tr:nth-child(odd)  { background: #ffffff; }
    .return-table tbody tr:hover            { background: #f1f5f9 !important; }
    .return-table td {
        padding: 0 14px;
        color: #1e293b;
        vertical-align: middle;
        box-sizing: border-box;
    }

    /* Code Pills */
    .inv-code-pill {
        font-family: ui-monospace, monospace;
        font-size: 11px;
        background: #f1f5f9;
        color: #334155;
        padding: 2px 6px;
        border-radius: 5px;
        font-weight: 700;
        border: 1px solid #e2e8f0;
    }

    /* Autocomplete Dropdown */
    .autocomplete-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
        max-height: 280px;
        overflow-y: auto;
        z-index: 1000;
        margin-top: 4px;
        display: none;
    }
    .autocomplete-item {
        padding: 8px 12px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
    }
    .autocomplete-item:hover, .autocomplete-item.active {
        background: #eff6ff;
    }

    /* Modals */
    .modal-overlay {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(6px);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 1100;
    }
    .modal-content {
        background: #ffffff;
        border-radius: 16px;
        width: 90%;
        max-width: 760px;
        max-height: 85vh;
        overflow-y: auto;
        padding: 1.5rem;
        box-shadow: 0 20px 40px -10px rgba(0,0,0,0.25);
        border: 1px solid #e2e8f0;
    }

    /* Settlement Options Radio Buttons & Cards */
    .settlement-pill {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        cursor: pointer;
        background: #ffffff;
        font-size: 12px;
        font-weight: 700;
        transition: all 0.15s ease;
        user-select: none;
    }
    .settlement-pill input[type="radio"] {
        margin: 0;
        accent-color: #0f172a;
    }
    .settlement-pill.selected {
        border-color: #0f172a;
        background: #f8fafc;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    /* Structured Step Badges & Visual Choice Cards */
    .return-step-badge {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #0f172a;
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .settlement-cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 12px;
        margin-bottom: 0.85rem;
    }
    .settlement-card {
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        cursor: pointer;
        transition: all 0.18s ease;
        display: flex;
        flex-direction: column;
        gap: 6px;
        position: relative;
        user-select: none;
    }
    .settlement-card:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .settlement-card.selected {
        border-color: #16a34a;
        background: #f0fdf4;
        box-shadow: 0 4px 16px rgba(22, 163, 74, 0.12);
    }
    .settlement-card input[type="radio"] {
        position: absolute;
        top: 14px;
        right: 14px;
        accent-color: #16a34a;
        width: 18px;
        height: 18px;
        cursor: pointer;
    }
</style>

<script>
    window.returnBankAccounts = <?= json_encode($bankAccounts ?? []) ?>;
</script>

<div class="returns-container" style="width: 100%; max-width: 100%; height: <?= !empty($_GET['embedded']) ? 'calc(100vh - 20px)' : 'calc(100vh - 110px)' ?>; display: flex; flex-direction: column; box-sizing: border-box; overflow-y: auto; padding-bottom: 8px;">
<!-- Headline and Mode Tabs (Rule 5 & 19) -->
<div class="inv-header">
    <div style="display: flex; align-items: center; gap: 8px;">
        <div style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></div>
        <h1 class="inv-title">Sales Returns & Exchanges</h1>
    </div>

    <!-- Mode Navigation Tabs -->
    <div class="returns-tab-container">
        <button class="tab-btn active" id="tabInvoiceReturnBtn" onclick="switchTab('invoice_return')">
            <i class="fa-solid fa-file-invoice"></i> Return with Invoice / Customer
        </button>
        <?php if (Auth::hasPermission('returns.no_invoice')): ?>
        <button class="tab-btn" id="tabManualReturnBtn" onclick="switchTab('manual_return')">
            <i class="fa-solid fa-boxes-stacked"></i> Manual Product Return
        </button>
        <?php endif; ?>
        <button class="tab-btn" id="tabHistoryBtn" onclick="switchTab('history')">
            <i class="fa-solid fa-clock-rotate-left"></i> Returns History Log
        </button>
        <button class="tab-btn" id="tabCreditNotesBtn" onclick="switchTab('credit_notes')">
            <i class="fa-solid fa-receipt"></i> Return Credit Notes
        </button>
    </div>
</div>

<!-- ========================================================================= -->
<!-- TAB 1: RETURN WITH INVOICE / CUSTOMER DRILL-DOWN                         -->
<!-- ========================================================================= -->
<div id="panelInvoiceReturn">
    <!-- STEP 1: LOCATE INVOICE / CUSTOMER -->
    <div class="inv-card" style="margin-bottom: 0.85rem; padding: 1rem 1.25rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="return-step-badge">1</span>
                <div>
                    <h3 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #0f172a;">Step 1: Find Customer or Invoice</h3>
                    <p style="margin: 0; font-size: 0.74rem; color: #64748b;">Search by customer phone number, customer name, or original invoice number</p>
                </div>
            </div>
            <span style="font-size: 0.72rem; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 999px;">
                <i class="fa-solid fa-barcode me-1"></i> Scan or Type
            </span>
        </div>

        <!-- Search Bar -->
        <div style="position: relative;">
            <div style="display: flex; gap: 8px;">
                <div style="position: relative; flex: 1;">
                    <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.95rem;"></i>
                    <input type="text" id="omniSearchInput" class="inv-input" 
                        placeholder="Search Customer (Phone, Name, Code) or Invoice # (e.g. 077..., Susara, 0001)..." 
                        oninput="onOmniSearchInput(this.value)" onkeydown="onOmniSearchKeydown(event)" autocomplete="off" 
                        style="padding-left: 38px; height: 42px; font-size: 0.92rem; border-radius: 10px; border: 1.5px solid #cbd5e1; width: 100%;">
                </div>
                <button type="button" class="inv-btn inv-btn-ghost" onclick="clearOmniSearch()" 
                    style="height: 42px; min-height: 42px; padding: 0 18px; border-radius: 10px; font-weight: 700;" title="Clear search">
                    Clear
                </button>
            </div>
            
            <!-- Realtime Autocomplete Results Container -->
            <div id="omniSearchResults" class="autocomplete-dropdown"></div>
        </div>

        <!-- Selected Invoice Active Banner -->
        <div id="selectedInvoiceBanner" style="display: none; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 12px; padding: 12px 16px; margin-top: 0.85rem; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.68rem; font-weight: 800; color: #166534; text-transform: uppercase;">Selected Invoice</div>
                        <strong id="bannerInvoiceNo" style="font-size: 1rem; color: #0f172a; font-family: monospace;">#0000</strong>
                    </div>
                </div>
                <div style="height: 28px; width: 1px; background: #bbf7d0;"></div>
                <div>
                    <div style="font-size: 0.68rem; font-weight: 800; color: #166534; text-transform: uppercase;">Customer</div>
                    <strong id="bannerCustomerName" style="font-size: 0.9rem; color: #0f172a;">Walk-in</strong>
                </div>
                <div style="height: 28px; width: 1px; background: #bbf7d0;"></div>
                <div>
                    <div style="font-size: 0.68rem; font-weight: 800; color: #166534; text-transform: uppercase;">Date</div>
                    <span id="bannerInvoiceDate" style="font-size: 0.88rem; color: #334155; font-weight: 600;">YYYY-MM-DD</span>
                </div>
                <div style="height: 28px; width: 1px; background: #bbf7d0;"></div>
                <div>
                    <div style="font-size: 0.68rem; font-weight: 800; color: #166534; text-transform: uppercase;">Invoice Total</div>
                    <strong id="bannerInvoiceTotal" style="font-size: 1rem; color: #16a34a; font-family: monospace;">LKR 0.00</strong>
                </div>
            </div>
            <button type="button" class="inv-btn" onclick="clearSelectedInvoice()" 
                style="height: 34px; padding: 0 14px; border-radius: 8px; background: #ffffff; color: #166534; border: 1.5px solid #86efac; font-weight: 700; cursor: pointer;">
                <i class="fa-solid fa-rotate-left me-1"></i> Change Invoice
            </button>
        </div>
    </div>

    <!-- STEP 2: SELECT PRODUCTS & QUANTITIES TO RETURN -->
    <div class="inv-card" style="margin-bottom: 0.85rem; padding: 1rem 1.25rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="return-step-badge">2</span>
                <div>
                    <h3 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #0f172a;">Step 2: Choose Products & Quantities to Return</h3>
                    <p style="margin: 0; font-size: 0.74rem; color: #64748b;">Check items, enter return quantity, condition (Good/Damaged), and return reason</p>
                </div>
            </div>
        </div>

        <!-- Invoice Sold Items Table -->
        <div class="return-table-wrap">
            <table class="return-table" id="invoiceItemsTable">
                <thead>
                    <tr>
                        <th style="width: 44px; text-align: center;"><input type="checkbox" id="selectAllInvoiceItems" onchange="toggleSelectAllInvoiceItems(this.checked)" title="Select All" style="cursor: pointer;"></th>
                        <th style="width: 250px;">Product & Sold Lot</th>
                        <th style="width: 140px;">Sold / Avail Qty</th>
                        <th style="width: 115px;">Return Qty</th>
                        <th style="width: 125px;">Unit Price (LKR)</th>
                        <th style="width: 140px;">Condition</th>
                        <th>Reason</th>
                        <th class="col-right" style="width: 140px;">Line Total (LKR)</th>
                    </tr>
                </thead>
                <tbody id="invoiceItemsTbody">
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94a3b8; padding: 3rem 1rem;">
                            <div style="width: 48px; height: 48px; border-radius: 50%; background: #f1f5f9; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin: 0 auto 10px auto;">
                                <i class="fa-solid fa-receipt"></i>
                            </div>
                            <div style="font-size: 0.92rem; font-weight: 700; color: #475569;">No Invoice Selected</div>
                            <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 4px;">Search customer or invoice number in Step 1 above to load purchased items.</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- STEP 3: SETTLEMENT & FINALIZE -->
    <div class="inv-card" style="margin-bottom: 0.85rem; padding: 1.15rem 1.25rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="return-step-badge">3</span>
                <div>
                    <h3 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #0f172a;">Step 3: Settlement Method & Completion</h3>
                    <p style="margin: 0; font-size: 0.74rem; color: #64748b;">Choose how the return credit is issued to the customer</p>
                </div>
            </div>
        </div>

        <!-- 3 Settlement Choice Cards -->
        <div class="settlement-cards-grid">
            <!-- Card 1: Return Credit Note (Default / Recommended) -->
            <label class="settlement-card selected" id="invoiceModeExchangeLabel">
                <input type="radio" name="invoice_settlement_mode" value="exchange" checked onchange="onInvoiceSettlementModeChange(this.value)">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; padding-right: 28px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <strong style="font-size: 0.92rem; color: #0f172a;">Return Credit Note</strong>
                    </div>
                    <span style="background: #dcfce7; color: #15803d; font-size: 0.66rem; font-weight: 800; padding: 2px 8px; border-radius: 999px; text-transform: uppercase;">
                        Recommended
                    </span>
                </div>
                <div style="font-size: 0.76rem; color: #64748b; line-height: 1.35;">
                    Issues a printable Return Note voucher with barcode. Customer can scan and redeem credit immediately or on future purchases.
                </div>
            </label>

            <!-- Card 2: Financial Refund Payout -->
            <label class="settlement-card" id="invoiceModeRefundLabel">
                <input type="radio" name="invoice_settlement_mode" value="refund" onchange="onInvoiceSettlementModeChange(this.value)">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; padding-right: 28px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                            <i class="fa-solid fa-hand-holding-dollar"></i>
                        </div>
                        <strong style="font-size: 0.92rem; color: #0f172a;">Cash / Bank Refund</strong>
                    </div>
                </div>
                <div style="font-size: 0.76rem; color: #64748b; line-height: 1.35;">
                    Refunds money directly to the customer from the Cash Drawer (1012), Main Safe (1010), or Bank Account.
                </div>
            </label>

            <!-- Card 3: Customer Account Credit -->
            <label class="settlement-card" id="invoiceModeCreditLabel">
                <input type="radio" name="invoice_settlement_mode" value="credit" onchange="onInvoiceSettlementModeChange(this.value)">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; padding-right: 28px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #f3e8ff; color: #7c3aed; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                        <strong style="font-size: 0.92rem; color: #0f172a;">Customer Account Balance</strong>
                    </div>
                </div>
                <div style="font-size: 0.76rem; color: #64748b; line-height: 1.35;">
                    Adds the return value directly into the registered customer's credit ledger balance for billing statements.
                </div>
            </label>
        </div>

        <!-- Optional Financial Refund Settlement Breakdown (Visible ONLY when Payout chosen) -->
        <div id="invoiceRefundBreakdownBox" style="display: none; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 14px; margin-bottom: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <span style="font-size: 11px; font-weight: 800; color: #334155; text-transform: uppercase;">
                    <i class="fa-solid fa-calculator me-1"></i> Refund Account Allocation (COA Double-Entry)
                </span>
                <button type="button" class="inv-btn inv-btn-sm" style="background: #e0f2fe; color: #0369a1; border-color: #bae6fd; font-weight: 700;" onclick="addInvoiceRefundSplitRow()">
                    + Add Account Split
                </button>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                    <thead>
                        <tr style="background: #f8fafc; height: 32px; border-bottom: 1px solid #e2e8f0; font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">
                            <th style="padding: 0 10px; text-align: left;">Payment Account / Method</th>
                            <th style="padding: 0 10px; text-align: right; width: 160px;">Amount (LKR)</th>
                            <th style="padding: 0 10px; text-align: left; width: 220px;">Reference / Notes</th>
                            <th style="padding: 0 6px; text-align: center; width: 36px;"></th>
                        </tr>
                    </thead>
                    <tbody id="invoiceRefundSplitsBody"></tbody>
                </table>
            </div>

            <!-- Allocation Balance Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; background: #f1f5f9; border-radius: 8px; font-size: 12px; font-weight: 700; margin-top: 8px;">
                <span id="invoiceRefundAllocatedText">Allocated: LKR 0.00 / Total Refund: LKR 0.00</span>
                <span id="invoiceRefundDiffBadge" class="prod-badge prod-badge-active" style="background: #dcfce7; color: #15803d; font-size: 11px; padding: 3px 10px;">
                    <i class="fa-solid fa-circle-check me-1"></i> Balanced (100%)
                </span>
            </div>
        </div>

        <!-- Bottom Action Bar (Notes, Total Value, and Finalize Button) -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
            <!-- Notes Input -->
            <div style="position: relative; flex: 1; min-width: 280px; max-width: 480px;">
                <i class="fa-solid fa-comment-dots" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                <input type="text" id="invoiceReturnNotes" class="inv-input" placeholder="Optional return notes or cashier remarks..." 
                    style="width: 100%; height: 42px; border-radius: 10px; border: 1.5px solid #cbd5e1; padding-left: 36px; font-size: 0.88rem;">
            </div>

            <!-- Total Value Pill & Action Buttons -->
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 6px 16px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase;">Total Return Credit:</span>
                    <span id="invoiceReturnTotalVal" style="font-size: 1.35rem; font-weight: 900; color: #16a34a; font-family: monospace;">LKR 0.00</span>
                </div>

                <button type="button" class="inv-btn inv-btn-ghost" onclick="resetInvoiceReturnForm()" 
                    style="height: 42px; min-height: 42px; padding: 0 18px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-weight: 700; color: #475569;">
                    Reset
                </button>
                <button type="button" id="btnSubmitInvoiceReturn" class="inv-btn" onclick="submitInvoiceReturn()"
                    style="height: 42px; min-height: 42px; padding: 0 24px; border-radius: 10px; border: none; background: #16a34a; color: #ffffff; font-weight: 800; font-size: 0.92rem; box-shadow: 0 4px 14px rgba(22, 163, 74, 0.25); cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-receipt"></i> Finalize Return & Issue Credit Note
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- TAB 2: MANUAL / NO-INVOICE PRODUCT RETURN                                 -->
<!-- ========================================================================= -->
<?php if (Auth::hasPermission('returns.no_invoice')): ?>
<div id="panelManualReturn" style="display: none;">
    <!-- STEP 1: CUSTOMER & PRODUCT SEARCH -->
    <div class="inv-card" style="margin-bottom: 0.85rem; padding: 1rem 1.25rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="return-step-badge">1</span>
                <div>
                    <h3 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #0f172a;">Step 1: Customer Account & Product Lookup</h3>
                    <p style="margin: 0; font-size: 0.74rem; color: #64748b;">Select customer account and search product catalog to add return items</p>
                </div>
            </div>
        </div>

        <!-- Top Bar: Customer Selector & Realtime Product Search -->
        <div style="display: grid; grid-template-columns: 280px 1fr; gap: 12px;">
            <!-- Customer Account Selector -->
            <div>
                <label style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 4px;">Customer Account:</label>
                <select id="manualCustomerSelect" class="inv-select" style="font-weight: 700; width: 100%; height: 42px; border-radius: 10px; border: 1.5px solid #cbd5e1;">
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone'] ?? 'Walk-in') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Realtime Product Search Bar with Keyboard Nav -->
            <div style="position: relative;">
                <label style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 4px;">Realtime Product Search:</label>
                <div style="position: relative;">
                    <i class="fa-solid fa-barcode" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1rem;"></i>
                    <input type="text" id="manualProductInput" class="inv-input" placeholder="Type product name, barcode, or SKU..." oninput="onManualProductSearchInput(this.value)" onkeydown="onManualProductSearchKeydown(event)" autocomplete="off" 
                        style="padding-left: 40px; height: 42px; border-radius: 10px; border: 1.5px solid #cbd5e1; width: 100%; font-size: 0.92rem;">
                </div>
                <!-- Autocomplete Dropdown -->
                <div id="manualProductDropdown" class="autocomplete-dropdown"></div>
            </div>
        </div>
    </div>

    <!-- STEP 2: MANUAL RETURN ITEMS TABLE -->
    <div class="inv-card" style="margin-bottom: 0.85rem; padding: 1rem 1.25rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="return-step-badge">2</span>
                <div>
                    <h3 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #0f172a;">Step 2: Configured Return Items</h3>
                    <p style="margin: 0; font-size: 0.74rem; color: #64748b;">Review return quantities, return price (sold price), and item condition</p>
                </div>
            </div>
        </div>

        <!-- Table of Manual Return Items -->
        <div class="return-table-wrap">
            <table class="return-table" id="manualItemsTable">
                <thead>
                    <tr>
                        <th style="width: 240px;">Product & Lot</th>
                        <th style="width: 110px;">Catalog Price</th>
                        <th style="width: 150px;">Return Value (Sold Price)</th>
                        <th style="width: 130px;">Discount Given</th>
                        <th style="width: 85px;">Return Qty</th>
                        <th style="width: 130px;">Condition</th>
                        <th>Reason</th>
                        <th class="col-right" style="width: 130px;">Line Total (LKR)</th>
                        <th class="col-center" style="width: 45px;">Action</th>
                    </tr>
                </thead>
                <tbody id="manualItemsTbody">
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94a3b8; padding: 3rem 1rem;">
                            <div style="width: 48px; height: 48px; border-radius: 50%; background: #f1f5f9; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin: 0 auto 10px auto;">
                                <i class="fa-solid fa-boxes-stacked"></i>
                            </div>
                            <div style="font-size: 0.92rem; font-weight: 700; color: #475569;">No Products Added for Return</div>
                            <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 4px;">Type a product name, barcode, or SKU in Step 1 above to add items.</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- STEP 3: SETTLEMENT & FINALIZE FOR MANUAL RETURN -->
    <div class="inv-card" style="margin-bottom: 0.85rem; padding: 1.15rem 1.25rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="return-step-badge">3</span>
                <div>
                    <h3 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #0f172a;">Step 3: Settlement Method & Completion</h3>
                    <p style="margin: 0; font-size: 0.74rem; color: #64748b;">Choose how the return credit is issued to the customer</p>
                </div>
            </div>
        </div>

        <!-- 3 Settlement Choice Cards -->
        <div class="settlement-cards-grid">
            <!-- Card 1: Return Credit Note -->
            <label class="settlement-card selected" id="manualModeExchangeLabel">
                <input type="radio" name="manual_settlement_mode" value="exchange" checked onchange="onManualSettlementModeChange(this.value)">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; padding-right: 28px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <strong style="font-size: 0.92rem; color: #0f172a;">Return Credit Note</strong>
                    </div>
                    <span style="background: #dcfce7; color: #15803d; font-size: 0.66rem; font-weight: 800; padding: 2px 8px; border-radius: 999px; text-transform: uppercase;">
                        Recommended
                    </span>
                </div>
                <div style="font-size: 0.76rem; color: #64748b; line-height: 1.35;">
                    Issues a printable Return Note voucher with barcode. Customer can scan and redeem credit immediately or on future purchases.
                </div>
            </label>

            <!-- Card 2: Financial Refund Payout -->
            <label class="settlement-card" id="manualModeRefundLabel">
                <input type="radio" name="manual_settlement_mode" value="refund" onchange="onManualSettlementModeChange(this.value)">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; padding-right: 28px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                            <i class="fa-solid fa-hand-holding-dollar"></i>
                        </div>
                        <strong style="font-size: 0.92rem; color: #0f172a;">Cash / Bank Refund</strong>
                    </div>
                </div>
                <div style="font-size: 0.76rem; color: #64748b; line-height: 1.35;">
                    Refunds money directly to the customer from the Cash Drawer (1012), Main Safe (1010), or Bank Account.
                </div>
            </label>

            <!-- Card 3: Customer Account Credit -->
            <label class="settlement-card" id="manualModeCreditLabel">
                <input type="radio" name="manual_settlement_mode" value="credit" onchange="onManualSettlementModeChange(this.value)">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; padding-right: 28px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #f3e8ff; color: #7c3aed; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                        <strong style="font-size: 0.92rem; color: #0f172a;">Customer Account Balance</strong>
                    </div>
                </div>
                <div style="font-size: 0.76rem; color: #64748b; line-height: 1.35;">
                    Adds the return value directly into the registered customer's credit ledger balance for billing statements.
                </div>
            </label>
        </div>

        <!-- Optional Financial Refund Breakdown -->
        <div id="manualRefundBreakdownBox" style="display: none; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 14px; margin-bottom: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <span style="font-size: 11px; font-weight: 800; color: #334155; text-transform: uppercase;">
                    <i class="fa-solid fa-calculator me-1"></i> Refund Account Allocation (COA Double-Entry)
                </span>
                <button type="button" class="inv-btn inv-btn-sm" style="background: #e0f2fe; color: #0369a1; border-color: #bae6fd; font-weight: 700;" onclick="addManualRefundSplitRow()">
                    + Add Account Split
                </button>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                    <thead>
                        <tr style="background: #f8fafc; height: 32px; border-bottom: 1px solid #e2e8f0; font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">
                            <th style="padding: 0 10px; text-align: left;">Payment Account / Method</th>
                            <th style="padding: 0 10px; text-align: right; width: 160px;">Amount (LKR)</th>
                            <th style="padding: 0 10px; text-align: left; width: 220px;">Reference / Notes</th>
                            <th style="padding: 0 6px; text-align: center; width: 36px;"></th>
                        </tr>
                    </thead>
                    <tbody id="manualRefundSplitsBody"></tbody>
                </table>
            </div>

            <!-- Allocation Balance Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; background: #f1f5f9; border-radius: 8px; font-size: 12px; font-weight: 700; margin-top: 8px;">
                <span id="manualRefundAllocatedText">Allocated: LKR 0.00 / Total Refund: LKR 0.00</span>
                <span id="manualRefundDiffBadge" class="prod-badge prod-badge-active" style="background: #dcfce7; color: #15803d; font-size: 11px; padding: 3px 10px;">
                    <i class="fa-solid fa-circle-check me-1"></i> Balanced (100%)
                </span>
            </div>
        </div>

        <!-- Bottom Action Bar (Notes, Total Value, and Finalize Button) -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
            <!-- Notes Input -->
            <div style="position: relative; flex: 1; min-width: 280px; max-width: 480px;">
                <i class="fa-solid fa-comment-dots" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                <input type="text" id="manualReturnNotes" class="inv-input" placeholder="Optional return notes or cashier remarks..." 
                    style="width: 100%; height: 42px; border-radius: 10px; border: 1.5px solid #cbd5e1; padding-left: 36px; font-size: 0.88rem;">
            </div>

            <!-- Total Value Pill & Action Buttons -->
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 6px 16px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase;">Total Return Credit:</span>
                    <span id="manualReturnTotalVal" style="font-size: 1.35rem; font-weight: 900; color: #16a34a; font-family: monospace;">LKR 0.00</span>
                </div>

                <button type="button" class="inv-btn inv-btn-ghost" onclick="resetManualForm()" 
                    style="height: 42px; min-height: 42px; padding: 0 18px; border-radius: 10px; border: 1.5px solid #cbd5e1; font-weight: 700; color: #475569;">
                    Reset
                </button>
                <button type="button" id="btnSubmitManualReturn" class="inv-btn" onclick="submitManualReturn()"
                    style="height: 42px; min-height: 42px; padding: 0 24px; border-radius: 10px; border: none; background: #16a34a; color: #ffffff; font-weight: 800; font-size: 0.92rem; box-shadow: 0 4px 14px rgba(22, 163, 74, 0.25); cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-receipt"></i> Finalize Return & Issue Credit Note
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ========================================================================= -->
<!-- TAB 3: RETURNS HISTORY LOG                                                -->
<!-- ========================================================================= -->
<div id="panelHistory" style="display: none;">
    <div class="inv-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Filter:</span>
                <select id="filterReturnType" class="inv-select" onchange="applyReturnTypeFilter(this.value)" style="height: 34px; min-height: 34px; padding: 0 12px; border-radius: 999px; font-size: 12px; font-weight: 700;">
                    <option value="" <?= empty($typeFilter) ? 'selected' : '' ?>>All Return Types</option>
                    <option value="return_only" <?= ($typeFilter === 'return_only') ? 'selected' : '' ?>>Return Only</option>
                    <option value="exchange" <?= ($typeFilter === 'exchange') ? 'selected' : '' ?>>Exchange</option>
                </select>
            </div>
            <?php if (!empty($search) || !empty($typeFilter)): ?>
                <button type="button" onclick="clearReturnsFilters()" class="inv-btn inv-btn-ghost" style="height: 34px; color: #dc2626; border-color: #fecaca; background: #fef2f2;"><i class="fa-solid fa-rotate-left me-1"></i> Reset Filters</button>
            <?php endif; ?>
        </div>

        <div class="return-table-wrap">
            <table class="return-table" id="returnsTable">
                <thead>
                    <tr>
                        <th style="width: 120px;">Return No</th>
                        <th style="width: 140px;">Date & Time</th>
                        <th style="width: 140px;">Original Invoice</th>
                        <th>Customer</th>
                        <th class="col-right" style="width: 150px;">Return Total (LKR)</th>
                        <th>Processed By</th>
                        <th class="col-center" style="width: 110px;">Action</th>
                    </tr>
                </thead>
                <tbody id="returnsTableBody">
                    <?php if (empty($returnsList)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem;">No sales returns logged yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($returnsList as $r): ?>
                            <tr class="return-row" onclick="viewReturnDetails(<?= (int)$r['id'] ?>)" style="cursor: pointer;" title="Click row to view return details">
                                <td><strong style="color: #0f172a; font-family: monospace; font-size: 13px;"><?= htmlspecialchars($r['return_no']) ?></strong></td>
                                <td style="color: #64748b; font-size: 12px;"><?= date('Y-m-d H:i', strtotime($r['created_at'])) ?></td>
                                <td><span class="inv-code-pill"><?= htmlspecialchars($r['original_invoice_no'] ?? 'NO-INVOICE') ?></span></td>
                                <td><strong><?= htmlspecialchars($r['customer_name'] ?? 'Walk-in') ?></strong></td>
                                <td class="col-right"><strong style="color: #16a34a; font-family: monospace;"><?= number_format((float)$r['total_return_amount'], 2) ?></strong></td>
                                <td style="font-size: 12px; color: #475569;"><?= htmlspecialchars($r['created_by_name']) ?></td>
                                <td class="col-center">
                                    <div style="display: flex; gap: 4px; justify-content: center;">
                                        <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="color: #4f46e5; border-color: #c7d2fe; background: #eef2ff;" onclick="event.stopPropagation(); window.open('credit_note_receipt.php?return_id=<?= (int)$r['id'] ?>&reprint=1', '_blank', 'width=420,height=680');" title="Print/Reprint Return Credit Note">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                            Print Note
                                        </button>
                                        <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" onclick="event.stopPropagation(); viewReturnDetails(<?= (int)$r['id'] ?>);">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            Details
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="noReturnSearchResultsRow" style="display: none;">
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem;">
                                No matching sales return records found. Try refining your search query or pressing Enter for full database lookup.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Table Footer with Standard Pagination & Limits (Rule 6 & 24) -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; flex-wrap: wrap; gap: 10px; font-size: 12px; color: #64748b;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span>Showing <strong><?= count($returnsList) ?></strong> of <strong><?= (int)($totalItems ?? count($returnsList)) ?></strong> records</span>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #94a3b8;">Per Page:</span>
                    <select id="returnsLimitSelect" onchange="changeReturnsLimit(this.value)" class="inv-select" style="height: 28px !important; min-height: 28px !important; padding: 0 8px !important; font-size: 11px !important; border-radius: 6px;">
                        <option value="25" <?= ($limit === 25) ? 'selected' : '' ?>>25</option>
                        <option value="50" <?= ($limit === 50) ? 'selected' : '' ?>>50</option>
                        <option value="75" <?= ($limit === 75) ? 'selected' : '' ?>>75</option>
                        <option value="100" <?= ($limit === 100) ? 'selected' : '' ?>>100</option>
                        <option value="500" <?= ($limit === 500) ? 'selected' : '' ?>>500</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 4px;">
                <?php
                $prevPage = max(1, $page - 1);
                $nextPage = min($totalPages, $page + 1);
                ?>
                <a href="returns.php?tab=history&page=1&limit=<?= $limit ?>&return_type=<?= urlencode($typeFilter) ?>&search=<?= urlencode($search) ?>" class="inv-btn inv-btn-sm <?= ($page <= 1) ? 'inv-btn-ghost' : 'inv-btn-ghost' ?>" style="<?= ($page <= 1) ? 'pointer-events: none; opacity: 0.5;' : '' ?>" title="First Page">&laquo;</a>
                <a href="returns.php?tab=history&page=<?= $prevPage ?>&limit=<?= $limit ?>&return_type=<?= urlencode($typeFilter) ?>&search=<?= urlencode($search) ?>" class="inv-btn inv-btn-sm inv-btn-ghost" style="<?= ($page <= 1) ? 'pointer-events: none; opacity: 0.5;' : '' ?>" title="Previous Page">&lsaquo;</a>
                
                <span style="padding: 0 8px; font-weight: 700; color: #0f172a;">Page <?= $page ?> of <?= max(1, $totalPages) ?></span>

                <a href="returns.php?tab=history&page=<?= $nextPage ?>&limit=<?= $limit ?>&return_type=<?= urlencode($typeFilter) ?>&search=<?= urlencode($search) ?>" class="inv-btn inv-btn-sm inv-btn-ghost" style="<?= ($page >= $totalPages) ? 'pointer-events: none; opacity: 0.5;' : '' ?>" title="Next Page">&rsaquo;</a>
                <a href="returns.php?tab=history&page=<?= $totalPages ?>&limit=<?= $limit ?>&return_type=<?= urlencode($typeFilter) ?>&search=<?= urlencode($search) ?>" class="inv-btn inv-btn-sm inv-btn-ghost" style="<?= ($page >= $totalPages) ? 'pointer-events: none; opacity: 0.5;' : '' ?>" title="Last Page">&raquo;</a>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- TAB 4: RETURN CREDIT NOTES (Store Credit Notes & Redemptions)              -->
<!-- ========================================================================= -->
<div id="panelCreditNotes" style="display: none;">
    <div class="inv-card">
        <!-- Filter Controls (Rule 3) -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Status:</span>
                <select id="filterCreditNoteStatus" class="inv-select" onchange="loadCreditNotes(1)" style="height: 34px; min-height: 34px; padding: 0 12px; border-radius: 999px; font-size: 12px; font-weight: 700;">
                    <option value="">All Statuses</option>
                    <option value="available">Available (Unused)</option>
                    <option value="partially_redeemed">Partially Redeemed</option>
                    <option value="fully_redeemed">Fully Redeemed</option>
                    <option value="cancelled">Cancelled</option>
                </select>

                <button type="button" onclick="resetCreditNoteFilters()" class="inv-btn inv-btn-ghost" style="height: 34px; color: #dc2626; border-color: #fecaca; background: #fef2f2;"><i class="fa-solid fa-rotate-left me-1"></i> Reset Filters</button>
            </div>
            
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" class="inv-btn inv-btn-ghost" onclick="loadCreditNotes(creditNoteCurrentPage)" title="Refresh Credit Notes list">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
                    Refresh
                </button>
            </div>
        </div>

        <!-- Table System (Rule 2, 14, 24) -->
        <div class="return-table-wrap">
            <table class="return-table" id="creditNotesTable">
                <thead>
                    <tr>
                        <th style="width: 140px;">Credit Note #</th>
                        <th style="width: 130px;">Date & Time</th>
                        <th>Customer</th>
                        <th style="width: 130px;">Original Invoice</th>
                        <th class="col-right" style="width: 130px;">Initial (LKR)</th>
                        <th class="col-right" style="width: 130px;">Redeemed (LKR)</th>
                        <th class="col-right" style="width: 140px;">Remaining (LKR)</th>
                        <th class="col-center" style="width: 130px;">Status</th>
                        <th class="col-center" style="width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="creditNotesTableBody">
                    <tr>
                        <td colspan="9" style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem;">
                            Loading customer credit notes...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Table Footer with Standard Pagination & Limits (Rule 6 & 24) -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; flex-wrap: wrap; gap: 10px; font-size: 12px; color: #64748b;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span id="creditNotePaginationCount">Showing <strong>0</strong> of <strong>0</strong> records</span>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #94a3b8;">Per Page:</span>
                    <select id="creditNoteLimitSelect" onchange="changeCreditNotesLimit(this.value)" class="inv-select" style="height: 28px !important; min-height: 28px !important; padding: 0 8px !important; font-size: 11px !important; border-radius: 6px;">
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="75">75</option>
                        <option value="100">100</option>
                        <option value="500">500</option>
                    </select>
                </div>
            </div>

            <div id="creditNotePaginationNav" style="display: flex; align-items: center; gap: 4px;">
                <!-- Dynamic pagination buttons -->
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: CREDIT NOTE REDEMPTION HISTORY MODAL                                -->
<!-- ========================================================================= -->
<div id="creditNoteDetailsModal" class="modal-overlay">
    <div class="modal-content" style="max-width: 680px; border-radius: 16px; padding: 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 14px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-size: 10px; font-weight: 800; color: #4f46e5; text-transform: uppercase; letter-spacing: 0.05em;">CUSTOMER CREDIT NOTE</span>
                <h3 id="modalCreditNoteNo" style="margin: 0; font-size: 16px; font-weight: 800; color: #0f172a; font-family: monospace;">RET-0000</h3>
            </div>
            <button type="button" onclick="closeCreditNoteDetailsModal()" style="background: none; border: none; font-size: 22px; cursor: pointer; color: #94a3b8;">&times;</button>
        </div>
        <div id="modalCreditNoteBody">Loading details...</div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: LOT & RETURN VALUE CONFIGURATION (Requirement 2 & Sold Price Upgrade) -->
<!-- ========================================================================= -->
<div id="lotSelectionModal" class="modal-overlay">
    <div class="modal-content" style="max-width: 620px; border-radius: 16px; padding: 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 12px;">
            <div>
                <span style="font-size: 10px; font-weight: 800; color: #2563eb; text-transform: uppercase; letter-spacing: 0.05em;">MANUAL RETURN — CONFIGURE ITEM & RETURN VALUE</span>
                <h3 id="lotModalProductName" style="margin: 2px 0 0 0; font-size: 15.5px; font-weight: 800; color: #0f172a;">Product Name</h3>
            </div>
            <button type="button" onclick="closeLotModal()" style="background: none; border: none; font-size: 22px; cursor: pointer; color: #94a3b8; line-height: 1;">&times;</button>
        </div>

        <!-- 1. Lot Selection -->
        <div style="margin-bottom: 12px;">
            <div style="font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">
                1. Select Inventory Batch / Lot:
            </div>
            <div id="lotModalList" style="display: flex; flex-direction: column; gap: 6px; max-height: 140px; overflow-y: auto;">
                <!-- Dynamic Lot Rows -->
            </div>
        </div>

        <!-- 2. Return Value / Sold Price Section -->
        <div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 12px 14px; margin-bottom: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <span style="font-size: 11px; font-weight: 800; color: #0f172a; text-transform: uppercase;">
                    2. Return Value / Sold Price:
                </span>
                <span style="font-size: 11.5px; color: #64748b;">
                    Catalog Selling Price: <strong id="lotModalCatalogPrice" style="color: #0f172a; font-family: monospace;">LKR 0.00</strong>
                </span>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px;">
                <div>
                    <label style="font-size: 10px; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 3px;">
                        Return Unit Price (LKR) *
                    </label>
                    <input type="number" step="0.01" min="0" id="modalReturnUnitPrice" class="inv-input" style="font-size: 1.15rem; font-weight: 800; font-family: monospace; height: 38px; width: 100%; box-sizing: border-box;" oninput="onModalReturnPriceInput(this.value)" onkeydown="onModalReturnKeydown(event)">
                </div>
                <div>
                    <label style="font-size: 10px; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 3px;">
                        Discount Given at Sale (%)
                    </label>
                    <input type="number" step="0.1" min="0" max="100" id="modalReturnDiscountPct" class="inv-input" style="font-size: 1.15rem; font-weight: 800; font-family: monospace; color: #c2410c; height: 38px; width: 100%; box-sizing: border-box;" placeholder="0%" oninput="onModalReturnDiscountInput(this.value)" onkeydown="onModalReturnKeydown(event)">
                </div>
            </div>

            <!-- Quick Discount Buttons -->
            <div style="display: flex; align-items: center; gap: 5px; flex-wrap: wrap; margin-bottom: 10px;">
                <span style="font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase;">Discount Shortcuts:</span>
                <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="height: 24px; padding: 0 7px; font-size: 11px;" onclick="applyModalDiscountPreset(0)">Full Price (0%)</button>
                <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="height: 24px; padding: 0 7px; font-size: 11px;" onclick="applyModalDiscountPreset(5)">5% Off</button>
                <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="height: 24px; padding: 0 7px; font-size: 11px;" onclick="applyModalDiscountPreset(10)">10% Off</button>
                <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="height: 24px; padding: 0 7px; font-size: 11px;" onclick="applyModalDiscountPreset(15)">15% Off</button>
                <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="height: 24px; padding: 0 7px; font-size: 11px;" onclick="applyModalDiscountPreset(20)">20% Off</button>
                <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="height: 24px; padding: 0 7px; font-size: 11px;" onclick="applyModalDiscountPreset(25)">25% Off</button>
            </div>

            <!-- Return Quantity & Condition -->
            <div style="display: grid; grid-template-columns: 110px 1fr; gap: 10px;">
                <div>
                    <label style="font-size: 10px; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 3px;">
                        Return Qty
                    </label>
                    <input type="number" step="1" min="1" value="1" id="modalReturnQty" class="inv-input" style="font-size: 1.1rem; font-weight: 800; font-family: monospace; text-align: center; height: 34px; width: 100%; box-sizing: border-box;" oninput="updateModalCalculations()" onkeydown="onModalReturnKeydown(event)">
                </div>
                <div>
                    <label style="font-size: 10px; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 3px;">
                        Condition
                    </label>
                    <select id="modalReturnCondition" class="inv-select" style="height: 34px; width: 100%; font-weight: 700;">
                        <option value="good">Good Condition (Restock)</option>
                        <option value="damaged">Damaged / Defective (Loss)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Footer / Action -->
        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e2e8f0; padding-top: 10px;">
            <div>
                <span style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase;">Total Return Value:</span>
                <div id="modalReturnTotalBanner" style="font-size: 1.25rem; font-weight: 800; color: #16a34a; font-family: monospace;">LKR 0.00</div>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="inv-btn inv-btn-ghost" onclick="closeLotModal()">Cancel</button>
                <button type="button" id="btnConfirmLotWithPrice" class="inv-btn inv-btn-primary" onclick="confirmLotSelectionWithPrice()" style="font-weight: 800;">
                    ✓ Add Item to Return
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: RETURN DETAILS VIEW                                                -->
<!-- ========================================================================= -->
<div id="returnDetailsModal" class="modal-overlay">
    <div class="modal-content">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 14px;">
            <h3 id="modalReturnTitle" style="margin: 0; font-size: 16px; font-weight: 800; color: #0f172a;">Return Details</h3>
            <button type="button" onclick="closeReturnDetailsModal()" style="background: none; border: none; font-size: 20px; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <div id="modalReturnBody">Loading return record details...</div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- JAVASCRIPT SYSTEM ENGINE                                                  -->
<!-- ========================================================================= -->
<script>
    // Global State
    let activeInvoiceSale = null;
    let invoiceReturnCart = [];
    let invoiceRefundSplits = [];

    let manualReturnCart = [];
    let manualRefundSplits = [];
    let currentSelectedProductForLots = null;
    let currentSelectedLotIndex = 0;

    let omniSearchDebounceTimer = null;
    let manualSearchDebounceTimer = null;
    let omniActiveItemIndex = -1;
    let manualActiveItemIndex = -1;

    // Helper functions
    function round2(num) {
        return Math.round((parseFloat(num) || 0) * 100) / 100;
    }

    function esc(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Switch Tabs
    let currentActiveTab = 'invoice_return';
    let creditNoteCurrentPage = 1;
    let creditNoteLimit = 25;
    let creditNoteSearchQuery = '';

    function switchTab(tab) {
        currentActiveTab = tab;
        document.getElementById('tabInvoiceReturnBtn')?.classList.toggle('active', tab === 'invoice_return');
        document.getElementById('tabManualReturnBtn')?.classList.toggle('active', tab === 'manual_return');
        document.getElementById('tabHistoryBtn')?.classList.toggle('active', tab === 'history');
        document.getElementById('tabCreditNotesBtn')?.classList.toggle('active', tab === 'credit_notes');

        if (document.getElementById('panelInvoiceReturn')) document.getElementById('panelInvoiceReturn').style.display = (tab === 'invoice_return') ? 'block' : 'none';
        if (document.getElementById('panelManualReturn')) document.getElementById('panelManualReturn').style.display = (tab === 'manual_return') ? 'block' : 'none';
        if (document.getElementById('panelHistory')) document.getElementById('panelHistory').style.display = (tab === 'history') ? 'block' : 'none';
        if (document.getElementById('panelCreditNotes')) document.getElementById('panelCreditNotes').style.display = (tab === 'credit_notes') ? 'block' : 'none';

        if (tab === 'credit_notes') {
            loadCreditNotes(creditNoteCurrentPage);
        }
    }

    // Initial check for URL tab parameter and search hook
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('tab') === 'credit_notes') {
            switchTab('credit_notes');
        } else if (urlParams.get('tab') === 'history') {
            switchTab('history');
        }

        // Initialize COA Searchable selects if available
        if (window.CurtissSearchableSelect) {
            const manualCust = document.getElementById('manualCustomerSelect');
            if (manualCust) CurtissSearchableSelect.attach(manualCust);

            const filterType = document.getElementById('filterReturnType');
            if (filterType) CurtissSearchableSelect.attach(filterType);

            const filterCnStatus = document.getElementById('filterCreditNoteStatus');
            if (filterCnStatus) CurtissSearchableSelect.attach(filterCnStatus);
        }

        // Register Real-time Search Hook on Floating Bottom Nav Bar (Rule 4)
        function registerBottomSearch() {
            if (window.CurtissNav && typeof window.CurtissNav.enablePageSearch === 'function') {
                window.CurtissNav.enablePageSearch({
                    placeholder: 'Search return no, invoice, customer, cashier, amount...',
                    initialValue: <?= json_encode($search ?? '') ?>,
                    onSearch: function(query) {
                        if (currentActiveTab === 'credit_notes') {
                            creditNoteSearchQuery = query;
                            debounceCreditNoteSearch();
                            return;
                        }
                        const historyTab = document.getElementById('panelHistory');
                        if (historyTab && historyTab.style.display === 'none' && query.trim()) {
                            switchTab('history');
                        }
                        filterReturnsTableRealtime(query);
                    },
                    onEnter: function(query) {
                        if (currentActiveTab === 'credit_notes') {
                            creditNoteSearchQuery = query;
                            loadCreditNotes(1);
                            return;
                        }
                        const url = new URL(window.location.href);
                        url.searchParams.set('tab', 'history');
                        if (query && query.trim()) {
                            url.searchParams.set('search', query.trim());
                        } else {
                            url.searchParams.delete('search');
                        }
                        url.searchParams.set('page', '1');
                        window.location.href = url.toString();
                    }
                });
            } else {
                setTimeout(registerBottomSearch, 40);
            }
        }
        registerBottomSearch();

        // Close dropdowns when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#omniSearchInput') && !e.target.closest('#omniSearchResults')) {
                document.getElementById('omniSearchResults').style.display = 'none';
            }
            if (!e.target.closest('#manualProductInput') && !e.target.closest('#manualProductDropdown')) {
                document.getElementById('manualProductDropdown').style.display = 'none';
            }
        });
    });

    function filterReturnsTableRealtime(query) {
        const q = (query || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#returnsTableBody tr.return-row');
        let visibleCount = 0;

        rows.forEach(tr => {
            // Exclude action column buttons/text so typing 'details' or 'view' does not match every row
            const dataCells = Array.from(tr.querySelectorAll('td:not(.col-center:last-child)'));
            const rowText = dataCells.map(td => td.textContent).join(' ').toLowerCase();

            const match = !q || rowText.includes(q);

            if (match) {
                tr.style.display = '';
                visibleCount++;
            } else {
                tr.style.display = 'none';
            }
        });

        const noRow = document.getElementById('noReturnSearchResultsRow');
        if (noRow) {
            noRow.style.display = (visibleCount === 0 && rows.length > 0 && q) ? '' : 'none';
        }
    }

    function changeReturnsLimit(limitVal) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', 'history');
        url.searchParams.set('limit', limitVal);
        url.searchParams.set('page', '1');
        window.location.href = url.toString();
    }

    function applyReturnTypeFilter(typeVal) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', 'history');
        if (typeVal) {
            url.searchParams.set('return_type', typeVal);
        } else {
            url.searchParams.delete('return_type');
        }
        url.searchParams.set('page', '1');
        window.location.href = url.toString();
    }

    function clearReturnsFilters() {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', 'history');
        url.searchParams.delete('search');
        url.searchParams.delete('return_type');
        url.searchParams.set('page', '1');
        window.location.href = url.toString();
    }

    function getCOAPaymentMethodOptions(selectedKey) {
        let html = '';
        const methods = [
            { key: 'cash_drawer', label: 'Cash Drawer (POS Register)' },
            { key: 'cash_in_hand', label: 'Cash in Hand (Main Safe)' },
            { key: 'petty_cash', label: 'Petty Cash Account' }
        ];

        if (window.returnBankAccounts && window.returnBankAccounts.length > 0) {
            window.returnBankAccounts.forEach(b => {
                methods.push({
                    key: `Bank:${b.id}`,
                    label: `Bank Transfer: ${b.bank_name} - ${b.account_name} (${b.account_number})`
                });
            });
        }

        methods.push({ key: 'cheque', label: 'Cheque Refund' });
        methods.push({ key: 'credit', label: 'Customer Credit Balance' });
        methods.push({ key: 'voucher', label: 'Issue Replacement Gift Voucher' });

        methods.forEach(m => {
            const sel = (m.key === selectedKey) ? 'selected' : '';
            html += `<option value="${m.key}" ${sel}>${m.label}</option>`;
        });

        return html;
    }


    /* =========================================================================
     * SECTION 1: INVOICE & CUSTOMER OMNI-SEARCH (Requirement 1)
     * ========================================================================= */
    function onOmniSearchInput(val) {
        clearTimeout(omniSearchDebounceTimer);
        const q = val.trim();
        const drop = document.getElementById('omniSearchResults');

        if (!q || q.length < 1) {
            drop.style.display = 'none';
            drop.innerHTML = '';
            return;
        }

        omniSearchDebounceTimer = setTimeout(async () => {
            try {
                const res = await fetch(`returns_api.php?action=search_sales_or_customers&query=${encodeURIComponent(q)}`);
                const data = await res.json();

                if (!data.success) return;

                const invoices = data.invoices || [];
                const customers = data.customers || [];

                if (invoices.length === 0 && customers.length === 0) {
                    drop.innerHTML = '<div style="padding: 10px 14px; color: #94a3b8; font-size: 12px;">No matching invoices or customers found.</div>';
                    drop.style.display = 'block';
                    return;
                }

                let html = '';

                // Matching Customers Header
                if (customers.length > 0) {
                    html += '<div style="padding: 6px 10px; background: #f8fafc; font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase;">Matching Customers</div>';
                    customers.forEach(c => {
                        html += `
                            <div class="autocomplete-item omni-item" onclick="loadCustomerInvoices(${c.id}, '${esc(c.name)}', '${esc(c.phone)}')">
                                <div>
                                    <strong style="color: #0f172a;">${esc(c.name)}</strong>
                                    <span style="color: #64748b; font-size: 11px; margin-left: 6px;">(${esc(c.phone || 'No Phone')})</span>
                                    <span class="inv-code-pill" style="margin-left: 6px;">${esc(c.customer_code || ('#' + c.id))}</span>
                                </div>
                                <div>
                                    <span style="font-size: 11px; color: #2563eb; font-weight: 700;">${c.total_invoices} Invoices</span>
                                    <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="margin-left: 8px;">View Invoices →</button>
                                </div>
                            </div>
                        `;
                    });
                }

                // Matching Invoices Header
                if (invoices.length > 0) {
                    html += '<div style="padding: 6px 10px; background: #f8fafc; font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase;">Completed Invoices</div>';
                    invoices.forEach(inv => {
                        html += `
                            <div class="autocomplete-item omni-item" onclick="selectInvoiceForReturn('${esc(inv.invoice_no)}')">
                                <div>
                                    <strong style="color: #0f172a; font-family: monospace; font-size: 13px;">${esc(inv.invoice_no)}</strong>
                                    <span style="color: #64748b; font-size: 11px; margin-left: 8px;">${esc(inv.created_at)}</span>
                                    <div style="font-size: 11px; color: #334155; margin-top: 2px;">
                                        Customer: <strong>${esc(inv.customer_name)}</strong> ${inv.customer_phone ? '(' + esc(inv.customer_phone) + ')' : ''}
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <strong style="color: #16a34a; font-family: monospace; font-size: 13px;">LKR ${parseFloat(inv.total_amount).toLocaleString('en-US', {minimumFractionDigits:2})}</strong>
                                    <div style="margin-top: 3px;">
                                        <button type="button" class="inv-btn inv-btn-primary inv-btn-sm">Select Invoice →</button>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                }

                drop.innerHTML = html;
                drop.style.display = 'block';
                omniActiveItemIndex = -1;

            } catch (err) {
                console.error(err);
            }
        }, 220);
    }

    function onOmniSearchKeydown(e) {
        const drop = document.getElementById('omniSearchResults');
        if (drop.style.display === 'none') return;

        const items = drop.querySelectorAll('.omni-item');
        if (!items.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            omniActiveItemIndex = (omniActiveItemIndex + 1) % items.length;
            highlightOmniItem(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            omniActiveItemIndex = (omniActiveItemIndex - 1 + items.length) % items.length;
            highlightOmniItem(items);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (omniActiveItemIndex >= 0 && items[omniActiveItemIndex]) {
                items[omniActiveItemIndex].click();
            } else if (items.length === 1) {
                items[0].click();
            }
        } else if (e.key === 'Escape') {
            drop.style.display = 'none';
        }
    }

    function highlightOmniItem(items) {
        items.forEach((item, idx) => {
            item.classList.toggle('active', idx === omniActiveItemIndex);
            if (idx === omniActiveItemIndex) item.scrollIntoView({ block: 'nearest' });
        });
    }

    function clearOmniSearch() {
        document.getElementById('omniSearchInput').value = '';
        document.getElementById('omniSearchResults').style.display = 'none';
    }

    async function loadCustomerInvoices(customerId, custName, custPhone) {
        const drop = document.getElementById('omniSearchResults');
        drop.innerHTML = '<div style="padding: 12px; text-align: center; color: #64748b;">Loading invoices for ' + esc(custName) + '...</div>';

        try {
            const res = await fetch(`returns_api.php?action=get_customer_invoices&customer_id=${customerId}`);
            const data = await res.json();

            if (!data.success || !data.invoices || !data.invoices.length) {
                drop.innerHTML = `<div style="padding: 12px; text-align: center; color: #94a3b8;">No completed invoices found for ${esc(custName)}.</div>`;
                return;
            }

            let html = `
                <div style="padding: 8px 12px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 800; color: #0f172a;">${esc(custName)}'s Invoices (${data.invoices.length})</span>
                    <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" onclick="onOmniSearchInput(document.getElementById('omniSearchInput').value)">Back</button>
                </div>
            `;

            data.invoices.forEach(inv => {
                html += `
                    <div class="autocomplete-item omni-item" onclick="selectInvoiceForReturn('${esc(inv.invoice_no)}')">
                        <div>
                            <strong style="color: #0f172a; font-family: monospace; font-size: 13px;">${esc(inv.invoice_no)}</strong>
                            <span style="color: #64748b; font-size: 11px; margin-left: 8px;">${esc(inv.created_at)}</span>
                            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Items: ${inv.item_count} items</div>
                        </div>
                        <div style="text-align: right;">
                            <strong style="color: #16a34a; font-family: monospace; font-size: 13px;">LKR ${parseFloat(inv.total_amount).toLocaleString('en-US', {minimumFractionDigits:2})}</strong>
                            <div style="margin-top: 3px;">
                                <button type="button" class="inv-btn inv-btn-primary inv-btn-sm">Select Invoice →</button>
                            </div>
                        </div>
                    </div>
                `;
            });

            drop.innerHTML = html;
            drop.style.display = 'block';

        } catch (e) {
            console.error(e);
        }
    }

    async function selectInvoiceForReturn(invoiceNo) {
        document.getElementById('omniSearchResults').style.display = 'none';

        try {
            const res = await fetch(`returns_api.php?action=search_invoice&invoice_no=${encodeURIComponent(invoiceNo)}`);
            const data = await res.json();

            if (!data.success) {
                alert(data.message || 'Invoice not found.');
                return;
            }

            activeInvoiceSale = data.sale;

            // Populate banner
            document.getElementById('bannerInvoiceNo').textContent = '#' + activeInvoiceSale.invoice_no;
            document.getElementById('bannerCustomerName').textContent = activeInvoiceSale.customer_name + (activeInvoiceSale.customer_phone ? ' (' + activeInvoiceSale.customer_phone + ')' : '');
            document.getElementById('bannerInvoiceDate').textContent = activeInvoiceSale.created_at;
            document.getElementById('bannerInvoiceTotal').textContent = 'LKR ' + parseFloat(activeInvoiceSale.total_amount).toLocaleString('en-US', {minimumFractionDigits:2});
            document.getElementById('selectedInvoiceBanner').style.display = 'flex';

            // Populate Cart items from invoice
            invoiceReturnCart = (activeInvoiceSale.items || []).map(item => ({
                sale_item_id: item.id,
                product_id: item.product_id,
                product_name: item.product_name,
                lot_id: item.lot_id,
                lot_number: item.lot_number,
                sold_qty: Math.round(parseFloat(item.quantity) || 0),
                available_qty: Math.round(parseFloat(item.available_return_qty) || 0),
                return_qty: 0,
                unit_price: parseFloat(item.unit_price) || 0,
                cost_price: parseFloat(item.unit_cost) || 0,
                item_condition: 'good',
                reason: 'Customer Return'
            }));

            // Reset settlement mode to default Exchange (No refund)
            document.querySelector('input[name="invoice_settlement_mode"][value="exchange"]').checked = true;
            onInvoiceSettlementModeChange('exchange');

            renderInvoiceReturnTable();

        } catch (e) {
            alert('Error loading invoice: ' + e.message);
        }
    }

    function clearSelectedInvoice() {
        activeInvoiceSale = null;
        invoiceReturnCart = [];
        document.getElementById('selectedInvoiceBanner').style.display = 'none';
        document.getElementById('invoiceItemsTbody').innerHTML = `
            <tr>
                <td colspan="8" style="text-align: center; color: #94a3b8; padding: 3rem 1rem;">
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: #f1f5f9; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin: 0 auto 10px auto;">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <div style="font-size: 0.92rem; font-weight: 700; color: #475569;">No Invoice Selected</div>
                    <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 4px;">Search customer or invoice number in Step 1 above to load purchased items.</div>
                </td>
            </tr>`;
        updateInvoiceTotals();
    }

    function toggleInvoiceItemSelection(idx, isChecked) {
        if (!invoiceReturnCart[idx]) return;
        invoiceReturnCart[idx].selected = isChecked;
        if (isChecked && invoiceReturnCart[idx].return_qty <= 0) {
            invoiceReturnCart[idx].return_qty = Math.min(1, invoiceReturnCart[idx].available_qty);
        } else if (!isChecked) {
            invoiceReturnCart[idx].return_qty = 0;
        }
        renderInvoiceReturnTable();
    }

    function toggleSelectAllInvoiceItems(isChecked) {
        invoiceReturnCart.forEach(item => {
            if (item.available_qty > 0) {
                item.selected = isChecked;
                item.return_qty = isChecked ? Math.min(1, item.available_qty) : 0;
            }
        });
        renderInvoiceReturnTable();
    }

    function renderInvoiceReturnTable() {
        const tbody = document.getElementById('invoiceItemsTbody');
        if (!invoiceReturnCart.length) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem;">No items found on this invoice.</td></tr>';
            updateInvoiceTotals();
            return;
        }

        let html = '';
        invoiceReturnCart.forEach((item, idx) => {
            const lineTotal = item.return_qty * item.unit_price;
            const isFullyReturned = (item.available_qty <= 0);
            const isRowSelected = (item.selected || item.return_qty > 0);

            html += `
                <tr style="${isRowSelected ? 'background: #f0fdf4;' : ''}">
                    <td class="col-center">
                        <input type="checkbox" class="item-select-checkbox" data-idx="${idx}" ${isRowSelected ? 'checked' : ''} ${isFullyReturned ? 'disabled' : ''} onchange="toggleInvoiceItemSelection(${idx}, this.checked)" style="cursor: pointer;">
                    </td>
                    <td>
                        <strong style="color: #0f172a;">${esc(item.product_name)}</strong><br>
                        <span class="inv-code-pill" style="margin-top: 2px; display: inline-block; background: #e0f2fe; color: #0369a1; border-color: #bae6fd;">Sold Lot: ${esc(item.lot_number)}</span>
                    </td>
                    <td style="font-size: 12px; color: #475569;">
                        ${isFullyReturned ? `
                            <span class="prod-badge" style="background: #fee2e2; color: #b91c1c;">Returned (${item.sold_qty})</span>
                        ` : `
                            <strong>${item.sold_qty}</strong> sold / <strong style="color: #16a34a;">${item.available_qty}</strong> avail
                        `}
                    </td>
                    <td>
                        <input type="number" step="1" min="0" max="${item.available_qty}" class="inv-input inv-input-sm qty-input" style="width: 85px; font-weight: 800; font-family: monospace;" value="${item.return_qty > 0 ? parseInt(item.return_qty, 10) : ''}" placeholder="0" ${isFullyReturned ? 'disabled' : ''} oninput="updateInvoiceReturnQty(${idx}, this.value)">
                    </td>
                    <td>
                        <span style="font-weight: 700; font-family: monospace;">LKR ${item.unit_price.toFixed(2)}</span>
                    </td>
                    <td>
                        <select class="inv-select inv-input-sm" style="width: 125px; font-weight: 700;" onchange="invoiceReturnCart[${idx}].item_condition = this.value">
                            <option value="good" ${item.item_condition === 'good' ? 'selected' : ''}>Good (Restock)</option>
                            <option value="damaged" ${item.item_condition === 'damaged' ? 'selected' : ''}>Damaged (Loss)</option>
                        </select>
                    </td>
                    <td>
                        <input type="text" class="inv-input inv-input-sm" value="${esc(item.reason)}" placeholder="Return reason..." oninput="invoiceReturnCart[${idx}].reason = this.value">
                    </td>
                    <td class="col-right">
                        <strong style="color: #0f172a; font-size: 13px; font-family: monospace;">LKR ${lineTotal.toFixed(2)}</strong>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        updateInvoiceTotals();
    }

    function updateInvoiceReturnQty(idx, val) {
        let q = Math.max(0, parseInt(val, 10) || 0);
        if (q > invoiceReturnCart[idx].available_qty) {
            alert(`Cannot return more than available quantity (${invoiceReturnCart[idx].available_qty}).`);
            q = invoiceReturnCart[idx].available_qty;
            const input = document.querySelector(`#invoiceItemsTbody tr:nth-child(${idx + 1}) .qty-input`);
            if (input) input.value = q > 0 ? q : '';
        }
        invoiceReturnCart[idx].return_qty = q;
        invoiceReturnCart[idx].selected = (q > 0);
        const row = document.querySelector(`#invoiceItemsTbody tr:nth-child(${idx + 1})`);
        if (row) {
            const cb = row.querySelector('.item-select-checkbox');
            if (cb) cb.checked = (q > 0);
            row.style.background = (q > 0) ? '#f0fdf4' : '';
            const lineTotalCell = row.querySelector('.col-right strong');
            if (lineTotalCell) lineTotalCell.textContent = 'LKR ' + (q * invoiceReturnCart[idx].unit_price).toFixed(2);
        }
        updateInvoiceTotals();
    }

    function updateInvoiceTotals() {
        let total = 0;
        invoiceReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
        total = round2(total);

        document.getElementById('invoiceReturnTotalVal').innerText = `LKR ${total.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})}`;
        recalcInvoiceRefundSplits();
    }

    function onInvoiceSettlementModeChange(mode) {
        document.getElementById('invoiceModeExchangeLabel').classList.toggle('selected', mode === 'exchange');
        document.getElementById('invoiceModeCreditLabel').classList.toggle('selected', mode === 'credit');
        document.getElementById('invoiceModeRefundLabel').classList.toggle('selected', mode === 'refund');

        const btn = document.getElementById('btnSubmitInvoiceReturn');
        if (btn) {
            if (mode === 'exchange') {
                btn.innerHTML = '<i class="fa-solid fa-receipt me-1"></i> Finalize Return & Issue Credit Note';
                btn.style.background = '#16a34a';
            } else if (mode === 'refund') {
                btn.innerHTML = '<i class="fa-solid fa-hand-holding-dollar me-1"></i> Finalize Return & Payout Refund';
                btn.style.background = '#0284c7';
            } else {
                btn.innerHTML = '<i class="fa-solid fa-wallet me-1"></i> Finalize Return & Credit Account';
                btn.style.background = '#7c3aed';
            }
        }

        const box = document.getElementById('invoiceRefundBreakdownBox');
        if (mode === 'refund') {
            box.style.display = 'block';
            let total = 0;
            invoiceReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
            total = round2(total);

            if (invoiceRefundSplits.length === 0) {
                invoiceRefundSplits = [{
                    method: 'cash_drawer',
                    amount: total,
                    ref: ''
                }];
                renderInvoiceRefundSplits();
            } else {
                recalcInvoiceRefundSplits();
            }
        } else {
            box.style.display = 'none';
        }
    }

    function addInvoiceRefundSplitRow() {
        let total = 0;
        invoiceReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
        total = round2(total);

        const currentAlloc = invoiceRefundSplits.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
        const rem = Math.max(0, round2(total - currentAlloc));

        let defaultMethod = 'cash_drawer';
        if (invoiceRefundSplits.length === 1 && invoiceRefundSplits[0].method === 'cash_drawer') {
            if (window.returnBankAccounts && window.returnBankAccounts.length > 0) {
                defaultMethod = `Bank:${window.returnBankAccounts[0].id}`;
            } else {
                defaultMethod = 'cheque';
            }
        }

        invoiceRefundSplits.push({
            method: defaultMethod,
            amount: rem,
            ref: ''
        });

        renderInvoiceRefundSplits();
    }

    function removeInvoiceRefundSplitRow(idx) {
        if (invoiceRefundSplits.length <= 1) return;
        invoiceRefundSplits.splice(idx, 1);
        renderInvoiceRefundSplits();
    }

    function renderInvoiceRefundSplits() {
        const tbody = document.getElementById('invoiceRefundSplitsBody');
        if (!tbody) return;

        let html = '';
        invoiceRefundSplits.forEach((r, idx) => {
            html += `
                <tr style="border-bottom: 1px solid #f1f5f9; height: 38px;">
                    <td style="padding: 4px 10px;">
                        <select class="inv-select inv-input-sm" style="width: 100%; font-weight: 700;" onchange="invoiceRefundSplits[${idx}].method = this.value; renderInvoiceRefundSplits();">
                            ${getCOAPaymentMethodOptions(r.method)}
                        </select>
                    </td>
                    <td style="padding: 4px 10px;">
                        <input type="number" step="0.01" min="0" class="inv-input inv-input-sm" style="width: 100%; text-align: right; font-weight: 800; font-family: monospace;" value="${r.amount > 0 ? parseFloat(r.amount).toFixed(2) : ''}" placeholder="0.00" oninput="invoiceRefundSplits[${idx}].amount = Math.max(0, parseFloat(this.value)||0); recalcInvoiceRefundSplits();">
                    </td>
                    <td style="padding: 4px 10px;">
                        <input type="text" class="inv-input inv-input-sm" style="width: 100%;" value="${esc(r.ref || '')}" placeholder="Ref No / Notes..." oninput="invoiceRefundSplits[${idx}].ref = this.value;">
                    </td>
                    <td style="padding: 4px 6px; text-align: center;">
                        ${invoiceRefundSplits.length > 1 ? `
                            <button type="button" onclick="removeInvoiceRefundSplitRow(${idx})" style="background: none; border: none; color: #ef4444; cursor: pointer; padding: 4px;">&times;</button>
                        ` : `-`}
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        recalcInvoiceRefundSplits();
    }

    function recalcInvoiceRefundSplits() {
        const mode = document.querySelector('input[name="invoice_settlement_mode"]:checked')?.value || 'exchange';
        let total = 0;
        invoiceReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
        total = round2(total);

        const allocTot = round2(invoiceRefundSplits.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0));
        const diff = round2(total - allocTot);

        const textEl = document.getElementById('invoiceRefundAllocatedText');
        const badgeEl = document.getElementById('invoiceRefundDiffBadge');
        const submitBtn = document.getElementById('btnSubmitInvoiceReturn');

        if (textEl) {
            textEl.innerText = `Allocated: LKR ${allocTot.toFixed(2)} / Total Refund: LKR ${total.toFixed(2)}`;
        }

        if (mode === 'refund') {
            if (Math.abs(diff) < 0.01 && total > 0) {
                if (badgeEl) {
                    badgeEl.style.background = '#dcfce7';
                    badgeEl.style.color = '#15803d';
                    badgeEl.innerText = '✓ Balanced (100%)';
                }
                if (submitBtn) submitBtn.disabled = false;
            } else {
                if (badgeEl) {
                    badgeEl.style.background = '#fee2e2';
                    badgeEl.style.color = '#b91c1c';
                    badgeEl.innerText = (diff > 0) ? `Remaining: LKR ${diff.toFixed(2)}` : `Over-allocated: LKR ${Math.abs(diff).toFixed(2)}`;
                }
                if (submitBtn) submitBtn.disabled = (total <= 0 || Math.abs(diff) >= 0.01);
            }
        } else {
            if (submitBtn) submitBtn.disabled = (total <= 0);
        }
    }

    async function submitInvoiceReturn() {
        const activeItems = invoiceReturnCart.filter(i => (i.selected || i.return_qty > 0) && i.return_qty > 0);
        if (!activeItems.length) {
            alert('Please select at least one item to return with quantity greater than zero.');
            return;
        }

        const mode = document.querySelector('input[name="invoice_settlement_mode"]:checked')?.value || 'exchange';
        const customerId = activeInvoiceSale ? parseInt(activeInvoiceSale.customer_id) : 1;
        const notes = document.getElementById('invoiceReturnNotes').value.trim();

        if (mode === 'credit' && customerId <= 1) {
            alert('Customer Account Credit requires a registered customer account. This invoice was billed to Walk-in Customer.');
            return;
        }

        let refundsPayload = [];
        if (mode === 'refund') {
            let total = 0;
            activeItems.forEach(i => { total += (i.return_qty * i.unit_price); });
            total = round2(total);

            const allocTot = round2(invoiceRefundSplits.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0));
            if (Math.abs(total - allocTot) > 0.01) {
                alert(`Refund settlement splits (LKR ${allocTot.toFixed(2)}) must equal total return amount (LKR ${total.toFixed(2)}).`);
                return;
            }

            refundsPayload = invoiceRefundSplits.map(r => {
                let m = r.method;
                let bankId = null;
                if (m.startsWith('Bank:')) {
                    bankId = parseInt(m.replace('Bank:', ''));
                    m = 'bank';
                }
                return {
                    refund_method: m,
                    bank_account_id: bankId,
                    amount: parseFloat(r.amount) || 0,
                    reference_no: r.ref || ''
                };
            });
        }

        const btn = document.getElementById('btnSubmitInvoiceReturn');
        btn.disabled = true;

        const payload = {
            sale_id: activeInvoiceSale ? parseInt(activeInvoiceSale.id) : null,
            customer_id: customerId,
            return_type: 'return_only',
            settlement_mode: mode,
            items: activeItems.map(i => ({
                sale_item_id: parseInt(i.sale_item_id || i.id),
                product_id: parseInt(i.product_id),
                lot_id: parseInt(i.lot_id),
                quantity: parseInt(i.return_qty, 10),
                unit_price: parseFloat(i.unit_price) || 0,
                cost_price: parseFloat(i.cost_price) || 0,
                item_condition: i.item_condition || 'good',
                reason: i.reason || 'Customer Return'
            })),
            refunds: refundsPayload,
            notes: notes || (mode === 'exchange' ? 'POS Exchange Return (No cash payout)' : 'Invoice Return')
        };

        try {
            const res = await fetch('returns_api.php?action=process_return', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();

            if (data.success) {
                const retId = data.return_id;
                const creditIssued = (data.credit_note_amount !== undefined) ? data.credit_note_amount : (mode === 'exchange' || mode === 'credit' ? total : 0);
                if (creditIssued > 0 && retId) {
                    if (confirm(`SUCCESS: Return ${data.return_no} processed!\n\nStore Credit Note of LKR ${parseFloat(creditIssued).toFixed(2)} recorded.\n\nPrint Customer Credit Note receipt now?`)) {
                        window.open(`credit_note_receipt.php?return_id=${retId}`, '_blank', 'width=420,height=680');
                    }
                } else {
                    alert(`SUCCESS: Sales Return ${data.return_no} completed successfully!`);
                }
                location.reload();
            } else {
                alert(`RETURN ERROR: ${data.message}`);
                btn.disabled = false;
            }
        } catch (e) {
            alert('Server Communication Error: ' + e.message);
            btn.disabled = false;
        }
    }

    function resetInvoiceReturnForm() {
        clearSelectedInvoice();
        clearOmniSearch();
        document.getElementById('invoiceReturnNotes').value = '';
    }


    /* =========================================================================
     * SECTION 2: MANUAL / NO-INVOICE PRODUCT RETURN (Requirements 2, 3 & 4)
     * ========================================================================= */
    function onManualProductSearchInput(val) {
        clearTimeout(manualSearchDebounceTimer);
        const q = val.trim();
        const drop = document.getElementById('manualProductDropdown');

        if (!q || q.length < 1) {
            drop.style.display = 'none';
            drop.innerHTML = '';
            return;
        }

        manualSearchDebounceTimer = setTimeout(async () => {
            try {
                const res = await fetch(`returns_api.php?action=search_sold_products&query=${encodeURIComponent(q)}`);
                const data = await res.json();

                if (!data.success || !data.products || !data.products.length) {
                    drop.innerHTML = '<div style="padding: 10px 14px; color: #94a3b8; font-size: 12px;">No matching products found.</div>';
                    drop.style.display = 'block';
                    return;
                }

                let html = '';
                data.products.forEach((p, idx) => {
                    const lotsCount = (p.lots || []).length;
                    const samplePrice = lotsCount > 0 ? parseFloat(p.lots[0].selling_price).toFixed(2) : '0.00';

                    html += `
                        <div class="autocomplete-item manual-item" data-index="${idx}" onclick="openProductLotSelection(${idx}, ${JSON.stringify(p).replace(/"/g, '&quot;')})">
                            <div>
                                <strong style="color: #0f172a;">${esc(p.product_name)}</strong>
                                <span class="inv-code-pill" style="margin-left: 6px;">${esc(p.barcode)}</span>
                                <span style="font-size: 11px; color: #64748b; margin-left: 6px;">(${lotsCount} Lot${lotsCount > 1 ? 's' : ''})</span>
                            </div>
                            <div>
                                <strong style="color: #16a34a; font-family: monospace;">LKR ${samplePrice}</strong>
                                <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="margin-left: 8px;">Select Lot →</button>
                            </div>
                        </div>
                    `;
                });

                drop.innerHTML = html;
                drop.style.display = 'block';
                manualActiveItemIndex = -1;

            } catch (err) {
                console.error(err);
            }
        }, 200);
    }

    function onManualProductSearchKeydown(e) {
        const drop = document.getElementById('manualProductDropdown');
        if (drop.style.display === 'none') return;

        const items = drop.querySelectorAll('.manual-item');
        if (!items.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            manualActiveItemIndex = (manualActiveItemIndex + 1) % items.length;
            highlightManualItem(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            manualActiveItemIndex = (manualActiveItemIndex - 1 + items.length) % items.length;
            highlightManualItem(items);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (manualActiveItemIndex >= 0 && items[manualActiveItemIndex]) {
                items[manualActiveItemIndex].click();
            } else if (items.length === 1) {
                items[0].click();
            }
        } else if (e.key === 'Escape') {
            drop.style.display = 'none';
        }
    }

    function highlightManualItem(items) {
        items.forEach((item, idx) => {
            item.classList.toggle('active', idx === manualActiveItemIndex);
            if (idx === manualActiveItemIndex) item.scrollIntoView({ block: 'nearest' });
        });
    }

    // Open Lot & Return Value Configuration Modal (Requirement 2 & Sold Price Upgrade)
    function openProductLotSelection(idx, product) {
        document.getElementById('manualProductDropdown').style.display = 'none';
        currentSelectedProductForLots = product;
        currentSelectedLotIndex = 0;

        document.getElementById('lotModalProductName').innerText = `${product.product_name} (${product.barcode})`;
        const lots = product.lots || [];
        if (!lots.length) {
            alert('No active lots found for this product.');
            return;
        }

        renderLotModalList();
        selectLotForModal(0);

        document.getElementById('lotSelectionModal').style.display = 'flex';
        setTimeout(() => {
            const pInput = document.getElementById('modalReturnUnitPrice');
            if (pInput) {
                pInput.focus();
                pInput.select();
            }
        }, 80);
    }

    function renderLotModalList() {
        const listEl = document.getElementById('lotModalList');
        if (!listEl) return;
        const lots = currentSelectedProductForLots?.lots || [];
        let html = '';

        lots.forEach((lot, lIdx) => {
            const isSelected = (lIdx === currentSelectedLotIndex);
            html += `
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 7px 12px; background: ${isSelected ? '#eff6ff' : '#ffffff'}; border: 1.5px solid ${isSelected ? '#3b82f6' : '#e2e8f0'}; border-radius: 8px; cursor: pointer; transition: all 0.15s;" onclick="selectLotForModal(${lIdx})">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="radio" name="modal_lot_choice" ${isSelected ? 'checked' : ''} style="cursor: pointer;">
                        <div>
                            <span class="inv-code-pill" style="font-size: 11.5px; font-weight: 800;">Lot: ${esc(lot.lot_number)}</span>
                            <span style="font-size: 11px; color: #64748b; margin-left: 6px;">Available: <strong>${Math.round(parseFloat(lot.remaining_quantity) || 0)}</strong></span>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <strong style="color: #0f172a; font-size: 12.5px; font-family: monospace;">LKR ${parseFloat(lot.selling_price).toFixed(2)}</strong>
                        <span style="font-size: 10px; font-weight: 800; color: ${isSelected ? '#2563eb' : '#64748b'};">${isSelected ? '● Active' : 'Select'}</span>
                    </div>
                </div>
            `;
        });

        listEl.innerHTML = html;
    }

    function selectLotForModal(lIdx) {
        currentSelectedLotIndex = lIdx;
        renderLotModalList();

        const lot = currentSelectedProductForLots?.lots?.[lIdx];
        if (!lot) return;

        const catPrice = parseFloat(lot.selling_price) || 0;
        document.getElementById('lotModalCatalogPrice').innerText = 'LKR ' + catPrice.toFixed(2);
        document.getElementById('modalReturnUnitPrice').value = catPrice.toFixed(2);
        document.getElementById('modalReturnDiscountPct').value = '';
        document.getElementById('modalReturnQty').value = 1;
        document.getElementById('modalReturnCondition').value = 'good';

        updateModalCalculations();
    }

    function onModalReturnPriceInput(val) {
        const lot = currentSelectedProductForLots?.lots?.[currentSelectedLotIndex];
        const catPrice = parseFloat(lot?.selling_price) || 0;
        const retPrice = Math.max(0, parseFloat(val) || 0);

        const discInput = document.getElementById('modalReturnDiscountPct');
        if (catPrice > 0 && retPrice < catPrice) {
            const disc = ((catPrice - retPrice) / catPrice) * 100;
            discInput.value = disc.toFixed(1);
        } else {
            discInput.value = '';
        }

        updateModalCalculations();
    }

    function onModalReturnDiscountInput(val) {
        const lot = currentSelectedProductForLots?.lots?.[currentSelectedLotIndex];
        const catPrice = parseFloat(lot?.selling_price) || 0;
        const disc = Math.min(100, Math.max(0, parseFloat(val) || 0));

        const priceInput = document.getElementById('modalReturnUnitPrice');
        if (catPrice > 0) {
            const retPrice = Math.max(0, round2(catPrice * (1.0 - (disc / 100))));
            priceInput.value = retPrice.toFixed(2);
        }

        updateModalCalculations();
    }

    function applyModalDiscountPreset(disc) {
        const lot = currentSelectedProductForLots?.lots?.[currentSelectedLotIndex];
        const catPrice = parseFloat(lot?.selling_price) || 0;
        const discInput = document.getElementById('modalReturnDiscountPct');
        const priceInput = document.getElementById('modalReturnUnitPrice');

        if (disc > 0) {
            discInput.value = disc;
            const retPrice = Math.max(0, round2(catPrice * (1.0 - (disc / 100))));
            priceInput.value = retPrice.toFixed(2);
        } else {
            discInput.value = '';
            priceInput.value = catPrice.toFixed(2);
        }

        updateModalCalculations();
        priceInput.focus();
        priceInput.select();
    }

    function updateModalCalculations() {
        const p = Math.max(0, parseFloat(document.getElementById('modalReturnUnitPrice').value) || 0);
        const q = Math.max(1, parseInt(document.getElementById('modalReturnQty').value, 10) || 1);
        const tot = round2(p * q);

        document.getElementById('modalReturnTotalBanner').innerText = `LKR ${tot.toFixed(2)}`;
        const confirmBtn = document.getElementById('btnConfirmLotWithPrice');
        if (confirmBtn) {
            confirmBtn.innerText = `✓ Add Item (LKR ${tot.toFixed(2)})`;
        }
    }

    function onModalReturnKeydown(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            confirmLotSelectionWithPrice();
        } else if (e.key === 'Escape') {
            closeLotModal();
        }
    }

    function confirmLotSelectionWithPrice() {
        if (!currentSelectedProductForLots) return;
        const product = currentSelectedProductForLots;
        const lot = product.lots?.[currentSelectedLotIndex];
        if (!lot) return;

        const catPrice = parseFloat(lot.selling_price) || 0;
        const retPrice = Math.max(0, parseFloat(document.getElementById('modalReturnUnitPrice').value) || 0);
        const qty = Math.max(1, parseInt(document.getElementById('modalReturnQty').value, 10) || 1);
        const condition = document.getElementById('modalReturnCondition').value || 'good';

        addManualReturnCartItem(
            product.product_id,
            product.product_name,
            lot.lot_id,
            lot.lot_number,
            catPrice,
            retPrice,
            lot.cost,
            qty,
            condition,
            retPrice < catPrice ? `Sold at discount (LKR ${retPrice.toFixed(2)})` : 'No-Invoice Return'
        );

        closeLotModal();
        const searchInput = document.getElementById('manualProductInput');
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
    }

    function closeLotModal() {
        document.getElementById('lotSelectionModal').style.display = 'none';
        currentSelectedProductForLots = null;
    }

    function addManualReturnCartItem(productId, productName, lotId, lotNumber, catalogPrice, returnUnitPrice, cost, returnQty = 1, condition = 'good', reason = '') {
        const catPrice = parseFloat(catalogPrice) || parseFloat(returnUnitPrice) || 0;
        const retPrice = Math.max(0, parseFloat(returnUnitPrice) || 0);
        const qty = Math.max(1, parseInt(returnQty, 10) || 1);
        const discPct = catPrice > 0 && retPrice < catPrice ? Math.max(0, ((catPrice - retPrice) / catPrice) * 100) : 0;

        const existing = manualReturnCart.find(i => i.product_id === productId && i.lot_id === lotId && Math.abs(i.unit_price - retPrice) < 0.01 && i.item_condition === condition);
        if (existing) {
            existing.return_qty += qty;
        } else {
            manualReturnCart.push({
                sale_item_id: null,
                product_id: productId,
                product_name: productName,
                lot_id: lotId,
                lot_number: lotNumber,
                catalog_price: catPrice,
                unit_price: retPrice,
                discount_pct: discPct,
                cost_price: parseFloat(cost) || 0,
                return_qty: qty,
                item_condition: condition,
                reason: reason || (discPct > 0.05 ? `Discounted return (${discPct.toFixed(1)}% off)` : 'No-Invoice Return')
            });
        }
        renderManualReturnTable();
    }

    // Render Manual Return Table with Catalog Price, Return Value, and Discount Variance
    function renderManualReturnTable() {
        const tbody = document.getElementById('manualItemsTbody');
        if (!manualReturnCart.length) {
            tbody.innerHTML = '<tr><td colspan="9" style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem;">Type product name or barcode above to add items for return.</td></tr>';
            updateManualTotals();
            return;
        }

        let html = '';
        manualReturnCart.forEach((item, idx) => {
            const catPrice = parseFloat(item.catalog_price || item.unit_price) || 0;
            const retPrice = parseFloat(item.unit_price) || 0;
            const lineTotal = round2(item.return_qty * retPrice);
            const discPct = catPrice > 0 && retPrice < catPrice ? ((catPrice - retPrice) / catPrice) * 100 : 0;

            html += `
                <tr data-index="${idx}">
                    <td>
                        <strong style="color: #0f172a;">${esc(item.product_name)}</strong><br>
                        <span class="inv-code-pill" style="margin-top: 2px; display: inline-block;">Lot: ${esc(item.lot_number)}</span>
                    </td>
                    <td>
                        <span style="font-family: monospace; font-size: 12px; color: #64748b; font-weight: 700;">LKR ${catPrice.toFixed(2)}</span>
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <span style="font-size: 11px; font-weight: 700; color: #64748b;">LKR</span>
                            <input type="number" step="0.01" min="0" class="inv-input inv-input-sm ret-price-input" style="width: 95px; font-weight: 800; font-family: monospace; text-align: right; color: #0f172a; padding: 4px 6px;" value="${retPrice.toFixed(2)}" oninput="updateManualUnitPrice(${idx}, this.value)">
                        </div>
                    </td>
                    <td>
                        ${discPct > 0.05 ? `
                            <span class="inv-code-pill" id="manualDiscBadge_${idx}" style="background: #fff7ed; color: #c2410c; border-color: #fed7aa; font-weight: 800; font-size: 11px;">
                                -${discPct.toFixed(1)}% (-${(catPrice - retPrice).toFixed(2)})
                            </span>
                        ` : `
                            <span id="manualDiscBadge_${idx}" style="color: #94a3b8; font-size: 11px; font-weight: 600;">0% (Full Price)</span>
                        `}
                    </td>
                    <td>
                        <input type="number" step="1" min="1" class="inv-input inv-input-sm qty-input" style="width: 70px; font-weight: 800; font-family: monospace; text-align: center; padding: 4px;" value="${parseInt(item.return_qty, 10) || 1}" oninput="updateManualReturnQty(${idx}, this.value)">
                    </td>
                    <td>
                        <select class="inv-select inv-input-sm" style="width: 120px; font-weight: 700; padding: 4px 6px;" onchange="manualReturnCart[${idx}].item_condition = this.value">
                            <option value="good" ${item.item_condition === 'good' ? 'selected' : ''}>Good (Restock)</option>
                            <option value="damaged" ${item.item_condition === 'damaged' ? 'selected' : ''}>Damaged (Loss)</option>
                        </select>
                    </td>
                    <td>
                        <input type="text" class="inv-input inv-input-sm" style="width: 100%; min-width: 110px;" value="${esc(item.reason)}" placeholder="Reason..." oninput="manualReturnCart[${idx}].reason = this.value">
                    </td>
                    <td class="col-right">
                        <strong class="line-total-cell" style="color: #0f172a; font-size: 13px; font-family: monospace;">LKR ${lineTotal.toFixed(2)}</strong>
                    </td>
                    <td class="col-center">
                        <button type="button" class="inv-btn inv-btn-danger inv-btn-sm" style="width: 26px; height: 26px; padding: 0; border-radius: 50%; display: flex; align-items: center; justify-content: center;" onclick="manualReturnCart.splice(${idx}, 1); renderManualReturnTable();" title="Remove Item">&times;</button>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        updateManualTotals();
    }

    function updateManualUnitPrice(idx, val) {
        let p = Math.max(0, parseFloat(val) || 0);
        manualReturnCart[idx].unit_price = p;
        const catPrice = parseFloat(manualReturnCart[idx].catalog_price || p);
        const discPct = catPrice > 0 && p < catPrice ? ((catPrice - p) / catPrice) * 100 : 0;
        manualReturnCart[idx].discount_pct = discPct;

        const row = document.querySelector(`#manualItemsTbody tr[data-index="${idx}"]`);
        if (row) {
            const lineTotalCell = row.querySelector('.line-total-cell');
            if (lineTotalCell) {
                const lineTot = round2(p * manualReturnCart[idx].return_qty);
                lineTotalCell.textContent = 'LKR ' + lineTot.toFixed(2);
            }
            const badgeEl = document.getElementById(`manualDiscBadge_${idx}`);
            if (badgeEl) {
                if (discPct > 0.05) {
                    badgeEl.className = 'inv-code-pill';
                    badgeEl.style = 'background: #fff7ed; color: #c2410c; border-color: #fed7aa; font-weight: 800; font-size: 11px;';
                    badgeEl.innerText = `-${discPct.toFixed(1)}% (-${(catPrice - p).toFixed(2)})`;
                } else {
                    badgeEl.className = '';
                    badgeEl.style = 'color: #94a3b8; font-size: 11px; font-weight: 600;';
                    badgeEl.innerText = '0% (Full Price)';
                }
            }
        }
        updateManualTotals();
    }

    function updateManualReturnQty(idx, val) {
        let q = Math.max(1, parseInt(val, 10) || 1);
        manualReturnCart[idx].return_qty = q;
        const p = parseFloat(manualReturnCart[idx].unit_price) || 0;
        const row = document.querySelector(`#manualItemsTbody tr[data-index="${idx}"]`);
        if (row) {
            const lineTotalCell = row.querySelector('.line-total-cell');
            if (lineTotalCell) {
                lineTotalCell.textContent = 'LKR ' + (round2(p * q)).toFixed(2);
            }
        }
        updateManualTotals();
    }

    function updateManualTotals() {
        let total = 0;
        manualReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
        total = round2(total);

        document.getElementById('manualReturnTotalVal').innerText = `LKR ${total.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})}`;
        
        // Auto-sync refund split if only 1 split exists
        if (manualRefundSplits.length === 1) {
            manualRefundSplits[0].amount = total;
            const splitAmountInput = document.querySelector('#manualRefundSplitsBody input[type="number"]');
            if (splitAmountInput) {
                splitAmountInput.value = total > 0 ? total.toFixed(2) : '';
            }
        }
        
        recalcManualRefundSplits();
    }

    function onManualSettlementModeChange(mode) {
        document.getElementById('manualModeExchangeLabel').classList.toggle('selected', mode === 'exchange');
        document.getElementById('manualModeCreditLabel').classList.toggle('selected', mode === 'credit');
        document.getElementById('manualModeRefundLabel').classList.toggle('selected', mode === 'refund');

        const btn = document.getElementById('btnSubmitManualReturn');
        if (btn) {
            if (mode === 'exchange') {
                btn.innerHTML = '<i class="fa-solid fa-receipt me-1"></i> Finalize Return & Issue Credit Note';
                btn.style.background = '#16a34a';
            } else if (mode === 'refund') {
                btn.innerHTML = '<i class="fa-solid fa-hand-holding-dollar me-1"></i> Finalize Return & Payout Refund';
                btn.style.background = '#0284c7';
            } else {
                btn.innerHTML = '<i class="fa-solid fa-wallet me-1"></i> Finalize Return & Credit Account';
                btn.style.background = '#7c3aed';
            }
        }

        const box = document.getElementById('manualRefundBreakdownBox');
        if (mode === 'refund') {
            box.style.display = 'block';
            let total = 0;
            manualReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
            total = round2(total);

            if (manualRefundSplits.length === 0) {
                manualRefundSplits = [{
                    method: 'cash_drawer',
                    amount: total,
                    ref: ''
                }];
                renderManualRefundSplits();
            } else {
                recalcManualRefundSplits();
            }
        } else {
            box.style.display = 'none';
        }
    }

    function addManualRefundSplitRow() {
        let total = 0;
        manualReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
        total = round2(total);

        const currentAlloc = manualRefundSplits.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
        const rem = Math.max(0, round2(total - currentAlloc));

        let defaultMethod = 'cash_drawer';
        if (manualRefundSplits.length === 1 && manualRefundSplits[0].method === 'cash_drawer') {
            if (window.returnBankAccounts && window.returnBankAccounts.length > 0) {
                defaultMethod = `Bank:${window.returnBankAccounts[0].id}`;
            } else {
                defaultMethod = 'cheque';
            }
        }

        manualRefundSplits.push({
            method: defaultMethod,
            amount: rem,
            ref: ''
        });

        renderManualRefundSplits();
    }

    function removeManualRefundSplitRow(idx) {
        if (manualRefundSplits.length <= 1) return;
        manualRefundSplits.splice(idx, 1);
        renderManualRefundSplits();
    }

    function renderManualRefundSplits() {
        const tbody = document.getElementById('manualRefundSplitsBody');
        if (!tbody) return;

        let html = '';
        manualRefundSplits.forEach((r, idx) => {
            html += `
                <tr style="border-bottom: 1px solid #f1f5f9; height: 38px;">
                    <td style="padding: 4px 10px;">
                        <select class="inv-select inv-input-sm" style="width: 100%; font-weight: 700;" onchange="manualRefundSplits[${idx}].method = this.value; renderManualRefundSplits();">
                            ${getCOAPaymentMethodOptions(r.method)}
                        </select>
                    </td>
                    <td style="padding: 4px 10px;">
                        <input type="number" step="0.01" min="0" class="inv-input inv-input-sm" style="width: 100%; text-align: right; font-weight: 800; font-family: monospace;" value="${r.amount > 0 ? parseFloat(r.amount).toFixed(2) : ''}" placeholder="0.00" oninput="manualRefundSplits[${idx}].amount = Math.max(0, parseFloat(this.value)||0); recalcManualRefundSplits();">
                    </td>
                    <td style="padding: 4px 10px;">
                        <input type="text" class="inv-input inv-input-sm" style="width: 100%;" value="${esc(r.ref || '')}" placeholder="Ref No / Notes..." oninput="manualRefundSplits[${idx}].ref = this.value;">
                    </td>
                    <td style="padding: 4px 6px; text-align: center;">
                        ${manualRefundSplits.length > 1 ? `
                            <button type="button" onclick="removeManualRefundSplitRow(${idx})" style="background: none; border: none; color: #ef4444; cursor: pointer; padding: 4px;">&times;</button>
                        ` : `-`}
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        recalcManualRefundSplits();
    }

    function recalcManualRefundSplits() {
        const mode = document.querySelector('input[name="manual_settlement_mode"]:checked')?.value || 'exchange';
        let total = 0;
        manualReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
        total = round2(total);

        const allocTot = round2(manualRefundSplits.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0));
        const diff = round2(total - allocTot);

        const textEl = document.getElementById('manualRefundAllocatedText');
        const badgeEl = document.getElementById('manualRefundDiffBadge');
        const submitBtn = document.getElementById('btnSubmitManualReturn');

        if (textEl) {
            textEl.innerText = `Allocated: LKR ${allocTot.toFixed(2)} / Total Refund: LKR ${total.toFixed(2)}`;
        }

        if (mode === 'refund') {
            if (Math.abs(diff) < 0.01 && total > 0) {
                if (badgeEl) {
                    badgeEl.style.background = '#dcfce7';
                    badgeEl.style.color = '#15803d';
                    badgeEl.innerText = '✓ Balanced (100%)';
                }
                if (submitBtn) submitBtn.disabled = false;
            } else {
                if (badgeEl) {
                    badgeEl.style.background = '#fee2e2';
                    badgeEl.style.color = '#b91c1c';
                    badgeEl.innerText = (diff > 0) ? `Remaining: LKR ${diff.toFixed(2)}` : `Over-allocated: LKR ${Math.abs(diff).toFixed(2)}`;
                }
                if (submitBtn) submitBtn.disabled = (total <= 0 || Math.abs(diff) >= 0.01);
            }
        } else {
            if (submitBtn) submitBtn.disabled = (total <= 0);
        }
    }

    async function submitManualReturn() {
        if (!manualReturnCart.length) {
            alert('Please select at least one item to return.');
            return;
        }

        const mode = document.querySelector('input[name="manual_settlement_mode"]:checked')?.value || 'exchange';
        const customerId = parseInt(document.getElementById('manualCustomerSelect').value) || 1;
        const notes = document.getElementById('manualReturnNotes').value.trim();

        if (mode === 'credit' && customerId <= 1) {
            alert('Customer Account Credit requires a registered customer account.');
            return;
        }

        let refundsPayload = [];
        if (mode === 'refund') {
            let total = 0;
            manualReturnCart.forEach(i => { total += (i.return_qty * i.unit_price); });
            total = round2(total);

            const allocTot = round2(manualRefundSplits.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0));
            if (Math.abs(total - allocTot) > 0.01) {
                alert(`Refund settlement splits (LKR ${allocTot.toFixed(2)}) must equal total return amount (LKR ${total.toFixed(2)}).`);
                return;
            }

            refundsPayload = manualRefundSplits.map(r => {
                let m = r.method;
                let bankId = null;
                if (m.startsWith('Bank:')) {
                    bankId = parseInt(m.replace('Bank:', ''));
                    m = 'bank';
                }
                return {
                    refund_method: m,
                    bank_account_id: bankId,
                    amount: parseFloat(r.amount) || 0,
                    reference_no: r.ref || ''
                };
            });
        }

        const btn = document.getElementById('btnSubmitManualReturn');
        btn.disabled = true;

        const payload = {
            sale_id: null,
            customer_id: customerId,
            return_type: 'return_only',
            settlement_mode: mode,
            items: manualReturnCart.map(i => ({ ...i, quantity: parseInt(i.return_qty, 10) })),
            refunds: refundsPayload,
            notes: notes || (mode === 'exchange' ? 'Manual POS Exchange Return (No cash payout)' : 'Manual Return')
        };

        try {
            const res = await fetch('returns_api.php?action=process_return', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();

            if (data.success) {
                const retId = data.return_id;
                const creditIssued = (data.credit_note_amount !== undefined) ? data.credit_note_amount : (mode === 'exchange' || mode === 'credit' ? total : 0);
                if (creditIssued > 0 && retId) {
                    if (confirm(`SUCCESS: Manual Return ${data.return_no} completed!\n\nStore Credit Note of LKR ${parseFloat(creditIssued).toFixed(2)} recorded.\n\nPrint Customer Credit Note receipt now?`)) {
                        window.open(`credit_note_receipt.php?return_id=${retId}`, '_blank', 'width=420,height=680');
                    }
                } else {
                    alert(`SUCCESS: Manual Return ${data.return_no} completed successfully!`);
                }
                location.reload();
            } else {
                alert(`RETURN ERROR: ${data.message}`);
                btn.disabled = false;
            }
        } catch (e) {
            alert('Server Communication Error: ' + e.message);
            btn.disabled = false;
        }
    }

    function resetManualForm() {
        manualReturnCart = [];
        document.getElementById('manualProductInput').value = '';
        document.getElementById('manualProductDropdown').style.display = 'none';
        document.getElementById('manualReturnNotes').value = '';
        renderManualReturnTable();
    }


    /* =========================================================================
     * SECTION 3: RETURN DETAILS MODAL
     * ========================================================================= */
    async function viewReturnDetails(returnId) {
        document.getElementById('returnDetailsModal').style.display = 'flex';
        document.getElementById('modalReturnBody').innerHTML = '<div style="padding: 2rem; text-align: center; color: #64748b;">Loading return details...</div>';

        try {
            const res = await fetch(`returns_api.php?action=get_return_details&id=${returnId}`);
            const data = await res.json();

            if (!data.success) {
                document.getElementById('modalReturnBody').innerHTML = `<div style="background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 1rem; border-radius: 12px; font-weight: 600;">${data.message}</div>`;
                return;
            }

            const r = data.return;
            let html = `
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; margin-bottom: 1rem; font-size: 12px; display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 8px;">
                    <div><span style="color: #64748b; font-size: 10.5px; font-weight: 800; text-transform: uppercase;">Return No:</span><br><strong style="font-family: monospace; font-size: 13px; color: #0f172a;">${esc(r.return_no)}</strong></div>
                    <div><span style="color: #64748b; font-size: 10.5px; font-weight: 800; text-transform: uppercase;">Date:</span><br><strong>${esc(r.created_at)}</strong></div>
                    <div><span style="color: #64748b; font-size: 10.5px; font-weight: 800; text-transform: uppercase;">Original Invoice:</span><br><span class="inv-code-pill">${esc(r.original_invoice_no || 'NO-INVOICE')}</span></div>
                    <div><span style="color: #64748b; font-size: 10.5px; font-weight: 800; text-transform: uppercase;">Customer:</span><br><strong>${esc(r.customer_name || 'Walk-in')}</strong></div>
                    <div><span style="color: #64748b; font-size: 10.5px; font-weight: 800; text-transform: uppercase;">Processed By:</span><br><strong>${esc(r.created_by_name)}</strong></div>
                </div>

                <div style="font-size: 11px; font-weight: 800; color: #0f172a; text-transform: uppercase; margin-bottom: 6px;">Returned Items</div>
                <div class="return-table-wrap" style="margin-bottom: 1rem;">
                    <table class="return-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Lot</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th class="col-right">Total</th>
                                <th>Condition</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${r.items.map(i => `
                                <tr>
                                    <td><strong>${esc(i.product_name)}</strong></td>
                                    <td><span class="inv-code-pill">${esc(i.lot_number)}</span></td>
                                    <td><strong>${Math.round(parseFloat(i.quantity) || 0)}</strong></td>
                                    <td style="font-family: monospace;">LKR ${parseFloat(i.unit_price).toFixed(2)}</td>
                                    <td class="col-right"><strong style="font-family: monospace; color: #0f172a;">LKR ${parseFloat(i.total_amount).toFixed(2)}</strong></td>
                                    <td><span class="prod-badge ${i.item_condition === 'good' ? 'prod-badge-active' : ''}">${esc(i.item_condition.toUpperCase())}</span></td>
                                    <td style="color: #64748b; font-size: 11.5px;">${esc(i.reason || 'N/A')}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>

                <div style="font-size: 11px; font-weight: 800; color: #0f172a; text-transform: uppercase; margin-bottom: 6px;">Refund & Settlement Methods</div>
                <div class="return-table-wrap">
                    <table class="return-table">
                        <thead>
                            <tr>
                                <th>Method</th>
                                <th class="col-right">Amount</th>
                                <th>Reference / Notes</th>
                                <th>Replacement Voucher</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${(r.refunds && r.refunds.length ? r.refunds.map(rf => `
                                <tr>
                                    <td><strong style="color: #0f172a;">${esc(rf.refund_method.toUpperCase())}</strong></td>
                                    <td class="col-right"><strong style="color: #16a34a; font-family: monospace;">LKR ${parseFloat(rf.amount).toFixed(2)}</strong></td>
                                    <td>${esc(rf.reference_no || 'N/A')}</td>
                                    <td>${rf.replacement_voucher_code ? `<span class="inv-code-pill">${esc(rf.replacement_voucher_code)}</span>` : 'N/A'}</td>
                                </tr>
                            `).join('') : `
                                <tr>
                                    <td colspan="4" style="text-align: center; color: #16a34a; font-weight: 700; padding: 1rem;">
                                        <i class="fa-solid fa-receipt me-1"></i> Customer Credit Note / POS Exchange (No Cash Payout)
                                    </td>
                                </tr>
                            `)}
                        </tbody>
                    </table>
                </div>
            `;

            document.getElementById('modalReturnTitle').innerText = `Return Details: ${r.return_no}`;
            document.getElementById('modalReturnBody').innerHTML = html;

        } catch (err) {
            document.getElementById('modalReturnBody').innerHTML = `<div style="background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 1rem; border-radius: 12px; font-weight: 600;">Error: ${err.message}</div>`;
        }
    }

    function closeReturnDetailsModal() {
        document.getElementById('returnDetailsModal').style.display = 'none';
    }

    /* =========================================================================
     * SECTION 4: RETURN CREDIT NOTES (Store Credit Notes & Redemptions)
     * ========================================================================= */
    let creditNoteDebounceTimer = null;
    function debounceCreditNoteSearch() {
        clearTimeout(creditNoteDebounceTimer);
        creditNoteDebounceTimer = setTimeout(() => {
            loadCreditNotes(1);
        }, 300);
    }

    function resetCreditNoteFilters() {
        const sel = document.getElementById('filterCreditNoteStatus');
        if (sel) sel.value = '';
        creditNoteSearchQuery = '';
        loadCreditNotes(1);
    }

    function changeCreditNotesLimit(val) {
        creditNoteLimit = parseInt(val, 10) || 25;
        loadCreditNotes(1);
    }

    async function loadCreditNotes(page = 1) {
        creditNoteCurrentPage = page;
        const status = document.getElementById('filterCreditNoteStatus')?.value || '';
        const tbody = document.getElementById('creditNotesTableBody');
        if (!tbody) return;

        tbody.innerHTML = `<tr><td colspan="9" style="text-align: center; color: #64748b; padding: 2.5rem 1rem;">Loading credit notes...</td></tr>`;

        try {
            const url = `returns_api.php?action=list_credit_notes&page=${page}&limit=${creditNoteLimit}&status=${encodeURIComponent(status)}&search=${encodeURIComponent(creditNoteSearchQuery)}`;
            const res = await fetch(url);
            const data = await res.json();

            if (!data.success) {
                tbody.innerHTML = `<tr><td colspan="9" style="text-align: center; color: #ef4444; padding: 2rem;">Error: ${esc(data.message)}</td></tr>`;
                return;
            }

            renderCreditNotesTable(data);
        } catch (e) {
            tbody.innerHTML = `<tr><td colspan="9" style="text-align: center; color: #ef4444; padding: 2rem;">Network error: ${esc(e.message)}</td></tr>`;
        }
    }

    function renderCreditNotesTable(data) {
        const tbody = document.getElementById('creditNotesTableBody');
        const items = data.items || data.data || [];
        const countSpan = document.getElementById('creditNotePaginationCount');
        const navDiv = document.getElementById('creditNotePaginationNav');

        if (countSpan) {
            countSpan.innerHTML = `Showing <strong>${items.length}</strong> of <strong>${data.total || 0}</strong> records`;
        }

        // Render pagination buttons
        if (navDiv) {
            const totalPages = Math.max(1, data.total_pages || 1);
            const p = data.page || 1;
            const prev = Math.max(1, p - 1);
            const next = Math.min(totalPages, p + 1);

            navDiv.innerHTML = `
                <button type="button" class="inv-btn inv-btn-sm inv-btn-ghost" onclick="loadCreditNotes(1)" ${p <= 1 ? 'disabled style="opacity:0.4;"' : ''} title="First Page">&laquo;</button>
                <button type="button" class="inv-btn inv-btn-sm inv-btn-ghost" onclick="loadCreditNotes(${prev})" ${p <= 1 ? 'disabled style="opacity:0.4;"' : ''} title="Previous Page">&lsaquo;</button>
                <span style="padding: 0 8px; font-weight: 700; color: #0f172a;">Page ${p} of ${totalPages}</span>
                <button type="button" class="inv-btn inv-btn-sm inv-btn-ghost" onclick="loadCreditNotes(${next})" ${p >= totalPages ? 'disabled style="opacity:0.4;"' : ''} title="Next Page">&rsaquo;</button>
                <button type="button" class="inv-btn inv-btn-sm inv-btn-ghost" onclick="loadCreditNotes(${totalPages})" ${p >= totalPages ? 'disabled style="opacity:0.4;"' : ''} title="Last Page">&raquo;</button>
            `;
        }

        if (!items.length) {
            tbody.innerHTML = `<tr><td colspan="9" style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem;">No customer credit notes found matching criteria.</td></tr>`;
            return;
        }

        let html = '';
        items.forEach(note => {
            let statusBadge = '';
            if (note.status === 'available') {
                statusBadge = '<span class="prod-badge prod-badge-active" style="background: #dcfce7; color: #15803d;"><span class="dot" style="background:#16a34a;"></span>Available</span>';
            } else if (note.status === 'partially_redeemed') {
                statusBadge = '<span class="prod-badge" style="background: #fef3c7; color: #b45309;"><span class="dot" style="background:#f59e0b;"></span>Partial</span>';
            } else if (note.status === 'fully_redeemed') {
                statusBadge = '<span class="prod-badge" style="background: #f1f5f9; color: #64748b;"><span class="dot" style="background:#94a3b8;"></span>Depleted</span>';
            } else if (note.status === 'cancelled') {
                statusBadge = '<span class="prod-badge" style="background: #fee2e2; color: #b91c1c;"><span class="dot" style="background:#dc2626;"></span>Cancelled</span>';
            } else {
                statusBadge = `<span class="prod-badge">${esc(note.status)}</span>`;
            }

            const initialAmt = parseFloat(note.total_amount || 0).toFixed(2);
            const redeemedAmt = parseFloat(note.redeemed_amount || 0).toFixed(2);
            const remainingAmt = parseFloat(note.remaining_balance || 0).toFixed(2);

            html += `
                <tr class="return-row" onclick="viewCreditNoteHistory(${note.id})" style="cursor: pointer;" title="Click to view redemption details">
                    <td><strong style="color: #4f46e5; font-family: monospace; font-size: 13px;">${esc(note.credit_note_no)}</strong></td>
                    <td style="color: #64748b; font-size: 12px;">${esc((note.created_at || '').substring(0, 16))}</td>
                    <td><strong>${esc(note.customer_name || 'Walk-in Customer')}</strong></td>
                    <td><span class="inv-code-pill">${esc(note.original_invoice_no || 'NO-INVOICE')}</span></td>
                    <td class="col-right" style="font-family: monospace; font-weight: 700; color: #334155;">${initialAmt}</td>
                    <td class="col-right" style="font-family: monospace; font-weight: 700; color: #c2410c;">${redeemedAmt}</td>
                    <td class="col-right"><strong style="font-family: monospace; font-size: 13px; color: ${note.remaining_balance > 0 ? '#16a34a' : '#94a3b8'};">${remainingAmt}</strong></td>
                    <td class="col-center">${statusBadge}</td>
                    <td class="col-center">
                        <div style="display: flex; gap: 4px; justify-content: center;">
                            <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="color: #4f46e5; border-color: #c7d2fe; background: #eef2ff;" onclick="event.stopPropagation(); window.open('credit_note_receipt.php?note_id=${note.id}', '_blank', 'width=420,height=680');" title="Print/Reprint Credit Note Receipt">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                Print
                            </button>
                            <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" onclick="event.stopPropagation(); viewCreditNoteHistory(${note.id});" title="View Redemption History">
                                History
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    async function viewCreditNoteHistory(noteId) {
        document.getElementById('creditNoteDetailsModal').style.display = 'flex';
        document.getElementById('modalCreditNoteBody').innerHTML = '<div style="padding: 2rem; text-align: center; color: #64748b;">Loading credit note details...</div>';

        try {
            const res = await fetch(`returns_api.php?action=get_credit_note_details&id=${noteId}`);
            const data = await res.json();

            if (!data.success || !data.data) {
                document.getElementById('modalCreditNoteBody').innerHTML = `<div style="background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 1rem; border-radius: 12px; font-weight: 600;">${esc(data.message || 'Credit note not found')}</div>`;
                return;
            }

            const cn = data.data.credit_note || data.data.note;
            const redemptions = data.data.redemptions || [];

            document.getElementById('modalCreditNoteNo').innerText = cn.credit_note_no;

            let redemptionsHtml = '';
            if (redemptions.length === 0) {
                redemptionsHtml = `<tr><td colspan="6" style="text-align: center; color: #94a3b8; padding: 1.25rem;">No redemptions yet. Available for store credit redemption at POS terminal.</td></tr>`;
            } else {
                redemptions.forEach(r => {
                    redemptionsHtml += `
                        <tr>
                            <td><strong style="color: #0f172a; font-family: monospace;">${esc(r.invoice_no || ('Sale #' + r.sale_id))}</strong></td>
                            <td style="color: #64748b; font-size: 11.5px;">${esc((r.created_at || '').substring(0, 16))}</td>
                            <td class="col-right" style="font-family: monospace;">LKR ${parseFloat(r.previous_balance || 0).toFixed(2)}</td>
                            <td class="col-right"><strong style="color: #c2410c; font-family: monospace;">-LKR ${parseFloat(r.redeemed_amount || 0).toFixed(2)}</strong></td>
                            <td class="col-right"><strong style="color: #16a34a; font-family: monospace;">LKR ${parseFloat(r.balance_after || 0).toFixed(2)}</strong></td>
                            <td style="font-size: 11.5px; color: #475569;">${esc(r.cashier_name || 'Cashier')}</td>
                        </tr>
                    `;
                });
            }

            let html = `
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; margin-bottom: 1rem; font-size: 12px; display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 8px;">
                    <div><span style="color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">Credit Note #:</span><br><strong style="font-family: monospace; font-size: 14px; color: #4f46e5;">${esc(cn.credit_note_no)}</strong></div>
                    <div><span style="color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">Issued Date:</span><br><strong>${esc((cn.created_at || '').substring(0, 16))}</strong></div>
                    <div><span style="color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">Customer:</span><br><strong>${esc(cn.customer_name || 'Walk-in')}</strong></div>
                    <div><span style="color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">Original Invoice:</span><br><span class="inv-code-pill">${esc(cn.original_invoice_no || 'NO-INVOICE')}</span></div>
                    <div><span style="color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">Branch:</span><br><strong>${esc(cn.branch_name || 'Branch')}</strong></div>
                </div>

                <!-- Financial Balance Summary Cards -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 1.25rem;">
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; text-align: center;">
                        <span style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase;">Initial Credit Issued</span>
                        <div style="font-size: 1.2rem; font-weight: 800; color: #0f172a; font-family: monospace; margin-top: 3px;">LKR ${parseFloat(cn.total_amount || 0).toFixed(2)}</div>
                    </div>
                    <div style="background: #ffffff; border: 1px solid #fed7aa; border-radius: 10px; padding: 10px; text-align: center;">
                        <span style="font-size: 10px; font-weight: 800; color: #c2410c; text-transform: uppercase;">Total Redeemed</span>
                        <div style="font-size: 1.2rem; font-weight: 800; color: #c2410c; font-family: monospace; margin-top: 3px;">LKR ${parseFloat(cn.redeemed_amount || 0).toFixed(2)}</div>
                    </div>
                    <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 10px; padding: 10px; text-align: center;">
                        <span style="font-size: 10px; font-weight: 800; color: #166534; text-transform: uppercase;">Remaining Balance</span>
                        <div style="font-size: 1.3rem; font-weight: 900; color: #15803d; font-family: monospace; margin-top: 3px;">LKR ${parseFloat(cn.remaining_balance || 0).toFixed(2)}</div>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: 11px; font-weight: 800; color: #0f172a; text-transform: uppercase;">Redemption Transactions History</span>
                    <button type="button" class="inv-btn inv-btn-ghost inv-btn-sm" style="color: #4f46e5; border-color: #c7d2fe; background: #eef2ff;" onclick="window.open('credit_note_receipt.php?note_id=${cn.id}', '_blank', 'width=420,height=680');">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                        Print Current Receipt
                    </button>
                </div>
                <div class="return-table-wrap" style="margin-bottom: 1rem; max-height: 200px;">
                    <table class="return-table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Date & Time</th>
                                <th class="col-right">Prev Balance</th>
                                <th class="col-right">Redeemed</th>
                                <th class="col-right">New Balance</th>
                                <th>Cashier</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${redemptionsHtml}
                        </tbody>
                    </table>
                </div>
            `;

            document.getElementById('modalCreditNoteBody').innerHTML = html;
        } catch (e) {
            document.getElementById('modalCreditNoteBody').innerHTML = `<div style="background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 1rem; border-radius: 12px; font-weight: 600;">Error: ${esc(e.message)}</div>`;
        }
    }

    function closeCreditNoteDetailsModal() {
        document.getElementById('creditNoteDetailsModal').style.display = 'none';
    }

    // Embedded POS Modal Escape key bridge
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const innerLotModal = document.getElementById('lotSelectionModal');
            const innerDetailsModal = document.getElementById('returnDetailsModal');
            if ((!innerLotModal || innerLotModal.style.display !== 'flex') && 
                (!innerDetailsModal || innerDetailsModal.style.display !== 'flex')) {
                if (window.parent && window.parent !== window && typeof window.parent.closeReturnsModal === 'function') {
                    e.preventDefault();
                    window.parent.closeReturnsModal();
                }
            }
        }
    });
</script>
</div>

