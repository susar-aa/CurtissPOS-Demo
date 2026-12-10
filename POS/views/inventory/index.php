<?php
/**
 * Curtiss POS - Unified Inventory Master View
 * Combines Product Master catalog management and Branch Inventory into one unified module.
 * Adheres strictly to Curtiss Master Rules:
 * - Fixed screen viewport height & internal table scrolling (Rule 1)
 * - 48px zebra striping table rows (Rule 2 & 24)
 * - 34px inline filter controls above table right corner with CurtissSearchableSelect (Rule 3 & 10)
 * - Floating bottom navigation real-time multi-column search (Rule 4)
 * - Page headline only without subtitle (Rule 5)
 * - Standard pagination limits: 25, 50, 75, 100, 500 (Rule 6)
 * - Clean currency cell formatting without duplicate LKR in cells (Rule 8)
 * - Full row click opening Item Dual Drawer (Rule 9)
 * - Theme-matched 28px active/deactive status badge toggle trigger (Rule 12 & 27)
 * - Soft-delete Trash Bin view with restore (Rule 17 & 18)
 * - Floating top header top-right action controls (Rule 19)
 * - Bulk actions toolbar for multi-select operations
 */

$isDeletedView = ($viewMode === 'deleted');
$canViewValuation = Auth::isSuperAdmin() || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, 'admin', 'superadmin');
?>
<link rel="stylesheet" href="assets/css/curtiss_select.css">
<script src="assets/js/curtiss_select.js"></script>
<script src="assets/js/code128.js"></script>

<!-- Floating Top-Right Action Header (Rule 19) -->
<div id="curtiss-floating-header-right" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
    <!-- Active / Trash Bin Toggle -->
    <?php if ($isDeletedView): ?>
        <a href="inventory.php" class="inv-btn inv-btn-ghost">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
            Active Inventory
        </a>
    <?php else: ?>
        <a href="inventory.php?view=deleted" class="inv-btn inv-btn-trash" title="View soft-deleted products">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
            Trash Bin <?= ($deletedCount > 0) ? "({$deletedCount})" : '' ?>
        </a>
    <?php endif; ?>

    <!-- Import CSV -->
    <?php if (Auth::hasPermission('products.import') && !Auth::isSpecialUser()): ?>
        <a href="product_import.php" class="inv-btn inv-btn-ghost">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Import CSV
        </a>
    <?php endif; ?>

    <!-- Export CSV -->
    <button type="button" class="inv-btn inv-btn-ghost" onclick="exportInventoryCsv()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Export CSV
    </button>

    <!-- Primary Add New Product Action -->
    <?php if ((Auth::hasPermission('products.create') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) && !Auth::isSpecialUser() && !$isDeletedView): ?>
        <a href="product_create.php" class="inv-btn inv-btn-primary">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            + Add Product
        </a>
    <?php endif; ?>
</div>

<style>
/* ── Main Layout & Buttons ── */
.inv-title {
    font-size: 1.35rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.025em;
    line-height: 1.2;
    margin: 0;
}
.inv-btn {
    display: inline-flex;
    align-items: center;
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
    transition: all 0.18s ease;
    white-space: nowrap;
    font-family: inherit;
    box-sizing: border-box;
}
.inv-btn-ghost {
    background: rgba(255,255,255,0.94);
    border-color: rgba(226,232,240,0.9);
    color: #0f172a;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    backdrop-filter: blur(8px);
}
.inv-btn-ghost:hover {
    background: #ffffff;
    border-color: #cbd5e1;
    transform: translateY(-1px);
}
.inv-btn-primary {
    background: #0f172a;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(15,23,42,0.25);
}
.inv-btn-primary:hover {
    background: #1e293b;
    transform: translateY(-1px);
}
.inv-btn-trash {
    background: #fef2f2;
    border-color: #fca5a5;
    color: #dc2626;
    box-shadow: 0 2px 8px rgba(220,38,38,0.05);
}
.inv-btn-trash:hover {
    background: #fee2e2;
    color: #b91c1c;
    transform: translateY(-1px);
}

/* ── Standard Fixed Viewport & Zebra Table (Rule 1, 2, 24) ── */
.prod-table-panel {
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(226, 232, 240, 0.9);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05);
}
.prod-table-scroll {
    overflow-x: auto;
    overflow-y: auto;
    flex: 1;
    min-height: 0;
}
.prod-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
    min-width: 1020px;
}
.prod-table thead th {
    position: sticky;
    top: 0;
    z-index: 10;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 14px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: #64748b;
    white-space: nowrap;
    text-align: left;
}
.prod-table tbody tr {
    height: 48px;
    min-height: 48px;
    transition: background 0.12s ease;
    cursor: pointer;
}
.prod-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
.prod-table tbody tr:nth-child(odd)  { background: #ffffff; }
.prod-table tbody tr:hover            { background: #f1f5f9 !important; }
.prod-table td {
    height: 48px;
    padding: 0 14px;
    color: #1e293b;
    vertical-align: middle;
    border-bottom: 1px solid rgba(241, 245, 249, 0.8);
    box-sizing: border-box;
}

/* Explicit Alignment Rules (Rule 14) */
.prod-table th.col-left, .prod-table td.col-left     { text-align: left; }
.prod-table th.col-right, .prod-table td.col-right   { text-align: right; }
.prod-table th.col-center, .prod-table td.col-center { text-align: center; }
.prod-table th.col-check, .prod-table td.col-check   { width: 38px; text-align: center; }
.prod-table th.col-actions, .prod-table td.col-actions { text-align: right; white-space: nowrap; }

/* In-Cell Badges & Pills (Rule 27: 28px height) */
.inv-code-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11px;
    background: #f1f5f9;
    color: #334155;
    padding: 2px 6px;
    border-radius: 6px;
    font-weight: 600;
}
.stock-badge {
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 0 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    box-sizing: border-box;
    white-space: nowrap;
    vertical-align: middle;
}
.stock-badge-in  { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.stock-badge-low { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
.stock-badge-out { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }

/* Status Badges - Theme Matched 28px Interactive Trigger (Rule 12 & 27) */
.prod-badge-active,
.prod-badge-inactive {
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 0 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    box-sizing: border-box;
    cursor: pointer;
    transition: all 0.15s ease;
    vertical-align: middle;
}
.prod-badge-active {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid rgba(22, 163, 74, 0.25);
}
.prod-badge-active .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #16a34a;
}
.prod-badge-active:hover {
    background: #bbf7d0;
}
.prod-badge-inactive {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid rgba(220, 38, 38, 0.25);
}
.prod-badge-inactive .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #dc2626;
}
.prod-badge-inactive:hover {
    background: #fecaca;
}

/* In-cell Action Buttons (Rule 27: 28px height) */
.prod-act-btn, .lots-act-link {
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 0 11px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.15s ease;
    font-family: inherit;
    text-decoration: none;
    white-space: nowrap;
    box-sizing: border-box;
    vertical-align: middle;
}
.lots-act-link {
    background: #f8fafc;
    color: #0f172a;
    border-color: #cbd5e1;
}
.lots-act-link:hover {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
}
.prod-act-edit {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #334155;
}
.prod-act-edit:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.prod-act-delete {
    background: #fef2f2;
    border-color: #fca5a5;
    color: #dc2626;
}
.prod-act-delete:hover {
    background: #fee2e2;
    color: #991b1b;
}
.prod-act-restore {
    background: #f0fdf4;
    border-color: #86efac;
    color: #16a34a;
}
.prod-act-restore:hover {
    background: #dcfce7;
    color: #15803d;
}

/* Row Action 3-Dots Menu Button & Floating Rounded Menu */
.prod-row-menu-btn {
    width: 28px;
    height: 28px;
    min-height: 28px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    box-sizing: border-box;
    padding: 0;
    vertical-align: middle;
}
.prod-row-menu-btn:hover, .prod-row-menu-btn.active {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
}
.prod-floating-menu {
    position: fixed;
    z-index: 10000;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.18), 0 8px 10px -6px rgba(15, 23, 42, 0.08);
    min-width: 195px;
    padding: 6px;
    display: none;
    flex-direction: column;
    gap: 2px;
}
.prod-floating-menu.show {
    display: flex;
}
.prod-menu-item {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 8px 12px;
    font-size: 12.5px;
    font-weight: 600;
    color: #1e293b;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    border: none;
    background: transparent;
    width: 100%;
    text-align: left;
    box-sizing: border-box;
    transition: background 0.12s ease, color 0.12s ease;
    font-family: inherit;
}
.prod-menu-item:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.prod-menu-item svg {
    flex-shrink: 0;
    color: #64748b;
}
.prod-menu-item:hover svg {
    color: #0f172a;
}
.prod-menu-item-danger {
    color: #dc2626;
}
.prod-menu-item-danger svg {
    color: #dc2626;
}
.prod-menu-item-danger:hover {
    background: #fef2f2;
    color: #b91c1c;
}
.prod-menu-item-danger:hover svg {
    color: #b91c1c;
}
.prod-menu-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 4px 0;
}

/* ==========================================================================
   TSC TE244 THERMAL LABEL PRINTING STYLES (2 LABELS PER ROW)
   Label Size: 37mm Width x 25mm Height (Calibrated via dynamic styles)
   ========================================================================== */
#printLabelContainer {
    display: none;
}

@media print {
    /* Hide ALL layout and app wrappers from the print document tree */
    body > *:not(#printLabelContainer) {
        display: none !important;
    }

    html, body {
        width: 100% !important;
        height: auto !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        overflow: visible !important;
    }

    /* Page Setup: Calibrated for 2-column continuous thermal label web */
    @page {
        size: auto;
        margin: 0mm !important;
    }

    #printLabelContainer {
        visibility: visible !important;
        display: block !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        box-sizing: border-box !important;
    }

    #printLabelContainer, #printLabelContainer * {
        visibility: visible !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Labels Per Row Grid Layout (Dynamically Calibrated via applyDynamicPrintStyles) */
    .label-row {
        display: flex !important;
        flex-direction: row !important;
        margin: 0 !important;
        padding: 0 !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        page-break-after: always !important;
        break-after: page !important;
        box-sizing: border-box !important;
        justify-content: flex-start !important;
        overflow: hidden !important;
    }

    .label-item {
        padding: 0.4mm 1.2mm 0.8mm 1.2mm !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: space-between !important;
        text-align: center !important;
        box-sizing: border-box !important;
        overflow: hidden !important;
        background: #ffffff !important;
        color: #000000 !important;
        border: none !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    .label-blank {
        visibility: hidden !important;
        box-sizing: border-box !important;
    }

    .label-shop-name {
        font-family: Arial, Helvetica, sans-serif !important;
        font-size: 8.2pt !important;
        font-weight: 900 !important;
        letter-spacing: 0.25px !important;
        text-transform: uppercase !important;
        line-height: 1.05 !important;
        margin: 0 !important;
        color: #000000 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        max-width: 100% !important;
    }

    .label-product-name {
        font-family: Arial, Helvetica, sans-serif !important;
        font-size: 6.5pt !important;
        font-weight: 700 !important;
        line-height: 1.1 !important;
        margin: 0.8mm 0 0 0 !important;
        max-height: 4.0mm !important;
        overflow: hidden !important;
        word-break: break-word !important;
        color: #000000 !important;
    }

    .label-bottom-wrap {
        width: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        margin-top: auto !important;
    }

    .label-barcode-wrapper {
        width: 100% !important;
        height: 9.2mm !important;
        max-height: 9.6mm !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
        overflow: hidden !important;
    }

    .label-barcode-wrapper svg {
        width: 90% !important;
        max-width: 31mm !important;
        height: 9.0mm !important;
        max-height: 9.4mm !important;
        display: block !important;
        margin: 0 auto !important;
    }

    .label-price {
        font-family: Arial, Helvetica, sans-serif !important;
        font-size: 10.2pt !important;
        font-weight: 900 !important;
        line-height: 1.0 !important;
        margin: 0.2mm 0 0.2mm 0 !important;
        color: #000000 !important;
        white-space: nowrap !important;
    }
}

/* ── Bulk Actions Toolbar ── */
.prod-bulk-toolbar {
    display: none;
    background: #0f172a;
    border-radius: 12px;
    padding: 8px 16px;
    margin-bottom: 10px;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    box-shadow: 0 4px 16px rgba(15,23,42,0.25);
    animation: bulkSlideDown 0.2s ease;
}
@keyframes bulkSlideDown {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}
.prod-bulk-toolbar.visible { display: flex; }
.prod-bulk-count { font-size: 12px; font-weight: 700; color: #ffffff; white-space: nowrap; }
.prod-bulk-count span {
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(255,255,255,0.18); border-radius: 6px;
    padding: 1px 7px; margin-right: 4px; font-size: 12px;
}
.prod-bulk-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.prod-bulk-btn {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 12px; border-radius: 8px; font-size: 11px;
    font-weight: 700; border: none; cursor: pointer;
    transition: all 0.15s ease; font-family: inherit;
}
.prod-bulk-btn-activate   { background: rgba(22,163,74,0.2); color: #4ade80; }
.prod-bulk-btn-activate:hover { background: rgba(22,163,74,0.35); }
.prod-bulk-btn-deactivate { background: rgba(234,179,8,0.2); color: #fbbf24; }
.prod-bulk-btn-deactivate:hover { background: rgba(234,179,8,0.35); }
.prod-bulk-btn-delete     { background: rgba(220,38,38,0.2); color: #f87171; }
.prod-bulk-btn-delete:hover { background: rgba(220,38,38,0.35); }
.prod-bulk-btn-neutral    { background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.9); }
.prod-bulk-btn-neutral:hover { background: rgba(255,255,255,0.22); }
.prod-bulk-select {
    height: 28px; padding: 0 8px; border-radius: 6px;
    background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2);
    color: #ffffff; font-size: 11px; font-family: inherit; outline: none;
}
.prod-bulk-select option { color: #0f172a; background: #ffffff; }

/* ── Item Dual Slide-in Drawer ── */
.inv-drawer-backdrop {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);
    z-index: 9990; opacity: 0; visibility: hidden; transition: all 0.25s ease;
}
.inv-drawer-backdrop.active { opacity: 1; visibility: visible; }
.inv-dual-drawer {
    position: fixed; top: 0; right: 0; bottom: 0; width: 900px; max-width: 95vw;
    background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(20px);
    border-left: 1px solid rgba(226, 232, 240, 0.9); box-shadow: -10px 0 40px rgba(0,0,0,0.15);
    z-index: 9991; transform: translateX(100%); transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1);
    display: flex; flex-direction: column;
}
.inv-drawer-backdrop.active .inv-dual-drawer { transform: translateX(0); }
.inv-drawer-header {
    padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; background: #ffffff;
}
.inv-drawer-body { padding: 18px; overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 14px; }
.inv-dual-grid {
    display: grid;
    grid-template-columns: 370px 1fr;
    flex: 1;
    overflow: hidden;
}
@media (max-width: 820px) {
    .inv-dual-grid { grid-template-columns: 1fr; overflow-y: auto; }
}

/* ── Modals & Controls ── */
.curtiss-modal-backdrop {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); backdrop-filter: blur(8px);
    z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 20px;
    opacity: 0; visibility: hidden; transition: all 0.2s ease;
}
.curtiss-modal-backdrop.active { opacity: 1; visibility: visible; }
.curtiss-modal {
    background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(20px);
    border: 1px solid rgba(226, 232, 240, 0.9); border-radius: 20px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); width: 100%; max-width: 520px; padding: 24px;
    max-height: calc(100vh - 40px); overflow-y: auto;
    transform: scale(0.95); transition: transform 0.2s ease;
}
.curtiss-modal-backdrop.active .curtiss-modal { transform: scale(1); }
.curtiss-modal-card {
    background: #ffffff !important;
    border: 1px solid rgba(226, 232, 240, 0.95);
    border-radius: 20px;
    box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.35);
    width: 100%;
    color: #0f172a;
    transform: scale(0.95);
    transition: transform 0.2s ease;
}
.curtiss-modal-backdrop.active .curtiss-modal-card { transform: scale(1); }

