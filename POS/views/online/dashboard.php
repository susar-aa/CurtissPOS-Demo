<?php
/**
 * Curtiss POS - Online Store Management Dashboard Shell View
 * Stage 02: Initial Online Store Dashboard Shell & Foundation Management
 */

$csrfToken = $_SESSION['csrf_token'] ?? '';
$storeName = $settings['store_name'] ?? 'CurtissPOS Online Store';
$storeDomain = $settings['store_domain'] ?? 'demo.trycurtiss.com';
$storeStatus = $settings['store_status'] ?? 'active';
$contactPhone = $settings['store_contact_phone'] ?? '0770000000';
$contactEmail = $settings['store_contact_email'] ?? 'trycurtiss@gmail.com';
$reservationDays = $settings['stock_reservation_days'] ?? '3';
$deliveryEnabled = ($settings['islandwide_delivery_enabled'] ?? '1') === '1';
$deliveryFee = number_format((float)($settings['default_delivery_fee'] ?? 450), 2);
$freeThreshold = number_format((float)($settings['free_delivery_threshold'] ?? 10000), 2);

// Extract server-calculated metrics from OnlineAccounting
$mOrders = $metrics['orders'] ?? [];
$mSales = $metrics['sales'] ?? [];
$mClearing = $metrics['clearing'] ?? [];
$mInv = $metrics['inventory'] ?? [];
$mTopProd = $metrics['top_products'] ?? [];
$mPayments = $metrics['payment_breakdown'] ?? [];
$mIncome = $metrics['income_summary'] ?? [];
$pendingSlips = (int)($metrics['pending_bank_slips'] ?? 0);

$todaySalesFormatted = number_format((float)($mSales['today_sales'] ?? 0), 2);
$totalSalesFormatted = number_format((float)($mSales['total_sales'] ?? 0), 2);
$todayOrdersCount = (int)($mOrders['today_orders'] ?? 0);
$totalOrdersCount = (int)($mOrders['total_orders'] ?? 0);

$totalStockQty = (float)($mInv['total_quantity'] ?? 0);
$reservedStockQty = (float)($mInv['reserved_quantity'] ?? 0);
$lowStockCount = (int)($mInv['low_stock_count'] ?? 0);

$pendingOrdersCount = (int)($mOrders['pending_payment_count'] ?? 0) + (int)($mOrders['processing_count'] ?? 0);
$gatewayClearingAmt = (float)($mClearing['gateway_clearing'] ?? 0);
$codClearingAmt = (float)($mClearing['cod_clearing'] ?? 0);
$totalClearingAmt = $gatewayClearingAmt + $codClearingAmt;
?>

