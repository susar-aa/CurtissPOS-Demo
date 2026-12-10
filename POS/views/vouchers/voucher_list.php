<?php
/**
 * Curtiss POS - Gift Voucher Management View (CURTISS_MASTER_RULES Enforced)
 * Fixed viewport height calc(100vh - 110px), internal scrolling table (.prod-table-scroll),
 * 48px row heights, sticky uppercase headers, alternating zebra striping,
 * theme-matched status badges, full-row click for details drawer,
 * floating top-right header action bar (#curtiss-floating-header-right),
 * Trash Bin soft-delete/restore support, and universal realtime search.
 */
$canManage = Auth::hasPermission('vouchers.manage') && !Auth::isSpecialUser();
?>
<link rel="stylesheet" href="assets/css/curtiss_select.css">

<!-- Floating Top-Right Action Header Container -->
<div id="curtiss-floating-header-right" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px;">
    <!-- Status Filter Form -->
    <form method="GET" action="vouchers.php" id="headerVoucherFilterForm" style="margin: 0; padding: 0; display: flex; align-items: center; gap: 8px;">
        <?php if (!empty($view)): ?>
            <input type="hidden" name="view" value="<?= View::escape($view) ?>">
        <?php endif; ?>
        <?php if (!empty($limit)): ?>
            <input type="hidden" name="limit" value="<?= (int)$limit ?>">
        <?php endif; ?>
        <select name="status" id="headerVoucherStatusSelect" class="curtiss-select-enhance" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; background: rgba(255,255,255,0.96); border: 1px solid rgba(226,232,240,0.9); color: #0f172a; min-width: 150px;" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="active" <?= ($statusFilter === 'active') ? 'selected' : '' ?>>Active</option>
            <option value="redeemed" <?= ($statusFilter === 'redeemed') ? 'selected' : '' ?>>Redeemed</option>
            <option value="expired" <?= ($statusFilter === 'expired') ? 'selected' : '' ?>>Expired</option>
            <option value="cancelled" <?= ($statusFilter === 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
        </select>
    </form>



    <?php if ($view === 'deleted'): ?>
        <a href="vouchers.php" class="inv-btn inv-btn-ghost" style="height: 34px; min-height: 34px; line-height: 32px; padding: 0 12px; background: #ffffff; color: #0f172a; border-color: #cbd5e1;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Active Vouchers</span>
        </a>
    <?php else: ?>
        <a href="vouchers.php?view=deleted" class="inv-btn" style="height: 34px; min-height: 34px; line-height: 32px; padding: 0 12px; color: #dc2626; background: #fef2f2; border: 1px solid #fca5a5;" title="View Trash Bin">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
            <span>Trash Bin</span>
        </a>
    <?php endif; ?>
</div>

<style>
/* ── Master Theme & Typography ── */
.inv-title {
    font-size: 1.35rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.025em;
    line-height: 1.2;
}

.inv-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 14px;
    height: 34px;
    min-height: 34px;
    line-height: 32px;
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
    background: rgba(255,255,255,0.9);
    border-color: rgba(226,232,240,0.9);
    color: #0f172a;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}
.inv-btn-ghost:hover {
    background: #ffffff;
    border-color: #cbd5e1;
    transform: translateY(-1px);
}
.inv-btn-primary {
    background: #0f172a;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(15,23,42,0.2);
}
.inv-btn-primary:hover {
    background: #1e293b;
    transform: translateY(-1px);
}
.inv-btn-danger {
    background: #dc2626;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(220,38,38,0.2);
}
.inv-btn-danger:hover {
    background: #b91c1c;
    transform: translateY(-1px);
}
.inv-btn-success {
    background: #166534;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(22,101,52,0.2);
}
.inv-btn-success:hover {
    background: #14532d;
    transform: translateY(-1px);
}

/* ── Standard 48px Table & Zebra Striping ── */
.prod-table-panel {
    background: rgba(255,255,255,0.96);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(226, 232, 240, 0.9);
    border-radius: 14px;
    box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}
.prod-table-scroll {
    overflow-y: auto;
    flex: 1;
    min-height: 0;
}
.prod-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 12.5px;
}
.prod-table thead th {
    background: #f8fafc;
    color: #64748b;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    padding: 10px 14px;
    border-bottom: 1px solid #e2e8f0;
    position: sticky;
    top: 0;
    z-index: 10;
    text-align: left;
    white-space: nowrap;
}
.prod-table thead th.col-right { text-align: right; }
.prod-table thead th.col-center { text-align: center; }

