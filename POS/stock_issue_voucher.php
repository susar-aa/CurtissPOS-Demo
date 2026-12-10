<?php
/**
 * Curtiss POS - Stock Usage & Internal Issue Printable Voucher
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/StockIssue.php';
require_once __DIR__ . '/core/Settings.php';

Auth::requireAuth();

if (!Auth::hasPermission('stock_issues.print') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER)) {
    die("Access denied: You do not have permission to print stock issue vouchers.");
}

$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid stock issue ID.");
}

$issue = StockIssue::find($id, Auth::isSuperAdmin() ? null : $activeBranchId);
if (!$issue) {
    die("Stock issue voucher not found.");
}

$branchInfo = Settings::getBranchInfo((int)($issue['branch_id'] ?? 1));
$companyName = $branchInfo['company_name'] ?: 'CurtissPOS';
$branchName = $issue['branch_name'] ?? 'Main Branch - Kurunegala';
$branchPhone = $branchInfo['branch_phone'] ?: $branchInfo['company_phone'];
$branchAddress = $branchInfo['branch_address'] ?: $branchInfo['company_address'];
$autoPrint = isset($_GET['print']) && $_GET['print'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock_Issue_<?= htmlspecialchars($issue['issue_number']) ?></title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a;
            background: #cbd5e1;
            padding: 24px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .no-print-bar {
            width: 210mm;
            max-width: 95vw;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            gap: 12px;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 18px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            transition: all 0.15s ease;
        }
        .btn-action:hover {
            background: #f1f5f9;
        }
        .btn-primary {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
        .btn-primary:hover {
            background: #1e293b;
        }
        .voucher-sheet {
            width: 210mm;
            min-height: 297mm;
            max-width: 95vw;
            background: #ffffff;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            padding: 36px 40px;
            border-radius: 4px;
            position: relative;
        }
        .status-stamp {
            position: absolute;
            top: 36px;
            right: 40px;
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 4px 14px;
            border-radius: 999px;
        }
        .status-confirmed {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }
        .status-reversed {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }
        .header-section {
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 18px;
            margin-bottom: 20px;
        }
        .company-title {
            font-size: 20px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -0.02em;
        }
        .doc-title {
            font-size: 15px;
            font-weight: 800;
            color: #2563eb;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 4px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 24px;
        }
        .meta-cell .label {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin-bottom: 2px;
        }
        .meta-cell .val {
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
        }
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        table.items-table th {
            background: #f1f5f9;
            color: #475569;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 10px 12px;
            border-top: 1px solid #e2e8f0;
            border-bottom: 2px solid #cbd5e1;
            text-align: left;
        }
        table.items-table th.col-right, table.items-table td.col-right {
            text-align: right;
        }
        table.items-table td {
            padding: 10px 12px;
            font-size: 12px;
            color: #1e293b;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        table.items-table tbody tr:nth-child(even) {
            background: #fafbfc;
        }
        .totals-card {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 30px;
        }
        .totals-table {
            width: 280px;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 6px 12px;
            font-size: 12.5px;
        }
        .totals-table tr.grand-total td {
            font-size: 14px;
            font-weight: 900;
            border-top: 2px solid #0f172a;
            border-bottom: 2px solid #0f172a;
            color: #0f172a;
        }
        .signatures-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-top: 48px;
            padding-top: 16px;
        }
        .sig-block {
            text-align: center;
        }
        .sig-line {
            border-top: 1px dashed #94a3b8;
            margin-bottom: 6px;
        }
        .sig-title {
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .accounting-memo {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 24px;
            font-size: 11.5px;
            color: #1e3a8a;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .voucher-sheet {
                box-shadow: none;
                padding: 20px 24px;
                width: 100%;
                min-height: auto;
            }
        }
    </style>
</head>
<body>

<div class="no-print-bar">
    <a href="stock_issues.php" class="btn-action">
        &larr; Back to Stock Issues
    </a>
    <div style="display: flex; gap: 8px;">
        <button onclick="window.print()" class="btn-action btn-primary">
            &#128438; Print Voucher
        </button>
    </div>
</div>

<div class="voucher-sheet">
    <!-- Status Stamp -->
    <div class="status-stamp <?= $issue['status'] === 'confirmed' ? 'status-confirmed' : 'status-reversed' ?>">
        <?= $issue['status'] === 'confirmed' ? '&#10003; Confirmed' : '&#10007; Reversed' ?>
    </div>

    <!-- Header -->
    <div class="header-section">
        <h1 class="company-title"><?= htmlspecialchars($companyName) ?></h1>
        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
            <?= htmlspecialchars($branchName) ?> &bull; <?= htmlspecialchars($branchAddress) ?> &bull; Tel: <?= htmlspecialchars($branchPhone) ?>
        </div>
        <div class="doc-title">Internal Stock Issue Voucher</div>
    </div>

    <!-- Metadata Grid -->
    <div class="meta-grid">
        <div class="meta-cell">
            <div class="label">Voucher Number</div>
            <div class="val" style="color: #2563eb; font-weight: 800;"><?= htmlspecialchars($issue['issue_number']) ?></div>
        </div>
        <div class="meta-cell">
            <div class="label">Issue Date</div>
            <div class="val"><?= date('d M Y', strtotime($issue['issue_date'])) ?></div>
        </div>
        <div class="meta-cell">
            <div class="label">Issue Type</div>
            <div class="val"><?= htmlspecialchars($issue['type_label']) ?></div>
        </div>
        <div class="meta-cell">
            <div class="label">COA Account</div>
            <div class="val">[<?= htmlspecialchars($issue['account_code']) ?>] <?= htmlspecialchars($issue['account_name']) ?></div>
        </div>
        <div class="meta-cell">
            <div class="label">Department</div>
            <div class="val"><?= htmlspecialchars($issue['department'] ?: 'Unassigned / General') ?></div>
        </div>
        <div class="meta-cell">
            <div class="label">Recipient / Person</div>
            <div class="val"><?= htmlspecialchars($issue['recipient_name'] ?: 'None Specified') ?></div>
        </div>
        <div class="meta-cell">
            <div class="label">Issued By</div>
            <div class="val"><?= htmlspecialchars($issue['creator_name'] ?: 'Admin') ?></div>
        </div>
        <div class="meta-cell">
            <div class="label">Accounting Journal</div>
            <div class="val"><?= htmlspecialchars($issue['journal_entry_number'] ?: 'JE-AUTO') ?></div>
        </div>
    </div>

    <!-- Reason -->
    <div style="margin-bottom: 18px; font-size: 12.5px;">
        <span style="font-weight: 800; color: #475569; text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em;">Purpose / Description:</span>
        <span style="color: #0f172a; margin-left: 6px;"><?= htmlspecialchars($issue['reason']) ?></span>
        <?php if (!empty($issue['notes'])): ?>
            <div style="margin-top: 4px; font-size: 11.5px; color: #64748b; font-style: italic;">
                Additional Notes: <?= htmlspecialchars($issue['notes']) ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($issue['status'] === 'reversed'): ?>
    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 10px 14px; margin-bottom: 20px; font-size: 12px; color: #991b1b;">
        <strong>REVERSAL AUDIT NOTICE:</strong> This issue was reversed on <?= date('d M Y, h:i A', strtotime($issue['reversed_at'])) ?> by <?= htmlspecialchars($issue['reverser_name'] ?? 'Admin') ?>.
        <br>Reason: <?= htmlspecialchars($issue['reversal_reason'] ?? 'Not specified') ?>
        <?php if (!empty($issue['reversal_journal_number'])): ?>
            &bull; Reversal Journal Entry: <?= htmlspecialchars($issue['reversal_journal_number']) ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 38px;">#</th>
                <th>Product Description</th>
                <th>Barcode / SKU</th>
                <th>Lot Number</th>
                <th class="col-right" style="width: 80px;">Qty</th>
                <th class="col-right" style="width: 100px;">Unit Cost</th>
                <th class="col-right" style="width: 110px;">Total Cost</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($issue['items'] as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td>
                    <span style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($item['product_name']) ?></span>
                    <?php if (!empty($item['notes'])): ?>
                        <div style="font-size: 10.5px; color: #64748b;"><?= htmlspecialchars($item['notes']) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <span style="font-family: monospace; font-size: 11px;"><?= htmlspecialchars($item['barcode']) ?></span>
                </td>
                <td>
                    <span style="font-family: monospace; font-size: 11px;"><?= htmlspecialchars($item['lot_number']) ?></span>
                </td>
                <td class="col-right" style="font-weight: 700;"><?= number_format((float)$item['quantity'], 2) ?></td>
                <td class="col-right"><?= number_format((float)$item['unit_cost'], 2) ?></td>
                <td class="col-right" style="font-weight: 800; color: #0f172a;"><?= number_format((float)$item['total_cost'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals Card -->
    <div class="totals-card">
        <table class="totals-table">
            <tr>
                <td style="color: #64748b; font-weight: 700;">Total Quantity:</td>
                <td style="text-align: right; font-weight: 800;"><?= number_format((float)$issue['total_qty'], 2) ?></td>
            </tr>
            <tr class="grand-total">
                <td>Total Cost (LKR):</td>
                <td style="text-align: right;"><?= number_format((float)$issue['total_cost'], 2) ?></td>
            </tr>
        </table>
    </div>

    <!-- Accounting Double-Entry Memo -->
    <div class="accounting-memo">
        <strong>Double-Entry Accounting Verification:</strong>
        <br>
        &bull; <strong>Debit:</strong> [<?= htmlspecialchars($issue['account_code']) ?>] <?= htmlspecialchars($issue['account_name']) ?> &mdash; LKR <?= number_format((float)$issue['total_cost'], 2) ?>
        <br>
        &bull; <strong>Credit:</strong> [1200] Inventory Asset &mdash; LKR <?= number_format((float)$issue['total_cost'], 2) ?>
    </div>

    <!-- Signatures Grid -->
    <div class="signatures-grid">
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-title">Issued / Prepared By</div>
            <div style="font-size: 10px; color: #64748b; margin-top: 2px;"><?= htmlspecialchars($issue['creator_name'] ?: 'Staff') ?></div>
        </div>
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-title">Received By</div>
            <div style="font-size: 10px; color: #64748b; margin-top: 2px;"><?= htmlspecialchars($issue['recipient_name'] ?: 'Recipient') ?></div>
        </div>
        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-title">Authorized By</div>
            <div style="font-size: 10px; color: #64748b; margin-top: 2px;">Store Manager / Super Admin</div>
        </div>
    </div>
</div>

<?php if ($autoPrint): ?>
<script>
    window.addEventListener('load', function() {
        window.print();
    });
</script>
<?php endif; ?>

</body>
</html>
