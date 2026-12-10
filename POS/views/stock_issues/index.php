<?php
/**
 * Curtiss POS - Stock Usage & Internal Issues Master View
 * Adheres strictly to Curtiss Master Rules:
 * Fixed Viewport, Sticky Header, Zebra Striping (48px rows),
 * Inline 34px Filter Selects, Floating Bottom Nav Realtime Search,
 * Server-Side Pagination (25, 50, 75, 100, 500), Multi-Item Creation Modal,
 * Slide-in Details Drawer, Reversal Workflow, and Reports Analytics.
 */
?>
<link rel="stylesheet" href="assets/css/curtiss_select.css">
<script src="assets/js/curtiss_select.js"></script>

<!-- Floating Top-Right Action Header (Rule 19) -->
<div id="curtiss-floating-header-right" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px;">
    <?php if ($canCreate): ?>
    <button type="button" class="inv-btn inv-btn-primary" onclick="openCreateIssueModal()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        New Stock Issue
    </button>
    <?php endif; ?>

    <button type="button" class="inv-btn inv-btn-ghost" onclick="openReportsModal()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
        Usage Reports
    </button>

    <button type="button" class="inv-btn inv-btn-ghost" onclick="exportIssuesCsv()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export CSV
    </button>

    <a href="inventory.php" class="inv-btn inv-btn-ghost">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Back to Inventory
    </a>
</div>

<style>
/* ── Typography & Standard Buttons ── */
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

