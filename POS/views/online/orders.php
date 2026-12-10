<?php
/**
 * Curtiss POS - Online Orders & Payments Management View
 * Stage 07: Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 */

$orders = $ordersData['orders'] ?? [];
$totalItems = $ordersData['total_items'] ?? 0;
$page = $ordersData['page'] ?? 1;
$limit = $ordersData['limit'] ?? 25;
$totalPages = $ordersData['total_pages'] ?? 1;
$activeTab = $activeTab ?? 'orders';
$pendingBankSlips = $pendingBankSlips ?? [];
$pendingSlipsCount = $pendingSlipsCount ?? 0;
?>

<div style="max-width: 1400px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px;">

    <!-- Header & Live Metrics -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></span>
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">
                    Online Orders & Payments
                </h1>
                <span class="online-tag" style="background: #0f172a; color: #ffffff;">Stage 07 Active</span>
            </div>
            <p style="font-size: 13px; color: #64748b; margin: 4px 0 0 0;">
                Customer order pipeline with 3-day stock reservations, COD fulfillment, bank deposit proof review & payment gateways.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <button type="button" onclick="handleRunExpiryCheck()" class="online-action-btn btn-outline" style="height: 36px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                <span>Check & Release Expired (3-Day)</span>
            </button>
            <a href="online_dashboard" class="online-action-btn btn-outline" style="text-decoration:none; height: 36px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                <span>Dashboard</span>
            </a>
        </div>
    </div>

    <!-- Metrics Cards Row -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Total Orders</div>
            <div style="font-size: 26px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= number_format($metrics['total_orders'] ?? 0) ?></div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Lifetime online customer orders</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Pending Bank Slips</div>
            <div style="font-size: 26px; font-weight: 800; color: <?= $pendingSlipsCount > 0 ? '#d97706' : '#0f172a' ?>; margin-top: 4px;"><?= number_format($pendingSlipsCount) ?></div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Deposit receipts requiring verification</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Active 3-Day Reservations</div>
            <div style="font-size: 26px; font-weight: 800; color: #2563eb; margin-top: 4px;"><?= number_format($metrics['active_reservations'] ?? 0) ?></div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Items locked during checkout window</div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px;">
            <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Total Online Revenue (LKR)</div>
            <div style="font-size: 26px; font-weight: 800; color: #16a34a; margin-top: 4px;"><?= number_format((float)($metrics['total_revenue'] ?? 0.00), 2) ?></div>
            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 4px;">Strictly isolated from POS store sales</div>
        </div>
    </div>

    <!-- Main Navigation Tabs: Orders vs Bank Slips -->
    <div style="display: flex; gap: 8px; border-bottom: 2px solid #e2e8f0; padding-bottom: 2px;">
        <a href="?tab=orders"
           style="padding: 10px 20px; font-size: 13.5px; font-weight: 800; text-decoration: none; border-bottom: 3px solid <?= $activeTab === 'orders' ? '#0f172a' : 'transparent' ?>; color: <?= $activeTab === 'orders' ? '#0f172a' : '#64748b' ?>; display: flex; align-items: center; gap: 8px;">
            <span>All Orders Pipeline</span>
            <span class="online-tag" style="background: #f1f5f9; color: #0f172a;"><?= number_format($metrics['total_orders'] ?? 0) ?></span>
        </a>
        <a href="?tab=bank_slips"
           style="padding: 10px 20px; font-size: 13.5px; font-weight: 800; text-decoration: none; border-bottom: 3px solid <?= $activeTab === 'bank_slips' ? '#0f172a' : 'transparent' ?>; color: <?= $activeTab === 'bank_slips' ? '#0f172a' : '#64748b' ?>; display: flex; align-items: center; gap: 8px;">
            <span>Bank Slips Review</span>
            <?php if ($pendingSlipsCount > 0): ?>
                <span class="online-tag" style="background: #fef3c7; color: #b45309; font-weight: 800;"><?= $pendingSlipsCount ?> pending</span>
            <?php else: ?>
                <span class="online-tag" style="background: #f1f5f9; color: #64748b;">0</span>
            <?php endif; ?>
        </a>
    </div>

    <?php if ($activeTab === 'bank_slips'): ?>
        <!-- BANK SLIPS REVIEW PANEL -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
            <div style="padding: 18px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Pending Bank Deposit Receipts</h3>
                    <p style="font-size: 12px; color: #64748b; margin: 2px 0 0 0;">Customer payment proofs awaiting administrative bank account verification.</p>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="prod-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em;">
                            <th style="padding: 12px 16px;">Slip ID</th>
                            <th style="padding: 12px 16px;">Uploaded At</th>
                            <th style="padding: 12px 16px;">Order No</th>
                            <th style="padding: 12px 16px;">Customer</th>
                            <th style="padding: 12px 16px; text-align: right;">Amount (LKR)</th>
                            <th style="padding: 12px 16px; text-align: center;">Receipt File</th>
                            <th style="padding: 12px 16px; text-align: center;">Status</th>
                            <th style="padding: 12px 16px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendingBankSlips)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: #64748b; padding: 48px 16px;">
                                    <div style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        <span style="font-weight: 700; color: #0f172a;">All bank deposit receipts have been reviewed!</span>
                                        <span style="font-size: 12px; color: #94a3b8;">No pending bank transfers currently awaiting verification.</span>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pendingBankSlips as $slip):
                                $filePath = '../Website/' . htmlspecialchars($slip['file_path']);
                            ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px 16px; font-weight: 800; color: #0f172a; font-family: monospace;">
                                        #SLIP-<?= (int)$slip['id'] ?>
                                    </td>
                                    <td style="padding: 12px 16px; color: #64748b;">
                                        <?= date('d M Y, H:i', strtotime($slip['uploaded_at'])) ?>
                                    </td>
                                    <td style="padding: 12px 16px; font-weight: 700; color: #0f172a; font-family: monospace;">
                                        <?= htmlspecialchars($slip['order_number']) ?>
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($slip['customer_name']) ?></div>
                                        <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($slip['customer_phone']) ?></div>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: right; font-weight: 800; color: #0f172a;">
                                        <?= number_format((float)$slip['total_amount'], 2) ?>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: center;">
                                        <a href="<?= $filePath ?>" target="_blank" class="online-action-btn btn-outline" style="padding: 3px 10px; font-size: 11px; text-decoration: none;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            <span>View Receipt</span>
                                        </a>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: center;">
                                        <span class="online-tag" style="background: #fef3c7; color: #b45309; font-weight: 700;">
                                            Pending Review
                                        </span>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: right;">
                                        <div style="display: inline-flex; gap: 6px;">
                                            <button type="button" onclick="openSlipReviewModal(<?= (int)$slip['id'] ?>, '<?= htmlspecialchars($slip['order_number']) ?>', '<?= htmlspecialchars(addslashes($slip['customer_name'])) ?>', '<?= number_format((float)$slip['total_amount'], 2) ?>', '<?= $filePath ?>')" class="online-action-btn btn-primary" style="padding: 4px 12px; font-size: 11px;">
                                                Review & Verify
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>

    <!-- Filter & Search Toolbar -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php
            $statuses = [
                ''                 => 'All Orders',
                'processing'       => 'Processing',
                'pending_payment'  => 'Pending Payment',
                'packed'           => 'Packed',
                'dispatched'       => 'Dispatched',
                'delivered'        => 'Delivered',
                'cancelled'        => 'Cancelled'
            ];
            foreach ($statuses as $k => $label):
                $isActive = ($filters['status'] === $k);
            ?>
                <a href="?tab=orders&status=<?= urlencode($k) ?>&search=<?= urlencode($filters['search'] ?? '') ?>"
                   style="padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; text-decoration: none; transition: all 0.15s ease;
                          <?= $isActive ? 'background: #0f172a; color: #ffffff;' : 'background: #f1f5f9; color: #475569;' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" style="display: flex; gap: 8px;">
            <input type="hidden" name="tab" value="orders">
            <?php if (!empty($filters['status'])): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($filters['status']) ?>">
            <?php endif; ?>
            <input type="text" name="search" value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="Search Order #, customer, phone, city..."
                   style="padding: 7px 14px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12.5px; font-family: inherit; font-weight: 600; outline: none; width: 280px;">
            <button type="submit" class="online-action-btn btn-primary" style="height: 34px; padding: 0 14px; border-radius: 999px;">
                <span>Search</span>
            </button>
        </form>
    </div>

    <!-- Orders Data Table -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
        <div style="overflow-x: auto;">
            <table class="prod-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em;">
                        <th style="padding: 12px 16px;">Order No</th>
                        <th style="padding: 12px 16px;">Date & Time</th>
                        <th style="padding: 12px 16px;">Customer</th>
                        <th style="padding: 12px 16px;">Destination</th>
                        <th style="padding: 12px 16px;">Payment</th>
                        <th style="padding: 12px 16px;">3-Day Reservation</th>
                        <th style="padding: 12px 16px; text-align: right;">Total Amount</th>
                        <th style="padding: 12px 16px; text-align: center;">Status</th>
                        <th style="padding: 12px 16px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: #64748b; padding: 48px 16px;">
                                No orders matching the current criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; cursor: pointer;" onclick="viewOrderDetails(<?= (int)$ord['id'] ?>)">
                                <td style="padding: 12px 16px; font-weight: 800; color: #0f172a; font-family: monospace;">
                                    <?= htmlspecialchars($ord['order_number']) ?>
                                </td>
                                <td style="padding: 12px 16px; color: #64748b;">
                                    <?= date('d M Y, H:i', strtotime($ord['created_at'])) ?>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($ord['customer_name']) ?></div>
                                    <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($ord['customer_phone']) ?></div>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <div><?= htmlspecialchars($ord['city']) ?>, <?= htmlspecialchars($ord['district']) ?></div>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="online-tag" style="background: #f1f5f9; color: #334155; text-transform: uppercase;">
                                            <?= htmlspecialchars($ord['payment_method']) ?>
                                        </span>
                                        <?php
                                        $pst = $ord['payment_status'] ?? 'pending';
                                        $pstStyle = 'background: #f1f5f9; color: #64748b;';
                                        if ($pst === 'paid') $pstStyle = 'background: #dcfce7; color: #15803d;';
                                        elseif ($pst === 'awaiting_verification') $pstStyle = 'background: #fef3c7; color: #b45309;';
                                        elseif ($pst === 'failed') $pstStyle = 'background: #fee2e2; color: #b91c1c;';
                                        ?>
                                        <span class="online-tag" style="<?= $pstStyle ?> font-size: 9.5px; text-transform: uppercase;">
                                            <?= htmlspecialchars(str_replace('_', ' ', $pst)) ?>
                                        </span>
                                    </div>
                                </td>
                                <td style="padding: 12px 16px;">
                                    <?php if ($ord['order_status'] === 'cancelled'): ?>
                                        <span class="online-tag" style="background: #fee2e2; color: #b91c1c;">Released</span>
                                    <?php elseif (in_array($ord['order_status'], ['dispatched', 'delivered', 'returned'], true)): ?>
                                        <span class="online-tag" style="background: #f1f5f9; color: #475569;">Consumed</span>
                                    <?php elseif (strtotime($ord['reserved_until']) < time()): ?>
                                        <span class="online-tag" style="background: #fef3c7; color: #b45309;">Expired</span>
                                    <?php else: ?>
                                        <span class="online-tag" style="background: #eff6ff; color: #1d4ed8;" title="Reserved until <?= $ord['reserved_until'] ?>">
                                            Active (<?= date('d M', strtotime($ord['reserved_until'])) ?>)
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 16px; text-align: right; font-weight: 800; color: #0f172a;">
                                    LKR <?= number_format((float)$ord['total_amount'], 2) ?>
                                </td>
                                <td style="padding: 12px 16px; text-align: center;">
                                    <?php
                                    $stClass = 'background: #f1f5f9; color: #475569;';
                                    if ($ord['order_status'] === 'processing') $stClass = 'background: #fef3c7; color: #b45309;';
                                    elseif ($ord['order_status'] === 'packed') $stClass = 'background: #e0e7ff; color: #4338ca;';
                                    elseif ($ord['order_status'] === 'dispatched') $stClass = 'background: #e0f2fe; color: #0284c7;';
                                    elseif ($ord['order_status'] === 'delivered') $stClass = 'background: #dcfce7; color: #15803d;';
                                    elseif ($ord['order_status'] === 'returned') $stClass = 'background: #fce7f3; color: #be185d;';
                                    elseif ($ord['order_status'] === 'cancelled') $stClass = 'background: #fee2e2; color: #b91c1c;';
                                    ?>
                                    <span class="online-tag" style="<?= $stClass ?> text-transform: capitalize;">
                                        <?= htmlspecialchars($ord['order_status']) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 16px; text-align: right;" onclick="event.stopPropagation();">
                                    <div style="display: inline-flex; gap: 4px; flex-wrap: wrap; justify-content: flex-end;">
                                        <button type="button" onclick="viewOrderDetails(<?= (int)$ord['id'] ?>)" class="online-action-btn btn-outline" style="padding: 3px 8px; font-size: 11px;">
                                            Details
                                        </button>
                                        <?php if ($ord['order_status'] === 'processing'): ?>
                                            <button type="button" onclick="packOrder(<?= (int)$ord['id'] ?>, '<?= htmlspecialchars($ord['order_number']) ?>')" class="online-action-btn btn-outline" style="padding: 3px 8px; font-size: 11px; background: #e0e7ff; color: #4338ca; border-color: #c7d2fe;">
                                                Pack
                                            </button>
                                            <button type="button" onclick="openDispatchModal(<?= (int)$ord['id'] ?>, '<?= htmlspecialchars($ord['order_number']) ?>')" class="online-action-btn btn-primary" style="padding: 3px 8px; font-size: 11px;">
                                                Dispatch
                                            </button>
                                        <?php elseif ($ord['order_status'] === 'packed'): ?>
                                            <button type="button" onclick="openDispatchModal(<?= (int)$ord['id'] ?>, '<?= htmlspecialchars($ord['order_number']) ?>')" class="online-action-btn btn-primary" style="padding: 3px 8px; font-size: 11px;">
                                                Dispatch
                                            </button>
                                        <?php elseif ($ord['order_status'] === 'dispatched'): ?>
                                            <button type="button" onclick="openDeliverModal(<?= (int)$ord['id'] ?>, '<?= htmlspecialchars($ord['order_number']) ?>')" class="online-action-btn" style="padding: 3px 8px; font-size: 11px; background: #dcfce7; color: #15803d; border-color: #86efac;">
                                                Deliver
                                            </button>
                                            <button type="button" onclick="openReturnModal(<?= (int)$ord['id'] ?>, '<?= htmlspecialchars($ord['order_number']) ?>')" class="online-action-btn" style="padding: 3px 8px; font-size: 11px; background: #fdf2f8; color: #db2777; border-color: #fbcfe8;">
                                                Return
                                            </button>
                                        <?php elseif ($ord['order_status'] === 'delivered'): ?>
                                            <button type="button" onclick="openReturnModal(<?= (int)$ord['id'] ?>, '<?= htmlspecialchars($ord['order_number']) ?>')" class="online-action-btn" style="padding: 3px 8px; font-size: 11px; background: #fdf2f8; color: #db2777; border-color: #fbcfe8;">
                                                Return
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!in_array($ord['order_status'], ['dispatched', 'delivered', 'returned', 'cancelled'], true)): ?>
                                            <button type="button" onclick="openCancelModal(<?= (int)$ord['id'] ?>, '<?= htmlspecialchars($ord['order_number']) ?>')" class="online-action-btn" style="padding: 3px 8px; font-size: 11px; background: #fee2e2; color: #dc2626; border-color: #fca5a5;">
                                                Cancel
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
                <div>Showing <?= count($orders) ?> of <?= $totalItems ?> orders</div>
                <div style="display: flex; gap: 6px;">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="?tab=orders&page=<?= $p ?>&status=<?= urlencode($filters['status']) ?>&search=<?= urlencode($filters['search']) ?>"
                           style="padding: 5px 10px; border-radius: 6px; border: 1px solid #cbd5e1; text-decoration: none; font-weight: 700;
                                  <?= $p === $page ? 'background: #0f172a; color: #ffffff;' : 'background: #ffffff; color: #0f172a;' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<!-- Modal: View Order Details -->
