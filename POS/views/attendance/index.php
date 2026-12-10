<?php
/**
 * Curtiss POS - Employee Attendance Management View
 * Features Default-Present Logic, Inline Exception Recording, Bulk Operations,
 * Holiday Calendars, and Settings Configuration.
 */
?>
<link rel="stylesheet" href="assets/css/curtiss_select.css">
<script src="assets/js/curtiss_select.js"></script>

<!-- Floating Top-Right Action Controls (Rule 19) -->
<div id="curtiss-floating-header-right" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px;">
    <?php if (Auth::hasPermission('attendance.record') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)): ?>
    <button type="button" class="inv-btn inv-btn-primary" onclick="openBulkModal()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="16" y1="11" x2="22" y2="11"/></svg>
        Bulk Record Absence
    </button>
    <?php endif; ?>

    <button type="button" class="inv-btn inv-btn-ghost" onclick="openHolidaysModal()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        Holiday Calendar
    </button>

    <?php if (Auth::hasPermission('attendance.manage') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)): ?>
    <button type="button" class="inv-btn inv-btn-ghost" onclick="openSettingsModal()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        Deduction Settings
    </button>
    <?php endif; ?>

    <a href="employees" class="inv-btn inv-btn-ghost">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        Employees Directory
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
    padding: 0 14px;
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
    background: rgba(255,255,255,0.95);
    border-color: rgba(226,232,240,0.9);
    color: #0f172a;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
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
.inv-btn-danger {
    background: #fef2f2;
    border-color: #fca5a5;
    color: #dc2626;
}
.inv-btn-danger:hover {
    background: #fee2e2;
}

