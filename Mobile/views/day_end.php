<?php
/**
 * Curtiss POS Mobile - Executive Day End Closing Report View
 * Complete financial reconciliation matching 100% of the 88mm thermal printed receipt.
 * Features date switching (Today / Yesterday / Custom Date), real-time updates,
 * physical denominations, card settlements, destination accounts, and sales profitability.
 */
$pageTitle = 'Day End Report';
$activePage = 'day_end';
require_once __DIR__ . '/header.php';
$canViewProfit = Auth::hasRole('super_admin', 'admin');
?>

<style>
/* ── Liquid Glass Ambient Canvas for Day End Report ── */
body {
    background:
        radial-gradient(120% 80% at 10% 6%, #dbeafe 0%, rgba(219, 234, 254, 0) 56%),
        radial-gradient(95% 75% at 92% 14%, #e0e7ff 0%, rgba(224, 231, 255, 0) 54%),
        radial-gradient(100% 80% at 84% 88%, #fce7f3 0%, rgba(252, 231, 243, 0) 52%),
        linear-gradient(160deg, #f5f8ff 0%, #ebf1fc 55%, #f4f7fc 100%);
    background-attachment: fixed;
}

.day-glass-stage {
    position: relative;
    padding-bottom: calc(var(--bottom-nav-height) + var(--safe-bottom) + 24px);
}

.day-page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.day-page-title-wrap {
    display: flex;
    align-items: center;
    gap: 9px;
}

.day-title-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #0f172a;
    box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
    flex-shrink: 0;
}

.day-page-title {
    font-size: 1.2rem;
    font-weight: 800;
    color: #050507;
    margin: 0;
    letter-spacing: -0.025em;
}

/* Segmented Date Filter Pill */
.day-seg-tabs {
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
    margin-bottom: 10px;
}

.day-seg-tab {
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

.day-seg-tab.active {
    background: #2f2f32;
    color: #ffffff;
    box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.35);
}

.day-custom-row {
    display: none;
    margin-bottom: 12px;
    padding: 9px 14px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.92);
    box-shadow: 0 6px 18px -8px rgba(15, 23, 42, 0.12);
    align-items: center;
    justify-content: space-between;
}

.day-custom-input {
    height: 32px;
    padding: 0 12px;
    border-radius: 999px;
    border: 1px solid rgba(15, 23, 42, 0.12);
    background: rgba(255, 255, 255, 0.9);
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
    outline: none;
}

/* PDF Action Pills */
.day-pdf-bar {
    display: none;
    gap: 8px;
    margin-bottom: 12px;
}

.day-pdf-btn {
    flex: 1;
    height: 42px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    cursor: pointer;
    transition: transform 0.14s ease, opacity 0.14s ease;
}

.day-pdf-btn:active {
    transform: scale(0.97);
}

.day-pdf-btn--download {
    background: rgba(255, 255, 255, 0.78);
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.95);
    color: #0f172a;
    box-shadow: 0 8px 20px -10px rgba(15, 23, 42, 0.16), inset 0 1px 0 rgba(255, 255, 255, 1);
}

.day-pdf-btn--share {
    border: none;
    background: linear-gradient(180deg, #1f1f24 0%, #050507 100%);
    color: #ffffff;
    box-shadow: 0 10px 22px -8px rgba(0, 0, 0, 0.44), inset 0 1px 0 rgba(255, 255, 255, 0.22);
}

/* Not Found Banner */
.day-notfound-glass {
    display: none;
    background: rgba(255, 241, 242, 0.78);
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    border: 1px solid rgba(254, 205, 211, 0.88);
    border-radius: 26px;
    padding: 26px 18px;
    text-align: center;
    color: #9f1239;
    margin-bottom: 16px;
    box-shadow: 0 12px 30px -14px rgba(190, 18, 60, 0.18);
}

/* Executive Hero Card (Obsidian Liquid Glass) */
.day-hero-glass {
    background: linear-gradient(145deg, rgba(15, 23, 42, 0.94) 0%, rgba(30, 41, 59, 0.92) 100%);
    backdrop-filter: blur(22px) saturate(180%);
    -webkit-backdrop-filter: blur(22px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 26px;
    padding: 18px 17px;
    color: #ffffff;
    margin-bottom: 12px;
    box-shadow:
        0 18px 40px -16px rgba(15, 23, 42, 0.42),
        inset 0 1px 0 rgba(255, 255, 255, 0.18);
}

/* Frosted Liquid Glass Report Cards */
.day-glass-stage .mobile-card {
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(20px) saturate(185%);
    -webkit-backdrop-filter: blur(20px) saturate(185%);
    border: 1px solid rgba(255, 255, 255, 0.92);
    border-radius: 24px;
    padding: 15px 16px;
    margin-bottom: 12px;
    box-shadow:
        0 10px 28px -14px rgba(15, 23, 42, 0.15),
        0 2px 8px -4px rgba(15, 23, 42, 0.05),
        inset 0 1px 0 rgba(255, 255, 255, 0.96);
}

.day-glass-stage details {
    margin-bottom: 8px;
    border: 1px solid rgba(15, 23, 42, 0.07) !important;
    border-radius: 16px !important;
    padding: 9px 12px !important;
    background: rgba(255, 255, 255, 0.65) !important;
}
</style>

<div class="mobile-content day-glass-stage">
    <!-- Page Header -->
    <div class="day-page-head">
        <div class="day-page-title-wrap">
            <div class="day-title-dot"></div>
            <h2 class="day-page-title">Day End Report</h2>
        </div>
    </div>

    <!-- Date Filter Selector Bar -->
    <div class="day-seg-tabs" role="tablist" aria-label="Day End Date Filter">
        <button type="button" class="day-seg-tab auth-tab active" id="btnDate_today" onclick="selectDayEndDate('today', this)">
            Today
        </button>
        <button type="button" class="day-seg-tab auth-tab" id="btnDate_yesterday" onclick="selectDayEndDate('yesterday', this)">
            Yesterday
        </button>
        <button type="button" class="day-seg-tab auth-tab" id="btnDate_custom" onclick="toggleCustomDatePicker()">
            <i class="fa-regular fa-calendar-days me-1"></i> <span id="customDateLabel">Custom</span>
        </button>
    </div>

    <!-- Hidden Custom Date Picker Input Row -->
    <div id="customDateRow" class="day-custom-row">
        <span style="font-size: 11.5px; font-weight: 700; color: #475569;">Select Date:</span>
        <input type="date" id="customDateInput" class="day-custom-input" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="applyCustomDate(this.value)">
    </div>

    <!-- PDF Export & Native Share Action Bar -->
    <div id="dayPdfActionBar" class="day-pdf-bar">
        <button type="button" id="btnDownloadDayPdf" class="day-pdf-btn day-pdf-btn--download" onclick="downloadDayEndPdf()">
            <i class="fa-solid fa-file-arrow-down" style="color: #dc2626;"></i> Download PDF
        </button>
        <button type="button" id="btnShareDayPdf" class="day-pdf-btn day-pdf-btn--share" onclick="shareDayEndPdf()">
            <i class="fa-solid fa-share-nodes"></i> Share PDF
        </button>
    </div>

    <!-- Empty / Not Found Banner -->
    <div id="dayNotFoundBanner" class="day-notfound-glass">
        <i class="fa-solid fa-calendar-xmark" style="font-size: 28px; margin-bottom: 8px; color: #e11d48;"></i>
        <div style="font-size: 14px; font-weight: 800; margin-bottom: 4px;">No Report Found</div>
        <div style="font-size: 12px; color: #be123c;" id="dayNotFoundMsg">There is no business day record for the selected date.</div>
        <div id="dayNotFoundActiveCta" style="display: none; margin-top: 12px;">
            <button type="button" id="btnViewActiveRegister" style="padding: 9px 16px; border-radius: 999px; border: none; background: #0f172a; color: #ffffff; font-size: 11.5px; font-weight: 700; cursor: pointer;">
                View Active Open Register
            </button>
        </div>
    </div>

    <!-- Main Report Container -->
    <div id="dayReportContent">
        <!-- Alternate Shift Switcher (When both closed day and active live shift exist today) -->
        <div id="dayShiftSwitcher" style="display: none; margin-bottom: 12px; background: rgba(255, 255, 255, 0.75); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px); border: 1px solid rgba(255, 255, 255, 0.95); border-radius: 999px; padding: 4px; box-shadow: 0 4px 14px rgba(0,0,0,0.04); gap: 4px;">
            <button type="button" id="btnSwitchClosedDay" onclick="switchToDayEndView('closed')" style="flex: 1; padding: 7px 12px; border-radius: 999px; border: none; font-size: 11.5px; font-weight: 800; cursor: pointer; transition: all 0.2s; background: #0f172a; color: #ffffff;">
                <i class="fa-solid fa-folder-closed me-1"></i> <span id="labelClosedDay">Closed Day End</span>
            </button>
            <button type="button" id="btnSwitchActiveShift" onclick="switchToDayEndView('active')" style="flex: 1; padding: 7px 12px; border-radius: 999px; border: none; font-size: 11.5px; font-weight: 800; cursor: pointer; transition: all 0.2s; background: transparent; color: #475569;">
                <i class="fa-solid fa-bolt me-1" style="color: #16a34a;"></i> <span id="labelActiveShift">Live Shift</span>
            </button>
        </div>

        <!-- 1. Executive Summary & Company/Branch Header Card -->
        <div class="day-hero-glass">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #94a3b8;" id="repBranchTitle">Register Status</div>
                    <span id="repLiveIndicator" style="display: none; font-size: 9.5px; background: rgba(34,197,94,0.2); color: #4ade80; padding: 2px 8px; border-radius: 999px; font-weight: 700;">LIVE</span>
                </div>
                <span class="stock-tag" id="dayStatusBadge" style="background: #22c55e; color: #ffffff; font-weight: 800;">OPEN</span>
            </div>

            <div id="repCompanyMeta" style="font-size: 11.5px; color: #cbd5e1; margin-bottom: 10px; line-height: 1.45; display: none;">
                <div style="font-size: 13px; font-weight: 800; color: #ffffff;" id="repCompanyName">-</div>
                <div id="repBranchSub">-</div>
                <div id="repBranchAddress" style="font-size: 11px; color: #94a3b8; display: none;"></div>
                <div id="repBranchContact" style="font-size: 11px; color: #94a3b8; display: none;"></div>
            </div>

            <div style="font-size: 10.5px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #94a3b8; margin-bottom: 2px;">
                Total Net Sales
            </div>
            <div style="font-size: 28px; font-weight: 900; letter-spacing: -0.02em;" id="dayHeadlineAmount">
                LKR 0.00
            </div>
            <div style="font-size: 11.5px; color: #cbd5e1; margin-top: 3px;" id="dayHeadlineSub">
                0 Invoices &bull; 0.00 Items Sold
            </div>

            <div style="margin-top: 12px; display: grid; grid-template-columns: repeat(<?= $canViewProfit ? 3 : 2 ?>, 1fr); gap: 8px; padding: 10px; border-radius: 12px; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1);">
                <?php if ($canViewProfit): ?>
                <div>
                    <div style="font-size: 9.5px; font-weight: 700; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.04em;">Gross Profit</div>
                    <div style="font-size: 12.5px; font-weight: 800; color: #4ade80; margin-top: 2px;" id="heroGrossProfit">LKR 0.00</div>
                </div>
                <?php endif; ?>
                <div>
                    <div style="font-size: 9.5px; font-weight: 700; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.04em;" id="heroDrawerCashLabel">Expected Cash</div>
                    <div style="font-size: 12.5px; font-weight: 800; color: #ffffff; margin-top: 2px;" id="heroDrawerCash">LKR 0.00</div>
                </div>
                <div>
                    <div style="font-size: 9.5px; font-weight: 700; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.04em;">Discounts</div>
                    <div style="font-size: 12.5px; font-weight: 800; color: #fca5a5; margin-top: 2px;" id="heroDiscounts">LKR 0.00</div>
                </div>
            </div>

            <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid rgba(255, 255, 255, 0.1); font-size: 11.5px; color: #cbd5e1; display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                <div>Date: <strong id="repBusinessDateText">-</strong></div>
                <div>ID: <strong id="repBusinessDayIdText">-</strong></div>
                <div>Opened: <span id="dayOpenedAtText" style="color: #ffffff; font-weight: 600;">-</span></div>
                <div>Opener: <span id="dayCashierText" style="color: #ffffff; font-weight: 600;">-</span></div>
                <div id="rowClosedAt" style="display: none;">Closed: <span id="dayClosedAtText" style="color: #ffffff; font-weight: 600;">-</span></div>
                <div id="rowCloser" style="display: none;">Closer: <span id="dayCloserText" style="color: #ffffff; font-weight: 600;">-</span></div>
            </div>
        </div>

        <!-- 2. Daily Sales & Profitability Card -->
        <div class="mobile-card" style="margin-bottom: 14px;">
            <div style="font-size: 13.5px; font-weight: 800; color: var(--slate-900); margin-bottom: 8px;">
                <i class="fa-solid fa-chart-line me-1" style="color: #0284c7;"></i> <?= $canViewProfit ? 'Daily Sales &amp; Profitability' : 'Daily Sales Summary' ?>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px;">
                <div style="background: var(--slate-50); padding: 8px 10px; border-radius: var(--radius-sm);">
                    <div style="font-size: 10.5px; color: var(--slate-500); font-weight: 600;">Completed Invoices</div>
                    <div style="font-size: 15px; font-weight: 800; color: var(--slate-900);" id="repInvoicesCount">0</div>
                </div>
                <div style="background: var(--slate-50); padding: 8px 10px; border-radius: var(--radius-sm);">
                    <div style="font-size: 10.5px; color: var(--slate-500); font-weight: 600;">Items Sold</div>
                    <div style="font-size: 15px; font-weight: 800; color: var(--slate-900);" id="repItemsSoldCount">0.00</div>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);">
                <span style="color: var(--slate-600);">Gross Sales:</span>
                <strong id="repGrossSales">LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);">
                <span style="color: var(--slate-600);">- Total Discounts:</span>
                <strong id="repTotalDiscounts" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div id="rowPromoDisc" style="display: none; justify-content: space-between; font-size: 11px; padding: 3px 0 3px 12px; color: var(--slate-500); border-bottom: 1px solid var(--border-light);">
                <span>&bull; Auto / Promo Discounts:</span>
                <span id="repPromoDiscount">LKR 0.00</span>
            </div>
            <div id="rowManualDisc" style="display: none; justify-content: space-between; font-size: 11px; padding: 3px 0 3px 12px; color: var(--slate-500); border-bottom: 1px solid var(--border-light);">
                <span>&bull; Manual Discounts:</span>
                <span id="repManualDiscount">LKR 0.00</span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 800; padding: 6px 0; border-top: 1px dashed var(--border); border-bottom: 1px dashed var(--border); margin: 3px 0;">
                <span>NET SALES:</span>
                <span id="repNetSales" style="color: var(--primary-dark);">LKR 0.00</span>
            </div>
            <?php if ($canViewProfit): ?>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);">
                <span style="color: var(--slate-600);">Cost of Goods Sold (COGS):</span>
                <strong id="repTotalCogs">LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 800; padding: 6px 0; color: var(--success);">
                <span>GROSS PROFIT:</span>
                <span id="repGrossProfit">LKR 0.00</span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 3px 0; color: var(--slate-600);">
                <span>Gross Profit Margin:</span>
                <strong id="repGrossMargin">0.00%</strong>
            </div>
            <?php endif; ?>
        </div>

        <!-- 3. Sales Revenue by Payment Method Card -->
        <div class="mobile-card" style="margin-bottom: 14px;">
            <div style="font-size: 13.5px; font-weight: 800; color: var(--slate-900); margin-bottom: 8px;">
                <i class="fa-solid fa-wallet me-1" style="color: #8b5cf6;"></i> Sales Revenue by Method
            </div>
            <div id="paymentMethodsList"></div>
        </div>

        <!-- 4. Card Machine Settlement Summary Card -->
        <div class="mobile-card" style="margin-bottom: 14px;">
            <div style="font-size: 13.5px; font-weight: 800; color: var(--slate-900); margin-bottom: 8px;">
                <i class="fa-solid fa-credit-card me-1" style="color: #0d9488;"></i> Card Machine Settlements
            </div>
            <div id="cardMachineSummaryContainer">
                <div style="text-align: center; color: #94a3b8; font-size: 12px; padding: 10px;">No card machine transactions recorded</div>
            </div>
        </div>

        <!-- 5. Complete Cash In/Out Reconciliation Card -->
        <div class="mobile-card" style="margin-bottom: 14px;">
            <div style="font-size: 13.5px; font-weight: 800; color: var(--slate-900); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                <span><i class="fa-solid fa-cash-register me-1" style="color: var(--primary);"></i> Cash Reconciliation</span>
                <span id="repVarianceBadge" class="diff-badge zero" style="font-size: 10px;">Balanced</span>
            </div>

            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--slate-400); margin: 6px 0 4px;">Cash Inflows</div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);">
                <span style="color: var(--slate-600);">&bull; Opening Float:</span>
                <strong id="repOpeningCash">LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);">
                <span style="color: var(--slate-600);">&bull; POS Cash Sales:</span>
                <strong id="repCashSales" style="color: var(--success);">LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowCustCollections">
                <span style="color: var(--slate-600);">&bull; Customer Credit Collections:</span>
                <strong id="repCustCollections">LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowSupplierCashRefunds">
                <span style="color: var(--slate-600);">&bull; Supplier Cash Refunds:</span>
                <strong id="repSupplierCashRefunds">LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowCashIn">
                <span style="color: var(--slate-600);">&bull; Manual Float Add (Cash In):</span>
                <strong id="repCashIn">LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowOverage">
                <span style="color: var(--slate-600);">&bull; Cash Overage Adjustments:</span>
                <strong id="repOverage">LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 800; padding: 5px 0; color: var(--slate-800); background: #f8fafc; margin: 2px 0;">
                <span>Total Cash Inflows:</span>
                <span id="repTotalCashIn">LKR 0.00</span>
            </div>

            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--slate-400); margin: 10px 0 4px;">Cash Outflows</div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowCashRefunds">
                <span style="color: var(--slate-600);">&bull; Cash Returns / Refunds:</span>
                <strong id="repCashRefunds" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowSupplierCash">
                <span style="color: var(--slate-600);">&bull; Supplier Cash Payments:</span>
                <strong id="repSupplierCash" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowEmpAdvances">
                <span style="color: var(--slate-600);">&bull; Employee Cash Advances:</span>
                <strong id="repEmpAdvances" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowSalaryCash">
                <span style="color: var(--slate-600);">&bull; Salary Cash Payments:</span>
                <strong id="repSalaryCash" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowPettyReimbursements">
                <span style="color: var(--slate-600);">&bull; Petty Cash Drawer Reimbursements:</span>
                <strong id="repPettyReimbursements" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowDrawerExpenses">
                <span style="color: var(--slate-600);">&bull; Direct Drawer Expenses:</span>
                <strong id="repDrawerExpenses" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowCashOut">
                <span style="color: var(--slate-600);">&bull; Manual Float Payout (Cash Out):</span>
                <strong id="repCashOut" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);" id="rowShortage">
                <span style="color: var(--slate-600);">&bull; Shortage Adjustments:</span>
                <strong id="repShortage" style="color: var(--danger);">- LKR 0.00</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 800; padding: 5px 0; color: var(--danger); background: #fef2f2; margin: 2px 0;">
                <span>Total Cash Outflows:</span>
                <span id="repTotalCashOut">- LKR 0.00</span>
            </div>

            <!-- Net Expected vs Counted Summary -->
            <div style="margin-top: 10px; padding-top: 8px; border-top: 2px solid var(--border);">
                <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 800; padding: 4px 0;">
                    <span>Total Cash in Register:</span>
                    <span id="repExpectedDrawerCash" style="color: var(--primary-dark);">LKR 0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 3px 0; color: var(--slate-600);">
                    <span>&bull; Retained Opening Float:</span>
                    <span id="repRetainedFloat">LKR 0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 700; padding: 3px 0; color: var(--slate-800);">
                    <span>&bull; Net Expected Cash (Excl. Float):</span>
                    <span id="repNetExpectedCash">LKR 0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 900; padding: 6px 0; border-top: 1px dashed var(--border); margin-top: 4px; color: var(--slate-900);">
                    <span>Actual Counted Cash:</span>
                    <span id="repActualCountedCash">LKR 0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 800; padding: 4px 0;" id="rowVarianceSummary">
                    <span>Variance (Counted vs Expected):</span>
                    <span id="repVarianceValue">Exact (0.00)</span>
                </div>
                <div id="rowRetainedNextDay" style="display: none; justify-content: space-between; font-size: 12px; padding: 4px 0; color: var(--slate-700); border-top: 1px solid var(--border-light); margin-top: 4px;">
                    <span>Retained Float Next Day:</span>
                    <strong id="repRetainedNextDay">LKR 0.00</strong>
                </div>
                <div id="rowCashToDeposit" style="display: none; justify-content: space-between; font-size: 12.5px; font-weight: 800; padding: 4px 0; color: var(--primary-dark);">
                    <span>CASH TO DEPOSIT / TRANSFERS:</span>
                    <strong id="repCashToDeposit">LKR 0.00</strong>
                </div>
            </div>

            <!-- Destination Accounts Split -->
            <div id="sectionDestinationAccounts" style="display: none; margin-top: 10px; padding: 10px; background: #f1f5f9; border-radius: var(--radius-md);">
                <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: var(--slate-600); margin-bottom: 6px;">
                    <i class="fa-solid fa-vault me-1"></i> Cash Allocation & Destination Accounts
                </div>
                <div id="destinationAccountsList" style="font-size: 11.5px; color: var(--slate-700);"></div>
            </div>
        </div>

        <!-- 7. Physical Cash Denominations Card -->
        <div class="mobile-card" id="sectionDenominations" style="margin-bottom: 14px; display: none;">
            <div style="font-size: 13.5px; font-weight: 800; color: var(--slate-900); margin-bottom: 8px;">
                <i class="fa-solid fa-coins me-1" style="color: #f59e0b;"></i> Physical Cash Denominations
            </div>
            <div id="denominationsContainer"></div>
        </div>

        <!-- 8. Complete Transactions & Detailed Breakdown -->
        <div class="mobile-card" id="sectionMovementsDetails" style="margin-bottom: 14px;">
            <div style="font-size: 13.5px; font-weight: 800; color: var(--slate-900); margin-bottom: 8px;">
                <i class="fa-solid fa-list-check me-1" style="color: #64748b;"></i> Detailed Breakdown & Logs
            </div>
            <div id="movementsAccordionContainer"></div>
        </div>

        <!-- 9. Closing Notes Card -->
        <div class="mobile-card" id="sectionDayNotes" style="margin-bottom: 16px; display: none;">
            <div style="font-size: 13px; font-weight: 800; color: var(--slate-900); margin-bottom: 4px;">
                <i class="fa-regular fa-comment-dots me-1"></i> Register Notes & Remarks
            </div>
            <div style="font-size: 12px; color: var(--slate-600); line-height: 1.5;" id="repNotesContent"></div>
        </div>
    </div>