<div id="orderDetailsModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1050; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 680px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 14px;">
            <div>
                <h3 style="font-size: 17px; font-weight: 800; color: #0f172a;" id="modalOrderNumber">Order Details</h3>
                <div style="font-size: 12px; color: #64748b;" id="modalOrderDate"></div>
            </div>
            <button type="button" onclick="closeOrderDetailsModal()" style="background: none; border: none; font-size: 22px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <div id="modalOrderBody" style="display: flex; flex-direction: column; gap: 16px; font-size: 13px;">
            <!-- Loaded via AJAX -->
        </div>
    </div>
</div>

<!-- Modal: Cancel Order with Mandatory Reason -->
<div id="cancelOrderModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 480px; width: 100%; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 17px; font-weight: 800; color: #dc2626;">Cancel Order & Release Stock</h3>
            <button type="button" onclick="closeCancelModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <p style="font-size: 13px; color: #64748b; line-height: 1.5;">
            Cancelling this order will immediately release its 3-day stock reservations back into available inventory. Dispatched orders cannot be cancelled.
        </p>

        <form id="cancelOrderForm" onsubmit="handleConfirmCancel(event)" style="display: flex; flex-direction: column; gap: 14px;">
            <input type="hidden" id="cancelOrderId" value="">

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">
                    Mandatory Cancellation Reason *
                </label>
                <textarea id="cancelReasonInput" required rows="3" placeholder="e.g. Customer requested cancellation, payment not received within window, out of delivery coverage"
                          style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 13px; font-family: inherit; font-weight: 600; resize: vertical;"></textarea>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 8px;">
                <button type="submit" id="btnConfirmCancel" class="online-action-btn" style="flex: 1; height: 42px; background: #dc2626; color: #ffffff; border-color: #dc2626;">
                    Confirm Cancellation
                </button>
                <button type="button" onclick="closeCancelModal()" class="online-action-btn btn-outline" style="height: 42px;">
                    Keep Order
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Bank Slip Review & Verification -->
<div id="bankSlipReviewModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1070; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 620px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 18px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 14px;">
            <div>
                <h3 style="font-size: 17px; font-weight: 800; color: #0f172a;">Bank Deposit Receipt Verification</h3>
                <div style="font-size: 12px; color: #64748b;" id="slipModalSubtitle"></div>
            </div>
            <button type="button" onclick="closeSlipReviewModal()" style="background: none; border: none; font-size: 22px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; background: #f8fafc; padding: 14px; border-radius: 12px; font-size: 12.5px;">
            <div>
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Customer</span>
                <div style="font-weight: 700; color: #0f172a;" id="slipModalCustomer"></div>
            </div>
            <div>
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Deposit Amount Required</span>
                <div style="font-weight: 800; color: #16a34a; font-size: 14px;" id="slipModalAmount"></div>
            </div>
        </div>

        <!-- Receipt Image / PDF Preview Container -->
        <div style="background: #0f172a; border-radius: 12px; padding: 10px; display: flex; align-items: center; justify-content: center; min-height: 220px; max-height: 380px; overflow: hidden;" id="slipModalPreviewContainer">
            <!-- Rendered via JS -->
        </div>

        <!-- Rejection Form Container (Initially hidden) -->
        <div id="slipRejectContainer" style="display: none; background: #fef2f2; border: 1px solid #fca5a5; border-radius: 12px; padding: 14px; display: flex; flex-direction: column; gap: 10px;">
            <label style="font-size: 12px; font-weight: 800; color: #b91c1c;">
                Mandatory Rejection Reason * (Explain why receipt was declined)
            </label>
            <textarea id="slipRejectReasonInput" rows="2" placeholder="e.g. Deposit amount mismatch, unclear transaction date, deposit to incorrect bank account"
                      style="padding: 8px 12px; border: 1px solid #f87171; border-radius: 8px; font-size: 12.5px; font-family: inherit; font-weight: 600; outline: none;"></textarea>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="handleConfirmRejectSlip()" class="online-action-btn" style="background: #dc2626; color: #ffffff; border-color: #dc2626; padding: 6px 14px; font-size: 12px;">
                    Confirm Rejection
                </button>
                <button type="button" onclick="toggleRejectForm(false)" class="online-action-btn btn-outline" style="padding: 6px 14px; font-size: 12px;">
                    Cancel
                </button>
            </div>
        </div>

        <!-- Modal Action Buttons -->
        <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #e2e8f0; padding-top: 14px;" id="slipModalActionButtons">
            <button type="button" onclick="handleApproveCurrentSlip()" id="btnApproveSlip" class="online-action-btn" style="background: #16a34a; color: #ffffff; border-color: #16a34a; padding: 8px 18px; font-size: 13px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>Approve & Mark Paid</span>
            </button>
            <button type="button" onclick="toggleRejectForm(true)" id="btnShowRejectForm" class="online-action-btn" style="background: #fee2e2; color: #dc2626; border-color: #fca5a5; padding: 8px 18px; font-size: 13px;">
                <span>Reject Proof...</span>
            </button>
            <button type="button" onclick="closeSlipReviewModal()" class="online-action-btn btn-outline" style="padding: 8px 16px; font-size: 13px;">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal: Dispatch Order & Generate Waybill -->