/* ── Standard Fixed Viewport & Zebra Striped Table ── */
.prod-table-panel {
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(226, 232, 240, 0.9);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05);
}
.prod-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
    table-layout: auto;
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
    text-align: left;
    white-space: nowrap;
}
.prod-table tbody tr {
    height: 48px;
    min-height: 48px;
    transition: background 0.15s ease;
}
.prod-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
.prod-table tbody tr:nth-child(odd)  { background: #ffffff; }
.prod-table tbody tr:hover            { background: #f1f5f9 !important; }

.prod-table tbody td {
    height: 48px;
    padding: 0 14px;
    font-size: 12.5px;
    color: #1e293b;
    vertical-align: middle;
    box-sizing: border-box;
    border-bottom: 1px solid #f1f5f9;
}
.col-right { text-align: right !important; }
.col-center { text-align: center !important; }

/* ── Badges & In-Cell Actions ── */
.issue-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 26px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.badge-company { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.badge-owner   { background: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff; }
.badge-staff   { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
.badge-other   { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }

.badge-status-confirmed { background: #dcfce7; color: #15803d; font-weight: 800; }
.badge-status-reversed  { background: #fee2e2; color: #b91c1c; font-weight: 800; }

.act-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 28px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.act-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #0f172a;
}
.act-btn-red {
    color: #dc2626 !important;
    background: #fef2f2 !important;
    border-color: #fca5a5 !important;
}
.act-btn-red:hover {
    background: #fee2e2 !important;
    border-color: #f87171 !important;
}

/* ── KPI Cards ── */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 0.85rem;
    flex-shrink: 0;
}
.kpi-card {
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(226, 232, 240, 0.9);
    border-radius: 14px;
    padding: 12px 16px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    display: flex;
    align-items: center;
    gap: 12px;
}
.kpi-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.kpi-label {
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
    margin-bottom: 2px;
}
.kpi-value {
    font-size: 17px;
    font-weight: 900;
    color: #0f172a;
    letter-spacing: -0.02em;
}

/* ── Modal & Drawer Overlays ── */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
    z-index: 2000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
}
.modal-card {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
    width: 100%;
    max-width: 900px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.modal-header {
    padding: 16px 20px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8fafc;
}
.modal-title {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
}
.modal-close {
    background: none;
    border: none;
    font-size: 20px;
    color: #94a3b8;
    cursor: pointer;
    line-height: 1;
    padding: 4px;
}
.modal-close:hover { color: #0f172a; }
.modal-body {
    padding: 20px;
    overflow-y: auto;
    flex: 1;
}
.modal-footer {
    padding: 14px 20px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    background: #f8fafc;
}

/* ── Form Controls ── */
.form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 16px;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.form-label {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.form-control {
    height: 36px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 0 12px;
    font-size: 12.5px;
    color: #0f172a;
    font-family: inherit;
    box-sizing: border-box;
    background: #ffffff;
}
.form-control:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}
</style>

<!-- Main Workspace Container (Fixed Screen Viewport - Rule 1) -->
<div style="width: 100%; max-width: 100%; height: calc(100vh - 110px); display: flex; flex-direction: column; box-sizing: border-box; overflow: hidden; padding-bottom: 8px;">

    <!-- Page Header (Headline Only - Rule 5) -->
    <div style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></div>
            <h1 class="inv-title">Stock Usage & Internal Issues</h1>
            <span style="font-size: 11px; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 2px 8px; border-radius: 999px;">
                <?= htmlspecialchars($activeBranchName) ?>
            </span>
        </div>

        <!-- Inline Filter Controls Above Table Right Corner (34px height - Rule 3) -->
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <!-- Filter: Issue Type -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Type:</span>
                <select id="filterIssueType" onchange="applyFilters()" style="height: 34px; min-height: 34px; padding: 0 12px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1; background: #fff;">
                    <option value="">All Types</option>
                    <?php foreach ($typeLabels as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= $filters['issue_type'] === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Filter: Status -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Status:</span>
                <select id="filterStatus" onchange="applyFilters()" style="height: 34px; min-height: 34px; padding: 0 12px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1; background: #fff;">
                    <option value="">All Statuses</option>
                    <option value="confirmed" <?= $filters['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                    <option value="reversed" <?= $filters['status'] === 'reversed' ? 'selected' : '' ?>>Reversed</option>
                </select>
            </div>

            <!-- Filter: Department -->
            <?php if (!empty($departments)): ?>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Dept:</span>
                <select id="filterDepartment" onchange="applyFilters()" style="height: 34px; min-height: 34px; padding: 0 12px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1; background: #fff;">
                    <option value="">All Depts</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= htmlspecialchars($d) ?>" <?= $filters['department'] === $d ? 'selected' : '' ?>><?= htmlspecialchars($d) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <?php if (!empty($filters['issue_type']) || !empty($filters['status']) || !empty($filters['department']) || !empty($filters['start_date']) || !empty($filters['end_date']) || !empty($filters['search'])): ?>
            <button type="button" class="act-btn act-btn-red" onclick="resetFilters()" title="Reset all filters">
                Clear Filters
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-icon" style="background: #eff6ff; color: #2563eb;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/></svg>
            </div>
            <div>
                <div class="kpi-label">Confirmed Issues</div>
                <div class="kpi-value"><?= number_format($totalItems) ?></div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon" style="background: #f0fdf4; color: #16a34a;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            </div>
            <div>
                <div class="kpi-label">Total Qty Issued</div>
                <div class="kpi-value"><?= number_format($totalQtyConfirmed, 2) ?></div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon" style="background: #fdf2f8; color: #db2777;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <div>
                <div class="kpi-label">Total Cost Value (LKR)</div>
                <div class="kpi-value" style="color: #0f172a;"><?= number_format($totalCostConfirmed, 2) ?></div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon" style="background: #fef2f2; color: #dc2626;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
            </div>
            <div>
                <div class="kpi-label">Reversed Value (LKR)</div>
                <div class="kpi-value" style="color: #dc2626;"><?= number_format($totalCostReversed, 2) ?></div>
            </div>
        </div>
    </div>

    <!-- Table Panel & Internal Scroll (Rule 1) -->
    <div class="prod-table-panel" style="flex: 1; min-height: 0; display: flex; flex-direction: column;">
        <div class="prod-table-scroll" style="overflow-y: auto; flex: 1;">
            <table class="prod-table" id="stockIssuesTable">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th style="width: 140px;">Voucher #</th>
                        <th style="width: 95px;">Date</th>
                        <th style="width: 150px;">Issue Type</th>
                        <th>Reason / Purpose</th>
                        <th style="width: 160px;">Dept / Recipient</th>
                        <th style="width: 160px;">COA Account</th>
                        <th class="col-right" style="width: 80px;">Items</th>
                        <th class="col-right" style="width: 90px;">Total Qty</th>
                        <th class="col-right" style="width: 110px;">Total Cost (LKR)</th>
                        <th class="col-center" style="width: 95px;">Status</th>
                        <th class="col-right" style="width: 160px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="stockIssuesTableBody">
                    <?php if (empty($issues)): ?>
                    <tr>
                        <td colspan="12" style="text-align: center; color: #94a3b8; padding: 48px 0; font-size: 13px;">
                            No stock issue records found matching criteria.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($issues as $idx => $r): ?>
                    <tr onclick="viewIssueDetails(<?= (int)$r['id'] ?>)" style="cursor: pointer;">
                        <td style="color: #64748b; font-weight: 700;"><?= (($page - 1) * $limit) + $idx + 1 ?></td>
                        <td>
                            <span style="font-weight: 800; color: #2563eb; font-family: monospace; font-size: 12px;">
                                <?= htmlspecialchars($r['issue_number']) ?>
                            </span>
                        </td>
                        <td><?= date('d M Y', strtotime($r['issue_date'])) ?></td>
                        <td>
                            <?php
                            $badgeClass = 'badge-other';
                            if ($r['issue_type'] === 'company_usage') $badgeClass = 'badge-company';
                            elseif ($r['issue_type'] === 'owner_personal') $badgeClass = 'badge-owner';
                            elseif ($r['issue_type'] === 'staff_usage') $badgeClass = 'badge-staff';
                            ?>
                            <span class="issue-badge <?= $badgeClass ?>">
                                <?= htmlspecialchars($r['type_label']) ?>
                            </span>
                        </td>
                        <td>
                            <span style="font-weight: 600; color: #0f172a;">
                                <?= htmlspecialchars($r['reason']) ?>
                            </span>
                        </td>
                        <td>
                            <div style="font-size: 12px; font-weight: 700; color: #334155;">
                                <?= htmlspecialchars($r['recipient_name'] ?: ($r['department'] ?: 'Unassigned')) ?>
                            </div>
                            <?php if (!empty($r['department']) && !empty($r['recipient_name'])): ?>
                                <div style="font-size: 10px; color: #64748b;"><?= htmlspecialchars($r['department']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="font-size: 11px; font-weight: 700; color: #475569;" title="<?= htmlspecialchars($r['account_name']) ?>">
                                [<?= htmlspecialchars($r['account_code']) ?>] <?= htmlspecialchars(mb_strimwidth($r['account_name'], 0, 18, '...')) ?>
                            </span>
                        </td>
                        <td class="col-right" style="font-weight: 700; color: #475569;">
                            <?= (int)$r['item_count'] ?>
                        </td>
                        <td class="col-right" style="font-weight: 800; color: #0f172a;">
                            <?= number_format((float)$r['total_qty'], 2) ?>
                        </td>
                        <td class="col-right" style="font-weight: 900; color: #0f172a;">
                            <?= number_format((float)$r['total_cost'], 2) ?>
                        </td>
                        <td class="col-center">
                            <span class="issue-badge <?= $r['status'] === 'confirmed' ? 'badge-status-confirmed' : 'badge-status-reversed' ?>">
                                <?= ucfirst($r['status']) ?>
                            </span>
                        </td>
                        <td class="col-right" onclick="event.stopPropagation();">
                            <div style="display: inline-flex; align-items: center; gap: 4px;">
                                <?php if ($canPrint): ?>
                                <a href="stock_issue_voucher.php?id=<?= $r['id'] ?>" target="_blank" class="act-btn" title="Print Issue Voucher">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                </a>
                                <?php endif; ?>

                                <button type="button" class="act-btn" onclick="viewIssueDetails(<?= $r['id'] ?>)" title="View Details">
                                    View
                                </button>

                                <?php if ($canReverse && $r['status'] === 'confirmed'): ?>
                                <button type="button" class="act-btn act-btn-red" onclick="openReverseModal(<?= $r['id'] ?>, '<?= htmlspecialchars($r['issue_number']) ?>')" title="Reverse Issue">
                                    Reverse
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls (Rule 6: 25, 50, 75, 100, 500) -->
        <div style="flex-shrink: 0; padding: 10px 16px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #ffffff;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-size: 12px; color: #64748b;">Showing <?= $totalItems > 0 ? (($page - 1) * $limit) + 1 : 0 ?> to <?= min($page * $limit, $totalItems) ?> of <?= number_format($totalItems) ?> entries</span>
                <select id="limitSelect" onchange="changeLimit(this.value)" style="height: 28px; padding: 0 8px; border-radius: 6px; font-size: 11px; font-weight: 700; border: 1px solid #cbd5e1; background: #fff;">
                    <option value="25" <?= $limit === 25 ? 'selected' : '' ?>>25 per page</option>
                    <option value="50" <?= $limit === 50 ? 'selected' : '' ?>>50 per page</option>
                    <option value="75" <?= $limit === 75 ? 'selected' : '' ?>>75 per page</option>
                    <option value="100" <?= $limit === 100 ? 'selected' : '' ?>>100 per page</option>
                    <option value="500" <?= $limit === 500 ? 'selected' : '' ?>>500 per page</option>
                </select>
            </div>

            <div style="display: flex; align-items: center; gap: 6px;">
                <button type="button" class="act-btn" <?= $page <= 1 ? 'disabled style="opacity: 0.4; cursor: not-allowed;"' : 'onclick="goToPage(' . ($page - 1) . ')"' ?>>
                    &larr; Prev
                </button>
                <span style="font-size: 12px; font-weight: 700; color: #0f172a; padding: 0 4px;">
                    <?= $page ?> / <?= $totalPages ?>
                </span>
                <button type="button" class="act-btn" <?= $page >= $totalPages ? 'disabled style="opacity: 0.4; cursor: not-allowed;"' : 'onclick="goToPage(' . ($page + 1) . ')"' ?>>
                    Next &rarr;
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 1. CREATE STOCK ISSUE MODAL                -->
<!-- ========================================== -->
<div id="createIssueModal" class="modal-overlay">
    <div class="modal-card" style="max-width: 960px;">
        <div class="modal-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #2563eb;"></span>
                <h3 class="modal-title">Record Stock Usage & Internal Issue</h3>
            </div>
            <button type="button" class="modal-close" onclick="closeCreateIssueModal()">&times;</button>
        </div>
        <form id="createIssueForm" onsubmit="handleIssueFormSubmit(event)">
            <div class="modal-body">
                <!-- Top Form Header -->
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Issue Date *</label>
                        <input type="date" id="form_issue_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Issue Type *</label>
                        <select id="form_issue_type" class="form-control" onchange="handleIssueTypeChange(this.value)" required>
                            <option value="company_usage">Company Usage</option>
                            <option value="owner_personal">Owner Personal Usage</option>
                            <option value="staff_usage">Staff Usage</option>
                            <option value="other_internal">Other Internal Usage</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Destination COA Account *</label>
                        <select id="form_account_id" class="form-control" required>
                            <!-- Dynamic from JS based on issue type -->
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Department / Branch</label>
                        <input type="text" id="form_department" class="form-control" placeholder="e.g. Sales Floor, Admin, Housekeeping" list="deptDatalist">
                        <datalist id="deptDatalist">
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= htmlspecialchars($d) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Recipient / Taken By</label>
                        <input type="text" id="form_recipient_name" class="form-control" placeholder="e.g. Employee name or Owner">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Purpose / Reason *</label>
                        <input type="text" id="form_reason" class="form-control" placeholder="e.g. Tissue papers for store, cleaning soap" required>
                    </div>
                </div>

                <!-- Product Line Items Section -->
                <div style="border-top: 1px solid #e2e8f0; padding-top: 16px; margin-top: 4px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <div>
                            <span style="font-size: 12px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.05em;">Product Line Items</span>
                            <span style="font-size: 11px; color: #64748b; margin-left: 6px;">(Cost retrieved automatically from inventory lots)</span>
                        </div>
                        <button type="button" class="inv-btn inv-btn-ghost" onclick="addNewItemRow()" style="height: 30px; padding: 0 12px; font-size: 11px;">
                            + Add Product
                        </button>
                    </div>

                    <!-- Items Container -->
                    <div id="issueItemsContainer" style="display: flex; flex-direction: column; gap: 8px;">
                        <!-- Rendered by JS -->
                    </div>
                </div>

                <!-- Notes & Summary Banner -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; margin-top: 18px; border-top: 1px solid #e2e8f0; padding-top: 16px;">
                    <div style="flex: 1;">
                        <label class="form-label">Additional Notes</label>
                        <textarea id="form_notes" class="form-control" style="height: 60px; padding: 8px 12px; resize: vertical;" placeholder="Optional internal notes..."></textarea>
                    </div>

                    <div style="width: 280px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 16px;">
                        <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 6px;">
                            <span style="color: #64748b; font-weight: 700;">Total Quantity:</span>
                            <span id="summaryTotalQty" style="font-weight: 800; color: #0f172a;">0.00</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 14px; font-weight: 900; border-top: 1px solid #cbd5e1; padding-top: 6px;">
                            <span style="color: #0f172a;">Total Cost:</span>
                            <span style="color: #2563eb;">LKR <span id="summaryTotalCost">0.00</span></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="act-btn" onclick="closeCreateIssueModal()">Cancel</button>
                <button type="submit" id="submitIssueBtn" class="inv-btn inv-btn-primary">
                    Confirm Stock Issue
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- 2. DETAILS MODAL / DRAWER                  -->
<!-- ========================================== -->
<div id="detailsModal" class="modal-overlay">
    <div class="modal-card" style="max-width: 820px;">
        <div class="modal-header">
            <div>
                <h3 class="modal-title" id="detVoucherNumber">Stock Issue Details</h3>
                <div style="font-size: 11px; color: #64748b;" id="detDateBranch"></div>
            </div>
            <button type="button" class="modal-close" onclick="closeDetailsModal()">&times;</button>
        </div>
        <div class="modal-body" id="detailsModalBody">
            <!-- Dynamic Content -->
        </div>
        <div class="modal-footer">
            <button type="button" class="act-btn" onclick="closeDetailsModal()">Close</button>
            <a href="#" id="detPrintBtn" target="_blank" class="inv-btn inv-btn-primary">
                Print Voucher
            </a>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 3. REVERSAL MODAL                          -->
<!-- ========================================== -->
<div id="reverseModal" class="modal-overlay">
    <div class="modal-card" style="max-width: 480px;">
        <div class="modal-header">
            <h3 class="modal-title" style="color: #dc2626;">Reverse Stock Issue</h3>
            <button type="button" class="modal-close" onclick="closeReverseModal()">&times;</button>
        </div>
        <form onsubmit="handleReverseSubmit(event)">
            <input type="hidden" id="revIssueId">
            <div class="modal-body">
                <p style="font-size: 12.5px; color: #475569; margin-bottom: 12px;">
                    You are reversing <strong id="revIssueNumber" style="color: #0f172a;"></strong>.
                    This will immediately restore deducted inventory lots and generate a double-entry accounting reversal.
                </p>
                <div class="form-group">
                    <label class="form-label">Reversal Reason *</label>
                    <textarea id="revReason" class="form-control" style="height: 80px; padding: 8px 12px;" placeholder="State why this stock issue is being reversed..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="act-btn" onclick="closeReverseModal()">Cancel</button>
                <button type="submit" id="submitRevBtn" class="inv-btn act-btn-red" style="height: 34px;">
                    Confirm Reversal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- 4. USAGE REPORTS & ANALYTICS MODAL         -->
<!-- ========================================== -->
<div id="reportsModal" class="modal-overlay">
    <div class="modal-card" style="max-width: 900px;">
        <div class="modal-header">
            <h3 class="modal-title">Stock Usage & Internal Analytics</h3>
            <button type="button" class="modal-close" onclick="closeReportsModal()">&times;</button>
        </div>
        <div class="modal-body" id="reportsModalBody">
            <div style="text-align: center; padding: 30px; color: #64748b;">Loading analytics...</div>
        </div>
        <div class="modal-footer">
            <button type="button" class="act-btn" onclick="closeReportsModal()">Close</button>
        </div>
    </div>
</div>

<script>
// ── Global Variables & Account Data ──
const rawAccounts = <?= json_encode($applicableAccounts) ?>;
const branchId = <?= (int)$branchId ?>;

// ── Search & Filter Navigation ──
function applyFilters() {
    const it = document.getElementById('filterIssueType').value;
    const st = document.getElementById('filterStatus').value;
    const deptEl = document.getElementById('filterDepartment');
    const dept = deptEl ? deptEl.value : '';

    const url = new URL(window.location.href);
    if (it) url.searchParams.set('issue_type', it); else url.searchParams.delete('issue_type');
    if (st) url.searchParams.set('status', st); else url.searchParams.delete('status');
    if (dept) url.searchParams.set('department', dept); else url.searchParams.delete('department');
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function resetFilters() {
    const url = new URL(window.location.href);
    url.searchParams.delete('issue_type');
    url.searchParams.delete('status');
    url.searchParams.delete('department');
    url.searchParams.delete('start_date');
    url.searchParams.delete('end_date');
    url.searchParams.delete('search');
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function goToPage(p) {
    const url = new URL(window.location.href);
    url.searchParams.set('page', p);
    window.location.href = url.toString();
}

function changeLimit(lim) {
    const url = new URL(window.location.href);
    url.searchParams.set('limit', lim);
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
}

function exportIssuesCsv() {
    const url = new URL(window.location.href);
    url.pathname = url.pathname.replace('stock_issues.php', 'stock_issue_export.php');
    window.location.href = url.toString();
}

// ── Universal Floating Navigation Search (Rule 4) ──
document.addEventListener('DOMContentLoaded', () => {
    if (window.CurtissNav && typeof window.CurtissNav.enablePageSearch === 'function') {
        window.CurtissNav.enablePageSearch({
            tableSelector: '#stockIssuesTable',
            rowSelector: '#stockIssuesTableBody tr',
            excludeSelector: '.col-right, .act-btn, .issue-badge',
            placeholder: 'Search voucher, type, recipient, reason, amounts...',
            onSearch: function(query) {
                // Client-side realtime filter over currently visible page
                const q = query.trim().toLowerCase();
                const rows = document.querySelectorAll('#stockIssuesTableBody tr');
                rows.forEach(tr => {
                    const text = tr.innerText.toLowerCase();
                    tr.style.display = (!q || text.includes(q)) ? '' : 'none';
                });
            }
        });
    }

    // Attach CurtissSearchableSelect to inline filters if available
    const fitEl = document.getElementById('filterIssueType');
    const fstEl = document.getElementById('filterStatus');
    const fdpEl = document.getElementById('filterDepartment');
    if (window.CurtissSearchableSelect) {
        if (fitEl) window.CurtissSearchableSelect.attach(fitEl, { placeholder: 'All Types' });
        if (fstEl) window.CurtissSearchableSelect.attach(fstEl, { placeholder: 'All Statuses' });
        if (fdpEl) window.CurtissSearchableSelect.attach(fdpEl, { placeholder: 'All Depts' });
    }
});

// ── Create Modal Logic ──
let rowCounter = 0;

function openCreateIssueModal() {
    document.getElementById('createIssueModal').style.display = 'flex';
    document.getElementById('createIssueForm').reset();
    document.getElementById('issueItemsContainer').innerHTML = '';
    rowCounter = 0;
    handleIssueTypeChange('company_usage');
    addNewItemRow();
}

function closeCreateIssueModal() {
    document.getElementById('createIssueModal').style.display = 'none';
}

function handleIssueTypeChange(type) {
    const accSelect = document.getElementById('form_account_id');
    accSelect.innerHTML = '';

    fetch(`stock_issues_api.php?action=get_accounts&issue_type=${encodeURIComponent(type)}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.accounts) {
                data.accounts.forEach(acc => {
                    const opt = document.createElement('option');
                    opt.value = acc.id;
                    opt.textContent = `[${acc.account_code}] ${acc.account_name} (${acc.account_type.toUpperCase()})`;
                    if (acc.account_code === data.default_code) {
                        opt.selected = true;
                    }
                    accSelect.appendChild(opt);
                });
            }
        });
}

function addNewItemRow() {
    rowCounter++;
    const rId = rowCounter;
    const rowEl = document.createElement('div');
    rowEl.id = `itemRow_${rId}`;
    rowEl.style.cssText = 'background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px; display: grid; grid-template-columns: 2.2fr 1.6fr 100px 100px 110px 36px; gap: 10px; align-items: center;';

    rowEl.innerHTML = `
        <div>
            <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Product Item *</div>
            <input type="text" class="form-control prod-search-input" id="prodSearch_${rId}" placeholder="Scan barcode or type name..." oninput="debounceProductSearch(${rId})" autocomplete="off">
            <input type="hidden" id="prodId_${rId}">
            <div id="prodDropdown_${rId}" style="display: none; position: absolute; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); max-height: 200px; overflow-y: auto; z-index: 2500; width: 340px;"></div>
        </div>
        <div>
            <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Stock Lot (FIFO) *</div>
            <select class="form-control" id="lotSelect_${rId}" onchange="handleLotChange(${rId})" style="font-size: 11.5px;">
                <option value="">Select product first</option>
            </select>
        </div>
        <div>
            <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Available</div>
            <input type="text" class="form-control" id="availStock_${rId}" value="0.00" readonly style="background: #f1f5f9; font-weight: 700; color: #64748b; text-align: right;">
        </div>
        <div>
            <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Qty *</div>
            <input type="number" step="0.01" min="0.01" class="form-control" id="qtyInput_${rId}" value="1.00" oninput="calculateRowTotal(${rId})" style="font-weight: 800; text-align: right;" required>
        </div>
        <div>
            <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Cost (LKR)</div>
            <input type="text" class="form-control" id="costTotal_${rId}" value="0.00" readonly style="background: #f1f5f9; font-weight: 800; color: #0f172a; text-align: right;">
            <input type="hidden" id="unitCost_${rId}" value="0.00">
        </div>
        <div style="text-align: center; padding-top: 14px;">
            <button type="button" onclick="removeItemRow(${rId})" style="background: none; border: none; color: #ef4444; font-size: 18px; cursor: pointer; line-height: 1;" title="Remove item">&times;</button>
        </div>
    `;

    document.getElementById('issueItemsContainer').appendChild(rowEl);
}

function removeItemRow(rId) {
    const el = document.getElementById(`itemRow_${rId}`);
    if (el) el.remove();
    recalculateAllTotals();
}

// Product search debouncer
let searchTimer = null;
function debounceProductSearch(rId) {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        executeProductSearch(rId);
    }, 250);
}

function executeProductSearch(rId) {
    const input = document.getElementById(`prodSearch_${rId}`);
    const drop = document.getElementById(`prodDropdown_${rId}`);
    const q = input.value.trim();

    if (q.length < 1) {
        drop.style.display = 'none';
        return;
    }

    fetch(`stock_issues_api.php?action=search_products&q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.products.length > 0) {
                drop.innerHTML = '';
                data.products.forEach(p => {
                    const item = document.createElement('div');
                    item.style.cssText = 'padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #f1f5f9; font-size: 12px;';
                    item.innerHTML = `
                        <div style="font-weight: 700; color: #0f172a;">${escapeHtml(p.name)}</div>
                        <div style="font-size: 10.5px; color: #64748b;">
                            Barcode: ${escapeHtml(p.barcode)} &bull; Stock: <strong>${parseFloat(p.branch_stock).toFixed(2)}</strong>
                        </div>
                    `;
                    item.onmouseover = () => item.style.background = '#f1f5f9';
                    item.onmouseout = () => item.style.background = '#ffffff';
                    item.onclick = () => selectProductForRow(rId, p);
                    drop.appendChild(item);
                });
                drop.style.display = 'block';
            } else {
                drop.innerHTML = '<div style="padding: 10px; font-size: 11px; color: #94a3b8;">No matching products found</div>';
                drop.style.display = 'block';
            }
        });
}

function selectProductForRow(rId, prod) {
    document.getElementById(`prodId_${rId}`).value = prod.id;
    document.getElementById(`prodSearch_${rId}`).value = prod.name;
    document.getElementById(`prodDropdown_${rId}`).style.display = 'none';

    // Fetch active lots for FIFO allocation
    const lotSel = document.getElementById(`lotSelect_${rId}`);
    lotSel.innerHTML = '<option value="">Loading lots...</option>';

    fetch(`stock_issues_api.php?action=get_product_lots&product_id=${prod.id}`)
        .then(r => r.json())
        .then(data => {
            lotSel.innerHTML = '';
            if (data.success && data.lots.length > 0) {
                data.lots.forEach((lot, idx) => {
                    const opt = document.createElement('option');
                    opt.value = lot.id;
                    opt.dataset.cost = lot.cost;
                    opt.dataset.rem = lot.remaining_quantity;
                    opt.textContent = `Lot #${lot.lot_number} (Avail: ${parseFloat(lot.remaining_quantity).toFixed(2)}, Cost: ${parseFloat(lot.cost).toFixed(2)})`;
                    if (idx === 0) opt.selected = true; // Auto-select oldest FIFO lot
                    lotSel.appendChild(opt);
                });
                handleLotChange(rId);
            } else {
                lotSel.innerHTML = '<option value="">No active stock lots found</option>';
                document.getElementById(`availStock_${rId}`).value = '0.00';
                document.getElementById(`unitCost_${rId}`).value = '0.00';
                calculateRowTotal(rId);
            }
        });
}

function handleLotChange(rId) {
    const lotSel = document.getElementById(`lotSelect_${rId}`);
    const selectedOpt = lotSel.options[lotSel.selectedIndex];
    if (selectedOpt && selectedOpt.value) {
        const cost = parseFloat(selectedOpt.dataset.cost || 0);
        const rem = parseFloat(selectedOpt.dataset.rem || 0);
        document.getElementById(`unitCost_${rId}`).value = cost.toFixed(2);
        document.getElementById(`availStock_${rId}`).value = rem.toFixed(2);
    } else {
        document.getElementById(`unitCost_${rId}`).value = '0.00';
        document.getElementById(`availStock_${rId}`).value = '0.00';
    }
    calculateRowTotal(rId);
}

function calculateRowTotal(rId) {
    const qtyInput = document.getElementById(`qtyInput_${rId}`);
    const availVal = parseFloat(document.getElementById(`availStock_${rId}`).value || 0);
    let qty = parseFloat(qtyInput.value || 0);

    // Enforce strict stock limit: quantity <= available stock
    if (qty > availVal) {
        alert(`Cannot issue ${qty}. Maximum available stock in this lot is ${availVal}.`);
        qty = availVal;
        qtyInput.value = qty.toFixed(2);
    }

    const unitCost = parseFloat(document.getElementById(`unitCost_${rId}`).value || 0);
    const lineTotal = qty * unitCost;

    document.getElementById(`costTotal_${rId}`).value = lineTotal.toFixed(2);
    recalculateAllTotals();
}

function recalculateAllTotals() {
    let totQty = 0;
    let totCost = 0;

    const rows = document.querySelectorAll('#issueItemsContainer > div');
    rows.forEach(r => {
        const idParts = r.id.split('_');
        const rId = idParts[1];
        const q = parseFloat(document.getElementById(`qtyInput_${rId}`)?.value || 0);
        const c = parseFloat(document.getElementById(`costTotal_${rId}`)?.value || 0);
        totQty += q;
        totCost += c;
    });

    document.getElementById('summaryTotalQty').textContent = totQty.toFixed(2);
    document.getElementById('summaryTotalCost').textContent = totCost.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ── Submit Stock Issue Form (Double-Submit Protected) ──
function handleIssueFormSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('submitIssueBtn');
    btn.disabled = true;
    btn.textContent = 'Processing...';

    const items = [];
    const rows = document.querySelectorAll('#issueItemsContainer > div');

    for (let r of rows) {
        const rId = r.id.split('_')[1];
        const prodId = parseInt(document.getElementById(`prodId_${rId}`)?.value || 0);
        const lotId = parseInt(document.getElementById(`lotSelect_${rId}`)?.value || 0);
        const qty = parseFloat(document.getElementById(`qtyInput_${rId}`)?.value || 0);

        if (!prodId) {
            alert('Please select a valid product for all rows.');
            btn.disabled = false;
            btn.textContent = 'Confirm Stock Issue';
            return;
        }

        if (qty <= 0) {
            alert('Quantity must be greater than zero for all rows.');
            btn.disabled = false;
            btn.textContent = 'Confirm Stock Issue';
            return;
        }

        items.push({
            product_id: prodId,
            lot_id: lotId,
            quantity: qty
        });
    }

    if (items.length === 0) {
        alert('Please add at least one product item.');
        btn.disabled = false;
        btn.textContent = 'Confirm Stock Issue';
        return;
    }

    const payload = {
        action: 'create',
        issue_date: document.getElementById('form_issue_date').value,
        issue_type: document.getElementById('form_issue_type').value,
        account_id: parseInt(document.getElementById('form_account_id').value),
        department: document.getElementById('form_department').value.trim(),
        recipient_name: document.getElementById('form_recipient_name').value.trim(),
        reason: document.getElementById('form_reason').value.trim(),
        notes: document.getElementById('form_notes').value.trim(),
        items: items
    };

    fetch('stock_issues_api.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Stock Issue created successfully.');
            window.location.reload();
        } else {
            alert('Error: ' + (data.message || 'Could not create stock issue.'));
            btn.disabled = false;
            btn.textContent = 'Confirm Stock Issue';
        }
    })
    .catch(err => {
        alert('Network error while creating stock issue.');
        btn.disabled = false;
        btn.textContent = 'Confirm Stock Issue';
    });
}

// ── View Details Modal ──
function viewIssueDetails(id) {
    const modal = document.getElementById('detailsModal');
    const body = document.getElementById('detailsModalBody');
    body.innerHTML = '<div style="text-align: center; padding: 40px; color: #64748b;">Loading issue details...</div>';
    modal.style.display = 'flex';

    document.getElementById('detPrintBtn').href = `stock_issue_voucher.php?id=${id}`;

    fetch(`stock_issues_api.php?action=get_details&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.issue) {
                const is = data.issue;
                document.getElementById('detVoucherNumber').textContent = `Stock Issue #${is.issue_number}`;
                document.getElementById('detDateBranch').textContent = `${is.branch_name} &bull; ${is.issue_date}`;

                let itemsHtml = '';
                is.items.forEach((item, idx) => {
                    itemsHtml += `
                        <tr>
                            <td>${idx + 1}</td>
                            <td>
                                <strong>${escapeHtml(item.product_name)}</strong>
                                <div style="font-size: 10px; color: #64748b;">Barcode: ${escapeHtml(item.barcode)}</div>
                            </td>
                            <td><span style="font-family: monospace; font-size: 11px;">${escapeHtml(item.lot_number)}</span></td>
                            <td class="col-right" style="font-weight: 700;">${parseFloat(item.quantity).toFixed(2)}</td>
                            <td class="col-right">${parseFloat(item.unit_cost).toFixed(2)}</td>
                            <td class="col-right" style="font-weight: 800;">${parseFloat(item.total_cost).toFixed(2)}</td>
                        </tr>
                    `;
                });

                body.innerHTML = `
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px;">
                        <div>
                            <div class="kpi-label">Issue Type</div>
                            <div style="font-size: 13px; font-weight: 800; color: #0f172a;">${escapeHtml(is.type_label)}</div>
                        </div>
                        <div>
                            <div class="kpi-label">Department / Recipient</div>
                            <div style="font-size: 13px; font-weight: 700; color: #0f172a;">${escapeHtml(is.recipient_name || is.department || 'Unassigned')}</div>
                        </div>
                        <div>
                            <div class="kpi-label">Status</div>
                            <div><span class="issue-badge ${is.status === 'confirmed' ? 'badge-status-confirmed' : 'badge-status-reversed'}">${escapeHtml(is.status.toUpperCase())}</span></div>
                        </div>
                        <div>
                            <div class="kpi-label">COA Account</div>
                            <div style="font-size: 12px; font-weight: 700; color: #334155;">[${escapeHtml(is.account_code)}] ${escapeHtml(is.account_name)}</div>
                        </div>
                        <div>
                            <div class="kpi-label">Accounting Journal</div>
                            <div style="font-size: 12px; font-weight: 700; color: #2563eb;">${escapeHtml(is.journal_entry_number || 'N/A')}</div>
                        </div>
                        <div>
                            <div class="kpi-label">Issued By</div>
                            <div style="font-size: 12px; font-weight: 700; color: #334155;">${escapeHtml(is.creator_name || 'Admin')}</div>
                        </div>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <span class="kpi-label">Purpose / Description:</span>
                        <div style="font-size: 13px; font-weight: 600; color: #0f172a; margin-top: 2px;">${escapeHtml(is.reason)}</div>
                        ${is.notes ? `<div style="font-size: 11px; color: #64748b; margin-top: 4px;">Notes: ${escapeHtml(is.notes)}</div>` : ''}
                    </div>

                    <table class="prod-table" style="border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 16px;">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Product</th>
                                <th>Lot #</th>
                                <th class="col-right">Qty</th>
                                <th class="col-right">Unit Cost</th>
                                <th class="col-right">Total Cost (LKR)</th>
                            </tr>
                        </thead>
                        <tbody>${itemsHtml}</tbody>
                    </table>

                    <div style="display: flex; justify-content: flex-end; gap: 24px; font-size: 13px; font-weight: 800;">
                        <div>Total Qty: <span style="color: #0f172a;">${parseFloat(is.total_qty).toFixed(2)}</span></div>
                        <div>Total Cost: <span style="color: #2563eb;">LKR ${parseFloat(is.total_cost).toLocaleString('en-US', { minimumFractionDigits: 2 })}</span></div>
                    </div>
                `;
            } else {
                body.innerHTML = '<div style="color: #ef4444; padding: 20px;">Could not load details.</div>';
            }
        });
}

function closeDetailsModal() {
    document.getElementById('detailsModal').style.display = 'none';
}

// ── Reversal Modal Logic ──
function openReverseModal(id, num) {
    document.getElementById('revIssueId').value = id;
    document.getElementById('revIssueNumber').textContent = num;
    document.getElementById('revReason').value = '';
    document.getElementById('reverseModal').style.display = 'flex';
}

function closeReverseModal() {
    document.getElementById('reverseModal').style.display = 'none';
}

function handleReverseSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('submitRevBtn');
    btn.disabled = true;
    btn.textContent = 'Reversing...';

    const id = parseInt(document.getElementById('revIssueId').value);
    const reason = document.getElementById('revReason').value.trim();

    fetch('stock_issues_api.php?action=reverse', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, reason: reason })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Issue reversed successfully.');
            window.location.reload();
        } else {
            alert('Error: ' + (data.message || 'Could not reverse issue.'));
            btn.disabled = false;
            btn.textContent = 'Confirm Reversal';
        }
    })
    .catch(err => {
        alert('Network error while reversing issue.');
        btn.disabled = false;
        btn.textContent = 'Confirm Reversal';
    });
}