</div>

<script src="assets/js/day_end_pdf.js?v=20261114"></script>
<script>
    let currentSelectedDate = 'today';
    let currentDayId = 0;
    let _activeDayId = 0;
    let _dayEndRequestSeq = 0;
    window._currentDayEndReport = null;

    function downloadDayEndPdf() {
        if (!window._currentDayEndReport) {
            CurtissMobile.toast('Report data is not loaded yet.', 'error');
            return;
        }
        try {
            window.CurtissDayEndPDF.download(window._currentDayEndReport);
        } catch (err) {
            CurtissMobile.toast('Failed to generate PDF: ' + (err.message || err), 'error');
        }
    }

    function shareDayEndPdf() {
        if (!window._currentDayEndReport) {
            CurtissMobile.toast('Report data is not loaded yet.', 'error');
            return;
        }
        try {
            const p = window.CurtissDayEndPDF.share(window._currentDayEndReport);
            if (p && typeof p.catch === 'function') {
                p.catch((err) => {
                    if (err && err.name === 'AbortError') return;
                    CurtissMobile.toast('Could not share PDF: ' + (err.message || err), 'error');
                });
            }
        } catch (err) {
            CurtissMobile.toast('Failed to prepare PDF share: ' + (err.message || err), 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadDayEndReport('today');

        // Hook real-time background pulse updates
        window.addEventListener('curtiss:sync', (e) => {
            // Silently refresh active day report if on 'today' or viewing current day
            if (currentSelectedDate === 'today' || (e.detail && e.detail.changed_day_end)) {
                loadDayEndReport(currentSelectedDate, true);
            }
        });
    });

    function selectDayEndDate(preset, btnEl) {
        document.querySelectorAll('.day-seg-tab').forEach(b => b.classList.remove('active'));
        if (btnEl) {
            btnEl.classList.add('active');
        }

        document.getElementById('customDateRow').style.display = 'none';
        currentSelectedDate = preset;
        loadDayEndReport(preset);
    }

    function switchToDayEndView(target) {
        if (!window._currentDayEndReport) return;
        if (target === 'closed' && window._currentDayEndReport.closed_day_today) {
            loadDayEndReport({ day_id: window._currentDayEndReport.closed_day_today.id });
        } else if (target === 'active' && window._currentDayEndReport.live_open_day) {
            loadDayEndReport({ day_id: window._currentDayEndReport.live_open_day.id });
        }
    }

    function toggleCustomDatePicker() {
        const row = document.getElementById('customDateRow');
        const isHidden = (row.style.display === 'none' || !row.style.display);
        row.style.display = isHidden ? 'flex' : 'none';

        if (isHidden) {
            document.querySelectorAll('.day-seg-tab').forEach(b => b.classList.remove('active'));
            const btn = document.getElementById('btnDate_custom');
            if (btn) btn.classList.add('active');
        }
    }

    function applyCustomDate(dateVal) {
        if (!dateVal) return;
        currentSelectedDate = dateVal;
        document.getElementById('customDateLabel').textContent = dateVal.substring(5);
        loadDayEndReport(dateVal);
    }

    async function loadDayEndReport(dateOrPreset, isSilent = false) {
        const mySeq = ++_dayEndRequestSeq;

        if (!isSilent) {
            CurtissMobile.showLoading('Loading Day End Report...');
        }

        const res = await CurtissMobile.request('get_day_end', typeof dateOrPreset === 'object' ? dateOrPreset : { date: dateOrPreset }, 'GET');
        
        if (!isSilent) {
            CurtissMobile.hideLoading();
        }

        // Ignore stale responses if the user switched dates while this request was in flight
        if (mySeq !== _dayEndRequestSeq) {
            return;
        }

        const bannerNotFound = document.getElementById('dayNotFoundBanner');
        const contentBox = document.getElementById('dayReportContent');
        const pdfBar = document.getElementById('dayPdfActionBar');
        const activeCtaWrap = document.getElementById('dayNotFoundActiveCta');
        const btnViewActive = document.getElementById('btnViewActiveRegister');

        if (!res.success || !res.found || !res.business_day) {
            window._currentDayEndReport = null;
            if (pdfBar) pdfBar.style.display = 'none';
            bannerNotFound.style.display = 'block';
            contentBox.style.display = 'none';
            document.getElementById('dayNotFoundMsg').textContent = res.message || 'No business day records exist for ' + dateOrPreset;
            if (activeCtaWrap && btnViewActive && res.active_day && res.active_day.id) {
                activeCtaWrap.style.display = 'block';
                btnViewActive.textContent = 'View Active Register (' + (res.active_day.business_date || '') + ' • #' + res.active_day.id + ')';
                btnViewActive.onclick = () => loadDayEndReport({ day_id: res.active_day.id });
            } else if (activeCtaWrap) {
                activeCtaWrap.style.display = 'none';
            }
            return;
        }

        if (activeCtaWrap) activeCtaWrap.style.display = 'none';

        window._currentDayEndReport = res;
        if (pdfBar) pdfBar.style.display = 'flex';
        bannerNotFound.style.display = 'none';
        contentBox.style.display = 'block';

        const bday = res.business_day;
        currentDayId = bday.id;

        // Setup alternate shift switcher if on today and both closed & live shift exist
        const shiftSwitcher = document.getElementById('dayShiftSwitcher');
        const btnClosed = document.getElementById('btnSwitchClosedDay');
        const btnActive = document.getElementById('btnSwitchActiveShift');
        if (shiftSwitcher && btnClosed && btnActive) {
            if (currentSelectedDate === 'today' && res.closed_day_today && res.live_open_day) {
                shiftSwitcher.style.display = 'flex';
                document.getElementById('labelClosedDay').textContent = 'Closed Day (#' + res.closed_day_today.id + ')';
                document.getElementById('labelActiveShift').textContent = 'Live Shift (#' + res.live_open_day.id + ')';
                if (bday.id == res.closed_day_today.id) {
                    btnClosed.style.background = '#0f172a';
                    btnClosed.style.color = '#ffffff';
                    btnActive.style.background = 'transparent';
                    btnActive.style.color = '#475569';
                } else {
                    btnActive.style.background = '#0f172a';
                    btnActive.style.color = '#ffffff';
                    btnClosed.style.background = 'transparent';
                    btnClosed.style.color = '#475569';
                }
            } else {
                shiftSwitcher.style.display = 'none';
            }
        }
        const drawer = res.drawer_summary || {};
        const sales = res.sales_summary || {};
        const branchInfo = res.branch_info || {};
        const isClosed = (bday.status === 'closed');

        // 1. Header Card + Company / Branch Metadata
        const statusBadge = document.getElementById('dayStatusBadge');
        statusBadge.textContent = isClosed ? 'CLOSED' : 'OPEN';
        statusBadge.style.background = isClosed ? '#475569' : '#22c55e';

        const liveInd = document.getElementById('repLiveIndicator');
        liveInd.style.display = (!isClosed && (currentSelectedDate === 'today' || res.is_active_day)) ? 'inline-block' : 'none';

        const compMeta = document.getElementById('repCompanyMeta');
        if (branchInfo.company_name || branchInfo.branch_name) {
            compMeta.style.display = 'block';
            document.getElementById('repCompanyName').textContent = branchInfo.company_name || 'Curtiss POS';
            const bCode = branchInfo.branch_code ? ' (' + branchInfo.branch_code + ')' : '';
            document.getElementById('repBranchSub').textContent = (branchInfo.branch_name || '') + bCode;
            const addrEl = document.getElementById('repBranchAddress');
            if (branchInfo.branch_address) {
                addrEl.style.display = 'block';
                addrEl.textContent = branchInfo.branch_address;
            } else {
                addrEl.style.display = 'none';
            }
            const contactParts = [];
            if (branchInfo.branch_phone) contactParts.push('Tel: ' + branchInfo.branch_phone);
            if (branchInfo.company_whatsapp) contactParts.push('WA: ' + branchInfo.company_whatsapp);
            if (branchInfo.company_website) contactParts.push(branchInfo.company_website);
            const contactEl = document.getElementById('repBranchContact');
            if (contactParts.length > 0) {
                contactEl.style.display = 'block';
                contactEl.textContent = contactParts.join(' • ');
            } else {
                contactEl.style.display = 'none';
            }
        } else {
            compMeta.style.display = 'none';
        }

        const netSalesAmt = parseFloat(sales.net_sales || 0);
        const invCount = parseInt(sales.total_sales_count || 0, 10);
        const itemsSold = parseFloat(sales.total_items_sold || 0);
        const drawerCashAmt = isClosed
            ? parseFloat(bday.actual_cash !== null ? bday.actual_cash : (drawer.expected_cash || 0))
            : parseFloat(drawer.expected_cash || bday.opening_cash || 0);

        document.getElementById('dayHeadlineAmount').textContent = 'LKR ' + CurtissMobile.formatMoney(netSalesAmt);
        let subText = invCount + (invCount === 1 ? ' Invoice' : ' Invoices') + ' • ' + itemsSold.toFixed(2) + ' Items Sold';
        if (res.synthetic_daily) {
            subText += ' • Calendar Day';
        } else if (res.is_active_day && currentSelectedDate === 'today') {
            subText += ' • Live';
        }
        document.getElementById('dayHeadlineSub').textContent = subText;
        const heroGpEl = document.getElementById('heroGrossProfit');
        if (heroGpEl) {
            heroGpEl.textContent = 'LKR ' + CurtissMobile.formatMoney(sales.gross_profit || 0);
        }
        document.getElementById('heroDrawerCashLabel').textContent = isClosed ? 'Counted Cash' : 'Expected Cash';
        document.getElementById('heroDrawerCash').textContent = 'LKR ' + CurtissMobile.formatMoney(drawerCashAmt);
        document.getElementById('heroDiscounts').textContent = 'LKR ' + CurtissMobile.formatMoney(sales.total_discount || 0);
        const displayReportDate = (isClosed && bday.closed_at) ? String(bday.closed_at).slice(0, 10) : (bday.business_date || '-');
        document.getElementById('repBusinessDateText').textContent = displayReportDate;
        document.getElementById('repBusinessDayIdText').textContent = bday.id ? ('#' + bday.id) : 'Calendar';
        document.getElementById('dayOpenedAtText').textContent = CurtissMobile.formatDateTime(bday.opened_at);
        document.getElementById('dayCashierText').textContent = bday.opener_full_name || bday.opener_name || 'Cashier';

        if (isClosed && bday.closed_at) {
            document.getElementById('rowClosedAt').style.display = 'block';
            document.getElementById('rowCloser').style.display = 'block';
            document.getElementById('dayClosedAtText').textContent = CurtissMobile.formatDateTime(bday.closed_at);
            document.getElementById('dayCloserText').textContent = bday.closer_full_name || bday.closer_name || 'Staff';
        } else {
            document.getElementById('rowClosedAt').style.display = 'none';
            document.getElementById('rowCloser').style.display = 'none';
        }

        // 2. Cash Reconciliation Inflows
        document.getElementById('repOpeningCash').textContent = 'LKR ' + CurtissMobile.formatMoney(drawer.opening_cash ?? bday.opening_cash ?? 0);
        document.getElementById('repCashSales').textContent = 'LKR ' + CurtissMobile.formatMoney(drawer.pos_cash_sales ?? sales.cash_sales ?? 0);

        const custColCash = parseFloat(drawer.customer_cash_collections || 0);
        document.getElementById('rowCustCollections').style.display = custColCash > 0 ? 'flex' : 'none';
        document.getElementById('repCustCollections').textContent = 'LKR ' + CurtissMobile.formatMoney(custColCash);

        const supCashRef = parseFloat(drawer.supplier_cash_refunds || 0);
        document.getElementById('rowSupplierCashRefunds').style.display = supCashRef > 0 ? 'flex' : 'none';
        document.getElementById('repSupplierCashRefunds').textContent = 'LKR ' + CurtissMobile.formatMoney(supCashRef);

        const manCashIn = parseFloat(drawer.manual_cash_in || 0);
        document.getElementById('rowCashIn').style.display = manCashIn > 0 ? 'flex' : 'none';
        document.getElementById('repCashIn').textContent = 'LKR ' + CurtissMobile.formatMoney(manCashIn);

        const overage = parseFloat(drawer.overage_adjustments || bday.overage_amount || 0);
        document.getElementById('rowOverage').style.display = overage > 0 ? 'flex' : 'none';
        document.getElementById('repOverage').textContent = 'LKR ' + CurtissMobile.formatMoney(overage);

        document.getElementById('repTotalCashIn').textContent = 'LKR ' + CurtissMobile.formatMoney(drawer.total_cash_in || 0);

        // Outflows
        const cashRefunds = parseFloat(drawer.cash_refunds || 0);
        document.getElementById('rowCashRefunds').style.display = cashRefunds > 0 ? 'flex' : 'none';
        document.getElementById('repCashRefunds').textContent = '- LKR ' + CurtissMobile.formatMoney(cashRefunds);

        const supCash = parseFloat(drawer.supplier_cash_payments || 0);
        document.getElementById('rowSupplierCash').style.display = supCash > 0 ? 'flex' : 'none';
        document.getElementById('repSupplierCash').textContent = '- LKR ' + CurtissMobile.formatMoney(supCash);

        const empAdv = parseFloat(drawer.employee_advances || 0);
        document.getElementById('rowEmpAdvances').style.display = empAdv > 0 ? 'flex' : 'none';
        document.getElementById('repEmpAdvances').textContent = '- LKR ' + CurtissMobile.formatMoney(empAdv);

        const salCash = parseFloat(drawer.salary_payments || 0);
        document.getElementById('rowSalaryCash').style.display = salCash > 0 ? 'flex' : 'none';
        document.getElementById('repSalaryCash').textContent = '- LKR ' + CurtissMobile.formatMoney(salCash);

        const pettyReim = parseFloat(drawer.petty_cash_reimbursements || 0);
        document.getElementById('rowPettyReimbursements').style.display = pettyReim > 0 ? 'flex' : 'none';
        document.getElementById('repPettyReimbursements').textContent = '- LKR ' + CurtissMobile.formatMoney(pettyReim);

        const drawerExp = parseFloat(drawer.drawer_expenses || 0);
        document.getElementById('rowDrawerExpenses').style.display = drawerExp > 0 ? 'flex' : 'none';
        document.getElementById('repDrawerExpenses').textContent = '- LKR ' + CurtissMobile.formatMoney(drawerExp);

        const manCashOut = parseFloat(drawer.manual_cash_out || 0);
        document.getElementById('rowCashOut').style.display = manCashOut > 0 ? 'flex' : 'none';
        document.getElementById('repCashOut').textContent = '- LKR ' + CurtissMobile.formatMoney(manCashOut);

        const shortage = parseFloat(drawer.shortage_adjustments || bday.shortage_amount || 0);
        document.getElementById('rowShortage').style.display = shortage > 0 ? 'flex' : 'none';
        document.getElementById('repShortage').textContent = '- LKR ' + CurtissMobile.formatMoney(shortage);

        document.getElementById('repTotalCashOut').textContent = '- LKR ' + CurtissMobile.formatMoney(drawer.total_cash_out || 0);

        // Balances & Variance
        const totalExpectedInDrawer = parseFloat(drawer.expected_cash || 0);
        const retainedFloat = parseFloat(bday.retained_cash || drawer.opening_cash || 20000);
        const netExpectedExclFloat = parseFloat(bday.expected_cash !== null ? bday.expected_cash : (totalExpectedInDrawer - retainedFloat));
        const actualCounted = parseFloat(bday.actual_cash !== null ? bday.actual_cash : totalExpectedInDrawer);

        document.getElementById('repExpectedDrawerCash').textContent = 'LKR ' + CurtissMobile.formatMoney(totalExpectedInDrawer);
        document.getElementById('repRetainedFloat').textContent = 'LKR ' + CurtissMobile.formatMoney(retainedFloat);
        document.getElementById('repNetExpectedCash').textContent = 'LKR ' + CurtissMobile.formatMoney(netExpectedExclFloat);
        document.getElementById('repActualCountedCash').textContent = 'LKR ' + CurtissMobile.formatMoney(actualCounted);

        const varianceBadge = document.getElementById('repVarianceBadge');
        const varianceValEl = document.getElementById('repVarianceValue');

        if (isClosed && bday.actual_cash !== null) {
            const diff = actualCounted - netExpectedExclFloat;
            if (diff > 0.009) {
                varianceBadge.className = 'diff-badge plus';
                varianceBadge.textContent = '+ Surplus';
                varianceValEl.innerHTML = `<span style="color: var(--success); font-weight: 800;">+ LKR ${CurtissMobile.formatMoney(diff)} Surplus</span>`;
            } else if (diff < -0.009) {
                varianceBadge.className = 'diff-badge minus';
                varianceBadge.textContent = '- Shortage';
                varianceValEl.innerHTML = `<span style="color: var(--danger); font-weight: 800;">- LKR ${CurtissMobile.formatMoney(Math.abs(diff))} Shortage</span>`;
            } else {
                varianceBadge.className = 'diff-badge zero';
                varianceBadge.textContent = 'Balanced';
                varianceValEl.textContent = 'Exact (0.00)';
            }
        } else {
            varianceBadge.className = 'diff-badge zero';
            varianceBadge.textContent = 'Day In Progress';
            varianceValEl.textContent = 'Calculated at closing';
        }

        // Retained Float Next Day & Cash To Deposit
        const rowRetNext = document.getElementById('rowRetainedNextDay');
        const rowCashDep = document.getElementById('rowCashToDeposit');
        if (isClosed && bday.cash_to_deposit !== null && bday.cash_to_deposit !== undefined) {
            rowRetNext.style.display = 'flex';
            rowCashDep.style.display = 'flex';
            document.getElementById('repRetainedNextDay').textContent = 'LKR ' + CurtissMobile.formatMoney(bday.retained_cash || 0);
            document.getElementById('repCashToDeposit').textContent = 'LKR ' + CurtissMobile.formatMoney(bday.cash_to_deposit || 0);
        } else {
            rowRetNext.style.display = 'none';
            rowCashDep.style.display = 'none';
        }

        // Destination Accounts (Transfers)
        const secDest = document.getElementById('sectionDestinationAccounts');
        const destList = document.getElementById('destinationAccountsList');
        const transfers = res.closing_transfers || [];
        if (transfers.length > 0 || (bday.cash_to_deposit && parseFloat(bday.cash_to_deposit) > 0)) {
            secDest.style.display = 'block';
            let tHtml = '';
            if (transfers.length > 0) {
                tHtml = transfers.map(t => {
                    let label = 'Petty Cash (1015)';
                    if (t.destination_type === 'safe') label = 'Main Safe (1010)';
                    else if (t.destination_type === 'bank') {
                        const accInfo = t.account_number ? ' (' + t.account_number.slice(-4) + ')' : '';
                        label = 'Bank: ' + (t.bank_name || 'Bank') + accInfo;
                    }
                    return `<div style="display: flex; justify-content: space-between; padding: 3px 0;"><span>&bull; ${CurtissMobile.escapeHtml(label)}:</span><strong>LKR ${CurtissMobile.formatMoney(t.amount)}</strong></div>`;
                }).join('');
            } else if (bday.cash_to_deposit) {
                tHtml = `<div style="display: flex; justify-content: space-between; padding: 3px 0;"><span>&bull; Deposit / Safe:</span><strong>LKR ${CurtissMobile.formatMoney(bday.cash_to_deposit)}</strong></div>`;
            }
            destList.innerHTML = tHtml;
        } else {
            secDest.style.display = 'none';
        }

        // 3. Sales & Profitability
        document.getElementById('repInvoicesCount').textContent = sales.total_sales_count || 0;
        document.getElementById('repItemsSoldCount').textContent = parseFloat(sales.total_items_sold || 0).toFixed(2);
        document.getElementById('repGrossSales').textContent = 'LKR ' + CurtissMobile.formatMoney(sales.gross_sales || 0);
        document.getElementById('repTotalDiscounts').textContent = '- LKR ' + CurtissMobile.formatMoney(sales.total_discount || 0);

        const promoDisc = parseFloat(sales.promo_discount || 0);
        const manualDisc = parseFloat(sales.manual_discount || 0);
        document.getElementById('rowPromoDisc').style.display = promoDisc > 0 ? 'flex' : 'none';
        document.getElementById('repPromoDiscount').textContent = 'LKR ' + CurtissMobile.formatMoney(promoDisc);
        document.getElementById('rowManualDisc').style.display = manualDisc > 0 ? 'flex' : 'none';
        document.getElementById('repManualDiscount').textContent = 'LKR ' + CurtissMobile.formatMoney(manualDisc);

        document.getElementById('repNetSales').textContent = 'LKR ' + CurtissMobile.formatMoney(sales.net_sales || 0);
        const repCogsEl = document.getElementById('repTotalCogs');
        const repGpEl = document.getElementById('repGrossProfit');
        const repMarginEl = document.getElementById('repGrossMargin');
        if (repCogsEl) repCogsEl.textContent = 'LKR ' + CurtissMobile.formatMoney(sales.total_cogs || 0);
        if (repGpEl) repGpEl.textContent = 'LKR ' + CurtissMobile.formatMoney(sales.gross_profit || 0);
        if (repMarginEl) repMarginEl.textContent = (parseFloat(sales.gross_margin_pct || 0)).toFixed(2) + '%';

        // 4. Sales by Payment Method
        const payListEl = document.getElementById('paymentMethodsList');
        const payItems = [
            { label: 'Cash Sales', amt: sales.cash_sales, icon: 'fa-money-bill-wave', color: '#16a34a' },
            { label: 'Card Machine Sales', amt: sales.card_sales, icon: 'fa-credit-card', color: '#0284c7' },
            { label: 'Credit Sales (On Account)', amt: sales.credit_sales, icon: 'fa-file-invoice', color: '#8b5cf6' },
            { label: 'Bank / Cheque Sales', amt: sales.bank_sales, icon: 'fa-building-columns', color: '#0d9488' },
            { label: 'Return Credit Notes Redeemed', amt: sales.credit_note_sales, icon: 'fa-receipt', color: '#f59e0b' },
            { label: 'Gift Vouchers Redeemed', amt: sales.voucher_sales, icon: 'fa-gift', color: '#ec4899' },
            { label: 'Koko BNPL Sales', amt: sales.koko_sales, icon: 'fa-mobile-screen', color: '#6366f1' }
        ];

        let payHtml = '';
        payItems.forEach(p => {
            const val = parseFloat(p.amt || 0);
            if (val > 0) {
                payHtml += `
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid var(--border-light); font-size: 12px;">
                        <div><i class="fa-solid ${p.icon} me-1" style="color: ${p.color};"></i> ${p.label}:</div>
                        <div style="font-weight: 700; color: var(--slate-900);">LKR ${CurtissMobile.formatMoney(val)}</div>
                    </div>
                `;
            }
        });
        payListEl.innerHTML = payHtml || '<div style="font-size: 12px; color: #94a3b8; text-align: center; padding: 10px;">No sales transactions for this day</div>';

        // 5. Card Machine Settlements
        const cardSummary = res.card_machine_summary || {};
        const cardMachines = cardSummary.machines || [];
        const cardContainer = document.getElementById('cardMachineSummaryContainer');
        if (cardMachines.length > 0) {
            let cardHtml = cardMachines.map(m => {
                const totalAmt = parseFloat(m.total_payments || 0);
                const feeAmt   = parseFloat(m.total_fee || 0);
                const netAmt   = parseFloat(m.net_settlement || 0);
                const feePct   = parseFloat(m.fee_percentage || 0).toFixed(2);
                const bankName = m.bank_name || 'Bank';
                const accSuffix = m.account_number ? ' (' + m.account_number.slice(-4) + ')' : '';
                return `
                    <div style="padding: 8px 0; border-bottom: 1px solid var(--border-light);">
                        <div style="display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 700;">
                            <span>${CurtissMobile.escapeHtml(m.machine_name || 'Terminal')} (${CurtissMobile.escapeHtml(m.terminal_id || 'TID')})</span>
                            <span>LKR ${CurtissMobile.formatMoney(totalAmt)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--slate-500); margin-top: 2px;">
                            <span>Bank: ${CurtissMobile.escapeHtml(bankName + accSuffix)} &bull; Fee (${feePct}%): -LKR ${CurtissMobile.formatMoney(feeAmt)}</span>
                            <span style="color: var(--primary); font-weight: 700;">Net: LKR ${CurtissMobile.formatMoney(netAmt)}</span>
                        </div>
                    </div>
                `;
            }).join('');
            cardHtml += `
                <div style="margin-top: 8px; padding: 8px 10px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                    <div style="display: flex; justify-content: space-between; font-size: 11.5px; font-weight: 700; color: var(--slate-700);">
                        <span>OVERALL CARD TOTAL:</span>
                        <span>LKR ${CurtissMobile.formatMoney(cardSummary.overall_total_payments || 0)}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--danger); margin-top: 2px;">
                        <span>Total Machine Fees:</span>
                        <span>- LKR ${CurtissMobile.formatMoney(cardSummary.overall_total_fees || 0)}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 800; color: var(--primary-dark); margin-top: 3px;">
                        <span>Net Bank Settlement:</span>
                        <span>LKR ${CurtissMobile.formatMoney(cardSummary.overall_net_settlement || 0)}</span>
                    </div>
                </div>
            `;
            cardContainer.innerHTML = cardHtml;
        } else if (parseFloat(sales.card_sales || 0) > 0) {
            cardContainer.innerHTML = `
                <div style="display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 700; padding: 6px 0;">
                    <span>Total POS Card Sales</span>
                    <span>LKR ${CurtissMobile.formatMoney(sales.card_sales || 0)}</span>
                </div>
            `;
        } else {
            cardContainer.innerHTML = '<div style="text-align: center; color: #94a3b8; font-size: 12px; padding: 10px;">No card machine transactions recorded</div>';
        }

        // 6. Physical Cash Denominations
        const denomSec = document.getElementById('sectionDenominations');
        const denomBox = document.getElementById('denominationsContainer');
        const denoms = res.denominations;
        if (denoms && typeof denoms === 'object') {
            const notes = [5000, 2000, 1000, 500, 100, 50, 20];
            let dRows = '';
            let totalCount = 0;
            notes.forEach(nt => {
                const cnt = parseInt(denoms[nt] || 0);
                if (cnt > 0) {
                    totalCount += cnt;
                    const sub = cnt * nt;
                    dRows += `
                        <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);">
                            <span>Rs. ${nt.toLocaleString()} &times; ${cnt} notes</span>
                            <strong>LKR ${CurtissMobile.formatMoney(sub)}</strong>
                        </div>
                    `;
                }
            });
            const coins = parseFloat(denoms.coins || 0);
            if (coins > 0) {
                dRows += `
                    <div style="display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px solid var(--border-light);">
                        <span>Coins Total</span>
                        <strong>LKR ${CurtissMobile.formatMoney(coins)}</strong>
                    </div>
                `;
            }
            if (dRows) {
                denomSec.style.display = 'block';
                denomBox.innerHTML = `
                    ${dRows}
                    <div style="display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 800; padding: 6px 0; border-top: 1px dashed var(--border); margin-top: 4px;">
                        <span>Total Notes Count: ${totalCount} notes</span>
                        <span style="color: var(--primary-dark);">Counted: LKR ${CurtissMobile.formatMoney(actualCounted)}</span>
                    </div>
                `;
            } else {
                denomSec.style.display = 'none';
            }
        } else {
            denomSec.style.display = 'none';
        }

        // 7. Complete Detailed Receipt Breakdowns
        const accordionsEl = document.getElementById('movementsAccordionContainer');
        const custCollSec = res.customer_collections || {};
        const supPmtSec   = res.supplier_payments || {};
        const empAdvSec   = res.employee_advances || {};
        const pettyExpSec = res.petty_cash_expenses || {};
        const pettyReimSec = res.petty_cash_reimbursements || {};
        const genExpSec   = res.general_expenses || {};
        const payrollSec  = res.payroll_payments || {};
        const refundsSec  = res.refunds || {};
        const manualSec   = res.manual_movements || {};

        const collections   = custCollSec.items || [];
        const supplierPmts  = supPmtSec.items || [];
        const employeeAdvs  = empAdvSec.items || [];
        const pettyVouchers = pettyExpSec.items || [];
        const pettyReims    = pettyReimSec.items || [];
        const genExpenses   = genExpSec.items || [];
        const payrollList   = payrollSec.items || [];
        const returnsList   = refundsSec.items || [];
        const manualLogs    = manualSec.items || [];

        const fmtSource = (s) => String(s || 'Cash Drawer').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        const summaryRow = (label, amtHtml, color = 'var(--slate-800)') => `
            <div style="display: flex; justify-content: space-between; font-size: 11.5px; font-weight: 700; padding: 4px 0; color: ${color};">
                <span>${label}</span>
                <span>${amtHtml}</span>
            </div>
        `;

        let accHtml = '';

        // A. Customer Credit Collections
        if (collections.length > 0 || parseFloat(custCollSec.total || 0) > 0) {
            let body = collections.map(c => `
                <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                    <span>${CurtissMobile.escapeHtml((c.reference_no || 'COL') + ' • ' + (c.customer_name || 'Customer'))}</span>
                    <strong>LKR ${CurtissMobile.formatMoney(c.amount_paid ?? c.amount ?? 0)}</strong>
                </div>
            `).join('');
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">' +
                summaryRow('TOTAL CREDIT COLLECTED:', 'LKR ' + CurtissMobile.formatMoney(custCollSec.total || 0), 'var(--success)') +
                '</div>';
            accHtml += buildAccordion('Customer Credit Collections (' + collections.length + ')', body, true);
        }

        // B. Supplier Payments & Advances
        if (supplierPmts.length > 0 || parseFloat(supPmtSec.total || 0) > 0) {
            let body = supplierPmts.map(s => `
                <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                    <div>
                        <div style="font-weight: 600;">${CurtissMobile.escapeHtml((s.payment_no || 'PMT') + ' • ' + (s.supplier_name || 'Supplier'))}</div>
                        <div style="font-size: 10.5px; color: var(--slate-500);">${CurtissMobile.escapeHtml(fmtSource(s.payment_method))}</div>
                    </div>
                    <strong style="color: var(--danger); white-space: nowrap;">- LKR ${CurtissMobile.formatMoney(s.total_amount || 0)}</strong>
                </div>
            `).join('');
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">';
            if (parseFloat(supPmtSec.cash_amount || 0) > 0) body += summaryRow('Cash Paid:', 'LKR ' + CurtissMobile.formatMoney(supPmtSec.cash_amount), 'var(--slate-600)');
            if (parseFloat(supPmtSec.bank_amount || 0) > 0) body += summaryRow('Bank / Chq Paid:', 'LKR ' + CurtissMobile.formatMoney(supPmtSec.bank_amount), 'var(--slate-600)');
            body += summaryRow('TOTAL SUPPLIER PAYMENTS:', 'LKR ' + CurtissMobile.formatMoney(supPmtSec.total || 0), 'var(--danger)');
            body += '</div>';
            accHtml += buildAccordion('Supplier Payments & Advances (' + supplierPmts.length + ')', body, true);
        }

        // C. Employee Advance Payments
        if (employeeAdvs.length > 0 || parseFloat(empAdvSec.total || 0) > 0) {
            let body = employeeAdvs.map(ea => `
                <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                    <div>
                        <div style="font-weight: 600;">${CurtissMobile.escapeHtml((ea.advance_no ? ea.advance_no + ' • ' : '') + (ea.employee_name || 'Employee'))}</div>
                        <div style="font-size: 10.5px; color: var(--slate-500);">${CurtissMobile.escapeHtml(fmtSource(ea.payment_method))}</div>
                    </div>
                    <strong style="color: var(--danger); white-space: nowrap;">- LKR ${CurtissMobile.formatMoney(ea.amount || 0)}</strong>
                </div>
            `).join('');
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">';
            if (parseFloat(empAdvSec.cash_amount || 0) > 0) body += summaryRow('Cash Advances:', 'LKR ' + CurtissMobile.formatMoney(empAdvSec.cash_amount), 'var(--slate-600)');
            if (parseFloat(empAdvSec.bank_amount || 0) > 0) body += summaryRow('Bank / Other Advances:', 'LKR ' + CurtissMobile.formatMoney(empAdvSec.bank_amount), 'var(--slate-600)');
            body += summaryRow('TOTAL EMPLOYEE ADVANCES:', 'LKR ' + CurtissMobile.formatMoney(empAdvSec.total || 0), 'var(--danger)');
            body += '</div>';
            accHtml += buildAccordion('Employee Advance Payments (' + employeeAdvs.length + ')', body, true);
        }

        // D. Petty Cash Operating Expenses
        if (pettyVouchers.length > 0 || parseFloat(pettyExpSec.total || 0) > 0) {
            let body = pettyVouchers.map(v => `
                <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                    <div>
                        <div style="font-weight: 600;">${CurtissMobile.escapeHtml((v.voucher_no ? v.voucher_no + ' • ' : '') + (v.category_name || 'Operating Expense'))}</div>
                        <div style="font-size: 10.5px; color: var(--slate-500);">Payee: ${CurtissMobile.escapeHtml(v.payee || 'Payee')}</div>
                    </div>
                    <strong style="color: var(--danger); white-space: nowrap;">- LKR ${CurtissMobile.formatMoney(v.amount || 0)}</strong>
                </div>
            `).join('');
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">' +
                summaryRow('TOTAL PETTY CASH EXPENSES:', 'LKR ' + CurtissMobile.formatMoney(pettyExpSec.total || 0), 'var(--danger)') +
                '</div>';
            accHtml += buildAccordion('Petty Cash Operating Expenses (' + pettyVouchers.length + ')', body, true);
        }

        // E. Petty Cash Fund Reimbursements
        if (pettyReims.length > 0 || parseFloat(pettyReimSec.total || 0) > 0) {
            let body = pettyReims.map(pr => `
                <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                    <span>${CurtissMobile.escapeHtml((pr.reimbursement_no ? pr.reimbursement_no + ' • ' : '') + 'From ' + fmtSource(pr.source_type))}</span>
                    <strong>LKR ${CurtissMobile.formatMoney(pr.amount || 0)}</strong>
                </div>
            `).join('');
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">';
            if (parseFloat(pettyReimSec.drawer_amount || 0) > 0) body += summaryRow('From Cash Drawer:', 'LKR ' + CurtissMobile.formatMoney(pettyReimSec.drawer_amount), 'var(--slate-600)');
            body += summaryRow('TOTAL REIMBURSED TO PETTY CASH:', 'LKR ' + CurtissMobile.formatMoney(pettyReimSec.total || 0), 'var(--primary-dark)');
            body += '</div>';
            accHtml += buildAccordion('Petty Cash Reimbursements (' + pettyReims.length + ')', body, true);
        }

        // F. Centralized Business Expenses
        const genCats = genExpSec.category_breakdown || {};
        if (genExpenses.length > 0 || parseFloat(genExpSec.total || 0) > 0) {
            let body = '';
            const catKeys = Object.keys(genCats);
            if (catKeys.length > 0) {
                body += '<div style="font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: var(--slate-500); margin-bottom: 3px;">By Category</div>';
                catKeys.forEach(cName => {
                    body += summaryRow('&bull; ' + CurtissMobile.escapeHtml(cName), 'LKR ' + CurtissMobile.formatMoney(genCats[cName]), 'var(--slate-700)');
                });
            }
            if (genExpenses.length > 0) {
                body += '<div style="font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: var(--slate-500); margin: 6px 0 3px;">Itemized Entries</div>';
                body += genExpenses.map(ge => `
                    <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                        <div>
                            <div style="font-weight: 600;">${CurtissMobile.escapeHtml((ge.expense_no || 'EXP') + ' • ' + (ge.category_name || 'Expense'))}</div>
                            <div style="font-size: 10.5px; color: var(--slate-500);">${CurtissMobile.escapeHtml((ge.payee || ge.description || '') + (ge.payment_method ? ' [' + fmtSource(ge.payment_method) + ']' : ''))}</div>
                        </div>
                        <strong style="color: var(--danger); white-space: nowrap;">- LKR ${CurtissMobile.formatMoney(ge.amount || 0)}</strong>
                    </div>
                `).join('');
            }
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">';
            if (parseFloat(genExpSec.cash_drawer || 0) > 0) body += summaryRow('From Cash Drawer:', 'LKR ' + CurtissMobile.formatMoney(genExpSec.cash_drawer), 'var(--slate-600)');
            if (parseFloat(genExpSec.bank || 0) > 0) body += summaryRow('From Bank:', 'LKR ' + CurtissMobile.formatMoney(genExpSec.bank), 'var(--slate-600)');
            if (parseFloat(genExpSec.cash_in_hand || 0) > 0) body += summaryRow('From Cash in Hand:', 'LKR ' + CurtissMobile.formatMoney(genExpSec.cash_in_hand), 'var(--slate-600)');
            if (parseFloat(genExpSec.petty_cash || 0) > 0) body += summaryRow('From Petty Cash:', 'LKR ' + CurtissMobile.formatMoney(genExpSec.petty_cash), 'var(--slate-600)');
            if (parseFloat(genExpSec.unpaid || 0) > 0) body += summaryRow('Unpaid / Payable:', 'LKR ' + CurtissMobile.formatMoney(genExpSec.unpaid), '#d97706');
            body += summaryRow('TOTAL BUSINESS EXPENSES:', 'LKR ' + CurtissMobile.formatMoney(genExpSec.total || 0), 'var(--danger)');
            body += '</div>';
            accHtml += buildAccordion('Centralized Business Expenses (' + genExpenses.length + ')', body, true);
        }

        // G. Payroll Salary Disbursements
        if (payrollList.length > 0 || parseFloat(payrollSec.total || 0) > 0) {
            let body = payrollList.map(pp => `
                <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                    <div>
                        <div style="font-weight: 600;">${CurtissMobile.escapeHtml(pp.employee_name || 'Employee')}</div>
                        <div style="font-size: 10.5px; color: var(--slate-500);">${CurtissMobile.escapeHtml((pp.period_name || 'Salary') + ' • ' + fmtSource(pp.payment_method))}</div>
                    </div>
                    <strong style="color: var(--danger); white-space: nowrap;">- LKR ${CurtissMobile.formatMoney(pp.amount || 0)}</strong>
                </div>
            `).join('');
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">';
            if (parseFloat(payrollSec.cash_amount || 0) > 0) body += summaryRow('Salary Cash:', 'LKR ' + CurtissMobile.formatMoney(payrollSec.cash_amount), 'var(--slate-600)');
            if (parseFloat(payrollSec.bank_amount || 0) > 0) body += summaryRow('Salary Bank:', 'LKR ' + CurtissMobile.formatMoney(payrollSec.bank_amount), 'var(--slate-600)');
            body += summaryRow('TOTAL SALARIES PAID:', 'LKR ' + CurtissMobile.formatMoney(payrollSec.total || 0), 'var(--danger)');
            body += '</div>';
            accHtml += buildAccordion('Payroll Salary Disbursements (' + payrollList.length + ')', body, true);
        }

        // H. Sales Returns & Store Credits
        if (returnsList.length > 0 || parseFloat(refundsSec.total || 0) > 0) {
            let body = returnsList.map(ret => `
                <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                    <div>
                        <div style="font-weight: 600;">#${CurtissMobile.escapeHtml((ret.return_no || ret.id) + ' • ' + (ret.customer_name || 'Customer'))}</div>
                        <div style="font-size: 10.5px; color: var(--slate-500);">${CurtissMobile.escapeHtml(ret.settlement_label || ret.refund_method || '')}</div>
                    </div>
                    <strong style="white-space: nowrap;">LKR ${CurtissMobile.formatMoney(ret.amount || 0)}</strong>
                </div>
            `).join('');
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">';
            if (parseFloat(refundsSec.cash_amount || 0) > 0) body += summaryRow('Cash Refunds:', 'LKR ' + CurtissMobile.formatMoney(refundsSec.cash_amount), 'var(--danger)');
            if (parseFloat(refundsSec.credit_notes_amount || 0) > 0) body += summaryRow('Store Credit Notes:', 'LKR ' + CurtissMobile.formatMoney(refundsSec.credit_notes_amount), 'var(--slate-600)');
            body += summaryRow('TOTAL RETURNS PROCESSED:', 'LKR ' + CurtissMobile.formatMoney(refundsSec.total || 0), 'var(--slate-900)');
            body += '</div>';
            accHtml += buildAccordion('Sales Returns & Store Credits (' + returnsList.length + ')', body, true);
        }

        // I. Manual Cash Adjustments
        if (manualLogs.length > 0 || parseFloat(manualSec.total_in || 0) > 0 || parseFloat(manualSec.total_out || 0) > 0) {
            let body = manualLogs.map(ml => {
                const isIn = (ml.movement_type === 'cash_in' || String(ml.direction || '').toLowerCase() === 'in');
                const desc = [ml.reason, ml.notes].filter(Boolean).join(' - ') || 'Manual';
                return `
                    <div style="display: flex; justify-content: space-between; font-size: 11.5px; padding: 4px 0; border-bottom: 1px solid var(--border-light); gap: 8px;">
                        <span>${isIn ? '+ Cash In' : '- Cash Out'}: ${CurtissMobile.escapeHtml(desc)}</span>
                        <strong style="color: ${isIn ? 'var(--success)' : 'var(--danger)'}; white-space: nowrap;">LKR ${CurtissMobile.formatMoney(ml.amount || 0)}</strong>
                    </div>
                `;
            }).join('');
            body += '<div style="margin-top: 4px; border-top: 1px dashed var(--border); padding-top: 3px;">';
            if (parseFloat(manualSec.total_in || 0) > 0) body += summaryRow('Total Cash In (+):', 'LKR ' + CurtissMobile.formatMoney(manualSec.total_in), 'var(--success)');
            if (parseFloat(manualSec.total_out || 0) > 0) body += summaryRow('Total Cash Out (-):', 'LKR ' + CurtissMobile.formatMoney(manualSec.total_out), 'var(--danger)');
            body += '</div>';
            accHtml += buildAccordion('Manual Cash Adjustments (' + manualLogs.length + ')', body, true);
        }

        document.getElementById('sectionMovementsDetails').style.display = accHtml ? 'block' : 'none';
        accordionsEl.innerHTML = accHtml || '<div style="font-size: 12px; color: #94a3b8; text-align: center; padding: 6px;">No itemized outflows recorded</div>';

        // 8. Notes
        const secNotes = document.getElementById('sectionDayNotes');
        if (bday.notes && bday.notes.trim()) {
            secNotes.style.display = 'block';
            document.getElementById('repNotesContent').textContent = bday.notes;
        } else {
            secNotes.style.display = 'none';
        }
    }

    function buildAccordion(title, contentHtml, openByDefault = true) {
        return `
            <details ${openByDefault ? 'open' : ''} style="margin-bottom: 8px; border: 1px solid var(--border-light); border-radius: var(--radius-sm); padding: 8px 10px; background: #fafafa;">
                <summary style="font-size: 12px; font-weight: 800; color: var(--slate-800); cursor: pointer; outline: none;">
                    ${CurtissMobile.escapeHtml(title)}
                </summary>
                <div style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed var(--border-light);">
                    ${contentHtml}
                </div>
            </details>
        `;
    }
</script>

<?php require_once __DIR__ . '/nav.php'; ?>