/* ── Standard Fixed Viewport & Zebra Striped Table ── */
.prod-table-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
}
.prod-table-scroll {
    overflow-y: auto;
    overflow-x: auto;
    flex: 1;
    min-height: 0;
}
.prod-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 12px;
}
.prod-table thead th {
    background: #f8fafc !important;
    padding: 10px 14px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: #64748b;
    position: sticky;
    top: 0;
    z-index: 10;
    white-space: nowrap;
    border-bottom: 2px solid #e2e8f0;
    box-sizing: border-box;
}
.prod-table tbody tr {
    height: 48px;
    min-height: 48px;
    transition: background 0.12s ease;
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
.prod-table th.col-right, .prod-table td.col-right { text-align: right; }
.prod-table th.col-center, .prod-table td.col-center { text-align: center; }

/* ── Badges ── */
.att-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 26px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
    box-sizing: border-box;
}
.att-badge .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
}
.att-badge-present { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.att-badge-present .dot { background: #16a34a; }
.att-badge-absent { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
.att-badge-absent .dot { background: #dc2626; }
.att-badge-half { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
.att-badge-half .dot { background: #b45309; }
.att-badge-leave { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.att-badge-leave .dot { background: #2563eb; }
.att-badge-holiday { background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }
.att-badge-holiday .dot { background: #7c3aed; }

/* ── Action Buttons in Row ── */
.att-act-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 26px;
    min-height: 26px;
    line-height: 24px;
    padding: 0 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.12s ease;
    box-sizing: border-box;
}
.att-act-absent {
    background: #fef2f2;
    border-color: #fca5a5;
    color: #dc2626;
}
.att-act-absent:hover { background: #fee2e2; }
.att-act-clear {
    background: #f0fdf4;
    border-color: #86efac;
    color: #16a34a;
}
.att-act-clear:hover { background: #dcfce7; }
.att-act-ghost {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #334155;
}
.att-act-ghost:hover { background: #e2e8f0; color: #0f172a; }

/* ── Employee Tiles Card Styling ── */
.att-tiles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 14px;
    padding: 16px;
}
.att-tile {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 14px 16px;
    transition: all 0.18s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 12px;
    position: relative;
    box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    box-sizing: border-box;
}
.att-tile:hover {
    border-color: #cbd5e1;
    box-shadow: 0 6px 18px rgba(15,23,42,0.06);
    transform: translateY(-2px);
}
.att-tile.selected {
    border-color: #0284c7;
    background: #f0f9ff;
    box-shadow: 0 0 0 1.5px #0284c7;
}

.att-tile-present { border-left: 4px solid #16a34a; }
.att-tile-absent  { border-left: 4px solid #dc2626; }
.att-tile-half    { border-left: 4px solid #d97706; }
.att-tile-leave   { border-left: 4px solid #2563eb; }
.att-tile-holiday { border-left: 4px solid #9333ea; }

.att-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 800;
    color: #0f172a;
    background: #e2e8f0;
    flex-shrink: 0;
    text-transform: uppercase;
}

/* Tile Action Buttons (Height: 30px) */
.tile-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    height: 30px;
    padding: 0 10px;
    border-radius: 8px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.15s ease;
    white-space: nowrap;
    text-decoration: none;
    flex: 1;
    font-family: inherit;
    box-sizing: border-box;
}
.tile-btn-danger {
    background: #fef2f2;
    border-color: #fca5a5;
    color: #dc2626;
}
.tile-btn-danger:hover {
    background: #fee2e2;
    border-color: #f87171;
}

.tile-btn-warning {
    background: #fffbeb;
    border-color: #fde68a;
    color: #b45309;
}
.tile-btn-warning:hover {
    background: #fef3c7;
    border-color: #fcd34d;
}

.tile-btn-info {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}
.tile-btn-info:hover {
    background: #dbeafe;
    border-color: #93c5fd;
}

.tile-btn-success {
    background: #f0fdf4;
    border-color: #86efac;
    color: #15803d;
}
.tile-btn-success:hover {
    background: #dcfce7;
    border-color: #4ade80;
}

.tile-btn-ghost {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #334155;
}
.tile-btn-ghost:hover {
    background: #e2e8f0;
    color: #0f172a;
}

/* ── Metric Card ── */
.att-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 12px 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.02);
}

/* ── Modal Backdrop & Card ── */
.curtiss-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(6px);
    z-index: 9600;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.curtiss-modal-backdrop.active { display: flex; }
.curtiss-modal-card {
    background: #ffffff;
    width: 100%;
    max-width: 540px;
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.18);
    border: 1px solid #e2e8f0;
}
</style>

<!-- Main Fixed Workarea Container (Rule 1) -->
<div style="width: 100%; max-width: 100%; height: calc(100vh - 110px); display: flex; flex-direction: column; box-sizing: border-box; overflow: hidden; padding-bottom: 8px;">

    <!-- Page Headline & Filter Controls Bar -->
    <div style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 0.75rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></div>
                <h1 class="inv-title">Employee Attendance Management</h1>
            </div>
        </div>

        <!-- Inline Filter Select Controls (Height: 34px) -->
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <!-- Date Navigator -->
            <div style="display: flex; align-items: center; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 999px; height: 34px; padding: 0 4px; box-sizing: border-box;">
                <button type="button" onclick="navigateDate(-1)" title="Previous Day" style="background: none; border: none; cursor: pointer; color: #64748b; padding: 4px 8px; font-size: 13px;">‹</button>
                <input type="date" id="attendanceDatePicker" value="<?= htmlspecialchars($selectedDate) ?>" onchange="onDateChange(this.value)" style="border: none; outline: none; font-size: 12px; font-weight: 700; color: #0f172a; padding: 0 4px; background: transparent; cursor: pointer;">
                <button type="button" onclick="navigateDate(1)" title="Next Day" style="background: none; border: none; cursor: pointer; color: #64748b; padding: 4px 8px; font-size: 13px;">›</button>
                <button type="button" onclick="setToday()" class="inv-btn inv-btn-ghost" style="height: 26px; padding: 0 8px; font-size: 11px; margin-left: 2px;">Today</button>
            </div>

            <!-- Status Filter -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Status:</span>
                <select id="statusFilter" onchange="loadAttendance()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid #cbd5e1; outline: none; background: #ffffff;">
                    <option value="all">All Employees</option>
                    <option value="present">Present (Default)</option>
                    <option value="absent">Absent</option>
                    <option value="half_day">Half Day</option>
                    <option value="leave">Approved Leave</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Summary Metrics Cards -->
    <div id="attendanceSummaryRow" style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 0.75rem; flex-shrink: 0;">
        <div class="att-card">
            <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em;">Total Active Staff</div>
            <div id="metricTotalEligible" style="font-size: 1.45rem; font-weight: 800; font-family: monospace; color: #0f172a; margin-top: 2px;">—</div>
            <div style="font-size: 0.72rem; color: #64748b; margin-top: 1px;">Eligible on selected date</div>
        </div>
        <div class="att-card" style="background: #f0fdf4; border-color: #bbf7d0;">
            <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; color: #166534; letter-spacing: 0.05em;">Present (Default)</div>
            <div id="metricPresent" style="font-size: 1.45rem; font-weight: 800; font-family: monospace; color: #15803d; margin-top: 2px;">—</div>
            <div style="font-size: 0.72rem; color: #15803d; margin-top: 1px;">Active without absence</div>
        </div>
        <div class="att-card" style="background: #fef2f2; border-color: #fecaca;">
            <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; color: #991b1b; letter-spacing: 0.05em;">Absences & Exceptions</div>
            <div id="metricAbsent" style="font-size: 1.45rem; font-weight: 800; font-family: monospace; color: #dc2626; margin-top: 2px;">—</div>
            <div id="metricExceptionSub" style="font-size: 0.72rem; color: #b91c1c; margin-top: 1px;">0 absent • 0 half day • 0 leave</div>
        </div>
        <div class="att-card" style="background: #eff6ff; border-color: #bfdbfe;">
            <div style="font-size: 0.68rem; font-weight: 800; text-transform: uppercase; color: #1e40af; letter-spacing: 0.05em;">Attendance Rate</div>
            <div id="metricPercentage" style="font-size: 1.45rem; font-weight: 800; font-family: monospace; color: #2563eb; margin-top: 2px;">—%</div>
            <div style="font-size: 0.72rem; color: #1d4ed8; margin-top: 1px;">Effective workforce rate</div>
        </div>
    </div>

    <!-- Holiday Banner (Rendered dynamically if selected date is Poya Day or Public Holiday) -->
    <div id="holidayBanner" style="display: none; background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 12px; padding: 10px 16px; margin-bottom: 0.75rem; flex-shrink: 0; align-items: center; justify-content: space-between;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 18px;">🌕</span>
            <div>
                <strong id="holidayTitle" style="font-size: 13px; color: #6b21a8;">Official Shop Holiday</strong>
                <span id="holidayType" style="margin-left: 6px; font-size: 11px; font-weight: 700; color: #7e22ce; background: #f3e8ff; padding: 2px 8px; border-radius: 999px;">Poya Day</span>
                <span style="font-size: 11.5px; color: #7e22ce; margin-left: 8px;">All staff excused from scheduled working hours.</span>
            </div>
        </div>
    </div>

    <!-- Data Tiles Panel (Rule 1 & Screen Fit) -->
    <div class="prod-table-panel">
        <!-- Top Tiles Toolbar -->
        <div style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; padding: 10px 16px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #334155; cursor: pointer; user-select: none;">
                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this.checked)" style="width: 15px; height: 15px; cursor: pointer; accent-color: #0f172a;">
                    <span>Select All Active Staff</span>
                </label>
                <span id="tilesSelectedCounter" style="display: none; font-size: 11px; font-weight: 800; color: #0284c7; background: #e0f2fe; padding: 3px 10px; border-radius: 999px;">0 Selected</span>
            </div>
            <div style="display: flex; align-items: center; gap: 12px;">
                <span id="tilesCountIndicator" style="font-size: 11.5px; font-weight: 700; color: #64748b;">Showing 0 employees</span>
            </div>
        </div>

        <!-- Scrollable Employee Tiles Container -->
        <div class="prod-table-scroll">
            <div id="attendanceTilesGrid" class="att-tiles-grid">
                <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #94a3b8;">
                    Loading employee attendance records...
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ─── Modal 1: Single Exception Marking Modal ─── -->
<div id="singleModal" class="curtiss-modal-backdrop">
    <div class="curtiss-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;" id="singleModalTitle">Record Attendance Exception</h3>
            <button type="button" onclick="closeSingleModal()" style="background: none; border: none; font-size: 18px; color: #64748b; cursor: pointer;">✕</button>
        </div>
        <form id="singleForm" onsubmit="submitSingleException(event)">
            <input type="hidden" id="singleEmpId" name="employee_id">
            <input type="hidden" id="singleDate" name="date">

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Employee</label>
                <div id="singleEmpDisplay" style="font-size: 13px; font-weight: 700; color: #0f172a; padding: 8px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">—</div>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Exception Type *</label>
                <select id="singleType" name="exception_type" required style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 13px; font-weight: 600; outline: none;">
                    <option value="absent">Absent (Full Day Unapproved)</option>
                    <option value="half_day">Half Day (Half Day Leave)</option>
                    <option value="approved_leave">Approved Leave</option>
                </select>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Reason / Cause</label>
                <input type="text" id="singleReason" name="reason" placeholder="e.g. Sickness, Personal matter, Late arrival..." style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 13px; box-sizing: border-box; outline: none;">
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Deduction Rule</label>
                <div style="display: grid; grid-template-columns: 150px 1fr; gap: 8px;">
                    <select id="singleDeductionType" onchange="toggleSingleDeductionInput()" style="height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 10px; font-size: 12.5px; font-weight: 600; outline: none;">
                        <option value="default">System Default</option>
                        <option value="percentage">Custom %</option>
                        <option value="amount">Custom LKR</option>
                    </select>
                    <div id="singleDeductionValWrap" style="display: none; align-items: center; gap: 6px;">
                        <input type="number" id="singleDeductionVal" step="0.01" min="0" placeholder="Custom value..." style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 10px; font-size: 12.5px; box-sizing: border-box; outline: none;">
                        <span id="singleDeductionUnit" style="font-size: 12px; font-weight: 700; color: #64748b;">%</span>
                    </div>
                </div>
            </div>

            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Internal Notes (Optional)</label>
                <textarea id="singleNotes" name="notes" rows="2" placeholder="Additional details or reference..." style="width: 100%; border-radius: 8px; border: 1px solid #cbd5e1; padding: 8px 12px; font-size: 12.5px; box-sizing: border-box; outline: none;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="inv-btn inv-btn-ghost" onclick="closeSingleModal()">Cancel</button>
                <button type="submit" class="inv-btn inv-btn-primary">Save Exception</button>
            </div>
        </form>
    </div>
</div>

<!-- ─── Modal 2: Bulk Exception Marking Modal ─── -->
<div id="bulkModal" class="curtiss-modal-backdrop">
    <div class="curtiss-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">Bulk Record Absence</h3>
            <button type="button" onclick="closeBulkModal()" style="background: none; border: none; font-size: 18px; color: #64748b; cursor: pointer;">✕</button>
        </div>
        <form id="bulkForm" onsubmit="submitBulkExceptions(event)">
            <div style="margin-bottom: 14px;">
                <div style="font-size: 12px; color: #64748b; margin-bottom: 6px;">
                    Selected Staff: <strong id="bulkSelectedCount" style="color: #0f172a;">0 employee(s)</strong>
                </div>
                <div id="bulkEmployeePills" style="display: flex; flex-wrap: wrap; gap: 6px; max-height: 100px; overflow-y: auto; padding: 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                    <!-- Injected via JS -->
                </div>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Exception Type *</label>
                <select id="bulkType" name="exception_type" required style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 13px; font-weight: 600; outline: none;">
                    <option value="absent">Absent (Full Day)</option>
                    <option value="half_day">Half Day</option>
                    <option value="approved_leave">Approved Leave</option>
                </select>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Reason / Cause</label>
                <input type="text" id="bulkReason" name="reason" placeholder="e.g. Sickness, Group event, Travel..." style="width: 100%; height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 13px; box-sizing: border-box; outline: none;">
            </div>

            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Notes</label>
                <textarea id="bulkNotes" name="notes" rows="2" placeholder="Optional notes..." style="width: 100%; border-radius: 8px; border: 1px solid #cbd5e1; padding: 8px 12px; font-size: 12.5px; box-sizing: border-box; outline: none;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="inv-btn inv-btn-ghost" onclick="closeBulkModal()">Cancel</button>
                <button type="submit" class="inv-btn inv-btn-primary">Apply Bulk Absences</button>
            </div>
        </form>
    </div>
</div>

<!-- ─── Modal 3: Holiday Calendar Modal ─── -->
<div id="holidaysModal" class="curtiss-modal-backdrop">
    <div class="curtiss-modal-card" style="max-width: 720px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
            <div>
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">Shop Holiday Calendar</h3>
                <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">Official Sri Lankan Poya Days & Public Holidays</div>
            </div>
            <button type="button" onclick="closeHolidaysModal()" style="background: none; border: none; font-size: 18px; color: #64748b; cursor: pointer;">✕</button>
        </div>

        <!-- Year Selector & Auto-Fetch Sri Lankan Holidays Bar -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 10px; padding: 10px 14px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #6b21a8;">Calendar Year:</span>
                <select id="holidayYearSelect" onchange="onHolidayYearChange(this.value)" style="height: 32px; border-radius: 6px; border: 1px solid #d8b4fe; background: #ffffff; padding: 0 10px; font-size: 12.5px; font-weight: 700; color: #581c87; outline: none;">
                    <?php 
                    $curYr = (int)date('Y');
                    for ($y = $curYr - 1; $y <= $curYr + 4; $y++): ?>
                    <option value="<?= $y ?>" <?= $y === $curYr ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <?php if (Auth::hasPermission('attendance.manage') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)): ?>
            <button type="button" class="inv-btn inv-btn-ghost" id="btnSyncHolidays" onclick="syncSriLankanHolidays()" style="height: 32px; font-size: 11.5px; border-color: #d8b4fe; color: #6b21a8; background: #ffffff;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                ⚡ Auto-Fetch Sri Lankan Holidays
            </button>
            <?php endif; ?>
        </div>

        <?php if (Auth::hasPermission('attendance.manage') || Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN)): ?>
        <!-- Quick Add Custom Holiday Form -->
        <form id="addHolidayForm" onsubmit="submitAddHoliday(event)" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; margin-bottom: 14px; display: grid; grid-template-columns: 140px 1fr 130px 80px; gap: 8px; align-items: end;">
            <div>
                <label style="display: block; font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Date *</label>
                <input type="date" id="hDate" required style="width: 100%; height: 32px; border-radius: 6px; border: 1px solid #cbd5e1; padding: 0 8px; font-size: 12px; box-sizing: border-box;">
            </div>
            <div>
                <label style="display: block; font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Title *</label>
                <input type="text" id="hTitle" required placeholder="e.g. Special Mercantile Holiday" style="width: 100%; height: 32px; border-radius: 6px; border: 1px solid #cbd5e1; padding: 0 8px; font-size: 12px; box-sizing: border-box;">
            </div>
            <div>
                <label style="display: block; font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Type</label>
                <select id="hType" style="width: 100%; height: 32px; border-radius: 6px; border: 1px solid #cbd5e1; padding: 0 8px; font-size: 12px;">
                    <option value="poya">Poya Day</option>
                    <option value="public_holiday">Public Holiday</option>
                    <option value="special">Special Holiday</option>
                </select>
            </div>
            <div>
                <button type="submit" class="inv-btn inv-btn-primary" style="height: 32px; width: 100%; justify-content: center; padding: 0;">Add</button>
            </div>
        </form>
        <?php endif; ?>

        <!-- Holidays List Container -->
        <div style="max-height: 360px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
            <table class="prod-table">
                <thead>
                    <tr>
                        <th style="width: 110px; text-align: left;">DATE</th>
                        <th style="text-align: left;">HOLIDAY TITLE</th>
                        <th style="width: 130px; text-align: left;">TYPE</th>
                        <th class="col-right" style="width: 70px; text-align: right;">ACTION</th>
                    </tr>
                </thead>
                <tbody id="holidaysTableBody">
                    <tr><td colspan="4" style="text-align: center; padding: 24px; color: #94a3b8;">Loading calendar...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ─── Modal 4: Attendance Deduction Settings Modal ─── -->
<div id="settingsModal" class="curtiss-modal-backdrop">
    <div class="curtiss-modal-card" style="max-width: 580px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
            <div>
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">Attendance Deduction Settings</h3>
                <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">Configure deduction mode (Percentage or Fixed Amount) per exception type</div>
            </div>
            <button type="button" onclick="closeSettingsModal()" style="background: none; border: none; font-size: 18px; color: #64748b; cursor: pointer;">✕</button>
        </div>
        <form id="settingsForm" onsubmit="submitSettings(event)">
            <!-- Absent Deduction Setting -->
            <div style="margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9;">
                <label style="display: block; font-size: 12px; font-weight: 800; color: #0f172a; margin-bottom: 2px;">Full Day Unapproved Absent Deduction</label>
                <div style="font-size: 11px; color: #64748b; margin-bottom: 8px;">Deduction applied when staff is absent without approved leave.</div>
                <div style="display: grid; grid-template-columns: 200px 1fr; gap: 8px; align-items: center;">
                    <select id="settingAbsentType" onchange="updateDeductionUnit('absent')" style="height: 36px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 10px; font-size: 12px; font-weight: 700;">
                        <option value="percentage">Percentage (%) of Daily Salary</option>
                        <option value="amount">Fixed Amount (LKR per Day)</option>
                    </select>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="number" id="settingAbsentVal" min="0" step="0.01" required style="width: 100%; height: 36px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 13px; font-weight: 700; box-sizing: border-box;">
                        <span id="settingAbsentUnit" style="font-size: 12px; font-weight: 700; color: #64748b; min-width: 32px;">%</span>
                    </div>
                </div>
            </div>

            <!-- Approved Leave Deduction Setting -->
            <div style="margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9;">
                <label style="display: block; font-size: 12px; font-weight: 800; color: #0f172a; margin-bottom: 2px;">Approved Leave Deduction</label>
                <div style="font-size: 11px; color: #64748b; margin-bottom: 8px;">Configurable deduction for staff taking approved leave.</div>
                <div style="display: grid; grid-template-columns: 200px 1fr; gap: 8px; align-items: center;">
                    <select id="settingLeaveType" onchange="updateDeductionUnit('leave')" style="height: 36px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 10px; font-size: 12px; font-weight: 700;">
                        <option value="percentage">Percentage (%) of Daily Salary</option>
                        <option value="amount">Fixed Amount (LKR per Day)</option>
                    </select>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="number" id="settingLeaveVal" min="0" step="0.01" required style="width: 100%; height: 36px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 13px; font-weight: 700; box-sizing: border-box;">
                        <span id="settingLeaveUnit" style="font-size: 12px; font-weight: 700; color: #64748b; min-width: 32px;">%</span>
                    </div>
                </div>
            </div>

            <!-- Half Day Deduction Setting -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; font-weight: 800; color: #0f172a; margin-bottom: 2px;">Half Day Deduction</label>
                <div style="font-size: 11px; color: #64748b; margin-bottom: 8px;">Deduction applied for half-day absences or late arrivals.</div>
                <div style="display: grid; grid-template-columns: 200px 1fr; gap: 8px; align-items: center;">
                    <select id="settingHalfType" onchange="updateDeductionUnit('half')" style="height: 36px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 10px; font-size: 12px; font-weight: 700;">
                        <option value="percentage">Percentage (%) of Daily Salary</option>
                        <option value="amount">Fixed Amount (LKR per Half Day)</option>
                    </select>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="number" id="settingHalfVal" min="0" step="0.01" required style="width: 100%; height: 36px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 13px; font-weight: 700; box-sizing: border-box;">
                        <span id="settingHalfUnit" style="font-size: 12px; font-weight: 700; color: #64748b; min-width: 32px;">%</span>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="inv-btn inv-btn-ghost" onclick="closeSettingsModal()">Cancel</button>
                <button type="submit" class="inv-btn inv-btn-primary">Save Settings</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentEmployees = [];
let selectedEmployeeIds = new Set();
let activeDate = '<?= htmlspecialchars($selectedDate) ?>';

document.addEventListener('DOMContentLoaded', function() {
    loadAttendance();

    // Enable floating nav realtime search
    if (window.CurtissNav && typeof CurtissNav.enablePageSearch === 'function') {
        CurtissNav.enablePageSearch({
            placeholder: 'Search staff, code, role, status...',
            onSearch: function(query) {
                filterTilesLocally(query);
            }
        });
    }
});

function navigateDate(days) {
    const d = new Date(activeDate);
    d.setDate(d.getDate() + days);
    const yr = d.getFullYear();
    const mo = String(d.getMonth() + 1).padStart(2, '0');
    const da = String(d.getDate()).padStart(2, '0');
    const newDateStr = `${yr}-${mo}-${da}`;
    document.getElementById('attendanceDatePicker').value = newDateStr;
    onDateChange(newDateStr);
}

function setToday() {
    const d = new Date();
    const yr = d.getFullYear();
    const mo = String(d.getMonth() + 1).padStart(2, '0');
    const da = String(d.getDate()).padStart(2, '0');
    const todayStr = `${yr}-${mo}-${da}`;
    document.getElementById('attendanceDatePicker').value = todayStr;
    onDateChange(todayStr);
}

function onDateChange(newDate) {
    activeDate = newDate;
    selectedEmployeeIds.clear();
    const sa = document.getElementById('selectAllCheckbox');
    if (sa) sa.checked = false;
    updateBulkSelectionUI();
    loadAttendance();
}

async function loadAttendance() {
    const statusVal = document.getElementById('statusFilter').value;
    const grid = document.getElementById('attendanceTilesGrid');
    grid.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #94a3b8;">Loading attendance records for ${activeDate}...</div>`;

    try {
        const res = await fetch(`attendance_api.php?action=get_daily_attendance&date=${encodeURIComponent(activeDate)}&status=${encodeURIComponent(statusVal)}`);
        const json = await res.json();

        if (!json.success) {
            grid.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #dc2626;">${escapeHtml(json.message || 'Failed to load attendance')}</div>`;
            return;
        }

        // Update metrics
        document.getElementById('metricTotalEligible').textContent = json.total_eligible;
        document.getElementById('metricPresent').textContent = json.present_count;
        document.getElementById('metricAbsent').textContent = json.absent_count + json.half_day_count + json.leave_count;
        document.getElementById('metricExceptionSub').textContent = `${json.absent_count} absent • ${json.half_day_count} half day • ${json.leave_count} leave`;
        document.getElementById('metricPercentage').textContent = `${json.attendance_percentage}%`;

        // Holiday alert
        const holidayBanner = document.getElementById('holidayBanner');
        if (json.is_holiday && json.holiday) {
            document.getElementById('holidayTitle').textContent = json.holiday.title;
            document.getElementById('holidayType').textContent = json.holiday.holiday_type === 'poya' ? 'Poya Day' : 'Public Holiday';
            holidayBanner.style.display = 'flex';
        } else {
            holidayBanner.style.display = 'none';
        }

        currentEmployees = json.employees || [];
        renderTiles(currentEmployees, json.is_holiday);

    } catch (e) {
        grid.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #dc2626;">Network error while fetching attendance.</div>`;
    }
}

function renderTiles(employees, isHoliday) {
    const grid = document.getElementById('attendanceTilesGrid');
    const countIndicator = document.getElementById('tilesCountIndicator');
    
    if (!employees.length) {
        grid.innerHTML = `
            <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #94a3b8; background: #ffffff; border-radius: 12px; border: 1px dashed #cbd5e1;">
                <div style="font-size: 32px; margin-bottom: 8px;">👥</div>
                <div style="font-size: 14px; font-weight: 700; color: #475569;">No active employees match your criteria</div>
                <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">Try selecting another date or filter option.</div>
            </div>
        `;
        if (countIndicator) countIndicator.textContent = 'Showing 0 employees';
        return;
    }

    if (countIndicator) {
        countIndicator.textContent = `Showing ${employees.length} active employee${employees.length === 1 ? '' : 's'}`;
    }

    let html = '';
    employees.forEach(emp => {
        const isChecked = selectedEmployeeIds.has(emp.employee_id) ? 'checked' : '';
        const selectedClass = selectedEmployeeIds.has(emp.employee_id) ? 'selected' : '';

        // Status badge & tile border class
        let tileClass = 'att-tile-present';
        let badgeHtml = '';

        if (isHoliday) {
            tileClass = 'att-tile-holiday';
            badgeHtml = `<span class="att-badge att-badge-holiday"><span class="dot"></span>Shop Holiday</span>`;
        } else if (emp.status === 'present') {
            tileClass = 'att-tile-present';
            badgeHtml = `<span class="att-badge att-badge-present"><span class="dot"></span>Present (Default)</span>`;
        } else if (emp.status === 'absent' || emp.status === 'unapproved_leave') {
            tileClass = 'att-tile-absent';
            badgeHtml = `<span class="att-badge att-badge-absent"><span class="dot"></span>Absent</span>`;
        } else if (emp.status === 'half_day') {
            tileClass = 'att-tile-half';
            badgeHtml = `<span class="att-badge att-badge-half"><span class="dot"></span>Half Day</span>`;
        } else if (emp.status === 'approved_leave') {
            tileClass = 'att-tile-leave';
            badgeHtml = `<span class="att-badge att-badge-leave"><span class="dot"></span>Approved Leave</span>`;
        }

        // Initials for Avatar
        const names = (emp.employee_name || 'Staff').trim().split(/\s+/);
        let initials = names[0].charAt(0).toUpperCase();
        if (names.length > 1) {
            initials += names[names.length - 1].charAt(0).toUpperCase();
        }

        // Palette for Avatar based on initials
        const colors = [
            { bg: '#f1f5f9', text: '#334155' },
            { bg: '#e0f2fe', text: '#0369a1' },
            { bg: '#fef3c7', text: '#b45309' },
            { bg: '#fce7f3', text: '#be185d' },
            { bg: '#ede9fe', text: '#6d28d9' }
        ];
        const colorIdx = (emp.employee_id || 0) % colors.length;
        const avColor = colors[colorIdx];

        // Exception note or reason
        let notesHtml = '';
        if (emp.reason || emp.notes) {
            const combined = [emp.reason, emp.notes].filter(Boolean).join(' • ');
            notesHtml = `
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 10px; font-size: 11px; color: #475569; display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 12px;">📝</span>
                    <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${escapeHtml(combined)}">${escapeHtml(combined)}</span>
                </div>
            `;
        }

        // Action buttons
        let actionsHtml = '';
        if (isHoliday) {
            actionsHtml = `
                <div style="width: 100%; text-align: center; font-size: 11px; font-weight: 700; color: #7e22ce; background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 8px; padding: 6px 0;">
                    Official Holiday — Excused
                </div>
            `;
        } else if (emp.status === 'present') {
            actionsHtml = `
                <div style="display: flex; gap: 6px; width: 100%;">
                    <button type="button" class="tile-btn tile-btn-danger" title="Mark Absent" onclick="openSingleModal(${emp.employee_id}, '${escapeHtml(emp.employee_name)}', '${emp.employee_code}', 'absent')">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                        Absent
                    </button>
                    <button type="button" class="tile-btn tile-btn-warning" title="Mark Half Day" onclick="openSingleModal(${emp.employee_id}, '${escapeHtml(emp.employee_name)}', '${emp.employee_code}', 'half_day')">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 0 20z"/></svg>
                        Half Day
                    </button>
                    <button type="button" class="tile-btn tile-btn-info" title="Approved Leave" onclick="openSingleModal(${emp.employee_id}, '${escapeHtml(emp.employee_name)}', '${emp.employee_code}', 'approved_leave')">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Leave
                    </button>
                </div>
            `;
        } else {
            actionsHtml = `
                <div style="display: flex; gap: 6px; width: 100%;">
                    <button type="button" class="tile-btn tile-btn-success" title="Revert to Present (Default)" onclick="clearException(${emp.employee_id}, '${escapeHtml(emp.employee_name)}')">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Revert Present
                    </button>
                    <button type="button" class="tile-btn tile-btn-ghost" title="Edit Exception Details" onclick="openSingleModal(${emp.employee_id}, '${escapeHtml(emp.employee_name)}', '${emp.employee_code}', '${emp.exception_type}', '${escapeHtml(emp.reason || '')}', '${escapeHtml(emp.notes || '')}', '${emp.deduction_type || 'default'}', '${emp.deduction_value || ''}')">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Edit
                    </button>
                </div>
            `;
        }

        html += `
            <div class="att-tile ${tileClass} ${selectedClass}" data-emp-id="${emp.employee_id}" data-search-text="${escapeHtml(emp.employee_name + ' ' + emp.employee_code + ' ' + (emp.job_role || '') + ' ' + (emp.branch_name || '') + ' ' + emp.status).toLowerCase()}">
                <!-- Top Header Row -->
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" class="emp-tile-check" data-id="${emp.employee_id}" ${isChecked} onchange="onTileCheckToggle(${emp.employee_id}, this.checked)" style="width: 15px; height: 15px; cursor: pointer; accent-color: #0f172a;">
                        <span style="font-family: monospace; font-size: 11px; font-weight: 800; color: #475569; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; border: 1px solid #e2e8f0;">
                            ${escapeHtml(emp.employee_code)}
                        </span>
                    </div>
                    <div>
                        ${badgeHtml}
                    </div>
                </div>

                <!-- Middle Profile Row -->
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="att-avatar" style="background: ${avColor.bg}; color: ${avColor.text};">
                        ${initials}
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 13.5px; font-weight: 800; color: #0f172a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${escapeHtml(emp.employee_name)}">
                            ${escapeHtml(emp.employee_name)}
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px; flex-wrap: wrap;">
                            <span style="font-size: 11px; font-weight: 700; color: #64748b;">
                                ${escapeHtml(emp.job_role || 'Staff')}
                            </span>
                            <span style="font-size: 10px; color: #cbd5e1;">•</span>
                            <span style="font-size: 11px; color: #64748b;">
                                ${escapeHtml(emp.branch_name || '')}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Optional Reason/Notes preview if exception exists -->
                ${notesHtml}

                <!-- Bottom Actions Bar -->
                <div style="border-top: 1px solid #f1f5f9; padding-top: 10px; margin-top: 2px;">
                    ${actionsHtml}
                </div>
            </div>
        `;
    });

    grid.innerHTML = html;
}

function filterTilesLocally(query) {
    const q = (query || '').toLowerCase().trim();
    const tiles = document.querySelectorAll('#attendanceTilesGrid .att-tile');
    let visibleCount = 0;
    tiles.forEach(tile => {
        if (!q) {
            tile.style.display = 'flex';
            visibleCount++;
            return;
        }
        const text = tile.getAttribute('data-search-text') || tile.innerText.toLowerCase();
        if (text.includes(q)) {
            tile.style.display = 'flex';
            visibleCount++;
        } else {
            tile.style.display = 'none';
        }
    });

    const countIndicator = document.getElementById('tilesCountIndicator');
    if (countIndicator) {
        if (!q) {
            countIndicator.textContent = `Showing ${tiles.length} active employee${tiles.length === 1 ? '' : 's'}`;
        } else {
            countIndicator.textContent = `Found ${visibleCount} of ${tiles.length} employee${tiles.length === 1 ? '' : 's'}`;
        }
    }
}

function toggleSelectAll(checked) {
    selectedEmployeeIds.clear();
    const checkboxes = document.querySelectorAll('.emp-tile-check');
    checkboxes.forEach(cb => {
        cb.checked = checked;
        const id = parseInt(cb.getAttribute('data-id'));
        if (checked && id > 0) {
            selectedEmployeeIds.add(id);
        }
        const tile = cb.closest('.att-tile');
        if (tile) {
            if (checked) tile.classList.add('selected');
            else tile.classList.remove('selected');
        }
    });
    updateBulkSelectionUI();
}

function onTileCheckToggle(empId, checked) {
    if (checked) {
        selectedEmployeeIds.add(empId);
    } else {
        selectedEmployeeIds.delete(empId);
    }
    const tile = document.querySelector(`.att-tile[data-emp-id="${empId}"]`);
    if (tile) {
        if (checked) tile.classList.add('selected');
        else tile.classList.remove('selected');
    }
    updateBulkSelectionUI();
}

function updateBulkSelectionUI() {
    const count = selectedEmployeeIds.size;
    const countSpan = document.getElementById('bulkSelectedCount');
    if (countSpan) {
        countSpan.textContent = `${count} employee(s) selected`;
    }

    const counterBadge = document.getElementById('tilesSelectedCounter');
    if (counterBadge) {
        if (count > 0) {
            counterBadge.style.display = 'inline-block';
            counterBadge.textContent = `${count} Selected`;
        } else {
            counterBadge.style.display = 'none';
        }
    }

    const pillsDiv = document.getElementById('bulkEmployeePills');
    if (pillsDiv) {
        if (!count) {
            pillsDiv.innerHTML = '<span style="color: #94a3b8; font-size: 11.5px;">No employees selected. Select employees using the tile checkboxes first.</span>';
        } else {
            let pillsHtml = '';
            selectedEmployeeIds.forEach(id => {
                const emp = currentEmployees.find(x => x.employee_id === id);
                if (emp) {
                    pillsHtml += `<span style="background: #e2e8f0; border: 1px solid #cbd5e1; border-radius: 999px; padding: 2px 8px; font-size: 11px; font-weight: 700; color: #1e293b;">${escapeHtml(emp.employee_name)}</span>`;
                }
            });
            pillsDiv.innerHTML = pillsHtml;
        }
    }
}

// ─── Single Modal Actions ───
function openSingleModal(empId, empName, empCode, defType = 'absent', defReason = '', defNotes = '', defDType = 'default', defDVal = '') {
    document.getElementById('singleEmpId').value = empId;
    document.getElementById('singleDate').value = activeDate;
    document.getElementById('singleEmpDisplay').textContent = `${empName} (${empCode}) — ${activeDate}`;
    document.getElementById('singleType').value = defType;
    document.getElementById('singleReason').value = defReason;
    document.getElementById('singleNotes').value = defNotes;

    const selDType = document.getElementById('singleDeductionType');
    if (selDType) {
        selDType.value = defDType || 'default';
        document.getElementById('singleDeductionVal').value = defDVal || '';
        toggleSingleDeductionInput();
    }

    document.getElementById('singleModal').classList.add('active');
}
function closeSingleModal() {
    document.getElementById('singleModal').classList.remove('active');
}

function toggleSingleDeductionInput() {
    const mode = document.getElementById('singleDeductionType').value;
    const wrap = document.getElementById('singleDeductionValWrap');
    const unit = document.getElementById('singleDeductionUnit');
    if (mode === 'default') {
        wrap.style.display = 'none';
    } else {
        wrap.style.display = 'flex';
        unit.textContent = (mode === 'amount') ? 'LKR' : '%';
    }
}

async function submitSingleException(e) {
    e.preventDefault();
    const dMode = document.getElementById('singleDeductionType').value;
    const payload = {
        employee_id: parseInt(document.getElementById('singleEmpId').value),
        date: document.getElementById('singleDate').value,
        exception_type: document.getElementById('singleType').value,
        reason: document.getElementById('singleReason').value,
        notes: document.getElementById('singleNotes').value
    };

    if (dMode !== 'default') {
        payload.deduction_type = dMode;
        payload.deduction_value = parseFloat(document.getElementById('singleDeductionVal').value) || 0;
    }

    try {
        const res = await fetch('attendance_api.php?action=record_exception', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (json.success) {
            closeSingleModal();
            loadAttendance();
        } else {
            alert(json.message || 'Failed to record exception.');
        }
    } catch (err) {
        alert('Network error while saving attendance exception.');
    }
}

// ─── Revert Exception to Present ───
async function clearException(empId, empName) {
    if (!confirm(`Revert attendance for ${empName} back to Present (Default) for ${activeDate}?`)) {
        return;
    }
    try {
        const res = await fetch('attendance_api.php?action=clear_exception', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({employee_id: empId, date: activeDate})
        });
        const json = await res.json();
        if (json.success) {
            loadAttendance();
        } else {
            alert(json.message || 'Failed to revert status.');
        }
    } catch (e) {
        alert('Network error.');
    }
}

// ─── Bulk Modal Actions ───
function openBulkModal() {
    if (!selectedEmployeeIds.size) {
        alert('Please select at least one employee from the table using checkboxes.');
        return;
    }
    updateBulkSelectionUI();
    document.getElementById('bulkModal').classList.add('active');
}
function closeBulkModal() {
    document.getElementById('bulkModal').classList.remove('active');
}
async function submitBulkExceptions(e) {
    e.preventDefault();
    const ids = Array.from(selectedEmployeeIds);
    if (!ids.length) {
        alert('No employees selected.');
        return;
    }

    const payload = {
        employee_ids: ids,
        date: activeDate,
        exception_type: document.getElementById('bulkType').value,
        reason: document.getElementById('bulkReason').value,
        notes: document.getElementById('bulkNotes').value
    };

    try {
        const res = await fetch('attendance_api.php?action=record_bulk_exceptions', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (json.success) {
            closeBulkModal();
            selectedEmployeeIds.clear();
            const sa = document.getElementById('selectAllCheckbox');
            if (sa) sa.checked = false;
            updateBulkSelectionUI();
            loadAttendance();
        } else {
            alert(json.message || 'Failed to process bulk attendance.');
        }
    } catch (err) {
        alert('Network error.');
    }
}

// ─── Holiday Calendar Modal Actions ───
async function openHolidaysModal() {
    document.getElementById('holidaysModal').classList.add('active');
    const yr = new Date(activeDate).getFullYear();
    const yrSel = document.getElementById('holidayYearSelect');
    if (yrSel) yrSel.value = yr;
    loadHolidays(yr);
}
function closeHolidaysModal() {
    document.getElementById('holidaysModal').classList.remove('active');
}
function onHolidayYearChange(year) {
    loadHolidays(year);
}
async function loadHolidays(year) {
    const yr = parseInt(year) || new Date(activeDate).getFullYear();
    const tbody = document.getElementById('holidaysTableBody');
    tbody.innerHTML = `<tr><td colspan="4" style="text-align: center; padding: 24px; color: #94a3b8;">Loading calendar for ${yr}...</td></tr>`;

    try {
        const res = await fetch(`attendance_api.php?action=get_holidays&year=${yr}`);
        const json = await res.json();
        if (!json.success || !json.holidays.length) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="4" style="text-align: center; padding: 24px; color: #94a3b8;">
                        No holidays loaded for ${yr}. 
                        <button type="button" onclick="syncSriLankanHolidays()" class="inv-btn inv-btn-ghost" style="margin-left: 8px; height: 28px; padding: 0 10px; font-size: 11px;">⚡ Auto-Fetch Now</button>
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        json.holidays.forEach(h => {
            const isPoya = h.holiday_type === 'poya';
            const pillStyle = isPoya ? 'background:#f5f3ff; color:#6d28d9; border:1px solid #ddd6fe;' : 'background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;';
            const typeLabel = isPoya ? 'Poya Day' : (h.holiday_type === 'special' ? 'Special' : 'Public Holiday');

            html += `
                <tr>
                    <td style="font-family: monospace; font-weight: 700; color: #0f172a;">${escapeHtml(h.holiday_date)}</td>
                    <td style="font-weight: 700; color: #0f172a;">${escapeHtml(h.title)}</td>
                    <td><span style="font-size: 10px; font-weight: 800; padding: 2px 8px; border-radius: 999px; ${pillStyle}">${typeLabel}</span></td>
                    <td class="col-right">
                        <button type="button" onclick="deleteHoliday(${h.id}, '${escapeHtml(h.title)}')" style="background: none; border: none; color: #dc2626; font-size: 11px; font-weight: 700; cursor: pointer;">Delete</button>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="4" style="text-align: center; padding: 24px; color: #dc2626;">Network error.</td></tr>`;
    }
}

async function syncSriLankanHolidays() {
    const yr = document.getElementById('holidayYearSelect').value || new Date(activeDate).getFullYear();
    const btn = document.getElementById('btnSyncHolidays');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = 'Syncing...';
    }

    try {
        const res = await fetch(`attendance_api.php?action=sync_holidays&year=${yr}`);
        const json = await res.json();
        if (json.success) {
            loadHolidays(yr);
            loadAttendance();
            alert(json.message || 'Sri Lankan holidays synchronized successfully.');
        } else {
            alert(json.message || 'Failed to sync holidays.');
        }
    } catch (e) {
        alert('Network error while syncing holidays.');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '⚡ Auto-Fetch Sri Lankan Holidays';
        }
    }
}

async function submitAddHoliday(e) {
    e.preventDefault();
    const payload = {
        holiday_date: document.getElementById('hDate').value,
        title: document.getElementById('hTitle').value,
        holiday_type: document.getElementById('hType').value
    };

    try {
        const res = await fetch('attendance_api.php?action=save_holiday', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (json.success) {
            document.getElementById('hTitle').value = '';
            const yr = document.getElementById('holidayYearSelect').value;
            loadHolidays(yr);
            loadAttendance();
        } else {
            alert(json.message || 'Failed to add holiday.');
        }
    } catch (e) {
        alert('Network error.');
    }
}

async function deleteHoliday(id, title) {
    if (!confirm(`Delete holiday '${title}'?`)) return;
    try {
        const res = await fetch('attendance_api.php?action=delete_holiday', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `id=${id}`
        });
        const json = await res.json();
        if (json.success) {
            const yr = document.getElementById('holidayYearSelect').value;
            loadHolidays(yr);
            loadAttendance();
        } else {
            alert(json.message || 'Failed to delete.');
        }
    } catch (e) {
        alert('Network error.');
    }
}

// ─── Settings Modal Actions (Percentage & Fixed Amount) ───
function updateDeductionUnit(category) {
    if (category === 'absent') {
        const mode = document.getElementById('settingAbsentType').value;
        document.getElementById('settingAbsentUnit').textContent = (mode === 'amount') ? 'LKR' : '%';
    } else if (category === 'leave') {
        const mode = document.getElementById('settingLeaveType').value;
        document.getElementById('settingLeaveUnit').textContent = (mode === 'amount') ? 'LKR' : '%';
    } else if (category === 'half') {
        const mode = document.getElementById('settingHalfType').value;
        document.getElementById('settingHalfUnit').textContent = (mode === 'amount') ? 'LKR' : '%';
    }
}

async function openSettingsModal() {
    document.getElementById('settingsModal').classList.add('active');
    try {
        const res = await fetch('attendance_api.php?action=get_settings');
        const json = await res.json();
        if (json.success && json.settings) {
            const s = json.settings;
            document.getElementById('settingAbsentType').value = s.attendance_absent_deduction_type || 'percentage';
            document.getElementById('settingAbsentVal').value  = s.attendance_absent_deduction_val !== undefined ? s.attendance_absent_deduction_val : (s.attendance_absent_deduction_rate || 100);

            document.getElementById('settingLeaveType').value = s.attendance_leave_deduction_type || 'percentage';
            document.getElementById('settingLeaveVal').value  = s.attendance_leave_deduction_val !== undefined ? s.attendance_leave_deduction_val : (s.attendance_leave_deduction_rate || 100);

            document.getElementById('settingHalfType').value = s.attendance_half_day_deduction_type || 'percentage';
            document.getElementById('settingHalfVal').value  = s.attendance_half_day_deduction_val !== undefined ? s.attendance_half_day_deduction_val : (s.attendance_half_day_deduction_rate || 50);

            updateDeductionUnit('absent');
            updateDeductionUnit('leave');
            updateDeductionUnit('half');
        }
    } catch (e) {}
}

function closeSettingsModal() {
    document.getElementById('settingsModal').classList.remove('active');
}

async function submitSettings(e) {
    e.preventDefault();
    const payload = {
        attendance_absent_deduction_type:   document.getElementById('settingAbsentType').value,
        attendance_absent_deduction_val:    parseFloat(document.getElementById('settingAbsentVal').value) || 0,
        attendance_leave_deduction_type:    document.getElementById('settingLeaveType').value,
        attendance_leave_deduction_val:     parseFloat(document.getElementById('settingLeaveVal').value) || 0,
        attendance_half_day_deduction_type: document.getElementById('settingHalfType').value,
        attendance_half_day_deduction_val:  parseFloat(document.getElementById('settingHalfVal').value) || 0
    };

    try {
        const res = await fetch('attendance_api.php?action=save_settings', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (json.success) {
            closeSettingsModal();
            alert('Attendance deduction settings saved successfully.');
        } else {
            alert(json.message || 'Failed to save settings.');
        }
    } catch (e) {
        alert('Network error.');
    }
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
