<?php
/**
 * Curtiss POS - Online Delivery & Logistics Management View
 * Stage 08: Order Fulfillment, Dispatching, Courier Tracking & Returns/Cancellations
 */

$shipments = $shipmentsData['shipments'] ?? [];
$totalItems = $shipmentsData['total_items'] ?? 0;
$page = $shipmentsData['page'] ?? 1;
$limit = $shipmentsData['limit'] ?? 25;
$totalPages = $shipmentsData['total_pages'] ?? 1;
?>

<div style="max-width: 1400px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px;">

    <!-- Header & Action Controls -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">
                    Delivery & Logistics Management
                </h1>
                <span class="online-tag" style="background: #0f172a; color: #ffffff;">Stage 08 Active</span>
            </div>
            <p style="font-size: 13px; color: #64748b; margin: 4px 0 0 0;">
                Courier dispatches, real-time waybill tracking, customer delivery confirmations, COD collections, and returns inspection.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <a href="online_orders" class="online-action-btn btn-outline" style="text-decoration:none; height: 36px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line></svg>
                <span>Orders Pipeline</span>
            </a>
            <a href="online_dashboard" class="online-action-btn btn-outline" style="text-decoration:none; height: 36px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                <span>Dashboard</span>
            </a>
        </div>
    </div>

    <!-- Live Metrics Cards Row -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Active Dispatches</div>
            <div style="font-size: 26px; font-weight: 800; color: #0284c7; margin-top: 4px;"><?= number_format($metrics['active_dispatches'] ?? 0) ?></div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Parcels currently with courier partners</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Pending COD to Collect</div>
            <div style="font-size: 26px; font-weight: 800; color: #d97706; margin-top: 4px;">LKR <?= number_format((float)($metrics['pending_cod'] ?? 0.00), 2) ?></div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Cash to be collected upon doorstep delivery</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Delivered Shipments</div>
            <div style="font-size: 26px; font-weight: 800; color: #16a34a; margin-top: 4px;"><?= number_format($metrics['delivered_count'] ?? 0) ?></div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Successfully delivered to recipients</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Returned Parcels</div>
            <div style="font-size: 26px; font-weight: 800; color: #dc2626; margin-top: 4px;"><?= number_format($metrics['returned_count'] ?? 0) ?></div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Delivery failures & inspected returns</div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
            <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-right: 4px;">Status:</span>
            <?php
            $statuses = [
                ''           => 'All Shipments',
                'in_transit' => 'In Transit',
                'delivered'  => 'Delivered',
                'returned'   => 'Returned'
            ];
            foreach ($statuses as $k => $label):
                $isActive = ($filters['status'] === $k);
            ?>
                <a href="?status=<?= urlencode($k) ?>&cod_status=<?= urlencode($filters['cod_status']) ?>&search=<?= urlencode($filters['search']) ?>"
                   style="padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; text-decoration: none; transition: all 0.15s ease;
                          <?= $isActive ? 'background: #0f172a; color: #ffffff;' : 'background: #f1f5f9; color: #475569;' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" style="display: flex; gap: 8px;">
            <?php if (!empty($filters['status'])): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($filters['status']) ?>">
            <?php endif; ?>
            <input type="text" name="search" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="Search Tracking #, Courier, Order #, City..."
                   style="padding: 7px 14px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12.5px; font-family: inherit; font-weight: 600; outline: none; width: 280px;">
            <button type="submit" class="online-action-btn btn-primary" style="height: 34px; padding: 0 14px; border-radius: 999px;">
                <span>Search</span>
            </button>
        </form>
    </div>

    <!-- Shipments Data Table -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
        <div style="overflow-x: auto;">
            <table class="prod-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em;">
                        <th style="padding: 12px 16px;">Waybill / Tracking No</th>
                        <th style="padding: 12px 16px;">Dispatched Date</th>
                        <th style="padding: 12px 16px;">Order No</th>
                        <th style="padding: 12px 16px;">Courier Partner</th>
                        <th style="padding: 12px 16px;">Recipient & Destination</th>
                        <th style="padding: 12px 16px; text-align: right;">COD Amount (LKR)</th>
                        <th style="padding: 12px 16px; text-align: center;">COD Status</th>
                        <th style="padding: 12px 16px; text-align: center;">Status</th>
                        <th style="padding: 12px 16px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($shipments)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: #64748b; padding: 48px 16px;">
                                No shipments found matching the selected criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($shipments as $sh): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 12px 16px; font-weight: 800; color: #0f172a; font-family: monospace;">
                                    <?php if (!empty($sh['tracking_url'])): ?>
                                        <a href="<?= htmlspecialchars($sh['tracking_url']) ?>" target="_blank" rel="noopener noreferrer" style="color: #0284c7; text-decoration: none;" title="Open Tracking Portal">
                                            <?= htmlspecialchars($sh['tracking_number']) ?> ↗
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($sh['tracking_number']) ?>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 16px; color: #64748b;">
                                    <?= date('d M Y, H:i', strtotime($sh['dispatched_at'] ?? $sh['created_at'])) ?>
                                </td>
                                <td style="padding: 12px 16px; font-weight: 700; color: #0f172a; font-family: monospace;">
                                    <?= htmlspecialchars($sh['order_number']) ?>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <span class="online-tag" style="background: #f1f5f9; color: #0f172a; font-weight: 700;">
                                        <?= htmlspecialchars($sh['courier_name']) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($sh['recipient_name'] ?: $sh['customer_name']) ?></div>
                                    <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($sh['city']) ?>, <?= htmlspecialchars($sh['district']) ?></div>
                                </td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 800; color: #0f172a;">
                                    <?php if ($sh['cod_collected_status'] !== 'not_applicable'): ?>
                                        <?= number_format((float)$sh['cod_amount'], 2) ?>
                                    <?php else: ?>
                                        <span style="color: #94a3b8; font-weight: 500;">Prepaid</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 16px; text-align: center;">
                                    <?php
                                    $codCls = 'background: #f1f5f9; color: #64748b;';
                                    if ($sh['cod_collected_status'] === 'pending') $codCls = 'background: #fef3c7; color: #b45309;';
                                    elseif ($sh['cod_collected_status'] === 'collected') $codCls = 'background: #e0f2fe; color: #0369a1;';
                                    elseif ($sh['cod_collected_status'] === 'remitted') $codCls = 'background: #dcfce7; color: #15803d;';
                                    ?>
                                    <span class="online-tag" style="<?= $codCls ?> text-transform: capitalize;">
                                        <?= htmlspecialchars(str_replace('_', ' ', $sh['cod_collected_status'])) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 16px; text-align: center;">
                                    <?php
                                    $stCls = 'background: #f1f5f9; color: #475569;';
                                    if ($sh['shipment_status'] === 'delivered') $stCls = 'background: #dcfce7; color: #15803d;';
                                    elseif ($sh['shipment_status'] === 'in_transit' || $sh['shipment_status'] === 'out_for_delivery') $stCls = 'background: #e0f2fe; color: #0369a1;';
                                    elseif ($sh['shipment_status'] === 'returned') $stCls = 'background: #fee2e2; color: #b91c1c;';
                                    ?>
                                    <span class="online-tag" style="<?= $stCls ?> text-transform: capitalize;">
                                        <?= htmlspecialchars(str_replace('_', ' ', $sh['shipment_status'])) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 16px; text-align: right;">
                                    <div style="display: inline-flex; gap: 6px;">
                                        <?php if ($sh['shipment_status'] === 'in_transit' || $sh['shipment_status'] === 'manifested'): ?>
                                            <button type="button" onclick="openDeliverModal(<?= (int)$sh['order_id'] ?>, '<?= htmlspecialchars($sh['order_number']) ?>', '<?= htmlspecialchars(addslashes($sh['customer_name'])) ?>')" class="online-action-btn" style="padding: 4px 10px; font-size: 11px; background: #dcfce7; color: #15803d; border-color: #86efac;">
                                                Delivered
                                            </button>
                                            <button type="button" onclick="openReturnModal(<?= (int)$sh['order_id'] ?>, '<?= htmlspecialchars($sh['order_number']) ?>')" class="online-action-btn" style="padding: 4px 10px; font-size: 11px; background: #fee2e2; color: #dc2626; border-color: #fca5a5;">
                                                Return
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($sh['shipment_status'] === 'delivered' && $sh['cod_collected_status'] === 'collected'): ?>
                                            <button type="button" onclick="handleConfirmRemittance(<?= (int)$sh['id'] ?>)" class="online-action-btn" style="padding: 4px 10px; font-size: 11px; background: #dcfce7; color: #15803d; border-color: #86efac;">
                                                Remit COD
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

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div style="padding: 14px 20px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: #64748b;">
                <div>Showing <?= count($shipments) ?> of <?= $totalItems ?> shipments</div>
                <div style="display: flex; gap: 6px;">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="?page=<?= $p ?>&status=<?= urlencode($filters['status']) ?>&search=<?= urlencode($filters['search']) ?>"
                           style="padding: 5px 10px; border-radius: 6px; border: 1px solid #cbd5e1; text-decoration: none; font-weight: 700;
                                  <?= $p === $page ? 'background: #0f172a; color: #ffffff;' : 'background: #ffffff; color: #0f172a;' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal: Confirm Delivery -->
