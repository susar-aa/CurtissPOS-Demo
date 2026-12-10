<?php
/**
 * Curtiss POS - Card Machine Management Master View
 * Standardized to Curtiss Master Rules:
 * - Fixed screen viewport & internal scrolling (calc(100vh - 110px))
 * - Sticky uppercase table headers
 * - Standard 48px row heights & Curtiss zebra striping (rgba(248, 250, 252, 0.57))
 * - Floating top-right header action bar (#curtiss-floating-header-right)
 * - 34px inline filter controls with CurtissSearchableSelect comboboxes
 * - Theme-matched 28px status badges & action buttons
 * - Universal real-time floating search via CurtissNav.enablePageSearch
 * - Soft-delete Trash Bin system
 */
?>
<meta name="csrf-token" content="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="assets/css/curtiss_select.css">
<script src="assets/js/curtiss_select.js"></script>

<!-- Floating Top-Right Action Header Buttons -->
<div id="curtiss-floating-header-right" class="no-print" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px;">
    <?php if (($view ?? 'active') === 'deleted'): ?>
    <a href="card_machines.php" class="inv-btn inv-btn-ghost" style="color: #1e293b; border-color: #cbd5e1; background: #ffffff;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
        Active Machines
    </a>
    <?php else: ?>
    <a href="card_machines.php?view=deleted" class="inv-btn inv-btn-danger" style="color: #dc2626; background: #fef2f2; border-color: #fca5a5;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
        Trash Bin
    </a>
    <?php if (Auth::hasPermission('manage_bank_accounts')): ?>
    <button type="button" class="inv-btn inv-btn-primary" onclick="openMachineModal()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
        + Add Card Machine
    </button>
    <?php endif; ?>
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
    margin: 0;
}

/* ── Standard 34px Buttons ── */
.inv-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 34px;
    min-height: 34px;
    padding: 0 16px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.18s ease;
    white-space: nowrap;
    box-sizing: border-box;
    font-family: inherit;
}
.inv-btn-primary {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.18);
}
.inv-btn-primary:hover {
    background: #1e293b;
    color: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.28);
}
.inv-btn-ghost {
    background: #ffffff;
    border-color: #cbd5e1;
    color: #0f172a;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}
.inv-btn-ghost:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    transform: translateY(-1px);
}
.inv-btn-danger {
    color: #dc2626;
    background: #fef2f2;
    border-color: #fca5a5;
}
.inv-btn-danger:hover {
    background: #fee2e2;
    border-color: #f87171;
    transform: translateY(-1px);
}