.prod-table tbody tr {
    height: 48px;
    min-height: 48px;
    transition: background 0.15s ease;
}
.prod-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
.prod-table tbody tr:nth-child(odd)  { background: #ffffff; }
.prod-table tbody tr:hover            { background: #f1f5f9 !important; }

.prod-table td {
    height: 48px;
    padding: 0 14px;
    font-size: 12.5px;
    color: #1e293b;
    vertical-align: middle;
    box-sizing: border-box;
    border-bottom: 1px solid #f1f5f9;
}
.prod-table td.col-right { text-align: right; }
.prod-table td.col-center { text-align: center; }

/* ── Badges & In-Cell Buttons (28px) ── */
.prod-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 12px;
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.02em;
    white-space: nowrap;
    border: 1px solid transparent;
    box-sizing: border-box;
    text-transform: uppercase;
}
.prod-badge .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
}
.prod-badge-active {
    background: #dcfce7;
    color: #15803d;
    border-color: #bbf7d0;
}
.prod-badge-active .dot {
    background: #16a34a;
}
.prod-badge-redeemed {
    background: #e0f2fe;
    color: #0284c7;
    border-color: #bae6fd;
}
.prod-badge-redeemed .dot {
    background: #0284c7;
}
.prod-badge-expired {
    background: #fef3c7;
    color: #b45309;
    border-color: #fde68a;
}
.prod-badge-expired .dot {
    background: #f59e0b;
}
.prod-badge-inactive {
    background: #fee2e2;
    color: #b91c1c;
    border-color: #fecdd3;
}
.prod-badge-inactive .dot {
    background: #dc2626;
}

.prod-act-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    padding: 0 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
    box-sizing: border-box;
}

.inv-code-pill {
    display: inline-block;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11px;
    font-weight: 800;
    background: #f1f5f9;
    color: #0f172a;
    padding: 2px 8px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
}

/* ── Pagination Footer ── */
.prod-table-footer {
    flex-shrink: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    font-size: 12px;
    flex-wrap: wrap;
    gap: 8px;
}
.page-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 0 12px;
    height: 28px;
    line-height: 26px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #0f172a;
    text-decoration: none;
    transition: all 0.15s ease;
}
.page-pill:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
}

/* ── Drawers (480px width) ── */
.inv-drawer-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(15, 23, 42, 0.4);
    backdrop-filter: blur(4px);
    z-index: 2000;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.25s ease;
}
.inv-drawer-backdrop.active {
    opacity: 1;
    pointer-events: auto;
}
.inv-drawer {
    position: fixed;
    top: 0;
    right: -520px;
    width: 480px;
    max-width: 92vw;
    height: 100vh;
    background: #ffffff;
    box-shadow: -10px 0 40px rgba(0, 0, 0, 0.15);
    z-index: 2001;
    transition: right 0.28s cubic-bezier(0.16, 1, 0.3, 1);
    display: flex;
    flex-direction: column;
}
.inv-drawer-backdrop.active .inv-drawer {
    right: 0;
}
.inv-drawer-header {
    padding: 1.1rem 1.4rem;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8fafc;
}
.inv-drawer-body {
    padding: 1.4rem;
    overflow-y: auto;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 1.1rem;
}
.inv-drawer-footer {
    padding: 0.85rem 1.4rem;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}
.inv-drawer-close {
    background: transparent;
    border: none;
    color: #64748b;
    cursor: pointer;
    padding: 4px;
    border-radius: 6px;
}
.inv-drawer-close:hover {
    background: #e2e8f0;
    color: #0f172a;
}

