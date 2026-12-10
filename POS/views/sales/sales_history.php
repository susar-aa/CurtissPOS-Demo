<?php
/**
 * Curtiss POS - Sales History Master View
 * Adheres strictly to Curtiss Fixed Viewport, Sticky Header, Zebra Striping, and Drawer Details.
 */

$hasActiveFilters = !empty($filters['status']) || !empty($filters['date_preset']) || !empty($filters['search']);
?>
<link rel="stylesheet" href="assets/css/curtiss_select.css">

<!-- Floating Top-Right Action Controls -->
<div id="curtiss-floating-header-right" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px;">
    <?php if (Auth::hasPermission('sales.export') || Auth::hasPermission('sales.view')): ?>
    <button type="button" class="prod-btn prod-btn-ghost" onclick="startExportCSV(event)">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Export CSV
    </button>
    <?php endif; ?>
    <?php if (Auth::hasPermission('pos.access')): ?>
    <a href="pos" class="prod-btn prod-btn-primary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 8h12M6 12h8M6 16h4"/></svg>
        POS Terminal
    </a>
    <?php endif; ?>
</div>

<style>
/* ── Fixed Viewport Layout & Internal Table Scroll ── */
.sales-container {
    width: 100%;
    max-width: 100%;
    height: calc(100vh - 110px);
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
    overflow: hidden;
    padding-bottom: 8px;
}

.inv-header {
    flex-shrink: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 0.85rem;
}

.inv-title {
    font-size: 1.35rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.025em;
    line-height: 1.2;
    margin: 0;
}

/* ── Button Styles ── */
.prod-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.18s ease;
    white-space: nowrap;
    font-family: inherit;
}
.prod-btn-ghost {
    background: rgba(255,255,255,0.92);
    border-color: rgba(226,232,240,0.9);
    color: #0f172a;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    backdrop-filter: blur(8px);
}
.prod-btn-ghost:hover {
    background: #ffffff;
    border-color: #cbd5e1;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
.prod-btn-primary {
    background: #0f172a;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(15,23,42,0.25);
}
.prod-btn-primary:hover {
    background: #1e293b;
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(15,23,42,0.35);
}

/* ── Table Panel & Scroll ── */
.prod-table-panel {
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(226, 232, 240, 0.9);
    border-radius: 14px;
    box-shadow: 0 10px 30px -5px rgba(0,0,0,0.05);
    overflow: hidden;
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
}
.prod-table-scroll {
    overflow-y: auto;
    overflow-x: auto;
    flex: 1;
    min-height: 0;
}
.prod-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.83rem;
    text-align: left;
}
.prod-table th {
    background: #f8fafc;
    padding: 10px 14px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: #64748b;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
    position: sticky;
    top: 0;
    z-index: 10;
    text-align: left;
}
.prod-table td {
    height: 48px;
    padding: 0 14px;
    font-size: 12.5px;
    color: #1e293b;
    vertical-align: middle;
    box-sizing: border-box;
    border-bottom: 1px solid #f1f5f9;
    text-align: left;
}

/* Column Alignment Rules */
.prod-table .col-right {
    text-align: right !important;
}
.prod-table .col-center {
    text-align: center !important;
}

/* ── Alternating Zebra Striping ── */
.prod-table tbody tr {
    height: 48px;
    min-height: 48px;
    transition: background 0.15s ease;
}
.prod-table tbody tr:nth-child(even) { 
    background: rgba(248, 250, 252, 0.57); 
}
.prod-table tbody tr:nth-child(odd) { 
    background: #ffffff; 
}
.prod-table tbody tr:hover { 
    background: #f1f5f9 !important; 
}

/* ── Status Badges ── */
.prod-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    padding: 0 12px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 700;
    box-sizing: border-box;
}
.prod-badge .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.prod-badge-active {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}
.prod-badge-active .dot { background: #16a34a; }

.prod-badge-warning {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
}
.prod-badge-warning .dot { background: #f59e0b; }

.prod-badge-danger {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}
.prod-badge-danger .dot { background: #dc2626; }

.prod-badge-info {
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
}
.prod-badge-info .dot { background: #0284c7; }

/* In-cell Action Button */
.prod-act-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 700;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
    box-sizing: border-box;
}
.prod-act-btn:hover {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
}
.prod-act-edit {
    color: #0369a1;
    background: #f0f9ff;
    border-color: #bae6fd;
}
.prod-act-edit:hover {
    background: #0284c7;
    color: #ffffff;
    border-color: #0284c7;
}
.prod-act-delete {
    color: #dc2626 !important;
    background: #fef2f2 !important;
    border-color: #fca5a5 !important;
}
.prod-act-delete:hover {
    background: #dc2626 !important;
    color: #ffffff !important;
    border-color: #dc2626 !important;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* ── Modal Backdrop & Card ── */
.curtiss-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(6px);
    z-index: 9600;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    box-sizing: border-box;
}
.curtiss-modal-backdrop.active { display: flex; }
.curtiss-modal-card {
    background: #ffffff;
    width: 100%;
    max-width: 580px;
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.22);
    border: 1px solid #e2e8f0;
    box-sizing: border-box;
}

/* Payment Preset Switcher */
.pay-preset-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    cursor: pointer;
    transition: all 0.15s ease;
}
.pay-preset-btn:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
}
.pay-preset-btn.active {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
}

/* ── Inline Filters (Height: 34px) ── */
.filter-select {
    height: 34px !important;
    min-height: 34px !important;
    padding: 0 14px !important;
    border-radius: 999px !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    border: 1px solid #cbd5e1 !important;
    background: #ffffff !important;
    color: #0f172a !important;
    cursor: pointer;
    outline: none;
}

/* ── Table Footer & Pagination ── */
.table-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px;
    border-top: 1px solid #e2e8f0;
    background: #ffffff;
    flex-shrink: 0;
}
.pagination-controls {
    display: flex;
    align-items: center;
    gap: 6px;
}
.page-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 8px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 700;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
}
.page-btn:hover:not(.disabled) {
    background: #f1f5f9;
    border-color: #94a3b8;
}
.page-btn.active {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
}
.page-btn.disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