<div id="dispatchOrderModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 520px; width: 100%; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
            <div>
                <h3 style="font-size: 17px; font-weight: 800; color: #0f172a;">Dispatch Order</h3>
                <div style="font-size: 12px; color: #64748b;" id="dispatchModalSubtitle">Assign courier and consume stock reservation</div>
            </div>
            <button type="button" onclick="closeDispatchModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 12px; font-size: 12px; color: #1e40af; line-height: 1.5;">
            <strong>Inventory Notice:</strong> Dispatching will atomically consume the 3-day reservation, decrement online stock quantities, and deduct FIFO lots. Physical store stock is untouched.
        </div>

        <form id="dispatchOrderForm" onsubmit="handleConfirmDispatch(event)" style="display: flex; flex-direction: column; gap: 14px;">
            <input type="hidden" id="dispatchOrderId" value="">

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Courier Partner *</label>
                <select id="dispatchCourierId" required style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
                    <?php if (!empty($couriers)): ?>
                        <?php foreach ($couriers as $cr): ?>
                            <option value="<?= (int)$cr['id'] ?>"><?= htmlspecialchars($cr['courier_name']) ?> (<?= htmlspecialchars($cr['courier_code']) ?>)</option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="">No couriers found</option>
                    <?php endif; ?>
                </select>
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Waybill / Tracking Number</label>
                <input type="text" id="dispatchTrackingNo" placeholder="Leave blank to auto-generate unique waybill"
                       style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Tracking URL (Optional)</label>
                <input type="url" id="dispatchTrackingUrl" placeholder="https://tracking.courier.lk/..."
                       style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Dispatch Notes</label>
                <textarea id="dispatchNotes" rows="2" placeholder="e.g. Handed over to rider, package sealed"
                          style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 12.5px; font-family: inherit; font-weight: 600;"></textarea>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 6px;">
                <button type="submit" id="btnConfirmDispatch" class="online-action-btn btn-primary" style="flex: 1; height: 42px;">
                    Confirm & Dispatch Order
                </button>
                <button type="button" onclick="closeDispatchModal()" class="online-action-btn btn-outline" style="height: 42px;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Deliver Order Confirmation -->