/* ── Modals ── */
.inv-modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(4px);
    z-index: 2100;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
}
.inv-modal-backdrop.active {
    display: flex;
}
.inv-modal-box {
    background: #ffffff;
    border-radius: 16px;
    width: 100%;
    max-width: 540px;
    max-height: 90vh;
    box-shadow: 0 20px 40px rgba(0,0,0,0.18);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    animation: modalSlideUp 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes modalSlideUp {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}
.inv-modal-header {
    padding: 1.1rem 1.4rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-shrink: 0;
}
.inv-modal-body {
    padding: 1.25rem 1.4rem;
    display: flex;
    flex-direction: column;
    gap: 1.1rem;
    flex: 1;
    min-height: 0;
    overflow-y: auto;
}
.inv-modal-footer {
    padding: 0.85rem 1.4rem;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}
.inv-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.inv-label {
    font-size: 0.72rem;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.inv-input {
    width: 100%;
    height: 36px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 0 12px;
    font-size: 12.5px;
    color: #0f172a;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s ease;
}
.inv-input:focus {
    border-color: #0f172a;
}
</style>

<!-- Fixed Viewport Workspace -->
<div style="width: 100%; max-width: 100%; height: calc(100vh - 110px); display: flex; flex-direction: column; box-sizing: border-box; overflow: hidden; padding-bottom: 8px;">

    <!-- Page Header (Headline Only) -->
    <div class="inv-header" style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></div>
            <h1 class="inv-title" style="margin: 0;"><?= $view === 'deleted' ? 'Gift Vouchers - Trash Bin' : 'Gift Vouchers' ?></h1>
        </div>
    </div>

    <?php if (!empty($successMsg)): ?>
        <div style="flex-shrink: 0; background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; padding: 10px 14px; border-radius: 10px; font-size: 12px; font-weight: 700; margin-bottom: 0.65rem;">
            <?= View::escape($successMsg) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMsg)): ?>
        <div style="flex-shrink: 0; background: #ffe4e6; border: 1px solid #fecdd3; color: #be123c; padding: 10px 14px; border-radius: 10px; font-size: 12px; font-weight: 700; margin-bottom: 0.65rem;">
            <?= View::escape($errorMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Summary Statistics Cards Grid (Fixed Shrink) -->
    <div style="flex-shrink: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem; margin-bottom: 0.75rem;">
        <!-- Active Vouchers -->
        <div style="background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(16px); border: 1px solid rgba(226, 232, 240, 0.9); border-radius: 12px; padding: 0.9rem 1.1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Active Vouchers</div>
                <div style="font-size: 1.3rem; font-weight: 800; color: #166534; margin-top: 2px;"><?= number_format((int)($stats['active_vouchers'] ?? 0)) ?></div>
                <div style="font-size: 11px; font-weight: 700; font-family: ui-monospace, monospace; color: #16a34a; margin-top: 1px;">
                    LKR <?= number_format((float)($stats['active_amount'] ?? 0), 2) ?>
                </div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="8" x2="7" y2="16"/><line x1="11" y1="8" x2="11" y2="16"/><line x1="15" y1="8" x2="17" y2="16"/></svg>
            </div>
        </div>

        <!-- Redeemed Vouchers -->
        <div style="background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(16px); border: 1px solid rgba(226, 232, 240, 0.9); border-radius: 12px; padding: 0.9rem 1.1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Redeemed Vouchers</div>
                <div style="font-size: 1.3rem; font-weight: 800; color: #0284c7; margin-top: 2px;"><?= number_format((int)($stats['redeemed_vouchers'] ?? 0)) ?></div>
                <div style="font-size: 11px; font-weight: 700; font-family: ui-monospace, monospace; color: #0284c7; margin-top: 1px;">
                    LKR <?= number_format((float)($stats['redeemed_amount'] ?? 0), 2) ?>
                </div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #f0f9ff; color: #0284c7; display: flex; align-items: center; justify-content: center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>

        <!-- Expired / Cancelled -->
        <div style="background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(16px); border: 1px solid rgba(226, 232, 240, 0.9); border-radius: 12px; padding: 0.9rem 1.1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Expired / Cancelled</div>
                <div style="font-size: 1.3rem; font-weight: 800; color: #b45309; margin-top: 2px;"><?= number_format((int)($stats['expired_vouchers'] ?? 0)) ?></div>
                <div style="font-size: 10.5px; color: #94a3b8; margin-top: 1px;">Inactive obligations</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #fffbeb; color: #b45309; display: flex; align-items: center; justify-content: center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
        </div>

        <!-- Total Issued -->
        <div style="background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(16px); border: 1px solid rgba(226, 232, 240, 0.9); border-radius: 12px; padding: 0.9rem 1.1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.02); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <div style="font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Total Issued</div>
                <div style="font-size: 1.3rem; font-weight: 800; color: #0f172a; margin-top: 2px;"><?= number_format((int)($stats['total_vouchers'] ?? 0)) ?></div>
                <div style="font-size: 10.5px; color: #94a3b8; margin-top: 1px;">Lifetime generated</div>
            </div>
            <div style="width: 38px; height: 38px; border-radius: 8px; background: #f8fafc; color: #0f172a; display: flex; align-items: center; justify-content: center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
        </div>
    </div>

    <!-- Main Table Panel & Internal Scroll (Flex 1) -->
    <div class="prod-table-panel" style="flex: 1; min-height: 0; display: flex; flex-direction: column;">
        <div class="prod-table-scroll">
            <table class="prod-table" id="vouchersTable">
                <thead>
                    <tr>
                        <th style="width: 170px;">Voucher Code</th>
                        <th class="col-right" style="width: 130px;">Amount (LKR)</th>
                        <th style="width: 110px;">Issue Date</th>
                        <th style="width: 130px;">Expiry Date</th>
                        <th style="width: 120px;">Payment Method</th>
                        <th style="width: 130px;">Issued By</th>
                        <th style="width: 130px;">Redeemed In</th>
                        <th class="col-center" style="width: 110px;">Status</th>
                        <th class="col-right" style="width: 120px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vouchers)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: #94a3b8; padding: 2.5rem 1rem; font-weight: 500;">
                                No gift vouchers found matching criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($vouchers as $v): ?>
                            <?php
                            $st = strtolower($v['status']);
                            $rawAmt = (float)$v['amount'];
                            $formattedAmt = number_format($rawAmt, 2);

                            $searchData = strtolower(implode(' ', [
                                $v['voucher_code'],
                                '#' . $v['id'],
                                $v['id'],
                                (string)$rawAmt,
                                (string)$formattedAmt,
                                'LKR ' . $formattedAmt,
                                $v['issue_date'] ?? '',
                                $v['expiry_date'] ?? '',
                                $v['payment_method'] ?? '',
                                $v['creator_name'] ?? '',
                                $v['redeemed_invoice_no'] ?? '',
                                $v['notes'] ?? '',
                                $st
                            ]));
                            ?>
                            <tr class="inv-row" data-voucher-id="<?= (int)$v['id'] ?>" data-search="<?= View::escape($searchData) ?>" onclick="openVoucherDrawer(<?= htmlspecialchars(json_encode($v)) ?>)" style="cursor: pointer;">
                                <td>
                                    <span class="inv-code-pill" style="color: #0284c7; background: #e0f2fe; border-color: #bae6fd; font-size: 11px;">
                                        <?= View::escape($v['voucher_code']) ?>
                                    </span>
                                    <span style="font-size: 10.5px; color: #94a3b8; margin-left: 4px;">#<?= (int)$v['id'] ?></span>
                                </td>
                                <td class="col-right" style="font-weight: 800; font-family: ui-monospace, monospace; color: #0f172a;">
                                    <?= is_numeric($v['amount']) ? number_format((float)$v['amount'], 2) : View::escape($v['amount']) ?>
                                </td>
                                <td style="color: #475569; font-weight: 600; font-size: 12px;"><?= View::escape($v['issue_date']) ?></td>
                                <td style="color: #475569; font-weight: 600; font-size: 12px;">
                                    <?= View::escape($v['expiry_date']) ?>
                                    <?php if ($st === 'active' && strtotime($v['expiry_date']) <= strtotime('+7 days')): ?>
                                        <span class="inv-code-pill" style="font-size: 9.5px; color: #b45309; background: #fef3c7; border-color: #fde68a; margin-left: 2px;">Soon</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-size: 11.5px; font-weight: 600; color: #334155;"><?= View::escape($v['payment_method'] ?? 'Cash Drawer') ?></span>
                                </td>
                                <td style="font-weight: 600; color: #334155; font-size: 12px;"><?= View::escape($v['creator_name'] ?? 'System') ?></td>
                                <td>
                                    <?php if (!empty($v['redeemed_invoice_no'])): ?>
                                        <span class="inv-code-pill" style="color: #059669; background: #d1fae5; border-color: #a7f3d0;">#<?= View::escape($v['redeemed_invoice_no']) ?></span>
                                    <?php else: ?>
                                        <span style="color: #cbd5e1; font-size: 11px;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-center">
                                    <?php if ($view === 'deleted'): ?>
                                        <span class="prod-badge prod-badge-inactive"><span class="dot"></span>Deleted</span>
                                    <?php elseif ($st === 'active'): ?>
                                        <span class="prod-badge prod-badge-active"><span class="dot"></span>Active</span>
                                    <?php elseif ($st === 'redeemed'): ?>
                                        <span class="prod-badge prod-badge-redeemed"><span class="dot"></span>Redeemed</span>
                                    <?php elseif ($st === 'expired'): ?>
                                        <span class="prod-badge prod-badge-expired"><span class="dot"></span>Expired</span>
                                    <?php else: ?>
                                        <span class="prod-badge prod-badge-inactive"><span class="dot"></span>Cancelled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-right" onclick="event.stopPropagation()">
                                    <?php if ($view === 'deleted'): ?>
                                        <button type="button" class="prod-act-btn" onclick="restoreVoucher(<?= (int)$v['id'] ?>)" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;">
                                            Restore
                                        </button>
                                    <?php else: ?>
                                        <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                            <?php if ($st === 'active' && $canManage): ?>
                                                <button type="button" class="prod-act-btn" onclick="cancelVoucher(<?= (int)$v['id'] ?>, '<?= View::escape($v['voucher_code']) ?>')" style="color: #b45309; background: #fffbeb; border: 1px solid #fde68a;" title="Cancel Voucher">
                                                    Cancel
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($st !== 'redeemed' && $canManage): ?>
                                                <button type="button" class="prod-act-btn" onclick="deleteVoucher(<?= (int)$v['id'] ?>, '<?= View::escape($v['voucher_code']) ?>')" style="color: #dc2626; background: #fef2f2; border: 1px solid #fca5a5;" title="Move to Trash Bin">
                                                    Delete
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="prod-table-footer">
            <div style="color: #64748b; font-weight: 600;">
                <?php
                $startItem = $totalItems > 0 ? (($page - 1) * $limit) + 1 : 0;
                $endItem = min($totalItems, $page * $limit);
                ?>
                Showing <strong style="color: #0f172a;"><?= $startItem ?></strong> to <strong style="color: #0f172a;"><?= $endItem ?></strong> of <strong style="color: #0f172a;"><?= number_format($totalItems) ?></strong> entries
            </div>
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="color: #64748b; font-weight: 700; font-size: 11px; text-transform: uppercase;">Per page:</span>
                    <select id="voucherLimitSelect" onchange="changeVoucherPageSize(this.value)" style="height: 28px; padding: 0 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12px; font-weight: 700; color: #0f172a; background: #ffffff;">
                        <?php foreach ([25, 50, 75, 100, 500] as $lim): ?>
                            <option value="<?= $lim ?>" <?= ($limit === $lim) ? 'selected' : '' ?>><?= $lim ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display: flex; gap: 6px;">
                    <?php if ($page > 1): ?>
                        <a href="vouchers.php?page=<?= $page - 1 ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&view=<?= urlencode($view) ?>" class="page-pill">‹ Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="vouchers.php?page=<?= $page + 1 ?>&limit=<?= $limit ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&view=<?= urlencode($view) ?>" class="page-pill">Next ›</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Slide-in Voucher Preview & Details Side Panel Drawer -->
<div class="inv-drawer-backdrop" id="voucherDrawerBackdrop" onclick="closeVoucherDrawer()">
    <div class="inv-drawer" onclick="event.stopPropagation()">
        <div class="inv-drawer-header">
            <div>
                <span class="inv-code-pill" id="drawerVoucherCode" style="font-size: 0.85rem; color: #0284c7; background: #e0f2fe; border-color: #bae6fd;"></span>
                <span id="drawerVoucherStatusBadge" style="margin-left: 6px;"></span>
            </div>
            <button type="button" class="inv-drawer-close" onclick="closeVoucherDrawer()" title="Close side panel">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="inv-drawer-body">
            <!-- Visual Voucher Preview Card -->
            <div style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); border-radius: 16px; padding: 20px; color: #ffffff; box-shadow: 0 10px 25px rgba(15,23,42,0.3); position: relative; overflow: hidden;">
                <div style="position: absolute; right: -20px; bottom: -20px; opacity: 0.08; color: #ffffff;">
                    <svg width="180" height="180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="8" x2="7" y2="16"/><line x1="11" y1="8" x2="11" y2="16"/><line x1="15" y1="8" x2="17" y2="16"/></svg>
                </div>
                <div style="font-size: 0.68rem; font-weight: 800; color: #38bdf8; text-transform: uppercase; letter-spacing: 0.1em;">CURTISS POS GIFT VOUCHER</div>
                <div id="drawerPreviewCode" style="font-size: 1.25rem; font-weight: 800; font-family: ui-monospace, monospace; margin-top: 6px; letter-spacing: 0.05em; color: #ffffff;"></div>
                <div style="margin-top: 16px; display: flex; justify-content: space-between; align-items: flex-end;">
                    <div>
                        <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase;">VALUE</div>
                        <div id="drawerPreviewAmount" style="font-size: 1.5rem; font-weight: 800; font-family: ui-monospace, monospace; color: #4ade80;"></div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase;">VALID UNTIL</div>
                        <div id="drawerPreviewExpiry" style="font-size: 0.88rem; font-weight: 700; color: #e2e8f0;"></div>
                    </div>
                </div>
            </div>

            <!-- Details Grid -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 10px; padding: 10px 12px;">
                    <span style="font-size: 0.65rem; font-weight: 800; color: #64748b; text-transform: uppercase;">ISSUE DATE</span>
                    <div id="drawerIssueDate" style="font-size: 0.88rem; font-weight: 700; color: #0f172a; margin-top: 2px;"></div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 10px; padding: 10px 12px;">
                    <span style="font-size: 0.65rem; font-weight: 800; color: #64748b; text-transform: uppercase;">PAYMENT METHOD</span>
                    <div id="drawerPaymentMethod" style="font-size: 0.88rem; font-weight: 700; color: #0f172a; margin-top: 2px;"></div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 10px; padding: 10px 12px;">
                    <span style="font-size: 0.65rem; font-weight: 800; color: #64748b; text-transform: uppercase;">ISSUED BY</span>
                    <div id="drawerCreatorName" style="font-size: 0.88rem; font-weight: 700; color: #0f172a; margin-top: 2px;"></div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 10px; padding: 10px 12px;">
                    <span style="font-size: 0.65rem; font-weight: 800; color: #64748b; text-transform: uppercase;">STATUS</span>
                    <div id="drawerStatusText" style="font-size: 0.88rem; font-weight: 700; margin-top: 2px;"></div>
                </div>
            </div>

            <div style="background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 10px; padding: 10px 12px;">
                <span style="font-size: 0.65rem; font-weight: 800; color: #64748b; text-transform: uppercase;">NOTES / OCCASION</span>
                <div id="drawerNotes" style="font-size: 0.85rem; color: #334155; margin-top: 2px;"></div>
            </div>

            <!-- Issued & Redemption Info Boxes -->
            <div id="drawerIssuedBox" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; display: none;">
                <span style="font-size: 0.68rem; font-weight: 800; color: #475569; text-transform: uppercase;">ISSUANCE INFO</span>
                <div style="font-size: 0.88rem; font-weight: 700; color: #0f172a; margin-top: 2px;">
                    Issued on Invoice: <span id="drawerIssuedInvoice" style="font-family: monospace; color: #7c3aed;"></span>
                </div>
            </div>

            <!-- Redemption Info Box -->
            <div id="drawerRedemptionBox" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 12px; display: none;">
                <span style="font-size: 0.68rem; font-weight: 800; color: #166534; text-transform: uppercase;">REDEMPTION INFO</span>
                <div style="font-size: 0.88rem; font-weight: 700; color: #14532d; margin-top: 2px;">
                    Redeemed on Invoice: <span id="drawerRedeemedInvoice" style="font-family: monospace;"></span>
                </div>
            </div>

            <!-- Drawer Actions -->
            <div id="drawerActionContainer" style="margin-top: 6px;"></div>
        </div>
        <div class="inv-drawer-footer">
            <button type="button" class="inv-btn inv-btn-ghost" onclick="closeVoucherDrawer()">Close Panel</button>
        </div>
    </div>
