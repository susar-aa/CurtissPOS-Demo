<?php
/**
 * Curtiss POS - Stage 09 Automated CLI Test Suite
 * Online Store Chart of Accounts, Journals, Reconciliations & Dedicated Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineAccounting.php';
require_once __DIR__ . '/../core/OnlineCatalog.php';
require_once __DIR__ . '/../core/OnlineOrder.php';
require_once __DIR__ . '/../core/Audit.php';

echo "============================================================\n";
echo " STAGE 09: ONLINE STORE ACCOUNTING & DASHBOARD TEST SUITE\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();
$testsPassed = 0;
$testsFailed = 0;

function assertTest(bool $condition, string $message): void {
    global $testsPassed, $testsFailed;
    if ($condition) {
        echo "  [PASS] {$message}\n";
        $testsPassed++;
    } else {
        echo "  [FAIL] {$message}\n";
        $testsFailed++;
    }
}

// Track synthetic IDs for clean teardown
$cleanupJournalIds = [];
$cleanupBankTxIds = [];
$cleanupExpenseIds = [];
$cleanupReconIds = [];
$cleanupOrderIds = [];
$cleanupProductIds = [];

// Record physical POS baseline counts to verify strict zero-mutation isolation
$initialPhysicalSalesCount = (int)$db->query("SELECT COUNT(*) FROM `sales`")->fetchColumn();
$initialPhysicalJournals = (int)$db->query("SELECT COUNT(*) FROM `journal_entries`")->fetchColumn();
$initialPhysicalJournalLines = (int)$db->query("SELECT COUNT(*) FROM `journal_lines`")->fetchColumn();
$initialPhysicalInvCount = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
$initialPhysicalLotsCount = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

try {
    // -----------------------------------------------------------------
    // 1. Schema & Migration Verification
    // -----------------------------------------------------------------
    echo "--- 1. Schema & Migration Verification ---\n";

    $requiredTables = [
        'online_coa',
        'online_bank_accounts',
        'online_journal_entries',
        'online_journal_lines',
        'online_bank_transactions',
        'online_bank_reconciliations',
        'online_expenses'
    ];

    foreach ($requiredTables as $tbl) {
        $stmt = $db->query("SHOW TABLES LIKE '{$tbl}'");
        assertTest($stmt->rowCount() === 1, "'{$tbl}' table exists in database");
    }

    // Verify key columns in online_coa
    $coaCols = $db->query("SHOW COLUMNS FROM `online_coa`")->fetchAll(PDO::FETCH_COLUMN);
    $reqCoaCols = ['id', 'account_code', 'account_name', 'account_type', 'normal_balance', 'status'];
    assertTest(count(array_intersect($reqCoaCols, $coaCols)) === count($reqCoaCols), "'online_coa' contains all required GL columns");

    // Verify key columns in online_journal_entries
    $jeCols = $db->query("SHOW COLUMNS FROM `online_journal_entries`")->fetchAll(PDO::FETCH_COLUMN);
    $reqJeCols = ['id', 'entry_number', 'entry_date', 'source_type', 'reference_no', 'description', 'total_debit', 'total_credit', 'is_reversed', 'reversal_entry_id'];
    assertTest(count(array_intersect($reqJeCols, $jeCols)) === count($reqJeCols), "'online_journal_entries' contains all audit and reversal columns");

    // Verify key columns in online_journal_lines
    $jlCols = $db->query("SHOW COLUMNS FROM `online_journal_lines`")->fetchAll(PDO::FETCH_COLUMN);
    $reqJlCols = ['id', 'journal_entry_id', 'account_id', 'debit', 'credit', 'memo'];
    assertTest(count(array_intersect($reqJlCols, $jlCols)) === count($reqJlCols), "'online_journal_lines' contains double-entry line columns");

    // Verify seeded accounts in online_coa
    $seededCount = (int)$db->query("SELECT COUNT(*) FROM `online_coa`")->fetchColumn();
    assertTest($seededCount >= 20, "Online Chart of Accounts seeded with >= 20 default accounts (found {$seededCount})");

    $clearing1021 = OnlineAccounting::getAccountByCode('1021');
    assertTest($clearing1021 !== null && $clearing1021['account_name'] === 'Payment Gateway Clearing (Card / IPG)', "Account 1021 (Gateway Clearing) exists");

    $clearing1022 = OnlineAccounting::getAccountByCode('1022');
    assertTest($clearing1022 !== null && $clearing1022['account_name'] === 'Courier COD Clearing', "Account 1022 (COD Clearing) exists");

    $sales4010 = OnlineAccounting::getAccountByCode('4010');
    assertTest($sales4010 !== null && $sales4010['account_type'] === 'revenue', "Account 4010 (Online Sales Revenue) exists");

    $cogs5010 = OnlineAccounting::getAccountByCode('5010');
    assertTest($cogs5010 !== null && $cogs5010['account_type'] === 'expense', "Account 5010 (Cost of Goods Sold) exists");

    // Verify seeded online bank account
    $bankAccounts = OnlineAccounting::getBankAccounts();
    assertTest(!empty($bankAccounts), "At least one active online operational bank account exists");
    $primaryBank = $bankAccounts[0];
    $primaryBankId = (int)$primaryBank['id'];
    $initialBankBalance = (float)$primaryBank['current_balance'];

    // -----------------------------------------------------------------
    // 2. Double-Entry Validation Engine
    // -----------------------------------------------------------------
    echo "\n--- 2. Balanced Double-Entry Engine ---\n";

    // Unbalanced entry must fail
    $unbalancedRes = OnlineAccounting::createJournalEntry([
        'entry_date'  => date('Y-m-d'),
        'description' => 'Unbalanced Test Journal'
    ], [
        ['account_code' => '1020', 'debit' => 1000.00, 'credit' => 0.00],
        ['account_code' => '4010', 'debit' => 0.00, 'credit' => 950.00] // Off by 50
    ], 'TestRunner');

    assertTest($unbalancedRes['success'] === false, "Unbalanced journal entry rejected with validation error");

    // Balanced entry must succeed
    $balancedRes = OnlineAccounting::createJournalEntry([
        'entry_date'  => date('Y-m-d'),
        'source_type' => 'manual',
        'reference_no'=> 'TEST-JE-01',
        'description' => 'Test Balanced Initial Entry'
    ], [
        ['account_code' => '1020', 'debit' => 1500.00, 'credit' => 0.00, 'memo' => 'Test Debit'],
        ['account_code' => '4010', 'debit' => 0.00, 'credit' => 1500.00, 'memo' => 'Test Credit']
    ], 'TestRunner');

    assertTest($balancedRes['success'] === true && !empty($balancedRes['journal_id']), "Balanced journal entry posted successfully (ID: {$balancedRes['journal_id']}, No: {$balancedRes['entry_number']})");
    $cleanupJournalIds[] = (int)$balancedRes['journal_id'];

    // Verify journal lines in database
    $jlLines = $db->query("SELECT * FROM `online_journal_lines` WHERE `journal_entry_id` = {$balancedRes['journal_id']}")->fetchAll(PDO::FETCH_ASSOC);
    assertTest(count($jlLines) === 2, "Created exactly 2 balanced journal lines");
    $sumDeb = array_sum(array_column($jlLines, 'debit'));
    $sumCred = array_sum(array_column($jlLines, 'credit'));
    assertTest(abs($sumDeb - 1500.00) < 0.01 && abs($sumCred - 1500.00) < 0.01, "Journal debits ({$sumDeb}) match credits ({$sumCred}) perfectly");

    // -----------------------------------------------------------------
    // 3. Controlled Journal Reversal Engine
    // -----------------------------------------------------------------
    echo "\n--- 3. Controlled Journal Reversal Engine ---\n";

    $revRes = OnlineAccounting::reverseJournalEntry((int)$balancedRes['journal_id'], 'Correction of test entry', 'TestRunner');
    assertTest($revRes['success'] === true && !empty($revRes['reversal_entry_id']), "Journal entry reversed successfully (Reversal ID: {$revRes['reversal_entry_id']})");
    $cleanupJournalIds[] = (int)$revRes['reversal_entry_id'];

    // Verify original entry marked reversed
    $origEntry = OnlineAccounting::getJournalEntry((int)$balancedRes['journal_id']);
    assertTest((int)$origEntry['is_reversed'] === 1 && (int)$origEntry['reversal_entry_id'] === (int)$revRes['reversal_entry_id'], "Original journal entry flagged as reversed and linked to reversal entry");

    // Verify reversal entry lines are inverted
    $revEntry = OnlineAccounting::getJournalEntry((int)$revRes['reversal_entry_id']);
    assertTest(count($revEntry['lines']) === 2, "Reversal entry contains exactly 2 offsetting lines");

    $revLine1 = $revEntry['lines'][0];
    $revLine2 = $revEntry['lines'][1];
    assertTest((float)$revLine1['credit'] === 1500.00 && (float)$revLine2['debit'] === 1500.00, "Reversal lines inverted debits and credits accurately");

    // Verify zero hard deletions
    $totalJeCount = (int)$db->query("SELECT COUNT(*) FROM `online_journal_entries` WHERE `id` IN ({$balancedRes['journal_id']}, {$revRes['reversal_entry_id']})")->fetchColumn();
    assertTest($totalJeCount === 2, "Both original and reversal journal entries preserved in database (zero hard deletes)");

    // -----------------------------------------------------------------
    // 4. Order Sale & COGS Accounting Integration
    // -----------------------------------------------------------------
    echo "\n--- 4. Order Sale & COGS Accounting Integration ---\n";

    // Create synthetic online customer and order
    $testPhone = '0779998888';
    $custCode = 'CUST-S09-' . time();
    $custStmt = $db->prepare("INSERT INTO `customers` (`customer_code`, `name`, `phone`, `created_at`) VALUES (:code, 'Stage09 Accounting Customer', :phone, NOW())");
    $custStmt->execute([':code' => $custCode, ':phone' => $testPhone]);
    $testCustomerId = (int)$db->lastInsertId();

    // Clean up any lingering synthetic orders from prior runs
    $db->exec("DELETE FROM `online_orders` WHERE `order_number` LIKE 'ORD-S09-ACC-%'");

    $testOrderNum = 'ORD-S09-ACC-' . time() . '-' . rand(100, 999);
    $orderStmt = $db->prepare("
        INSERT INTO `online_orders` (
            `order_number`, `customer_id`, `customer_name`, `customer_phone`,
            `delivery_address`, `district`, `city`,
            `payment_method`, `payment_status`, `order_status`,
            `subtotal`, `delivery_fee`, `discount_amount`, `total_amount`,
            `created_at`
        ) VALUES (
            :onum, :cid, 'Accounting Customer', :phone,
            '123 Main St', 'Colombo', 'Colombo',
            'card', 'paid', 'processing',
            5000.00, 450.00, 0.00, 5450.00,
            NOW()
        )
    ");
    $orderStmt->execute([':onum' => $testOrderNum, ':cid' => $testCustomerId, ':phone' => $testPhone]);
    $testOrderId = (int)$db->lastInsertId();
    $cleanupOrderIds[] = $testOrderId;

    // Post Order Sale
    $salePostRes = OnlineAccounting::postOrderSale($testOrderId, 'TestRunner');
    assertTest($salePostRes['success'] === true && !empty($salePostRes['journal_id']), "Online order sale posted to GL (Journal ID: {$salePostRes['journal_id']})");
    $cleanupJournalIds[] = (int)$salePostRes['journal_id'];

    // Verify GL lines: Debit 1021 (Gateway Clearing) 5450, Credit 4010 (Sales) 5000, Credit 4020 (Delivery) 450
    $saleJe = OnlineAccounting::getJournalEntry((int)$salePostRes['journal_id']);
    assertTest(count($saleJe['lines']) === 3, "Order sale produced exactly 3 GL lines (Debit Clearing, Credit Sales, Credit Delivery)");

    // Test duplicate prevention: calling postOrderSale again should return already posted notice
    $dupSalePostRes = OnlineAccounting::postOrderSale($testOrderId, 'TestRunner');
    assertTest($dupSalePostRes['success'] === true && !empty($dupSalePostRes['already_posted']), "Duplicate order sale posting prevented cleanly");

    // Post Order COGS
    $cogsPostRes = OnlineAccounting::postOrderCogs($testOrderId, 3200.00, 'TestRunner');
    assertTest($cogsPostRes['success'] === true && !empty($cogsPostRes['journal_id']), "Online order COGS posted to GL (Journal ID: {$cogsPostRes['journal_id']})");
    $cleanupJournalIds[] = (int)$cogsPostRes['journal_id'];

    $cogsJe = OnlineAccounting::getJournalEntry((int)$cogsPostRes['journal_id']);
    assertTest(count($cogsJe['lines']) === 2, "COGS entry produced balanced 2 lines (Debit 5010 COGS, Credit 1050 Inventory Asset)");

    // Duplicate COGS prevention
    $dupCogsPostRes = OnlineAccounting::postOrderCogs($testOrderId, 3200.00, 'TestRunner');
    assertTest($dupCogsPostRes['success'] === true && !empty($dupCogsPostRes['already_posted']), "Duplicate COGS posting prevented cleanly");

    // -----------------------------------------------------------------
    // 5. Payment Gateway Settlement Workflow
    // -----------------------------------------------------------------
    echo "\n--- 5. Payment Gateway Settlement Workflow ---\n";

    $bankBeforeSettle = OnlineAccounting::getBankAccount($primaryBankId);
    $balBefore = (float)$bankBeforeSettle['current_balance'];

    $settleGross = 5450.00;
    $settleFee = 163.50; // 3% fee
    $settleNet = 5286.50;

    $settleRes = OnlineAccounting::postGatewaySettlement($primaryBankId, '1021', $settleGross, $settleFee, 'PG-SETTLE-001', 'TestRunner');
    assertTest($settleRes['success'] === true && !empty($settleRes['journal_id']), "Payment gateway settlement posted (Journal ID: {$settleRes['journal_id']})");
    $cleanupJournalIds[] = (int)$settleRes['journal_id'];

    // Verify bank balance updated
    $bankAfterSettle = OnlineAccounting::getBankAccount($primaryBankId);
    $balAfter = (float)$bankAfterSettle['current_balance'];
    assertTest(abs($balAfter - ($balBefore + $settleNet)) < 0.01, "Online bank account balance increased by net settlement amount (LKR {$settleNet})");

    // Verify bank transaction record logged
    $btx = $db->query("SELECT * FROM `online_bank_transactions` WHERE `bank_account_id` = {$primaryBankId} AND `reference_no` = 'PG-SETTLE-001'")->fetch(PDO::FETCH_ASSOC);
    assertTest(!empty($btx) && (float)$btx['amount'] === $settleNet, "Online bank transaction logged with exact net payout");
    if (!empty($btx)) {
        $cleanupBankTxIds[] = (int)$btx['id'];
    }

    // -----------------------------------------------------------------
    // 6. Courier COD Remittance Workflow
    // -----------------------------------------------------------------
    echo "\n--- 6. Courier COD Remittance Workflow ---\n";

    $balBeforeCod = (float)OnlineAccounting::getBankAccount($primaryBankId)['current_balance'];

    $codGross = 4200.00;
    $courierFee = 450.00;
    $codNet = 3750.00;

    $codRes = OnlineAccounting::postCodRemittance($primaryBankId, $codGross, $courierFee, 'COD-REMIT-001', 'Domex Courier COD Payout', 'TestRunner');
    assertTest($codRes['success'] === true && !empty($codRes['journal_id']), "Courier COD remittance posted (Journal ID: {$codRes['journal_id']})");
    $cleanupJournalIds[] = (int)$codRes['journal_id'];

    $balAfterCod = (float)OnlineAccounting::getBankAccount($primaryBankId)['current_balance'];
    assertTest(abs($balAfterCod - ($balBeforeCod + $codNet)) < 0.01, "Online bank balance increased by net COD remittance (LKR {$codNet})");

    $codBtx = $db->query("SELECT * FROM `online_bank_transactions` WHERE `bank_account_id` = {$primaryBankId} AND `reference_no` = 'COD-REMIT-001'")->fetch(PDO::FETCH_ASSOC);
    assertTest(!empty($codBtx) && (float)$codBtx['amount'] === $codNet, "Online bank transaction logged for COD remittance");
    if (!empty($codBtx)) {
        $cleanupBankTxIds[] = (int)$codBtx['id'];
    }

    // -----------------------------------------------------------------
    // 7. Operating Expense Recording
    // -----------------------------------------------------------------
    echo "\n--- 7. Operating Expense Recording ---\n";

    $balBeforeExp = (float)OnlineAccounting::getBankAccount($primaryBankId)['current_balance'];

    $expRes = OnlineAccounting::recordExpense([
        'expense_date'   => date('Y-m-d'),
        'category'       => 'packaging',
        'account_code'   => '5110', // Packaging Materials Expense
        'amount'         => 850.00,
        'payment_method' => 'bank_transfer',
        'bank_account_id'=> $primaryBankId,
        'payee'          => 'Lanka Poly Packs',
        'reference_no'   => 'INV-PKG-9921',
        'description'    => 'Bubble wrap and courier satchels'
    ], 'TestRunner');

    assertTest($expRes['success'] === true && !empty($expRes['expense_id']), "Operating expense recorded (Expense ID: " . ($expRes['expense_id'] ?? '') . ", Journal ID: " . ($expRes['journal_id'] ?? '') . ")");
    if (!empty($expRes['expense_id'])) {
        $cleanupExpenseIds[] = (int)$expRes['expense_id'];
    }
    if (!empty($expRes['journal_id'])) {
        $cleanupJournalIds[] = (int)$expRes['journal_id'];
    }

    $balAfterExp = (float)OnlineAccounting::getBankAccount($primaryBankId)['current_balance'];
    assertTest(abs($balAfterExp - ($balBeforeExp - 850.00)) < 0.01, "Bank account balance decreased by expense payment (LKR 850.00)");

    // -----------------------------------------------------------------
    // 8. Bank Statement Reconciliation
    // -----------------------------------------------------------------
    echo "\n--- 8. Bank Statement Reconciliation ---\n";

    $currentGlBalance = (float)OnlineAccounting::getBankAccount($primaryBankId)['current_balance'];

    // Reconcile matching statement balance
    $reconRes = OnlineAccounting::createBankReconciliation(
        $primaryBankId,
        date('Y-m-d'),
        $currentGlBalance,
        $cleanupBankTxIds,
        'Stage 09 Perfect Reconciliation Test',
        'TestRunner'
    );

    assertTest($reconRes['success'] === true && !empty($reconRes['reconciliation_id']), "Bank reconciliation created (ID: {$reconRes['reconciliation_id']})");
    $cleanupReconIds[] = (int)$reconRes['reconciliation_id'];

    $reconRecord = $db->query("SELECT * FROM `online_bank_reconciliations` WHERE `id` = {$reconRes['reconciliation_id']}")->fetch(PDO::FETCH_ASSOC);
    assertTest($reconRecord['status'] === 'reconciled' && (float)$reconRecord['difference'] === 0.00, "Bank reconciliation marked 'reconciled' with 0.00 difference");

    // -----------------------------------------------------------------
    // 9. Financial Reporting Integrity
    // -----------------------------------------------------------------
    echo "\n--- 9. Financial Reports Integrity (Trial Balance & P&L) ---\n";

    // Trial Balance Equilibrium
    $tb = OnlineAccounting::getTrialBalance(date('Y-m-d'));
    assertTest($tb['is_balanced'] === true, "Trial balance is in perfect equilibrium (Total Debit: {$tb['total_debit']} == Total Credit: {$tb['total_credit']})");

    // Income Statement (P&L) Calculations
    $pnl = OnlineAccounting::getIncomeStatement(date('Y-01-01'), date('Y-m-d'));
    assertTest(isset($pnl['gross_sales']) && isset($pnl['cogs']) && isset($pnl['gross_profit']) && isset($pnl['net_profit']), "Income statement calculated all required financial indicators");
    assertTest($pnl['gross_sales'] >= 5000.00, "Gross sales correctly reflect posted online sales");
    assertTest($pnl['cogs'] >= 3200.00, "COGS correctly reflects recorded product costs");
    assertTest($pnl['total_operating_expenses'] >= 850.00, "Operating expenses reflect recorded packaging expense");

    $expectedGp = round($pnl['net_revenue'] - $pnl['cogs'], 2);
    assertTest(abs($pnl['gross_profit'] - $expectedGp) < 0.01, "Gross Profit matches Net Revenue minus COGS");

    // -----------------------------------------------------------------
    // 10. Dashboard Metrics Scoped to Online Store
    // -----------------------------------------------------------------
    echo "\n--- 10. Dedicated Online Store Dashboard Metrics ---\n";

    $metrics = OnlineAccounting::getDashboardMetrics();
    assertTest(!empty($metrics['orders']), "Dashboard orders pipeline metrics returned");
    assertTest(!empty($metrics['sales']), "Dashboard sales figures returned");
    assertTest(isset($metrics['clearing']['gateway_clearing']) && isset($metrics['clearing']['cod_clearing']), "Clearing accounts balances returned");
    assertTest(!empty($metrics['inventory']), "Online stock inventory status returned");
    assertTest(!empty($metrics['income_summary']), "P&L summary returned for executive dashboard");

    // -----------------------------------------------------------------
    // 11. Strict Isolation from Physical POS Verification
    // -----------------------------------------------------------------
    echo "\n--- 11. Strict Isolation from Physical POS Registers & Inventories ---\n";

    $finalPhysicalSales = (int)$db->query("SELECT COUNT(*) FROM `sales`")->fetchColumn();
    $finalPhysicalJournals = (int)$db->query("SELECT COUNT(*) FROM `journal_entries`")->fetchColumn();
    $finalPhysicalJournalLines = (int)$db->query("SELECT COUNT(*) FROM `journal_lines`")->fetchColumn();
    $finalPhysicalInv = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
    $finalPhysicalLots = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

    assertTest($finalPhysicalSales === $initialPhysicalSalesCount, "Physical POS sales table remained 100% untouched ({$finalPhysicalSales} == {$initialPhysicalSalesCount})");
    assertTest($finalPhysicalJournals === $initialPhysicalJournals, "Physical POS journal_entries remained 100% untouched ({$finalPhysicalJournals} == {$initialPhysicalJournals})");
    assertTest($finalPhysicalJournalLines === $initialPhysicalJournalLines, "Physical POS journal_lines remained 100% untouched ({$finalPhysicalJournalLines} == {$initialPhysicalJournalLines})");
    assertTest($finalPhysicalInv === $initialPhysicalInvCount, "Physical branch inventory remained 100% untouched ({$finalPhysicalInv} == {$initialPhysicalInvCount})");
    assertTest($finalPhysicalLots === $initialPhysicalLotsCount, "Physical product lots remained 100% untouched ({$finalPhysicalLots} == {$initialPhysicalLotsCount})");

} catch (Throwable $e) {
    echo "  [ERROR] Exception occurred: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $testsFailed++;
} finally {
    // -----------------------------------------------------------------
    // 12. Synthetic Test Data Cleanup (No Table Truncations!)
    // -----------------------------------------------------------------
    echo "\n--- 12. Synthetic Test Data Cleanup ---\n";

    if (!empty($cleanupReconIds)) {
        $idsStr = implode(',', $cleanupReconIds);
        $db->exec("DELETE FROM `online_bank_reconciliations` WHERE `id` IN ({$idsStr})");
        echo "  [CLEANUP] Deleted " . count($cleanupReconIds) . " synthetic bank reconciliation record(s)\n";
    }

    if (!empty($cleanupExpenseIds)) {
        $idsStr = implode(',', $cleanupExpenseIds);
        $db->exec("DELETE FROM `online_expenses` WHERE `id` IN ({$idsStr})");
        echo "  [CLEANUP] Deleted " . count($cleanupExpenseIds) . " synthetic expense record(s)\n";
    }

    if (!empty($cleanupBankTxIds)) {
        $idsStr = implode(',', $cleanupBankTxIds);
        $db->exec("DELETE FROM `online_bank_transactions` WHERE `id` IN ({$idsStr})");
        echo "  [CLEANUP] Deleted " . count($cleanupBankTxIds) . " synthetic bank transaction record(s)\n";
    }

    if (!empty($cleanupJournalIds)) {
        $idsStr = implode(',', $cleanupJournalIds);
        $db->exec("DELETE FROM `online_journal_lines` WHERE `journal_entry_id` IN ({$idsStr})");
        $db->exec("DELETE FROM `online_journal_entries` WHERE `id` IN ({$idsStr})");
        echo "  [CLEANUP] Deleted " . count($cleanupJournalIds) . " synthetic journal entry record(s) and lines\n";
    }

    if (!empty($cleanupOrderIds)) {
        $idsStr = implode(',', $cleanupOrderIds);
        $db->exec("DELETE FROM `online_orders` WHERE `id` IN ({$idsStr})");
        echo "  [CLEANUP] Deleted " . count($cleanupOrderIds) . " synthetic order record(s)\n";
    }

    if (isset($testCustomerId)) {
        $db->exec("DELETE FROM `customers` WHERE `id` = {$testCustomerId}");
        echo "  [CLEANUP] Deleted synthetic customer record\n";
    }

    // Restore primary bank account balance to initial baseline
    if (isset($primaryBankId, $initialBankBalance)) {
        $db->prepare("UPDATE `online_bank_accounts` SET `current_balance` = :bal WHERE `id` = :id")
           ->execute([':bal' => $initialBankBalance, ':id' => $primaryBankId]);
        echo "  [CLEANUP] Restored online bank account balance to initial baseline\n";
    }
}

echo "\n============================================================\n";
echo " STAGE 09 TEST SUMMARY: {$testsPassed} Passed, {$testsFailed} Failed\n";
echo "============================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