// ── Reports Modal Logic ──
function openReportsModal() {
    const modal = document.getElementById('reportsModal');
    const body = document.getElementById('reportsModalBody');
    body.innerHTML = '<div style="text-align: center; padding: 40px; color: #64748b;">Loading usage reports...</div>';
    modal.style.display = 'flex';

    fetch('stock_issues_api.php?action=get_report_data')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.reports) {
                const rep = data.reports;
                let byTypeHtml = '';
                rep.byType.forEach(t => {
                    byTypeHtml += `
                        <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #e2e8f0; font-size: 12px;">
                            <span style="font-weight: 700;">${escapeHtml(t.type_label)} (${t.issue_count} issues)</span>
                            <span style="font-weight: 800; color: #0f172a;">LKR ${parseFloat(t.total_cost).toLocaleString('en-US', { minimumFractionDigits: 2 })}</span>
                        </div>
                    `;
                });

                let byDeptHtml = '';
                rep.byDept.forEach(d => {
                    byDeptHtml += `
                        <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #e2e8f0; font-size: 12px;">
                            <span>${escapeHtml(d.dept_name)}</span>
                            <span style="font-weight: 800;">LKR ${parseFloat(d.total_cost).toLocaleString('en-US', { minimumFractionDigits: 2 })}</span>
                        </div>
                    `;
                });

                let byProdHtml = '';
                rep.byProduct.forEach((p, idx) => {
                    byProdHtml += `
                        <tr>
                            <td>${idx + 1}</td>
                            <td style="font-weight: 700;">${escapeHtml(p.product_name)}</td>
                            <td class="col-right" style="font-weight: 700;">${parseFloat(p.total_qty).toFixed(2)}</td>
                            <td class="col-right" style="font-weight: 800;">${parseFloat(p.total_cost).toFixed(2)}</td>
                        </tr>
                    `;
                });

                body.innerHTML = `
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                            <h4 style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #2563eb; margin: 0 0 10px 0;">Usage by Issue Type</h4>
                            ${byTypeHtml || '<div style="font-size: 11px; color: #94a3b8;">No data</div>'}
                        </div>
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                            <h4 style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f172a; margin: 0 0 10px 0;">Usage by Department</h4>
                            ${byDeptHtml || '<div style="font-size: 11px; color: #94a3b8;">No data</div>'}
                        </div>
                    </div>

                    <h4 style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0f172a; margin: 0 0 8px 0;">Top Issued Products by Cost Value</h4>
                    <table class="prod-table" style="border: 1px solid #e2e8f0; border-radius: 8px;">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Product</th>
                                <th class="col-right" style="width: 100px;">Qty Issued</th>
                                <th class="col-right" style="width: 130px;">Total Cost (LKR)</th>
                            </tr>
                        </thead>
                        <tbody>${byProdHtml || '<tr><td colspan="4" style="text-align: center; color: #94a3b8; padding: 16px;">No product issue data available.</td></tr>'}</tbody>
                    </table>
                `;
            }
        });
}

function closeReportsModal() {
    document.getElementById('reportsModal').style.display = 'none';
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
</script>