<div id="deliverModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 480px; width: 100%; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 17px; font-weight: 800; color: #15803d;" id="deliverModalTitle">Confirm Package Delivery</h3>
            <button type="button" onclick="closeDeliverModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <form id="deliverOrderForm" onsubmit="handleConfirmDeliver(event)" style="display: flex; flex-direction: column; gap: 14px;">
            <input type="hidden" id="deliverOrderId" value="">

            <div style="display: flex; flex-direction: column; gap: 4px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Recipient Full Name *</label>
                <input type="text" id="recipientNameInput" required placeholder="e.g. Kamal Perera (Receiver)"
                       style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 4px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Delivery Notes / Courier Remarks</label>
                <textarea id="deliveryNotesInput" rows="2" placeholder="e.g. Handed to customer at gate, COD cash collected in full"
                          style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 13px; font-family: inherit; font-weight: 600; resize: vertical;"></textarea>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 8px;">
                <button type="submit" id="btnConfirmDeliver" class="online-action-btn" style="flex: 1; height: 42px; background: #16a34a; color: #ffffff; border-color: #16a34a;">
                    Confirm Delivery & Complete
                </button>
                <button type="button" onclick="closeDeliverModal()" class="online-action-btn btn-outline" style="height: 42px;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Post-Dispatch Return & Stock Classification -->
