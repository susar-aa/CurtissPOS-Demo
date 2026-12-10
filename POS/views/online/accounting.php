<?php
/**
 * Curtiss POS - Online Store Accounting & Financial Management View
 * Stage 09: Online Store Chart of Accounts, Journals, Reconciliations & Dedicated Dashboard
 */

$userRole = $user['role_name'] ?? 'Staff';
?>

<div style="max-width: 1380px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px;">

    <!-- Top Executive Banner & Clearing Balances -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px 28px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 18px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; background: #0f172a; color: #ffffff;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </span>
                    <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">Online Finance & General Ledger</h1>
                    <span class="online-tag" style="background: #dcfce7; color: #15803d; font-size: 11px;">
                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span>
                        Isolated Sub-Ledger
                    </span>
                </div>
                <p style="font-size: 13px; color: #64748b; margin: 0; max-width: 780px; line-height: 1.5;">
                    Autonomous double-entry accounting engine for <strong>demo.trycurtiss.com</strong>. Tracks sales revenue, FIFO COGS, gateway settlements, and courier COD remittances without mixing with physical branch cash registers or store bank balances.
                </p>
            </div>

            <!-- Top Right Action Controls -->
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <button type="button" onclick="openNewJournalModal()" class="online-action-btn btn-primary" style="height: 36px; padding: 0 14px; font-size: 12px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>New Journal Entry</span>
                </button>
                <button type="button" onclick="openRecordExpenseModal()" class="online-action-btn btn-outline" style="height: 36px; padding: 0 14px; font-size: 12px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><line x1="12" y1="18" x2="12" y2="12"></line><line x1="9" y1="15" x2="15" y2="15"></line></svg>
                    <span>Record Expense</span>
                </button>
            </div>
        </div>

        <!-- Clearing Account Live Ticker -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px; border-top: 1px solid #f1f5f9; padding-top: 16px;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Gateway Clearing (1021)</span>
                    <button type="button" onclick="openGatewaySettleModal()" class="online-action-btn" style="padding: 2px 8px; font-size: 10px; background: #e0f2fe; color: #0284c7; border: none;">Settle</button>
                </div>
                <div style="font-size: 20px; font-weight: 800; color: #0f172a;">LKR <?= number_format((float)($clearingSummary['gateway'] ?? 0), 2) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">Card / IPG receivables awaiting bank payout</div>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Courier COD Clearing (1022)</span>
                    <button type="button" onclick="openCodSettleModal()" class="online-action-btn" style="padding: 2px 8px; font-size: 10px; background: #fef3c7; color: #b45309; border: none;">Remit</button>
                </div>
                <div style="font-size: 20px; font-weight: 800; color: #0f172a;">LKR <?= number_format((float)($clearingSummary['cod'] ?? 0), 2) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">Cash collected by couriers awaiting store deposit</div>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">KOKO Clearing (1023)</span>
                </div>
                <div style="font-size: 20px; font-weight: 800; color: #0f172a;">LKR <?= number_format((float)($clearingSummary['koko'] ?? 0), 2) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">KOKO 3-installment installments in transit</div>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Bank Deposit Clearing (1024)</span>
                </div>
                <div style="font-size: 20px; font-weight: 800; color: #0f172a;">LKR <?= number_format((float)($clearingSummary['bank'] ?? 0), 2) ?></div>
                <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">Customer bank slips verified awaiting statement match</div>
            </div>
        </div>
    </div>

    <!-- Segmented Navigation Bar -->
    <div style="display: flex; gap: 8px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; overflow-x: auto;">
        <a href="?tab=journals" class="online-action-btn <?= $tab === 'journals' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none; padding: 6px 16px; font-size: 12px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
            <span>Journals & Ledger</span>
        </a>
        <a href="?tab=banks" class="online-action-btn <?= $tab === 'banks' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none; padding: 6px 16px; font-size: 12px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
            <span>Bank Accounts & Reconciliation</span>
        </a>
        <a href="?tab=expenses" class="online-action-btn <?= $tab === 'expenses' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none; padding: 6px 16px; font-size: 12px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
            <span>Operating Expenses</span>
        </a>
        <a href="?tab=settlements" class="online-action-btn <?= $tab === 'settlements' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none; padding: 6px 16px; font-size: 12px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path></svg>
            <span>Clearing & Settlements</span>
        </a>
        <a href="?tab=reports" class="online-action-btn <?= $tab === 'reports' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none; padding: 6px 16px; font-size: 12px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
            <span>Financial Statements (P&L / Trial Balance)</span>
        </a>
        <a href="?tab=coa" class="online-action-btn <?= $tab === 'coa' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none; padding: 6px 16px; font-size: 12px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
            <span>Chart of Accounts</span>
        </a>
    </div>

    <!-- TAB 1: JOURNALS & LEDGER -->
    <?php if ($tab === 'journals'):
        $entries = $tabData['entries'] ?? [];
        $page = $tabData['page'] ?? 1;
        $totalPages = $tabData['totalPages'] ?? 1;
        $totalItems = $tabData['totalItems'] ?? 0;
        $filters = $tabData['filters'] ?? [];
    ?>
    <div style="display: flex; flex-direction: column; gap: 14px;">
        <!-- Filters bar -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <form method="GET" action="" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <input type="hidden" name="tab" value="journals">
                <input type="text" name="search" value="<?= htmlspecialchars($filters['search'] ?? '') ?>" placeholder="Search Entry #, description, ref..."
                       style="padding: 7px 14px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12.5px; font-family: inherit; font-weight: 600; outline: none; width: 280px;">
                <select name="source_type" style="padding: 7px 14px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12.5px; font-family: inherit; font-weight: 600;">
                    <option value="">All Source Types</option>
                    <option value="order_sale" <?= ($filters['source_type'] ?? '') === 'order_sale' ? 'selected' : '' ?>>Order Sale</option>
                    <option value="order_cogs" <?= ($filters['source_type'] ?? '') === 'order_cogs' ? 'selected' : '' ?>>Order COGS</option>
                    <option value="cod_remittance" <?= ($filters['source_type'] ?? '') === 'cod_remittance' ? 'selected' : '' ?>>COD Remittance</option>
                    <option value="gateway_settlement" <?= ($filters['source_type'] ?? '') === 'gateway_settlement' ? 'selected' : '' ?>>Gateway Settlement</option>
                    <option value="order_return" <?= ($filters['source_type'] ?? '') === 'order_return' ? 'selected' : '' ?>>Order Return</option>
                    <option value="expense" <?= ($filters['source_type'] ?? '') === 'expense' ? 'selected' : '' ?>>Operating Expense</option>
                    <option value="manual" <?= ($filters['source_type'] ?? '') === 'manual' ? 'selected' : '' ?>>Manual</option>
                    <option value="reversal" <?= ($filters['source_type'] ?? '') === 'reversal' ? 'selected' : '' ?>>Reversal</option>
                </select>
                <button type="submit" class="online-action-btn btn-primary" style="height: 34px; padding: 0 14px; border-radius: 999px;">Search</button>
            </form>
            <div style="font-size: 12px; color: #64748b; font-weight: 600;">
                Showing <?= count($entries) ?> of <?= $totalItems ?> journal entries
            </div>
        </div>

        <!-- Journals Data Table -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
            <div style="overflow-x: auto;">
                <table class="prod-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em;">
                            <th style="padding: 12px 16px;">Entry Number</th>
                            <th style="padding: 12px 16px;">Date</th>
                            <th style="padding: 12px 16px;">Source Type</th>
                            <th style="padding: 12px 16px;">Reference</th>
                            <th style="padding: 12px 16px;">Description</th>
                            <th style="padding: 12px 16px; text-align: right;">Total Amount</th>
                            <th style="padding: 12px 16px; text-align: center;">Status</th>
                            <th style="padding: 12px 16px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($entries)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: #64748b; padding: 48px 16px;">
                                    No journal entries recorded matching the current filter.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($entries as $je):
                                $isRev = (int)$je['is_reversed'] === 1;
                            ?>
                                <tr style="border-bottom: 1px solid #f1f5f9; <?= $isRev ? 'opacity: 0.75; background: #fffbeb;' : '' ?>">
                                    <td style="padding: 12px 16px; font-weight: 800; color: #0f172a; font-family: monospace;">
                                        <?= htmlspecialchars($je['entry_number']) ?>
                                    </td>
                                    <td style="padding: 12px 16px; color: #64748b;">
                                        <?= htmlspecialchars($je['entry_date']) ?>
                                    </td>
                                    <td style="padding: 12px 16px;">
                                        <span class="online-tag" style="background: #f1f5f9; color: #334155; text-transform: uppercase;">
                                            <?= htmlspecialchars(str_replace('_', ' ', $je['source_type'])) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px 16px; font-family: monospace; color: #0f172a;">
                                        <?= htmlspecialchars($je['reference_no'] ?? '-') ?>
                                    </td>
                                    <td style="padding: 12px 16px; max-width: 280px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?= htmlspecialchars($je['description']) ?>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: right; font-weight: 800; color: #0f172a;">
                                        LKR <?= number_format((float)$je['total_debit'], 2) ?>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: center;">
                                        <?php if ($isRev): ?>
                                            <span class="online-tag" style="background: #fee2e2; color: #b91c1c;">Reversed</span>
                                        <?php else: ?>
                                            <span class="online-tag" style="background: #dcfce7; color: #15803d;">Posted</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px 16px; text-align: right;">
                                        <div style="display: inline-flex; gap: 4px;">
                                            <button type="button" onclick="toggleJournalLines(<?= (int)$je['id'] ?>)" class="online-action-btn btn-outline" style="padding: 3px 8px; font-size: 11px;">
                                                Lines (<?= count($je['lines'] ?? []) ?>)
                                            </button>
                                            <?php if (!$isRev && $je['source_type'] !== 'reversal'): ?>
                                                <button type="button" onclick="openReverseModal(<?= (int)$je['id'] ?>, '<?= htmlspecialchars($je['entry_number']) ?>')" class="online-action-btn" style="padding: 3px 8px; font-size: 11px; background: #fee2e2; color: #dc2626; border-color: #fca5a5;">
                                                    Reverse
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <!-- Expandable Lines Sub-Table -->
                                <tr id="lines-row-<?= (int)$je['id'] ?>" style="display: none; background: #f8fafc;">
                                    <td colspan="8" style="padding: 12px 24px; border-bottom: 2px solid #e2e8f0;">
                                        <div style="font-weight: 800; color: #475569; font-size: 11px; text-transform: uppercase; margin-bottom: 6px;">
                                            Journal Distribution Lines for <?= htmlspecialchars($je['entry_number']) ?>
                                        </div>
                                        <table style="width: 100%; border-collapse: collapse; font-size: 12px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
                                            <thead>
                                                <tr style="background: #f1f5f9; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">
                                                    <th style="padding: 6px 12px; text-align: left;">Code</th>
                                                    <th style="padding: 6px 12px; text-align: left;">Account Title</th>
                                                    <th style="padding: 6px 12px; text-align: left;">Memo</th>
                                                    <th style="padding: 6px 12px; text-align: right;">Debit (LKR)</th>
                                                    <th style="padding: 6px 12px; text-align: right;">Credit (LKR)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($je['lines'] as $ln): ?>
                                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                                        <td style="padding: 6px 12px; font-family: monospace; font-weight: 700; color: #0f172a;"><?= htmlspecialchars($ln['account_code']) ?></td>
                                                        <td style="padding: 6px 12px; color: #0f172a;"><?= htmlspecialchars($ln['account_name']) ?></td>
                                                        <td style="padding: 6px 12px; color: #64748b; font-size: 11px;"><?= htmlspecialchars($ln['memo'] ?? '-') ?></td>
                                                        <td style="padding: 6px 12px; text-align: right; font-weight: 700; color: #0f172a;"><?= (float)$ln['debit'] > 0 ? number_format((float)$ln['debit'], 2) : '-' ?></td>
                                                        <td style="padding: 6px 12px; text-align: right; font-weight: 700; color: #0f172a;"><?= (float)$ln['credit'] > 0 ? number_format((float)$ln['credit'], 2) : '-' ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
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
                    <div>Page <?= $page ?> of <?= $totalPages ?></div>
                    <div style="display: flex; gap: 6px;">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="?tab=journals&page=<?= $p ?>&search=<?= urlencode($filters['search'] ?? '') ?>&source_type=<?= urlencode($filters['source_type'] ?? '') ?>"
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
    <?php endif; ?>

    <!-- TAB 2: BANK ACCOUNTS & RECONCILIATIONS -->
    <?php if ($tab === 'banks'):
        $selectedBank = $tabData['selectedBank'] ?? null;
        $transactions = $tabData['transactions'] ?? [];
    ?>
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <!-- Bank Accounts Overview Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 14px;">
            <?php foreach ($bankAccounts as $b): ?>
                <div style="background: #ffffff; border: 1px solid <?= ($selectedBank && $selectedBank['id'] == $b['id']) ? '#0f172a' : '#e2e8f0' ?>; border-radius: 14px; padding: 18px 22px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;"><?= htmlspecialchars($b['bank_name']) ?></span>
                        <span class="online-tag" style="background: #dcfce7; color: #15803d; font-size: 10px;">Active</span>
                    </div>
                    <div style="font-size: 15px; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($b['account_name']) ?></div>
                    <div style="font-family: monospace; font-size: 12px; color: #475569;">Acc #: <?= htmlspecialchars($b['account_number']) ?> (<?= htmlspecialchars($b['branch_name'] ?? 'Main') ?>)</div>
                    <div style="margin-top: 6px; border-top: 1px solid #f1f5f9; padding-top: 8px; display: flex; justify-content: space-between; align-items: baseline;">
                        <span style="font-size: 11px; color: #64748b;">Current Book Balance:</span>
                        <span style="font-size: 18px; font-weight: 800; color: #0f172a;">LKR <?= number_format((float)$b['current_balance'], 2) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($selectedBank): ?>
            <!-- Selected Bank Transactions & Reconciliation Panel -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Bank Activity & Statement Reconciliation</h3>
                        <div style="font-size: 12px; color: #64748b;">Review cleared deposits, remittances, payouts, and perform periodic statement reconciliation.</div>
                    </div>
                    <button type="button" onclick="openReconcileModal(<?= (int)$selectedBank['id'] ?>, '<?= htmlspecialchars(addslashes($selectedBank['account_name'])) ?>', <?= (float)$selectedBank['current_balance'] ?>)" class="online-action-btn btn-primary" style="height: 36px; padding: 0 16px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span>Start Bank Reconciliation</span>
                    </button>
                </div>

                <!-- Transactions Table -->
                <div style="overflow-x: auto;">
                    <table class="prod-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">
                                <th style="padding: 10px 14px;">Date</th>
                                <th style="padding: 10px 14px;">Type</th>
                                <th style="padding: 10px 14px;">Reference</th>
                                <th style="padding: 10px 14px;">Description</th>
                                <th style="padding: 10px 14px; text-align: right;">Amount</th>
                                <th style="padding: 10px 14px; text-align: center;">Reconciled</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #64748b; padding: 36px 14px;">
                                        No transactions recorded for this bank account.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $tx):
                                    $isCredit = in_array($tx['transaction_type'], ['deposit', 'transfer_in', 'gateway_settlement', 'cod_remittance', 'interest'], true);
                                ?>
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td style="padding: 10px 14px; color: #64748b;"><?= htmlspecialchars($tx['transaction_date']) ?></td>
                                        <td style="padding: 10px 14px;">
                                            <span class="online-tag" style="background: #f1f5f9; color: #334155; text-transform: uppercase; font-size: 10px;">
                                                <?= htmlspecialchars(str_replace('_', ' ', $tx['transaction_type'])) ?>
                                            </span>
                                        </td>
                                        <td style="padding: 10px 14px; font-family: monospace;"><?= htmlspecialchars($tx['reference_no'] ?? '-') ?></td>
                                        <td style="padding: 10px 14px;"><?= htmlspecialchars($tx['description']) ?></td>
                                        <td style="padding: 10px 14px; text-align: right; font-weight: 800; color: <?= $isCredit ? '#15803d' : '#b91c1c' ?>;">
                                            <?= $isCredit ? '+' : '-' ?> LKR <?= number_format((float)$tx['amount'], 2) ?>
                                        </td>
                                        <td style="padding: 10px 14px; text-align: center;">
                                            <?php if ((int)$tx['is_reconciled'] === 1): ?>
                                                <span class="online-tag" style="background: #dcfce7; color: #15803d; font-size: 10px;">Matched</span>
                                            <?php else: ?>
                                                <span class="online-tag" style="background: #fef3c7; color: #b45309; font-size: 10px;">Uncleared</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- TAB 3: OPERATING EXPENSES -->
    <?php if ($tab === 'expenses'):
        $expRes = $tabData['expensesResult'] ?? [];
        $expenses = $expRes['expenses'] ?? [];
        $expPage = $expRes['page'] ?? 1;
        $expTotalPages = $expRes['total_pages'] ?? 1;
        $expTotalItems = $expRes['total_items'] ?? 0;
    ?>
    <div style="display: flex; flex-direction: column; gap: 14px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Online Store Operating Expenses</h3>
                <div style="font-size: 12px; color: #64748b;">Record delivery packaging, marketing ads, gateway commissions, and software hosting fees.</div>
            </div>
            <button type="button" onclick="openRecordExpenseModal()" class="online-action-btn btn-primary" style="height: 36px; padding: 0 16px;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Record New Expense</span>
            </button>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
            <div style="overflow-x: auto;">
                <table class="prod-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">
                            <th style="padding: 12px 16px;">Expense #</th>
                            <th style="padding: 12px 16px;">Date</th>
                            <th style="padding: 12px 16px;">Category</th>
                            <th style="padding: 12px 16px;">Payee / Vendor</th>
                            <th style="padding: 12px 16px;">Description</th>
                            <th style="padding: 12px 16px;">Payment Method</th>
                            <th style="padding: 12px 16px; text-align: right;">Amount (LKR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($expenses)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #64748b; padding: 48px 16px;">
                                    No operating expenses recorded yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($expenses as $ex): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px 16px; font-weight: 800; color: #0f172a; font-family: monospace;"><?= htmlspecialchars($ex['expense_number']) ?></td>
                                    <td style="padding: 12px 16px; color: #64748b;"><?= htmlspecialchars($ex['expense_date']) ?></td>
                                    <td style="padding: 12px 16px;">
                                        <span class="online-tag" style="background: #eff6ff; color: #1e40af; text-transform: uppercase; font-size: 10px;">
                                            <?= htmlspecialchars(str_replace('_', ' ', $ex['category'])) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px 16px; font-weight: 700; color: #0f172a;"><?= htmlspecialchars($ex['payee']) ?></td>
                                    <td style="padding: 12px 16px;"><?= htmlspecialchars($ex['description']) ?></td>
                                    <td style="padding: 12px 16px; text-transform: capitalize; color: #475569;"><?= htmlspecialchars(str_replace('_', ' ', $ex['payment_method'])) ?></td>
                                    <td style="padding: 12px 16px; text-align: right; font-weight: 800; color: #0f172a;">LKR <?= number_format((float)$ex['amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 4: CLEARING & SETTLEMENTS -->
    <?php if ($tab === 'settlements'): ?>
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 16px;">
            <!-- Gateway Settlement Card -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="font-size: 16px; font-weight: 800; color: #0f172a;">Payment Gateway Settlement</div>
                    <span class="online-tag" style="background: #e0f2fe; color: #0284c7;">IPG / Card / KOKO</span>
                </div>
                <p style="font-size: 13px; color: #64748b; margin: 0; line-height: 1.5;">
                    When PayHere, WebXPay, or KOKO deposits card revenue into the store's commercial bank account, transfer funds from the clearing account (1021/1023) to the bank account (1020), debiting gateway commission fees.
                </p>
                <div style="background: #f8fafc; border-radius: 10px; padding: 12px; font-size: 12px; display: flex; justify-content: space-between;">
                    <span>Current Gateway Clearing Hold:</span>
                    <strong style="color: #0f172a;">LKR <?= number_format((float)($clearingSummary['gateway'] ?? 0), 2) ?></strong>
                </div>
                <button type="button" onclick="openGatewaySettleModal()" class="online-action-btn btn-primary" style="height: 38px; justify-content: center;">
                    Record Gateway Payout Deposit
                </button>
            </div>

            <!-- Courier COD Remittance Card -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 14px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="font-size: 16px; font-weight: 800; color: #0f172a;">Courier COD Remittance</div>
                    <span class="online-tag" style="background: #fef3c7; color: #b45309;">Domex / Koombiyo</span>
                </div>
                <p style="font-size: 13px; color: #64748b; margin: 0; line-height: 1.5;">
                    When courier partners transfer customer cash collections into the store's commercial bank account, record the remittance deposit, relieve Courier COD Clearing (1022), and log courier delivery deductions.
                </p>
                <div style="background: #f8fafc; border-radius: 10px; padding: 12px; font-size: 12px; display: flex; justify-content: space-between;">
                    <span>Current Courier COD Hold:</span>
                    <strong style="color: #0f172a;">LKR <?= number_format((float)($clearingSummary['cod'] ?? 0), 2) ?></strong>
                </div>
                <button type="button" onclick="openCodSettleModal()" class="online-action-btn btn-primary" style="height: 38px; justify-content: center;">
                    Record Courier Remittance
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 5: FINANCIAL STATEMENTS (P&L / TRIAL BALANCE) -->
    <?php if ($tab === 'reports'):
        $tb = $tabData['trialBalance'] ?? [];
        $is = $tabData['incomeStatement'] ?? [];
    ?>
    <div style="display: flex; flex-direction: column; gap: 20px;">
        <!-- Income Statement Summary Card -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
                <div>
                    <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Online Store Income Statement (P&L)</h3>
                    <div style="font-size: 12px; color: #64748b;">Period: <?= htmlspecialchars($is['period_start'] ?? '') ?> to <?= htmlspecialchars($is['period_end'] ?? '') ?></div>
                </div>
                <div style="font-size: 13px; font-weight: 800; color: <?= ((float)($is['net_profit'] ?? 0) >= 0) ? '#15803d' : '#b91c1c' ?>;">
                    Net Profit: LKR <?= number_format((float)($is['net_profit'] ?? 0), 2) ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13px;">
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9;">
                        <span>Gross Merchandise Sales (4010):</span>
                        <strong>LKR <?= number_format((float)($is['gross_sales'] ?? 0), 2) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9;">
                        <span>Delivery Fee Revenue (4020):</span>
                        <strong>LKR <?= number_format((float)($is['delivery_revenue'] ?? 0), 2) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: #b91c1c;">
                        <span>Less: Returns & Allowances (4030):</span>
                        <strong>- LKR <?= number_format((float)($is['sales_returns'] ?? 0), 2) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; font-weight: 800; color: #0f172a; border-bottom: 2px solid #e2e8f0;">
                        <span>Net Online Revenue:</span>
                        <span>LKR <?= number_format((float)($is['net_revenue'] ?? 0), 2) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f1f5f9; color: #475569;">
                        <span>Cost of Goods Sold (COGS 5010):</span>
                        <strong>- LKR <?= number_format((float)($is['cogs'] ?? 0), 2) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; font-size: 15px; font-weight: 800; color: #15803d; background: #f0fdf4; border-radius: 8px; padding: 8px 12px;">
                        <span>Gross Profit:</span>
                        <span>LKR <?= number_format((float)($is['gross_profit'] ?? 0), 2) ?></span>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="font-weight: 800; color: #475569; font-size: 11px; text-transform: uppercase; margin-bottom: 4px;">Operating Expenses Breakdown</div>
                    <?php if (empty($is['operating_expenses'])): ?>
                        <div style="color: #94a3b8; font-size: 12px; padding: 12px 0;">No operating expenses recorded in this period.</div>
                    <?php else: ?>
                        <?php foreach ($is['operating_expenses'] as $oe): ?>
                            <div style="display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px solid #f1f5f9;">
                                <span><?= htmlspecialchars($oe['account_name']) ?>:</span>
                                <strong>LKR <?= number_format((float)$oe['amount'], 2) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; font-weight: 800; border-top: 1px solid #e2e8f0; color: #b91c1c;">
                        <span>Total Operating Expenses:</span>
                        <span>- LKR <?= number_format((float)($is['total_operating_expenses'] ?? 0), 2) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 10px 12px; font-size: 15px; font-weight: 800; color: #ffffff; background: #0f172a; border-radius: 8px;">
                        <span>Net Operating Income:</span>
                        <span>LKR <?= number_format((float)($is['net_profit'] ?? 0), 2) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Trial Balance Card -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: var(--kk-shadow-sm); display: flex; flex-direction: column; gap: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Online Store Trial Balance</h3>
                    <div style="font-size: 12px; color: #64748b;">Verification of double-entry ledger equilibrium as of <?= htmlspecialchars($tb['as_of_date'] ?? date('Y-m-d')) ?>.</div>
                </div>
                <div>
                    <?php if (!empty($tb['is_balanced'])): ?>
                        <span class="online-tag" style="background: #dcfce7; color: #15803d; font-weight: 800;">Balanced (Debit = Credit)</span>
                    <?php else: ?>
                        <span class="online-tag" style="background: #fee2e2; color: #b91c1c; font-weight: 800;">Out of Balance</span>
                    <?php endif; ?>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="prod-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">
                            <th style="padding: 10px 14px;">Account Code</th>
                            <th style="padding: 10px 14px;">Account Title</th>
                            <th style="padding: 10px 14px;">Type</th>
                            <th style="padding: 10px 14px; text-align: right;">Total Debit (LKR)</th>
                            <th style="padding: 10px 14px; text-align: right;">Total Credit (LKR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($tb['accounts'] ?? []) as $tba): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 8px 14px; font-family: monospace; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($tba['account_code']) ?></td>
                                <td style="padding: 8px 14px; font-weight: 600; color: #0f172a;"><?= htmlspecialchars($tba['account_name']) ?></td>
                                <td style="padding: 8px 14px; text-transform: capitalize; color: #64748b; font-size: 11px;"><?= htmlspecialchars($tba['account_type']) ?></td>
                                <td style="padding: 8px 14px; text-align: right; font-family: monospace;"><?= (float)$tba['total_debit'] > 0 ? number_format((float)$tba['total_debit'], 2) : '-' ?></td>
                                <td style="padding: 8px 14px; text-align: right; font-family: monospace;"><?= (float)$tba['total_credit'] > 0 ? number_format((float)$tba['total_credit'], 2) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background: #0f172a; color: #ffffff; font-weight: 800; font-size: 13px;">
                            <td colspan="3" style="padding: 10px 14px; text-transform: uppercase;">Grand Equilibrium Totals:</td>
                            <td style="padding: 10px 14px; text-align: right; font-family: monospace;">LKR <?= number_format((float)($tb['total_debit'] ?? 0), 2) ?></td>
                            <td style="padding: 10px 14px; text-align: right; font-family: monospace;">LKR <?= number_format((float)($tb['total_credit'] ?? 0), 2) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 6: CHART OF ACCOUNTS -->
    <?php if ($tab === 'coa'): ?>
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: var(--kk-shadow-sm);">
        <div style="padding: 18px 22px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Online Store Chart of Accounts</h3>
                <div style="font-size: 12px; color: #64748b;">Autonomous accounts dictionary for digital sales, COGS, clearing, and operating expenses.</div>
            </div>
            <span class="online-tag" style="background: #f1f5f9; color: #334155;">25 System Accounts</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="prod-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">
                        <th style="padding: 10px 16px;">Code</th>
                        <th style="padding: 10px 16px;">Account Name</th>
                        <th style="padding: 10px 16px;">Type</th>
                        <th style="padding: 10px 16px;">Normal Balance</th>
                        <th style="padding: 10px 16px;">Description</th>
                        <th style="padding: 10px 16px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $a): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 10px 16px; font-family: monospace; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($a['account_code']) ?></td>
                            <td style="padding: 10px 16px; font-weight: 700; color: #0f172a;"><?= htmlspecialchars($a['account_name']) ?></td>
                            <td style="padding: 10px 16px;">
                                <span class="online-tag" style="background: #f1f5f9; color: #334155; text-transform: uppercase; font-size: 10px;">
                                    <?= htmlspecialchars($a['account_type']) ?>
                                </span>
                            </td>
                            <td style="padding: 10px 16px; text-transform: uppercase; font-size: 11px; color: #64748b; font-weight: 700;"><?= htmlspecialchars($a['normal_balance']) ?></td>
                            <td style="padding: 10px 16px; color: #64748b;"><?= htmlspecialchars($a['description'] ?? '-') ?></td>
                            <td style="padding: 10px 16px; text-align: center;">
                                <span class="online-tag" style="background: #dcfce7; color: #15803d; font-size: 10px;">Active</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- ======================================================================= -->
<!-- MODALS -->
<!-- ======================================================================= -->

<!-- Modal: New Manual Journal Entry -->
<div id="newJournalModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 720px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 26px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
            <h3 style="font-size: 17px; font-weight: 800; color: #0f172a; margin: 0;">New Online Journal Entry</h3>
            <button type="button" onclick="closeNewJournalModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <form id="newJournalForm" onsubmit="handlePostJournal(event)" style="display: flex; flex-direction: column; gap: 14px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div>
                    <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Entry Date *</label>
                    <input type="date" id="jeDate" required value="<?= date('Y-m-d') ?>" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px; font-weight: 600;">
                </div>
                <div>
                    <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Reference #</label>
                    <input type="text" id="jeRef" placeholder="e.g. ADJ-001 or memo" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px; font-weight: 600;">
                </div>
            </div>

            <div>
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Description *</label>
                <input type="text" id="jeDesc" required placeholder="Reason / explanation for journal entry" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px; font-weight: 600;">
            </div>

            <!-- Dynamic Lines Table -->
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Distribution Lines *</span>
                    <button type="button" onclick="addJournalLineRow()" class="online-action-btn" style="padding: 2px 8px; font-size: 11px; background: #f1f5f9; color: #0f172a;">+ Add Line</button>
                </div>
                <table style="width: 100%; border-collapse: collapse; font-size: 12px;" id="journalLinesTable">
                    <thead>
                        <tr style="background: #f8fafc; color: #64748b; font-size: 10px; font-weight: 800; text-transform: uppercase;">
                            <th style="padding: 6px; text-align: left;">Account</th>
                            <th style="padding: 6px; text-align: right; width: 120px;">Debit (LKR)</th>
                            <th style="padding: 6px; text-align: right; width: 120px;">Credit (LKR)</th>
                            <th style="padding: 6px; text-align: center; width: 36px;"></th>
                        </tr>
                    </thead>
                    <tbody id="journalLinesTbody">
                        <!-- Default 2 lines -->
                    </tbody>
                    <tfoot>
                        <tr style="font-weight: 800; border-top: 2px solid #e2e8f0;">
                            <td style="padding: 8px; text-align: right;">Total:</td>
                            <td style="padding: 8px; text-align: right; font-family: monospace;" id="totalDebitDisplay">0.00</td>
                            <td style="padding: 8px; text-align: right; font-family: monospace;" id="totalCreditDisplay">0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                <div id="journalBalanceAlert" style="margin-top: 6px; font-size: 11.5px; font-weight: 700; color: #dc2626; display: none;">
                    Debits and credits must be equal before posting.
                </div>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 8px;">
                <button type="submit" id="btnPostJournal" class="online-action-btn btn-primary" style="flex: 1; height: 40px;">
                    Post Journal Entry
                </button>
                <button type="button" onclick="closeNewJournalModal()" class="online-action-btn btn-outline" style="height: 40px;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Reverse Journal Entry -->
<div id="reverseJournalModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 480px; width: 100%; padding: 26px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 14px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 16px; font-weight: 800; color: #dc2626; margin: 0;">Reverse Journal Entry</h3>
            <button type="button" onclick="closeReverseModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>
        <p style="font-size: 12.5px; color: #64748b; margin: 0; line-height: 1.5;">
            Controlled double-entry reversal will invert all debit/credit lines. Historical records are preserved.
        </p>
        <form onsubmit="handleConfirmReversal(event)" style="display: flex; flex-direction: column; gap: 12px;">
            <input type="hidden" id="revEntryId" value="">
            <div>
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; color: #475569;">Mandatory Reversal Reason *</label>
                <textarea id="revReason" required rows="2" placeholder="e.g. Incorrect ledger distribution, duplicated batch entry" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px;"></textarea>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" id="btnConfirmRev" class="online-action-btn" style="flex: 1; height: 38px; background: #dc2626; color: #ffffff; border-color: #dc2626;">Confirm Reversal</button>
                <button type="button" onclick="closeReverseModal()" class="online-action-btn btn-outline" style="height: 38px;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Record Expense -->
<div id="newExpenseModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 520px; width: 100%; padding: 26px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 14px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Record Online Store Expense</h3>
            <button type="button" onclick="closeRecordExpenseModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>
        <form onsubmit="handleRecordExpense(event)" style="display: flex; flex-direction: column; gap: 12px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Expense Date *</label>
                    <input type="date" id="expDate" required value="<?= date('Y-m-d') ?>" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
                </div>
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Category *</label>
                    <select id="expCategory" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; font-weight: 600;">
                        <option value="packaging">Packaging & Supplies (5110)</option>
                        <option value="courier_fee">Courier Freight Charges (5120)</option>
                        <option value="gateway_fee">Gateway & Processing Fees (5130)</option>
                        <option value="marketing_ads">Digital Marketing & Ads (5140)</option>
                        <option value="hosting_software">Hosting & Infrastructure (5150)</option>
                        <option value="admin_general">General & Administrative (5160)</option>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Payee / Vendor *</label>
                    <input type="text" id="expPayee" required placeholder="e.g. PrintHouse LK, Meta Ads" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
                </div>
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Amount (LKR) *</label>
                    <input type="number" id="expAmount" step="0.01" min="0.01" required placeholder="0.00" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; font-weight: 800;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Paid Via *</label>
                    <select id="expMethod" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; font-weight: 600;">
                        <option value="bank_transfer">Bank Transfer (1020)</option>
                        <option value="card">Company Debit/Credit Card (1020)</option>
                        <option value="cash">Online Petty Cash / Safe (1010)</option>
                        <option value="cod_deduction">Courier COD Deduction (1022)</option>
                    </select>
                </div>
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Bank Account (if bank/card)</label>
                    <select id="expBankId" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
                        <?php foreach ($bankAccounts as $b): ?>
                            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['bank_name']) ?> (<?= htmlspecialchars($b['account_number']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Description *</label>
                <input type="text" id="expDesc" required placeholder="What was purchased / invoice details" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
            </div>

            <div style="display: flex; gap: 8px; margin-top: 4px;">
                <button type="submit" id="btnSaveExpense" class="online-action-btn btn-primary" style="flex: 1; height: 38px;">Record & Post Expense</button>
                <button type="button" onclick="closeRecordExpenseModal()" class="online-action-btn btn-outline" style="height: 38px;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Gateway Settlement -->
<div id="gatewaySettleModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 500px; width: 100%; padding: 26px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 14px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Settle Gateway Payout</h3>
            <button type="button" onclick="closeGatewaySettleModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>
        <form onsubmit="handleSettleGateway(event)" style="display: flex; flex-direction: column; gap: 12px;">
            <div>
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Deposit Bank Account *</label>
                <select id="gwBankId" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
                    <?php foreach ($bankAccounts as $b): ?>
                        <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['bank_name']) ?> (<?= htmlspecialchars($b['account_number']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Gross Card Sales *</label>
                    <input type="number" id="gwGross" step="0.01" min="0.01" required placeholder="0.00" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; font-weight: 800;">
                </div>
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Gateway Fee (MDR)</label>
                    <input type="number" id="gwFee" step="0.01" min="0.00" value="0.00" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
                </div>
            </div>
            <div>
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Gateway Payout Reference # *</label>
                <input type="text" id="gwRef" required placeholder="e.g. PAYHERE-BATCH-9941" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="online-action-btn btn-primary" style="flex: 1; height: 38px;">Post Settlement</button>
                <button type="button" onclick="closeGatewaySettleModal()" class="online-action-btn btn-outline" style="height: 38px;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: COD Remittance -->
<div id="codSettleModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 500px; width: 100%; padding: 26px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 14px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Record Courier COD Remittance</h3>
            <button type="button" onclick="closeCodSettleModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>
        <form onsubmit="handleSettleCod(event)" style="display: flex; flex-direction: column; gap: 12px;">
            <div>
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Deposit Bank Account *</label>
                <select id="codBankId" required style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
                    <?php foreach ($bankAccounts as $b): ?>
                        <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['bank_name']) ?> (<?= htmlspecialchars($b['account_number']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Gross Cash Remitted *</label>
                    <input type="number" id="codGross" step="0.01" min="0.01" required placeholder="0.00" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; font-weight: 800;">
                </div>
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Courier Fee Deducted</label>
                    <input type="number" id="codFee" step="0.01" min="0.00" value="0.00" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
                </div>
            </div>
            <div>
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Courier Deposit Slip / Ref # *</label>
                <input type="text" id="codRef" required placeholder="e.g. DOMEX-REMIT-00812" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" class="online-action-btn btn-primary" style="flex: 1; height: 38px;">Confirm Remittance</button>
                <button type="button" onclick="closeCodSettleModal()" class="online-action-btn btn-outline" style="height: 38px;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Bank Statement Reconciliation -->
<div id="bankReconcileModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 1060; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 20px; max-width: 680px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 26px; box-shadow: var(--kk-shadow-lg); display: flex; flex-direction: column; gap: 14px;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Bank Statement Reconciliation</h3>
                <div style="font-size: 12px; color: #64748b;" id="recBankTitle">Bank Account</div>
            </div>
            <button type="button" onclick="closeReconcileModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
        </div>

        <form onsubmit="handleConfirmReconciliation(event)" style="display: flex; flex-direction: column; gap: 12px;">
            <input type="hidden" id="recBankId" value="">
            <input type="hidden" id="recGlBalance" value="0.00">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Statement Ending Date *</label>
                    <input type="date" id="recStatementDate" required value="<?= date('Y-m-d') ?>" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
                </div>
                <div>
                    <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Statement Ending Balance (LKR) *</label>
                    <input type="number" id="recStatementEndBal" step="0.01" required oninput="calcReconcileDifference()" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; font-weight: 800;">
                </div>
            </div>

            <!-- Reconciliation Diff Box -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; font-size: 12px;">
                <div>
                    <span style="color: #64748b; font-size: 11px;">Current Book Balance:</span>
                    <div style="font-weight: 800; color: #0f172a;" id="recBookBalDisplay">LKR 0.00</div>
                </div>
                <div>
                    <span style="color: #64748b; font-size: 11px;">Statement Balance:</span>
                    <div style="font-weight: 800; color: #0f172a;" id="recStatementBalDisplay">LKR 0.00</div>
                </div>
                <div>
                    <span style="color: #64748b; font-size: 11px;">Discrepancy:</span>
                    <div style="font-weight: 800;" id="recDiffDisplay">LKR 0.00</div>
                </div>
            </div>

            <!-- Uncleared Transactions Checkbox List -->
            <div>
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569; margin-bottom: 4px; display: block;">Select Cleared Transactions on Bank Statement</label>
                <div id="recUnclearedTxContainer" style="max-height: 200px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px; display: flex; flex-direction: column; gap: 4px; font-size: 12px;">
                    <!-- Injected via JS -->
                </div>
            </div>

            <div>
                <label style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #475569;">Reconciliation Notes / Memo</label>
                <input type="text" id="recNotes" placeholder="e.g. Month-end statement verified against Commercial Bank e-statement" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px;">
            </div>

            <div style="display: flex; gap: 8px; margin-top: 4px;">
                <button type="submit" id="btnConfirmRec" class="online-action-btn btn-primary" style="flex: 1; height: 38px;">Complete & Finalize Reconciliation</button>
                <button type="button" onclick="closeReconcileModal()" class="online-action-btn btn-outline" style="height: 38px;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
const COA_ACCOUNTS = <?= json_encode($accounts) ?>;

function toggleJournalLines(id) {
    const row = document.getElementById('lines-row-' + id);
    if (!row) return;
    row.style.display = (row.style.display === 'none' || row.style.display === '') ? 'table-row' : 'none';
}

function openReverseModal(id, entryNum) {
    document.getElementById('revEntryId').value = id;
    document.getElementById('revReason').value = '';
    document.getElementById('reverseJournalModal').style.display = 'flex';
}

function closeReverseModal() {
    document.getElementById('reverseJournalModal').style.display = 'none';
}

async function handleConfirmReversal(e) {
    e.preventDefault();
    const id = document.getElementById('revEntryId').value;
    const reason = document.getElementById('revReason').value.trim();
    if (!reason) {
        alert('Mandatory reversal reason must be provided.');
        return;
    }

    const btn = document.getElementById('btnConfirmRev');
    btn.disabled = true;
    btn.textContent = 'Reversing...';

    try {
        const resp = await fetch('api/online_accounting_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ action: 'reverse_journal', entry_id: id, reason: reason, csrf_token: CSRF_TOKEN })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Journal entry reversed successfully.');
            location.reload();
        } else {
            alert(res.message || 'Failed to reverse entry.');
            btn.disabled = false;
            btn.textContent = 'Confirm Reversal';
        }
    } catch (e) {
        alert('Network error while reversing entry.');
        btn.disabled = false;
        btn.textContent = 'Confirm Reversal';
    }
}

// -----------------------------------------------------------------------------
// NEW JOURNAL ENTRY MODAL LOGIC
// -----------------------------------------------------------------------------
function openNewJournalModal() {
    document.getElementById('jeDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('jeRef').value = '';
    document.getElementById('jeDesc').value = '';
    const tbody = document.getElementById('journalLinesTbody');
    tbody.innerHTML = '';
    addJournalLineRow();
    addJournalLineRow();
    updateJournalTotals();
    document.getElementById('newJournalModal').style.display = 'flex';
}

function closeNewJournalModal() {
    document.getElementById('newJournalModal').style.display = 'none';
}

function addJournalLineRow() {
    const tbody = document.getElementById('journalLinesTbody');
    const tr = document.createElement('tr');
    tr.style.borderBottom = '1px solid #f1f5f9';

    let options = '<option value="">-- Select Account --</option>';
    COA_ACCOUNTS.forEach(a => {
        options += `<option value="${a.account_code}">${a.account_code} - ${a.account_name}</option>`;
    });

    tr.innerHTML = `
        <td style="padding: 4px;">
            <select class="je-line-code" required style="width: 100%; padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 11.5px; font-weight: 600;">
                ${options}
            </select>
        </td>
        <td style="padding: 4px;">
            <input type="number" class="je-line-debit" step="0.01" min="0" placeholder="0.00" oninput="handleDebitInput(this)" style="width: 100%; text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; font-family: monospace;">
        </td>
        <td style="padding: 4px;">
            <input type="number" class="je-line-credit" step="0.01" min="0" placeholder="0.00" oninput="handleCreditInput(this)" style="width: 100%; text-align: right; padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; font-family: monospace;">
        </td>
        <td style="padding: 4px; text-align: center;">
            <button type="button" onclick="this.closest('tr').remove(); updateJournalTotals();" style="background: none; border: none; color: #dc2626; font-size: 16px; cursor: pointer;">&times;</button>
        </td>
    `;
    tbody.appendChild(tr);
}

function handleDebitInput(input) {
    if (parseFloat(input.value) > 0) {
        input.closest('tr').querySelector('.je-line-credit').value = '';
    }
    updateJournalTotals();
}

function handleCreditInput(input) {
    if (parseFloat(input.value) > 0) {
        input.closest('tr').querySelector('.je-line-debit').value = '';
    }
    updateJournalTotals();
}

function updateJournalTotals() {
    let totDeb = 0.00;
    let totCred = 0.00;

    document.querySelectorAll('.je-line-debit').forEach(inp => {
        totDeb += parseFloat(inp.value) || 0.00;
    });
    document.querySelectorAll('.je-line-credit').forEach(inp => {
        totCred += parseFloat(inp.value) || 0.00;
    });

    document.getElementById('totalDebitDisplay').textContent = totDeb.toFixed(2);
    document.getElementById('totalCreditDisplay').textContent = totCred.toFixed(2);

    const alertEl = document.getElementById('journalBalanceAlert');
    const btn = document.getElementById('btnPostJournal');

    if (Math.abs(totDeb - totCred) > 0.001 || totDeb === 0) {
        alertEl.style.display = 'block';
        btn.disabled = true;
    } else {
        alertEl.style.display = 'none';
        btn.disabled = false;
    }
}

async function handlePostJournal(e) {
    e.preventDefault();
    const date = document.getElementById('jeDate').value;
    const ref = document.getElementById('jeRef').value.trim();
    const desc = document.getElementById('jeDesc').value.trim();

    const lines = [];
    document.querySelectorAll('#journalLinesTbody tr').forEach(tr => {
        const code = tr.querySelector('.je-line-code').value;
        const deb = parseFloat(tr.querySelector('.je-line-debit').value) || 0.00;
        const cred = parseFloat(tr.querySelector('.je-line-credit').value) || 0.00;
        if (code && (deb > 0 || cred > 0)) {
            lines.push({ account_code: code, debit: deb, credit: cred });
        }
    });

    if (lines.length < 2) {
        alert('At least 2 valid lines with accounts and amounts are required.');
        return;
    }

    const btn = document.getElementById('btnPostJournal');
    btn.disabled = true;
    btn.textContent = 'Posting...';

    try {
        const resp = await fetch('api/online_accounting_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'create_journal',
                entry_date: date,
                reference_no: ref,
                description: desc,
                lines: lines,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Journal posted.');
            location.reload();
        } else {
            alert(res.message || 'Failed to post journal.');
            btn.disabled = false;
            btn.textContent = 'Post Journal Entry';
        }
    } catch (e) {
        alert('Network error while posting journal.');
        btn.disabled = false;
        btn.textContent = 'Post Journal Entry';
    }
}

// -----------------------------------------------------------------------------
// RECORD EXPENSE MODAL LOGIC
// -----------------------------------------------------------------------------
function openRecordExpenseModal() {
    document.getElementById('newExpenseModal').style.display = 'flex';
}
function closeRecordExpenseModal() {
    document.getElementById('newExpenseModal').style.display = 'none';
}

async function handleRecordExpense(e) {
    e.preventDefault();
    const data = {
        action: 'record_expense',
        expense_date: document.getElementById('expDate').value,
        category: document.getElementById('expCategory').value,
        payee: document.getElementById('expPayee').value.trim(),
        amount: parseFloat(document.getElementById('expAmount').value),
        payment_method: document.getElementById('expMethod').value,
        bank_account_id: document.getElementById('expBankId').value,
        description: document.getElementById('expDesc').value.trim(),
        csrf_token: CSRF_TOKEN
    };

    const btn = document.getElementById('btnSaveExpense');
    btn.disabled = true;
    btn.textContent = 'Recording...';

    try {
        const resp = await fetch('api/online_accounting_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify(data)
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Expense recorded.');
            location.reload();
        } else {
            alert(res.message || 'Failed to record expense.');
            btn.disabled = false;
            btn.textContent = 'Record & Post Expense';
        }
    } catch (e) {
        alert('Network error.');
        btn.disabled = false;
        btn.textContent = 'Record & Post Expense';
    }
}

// -----------------------------------------------------------------------------
// SETTLEMENT MODALS LOGIC
// -----------------------------------------------------------------------------
function openGatewaySettleModal() {
    document.getElementById('gatewaySettleModal').style.display = 'flex';
}
function closeGatewaySettleModal() {
    document.getElementById('gatewaySettleModal').style.display = 'none';
}

async function handleSettleGateway(e) {
    e.preventDefault();
    const bankId = document.getElementById('gwBankId').value;
    const gross = parseFloat(document.getElementById('gwGross').value);
    const fee = parseFloat(document.getElementById('gwFee').value) || 0.00;
    const ref = document.getElementById('gwRef').value.trim();

    try {
        const resp = await fetch('api/online_accounting_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'settle_gateway',
                bank_account_id: bankId,
                gross_amount: gross,
                fee_amount: fee,
                reference_no: ref,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert('Gateway settlement posted successfully.');
            location.reload();
        } else {
            alert(res.message || 'Failed to post settlement.');
        }
    } catch (e) {
        alert('Network error.');
    }
}

function openCodSettleModal() {
    document.getElementById('codSettleModal').style.display = 'flex';
}
function closeCodSettleModal() {
    document.getElementById('codSettleModal').style.display = 'none';
}

async function handleSettleCod(e) {
    e.preventDefault();
    const bankId = document.getElementById('codBankId').value;
    const gross = parseFloat(document.getElementById('codGross').value);
    const fee = parseFloat(document.getElementById('codFee').value) || 0.00;
    const ref = document.getElementById('codRef').value.trim();

    try {
        const resp = await fetch('api/online_accounting_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'settle_cod',
                bank_account_id: bankId,
                gross_amount: gross,
                courier_fee: fee,
                reference_no: ref,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert('Courier COD remittance confirmed successfully.');
            location.reload();
        } else {
            alert(res.message || 'Failed to record remittance.');
        }
    } catch (e) {
        alert('Network error.');
    }
}

// -----------------------------------------------------------------------------
// BANK RECONCILIATION MODAL LOGIC
// -----------------------------------------------------------------------------
async function openReconcileModal(bankId, bankTitle, currentBal) {
    document.getElementById('recBankId').value = bankId;
    document.getElementById('recBankTitle').textContent = bankTitle;
    document.getElementById('recGlBalance').value = currentBal.toFixed(2);
    document.getElementById('recBookBalDisplay').textContent = 'LKR ' + currentBal.toFixed(2);
    document.getElementById('recStatementEndBal').value = currentBal.toFixed(2);
    document.getElementById('recStatementBalDisplay').textContent = 'LKR ' + currentBal.toFixed(2);
    document.getElementById('recDiffDisplay').textContent = 'LKR 0.00';
    document.getElementById('recDiffDisplay').style.color = '#15803d';

    const container = document.getElementById('recUnclearedTxContainer');
    container.innerHTML = '<div style="color: #64748b; padding: 8px;">Loading transactions...</div>';
    document.getElementById('bankReconcileModal').style.display = 'flex';

    try {
        const resp = await fetch('api/online_accounting_api.php?action=get_bank_transactions&bank_account_id=' + bankId + '&unreconciled_only=1');
        const res = await resp.json();
        if (res.success && res.transactions) {
            if (res.transactions.length === 0) {
                container.innerHTML = '<div style="color: #15803d; padding: 8px;">All transactions for this bank account are already reconciled!</div>';
            } else {
                container.innerHTML = res.transactions.map(t => `
                    <label style="display: flex; align-items: center; justify-content: space-between; padding: 4px; border-bottom: 1px solid #f1f5f9; cursor: pointer;">
                        <span style="display: flex; align-items: center; gap: 6px;">
                            <input type="checkbox" class="rec-tx-checkbox" value="${t.id}" checked>
                            <span>${t.transaction_date} • [${t.transaction_type}] ${t.description}</span>
                        </span>
                        <strong>LKR ${parseFloat(t.amount).toFixed(2)}</strong>
                    </label>
                `).join('');
            }
        }
    } catch (e) {
        container.innerHTML = '<div style="color: #dc2626; padding: 8px;">Failed to load transactions.</div>';
    }
}

function closeReconcileModal() {
    document.getElementById('bankReconcileModal').style.display = 'none';
}

function calcReconcileDifference() {
    const glBal = parseFloat(document.getElementById('recGlBalance').value) || 0.00;
    const stmtBal = parseFloat(document.getElementById('recStatementEndBal').value) || 0.00;
    const diff = (stmtBal - glBal);

    document.getElementById('recStatementBalDisplay').textContent = 'LKR ' + stmtBal.toFixed(2);
    const diffEl = document.getElementById('recDiffDisplay');
    diffEl.textContent = 'LKR ' + diff.toFixed(2);

    if (Math.abs(diff) < 0.01) {
        diffEl.style.color = '#15803d';
    } else {
        diffEl.style.color = '#dc2626';
    }
}

async function handleConfirmReconciliation(e) {
    e.preventDefault();
    const bankId = document.getElementById('recBankId').value;
    const sDate = document.getElementById('recStatementDate').value;
    const endBal = parseFloat(document.getElementById('recStatementEndBal').value) || 0.00;
    const notes = document.getElementById('recNotes').value.trim();

    const txIds = [];
    document.querySelectorAll('.rec-tx-checkbox:checked').forEach(cb => {
        txIds.push(parseInt(cb.value));
    });

    const btn = document.getElementById('btnConfirmRec');
    btn.disabled = true;
    btn.textContent = 'Reconciling...';

    try {
        const resp = await fetch('api/online_accounting_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                action: 'reconcile_bank',
                bank_account_id: bankId,
                statement_date: sDate,
                statement_ending_balance: endBal,
                cleared_transaction_ids: txIds,
                notes: notes,
                csrf_token: CSRF_TOKEN
            })
        });
        const res = await resp.json();
        if (res.success) {
            alert(res.message || 'Bank reconciliation completed.');
            location.reload();
        } else {
            alert(res.message || 'Failed to complete reconciliation.');
            btn.disabled = false;
            btn.textContent = 'Complete & Finalize Reconciliation';
        }
    } catch (e) {
        alert('Network error.');
        btn.disabled = false;
        btn.textContent = 'Complete & Finalize Reconciliation';
    }
}
</script>