<div style="max-width: 1380px; margin: 0 auto; display: flex; flex-direction: column; gap: 24px;">

    <!-- Executive Title & Environment Status Banner -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px 28px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 8px; background: #0f172a; color: #ffffff;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                </span>
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">Online Store Operations & Hub</h1>
                <span style="display: inline-flex; align-items: center; gap: 5px; background: #dcfce7; color: #15803d; font-size: 11px; font-weight: 800; padding: 3px 10px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.05em;">
                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span>
                    Isolated Context
                </span>
            </div>
            <p style="font-size: 13px; color: #64748b; margin: 0; max-width: 780px; line-height: 1.5;">
                Completely independent digital commerce environment for <strong><?= htmlspecialchars($storeDomain) ?></strong>. Controls physical-to-online stock transfers, online catalog, island-wide delivery fulfillment, and isolated accounting without impacting physical branch registers or inventories.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <a href="online_accounting" class="online-action-btn btn-outline" style="text-decoration:none;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                <span>Financial Ledger</span>
            </a>
            <a href="online_settings" class="online-action-btn btn-outline" style="text-decoration:none;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0 .33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                <span>Store Settings</span>
            </a>
            <?php if ($canManageSettings): ?>
            <button type="button" onclick="openSettingsModal()" class="online-action-btn btn-dark" style="border:none;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                <span>Edit Config</span>
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Real-Time Online Metric Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px;">
        <!-- Today's Web Sales -->
        <a href="online_orders" style="text-decoration: none; color: inherit; display: block; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); transition: transform 0.15s ease, border-color 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.transform='none'; this.style.borderColor='#e2e8f0';">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Today's Web Sales</span>
                <span style="font-size: 10px; font-weight: 800; background: #dcfce7; color: #15803d; padding: 2px 7px; border-radius: 6px;">TODAY</span>
            </div>
            <div style="display: flex; align-items: baseline; gap: 8px;">
                <span style="font-size: 24px; font-weight: 800; color: #0f172a;">LKR <?= $todaySalesFormatted ?></span>
            </div>
            <div style="margin-top: 10px; font-size: 11.5px; color: #64748b; line-height: 1.4;">
                <?= $todayOrdersCount ?> orders today &bull; All-time: LKR <?= $totalSalesFormatted ?>
            </div>
        </a>

        <!-- Online Inventory Reserve -->
        <a href="online_products" style="text-decoration: none; color: inherit; display: block; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); transition: transform 0.15s ease, border-color 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.transform='none'; this.style.borderColor='#e2e8f0';">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Online Stock Reserves</span>
                <span style="font-size: 10px; font-weight: 800; background: #f1f5f9; color: #475569; padding: 2px 7px; border-radius: 6px;">STAGE 4</span>
            </div>
            <div style="display: flex; align-items: baseline; gap: 8px;">
                <span style="font-size: 24px; font-weight: 800; color: #0f172a;"><?= number_format($totalStockQty) ?></span>
                <span style="font-size: 12px; color: #94a3b8; font-weight: 600;">Available Units</span>
            </div>
            <div style="margin-top: 10px; font-size: 11.5px; color: #64748b; line-height: 1.4;">
                <?= number_format($reservedStockQty) ?> reserved &bull; <?= $lowStockCount ?> low stock SKUs
            </div>
        </a>

        <!-- Active Web Orders & Holds -->
        <a href="online_orders" style="text-decoration: none; color: inherit; display: block; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); transition: transform 0.15s ease, border-color 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.transform='none'; this.style.borderColor='#e2e8f0';">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Active Web Orders</span>
                <span style="font-size: 10px; font-weight: 800; background: #f1f5f9; color: #475569; padding: 2px 7px; border-radius: 6px;">STAGE 7</span>
            </div>
            <div style="display: flex; align-items: baseline; gap: 8px;">
                <span style="font-size: 24px; font-weight: 800; color: #0f172a;"><?= $pendingOrdersCount ?></span>
                <span style="font-size: 12px; color: #94a3b8; font-weight: 600;">Pending / In-Process</span>
            </div>
            <div style="margin-top: 10px; font-size: 11.5px; color: #64748b; line-height: 1.4;">
                Hold window (<?= htmlspecialchars($reservationDays) ?>d) &bull; <?= $pendingSlips ?> bank slips review
            </div>
        </a>

        <!-- Isolated Clearing Accounts -->
        <a href="online_accounting" style="text-decoration: none; color: inherit; display: block; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); transition: transform 0.15s ease, border-color 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.transform='none'; this.style.borderColor='#e2e8f0';">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Clearing Receivables</span>
                <span style="font-size: 10px; font-weight: 800; background: #f1f5f9; color: #475569; padding: 2px 7px; border-radius: 6px;">COA 1021-1024</span>
            </div>
            <div style="display: flex; align-items: baseline; gap: 8px;">
                <span style="font-size: 24px; font-weight: 800; color: #0f172a;">LKR <?= number_format($totalClearingAmt, 2) ?></span>
            </div>
            <div style="margin-top: 10px; font-size: 11.5px; color: #64748b; line-height: 1.4;">
                IPG: LKR <?= number_format($gatewayClearingAmt, 2) ?> &bull; COD: LKR <?= number_format($codClearingAmt, 2) ?>
            </div>
        </a>
    </div>

    <!-- Order Fulfillment Pipeline Stepper -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px 24px; box-shadow: 0 2px 8px rgba(15,23,42,0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                <h2 style="font-size: 14px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">Order Fulfillment Pipeline</h2>
            </div>
            <?php if ($pendingSlips > 0): ?>
            <a href="online_orders" style="display: inline-flex; align-items: center; gap: 6px; background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; text-decoration: none;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: #dc2626;"></span>
                <?= $pendingSlips ?> Bank Transfer Slip(s) Pending Review &rarr;
            </a>
            <?php endif; ?>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px;">
            <!-- Pending Payment -->
            <a href="online_orders?status=pending_payment" style="text-decoration:none; color:inherit; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">1. Pending Payment</div>
                <div style="font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= (int)($mOrders['pending_payment_count'] ?? 0) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">3-Day reservation holds</div>
            </a>

            <!-- Processing / Confirmed -->
            <a href="online_orders?status=processing" style="text-decoration:none; color:inherit; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">2. To Pack / Processing</div>
                <div style="font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= (int)($mOrders['processing_count'] ?? 0) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Payment verified</div>
            </a>

            <!-- Packed -->
            <a href="online_orders?status=packed" style="text-decoration:none; color:inherit; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">3. Packed / Ready</div>
                <div style="font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= (int)($mOrders['packed_count'] ?? 0) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Ready for courier pickup</div>
            </a>

            <!-- Dispatched -->
            <a href="online_orders?status=dispatched" style="text-decoration:none; color:inherit; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">4. In-Transit Courier</div>
                <div style="font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= (int)($mOrders['dispatched_count'] ?? 0) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Waybill assigned</div>
            </a>

            <!-- Delivered -->
            <a href="online_orders?status=delivered" style="text-decoration:none; color:inherit; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">5. Delivered</div>
                <div style="font-size: 22px; font-weight: 800; color: #16a34a; margin-top: 4px;"><?= (int)($mOrders['delivered_count'] ?? 0) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">Completed deliveries</div>
            </a>
        </div>
    </div>

    <!-- Financial Performance & Payment Operations (Stage 9 Integration) -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: start;">
        
        <!-- Left: Financial Performance Snapshot (P&L) -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 2px 8px rgba(15,23,42,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                    <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">Financial Snapshot (YTD)</h2>
                </div>
                <a href="online_accounting" style="font-size: 11px; font-weight: 800; background: #f1f5f9; color: #475569; padding: 3px 8px; border-radius: 999px; text-decoration:none;">Online Ledger &rarr;</a>
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                    <tbody>
                        <tr style="height: 40px; border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Gross Online Sales</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a; text-align: right;">LKR <?= number_format((float)($mIncome['gross_sales'] ?? 0), 2) ?></td>
                        </tr>
                        <tr style="height: 40px; border-bottom: 1px solid #f1f5f9; background: #fafafa;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Delivery Fee Revenue</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a; text-align: right;">LKR <?= number_format((float)($mIncome['delivery_revenue'] ?? 0), 2) ?></td>
                        </tr>
                        <tr style="height: 40px; border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0 16px; font-weight: 800; color: #0f172a;">Net Revenue</td>
                            <td style="padding: 0 16px; font-weight: 800; color: #0f172a; text-align: right;">LKR <?= number_format((float)($mIncome['net_revenue'] ?? 0), 2) ?></td>
                        </tr>
                        <tr style="height: 40px; border-bottom: 1px solid #f1f5f9; background: #fafafa;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Cost of Goods Sold (COGS)</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #dc2626; text-align: right;">(LKR <?= number_format((float)($mIncome['cogs'] ?? 0), 2) ?>)</td>
                        </tr>
                        <tr style="height: 40px; border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0 16px; font-weight: 800; color: #0f172a;">Gross Profit</td>
                            <td style="padding: 0 16px; font-weight: 800; color: #0f172a; text-align: right;">LKR <?= number_format((float)($mIncome['gross_profit'] ?? 0), 2) ?></td>
                        </tr>
                        <tr style="height: 40px; border-bottom: 1px solid #f1f5f9; background: #fafafa;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Operating Expenses</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #dc2626; text-align: right;">(LKR <?= number_format((float)($mIncome['total_operating_expenses'] ?? 0), 2) ?>)</td>
                        </tr>
                        <tr style="height: 44px; background: #f8fafc;">
                            <td style="padding: 0 16px; font-weight: 800; color: #0f172a; font-size: 13px;">Net Profit / (Loss)</td>
                            <td style="padding: 0 16px; font-weight: 800; color: <?= ((float)($mIncome['net_profit'] ?? 0) >= 0) ? '#16a34a' : '#dc2626' ?>; text-align: right; font-size: 13px;">
                                LKR <?= number_format((float)($mIncome['net_profit'] ?? 0), 2) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 14px; display: flex; justify-content: space-between; align-items: center; font-size: 11.5px; color: #64748b;">
                <span>Double-entry balanced to dedicated <code>online_coa</code></span>
                <a href="online_accounting" style="color: #0f172a; font-weight: 700; text-decoration: none;">View P&L Report &rarr;</a>
            </div>
        </div>

        <!-- Right: Payment Methods Breakdown & Volume -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 2px 8px rgba(15,23,42,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                    <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">Payment Methods Volume</h2>
                </div>
                <span style="font-size: 11px; font-weight: 700; color: #64748b;">All Channels</span>
            </div>

            <?php if (empty($mPayments)): ?>
                <div style="padding: 30px; text-align: center; color: #94a3b8; font-size: 12.5px; border: 1px dashed #cbd5e1; border-radius: 12px;">
                    No order payments processed yet. Volume will appear as online transactions are recorded.
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($mPayments as $pm): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #f1f5f9;">
                            <div>
                                <span style="font-size: 12px; font-weight: 800; color: #0f172a; text-transform: uppercase;">
                                    <?= htmlspecialchars(str_replace('_', ' ', $pm['payment_method'])) ?>
                                </span>
                                <div style="font-size: 11px; color: #64748b;"><?= (int)$pm['order_count'] ?> order(s)</div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 13px; font-weight: 800; color: #0f172a;">
                                    LKR <?= number_format((float)$pm['total_volume'], 2) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="margin-top: 16px; padding: 12px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
                <div style="font-size: 12px; font-weight: 700; color: #0f172a;">Isolated Online Bank Account</div>
                <div style="font-size: 12px; font-weight: 800; color: #16a34a;">Commercial Bank (Active)</div>
            </div>
        </div>

    </div>

    <!-- Online Store Sub-Modules Navigation Grid (Stage 2 Shell Foundation) -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 2px 8px rgba(15,23,42,0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">Management Sub-Routes</h2>
            </div>
            <span style="font-size: 11px; font-weight: 700; color: #64748b;">Sub-routes mapped in <code>POS/index.php</code></span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 14px;">
            <!-- Catalog Module -->
            <a href="online_products" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 14px; padding: 14px 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; color: #0f172a; flex-shrink: 0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </span>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 13px; font-weight: 700; color: #0f172a;">Catalog & Variants</span>
                        <span style="font-size: 9.5px; font-weight: 800; background: #e2e8f0; color: #64748b; padding: 2px 6px; border-radius: 999px;">STAGE 3</span>
                    </div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Online products, categories, SKU attributes</div>
                </div>
            </a>

            <!-- Stock Transfers Module -->
            <a href="online_transfers" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 14px; padding: 14px 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; color: #0f172a; flex-shrink: 0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>
                </span>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 13px; font-weight: 700; color: #0f172a;">Stock Transfers</span>
                        <span style="font-size: 9.5px; font-weight: 800; background: #e2e8f0; color: #64748b; padding: 2px 6px; border-radius: 999px;">STAGE 4</span>
                    </div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Physical-to-online dispatch & receive</div>
                </div>
            </a>

            <!-- Orders & Payments Module -->
            <a href="online_orders" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 14px; padding: 14px 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; color: #0f172a; flex-shrink: 0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                </span>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 13px; font-weight: 700; color: #0f172a;">Orders & Fulfillment</span>
                        <span style="font-size: 9.5px; font-weight: 800; background: #e2e8f0; color: #64748b; padding: 2px 6px; border-radius: 999px;">STAGE 7</span>
                    </div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Hold reservations, payment slips, status</div>
                </div>
            </a>

            <!-- Delivery & Logistics Module -->
            <a href="online_delivery" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 14px; padding: 14px 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; color: #0f172a; flex-shrink: 0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                </span>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 13px; font-weight: 700; color: #0f172a;">Delivery & Logistics</span>
                        <span style="font-size: 9.5px; font-weight: 800; background: #e2e8f0; color: #64748b; padding: 2px 6px; border-radius: 999px;">STAGE 8</span>
                    </div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Courier dispatch, waybills, COD collection</div>
                </div>
            </a>

            <!-- Online Finance Module -->
            <a href="online_accounting" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 14px; padding: 14px 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; color: #0f172a; flex-shrink: 0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </span>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 13px; font-weight: 700; color: #0f172a;">Online Finance</span>
                        <span style="font-size: 9.5px; font-weight: 800; background: #dcfce7; color: #15803d; padding: 2px 6px; border-radius: 999px;">STAGE 9 ACTIVE</span>
                    </div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Isolated COA, gateway & COD reconciliations</div>
                </div>
            </a>

            <!-- Storefront CMS Module -->
            <a href="online_website" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 14px; padding: 14px 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; transition: all 0.15s ease;" onmouseover="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0';">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; color: #0f172a; flex-shrink: 0;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                </span>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 13px; font-weight: 700; color: #0f172a;">Storefront CMS</span>
                        <span style="font-size: 9.5px; font-weight: 800; background: #e2e8f0; color: #64748b; padding: 2px 6px; border-radius: 999px;">STAGE 5</span>
                    </div>
                    <div style="font-size: 11.5px; color: #64748b; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Banners, SEO, homepage collections</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Main Two-Column Structure: Isolation Verification & Settings Table -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: start;">
        
        <!-- Left: Architecture & Isolation Safeguards Card -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 2px 8px rgba(15,23,42,0.04);">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">System Isolation Safeguards</h2>
            </div>

            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div style="display: flex; gap: 12px; padding: 12px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #f1f5f9;">
                    <div style="color: #16a34a; margin-top: 2px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <div>
                        <div style="font-size: 13px; font-weight: 700; color: #0f172a;">Permanent Environment Identity</div>
                        <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                            Identified permanently via <code>OnlineContext::ENVIRONMENT_CODE = 'ONLINE'</code>. A physical branch ID is never substituted or used as an online identifier.
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; padding: 12px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #f1f5f9;">
                    <div style="color: #16a34a; margin-top: 2px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <div>
                        <div style="font-size: 13px; font-weight: 700; color: #0f172a;">Zero Physical POS Cross-Contamination</div>
                        <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                            Physical cash drawer balances, business day opening/closing, and branch inventory lots are 100% isolated and cannot be accidentally read or mutated by web orders.
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; padding: 12px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #f1f5f9;">
                    <div style="color: #16a34a; margin-top: 2px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <div>
                        <div style="font-size: 13px; font-weight: 700; color: #0f172a;">Equal Multi-Branch Transfer Authority</div>
                        <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                            Super Admin, Admin, and Manager roles hold equal full authorization to create, approve, dispatch, and receive physical-to-online stock transfers across all branches.
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; padding: 12px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid #f1f5f9;">
                    <div style="color: #16a34a; margin-top: 2px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <div>
                        <div style="font-size: 13px; font-weight: 700; color: #0f172a;">Protected Backend Route & Audit Guard</div>
                        <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                            Direct URL/API queries from unauthorized roles (e.g. Cashiers) are rejected with HTTP 403 Forbidden and logged automatically to <code>audit_logs</code>.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Foundation Configuration & Policies Card -->
        <div id="settings-section" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 2px 8px rgba(15,23,42,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                    <h2 style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0; text-transform: uppercase; letter-spacing: 0.05em;">Online Store Configuration</h2>
                </div>
                <a href="online_settings" style="font-size: 11px; font-weight: 800; background: #f1f5f9; color: #475569; padding: 3px 8px; border-radius: 999px; text-decoration:none;">Settings Panel &rarr;</a>
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
                    <tbody>
                        <tr style="height: 44px; border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b; width: 40%;">Storefront Name</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a;" id="display-store_name"><?= htmlspecialchars($storeName) ?></td>
                        </tr>
                        <tr style="height: 44px; border-bottom: 1px solid #f1f5f9; background: #fafafa;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Primary Domain</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a;" id="display-store_domain"><?= htmlspecialchars($storeDomain) ?></td>
                        </tr>
                        <tr style="height: 44px; border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Operational Status</td>
                            <td style="padding: 0 16px; font-weight: 700;" id="display-store_status">
                                <?php if ($storeStatus === 'active'): ?>
                                    <span style="display: inline-flex; align-items: center; gap: 5px; color: #16a34a; background: #dcfce7; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 800; text-transform: uppercase;">Active</span>
                                <?php else: ?>
                                    <span style="display: inline-flex; align-items: center; gap: 5px; color: #ea580c; background: #ffedd5; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 800; text-transform: uppercase;">Maintenance</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr style="height: 44px; border-bottom: 1px solid #f1f5f9; background: #fafafa;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Customer Hotline</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a;" id="display-store_contact_phone"><?= htmlspecialchars($contactPhone) ?></td>
                        </tr>
                        <tr style="height: 44px; border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Support Email</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a;" id="display-store_contact_email"><?= htmlspecialchars($contactEmail) ?></td>
                        </tr>
                        <tr style="height: 44px; border-bottom: 1px solid #f1f5f9; background: #fafafa;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Stock Reservation Hold</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a;" id="display-stock_reservation_days"><?= htmlspecialchars($reservationDays) ?> Days</td>
                        </tr>
                        <tr style="height: 44px; border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Island-Wide Delivery</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a;" id="display-islandwide_delivery_enabled">
                                <?= $deliveryEnabled ? '<span style="color:#16a34a; font-weight:800;">Enabled (Sri Lanka)</span>' : '<span style="color:#dc2626; font-weight:800;">Disabled</span>' ?>
                            </td>
                        </tr>
                        <tr style="height: 44px; border-bottom: 1px solid #f1f5f9; background: #fafafa;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Default Courier Rate</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a;" id="display-default_delivery_fee">LKR <?= $deliveryFee ?></td>
                        </tr>
                        <tr style="height: 44px;">
                            <td style="padding: 0 16px; font-weight: 700; color: #64748b;">Free Delivery Threshold</td>
                            <td style="padding: 0 16px; font-weight: 700; color: #0f172a;" id="display-free_delivery_threshold">LKR <?= $freeThreshold ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 14px; font-size: 11.5px; color: #64748b; line-height: 1.4;">
                All setting changes are validated, stored in <code>online_settings</code>, and logged with full parameter diffs in the security audit trail.
            </div>
        </div>

    </div>

</div>

<!-- Modal for Foundation Settings Editing (Restricted to Super Admin & Admin) -->
<?php if ($canManageSettings): ?>
<div id="settingsModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1080; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
    <div style="background: #ffffff; border-radius: 16px; max-width: 580px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 28px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); box-sizing: border-box;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                <h3 style="font-size: 17px; font-weight: 800; color: #0f172a; margin: 0;">Edit Online Store Settings</h3>
            </div>
            <button type="button" onclick="closeSettingsModal()" style="background: transparent; border: none; font-size: 20px; color: #94a3b8; cursor: pointer;">&times;</button>
        </div>

        <form id="onlineSettingsForm" onsubmit="submitOnlineSettings(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Storefront Title</label>
                    <input type="text" name="store_name" value="<?= htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Primary Domain</label>
                        <input type="text" name="store_domain" value="<?= htmlspecialchars($storeDomain, ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Store Status</label>
                        <select name="store_status" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                            <option value="active" <?= $storeStatus === 'active' ? 'selected' : '' ?>>Active (Publicly Live)</option>
                            <option value="maintenance" <?= $storeStatus === 'maintenance' ? 'selected' : '' ?>>Maintenance Mode</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Customer Hotline</label>
                        <input type="text" name="store_contact_phone" value="<?= htmlspecialchars($contactPhone, ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Support Email</label>
                        <input type="email" name="store_contact_email" value="<?= htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Stock Reservation Hold (Days)</label>
                        <input type="number" min="1" max="30" name="stock_reservation_days" value="<?= htmlspecialchars($reservationDays, ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Island-Wide Delivery</label>
                        <select name="islandwide_delivery_enabled" style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                            <option value="1" <?= $deliveryEnabled ? 'selected' : '' ?>>Enabled</option>
                            <option value="0" <?= !$deliveryEnabled ? 'selected' : '' ?>>Disabled</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Default Courier Rate (LKR)</label>
                        <input type="number" step="0.01" min="0" name="default_delivery_fee" value="<?= htmlspecialchars((string)($settings['default_delivery_fee'] ?? 450), ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 5px;">Free Delivery Threshold (LKR)</label>
                        <input type="number" step="0.01" min="0" name="free_delivery_threshold" value="<?= htmlspecialchars((string)($settings['free_delivery_threshold'] ?? 10000), ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 13px; box-sizing: border-box;">
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
                <button type="button" onclick="closeSettingsModal()" style="height: 38px; padding: 0 18px; border-radius: 999px; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 12px; font-weight: 700; cursor: pointer;">Cancel</button>
                <button type="submit" id="saveSettingsBtn" style="height: 38px; padding: 0 22px; border-radius: 999px; background: #0f172a; color: #ffffff; border: none; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openSettingsModal() {
    const modal = document.getElementById('settingsModal');
    if (modal) {
        modal.style.display = 'flex';
    }
}

function closeSettingsModal() {
    const modal = document.getElementById('settingsModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

async function submitOnlineSettings(e) {
    e.preventDefault();
    const btn = document.getElementById('saveSettingsBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = 'Saving...';
    }

    const form = document.getElementById('onlineSettingsForm');
    const formData = new FormData(form);
    const payload = {};
    formData.forEach((val, key) => { payload[key] = val; });

    try {
        const res = await fetch('api/online_settings_update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (data.success) {
            alert('Settings updated successfully!');
            window.location.reload();
        } else {
            alert('Error: ' + (data.error || (data.errors ? data.errors.join(', ') : 'Failed to update settings.')));
        }
    } catch (err) {
        alert('Communication error: ' + err.message);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = 'Save Changes';
        }
    }
}
</script>
<?php endif; ?>