<div id="deliverOrderModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 480px; width: 100%; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
            <h3 style="font-size: 17px; font-weight: 800; color: #15803d;">Confirm Order Delivery</h3>
            <button type="button" onclick="closeDeliverModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <form id="deliverOrderForm" onsubmit="handleConfirmDeliver(event)" style="display: flex; flex-direction: column; gap: 14px;">
            <input type="hidden" id="deliverOrderId" value="">

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Received By / Recipient Name</label>
                <input type="text" id="deliverRecipientName" placeholder="e.g. Customer, Family Member, Security"
                       style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Delivery Notes / POD</label>
                <textarea id="deliverNotes" rows="2" placeholder="e.g. Delivered safely, signed by recipient"
                          style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 12.5px; font-family: inherit; font-weight: 600;"></textarea>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 6px;">
                <button type="submit" id="btnConfirmDeliver" class="online-action-btn" style="flex: 1; height: 42px; background: #16a34a; color: #ffffff; border-color: #16a34a;">
                    Confirm Delivered
                </button>
                <button type="button" onclick="closeDeliverModal()" class="online-action-btn btn-outline" style="height: 42px;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Post-Dispatch Order Return -->
<div id="orderReturnModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 520px; width: 100%; padding: 28px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
            <div>
                <h3 style="font-size: 17px; font-weight: 800; color: #be185d;">Process Order Return</h3>
                <div style="font-size: 12px; color: #64748b;" id="returnModalSubtitle">Inspect goods and record inventory disposition</div>
            </div>
            <button type="button" onclick="closeReturnModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <form id="orderReturnForm" onsubmit="handleConfirmReturn(event)" style="display: flex; flex-direction: column; gap: 14px;">
            <input type="hidden" id="returnOrderId" value="">

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Stock Condition Assessment *</label>
                <select id="returnCondition" required style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
                    <option value="reusable">Reusable - Restock back into Online Sellable Inventory</option>
                    <option value="damaged">Damaged / Defective - Quarantine / Loss Write-Off (No Restock)</option>
                    <option value="rejected">Rejected at Doorstep / Unopened - Restock back into Inventory</option>
                </select>
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Mandatory Return Reason *</label>
                <textarea id="returnReason" required rows="2" placeholder="e.g. Customer changed mind, incorrect size, defective packaging"
                          style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 12.5px; font-family: inherit; font-weight: 600;"></textarea>
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Restock Location / Shelf</label>
                <input type="text" id="returnRestockLocation" placeholder="e.g. Warehouse Return Bay 1"
                       style="padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 13px; font-family: inherit; font-weight: 600;">
            </div>

            <div style="display: flex; gap: 10px; margin-top: 6px;">
                <button type="submit" id="btnConfirmReturn" class="online-action-btn" style="flex: 1; height: 42px; background: #be185d; color: #ffffff; border-color: #be185d;">
                    Submit Return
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
let currentReviewSlipId = null;

