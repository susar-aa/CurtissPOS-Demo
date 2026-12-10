<?php
/**
 * Curtiss POS - Bulk Goods Received Note (Bulk GRN) View
 * Professional Excel-like Stock Receiving & Spreadsheet Import System.
 * Features:
 * - Empty spreadsheet grid with editable cells and Excel keyboard navigation
 * - Direct copy/paste from Microsoft Excel (multi-cell/multi-row TSV/CSV)
 * - XLSX / XLS / CSV file import with SheetJS & automatic column mapping
 * - Intelligent Product Code / Name autocomplete with Master Catalog auto-fill
 * - Existing product detection (preserves master information, no duplicates)
 * - On-the-fly new product creation with Brand, Category, Supplier and Title-Case auto-naming
 * - Bidirectional real-time margin & selling price calculation
 * - Dynamic price-lot matching & status indicators
 * - Atomic GRN draft & approval posting with full double-entry accounting integration
 */
?>
<link rel="stylesheet" href="assets/css/curtiss_select.css">
<!-- SheetJS for client-side Excel XLSX/XLS/CSV parsing -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<!-- Floating Top-Right Action Header -->
<div id="curtiss-floating-header-right" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px;">
    <a href="grns" class="po-top-btn po-btn-ghost">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Cancel
    </a>
    <button type="button" class="po-top-btn po-btn-ghost" onclick="triggerExcelFileInput()" style="border-color: #10b981; color: #047857; background: #ecfdf5;" title="Import spreadsheet file (.xlsx, .xls, .csv)">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Import Excel/CSV
    </button>
    <button type="button" class="po-top-btn po-btn-ghost" onclick="openExcelPasteModal()" style="border-color: #6366f1; color: #4338ca; background: #eef2ff;" title="Paste copied cells from Microsoft Excel">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
        Paste from Excel
    </button>
    <button type="button" class="po-top-btn po-btn-ghost" onclick="addBlankRows(10)" style="border-color: #3b82f6; color: #1d4ed8; background: #eff6ff;" title="Add 10 empty rows to grid">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
        + Add Rows
    </button>
    <button type="button" class="po-top-btn po-btn-primary" onclick="submitBulkGrn(false)" id="btnSaveDraft">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
        Save GRN (Draft)
        <kbd class="po-kbd">Ctrl+S</kbd>
    </button>
    <?php if (Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)): ?>
    <button type="button" class="po-top-btn po-btn-success" onclick="submitBulkGrn(true)" id="btnSaveApprove" style="background: #16a34a; color: #ffffff; border-color: #15803d; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.25);">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        Save & Post to Stock
    </button>
    <?php endif; ?>
</div>

<!-- Hidden File Input for Excel Import -->
<input type="file" id="excelFileInput" accept=".xlsx, .xls, .csv" style="display: none;" onchange="handleExcelFileSelected(event)">

<style>
/* ── Reset & Fixed Screen Viewport (100% Screen-Fit Guaranteed) ── */
#curtiss-dock { display: none !important; }
html, body {
    height: 100vh !important;
    max-height: 100vh !important;
    overflow: hidden !important;
    margin: 0 !important;
    padding: 0 !important;
}
.app-container, .app-main {
    height: 100vh !important;
    max-height: 100vh !important;
    overflow: hidden !important;
    margin: 0 !important;
    padding: 0 !important;
}
.app-content {
    padding: 60px 14px 6px 14px !important;
    height: 100vh !important;
    max-height: 100vh !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    box-sizing: border-box !important;
}

.bulk-panel-root {
    width: 100%;
    max-width: 100%;
    height: 100% !important;
    max-height: 100% !important;
    flex: 1 !important;
    min-height: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    box-sizing: border-box !important;
    overflow: hidden !important;
    padding-bottom: 0 !important;
    font-family: inherit;
}