<div id="returnModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1070; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 520px; width: 100%; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 17px; font-weight: 800; color: #dc2626;" id="returnModalTitle">Process Order Return</h3>
            <button type="button" onclick="closeReturnModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <form id="returnOrderForm" onsubmit="handleConfirmReturn(event)" style="display: flex; flex-direction: column; gap: 14px;">
            <input type="hidden" id="returnOrderId" value="">

            <div style="display: flex; flex-direction: column; gap: 4px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Return Type *</label>
                <select id="returnTypeSelect" style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 13px; font-family: inherit; font-weight: 600;">
                    <option value="customer_return">Customer Requested Return</option>
                    <option value="delivery_failure">Delivery Failure / Customer Unreachable</option>
                    <option value="cancellation_post_dispatch">Post-Dispatch Cancellation</option>
                    <option value="exchange">Product Exchange</option>
                </select>
            </div>

            <div style="display: flex; flex-direction: column; gap: 4px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Physical Stock Condition Classification *</label>
                <select id="returnConditionSelect" style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 13px; font-family: inherit; font-weight: 600;">
                    <option value="reusable">Reusable (Intact & Undamaged — Restock into Online Inventory)</option>
                    <option value="damaged">Damaged / Broken (Scrap/Loss — DO NOT Restock into Sellable Inventory)</option>
                    <option value="rejected">Rejected / Disputed (Quarantined Without Restock)</option>
                </select>
            </div>

            <div style="display: flex; flex-direction: column; gap: 4px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Mandatory Return Reason *</label>
                <textarea id="returnReasonInput" required rows="2" placeholder="e.g. Courier unable to contact recipient after 3 attempts; parcel intact"
                          style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 13px; font-family: inherit; font-weight: 600; resize: vertical;"></textarea>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 8px;">
                <button type="submit" id="btnConfirmReturn" class="online-action-btn" style="flex: 1; height: 42px; background: #dc2626; color: #ffffff; border-color: #dc2626;">
                    Confirm Return & Settle Stock
                </button>
                <button type="button" onclick="closeReturnModal()" class="online-action-btn btn-outline" style="height: 42px;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;