function openSlipReviewModal(slipId, orderNum, customerName, amount, slipUrl) {
    currentReviewSlipId = slipId;
    document.getElementById('slipModalSubtitle').textContent = 'Order #' + orderNum + ' • Slip ID: #' + slipId;
    document.getElementById('slipModalCustomer').textContent = customerName;
    document.getElementById('slipModalAmount').textContent = 'LKR ' + amount;

    const preview = document.getElementById('slipModalPreviewContainer');
    const isPdf = slipUrl.toLowerCase().endsWith('.pdf');

    if (isPdf) {
        preview.innerHTML = `
            <div style="display: flex; flex-direction: column; align-items: center; gap: 10px; color: #ffffff;">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                <span style="font-weight: 700;">PDF Deposit Receipt</span>
                <a href="${slipUrl}" target="_blank" class="online-action-btn btn-outline" style="background: #ffffff; color: #0f172a; text-decoration: none; padding: 6px 16px;">
                    Open PDF in New Window
                </a>
            </div>
        `;
    } else {
        preview.innerHTML = `<img src="${slipUrl}" alt="Bank Slip" style="max-width: 100%; max-height: 360px; object-fit: contain; border-radius: 8px;">`;
    }

    toggleRejectForm(false);
    document.getElementById('bankSlipReviewModal').style.display = 'flex';
}