/* ── Top Buttons ── */
.po-top-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 32px;
    padding: 0 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.18s ease;
    white-space: nowrap;
    font-family: inherit;
    box-sizing: border-box;
}
.po-btn-ghost {
    background: rgba(255, 255, 255, 0.95);
    border-color: rgba(226, 232, 240, 0.9);
    color: #0f172a;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}
.po-btn-ghost:hover { background: #ffffff; border-color: #cbd5e1; transform: translateY(-1px); }
.po-btn-primary { background: #0f172a; color: #ffffff; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.22); }
.po-btn-primary:hover { background: #1e293b; transform: translateY(-1px); }
.po-btn-success:hover { background: #15803d; transform: translateY(-1px); }
.po-kbd {
    display: inline-block;
    padding: 1px 4px;
    font-size: 9.5px;
    font-weight: 800;
    line-height: 1;
    color: #94a3b8;
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 3px;
    margin-left: 3px;
}

/* ── Upper Grid & Cards (Compact & Elegant) ── */
.po-upper-grid {
    display: grid;
    grid-template-columns: 290px 1fr;
    gap: 8px;
    margin-bottom: 5px;
    flex-shrink: 0;
}
.po-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.02);
    display: flex;
    flex-direction: column;
}
.po-card-strip {
    background: #0f172a;
    color: #ffffff;
    padding: 4px 10px;
    font-size: 0.66rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
    height: 24px;
    box-sizing: border-box;
}
.po-card-body {
    padding: 5px 8px;
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: #ffffff;
}
.po-invoice-grid {
    display: grid;
    grid-template-columns: 120px 1fr 105px 105px 105px 125px;
    gap: 6px;
    align-items: center;
    width: 100%;
    box-sizing: border-box;
}
.po-field-label {
    display: block;
    font-size: 0.62rem;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.po-input {
    width: 100%;
    height: 28px;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    padding: 0 6px;
    font-size: 0.74rem;
    color: #0f172a;
    background: #ffffff;
    outline: none;
    box-sizing: border-box;
    transition: all 0.15s ease;
}
.po-input:focus { border-color: #0f172a; box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.08); }

/* ── Mode & Filter Bar ── */
.bulk-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    padding: 3px 8px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    margin-bottom: 5px;
    flex-shrink: 0;
    height: 36px;
    box-sizing: border-box;
    flex-wrap: nowrap;
}
.mode-toggle-group {
    display: inline-flex;
    background: #f1f5f9;
    padding: 2px;
    border-radius: 6px;
    gap: 2px;
}
.mode-toggle-btn {
    padding: 3px 10px;
    border-radius: 5px;
    border: none;
    font-size: 10.5px;
    font-weight: 800;
    cursor: pointer;
    background: transparent;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.15s ease;
}
.mode-toggle-btn.active {
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}
.bulk-search-box {
    position: relative;
    flex: 1;
    max-width: 260px;
}
.bulk-search-box svg {
    position: absolute;
    left: 8px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
}
.bulk-search-input {
    width: 100%;
    height: 28px;
    padding: 0 8px 0 28px;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    font-size: 11px;
    outline: none;
    background: #f8fafc;
    box-sizing: border-box;
    transition: all 0.15s ease;
}
.bulk-search-input:focus {
    background: #ffffff;
    border-color: #0f172a;
    box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.08);
}

/* ── Excel-Style Spreadsheet Table ── */
.bulk-table-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.02);
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.prod-table-scroll {
    overflow-y: auto;
    overflow-x: auto;
    flex: 1;
    min-height: 0;
    position: relative;
}
.excel-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 11px;
}
.excel-table th {
    background: #f8fafc;
    color: #64748b;
    font-size: 9px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 6px 6px;
    position: sticky;
    top: 0;
    z-index: 20;
    border-bottom: 2px solid #cbd5e1;
    border-right: 1px solid #e2e8f0;
    white-space: nowrap;
    user-select: none;
    box-sizing: border-box;
}
.excel-table th:last-child { border-right: none; }
.excel-table tbody tr {
    height: 34px;
    min-height: 34px;
    border-bottom: 1px solid #e2e8f0;
    transition: background 0.1s ease;
}
.excel-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
.excel-table tbody tr:nth-child(odd)  { background: #ffffff; }
.excel-table tbody tr:hover            { background: #f1f5f9 !important; }
.excel-table tbody tr.row-active       { background: #eff6ff !important; }
.excel-table tbody tr.row-new          { background: #fffbeb !important; }
.excel-table tbody tr.row-error        { background: #fef2f2 !important; }

.excel-table td {
    height: 34px;
    padding: 1px 3px;
    font-size: 11px;
    color: #1e293b;
    vertical-align: middle;
    box-sizing: border-box;
    border-right: 1px solid #f1f5f9;
    border-bottom: 1px solid #f1f5f9;
}
.excel-table td:last-child { border-right: none; }

/* Grid Editable Inputs & Controls */
.grid-cell-input {
    width: 100%;
    height: 28px;
    border: 1px solid transparent;
    border-radius: 4px;
    padding: 0 5px;
    font-size: 11px;
    font-family: inherit;
    color: #0f172a;
    background: transparent;
    box-sizing: border-box;
    outline: none;
    transition: all 0.12s ease;
}
.grid-cell-input:hover {
    border-color: #cbd5e1;
    background: #ffffff;
}
.grid-cell-input:focus {
    border-color: #2563eb !important;
    background: #ffffff !important;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.25) !important;
}
.grid-cell-num {
    text-align: right;
    font-family: monospace;
    font-weight: 700;
}
.grid-cell-qty {
    text-align: center;
    font-family: monospace;
    font-weight: 800;
    color: #0f172a;
}
.grid-cell-code {
    font-family: monospace;
    font-weight: 700;
    color: #1e293b;
}

/* Grid Cell Select Dropdown */
.grid-cell-select {
    width: 100%;
    height: 28px;
    border: 1px solid #e2e8f0;
    border-radius: 4px;
    padding: 0 4px;
    font-size: 10.5px;
    font-family: inherit;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
    outline: none;
    cursor: pointer;
    transition: all 0.12s ease;
}
.grid-cell-select:focus {
    border-color: #2563eb !important;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.25) !important;
}

/* In-Cell CurtissSearchableSelect for Category & Master Data */
.excel-table .curtiss-searchable-select {
    width: 100%;
}
.excel-table .c-select-trigger {
    height: 28px !important;
    min-height: 28px !important;
    padding: 0 6px !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    border-radius: 4px !important;
    border: 1px solid #e2e8f0 !important;
    background: #ffffff !important;
    box-sizing: border-box !important;
}
.excel-table .c-select-trigger:focus,
.excel-table .c-select-trigger.active {
    border-color: #2563eb !important;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.25) !important;
}
.excel-table .c-select-text {
    font-size: 11px !important;
    font-weight: 600 !important;
    color: #1e293b !important;
}
.excel-table .c-select-arrow svg {
    width: 10px !important;
    height: 10px !important;
}

/* Locked Master Data Cell Display */
.grid-cell-locked {
    display: block;
    width: 100%;
    padding: 2px 6px;
    font-size: 10.5px;
    color: #475569;
    background: #f1f5f9;
    border-radius: 4px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    border: 1px solid #e2e8f0;
    box-sizing: border-box;
}

/* Price Lot Status Badges */
.lot-match-badge {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 1px 6px;
    border-radius: 999px;
    font-size: 9px;
    font-weight: 800;
    white-space: nowrap;
    text-transform: uppercase;
    font-family: monospace;
}
.lot-badge-matched { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
.lot-badge-new { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
.lot-badge-custom { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }

/* Update Master Product Name Button in Grid Cell */
.btn-update-name {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 22px;
    padding: 0 7px;
    font-size: 10px;
    font-weight: 700;
    background: #0284c7;
    color: #ffffff;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(0,0,0,0.12);
    z-index: 5;
    white-space: nowrap;
    transition: background 0.15s ease, transform 0.1s ease;
}
.btn-update-name:hover { background: #0369a1; }
.btn-update-name:active { transform: scale(0.96); }

/* Autocomplete Suggestion Popup */
.grid-autocomplete-box {
    position: absolute;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    z-index: 1000;
    max-height: 240px;
    overflow-y: auto;
    width: 440px;
    display: none;
}
.grid-auto-item {
    padding: 6px 9px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: background 0.1s ease;
}
.grid-auto-item:last-child { border-bottom: none; }
.grid-auto-item:hover, .grid-auto-item.selected { background: #eff6ff; }
.grid-auto-title { font-weight: 700; font-size: 11.5px; color: #0f172a; }
.grid-auto-sub {
    font-size: 10px;
    color: #64748b;
    display: flex;
    gap: 8px;
    margin-top: 1px;
}
.grid-auto-price {
    font-family: monospace;
    font-weight: 800;
    font-size: 10.5px;
    color: #2563eb;
    text-align: right;
}

/* ── Fixed Bottom Summary Bar ── */
.bulk-bottom-panel {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 4px 12px;
    margin-top: 4px;
    margin-bottom: 0 !important;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.04);
    height: 44px;
    box-sizing: border-box;
}
.bulk-summary-chip { display: flex; align-items: baseline; gap: 5px; }
.bulk-summary-label {
    font-size: 9.5px;
    font-weight: 800;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.04em;
    white-space: nowrap;
}
.bulk-summary-val {
    font-size: 12px;
    font-weight: 800;
    font-family: monospace;
    color: #0f172a;
    white-space: nowrap;
}

/* Modal Backdrops */
.excel-modal-backdrop {
    position: fixed;
    top: 0; left: 0; width: 100vw; height: 100vh;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(2px);
    z-index: 2000;
    display: none;
    align-items: center;
    justify-content: center;
}
.excel-modal-dialog {
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    width: 90vw;
    max-width: 720px;
    max-height: 85vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.excel-modal-header {
    padding: 12px 16px;
    background: #0f172a;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.excel-modal-body {
    padding: 14px 16px;
    overflow-y: auto;
    flex: 1;
}
.excel-modal-footer {
    padding: 10px 16px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}
</style>

<div class="bulk-panel-root">
    <!-- Sleek Compact Headline Strip -->
    <div style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; height: 22px;">
        <div style="display: flex; align-items: center; gap: 6px;">
            <div style="width: 7px; height: 7px; border-radius: 50%; background: #0f172a;"></div>
            <h1 class="inv-title" style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.01em;">Bulk Goods Received Note (Bulk GRN)</h1>
            <span style="background: #ecfdf5; color: #047857; padding: 1px 7px; border-radius: 999px; font-size: 10px; font-weight: 800; border: 1px solid #a7f3d0;">
                Spreadsheet Mode
            </span>
        </div>
        <div style="font-size: 0.70rem; color: #64748b; font-weight: 600;">
            Receiving Branch: <strong style="color: #0f172a;"><?= View::escape($activeBranchName) ?></strong>
        </div>
    </div>

    <!-- Alert Box -->
    <div id="bulkAlertBox" style="display: none; padding: 6px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; margin-bottom: 4px;"></div>

    <form id="bulkGrnForm" onsubmit="event.preventDefault(); submitBulkGrn(false);" style="display: flex; flex-direction: column; flex: 1; min-height: 0; overflow: hidden;">
        <!-- Upper Grid: Supplier Card & Invoice Details Card -->
        <div class="po-upper-grid">
            <!-- Supplier Card -->
            <div class="po-card">
                <div class="po-card-strip">
                    <div style="display: flex; align-items: center; gap: 5px;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>SUPPLIER / VENDOR *</span>
                    </div>
                    <span id="suppCodeBadge" style="font-size: 9px; font-weight: 800; background: rgba(255,255,255,0.15); padding: 1px 5px; border-radius: 3px; font-family: monospace;">SELECT</span>
                </div>
                <div class="po-card-body">
                    <div>
                        <select name="supplier_id" id="bulkSupplierSelect" class="curtiss-select-enhance" data-create-type="supplier" onchange="onSupplierChange(this.value)" required>
                            <option value="">-- Select Supplier --</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= $s['id'] ?>">
                                    <?= View::escape($s['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Dynamic Supplier Info -->
                    <div id="suppInfoBox" style="margin-top: 2px;">
                        <div id="suppEmptyPlaceholder" style="padding: 2px; text-align: center; color: #94a3b8; font-size: 0.68rem;">
                            Choose supplier to link items & track payables
                        </div>
                        <div id="suppDetailsContent" style="display: none;">
                            <div id="suppOutstandingAlert" style="display: none; background: #fef2f2; border: 1px solid #fecaca; border-radius: 4px; padding: 1px 5px; font-size: 0.68rem; font-weight: 700; color: #b91c1c; justify-content: space-between; align-items: center;">
                                <span>⚠️ Payables:</span>
                                <span id="suppOutstandingVal" style="font-family: monospace;">LKR 0.00</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1px;">
                                <div id="suppContactLine" style="font-size: 0.68rem; color: #64748b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">—</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Invoice Details Card -->
            <div class="po-card">
                <div class="po-card-strip">
                    <div style="display: flex; align-items: center; gap: 5px;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>INVOICE & RECEIVING SCHEDULE</span>
                    </div>
                    <span style="font-size: 9.5px; font-weight: 700; color: #94a3b8;">PROCUREMENT DETAILS</span>
                </div>
                <div class="po-card-body">
                    <div class="po-invoice-grid">
                        <div>
                            <label class="po-field-label">GRN NUMBER</label>
                            <div style="font-size: 0.76rem; font-weight: 800; color: #0284c7; background: #f0f9ff; padding: 4px 6px; border-radius: 5px; border: 1px solid #bae6fd; font-family: monospace; display: flex; align-items: center; gap: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; height: 28px; box-sizing: border-box;">
                                <span><?= View::escape($nextGrnNumber) ?></span>
                            </div>
                        </div>
                        <div>
                            <label class="po-field-label">SUPPLIER INVOICE NO *</label>
                            <input type="text" name="supplier_invoice_no" id="supplierInvoiceNoInput" class="po-input" placeholder="e.g. INV-2026-001" required>
                        </div>
                        <div>
                            <label class="po-field-label">INVOICE DATE</label>
                            <input type="date" name="supplier_invoice_date" id="supplierInvoiceDateInput" class="po-input" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div>
                            <label class="po-field-label">PAYMENT DUE DATE</label>
                            <input type="date" name="payment_due_date" id="paymentDueDateInput" class="po-input">
                        </div>
                        <div>
                            <label class="po-field-label">RECEIVED DATE *</label>
                            <input type="date" name="received_date" id="receivedDateInput" class="po-input" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div>
                            <label class="po-field-label">BILLED INVOICE (LKR) *</label>
                            <input type="number" step="0.01" min="0" name="supplier_invoice_amount" id="supplierInvoiceAmountInput" class="po-input" value="0.00" style="font-family: monospace; font-weight: 800; text-align: right;" oninput="updateSummaryCalculations()" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mode & Filter Toolbar -->
        <div class="bulk-toolbar">
            <div style="display: flex; align-items: center; gap: 6px;">
                <div class="mode-toggle-group">
                    <button type="button" class="mode-toggle-btn active" id="btnModeExcel" onclick="switchMode('excel')">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 3h18v18H3zM3 9h18M3 15h18M9 3v18M15 3v18"/></svg>
                        Excel Spreadsheet Grid
                    </button>
                    <button type="button" class="mode-toggle-btn" id="btnModeCatalog" onclick="switchMode('catalog')">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 6h16M4 12h16M4 18h7"/></svg>
                        Supplier Catalog List (<span id="catProdCount">0</span>)
                    </button>
                </div>

                <button type="button" class="po-top-btn po-btn-ghost" onclick="addBlankRows(5)" style="height: 28px; padding: 0 9px; font-size: 10.5px;">
                    + 5 Rows
                </button>
                <button type="button" class="po-top-btn po-btn-ghost" onclick="clearEmptyGridRows()" style="height: 28px; padding: 0 9px; font-size: 10.5px; color: #dc2626; border-color: #fecaca;">
                    Clear Empty Rows
                </button>
                <button type="button" class="po-top-btn po-btn-ghost" onclick="clearAllGridRows()" style="height: 28px; padding: 0 9px; font-size: 10.5px; color: #dc2626; border-color: #fca5a5; background: #fef2f2;" title="Clear all entered spreadsheet rows and reset">
                    Clear All
                </button>
                <button type="button" class="po-top-btn po-btn-ghost" onclick="downloadExcelTemplate()" style="height: 28px; padding: 0 9px; font-size: 10.5px; color: #0284c7; border-color: #bae6fd; background: #f0f9ff;" title="Download standard Excel import & copy-paste template (.xlsx)">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Template (.xlsx)
                </button>
            </div>

            <!-- Real-time Filter & Search Box -->
            <div style="display: flex; align-items: center; gap: 8px; flex: 1; justify-content: flex-end;">
                <div class="bulk-search-box">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="bulkGridSearch" class="bulk-search-input" placeholder="Search rows by Code, Name, Barcode..." autocomplete="off" oninput="filterGridRows(this.value)">
                </div>

                <div style="font-size: 10.5px; font-weight: 700; color: #64748b; white-space: nowrap;">
                    Rows: <span id="gridTotalRowsCount">0</span> (<span id="gridValidRowsCount" style="color: #2563eb;">0 with QTY</span>)
                </div>
            </div>
        </div>

        <!-- Excel-Style Entry Grid Panel (Full 13-Column Master Catalog View) -->
        <div class="bulk-table-panel" id="excelGridPanel">
            <div class="prod-table-scroll" id="gridScrollArea">
                <table class="excel-table" id="excelGridTable">
                    <thead>
                        <tr>
                            <th style="width: 28px; min-width: 28px; text-align: center;">#</th>
                            <th style="width: 140px; min-width: 130px; text-align: left;">BARCODE *</th>
                            <th style="min-width: 200px; text-align: left;">PRODUCT NAME *</th>
                            <th style="width: 130px; min-width: 120px; text-align: left;">BRAND *</th>
                            <th style="width: 130px; min-width: 120px; text-align: left;">CATEGORY *</th>
                            <th style="width: 65px; min-width: 60px; text-align: center;">QTY *</th>
                            <th style="width: 105px; min-width: 95px; text-align: right;">COST PRICE (LKR) *</th>
                            <th style="width: 80px; min-width: 75px; text-align: right;">DISCOUNT (%)</th>
                            <th style="width: 75px; min-width: 70px; text-align: right;">MARGIN (%)</th>
                            <th style="width: 100px; min-width: 90px; text-align: right;">SELLING (LKR) *</th>
                            <th style="width: 105px; min-width: 95px; text-align: right;">TOTAL (LKR)</th>
                            <th style="width: 115px; min-width: 105px; text-align: center;">STATUS</th>
                            <th style="width: 95px; min-width: 90px; text-align: center;">EXPIRY</th>
                            <th style="width: 80px; min-width: 75px; text-align: left;">BATCH</th>
                            <th style="width: 34px; min-width: 34px; text-align: center;">DEL</th>
                        </tr>
                    </thead>
                    <tbody id="excelGridTbody">
                        <!-- Dynamic spreadsheet rows injected here -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Catalog Mode Panel (Hidden by default, available on toggle) -->
        <div class="bulk-table-panel" id="catalogModePanel" style="display: none;">
            <div class="prod-table-scroll">
                <table class="excel-table" id="catalogTable">
                    <thead>
                        <tr>
                            <th style="width: 32px; text-align: center;">#</th>
                            <th style="width: 140px; text-align: left;">BARCODE</th>
                            <th style="min-width: 200px; text-align: left;">PRODUCT NAME</th>
                            <th style="width: 75px; text-align: center;">STOCK</th>
                            <th style="width: 95px; text-align: right;">COST (LKR)</th>
                            <th style="width: 95px; text-align: right;">SELLING (LKR)</th>
                            <th style="width: 120px; text-align: left;">LOT SELECTOR</th>
                            <th style="width: 75px; text-align: center;">GRN QTY</th>
                            <th style="width: 95px; text-align: right;">LINE TOTAL</th>
                            <th style="width: 55px; text-align: center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="catalogTbody">
                        <tr>
                            <td colspan="11" style="text-align: center; padding: 40px; color: #94a3b8;">
                                Select a supplier to load catalog products, or use the Excel Spreadsheet Grid mode.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Fixed Bottom Summary Bar (Screen Anchored) -->
        <div class="bulk-bottom-panel">
            <div style="flex: 1; max-width: 360px;">
                <input type="text" name="notes" id="bulkGrnNotes" class="po-input" placeholder="Remarks & receiving notes (goods condition, delivery vehicle)..." style="height: 28px; padding: 0 8px; font-size: 0.72rem;">
            </div>

            <!-- Summary Chips -->
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: nowrap;">
                <div class="bulk-summary-chip">
                    <span class="bulk-summary-label">Total Lines:</span>
                    <span class="bulk-summary-val" id="summaryTotalLines">0</span>
                </div>
                <div class="bulk-summary-chip">
                    <span class="bulk-summary-label">With Qty:</span>
                    <span class="bulk-summary-val" id="summaryItemsWithQty" style="color: #2563eb;">0</span>
                </div>
                <div class="bulk-summary-chip">
                    <span class="bulk-summary-label">Rec Qty:</span>
                    <span class="bulk-summary-val" id="summaryTotalQty">0</span>
                </div>
                <div class="bulk-summary-chip">
                    <span class="bulk-summary-label">Actual Total:</span>
                    <span class="bulk-summary-val" id="summaryActualTotal" style="color: #0f172a;">LKR 0.00</span>
                </div>
                <div class="bulk-summary-chip">
                    <span class="bulk-summary-label">Billed:</span>
                    <span class="bulk-summary-val" id="summaryBilledTotal">LKR 0.00</span>
                </div>
                <div class="bulk-summary-chip">
                    <span class="bulk-summary-label">Variance:</span>
                    <span class="bulk-summary-val" id="summaryVariance" style="color: #15803d;">0.00</span>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Autocomplete Floating Dropdown -->
<div id="gridAutocompleteMenu" class="grid-autocomplete-box"></div>

<!-- Excel Direct Paste Modal -->
<div id="excelPasteModal" class="excel-modal-backdrop">
    <div class="excel-modal-dialog">
        <div class="excel-modal-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
                <span style="font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em;">Paste Multiple Rows From Microsoft Excel</span>
            </div>
            <button type="button" onclick="closeExcelPasteModal()" style="background: transparent; border: none; color: #94a3b8; font-size: 20px; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="excel-modal-body">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <p style="font-size: 11.5px; color: #475569; margin: 0;">
                    Copy columns from your Excel spreadsheet (or download template) and press <strong>Ctrl+V</strong> below:
                </p>
                <button type="button" onclick="downloadExcelTemplate()" class="po-top-btn po-btn-ghost" style="height: 26px; padding: 0 10px; font-size: 10.5px; border-color: #0284c7; color: #0284c7; background: #f0f9ff;" title="Download Excel template (.xlsx)">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Download Template (.xlsx)
                </button>
            </div>
            <textarea id="excelPasteTextarea" class="po-input" placeholder="Paste copied Excel cells here (Ctrl+V)..." style="width: 100%; height: 200px; font-family: monospace; font-size: 11.5px; padding: 10px; resize: vertical;" autofocus></textarea>
            
            <div style="margin-top: 10px; display: flex; align-items: center; gap: 12px;">
                <label style="font-size: 11.5px; color: #334155; font-weight: 700; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="checkbox" id="pasteHasHeader" checked> First row is header (skip first row)
                </label>
                <label style="font-size: 11.5px; color: #334155; font-weight: 700; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    <input type="checkbox" id="pasteAppendMode" checked> Append to existing rows
                </label>
            </div>
            <div id="pastePreviewSummary" style="margin-top: 8px; font-size: 11.5px; color: #0284c7; font-weight: 700; display: none;"></div>
        </div>
        <div class="excel-modal-footer">
            <button type="button" class="po-top-btn po-btn-ghost" onclick="closeExcelPasteModal()">Cancel</button>
            <button type="button" class="po-top-btn po-btn-primary" onclick="processPastedExcelData()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Apply to Grid
            </button>
        </div>
    </div>
</div>

<!-- Quick Add Modal (Brand / Category / Supplier) -->
<div id="quickAddModal" class="excel-modal-backdrop">
    <div class="excel-modal-dialog" style="max-width: 440px;">
        <div class="excel-modal-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span id="quickAddModalTitle" style="font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em;">Quick Add Brand</span>
            </div>
            <button type="button" onclick="closeQuickAddModal()" style="background: transparent; border: none; color: #94a3b8; font-size: 20px; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <div class="excel-modal-body">
            <input type="hidden" id="quickAddType" value="">
            <input type="hidden" id="quickAddRowIdx" value="">
            
            <div style="margin-bottom: 12px;">
                <label id="quickAddNameLabel" class="po-field-label">NAME *</label>
                <input type="text" id="quickAddNameInput" class="po-input" placeholder="Enter name..." autofocus onkeydown="if(event.key==='Enter'){event.preventDefault();submitQuickAdd();}">
            </div>
            <div id="quickAddPhoneGroup" style="margin-bottom: 12px; display: none;">
                <label class="po-field-label">PHONE NUMBER (OPTIONAL)</label>
                <input type="text" id="quickAddPhoneInput" class="po-input" placeholder="e.g. 0771234567">
            </div>
            <div id="quickAddError" style="display: none; color: #dc2626; font-size: 11.5px; font-weight: 700; margin-top: 4px;"></div>
        </div>
        <div class="excel-modal-footer">
            <button type="button" class="po-top-btn po-btn-ghost" onclick="closeQuickAddModal()">Cancel</button>
            <button type="button" class="po-top-btn po-btn-primary" id="btnSubmitQuickAdd" onclick="submitQuickAdd()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Save & Select
            </button>
        </div>
    </div>
</div>

<script src="assets/js/curtiss_select.js"></script>
<script>
/**
 * Curtiss POS - Excel-Like Bulk GRN Interactive Client Engine
 */
let gridRows = [];              // Master array of grid row data objects
let nextRowId = 1;              // Unique internal row identifier
let activeCellCoords = null;    // { rowIdx, colName }
let suppInstance = null;
let currentMode = 'excel';       // 'excel' | 'catalog'
let catalogProducts = [];       // Loaded catalog products for catalog mode
let debounceTimer = null;
let activeAutocompleteRowIdx = null;

// Brands, Categories, Branches, and Suppliers master reference for row selectors and auto-generation
const masterBrands = <?= json_encode(array_values(array_map(function($b) { return ['id' => (int)$b['id'], 'name' => $b['name']]; }, $brands ?? []))) ?>;
const masterCategories = <?= json_encode(array_values(array_map(function($c) { return ['id' => (int)$c['id'], 'name' => $c['name']]; }, $categories ?? []))) ?>;
const masterBranches = <?= json_encode(array_values(array_map(function($br) { return ['id' => (int)$br['id'], 'name' => $br['name'], 'code' => $br['code'] ?? '']; }, $branches ?? []))) ?>;
const masterSuppliers = <?= json_encode(array_values(array_map(function($s) { return ['id' => (int)$s['id'], 'name' => $s['name']]; }, $suppliers ?? []))) ?>;
let defaultBranchId = <?= (int)$activeBranchId ?>;
let defaultBranchName = <?= json_encode($activeBranchName) ?>;
window.defaultBranchId = defaultBranchId;

document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize searchable supplier select
    const suppSelect = document.getElementById('bulkSupplierSelect');
    if (suppSelect && window.CurtissSearchableSelect) {
        suppInstance = CurtissSearchableSelect.attach(suppSelect);
    }

    // 2. Add initial 15 blank spreadsheet rows
    addBlankRows(15);

    // 3. Global keyboard shortcuts: Ctrl+S to save
    window.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
            e.preventDefault();
            submitBulkGrn(false);
        }
    });

    // 4. Intercept clipboard paste on grid scroll area
    const gridArea = document.getElementById('gridScrollArea');
    if (gridArea) {
        gridArea.addEventListener('paste', handleGridDirectPaste);
    }

    // 5. Hide autocomplete menu when clicking outside
    document.addEventListener('click', (e) => {
        const autoMenu = document.getElementById('gridAutocompleteMenu');
        if (autoMenu && !autoMenu.contains(e.target) && !e.target.classList.contains('grid-autocomplete-target')) {
            autoMenu.style.display = 'none';
        }
    });

    // 6. Real-time Brand & Category Creation Sync across all rows
    document.addEventListener('curtiss:item-created', (e) => {
        if (!e.detail) return;
        
        if (e.detail.type === 'brand') {
            const newBrand = { id: parseInt(e.detail.id), name: e.detail.name };
            if (!masterBrands.some(b => b.id === newBrand.id)) {
                masterBrands.push(newBrand);
            }
            if (e.detail.targetElement && e.detail.targetElement.dataset.rowIdx !== undefined) {
                const rowIdx = parseInt(e.detail.targetElement.dataset.rowIdx);
                if (gridRows[rowIdx]) {
                    gridRows[rowIdx].brandId = newBrand.id;
                    gridRows[rowIdx].brandName = newBrand.name;
                    autoGenerateProductName(rowIdx, true);
                }
            }
            // Propagate to all other brand selects in grid
            document.querySelectorAll('#excelGridTbody select.curtiss-select-enhance[data-create-type="brand"]').forEach(sel => {
                if (sel._curtissSelect && !Array.from(sel.options).some(o => parseInt(o.value) === newBrand.id)) {
                    sel._curtissSelect.addItem(newBrand.id, newBrand.name, false);
                }
            });
        } else if (e.detail.type === 'category') {
            const newCat = { id: parseInt(e.detail.id), name: e.detail.name };
            if (!masterCategories.some(c => c.id === newCat.id)) {
                masterCategories.push(newCat);
            }
            if (e.detail.targetElement && e.detail.targetElement.dataset.rowIdx !== undefined) {
                const rowIdx = parseInt(e.detail.targetElement.dataset.rowIdx);
                if (gridRows[rowIdx]) {
                    gridRows[rowIdx].categoryId = newCat.id;
                    gridRows[rowIdx].categoryName = newCat.name;
                    autoGenerateProductName(rowIdx, true);
                }
            }
            // Propagate to all other category selects in grid
            document.querySelectorAll('#excelGridTbody select.curtiss-select-enhance[data-create-type="category"]').forEach(sel => {
                if (sel._curtissSelect && !Array.from(sel.options).some(o => parseInt(o.value) === newCat.id)) {
                    sel._curtissSelect.addItem(newCat.id, newCat.name, false);
                }
            });
        }
    });
});

/**
 * Capitalize first letters of words for Title Case
 */
function capitalizeWords(str) {
    if (!str) return '';
    return str.toString().toLowerCase().replace(/\b\w/g, function(letter) {
        return letter.toUpperCase();
    });
}

/**
 * Add N blank rows to the Excel Spreadsheet Grid
 */
function addBlankRows(count = 10) {
    const topSupplierId = parseInt(document.getElementById('bulkSupplierSelect')?.value) || (masterSuppliers.length ? masterSuppliers[0].id : 1);
    const topSupplierObj = masterSuppliers.find(s => s.id == topSupplierId);

    for (let i = 0; i < count; i++) {
        const rowId = nextRowId++;
        gridRows.push({
            id: rowId,
            productId: null,
            productCode: '',
            productName: '',
            originalProductName: '',
            autoGeneratedName: '',
            isManualName: false,
            barcode: '',
            brandId: '',
            brandName: '',
            categoryId: '',
            categoryName: '',
            branchId: defaultBranchId,
            branchName: defaultBranchName,
            supplierId: topSupplierId,
            supplierName: topSupplierObj ? topSupplierObj.name : '',
            quantity: '',
            cost: '',
            margin: '',
            sellingPrice: '',
            discount: '',
            lineTotal: 0.00,
            lotStatus: 'new', // 'matched' | 'new' | 'custom'
            lotId: null,
            lotNumber: '',
            expiryDate: '',
            batchNumber: '',
            isNewProduct: true,
            hasExpiry: false
        });
    }
    renderGridTable();
    updateSummaryCalculations();
}

/**
 * Render the Excel Spreadsheet Grid
 */
function renderGridTable() {
    const tbody = document.getElementById('excelGridTbody');
    if (!tbody) return;

    // Clean up any previously attached searchable selects on grid rows
    document.querySelectorAll('#excelGridTbody select.curtiss-select-enhance').forEach(sel => {
        if (sel._curtissSelect && typeof sel._curtissSelect.destroy === 'function') {
            sel._curtissSelect.destroy();
        }
    });

    let html = '';
    gridRows.forEach((row, idx) => {
        const lineTotalFormatted = formatMoney(row.lineTotal || 0);
        const lotBadgeHtml = renderLotStatusBadge(row);
        const rowClass = (parseFloat(row.quantity) > 0) ? (row.isNewProduct ? 'row-new' : 'row-active') : '';

        // Brand Cell (Enhanced with Inline Quick Brand Creation System)
        let brandHtml = '';
        if (!row.isNewProduct && row.productId) {
            brandHtml = `<span class="grid-cell-locked" title="From Product Master: ${escapeHtml(row.brandName)}">${escapeHtml(row.brandName || '—')}</span>`;
        } else {
            let brandOpts = `<option value="">-- Select Brand --</option>`;
            brandOpts += masterBrands.map(b => `<option value="${b.id}" ${b.id == row.brandId ? 'selected' : ''}>${escapeHtml(b.name)}</option>`).join('');
            brandOpts += `<option value="__quick_add__" style="color: #0284c7; font-weight: 700;">+ Quick Add Brand...</option>`;
            brandHtml = `<select class="grid-cell-select curtiss-select-enhance" id="cell_brand_${row.id}" data-create-type="brand" data-row-idx="${idx}" onchange="onRowBrandChange(${idx}, this.value)" style="width: 100%;">${brandOpts}</select>`;
        }

        // Category Cell (Enhanced with Inline Quick Category Creation System)
        let categoryHtml = '';
        if (!row.isNewProduct && row.productId) {
            categoryHtml = `<span class="grid-cell-locked" title="From Product Master: ${escapeHtml(row.categoryName)}">${escapeHtml(row.categoryName || '—')}</span>`;
        } else {
            let catOpts = `<option value="">-- Select Category --</option>`;
            catOpts += masterCategories.map(c => `<option value="${c.id}" ${c.id == row.categoryId ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('');
            catOpts += `<option value="__quick_add__" style="color: #0284c7; font-weight: 700;">+ Quick Add Category...</option>`;
            categoryHtml = `<select class="grid-cell-select curtiss-select-enhance" id="cell_cat_${row.id}" data-create-type="category" data-row-idx="${idx}" onchange="onRowCategoryChange(${idx}, this.value)" style="width: 100%;">${catOpts}</select>`;
        }

        html += `
        <tr id="gridRow_${row.id}" class="${rowClass}" data-row-idx="${idx}">
            <td style="text-align: center; color: #94a3b8; font-weight: 700; font-family: monospace;">${idx + 1}</td>
            
            <!-- 1. Barcode * (Scan / Enter / Auto-generate) -->
            <td>
                <div style="position: relative; display: flex; align-items: center; width: 100%;">
                    <input type="text" class="grid-cell-input grid-cell-code grid-autocomplete-target" 
                        id="cell_bc_${row.id}" 
                        value="${escapeHtml(row.barcode)}" 
                        placeholder="Scan / Barcode" 
                        autocomplete="off"
                        style="padding-right: 28px;"
                        ${(row.productId && !row.isNewProduct) ? 'title="Product Master Barcode"' : ''}
                        onfocus="onCellFocus(${idx}, 'barcode')"
                        oninput="onBarcodeInput(${idx}, this.value)"
                        onkeydown="handleCellKeydown(event, ${idx}, 'barcode')">
                    <button type="button" 
                        id="btn_gen_bc_${row.id}" 
                        onclick="event.stopPropagation(); generateBarcodeForRow(${idx});" 
                        title="Auto-generate unique system barcode"
                        style="position: absolute; right: 2px; width: 22px; height: 22px; padding: 0; min-height: 22px; border: none; background: transparent; color: #64748b; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 5v14M8 5v14M12 5v14M17 5v14M21 5v14"/></svg>
                    </button>
                </div>
            </td>

            <!-- 2. Product Name -->
            <td>
                <div style="position: relative; display: flex; align-items: center; width: 100%;">
                    <input type="text" class="grid-cell-input grid-autocomplete-target" 
                        id="cell_name_${row.id}" 
                        value="${escapeHtml(row.productName)}" 
                        placeholder="Product Name" 
                        autocomplete="off"
                        style="${(row.productId && row.productName && row.originalProductName && row.productName.trim() !== row.originalProductName.trim()) ? 'padding-right: 74px;' : ''}"
                        onfocus="onCellFocus(${idx}, 'productName')"
                        oninput="onNameInput(${idx}, this.value)"
                        onkeydown="handleCellKeydown(event, ${idx}, 'productName')">
                    <button type="button" 
                        id="btn_update_name_${row.id}" 
                        class="btn-update-name" 
                        onclick="event.stopPropagation(); updateMasterProductName(${idx});" 
                        title="Update name in Product Master"
                        style="position: absolute; right: 3px; display: ${(row.productId && row.productName && row.originalProductName && row.productName.trim() !== row.originalProductName.trim()) ? 'inline-flex' : 'none'};">
                        Update
                    </button>
                </div>
            </td>

            <!-- 3. Brand -->
            <td>
                ${brandHtml}
            </td>

            <!-- 4. Category -->
            <td>
                ${categoryHtml}
            </td>

            <!-- 5. Quantity -->
            <td>
                <input type="number" step="1" min="0" class="grid-cell-input grid-cell-qty" 
                    id="cell_qty_${row.id}" 
                    value="${row.quantity !== '' ? row.quantity : ''}" 
                    placeholder="0" 
                    onfocus="onCellFocus(${idx}, 'quantity')"
                    oninput="onQtyChange(${idx}, this.value)"
                    onkeydown="handleCellKeydown(event, ${idx}, 'quantity')">
            </td>

            <!-- 6. Cost Price -->
            <td>
                <input type="number" step="0.01" min="0" class="grid-cell-input grid-cell-num" 
                    id="cell_cost_${row.id}" 
                    value="${row.cost !== '' ? row.cost : ''}" 
                    placeholder="0.00" 
                    onfocus="onCellFocus(${idx}, 'cost')"
                    oninput="onCostChange(${idx}, this.value)"
                    onkeydown="handleCellKeydown(event, ${idx}, 'cost')">
            </td>

            <!-- 7. Discount (%) (Positioned right next to Cost Price) -->
            <td>
                <input type="text" class="grid-cell-input grid-cell-num" 
                    id="cell_disc_${row.id}" 
                    value="${escapeHtml(row.discount)}" 
                    placeholder="0 or %" 
                    onfocus="onCellFocus(${idx}, 'discount')"
                    oninput="onDiscountChange(${idx}, this.value)"
                    onkeydown="handleCellKeydown(event, ${idx}, 'discount')">
            </td>

            <!-- 8. Margin (%) -->
            <td>
                <input type="number" step="0.01" class="grid-cell-input grid-cell-num" 
                    id="cell_margin_${row.id}" 
                    value="${row.margin !== '' ? row.margin : ''}" 
                    placeholder="0.00" 
                    onfocus="onCellFocus(${idx}, 'margin')"
                    oninput="onMarginChange(${idx}, this.value)"
                    onkeydown="handleCellKeydown(event, ${idx}, 'margin')">
            </td>

            <!-- 9. Selling Price -->
            <td>
                <input type="number" step="0.01" min="0" class="grid-cell-input grid-cell-num" 
                    id="cell_price_${row.id}" 
                    value="${row.sellingPrice !== '' ? row.sellingPrice : ''}" 
                    placeholder="0.00" 
                    onfocus="onCellFocus(${idx}, 'sellingPrice')"
                    oninput="onPriceChange(${idx}, this.value)"
                    onkeydown="handleCellKeydown(event, ${idx}, 'sellingPrice')">
            </td>

            <!-- 10. Line Total -->
            <td style="text-align: right; font-family: monospace; font-weight: 800; color: #0f172a; padding-right: 6px;">
                <span id="line_total_${row.id}">${lineTotalFormatted}</span>
            </td>

            <!-- 11. Status / Price Lot Status -->
            <td>
                <div id="lot_status_${row.id}">${lotBadgeHtml}</div>
            </td>

            <!-- 12. Expiry Date -->
            <td>
                <input type="date" class="grid-cell-input" 
                    id="cell_exp_${row.id}" 
                    value="${escapeHtml(row.expiryDate)}" 
                    onfocus="onCellFocus(${idx}, 'expiryDate')"
                    onchange="onExpiryChange(${idx}, this.value)"
                    onkeydown="handleCellKeydown(event, ${idx}, 'expiryDate')">
            </td>

            <!-- 13. Batch Number -->
            <td>
                <input type="text" class="grid-cell-input" 
                    id="cell_batch_${row.id}" 
                    value="${escapeHtml(row.batchNumber)}" 
                    placeholder="Batch" 
                    onfocus="onCellFocus(${idx}, 'batchNumber')"
                    oninput="onBatchChange(${idx}, this.value)"
                    onkeydown="handleCellKeydown(event, ${idx}, 'batchNumber')">
            </td>

            <!-- 14. Delete Row Action -->
            <td style="text-align: center;">
                <button type="button" onclick="deleteGridRow(${idx})" style="background: transparent; border: none; color: #94a3b8; cursor: pointer; padding: 4px; border-radius: 4px;" title="Delete Row">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </button>
            </td>
        </tr>`;
    });

    tbody.innerHTML = html;
    document.getElementById('gridTotalRowsCount').textContent = gridRows.length;

    // Attach CurtissSearchableSelect to Brand and Category selectors in table rows
    if (window.CurtissSearchableSelect) {
        document.querySelectorAll('#excelGridTbody select.curtiss-select-enhance[data-create-type="brand"]').forEach(sel => {
            CurtissSearchableSelect.attach(sel, {
                placeholder: '-- Select Brand --',
                searchPlaceholder: 'Search / create brand...'
            });
            sel.addEventListener('change', function() {
                const rIdx = parseInt(this.dataset.rowIdx !== undefined ? this.dataset.rowIdx : this.getAttribute('data-row-idx'));
                if (!isNaN(rIdx)) onRowBrandChange(rIdx, this.value);
            });
        });
        document.querySelectorAll('#excelGridTbody select.curtiss-select-enhance[data-create-type="category"]').forEach(sel => {
            CurtissSearchableSelect.attach(sel, {
                placeholder: '-- Select Category --',
                searchPlaceholder: 'Search / create category...'
            });
            sel.addEventListener('change', function() {
                const rIdx = parseInt(this.dataset.rowIdx !== undefined ? this.dataset.rowIdx : this.getAttribute('data-row-idx'));
                if (!isNaN(rIdx)) onRowCategoryChange(rIdx, this.value);
            });
        });
    }
}

/**
 * Render Price-Lot Status Pill
 */
function renderLotStatusBadge(row) {
    if (!row.productCode && !row.barcode && !row.productName) {
        return `<span style="color: #cbd5e1; font-size: 11px; font-style: italic;">—</span>`;
    }
    if (row.isNewProduct) {
        return `<span class="lot-match-badge lot-badge-new" title="New product lot will be created">+ NEW PROD LOT</span>`;
    }
    if (row.lotStatus === 'matched' && row.lotNumber) {
        return `<span class="lot-match-badge lot-badge-matched" title="Matches existing price lot #${row.lotNumber}">✓ LOT #${row.lotNumber}</span>`;
    }
    return `<span class="lot-match-badge lot-badge-custom" title="New price lot at this purchase rate">+ NEW LOT</span>`;
}

/**
 * Cell Focus Tracking
 */
function onCellFocus(rowIdx, colName) {
    activeCellCoords = { rowIdx, colName };
    document.querySelectorAll('#excelGridTbody tr').forEach(tr => tr.classList.remove('row-focused'));
    const tr = document.querySelector(`#excelGridTbody tr[data-row-idx="${rowIdx}"]`);
    if (tr) tr.classList.add('row-focused');
}

/**
 * Excel Keyboard Navigation (Enter moves down in column, Tab moves across columns)
 */
function handleCellKeydown(e, rowIdx, colName) {
    const cols = ['barcode', 'productName', 'quantity', 'cost', 'discount', 'margin', 'sellingPrice', 'expiryDate', 'batchNumber'];
    const colIdx = cols.indexOf(colName);

    // Auto-complete navigation if autocomplete menu is open
    const autoMenu = document.getElementById('gridAutocompleteMenu');
    if (autoMenu && autoMenu.style.display === 'block') {
        const items = autoMenu.querySelectorAll('.grid-auto-item');
        let selected = autoMenu.querySelector('.grid-auto-item.selected');
        let selIdx = selected ? Array.from(items).indexOf(selected) : -1;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (selIdx < items.length - 1) {
                if (selected) selected.classList.remove('selected');
                items[selIdx + 1].classList.add('selected');
                items[selIdx + 1].scrollIntoView({ block: 'nearest' });
            }
            return;
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (selIdx > 0) {
                if (selected) selected.classList.remove('selected');
                items[selIdx - 1].classList.add('selected');
                items[selIdx - 1].scrollIntoView({ block: 'nearest' });
            }
            return;
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (selected) {
                selected.click();
            } else if (items.length > 0) {
                items[0].click();
            }
            return;
        } else if (e.key === 'Escape') {
            autoMenu.style.display = 'none';
            return;
        }
    }

    // Excel Navigation: Enter moves DOWN to below row in the same column
    if (e.key === 'Enter') {
        e.preventDefault();
        if (e.shiftKey) {
            if (rowIdx > 0) {
                focusCell(rowIdx - 1, colName);
            }
            return;
        }

        // Direct product lookup if pressed on barcode column
        if (colName === 'barcode' || colName === 'productCode') {
            lookupProductDirect(rowIdx);
        }

        focusBelowRow(rowIdx, colName);
        return;
    }

    // Excel Navigation: Tab moves ACROSS to next column
    if (e.key === 'Tab') {
        e.preventDefault();
        if (e.shiftKey) {
            if (colIdx > 0) {
                focusCell(rowIdx, cols[colIdx - 1]);
            } else if (rowIdx > 0) {
                focusCell(rowIdx - 1, cols[cols.length - 1]);
            }
        } else {
            if (colIdx < cols.length - 1) {
                focusCell(rowIdx, cols[colIdx + 1]);
            } else {
                focusBelowRow(rowIdx, cols[0]);
            }
        }
        return;
    }

    // Up / Down arrow cell navigation
    if (e.key === 'ArrowDown') {
        if (rowIdx < gridRows.length - 1) {
            e.preventDefault();
            focusCell(rowIdx + 1, colName);
        } else {
            e.preventDefault();
            addBlankRows(1);
            focusCell(rowIdx + 1, colName);
        }
    } else if (e.key === 'ArrowUp') {
        if (rowIdx > 0) {
            e.preventDefault();
            focusCell(rowIdx - 1, colName);
        }
    }
}

/**
 * Move focus to the row below in the specified column
 */
function focusBelowRow(rowIdx, colName) {
    if (rowIdx + 1 >= gridRows.length) {
        addBlankRows(1);
    }
    setTimeout(() => {
        focusCell(rowIdx + 1, colName);
    }, 15);
}

/**
 * Focus helper
 */
function focusCell(rowIdx, colName) {
    if (rowIdx < 0 || rowIdx >= gridRows.length) return;
    const row = gridRows[rowIdx];
    if (!row) return;
    const map = {
        'barcode':     `cell_bc_${row.id}`,
        'productCode': `cell_bc_${row.id}`,
        'productName': `cell_name_${row.id}`,
        'quantity':    `cell_qty_${row.id}`,
        'cost':        `cell_cost_${row.id}`,
        'margin':      `cell_margin_${row.id}`,
        'sellingPrice':`cell_price_${row.id}`,
        'discount':    `cell_disc_${row.id}`,
        'expiryDate':  `cell_exp_${row.id}`,
        'batchNumber': `cell_batch_${row.id}`
    };
    const elId = map[colName];
    if (elId) {
        setTimeout(() => {
            const input = document.getElementById(elId);
            if (input) {
                input.focus();
                if (input.select && typeof input.select === 'function') {
                    input.select();
                }
            }
        }, 10);
    }
}

/**
 * Auto-generate product name for new products: (Brand) (Category)
 */
function autoGenerateProductName(rowIdx, force = false) {
    const row = gridRows[rowIdx];
    if (!row || !row.isNewProduct) return;
    
    // If user entered a manual custom name that is not empty and not previously auto-generated, preserve it unless forced
    if (!force && row.isManualName && row.productName && row.productName.trim() !== '' && row.productName !== (row.autoGeneratedName || '')) {
        return;
    }

    // Lookup Brand Name
    let brandName = (row.brandName || '').trim();
    if (!brandName && row.brandId) {
        const bObj = masterBrands.find(b => b.id == row.brandId);
        if (bObj) brandName = bObj.name;
    }
    if (!brandName) {
        const bSel = document.getElementById(`cell_brand_${row.id}`);
        if (bSel && bSel.selectedIndex > 0) {
            const txt = (bSel.options[bSel.selectedIndex].text || '').trim();
            if (txt && !txt.includes('-- Select') && !txt.includes('+ Quick Add')) {
                brandName = txt;
                row.brandName = txt;
            }
        }
    }

    // Lookup Category Name
    let catName = (row.categoryName || '').trim();
    if (!catName && row.categoryId) {
        const cObj = masterCategories.find(c => c.id == row.categoryId);
        if (cObj) catName = cObj.name;
    }
    if (!catName) {
        const cSel = document.getElementById(`cell_cat_${row.id}`);
        if (cSel && cSel.selectedIndex > 0) {
            const txt = (cSel.options[cSel.selectedIndex].text || '').trim();
            if (txt && !txt.includes('-- Select') && !txt.includes('+ Quick Add')) {
                catName = txt;
                row.categoryName = txt;
            }
        }
    }

    let parts = [];
    if (brandName && brandName.toLowerCase() !== 'default') parts.push(brandName);
    if (catName && catName.toLowerCase() !== 'default') parts.push(catName);

    const generated = capitalizeWords(parts.join(' ').trim());
    row.productName = generated;
    row.autoGeneratedName = generated;
    if (row.isManualName && (!row.productName || row.productName === generated)) {
        row.isManualName = false;
    }

    const nameEl = document.getElementById(`cell_name_${row.id}`);
    if (nameEl) {
        nameEl.value = generated;
    }
    checkProductNameUpdateBtn(rowIdx);
}

/**
 * Autocomplete for Barcode & Product Name
 */
function onBarcodeInput(rowIdx, val) {
    gridRows[rowIdx].barcode = val;
    gridRows[rowIdx].productCode = val;
    autoGenerateProductName(rowIdx);
    triggerAutocomplete(rowIdx, 'cell_bc_' + gridRows[rowIdx].id, val);
}

function onProductCodeInput(rowIdx, val) {
    onBarcodeInput(rowIdx, val);
}

function generateBarcodeForRow(rowIdx) {
    const row = gridRows[rowIdx];
    if (!row) return;
    fetch('bulk_grn_api.php?action=generate_barcode')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.barcode) {
                row.barcode = data.barcode;
                row.productCode = data.barcode;
                const bcInput = document.getElementById('cell_bc_' + row.id);
                if (bcInput) bcInput.value = data.barcode;
                autoGenerateProductName(rowIdx, true);
            }
        })
        .catch(console.error);
}

function onNameInput(rowIdx, val) {
    const row = gridRows[rowIdx];
    if (!row) return;
    const formatted = capitalizeWords(val);
    row.productName = formatted;

    if (formatted.trim() === '') {
        row.isManualName = false;
        row.productName = '';
        row.autoGeneratedName = '';
    } else if (formatted.trim() === (row.autoGeneratedName || '').trim()) {
        row.isManualName = false;
    } else {
        row.isManualName = true;
    }

    const nameEl = document.getElementById(`cell_name_${row.id}`);
    if (nameEl && nameEl.value !== formatted) {
        const start = nameEl.selectionStart;
        const end = nameEl.selectionEnd;
        nameEl.value = formatted;
        if (start !== null && end !== null) {
            nameEl.setSelectionRange(start, end);
        }
    }
    checkProductNameUpdateBtn(rowIdx);
    triggerAutocomplete(rowIdx, 'cell_name_' + row.id, formatted);
}

/**
 * Row Brand / Category / Supplier Dropdown Handlers
 */
function onRowBrandChange(rowIdx, val) {
    if (val === '__quick_add__') {
        openQuickAddModal('brand', rowIdx);
        return;
    }
    const row = gridRows[rowIdx];
    if (!row) return;
    row.brandId = val ? (parseInt(val) || 0) : '';
    let bObj = masterBrands.find(b => b.id == row.brandId);
    if (!bObj && val) {
        const sel = document.getElementById(`cell_brand_${row.id}`);
        const opt = sel ? sel.querySelector(`option[value="${val}"]`) : null;
        if (opt && opt.text) {
            bObj = { id: parseInt(val), name: opt.text };
            masterBrands.push(bObj);
        }
    }
    row.brandName = bObj ? bObj.name : '';
    autoGenerateProductName(rowIdx, true);
}

function onRowCategoryChange(rowIdx, val) {
    if (val === '__quick_add__') {
        openQuickAddModal('category', rowIdx);
        return;
    }
    const row = gridRows[rowIdx];
    if (!row) return;
    row.categoryId = val ? (parseInt(val) || 0) : '';
    let cObj = masterCategories.find(c => c.id == row.categoryId);
    if (!cObj && val) {
        const sel = document.getElementById(`cell_cat_${row.id}`);
        const opt = sel ? sel.querySelector(`option[value="${val}"]`) : null;
        if (opt && opt.text) {
            cObj = { id: parseInt(val), name: opt.text };
            masterCategories.push(cObj);
        }
    }
    row.categoryName = cObj ? cObj.name : '';
    autoGenerateProductName(rowIdx, true);
}

function onRowBranchChange(rowIdx, val) {
    const row = gridRows[rowIdx];
    if (!row) return;
    row.branchId = parseInt(val) || defaultBranchId;
    const bObj = masterBranches.find(b => b.id == row.branchId);
    row.branchName = bObj ? bObj.name : '';
}

function onHeaderBranchChange(newBranchId) {
    newBranchId = parseInt(newBranchId) || 1;
    defaultBranchId = newBranchId;
    window.defaultBranchId = defaultBranchId;
    const bObj = masterBranches.find(b => b.id === newBranchId);
    defaultBranchName = bObj ? bObj.name : '';
    gridRows.forEach((r, idx) => {
        if (!r.quantity || parseFloat(r.quantity) === 0) {
            r.branchId = newBranchId;
            r.branchName = defaultBranchName;
            const sel = document.getElementById(`cell_branch_${r.id}`);
            if (sel) sel.value = newBranchId;
        }
    });
}

function onRowSupplierChange(rowIdx, val) {
    if (val === '__quick_add__') {
        openQuickAddModal('supplier', rowIdx);
        return;
    }
    const row = gridRows[rowIdx];
    row.supplierId = parseInt(val);
    const sObj = masterSuppliers.find(s => s.id == row.supplierId);
    row.supplierName = sObj ? sObj.name : '';
}

/**
 * Check if Product Name was modified from Master Catalog and toggle inline Update button
 */
function checkProductNameUpdateBtn(rowIdx) {
    const row = gridRows[rowIdx];
    if (!row) return;
    const btn = document.getElementById(`btn_update_name_${row.id}`);
    const input = document.getElementById(`cell_name_${row.id}`);
    if (!btn) return;

    const currentName = (row.productName || '').trim();
    const origName = (row.originalProductName || '').trim();
    const isModified = Boolean(row.productId && currentName !== '' && origName !== '' && currentName !== origName);

    if (isModified) {
        btn.style.display = 'inline-flex';
        btn.textContent = 'Update';
        btn.disabled = false;
        btn.style.background = '#0284c7';
        btn.style.color = '#ffffff';
        if (input) input.style.paddingRight = '74px';
    } else {
        btn.style.display = 'none';
        if (input) input.style.paddingRight = '5px';
    }
}

/**
 * Update ONLY the Product Name on Product Master via AJAX
 */
function updateMasterProductName(rowIdx) {
    const row = gridRows[rowIdx];
    if (!row || !row.productId) return;
    const newName = (row.productName || '').trim();
    if (!newName) {
        alert('Product name cannot be empty.');
        return;
    }
    if (newName === (row.originalProductName || '').trim()) {
        checkProductNameUpdateBtn(rowIdx);
        return;
    }

    const autoMenu = document.getElementById('gridAutocompleteMenu');
    if (autoMenu) autoMenu.style.display = 'none';

    const btn = document.getElementById(`btn_update_name_${row.id}`);
    if (btn) {
        btn.disabled = true;
        btn.style.opacity = '0.9';
        btn.innerHTML = `<span style="display:inline-block; margin-right: 3px;">⏳</span>Saving...`;
    }

    fetch('bulk_grn_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'update_product_name',
            product_id: row.productId,
            name: newName
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            row.originalProductName = newName;
            row.productName = newName;

            gridRows.forEach((r, i) => {
                if (r.productId === row.productId) {
                    r.originalProductName = newName;
                    r.productName = newName;
                    const inp = document.getElementById(`cell_name_${r.id}`);
                    if (inp) inp.value = newName;
                    checkProductNameUpdateBtn(i);
                }
            });

            if (Array.isArray(catalogProducts)) {
                const catProd = catalogProducts.find(p => parseInt(p.id) === parseInt(row.productId));
                if (catProd) catProd.name = newName;
            }

            if (btn) {
                btn.style.opacity = '1';
                btn.style.background = '#15803d';
                btn.textContent = '✓ Updated';
                setTimeout(() => {
                    checkProductNameUpdateBtn(rowIdx);
                }, 1600);
            }
        } else {
            alert('Failed to update product name: ' + (data.message || 'Unknown error'));
            if (btn) {
                btn.disabled = false;
                btn.style.opacity = '1';
                btn.textContent = 'Update';
            }
        }
    })
    .catch(err => {
        console.error('Error updating product name:', err);
        alert('Network error while updating product name.');
        if (btn) {
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.textContent = 'Update';
        }
    });
}

function triggerAutocomplete(rowIdx, inputId, query) {
    clearTimeout(debounceTimer);
    query = query.trim();
    const autoMenu = document.getElementById('gridAutocompleteMenu');
    if (query.length < 2) {
        autoMenu.style.display = 'none';
        return;
    }

    activeAutocompleteRowIdx = rowIdx;
    debounceTimer = setTimeout(() => {
        fetch(`bulk_grn_api.php?action=search_products&q=${encodeURIComponent(query)}&limit=10`)
            .then(res => res.json())
            .then(data => {
                if (!data.success || !data.data || data.data.length === 0) {
                    showAutocompleteCreateNew(rowIdx, inputId, query);
                    return;
                }
                showAutocompleteResults(rowIdx, inputId, data.data, query);
            })
            .catch(() => {
                autoMenu.style.display = 'none';
            });
    }, 200);
}

function showAutocompleteResults(rowIdx, inputId, items, query) {
    const input = document.getElementById(inputId);
    const autoMenu = document.getElementById('gridAutocompleteMenu');
    if (!input || !autoMenu) return;

    const rect = input.getBoundingClientRect();
    autoMenu.style.top = (rect.bottom + window.scrollY) + 'px';
    autoMenu.style.left = (rect.left + window.scrollX) + 'px';

    let html = '';
    items.forEach((item, idx) => {
        const isSel = idx === 0 ? 'selected' : '';
        html += `
        <div class="grid-auto-item ${isSel}" onclick="selectAutocompleteItem(${rowIdx}, ${JSON.stringify(item).replace(/"/g, '&quot;')})">
            <div>
                <div class="grid-auto-title">${escapeHtml(item.name)}</div>
                <div class="grid-auto-sub">
                    <span>CODE: <strong style="font-family:monospace;">${escapeHtml(item.sku || '—')}</strong></span>
                    <span>BARCODE: <strong style="font-family:monospace;">${escapeHtml(item.barcode || '—')}</strong></span>
                    <span>BRAND: ${escapeHtml(item.brand_name || '—')}</span>
                </div>
            </div>
            <div class="grid-auto-price">
                <div>Cost: LKR ${parseFloat(item.cost).toFixed(2)}</div>
                <div style="color: #15803d; font-size: 10px;">Sell: LKR ${parseFloat(item.selling_price).toFixed(2)}</div>
            </div>
        </div>`;
    });

    html += `
    <div class="grid-auto-item" style="background: #f8fafc; border-top: 1px dashed #cbd5e1;" onclick="applyNewProductDetails(${rowIdx}, '${escapeHtml(query)}')">
        <div style="color: #0284c7; font-weight: 800; font-size: 11px;">
            + Not in Master? Treat "${escapeHtml(query)}" as a NEW PRODUCT
        </div>
    </div>`;

    autoMenu.innerHTML = html;
    autoMenu.style.display = 'block';
}

function showAutocompleteCreateNew(rowIdx, inputId, query) {
    const input = document.getElementById(inputId);
    const autoMenu = document.getElementById('gridAutocompleteMenu');
    if (!input || !autoMenu) return;

    const rect = input.getBoundingClientRect();
    autoMenu.style.top = (rect.bottom + window.scrollY) + 'px';
    autoMenu.style.left = (rect.left + window.scrollX) + 'px';

    autoMenu.innerHTML = `
    <div class="grid-auto-item selected" onclick="applyNewProductDetails(${rowIdx}, '${escapeHtml(query)}')">
        <div>
            <div style="font-weight: 800; color: #0284c7; font-size: 12px;">+ Create New Product: "${escapeHtml(query)}"</div>
            <div style="font-size: 10.5px; color: #64748b;">No catalog match found. This product will be created in Product Master upon GRN save.</div>
        </div>
    </div>`;
    autoMenu.style.display = 'block';
}

function selectAutocompleteItem(rowIdx, item) {
    const row = gridRows[rowIdx];
    row.productId = parseInt(item.id);
    row.productCode = item.sku || item.barcode || '';
    row.barcode = item.barcode || '';
    row.productName = item.name || '';
    row.originalProductName = item.name || '';
    row.brandId = item.brand_id ? parseInt(item.brand_id) : 1;
    row.brandName = item.brand_name || '';
    row.categoryId = item.category_id ? parseInt(item.category_id) : 1;
    row.categoryName = item.category_name || '';
    row.supplierId = item.supplier_id ? parseInt(item.supplier_id) : (parseInt(document.getElementById('bulkSupplierSelect')?.value) || 1);
    row.supplierName = item.supplier_name || '';
    row.cost = parseFloat(item.cost) || 0;
    row.sellingPrice = parseFloat(item.selling_price) || 0;
    row.hasExpiry = parseInt(item.has_expiry) === 1;
    row.isNewProduct = false;

    calculateMarginFromCostPrice(row);
    testPriceLotMatch(rowIdx);
    calculateLineTotal(rowIdx);

    const autoMenu = document.getElementById('gridAutocompleteMenu');
    if (autoMenu) autoMenu.style.display = 'none';

    renderGridTable();
    updateSummaryCalculations();

    const targetCol = (activeCellCoords && activeCellCoords.colName) ? activeCellCoords.colName : 'barcode';
    focusBelowRow(rowIdx, targetCol);
}

function applyNewProductDetails(rowIdx, query) {
    const row = gridRows[rowIdx];
    row.productId = null;
    row.originalProductName = '';
    row.isNewProduct = true;
    row.barcode = query;
    row.productCode = query;
    row.lotStatus = 'new';

    autoGenerateProductName(rowIdx, true);
    const autoMenu = document.getElementById('gridAutocompleteMenu');
    if (autoMenu) autoMenu.style.display = 'none';

    renderGridTable();
    const targetCol = (activeCellCoords && activeCellCoords.colName) ? activeCellCoords.colName : 'barcode';
    focusBelowRow(rowIdx, targetCol);
}

/**
 * Direct lookup by Barcode (when user presses Enter or imports)
 */
function lookupProductDirect(rowIdx) {
    const row = gridRows[rowIdx];
    const code = (row.barcode || row.productCode || '').trim();
    if (!code) return;

    fetch(`bulk_grn_api.php?action=lookup_product_code&code=${encodeURIComponent(code)}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.found && data.product) {
                const p = data.product;
                row.productId = parseInt(p.id);
                row.barcode = p.barcode || p.sku || code;
                row.productCode = row.barcode;
                row.originalProductName = p.name;
                row.productName = p.name;
                row.brandId = p.brand_id ? parseInt(p.brand_id) : 1;
                row.brandName = p.brand_name || '';
                row.categoryId = p.category_id ? parseInt(p.category_id) : 1;
                row.categoryName = p.category_name || '';
                row.supplierId = p.supplier_id ? parseInt(p.supplier_id) : (parseInt(document.getElementById('bulkSupplierSelect')?.value) || 1);
                row.supplierName = p.supplier_name || '';
                if (!row.cost || parseFloat(row.cost) === 0) row.cost = parseFloat(p.cost) || 0;
                if (!row.sellingPrice || parseFloat(row.sellingPrice) === 0) row.sellingPrice = parseFloat(p.selling_price) || 0;
                row.hasExpiry = parseInt(p.has_expiry) === 1;
                row.isNewProduct = false;

                calculateMarginFromCostPrice(row);
                testPriceLotMatch(rowIdx);
            } else {
                row.productId = null;
                row.originalProductName = '';
                row.isNewProduct = true;
                row.lotStatus = 'new';
                if (!row.barcode) row.barcode = code;
                row.productCode = row.barcode;
                autoGenerateProductName(rowIdx, true);
            }
            calculateLineTotal(rowIdx);
            renderGridTable();
            updateSummaryCalculations();
        })
        .catch(console.error);
}

/**
 * Check if current Cost, Price, Expiry match an existing Price Lot
 */
function testPriceLotMatch(rowIdx) {
    const row = gridRows[rowIdx];
    if (!row.productId) {
        row.lotStatus = 'new';
        row.lotId = null;
        return;
    }

    const cost = parseFloat(row.cost) || 0;
    const sp = parseFloat(row.sellingPrice) || 0;
    const exp = row.expiryDate || '';
    const batch = row.batchNumber || '';

    fetch(`bulk_grn_api.php?action=check_price_lot&product_id=${row.productId}&cost=${cost}&selling_price=${sp}&expiry_date=${encodeURIComponent(exp)}&batch_number=${encodeURIComponent(batch)}`)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.match && res.match.matches_lot) {
                row.lotStatus = 'matched';
                row.lotId = res.match.lot_id;
                row.lotNumber = res.match.lot_number;
            } else {
                row.lotStatus = 'new';
                row.lotId = null;
                row.lotNumber = '';
            }
            const badgeEl = document.getElementById(`lot_status_${row.id}`);
            if (badgeEl) badgeEl.innerHTML = renderLotStatusBadge(row);
        })
        .catch(console.error);
}

/**
 * Input Change Handlers & Bidirectional Margin Sync
 */
function onQtyChange(rowIdx, val) {
    gridRows[rowIdx].quantity = val;
    calculateLineTotal(rowIdx);
    updateSummaryCalculations();
}

function onCostChange(rowIdx, val) {
    const row = gridRows[rowIdx];
    row.cost = val;
    row.baseCost = parseFloat(val) || 0;
    const cost = parseFloat(val) || 0;

    // Recalculate selling price if margin is set, or margin if selling price is set
    if (row.margin !== '' && !isNaN(parseFloat(row.margin))) {
        const m = parseFloat(row.margin) || 0;
        row.sellingPrice = (cost * (1 + m / 100)).toFixed(2);
        const pEl = document.getElementById(`cell_price_${row.id}`);
        if (pEl) pEl.value = row.sellingPrice;
    } else if (row.sellingPrice !== '' && cost > 0) {
        const sp = parseFloat(row.sellingPrice) || 0;
        row.margin = (((sp - cost) / cost) * 100).toFixed(2);
        const mEl = document.getElementById(`cell_margin_${row.id}`);
        if (mEl) mEl.value = row.margin;
    }

    testPriceLotMatch(rowIdx);
    calculateLineTotal(rowIdx);
    updateSummaryCalculations();
}

/**
 * Apply Item-wise Discount to Cost Price Automatically
 * E.g., Cost 1000 with 10% discount updates Cost cell to 900.00
 * Line total adjusts to Qty * Cost (9000 for Qty 10)
 * Margin recalculates against the discounted real cost (900)
 */
function applyDiscountToCost(rowIdx) {
    const row = gridRows[rowIdx];
    if (!row) return;

    if (row.baseCost === undefined || row.baseCost === null || isNaN(row.baseCost) || row.baseCost === 0) {
        row.baseCost = parseFloat(row.cost) || 0;
    }

    const base = parseFloat(row.baseCost) || 0;
    const discStr = (row.discount || '').toString().trim();
    let discPct = 0;

    if (discStr) {
        discPct = parseFloat(discStr.replace('%', '')) || 0;
    }

    if (discPct > 0 && base > 0) {
        const netCost = Math.max(0, base - (base * (discPct / 100)));
        row.cost = parseFloat(netCost.toFixed(2));
    } else {
        row.cost = base > 0 ? parseFloat(base.toFixed(2)) : (row.cost !== '' ? row.cost : '');
    }

    const costEl = document.getElementById(`cell_cost_${row.id}`);
    if (costEl && row.cost !== '') {
        costEl.value = row.cost;
    }

    const currentCost = parseFloat(row.cost) || 0;
    // Recalculate selling price if margin is set, or margin if selling price is set
    if (row.margin !== '' && !isNaN(parseFloat(row.margin))) {
        const m = parseFloat(row.margin) || 0;
        row.sellingPrice = (currentCost * (1 + m / 100)).toFixed(2);
        const pEl = document.getElementById(`cell_price_${row.id}`);
        if (pEl) pEl.value = row.sellingPrice;
    } else if (row.sellingPrice !== '' && currentCost > 0) {
        const sp = parseFloat(row.sellingPrice) || 0;
        row.margin = (((sp - currentCost) / currentCost) * 100).toFixed(2);
        const mEl = document.getElementById(`cell_margin_${row.id}`);
        if (mEl) mEl.value = row.margin;
    }

    calculateLineTotal(rowIdx);
    testPriceLotMatch(rowIdx);
    updateSummaryCalculations();
}

function onMarginChange(rowIdx, val) {
    const row = gridRows[rowIdx];
    row.margin = val;
    const cost = parseFloat(row.cost) || 0;
    const m = parseFloat(val) || 0;

    if (cost > 0) {
        row.sellingPrice = (cost * (1 + m / 100)).toFixed(2);
        const pEl = document.getElementById(`cell_price_${row.id}`);
        if (pEl) pEl.value = row.sellingPrice;
    }
    testPriceLotMatch(rowIdx);
}

function onPriceChange(rowIdx, val) {
    const row = gridRows[rowIdx];
    row.sellingPrice = val;
    const cost = parseFloat(row.cost) || 0;
    const sp = parseFloat(val) || 0;

    if (cost > 0) {
        row.margin = (((sp - cost) / cost) * 100).toFixed(2);
        const mEl = document.getElementById(`cell_margin_${row.id}`);
        if (mEl) mEl.value = row.margin;
    }
    testPriceLotMatch(rowIdx);
}

function calculateMarginFromCostPrice(row) {
    const cost = parseFloat(row.cost) || 0;
    const sp = parseFloat(row.sellingPrice) || 0;
    if (cost > 0) {
        row.margin = (((sp - cost) / cost) * 100).toFixed(2);
    } else {
        row.margin = '0.00';
    }
}

function onDiscountChange(rowIdx, val) {
    gridRows[rowIdx].discount = val;
    applyDiscountToCost(rowIdx);
}

function onExpiryChange(rowIdx, val) {
    gridRows[rowIdx].expiryDate = val;
    testPriceLotMatch(rowIdx);
}

function onBatchChange(rowIdx, val) {
    gridRows[rowIdx].batchNumber = val;
    testPriceLotMatch(rowIdx);
}

/**
 * Line Total Calculation: Qty * Net Cost
 */
function calculateLineTotal(rowIdx) {
    const row = gridRows[rowIdx];
    const qty = parseFloat(row.quantity) || 0;
    const cost = parseFloat(row.cost) || 0;
    const total = Math.max(0, qty * cost);

    row.lineTotal = total;
    const lineEl = document.getElementById(`line_total_${row.id}`);
    if (lineEl) lineEl.textContent = formatMoney(row.lineTotal);

    const tr = document.getElementById(`gridRow_${row.id}`);
    if (tr) {
        tr.classList.remove('row-active', 'row-new');
        if (qty > 0) {
            tr.classList.add(row.isNewProduct ? 'row-new' : 'row-active');
        }
    }
}

/**
 * Update DOM inputs for a row after data changes
 */
function updateRowDom(rowIdx) {
    const row = gridRows[rowIdx];
    if (!row) return;
    const codeEl = document.getElementById(`cell_code_${row.id}`);
    const bcEl = document.getElementById(`cell_bc_${row.id}`);
    const nameEl = document.getElementById(`cell_name_${row.id}`);
    const costEl = document.getElementById(`cell_cost_${row.id}`);
    const marginEl = document.getElementById(`cell_margin_${row.id}`);
    const priceEl = document.getElementById(`cell_price_${row.id}`);
    const badgeEl = document.getElementById(`lot_status_${row.id}`);

    if (codeEl) codeEl.value = row.productCode || '';
    if (bcEl) bcEl.value = row.barcode || '';
    if (nameEl) nameEl.value = row.productName || '';
    if (costEl && row.cost !== '') costEl.value = row.cost;
    if (marginEl && row.margin !== '') marginEl.value = row.margin;
    if (priceEl && row.sellingPrice !== '') priceEl.value = row.sellingPrice;
    if (badgeEl) badgeEl.innerHTML = renderLotStatusBadge(row);
    checkProductNameUpdateBtn(rowIdx);
}

/**
 * Delete a row from the grid
 */
function deleteGridRow(rowIdx) {
    gridRows.splice(rowIdx, 1);
    if (gridRows.length === 0) {
        addBlankRows(5);
    } else {
        renderGridTable();
        updateSummaryCalculations();
    }
}

/**
 * Clear empty rows
 */
function clearEmptyGridRows() {
    gridRows = gridRows.filter(r => (parseFloat(r.quantity) > 0 || r.productCode.trim() !== '' || r.barcode.trim() !== '' || r.productName.trim() !== ''));
    if (gridRows.length === 0) {
        addBlankRows(10);
    } else {
        renderGridTable();
        updateSummaryCalculations();
    }
}

/**
 * Clear all rows and reset spreadsheet grid
 */
function clearAllGridRows() {
    if (!confirm('Are you sure you want to clear all rows in the spreadsheet? This will reset all entered items.')) {
        return;
    }
    gridRows = [];
    nextRowId = 1;
    addBlankRows(10);
    const searchInput = document.getElementById('bulkGridSearch');
    if (searchInput) searchInput.value = '';
    updateSummaryCalculations();
}

/**
 * Filter rows in real-time
 */
function filterGridRows(query) {
    query = query.toLowerCase().trim();
    const rows = document.querySelectorAll('#excelGridTbody tr');
    rows.forEach(tr => {
        const idx = parseInt(tr.getAttribute('data-row-idx'));
        const row = gridRows[idx];
        if (!row) return;

        const match = query === '' ||
            (row.productCode && row.productCode.toLowerCase().includes(query)) ||
            (row.barcode && row.barcode.toLowerCase().includes(query)) ||
            (row.productName && row.productName.toLowerCase().includes(query)) ||
            (row.brandName && row.brandName.toLowerCase().includes(query)) ||
            (row.categoryName && row.categoryName.toLowerCase().includes(query)) ||
            (row.supplierName && row.supplierName.toLowerCase().includes(query));

        tr.style.display = match ? '' : 'none';
    });
}

/**
 * Update Bottom Summary Calculations
 */
function updateSummaryCalculations() {
    let totalLines = gridRows.length;
    let itemsWithQty = 0;
    let totalQty = 0;
    let actualGrnTotal = 0;

    gridRows.forEach(row => {
        const qty = parseFloat(row.quantity) || 0;
        if (qty > 0) {
            itemsWithQty++;
            totalQty += qty;
            actualGrnTotal += (row.lineTotal || 0);
        }
    });

    const billedInput = document.getElementById('supplierInvoiceAmountInput');
    const billedInvoice = billedInput ? (parseFloat(billedInput.value) || 0) : 0;
    const variance = billedInvoice - actualGrnTotal;

    document.getElementById('summaryTotalLines').textContent = totalLines;
    document.getElementById('summaryItemsWithQty').textContent = itemsWithQty;
    document.getElementById('summaryTotalQty').textContent = totalQty;
    document.getElementById('summaryActualTotal').textContent = 'LKR ' + formatMoney(actualGrnTotal);
    document.getElementById('summaryBilledTotal').textContent = 'LKR ' + formatMoney(billedInvoice);

    const varEl = document.getElementById('summaryVariance');
    if (varEl) {
        varEl.textContent = (variance >= 0 ? '+' : '') + formatMoney(variance);
        varEl.style.color = Math.abs(variance) < 0.01 ? '#15803d' : (variance > 0 ? '#b45309' : '#dc2626');
    }

    const validBadge = document.getElementById('gridValidRowsCount');
    if (validBadge) validBadge.textContent = itemsWithQty + ' with QTY';
}

/**
 * Auto-create helper for Categories & Brands when pasted or imported
 */
async function ensureCategoryExists(name) {
    if (!name || !name.trim() || name.trim().toLowerCase() === 'default') return null;
    const cleanName = name.trim();
    let cat = masterCategories.find(c => c.name.toLowerCase() === cleanName.toLowerCase());
    if (cat) return cat;

    try {
        const res = await fetch('api/quick_create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type: 'category', name: cleanName })
        });
        const data = await res.json();
        if (data.success && data.id) {
            cat = { id: parseInt(data.id), name: data.name || cleanName };
            masterCategories.push(cat);
            return cat;
        }
    } catch (err) {
        console.error('Error auto-creating category:', err);
    }
    return null;
}

async function ensureBrandExists(name) {
    if (!name || !name.trim() || name.trim().toLowerCase() === 'default') return null;
    const cleanName = name.trim();
    let brand = masterBrands.find(b => b.name.toLowerCase() === cleanName.toLowerCase());
    if (brand) return brand;

    try {
        const res = await fetch('api/quick_create.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type: 'brand', name: cleanName })
        });
        const data = await res.json();
        if (data.success && data.id) {
            brand = { id: parseInt(data.id), name: data.name || cleanName };
            masterBrands.push(brand);
            return brand;
        }
    } catch (err) {
        console.error('Error auto-creating brand:', err);
    }
    return null;
}

/**
 * Download Standard Bulk GRN Excel Template (.xlsx)
 * Clean standard 12 columns: Barcode, Product Name, Brand, Category, Qty, Cost, Discount, Margin, Selling, Total, Expiry, Batch
 */
function downloadExcelTemplate() {
    if (typeof XLSX === 'undefined') {
        alert('Excel generator library is still loading. Please try again in a moment.');
        return;
    }

    const headers = [
        'Barcode',
        'Product Name',
        'Brand',
        'Category',
        'Quantity',
        'Cost Price',
        'Discount (%)',
        'Margin (%)',
        'Selling Price',
        'Total',
        'Expiry Date',
        'Batch Number'
    ];

    const sampleRows = [
        ['56458849546', 'Cotton Baby Romper', 'Cotton Kids', 'Rompers', 10, 500.00, 0, 100.00, 1000.00, 5000.00, '2027-12-31', 'BATCH-001'],
        ['AC426', 'Cashier Toy Set 12pc', 'Toy World', 'Toys', 5, 400.00, 10, 50.00, 540.00, 1800.00, '', 'BATCH-002'],
        ['', '', '', '', '', '', '', '', '', '', '', '']
    ];

    const ws = XLSX.utils.aoa_to_sheet([headers, ...sampleRows]);

    ws['!cols'] = [
        { wch: 18 }, // Barcode
        { wch: 32 }, // Product Name
        { wch: 16 }, // Brand
        { wch: 16 }, // Category
        { wch: 10 }, // Quantity
        { wch: 14 }, // Cost Price
        { wch: 14 }, // Discount (%)
        { wch: 12 }, // Margin (%)
        { wch: 14 }, // Selling Price
        { wch: 14 }, // Total
        { wch: 14 }, // Expiry Date
        { wch: 16 }  // Batch Number
    ];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Bulk_GRN_Template');
    XLSX.writeFile(wb, 'Bulk_GRN_Import_Template.xlsx');
}

/**
 * Clipboard Paste Directly Into Grid
 */
async function handleGridDirectPaste(e) {
    if (!document.activeElement || !document.activeElement.classList.contains('grid-cell-input')) {
        return;
    }

    const clipData = (e.clipboardData || window.clipboardData).getData('text');
    if (!clipData || (!clipData.includes('\t') && !clipData.includes('\n'))) {
        return;
    }

    e.preventDefault();
    const startRowIdx = activeCellCoords ? activeCellCoords.rowIdx : 0;
    const startCol = activeCellCoords ? (activeCellCoords.colName === 'productCode' ? 'barcode' : activeCellCoords.colName) : 'barcode';
    await parseAndApplySpreadsheetData(clipData, startRowIdx, false, startCol);
}

/**
 * Excel Paste Modal Handlers
 */
function openExcelPasteModal() {
    document.getElementById('excelPasteModal').style.display = 'flex';
    document.getElementById('excelPasteTextarea').value = '';
    document.getElementById('excelPasteTextarea').focus();
}

function closeExcelPasteModal() {
    document.getElementById('excelPasteModal').style.display = 'none';
}

async function processPastedExcelData() {
    const text = document.getElementById('excelPasteTextarea').value;
    const hasHeader = document.getElementById('pasteHasHeader').checked;
    const appendMode = document.getElementById('pasteAppendMode').checked;

    if (!text.trim()) {
        alert('Please paste spreadsheet cells from Excel first.');
        return;
    }

    const startRowIdx = appendMode ? findFirstBlankRowIndex() : 0;
    await parseAndApplySpreadsheetData(text, startRowIdx, hasHeader, 'barcode');
    closeExcelPasteModal();
}

function findFirstBlankRowIndex() {
    for (let i = 0; i < gridRows.length; i++) {
        if (!gridRows[i].productCode && !gridRows[i].barcode && !gridRows[i].productName && (!gridRows[i].quantity || parseFloat(gridRows[i].quantity) === 0)) {
            return i;
        }
    }
    return gridRows.length;
}

/**
 * Core Spreadsheet TSV/CSV Parser & Cell Mapper
 * Supports standard 12-column layout, dynamic header mapping, legacy 14-col/8-col layout, OR single-column paste down rows
 */
async function parseAndApplySpreadsheetData(tsvData, startRowIdx = 0, skipHeader = false, startCol = 'barcode') {
    const lines = tsvData.split(/\r\n|\n|\r/).filter(l => l.trim() !== '');
    if (lines.length === 0) return;

    let rowPointer = startRowIdx;
    let startIndex = skipHeader ? 1 : 0;

    // Detect delimiter (tab vs comma)
    const firstLine = lines[0];
    const isComma = !firstLine.includes('\t') && firstLine.includes(',');
    const delimiter = isComma ? ',' : '\t';

    function splitLineCells(line) {
        return line.split(delimiter).map(c => c.trim().replace(/^["']|["']$/g, ''));
    }

    // Detect header row if line 0 has column names
    let headerMap = null;
    if (lines.length > 0) {
        const firstLineCells = splitLineCells(lines[0]).map(c => c.toLowerCase().trim());
        const isHeader = firstLineCells.some(c => 
            c.includes('code') || c.includes('sku') || c.includes('product') || 
            c.includes('item') || c.includes('name') || c.includes('barcode') || 
            c.includes('brand') || c.includes('category') || c.includes('cat') || c.includes('qty') || 
            c.includes('cost') || c.includes('price') || c.includes('margin')
        );

        if (isHeader) {
            headerMap = {};
            firstLineCells.forEach((cell, idx) => {
                if (cell.includes('barcode')) headerMap.barcode = idx;
                else if (cell.includes('code') || cell.includes('sku')) headerMap.productCode = idx;
                else if (cell.includes('product') || cell.includes('name') || cell.includes('item') || cell.includes('desc')) headerMap.productName = idx;
                else if (cell.includes('brand')) headerMap.brand = idx;
                else if (cell.includes('category') || cell.includes('cat')) headerMap.category = idx;
                else if (cell.includes('branch')) headerMap.branch = idx;
                else if (cell.includes('qty') || cell.includes('quantity')) headerMap.quantity = idx;
                else if (cell.includes('cost')) headerMap.cost = idx;
                else if (cell.includes('margin')) headerMap.margin = idx;
                else if (cell.includes('sell') || cell.includes('price')) headerMap.sellingPrice = idx;
                else if (cell.includes('disc')) headerMap.discount = idx;
                else if (cell.includes('exp')) headerMap.expiryDate = idx;
                else if (cell.includes('batch')) headerMap.batchNumber = idx;
            });
            startIndex = 1;
        }
    }

    // Pre-scan all categories and brands in pasted data and ensure they are auto-created in master!
    const uniqueCats = new Set();
    const uniqueBrands = new Set();

    for (let i = startIndex; i < lines.length; i++) {
        const cells = splitLineCells(lines[i]);
        if (cells.length === 0 || cells.every(c => c === '')) continue;
        if (headerMap) {
            if (headerMap.category !== undefined && cells[headerMap.category]) uniqueCats.add(cells[headerMap.category].trim());
            if (headerMap.brand !== undefined && cells[headerMap.brand]) uniqueBrands.add(cells[headerMap.brand].trim());
        } else if (cells.length >= 10) {
            if (cells.length >= 12 && !cells[0].toLowerCase().includes('cbr-')) {
                // Standard 12-col layout: 0: Barcode, 1: Name, 2: Brand, 3: Category...
                if (cells[2]) uniqueBrands.add(cells[2].trim());
                if (cells[3]) uniqueCats.add(cells[3].trim());
            } else {
                // Legacy 14-col layout: 0: Code, 1: Name, 2: Barcode, 3: Brand, 4: Cat...
                if (cells[3]) uniqueBrands.add(cells[3].trim());
                if (cells[4]) uniqueCats.add(cells[4].trim());
            }
        }
    }

    // Auto-create any missing categories and brands asynchronously
    for (const cName of uniqueCats) {
        await ensureCategoryExists(cName);
    }
    for (const bName of uniqueBrands) {
        await ensureBrandExists(bName);
    }

    for (let i = startIndex; i < lines.length; i++) {
        const cells = splitLineCells(lines[i]);
        if (cells.length === 0 || cells.every(c => c === '')) continue;

        if (rowPointer >= gridRows.length) {
            addBlankRows(1);
        }

        const row = gridRows[rowPointer];

        if (cells.length === 1 && startCol) {
            // Single column paste into active column
            if (startCol === 'barcode' || startCol === 'productCode') {
                row.barcode = cells[0];
                row.productCode = cells[0];
            } else if (startCol === 'productName') {
                row.productName = cells[0];
                row.isManualName = true;
            } else if (startCol === 'quantity') {
                row.quantity = parseFloat(cells[0].replace(/[^0-9.]/g, '')) || '';
            } else if (startCol === 'cost') {
                row.cost = parseFloat(cells[0].replace(/[^0-9.]/g, '')) || '';
            } else if (startCol === 'margin') {
                row.margin = parseFloat(cells[0].replace(/[^0-9.]/g, '')) || '';
            } else if (startCol === 'sellingPrice') {
                row.sellingPrice = parseFloat(cells[0].replace(/[^0-9.]/g, '')) || '';
            } else if (startCol === 'discount') {
                row.discount = cells[0];
            } else if (startCol === 'expiryDate') {
                row.expiryDate = cells[0];
            } else if (startCol === 'batchNumber') {
                row.batchNumber = cells[0];
            } else {
                row.barcode = cells[0];
                row.productCode = cells[0];
            }
        } else if (headerMap) {
            // Map by dynamic header indexes
            const bc = (headerMap.barcode !== undefined && cells[headerMap.barcode] !== undefined) ? cells[headerMap.barcode] : 
                       ((headerMap.productCode !== undefined && cells[headerMap.productCode] !== undefined) ? cells[headerMap.productCode] : '');
            if (bc) { row.barcode = bc; row.productCode = bc; }
            if (headerMap.productName !== undefined && cells[headerMap.productName] !== undefined) { 
                row.productName = capitalizeWords(cells[headerMap.productName]); 
                row.isManualName = true; 
            }
            if (headerMap.quantity !== undefined && cells[headerMap.quantity] !== undefined) row.quantity = parseFloat(cells[headerMap.quantity].replace(/[^0-9.]/g, '')) || '';
            if (headerMap.cost !== undefined && cells[headerMap.cost] !== undefined) {
                row.baseCost = parseFloat(cells[headerMap.cost].replace(/[^0-9.]/g, '')) || '';
                row.cost = row.baseCost;
            }
            if (headerMap.discount !== undefined && cells[headerMap.discount] !== undefined) row.discount = cells[headerMap.discount];
            if (headerMap.margin !== undefined && cells[headerMap.margin] !== undefined) row.margin = parseFloat(cells[headerMap.margin].replace(/[^0-9.]/g, '')) || '';
            if (headerMap.sellingPrice !== undefined && cells[headerMap.sellingPrice] !== undefined) row.sellingPrice = parseFloat(cells[headerMap.sellingPrice].replace(/[^0-9.]/g, '')) || '';
            if (headerMap.expiryDate !== undefined && cells[headerMap.expiryDate] !== undefined) row.expiryDate = cells[headerMap.expiryDate];
            if (headerMap.batchNumber !== undefined && cells[headerMap.batchNumber] !== undefined) row.batchNumber = cells[headerMap.batchNumber];

            if (headerMap.brand !== undefined && cells[headerMap.brand]) {
                const bTxt = cells[headerMap.brand].toLowerCase().trim();
                const matchedBrand = masterBrands.find(b => b.name.toLowerCase() === bTxt);
                if (matchedBrand) { row.brandId = matchedBrand.id; row.brandName = matchedBrand.name; }
            }
            if (headerMap.category !== undefined && cells[headerMap.category]) {
                const cTxt = cells[headerMap.category].toLowerCase().trim();
                const matchedCat = masterCategories.find(c => c.name.toLowerCase() === cTxt);
                if (matchedCat) { row.categoryId = matchedCat.id; row.categoryName = matchedCat.name; }
            }
            applyDiscountToCost(rowPointer);
        } else if (cells.length === 12) {
            // Standard 12-column layout (Discount next to Cost):
            // 0: Barcode, 1: Name, 2: Brand, 3: Category, 4: Qty, 5: Cost, 6: Discount, 7: Margin, 8: Sell, 9: Total, 10: Exp, 11: Batch
            row.barcode = cells[0] || '';
            row.productCode = row.barcode;
            if (cells[1]) { row.productName = capitalizeWords(cells[1]); row.isManualName = true; }
            if (cells[2]) {
                const bTxt = cells[2].toLowerCase().trim();
                const matchedBrand = masterBrands.find(b => b.name.toLowerCase() === bTxt);
                if (matchedBrand) { row.brandId = matchedBrand.id; row.brandName = matchedBrand.name; }
            }
            if (cells[3]) {
                const cTxt = cells[3].toLowerCase().trim();
                const matchedCat = masterCategories.find(c => c.name.toLowerCase() === cTxt);
                if (matchedCat) { row.categoryId = matchedCat.id; row.categoryName = matchedCat.name; }
            }
            if (cells[4] !== undefined) row.quantity = parseFloat(cells[4].replace(/[^0-9.]/g, '')) || '';
            if (cells[5] !== undefined) {
                row.baseCost = parseFloat(cells[5].replace(/[^0-9.]/g, '')) || '';
                row.cost = row.baseCost;
            }
            if (cells[6] !== undefined) row.discount = cells[6];
            if (cells[7] !== undefined) row.margin = parseFloat(cells[7].replace(/[^0-9.]/g, '')) || '';
            if (cells[8] !== undefined) row.sellingPrice = parseFloat(cells[8].replace(/[^0-9.]/g, '')) || '';
            if (cells[10] !== undefined) row.expiryDate = cells[10];
            if (cells[11] !== undefined) row.batchNumber = cells[11];
            applyDiscountToCost(rowPointer);
        } else if (cells.length === 13 && !cells[0].toLowerCase().includes('cbr-')) {
            // Standard 13-column layout with Branch:
            // 0: Barcode, 1: Name, 2: Brand, 3: Category, 4: Branch, 5: Qty, 6: Cost, 7: Margin, 8: Sell, 9: Disc, 10: Total, 11: Exp, 12: Batch
            row.barcode = cells[0] || '';
            row.productCode = row.barcode;
            if (cells[1]) { row.productName = capitalizeWords(cells[1]); row.isManualName = true; }
            if (cells[2]) {
                const bTxt = cells[2].toLowerCase().trim();
                const matchedBrand = masterBrands.find(b => b.name.toLowerCase() === bTxt);
                if (matchedBrand) { row.brandId = matchedBrand.id; row.brandName = matchedBrand.name; }
            }
            if (cells[3]) {
                const cTxt = cells[3].toLowerCase().trim();
                const matchedCat = masterCategories.find(c => c.name.toLowerCase() === cTxt);
                if (matchedCat) { row.categoryId = matchedCat.id; row.categoryName = matchedCat.name; }
            }
            if (cells[5] !== undefined) row.quantity = parseFloat(cells[5].replace(/[^0-9.]/g, '')) || '';
            if (cells[6] !== undefined) {
                row.baseCost = parseFloat(cells[6].replace(/[^0-9.]/g, '')) || '';
                row.cost = row.baseCost;
            }
            if (cells[7] !== undefined) row.margin = parseFloat(cells[7].replace(/[^0-9.]/g, '')) || '';
            if (cells[8] !== undefined) row.sellingPrice = parseFloat(cells[8].replace(/[^0-9.]/g, '')) || '';
            if (cells[9] !== undefined) row.discount = cells[9];
            if (cells[11] !== undefined) row.expiryDate = cells[11];
            if (cells[12] !== undefined) row.batchNumber = cells[12];
            applyDiscountToCost(rowPointer);
        } else if (cells.length >= 13) {
            // Legacy 13/14-column layout support:
            // 0: Code, 1: Name, 2: Barcode, 3: Brand, 4: Category, 5: Supplier, 6: Qty, 7: Cost, 8: Margin, 9: Sell, 10: Disc, 11: Total, 12: Exp, 13: Batch
            row.barcode = cells[2] || cells[0] || '';
            row.productCode = row.barcode;
            if (cells[1]) { row.productName = capitalizeWords(cells[1]); row.isManualName = true; }
            if (cells[3]) {
                const bTxt = cells[3].toLowerCase().trim();
                const matchedBrand = masterBrands.find(b => b.name.toLowerCase() === bTxt);
                if (matchedBrand) { row.brandId = matchedBrand.id; row.brandName = matchedBrand.name; }
            }
            if (cells[4]) {
                const cTxt = cells[4].toLowerCase().trim();
                const matchedCat = masterCategories.find(c => c.name.toLowerCase() === cTxt);
                if (matchedCat) { row.categoryId = matchedCat.id; row.categoryName = matchedCat.name; }
            }
            if (cells[6] !== undefined) row.quantity = parseFloat(cells[6].replace(/[^0-9.]/g, '')) || '';
            if (cells[7] !== undefined) {
                row.baseCost = parseFloat(cells[7].replace(/[^0-9.]/g, '')) || '';
                row.cost = row.baseCost;
            }
            if (cells[8] !== undefined) row.margin = parseFloat(cells[8].replace(/[^0-9.]/g, '')) || '';
            if (cells[9] !== undefined) row.sellingPrice = parseFloat(cells[9].replace(/[^0-9.]/g, '')) || '';
            if (cells[10] !== undefined) row.discount = cells[10];
            if (cells[12] !== undefined) row.expiryDate = cells[12];
            if (cells[13] !== undefined) row.batchNumber = cells[13];
            applyDiscountToCost(rowPointer);
        } else {
            // Minimal 8-column layout fallback:
            // 0: Barcode, 1: Name, 2: Qty, 3: Cost, 4: Sell, 5: Disc, 6: Exp, 7: Batch
            row.barcode = cells[0] || '';
            row.productCode = row.barcode;
            if (cells[1]) { row.productName = cells[1]; row.isManualName = true; }
            if (cells[2] !== undefined) row.quantity = parseFloat(cells[2].replace(/[^0-9.]/g, '')) || '';
            if (cells[3] !== undefined) row.cost = parseFloat(cells[3].replace(/[^0-9.]/g, '')) || '';
            if (cells[4] !== undefined) row.sellingPrice = parseFloat(cells[4].replace(/[^0-9.]/g, '')) || '';
            if (cells[5] !== undefined) row.discount = cells[5];
            if (cells[6] !== undefined) row.expiryDate = cells[6];
            if (cells[7] !== undefined) row.batchNumber = cells[7];
        }

        lookupProductDirect(rowPointer);
        calculateLineTotal(rowPointer);
        rowPointer++;
    }

    renderGridTable();
    updateSummaryCalculations();
}

/**
 * File Import Handler (.xlsx, .xls, .csv) using SheetJS
 */
function triggerExcelFileInput() {
    document.getElementById('excelFileInput').click();
}

function handleExcelFileSelected(e) {
    const file = e.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = async function(evt) {
        try {
            const data = new Uint8Array(evt.target.result);
            const workbook = XLSX.read(data, { type: 'array' });
            const firstSheetName = workbook.SheetNames[0];
            const worksheet = workbook.Sheets[firstSheetName];
            
            const sheetRows = XLSX.utils.sheet_to_json(worksheet, { header: 1, defval: '' });
            if (!sheetRows || sheetRows.length === 0) {
                alert('Uploaded Excel sheet is empty.');
                return;
            }

            const tsvText = sheetRows.map(row => row.join('\t')).join('\n');
            const startRowIdx = findFirstBlankRowIndex();
            
            const firstCell = (sheetRows[0][0] || '').toString().toLowerCase();
            const hasHeader = firstCell.includes('barcode') || firstCell.includes('code') || firstCell.includes('sku') || firstCell.includes('item') || firstCell.includes('product');

            await parseAndApplySpreadsheetData(tsvText, startRowIdx, hasHeader, 'barcode');
            alert(`Successfully imported ${sheetRows.length} rows from ${file.name}.`);
        } catch (err) {
            console.error('Failed to parse Excel file:', err);
            alert('Error parsing Excel file: ' + err.message);
        }
    };
    reader.readAsArrayBuffer(file);
    e.target.value = '';
}

/**
 * Quick Add Modal Functions (Brand / Category / Supplier)
 */
function openQuickAddModal(type, rowIdx) {
    const modal = document.getElementById('quickAddModal');
    const title = document.getElementById('quickAddModalTitle');
    const typeInput = document.getElementById('quickAddType');
    const rowIdxInput = document.getElementById('quickAddRowIdx');
    const nameInput = document.getElementById('quickAddNameInput');
    const nameLabel = document.getElementById('quickAddNameLabel');
    const phoneGroup = document.getElementById('quickAddPhoneGroup');
    const errorDiv = document.getElementById('quickAddError');

    typeInput.value = type;
    rowIdxInput.value = rowIdx;
    nameInput.value = '';
    errorDiv.style.display = 'none';

    if (type === 'brand') {
        title.textContent = '+ Quick Add New Brand';
        nameLabel.textContent = 'BRAND NAME *';
        nameInput.placeholder = 'e.g. Baby Joy';
        phoneGroup.style.display = 'none';
    } else if (type === 'category') {
        title.textContent = '+ Quick Add New Category';
        nameLabel.textContent = 'CATEGORY NAME *';
        nameInput.placeholder = 'e.g. Baby Clothing';
        phoneGroup.style.display = 'none';
    } else if (type === 'supplier') {
        title.textContent = '+ Quick Add New Supplier';
        nameLabel.textContent = 'SUPPLIER NAME *';
        nameInput.placeholder = 'e.g. ABC Wholesalers';
        phoneGroup.style.display = 'block';
    }

    modal.style.display = 'flex';
    setTimeout(() => nameInput.focus(), 50);
}

function closeQuickAddModal() {
    const modal = document.getElementById('quickAddModal');
    if (modal) modal.style.display = 'none';
    const rowIdx = parseInt(document.getElementById('quickAddRowIdx').value);
    if (!isNaN(rowIdx) && gridRows[rowIdx]) {
        renderGridTable();
    }
}

function submitQuickAdd() {
    const type = document.getElementById('quickAddType').value;
    const rowIdx = parseInt(document.getElementById('quickAddRowIdx').value);
    const name = document.getElementById('quickAddNameInput').value.trim();
    const phone = document.getElementById('quickAddPhoneInput').value.trim();
    const errorDiv = document.getElementById('quickAddError');
    const btn = document.getElementById('btnSubmitQuickAdd');

    if (!name) {
        errorDiv.textContent = 'Please enter a name.';
        errorDiv.style.display = 'block';
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Saving...';

    fetch('api/quick_create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type, name, phone })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.textContent = 'Save & Select';
        if (data.success) {
            const newObj = { id: parseInt(data.id), name: data.name };
            if (type === 'brand') {
                masterBrands.push(newObj);
                if (!isNaN(rowIdx) && gridRows[rowIdx]) {
                    gridRows[rowIdx].brandId = newObj.id;
                    gridRows[rowIdx].brandName = newObj.name;
                    autoGenerateProductName(rowIdx, true);
                }
            } else if (type === 'category') {
                masterCategories.push(newObj);
                if (!isNaN(rowIdx) && gridRows[rowIdx]) {
                    gridRows[rowIdx].categoryId = newObj.id;
                    gridRows[rowIdx].categoryName = newObj.name;
                    autoGenerateProductName(rowIdx, true);
                }
            } else if (type === 'supplier') {
                masterSuppliers.push(newObj);
                const suppSelect = document.getElementById('bulkSupplierSelect');
                if (suppSelect) {
                    const opt = new Option(newObj.name, newObj.id);
                    suppSelect.add(opt);
                }
                if (!isNaN(rowIdx) && gridRows[rowIdx]) {
                    gridRows[rowIdx].supplierId = newObj.id;
                    gridRows[rowIdx].supplierName = newObj.name;
                }
            }
            renderGridTable();
            closeQuickAddModal();
        } else {
            errorDiv.textContent = data.message || 'Error creating entity.';
            errorDiv.style.display = 'block';
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Save & Select';
        errorDiv.textContent = 'Network error: ' + err.message;
        errorDiv.style.display = 'block';
    });
}

/**
 * Switch View Mode: 'excel' vs 'catalog'
 */
function switchMode(mode) {
    currentMode = mode;
    document.getElementById('btnModeExcel').classList.toggle('active', mode === 'excel');
    document.getElementById('btnModeCatalog').classList.toggle('active', mode === 'catalog');
    document.getElementById('excelGridPanel').style.display = (mode === 'excel') ? 'flex' : 'none';
    document.getElementById('catalogModePanel').style.display = (mode === 'catalog') ? 'flex' : 'none';

    if (mode === 'catalog') {
        renderCatalogMode();
    }
}

/**
 * Supplier Selection Change Listener
 */
function onSupplierChange(supplierId) {
    supplierId = parseInt(supplierId);
    const detailsContent = document.getElementById('suppDetailsContent');
    const emptyPlaceholder = document.getElementById('suppEmptyPlaceholder');
    const outAlert = document.getElementById('suppOutstandingAlert');
    const outVal = document.getElementById('suppOutstandingVal');
    const codeBadge = document.getElementById('suppCodeBadge');
    const contactLine = document.getElementById('suppContactLine');

    if (!supplierId) {
        if (detailsContent) detailsContent.style.display = 'none';
        if (emptyPlaceholder) emptyPlaceholder.style.display = 'block';
        if (codeBadge) codeBadge.textContent = 'SELECT';
        catalogProducts = [];
        document.getElementById('catProdCount').textContent = '0';
        return;
    }

    // Update blank rows supplier default
    const sObj = masterSuppliers.find(s => s.id == supplierId);
    gridRows.forEach(r => {
        if (r.isNewProduct && !r.productId) {
            r.supplierId = supplierId;
            if (sObj) r.supplierName = sObj.name;
        }
    });
    renderGridTable();

    fetch(`bulk_grn_api.php?action=get_supplier_products&supplier_id=${supplierId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Failed to load supplier details.');
                return;
            }

            const supp = data.supplier;
            if (emptyPlaceholder) emptyPlaceholder.style.display = 'none';
            if (detailsContent) detailsContent.style.display = 'block';
            if (codeBadge) codeBadge.textContent = supp.code || ('ID #' + supp.id);
            if (contactLine) contactLine.textContent = supp.phone ? ('📞 ' + supp.phone) : (supp.address || '—');

            const payable = parseFloat(supp.outstanding_payable) || 0;
            if (outAlert && outVal) {
                if (payable > 0) {
                    outAlert.style.display = 'flex';
                    outVal.textContent = 'LKR ' + formatMoney(payable);
                } else {
                    outAlert.style.display = 'none';
                }
            }

            catalogProducts = data.products || [];
            document.getElementById('catProdCount').textContent = catalogProducts.length;

            if (currentMode === 'catalog') {
                renderCatalogMode();
            }
        })
        .catch(console.error);
}

/**
 * Render Catalog List Mode
 */
function renderCatalogMode() {
    const tbody = document.getElementById('catalogTbody');
    if (!tbody) return;

    if (catalogProducts.length === 0) {
        tbody.innerHTML = `<tr><td colspan="11" style="text-align: center; padding: 40px; color: #94a3b8;">No products found for this supplier. Switch to Excel Spreadsheet Grid to enter or paste products freely.</td></tr>`;
        return;
    }

    let html = '';
    catalogProducts.forEach((p, idx) => {
        html += `
        <tr>
            <td style="text-align: center; color: #94a3b8;">${idx + 1}</td>
            <td style="font-family: monospace; font-weight: 700;">${escapeHtml(p.barcode || p.sku || '—')}</td>
            <td style="font-weight: 700;">${escapeHtml(p.name)}</td>
            <td style="text-align: center;">${p.stock || 0}</td>
            <td style="text-align: right; font-family: monospace;">${formatMoney(p.cost)}</td>
            <td style="text-align: right; font-family: monospace;">${formatMoney(p.selling_price)}</td>
            <td>
                <span style="font-size: 11px; color: #64748b;">${p.lots && p.lots.length ? p.lots.length + ' Lot(s) Active' : 'Default Lot'}</span>
            </td>
            <td>
                <input type="number" min="0" step="1" class="grid-cell-input grid-cell-qty" placeholder="0" 
                    oninput="addCatalogProductToGrid(${p.id}, this.value)">
            </td>
            <td style="text-align: right; font-family: monospace; font-weight: 800;">—</td>
            <td style="text-align: center;">
                <button type="button" class="po-top-btn po-btn-ghost" onclick="addCatalogProductToGrid(${p.id}, 1)" style="height: 26px; padding: 0 8px; font-size: 10.5px;">+ Add</button>
            </td>
        </tr>`;
    });
    tbody.innerHTML = html;
}

function addCatalogProductToGrid(productId, qty) {
    qty = parseFloat(qty);
    if (!qty || qty <= 0) return;

    const prod = catalogProducts.find(p => parseInt(p.id) === parseInt(productId));
    if (!prod) return;

    let existingRow = gridRows.find(r => r.productId === prod.id);
    if (existingRow) {
        existingRow.quantity = qty;
        calculateLineTotal(gridRows.indexOf(existingRow));
    } else {
        const blankIdx = findFirstBlankRowIndex();
        if (blankIdx >= gridRows.length) addBlankRows(1);
        const row = gridRows[blankIdx];
        row.productId = prod.id;
        row.productCode = prod.sku || prod.barcode || '';
        row.productName = prod.name;
        row.originalProductName = prod.name;
        row.barcode = prod.barcode || prod.sku || '';
        row.brandId = prod.brand_id ? parseInt(prod.brand_id) : 1;
        row.brandName = prod.brand_name || '';
        row.categoryId = prod.category_id ? parseInt(prod.category_id) : 1;
        row.categoryName = prod.category_name || '';
        row.branchId = defaultBranchId;
        row.branchName = defaultBranchName;
        row.supplierId = prod.supplier_id ? parseInt(prod.supplier_id) : (parseInt(document.getElementById('bulkSupplierSelect')?.value) || 1);
        row.supplierName = prod.supplier_name || '';
        row.cost = prod.cost;
        row.sellingPrice = prod.selling_price;
        row.quantity = qty;
        row.hasExpiry = parseInt(prod.has_expiry) === 1;
        row.isNewProduct = false;

        calculateMarginFromCostPrice(row);
        testPriceLotMatch(blankIdx);
        calculateLineTotal(blankIdx);
    }

    renderGridTable();
    updateSummaryCalculations();
}

/**
 * Submit Bulk GRN (Draft or Direct Stock Post)
 */
function submitBulkGrn(approveImmediately = false) {
    const suppSelect = document.getElementById('bulkSupplierSelect');
    const supplierId = suppSelect ? parseInt(suppSelect.value) : 0;
    const invNo = document.getElementById('supplierInvoiceNoInput').value.trim();
    const invDate = document.getElementById('supplierInvoiceDateInput').value;
    const dueDate = document.getElementById('paymentDueDateInput').value;
    const recDate = document.getElementById('receivedDateInput').value;
    const invAmount = parseFloat(document.getElementById('supplierInvoiceAmountInput').value) || 0;
    const notes = document.getElementById('bulkGrnNotes').value.trim();

    if (!supplierId) {
        alert('Please select a Supplier/Vendor first.');
        if (suppInstance && suppInstance.searchInput) suppInstance.searchInput.focus();
        return;
    }

    if (!invNo) {
        alert('Please enter the Supplier Invoice Number.');
        document.getElementById('supplierInvoiceNoInput').focus();
        return;
    }

    const validRows = gridRows.filter(r => (parseFloat(r.quantity) > 0));
    if (validRows.length === 0) {
        alert('Please enter a received quantity (> 0) for at least one product row.');
        return;
    }

    const existingItems = [];
    const newProducts = [];

    for (let i = 0; i < validRows.length; i++) {
        const r = validRows[i];
        const qty = parseFloat(r.quantity);
        const cost = parseFloat(r.cost) || 0;
        const sp = parseFloat(r.sellingPrice) || 0;

        if (cost < 0 || sp < 0) {
            alert(`Row #${r.id}: Cost and Selling Price cannot be negative.`);
            return;
        }

        if (r.productId && !r.isNewProduct) {
            existingItems.push({
                product_id:    r.productId,
                product_code:  r.barcode || r.productCode,
                sku:           r.barcode || r.productCode,
                barcode:       r.barcode || r.productCode,
                quantity:      qty,
                unit_cost:     cost,
                margin:        r.margin,
                selling_price: sp,
                discount:      r.discount,
                line_total:    r.lineTotal,
                branch_id:     r.branchId || defaultBranchId,
                expiry_date:   r.expiryDate || null,
                batch_number:  r.batchNumber || null
            });
        } else {
            // New product creation on-the-fly
            const bc = (r.barcode || r.productCode || '').trim();
            let name = (r.productName || '').trim();
            if (!name) {
                // Auto-generate name if still empty: (Brand) (Category)
                const bObj = masterBrands.find(b => b.id == r.brandId);
                const cObj = masterCategories.find(c => c.id == r.categoryId);
                const bName = bObj ? bObj.name : (r.brandName || '');
                const cName = cObj ? cObj.name : (r.categoryName || '');
                name = capitalizeWords([bName, cName].filter(n => n && n.toLowerCase() !== 'default').join(' '));
            }

            if (!name && !bc) {
                alert(`Row #${r.id}: Product Name or Barcode is required for new item.`);
                return;
            }

            newProducts.push({
                product_code:  bc,
                sku:           bc,
                barcode:       bc,
                name:          name,
                quantity:      qty,
                unit_cost:     cost,
                margin:        r.margin,
                selling_price: sp,
                discount:      r.discount,
                line_total:    r.lineTotal,
                branch_id:     r.branchId || defaultBranchId,
                expiry_date:   r.expiryDate || null,
                batch_number:  r.batchNumber || null,
                brand_id:      r.brandId || 0,
                brand_name:    r.brandName || '',
                category_id:   r.categoryId || 0,
                category_name: r.categoryName || '',
                supplier_id:   supplierId,
                has_expiry:    r.expiryDate ? 1 : 0
            });
        }
    }

    const payload = {
        action: 'save_bulk_grn',
        branch_id: defaultBranchId,
        supplier_id: supplierId,
        supplier_invoice_no: invNo,
        supplier_invoice_date: invDate,
        payment_due_date: dueDate,
        received_date: recDate,
        supplier_invoice_amount: invAmount,
        notes: notes,
        approve_immediately: approveImmediately ? 1 : 0,
        existing_items: existingItems,
        new_products: newProducts
    };

    const saveDraftBtn = document.getElementById('btnSaveDraft');
    const saveApproveBtn = document.getElementById('btnSaveApprove');
    if (saveDraftBtn) saveDraftBtn.disabled = true;
    if (saveApproveBtn) saveApproveBtn.disabled = true;

    fetch('bulk_grn_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            alert(res.message || 'GRN created successfully.');
            window.location.href = 'grns';
        } else {
            alert('Failed to save Bulk GRN: ' + (res.message || 'Unknown server error.'));
            if (saveDraftBtn) saveDraftBtn.disabled = false;
            if (saveApproveBtn) saveApproveBtn.disabled = false;
        }
    })
    .catch(err => {
        console.error('Save Bulk GRN Error:', err);
        alert('Server network error while saving GRN: ' + err.message);
        if (saveDraftBtn) saveDraftBtn.disabled = false;
        if (saveApproveBtn) saveApproveBtn.disabled = false;
    });
}

/**
 * Utilities
 */
function formatMoney(amount) {
    return parseFloat(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
</script>
