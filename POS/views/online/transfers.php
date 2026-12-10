<?php
/**
 * Curtiss POS - Physical-to-Online Multi-Branch Stock Transfers & Online Inventory View
 * Stage 04: Full Multi-Branch Transfers Queue, In-Transit Logistics & Dedicated Online Inventory
 */

declare(strict_types=1);

$csrfToken = $csrfToken ?? '';
$branches = $branches ?? [];
$transfers = $transfers ?? [];
$totalRecords = $totalRecords ?? 0;
$limit = $limit ?? 25;
$offset = $offset ?? 0;
$onlineCatalog = $onlineCatalog ?? [];
$onlineInventory = $onlineInventory ?? [];

// Calculate summary metrics
$pendingDispatchCount = 0;
$inTransitCount = 0;
$receivedCount = 0;
foreach ($transfers as $t) {
    if (in_array($t['status'], ['draft', 'approved'], true)) $pendingDispatchCount++;
    if ($t['status'] === 'dispatched') $inTransitCount++;
    if (in_array($t['status'], ['received', 'partially_received'], true)) $receivedCount++;
}

$totalAvailableStock = 0.0;
foreach ($onlineInventory as $inv) {
    $totalAvailableStock += (float)($inv['available_quantity'] ?? 0);
}
?>

<div style="max-width: 1440px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px;">

    <!-- Top Action / Header Banner -->
    <div class="online-shell-banner" style="margin-bottom: 0;">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 9px; background: #0f172a; color: #ffffff;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>
                </span>
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">Multi-Branch Stock Transfers (Physical-to-Online)</h1>
                <span style="display: inline-flex; align-items: center; gap: 5px; background: #dcfce7; color: #15803d; font-size: 11px; font-weight: 800; padding: 3px 10px; border-radius: 999px; text-transform: uppercase;">
                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span> Active Transfer Engine
                </span>
            </div>
            <p style="font-size: 13px; color: #64748b; margin: 0; max-width: 820px; line-height: 1.5;">
                Move physical branch stock (Kurunegala, Colombo) into the Online Store reserve. Preserves exact stock-lot cost, tracks in-transit logistics, and enforces atomic receipt confirmation with discrepancy handling.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <button type="button" class="online-action-btn btn-dark" onclick="TransferUI.openCreateModal()" style="cursor: pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>+ Create Transfer</span>
            </button>
        </div>
    </div>

    <!-- Metric Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Pending Dispatch</div>
            <div style="font-size: 24px; font-weight: 800; color: #0f172a;" id="metricPendingCount"><?= $pendingDispatchCount ?></div>
            <div style="margin-top: 4px; font-size: 11px; color: #94a3b8;">Draft &amp; Approved transfers awaiting branch dispatch</div>
        </div>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">In-Transit (En Route)</div>
            <div style="font-size: 24px; font-weight: 800; color: #0284c7;" id="metricInTransitCount"><?= $inTransitCount ?></div>
            <div style="margin-top: 4px; font-size: 11px; color: #94a3b8;">Dispatched lots awaiting online confirmation</div>
        </div>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Received Transfers</div>
            <div style="font-size: 24px; font-weight: 800; color: #15803d;" id="metricReceivedCount"><?= $receivedCount ?></div>
            <div style="margin-top: 4px; font-size: 11px; color: #94a3b8;">Successfully credited to live online inventory</div>
        </div>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">Online Available Units</div>
            <div style="font-size: 24px; font-weight: 800; color: #0f172a;" id="metricAvailableUnits"><?= number_format($totalAvailableStock, 0) ?></div>
            <div style="margin-top: 4px; font-size: 11px; color: #94a3b8;">Live sellable stock across all online variants</div>
        </div>
    </div>

    <!-- Equal Authority Callout -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #16a34a; color: #ffffff; font-size: 11px; font-weight: 800;">✓</span>
            <div>
                <span style="font-size: 12.5px; font-weight: 700; color: #0f172a;">Equal Full Transfer Authority Active</span>
                <span style="font-size: 11.5px; color: #64748b; margin-left: 6px;">Manager, Admin, and Super Admin roles hold equal authority to create, approve, dispatch, and confirm receipt.</span>
            </div>
        </div>
        <span style="font-size: 11px; font-weight: 700; color: #64748b; background: #f8fafc; border: 1px solid #e2e8f0; padding: 4px 10px; border-radius: 999px;">
            Permission: online.transfers.manage
        </span>
    </div>

    <!-- Segmented Navigation Controls -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; background: #ffffff; padding: 8px 12px; border-radius: 14px; border: 1px solid #e2e8f0;">
        <div style="display: inline-flex; background: #f1f5f9; padding: 4px; border-radius: 10px; gap: 4px;">
            <button type="button" class="catalog-tab-btn active" id="tabBtnTransfers" onclick="TransferUI.switchTab('transfers')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>
                <span>Transfers Queue</span>
                <span class="tab-badge" id="badgeTransferCount"><?= count($transfers) ?></span>
            </button>
            <button type="button" class="catalog-tab-btn" id="tabBtnInventory" onclick="TransferUI.switchTab('inventory')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
                <span>Online Inventory Balances</span>
                <span class="tab-badge" id="badgeInventoryCount"><?= count($onlineInventory) ?></span>
            </button>
            <button type="button" class="catalog-tab-btn" id="tabBtnLots" onclick="TransferUI.switchTab('lots')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                <span>Online Stock Lots</span>
            </button>
        </div>

        <div style="font-size: 12px; color: #64748b; font-weight: 600;">
            Provenance: <span style="color: #0f172a; font-weight: 700;">Exact Source Lot Unit Cost Preserved</span>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 1: TRANSFERS QUEUE -->
    <!-- ===================================================================== -->
    <div id="tabContentTransfers" class="catalog-tab-content active">
        <!-- Filter Bar -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; flex: 1;">
                <div style="position: relative; width: 280px;">
                    <input type="text" id="trfSearchInput" placeholder="Search by transfer #, branch, notes..." oninput="TransferUI.debounceSearch()" style="width: 100%; height: 36px; padding: 0 12px 0 34px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12.5px; box-sizing: border-box; outline: none;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" style="position: absolute; left: 12px; top: 11px;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </div>

                <select id="trfFilterStatus" onchange="TransferUI.loadTransfers()" style="height: 36px; padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12px; font-weight: 600; color: #334155;">
                    <option value="">All Statuses</option>
                    <option value="draft">Draft</option>
                    <option value="approved">Approved</option>
                    <option value="dispatched">Dispatched (In-Transit)</option>
                    <option value="received">Received</option>
                    <option value="partially_received">Partially Received</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="rejected">Rejected</option>
                </select>

                <select id="trfFilterBranch" onchange="TransferUI.loadTransfers()" style="height: 36px; padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12px; font-weight: 600; color: #334155;">
                    <option value="">All Physical Branches</option>
                    <?php foreach ($branches as $b): ?>
                    <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="font-size: 12px; color: #64748b; font-weight: 600;" id="trfCounterText">
                Showing <?= count($transfers) ?> of <?= $totalRecords ?> transfers
            </div>
        </div>

        <!-- Transfers Table -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <div style="overflow-x: auto;">
                <table class="catalog-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b;">Transfer #</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b;">Source Branch</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b;">Date</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: center;">Items</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Requested</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Dispatched</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Received</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: center;">Status</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="transfersTableBody">
                        <?php if (empty($transfers)): ?>
                        <tr>
                            <td colspan="9" style="padding: 48px; text-align: center; color: #94a3b8; font-size: 13px;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.8"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>
                                    <span>No stock transfers recorded yet. Click "+ Create Transfer" to begin moving branch lots.</span>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($transfers as $trf): ?>
                        <tr class="catalog-row" id="trfRow-<?= (int)$trf['id'] ?>" onclick="TransferUI.viewDetails(<?= (int)$trf['id'] ?>)" style="cursor: pointer;">
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 800; font-family: monospace; color: #0f172a;">
                                <?= htmlspecialchars($trf['transfer_number']) ?>
                            </td>
                            <td style="padding: 12px 16px;">
                                <div style="font-size: 13px; font-weight: 700; color: #1e293b;"><?= htmlspecialchars($trf['source_branch_name'] ?? 'Branch') ?></div>
                                <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($trf['source_branch_code'] ?? '') ?></div>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12px; color: #334155;">
                                <?= htmlspecialchars($trf['transfer_date']) ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 700; text-align: center; color: #0f172a;">
                                <?= (int)$trf['total_items'] ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 700; text-align: right; color: #334155;">
                                <?= number_format((float)$trf['total_requested_quantity'], 2) ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 700; text-align: right; color: #0284c7;">
                                <?= number_format((float)$trf['total_dispatched_quantity'], 2) ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 800; text-align: right; color: #15803d;">
                                <?= number_format((float)$trf['total_received_quantity'], 2) ?>
                            </td>
                            <td style="padding: 12px 16px; text-align: center;">
                                <?php
                                $st = $trf['status'];
                                $badgeClass = match ($st) {
                                    'draft' => 'badge-draft',
                                    'approved' => 'badge-approved',
                                    'dispatched' => 'badge-dispatched',
                                    'received' => 'badge-active',
                                    'partially_received' => 'badge-partial',
                                    'cancelled', 'rejected' => 'badge-inactive',
                                    default => 'badge-draft',
                                };
                                $label = match ($st) {
                                    'draft' => 'Draft',
                                    'approved' => 'Approved',
                                    'dispatched' => 'In-Transit',
                                    'received' => 'Received',
                                    'partially_received' => 'Partially Received',
                                    'cancelled' => 'Cancelled',
                                    'rejected' => 'Rejected',
                                    default => ucfirst($st),
                                };
                                ?>
                                <span class="badge-status <?= $badgeClass ?>"><span class="dot"></span><?= $label ?></span>
                            </td>
                            <td style="padding: 12px 16px; text-align: right;" onclick="event.stopPropagation();">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <?php if ($st === 'draft'): ?>
                                    <button type="button" class="btn-chip" onclick="TransferUI.approveTransfer(<?= (int)$trf['id'] ?>)">Approve</button>
                                    <button type="button" class="btn-chip" style="background:#0f172a; color:#fff;" onclick="TransferUI.dispatchTransfer(<?= (int)$trf['id'] ?>)">Dispatch</button>
                                    <button type="button" class="btn-icon-subtle btn-danger" onclick="TransferUI.openCancelModal(<?= (int)$trf['id'] ?>)" title="Cancel Transfer">✕</button>
                                    <?php elseif ($st === 'approved'): ?>
                                    <button type="button" class="btn-chip" style="background:#0f172a; color:#fff;" onclick="TransferUI.dispatchTransfer(<?= (int)$trf['id'] ?>)">Dispatch</button>
                                    <button type="button" class="btn-icon-subtle btn-danger" onclick="TransferUI.openCancelModal(<?= (int)$trf['id'] ?>)" title="Cancel Transfer">✕</button>
                                    <?php elseif ($st === 'dispatched'): ?>
                                    <button type="button" class="btn-chip" style="background:#15803d; color:#fff;" onclick="TransferUI.openReceiveModal(<?= (int)$trf['id'] ?>)">Confirm Receipt</button>
                                    <button type="button" class="btn-chip" style="background:#fee2e2; color:#b91c1c; border-color:#fca5a5;" onclick="TransferUI.openCancelModal(<?= (int)$trf['id'] ?>)">Reject</button>
                                    <?php else: ?>
                                    <button type="button" class="btn-chip" onclick="TransferUI.viewDetails(<?= (int)$trf['id'] ?>)">View Details</button>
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

    <!-- ===================================================================== -->
    <!-- TAB 2: ONLINE INVENTORY BALANCES -->
    <!-- ===================================================================== -->
    <div id="tabContentInventory" class="catalog-tab-content">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <div style="padding: 14px 18px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 13px; font-weight: 800; color: #0f172a; text-transform: uppercase;">Live Online Inventory (Available for E-Commerce Sale)</span>
                <span style="font-size: 12px; color: #64748b;">Credited strictly via confirmed physical-to-online stock transfers</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="catalog-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b;">Product Name &amp; Variant</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b;">SKU / Slug</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Available Stock</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">In-Transit</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Reserved</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: center;">Active Lots</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: center;">Stock Status</th>
                        </tr>
                    </thead>
                    <tbody id="onlineInventoryTbody">
                        <?php if (empty($onlineInventory)): ?>
                        <tr>
                            <td colspan="7" style="padding: 36px; text-align: center; color: #94a3b8; font-size: 13px;">
                                No inventory received yet. Transfer lots from physical branches to build online reserves.
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($onlineInventory as $invRow): ?>
                        <tr class="catalog-row">
                            <td style="padding: 12px 16px;">
                                <div style="font-size: 13px; font-weight: 700; color: #0f172a;">
                                    <?= htmlspecialchars($invRow['product_name']) ?>
                                </div>
                                <?php if (!empty($invRow['attribute_summary'])): ?>
                                <div style="font-size: 11px; color: #64748b; font-weight: 600;">
                                    Variant: <?= htmlspecialchars($invRow['attribute_summary']) ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12px; font-family: monospace; color: #475569;">
                                <?= htmlspecialchars($invRow['variant_sku'] ?? ('/product/' . $invRow['slug'])) ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 13px; font-weight: 800; text-align: right; color: #0f172a;">
                                <?= number_format((float)$invRow['available_quantity'], 2) ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12px; font-weight: 700; text-align: right; color: #0284c7;">
                                <?= number_format((float)$invRow['in_transit_quantity'], 2) ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12px; font-weight: 700; text-align: right; color: #ea580c;">
                                <?= number_format((float)$invRow['reserved_quantity'], 2) ?>
                            </td>
                            <td style="padding: 12px 16px; text-align: center; font-size: 12px; font-weight: 700; color: #334155;">
                                <?= (int)$invRow['active_lots_count'] ?> Lots
                            </td>
                            <td style="padding: 12px 16px; text-align: center;">
                                <?php
                                $avail = (float)$invRow['available_quantity'];
                                $thresh = (float)$invRow['low_stock_threshold'];
                                if ($avail <= 0) {
                                    echo '<span class="badge-status badge-inactive"><span class="dot"></span>Out of Stock</span>';
                                } elseif ($avail <= $thresh) {
                                    echo '<span class="badge-status badge-draft"><span class="dot"></span>Low Stock</span>';
                                } else {
                                    echo '<span class="badge-status badge-active"><span class="dot"></span>In Stock</span>';
                                }
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 3: ONLINE STOCK LOTS -->
    <!-- ===================================================================== -->
    <div id="tabContentLots" class="catalog-tab-content">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <div style="padding: 14px 18px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 13px; font-weight: 800; color: #0f172a; text-transform: uppercase;">Online Warehouse Lots (Lot Provenance &amp; Preserved Valuation)</span>
                <button type="button" class="btn-chip" onclick="TransferUI.loadLots()">Refresh Lots</button>
            </div>
            <div style="overflow-x: auto;">
                <table class="catalog-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b;">Online Lot #</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b;">Product &amp; Variant</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b;">Source Branch</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Preserved Unit Cost</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Online Price</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Initial Qty</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right;">Remaining Qty</th>
                            <th style="padding: 12px 16px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: center;">Status</th>
                        </tr>
                    </thead>
                    <tbody id="onlineLotsTbody">
                        <tr>
                            <td colspan="8" style="padding: 24px; text-align: center; color: #94a3b8;">
                                Loading online lots...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL: CREATE PHYSICAL-TO-ONLINE STOCK TRANSFER -->
