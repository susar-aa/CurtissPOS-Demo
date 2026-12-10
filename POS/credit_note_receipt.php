<?php
/**
 * Curtiss POS - Customer Return Note / Credit Note Thermal Receipt (80mm)
 * High-resolution thermal receipt with Code 128 barcode, returned items breakdown,
 * and current remaining balance for instant POS checkout redemption.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/CustomerCreditNote.php';
require_once __DIR__ . '/core/Settings.php';
require_once __DIR__ . '/core/Audit.php';

Auth::requireLogin();
if (Auth::isSpecialUser()) {
    header('Location: dashboard');
    exit;
}
Auth::requirePermission('pos.access');

$noteId = (int)($_GET['id'] ?? 0);
$returnId = (int)($_GET['return_id'] ?? 0);
$noteNo = trim($_GET['note_no'] ?? '');
$isReprint = (int)($_GET['reprint'] ?? 0) === 1;

$receiptData = null;
if ($noteId > 0) {
    $receiptData = CustomerCreditNote::getReceiptData($noteId, false);
} elseif ($returnId > 0) {
    $receiptData = CustomerCreditNote::getReceiptData($returnId, true);
} elseif (!empty($noteNo)) {
    $nRow = CustomerCreditNote::getByNoteNo($noteNo);
    if ($nRow) {
        $receiptData = CustomerCreditNote::getReceiptData((int)$nRow['id'], false);
    }
}

if (!$receiptData) {
    die("Customer credit note record not found.");
}

$note = $receiptData['note'];
$items = $receiptData['items'];
$redemptions = $receiptData['redemptions'];

$branchInfo = Settings::getBranchInfo((int)($note['branch_id'] ?? 1));
$companyInfo = Settings::getCompanyInfo();
$allBranches = Settings::getAllActiveBranches();

$companyLogo = $branchInfo['company_logo'] ?? $companyInfo['logo'] ?? '';
$businessName = $branchInfo['company_name'] ?? $companyInfo['name'] ?? 'Curtiss Retail';
$currency = $branchInfo['currency'] ?? 'LKR';

if ($isReprint) {
    Audit::log('CREDIT_NOTE_REPRINTED', 'pos', (string)$note['id'], null, [
        'credit_note_no' => $note['credit_note_no'],
        'remaining_balance' => $note['remaining_balance']
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Credit Note #<?= htmlspecialchars($note['credit_note_no']) ?> - <?= htmlspecialchars($businessName) ?></title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            background: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin: 0;
            padding: 20px 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.35;
        }
        .btn-print-box {
            margin-bottom: 14px;
            display: flex;
            gap: 8px;
        }
        .btn-action {
            background: #0f172a;
            color: #ffffff;
            border: none;
            padding: 8px 18px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 999px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
        }
        .btn-action:hover {
            background: #1e293b;
        }
        .btn-close {
            background: #ffffff;
            color: #475569;
            border: 1px solid #cbd5e1;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }
        .btn-close:hover {
            background: #f8fafc;
            color: #0f172a;
        }
        .receipt-card {
            background: #ffffff;
            width: 78mm;
            max-width: 78mm;
            padding: 14px 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            border-radius: 6px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .fw-bold { font-weight: 700; }
        .fw-bolder { font-weight: 800; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .receipt-logo {
            max-height: 52px;
            max-width: 170px;
            object-fit: contain;
            margin-bottom: 6px;
        }
        .divider-solid {
            border-top: 1px solid #0f172a;
            margin: 6px 0;
        }
        .divider-dash {
            border-top: 1px dashed #cbd5e1;
            margin: 6px 0;
        }
        .divider-double {
            border-top: 2px dashed #0f172a;
            margin: 8px 0;
        }
        .meta-table, .table-items, .table-totals {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 1.5px 0;
            vertical-align: top;
        }
        .table-items th {
            border-bottom: 1px solid #0f172a;
            padding: 4px 0;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .table-items td {
            padding: 4px 0;
            vertical-align: top;
        }
        .col-item { width: 44%; text-align: left; }
        .col-qty { width: 14%; text-align: center; }
        .col-price { width: 20%; text-align: right; }
        .col-total { width: 22%; text-align: right; }
        .table-totals td {
            padding: 2px 0;
        }
        .credit-badge {
            background: #f8fafc;
            border: 1.5px dashed #0f172a;
            border-radius: 8px;
            padding: 8px 10px;
            margin: 8px 0;
            text-align: center;
        }
        .barcode-container {
            margin: 10px 0 6px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .barcode-svg-wrap {
            display: flex;
            justify-content: center;
            width: 100%;
            overflow: hidden;
        }
        .instructions-box {
            background: #f8fafc;
            border-radius: 6px;
            padding: 6px 8px;
            font-size: 9.5px;
            line-height: 1.35;
            color: #475569;
            text-align: center;
            margin: 8px 0;
        }
        .dev-credit {
            font-size: 8.5px;
            color: #94a3b8;
            margin-top: 8px;
            letter-spacing: 0.05em;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
                margin: 0;
            }
            .btn-print-box {
                display: none !important;
            }
            .receipt-card {
                box-shadow: none;
                border-radius: 0;
                width: 100%;
                max-width: 100%;
                padding: 4px 2px;
            }
        }
    </style>
</head>
<body>
    <div class="btn-print-box">
        <button class="btn-action" onclick="window.print()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
            Print Credit Note
        </button>
        <button class="btn-action btn-close" onclick="window.close()">Close</button>
    </div>

    <div class="receipt-card">
        <!-- 1. COMPANY & BRANCH HEADER -->
        <div class="text-center">
            <?php if (!empty($companyLogo)): ?>
                <img src="<?= htmlspecialchars($companyLogo) ?>" alt="Logo" class="receipt-logo"><br>
            <?php endif; ?>
            <div class="fw-bolder" style="font-size: 15px; text-transform: uppercase; letter-spacing: 0.05em;">
                <?= htmlspecialchars($businessName) ?>
            </div>
            <?php if (!empty($branchInfo['name'])): ?>
                <div style="font-size: 11px; font-weight: 700; color: #334155;">
                    <?= htmlspecialchars($branchInfo['name']) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($branchInfo['address'])): ?>
                <div style="color: #475569; font-size: 10px;"><?= htmlspecialchars($branchInfo['address']) ?></div>
            <?php endif; ?>
            <?php if (!empty($branchInfo['phone'])): ?>
                <div style="color: #475569; font-size: 10px;">Tel: <?= htmlspecialchars($branchInfo['phone']) ?></div>
            <?php endif; ?>
        </div>

        <div class="divider-double"></div>

        <!-- TITLE: RETURN CREDIT NOTE -->
        <div class="text-center" style="margin-bottom: 4px;">
            <div class="fw-bolder" style="font-size: 13px; text-transform: uppercase; letter-spacing: 0.07em;">
                CUSTOMER RETURN NOTE
            </div>
            <div style="font-size: 9.5px; color: #64748b; font-weight: 700;">
                (STORE CREDIT VOUCHER)
            </div>
        </div>

        <!-- 2. METADATA SECTION -->
        <table class="meta-table">
            <tr>
                <td class="text-left fw-bold">Note #:</td>
                <td class="text-right fw-bolder" style="font-size: 12px; font-family: monospace; letter-spacing: 0.05em;">
                    <?= htmlspecialchars($note['credit_note_no']) ?>
                </td>
            </tr>
            <tr>
                <td class="text-left">Date & Time:</td>
                <td class="text-right tabular-nums"><?= date('Y-m-d h:i A', strtotime($note['created_at'])) ?></td>
            </tr>
            <?php if (!empty($note['original_invoice_no'])): ?>
                <tr>
                    <td class="text-left">Original Invoice:</td>
                    <td class="text-right fw-bold"><?= htmlspecialchars($note['original_invoice_no']) ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="text-left">Customer:</td>
                <td class="text-right fw-bold">
                    <?= htmlspecialchars($note['customer_name']) ?>
                    <?= !empty($note['customer_phone']) ? ' (' . htmlspecialchars($note['customer_phone']) . ')' : '' ?>
                </td>
            </tr>
            <?php if (!empty($note['created_by_name'])): ?>
                <tr>
                    <td class="text-left">Issued By:</td>
                    <td class="text-right"><?= htmlspecialchars($note['created_by_name']) ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <!-- 3. SCANNABLE CODE 128 BARCODE -->
        <div class="barcode-container">
            <div id="barcodeSvgWrap" class="barcode-svg-wrap"></div>
            <div style="font-family: monospace; font-size: 11px; font-weight: 800; letter-spacing: 0.12em; margin-top: 3px;">
                *<?= htmlspecialchars($note['credit_note_no']) ?>*
            </div>
        </div>

        <div class="divider-solid"></div>

        <!-- 4. RETURNED ITEMS BREAKDOWN -->
        <div class="fw-bold" style="font-size: 10px; text-transform: uppercase; color: #475569; margin-bottom: 2px;">
            Returned Product Details:
        </div>
        <table class="table-items">
            <thead>
                <tr>
                    <th class="col-item">Item</th>
                    <th class="col-qty">Qty</th>
                    <th class="col-price">Price</th>
                    <th class="col-total">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): 
                    $qty = (float)$it['quantity'];
                    $unitPrice = (float)$it['unit_price'];
                    $total = (float)$it['total_amount'];
                ?>
                    <tr>
                        <td class="col-item">
                            <div class="fw-bold"><?= htmlspecialchars($it['product_name']) ?></div>
                            <div style="font-size: 9px; color: #64748b;">
                                <?= htmlspecialchars($it['sku'] ?: $it['barcode']) ?>
                                <?php if ($it['item_condition'] === 'damaged'): ?>
                                    <span style="color: #dc2626; font-weight: 700;">[Damaged]</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="col-qty tabular-nums"><?= (floor($qty) == $qty) ? (int)$qty : number_format($qty, 2) ?></td>
                        <td class="col-price tabular-nums"><?= number_format($unitPrice, 2) ?></td>
                        <td class="col-total tabular-nums fw-bold"><?= number_format($total, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="divider-dash"></div>

        <!-- 5. CREDIT TOTALS & REMAINING BALANCE -->
        <table class="table-totals">
            <tr>
                <td class="text-left">Total Return Value:</td>
                <td class="text-right tabular-nums"><?= htmlspecialchars($currency) ?> <?= number_format($note['total_amount'], 2) ?></td>
            </tr>
            <?php if ((float)$note['redeemed_amount'] > 0.001): ?>
                <tr>
                    <td class="text-left" style="color: #64748b;">Previously Redeemed:</td>
                    <td class="text-right tabular-nums" style="color: #64748b;">- <?= htmlspecialchars($currency) ?> <?= number_format($note['redeemed_amount'], 2) ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <!-- PROMINENT REMAINING CREDIT BOX -->
        <div class="credit-badge">
            <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #475569;">
                <?= ((float)$note['remaining_balance'] <= 0.001) ? 'STATUS: FULLY REDEEMED' : 'AVAILABLE CREDIT BALANCE' ?>
            </div>
            <div class="fw-bolder tabular-nums" style="font-size: 18px; color: <?= ((float)$note['remaining_balance'] <= 0.001) ? '#64748b' : '#0f172a' ?>; margin-top: 2px;">
                <?= htmlspecialchars($currency) ?> <?= number_format($note['remaining_balance'], 2) ?>
            </div>
        </div>

        <!-- 6. REDEMPTION INSTRUCTIONS -->
        <div class="instructions-box">
            <?php if ((float)$note['remaining_balance'] > 0.001): ?>
                &#10003; <strong>HOW TO REDEEM:</strong> Present this voucher or scan barcode at any Curtiss POS register during checkout to deduct this amount from your purchase. Partial redemption is allowed. Valid for 6 months.
            <?php else: ?>
                This Return Credit Note has been fully utilized. Thank you!
            <?php endif; ?>
        </div>

        <div class="divider-double"></div>

        <!-- 7. FOOTER & BRANCHES -->
        <div class="text-center">
            <div style="font-weight: 700; font-size: 11px;">Thank You For Shopping With Us!</div>
            <?php if (!empty($branchInfo['company_website'])): ?>
                <div style="font-size: 10px; margin-top: 2px; color: #475569;"><?= htmlspecialchars($branchInfo['company_website']) ?></div>
            <?php endif; ?>

            <?php if (count($allBranches) > 1): ?>
                <div class="divider-solid" style="margin: 6px 0;"></div>
                <div style="font-size: 9px; line-height: 1.4; color: #475569;">
                    <div style="font-weight: 700; text-transform: uppercase; margin-bottom: 1px;">Our Branches</div>
                    <?php foreach ($allBranches as $ab): ?>
                        <div><strong><?= htmlspecialchars($ab['name']) ?></strong>: <?= htmlspecialchars($ab['phone'] ?: '—') ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="dev-credit">
                System by Curtiss &bull; <strong style="color: #0f172a;">www.trycurtiss.com</strong>
            </div>
        </div>
    </div>

    <!-- Standalone Code 128 Vector SVG Script -->
    <script src="assets/js/code128.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var noteNo = <?= json_encode($note['credit_note_no']) ?>;
            var container = document.getElementById('barcodeSvgWrap');
            if (container && window.CurtissCode128) {
                var svgHtml = CurtissCode128.generateSVG(noteNo, {
                    width: 1.45,
                    height: 40,
                    showText: false,
                    quietZone: true
                });
                container.innerHTML = svgHtml;
            }
        });

        window.addEventListener('afterprint', function() {
            window.close();
        });

        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 300);
        });
    </script>
</body>
</html>