</div>



<script src="assets/js/curtiss_select.js"></script>
<script>
window.CAN_MANAGE_VOUCHERS = <?= $canManage ? 'true' : 'false' ?>;

document.addEventListener('DOMContentLoaded', () => {
    // Register Real-time Search Hook on Floating Bottom Nav Bar
    function registerBottomSearch() {
        if (window.CurtissNav && window.CurtissNav.enablePageSearch) {
            window.CurtissNav.enablePageSearch({
                placeholder: 'Search Voucher Code, Amount, Issuer, Invoice...',
                onSearch: function(query) {
                    filterVouchersTableRealtime(query);
                },
                onEnter: function(query) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('search', query);
                    url.searchParams.set('page', 1);
                    window.location.href = url.toString();
                }
            });
        } else {
            setTimeout(registerBottomSearch, 50);
        }
    }
    registerBottomSearch();

    document.querySelectorAll('.curtiss-select-enhance').forEach(el => {
        if (window.CurtissSearchableSelect) {
            CurtissSearchableSelect.attach(el);
        }
    });

    // Keyboard navigation: Enter moves to next input field
    const modalForm = document.getElementById('issueVoucherForm');
    if (modalForm) {
        const inputs = Array.from(modalForm.querySelectorAll('input:not([type="hidden"]), select, textarea'));
        inputs.forEach((input, idx) => {
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
                    e.preventDefault();
                    if (idx < inputs.length - 1) {
                        inputs[idx + 1].focus();
                    } else {
                        modalForm.requestSubmit();
                    }
                }
            });
        });
    }
});