<!-- ========================================================================= -->
<div class="online-modal-backdrop" id="modalCreateTransfer" style="display: none;">
    <div class="online-modal-box" style="max-width: 960px;">
        <div class="online-modal-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                <h2 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Create Physical-to-Online Stock Transfer</h2>
            </div>
            <button type="button" class="btn-icon-subtle" onclick="TransferUI.closeModal('modalCreateTransfer')">✕</button>
        </div>

        <form id="createTransferForm" onsubmit="TransferUI.handleCreateSubmit(event)">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="online-modal-body" style="max-height: 74vh; overflow-y: auto; padding: 20px 24px; display: flex; flex-direction: column; gap: 16px;">
                <!-- Header Controls -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 2fr; gap: 12px;">
                    <div>
                        <label class="form-lbl">Source Physical Branch *</label>
                        <select id="createSrcBranch" name="source_branch_id" required class="form-ctrl" onchange="TransferUI.handleSourceBranchChange()">
                            <option value="">Select Branch</option>
                            <?php foreach ($branches as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="form-lbl">Transfer Date *</label>
                        <input type="date" name="transfer_date" required class="form-ctrl" value="<?= date('Y-m-d') ?>">
                    </div>

                    <div>
                        <label class="form-lbl">Transfer Notes</label>
                        <input type="text" name="notes" class="form-ctrl" placeholder="e.g. Replenishment for newborn wear section">
                    </div>
                </div>

                <!-- Add Items Section -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                        <span style="font-size: 12px; font-weight: 800; color: #0f172a; text-transform: uppercase;">Select Branch Lot &amp; Map to Online Catalog</span>
                        <span style="font-size: 11px; color: #64748b;">Source lot unit cost is preserved exactly upon online receipt</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 2fr 2fr 1fr auto; gap: 10px; align-items: end;">
                        <div>
                            <label class="form-lbl">1. Source Physical Lot *</label>
                            <select id="itemPickerSourceLot" class="form-ctrl" onchange="TransferUI.handleLotPickerChange()">
                                <option value="">Select source branch first</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-lbl">2. Target Online Product / Variant *</label>
                            <select id="itemPickerTargetOnline" class="form-ctrl">
                                <option value="">Select target online item</option>
                                <?php foreach ($onlineCatalog as $p): ?>
                                    <?php if (empty($p['variants'])): ?>
                                    <option value="prod_<?= $p['product_id'] ?>"><?= htmlspecialchars($p['product_name']) ?> (LKR <?= number_format($p['selling_price'], 2) ?>)</option>
                                    <?php else: ?>
                                        <?php foreach ($p['variants'] as $v): ?>
                                        <option value="var_<?= $p['product_id'] ?>_<?= $v['variant_id'] ?>"><?= htmlspecialchars($p['product_name']) ?> - <?= htmlspecialchars($v['attribute_summary']) ?> [<?= htmlspecialchars($v['sku']) ?>]</option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-lbl">Quantity *</label>
                            <input type="number" step="0.01" min="0.01" id="itemPickerQty" class="form-ctrl" placeholder="0.00">
                        </div>

                        <div>
                            <button type="button" class="online-action-btn btn-dark" style="height: 38px; padding: 0 16px;" onclick="TransferUI.addItemToDraftTable()">
                                + Add Row
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Items Draft Table -->
                <div>
                    <div style="font-size: 12px; font-weight: 800; color: #0f172a; text-transform: uppercase; margin-bottom: 8px;">
                        Transfer Items to be Moved (<span id="draftItemsCount">0</span>)
                    </div>
                    <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                            <thead>
                                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                    <th style="padding: 10px 12px; font-weight: 800; color: #64748b;">Source Product &amp; Lot</th>
                                    <th style="padding: 10px 12px; font-weight: 800; color: #64748b;">Target Online Product</th>
                                    <th style="padding: 10px 12px; font-weight: 800; color: #64748b; text-align: right;">Unit Cost</th>
                                    <th style="padding: 10px 12px; font-weight: 800; color: #64748b; text-align: right;">Online Price</th>
                                    <th style="padding: 10px 12px; font-weight: 800; color: #64748b; text-align: right;">Transfer Qty</th>
                                    <th style="padding: 10px 12px; font-weight: 800; color: #64748b; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="draftItemsTbody">
                                <tr>
                                    <td colspan="6" style="padding: 24px; text-align: center; color: #94a3b8;">
                                        No items added yet. Pick a source lot above and click "+ Add Row".
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="online-modal-footer">
                <button type="button" class="online-action-btn btn-outline" onclick="TransferUI.closeModal('modalCreateTransfer')">Cancel</button>
                <button type="submit" class="online-action-btn btn-outline" onclick="document.getElementById('autoDispatchInput').value='0'">Save Draft</button>
                <button type="submit" class="online-action-btn btn-dark" onclick="document.getElementById('autoDispatchInput').value='1'">
                    ⚡ Save &amp; Dispatch Now
                </button>
                <input type="hidden" id="autoDispatchInput" name="auto_dispatch" value="0">
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: TRANSFER DETAILS VIEWER -->
<!-- ========================================================================= -->
<div class="online-modal-backdrop" id="modalTransferDetails" style="display: none;">
    <div class="online-modal-box" style="max-width: 900px;">
        <div class="online-modal-header">
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                    <h2 id="detailsTransferNumber" style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">TRF-ONL-XXXX</h2>
                    <span id="detailsStatusBadge"></span>
                </div>
                <div id="detailsSubheader" style="font-size: 11.5px; color: #64748b; margin-top: 2px;"></div>
            </div>
            <button type="button" class="btn-icon-subtle" onclick="TransferUI.closeModal('modalTransferDetails')">✕</button>
        </div>

        <div class="online-modal-body" style="max-height: 72vh; overflow-y: auto; padding: 20px 24px;">
            <div id="detailsItemsContainer"></div>
        </div>

        <div class="online-modal-footer" id="detailsFooterActions">
            <button type="button" class="online-action-btn btn-outline" onclick="TransferUI.closeModal('modalTransferDetails')">Close</button>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: CONFIRM RECEIPT (ONLINE STORE WAREHOUSE RECEIVING TERMINAL) -->
<!-- ========================================================================= -->
<div class="online-modal-backdrop" id="modalReceiveTransfer" style="display: none;">
    <div class="online-modal-box" style="max-width: 940px;">
        <div class="online-modal-header">
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #16a34a;"></span>
                    <h2 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Confirm Online Stock Receipt</h2>
                </div>
                <div id="receiveTransferSubtitle" style="font-size: 12px; color: #64748b;">
                    Receive dispatched lots into Online Store available inventory
                </div>
            </div>
            <button type="button" class="btn-icon-subtle" onclick="TransferUI.closeModal('modalReceiveTransfer')">✕</button>
        </div>

        <form id="receiveTransferForm" onsubmit="TransferUI.handleReceiveSubmit(event)">
            <input type="hidden" id="receiveTrfId" name="transfer_id" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="online-modal-body" style="max-height: 74vh; overflow-y: auto; padding: 20px 24px; display: flex; flex-direction: column; gap: 14px;">
                <p style="font-size: 12.5px; color: #334155; margin: 0; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px;">
                    Inspect incoming stock. If any quantities are short, damaged, or rejected, record the exact amounts and provide a mandatory discrepancy reason. Rejected quantities will be returned automatically to the physical branch lot.
                </p>

                <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <th style="padding: 10px 12px; font-weight: 800; color: #64748b;">Target Item &amp; Dispatched Qty</th>
                                <th style="padding: 10px 12px; font-weight: 800; color: #15803d; text-align: center; width: 110px;">Receive OK</th>
                                <th style="padding: 10px 12px; font-weight: 800; color: #ea580c; text-align: center; width: 90px;">Shortage</th>
                                <th style="padding: 10px 12px; font-weight: 800; color: #dc2626; text-align: center; width: 90px;">Damage</th>
                                <th style="padding: 10px 12px; font-weight: 800; color: #991b1b; text-align: center; width: 90px;">Reject</th>
                                <th style="padding: 10px 12px; font-weight: 800; color: #64748b;">Discrepancy Reason</th>
                            </tr>
                        </thead>
                        <tbody id="receiveItemsTbody">
                            <!-- Injected dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="online-modal-footer">
                <button type="button" class="online-action-btn btn-outline" onclick="TransferUI.closeModal('modalReceiveTransfer')">Cancel</button>
                <button type="submit" class="online-action-btn btn-dark" style="background: #15803d; border-color: #15803d;">
                    ✓ Confirm Receipt &amp; Credit Inventory
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: CANCEL / REJECT TRANSFER -->
<!-- ========================================================================= -->
<div class="online-modal-backdrop" id="modalCancelTransfer" style="display: none;">
    <div class="online-modal-box" style="max-width: 460px;">
        <div class="online-modal-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #dc2626;"></span>
                <h2 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Cancel / Reject Transfer</h2>
            </div>
            <button type="button" class="btn-icon-subtle" onclick="TransferUI.closeModal('modalCancelTransfer')">✕</button>
        </div>

        <form id="cancelTransferForm" onsubmit="TransferUI.handleCancelSubmit(event)">
            <input type="hidden" id="cancelTrfId" name="transfer_id" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="online-modal-body" style="padding: 20px 24px; display: flex; flex-direction: column; gap: 14px;">
                <p style="font-size: 12.5px; color: #64748b; margin: 0;">
                    If this transfer was already dispatched, cancelling will revert all stock deductions and re-credit the physical branch inventory automatically.
                </p>

                <div>
                    <label class="form-lbl">Reason for Cancellation / Rejection *</label>
                    <textarea name="reason" required rows="3" class="form-ctrl" placeholder="e.g. Dispatched by mistake or damaged in transport..."></textarea>
                </div>
            </div>

            <div class="online-modal-footer">
                <button type="button" class="online-action-btn btn-outline" onclick="TransferUI.closeModal('modalCancelTransfer')">Close</button>
                <button type="submit" class="online-action-btn btn-danger" style="background:#fee2e2; color:#dc2626; border-color:#fca5a5;">
                    Confirm Cancellation
                </button>
            </div>
        </form>
    </div>
</div>

<style>
/* Online Transfers & Inventory Styling */
.badge-approved { background: #e0f2fe; color: #0369a1; }
.badge-approved .dot { background: #0284c7; }
.badge-dispatched { background: #fef3c7; color: #b45309; }
.badge-dispatched .dot { background: #d97706; }
.badge-partial { background: #ffedd5; color: #c2410c; }
.badge-partial .dot { background: #ea580c; }
</style>

<script>
/**
 * Online Transfers & Inventory UI Controller
 */
const TransferUI = (function() {
    const csrfToken = '<?= htmlspecialchars($csrfToken) ?>';
    let availableSourceLots = [];
    let draftRows = [];
    let searchDebounceTimer = null;

    return {
        switchTab: function(tabKey) {
            document.querySelectorAll('.catalog-tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.catalog-tab-content').forEach(c => c.classList.remove('active'));

            if (tabKey === 'transfers') {
                document.getElementById('tabBtnTransfers').classList.add('active');
                document.getElementById('tabContentTransfers').classList.add('active');
            } else if (tabKey === 'inventory') {
                document.getElementById('tabBtnInventory').classList.add('active');
                document.getElementById('tabContentInventory').classList.add('active');
            } else if (tabKey === 'lots') {
                document.getElementById('tabBtnLots').classList.add('active');
                document.getElementById('tabContentLots').classList.add('active');
                TransferUI.loadLots();
            }
        },

        closeModal: function(modalId) {
            const m = document.getElementById(modalId);
            if (m) m.style.display = 'none';
        },

        // Creation Modal
        openCreateModal: function() {
            document.getElementById('createTransferForm').reset();
            draftRows = [];
            TransferUI.renderDraftRows();
            document.getElementById('itemPickerSourceLot').innerHTML = '<option value="">Select source branch first</option>';
            document.getElementById('modalCreateTransfer').style.display = 'flex';
        },

        handleSourceBranchChange: function() {
            const branchId = document.getElementById('createSrcBranch').value;
            const selectLot = document.getElementById('itemPickerSourceLot');
            selectLot.innerHTML = '<option value="">Loading lots...</option>';
            draftRows = [];
            TransferUI.renderDraftRows();

            if (!branchId) {
                selectLot.innerHTML = '<option value="">Select source branch first</option>';
                return;
            }

            fetch(`api/online_transfers_api.php?action=get_source_lots&branch_id=${branchId}`)
                .then(r => r.json())
                .then(res => {
                    if (!res.success || !res.lots) {
                        selectLot.innerHTML = '<option value="">No active lots found</option>';
                        return;
                    }
                    availableSourceLots = res.lots;
                    if (availableSourceLots.length === 0) {
                        selectLot.innerHTML = '<option value="">No lots with available stock at this branch</option>';
                        return;
                    }
                    selectLot.innerHTML = '<option value="">-- Choose Physical Lot --</option>' +
                        availableSourceLots.map(l => `
                            <option value="${l.lot_id}">
                                ${l.product_name} | Lot: ${l.lot_number} (Avail: ${parseFloat(l.remaining_quantity).toFixed(2)}, Cost: LKR ${parseFloat(l.cost).toFixed(2)})
                            </option>
                        `).join('');
                });
        },

        handleLotPickerChange: function() {
            const lotId = parseInt(document.getElementById('itemPickerSourceLot').value);
            const lot = availableSourceLots.find(l => l.lot_id === lotId);
            if (lot) {
                document.getElementById('itemPickerQty').value = lot.remaining_quantity;
            }
        },

        addItemToDraftTable: function() {
            const lotId = parseInt(document.getElementById('itemPickerSourceLot').value);
            const targetVal = document.getElementById('itemPickerTargetOnline').value;
            const qty = parseFloat(document.getElementById('itemPickerQty').value);

            if (!lotId) {
                alert('Please select a source physical lot.');
                return;
            }
            if (!targetVal) {
                alert('Please select a target online product / variant.');
                return;
            }
            if (isNaN(qty) || qty <= 0) {
                alert('Please enter a valid positive transfer quantity.');
                return;
            }

            const srcLot = availableSourceLots.find(l => l.lot_id === lotId);
            if (!srcLot) {
                alert('Selected lot not found.');
                return;
            }
            if (qty > parseFloat(srcLot.remaining_quantity)) {
                alert(`Requested quantity (${qty}) exceeds available stock in lot (${srcLot.remaining_quantity}).`);
                return;
            }

            let tgtProdId = 0;
            let tgtVarId = null;
            if (targetVal.startsWith('prod_')) {
                tgtProdId = parseInt(targetVal.replace('prod_', ''));
            } else if (targetVal.startsWith('var_')) {
                const parts = targetVal.split('_');
                tgtProdId = parseInt(parts[1]);
                tgtVarId = parseInt(parts[2]);
            }

            const targetSelect = document.getElementById('itemPickerTargetOnline');
            const targetText = targetSelect.options[targetSelect.selectedIndex].text;

            draftRows.push({
                source_product_id: srcLot.product_id,
                source_product_name: srcLot.product_name,
                source_lot_id: srcLot.lot_id,
                source_lot_number: srcLot.lot_number,
                target_online_product_id: tgtProdId,
                target_online_variant_id: tgtVarId,
                target_label: targetText,
                unit_cost: parseFloat(srcLot.cost),
                online_selling_price: parseFloat(srcLot.selling_price),
                requested_quantity: qty
            });

            TransferUI.renderDraftRows();
            document.getElementById('itemPickerQty').value = '';
        },

        removeDraftRow: function(index) {
            draftRows.splice(index, 1);
            TransferUI.renderDraftRows();
        },

        renderDraftRows: function() {
            document.getElementById('draftItemsCount').innerText = draftRows.length;
            const tbody = document.getElementById('draftItemsTbody');
            if (draftRows.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="padding: 24px; text-align: center; color: #94a3b8;">No items added yet. Pick a source lot above and click "+ Add Row".</td></tr>';
                return;
            }

            tbody.innerHTML = draftRows.map((r, idx) => `
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 8px 12px;">
                        <div style="font-weight: 700; color: #0f172a;">${r.source_product_name}</div>
                        <div style="font-size: 11px; color: #64748b; font-family: monospace;">Lot: ${r.source_lot_number}</div>
                    </td>
                    <td style="padding: 8px 12px; color: #334155;">${r.target_label}</td>
                    <td style="padding: 8px 12px; text-align: right; font-weight: 700;">LKR ${r.unit_cost.toFixed(2)}</td>
                    <td style="padding: 8px 12px; text-align: right;">LKR ${r.online_selling_price.toFixed(2)}</td>
                    <td style="padding: 8px 12px; text-align: right; font-weight: 800; color: #0f172a;">${r.requested_quantity.toFixed(2)}</td>
                    <td style="padding: 8px 12px; text-align: right;">
                        <button type="button" class="btn-icon-subtle btn-danger" onclick="TransferUI.removeDraftRow(${idx})" title="Remove">✕</button>
                    </td>
                </tr>
            `).join('');
        },

        handleCreateSubmit: function(e) {
            e.preventDefault();
            if (draftRows.length === 0) {
                alert('Please add at least one item row to the transfer.');
                return;
            }

            const branchId = document.getElementById('createSrcBranch').value;
            const form = document.getElementById('createTransferForm');
            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());

            payload.items = draftRows.map(r => ({
                source_product_id: r.source_product_id,
                source_lot_id: r.source_lot_id,
                target_online_product_id: r.target_online_product_id,
                target_online_variant_id: r.target_online_variant_id,
                requested_quantity: r.requested_quantity,
            }));

            fetch('api/online_transfers_api.php?action=create_transfer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    TransferUI.closeModal('modalCreateTransfer');
                    window.location.reload();
                } else {
                    alert(res.error || 'Failed creating transfer.');
                }
            })
            .catch(err => alert('Network error: ' + err.message));
        },

        // Actions: Approve, Dispatch, Receive, Cancel
        approveTransfer: function(transferId) {
            if (!confirm('Approve this stock transfer?')) return;
            fetch('api/online_transfers_api.php?action=approve_transfer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ transfer_id: transferId, csrf_token: csrfToken })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    window.location.reload();
                } else {
                    alert(res.error || 'Failed approving transfer.');
                }
            });
        },

        dispatchTransfer: function(transferId) {
            if (!confirm('Dispatch this stock transfer? This will deduct the physical branch inventory and mark the lots in-transit to Online Store.')) return;
            fetch('api/online_transfers_api.php?action=dispatch_transfer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ transfer_id: transferId, csrf_token: csrfToken })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    window.location.reload();
                } else {
                    alert(res.error || 'Failed dispatching transfer.');
                }
            });
        },

        openReceiveModal: function(transferId) {
            fetch(`api/online_transfers_api.php?action=get_transfer&id=${transferId}`)
                .then(r => r.json())
                .then(res => {
                    if (!res.success || !res.transfer) {
                        alert(res.error || 'Failed loading transfer details.');
                        return;
                    }
                    const trf = res.transfer;
                    document.getElementById('receiveTrfId').value = trf.id;
                    document.getElementById('receiveTransferSubtitle').innerText = `Transfer #${trf.transfer_number} from ${trf.source_branch_name}`;

                    const tbody = document.getElementById('receiveItemsTbody');
                    tbody.innerHTML = (trf.items || []).map((it, idx) => `
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 8px 12px;">
                                <div style="font-weight: 700; color: #0f172a;">${it.target_online_product_name}</div>
                                <div style="font-size: 11px; color: #64748b;">
                                    ${it.target_online_variant_summary ? it.target_online_variant_summary + ' • ' : ''}
                                    Dispatched: <strong>${parseFloat(it.dispatched_quantity).toFixed(2)}</strong> units
                                </div>
                                <input type="hidden" name="items[${idx}][item_id]" value="${it.id}">
                                <input type="hidden" id="dispQty_${it.id}" value="${it.dispatched_quantity}">
                            </td>
                            <td style="padding: 8px 6px; text-align: center;">
                                <input type="number" step="0.01" min="0" max="${it.dispatched_quantity}" class="form-ctrl rec-calc" id="recQty_${it.id}" name="items[${idx}][received_quantity]" value="${it.dispatched_quantity}" style="height: 30px; padding: 2px 6px; font-size: 12px; text-align: center;">
                            </td>
                            <td style="padding: 8px 6px; text-align: center;">
                                <input type="number" step="0.01" min="0" class="form-ctrl rec-calc" id="shortQty_${it.id}" name="items[${idx}][shortage_quantity]" value="0.00" style="height: 30px; padding: 2px 6px; font-size: 12px; text-align: center;">
                            </td>
                            <td style="padding: 8px 6px; text-align: center;">
                                <input type="number" step="0.01" min="0" class="form-ctrl rec-calc" id="dmgQty_${it.id}" name="items[${idx}][damage_quantity]" value="0.00" style="height: 30px; padding: 2px 6px; font-size: 12px; text-align: center;">
                            </td>
                            <td style="padding: 8px 6px; text-align: center;">
                                <input type="number" step="0.01" min="0" class="form-ctrl rec-calc" id="rejQty_${it.id}" name="items[${idx}][rejected_quantity]" value="0.00" style="height: 30px; padding: 2px 6px; font-size: 12px; text-align: center;">
                            </td>
                            <td style="padding: 8px 6px;">
                                <input type="text" class="form-ctrl" id="reas_${it.id}" name="items[${idx}][discrepancy_reason]" placeholder="Reason if shortage/damage/reject..." style="height: 30px; padding: 2px 8px; font-size: 11.5px;">
                            </td>
                        </tr>
                    `).join('');

                    document.getElementById('modalReceiveTransfer').style.display = 'flex';
                });
        },

        handleReceiveSubmit: function(e) {
            e.preventDefault();
            const form = document.getElementById('receiveTransferForm');
            const formData = new FormData(form);
            const trfId = document.getElementById('receiveTrfId').value;

            // Form payload
            const raw = {};
            for (let [k, v] of formData.entries()) {
                raw[k] = v;
            }

            // Extract items array
            const items = [];
            const itemInputs = document.querySelectorAll('#receiveItemsTbody tr');
            for (let row of itemInputs) {
                const itemIdInput = row.querySelector('input[name*="[item_id]"]');
                if (!itemIdInput) continue;
                const id = itemIdInput.value;
                const rec = parseFloat(document.getElementById(`recQty_${id}`).value) || 0;
                const short = parseFloat(document.getElementById(`shortQty_${id}`).value) || 0;
                const dmg = parseFloat(document.getElementById(`dmgQty_${id}`).value) || 0;
                const rej = parseFloat(document.getElementById(`rejQty_${id}`).value) || 0;
                const reas = document.getElementById(`reas_${id}`).value.trim();
                const disp = parseFloat(document.getElementById(`dispQty_${id}`).value) || 0;

                const sum = Math.round((rec + short + dmg + rej) * 100) / 100;
                if (Math.abs(sum - disp) > 0.001) {
                    alert(`Sum of received, shortage, damage, and reject (${sum}) must equal dispatched quantity (${disp}) for item #${id}.`);
                    return;
                }
                if ((short + dmg + rej) > 0 && !reas) {
                    alert(`Discrepancy reason is required for item #${id} when shortage, damage, or reject is recorded.`);
                    return;
                }

                items.push({
                    item_id: parseInt(id),
                    received_quantity: rec,
                    shortage_quantity: short,
                    damage_quantity: dmg,
                    rejected_quantity: rej,
                    discrepancy_reason: reas
                });
            }

            fetch('api/online_transfers_api.php?action=receive_transfer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    transfer_id: parseInt(trfId),
                    csrf_token: csrfToken,
                    items: items
                })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    TransferUI.closeModal('modalReceiveTransfer');
                    window.location.reload();
                } else {
                    alert(res.error || 'Failed confirming receipt.');
                }
            })
            .catch(err => alert('Network error: ' + err.message));
        },

        openCancelModal: function(transferId) {
            document.getElementById('cancelTrfId').value = transferId;
            document.getElementById('cancelTransferForm').reset();
            document.getElementById('modalCancelTransfer').style.display = 'flex';
        },

        handleCancelSubmit: function(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const payload = Object.fromEntries(formData.entries());

            fetch('api/online_transfers_api.php?action=cancel_transfer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    TransferUI.closeModal('modalCancelTransfer');
                    window.location.reload();
                } else {
                    alert(res.error || 'Failed cancelling transfer.');
                }
            });
        },

        viewDetails: function(transferId) {
            fetch(`api/online_transfers_api.php?action=get_transfer&id=${transferId}`)
                .then(r => r.json())
                .then(res => {
                    if (!res.success || !res.transfer) {
                        alert(res.error || 'Transfer not found.');
                        return;
                    }
                    const trf = res.transfer;
                    document.getElementById('detailsTransferNumber').innerText = trf.transfer_number;
                    document.getElementById('detailsStatusBadge').innerHTML = `
                        <span class="badge-status badge-${trf.status}"><span class="dot"></span>${trf.status.toUpperCase()}</span>
                    `;
                    document.getElementById('detailsSubheader').innerText = `Source Branch: ${trf.source_branch_name} (${trf.source_branch_code}) • Date: ${trf.transfer_date} • Created by: ${trf.creator_username}`;

                    const container = document.getElementById('detailsItemsContainer');
                    container.innerHTML = `
                        <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                            <thead>
                                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                    <th style="padding: 8px 10px; font-weight: 800; color: #64748b;">Source Product & Lot</th>
                                    <th style="padding: 8px 10px; font-weight: 800; color: #64748b;">Target Online Product</th>
                                    <th style="padding: 8px 10px; font-weight: 800; color: #64748b; text-align: right;">Unit Cost</th>
                                    <th style="padding: 8px 10px; font-weight: 800; color: #64748b; text-align: right;">Req</th>
                                    <th style="padding: 8px 10px; font-weight: 800; color: #0284c7; text-align: right;">Disp</th>
                                    <th style="padding: 8px 10px; font-weight: 800; color: #15803d; text-align: right;">Recv</th>
                                    <th style="padding: 8px 10px; font-weight: 800; color: #64748b;">Discrepancy</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${(trf.items || []).map(it => `
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td style="padding: 8px 10px;">
                                            <div style="font-weight: 700; color: #0f172a;">${it.source_product_name}</div>
                                            <div style="font-size: 10.5px; color: #64748b; font-family: monospace;">Lot: ${it.source_lot_number}</div>
                                        </td>
                                        <td style="padding: 8px 10px;">
                                            <div style="font-weight: 700; color: #0f172a;">${it.target_online_product_name}</div>
                                            ${it.target_online_variant_summary ? `<div style="font-size: 10.5px; color: #64748b;">${it.target_online_variant_summary}</div>` : ''}
                                        </td>
                                        <td style="padding: 8px 10px; text-align: right; font-weight: 700;">LKR ${parseFloat(it.unit_cost).toFixed(2)}</td>
                                        <td style="padding: 8px 10px; text-align: right;">${parseFloat(it.requested_quantity).toFixed(2)}</td>
                                        <td style="padding: 8px 10px; text-align: right; color: #0284c7; font-weight: 700;">${parseFloat(it.dispatched_quantity).toFixed(2)}</td>
                                        <td style="padding: 8px 10px; text-align: right; color: #15803d; font-weight: 800;">${parseFloat(it.received_quantity).toFixed(2)}</td>
                                        <td style="padding: 8px 10px; font-size: 11px; color: #b91c1c;">
                                            ${(parseFloat(it.shortage_quantity) > 0 ? `Short: ${it.shortage_quantity} ` : '')}
                                            ${(parseFloat(it.damage_quantity) > 0 ? `Dmg: ${it.damage_quantity} ` : '')}
                                            ${(parseFloat(it.rejected_quantity) > 0 ? `Rej: ${it.rejected_quantity} ` : '')}
                                            ${it.discrepancy_reason ? `(${it.discrepancy_reason})` : ''}
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    `;

                    document.getElementById('modalTransferDetails').style.display = 'flex';
                });
        },

        // Real-time Debounced Search
        debounceSearch: function() {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                TransferUI.loadTransfers();
            }, 300);
        },

        loadTransfers: function() {
            const search = document.getElementById('trfSearchInput').value;
            const status = document.getElementById('trfFilterStatus').value;
            const branchId = document.getElementById('trfFilterBranch').value;

            const url = `api/online_transfers_api.php?action=get_transfers&search=${encodeURIComponent(search)}&status=${status}&source_branch_id=${branchId}`;

            fetch(url)
                .then(r => r.json())
                .then(res => {
                    if (!res.success) return;
                    document.getElementById('trfCounterText').innerText = `Showing ${res.transfers.length} of ${res.total_records} transfers`;
                    const tbody = document.getElementById('transfersTableBody');
                    if (res.transfers.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="9" style="padding: 36px; text-align: center; color: #94a3b8;">No matching stock transfers found.</td></tr>';
                        return;
                    }

                    tbody.innerHTML = res.transfers.map(trf => `
                        <tr class="catalog-row" id="trfRow-${trf.id}" onclick="TransferUI.viewDetails(${trf.id})" style="cursor: pointer;">
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 800; font-family: monospace; color: #0f172a;">
                                ${trf.transfer_number}
                            </td>
                            <td style="padding: 12px 16px;">
                                <div style="font-size: 13px; font-weight: 700; color: #1e293b;">${trf.source_branch_name || 'Branch'}</div>
                                <div style="font-size: 11px; color: #64748b;">${trf.source_branch_code || ''}</div>
                            </td>
                            <td style="padding: 12px 16px; font-size: 12px; color: #334155;">
                                ${trf.transfer_date}
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 700; text-align: center; color: #0f172a;">
                                ${trf.total_items}
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 700; text-align: right; color: #334155;">
                                ${parseFloat(trf.total_requested_quantity).toFixed(2)}
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 700; text-align: right; color: #0284c7;">
                                ${parseFloat(trf.total_dispatched_quantity).toFixed(2)}
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 800; text-align: right; color: #15803d;">
                                ${parseFloat(trf.total_received_quantity).toFixed(2)}
                            </td>
                            <td style="padding: 12px 16px; text-align: center;">
                                <span class="badge-status badge-${trf.status}"><span class="dot"></span>${trf.status.replace('_', ' ').toUpperCase()}</span>
                            </td>
                            <td style="padding: 12px 16px; text-align: right;" onclick="event.stopPropagation();">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    ${trf.status === 'draft' ? `
                                        <button type="button" class="btn-chip" onclick="TransferUI.approveTransfer(${trf.id})">Approve</button>
                                        <button type="button" class="btn-chip" style="background:#0f172a; color:#fff;" onclick="TransferUI.dispatchTransfer(${trf.id})">Dispatch</button>
                                        <button type="button" class="btn-icon-subtle btn-danger" onclick="TransferUI.openCancelModal(${trf.id})">✕</button>
                                    ` : trf.status === 'approved' ? `
                                        <button type="button" class="btn-chip" style="background:#0f172a; color:#fff;" onclick="TransferUI.dispatchTransfer(${trf.id})">Dispatch</button>
                                        <button type="button" class="btn-icon-subtle btn-danger" onclick="TransferUI.openCancelModal(${trf.id})">✕</button>
                                    ` : trf.status === 'dispatched' ? `
                                        <button type="button" class="btn-chip" style="background:#15803d; color:#fff;" onclick="TransferUI.openReceiveModal(${trf.id})">Confirm Receipt</button>
                                        <button type="button" class="btn-chip" style="background:#fee2e2; color:#b91c1c;" onclick="TransferUI.openCancelModal(${trf.id})">Reject</button>
                                    ` : `
                                        <button type="button" class="btn-chip" onclick="TransferUI.viewDetails(${trf.id})">View Details</button>
                                    `}
                                </div>
                            </td>
                        </tr>
                    `).join('');
                });
        },

        loadLots: function() {
            const tbody = document.getElementById('onlineLotsTbody');
            tbody.innerHTML = '<tr><td colspan="8" style="padding: 24px; text-align: center; color: #94a3b8;">Loading online lots...</td></tr>';

            fetch('api/online_transfers_api.php?action=get_online_lots')
                .then(r => r.json())
                .then(res => {
                    if (!res.success || !res.lots) {
                        tbody.innerHTML = '<tr><td colspan="8" style="padding: 24px; text-align: center; color: #dc2626;">Error loading lots.</td></tr>';
                        return;
                    }
                    if (res.lots.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="8" style="padding: 24px; text-align: center; color: #94a3b8;">No active lots in Online warehouse yet.</td></tr>';
                        return;
                    }

                    tbody.innerHTML = res.lots.map(l => `
                        <tr class="catalog-row">
                            <td style="padding: 12px 16px; font-size: 12px; font-weight: 800; font-family: monospace; color: #0f172a;">
                                ${l.lot_number}
                            </td>
                            <td style="padding: 12px 16px;">
                                <div style="font-weight: 700; color: #0f172a;">${l.product_name}</div>
                                ${l.attribute_summary ? `<div style="font-size: 11px; color: #64748b;">${l.attribute_summary}</div>` : ''}
                            </td>
                            <td style="padding: 12px 16px; font-size: 12px; color: #334155;">
                                ${l.source_branch_name || 'Physical Branch'}
                            </td>
                            <td style="padding: 12px 16px; font-size: 12.5px; font-weight: 800; text-align: right; color: #0f172a;">
                                LKR ${parseFloat(l.unit_cost).toFixed(2)}
                            </td>
                            <td style="padding: 12px 16px; font-size: 12px; text-align: right;">
                                LKR ${parseFloat(l.selling_price).toFixed(2)}
                            </td>
                            <td style="padding: 12px 16px; font-size: 12px; text-align: right;">
                                ${parseFloat(l.initial_quantity).toFixed(2)}
                            </td>
                            <td style="padding: 12px 16px; font-size: 13px; font-weight: 800; text-align: right; color: #15803d;">
                                ${parseFloat(l.remaining_quantity).toFixed(2)}
                            </td>
                            <td style="padding: 12px 16px; text-align: center;">
                                <span class="badge-status badge-active"><span class="dot"></span>${l.status.toUpperCase()}</span>
                            </td>
                        </tr>
                    `).join('');
                });
        }
    };
})();
</script>