/* ── Slide-in Drawer ── */
.drawer-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(4px);
    z-index: 2000;
}
.drawer-panel {
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    max-width: 540px;
    background: #ffffff;
    box-shadow: -10px 0 30px rgba(0,0,0,0.15);
    z-index: 2001;
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.drawer-open .drawer-backdrop { display: block; }
.drawer-open .drawer-panel { transform: translateX(0); }
</style>

<div class="sales-container">
    <!-- Main Headline & Top-Right Inline Filters -->
    <div class="inv-header">
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></div>
            <h1 class="inv-title">Sales History</h1>
        </div>

        <!-- Inline Filter Controls Above Table Right Corner (Height: 34px) -->
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <!-- Date Preset Filter -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Date:</span>
                <select id="filterDatePreset" class="filter-select" onchange="applySalesFilters()">
                    <option value="" <?= empty($filters['date_preset']) ? 'selected' : '' ?>>All Time</option>
                    <option value="today" <?= ($filters['date_preset'] === 'today') ? 'selected' : '' ?>>Today</option>
                    <option value="yesterday" <?= ($filters['date_preset'] === 'yesterday') ? 'selected' : '' ?>>Yesterday</option>
                    <option value="week" <?= ($filters['date_preset'] === 'week') ? 'selected' : '' ?>>Last 7 Days</option>
                    <option value="month" <?= ($filters['date_preset'] === 'month') ? 'selected' : '' ?>>This Month</option>
                </select>
            </div>

            <!-- Status Filter -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Status:</span>
                <select id="filterStatus" class="filter-select" onchange="applySalesFilters()">
                    <option value="" <?= empty($filters['status']) ? 'selected' : '' ?>>All Statuses</option>
                    <option value="completed" <?= ($filters['status'] === 'completed') ? 'selected' : '' ?>>Completed</option>
                    <option value="held" <?= ($filters['status'] === 'held') ? 'selected' : '' ?>>Held</option>
                    <option value="cancelled" <?= ($filters['status'] === 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <?php if ($hasActiveFilters): ?>
            <button type="button" onclick="clearSalesFilters()" class="prod-btn prod-btn-ghost" style="height: 34px; padding: 0 12px; font-size: 11px; color: #dc2626; border-color: #fecaca; background: #fef2f2;">
                ✕ Reset
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Data Table Panel with Internal Scroll & Sticky Header -->
    <div class="prod-table-panel">
        <div class="prod-table-scroll">
            <table class="prod-table" id="salesTable">
                <thead>
                    <tr>
                        <th class="col-center" style="width: 50px;">#</th>
                        <th style="width: 100px;">Invoice #</th>
                        <th style="width: 150px;">Date & Time</th>
                        <th>Customer</th>
                        <th>Cashier</th>
                        <th>Payment Method</th>
                        <th class="col-center" style="width: 80px;">Items</th>
                        <th class="col-right" style="width: 120px;">Subtotal (LKR)</th>
                        <th class="col-right" style="width: 110px;">Discount (LKR)</th>
                        <th class="col-right" style="width: 130px;">Total (LKR)</th>
                        <th class="col-center" style="width: 110px;">Status</th>
                        <th class="col-right" style="width: 200px;">Action</th>
                    </tr>
                </thead>
                <tbody id="salesTableBody">
                    <?php if (empty($sales)): ?>
                    <tr>
                        <td colspan="12" style="text-align: center; padding: 48px 16px; color: #94a3b8;">
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.8"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 8h12M6 12h8M6 16h4"/></svg>
                                <span style="font-size: 0.88rem; font-weight: 700; color: #64748b;">No sales transactions found.</span>
                                <span style="font-size: 0.75rem; color: #94a3b8;">Sales processed via the POS Billing Terminal will appear here automatically.</span>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($sales as $idx => $s): ?>
                    <tr class="sales-row" onclick="viewSaleDetails(<?= (int)$s['id'] ?>)" style="cursor: pointer;" title="Click row to view full receipt breakdown">
                        <td class="col-center" style="color: #64748b; font-size: 0.76rem; font-weight: 700;">
                            <?= ($page - 1) * $limit + $idx + 1 ?>
                        </td>
                        <td>
                            <span style="font-weight: 800; color: #0f172a; font-family: monospace; font-size: 0.88rem;">
                                #<?= htmlspecialchars($s['invoice_no']) ?>
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #0f172a; font-size: 0.78rem;">
                                <?= date('Y-m-d', strtotime($s['created_at'])) ?>
                            </div>
                            <div style="font-size: 0.70rem; color: #64748b;">
                                <?= date('h:i A', strtotime($s['created_at'])) ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.82rem;">
                                <?= htmlspecialchars($s['customer_name']) ?>
                            </div>
                            <?php if (!empty($s['customer_phone'])): ?>
                            <div style="font-size: 0.70rem; color: #64748b; font-family: monospace;">
                                <?= htmlspecialchars($s['customer_phone']) ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #334155; font-size: 0.80rem;">
                                <?= htmlspecialchars($s['cashier_name']) ?>
                            </div>
                            <div style="font-size: 0.70rem; color: #94a3b8;">
                                <?= htmlspecialchars($s['branch_name']) ?>
                            </div>
                        </td>
                        <td>
                            <span style="display: inline-block; padding: 2px 8px; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.72rem; font-weight: 700; color: #334155;">
                                <?= htmlspecialchars($s['payment_methods'] ?? 'Cash') ?>
                            </span>
                        </td>
                        <td class="col-center">
                            <span style="font-weight: 800; font-family: monospace; color: #0f172a; font-size: 0.82rem;">
                                <?= (float)$s['total_items'] ?>
                            </span>
                        </td>
                        <td class="col-right" style="font-family: monospace; font-weight: 700; color: #334155;">
                            <?= number_format((float)$s['subtotal'], 2) ?>
                        </td>
                        <td class="col-right" style="font-family: monospace; font-weight: 700; color: <?= ((float)$s['discount_amount'] > 0) ? '#dc2626' : '#94a3b8' ?>;">
                            <?= number_format((float)$s['discount_amount'], 2) ?>
                        </td>
                        <td class="col-right" style="font-family: monospace; font-weight: 800; color: #0f172a; font-size: 0.88rem;">
                            <?= number_format((float)$s['total_amount'], 2) ?>
                        </td>
                        <td class="col-center">
                            <?php if ($s['status'] === 'completed'): ?>
                                <span class="prod-badge prod-badge-active"><span class="dot"></span>Completed</span>
                            <?php elseif ($s['status'] === 'held'): ?>
                                <span class="prod-badge prod-badge-warning"><span class="dot"></span>Held</span>
                            <?php elseif ($s['status'] === 'cancelled'): ?>
                                <span class="prod-badge prod-badge-danger"><span class="dot"></span>Cancelled</span>
                            <?php else: ?>
                                <span class="prod-badge prod-badge-info"><span class="dot"></span><?= htmlspecialchars(ucfirst($s['status'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="col-right" style="white-space: nowrap;">
                            <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                <button type="button" class="prod-act-btn" onclick="event.stopPropagation(); printReceipt(<?= (int)$s['id'] ?>);" title="Reprint Receipt">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                    Print
                                </button>
                                <?php if ($canEdit && $s['status'] === 'completed'): ?>
                                <button type="button" class="prod-act-btn prod-act-edit" onclick="event.stopPropagation(); openEditSaleModal(<?= (int)$s['id'] ?>, '<?= htmlspecialchars($s['invoice_no'], ENT_QUOTES) ?>', <?= (float)$s['total_amount'] ?>);" title="Edit Invoice Details & Payment Method">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    Edit
                                </button>
                                <?php endif; ?>
                                <?php if ($canDelete && $s['status'] === 'completed'): ?>
                                <button type="button" class="prod-act-btn prod-act-delete" onclick="event.stopPropagation(); openDeleteSaleModal(<?= (int)$s['id'] ?>, '<?= htmlspecialchars($s['invoice_no'], ENT_QUOTES) ?>', <?= (float)$s['total_amount'] ?>);" title="Void / Cancel Invoice">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                    Delete
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr id="noSearchResultsRow" style="display: none;">
                        <td colspan="12" style="text-align: center; padding: 48px 16px; color: #94a3b8;">
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                <span style="font-size: 0.88rem; font-weight: 700; color: #64748b;">No matching sales transactions found.</span>
                                <span style="font-size: 0.75rem; color: #94a3b8;">Try refining your search term or pressing Enter for full database lookup.</span>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Table Footer & Standard Pagination -->
        <div class="table-footer">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span style="font-size: 0.78rem; color: #64748b;">
                    Showing <strong><?= count($sales) ?></strong> of <strong><?= $totalItems ?></strong> records
                </span>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 0.72rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Per Page:</span>
                    <select id="salesPerPage" onchange="changeSalesLimit(this.value)" class="filter-select" style="height: 28px !important; min-height: 28px !important; padding: 0 8px !important; font-size: 11px !important;">
                        <option value="25" <?= ($limit === 25) ? 'selected' : '' ?>>25</option>
                        <option value="50" <?= ($limit === 50) ? 'selected' : '' ?>>50</option>
                        <option value="75" <?= ($limit === 75) ? 'selected' : '' ?>>75</option>
                        <option value="100" <?= ($limit === 100) ? 'selected' : '' ?>>100</option>
                        <option value="500" <?= ($limit === 500) ? 'selected' : '' ?>>500</option>
                    </select>
                </div>
            </div>

            <!-- Page Buttons -->
            <div class="pagination-controls">
                <a href="<?= buildSalesPageUrl(1) ?>" class="page-btn <?= ($page <= 1) ? 'disabled' : '' ?>" title="First Page">«</a>
                <a href="<?= buildSalesPageUrl(max(1, $page - 1)) ?>" class="page-btn <?= ($page <= 1) ? 'disabled' : '' ?>" title="Previous Page">‹</a>
                
                <span style="padding: 0 8px; font-size: 0.78rem; font-weight: 700; color: #0f172a;">
                    Page <?= $page ?> of <?= $totalPages ?>
                </span>

                <a href="<?= buildSalesPageUrl(min($totalPages, $page + 1)) ?>" class="page-btn <?= ($page >= $totalPages) ? 'disabled' : '' ?>" title="Next Page">›</a>
                <a href="<?= buildSalesPageUrl($totalPages) ?>" class="page-btn <?= ($page >= $totalPages) ? 'disabled' : '' ?>" title="Last Page">»</a>
            </div>
        </div>
    </div>
</div>

<!-- Slide-in Sale Details Drawer -->
<div id="saleDrawer" class="drawer-container">
    <div class="drawer-backdrop" onclick="closeSaleDrawer()"></div>
    <div class="drawer-panel">
        <!-- Drawer Header -->
        <div style="background: #0f172a; color: #ffffff; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 0.95rem; font-weight: 800; letter-spacing: 0.02em;">SALE DETAILS</span>
                    <span id="drawerInvoiceNo" style="font-family: monospace; font-size: 0.90rem; background: rgba(255,255,255,0.15); padding: 1px 6px; border-radius: 4px;">#0000</span>
                </div>
                <div id="drawerSaleDate" style="font-size: 0.72rem; color: #94a3b8; margin-top: 2px;">—</div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" id="drawerPrintBtn" class="prod-btn prod-btn-primary" style="height: 30px; padding: 0 12px; font-size: 11px;" onclick="printActiveSale()">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Print Receipt
                </button>
                <button type="button" onclick="closeSaleDrawer()" style="background: transparent; border: none; color: #94a3b8; font-size: 20px; cursor: pointer; padding: 2px 6px; line-height: 1;" title="Close (Esc)">✕</button>
            </div>
        </div>

        <!-- Drawer Content Body (Scrollable) -->
        <div style="padding: 16px 20px; overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 14px;">
            <!-- Customer & Cashier Info Cards -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px;">
                    <div style="font-size: 0.68rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Customer</div>
                    <div id="drawerCustomerName" style="font-size: 0.84rem; font-weight: 800; color: #0f172a; margin-top: 2px;">—</div>
                    <div id="drawerCustomerPhone" style="font-size: 0.72rem; color: #64748b; font-family: monospace;">—</div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px;">
                    <div style="font-size: 0.68rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Cashier & Branch</div>
                    <div id="drawerCashierName" style="font-size: 0.84rem; font-weight: 800; color: #0f172a; margin-top: 2px;">—</div>
                    <div id="drawerBranchName" style="font-size: 0.72rem; color: #64748b;">—</div>
                </div>
            </div>

            <!-- Items Breakdown Table -->
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Line Items</div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.78rem;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <th style="padding: 8px 10px; font-size: 0.68rem; font-weight: 800; text-align: left; color: #64748b;">Item</th>
                                <th style="padding: 8px 6px; font-size: 0.68rem; font-weight: 800; text-align: center; color: #64748b; width: 45px;">Qty</th>
                                <th style="padding: 8px 10px; font-size: 0.68rem; font-weight: 800; text-align: right; color: #64748b; width: 85px;">Price (LKR)</th>
                                <th style="padding: 8px 10px; font-size: 0.68rem; font-weight: 800; text-align: right; color: #64748b; width: 90px;">Total (LKR)</th>
                            </tr>
                        </thead>
                        <tbody id="drawerItemsBody">
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 16px; color: #94a3b8;">Loading items...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payments Breakdown -->
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Payment Breakdown</div>
                <div id="drawerPaymentsContainer" style="display: flex; flex-direction: column; gap: 6px;">
                    <!-- Dynamically populated -->
                </div>
            </div>

            <!-- Financial Totals Summary -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-top: auto;">
                <div style="display: flex; justify-content: space-between; font-size: 0.80rem; color: #64748b; margin-bottom: 4px;">
                    <span>Subtotal:</span>
                    <span id="drawerSubtotal" style="font-family: monospace; font-weight: 700; color: #0f172a;">0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.80rem; color: #64748b; margin-bottom: 4px;">
                    <span>Discounts:</span>
                    <span id="drawerDiscount" style="font-family: monospace; font-weight: 700; color: #dc2626;">0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.95rem; font-weight: 800; color: #0f172a; padding-top: 6px; border-top: 1px dashed #cbd5e1;">
                    <span>Total Amount (LKR):</span>
                    <span id="drawerTotal" style="font-family: monospace; font-size: 1.05rem; color: #0f172a;">0.00</span>
                </div>
            </div>

            <!-- Drawer Bottom Actions -->
            <div id="drawerBottomActions" style="display: none; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
                <?php if ($canEdit): ?>
                <button type="button" id="drawerEditBtn" class="prod-btn prod-btn-ghost prod-act-edit" style="flex: 1; height: 34px; justify-content: center; font-size: 11.5px;" onclick="openEditFromDrawer()">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    Edit Payment
                </button>
                <?php endif; ?>
                <?php if ($canDelete): ?>
                <button type="button" id="drawerDeleteBtn" class="prod-btn prod-btn-ghost prod-act-delete" style="flex: 1; height: 34px; justify-content: center; font-size: 11.5px;" onclick="openDeleteFromDrawer()">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    Void Invoice
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Edit Invoice & Payment Method -->
<div id="modalEditSale" class="curtiss-modal-backdrop">
    <div class="curtiss-modal-card" style="max-width: 620px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 8px; height: 8px; border-radius: 50%; background: #0284c7;"></div>
                    <h2 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0;">Edit Invoice & Payment Method</h2>
                </div>
                <div style="font-size: 0.76rem; color: #64748b; margin-top: 4px;">
                    Invoice <span id="editModalInvoiceNo" style="font-family: monospace; font-weight: 800; color: #0f172a;">#0000</span> • Total Payable: <strong id="editModalTotalText" style="color: #0f172a; font-family: monospace;">LKR 0.00</strong>
                </div>
            </div>
            <button type="button" onclick="closeEditSaleModal()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer; padding: 2px 6px; line-height: 1;">✕</button>
        </div>

        <form id="editSaleForm" onsubmit="handleSaleEditSubmit(event)">
            <input type="hidden" id="editSaleId" name="sale_id" value="">
            <input type="hidden" id="editSaleTotalAmount" value="0">

            <!-- Customer & Sales Rep Selectors -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div>
                    <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 4px;">Customer</label>
                    <select id="editCustomerId" style="width: 100%; height: 36px; padding: 0 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.82rem; font-weight: 600; color: #0f172a; background: #fff;">
                        <!-- Populated by JS -->
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 4px;">Sales Rep / Sold By</label>
                    <select id="editSalesRepId" style="width: 100%; height: 36px; padding: 0 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.82rem; font-weight: 600; color: #0f172a; background: #fff;">
                        <!-- Populated by JS -->
                    </select>
                </div>
            </div>

            <!-- Quick 1-Click Payment Method Switcher -->
            <div style="margin-bottom: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px;">
                <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 6px;">
                    Quick 1-Click Method Switcher
                </label>
                <div style="display: flex; flex-wrap: wrap; gap: 6px;" id="paymentPresetContainer">
                    <button type="button" class="pay-preset-btn" id="presetBtnCash" onclick="applyPaymentPreset('Cash')">
                        <span>💵</span> 100% Cash
                    </button>
                    <button type="button" class="pay-preset-btn" id="presetBtnCard" onclick="applyPaymentPreset('Card')">
                        <span>💳</span> 100% Card
                    </button>
                    <button type="button" class="pay-preset-btn" id="presetBtnBank" onclick="applyPaymentPreset('Bank')">
                        <span>🏦</span> 100% Bank Transfer
                    </button>
                    <button type="button" class="pay-preset-btn" id="presetBtnCredit" onclick="applyPaymentPreset('Credit')">
                        <span>👥</span> 100% Customer Credit
                    </button>
                    <button type="button" class="pay-preset-btn" id="presetBtnSplit" onclick="applyPaymentPreset('Split')">
                        <span>🔀</span> Split / Custom
                    </button>
                </div>
            </div>

            <!-- Payment Breakdown Rows Container -->
            <div style="margin-bottom: 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <label style="font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase;">
                        Payment Breakdown Allocations
                    </label>
                    <button type="button" onclick="addPaymentRow()" class="prod-btn prod-btn-ghost" style="height: 24px; padding: 0 8px; font-size: 10.5px;">
                        + Add Split Row
                    </button>
                </div>

                <div id="paymentRowsContainer" style="display: flex; flex-direction: column; gap: 8px;">
                    <!-- Populated dynamically by JS -->
                </div>

                <!-- Allocation Balance Status Card -->
                <div id="paymentBalanceStatus" style="margin-top: 8px; padding: 8px 12px; border-radius: 8px; font-size: 0.76rem; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div>
                        <span style="color: #64748b;">Allocated: </span><strong id="allocatedSumText" style="font-family: monospace; color: #0f172a;">0.00</strong> / <strong id="requiredSumText" style="font-family: monospace; color: #0f172a;">0.00</strong>
                    </div>
                    <div id="balanceDiffBadge" style="font-weight: 700;">
                        <!-- Balance status badge -->
                    </div>
                </div>
            </div>

            <!-- Mandatory Reason for Audit Compliance -->
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 4px;">
                    Reason for Change <span style="color: #dc2626;">*</span>
                </label>
                <input type="text" id="editSaleReason" name="reason" required placeholder="e.g. Cashier mistakenly recorded Cash instead of Card" style="width: 100%; height: 38px; padding: 0 12px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.82rem; box-sizing: border-box;">
            </div>

            <!-- Form Actions -->
            <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #f1f5f9; padding-top: 14px;">
                <button type="button" onclick="closeEditSaleModal()" class="prod-btn prod-btn-ghost" style="height: 36px; padding: 0 16px;">
                    Cancel
                </button>
                <button type="submit" id="btnSaveSaleEdit" class="prod-btn prod-btn-primary" style="height: 36px; padding: 0 20px;">
                    Save Invoice Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Void / Cancel Sale Modal -->
<div id="modalDeleteSale" class="curtiss-modal-backdrop">
    <div class="curtiss-modal-card" style="max-width: 520px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; border-bottom: 1px solid #fee2e2; padding-bottom: 12px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 34px; height: 34px; border-radius: 50%; background: #fee2e2; display: flex; align-items: center; justify-content: center; color: #dc2626; flex-shrink: 0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                </div>
                <div>
                    <h2 style="font-size: 1.15rem; font-weight: 800; color: #b91c1c; margin: 0;">Void / Cancel Invoice</h2>
                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">
                        Invoice <span id="deleteModalInvoiceNo" style="font-family: monospace; font-weight: 800; color: #0f172a;">#0000</span> • <strong id="deleteModalAmount" style="color: #0f172a; font-family: monospace;">LKR 0.00</strong>
                    </div>
                </div>
            </div>
            <button type="button" onclick="closeDeleteSaleModal()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer; padding: 2px 6px; line-height: 1;">✕</button>
        </div>

        <form id="deleteSaleForm" onsubmit="handleSaleDeleteSubmit(event)">
            <input type="hidden" id="deleteSaleId" name="sale_id" value="">

            <!-- Reversal Breakdown Notice -->
            <div style="background: #fff5f5; border: 1px solid #fed7d7; border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; font-size: 0.76rem; color: #7f1d1d; line-height: 1.5;">
                <div style="font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 4px; display: flex; align-items: center; gap: 5px;">
                    <span>⚠️</span> Permanent Safe Reversal Process
                </div>
                <div style="color: #991b1b; font-size: 0.74rem;">
                    Confirming will cancel this invoice and execute the following automated operations:
                </div>
                <ul style="margin: 6px 0 0 16px; padding: 0; color: #7f1d1d;">
                    <li>Restore all sold product quantities back to their inventory lots.</li>
                    <li>Reverse cash drawer movement (if paid in cash).</li>
                    <li>Reverse customer credit balance (if on credit).</li>
                    <li>Post balanced double-entry reversal journals in General Ledger.</li>
                    <li>Update status to <strong>Cancelled</strong> with audit log trail.</li>
                </ul>
            </div>

            <!-- Mandatory Reason for Deletion -->
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 0.70rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 4px;">
                    Reason for Cancellation / Deletion <span style="color: #dc2626;">*</span>
                </label>
                <input type="text" id="deleteSaleReason" name="reason" required placeholder="e.g. Customer cancelled order / Cashier accidental duplicate entry" style="width: 100%; height: 38px; padding: 0 12px; border-radius: 8px; border: 1px solid #fca5a5; font-size: 0.82rem; box-sizing: border-box;">
            </div>

            <!-- Form Actions -->
            <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #fee2e2; padding-top: 14px;">
                <button type="button" onclick="closeDeleteSaleModal()" class="prod-btn prod-btn-ghost" style="height: 36px; padding: 0 16px;">
                    Cancel
                </button>
                <button type="submit" id="btnConfirmSaleDelete" class="prod-btn" style="height: 36px; padding: 0 20px; background: #dc2626; color: #ffffff; border-color: #dc2626;">
                    Confirm & Void Invoice
                </button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/curtiss_select.js"></script>
<script>
let currentActiveSaleId = null;
let currentActiveInvoiceNo = '';
let currentActiveTotal = 0;
let editSaleDataCache = null;
let currentPaymentRows = [];

// Attach CurtissSearchableSelect to filter dropdowns
document.addEventListener('DOMContentLoaded', () => {
    ['filterDatePreset', 'filterStatus'].forEach(id => {
        const el = document.getElementById(id);
        if (el) CurtissSearchableSelect.attach(el);
    });

    // Register Real-time Search Hook on Floating Bottom Nav Bar
    function registerBottomSearch() {
        if (window.CurtissNav && typeof window.CurtissNav.enablePageSearch === 'function') {
            window.CurtissNav.enablePageSearch({
                placeholder: 'Search invoice, customer, cashier, amount, payment...',
                initialValue: <?= json_encode($filters['search'] ?? '') ?>,
                onSearch: function(query) {
                    filterSalesTableRealtime(query);
                },
                onEnter: function(query) {
                    const url = new URL(window.location.href);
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

    // Keyboard Esc closes active modal or drawer
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const editModal = document.getElementById('modalEditSale');
            const deleteModal = document.getElementById('modalDeleteSale');
            if (editModal && editModal.classList.contains('active')) {
                closeEditSaleModal();
            } else if (deleteModal && deleteModal.classList.contains('active')) {
                closeDeleteSaleModal();
            } else {
                closeSaleDrawer();
            }
        }
    });
});

function filterSalesTableRealtime(query) {
    const q = (query || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#salesTableBody tr.sales-row');
    let visibleCount = 0;

    rows.forEach(tr => {
        // Exclude action column buttons/text so typing 'print', 'edit', 'delete' does not match every row
        const dataCells = Array.from(tr.querySelectorAll('td:not(.col-right)'));
        const rowText = dataCells.map(td => td.textContent).join(' ').toLowerCase();

        const match = !q || rowText.includes(q);

        if (match) {
            tr.style.display = '';
            visibleCount++;
        } else {
            tr.style.display = 'none';
        }
    });

    const noRow = document.getElementById('noSearchResultsRow');
    if (noRow) {
        noRow.style.display = (visibleCount === 0 && rows.length > 0 && q) ? '' : 'none';
    }
}

function applySalesFilters() {
    const preset = document.getElementById('filterDatePreset').value;
    const status = document.getElementById('filterStatus').value;
    const limit = document.getElementById('salesPerPage').value;

    const url = new URL(window.location.href);
    if (preset) url.searchParams.set('date_preset', preset);
    else url.searchParams.delete('date_preset');

    if (status) url.searchParams.set('status', status);
    else url.searchParams.delete('status');

    url.searchParams.set('limit', limit);
    url.searchParams.set('page', '1');

    window.location.href = url.toString();
}

function clearSalesFilters() {
    const url = new URL(window.location.href);
    url.searchParams.delete('date_preset');
    url.searchParams.delete('status');
    url.searchParams.delete('search');
    url.searchParams.delete('date_from');
    url.searchParams.delete('date_to');
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function changeSalesLimit(limit) {
    const url = new URL(window.location.href);
    url.searchParams.set('limit', limit);
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function startExportCSV(e) {
    e.preventDefault();
    const url = new URL('sales_export.php', window.location.href);
    const curr = new URL(window.location.href);
    curr.searchParams.forEach((v, k) => {
        if (k !== 'page' && k !== 'limit') url.searchParams.set(k, v);
    });
    window.location.href = url.toString();
}

function printReceipt(saleId) {
    window.open(`receipt.php?sale_id=${saleId}&reprint=1`, '_blank', 'width=450,height=650,scrollbars=yes');
}

function printActiveSale() {
    if (currentActiveSaleId) {
        printReceipt(currentActiveSaleId);
    }
}

// Open and load Sale Details Drawer
async function viewSaleDetails(saleId) {
    currentActiveSaleId = saleId;
    const drawer = document.getElementById('saleDrawer');
    drawer.classList.add('drawer-open');

    document.getElementById('drawerInvoiceNo').textContent = 'Loading...';
    document.getElementById('drawerItemsBody').innerHTML = '<tr><td colspan="4" style="text-align: center; padding: 16px; color: #94a3b8;">Loading items...</td></tr>';
    document.getElementById('drawerPaymentsContainer').innerHTML = '<div style="color: #94a3b8; font-size: 0.78rem;">Loading payments...</div>';
    
    const bottomActions = document.getElementById('drawerBottomActions');
    if (bottomActions) bottomActions.style.display = 'none';

    try {
        const resp = await fetch(`sales_history.php?action=get_sale_details&id=${saleId}`);
        const res = await resp.json();

        if (!res.success || !res.data) {
            alert('Failed to load sale details.');
            closeSaleDrawer();
            return;
        }

        const { sale, items, payments } = res.data;
        currentActiveInvoiceNo = sale.invoice_no;
        currentActiveTotal = parseFloat(sale.total_amount);

        document.getElementById('drawerInvoiceNo').textContent = '#' + sale.invoice_no;
        document.getElementById('drawerSaleDate').textContent = sale.created_at;
        document.getElementById('drawerCustomerName').textContent = sale.customer_name || 'Walk-in Customer';
        document.getElementById('drawerCustomerPhone').textContent = sale.customer_phone || 'No phone recorded';
        document.getElementById('drawerCashierName').textContent = sale.cashier_name || 'System';
        document.getElementById('drawerBranchName').textContent = sale.branch_name || 'Main Branch';

        // Render Items
        let itemsHtml = '';
        if (items && items.length) {
            items.forEach(it => {
                itemsHtml += `
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 8px 10px;">
                            <div style="font-weight: 700; color: #0f172a;">${escapeHtml(it.product_name)}</div>
                            <div style="font-size: 0.68rem; color: #64748b; font-family: monospace;">SKU: ${escapeHtml(it.sku || '—')}</div>
                        </td>
                        <td style="padding: 8px 6px; text-align: center; font-family: monospace; font-weight: 700;">
                            ${parseFloat(it.quantity)}
                        </td>
                        <td style="padding: 8px 10px; text-align: right; font-family: monospace; color: #334155;">
                            ${parseFloat(it.unit_price).toFixed(2)}
                        </td>
                        <td style="padding: 8px 10px; text-align: right; font-family: monospace; font-weight: 800; color: #0f172a;">
                            ${parseFloat(it.line_total).toFixed(2)}
                        </td>
                    </tr>
                `;
            });
        } else {
            itemsHtml = '<tr><td colspan="4" style="text-align: center; padding: 12px; color: #94a3b8;">No items logged.</td></tr>';
        }
        document.getElementById('drawerItemsBody').innerHTML = itemsHtml;

        // Render Payments
        let pmtsHtml = '';
        if (payments && payments.length) {
            payments.forEach(p => {
                pmtsHtml += `
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.78rem;">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span style="font-weight: 700; color: #0f172a;">${escapeHtml(p.payment_method)}</span>
                            ${p.reference_no ? `<span style="font-size: 0.70rem; color: #64748b; font-family: monospace;">Ref: ${escapeHtml(p.reference_no)}</span>` : ''}
                        </div>
                        <span style="font-weight: 800; font-family: monospace; color: #0f172a;">
                            LKR ${parseFloat(p.amount).toFixed(2)}
                        </span>
                    </div>
                `;
            });
        } else {
            pmtsHtml = `
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.78rem;">
                    <span style="font-weight: 700; color: #0f172a;">Cash in Hand</span>
                    <span style="font-weight: 800; font-family: monospace; color: #0f172a;">LKR ${parseFloat(sale.total_amount).toFixed(2)}</span>
                </div>
            `;
        }
        document.getElementById('drawerPaymentsContainer').innerHTML = pmtsHtml;

        // Totals
        document.getElementById('drawerSubtotal').textContent = parseFloat(sale.subtotal).toFixed(2);
        document.getElementById('drawerDiscount').textContent = parseFloat(sale.discount_amount).toFixed(2);
        document.getElementById('drawerTotal').textContent = parseFloat(sale.total_amount).toFixed(2);

        // Toggle Drawer Edit/Delete actions if completed
        if (sale.status === 'completed' && bottomActions) {
            bottomActions.style.display = 'flex';
        }

    } catch (err) {
        console.error('Failed to load sale details:', err);
        alert('Communication error while fetching sale details.');
        closeSaleDrawer();
    }
}

function closeSaleDrawer() {
    const drawer = document.getElementById('saleDrawer');
    if (drawer) drawer.classList.remove('drawer-open');
    currentActiveSaleId = null;
}

function openEditFromDrawer() {
    const sId = currentActiveSaleId;
    const inv = currentActiveInvoiceNo;
    const tot = currentActiveTotal;
    closeSaleDrawer();
    if (sId) openEditSaleModal(sId, inv, tot);
}

function openDeleteFromDrawer() {
    const sId = currentActiveSaleId;
    const inv = currentActiveInvoiceNo;
    const tot = currentActiveTotal;
    closeSaleDrawer();
    if (sId) openDeleteSaleModal(sId, inv, tot);
}

/* ────────────────────────────────────────────────────────────
   EDIT SALE & PAYMENT MODAL LOGIC
   ──────────────────────────────────────────────────────────── */

async function openEditSaleModal(saleId, invoiceNo, totalAmount) {
    const modal = document.getElementById('modalEditSale');
    if (!modal) return;

    // 1. Instant UI responsiveness: open modal immediately
    modal.classList.add('active');

    if (invoiceNo !== undefined && invoiceNo !== null) {
        document.getElementById('editModalInvoiceNo').textContent = '#' + invoiceNo;
    }
    if (totalAmount !== undefined && totalAmount !== null) {
        const totNum = parseFloat(totalAmount) || 0;
        document.getElementById('editModalTotalText').textContent = 'LKR ' + totNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('editSaleTotalAmount').value = totNum;
    }
    document.getElementById('editSaleId').value = saleId;
    document.getElementById('editSaleReason').value = '';

    // Show clean loading spinner inside payment container
    document.getElementById('paymentRowsContainer').innerHTML = `
        <div style="padding: 24px; text-align: center; color: #64748b; font-size: 0.82rem; display: flex; align-items: center; justify-content: center; gap: 8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.5" style="animation: spin 0.8s linear infinite;"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2a10 10 0 0 1 10 10"></path></svg>
            <span>Loading payment allocations...</span>
        </div>
    `;
    const saveBtn = document.getElementById('btnSaveSaleEdit');
    if (saveBtn) saveBtn.disabled = true;

    try {
        const metaParam = window.__salesEditMetaCache ? '&skip_meta=1' : '';
        const resp = await fetch(`sales_history.php?action=get_sale_for_edit&id=${saleId}${metaParam}`);
        const res = await resp.json();

        if (!res.success || !res.data) {
            alert(res.message || 'Failed to fetch invoice details for editing.');
            closeEditSaleModal();
            return;
        }

        // Cache metadata in browser memory for instant subsequent loads
        if (res.data.customers && res.data.customers.length > 0) {
            window.__salesEditMetaCache = {
                customers: res.data.customers,
                sales_reps: res.data.sales_reps,
                card_machines: res.data.card_machines,
                bank_accounts: res.data.bank_accounts
            };
        }

        const meta = window.__salesEditMetaCache || {};
        const sale = res.data.sale;
        const payments = res.data.payments || [];
        const customers = (res.data.customers && res.data.customers.length > 0) ? res.data.customers : (meta.customers || []);
        const sales_reps = (res.data.sales_reps && res.data.sales_reps.length > 0) ? res.data.sales_reps : (meta.sales_reps || []);
        const card_machines = (res.data.card_machines && res.data.card_machines.length > 0) ? res.data.card_machines : (meta.card_machines || []);
        const bank_accounts = (res.data.bank_accounts && res.data.bank_accounts.length > 0) ? res.data.bank_accounts : (meta.bank_accounts || []);

        editSaleDataCache = {
            sale: sale,
            payments: payments,
            customers: customers,
            sales_reps: sales_reps,
            card_machines: card_machines,
            bank_accounts: bank_accounts
        };

        // Set Header details
        const saleTotal = Math.round((parseFloat(sale.total_amount) || 0) * 100) / 100;
        document.getElementById('editSaleId').value = sale.id;
        document.getElementById('editSaleTotalAmount').value = saleTotal;
        document.getElementById('editModalInvoiceNo').textContent = '#' + sale.invoice_no;
        document.getElementById('editModalTotalText').textContent = 'LKR ' + saleTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        // Populate Customers Dropdown
        const custSelect = document.getElementById('editCustomerId');
        custSelect.innerHTML = '';
        customers.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.dataset.isWalkin = c.is_walkin;
            opt.textContent = c.is_walkin == 1 ? 'Walk-in Customer' : `${c.name} (${c.phone || c.customer_code || 'No phone'})`;
            if (parseInt(c.id) === parseInt(sale.customer_id)) {
                opt.selected = true;
            }
            custSelect.appendChild(opt);
        });

        // Populate Sales Reps Dropdown
        const repSelect = document.getElementById('editSalesRepId');
        repSelect.innerHTML = '<option value="">None / Not Assigned</option>';
        sales_reps.forEach(r => {
            const opt = document.createElement('option');
            opt.value = r.id;
            opt.textContent = `${r.full_name} (${r.employee_code})`;
            if (sale.sales_rep_id && parseInt(r.id) === parseInt(sale.sales_rep_id)) {
                opt.selected = true;
            }
            repSelect.appendChild(opt);
        });

        // Setup Current Payments and Normalize Cash Tender Excess Change
        currentPaymentRows = [];
        if (payments && payments.length > 0) {
            let rawAllocated = 0;
            let cashRowIndex = -1;

            payments.forEach((p, idx) => {
                const amt = Math.round((parseFloat(p.amount) || 0) * 100) / 100;
                rawAllocated += amt;
                const m = p.payment_method || 'Cash';
                if (m.toLowerCase().includes('cash')) {
                    cashRowIndex = idx;
                }

                currentPaymentRows.push({
                    method: m,
                    amount: amt,
                    card_machine_id: p.card_machine_id ? parseInt(p.card_machine_id) : (card_machines[0]?.id || null),
                    bank_account_id: p.bank_account_id ? parseInt(p.bank_account_id) : (bank_accounts[0]?.id || null),
                    reference_no: p.reference_no || ''
                });
            });

            rawAllocated = Math.round(rawAllocated * 100) / 100;

            // In POS checkout, cash payments record tendered cash (e.g. 2000.00 for a 1900.00 bill).
            // The change (100.00) was returned to customer. The net cash allocated to the bill is 1900.00.
            // Deduct the customer change from the cash row so the allocated sum equals the exact bill total!
            if (rawAllocated > saleTotal && cashRowIndex !== -1) {
                const excessChange = Math.round((rawAllocated - saleTotal) * 100) / 100;
                currentPaymentRows[cashRowIndex].amount = Math.max(0, Math.round((currentPaymentRows[cashRowIndex].amount - excessChange) * 100) / 100);
            }
        } else {
            currentPaymentRows.push({
                method: 'Cash',
                amount: saleTotal,
                card_machine_id: card_machines[0]?.id || null,
                bank_account_id: bank_accounts[0]?.id || null,
                reference_no: ''
            });
        }

        renderPaymentRows();
        updatePresetButtonState();
        updatePaymentBalance();
        document.getElementById('editSaleReason').focus();

    } catch (err) {
        console.error('Error opening edit modal:', err);
        alert('Communication error while loading invoice data.');
        closeEditSaleModal();
    }
}

function closeEditSaleModal() {
    const modal = document.getElementById('modalEditSale');
    if (modal) modal.classList.remove('active');
    editSaleDataCache = null;
    currentPaymentRows = [];
}

function applyPaymentPreset(type) {
    if (!editSaleDataCache) return;
    const totalAmount = parseFloat(editSaleDataCache.sale.total_amount) || 0;
    const defaultCardMachine = editSaleDataCache.card_machines[0]?.id || null;
    const defaultBankAccount = editSaleDataCache.bank_accounts[0]?.id || null;

    if (type === 'Cash') {
        currentPaymentRows = [{
            method: 'Cash',
            amount: totalAmount,
            card_machine_id: defaultCardMachine,
            bank_account_id: defaultBankAccount,
            reference_no: ''
        }];
    } else if (type === 'Card') {
        currentPaymentRows = [{
            method: 'Card',
            amount: totalAmount,
            card_machine_id: defaultCardMachine,
            bank_account_id: defaultBankAccount,
            reference_no: ''
        }];
    } else if (type === 'Bank') {
        currentPaymentRows = [{
            method: 'Bank',
            amount: totalAmount,
            card_machine_id: defaultCardMachine,
            bank_account_id: defaultBankAccount,
            reference_no: ''
        }];
    } else if (type === 'Credit') {
        // Ensure customer is not Walk-in if selecting Credit
        const custSelect = document.getElementById('editCustomerId');
        const selectedOpt = custSelect ? custSelect.options[custSelect.selectedIndex] : null;
        if (selectedOpt && (selectedOpt.dataset.isWalkin == '1' || parseInt(custSelect.value) === 1)) {
            alert('Customer Credit requires a registered customer. Please select a registered customer in the dropdown above.');
            return;
        }
        currentPaymentRows = [{
            method: 'Credit',
            amount: totalAmount,
            card_machine_id: defaultCardMachine,
            bank_account_id: defaultBankAccount,
            reference_no: ''
        }];
    } else if (type === 'Split') {
        if (currentPaymentRows.length === 1) {
            const half = Math.round((totalAmount / 2) * 100) / 100;
            const remainder = Math.round((totalAmount - half) * 100) / 100;
            currentPaymentRows = [
                { method: 'Cash', amount: half, card_machine_id: defaultCardMachine, bank_account_id: defaultBankAccount, reference_no: '' },
                { method: 'Card', amount: remainder, card_machine_id: defaultCardMachine, bank_account_id: defaultBankAccount, reference_no: '' }
            ];
        }
    }

    renderPaymentRows();
    updatePresetButtonState(type);
    updatePaymentBalance();
}

function updatePresetButtonState(activePreset) {
    const btns = ['Cash', 'Card', 'Bank', 'Credit', 'Split'];
    btns.forEach(b => {
        const btn = document.getElementById('presetBtn' + b);
        if (btn) btn.classList.remove('active');
    });

    if (activePreset) {
        const btn = document.getElementById('presetBtn' + activePreset);
        if (btn) btn.classList.add('active');
        return;
    }

    // Auto-detect matching preset
    if (currentPaymentRows.length === 1) {
        const m = currentPaymentRows[0].method;
        const btn = document.getElementById('presetBtn' + m);
        if (btn) btn.classList.add('active');
    } else if (currentPaymentRows.length > 1) {
        const splitBtn = document.getElementById('presetBtnSplit');
        if (splitBtn) splitBtn.classList.add('active');
    }
}

function renderPaymentRows() {
    const container = document.getElementById('paymentRowsContainer');
    if (!container || !editSaleDataCache) return;

    container.innerHTML = '';
    const { card_machines, bank_accounts } = editSaleDataCache;

    currentPaymentRows.forEach((row, idx) => {
        const rowDiv = document.createElement('div');
        rowDiv.style.cssText = 'display: flex; align-items: center; gap: 8px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 10px;';

        // Method Selector
        let methodHtml = `
            <select onchange="onPaymentRowMethodChange(${idx}, this.value)" style="height: 34px; padding: 0 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.80rem; font-weight: 700; color: #0f172a; width: 130px; flex-shrink: 0;">
                <option value="Cash" ${row.method === 'Cash' ? 'selected' : ''}>💵 Cash</option>
                <option value="Card" ${row.method === 'Card' ? 'selected' : ''}>💳 Card</option>
                <option value="Bank" ${row.method === 'Bank' ? 'selected' : ''}>🏦 Bank Transfer</option>
                <option value="Credit" ${row.method === 'Credit' ? 'selected' : ''}>👥 Customer Credit</option>
            </select>
        `;

        // Secondary Selector (Card Machine or Bank Account or Ref No)
        let subSelectHtml = '';
        if (row.method === 'Card') {
            let options = '';
            if (card_machines && card_machines.length > 0) {
                card_machines.forEach(cm => {
                    options += `<option value="${cm.id}" ${parseInt(row.card_machine_id) === parseInt(cm.id) ? 'selected' : ''}>${escapeHtml(cm.bank_name)} - ${escapeHtml(cm.machine_name)}</option>`;
                });
            } else {
                options = '<option value="">No Card Terminal Configured</option>';
            }
            subSelectHtml = `
                <select onchange="onPaymentRowMachineChange(${idx}, this.value)" style="height: 34px; padding: 0 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.78rem; flex: 1; min-width: 140px;">
                    ${options}
                </select>
            `;
        } else if (row.method === 'Bank') {
            let options = '';
            if (bank_accounts && bank_accounts.length > 0) {
                bank_accounts.forEach(ba => {
                    options += `<option value="${ba.id}" ${parseInt(row.bank_account_id) === parseInt(ba.id) ? 'selected' : ''}>${escapeHtml(ba.bank_name)} - ${escapeHtml(ba.account_name)}</option>`;
                });
            } else {
                options = '<option value="">No Bank Account Configured</option>';
            }
            subSelectHtml = `
                <select onchange="onPaymentRowBankChange(${idx}, this.value)" style="height: 34px; padding: 0 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.78rem; flex: 1; min-width: 140px;">
                    ${options}
                </select>
            `;
        } else {
            subSelectHtml = `
                <input type="text" placeholder="Ref / Note (optional)" value="${escapeHtml(row.reference_no)}" oninput="onPaymentRowRefChange(${idx}, this.value)" style="height: 34px; padding: 0 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.78rem; flex: 1; min-width: 140px; box-sizing: border-box;">
            `;
        }

        // Amount Input
        let amountHtml = `
            <div style="display: flex; align-items: center; width: 130px; flex-shrink: 0; position: relative;">
                <span style="position: absolute; left: 8px; font-size: 0.70rem; font-weight: 700; color: #64748b;">LKR</span>
                <input type="number" step="0.01" min="0.01" value="${parseFloat(row.amount).toFixed(2)}" oninput="onPaymentRowAmountChange(${idx}, this.value)" style="height: 34px; width: 100%; padding: 0 8px 0 32px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.82rem; font-weight: 700; font-family: monospace; text-align: right; box-sizing: border-box;">
            </div>
        `;

        // Delete Row Button
        let deleteBtnHtml = '';
        if (currentPaymentRows.length > 1) {
            deleteBtnHtml = `
                <button type="button" onclick="removePaymentRow(${idx})" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 4px; font-size: 16px; line-height: 1;" title="Remove row">✕</button>
            `;
        }

        rowDiv.innerHTML = methodHtml + subSelectHtml + amountHtml + deleteBtnHtml;
        container.appendChild(rowDiv);
    });
}

function onPaymentRowMethodChange(index, newMethod) {
    if (!currentPaymentRows[index] || !editSaleDataCache) return;
    currentPaymentRows[index].method = newMethod;
    if (newMethod === 'Card') {
        currentPaymentRows[index].card_machine_id = editSaleDataCache.card_machines[0]?.id || null;
    } else if (newMethod === 'Bank') {
        currentPaymentRows[index].bank_account_id = editSaleDataCache.bank_accounts[0]?.id || null;
    } else if (newMethod === 'Credit') {
        const custSelect = document.getElementById('editCustomerId');
        if (custSelect && parseInt(custSelect.value) === 1) {
            alert('Customer Credit requires a registered customer. Please assign a registered customer.');
        }
    }
    renderPaymentRows();
    updatePresetButtonState();
    updatePaymentBalance();
}

function onPaymentRowMachineChange(index, machineId) {
    if (currentPaymentRows[index]) {
        currentPaymentRows[index].card_machine_id = machineId;
    }
}

function onPaymentRowBankChange(index, bankId) {
    if (currentPaymentRows[index]) {
        currentPaymentRows[index].bank_account_id = bankId;
    }
}

function onPaymentRowRefChange(index, val) {
    if (currentPaymentRows[index]) {
        currentPaymentRows[index].reference_no = val;
    }
}

function onPaymentRowAmountChange(index, val) {
    if (currentPaymentRows[index]) {
        currentPaymentRows[index].amount = parseFloat(val) || 0;
        updatePaymentBalance();
    }
}

function addPaymentRow() {
    if (!editSaleDataCache) return;
    const totalRequired = parseFloat(editSaleDataCache.sale.total_amount) || 0;
    let allocatedSum = 0;
    currentPaymentRows.forEach(r => { allocatedSum += (parseFloat(r.amount) || 0); });
    const remaining = Math.max(0, Math.round((totalRequired - allocatedSum) * 100) / 100);

    currentPaymentRows.push({
        method: 'Card',
        amount: remaining > 0 ? remaining : 0,
        card_machine_id: editSaleDataCache.card_machines[0]?.id || null,
        bank_account_id: editSaleDataCache.bank_accounts[0]?.id || null,
        reference_no: ''
    });

    renderPaymentRows();
    updatePresetButtonState('Split');
    updatePaymentBalance();
}

function removePaymentRow(index) {
    if (currentPaymentRows.length > 1) {
        currentPaymentRows.splice(index, 1);
        renderPaymentRows();
        updatePresetButtonState();
        updatePaymentBalance();
    }
}

function updatePaymentBalance() {
    if (!editSaleDataCache) return;
    const totalRequired = parseFloat(editSaleDataCache.sale.total_amount) || 0;
    let allocatedSum = 0;
    currentPaymentRows.forEach(r => { allocatedSum += (parseFloat(r.amount) || 0); });
    allocatedSum = Math.round(allocatedSum * 100) / 100;

    const diff = Math.round((totalRequired - allocatedSum) * 100) / 100;

    document.getElementById('allocatedSumText').textContent = allocatedSum.toFixed(2);
    document.getElementById('requiredSumText').textContent = totalRequired.toFixed(2);

    const badge = document.getElementById('balanceDiffBadge');
    const saveBtn = document.getElementById('btnSaveSaleEdit');

    if (Math.abs(diff) < 0.01) {
        badge.innerHTML = '<span style="color: #15803d; background: #dcfce7; padding: 2px 8px; border-radius: 6px;">✓ Balanced</span>';
        if (saveBtn) saveBtn.disabled = false;
    } else if (diff > 0) {
        badge.innerHTML = `<span style="color: #b45309; background: #fef3c7; padding: 2px 8px; border-radius: 6px;">Remaining: LKR ${diff.toFixed(2)}</span>`;
        if (saveBtn) saveBtn.disabled = true;
    } else {
        badge.innerHTML = `<span style="color: #b91c1c; background: #fee2e2; padding: 2px 8px; border-radius: 6px;">Excess: LKR ${Math.abs(diff).toFixed(2)}</span>`;
        if (saveBtn) saveBtn.disabled = true;
    }
}

async function handleSaleEditSubmit(e) {
    e.preventDefault();
    if (!editSaleDataCache) return;

    const saleId = parseInt(document.getElementById('editSaleId').value);
    const reason = document.getElementById('editSaleReason').value.trim();
    const customerId = parseInt(document.getElementById('editCustomerId').value);
    const salesRepId = document.getElementById('editSalesRepId').value ? parseInt(document.getElementById('editSalesRepId').value) : null;
    const totalRequired = parseFloat(editSaleDataCache.sale.total_amount) || 0;

    if (!reason) {
        alert('Please specify the reason for modifying this sale invoice.');
        document.getElementById('editSaleReason').focus();
        return;
    }

    let allocatedSum = 0;
    let hasCredit = false;
    const formattedPayments = [];

    for (let r of currentPaymentRows) {
        const amt = parseFloat(r.amount) || 0;
        if (amt > 0) {
            allocatedSum += amt;
            if (r.method === 'Credit') hasCredit = true;
            formattedPayments.push({
                payment_method: r.method,
                amount: amt,
                card_machine_id: r.card_machine_id,
                bank_account_id: r.bank_account_id,
                reference_no: r.reference_no
            });
        }
    }

    allocatedSum = Math.round(allocatedSum * 100) / 100;
    if (Math.abs(allocatedSum - totalRequired) > 0.01) {
        alert(`Payment allocation must exactly equal total payable (LKR ${totalRequired.toFixed(2)}). Currently allocated: LKR ${allocatedSum.toFixed(2)}.`);
        return;
    }

    const custSelect = document.getElementById('editCustomerId');
    const selectedOpt = custSelect ? custSelect.options[custSelect.selectedIndex] : null;
    const isWalkin = selectedOpt && (selectedOpt.dataset.isWalkin == '1' || parseInt(custSelect.value) === 1);

    if (hasCredit && isWalkin) {
        alert('Credit payment requires a registered customer. Please assign a registered customer instead of Walk-in Customer.');
        return;
    }

    const saveBtn = document.getElementById('btnSaveSaleEdit');
    const originalText = saveBtn.textContent;
    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving Changes...';

    try {
        const payload = {
            action: 'update_sale_payment',
            sale_id: saleId,
            customer_id: customerId,
            sales_rep_id: salesRepId,
            reason: reason,
            payments: formattedPayments
        };

        const resp = await fetch('sales_history.php?action=update_sale_payment', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const res = await resp.json();

        if (res.success) {
            alert('Sale invoice and payment method updated successfully.');
            closeEditSaleModal();
            window.location.reload();
        } else {
            alert('Failed to update invoice: ' + (res.message || 'Unknown error occurred.'));
            saveBtn.disabled = false;
            saveBtn.textContent = originalText;
        }
    } catch (err) {
        console.error('Error saving sale edit:', err);
        alert('Communication error while updating invoice.');
        saveBtn.disabled = false;
        saveBtn.textContent = originalText;
    }
}

/* ────────────────────────────────────────────────────────────
   DELETE / VOID SALE MODAL LOGIC
   ──────────────────────────────────────────────────────────── */

function openDeleteSaleModal(saleId, invoiceNo, totalAmount) {
    const modal = document.getElementById('modalDeleteSale');
    if (!modal) return;

    document.getElementById('deleteSaleId').value = saleId;
    document.getElementById('deleteModalInvoiceNo').textContent = '#' + invoiceNo;
    document.getElementById('deleteModalAmount').textContent = 'LKR ' + parseFloat(totalAmount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('deleteSaleReason').value = '';

    modal.classList.add('active');
    document.getElementById('deleteSaleReason').focus();
}

function closeDeleteSaleModal() {
    const modal = document.getElementById('modalDeleteSale');
    if (modal) modal.classList.remove('active');
}

async function handleSaleDeleteSubmit(e) {
    e.preventDefault();
    const saleId = parseInt(document.getElementById('deleteSaleId').value);
    const reason = document.getElementById('deleteSaleReason').value.trim();

    if (!reason) {
        alert('Please enter a cancellation reason.');
        document.getElementById('deleteSaleReason').focus();
        return;
    }

    if (!confirm('Are you ABSOLUTELY sure you want to void this invoice? All inventory quantities and accounting entries will be reversed permanently.')) {
        return;
    }

    const delBtn = document.getElementById('btnConfirmSaleDelete');
    const origText = delBtn.textContent;
    delBtn.disabled = true;
    delBtn.textContent = 'Cancelling Invoice...';

    try {
        const payload = {
            action: 'delete_sale',
            sale_id: saleId,
            reason: reason
        };

        const resp = await fetch('sales_history.php?action=delete_sale', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const res = await resp.json();

        if (res.success) {
            alert('Invoice cancelled and all records safely reversed successfully.');
            closeDeleteSaleModal();
            window.location.reload();
        } else {
            alert('Failed to void invoice: ' + (res.message || 'Unknown error occurred.'));
            delBtn.disabled = false;
            delBtn.textContent = origText;
        }
    } catch (err) {
        console.error('Error voiding sale:', err);
        alert('Communication error while processing invoice cancellation.');
        delBtn.disabled = false;
        delBtn.textContent = origText;
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
}
</script>

<?php
// Helper to preserve URL query params during pagination
function buildSalesPageUrl(int $targetPage): string {
    $params = $_GET;
    $params['page'] = $targetPage;
    return 'sales_history.php?' . http_build_query($params);
}
?>