/* ── Table Panel & Layout ── */
.prod-table-panel {
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.prod-table-scroll {
    overflow-y: auto;
    flex: 1;
    min-height: 0;
}
.prod-table {
    width: 100%;
    border-collapse: collapse;
    border-spacing: 0;
    font-family: inherit;
    font-size: 12.5px;
}
.prod-table thead th {
    position: sticky;
    top: 0;
    z-index: 10;
    height: 40px;
    background: #f8fafc;
    color: #64748b;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    padding: 10px 14px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    white-space: nowrap;
    box-sizing: border-box;
}
.prod-table thead th.col-right,
.prod-table td.col-right { text-align: right !important; }
.prod-table thead th.col-center,
.prod-table td.col-center { text-align: center !important; }

/* ── 48px Row Height & Curtiss Zebra Striping ── */
.prod-table tbody tr {
    height: 48px;
    min-height: 48px;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.12s ease;
    cursor: pointer;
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
.prod-table td {
    height: 48px;
    padding: 0 14px;
    font-size: 12.5px;
    color: #1e293b;
    vertical-align: middle;
    box-sizing: border-box;
}

/* ── Theme 28px Badges & Action Buttons ── */
.prod-badge {
    height: 28px;
    min-height: 28px;
    line-height: 26px;
    padding: 0 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.03em;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    box-sizing: border-box;
    white-space: nowrap;
    border: 1px solid transparent;
    user-select: none;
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
    border-color: #86efac;
}
.prod-badge-active .dot {
    background: #16a34a;
}
.prod-badge-inactive {
    background: #fee2e2;
    color: #b91c1c;
    border-color: #fca5a5;
}
.prod-badge-inactive .dot {
    background: #dc2626;
}

.prod-act-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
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
    transition: all 0.15s ease;
    font-family: inherit;
    text-decoration: none;
    box-sizing: border-box;
    white-space: nowrap;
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
    border-color: #f87171;
}
.prod-act-restore {
    background: #f0fdf4;
    border-color: #86efac;
    color: #166534;
}
.prod-act-restore:hover {
    background: #dcfce7;
    border-color: #4ade80;
}

/* ── Modal Dialog ── */
.curtiss-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
}
.curtiss-modal-card {
    background: #ffffff;
    width: 100%;
    max-width: 520px;
    max-height: 90vh;
    border-radius: 18px;
    box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.25);
    border: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    animation: modalSlideUp 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes modalSlideUp {
    from { opacity: 0; transform: translateY(12px) scale(0.98); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
</style>

<!-- Main Fixed-Screen Viewport Container -->
<div style="width: 100%; max-width: 100%; height: calc(100vh - 110px); display: flex; flex-direction: column; box-sizing: border-box; overflow: hidden; padding-bottom: 8px;">
    <!-- Page Header (Headline Only) -->
    <div style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 0.85rem;">
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></div>
            <h1 class="inv-title"><?= ($view ?? 'active') === 'deleted' ? 'Card Machines - Trash Bin' : 'Card Payment Machines' ?></h1>
        </div>

        <!-- Inline Filter Controls (34px match) -->
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Bank:</span>
                <select id="filterMachineBank" onchange="applyFilters()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1.5px solid #cbd5e1; background: #fff; color: #0f172a;">
                    <option value="">All Linked Banks</option>
                    <?php
                    $banksSeen = [];
                    foreach ($machines as $m) {
                        $bName = $m['bank_name'] ?? $m['bank_provider'] ?? '';
                        if (!empty($bName) && !in_array($bName, $banksSeen, true)) {
                            $banksSeen[] = $bName;
                            echo '<option value="' . htmlspecialchars($bName) . '">' . htmlspecialchars($bName) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Hidden Search Input Hook for Universal Floating Nav Search -->
    <input type="hidden" id="cardMachineSearchInput" oninput="applyFilters()">

    <!-- Table Panel & Scroll Container -->
    <div class="prod-table-panel" style="flex: 1; min-height: 0; display: flex; flex-direction: column;">
        <div class="prod-table-scroll">
            <table class="prod-table" id="cardMachinesTable">
                <thead>
                    <tr>
                        <th style="width: 24%;">Machine / Terminal</th>
                        <th style="width: 14%;">Terminal ID</th>
                        <th style="width: 26%;">Linked Bank Account</th>
                        <th style="width: 12%;" class="col-right">Fee Rate (%)</th>
                        <th style="width: 10%;" class="col-right">Fixed Fee</th>
                        <th style="width: 14%;" class="col-center">Status</th>
                        <th style="width: 16%;" class="col-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="cardMachinesTableBody">
                    <?php if (empty($machines)): ?>
                    <tr>
                        <td colspan="7" style="height: 240px; text-align: center; vertical-align: middle;">
                            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;">
                                <div style="width: 44px; height: 44px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 1.25rem;">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                                </div>
                                <div style="font-size: 13px; font-weight: 700; color: #334155;">
                                    <?= (($view ?? 'active') === 'deleted') ? 'Trash Bin is empty.' : 'No card payment machines registered yet.' ?>
                                </div>
                                <div style="font-size: 11.5px; color: #94a3b8;">
                                    <?= (($view ?? 'active') === 'deleted') ? 'No soft-deleted card machines found.' : 'Click "+ Add Card Machine" in the top-right corner to set up your terminals.' ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($machines as $m): ?>
                    <tr onclick="editMachine(<?= (int)$m['id'] ?>)" data-bank="<?= htmlspecialchars($m['bank_name'] ?? $m['bank_provider'] ?? '') ?>" data-search="<?= htmlspecialchars(strtolower($m['name'] . ' ' . $m['terminal_id'] . ' ' . ($m['bank_name'] ?? '') . ' ' . ($m['account_name'] ?? '') . ' ' . ($m['account_number'] ?? '') . ' ' . $m['fee_percentage'] . '% ' . $m['status'])) ?>">
                        <td style="font-weight: 700;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 28px; height: 28px; border-radius: 8px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                                </div>
                                <span><?= htmlspecialchars($m['name']) ?></span>
                            </div>
                        </td>
                        <td style="color: #0284c7; font-family: monospace; font-weight: 700;">
                            <?= htmlspecialchars($m['terminal_id']) ?>
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($m['bank_name'] ?? $m['bank_provider']) ?></div>
                            <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($m['account_name'] ?? '') ?> (<?= htmlspecialchars($m['account_number'] ?? '') ?>) &bull; COA: <?= htmlspecialchars($m['account_code'] ?? '1020') ?></div>
                        </td>
                        <td class="col-right" style="color: #0f172a; font-weight: 800;">
                            <?= number_format((float)$m['fee_percentage'], 2) ?>%
                        </td>
                        <td class="col-right" style="color: #64748b; font-weight: 700;">
                            <?= number_format((float)$m['fixed_fee'], 2) ?>
                        </td>
                        <td class="col-center">
                            <?php if ($m['status'] === 'active'): ?>
                            <span class="prod-badge prod-badge-active" onclick="event.stopPropagation(); toggleMachineStatus(<?= (int)$m['id'] ?>);" title="Click to toggle status">
                                <span class="dot"></span>Active
                            </span>
                            <?php else: ?>
                            <span class="prod-badge prod-badge-inactive" onclick="event.stopPropagation(); toggleMachineStatus(<?= (int)$m['id'] ?>);" title="Click to toggle status">
                                <span class="dot"></span>Deactive
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="col-right">
                            <div style="display: inline-flex; align-items: center; gap: 6px;" onclick="event.stopPropagation();">
                                <?php if (($view ?? 'active') === 'deleted'): ?>
                                <button type="button" class="prod-act-btn prod-act-restore" onclick="restoreMachine(<?= (int)$m['id'] ?>)">
                                    Restore
                                </button>
                                <?php else: ?>
                                <button type="button" class="prod-act-btn prod-act-edit" onclick="editMachine(<?= (int)$m['id'] ?>)">
                                    Edit
                                </button>
                                <button type="button" class="prod-act-btn prod-act-delete" onclick="deleteMachine(<?= (int)$m['id'] ?>)">
                                    Delete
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
    </div>
</div>

<!-- Modal Dialog: Create / Edit Card Machine -->
<div class="curtiss-modal-backdrop" id="modalMachine">
    <div class="curtiss-modal-card">
        <div style="padding: 16px 20px; border-bottom: 1.5px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 14px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                </div>
                <h3 id="modalMachineTitle" style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0;">Add Card Machine</h3>
            </div>
            <button type="button" onclick="closeMachineModal()" style="border: none; background: transparent; font-size: 20px; line-height: 1; color: #94a3b8; cursor: pointer; padding: 4px;">&times;</button>
        </div>

        <form id="formCardMachine" onsubmit="saveMachine(event)" style="padding: 20px; display: flex; flex-direction: column; gap: 14px; margin: 0; overflow-y: auto;">
            <input type="hidden" id="machineId" name="id" value="">

            <div>
                <label for="machineName" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; display: block; margin-bottom: 5px;">Machine / Display Name <span style="color: #dc2626;">*</span></label>
                <input type="text" id="machineName" name="name" required placeholder="e.g. Commercial Bank POS Terminal 01" style="width: 100%; height: 38px; border-radius: 9px; border: 1.5px solid #cbd5e1; padding: 0 12px; font-size: 13px; font-weight: 600; box-sizing: border-box; outline: none;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div>
                    <label for="machineTerminalId" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; display: block; margin-bottom: 5px;">Terminal ID (TID) <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="machineTerminalId" name="terminal_id" required placeholder="e.g. TID-78401" style="width: 100%; height: 38px; border-radius: 9px; border: 1.5px solid #cbd5e1; padding: 0 12px; font-size: 13px; font-weight: 700; font-family: monospace; box-sizing: border-box; outline: none;">
                </div>
                <div>
                    <label for="machineProvider" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; display: block; margin-bottom: 5px;">Bank / Provider</label>
                    <input type="text" id="machineProvider" name="bank_provider" placeholder="e.g. Commercial Bank" style="width: 100%; height: 38px; border-radius: 9px; border: 1.5px solid #cbd5e1; padding: 0 12px; font-size: 13px; font-weight: 600; box-sizing: border-box; outline: none;">
                </div>
            </div>

            <div>
                <label for="machineBankAccount" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; display: block; margin-bottom: 5px;">Destination Bank Account <span style="color: #dc2626;">*</span></label>
                <select id="machineBankAccount" name="bank_account_id" required style="width: 100%; height: 38px; border-radius: 9px; border: 1.5px solid #cbd5e1; padding: 0 12px; font-size: 12.5px; font-weight: 700; box-sizing: border-box; outline: none;">
                    <option value="">-- Choose Linked Bank Account --</option>
                    <?php foreach ($bankAccounts as $ba): ?>
                    <option value="<?= (int)$ba['id'] ?>" data-bank="<?= htmlspecialchars($ba['bank_name']) ?>">
                        <?= htmlspecialchars($ba['bank_name']) ?> - <?= htmlspecialchars($ba['account_name']) ?> (<?= htmlspecialchars($ba['account_number']) ?>) [COA: <?= htmlspecialchars($ba['account_code'] ?? '1020') ?>]
                    </option>
                    <?php endforeach; ?>
                </select>
                <div style="font-size: 11px; color: #64748b; margin-top: 4px;">Net card sales will be debited directly into this linked bank account.</div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div>
                    <label for="machineFeePercentage" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; display: block; margin-bottom: 5px;">Bank Fee Rate (%) <span style="color: #dc2626;">*</span></label>
                    <input type="number" id="machineFeePercentage" name="fee_percentage" step="0.01" min="0" max="100" value="2.50" required style="width: 100%; height: 38px; border-radius: 9px; border: 1.5px solid #cbd5e1; padding: 0 12px; font-size: 13.5px; font-weight: 800; color: #0284c7; box-sizing: border-box; outline: none;">
                </div>
                <div>
                    <label for="machineFixedFee" style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; display: block; margin-bottom: 5px;">Fixed Transaction Fee (LKR)</label>
                    <input type="number" id="machineFixedFee" name="fixed_fee" step="0.01" min="0" value="0.00" style="width: 100%; height: 38px; border-radius: 9px; border: 1.5px solid #cbd5e1; padding: 0 12px; font-size: 13.5px; font-weight: 800; color: #64748b; box-sizing: border-box; outline: none;">
                </div>
            </div>

            <!-- Double-entry Accounting Preview Pill -->
            <div style="padding: 10px 14px; background: #eff6ff; border: 1.5px solid #bfdbfe; border-radius: 10px;">
                <div style="font-size: 10.5px; font-weight: 800; color: #1e40af; text-transform: uppercase; letter-spacing: 0.04em;">Automatic Double-Entry Posting:</div>
                <div style="font-size: 11.5px; color: #1e3a8a; margin-top: 3px; line-height: 1.45;">
                    &bull; <strong>Debit:</strong> Linked Bank Account (Net Settlement Amount)<br>
                    &bull; <strong>Debit:</strong> Card Processing Fees (COA 5170 - Bank Charge Expense)<br>
                    &bull; <strong>Credit:</strong> Sales Gross Revenue / Invoice Payable
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px; border-top: 1.5px solid #f1f5f9; padding-top: 14px;">
                <button type="button" onclick="closeMachineModal()" class="inv-btn inv-btn-ghost">Cancel</button>
                <button type="submit" id="btnSubmitMachine" class="inv-btn inv-btn-primary" style="min-width: 130px;">Save Machine</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.CurtissSearchableSelect) {
        CurtissSearchableSelect.attach(document.getElementById('filterMachineBank'));
    }

    if (window.CurtissNav && typeof CurtissNav.enablePageSearch === 'function') {
        CurtissNav.enablePageSearch({
            placeholder: 'Search card machines...',
            onSearch: function(query) {
                const searchInput = document.getElementById('cardMachineSearchInput');
                if (searchInput) {
                    searchInput.value = query;
                    applyFilters();
                }
            }
        });
    }

    // Auto-fill bank provider on selecting linked bank account
    const bankSelect = document.getElementById('machineBankAccount');
    if (bankSelect) {
        bankSelect.addEventListener('change', function() {
            const selectedOpt = bankSelect.options[bankSelect.selectedIndex];
            const providerInput = document.getElementById('machineProvider');
            if (providerInput && selectedOpt && selectedOpt.dataset.bank && !providerInput.value) {
                providerInput.value = selectedOpt.dataset.bank;
            }
        });
    }
});

function applyFilters() {
    const bankFilter = (document.getElementById('filterMachineBank')?.value || '').toLowerCase().trim();
    const searchQuery = (document.getElementById('cardMachineSearchInput')?.value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#cardMachinesTableBody tr[data-search]');

    rows.forEach(tr => {
        const bank = (tr.getAttribute('data-bank') || '').toLowerCase();
        const search = tr.getAttribute('data-search') || '';

        const bankMatch = !bankFilter || bank === bankFilter;
        const searchMatch = !searchQuery || search.includes(searchQuery);

        tr.style.display = (bankMatch && searchMatch) ? '' : 'none';
    });
}

function openMachineModal() {
    document.getElementById('modalMachineTitle').innerText = 'Add Card Machine';
    document.getElementById('formCardMachine').reset();
    document.getElementById('machineId').value = '';
    document.getElementById('machineFeePercentage').value = '2.50';
    document.getElementById('machineFixedFee').value = '0.00';
    document.getElementById('modalMachine').style.display = 'flex';
    setTimeout(() => document.getElementById('machineName')?.focus(), 80);
}

function closeMachineModal() {
    document.getElementById('modalMachine').style.display = 'none';
}

function editMachine(id) {
    fetch('banking_api.php?action=get_card_machine&id=' + id)
        .then(res => res.json())
        .then(res => {
            if (res.success && res.data) {
                const m = res.data;
                document.getElementById('modalMachineTitle').innerText = 'Edit Card Machine: ' + m.name;
                document.getElementById('machineId').value = m.id;
                document.getElementById('machineName').value = m.name;
                document.getElementById('machineTerminalId').value = m.terminal_id;
                document.getElementById('machineProvider').value = m.bank_provider;
                document.getElementById('machineBankAccount').value = m.bank_account_id;
                document.getElementById('machineFeePercentage').value = parseFloat(m.fee_percentage).toFixed(2);
                document.getElementById('machineFixedFee').value = parseFloat(m.fixed_fee).toFixed(2);
                document.getElementById('modalMachine').style.display = 'flex';
            } else {
                alert(res.message || 'Error loading card machine.');
            }
        })
        .catch(err => alert('Failed to fetch card machine: ' + err.message));
}

function saveMachine(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitMachine');
    if (btn) btn.disabled = true;

    const data = {
        id: document.getElementById('machineId').value,
        name: document.getElementById('machineName').value.trim(),
        terminal_id: document.getElementById('machineTerminalId').value.trim(),
        bank_provider: document.getElementById('machineProvider').value.trim(),
        bank_account_id: document.getElementById('machineBankAccount').value,
        fee_percentage: document.getElementById('machineFeePercentage').value,
        fixed_fee: document.getElementById('machineFixedFee').value
    };

    fetch('banking_api.php?action=save_card_machine', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            window.location.reload();
        } else {
            alert(res.message || 'Error saving card machine.');
            if (btn) btn.disabled = false;
        }
    })
    .catch(err => {
        alert('Server error: ' + err.message);
        if (btn) btn.disabled = false;
    });
}

function toggleMachineStatus(id) {
    fetch('banking_api.php?action=toggle_card_machine_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            window.location.reload();
        } else {
            alert(res.message || 'Error toggling machine status.');
        }
    })
    .catch(err => alert('Server error: ' + err.message));
}

function deleteMachine(id) {
    if (!confirm('Are you sure you want to move this card machine to the Trash Bin? Historical transactions will remain preserved.')) {
        return;
    }
    fetch('banking_api.php?action=delete_card_machine', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            window.location.reload();
        } else {
            alert(res.message || 'Error deleting card machine.');
        }
    })
    .catch(err => alert('Server error: ' + err.message));
}

function restoreMachine(id) {
    fetch('banking_api.php?action=restore_card_machine', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            window.location.href = 'card_machines.php';
        } else {
            alert(res.message || 'Error restoring card machine.');
        }
    })
    .catch(err => alert('Server error: ' + err.message));
}
</script>