function handleFormSubmit(form) {
    const btn = form.querySelector('button[type="submit"]');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span>Processing...</span>';
    }
}

function filterVouchersTableRealtime(query) {
    const q = (query || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#vouchersTable tbody tr.inv-row');

    rows.forEach(tr => {
        if (!q) {
            tr.style.display = '';
            return;
        }
        // Exclude action column cells from text matching
        const dataCells = Array.from(tr.querySelectorAll('td:not(.col-right:last-child)'));
        const rowText = dataCells.map(td => td.textContent).join(' ').toLowerCase();
        const searchAttr = (tr.getAttribute('data-search') || '').toLowerCase();

        if (rowText.includes(q) || searchAttr.includes(q)) {
            tr.style.display = '';
        } else {
            tr.style.display = 'none';
        }
    });
}

function changeVoucherPageSize(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('limit', val);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

function cancelVoucher(id, code) {
    if (!confirm(`Are you sure you want to cancel gift voucher ${code}?`)) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'vouchers.php';
    form.innerHTML = `
        <input type="hidden" name="action" value="cancel_voucher">
        <input type="hidden" name="id" value="${id}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function deleteVoucher(id, code) {
    if (!confirm(`Are you sure you want to move gift voucher ${code} to the Trash Bin?`)) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'vouchers.php';
    form.innerHTML = `
        <input type="hidden" name="action" value="delete_voucher">
        <input type="hidden" name="id" value="${id}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function restoreVoucher(id) {
    if (!confirm('Are you sure you want to restore this gift voucher?')) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'vouchers.php';
    form.innerHTML = `
        <input type="hidden" name="action" value="restore_voucher">
        <input type="hidden" name="id" value="${id}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function openIssueVoucherModal() {
    document.getElementById('issueVoucherForm').reset();
    document.getElementById('issueVoucherModal').classList.add('active');
}

function closeIssueVoucherModal() {
    document.getElementById('issueVoucherModal').classList.remove('active');
}

function openVoucherDrawer(voucher) {
    const backdrop = document.getElementById('voucherDrawerBackdrop');
    backdrop.classList.add('active');

    const st = (voucher.status || 'active').toLowerCase();

    document.getElementById('drawerVoucherCode').textContent = voucher.voucher_code || 'N/A';
    document.getElementById('drawerPreviewCode').textContent = voucher.voucher_code || 'N/A';
    document.getElementById('drawerPreviewAmount').textContent = 'LKR ' + parseFloat(voucher.amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('drawerPreviewExpiry').textContent = voucher.expiry_date || 'N/A';

    const statusBadge = document.getElementById('drawerVoucherStatusBadge');
    if (st === 'active') {
        statusBadge.className = 'prod-badge prod-badge-active';
        statusBadge.innerHTML = '<span class="dot"></span>ACTIVE';
    } else if (st === 'redeemed') {
        statusBadge.className = 'prod-badge prod-badge-redeemed';
        statusBadge.innerHTML = '<span class="dot"></span>REDEEMED';
    } else if (st === 'expired') {
        statusBadge.className = 'prod-badge prod-badge-expired';
        statusBadge.innerHTML = '<span class="dot"></span>EXPIRED';
    } else {
        statusBadge.className = 'prod-badge prod-badge-inactive';
        statusBadge.innerHTML = '<span class="dot"></span>' + st.toUpperCase();
    }

    document.getElementById('drawerIssueDate').textContent = voucher.issue_date || 'N/A';
    document.getElementById('drawerPaymentMethod').textContent = voucher.payment_method || 'Cash Drawer';
    document.getElementById('drawerCreatorName').textContent = voucher.creator_name || 'System';
    document.getElementById('drawerStatusText').textContent = st.toUpperCase();
    document.getElementById('drawerNotes').textContent = voucher.notes || 'No notes provided.';

    const issuedBox = document.getElementById('drawerIssuedBox');
    if (voucher.issued_invoice_no) {
        document.getElementById('drawerIssuedInvoice').textContent = '#' + voucher.issued_invoice_no;
        if (issuedBox) issuedBox.style.display = 'block';
    } else {
        if (issuedBox) issuedBox.style.display = 'none';
    }

    const redemptionBox = document.getElementById('drawerRedemptionBox');
    if (voucher.redeemed_invoice_no) {
        document.getElementById('drawerRedeemedInvoice').textContent = '#' + voucher.redeemed_invoice_no;
        redemptionBox.style.display = 'block';
    } else {
        redemptionBox.style.display = 'none';
    }

    const actionContainer = document.getElementById('drawerActionContainer');
    if (st === 'active' && window.CAN_MANAGE_VOUCHERS) {
        actionContainer.innerHTML = `
            <div style="display: flex; gap: 8px;">
                <button type="button" class="inv-btn inv-btn-danger" style="flex: 1; justify-content: center; font-size: 12px; height: 34px;" onclick="cancelVoucher(${voucher.id}, '${voucher.voucher_code}')">
                    Cancel Voucher
                </button>
                <button type="button" class="inv-btn" style="flex: 1; justify-content: center; font-size: 12px; height: 34px; color: #dc2626; background: #fef2f2; border: 1px solid #fca5a5;" onclick="deleteVoucher(${voucher.id}, '${voucher.voucher_code}')">
                    Trash Voucher
                </button>
            </div>
        `;
    } else {
        actionContainer.innerHTML = '';
    }
}

function closeVoucherDrawer() {
    document.getElementById('voucherDrawerBackdrop').classList.remove('active');
}
</script>