function closeSlipReviewModal() {
    document.getElementById('bankSlipReviewModal').style.display = 'none';
    currentReviewSlipId = null;
}

function toggleRejectForm(show) {
    const el = document.getElementById('slipRejectContainer');
    const approveBtn = document.getElementById('btnApproveSlip');
    const rejectBtn = document.getElementById('btnShowRejectForm');
    if (show) {
        el.style.display = 'flex';
        approveBtn.style.display = 'none';
        rejectBtn.style.display = 'none';
        document.getElementById('slipRejectReasonInput').focus();
    } else {
        el.style.display = 'none';
        approveBtn.style.display = 'inline-flex';
        rejectBtn.style.display = 'inline-flex';
        document.getElementById('slipRejectReasonInput').value = '';
    }
}

async function handleApproveCurrentSlip() {
    if (!currentReviewSlipId) return;
    if (!confirm('Are you sure you want to verify and approve this bank deposit? This will mark the order as paid.')) return;

    const btn = document.getElementById('btnApproveSlip');
    btn.disabled = true;
    btn.innerHTML = '<span>Approving...</span>';

    try {
        const resp = await fetch('api/online_payments_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'approve_slip',
                slip_id: currentReviewSlipId,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Bank slip approved.');
            location.reload();
        } else {
            alert(res.message || 'Failed to approve slip.');
            btn.disabled = false;
            btn.innerHTML = '<span>Approve & Mark Paid</span>';
        }
    } catch (e) {
        alert('Network error while approving slip.');
        btn.disabled = false;
        btn.innerHTML = '<span>Approve & Mark Paid</span>';
    }
}

async function handleConfirmRejectSlip() {
    if (!currentReviewSlipId) return;
    const reason = document.getElementById('slipRejectReasonInput').value.trim();

    if (!reason) {
        alert('A mandatory rejection reason must be provided.');
        return;
    }

    try {
        const resp = await fetch('api/online_payments_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'reject_slip',
                slip_id: currentReviewSlipId,
                reason: reason,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Bank slip rejected.');
            location.reload();
        } else {
            alert(res.message || 'Failed to reject slip.');
        }
    } catch (e) {
        alert('Network error while rejecting slip.');
    }
}