/* ── Inline Product Lots Expanded Row (Grouped Tree) ── */
.lot-child-row {
    background: #f0f7ff !important;
    transition: background 0.15s ease;
}
.lot-child-row:nth-child(even) {
    background: #f5faff !important;
}
.lot-child-row:hover {
    background: #e0f2fe !important;
}
.lot-child-row td {
    height: 44px !important;
    padding: 0 14px;
    font-size: 12px;
    border-bottom: 1px dashed #bae6fd !important;
    vertical-align: middle;
}
.lots-toggle-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid #bfdbfe;
    background: #eff6ff;
    color: #1d4ed8;
    cursor: pointer;
    transition: all 0.18s ease;
}
.lots-toggle-btn:hover {
    background: #dbeafe;
    border-color: #93c5fd;
    color: #1e40af;
}
.lots-toggle-btn.expanded {
    background: #1e40af;
    color: #ffffff;
    border-color: #1e40af;
}
.lots-toggle-btn.expanded svg {
    transform: rotate(180deg);
}
.lots-name-toggle {
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    border-radius: 5px;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-size: 11px;
    transition: all 0.18s ease;
    flex-shrink: 0;
}
.lots-name-toggle:hover {
    background: #dbeafe;
    border-color: #93c5fd;
}
.lots-name-toggle.expanded {
    background: #1e40af;
    color: #ffffff;
    border-color: #1e40af;
}
.lots-name-toggle.expanded svg {
    transform: rotate(180deg);
}
.inv-field { display: flex; flex-direction: column; gap: 4px; }
.inv-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; }
.inv-input, .inv-select {
    width: 100%; height: 38px; padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 10px;
    font-size: 13px; font-family: inherit; color: #0f172a; background: #ffffff; box-sizing: border-box;
}
.inv-input:focus, .inv-select:focus {
    outline: none; border-color: #0f172a; box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
}
.inv-alert {
    display: flex; align-items: center; gap: 10px; padding: 10px 14px;
    border-radius: 10px; font-size: 12px; font-weight: 600; margin-bottom: 10px;
}
.inv-alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
.inv-alert-danger  { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
</style>

<!-- Fixed Screen Viewport Container (Rule 1) -->
<div style="width: 100%; max-width: 100%; height: calc(100vh - 110px); display: flex; flex-direction: column; box-sizing: border-box; overflow: hidden; padding-bottom: 8px;">

    <!-- Page Header (Headline Only + Inline Filter Controls Top-Right - Rule 3, 5, 10) -->
    <div class="inv-header" style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 8px; height: 8px; border-radius: 50%; background: <?= $isDeletedView ? '#dc2626' : '#0f172a' ?>;"></div>
                <h1 class="inv-title"><?= $isDeletedView ? 'Trash Bin — Deleted Products' : 'Inventory' ?></h1>
            </div>
            <?php if (!$isDeletedView && isset($summary) && $canViewValuation): ?>
            <span style="font-size: 12px; color: #64748b; font-weight: 500; display: inline-flex; align-items: center; gap: 6px;">
                <span style="color: #cbd5e1;">|</span>
                <span>Valuation:</span>
                <strong style="color: #0f172a; font-weight: 700;">LKR <?= number_format((float)($summary['total_cost_valuation'] ?? 0), 2) ?></strong>
                <span style="font-size: 11px; color: #94a3b8;">(Cost)</span>
                <span style="color: #cbd5e1; margin: 0 2px;">&bull;</span>
                <strong style="color: #059669; font-weight: 700;">LKR <?= number_format((float)($summary['total_retail_valuation'] ?? 0), 2) ?></strong>
                <span style="font-size: 11px; color: #94a3b8;">(Retail)</span>
            </span>
            <?php endif; ?>
        </div>

        <!-- Inline Filter Controls Above Table Right Corner (Height: 34px - Rule 3 & 10) -->
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-left: auto;">
            <!-- Reorder / Sort Filter -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Sort:</span>
                <select id="filterSort" class="curtiss-select-enhance" onchange="applyInventoryFilter()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #334155; background: rgba(255,255,255,0.95); border: 1px solid rgba(203,213,225,0.9); box-shadow: 0 2px 8px rgba(0,0,0,0.04); min-width: 175px;">
                    <option value="a_z" <?= (($filters['sort'] ?? '') === 'a_z' || empty($filters['sort'])) ? 'selected' : '' ?>>A-Z (Product Name)</option>
                    <option value="stock_desc" <?= (($filters['sort'] ?? '') === 'stock_desc') ? 'selected' : '' ?>>Highest Stock to Lowest Stock</option>
                    <option value="stock_asc" <?= (($filters['sort'] ?? '') === 'stock_asc') ? 'selected' : '' ?>>Lowest Stock to Highest Stock</option>
                    <option value="price_desc" <?= (($filters['sort'] ?? '') === 'price_desc') ? 'selected' : '' ?>>Highest Selling Price to Lowest Selling Price</option>
                    <option value="price_asc" <?= (($filters['sort'] ?? '') === 'price_asc') ? 'selected' : '' ?>>Lowest Selling Price to Highest Selling Price</option>
                    <option value="cost_desc" <?= (($filters['sort'] ?? '') === 'cost_desc') ? 'selected' : '' ?>>Highest Cost Price to Lowest Cost Price</option>
                    <option value="cost_asc" <?= (($filters['sort'] ?? '') === 'cost_asc') ? 'selected' : '' ?>>Lowest Cost Price to Highest Cost Price</option>
                </select>
            </div>

            <!-- Stock Status Filter -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Stock:</span>
                <select id="filterStockStatus" class="curtiss-select-enhance" onchange="applyInventoryFilter()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #334155; background: rgba(255,255,255,0.95); border: 1px solid rgba(203,213,225,0.9); box-shadow: 0 2px 8px rgba(0,0,0,0.04); min-width: 135px;">
                    <option value="">All Stock Statuses</option>
                    <option value="in_stock" <?= ($filters['stock_status'] === 'in_stock') ? 'selected' : '' ?>>In Stock</option>
                    <option value="low_stock" <?= ($filters['stock_status'] === 'low_stock') ? 'selected' : '' ?>>Low Stock</option>
                    <option value="out_of_stock" <?= ($filters['stock_status'] === 'out_of_stock') ? 'selected' : '' ?>>Out of Stock</option>
                    <option value="negative_stock" <?= ($filters['stock_status'] === 'negative_stock' || $filters['stock_status'] === 'minus_stock') ? 'selected' : '' ?>>Negative Stock (&lt; 0)</option>
                </select>
            </div>

            <!-- Product Status Filter (Active / Inactive) -->
            <?php if (!$isDeletedView): ?>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Status:</span>
                <select id="filterStatus" class="curtiss-select-enhance" onchange="applyInventoryFilter()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #334155; background: rgba(255,255,255,0.95); border: 1px solid rgba(203,213,225,0.9); box-shadow: 0 2px 8px rgba(0,0,0,0.04); min-width: 130px;">
                    <option value="">All Statuses</option>
                    <option value="active" <?= ($filters['status'] === 'active') ? 'selected' : '' ?>>Active Only</option>
                    <option value="inactive" <?= ($filters['status'] === 'inactive') ? 'selected' : '' ?>>Deactive Only</option>
                </select>
            </div>
            <?php endif; ?>

            <!-- Brand Filter -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Brand:</span>
                <select id="filterBrand" class="curtiss-select-enhance" onchange="applyInventoryFilter()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #334155; background: rgba(255,255,255,0.95); border: 1px solid rgba(203,213,225,0.9); box-shadow: 0 2px 8px rgba(0,0,0,0.04); min-width: 145px;">
                    <option value="">All Brands</option>
                    <?php foreach ($brands as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= ((int)$filters['brand_id'] === (int)$b['id']) ? 'selected' : '' ?>><?= View::escape($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Category Filter -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Category:</span>
                <select id="filterCategory" class="curtiss-select-enhance" onchange="applyInventoryFilter()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #334155; background: rgba(255,255,255,0.95); border: 1px solid rgba(203,213,225,0.9); box-shadow: 0 2px 8px rgba(0,0,0,0.04); min-width: 145px;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ((int)$filters['category_id'] === (int)$c['id']) ? 'selected' : '' ?>><?= View::escape($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Supplier Filter -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Supplier:</span>
                <select id="filterSupplier" class="curtiss-select-enhance" onchange="applyInventoryFilter()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #334155; background: rgba(255,255,255,0.95); border: 1px solid rgba(203,213,225,0.9); box-shadow: 0 2px 8px rgba(0,0,0,0.04); min-width: 145px;">
                    <option value="">All Suppliers</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?= $sup['id'] ?>" <?= ((int)$filters['supplier_id'] === (int)$sup['id']) ? 'selected' : '' ?>><?= View::escape($sup['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Reset Filter Button -->
            <?php 
                $hasActiveFilters = !empty($filters['stock_status']) || (!empty($filters['sort']) && $filters['sort'] !== 'a_z') || !empty($filters['brand_id']) || !empty($filters['category_id']) || !empty($filters['supplier_id']) || !empty($filters['status']) || !empty($filters['search']); 
            ?>
            <?php if ($hasActiveFilters): ?>
                <a href="inventory.php<?= $isDeletedView ? '?view=deleted' : '' ?>" class="inv-btn" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 11px; font-weight: 700; text-decoration: none; color: #dc2626; background: #fef2f2; border: 1px solid #fca5a5;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Alert Notices -->
    <?php if (!empty($successMsg)): ?>
        <div class="inv-alert inv-alert-success" style="flex-shrink: 0;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <?= View::escape($successMsg) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($errorMsg)): ?>
        <div class="inv-alert inv-alert-danger" style="flex-shrink: 0;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?= View::escape($errorMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Bulk Actions Toolbar -->
    <div id="prodBulkToolbar" class="prod-bulk-toolbar">
        <div class="prod-bulk-count">
            <span id="bulkSelectedCount">0</span> selected
        </div>
        <div class="prod-bulk-actions">
            <?php if (!$isDeletedView): ?>
                <button type="button" class="prod-bulk-btn prod-bulk-btn-activate" onclick="submitBulkAction('activate')">Activate</button>
                <button type="button" class="prod-bulk-btn prod-bulk-btn-deactivate" onclick="submitBulkAction('deactivate')">Deactivate</button>
                
                <select id="bulkCategorySelect" class="prod-bulk-select">
                    <option value="">Move Category...</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= View::escape($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="prod-bulk-btn prod-bulk-btn-neutral" onclick="submitBulkAction('apply_category')">Apply</button>

                <select id="bulkBrandSelect" class="prod-bulk-select">
                    <option value="">Move Brand...</option>
                    <?php foreach ($brands as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= View::escape($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="prod-bulk-btn prod-bulk-btn-neutral" onclick="submitBulkAction('apply_brand')">Apply</button>

                <select id="bulkSupplierSelect" class="prod-bulk-select">
                    <option value="">Set Supplier...</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?= $sup['id'] ?>"><?= View::escape($sup['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="prod-bulk-btn prod-bulk-btn-neutral" onclick="submitBulkAction('apply_supplier')">Apply</button>
            <?php endif; ?>

            <button type="button" class="prod-bulk-btn prod-bulk-btn-neutral" onclick="exportSelectedProducts()">Export</button>

            <?php if (!$isDeletedView): ?>
                <button type="button" class="prod-bulk-btn prod-bulk-btn-delete" onclick="submitBulkAction('delete')">Delete Selected</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Table Panel (Rule 1 & 2) -->
    <div class="prod-table-panel" style="flex: 1; min-height: 0; display: flex; flex-direction: column;">
        <div class="prod-table-scroll">
            <table class="prod-table" id="inventoryTable">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)" style="cursor: pointer; width: 14px; height: 14px;">
                        </th>
                        <th class="col-left" style="width: 130px;">Barcode</th>
                        <th class="col-left" style="min-width: 180px;">Product Name</th>
                        <th class="col-left" style="width: 120px;">Brand</th>
                        <th class="col-left" style="width: 120px;">Category</th>
                        <th class="col-left" style="width: 130px;">Supplier</th>
                        <th class="col-right" style="width: 110px;">Cost (LKR)</th>
                        <th class="col-right" style="width: 125px;">Selling Price (LKR)</th>
                        <th class="col-right" style="width: 90px;">Stock</th>
                        <th class="col-center" style="width: 110px;">Stock Alert</th>
                        <th class="col-center" style="width: 100px;">Status</th>
                        <th class="col-actions" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="inventoryTableBody">
                    <?php if (empty($inventory)): ?>
                        <tr id="noRecordsRow">
                            <td colspan="12" style="text-align: center; padding: 48px 16px; color: #64748b;">
                                <div style="font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 4px;">No products or inventory records found</div>
                                <div style="font-size: 12px; color: #94a3b8;">Try adjusting your search criteria, clearing filters, or adding a new product.</div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($inventory as $item): 
                            $qty = $item['available_quantity'];
                            $lowThreshold = (float)$item['low_stock_threshold'];
                            $isLow = (is_numeric($qty) && (float)$qty > 0 && (float)$qty <= $lowThreshold);
                            $costFormatted = is_numeric($item['default_cost']) ? number_format((float)$item['default_cost'], 2) : $item['default_cost'];
                            $priceFormatted = number_format((float)$item['default_price'], 2);
                            $qtyFormatted = is_numeric($qty) ? number_format((float)$qty, 2) : $qty;
                            $isActive = (($item['product_status'] ?? 'active') === 'active');
                            $lotsCount = !empty($item['lots']) ? count($item['lots']) : (int)($item['active_lots_count'] ?? 0);
                            $hasMultiLots = ($lotsCount >= 2);
                        ?>
                            <tr class="inv-row" 
                                onclick='openItemDualDrawer(<?= htmlspecialchars(json_encode($item), ENT_QUOTES, "UTF-8") ?>)'
                                data-product-id="<?= (int)$item['product_id'] ?>"
                                data-search="<?= htmlspecialchars(strtolower(($item['barcode'] ?? '') . ' ' . $item['product_name'] . ' ' . ($item['brand_name'] ?? '') . ' ' . ($item['category_name'] ?? '') . ' ' . ($item['supplier_name'] ?? '') . ' ' . $costFormatted . ' ' . $priceFormatted . ' ' . $qtyFormatted . ' LKR ' . $costFormatted . ' LKR ' . $priceFormatted . ' Rs. ' . $costFormatted . ' Rs. ' . $priceFormatted), ENT_QUOTES, 'UTF-8') ?>">
                                
                                <!-- Multi-select Checkbox -->
                                <td class="col-check" onclick="event.stopPropagation();">
                                    <input type="checkbox" class="product-row-checkbox" value="<?= (int)$item['product_id'] ?>" onchange="updateBulkToolbar()" style="cursor: pointer; width: 14px; height: 14px;">
                                </td>

                                <!-- Barcode -->
                                <td class="col-left">
                                    <span style="font-family: monospace; font-size: 12px; color: #0f172a; font-weight: 700;"><?= View::escape($item['barcode'] ?: '—') ?></span>
                                </td>

                                <!-- Product Name (With inline lot expanded indicator only for 2 or more lots) -->
                                <td class="col-left">
                                    <div style="display: flex; align-items: center; gap: 7px;">
                                        <?php if ($hasMultiLots): ?>
                                            <span class="lots-name-toggle expanded" style="cursor: default;" title="<?= $lotsCount ?> price lots active & expanded below">
                                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" style="transform: rotate(180deg);"><path d="M6 9l6 6 6-6"/></svg>
                                            </span>
                                        <?php endif; ?>
                                        <div style="font-weight: 700; color: #0f172a; font-size: 12.5px;"><?= View::escape($item['product_name']) ?></div>
                                    </div>
                                </td>

                                <!-- Brand Column -->
                                <td class="col-left">
                                    <span class="inv-code-pill"><?= View::escape(!empty($item['brand_name']) && $item['brand_name'] !== 'Unassigned' ? $item['brand_name'] : '—') ?></span>
                                </td>

                                <!-- Category Column -->
                                <td class="col-left">
                                    <span class="inv-code-pill" style="color: #0f766e; background: #ccfbf1;"><?= View::escape(!empty($item['category_name']) && $item['category_name'] !== 'Uncategorized' ? $item['category_name'] : '—') ?></span>
                                </td>

                                <!-- Supplier Column -->
                                <td class="col-left">
                                    <span class="inv-code-pill" style="color: #4338ca; background: #e0e7ff;"><?= View::escape(!empty($item['supplier_name']) && $item['supplier_name'] !== 'Unassigned' ? $item['supplier_name'] : '—') ?></span>
                                </td>

                                <!-- Cost (LKR) - Clean formatting (Rule 8 & 14) -->
                                <td class="col-right" style="font-family: ui-monospace, monospace; font-weight: 600; color: #64748b;">
                                    <?= $costFormatted ?>
                                </td>

                                <!-- Selling Price (LKR) - Clean formatting (Rule 8 & 14) -->
                                <td class="col-right" style="font-family: ui-monospace, monospace; font-weight: 800; color: #0f172a;">
                                    <?= $priceFormatted ?>
                                </td>

                                <!-- Available Stock -->
                                <td class="col-right col-stock-qty" style="font-family: ui-monospace, monospace; font-weight: 800; color: <?= (is_numeric($qty) && (float)$qty <= 0) ? '#dc2626' : '#0f172a' ?>;">
                                    <?= $qtyFormatted ?>
                                </td>

                                <!-- Stock Alert / Status Badge (Rule 27: 28px height) -->
                                <td class="col-center">
                                    <?php if (is_numeric($qty) && (float)$qty <= 0): ?>
                                        <span class="stock-badge stock-badge-out">Out of Stock</span>
                                    <?php elseif ($isLow): ?>
                                        <span class="stock-badge stock-badge-low">Low Stock</span>
                                    <?php else: ?>
                                        <span class="stock-badge stock-badge-in">In Stock</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Interactive Operational Status Badge (Rule 12 & 27: 28px height) -->
                                <td class="col-center" onclick="event.stopPropagation();">
                                    <?php if ($isDeletedView): ?>
                                        <span class="stock-badge" style="background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1;">Deleted</span>
                                    <?php else: ?>
                                        <?php if ($isActive): ?>
                                            <span class="prod-badge-active" onclick="toggleProductStatus(<?= (int)$item['product_id'] ?>)" title="Click to deactive product">
                                                <span class="dot"></span>Active
                                            </span>
                                        <?php else: ?>
                                            <span class="prod-badge-inactive" onclick="toggleProductStatus(<?= (int)$item['product_id'] ?>)" title="Click to activate product">
                                                <span class="dot"></span>Deactive
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>

                                <!-- Action Buttons & Row Action 3-Dots Menu Trigger -->
                                <td class="col-actions" onclick="event.stopPropagation();">
                                    <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                        <!-- Price Lots Pill (Always-expanded group only if 2 or more lots) -->
                                        <?php if ($hasMultiLots): ?>
                                            <span class="lots-toggle-btn expanded" style="cursor: default;" title="<?= $lotsCount ?> active price lots expanded below">
                                                <span><?= $lotsCount ?> Lots</span>
                                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="transform: rotate(180deg);"><path d="M6 9l6 6 6-6"/></svg>
                                            </span>
                                        <?php elseif ($lotsCount === 1): ?>
                                            <span class="lots-act-link" style="opacity: 0.85; cursor: default;" title="1 active price lot">
                                                1 Lots &rarr;
                                            </span>
                                        <?php else: ?>
                                            <span class="lots-act-link" style="opacity: 0.55; cursor: default;" title="No active price lots">
                                                0 Lots &rarr;
                                            </span>
                                        <?php endif; ?>

                                        <!-- Product Row 3-Dots Action Menu Trigger -->
                                        <button type="button" class="prod-row-menu-btn" onclick='event.stopPropagation(); toggleProductRowMenu(event, <?= htmlspecialchars(json_encode($item), ENT_QUOTES, "UTF-8") ?>)' title="More Actions">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                                                <circle cx="12" cy="5" r="2.2"/>
                                                <circle cx="12" cy="12" r="2.2"/>
                                                <circle cx="12" cy="19" r="2.2"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Always-Expanded Product Lot Child Rows (Rendered only when product has 2 or more lots) -->
                            <?php if ($hasMultiLots && !empty($item['lots'])): ?>
                                <?php foreach ($item['lots'] as $lot): 
                                    $lotCostFormatted = number_format((float)($lot['cost'] ?? 0), 2);
                                    $lotSpFormatted = number_format((float)($lot['selling_price'] ?? 0), 2);
                                    $lotQtyFormatted = number_format((float)($lot['remaining_quantity'] ?? 0), 2);
                                    $lotNum = $lot['lot_number'] ?: ('LOT-' . $lot['id']);
                                    $sourceLabel = str_replace('_', ' ', $lot['source_type'] ?? 'GRN');
                                    $lotSearch = strtolower(implode(' ', array_filter([
                                        $lotNum,
                                        $lot['barcode'] ?? '',
                                        $lot['batch_number'] ?? '',
                                        $lot['expiry_date'] ?? '',
                                        $item['product_name'],
                                        $sourceLabel,
                                        $lotCostFormatted,
                                        $lotSpFormatted,
                                        $lotQtyFormatted,
                                        'lkr ' . $lotCostFormatted,
                                        'lkr ' . $lotSpFormatted,
                                        'rs. ' . $lotCostFormatted,
                                        'rs. ' . $lotSpFormatted
                                    ])));
                                ?>
                                    <tr class="lot-child-row" 
                                        data-parent-id="<?= (int)$item['product_id'] ?>" 
                                        data-lot-id="<?= (int)$lot['id'] ?>"
                                        data-search="<?= htmlspecialchars($lotSearch, ENT_QUOTES, 'UTF-8') ?>"
                                        style="border-left: 4px solid #0284c7; cursor: pointer;" 
                                        onclick='openItemDualDrawer(<?= htmlspecialchars(json_encode($item), ENT_QUOTES, "UTF-8") ?>)'>
                                        
                                        <!-- Tree Indicator -->
                                        <td class="col-check" style="text-align: right; padding-right: 6px;" onclick="event.stopPropagation();">
                                            <span style="color: #0284c7; font-weight: 800; font-size: 14px;">↳</span>
                                        </td>

                                        <!-- Barcode (Omitted from lot row as requested) -->
                                        <td class="col-left" style="color: #94a3b8; font-size: 11.5px;">—</td>

                                        <!-- Lot Name / Batch Info -->
                                        <td class="col-left">
                                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                <span style="font-size: 12px; font-weight: 700; color: #1e293b;">↳ Lot #<?= View::escape($lotNum) ?></span>
                                                <?php if (!empty($lot['batch_number'])): ?>
                                                    <span style="font-size: 10px; background: #e2e8f0; color: #334155; padding: 1px 6px; border-radius: 4px; font-weight: 700;">Batch: <?= View::escape($lot['batch_number']) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($lot['expiry_date'])): ?>
                                                    <span style="font-size: 10px; background: #fef3c7; color: #92400e; padding: 1px 6px; border-radius: 4px; font-weight: 700;">Exp: <?= View::escape($lot['expiry_date']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <!-- Brand -->
                                        <td class="col-left" style="color: #94a3b8; font-size: 11.5px;">—</td>

                                        <!-- Category -->
                                        <td class="col-left" style="color: #94a3b8; font-size: 11.5px;">—</td>

                                        <!-- Supplier (Omitted from lot row as requested) -->
                                        <td class="col-left" style="color: #94a3b8; font-size: 11.5px;">—</td>

                                        <!-- Cost Price -->
                                        <td class="col-right" style="font-family: ui-monospace, monospace; font-size: 12px; font-weight: 600; color: #64748b;">
                                            <?= $lotCostFormatted ?>
                                        </td>

                                        <!-- Selling Price -->
                                        <td class="col-right" style="font-family: ui-monospace, monospace; font-size: 12px; font-weight: 800; color: #0284c7;">
                                            <?= $lotSpFormatted ?>
                                        </td>

                                        <!-- Lot Stock -->
                                        <td class="col-right" style="font-family: ui-monospace, monospace; font-size: 12px; font-weight: 800; color: #0f172a;">
                                            <?= $lotQtyFormatted ?>
                                        </td>

                                        <!-- Stock Alert -->
                                        <td class="col-center">
                                            <span class="stock-badge stock-badge-in" style="height: 22px; min-height: 22px; line-height: 20px; font-size: 10px; padding: 0 8px;">Lot Active</span>
                                        </td>

                                        <!-- Status Badge -->
                                        <td class="col-center" onclick="event.stopPropagation();">
                                            <span class="prod-badge-active" style="cursor: default; height: 22px; min-height: 22px; line-height: 20px; font-size: 10.5px; padding: 0 8px;">
                                                <span class="dot"></span>Active
                                            </span>
                                        </td>

                                        <!-- Actions (Print button omitted from lot row as requested) -->
                                        <td class="col-actions" style="text-align: right; color: #cbd5e1;">—</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Standard Table Pagination Footer (Limits: 25, 50, 75, 100, 500 - Rule 6) -->
        <div class="prod-table-footer" style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; padding: 10px 16px; background: #ffffff; border-top: 1px solid #e2e8f0; flex-wrap: wrap; gap: 8px;">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <div style="font-size: 12px; color: #64748b; font-weight: 600;" id="tableEntriesInfo">
                    Showing <?= $totalItems > 0 ? (($page - 1) * $limit + 1) : 0 ?> to <?= min($page * $limit, $totalItems) ?> of <?= $totalItems ?> entries
                </div>
                <?php if (!$isDeletedView && isset($summary) && $canViewValuation): ?>
                <div style="font-size: 12px; color: #64748b; font-weight: 500;">
                    <span style="color: #cbd5e1; margin-right: 6px;">&bull;</span>
                    Total Stock Valuation: <strong style="color: #0f172a; font-weight: 700;">LKR <?= number_format((float)($summary['total_cost_valuation'] ?? 0), 2) ?></strong> <span style="font-size: 11px; color: #94a3b8;">(Cost)</span>
                    <span style="color: #cbd5e1; margin: 0 4px;">&bull;</span>
                    <strong style="color: #059669; font-weight: 700;">LKR <?= number_format((float)($summary['total_retail_valuation'] ?? 0), 2) ?></strong> <span style="font-size: 11px; color: #94a3b8;">(Retail)</span>
                </div>
                <?php endif; ?>
            </div>
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 11px; font-weight: 700; color: #64748b;">Per Page:</span>
                    <select id="tableLimitSelect" onchange="changeInventoryLimit(this.value)" style="height: 28px; padding: 0 8px; border-radius: 6px; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1; background: #fff;">
                        <?php foreach ([25, 50, 75, 100, 500] as $lim): ?>
                            <option value="<?= $lim ?>" <?= ($limit === $lim) ? 'selected' : '' ?>><?= $lim ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display: flex; gap: 4px;">
                    <button type="button" class="inv-btn inv-btn-ghost" style="height: 28px; padding: 0 10px; font-size: 11px;" <?= ($page <= 1) ? 'disabled style="opacity:0.4; cursor:not-allowed;"' : 'onclick="goToPage(' . ($page - 1) . ')"' ?>>&larr; Prev</button>
                    <span style="font-size: 12px; font-weight: 700; padding: 4px 8px; color: #0f172a;"><?= $page ?> / <?= max(1, $totalPages) ?></span>
                    <button type="button" class="inv-btn inv-btn-ghost" style="height: 28px; padding: 0 10px; font-size: 11px;" <?= ($page >= $totalPages) ? 'disabled style="opacity:0.4; cursor:not-allowed;"' : 'onclick="goToPage(' . ($page + 1) . ')"' ?>>Next &rarr;</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dual Side-by-Side Slide-In Container (Product Details + Price & Cost Lots Cards - Rule 9) -->
<div id="invDrawerBackdrop" class="inv-drawer-backdrop" onclick="closeItemDualDrawer()">
    <div class="inv-dual-drawer" onclick="event.stopPropagation()">
        <div class="inv-drawer-header">
            <div>
                <h3 id="drawerItemTitle" style="font-size: 1.1rem; font-weight: 800; color: #0f172a; margin: 0;">Product Details & Lots</h3>
                <span id="drawerItemSku" style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Barcode: -</span>
            </div>
            <button type="button" onclick="closeItemDualDrawer()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>

        <div class="inv-dual-grid">
            <!-- PANE 1: Left Pane (Product Master Metadata & Stock Overview) -->
            <div class="inv-drawer-body" style="border-right: 1px solid #e2e8f0; background: #fafafa;">
                <!-- Stock Highlight Card -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px;">
                    <span style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Available Branch Stock</span>
                    <div id="drawerStockVal" style="font-size: 1.6rem; font-weight: 800; color: #0f172a; font-family: ui-monospace, monospace; margin-top: 4px;">0.00</div>
                    <div id="drawerStatusBadge" style="margin-top: 6px;"></div>
                </div>

                <!-- Cost & Selling Price Cards -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px;">
                        <span style="font-size: 0.65rem; font-weight: 700; color: #64748b;">DEFAULT COST</span>
                        <div id="drawerCostVal" style="font-size: 0.9rem; font-weight: 800; color: #0f172a; font-family: monospace; margin-top: 2px;">0.00</div>
                    </div>
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px;">
                        <span style="font-size: 0.65rem; font-weight: 700; color: #64748b;">SELLING PRICE</span>
                        <div id="drawerPriceVal" style="font-size: 0.9rem; font-weight: 800; color: #0f172a; font-family: monospace; margin-top: 2px;">0.00</div>
                    </div>
                </div>

                <!-- Master Metadata Specifications -->
                <div style="display: flex; flex-direction: column; gap: 8px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px;">
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; padding: 6px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="color: #64748b;">Barcode:</span>
                        <strong id="drawerBarcode" style="color: #0f172a; font-family: monospace;">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; padding: 6px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="color: #64748b;">Brand:</span>
                        <span id="drawerBrand" class="inv-code-pill">-</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; padding: 6px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="color: #64748b;">Category:</span>
                        <span id="drawerCategory" class="inv-code-pill">-</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; padding: 6px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="color: #64748b;">Primary Supplier:</span>
                        <span id="drawerSupplier" class="inv-code-pill">-</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; padding: 6px 0; border-bottom: 1px solid #f1f5f9;">
                        <span style="color: #64748b;">Low Stock Alert:</span>
                        <strong id="drawerThreshold" style="color: #0f172a;">10.00</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; padding: 6px 0;">
                        <span style="color: #64748b;">Active Cost Lots:</span>
                        <strong id="drawerLotsCount" style="color: #0f172a;">0 Lots</strong>
                    </div>
                </div>

                <!-- Product Action Links (Edit, Toggle Status, Delete, Stock Ledger) -->
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; gap: 8px;">
                        <a id="drawerBtnEdit" href="#" class="inv-btn inv-btn-ghost" style="flex: 1; justify-content: center; height: 34px;">
                            Edit Product
                        </a>
                        <button type="button" id="drawerBtnToggleStatus" class="inv-btn inv-btn-ghost" onclick="drawerToggleCurrentStatus()" style="flex: 1; justify-content: center; height: 34px;">
                            Toggle Status
                        </button>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <a id="drawerBtnLedger" href="#" class="inv-btn inv-btn-ghost" style="flex: 1; justify-content: center; height: 34px;">
                            Stock Ledger
                        </a>
                        <button type="button" id="drawerBtnDelete" class="inv-btn inv-btn-trash" onclick="drawerDeleteCurrentProduct()" style="flex: 1; justify-content: center; height: 34px;">
                            Delete
                        </button>
                    </div>
                </div>

                <!-- Direct Stock Receiving Form (Inline Quick GRN) -->
                <?php if ((Auth::hasPermission('grn.create') || Auth::hasPermission('inventory.manage') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) && !Auth::isSpecialUser() && !$isDeletedView): ?>
                <div style="margin-top: 6px;">
                    <button type="button" class="inv-btn" id="btnDrawerAddStockToggle" onclick="openQuickGrnForProduct(currentDrawerItem)" style="width: 100%; height: 38px; justify-content: center; background: #0f766e; color: #ffffff; border-color: #0f766e; font-size: 13px; font-weight: 700; border-radius: 10px;" title="Receive supplier stock directly for this product">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Receive Stock (Quick GRN)</span>
                    </button>
                </div>

                <!-- Compact Add Stock Form Card -->
                <div id="drawerAddStockCard" style="display: none; margin-top: 10px; background: #ffffff; border: 1px solid #0f766e; border-radius: 12px; padding: 14px; box-shadow: 0 4px 14px rgba(15, 118, 110, 0.08);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9;">
                        <span style="font-size: 11.5px; font-weight: 800; color: #0f766e; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 5px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                            Receive Stock (Quick GRN)
                        </span>
                        <button type="button" onclick="toggleDrawerAddStockForm(false)" style="background: none; border: none; font-size: 1.1rem; cursor: pointer; color: #64748b; padding: 0 4px;">&times;</button>
                    </div>

                    <div id="dasAlert" style="display: none; padding: 8px 10px; border-radius: 8px; font-size: 11.5px; font-weight: 600; margin-bottom: 10px;"></div>

                    <form id="drawerAddStockForm" onsubmit="return submitDrawerAddStock(event)">
                        <input type="hidden" id="das_product_id" name="product_id">
                        
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <div class="inv-field">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                    <label class="inv-label" for="das_supplier_id" style="margin: 0;">Supplier / Vendor *</label>
                                    <span style="font-size: 10px; color: #0284c7; font-weight: 700;">Type to search or create</span>
                                </div>
                                <select id="das_supplier_id" class="inv-select curtiss-select-enhance" data-create-type="supplier" required>
                                    <option value="">-- Choose Supplier --</option>
                                    <?php foreach ($suppliers as $sup): ?>
                                        <option value="<?= (int)$sup['id'] ?>" data-name="<?= View::escape($sup['name']) ?>"><?= View::escape($sup['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                                <div class="inv-field">
                                    <label class="inv-label" for="das_quantity">Quantity *</label>
                                    <input type="number" step="0.01" min="0.01" id="das_quantity" class="inv-input" required placeholder="e.g. 50">
                                </div>
                                <div class="inv-field">
                                    <label class="inv-label" for="das_cost">Unit Cost (LKR) *</label>
                                    <input type="number" step="0.01" min="0" id="das_cost" class="inv-input" required placeholder="0.00">
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                                <div class="inv-field">
                                    <label class="inv-label" for="das_selling_price">Selling Price (LKR) *</label>
                                    <input type="number" step="0.01" min="0" id="das_selling_price" class="inv-input" required placeholder="0.00">
                                </div>
                                <div class="inv-field">
                                    <label class="inv-label" for="das_invoice_no">Invoice / Slip Ref</label>
                                    <input type="text" id="das_invoice_no" class="inv-input" placeholder="e.g. INV-1002">
                                </div>
                            </div>

                            <div class="inv-field">
                                <label class="inv-label" for="das_notes">Notes / Remarks</label>
                                <input type="text" id="das_notes" class="inv-input" placeholder="Delivery notes...">
                            </div>

                            <button type="submit" id="btnDasSubmit" class="inv-btn inv-btn-primary" style="width: 100%; justify-content: center; height: 36px; margin-top: 4px; background: #0f766e; border-color: #0f766e;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Save & Post GRN</span>
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <!-- PANE 2: Right Pane (Price & Cost Lots Cards) -->
            <div class="inv-drawer-body" style="background: #ffffff;">
                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    <span style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; color: #0f172a; letter-spacing: 0.05em;">Price & Cost Lots Cards</span>
                    <span style="font-size: 0.72rem; color: #64748b; font-weight: 600;"><?= View::escape($activeBranchName) ?></span>
                </div>
                <div id="lotsPaneContainer" style="display: flex; flex-direction: column; gap: 12px;">
                    <!-- Dynamic Lot Cards inserted via JS -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add Stock Lot / Opening Stock -->
<div id="addLotModalBackdrop" class="curtiss-modal-backdrop">
    <div class="curtiss-modal">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
            <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0;">Add Stock Lot / Opening Stock</h3>
            <button type="button" onclick="closeAddLotModal()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <form method="POST" action="inventory.php" id="addLotForm" onsubmit="return handleFormSubmit(this)">
            <input type="hidden" name="action" value="add_lot">
            <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">

            <div style="display: flex; flex-direction: column; gap: 12px;">
                <div class="inv-field">
                    <label class="inv-label">Select Product *</label>
                    <select name="product_id" id="lot_product_id" class="curtiss-select-enhance" required onchange="autoFillLotPrices()">
                        <option value="">-- Choose Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= $p['id'] ?>" data-cost="<?= $p['cost'] ?>" data-price="<?= $p['selling_price'] ?>">
                                <?= View::escape($p['name']) ?> (<?= View::escape($p['barcode']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="inv-field">
                        <label class="inv-label">Cost Price (LKR) *</label>
                        <input type="number" step="0.01" min="0" name="cost" id="lot_cost" class="inv-input" required placeholder="0.00">
                    </div>
                    <div class="inv-field">
                        <label class="inv-label">Selling Price (LKR) *</label>
                        <input type="number" step="0.01" min="0" name="selling_price" id="lot_selling_price" class="inv-input" required placeholder="0.00">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="inv-field">
                        <label class="inv-label">Quantity *</label>
                        <input type="number" step="0.01" min="0.01" name="quantity" id="lot_quantity" class="inv-input" placeholder="e.g. 50" required>
                    </div>
                    <div class="inv-field">
                        <label class="inv-label">Lot Ref / Number</label>
                        <input type="text" name="lot_number" id="lot_number" class="inv-input" placeholder="Auto-generated if empty">
                    </div>
                </div>

                <div class="inv-field">
                    <label class="inv-label">Notes / Reference</label>
                    <input type="text" name="notes" id="lot_notes" class="inv-input" placeholder="e.g. Opening stock audit addition">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px;">
                <button type="button" class="inv-btn inv-btn-ghost" onclick="closeAddLotModal()">Cancel</button>
                <button type="submit" class="inv-btn inv-btn-primary" id="btnSubmitLot">Save Stock Lot</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Multi-Item Quick GRN (Direct Supplier Stock Receiving) -->
<div id="quickGrnModalBackdrop" class="curtiss-modal-backdrop">
    <div class="curtiss-modal" style="max-width: 1040px; width: 95vw; padding: 22px; max-height: calc(100vh - 40px); display: flex; flex-direction: column; box-sizing: border-box;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0; flex-shrink: 0;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 38px; height: 38px; border-radius: 10px; background: #ccfbf1; color: #0f766e; display: flex; align-items: center; justify-content: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                        <span>Quick Goods Received Note (Quick GRN)</span>
                    </h3>
                    <div style="font-size: 11px; font-weight: 600; color: #64748b; margin-top: 2px;">
                        Receive supplier delivery directly into branch stock with automatic price-lot and accounting integration.
                    </div>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="stock-badge" style="background: #f1f5f9; color: #334155; font-weight: 700; height: 28px; line-height: 26px; padding: 0 12px; border-radius: 999px;">
                    <?= View::escape($activeBranchName ?? 'Branch') ?>
                </span>
                <button type="button" onclick="closeQuickGrnModal()" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: #64748b; padding: 2px 8px; border-radius: 6px;">&times;</button>
            </div>
        </div>

        <div style="overflow-y: auto; flex: 1; padding-right: 2px;" id="quickGrnModalBody">
            <div id="quickGrnAlert" style="display: none; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 600; margin-bottom: 12px;"></div>

            <!-- Supplier & Invoice Info -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 14px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px;">
                    <div class="inv-field">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label class="inv-label" for="qg_supplier_id" style="margin: 0;">Supplier / Vendor *</label>
                            <span style="font-size: 10px; color: #0284c7; font-weight: 700;">Type to search or create</span>
                        </div>
                        <select id="qg_supplier_id" class="curtiss-select-enhance" data-create-type="supplier" required style="width: 100%;">
                            <option value="">-- Select Active Supplier --</option>
                            <?php foreach ($suppliers as $sup): ?>
                                <option value="<?= (int)$sup['id'] ?>" data-name="<?= View::escape($sup['name']) ?>">
                                    <?= View::escape($sup['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="inv-field">
                        <label class="inv-label" for="qg_invoice_no">Supplier Invoice / Delivery Slip #</label>
                        <input type="text" id="qg_invoice_no" class="inv-input" placeholder="e.g. INV-2026-001 (auto if blank)">
                    </div>
                    <div class="inv-field">
                        <label class="inv-label" for="qg_received_date">Received Date *</label>
                        <input type="date" id="qg_received_date" class="inv-input" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="inv-field">
                        <label class="inv-label" for="qg_due_date">Payment Due Date</label>
                        <input type="date" id="qg_due_date" class="inv-input" placeholder="Optional">
                    </div>
                </div>
            </div>

            <!-- Product Search & Autocomplete Input -->
            <div style="position: relative; margin-bottom: 14px;">
                <div style="display: flex; gap: 8px;">
                    <div style="position: relative; flex: 1;">
                        <input type="text" id="qg_product_search" class="inv-input" placeholder="Scan barcode or type product name/SKU to add to GRN..." autocomplete="off" style="padding-left: 36px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" style="position: absolute; left: 12px; top: 11px;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </div>
                </div>
                <div id="qg_search_results" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; max-height: 240px; overflow-y: auto; z-index: 50; box-shadow: 0 10px 25px rgba(0,0,0,0.1); margin-top: 4px;"></div>
            </div>

            <!-- Multi-item Table Panel -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 14px;">
                <div style="max-height: 280px; overflow-y: auto;">
                    <table class="prod-table" style="min-width: 750px;" id="qg_items_table">
                        <thead>
                            <tr>
                                <th style="width: 40px; text-align: center;">#</th>
                                <th class="col-left">Product</th>
                                <th style="width: 90px; text-align: right;">Qty *</th>
                                <th style="width: 110px; text-align: right;">Unit Cost (LKR) *</th>
                                <th style="width: 120px; text-align: right;">Selling Price (LKR) *</th>
                                <th style="width: 110px; text-align: right;">Subtotal (LKR)</th>
                                <th style="width: 100px; text-align: center;">Expiry</th>
                                <th style="width: 50px; text-align: center;">Act</th>
                            </tr>
                        </thead>
                        <tbody id="qg_items_body">
                            <tr id="qg_empty_row">
                                <td colspan="8" style="text-align: center; padding: 36px 16px; color: #94a3b8; font-weight: 600;">
                                    No products added yet. Use the search bar above or scan a barcode to add items.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Notes & Summary Banner -->
            <div style="display: grid; grid-template-columns: 1fr auto; gap: 14px; align-items: start;">
                <div class="inv-field">
                    <label class="inv-label" for="qg_notes">Delivery Notes / Remarks</label>
                    <input type="text" id="qg_notes" class="inv-input" placeholder="e.g. Received via vehicle delivery notes...">
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 16px; min-width: 250px; display: flex; flex-direction: column; gap: 4px;">
                    <div style="display: flex; justify-content: space-between; font-size: 11.5px; color: #64748b; font-weight: 700;">
                        <span>Items:</span>
                        <span id="qg_summary_items_count" style="color: #0f172a;">0 items</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 11.5px; color: #64748b; font-weight: 700;">
                        <span>Total Quantity:</span>
                        <span id="qg_summary_total_qty" style="color: #0f172a;">0.00</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 13px; color: #0f172a; font-weight: 800; border-top: 1px dashed #cbd5e1; padding-top: 5px; margin-top: 2px;">
                        <span>GRN Total:</span>
                        <span id="qg_summary_total_cost" style="color: #0f766e;">0.00</span>
                    </div>
                </div>
            </div>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 14px; padding-top: 12px; border-top: 1px solid #e2e8f0; flex-shrink: 0;">
            <button type="button" class="inv-btn" onclick="resetQuickGrnForm()" style="color: #dc2626; border: 1px solid #fecaca; background: #fef2f2; height: 34px; padding: 0 12px;">
                Clear Form
            </button>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" class="inv-btn inv-btn-ghost" onclick="closeQuickGrnModal()" style="height: 34px;">
                    Cancel
                </button>
                <button type="button" class="inv-btn" id="btnQuickGrnDraft" onclick="submitQuickGrn(false)" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; height: 34px;">
                    Save Draft
                </button>
                <button type="button" class="inv-btn inv-btn-primary" id="btnQuickGrnSubmit" onclick="submitQuickGrn(true)" style="background: #0f766e; border-color: #0f766e; height: 34px; padding: 0 18px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Save & Post to Stock</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Action Forms (CSRF Protected) -->
<form id="toggleProductForm" method="POST" action="inventory.php" style="display: none;">
    <input type="hidden" name="action" value="toggle">
    <input type="hidden" name="id" id="toggle_product_id">
    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
</form>

<form id="deleteProductForm" method="POST" action="inventory.php" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete_product_id">
    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
</form>

<form id="restoreProductForm" method="POST" action="inventory.php" style="display: none;">
    <input type="hidden" name="action" value="restore">
    <input type="hidden" name="id" id="restore_product_id">
    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
</form>

<form id="bulkActionForm" method="POST" action="inventory.php" style="display: none;">
    <input type="hidden" name="action" value="bulk_action">
    <input type="hidden" name="bulk_type" id="bulk_type_input">
    <input type="hidden" name="product_ids" id="bulk_product_ids_input">
    <input type="hidden" name="bulk_category_id" id="bulk_category_id_input">
    <input type="hidden" name="bulk_brand_id" id="bulk_brand_id_input">
    <input type="hidden" name="bulk_supplier_id" id="bulk_supplier_id_input">
    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
</form>

<!-- Floating Product Row Actions Menu (Rule 2) -->
<div id="floatingProductActionMenu" class="prod-floating-menu" onclick="event.stopPropagation()">
    <button type="button" class="prod-menu-item" onclick="floatingActionAddStock()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>
        <span>Add Stock (Quick GRN)</span>
    </button>
    <button type="button" class="prod-menu-item" onclick="floatingActionPrintBarcode()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        <span>Print Barcode</span>
    </button>
    <a id="floatingMenuLedgerLink" href="#" class="prod-menu-item">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        <span>Stock Ledger</span>
    </a>
    <div class="prod-menu-divider"></div>
    <a id="floatingMenuEditLink" href="#" class="prod-menu-item">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        <span>Edit</span>
    </a>
    <button type="button" class="prod-menu-item" onclick="floatingActionToggleStatus()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        <span id="floatingMenuStatusLabel">Toggle Active/Inactive Status</span>
    </button>
    <?php if (!$isDeletedView): ?>
    <button type="button" class="prod-menu-item prod-menu-item-danger" onclick="floatingActionDelete()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
        <span>Delete</span>
    </button>
    <?php else: ?>
    <button type="button" class="prod-menu-item" onclick="floatingActionRestore()" style="color: #16a34a;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
        <span>Restore</span>
    </button>
    <?php endif; ?>
</div>

<!-- Modal: Quick Barcode Label Printing (Rule 3) -->
<div id="quickBarcodeModalBackdrop" class="curtiss-modal-backdrop" onclick="closeQuickBarcodeModal()">
    <div class="curtiss-modal-card" style="max-width: 440px; padding: 22px; width: 95vw;" onclick="event.stopPropagation()">
        <!-- Header -->
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></div>
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0;">Print Barcode Labels</h3>
            </div>
            <button type="button" onclick="closeQuickBarcodeModal()" style="background: none; border: none; font-size: 1.25rem; color: #94a3b8; cursor: pointer; padding: 4px; line-height: 1;">&times;</button>
        </div>

        <div id="qbAlert" style="display: none; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 600; margin-bottom: 12px;"></div>

        <!-- Realistic WYSIWYG Thermal Sticker Preview -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 16px; display: flex; flex-direction: column; align-items: center;">
            <div style="display: flex; justify-content: space-between; align-items: center; width: 100%; margin-bottom: 10px;">
                <span style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Sticker Preview</span>
                <span id="qbPrinterConfigBadge" style="font-size: 10.5px; font-weight: 700; color: #0284c7; background: #e0f2fe; padding: 2px 8px; border-radius: 999px;">TSC TE244 &bull; 37&times;25mm &bull; 2/row</span>
            </div>
            <div id="qbLabelPreviewCard" style="width: 220px; height: 148px; background: #ffffff; border: 1px solid #0f172a; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.06); padding: 8px 10px; display: flex; flex-direction: column; justify-content: space-between; align-items: center; text-align: center; box-sizing: border-box; overflow: hidden;">
                <!-- Dynamically rendered identical to barcode_labels preview card -->
            </div>
        </div>

        <!-- Quantity Input with Stepper Controls -->
        <div style="margin-bottom: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: 0.05em;">Label Quantity *</label>
                <span id="qbStockHint" style="font-size: 11px; color: #15803d; background: #dcfce7; padding: 2px 8px; border-radius: 999px; font-weight: 700;">Current Stock: 0</span>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" onclick="adjustQbQty(-1)" style="width: 42px; height: 42px; border: 1.5px solid #cbd5e1; border-radius: 10px; background: #ffffff; font-size: 18px; font-weight: 800; color: #0f172a; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0;" title="Decrease quantity">&minus;</button>
                <input type="number" id="qbQuantity" min="1" max="1000" step="1" value="1" style="flex: 1; height: 42px; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0 14px; font-size: 16px; font-weight: 800; color: #0f172a; text-align: center; outline: none; box-sizing: border-box;" onkeydown="if(event.key==='Enter'){event.preventDefault(); triggerQuickBarcodePrint();}">
                <button type="button" onclick="adjustQbQty(1)" style="width: 42px; height: 42px; border: 1.5px solid #cbd5e1; border-radius: 10px; background: #ffffff; font-size: 18px; font-weight: 800; color: #0f172a; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0;" title="Increase quantity">&plus;</button>
            </div>
        </div>

        <!-- Action Buttons -->
        <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid #f1f5f9;">
            <button type="button" class="inv-btn inv-btn-ghost" onclick="closeQuickBarcodeModal()">Cancel</button>
            <button type="button" id="btnDoQuickPrint" class="inv-btn inv-btn-primary" onclick="triggerQuickBarcodePrint()" style="background: #0f172a;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Print Barcode Labels
            </button>
        </div>
    </div>
</div>

<!-- Modal: Quick GRN – Add Stock Modal (Rule 5) -->
<div id="modalAddStockQuickGrn" class="curtiss-modal-backdrop" onclick="closeQuickGrnModal()">
    <div class="curtiss-modal-card" style="max-width: 580px; width: 95vw; padding: 24px; max-height: calc(100vh - 40px); overflow-y: auto; background: #ffffff !important; border-radius: 20px; box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.4); border: 1px solid #cbd5e1;" onclick="event.stopPropagation()">
        <!-- Header -->
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; display: flex; align-items: center; justify-content: center; color: #16a34a;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0;">Quick GRN – Add Stock</h3>
                    <span style="font-size: 0.76rem; color: #64748b; font-weight: 600;">Directly receive supplier stock and post to inventory</span>
                </div>
            </div>
            <button type="button" onclick="closeQuickGrnModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b; padding: 4px 8px; line-height: 1;" title="Close">&times;</button>
        </div>

        <div id="qgAlert" style="display: none; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 600; margin-bottom: 12px;"></div>

        <!-- Product Summary Header Card -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
            <div>
                <span id="qgProdName" style="font-size: 13.5px; font-weight: 800; color: #0f172a; display: block;">-</span>
                <span style="font-size: 11.5px; color: #64748b; font-weight: 600;">Barcode: <strong id="qgBarcode" style="font-family: monospace; color: #0f172a;">-</strong></span>
            </div>
            <div style="text-align: right;">
                <span style="font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">Current Stock</span>
                <div id="qgCurrentStock" style="font-size: 16px; font-weight: 900; color: #0f172a; font-family: monospace;">0.00</div>
            </div>
        </div>

        <form id="formQuickGrnAddStock" novalidate onsubmit="handleQuickGrnSubmit(event)">
            <input type="hidden" id="qgProductId" value="">

            <div style="display: flex; flex-direction: column; gap: 14px;">
                <!-- Supplier / Vendor -->
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.05em; margin: 0;">Supplier / Vendor <span style="color: #ef4444;">*</span></label>
                        <span style="font-size: 10.5px; color: #0284c7; font-weight: 700;">Type to search or create</span>
                    </div>
                    <select id="qgSupplierId" class="curtiss-select-enhance" data-create-type="supplier" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; font-weight: 700; color: #0f172a; outline: none; background: #ffffff;">
                        <option value="">-- Choose Supplier --</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= (int)$sup['id'] ?>" data-name="<?= View::escape($sup['name']) ?>"><?= View::escape($sup['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Quantity & Cost Price -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.05em;">Quantity <span style="color: #ef4444;">*</span></label>
                        <input type="number" step="0.01" min="0.01" id="qgQuantity" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 14px; font-weight: 800; color: #0f172a; outline: none; background: #ffffff; box-sizing: border-box;" required placeholder="e.g. 25" oninput="calculateQgTotals()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.05em;">Cost Price (LKR) <span style="color: #ef4444;">*</span></label>
                        <input type="number" step="0.01" min="0" id="qgCostPrice" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 14px; font-weight: 800; color: #0f172a; outline: none; background: #ffffff; box-sizing: border-box;" required placeholder="0.00" oninput="handleCostChange()">
                    </div>
                </div>

                <!-- Margin (%) & Selling Price (LKR) with Automatic Bidirectional Calculation -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.05em;">Margin (%)</label>
                        <div style="position: relative;">
                            <input type="number" step="0.01" id="qgMargin" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 28px 0 12px; font-size: 14px; font-weight: 800; color: #2563eb; outline: none; background: #ffffff; box-sizing: border-box;" placeholder="30.00" oninput="handleMarginChange()">
                            <span style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-weight: 800; color: #64748b; font-size: 12px;">%</span>
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.05em;">Selling Price (LKR) <span style="color: #ef4444;">*</span></label>
                        <input type="number" step="0.01" min="0" id="qgSellingPrice" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 14px; font-weight: 800; color: #0f172a; outline: none; background: #ffffff; box-sizing: border-box;" required placeholder="0.00" oninput="handleSellingPriceChange()">
                    </div>
                </div>

                <!-- Live Lot Matching Status Banner -->
                <div id="qgLotMatchNotice" style="display: none; padding: 8px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;">
                    <!-- Lot reuse info -->
                </div>

                <!-- Expiry Date & Batch (Only if product has expiry) -->
                <div id="qgExpiryRow" style="display: none; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.05em;">Expiry Date <span style="color: #ef4444;">*</span></label>
                        <input type="date" id="qgExpiryDate" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; color: #0f172a; outline: none; background: #ffffff; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.05em;">Batch Reference</label>
                        <input type="text" id="qgBatchNumber" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; color: #0f172a; outline: none; background: #ffffff; box-sizing: border-box;" placeholder="e.g. BATCH-2026-01">
                    </div>
                </div>

                <!-- Invoice / Slip Ref & Notes -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.05em;">Invoice / Slip Ref (Optional)</label>
                        <input type="text" id="qgInvoiceNo" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; color: #0f172a; outline: none; background: #ffffff; box-sizing: border-box;" placeholder="e.g. INV-904812">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11.5px; font-weight: 800; color: #0f172a; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.05em;">Notes / Remarks</label>
                        <input type="text" id="qgNotes" style="width: 100%; height: 40px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; color: #0f172a; outline: none; background: #ffffff; box-sizing: border-box;" placeholder="Delivery notes...">
                    </div>
                </div>

                <!-- Calculated Total Valuation Preview -->
                <div style="background: #f1f5f9; border-radius: 8px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center; border: 1px solid #e2e8f0;">
                    <span style="font-size: 12px; font-weight: 700; color: #475569;">Total Cost Valuation:</span>
                    <strong id="qgTotalValuation" style="font-size: 14px; font-weight: 900; color: #0f172a; font-family: monospace;">LKR 0.00</strong>
                </div>

                <!-- Action Footer Buttons -->
                <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid #e2e8f0;">
                    <button type="button" class="inv-btn inv-btn-ghost" onclick="closeQuickGrnModal()" style="height: 38px; padding: 0 16px; font-weight: 700; color: #475569; border: 1px solid #cbd5e1; background: #ffffff;">Cancel</button>
                    <button type="submit" id="btnSubmitQuickGrn" class="inv-btn inv-btn-primary" style="height: 38px; padding: 0 20px; background: #0f766e; border-color: #0f766e; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>Save &amp; Post Stock</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="printLabelContainer"></div>

<script>
function esc(str) {
    if (!str) return '';
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    // Enhance filter selects and modal selects with CurtissSearchableSelect
    document.querySelectorAll('.curtiss-select-enhance').forEach(el => {
        if (window.CurtissSearchableSelect) {
            const createType = el.getAttribute('data-create-type');
            const searchPlaceholder = createType === 'supplier' ? 'Search or type to create supplier...' : 'Type to search...';
            CurtissSearchableSelect.attach(el, { searchPlaceholder: searchPlaceholder });
        }
    });

    // Synchronize quick-created items (e.g. suppliers) across all dropdowns on the page
    document.addEventListener('curtiss:item-created', (e) => {
        const { type, id, name } = e.detail || {};
        if (type === 'supplier' && id && name) {
            ['filterSupplier', 'bulkSupplierSelect', 'qgSupplierId', 'qg_supplier_id', 'das_supplier_id'].forEach(selId => {
                const sel = document.getElementById(selId);
                if (sel && !sel.querySelector(`option[value="${id}"]`)) {
                    const opt = document.createElement('option');
                    opt.value = id;
                    opt.text = name;
                    opt.setAttribute('data-name', name);
                    sel.appendChild(opt);
                    if (sel._curtissSelect) {
                        sel._curtissSelect.refreshOptions();
                    }
                }
            });
        }
    });

    // Register Real-time Search Hook on Floating Bottom Nav Bar (Rule 4)
    function registerBottomSearch() {
        if (window.CurtissNav && window.CurtissNav.enablePageSearch) {
            window.CurtissNav.enablePageSearch({
                placeholder: 'Search barcode, product, brand, category, supplier, amount...',
                initialValue: <?= json_encode($filters['search'] ?? '') ?>,
                onSearch: function(query) {
                    filterInventoryTableRealtime(query);
                },
                onEnter: function(query) {
                    const params = new URLSearchParams(window.location.search);
                    if (query && query.trim()) {
                        params.set('search', query.trim());
                    } else {
                        params.delete('search');
                    }
                    params.set('page', '1');
                    window.location.href = 'inventory.php?' + params.toString();
                }
            });
        } else {
            setTimeout(registerBottomSearch, 40);
        }
    }
    registerBottomSearch();

    // Setup Enter Key Auto-Advancement inside Add Lot Modal Form
    setupModalKeyboardNavigation();
    initQuickGrnProductSearch();
    loadPrinterSettings();

    <?php if (!empty($printBarcodeProduct)): ?>
    // Auto-trigger Quick Barcode Print modal after product creation (Save & Print)
    setTimeout(() => {
        openQuickBarcodeModal(<?= json_encode($printBarcodeProduct) ?>, <?= (int)$printBarcodeQty ?>);
    }, 350);
    <?php endif; ?>
});

function applyInventoryFilter() {
    const stockStatus = document.getElementById('filterStockStatus') ? document.getElementById('filterStockStatus').value : '';
    const sort = document.getElementById('filterSort') ? document.getElementById('filterSort').value : '';
    const statusEl = document.getElementById('filterStatus');
    const status = statusEl ? statusEl.value : '';
    const brand = document.getElementById('filterBrand') ? document.getElementById('filterBrand').value : '';
    const cat = document.getElementById('filterCategory') ? document.getElementById('filterCategory').value : '';
    const sup = document.getElementById('filterSupplier') ? document.getElementById('filterSupplier').value : '';
    const limit = document.getElementById('tableLimitSelect') ? document.getElementById('tableLimitSelect').value : 25;

    const params = new URLSearchParams(window.location.search);
    if (stockStatus) params.set('stock_status', stockStatus); else params.delete('stock_status');
    if (sort && sort !== 'a_z') params.set('sort', sort); else params.delete('sort');
    if (status) params.set('status', status); else params.delete('status');
    if (brand) params.set('brand_id', brand); else params.delete('brand_id');
    if (cat) params.set('category_id', cat); else params.delete('category_id');
    if (sup) params.set('supplier_id', sup); else params.delete('supplier_id');
    if (limit) params.set('limit', limit); else params.delete('limit');
    params.set('page', '1');

    window.location.href = 'inventory.php?' + params.toString();
}

function changeInventoryLimit(limitVal) {
    const params = new URLSearchParams(window.location.search);
    params.set('limit', limitVal);
    params.set('page', '1');
    window.location.href = 'inventory.php?' + params.toString();
}

function goToPage(targetPage) {
    const params = new URLSearchParams(window.location.search);
    params.set('page', targetPage);
    window.location.href = 'inventory.php?' + params.toString();
}

function filterInventoryTableRealtime(query) {
    const q = (query || '').toLowerCase().trim();
    const cleanQ = q.replace(/^lkr\s*/i, '').replace(/^rs\.?\s*/i, '').replace(/,/g, '').trim();
    const rows = document.querySelectorAll('#inventoryTable tbody tr.inv-row');
    let visibleCount = 0;

    rows.forEach(tr => {
        const prodId = tr.getAttribute('data-product-id');
        const childRows = document.querySelectorAll(`tr.lot-child-row[data-parent-id="${prodId}"]`);

        const searchAttr = (tr.getAttribute('data-search') || '').toLowerCase();
        // Exclude action column button/link text and checkboxes (Rule 4)
        const cells = Array.from(tr.querySelectorAll('td:not(.col-actions):not(.col-check)'));
        const rowText = cells.map(td => td.textContent.toLowerCase()).join(' ');

        const parentMatch = !q || 
                      searchAttr.includes(q) || 
                      (cleanQ && searchAttr.includes(cleanQ)) ||
                      rowText.includes(q) ||
                      (cleanQ && rowText.includes(cleanQ));

        let anyChildMatch = false;
        childRows.forEach(child => {
            const childSearch = (child.getAttribute('data-search') || '').toLowerCase();
            const childCells = Array.from(child.querySelectorAll('td:not(.col-actions):not(.col-check)'));
            const childText = childCells.map(td => td.textContent.toLowerCase()).join(' ');
            const childMatch = !q || 
                               childSearch.includes(q) || 
                               (cleanQ && childSearch.includes(cleanQ)) || 
                               childText.includes(q) || 
                               (cleanQ && childText.includes(cleanQ));
            if (childMatch) anyChildMatch = true;
            child.style.display = (parentMatch || childMatch) ? '' : 'none';
        });

        if (parentMatch || anyChildMatch) {
            tr.style.display = '';
            visibleCount++;
        } else {
            tr.style.display = 'none';
        }
    });

    const noRow = document.getElementById('noRecordsRow');
    const tbody = document.querySelector('#inventoryTable tbody');
    let clientEmpty = document.getElementById('clientSearchEmptyRow');

    if (visibleCount === 0 && rows.length > 0) {
        if (!clientEmpty && tbody) {
            clientEmpty = document.createElement('tr');
            clientEmpty.id = 'clientSearchEmptyRow';
            clientEmpty.innerHTML = `
                <td colspan="12" style="text-align: center; padding: 36px 16px; color: #64748b;">
                    <div style="font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">No items matching "${esc(query)}" on this page</div>
                    <div style="font-size: 12px; margin-bottom: 12px;">Press <kbd style="background:#f1f5f9; padding:2px 6px; border-radius:4px; border:1px solid #cbd5e1; font-weight:700;">Enter</kbd> to search the entire branch inventory, or click below:</div>
                    <button type="button" onclick="executeServerInventorySearch('${encodeURIComponent(query)}')" class="inv-btn inv-btn-primary" style="height: 30px; font-size: 11.5px;">Search Entire Branch Inventory</button>
                </td>
            `;
            tbody.appendChild(clientEmpty);
        }
    } else {
        if (clientEmpty) {
            clientEmpty.remove();
        }
    }

    if (noRow) {
        noRow.style.display = (visibleCount === 0 && rows.length === 0) ? '' : 'none';
    }
    const info = document.getElementById('tableEntriesInfo');
    if (info) {
        if (q) {
            info.textContent = `Showing ${visibleCount} filtered results for "${query}"`;
        } else {
            info.textContent = `Showing <?= $totalItems > 0 ? (($page - 1) * $limit + 1) : 0 ?> to <?= min($page * $limit, $totalItems) ?> of <?= $totalItems ?> entries`;
        }
    }
}

function executeServerInventorySearch(encodedQuery) {
    const query = decodeURIComponent(encodedQuery || '').trim();
    const params = new URLSearchParams(window.location.search);
    if (query) {
        params.set('search', query);
    } else {
        params.delete('search');
    }
    params.set('page', '1');
    window.location.href = 'inventory.php?' + params.toString();
}

function exportInventoryCsv() {
    const params = new URLSearchParams(window.location.search);
    window.location.href = 'inventory_export.php?' + params.toString();
}

/* ── Checkbox Selection & Bulk Actions ── */
function toggleSelectAll(masterCb) {
    const checkboxes = document.querySelectorAll('.product-row-checkbox');
    checkboxes.forEach(cb => {
        const row = cb.closest('tr');
        if (row && row.style.display !== 'none') {
            cb.checked = masterCb.checked;
        }
    });
    updateBulkToolbar();
}

function getSelectedProductIds() {
    const checked = document.querySelectorAll('.product-row-checkbox:checked');
    return Array.from(checked).map(cb => parseInt(cb.value)).filter(id => !isNaN(id) && id > 0);
}

function updateBulkToolbar() {
    const ids = getSelectedProductIds();
    const toolbar = document.getElementById('prodBulkToolbar');
    const countSpan = document.getElementById('bulkSelectedCount');
    
    if (ids.length > 0) {
        if (countSpan) countSpan.textContent = ids.length;
        if (toolbar) toolbar.classList.add('visible');
    } else {
        if (toolbar) toolbar.classList.remove('visible');
        const master = document.getElementById('selectAllCheckbox');
        if (master) master.checked = false;
    }
}

function submitBulkAction(type) {
    const ids = getSelectedProductIds();
    if (ids.length === 0) {
        alert('Please select at least one product.');
        return;
    }

    if (type === 'delete') {
        if (!confirm(`Are you sure you want to move ${ids.length} selected product(s) to the Trash Bin?`)) {
            return;
        }
    }

    let extraCat = 0;
    let extraBrand = 0;
    let extraSup = 0;

    if (type === 'apply_category') {
        extraCat = parseInt(document.getElementById('bulkCategorySelect').value) || 0;
        if (extraCat <= 0) {
            alert('Please choose a category from the dropdown to apply.');
            return;
        }
    } else if (type === 'apply_brand') {
        extraBrand = parseInt(document.getElementById('bulkBrandSelect').value) || 0;
        if (extraBrand <= 0) {
            alert('Please choose a brand from the dropdown to apply.');
            return;
        }
    } else if (type === 'apply_supplier') {
        extraSup = parseInt(document.getElementById('bulkSupplierSelect').value) || 0;
        if (extraSup <= 0) {
            alert('Please choose a supplier from the dropdown to apply.');
            return;
        }
    }

    document.getElementById('bulk_type_input').value = type;
    document.getElementById('bulk_product_ids_input').value = ids.join(',');
    document.getElementById('bulk_category_id_input').value = extraCat;
    document.getElementById('bulk_brand_id_input').value = extraBrand;
    document.getElementById('bulk_supplier_id_input').value = extraSup;

    document.getElementById('bulkActionForm').submit();
}

function exportSelectedProducts() {
    const ids = getSelectedProductIds();
    if (ids.length === 0) {
        alert('Please select at least one product to export.');
        return;
    }
    window.location.href = 'inventory_export.php?ids=' + ids.join(',');
}

/* ── Status Toggle, Delete & Restore Triggers (Rule 12, 17) ── */
function toggleProductStatus(productId) {
    document.getElementById('toggle_product_id').value = productId;
    document.getElementById('toggleProductForm').submit();
}

function deleteProduct(productId) {
    if (confirm('Are you sure you want to move this product to the Trash Bin?')) {
        document.getElementById('delete_product_id').value = productId;
        document.getElementById('deleteProductForm').submit();
    }
}

function restoreProduct(productId) {
    if (confirm('Restore this product back to active inventory?')) {
        document.getElementById('restore_product_id').value = productId;
        document.getElementById('restoreProductForm').submit();
    }
}

/* ── Add Stock Lot Modal ── */
function openAddLotModal() {
    document.getElementById('addLotModalBackdrop').classList.add('active');
    setTimeout(() => {
        const prodSelect = document.getElementById('lot_product_id');
        if (prodSelect) prodSelect.focus();
    }, 150);
}

function closeAddLotModal() {
    document.getElementById('addLotModalBackdrop').classList.remove('active');
}

function autoFillLotPrices() {
    const sel = document.getElementById('lot_product_id');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.value) {
        const cost = opt.getAttribute('data-cost') || '0.00';
        const price = opt.getAttribute('data-price') || '0.00';
        document.getElementById('lot_cost').value = parseFloat(cost).toFixed(2);
        document.getElementById('lot_selling_price').value = parseFloat(price).toFixed(2);
        document.getElementById('lot_quantity').focus();
    }
}

let isLotSubmitting = false;
function handleFormSubmit(form) {
    if (isLotSubmitting) return false;
    isLotSubmitting = true;
    const btn = form.querySelector('#btnSubmitLot');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span style="display:inline-block; width:12px; height:12px; border:2px solid #fff; border-top-color:transparent; border-radius:50%; animation:spin 0.6s linear infinite; margin-right:6px;"></span>Saving...';
    }
    return true;
}

function setupModalKeyboardNavigation() {
    const form = document.getElementById('addLotForm');
    if (!form) return;

    const fields = [
        document.getElementById('lot_cost'),
        document.getElementById('lot_selling_price'),
        document.getElementById('lot_quantity'),
        document.getElementById('lot_number'),
        document.getElementById('lot_notes')
    ].filter(f => f !== null);

    fields.forEach((field, index) => {
        field.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (index < fields.length - 1) {
                    fields[index + 1].focus();
                    if (fields[index + 1].select) fields[index + 1].select();
                } else {
                    form.requestSubmit();
                }
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            const modal = document.getElementById('addLotModalBackdrop');
            if (modal && modal.classList.contains('active')) {
                e.preventDefault();
                form.requestSubmit();
            }
        }
    });
}

/* ── Item Dual Slide-In Drawer (Rule 9) ── */
/* ══════════════════════════════════════════════════════════════
   Product Row Floating 3-Dots Action Menu (Rule 2)
══════════════════════════════════════════════════════════════ */
let selectedRowProduct = null;

function toggleProductRowMenu(e, item) {
    e.stopPropagation();
    selectedRowProduct = item;
    const menu = document.getElementById('floatingProductActionMenu');
    const btn = e.currentTarget;

    if (menu.classList.contains('show') && menu.dataset.activeProductId === String(item.product_id)) {
        menu.classList.remove('show');
        return;
    }

    menu.dataset.activeProductId = String(item.product_id);
    document.getElementById('floatingMenuLedgerLink').href = 'inventory_ledger.php?product_id=' + item.product_id;
    document.getElementById('floatingMenuEditLink').href = 'product_edit.php?id=' + item.product_id;

    const isActive = ((item.product_status || 'active') === 'active');
    const statusLabel = document.getElementById('floatingMenuStatusLabel');
    if (statusLabel) {
        statusLabel.textContent = isActive ? 'Deactivate Product' : 'Activate Product';
    }

    menu.classList.add('show');

    // Position floating menu adjacent to button
    const rect = btn.getBoundingClientRect();
    const menuWidth = 200;
    const menuHeight = 220;

    let left = rect.right - menuWidth;
    if (left < 10) left = 10;
    let top = rect.bottom + 6;
    if (top + menuHeight > window.innerHeight - 10) {
        top = rect.top - menuHeight - 6;
    }

    menu.style.left = left + 'px';
    menu.style.top = top + 'px';
}

function closeFloatingProductMenu() {
    const menu = document.getElementById('floatingProductActionMenu');
    if (menu) menu.classList.remove('show');
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('#floatingProductActionMenu') && !e.target.closest('.prod-row-menu-btn')) {
        closeFloatingProductMenu();
    }
});

function floatingActionAddStock() {
    closeFloatingProductMenu();
    if (selectedRowProduct) openQuickGrnForProduct(selectedRowProduct);
}
function floatingActionPrintBarcode() {
    closeFloatingProductMenu();
    if (selectedRowProduct) openQuickBarcodeModal(selectedRowProduct);
}
function floatingActionToggleStatus() {
    closeFloatingProductMenu();
    if (selectedRowProduct) toggleProductStatus(selectedRowProduct.product_id);
}
function floatingActionDelete() {
    closeFloatingProductMenu();
    if (selectedRowProduct) deleteProduct(selectedRowProduct.product_id);
}
function floatingActionRestore() {
    closeFloatingProductMenu();
    if (selectedRowProduct) restoreProduct(selectedRowProduct.product_id);
}

/* ══════════════════════════════════════════════════════════════
   Quick Barcode Label Printing (Rule 3)
══════════════════════════════════════════════════════════════ */
let currentQbProduct = null;
const activeBranchId = <?= (int)($activeBranchId ?? 1) ?>;
let activeBarcodeSettings = {
    printer_model: 'TSC TE244',
    label_width_mm: 37,
    label_height_mm: 25,
    labels_per_row: 2,
    column_gap_mm: 2,
    row_gap_mm: 2,
    margin_left_mm: 0,
    margin_top_mm: 0,
    shop_name: 'CurtissPOS',
    price_prefix: 'Rs.',
    show_shop_name: 1,
    show_product_code: 0,
    show_price: 1,
    barcode_height_mm: 10,
    rotation_deg: 0
};

// Dynamic Thermal Print CSS Generator (Matches barcode_labels.php)
function applyDynamicPrintStyles() {
    let styleTag = document.getElementById('curtissDynamicPrintStyles');
    if (!styleTag) {
        styleTag = document.createElement('style');
        styleTag.id = 'curtissDynamicPrintStyles';
        document.head.appendChild(styleTag);
    }

    const width = parseFloat(activeBarcodeSettings.label_width_mm) || 37;
    const height = parseFloat(activeBarcodeSettings.label_height_mm) || 25;
    const colGap = parseFloat(activeBarcodeSettings.column_gap_mm) || 2;
    const labelsPerRow = parseInt(activeBarcodeSettings.labels_per_row) || 2;
    const marginLeft = parseFloat(activeBarcodeSettings.margin_left_mm) !== undefined && !isNaN(parseFloat(activeBarcodeSettings.margin_left_mm)) ? parseFloat(activeBarcodeSettings.margin_left_mm) : 0;
    const marginTop = parseFloat(activeBarcodeSettings.margin_top_mm) || 0;

    const rowWidth = (labelsPerRow * width) + ((labelsPerRow - 1) * colGap);
    // Safe height: Stay ~2.8mm below label height (e.g. 22.2mm for 25mm label) to strictly prevent page-splitting and bottom cut-off
    const rowHeight = Math.min(22.2, Math.max(14, height - 2.8));
    const barcodeMaxWidth = Math.max(22, width - 6);

    styleTag.innerHTML = `
        @media print {
            body > *:not(#printLabelContainer) {
                display: none !important;
            }
            html, body {
                width: 100% !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                overflow: visible !important;
            }
            @page {
                size: auto;
                margin: 0mm !important;
            }
            #printLabelContainer {
                display: block !important;
                position: absolute !important;
                top: ${marginTop}mm !important;
                left: ${marginLeft}mm !important;
                margin: 0 !important;
                padding: 0 !important;
                width: ${rowWidth}mm !important;
                max-width: ${rowWidth}mm !important;
                box-sizing: border-box !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .label-row {
                width: ${rowWidth}mm !important;
                max-width: ${rowWidth}mm !important;
                height: ${rowHeight}mm !important;
                max-height: ${rowHeight}mm !important;
                gap: ${colGap}mm !important;
                overflow: hidden !important;
            }
            .label-item, .label-blank {
                width: ${width}mm !important;
                max-width: ${width}mm !important;
                height: ${rowHeight}mm !important;
                max-height: ${rowHeight}mm !important;
                padding: 0.4mm 1.2mm 0.8mm 1.2mm !important;
                overflow: hidden !important;
            }
            .label-bottom-wrap {
                width: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                margin-top: auto !important;
            }
            .label-barcode-wrapper {
                width: 100% !important;
                height: 9.2mm !important;
                max-height: 9.6mm !important;
                margin: 0 !important;
            }
            .label-barcode-wrapper svg {
                width: 90% !important;
                max-width: ${barcodeMaxWidth}mm !important;
                height: 9.0mm !important;
                max-height: 9.4mm !important;
                margin: 0 auto !important;
            }
            .label-price {
                margin: 0.2mm 0 0.2mm 0 !important;
            }
        }
    `;

    const badge = document.getElementById('qbPrinterConfigBadge');
    if (badge) {
        badge.innerHTML = `${activeBarcodeSettings.printer_model || 'TSC TE244'} &bull; ${width}&times;${height}mm &bull; ${labelsPerRow}/row`;
    }
}

async function loadPrinterSettings() {
    try {
        const res = await fetch('barcode_labels_api.php?action=get_settings&branch_id=' + activeBranchId);
        const json = await res.json();
        if (json.success && json.settings) {
            activeBarcodeSettings = Object.assign(activeBarcodeSettings, json.settings);
            if (!activeBarcodeSettings.label_height_mm || activeBarcodeSettings.label_height_mm > 30) {
                activeBarcodeSettings.label_height_mm = 25;
            }
            applyDynamicPrintStyles();
        }
    } catch (e) {
        console.error("Failed to load printer settings:", e);
    }
}

async function logPrintActivity(totalLabels, customItems = null) {
    try {
        const formData = new FormData();
        formData.append('total_labels', totalLabels);
        formData.append('items_json', JSON.stringify(customItems || []));
        await fetch('barcode_labels_api.php?action=log_print', {
            method: 'POST',
            body: formData
        });
    } catch (e) {
        console.error("Audit log error:", e);
    }
}

function adjustQbQty(delta) {
    const qInput = document.getElementById('qbQuantity');
    let val = parseInt(qInput.value) || 1;
    val = Math.max(1, Math.min(1000, val + delta));
    qInput.value = val;
}

function openQuickBarcodeModal(item, defaultQty = null) {
    currentQbProduct = item;
    const modal = document.getElementById('quickBarcodeModalBackdrop');
    const alertBox = document.getElementById('qbAlert');
    alertBox.style.display = 'none';

    const barcode = item.barcode || '';
    const priceVal = parseFloat(item.default_price || item.selling_price) || 0;
    const pricePrefix = activeBarcodeSettings.price_prefix || 'Rs.';
    const priceFormatted = `${pricePrefix} ${priceVal.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
    const shopName = activeBarcodeSettings.shop_name || 'CURTISSPOS';

    const qty = (defaultQty !== null && defaultQty > 0) ? defaultQty : (parseFloat(item.available_quantity) > 0 ? Math.floor(parseFloat(item.available_quantity)) : 1);
    document.getElementById('qbQuantity').value = qty;
    document.getElementById('qbStockHint').textContent = 'Current Stock: ' + (parseFloat(item.available_quantity) || 0).toFixed(2);

    const width = parseFloat(activeBarcodeSettings.label_width_mm) || 37;
    const height = parseFloat(activeBarcodeSettings.label_height_mm) || 25;
    const perRow = parseInt(activeBarcodeSettings.labels_per_row) || 2;
    const qbBadge = document.getElementById('qbPrinterConfigBadge');
    if (qbBadge) {
        const branchTxt = activeBarcodeSettings.branch_name ? ` (${activeBarcodeSettings.branch_name})` : '';
        qbBadge.innerHTML = `${activeBarcodeSettings.printer_model || 'TSC TE244'}${branchTxt} &bull; ${width}&times;${height}mm &bull; ${perRow}/row`;
    }

    const previewCard = document.getElementById('qbLabelPreviewCard');
    previewCard.innerHTML = '';

    if (barcode && window.CurtissCode128) {
        try {
            const barcodeSvg = CurtissCode128.generateSVG(barcode, {
                width: 1.25,
                height: 17,
                fontSize: 13,
                fontWeight: '800',
                quietZone: 6,
                showText: true
            });

            previewCard.innerHTML = `
                <div style="width: 100%;">
                    <div style="font-weight: 900; font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.25px; color: #000000; line-height: 1.1;">${esc(shopName)}</div>
                    <div style="font-weight: 700; font-size: 9.5px; margin-top: 4px; line-height: 1.15; max-height: 24px; overflow: hidden; color: #000000;">${esc(item.product_name)}</div>
                </div>
                <div style="width: 100%; display: flex; flex-direction: column; align-items: center; margin-top: auto;">
                    <div style="width: 100%; display: flex; justify-content: center; align-items: center; margin: 0;">
                        ${barcodeSvg}
                    </div>
                    <div style="font-weight: 900; font-size: 13px; color: #000000; line-height: 1.0; margin-top: 2px; white-space: nowrap;">
                        ${priceFormatted}
                    </div>
                </div>
            `;
            document.getElementById('btnDoQuickPrint').disabled = false;
            document.getElementById('btnDoQuickPrint').style.opacity = '1';
        } catch(err) {
            previewCard.innerHTML = `<span style="font-size: 11px; color: #dc2626;">Unable to render barcode preview</span>`;
        }
    } else if (!barcode) {
        previewCard.innerHTML = `
            <div style="padding: 14px; font-size: 12px; color: #dc2626; font-weight: 700; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; gap: 6px;">
                <span>⚠️ No Barcode Assigned</span>
                <span style="font-size: 11px; font-weight: 500; color: #64748b;">Please edit this product to assign a barcode first.</span>
            </div>
        `;
        document.getElementById('btnDoQuickPrint').disabled = true;
        document.getElementById('btnDoQuickPrint').style.opacity = '0.5';
    }

    if (barcode) {
        document.getElementById('btnDoQuickPrint').disabled = false;
        document.getElementById('btnDoQuickPrint').style.opacity = '1';
    }

    modal.classList.add('active');
    setTimeout(() => {
        const qInput = document.getElementById('qbQuantity');
        qInput.focus();
        qInput.select();
    }, 100);
}

function closeQuickBarcodeModal() {
    document.getElementById('quickBarcodeModalBackdrop').classList.remove('active');
}

function triggerQuickBarcodePrint() {
    if (!currentQbProduct || !currentQbProduct.barcode) {
        alert("Cannot print: product does not have a barcode.");
        return;
    }
    const qty = parseInt(document.getElementById('qbQuantity').value) || 1;
    if (qty <= 0) {
        alert("Please enter a valid quantity of 1 or more.");
        return;
    }

    const priceVal = parseFloat(currentQbProduct.default_price) || 0;
    const directItem = {
        queue_id: 'direct_' + Date.now(),
        product_id: currentQbProduct.product_id || currentQbProduct.id,
        product_name: currentQbProduct.product_name,
        barcode: currentQbProduct.barcode,
        selling_price: priceVal,
        quantity: qty
    };

    // Build thermal label container with dynamic settings & reparenting to document.body
    buildPrintDom([directItem]);

    // Log audit activity
    logPrintActivity(qty, [directItem]);

    closeQuickBarcodeModal();
    setTimeout(() => {
        window.print();
    }, 150);
}

function buildPrintDom(customList = null) {
    let container = document.getElementById('printLabelContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'printLabelContainer';
        document.body.appendChild(container);
    } else if (container.parentElement !== document.body) {
        document.body.appendChild(container);
    }
    container.innerHTML = '';

    // Guarantee dynamic calculated width, height, and left margin shift are applied
    applyDynamicPrintStyles();

    const sourceList = customList || [];
    if (!sourceList || sourceList.length === 0) return;

    // Flatten items into individual label tokens
    const individualLabels = [];
    sourceList.forEach(item => {
        const count = parseInt(item.quantity) || 1;
        for (let i = 0; i < count; i++) {
            individualLabels.push(item);
        }
    });

    if (individualLabels.length === 0) return;

    const perRow = parseInt(activeBarcodeSettings.labels_per_row) || 2;

    // Group labels per row (1 or 2 per row with blank filler for odd quantities)
    for (let i = 0; i < individualLabels.length; i += perRow) {
        const rowDiv = document.createElement('div');
        rowDiv.className = 'label-row';

        for (let c = 0; c < perRow; c++) {
            const item = individualLabels[i + c];
            if (item) {
                rowDiv.appendChild(createSingleLabelElement(item));
            } else {
                const blankDiv = document.createElement('div');
                blankDiv.className = 'label-blank';
                rowDiv.appendChild(blankDiv);
            }
        }

        container.appendChild(rowDiv);
    }
}

function createSingleLabelElement(item) {
    const el = document.createElement('div');
    el.className = 'label-item';

    const shopNameHtml = (activeBarcodeSettings.show_shop_name !== 0) 
        ? `<div class="label-shop-name">${esc(activeBarcodeSettings.shop_name || 'CURTISSPOS')}</div>` 
        : '';

    const pricePrefix = activeBarcodeSettings.price_prefix || 'Rs.';
    const priceVal = parseFloat(item.selling_price || item.default_price) || 0;
    const priceFormatted = `${pricePrefix} ${priceVal.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
    const priceHtml = (activeBarcodeSettings.show_price !== 0) 
        ? `<div class="label-price">${priceFormatted}</div>` 
        : '';

    // Generate razor-sharp Code 128 SVG barcode with enlarged, bold code text
    let barcodeSvg = '';
    if (window.CurtissCode128) {
        barcodeSvg = CurtissCode128.generateSVG(item.barcode, {
            width: 1.25,
            height: 17,
            fontSize: 13,
            fontWeight: '800',
            quietZone: 6,
            showText: true
        });
    }

    el.innerHTML = `
        <div style="width: 100%; overflow: hidden;">
            ${shopNameHtml}
            <div class="label-product-name">${esc(item.product_name)}</div>
        </div>
        <div class="label-bottom-wrap">
            <div class="label-barcode-wrapper">
                ${barcodeSvg}
            </div>
            <div style="width: 100%; overflow: hidden;">
                ${priceHtml}
            </div>
        </div>
    `;

    return el;
}

/* ══════════════════════════════════════════════════════════════
   Quick GRN – Add Stock Modal & Bidirectional Margin Calc (Rule 5)
══════════════════════════════════════════════════════════════ */
let currentQgProduct = null;
let isMarginCalculating = false;

function openQuickGrnForProduct(item) {
    currentQgProduct = item;
    const modal = document.getElementById('modalAddStockQuickGrn');
    document.getElementById('qgAlert').style.display = 'none';

    document.getElementById('qgProductId').value = item.product_id;
    document.getElementById('qgProdName').textContent = item.product_name;
    document.getElementById('qgBarcode').textContent = item.barcode || '—';
    const curStock = parseFloat(item.available_quantity) || 0;
    document.getElementById('qgCurrentStock').textContent = curStock.toFixed(2);

    // Pre-select supplier with CurtissSearchableSelect sync
    const supSelect = document.getElementById('qgSupplierId');
    if (supSelect) {
        const supVal = item.supplier_id ? String(item.supplier_id) : '';
        if (supVal && item.supplier_name && item.supplier_name !== 'Unassigned') {
            let existingOpt = supSelect.querySelector(`option[value="${supVal}"]`);
            if (!existingOpt) {
                const newOpt = document.createElement('option');
                newOpt.value = supVal;
                newOpt.textContent = item.supplier_name;
                newOpt.setAttribute('data-name', item.supplier_name);
                supSelect.appendChild(newOpt);
                if (supSelect._curtissSelect) supSelect._curtissSelect.refreshOptions();
            }
        }
        if (supSelect._curtissSelect) {
            supSelect._curtissSelect.setValue(supVal);
        } else {
            supSelect.value = supVal;
        }
    }

    // Quantity & Cost & Selling Price
    document.getElementById('qgQuantity').value = '';
    const cost = parseFloat(item.default_cost) || 0;
    const sp = parseFloat(item.default_price) || 0;
    document.getElementById('qgCostPrice').value = cost > 0 ? cost.toFixed(2) : '';
    document.getElementById('qgSellingPrice').value = sp > 0 ? sp.toFixed(2) : '';

    // Calculate initial margin %
    if (cost > 0 && sp > 0) {
        const initialMargin = ((sp - cost) / cost) * 100;
        document.getElementById('qgMargin').value = initialMargin.toFixed(2);
    } else {
        document.getElementById('qgMargin').value = '';
    }

    // Expiry row
    const expiryRow = document.getElementById('qgExpiryRow');
    const expiryInput = document.getElementById('qgExpiryDate');
    if (parseInt(item.has_expiry) === 1) {
        expiryRow.style.display = 'grid';
        expiryInput.required = true;
        expiryInput.value = '';
        document.getElementById('qgBatchNumber').value = '';
    } else {
        expiryRow.style.display = 'none';
        expiryInput.required = false;
    }

    document.getElementById('qgInvoiceNo').value = '';
    document.getElementById('qgNotes').value = '';
    document.getElementById('qgTotalValuation').textContent = 'LKR 0.00';
    document.getElementById('qgLotMatchNotice').style.display = 'none';

    modal.classList.add('active');
    setTimeout(() => {
        const qInput = document.getElementById('qgQuantity');
        qInput.focus();
    }, 100);

    checkLiveLotMatch();
}

function closeQuickGrnModal() {
    const singleModal = document.getElementById('modalAddStockQuickGrn');
    if (singleModal) singleModal.classList.remove('active');
    const bulkModal = document.getElementById('quickGrnModalBackdrop');
    if (bulkModal) bulkModal.classList.remove('active');
}

function closeQuickGrnSingleModal() {
    const singleModal = document.getElementById('modalAddStockQuickGrn');
    if (singleModal) singleModal.classList.remove('active');
}

/* ── Inline Product Lots Expansion System ── */
const expandedProductLots = new Set();
const productLotsCache = {};

// Register all server-rendered lot rows as expanded
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('tr.lot-child-row').forEach(row => {
        const pId = parseInt(row.getAttribute('data-parent-id'));
        if (pId) expandedProductLots.add(pId);
    });
});

function printSingleLotBarcode(lot) {
    if (!lot) return;
    openQuickBarcodeModal({
        product_id: lot.product_id,
        product_name: (lot.product_name || 'Product') + ' (' + (lot.lot_number || ('Lot #' + lot.id)) + ')',
        barcode: lot.lot_number || lot.barcode,
        selling_price: lot.selling_price
    }, Math.max(1, Math.round(parseFloat(lot.remaining_quantity) || 1)));
}

async function toggleProductLots(productId) {
    const parentRow = document.querySelector(`tr.inv-row[data-product-id="${productId}"]`);
    if (!parentRow) return;

    const btnEl = document.getElementById(`btnLotsToggle_${productId}`);
    const nameToggleEl = document.getElementById(`lotsNameToggle_${productId}`);

    if (expandedProductLots.has(productId)) {
        // Collapse
        expandedProductLots.delete(productId);
        if (btnEl) btnEl.classList.remove('expanded');
        if (nameToggleEl) nameToggleEl.classList.remove('expanded');
        const childRows = document.querySelectorAll(`tr.lot-child-row[data-parent-id="${productId}"]`);
        childRows.forEach(r => r.remove());
        return;
    }

    // Expand
    expandedProductLots.add(productId);
    if (btnEl) btnEl.classList.add('expanded');
    if (nameToggleEl) nameToggleEl.classList.add('expanded');

    // Check cache
    let lots = productLotsCache[productId];
    if (!lots) {
        // Show temporary loading row
        const loadingRow = document.createElement('tr');
        loadingRow.className = 'lot-child-row';
        loadingRow.setAttribute('data-parent-id', productId);
        loadingRow.innerHTML = `
            <td colspan="12" style="padding: 12px 20px; background: #f0f7ff; border-left: 4px solid #0284c7; color: #0284c7; font-size: 12px; font-weight: 700;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="animation: spin 1s linear infinite;"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                    <span>Loading active product lots...</span>
                </div>
            </td>
        `;
        parentRow.parentNode.insertBefore(loadingRow, parentRow.nextSibling);

        try {
            const res = await fetch(`inventory_api.php?action=get_product_lots&product_id=${productId}`);
            const json = await res.json();
            loadingRow.remove();
            if (json.success && Array.isArray(json.lots)) {
                lots = json.lots.filter(l => parseFloat(l.remaining_quantity || 0) > 0 && l.status === 'active');
                if (lots.length === 0 && json.lots.length > 0) lots = json.lots;
                productLotsCache[productId] = lots;
            } else {
                lots = [];
            }
        } catch (e) {
            loadingRow.remove();
            console.error('Failed to load lots:', e);
            expandedProductLots.delete(productId);
            if (btnEl) btnEl.classList.remove('expanded');
            if (nameToggleEl) nameToggleEl.classList.remove('expanded');
            return;
        }
    }

    if (!expandedProductLots.has(productId)) return; // User collapsed during fetch

    if (!lots || lots.length < 2) {
        expandedProductLots.delete(productId);
        if (btnEl) btnEl.classList.remove('expanded');
        if (nameToggleEl) nameToggleEl.classList.remove('expanded');
        return;
    }

    let insertAnchor = parentRow;
    lots.forEach((lot) => {
        const lotRow = document.createElement('tr');
        lotRow.className = 'lot-child-row';
        lotRow.setAttribute('data-parent-id', productId);
        lotRow.setAttribute('data-lot-id', lot.id);
        lotRow.style.cssText = 'border-left: 4px solid #0284c7; cursor: pointer;';
        lotRow.onclick = function(e) {
            if (e.target.closest('button') || e.target.closest('input')) return;
            openItemDualDrawer(currentDrawerItem || { product_id: productId, product_name: lot.product_name });
        };

        const costFormatted = parseFloat(lot.cost || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const spFormatted = parseFloat(lot.selling_price || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const qtyFormatted = parseFloat(lot.remaining_quantity || 0).toFixed(2);
        const lotNum = lot.lot_number || `LOT-${lot.id}`;
        const batchInfo = lot.batch_number ? `<span style="font-size: 10px; background: #e2e8f0; color: #334155; padding: 1px 6px; border-radius: 4px; font-weight: 700;">Batch: ${esc(lot.batch_number)}</span>` : '';
        const expInfo = lot.expiry_date ? `<span style="font-size: 10px; background: #fef3c7; color: #92400e; padding: 1px 6px; border-radius: 4px; font-weight: 700;">Exp: ${esc(lot.expiry_date)}</span>` : '';
        const sourceLabel = (lot.source_type || 'GRN').replace(/_/g, ' ');

        lotRow.innerHTML = `
            <!-- Tree symbol -->
            <td class="col-check" style="text-align: right; padding-right: 6px;">
                <span style="color: #0284c7; font-weight: 800; font-size: 14px;">↳</span>
            </td>
            <!-- Barcode (Omitted from lot row) -->
            <td class="col-left" style="color: #94a3b8; font-size: 11.5px;">—</td>
            <!-- Lot Name / Batch Info -->
            <td class="col-left">
                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                    <span style="font-size: 12px; font-weight: 700; color: #1e293b;">↳ Lot #${esc(lotNum)}</span>
                    ${batchInfo}
                    ${expInfo}
                </div>
            </td>
            <!-- Brand -->
            <td class="col-left" style="color: #94a3b8; font-size: 11.5px;">—</td>
            <!-- Category -->
            <td class="col-left" style="color: #94a3b8; font-size: 11.5px;">—</td>
            <!-- Supplier (Omitted from lot row) -->
            <td class="col-left" style="color: #94a3b8; font-size: 11.5px;">—</td>
            <!-- Cost Price -->
            <td class="col-right" style="font-family: ui-monospace, monospace; font-size: 12px; font-weight: 600; color: #64748b;">
                ${costFormatted}
            </td>
            <!-- Selling Price -->
            <td class="col-right" style="font-family: ui-monospace, monospace; font-size: 12px; font-weight: 800; color: #0284c7;">
                ${spFormatted}
            </td>
            <!-- Lot Stock -->
            <td class="col-right" style="font-family: ui-monospace, monospace; font-size: 12px; font-weight: 800; color: #0f172a;">
                ${qtyFormatted}
            </td>
            <!-- Stock Alert -->
            <td class="col-center">
                <span class="stock-badge stock-badge-in" style="height: 22px; min-height: 22px; line-height: 20px; font-size: 10px; padding: 0 8px;">Lot Active</span>
            </td>
            <!-- Status Badge -->
            <td class="col-center">
                <span class="prod-badge-active" style="cursor: default; height: 22px; min-height: 22px; line-height: 20px; font-size: 10.5px; padding: 0 8px;">
                    <span class="dot"></span>Active
                </span>
            </td>
            <!-- Actions (Print button omitted from lot row) -->
            <td class="col-actions" style="text-align: right; color: #cbd5e1;">—</td>
        `;

        insertAnchor.parentNode.insertBefore(lotRow, insertAnchor.nextSibling);
        insertAnchor = lotRow;
    });
}

function handleCostChange() {
    if (isMarginCalculating) return;
    const cost = parseFloat(document.getElementById('qgCostPrice').value) || 0;
    const marginVal = parseFloat(document.getElementById('qgMargin').value);

    if (cost > 0 && !isNaN(marginVal) && marginVal !== 0) {
        isMarginCalculating = true;
        const sp = cost * (1 + (marginVal / 100));
        document.getElementById('qgSellingPrice').value = sp.toFixed(2);
        isMarginCalculating = false;
    } else if (cost > 0) {
        const sp = parseFloat(document.getElementById('qgSellingPrice').value) || 0;
        if (sp > 0) {
            isMarginCalculating = true;
            const calcMargin = ((sp - cost) / cost) * 100;
            document.getElementById('qgMargin').value = calcMargin.toFixed(2);
            isMarginCalculating = false;
        }
    }
    calculateQgTotals();
    checkLiveLotMatch();
}

function handleMarginChange() {
    if (isMarginCalculating) return;
    const cost = parseFloat(document.getElementById('qgCostPrice').value) || 0;
    const marginVal = parseFloat(document.getElementById('qgMargin').value);

    if (cost > 0 && !isNaN(marginVal)) {
        isMarginCalculating = true;
        const sp = cost * (1 + (marginVal / 100));
        document.getElementById('qgSellingPrice').value = sp.toFixed(2);
        isMarginCalculating = false;
    }
    calculateQgTotals();
    checkLiveLotMatch();
}

function handleSellingPriceChange() {
    if (isMarginCalculating) return;
    const cost = parseFloat(document.getElementById('qgCostPrice').value) || 0;
    const sp = parseFloat(document.getElementById('qgSellingPrice').value) || 0;

    if (cost > 0 && sp >= 0) {
        isMarginCalculating = true;
        const calcMargin = ((sp - cost) / cost) * 100;
        document.getElementById('qgMargin').value = calcMargin.toFixed(2);
        isMarginCalculating = false;
    }
    calculateQgTotals();
    checkLiveLotMatch();
}

function calculateQgTotals() {
    const qty = parseFloat(document.getElementById('qgQuantity').value) || 0;
    const cost = parseFloat(document.getElementById('qgCostPrice').value) || 0;
    const total = qty * cost;
    document.getElementById('qgTotalValuation').textContent = 'LKR ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

let lotMatchTimeout = null;
function checkLiveLotMatch() {
    if (!currentQgProduct) return;
    clearTimeout(lotMatchTimeout);
    lotMatchTimeout = setTimeout(async () => {
        const cost = parseFloat(document.getElementById('qgCostPrice').value) || 0;
        const sp = parseFloat(document.getElementById('qgSellingPrice').value) || 0;
        const expiry = document.getElementById('qgExpiryDate').value;
        const batch = document.getElementById('qgBatchNumber') ? document.getElementById('qgBatchNumber').value : '';
        const notice = document.getElementById('qgLotMatchNotice');

        if (cost <= 0 || sp <= 0) {
            notice.style.display = 'none';
            return;
        }

        try {
            const url = `quick_grn_api.php?action=check_lot&product_id=${currentQgProduct.product_id}&cost=${cost}&selling_price=${sp}&expiry_date=${encodeURIComponent(expiry)}&batch_number=${encodeURIComponent(batch)}`;
            const resp = await fetch(url);
            const data = await resp.json();
            if (data.success && data.match) {
                notice.textContent = data.match.message;
                notice.style.display = 'block';
                if (data.match.matches_lot) {
                    notice.style.background = '#f0fdf4';
                    notice.style.color = '#166534';
                    notice.style.borderColor = '#bbf7d0';
                } else {
                    notice.style.background = '#eff6ff';
                    notice.style.color = '#1e40af';
                    notice.style.borderColor = '#bfdbfe';
                }
            }
        } catch(e) {
            console.error(e);
        }
    }, 350);
}

async function handleQuickGrnSubmit(e) {
    e.preventDefault();
    const prodId = currentQgProduct ? currentQgProduct.product_id : parseInt(document.getElementById('qgProductId').value);
    if (!prodId) {
        alert('Please select a valid product.');
        return;
    }

    const supplierId = parseInt(document.getElementById('qgSupplierId').value);
    if (!supplierId) {
        alert('Please select a supplier.');
        return;
    }
    const qty = parseFloat(document.getElementById('qgQuantity').value) || 0;
    if (qty <= 0) {
        alert('Please enter a valid quantity greater than zero.');
        return;
    }
    const cost = parseFloat(document.getElementById('qgCostPrice').value) || 0;
    const sp = parseFloat(document.getElementById('qgSellingPrice').value) || 0;
    const expiry = document.getElementById('qgExpiryDate').value;
    const batch = document.getElementById('qgBatchNumber') ? document.getElementById('qgBatchNumber').value.trim() : '';

    if (currentQgProduct && parseInt(currentQgProduct.has_expiry) === 1 && !expiry) {
        alert('Expiry Date is required for expiry-controlled products.');
        return;
    }

    const submitBtn = document.getElementById('btnSubmitQuickGrn');
    submitBtn.disabled = true;
    const origText = submitBtn.innerHTML;
    submitBtn.innerHTML = 'Saving & Posting...';

    const payload = {
        supplier_id: supplierId,
        supplier_invoice_no: document.getElementById('qgInvoiceNo').value.trim(),
        notes: document.getElementById('qgNotes').value.trim(),
        items: [
            {
                product_id: prodId,
                quantity: qty,
                unit_cost: cost,
                selling_price: sp,
                expiry_date: expiry || null,
                batch_number: batch || null
            }
        ]
    };

    try {
        const resp = await fetch('quick_grn_api.php?action=save_quick_grn', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();

        if (res.success) {
            // Update stock on table row
            const curStock = currentQgProduct ? (parseFloat(currentQgProduct.available_quantity) || 0) : 0;
            const newTotalStock = (curStock + qty).toFixed(2);
            if (currentQgProduct) currentQgProduct.available_quantity = newTotalStock;
            
            const row = document.querySelector(`tr.inv-row[data-product-id="${prodId}"]`);
            if (row) {
                const stockCell = row.querySelector('.col-stock-qty');
                if (stockCell) {
                    stockCell.textContent = parseFloat(newTotalStock).toFixed(2);
                    stockCell.style.color = '#0f172a';
                }
            }

            // Invalidate inline lots cache and refresh if expanded
            delete productLotsCache[prodId];
            if (expandedProductLots.has(prodId)) {
                expandedProductLots.delete(prodId);
                const childRows = document.querySelectorAll(`tr.lot-child-row[data-parent-id="${prodId}"]`);
                childRows.forEach(r => r.remove());
                toggleProductLots(prodId);
            }

            // Update drawer if opened on same product
            if (currentDrawerItem && currentDrawerItem.product_id === prodId) {
                currentDrawerItem.available_quantity = newTotalStock;
                document.getElementById('drawerStockVal').textContent = newTotalStock;
                await reloadDrawerLots(currentDrawerItem.product_id);
            }

            closeQuickGrnModal();
            alert(`Stock received & posted successfully!\nGRN: ${res.grn_number || 'Posted'}\nAdded: ${qty} units`);
        } else {
            const alertBox = document.getElementById('qgAlert');
            alertBox.textContent = res.message || 'Failed to post Quick GRN.';
            alertBox.style.display = 'block';
            alertBox.style.background = '#fef2f2';
            alertBox.style.color = '#dc2626';
            alertBox.style.border = '1px solid #fecaca';
        }
    } catch(err) {
        console.error(err);
        alert('A network or server error occurred.');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = origText;
    }
}

let currentDrawerItem = null;
let isDasSubmitting = false;

async function openItemDualDrawer(item) {
    currentDrawerItem = item;
    toggleDrawerAddStockForm(false);

    document.getElementById('drawerItemTitle').textContent = item.product_name;
    document.getElementById('drawerItemSku').textContent = 'Barcode: ' + (item.barcode || '—');
    
    const qty = parseFloat(item.available_quantity || 0);
    document.getElementById('drawerStockVal').textContent = qty.toFixed(2);

    const badgeBox = document.getElementById('drawerStatusBadge');
    if (qty <= 0) {
        badgeBox.innerHTML = '<span class="stock-badge stock-badge-out">Out of Stock</span>';
    } else if (qty <= parseFloat(item.low_stock_threshold || 0)) {
        badgeBox.innerHTML = '<span class="stock-badge stock-badge-low">Low Stock</span>';
    } else {
        badgeBox.innerHTML = '<span class="stock-badge stock-badge-in">In Stock</span>';
    }

    document.getElementById('drawerCostVal').textContent = parseFloat(item.default_cost || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('drawerPriceVal').textContent = parseFloat(item.default_price || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('drawerBarcode').textContent = item.barcode || '—';
    document.getElementById('drawerBrand').textContent = item.brand_name || 'Unassigned';
    document.getElementById('drawerCategory').textContent = item.category_name || 'Uncategorized';
    document.getElementById('drawerSupplier').textContent = item.supplier_name || 'Unassigned';
    document.getElementById('drawerThreshold').textContent = parseFloat(item.low_stock_threshold || 10).toFixed(2);
    document.getElementById('drawerLotsCount').textContent = (item.active_lots_count || 0) + ' Active Lots';

    // Update Drawer Action buttons
    const btnEdit = document.getElementById('drawerBtnEdit');
    if (btnEdit) {
        btnEdit.href = 'product_edit.php?id=' + item.product_id;
    }
    const btnLedger = document.getElementById('drawerBtnLedger');
    if (btnLedger) {
        btnLedger.href = 'inventory_ledger.php?product_id=' + item.product_id;
    }
    const btnDelete = document.getElementById('drawerBtnDelete');
    if (btnDelete) {
        <?php if ($isDeletedView): ?>
            btnDelete.textContent = 'Restore Product';
            btnDelete.className = 'inv-btn';
            btnDelete.style.cssText = 'flex: 1; justify-content: center; height: 34px; background: #f0fdf4; border: 1px solid #86efac; color: #16a34a;';
        <?php else: ?>
            btnDelete.textContent = 'Delete Product';
            btnDelete.className = 'inv-btn inv-btn-trash';
            btnDelete.style.cssText = 'flex: 1; justify-content: center; height: 34px;';
        <?php endif; ?>
    }

    document.getElementById('invDrawerBackdrop').classList.add('active');
    await reloadDrawerLots(item.product_id);
}

function drawerToggleCurrentStatus() {
    if (currentDrawerItem && currentDrawerItem.product_id) {
        toggleProductStatus(currentDrawerItem.product_id);
    }
}

function drawerDeleteCurrentProduct() {
    if (currentDrawerItem && currentDrawerItem.product_id) {
        <?php if ($isDeletedView): ?>
            restoreProduct(currentDrawerItem.product_id);
        <?php else: ?>
            deleteProduct(currentDrawerItem.product_id);
        <?php endif; ?>
    }
}

async function reloadDrawerLots(productId) {
    const lotsContainer = document.getElementById('lotsPaneContainer');
    if (!lotsContainer) return;

    lotsContainer.innerHTML = `
        <div style="text-align: center; color: #64748b; padding: 48px 0;">
            <div style="font-size: 0.85rem; font-weight: 600;">Loading lot cards...</div>
        </div>
    `;

    try {
        const res = await fetch(`inventory_api.php?action=get_product_lots&product_id=${productId}`);
        const data = await res.json();
        
        if (!data.success || !data.lots || data.lots.length === 0) {
            lotsContainer.innerHTML = `
                <div style="text-align: center; color: #94a3b8; padding: 60px 16px;">
                    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" style="margin-bottom: 8px;"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                    <div style="font-weight: 700; color: #475569; font-size: 0.9rem;">No Price Lots Found</div>
                    <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 4px;">No price or cost lots recorded for this product.</div>
                </div>
            `;
            const lotsCountEl = document.getElementById('drawerLotsCount');
            if (lotsCountEl) lotsCountEl.textContent = '0 Active Lots';
            return;
        }

        const activeCount = data.lots.filter(l => parseFloat(l.remaining_quantity || 0) > 0 && l.status === 'active').length;
        const lotsCountEl = document.getElementById('drawerLotsCount');
        if (lotsCountEl) lotsCountEl.textContent = activeCount + ' Active Lots';

        lotsContainer.innerHTML = data.lots.map(l => {
            const rem = parseFloat(l.remaining_quantity || 0);
            const init = parseFloat(l.initial_quantity || 0);
            const isLotActive = rem > 0 && l.status === 'active';
            const cost = parseFloat(l.cost || 0);
            const price = parseFloat(l.selling_price || 0);
            const isPromo = Boolean(l.is_promotional && parseInt(l.is_promotional) === 1);

            return `
                <div style="background: ${isLotActive ? '#ffffff' : '#f8fafc'}; border: 1px solid ${isLotActive ? '#cbd5e1' : '#e2e8f0'}; border-radius: 12px; padding: 12px; box-shadow: ${isLotActive ? '0 2px 8px rgba(0,0,0,0.04)' : 'none'}; opacity: ${isLotActive ? '1' : '0.6'};">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span style="font-family: ui-monospace, monospace; font-size: 0.78rem; font-weight: 800; color: #0f172a;">${esc(l.lot_number || 'LOT #' + l.id)}</span>
                        <div style="display: flex; gap: 4px; align-items: center;">
                            ${isPromo ? '<span style="background: #fdf2f8; color: #be185d; border: 1px solid #fbcfe8; font-size: 9.5px; font-weight: 800; padding: 1px 6px; border-radius: 999px;">PROMO</span>' : ''}
                            <span class="stock-badge ${isLotActive ? 'stock-badge-in' : 'stock-badge-out'}" style="height: 22px; min-height: 22px; line-height: 20px; font-size: 10px; padding: 0 8px;">
                                ${isLotActive ? 'Sellable' : 'Depleted'}
                            </span>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 6px; margin: 8px 0; background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 8px; padding: 8px;">
                        <div>
                            <span style="font-size: 0.62rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Remaining</span>
                            <div style="font-size: 0.85rem; font-weight: 800; color: #0f172a; font-family: monospace;">${rem.toFixed(2)}</div>
                        </div>
                        <div>
                            <span style="font-size: 0.62rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Unit Cost</span>
                            <div style="font-size: 0.85rem; font-weight: 800; color: #475569; font-family: monospace;">${cost.toFixed(2)}</div>
                        </div>
                        <div>
                            <span style="font-size: 0.62rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Unit Price</span>
                            <div style="font-size: 0.85rem; font-weight: 800; color: #0f766e; font-family: monospace;">${price.toFixed(2)}</div>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 0.72rem; color: #64748b;">
                        <span>Batch: <strong style="color: #334155;">${esc(l.batch_number || '—')}</strong></span>
                        <span>Exp: <strong style="color: ${l.expiry_date ? '#b91c1c' : '#334155'};">${esc(l.expiry_date || 'N/A')}</strong></span>
                    </div>
                </div>
            `;
        }).join('');
    } catch (err) {
        console.error('Failed to load lot cards:', err);
        lotsContainer.innerHTML = '<div style="color: #dc2626; text-align: center; padding: 30px 0; font-size: 0.82rem;">Failed to load lot cards.</div>';
    }
}

function closeItemDualDrawer() {
    document.getElementById('invDrawerBackdrop').classList.remove('active');
    toggleDrawerAddStockForm(false);
}

function toggleDrawerAddStockForm(forceShow = null) {
    const card = document.getElementById('drawerAddStockCard');
    const btn = document.getElementById('btnDrawerAddStockToggle');
    if (!card) return;

    const isVisible = card.style.display !== 'none';
    const nextState = (forceShow !== null) ? forceShow : !isVisible;

    if (nextState && currentDrawerItem) {
        document.getElementById('das_product_id').value = currentDrawerItem.product_id;
        document.getElementById('das_quantity').value = '';
        document.getElementById('das_cost').value = parseFloat(currentDrawerItem.default_cost || 0).toFixed(2);
        document.getElementById('das_selling_price').value = parseFloat(currentDrawerItem.default_price || 0).toFixed(2);
        document.getElementById('das_invoice_no').value = '';
        document.getElementById('das_notes').value = '';

        const dasSup = document.getElementById('das_supplier_id');
        if (dasSup) {
            const dVal = currentDrawerItem.supplier_id ? String(currentDrawerItem.supplier_id) : '';
            if (dasSup._curtissSelect) {
                dasSup._curtissSelect.setValue(dVal);
            } else {
                dasSup.value = dVal;
            }
        }

        const alertBox = document.getElementById('dasAlert');
        if (alertBox) alertBox.style.display = 'none';

        card.style.display = 'block';
        if (btn) btn.style.display = 'none';
        setTimeout(() => document.getElementById('das_quantity').focus(), 80);
    } else {
        card.style.display = 'none';
        if (btn) btn.style.display = 'flex';
    }
}

async function submitDrawerAddStock(e) {
    e.preventDefault();
    if (isDasSubmitting || !currentDrawerItem) return false;

    const supplierId = parseInt(document.getElementById('das_supplier_id').value);
    const qty = parseFloat(document.getElementById('das_quantity').value);
    const cost = parseFloat(document.getElementById('das_cost').value);
    const sellingPrice = parseFloat(document.getElementById('das_selling_price').value);
    const invoiceNo = document.getElementById('das_invoice_no').value.trim();
    const notes = document.getElementById('das_notes').value.trim();

    const alertBox = document.getElementById('dasAlert');
    if (!supplierId) {
        showDasAlert('Please select a supplier.', 'danger');
        return false;
    }
    if (isNaN(qty) || qty <= 0) {
        showDasAlert('Quantity must be greater than 0.', 'danger');
        return false;
    }

    isDasSubmitting = true;
    const btn = document.getElementById('btnDasSubmit');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span style="display:inline-block; width:12px; height:12px; border:2px solid #fff; border-top-color:transparent; border-radius:50%; animation:spin 0.6s linear infinite; margin-right:6px;"></span>Posting GRN...';

    const payload = {
        supplier_id: supplierId,
        supplier_invoice_no: invoiceNo,
        received_date: new Date().toISOString().slice(0, 10),
        notes: notes || 'Quick GRN from Item Drawer for ' + currentDrawerItem.product_name,
        is_posted: true,
        items: [{
            product_id: currentDrawerItem.product_id,
            quantity: qty,
            unit_cost: cost,
            selling_price: sellingPrice,
            expiry_date: null,
            batch_number: null
        }]
    };

    try {
        const resp = await fetch('quick_grn_api.php?action=save_quick_grn', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();

        if (res.success) {
            showDasAlert('Stock received & posted successfully! GRN: ' + (res.grn_number || 'Posted'), 'success');
            
            // Reload updated lots
            await reloadDrawerLots(currentDrawerItem.product_id);

            // Update Drawer and Table stock numbers
            const newQty = (parseFloat(currentDrawerItem.available_quantity || 0) + qty).toFixed(2);
            currentDrawerItem.available_quantity = newQty;
            document.getElementById('drawerStockVal').textContent = newQty;

            const tableRow = document.querySelector(`tr.inv-row[data-product-id="${currentDrawerItem.product_id}"]`);
            if (tableRow) {
                const stockCell = tableRow.querySelector('.col-stock-qty');
                if (stockCell) stockCell.textContent = parseFloat(newQty).toFixed(2);
            }

            setTimeout(() => {
                toggleDrawerAddStockForm(false);
            }, 1200);
        } else {
            showDasAlert(res.message || 'Failed to post GRN.', 'danger');
        }
    } catch (err) {
        console.error('Quick GRN submission error:', err);
        showDasAlert('Server error occurred while posting GRN.', 'danger');
    } finally {
        isDasSubmitting = false;
        btn.disabled = false;
        btn.innerHTML = originalText;
    }

    return false;
}

function showDasAlert(msg, type) {
    const box = document.getElementById('dasAlert');
    if (!box) return;
    box.textContent = msg;
    box.style.display = 'block';
    if (type === 'success') {
        box.style.background = '#f0fdf4';
        box.style.border = '1px solid #bbf7d0';
        box.style.color = '#166534';
    } else {
        box.style.background = '#fef2f2';
        box.style.border = '1px solid #fecaca';
        box.style.color = '#dc2626';
    }
}

/* ── Multi-Item Quick GRN Modal ── */
let quickGrnCart = [];
let allCatalogProducts = <?= json_encode($products ?? []) ?>;

function openQuickGrnModal() {
    document.getElementById('quickGrnModalBackdrop').classList.add('active');
    setTimeout(() => {
        const sup = document.getElementById('qg_supplier_id');
        if (sup) sup.focus();
    }, 150);
}

function closeQuickGrnBulkModal() {
    const bulkModal = document.getElementById('quickGrnModalBackdrop');
    if (bulkModal) bulkModal.classList.remove('active');
}

function resetQuickGrnForm() {
    quickGrnCart = [];
    renderQuickGrnItems();
    document.getElementById('qg_invoice_no').value = '';
    document.getElementById('qg_due_date').value = '';
    document.getElementById('qg_notes').value = '';
    document.getElementById('qg_product_search').value = '';
    const alertBox = document.getElementById('quickGrnAlert');
    if (alertBox) alertBox.style.display = 'none';
}

function initQuickGrnProductSearch() {
    const searchInput = document.getElementById('qg_product_search');
    const resultsBox = document.getElementById('qg_search_results');
    if (!searchInput || !resultsBox) return;

    searchInput.addEventListener('input', () => {
        const q = searchInput.value.toLowerCase().trim();
        if (!q) {
            resultsBox.style.display = 'none';
            return;
        }

        const matches = allCatalogProducts.filter(p => {
            return (p.name && p.name.toLowerCase().includes(q)) ||
                   (p.barcode && p.barcode.toLowerCase().includes(q)) ||
                   (p.sku && p.sku.toLowerCase().includes(q));
        }).slice(0, 10);

        if (matches.length === 0) {
            resultsBox.innerHTML = '<div style="padding: 10px 14px; font-size: 12px; color: #94a3b8;">No matching catalog products found</div>';
            resultsBox.style.display = 'block';
            return;
        }

        resultsBox.innerHTML = matches.map(p => `
            <div onclick="addQuickGrnItem(${p.id})" style="padding: 8px 12px; border-bottom: 1px solid #f1f5f9; cursor: pointer; display: flex; justify-content: space-between; align-items: center;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                <div>
                    <div style="font-size: 12.5px; font-weight: 700; color: #0f172a;">${esc(p.name)}</div>
                    <span style="font-size: 11px; color: #64748b; font-family: monospace;">${esc(p.barcode || p.sku)}</span>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 12px; font-weight: 800; color: #0f766e;">${parseFloat(p.selling_price || 0).toFixed(2)}</div>
                    <span style="font-size: 10px; color: #94a3b8;">Cost: ${parseFloat(p.cost || 0).toFixed(2)}</span>
                </div>
            </div>
        `).join('');
        resultsBox.style.display = 'block';
    });

    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const firstResult = resultsBox.querySelector('[onclick]');
            if (firstResult) {
                firstResult.click();
            }
        }
    });

    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) {
            resultsBox.style.display = 'none';
        }
    });
}

function addQuickGrnItem(productId) {
    const prod = allCatalogProducts.find(p => parseInt(p.id) === parseInt(productId));
    if (!prod) return;

    const existing = quickGrnCart.find(it => parseInt(it.product_id) === parseInt(productId));
    if (existing) {
        existing.quantity += 1;
    } else {
        quickGrnCart.push({
            product_id: parseInt(prod.id),
            name: prod.name,
            barcode: prod.barcode || prod.sku,
            quantity: 1,
            cost: parseFloat(prod.cost || 0),
            selling_price: parseFloat(prod.selling_price || 0),
            expiry_date: '',
            batch_number: ''
        });
    }

    document.getElementById('qg_product_search').value = '';
    document.getElementById('qg_search_results').style.display = 'none';
    renderQuickGrnItems();

    setTimeout(() => {
        const rows = document.querySelectorAll('#qg_items_body tr');
        const lastRow = rows[rows.length - 1];
        if (lastRow) {
            const qtyInput = lastRow.querySelector('.qg-qty-input');
            if (qtyInput) {
                qtyInput.focus();
                qtyInput.select();
            }
        }
    }, 50);
}

function renderQuickGrnItems() {
    const tbody = document.getElementById('qg_items_body');
    if (!tbody) return;

    if (quickGrnCart.length === 0) {
        tbody.innerHTML = `
            <tr id="qg_empty_row">
                <td colspan="8" style="text-align: center; padding: 36px 16px; color: #94a3b8; font-weight: 600;">
                    No products added yet. Use the search bar above or scan a barcode to add items.
                </td>
            </tr>
        `;
        updateQuickGrnSummary();
        return;
    }

    tbody.innerHTML = quickGrnCart.map((it, idx) => {
        const sub = (it.quantity * it.cost).toFixed(2);
        return `
            <tr>
                <td style="text-align: center; font-weight: 700; color: #64748b; font-size: 11px;">${idx + 1}</td>
                <td class="col-left">
                    <div style="font-weight: 700; color: #0f172a; font-size: 12px;">${esc(it.name)}</div>
                    <span style="font-family: monospace; font-size: 10px; color: #64748b;">${esc(it.barcode)}</span>
                </td>
                <td style="text-align: right;">
                    <input type="number" step="0.01" min="0.01" value="${it.quantity}" class="inv-input qg-qty-input" style="height: 30px; text-align: right; width: 80px;" onchange="updateQgItem(${idx}, 'quantity', this.value)">
                </td>
                <td style="text-align: right;">
                    <input type="number" step="0.01" min="0" value="${it.cost.toFixed(2)}" class="inv-input" style="height: 30px; text-align: right; width: 95px;" onchange="updateQgItem(${idx}, 'cost', this.value)">
                </td>
                <td style="text-align: right;">
                    <input type="number" step="0.01" min="0" value="${it.selling_price.toFixed(2)}" class="inv-input" style="height: 30px; text-align: right; width: 95px;" onchange="updateQgItem(${idx}, 'selling_price', this.value)">
                </td>
                <td style="text-align: right; font-family: monospace; font-weight: 800; color: #0f172a;">
                    ${sub}
                </td>
                <td style="text-align: center;">
                    <input type="date" value="${it.expiry_date}" class="inv-input" style="height: 30px; font-size: 11px; width: 115px; padding: 0 4px;" onchange="updateQgItem(${idx}, 'expiry_date', this.value)">
                </td>
                <td style="text-align: center;">
                    <button type="button" onclick="removeQgItem(${idx})" style="background: none; border: none; color: #dc2626; font-size: 1.1rem; cursor: pointer; padding: 2px 6px;">&times;</button>
                </td>
            </tr>
        `;
    }).join('');

    updateQuickGrnSummary();
}

function updateQgItem(index, field, value) {
    if (!quickGrnCart[index]) return;
    if (field === 'quantity') {
        quickGrnCart[index].quantity = Math.max(0.01, parseFloat(value) || 0.01);
    } else if (field === 'cost') {
        quickGrnCart[index].cost = Math.max(0, parseFloat(value) || 0);
    } else if (field === 'selling_price') {
        quickGrnCart[index].selling_price = Math.max(0, parseFloat(value) || 0);
    } else if (field === 'expiry_date') {
        quickGrnCart[index].expiry_date = value;
    }
    renderQuickGrnItems();
}

function removeQgItem(index) {
    quickGrnCart.splice(index, 1);
    renderQuickGrnItems();
}

function updateQuickGrnSummary() {
    const totalQty = quickGrnCart.reduce((acc, it) => acc + (parseFloat(it.quantity) || 0), 0);
    const totalCost = quickGrnCart.reduce((acc, it) => acc + ((parseFloat(it.quantity) || 0) * (parseFloat(it.cost) || 0)), 0);

    const itemsCountEl = document.getElementById('qg_summary_items_count');
    if (itemsCountEl) itemsCountEl.textContent = quickGrnCart.length + ' items';

    const totalQtyEl = document.getElementById('qg_summary_total_qty');
    if (totalQtyEl) totalQtyEl.textContent = totalQty.toFixed(2);

    const totalCostEl = document.getElementById('qg_summary_total_cost');
    if (totalCostEl) totalCostEl.textContent = totalCost.toLocaleString('en-US', {minimumFractionDigits: 2});
}

let isQgSubmitting = false;
async function submitQuickGrn(isPosted) {
    if (isQgSubmitting) return;

    const supplierId = parseInt(document.getElementById('qg_supplier_id').value);
    if (!supplierId) {
        showQgAlert('Please select a supplier.', 'danger');
        return;
    }
    if (quickGrnCart.length === 0) {
        showQgAlert('Please add at least one product item to the GRN.', 'danger');
        return;
    }

    isQgSubmitting = true;
    const btn = isPosted ? document.getElementById('btnQuickGrnSubmit') : document.getElementById('btnQuickGrnDraft');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span style="display:inline-block; width:12px; height:12px; border:2px solid #fff; border-top-color:transparent; border-radius:50%; animation:spin 0.6s linear infinite; margin-right:6px;"></span>Saving...';

    const payload = {
        supplier_id: supplierId,
        supplier_invoice_no: document.getElementById('qg_invoice_no').value.trim(),
        received_date: document.getElementById('qg_received_date').value,
        due_date: document.getElementById('qg_due_date').value || null,
        notes: document.getElementById('qg_notes').value.trim(),
        post_immediately: isPosted,
        items: quickGrnCart.map(it => ({
            product_id: it.product_id,
            quantity: it.quantity,
            unit_cost: it.cost,
            selling_price: it.selling_price,
            expiry_date: it.expiry_date || null,
            batch_number: it.batch_number || null
        }))
    };

    try {
        const resp = await fetch('quick_grn_api.php?action=save_quick_grn', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();

        if (res.success) {
            showQgAlert('Quick GRN saved & posted successfully! Redirecting...', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showQgAlert(res.message || 'Failed to save Quick GRN.', 'danger');
            isQgSubmitting = false;
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (err) {
        console.error('Quick GRN submission error:', err);
        showQgAlert('Server error occurred while saving Quick GRN.', 'danger');
        isQgSubmitting = false;
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

function showQgAlert(msg, type) {
    const box = document.getElementById('quickGrnAlert');
    if (!box) return;
    box.textContent = msg;
    box.style.display = 'block';
    if (type === 'success') {
        box.style.background = '#f0fdf4';
        box.style.border = '1px solid #bbf7d0';
        box.style.color = '#166534';
    } else {
        box.style.background = '#fef2f2';
        box.style.border = '1px solid #fecaca';
        box.style.color = '#dc2626';
    }
}
</script>
