<?php
/**
 * Curtiss POS - Thermal Bill Receipt View (80mm / 88mm Xprinter & Standard POS)
 * Clean, modern layout, perfect tabular alignments, detailed item & savings breakdown, system branding, and developer credit.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Sale.php';
require_once __DIR__ . '/core/Settings.php';
require_once __DIR__ . '/core/Audit.php';

Auth::requireLogin();
if (Auth::isSpecialUser()) {
    header('Location: dashboard');
    exit;
}
Auth::requirePermission('pos.access');

$saleId = (int)($_GET['sale_id'] ?? 0);
$isReprint = (int)($_GET['reprint'] ?? 0) === 1;

$companyInfo = Settings::getCompanyInfo();
$allBranches = Settings::getAllActiveBranches();
$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
$currentBranchInfo = Settings::getBranchInfo($activeBranchId);
$currency = $companyInfo['currency'] ?? 'LKR';

// ==========================================
// ONLINE AUTHORITATIVE RECEIPT RENDERING
// ==========================================
$receiptData = Sale::getReceiptData($saleId);

if (!$receiptData) {
    die("Receipt record not found.");
}

$sale = $receiptData['sale'];
$items = $receiptData['items'];
$payments = $receiptData['payments'];

$branchInfo = Settings::getBranchInfo((int)($sale['branch_id'] ?? 1));
$companyLogo = $branchInfo['company_logo'] ?? $companyInfo['logo'] ?? '';
$businessName = $branchInfo['company_name'] ?? $companyInfo['name'] ?? 'Curtiss Retail';
$currency = $branchInfo['currency'] ?? 'LKR';

$grossSubtotal = (float)($receiptData['gross_subtotal'] ?? 0);
$itemDiscountTotal = (float)($receiptData['item_discount_total'] ?? 0);
$invoiceDiscountTotal = (float)($receiptData['invoice_discount_total'] ?? 0);
$totalSavings = (float)($receiptData['total_savings'] ?? 0);
$cartSubtotal = (float)$sale['subtotal'];
$netTotal = (float)$sale['total_amount'];

if ($isReprint) {
    if (!Auth::hasPermission('sales.reprint_receipt')) {
        die("Permission denied to reprint sales receipt.");
    }
    Audit::log('SALES_REPRINT_RECEIPT', 'pos', (string)$saleId, null, [
        'invoice_no' => $sale['invoice_no']
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?= htmlspecialchars($sale['invoice_no']) ?> - <?= htmlspecialchars($businessName) ?></title>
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
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        .divider-dash {
            border-top: 1px dashed #334155;
            margin: 7px 0;
        }
        .divider-double {
            border-top: 3px double #0f172a;
            margin: 7px 0;
        }
        .divider-solid {
            border-top: 1px solid #cbd5e1;
            margin: 6px 0;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3px 6px;
            font-size: 10.5px;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
        }
        .meta-label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.03em;
        }
        .meta-val {
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
        }
        .table-items {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 4px 0;
        }
        .table-items th {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            padding: 4px 0;
            border-bottom: 1.5px solid #0f172a;
        }
        .table-items td {
            padding: 3px 0;
            vertical-align: top;
            font-size: 11px;
        }
        .col-desc  { width: 46%; text-align: left; }
        .col-qty   { width: 14%; text-align: center; }
        .col-price { width: 20%; text-align: right; }
        .col-total { width: 20%; text-align: right; }
        .item-title {
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
            word-break: break-word;
        }
        .item-sub {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 1px;
        }
        .savings-badge {
            border: 1px dashed #0f172a;
            background: #f8fafc;
            border-radius: 4px;
            padding: 5px 8px;
            margin: 6px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 800;
            font-size: 11px;
        }
        .table-totals {
            width: 100%;
            border-collapse: collapse;
        }
        .table-totals td {
            padding: 2.5px 0;
            font-size: 11px;
        }
        .dev-credit {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px dotted #94a3b8;
            font-size: 9.5px;
            color: #475569;
            text-align: center;
            letter-spacing: 0.02em;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            .btn-print-box { display: none !important; }
            .receipt-card {
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 4mm 2mm !important;
                max-width: 100% !important;
                width: 100% !important;
            }
        }
    </style>
</head>
<body>
    <!-- Top Action Toolbar (Hidden during print) -->
    <div class="btn-print-box">
        <button class="btn-action" onclick="window.print()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
            Print Receipt
        </button>
        <button class="btn-action btn-close" onclick="window.close()">Close</button>
    </div>

    <div class="receipt-card">
        <?php if ($isReprint): ?>
            <div class="text-center" style="border: 1.5px solid #0f172a; padding: 2px 4px; font-weight: 800; font-size: 10px; margin-bottom: 8px; text-transform: uppercase;">
                ** REPRINTED / DUPLICATE RECEIPT **
            </div>
        <?php endif; ?>

        <!-- 1. SYSTEM STORE INFORMATION -->
        <div class="text-center">
            <?php if (!empty($companyLogo) && file_exists(__DIR__ . '/' . $companyLogo)): ?>
                <img src="<?= htmlspecialchars($companyLogo) ?>" alt="Logo" class="receipt-logo">
            <?php endif; ?>
            <?php if (!empty($branchInfo['branch_address'])): ?>
                <div style="font-size: 10.5px; color: #475569; margin-top: 2px;"><?= htmlspecialchars($branchInfo['branch_address']) ?></div>
            <?php endif; ?>
            <div style="font-size: 10px; color: #475569; margin-top: 2px;">
                <?php if (!empty($branchInfo['branch_phone'])): ?>
                    <span>Tel: <?= htmlspecialchars($branchInfo['branch_phone']) ?></span>
                <?php endif; ?>
                <?php if (!empty($branchInfo['company_whatsapp'])): ?>
                    <span><?= !empty($branchInfo['branch_phone']) ? ' | ' : '' ?>WA: <?= htmlspecialchars($branchInfo['company_whatsapp']) ?></span>
                <?php endif; ?>
            </div>
            <?php if (!empty($branchInfo['company_website'])): ?>
                <div style="font-size: 10px; color: #0284c7; font-weight: 600; margin-top: 1px;"><?= htmlspecialchars($branchInfo['company_website']) ?></div>
            <?php elseif (!empty($branchInfo['branch_email'])): ?>
                <div style="font-size: 10px; color: #64748b; margin-top: 1px;"><?= htmlspecialchars($branchInfo['branch_email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="divider-dash"></div>

        <?php
        $invDate = !empty($sale['ended_at']) ? $sale['ended_at'] : (!empty($sale['started_at']) ? $sale['started_at'] : $sale['created_at']);
        $startTime = !empty($sale['started_at']) ? $sale['started_at'] : $sale['created_at'];
        $endTime = !empty($sale['ended_at']) ? $sale['ended_at'] : (!empty($sale['updated_at']) ? $sale['updated_at'] : $sale['created_at']);
        ?>
        <!-- 2. INVOICE METADATA GRID (Crisp 2-Column Alignment) -->
        <div class="meta-grid">
            <div class="meta-item">
                <span class="meta-label">Invoice Number</span>
                <span class="meta-val">#<?= htmlspecialchars($sale['invoice_no']) ?></span>
            </div>
            <div class="meta-item text-right">
                <span class="meta-label">Date</span>
                <span class="meta-val"><?= date('d M Y', strtotime($invDate)) ?></span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Invoice Start Time</span>
                <span class="meta-val"><?= date('h:i:s A', strtotime($startTime)) ?></span>
            </div>
            <div class="meta-item text-right">
                <span class="meta-label">Invoice End Time</span>
                <span class="meta-val"><?= date('h:i:s A', strtotime($endTime)) ?></span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Customer</span>
                <span class="meta-val">
                    <?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?>
                    <?php if (!empty($sale['customer_phone'])): ?>
                        <br><span style="font-weight: 500; font-size: 9.5px; color: #64748b;"><?= htmlspecialchars($sale['customer_phone']) ?></span>
                    <?php endif; ?>
                </span>
            </div>
            <div class="meta-item text-right">
                <span class="meta-label">Cashier</span>
                <span class="meta-val"><?= htmlspecialchars($sale['cashier_name']) ?></span>
                <?php if (!empty($sale['sales_rep_name'])): ?>
                    <span style="font-weight: 500; font-size: 9.5px; color: #64748b;">Rep: <?= htmlspecialchars($sale['sales_rep_name']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="divider-dash"></div>

        <!-- 3. DETAILED ITEMS TABLE (Perfect 4-Column Layout) -->
        <table class="table-items">
            <thead>
                <tr>
                    <th class="col-desc">Item Description</th>
                    <th class="col-qty">Qty</th>
                    <th class="col-price">Price</th>
                    <th class="col-total">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php 
                        $isGc = !empty($item['is_gift_card']) || !empty($item['gift_card_code']); 
                        $qty = (float)$item['quantity'];
                        $unitPrice = (float)$item['unit_price'];
                        $lineTotal = (float)$item['line_total'];
                        $itemDisc = (float)($item['discount_amount'] ?? 0);
                        $itemPromo = (float)($item['promo_discount_amount'] ?? 0);
                        $cleanDiscVal = !empty($item['discount_value']) ? trim(preg_split('/[+-]/', $item['discount_value'])[0]) : '';
                        $totalLineDisc = $itemDisc + $itemPromo;
                    ?>
                    <tr>
                        <td class="col-desc">
                            <div class="item-title">
                                <?= $isGc ? 'Gift Voucher: ' . htmlspecialchars($item['gift_card_code']) : htmlspecialchars($item['product_name']) ?><?php if (!$isGc && $totalLineDisc > 0.001): ?> <span class="item-inline-disc">(-<?= htmlspecialchars($currency) ?> <?= number_format($totalLineDisc, 2) ?>)</span><?php endif; ?>
                            </div>
                            <?php if ($isGc): ?>
                                <div class="item-sub">Code: <?= htmlspecialchars($item['gift_card_code']) ?><?= !empty($item['gift_card_expiry']) ? ' | Exp: ' . date('d/m/Y', strtotime($item['gift_card_expiry'])) : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="col-qty tabular-nums"><?= $qty == (int)$qty ? (int)$qty : number_format($qty, 2) ?></td>
                        <td class="col-price tabular-nums"><?= number_format($unitPrice, 2) ?></td>
                        <td class="col-total tabular-nums fw-bold"><?= number_format($lineTotal, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="divider-dash"></div>

        <!-- 4. TOTALS & SAVINGS BREAKDOWN -->
        <table class="table-totals">
            <tr>
                <td class="text-left">Gross Subtotal:</td>
                <td class="text-right tabular-nums"><?= htmlspecialchars($currency) ?> <?= number_format($grossSubtotal > 0 ? $grossSubtotal : $cartSubtotal, 2) ?></td>
            </tr>
            <?php if ($itemDiscountTotal > 0.001): ?>
                <tr>
                    <td class="text-left">Item Discounts:</td>
                    <td class="text-right tabular-nums" style="color: #0f172a;">- <?= htmlspecialchars($currency) ?> <?= number_format($itemDiscountTotal, 2) ?></td>
                </tr>
            <?php endif; ?>
            <?php if ($invoiceDiscountTotal > 0.001 || !empty($receiptData['customer_facing_discount'])): ?>
                <?php $invDiscShown = $invoiceDiscountTotal > 0 ? $invoiceDiscountTotal : abs((float)$cartSubtotal - (float)$netTotal); ?>
                <tr>
                    <td class="text-left">Bill Discount <?= !empty($receiptData['customer_facing_discount']) ? '(' . htmlspecialchars($receiptData['customer_facing_discount']) . ')' : '' ?>:</td>
                    <td class="text-right tabular-nums" style="color: #0f172a;">- <?= htmlspecialchars($currency) ?> <?= number_format($invDiscShown, 2) ?></td>
                </tr>
            <?php endif; ?>
            <tr class="fw-bolder" style="font-size: 14px; border-top: 1.5px solid #0f172a;">
                <td class="text-left" style="padding-top: 5px;">NET TOTAL:</td>
                <td class="text-right tabular-nums" style="padding-top: 5px;"><?= htmlspecialchars($currency) ?> <?= number_format($netTotal, 2) ?></td>
            </tr>
        </table>

        <!-- TOTAL SAVINGS BANNER -->
        <?php if ($totalSavings > 0.001): ?>
            <div class="savings-badge">
                <span>&#9733; TOTAL SAVINGS</span>
                <span class="tabular-nums">- <?= htmlspecialchars($currency) ?> <?= number_format($totalSavings, 2) ?></span>
            </div>
        <?php endif; ?>

        <div class="divider-dash"></div>

        <!-- 5. PAYMENT BREAKDOWN -->
        <div class="fw-bold" style="font-size: 10px; text-transform: uppercase; color: #475569; margin-bottom: 2px;">
            Payment Summary:
        </div>
        <table class="table-totals">
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td class="text-left">
                        <?= htmlspecialchars($p['payment_method']) ?>
                        <?= !empty($p['reference_no']) ? '(' . htmlspecialchars($p['reference_no']) . ')' : '' ?>:
                    </td>
                    <td class="text-right tabular-nums"><?= htmlspecialchars($currency) ?> <?= number_format($p['amount'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($receiptData['change_amount'] > 0.001): ?>
                <tr class="fw-bold" style="border-top: 1px dotted #cbd5e1;">
                    <td class="text-left" style="padding-top: 3px;">CHANGE RETURN:</td>
                    <td class="text-right tabular-nums" style="padding-top: 3px;"><?= htmlspecialchars($currency) ?> <?= number_format($receiptData['change_amount'], 2) ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <div class="divider-double"></div>

        <!-- 6. FOOTER, BRANCHES & DEVELOPER CREDIT -->
        <div class="text-center">
            <div style="font-weight: 700; font-size: 11px;"><?= htmlspecialchars($branchInfo['receipt_footer'] ?: 'Thank You For Shopping With Us!') ?></div>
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

                <!-- DEVELOPER CREDIT -->
            <div class="dev-credit">
                System by Curtiss &bull; <strong style="color: #0f172a;">www.trycurtiss.com</strong>
            </div>
        </div>
    </div>

    <script>
        // Automatically close the window after printing or cancelling the print dialog
        window.addEventListener('afterprint', function() {
            window.close();
        });

        // Trigger print once document has loaded with a brief delay for complete rendering
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 200);
        });
    </script>
</body>
</html>