async function viewOrderDetails(orderId) {
    const modal = document.getElementById('orderDetailsModal');
    const body = document.getElementById('modalOrderBody');
    body.innerHTML = '<div style="text-align: center; padding: 24px; color: #64748b;">Loading order details...</div>';
    modal.style.display = 'flex';

    try {
        const resp = await fetch('api/online_orders_api.php?action=get&id=' + orderId);
        const res = await resp.json();

        if (res.success && res.order) {
            const ord = res.order;
            document.getElementById('modalOrderNumber').textContent = 'Order #' + ord.order_number;
            document.getElementById('modalOrderDate').textContent = 'Placed on ' + ord.created_at + ' • Status: ' + ord.order_status;

            let itemsHtml = '';
            (ord.items || []).forEach(it => {
                itemsHtml += `
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9;">
                        <div>
                            <div style="font-weight: 700; color: #0f172a;">${it.product_title}</div>
                            <div style="font-size: 11.5px; color: #64748b;">SKU: ${it.sku || 'N/A'} • Qty: ${it.quantity} × LKR ${parseFloat(it.unit_price).toFixed(2)}</div>
                        </div>
                        <div style="font-weight: 700; color: #0f172a;">LKR ${parseFloat(it.subtotal).toFixed(2)}</div>
                    </div>
                `;
            });

            let historyHtml = '';
            (ord.status_history || []).forEach(h => {
                historyHtml += `
                    <div style="font-size: 12px; color: #475569; padding: 4px 0;">
                        <strong>${h.created_at}</strong>: [${h.status_to}] - ${h.notes || ''} <em>(${h.created_by})</em>
                    </div>
                `;
            });

            let paymentsHtml = '';
            (ord.payments || []).forEach(p => {
                paymentsHtml += `
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid #f1f5f9; font-size: 12px;">
                        <div>
                            <strong>${(p.payment_method || '').toUpperCase()}</strong> (${p.provider || 'default'})
                            <div style="color: #64748b; font-size: 11px;">Ref: ${p.provider_reference || 'N/A'} • ${p.created_at}</div>
                        </div>
                        <div style="text-align: right;">
                            <span class="online-tag" style="${p.status === 'paid' ? 'background: #dcfce7; color: #15803d;' : (p.status === 'awaiting_verification' ? 'background: #fef3c7; color: #b45309;' : 'background: #fee2e2; color: #b91c1c;')} text-transform: uppercase;">${p.status}</span>
                            <div style="font-weight: 700; color: #0f172a;">LKR ${parseFloat(p.amount).toFixed(2)}</div>
                        </div>
                    </div>
                `;
            });

            let slipsHtml = '';
            (ord.bank_slips || []).forEach(s => {
                const sUrl = '../Website/' + s.file_path;
                slipsHtml += `
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid #f1f5f9; font-size: 12px;">
                        <div>
                            <strong>#SLIP-${s.id}</strong>: ${s.file_name}
                            <div style="color: #64748b; font-size: 11px;">Uploaded: ${s.uploaded_at} • Status: <strong>${s.status}</strong></div>
                            ${s.rejection_reason ? `<div style="color: #dc2626; font-size: 11px;">Reason: ${s.rejection_reason}</div>` : ''}
                        </div>
                        <div style="display: flex; gap: 6px; align-items: center;">
                            <a href="${sUrl}" target="_blank" class="online-action-btn btn-outline" style="padding: 2px 8px; font-size: 11px; text-decoration: none;">View</a>
                            ${s.status === 'pending_review' ? `<button type="button" onclick="closeOrderDetailsModal(); openSlipReviewModal(${s.id}, '${ord.order_number}', '${ord.customer_name}', '${parseFloat(ord.total_amount).toFixed(2)}', '${sUrl}')" class="online-action-btn btn-primary" style="padding: 2px 8px; font-size: 11px;">Verify</button>` : ''}
                        </div>
                    </div>
                `;
            });

            body.innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; background: #f8fafc; padding: 14px; border-radius: 12px;">
                    <div>
                        <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Customer</div>
                        <div style="font-weight: 700; color: #0f172a;">${ord.customer_name}</div>
                        <div style="font-size: 12px; color: #64748b;">${ord.customer_phone}</div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Shipping Address</div>
                        <div style="color: #0f172a;">${ord.delivery_address}, ${ord.city}, ${ord.district}</div>
                    </div>
                </div>

                <div>
                    <div style="font-weight: 800; color: #0f172a; margin-bottom: 6px;">Order Items</div>
                    ${itemsHtml}
                </div>

                <div style="border-top: 1px solid #e2e8f0; padding-top: 10px; display: flex; flex-direction: column; gap: 4px;">
                    <div style="display: flex; justify-content: space-between;"><span>Subtotal:</span><strong>LKR ${parseFloat(ord.subtotal).toFixed(2)}</strong></div>
                    <div style="display: flex; justify-content: space-between;"><span>Delivery Fee:</span><strong>LKR ${parseFloat(ord.delivery_fee).toFixed(2)}</strong></div>
                    <div style="display: flex; justify-content: space-between; font-size: 15px; font-weight: 800; color: #0f172a; border-top: 1px solid #e2e8f0; padding-top: 6px;">
                        <span>Total:</span><span>LKR ${parseFloat(ord.total_amount).toFixed(2)}</span>
                    </div>
                </div>

                ${paymentsHtml ? `
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px;">
                        <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">Payment Attempts & Status</div>
                        ${paymentsHtml}
                    </div>
                ` : ''}

                ${slipsHtml ? `
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px;">
                        <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">Bank Deposit Receipts</div>
                        ${slipsHtml}
                    </div>
                ` : ''}

                ${ord.shipment ? `
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 12px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                            <span style="font-size: 11px; font-weight: 800; color: #166534; text-transform: uppercase;">Shipment & Courier Waybill</span>
                            <span class="online-tag" style="background: #dcfce7; color: #15803d; text-transform: uppercase; font-size: 10px;">${ord.shipment.shipment_status}</span>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px; font-size: 12px;">
                            <div><strong>Courier:</strong> ${ord.shipment.courier_name}</div>
                            <div><strong>Tracking #:</strong> <span style="font-family: monospace; font-weight: 800;">${ord.shipment.tracking_number}</span></div>
                            <div><strong>Dispatched:</strong> ${ord.shipment.dispatched_at || 'Pending'}</div>
                            <div><strong>Delivered:</strong> ${ord.shipment.delivered_at || 'In Transit'}</div>
                            ${ord.shipment.tracking_url ? `<div style="grid-column: span 2; margin-top: 4px;"><a href="${ord.shipment.tracking_url}" target="_blank" style="color: #0284c7; text-decoration: underline; font-weight: 700;">Open Courier Tracking Portal &rarr;</a></div>` : ''}
                        </div>
                    </div>
                ` : ''}

                ${(ord.returns && ord.returns.length > 0) ? `
                    <div style="background: #fdf2f8; border: 1px solid #fbcfe8; border-radius: 10px; padding: 12px;">
                        <div style="font-size: 11px; font-weight: 800; color: #9d174d; text-transform: uppercase; margin-bottom: 6px;">Return Records</div>
                        ${ord.returns.map(r => `
                            <div style="padding: 6px 0; border-bottom: 1px solid #fce7f3; font-size: 12px;">
                                <div style="display: flex; justify-content: space-between;">
                                    <strong>${r.return_number}</strong>
                                    <span class="online-tag" style="background: #fce7f3; color: #be185d;">${r.return_status} (${r.condition_assessment})</span>
                                </div>
                                <div style="color: #64748b; font-size: 11px;">Reason: ${r.return_reason || 'N/A'} • Logged: ${r.created_at}</div>
                            </div>
                        `).join('')}
                    </div>
                ` : ''}

                <div style="background: #f1f5f9; padding: 12px; border-radius: 10px;">
                    <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">Status Timeline</div>
                    ${historyHtml}
                </div>
            `;
        } else {
            body.innerHTML = '<div style="color: #dc2626;">Failed to load order.</div>';
        }
    } catch (e) {
        body.innerHTML = '<div style="color: #dc2626;">Network error.</div>';
    }
}

function closeOrderDetailsModal() {
    document.getElementById('orderDetailsModal').style.display = 'none';
}

async function packOrder(orderId, orderNum) {
    if (!confirm('Mark Order #' + orderNum + ' as PACKED?')) return;
    try {
        const resp = await fetch('api/online_orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'pack_order',
                order_id: orderId,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Order marked as packed.');
            location.reload();
        } else {
            alert(res.message || 'Failed to pack order.');
        }
    } catch (e) {
        alert('Network error.');
    }
}

function openDispatchModal(orderId, orderNum) {
    document.getElementById('dispatchOrderId').value = orderId;
    document.getElementById('dispatchModalSubtitle').textContent = 'Order #' + orderNum + ' • Assign courier & consume reservation';
    document.getElementById('dispatchTrackingNo').value = '';
    document.getElementById('dispatchTrackingUrl').value = '';
    document.getElementById('dispatchNotes').value = '';
    document.getElementById('dispatchOrderModal').style.display = 'flex';
}

function closeDispatchModal() {
    document.getElementById('dispatchOrderModal').style.display = 'none';
}

async function handleConfirmDispatch(e) {
    e.preventDefault();
    const orderId = document.getElementById('dispatchOrderId').value;
    const courierId = document.getElementById('dispatchCourierId').value;
    const trackingNo = document.getElementById('dispatchTrackingNo').value.trim();
    const trackingUrl = document.getElementById('dispatchTrackingUrl').value.trim();
    const notes = document.getElementById('dispatchNotes').value.trim();

    if (!orderId || !courierId) {
        alert('Courier selection is required.');
        return;
    }

    const btn = document.getElementById('btnConfirmDispatch');
    btn.disabled = true;
    btn.textContent = 'Dispatching & Allocating Stock...';

    try {
        const resp = await fetch('api/online_orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'dispatch_order',
                order_id: orderId,
                courier_id: courierId,
                tracking_number: trackingNo,
                tracking_url: trackingUrl,
                notes: notes,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Order dispatched successfully.');
            location.reload();
        } else {
            alert(res.message || 'Failed to dispatch order.');
            btn.disabled = false;
            btn.textContent = 'Confirm & Dispatch Order';
        }
    } catch (e) {
        alert('Network error while dispatching order.');
        btn.disabled = false;
        btn.textContent = 'Confirm & Dispatch Order';
    }
}

function openDeliverModal(orderId, orderNum) {
    document.getElementById('deliverOrderId').value = orderId;
    document.getElementById('deliverRecipientName').value = '';
    document.getElementById('deliverNotes').value = '';
    document.getElementById('deliverOrderModal').style.display = 'flex';
}

function closeDeliverModal() {
    document.getElementById('deliverOrderModal').style.display = 'none';
}

async function handleConfirmDeliver(e) {
    e.preventDefault();
    const orderId = document.getElementById('deliverOrderId').value;
    const recipient = document.getElementById('deliverRecipientName').value.trim();
    const notes = document.getElementById('deliverNotes').value.trim();

    const btn = document.getElementById('btnConfirmDeliver');
    btn.disabled = true;
    btn.textContent = 'Updating...';

    try {
        const resp = await fetch('api/online_orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'deliver_order',
                order_id: orderId,
                recipient_name: recipient,
                delivery_notes: notes,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Order marked as delivered.');
            location.reload();
        } else {
            alert(res.message || 'Failed to update order status.');
            btn.disabled = false;
            btn.textContent = 'Confirm Delivered';
        }
    } catch (e) {
        alert('Network error.');
        btn.disabled = false;
        btn.textContent = 'Confirm Delivered';
    }
}

function openReturnModal(orderId, orderNum) {
    document.getElementById('returnOrderId').value = orderId;
    document.getElementById('returnModalSubtitle').textContent = 'Order #' + orderNum + ' • Return & restock assessment';
    document.getElementById('returnReason').value = '';
    document.getElementById('returnRestockLocation').value = '';
    document.getElementById('orderReturnModal').style.display = 'flex';
}

function closeReturnModal() {
    document.getElementById('orderReturnModal').style.display = 'none';
}

async function handleConfirmReturn(e) {
    e.preventDefault();
    const orderId = document.getElementById('returnOrderId').value;
    const condition = document.getElementById('returnCondition').value;
    const reason = document.getElementById('returnReason').value.trim();
    const locationStr = document.getElementById('returnRestockLocation').value.trim();

    if (!reason) {
        alert('Mandatory return reason is required.');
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
                condition_assessment: condition,
                return_reason: reason,
                restock_location: locationStr,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Order return recorded.');
            location.reload();
        } else {
            alert(res.message || 'Failed to process return.');
            btn.disabled = false;
            btn.textContent = 'Submit Return';
        }
    } catch (e) {
        alert('Network error.');
        btn.disabled = false;
        btn.textContent = 'Submit Return';
    }
}

function openCancelModal(orderId, orderNum) {
    document.getElementById('cancelOrderId').value = orderId;
    document.getElementById('cancelReasonInput').value = '';
    document.getElementById('cancelOrderModal').style.display = 'flex';
}

function closeCancelModal() {
    document.getElementById('cancelOrderModal').style.display = 'none';
}

async function handleConfirmCancel(e) {
    e.preventDefault();
    const orderId = document.getElementById('cancelOrderId').value;
    const reason = document.getElementById('cancelReasonInput').value.trim();

    if (!reason) {
        alert('Please enter a cancellation reason.');
        return;
    }

    const btn = document.getElementById('btnConfirmCancel');
    btn.disabled = true;
    btn.textContent = 'Processing...';

    try {
        const resp = await fetch('api/online_orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'cancel_order',
                order_id: orderId,
                reason: reason,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Order cancelled.');
            location.reload();
        } else {
            alert(res.message || 'Cannot cancel order.');
            btn.disabled = false;
            btn.textContent = 'Confirm Cancellation';
        }
    } catch (e) {
        alert('Network error.');
        btn.disabled = false;
        btn.textContent = 'Confirm Cancellation';
    }
}

async function handleRunExpiryCheck() {
    try {
        const resp = await fetch('api/online_orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'release_expired',
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        alert(res.message || 'Check complete.');
        location.reload();
    } catch (e) {
        alert('Network error while running expiry check.');
    }
}
</script>