function openDeliverModal(orderId, orderNum, customerName) {
    document.getElementById('deliverOrderId').value = orderId;
    document.getElementById('deliverModalTitle').textContent = 'Confirm Delivery for #' + orderNum;
    document.getElementById('recipientNameInput').value = customerName;
    document.getElementById('deliveryNotesInput').value = '';
    document.getElementById('deliverModal').style.display = 'flex';
}

function closeDeliverModal() {
    document.getElementById('deliverModal').style.display = 'none';
}

async function handleConfirmDeliver(e) {
    e.preventDefault();
    const orderId = document.getElementById('deliverOrderId').value;
    const recipientName = document.getElementById('recipientNameInput').value.trim();
    const notes = document.getElementById('deliveryNotesInput').value.trim();

    if (!recipientName) {
        alert('Please enter recipient name.');
        return;
    }

    const btn = document.getElementById('btnConfirmDeliver');
    btn.disabled = true;
    btn.textContent = 'Recording Delivery...';

    try {
        const resp = await fetch('api/online_orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'deliver_order',
                order_id: orderId,
                recipient_name: recipientName,
                delivery_notes: notes,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Delivery recorded.');
            location.reload();
        } else {
            alert(res.message || 'Failed to record delivery.');
            btn.disabled = false;
            btn.textContent = 'Confirm Delivery & Complete';
        }
    } catch (e) {
        alert('Network error.');
        btn.disabled = false;
        btn.textContent = 'Confirm Delivery & Complete';
    }
}

function openReturnModal(orderId, orderNum) {
    document.getElementById('returnOrderId').value = orderId;
    document.getElementById('returnModalTitle').textContent = 'Process Return for #' + orderNum;
    document.getElementById('returnReasonInput').value = '';
    document.getElementById('returnModal').style.display = 'flex';
}

function closeReturnModal() {
    document.getElementById('returnModal').style.display = 'none';
}

async function handleConfirmReturn(e) {
    e.preventDefault();
    const orderId = document.getElementById('returnOrderId').value;
    const rType = document.getElementById('returnTypeSelect').value;
    const cond = document.getElementById('returnConditionSelect').value;
    const reason = document.getElementById('returnReasonInput').value.trim();

    if (!reason) {
        alert('A mandatory return reason is required.');
        return;
    }

    const btn = document.getElementById('btnConfirmReturn');
    btn.disabled = true;
    btn.textContent = 'Processing Return...';

    try {
        const resp = await fetch('api/online_orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'create_return',
                order_id: orderId,
                return_type: rType,
                condition_status: cond,
                reason: reason,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Return processed.');
            location.reload();
        } else {
            alert(res.message || 'Failed to process return.');
            btn.disabled = false;
            btn.textContent = 'Confirm Return & Settle Stock';
        }
    } catch (e) {
        alert('Network error.');
        btn.disabled = false;
        btn.textContent = 'Confirm Return & Settle Stock';
    }
}

async function handleConfirmRemittance(shipmentId) {
    if (!confirm('Confirm that courier has remitted the collected COD cash to the store account?')) return;

    try {
        const resp = await fetch('api/online_orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'remit_cod',
                shipment_id: shipmentId,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'COD Remittance confirmed.');
            location.reload();
        } else {
            alert(res.message || 'Failed to confirm remittance.');
        }
    } catch (e) {
        alert('Network error.');
    }
}
</script>
