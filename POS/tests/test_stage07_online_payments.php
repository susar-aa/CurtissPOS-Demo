<?php
/**
 * Curtiss POS - Stage 07 Automated CLI Test Suite
 * Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineOrder.php';
require_once __DIR__ . '/../core/OnlinePayment.php';
require_once __DIR__ . '/../core/Audit.php';

echo "============================================================\n";
echo " STAGE 07: ONLINE PAYMENTS & PROOF VERIFICATION TEST SUITE\n";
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

// Track synthetic IDs and files for clean teardown
$cleanupOrderIds = [];
$cleanupPaymentIds = [];
$cleanupSlipIds = [];
$cleanupProductIds = [];
$cleanupCustomerIds = [];
$cleanupFiles = [];

// Record physical baseline to prove strict zero-mutation isolation
$initialPhysicalInvCount = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
$initialPhysicalLotsCount = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

try {
    // -----------------------------------------------------------------
    // 1. Schema & Migration Verification
    // -----------------------------------------------------------------
    echo "--- 1. Schema & Migration Verification ---\n";

    // A. online_payments table
    $stmt = $db->query("SHOW TABLES LIKE 'online_payments'");
    assertTest($stmt->rowCount() === 1, "'online_payments' table exists in database");

    $cols = $db->query("SHOW COLUMNS FROM `online_payments`")->fetchAll(PDO::FETCH_COLUMN);
    $reqPayCols = ['id', 'order_id', 'payment_method', 'status', 'amount', 'currency', 'provider', 'provider_reference', 'idempotency_key', 'callback_payload', 'verified_by', 'verified_at', 'created_at'];
    $hasPayCols = count(array_intersect($reqPayCols, $cols)) === count($reqPayCols);
    assertTest($hasPayCols, "'online_payments' contains required payment & idempotency columns");

    // B. online_bank_slips table
    $stmt = $db->query("SHOW TABLES LIKE 'online_bank_slips'");
    assertTest($stmt->rowCount() === 1, "'online_bank_slips' table exists in database");

    $slipCols = $db->query("SHOW COLUMNS FROM `online_bank_slips`")->fetchAll(PDO::FETCH_COLUMN);
    $reqSlipCols = ['id', 'order_id', 'payment_id', 'customer_id', 'file_path', 'file_name', 'file_size', 'mime_type', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at', 'uploaded_at'];
    $hasSlipCols = count(array_intersect($reqSlipCols, $slipCols)) === count($reqSlipCols);
    assertTest($hasSlipCols, "'online_bank_slips' contains required review & audit columns");

    // C. online_orders enum & bank_slip_path column
    $ordCols = $db->query("SHOW COLUMNS FROM `online_orders`")->fetchAll(PDO::FETCH_ASSOC);
    $payStatusCol = null;
    $hasSlipPath = false;
    foreach ($ordCols as $c) {
        if ($c['Field'] === 'payment_status') $payStatusCol = $c;
        if ($c['Field'] === 'bank_slip_path') $hasSlipPath = true;
    }
    assertTest($hasSlipPath, "'online_orders.bank_slip_path' column exists");
    assertTest($payStatusCol && str_contains($payStatusCol['Type'], 'awaiting_verification'), "'online_orders.payment_status' enum includes 'awaiting_verification'");

    // -----------------------------------------------------------------
    // 2. Synthetic Fixture Setup (Online Product & Stock)
    // -----------------------------------------------------------------
    echo "\n--- 2. Synthetic Test Product Setup ---\n";

    $db->prepare("
        INSERT INTO `online_products` (
            `title`, `name`, `slug`, `brand_id`, `category_id`, `main_category_id`, `selling_price`, `cost_price`, `barcode`, `status`, `created_at`
        ) VALUES (
            'Stage 07 Test Payment Baby Rocker', 'Stage 07 Test Baby Rocker', 'stage-07-test-rocker', 1, 1, 1, 9500.00, 6000.00, 'SKU-STG7-ROCKER', 'active', NOW()
        )
    ")->execute();
    $testProdId = (int)$db->lastInsertId();
    $cleanupProductIds[] = $testProdId;

    $db->prepare("
        INSERT INTO `online_inventory` (
            `online_product_id`, `online_variant_id`, `quantity`, `reserved_quantity`, `in_transit_quantity`, `created_at`
        ) VALUES (
            :pid, NULL, 50.00, 0.00, 0.00, NOW()
        )
    ")->execute([':pid' => $testProdId]);

    assertTest($testProdId > 0, "Created synthetic online product (ID: {$testProdId}) with 50 units stock");

    // -----------------------------------------------------------------
    // 3. COD Payment Workflow & Auto-Approval
    // -----------------------------------------------------------------
    echo "\n--- 3. Cash on Delivery (COD) Workflow & Fulfillment Auto-Approval ---\n";

    $codOrderRes = OnlineOrder::createOrder([
        'customer_name'    => 'COD Test Customer',
        'customer_phone'   => '0779998811',
        'delivery_address' => '100 Lake Drive',
        'city'             => 'Kandy',
        'district'         => 'Kandy',
        'payment_method'   => 'cod',
        'items'            => [[
            'product_id'    => $testProdId,
            'variant_id'    => null,
            'product_title' => 'Stage 07 Test Baby Rocker',
            'variant_title' => '',
            'sku'           => 'SKU-STG7-ROCKER',
            'unit_price'    => 9500.00,
            'quantity'      => 1
        ]]
    ]);
    assertTest($codOrderRes['success'] === true, "COD order successfully placed");
    $codOrderId = (int)$codOrderRes['order_id'];
    $cleanupOrderIds[] = $codOrderId;

    $codOrder = OnlineOrder::getOrder($codOrderId);
    assertTest($codOrder['payment_method'] === 'cod', "Order payment method recorded as 'cod'");
    assertTest($codOrder['order_status'] === 'processing', "COD order is auto-approved to fulfillment readiness ('processing')");
    assertTest($codOrder['payment_status'] === 'pending', "COD order payment_status remains 'pending' (uncollected until courier remittance)");

    // Verify online_payments attempt
    $payAttempts = OnlinePayment::getOrderPayments($codOrderId);
    assertTest(count($payAttempts) >= 1, "COD order has recorded payment attempt in 'online_payments'");
    assertTest($payAttempts[0]['payment_method'] === 'cod', "Payment attempt method is 'cod'");
    assertTest($payAttempts[0]['status'] === 'pending', "Payment attempt status is 'pending'");
    assertTest($payAttempts[0]['provider'] === 'manual_cod', "Payment attempt provider is 'manual_cod'");

    // -----------------------------------------------------------------
    // 4. Bank Transfer Workflow & Bank Slip Upload
    // -----------------------------------------------------------------
    echo "\n--- 4. Bank Transfer Workflow & Bank Slip Upload Validation ---\n";

    $bankOrderRes = OnlineOrder::createOrder([
        'customer_name'    => 'Bank Transfer Customer',
        'customer_phone'   => '0779998822',
        'delivery_address' => '250 Peradeniya Rd',
        'city'             => 'Kandy',
        'district'         => 'Kandy',
        'payment_method'   => 'bank_transfer',
        'items'            => [[
            'product_id'    => $testProdId,
            'variant_id'    => null,
            'product_title' => 'Stage 07 Test Baby Rocker',
            'variant_title' => '',
            'sku'           => 'SKU-STG7-ROCKER',
            'unit_price'    => 9500.00,
            'quantity'      => 1
        ]]
    ]);
    assertTest($bankOrderRes['success'] === true, "Bank transfer order placed");
    $bankOrderId = (int)$bankOrderRes['order_id'];
    $cleanupOrderIds[] = $bankOrderId;

    $bankOrder = OnlineOrder::getOrder($bankOrderId);
    assertTest($bankOrder['payment_status'] === 'pending', "Initial bank transfer order payment_status is 'pending'");
    assertTest($bankOrder['order_status'] === 'pending_payment', "Initial bank transfer order order_status is 'pending_payment'");

    // Create a temporary mock receipt file (valid image)
    $tempSlipPath = sys_get_temp_dir() . '/test_bank_slip_' . uniqid() . '.jpg';
    $img = imagecreatetruecolor(100, 50);
    imagejpeg($img, $tempSlipPath);
    imagedestroy($img);

    $mockFile = [
        'name'     => 'commercial_bank_deposit.jpg',
        'type'     => 'image/jpeg',
        'tmp_name' => $tempSlipPath,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tempSlipPath)
    ];

    // Upload bank slip
    $uploadRes = OnlinePayment::uploadBankSlip($bankOrderId, $mockFile, null);
    if (!$uploadRes['success']) {
        echo "  [DEBUG uploadRes]: " . ($uploadRes['message'] ?? 'no msg') . "\n";
    }
    assertTest($uploadRes['success'] === true, "Bank deposit receipt uploaded successfully");
    $slipId = (int)($uploadRes['slip_id'] ?? 0);
    $cleanupSlipIds[] = $slipId;
    if (!empty($uploadRes['file_path'])) {
        $cleanupFiles[] = __DIR__ . '/../../Website/' . $uploadRes['file_path'];
    }

    // Verify storage file exists on disk
    $storedFile = __DIR__ . '/../../Website/' . $uploadRes['file_path'];
    assertTest(file_exists($storedFile), "Uploaded file securely stored in Website/storage/uploads/bank_slips/");

    // Check bank slip record
    $slips = OnlinePayment::getOrderBankSlips($bankOrderId);
    assertTest(count($slips) === 1, "Order has 1 bank slip record attached");
    assertTest($slips[0]['status'] === 'pending_review', "Bank slip record status is 'pending_review'");
    assertTest($slips[0]['file_name'] === 'commercial_bank_deposit.jpg', "Original filename preserved");

    // CRITICAL ACCOUNTING RULE: Uploading slip DOES NOT mark payment as cleared
    $updatedOrder = OnlineOrder::getOrder($bankOrderId);
    assertTest($updatedOrder['payment_status'] === 'awaiting_verification', "Order payment_status is 'awaiting_verification' (NEVER cleared on upload alone)");
    assertTest($updatedOrder['order_status'] === 'pending_payment', "Order order_status remains 'pending_payment' until administrative verification");
    assertTest(!empty($updatedOrder['bank_slip_path']), "Order header bank_slip_path recorded");

    // -----------------------------------------------------------------
    // 5. Admin Approve Bank Deposit Slip
    // -----------------------------------------------------------------
    echo "\n--- 5. Administrative Bank Slip Approval ---\n";

    $approveRes = OnlinePayment::approveBankSlip($slipId, 'SuperAdmin Alice');
    assertTest($approveRes['success'] === true, "Admin successfully approved bank slip");

    $approvedOrder = OnlineOrder::getOrder($bankOrderId);
    assertTest($approvedOrder['payment_status'] === 'paid', "Order payment_status moved to 'paid'");
    assertTest($approvedOrder['order_status'] === 'processing', "Order order_status moved to 'processing' (ready for warehouse packing)");

    $approvedSlips = OnlinePayment::getOrderBankSlips($bankOrderId);
    assertTest($approvedSlips[0]['status'] === 'approved', "Bank slip status is 'approved'");
    assertTest($approvedSlips[0]['reviewed_by'] === 'SuperAdmin Alice', "Reviewer actor 'SuperAdmin Alice' recorded");
    assertTest(!empty($approvedSlips[0]['reviewed_at']), "Reviewed timestamp recorded");

    // Duplicate approval attempt
    $dupApprove = OnlinePayment::approveBankSlip($slipId, 'SuperAdmin Bob');
    assertTest($dupApprove['success'] === false, "Duplicate approval safely blocked ('already been approved')");

    // -----------------------------------------------------------------
    // 6. Admin Reject Bank Deposit Slip (Mandatory Reason Enforced)
    // -----------------------------------------------------------------
    echo "\n--- 6. Administrative Bank Slip Rejection & Mandatory Reason ---\n";

    // Create another order for rejection testing
    $rejectOrderRes = OnlineOrder::createOrder([
        'customer_name'    => 'Reject Test Customer',
        'customer_phone'   => '0779998833',
        'delivery_address' => '300 Colombo St',
        'city'             => 'Kandy',
        'district'         => 'Kandy',
        'payment_method'   => 'bank_transfer',
        'items'            => [[
            'product_id'    => $testProdId,
            'variant_id'    => null,
            'product_title' => 'Stage 07 Test Baby Rocker',
            'variant_title' => '',
            'sku'           => 'SKU-STG7-ROCKER',
            'unit_price'    => 9500.00,
            'quantity'      => 1
        ]]
    ]);
    $rejectOrderId = (int)$rejectOrderRes['order_id'];
    $cleanupOrderIds[] = $rejectOrderId;

    // Upload another slip
    $tempSlipPath2 = sys_get_temp_dir() . '/test_bank_slip_rej_' . uniqid() . '.png';
    $img2 = imagecreatetruecolor(80, 40);
    imagepng($img2, $tempSlipPath2);
    imagedestroy($img2);

    $mockFile2 = [
        'name'     => 'unclear_atm_slip.png',
        'type'     => 'image/png',
        'tmp_name' => $tempSlipPath2,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tempSlipPath2)
    ];

    $uploadRes2 = OnlinePayment::uploadBankSlip($rejectOrderId, $mockFile2, null);
    $slipId2 = (int)$uploadRes2['slip_id'];
    $cleanupSlipIds[] = $slipId2;
    if (!empty($uploadRes2['file_path'])) {
        $cleanupFiles[] = __DIR__ . '/../../Website/' . $uploadRes2['file_path'];
    }

    // Rejection without reason MUST fail
    $noReasonRes = OnlinePayment::rejectBankSlip($slipId2, '', 'Admin Reviewer');
    assertTest($noReasonRes['success'] === false, "Rejection without reason is rejected ('mandatory rejection reason')");

    // Rejection with mandatory reason
    $rejectReason = "Deposit amount mismatch: transferred LKR 8,000 instead of LKR 9,500.";
    $validRejectRes = OnlinePayment::rejectBankSlip($slipId2, $rejectReason, 'Admin Reviewer');
    assertTest($validRejectRes['success'] === true, "Rejection with mandatory reason succeeds");

    $rejectedSlips = OnlinePayment::getOrderBankSlips($rejectOrderId);
    assertTest($rejectedSlips[0]['status'] === 'rejected', "Bank slip status is 'rejected'");
    assertTest($rejectedSlips[0]['rejection_reason'] === $rejectReason, "Rejection reason saved correctly");
    assertTest($rejectedSlips[0]['reviewed_by'] === 'Admin Reviewer', "Reviewer actor recorded");

    $rejectedOrder = OnlineOrder::getOrder($rejectOrderId);
    assertTest($rejectedOrder['payment_status'] === 'failed', "Order payment_status moved to 'failed'");
    assertTest($rejectedOrder['order_status'] === 'pending_payment', "Order order_status remains active so customer can re-upload before 3-day reservation expires");

    // -----------------------------------------------------------------
    // 7. Gateway Adapter & KOKO Abstraction Layer
    // -----------------------------------------------------------------
    echo "\n--- 7. Payment Gateway & KOKO BNPL Abstraction ---\n";

    $mockAdapter = OnlinePayment::getGatewayAdapter('mock');
    assertTest($mockAdapter instanceof MockGatewayAdapter, "Factory returns MockGatewayAdapter for 'mock'");
    assertTest($mockAdapter->getProviderCode() === 'mock_gateway', "Mock gateway code is 'mock_gateway'");

    $kokoAdapter = OnlinePayment::getGatewayAdapter('koko');
    assertTest($kokoAdapter instanceof KokoPaymentAdapter, "Factory returns KokoPaymentAdapter for 'koko'");
    assertTest($kokoAdapter->getProviderCode() === 'koko_pay', "KOKO provider code is 'koko_pay'");

    $cardAdapter = OnlinePayment::getGatewayAdapter('commercial');
    assertTest($cardAdapter instanceof BankCardGatewayAdapter, "Factory returns BankCardGatewayAdapter for 'commercial'");
    assertTest($cardAdapter->getProviderCode() === 'commercial_mpgs', "Commercial Bank MPGS provider code resolved");

    // Initialize Mock Gateway Session
    $initMock = OnlinePayment::initializeGatewayPayment($codOrderId, 'mock');
    assertTest($initMock['success'] === true, "Initialized Mock Gateway payment session");
    assertTest(!empty($initMock['checkout_url']), "Mock Gateway returned checkout URL");
    assertTest(!empty($initMock['provider_ref']), "Mock Gateway generated provider reference");

    // Initialize KOKO BNPL Session
    $initKoko = OnlinePayment::initializeGatewayPayment($codOrderId, 'koko');
    assertTest($initKoko['success'] === true, "Initialized KOKO BNPL payment session");
    assertTest(!empty($initKoko['checkout_url']), "KOKO returned checkout URL");
    assertTest(str_contains($initKoko['checkout_url'], 'kokopay'), "KOKO checkout URL targets KOKO portal");

    // -----------------------------------------------------------------
    // 8. Gateway Webhook & Idempotency Guard
    // -----------------------------------------------------------------
    echo "\n--- 8. Gateway Webhook Callback & Idempotency Guard ---\n";

    // Create a new order for gateway callback test
    $gwOrderRes = OnlineOrder::createOrder([
        'customer_name'    => 'Gateway Test Customer',
        'customer_phone'   => '0779998844',
        'delivery_address' => '400 High St',
        'city'             => 'Kandy',
        'district'         => 'Kandy',
        'payment_method'   => 'card',
        'items'            => [[
            'product_id'    => $testProdId,
            'variant_id'    => null,
            'product_title' => 'Stage 07 Test Baby Rocker',
            'variant_title' => '',
            'sku'           => 'SKU-STG7-ROCKER',
            'unit_price'    => 9500.00,
            'quantity'      => 1
        ]]
    ]);
    $gwOrderId = (int)$gwOrderRes['order_id'];
    $cleanupOrderIds[] = $gwOrderId;

    $providerRef = 'MOCK-TXN-' . bin2hex(random_bytes(6));
    $callbackPayload = [
        'order_id'        => $gwOrderId,
        'provider_ref'    => $providerRef,
        'amount'          => 9500.00,
        'currency'        => 'LKR',
        'status'          => 'SUCCESS',
        'idempotency_key' => 'IDEM-' . $providerRef
    ];

    // First Callback: Success
    $cbRes1 = OnlinePayment::handleGatewayCallback('mock', $callbackPayload);
    assertTest($cbRes1['success'] === true, "First gateway callback successfully processed");
    assertTest($cbRes1['is_paid'] === true, "Payment marked as paid");
    assertTest($cbRes1['idempotent'] === false, "First callback was NOT idempotent (fresh transition)");

    $gwOrderPaid = OnlineOrder::getOrder($gwOrderId);
    assertTest($gwOrderPaid['payment_status'] === 'paid', "Order payment_status is 'paid'");
    assertTest($gwOrderPaid['order_status'] === 'processing', "Order order_status moved to 'processing'");

    // Second (Duplicate) Callback with exact same payload
    $cbRes2 = OnlinePayment::handleGatewayCallback('mock', $callbackPayload);
    assertTest($cbRes2['success'] === true, "Duplicate gateway callback safely acknowledged");
    assertTest($cbRes2['idempotent'] === true, "Idempotency guard triggered: duplicate callback recognized");
    assertTest($cbRes2['is_paid'] === true, "Idempotency response confirms order remains paid");

    // Verify online_payments did NOT create duplicate paid records
    $gwPayments = OnlinePayment::getOrderPayments($gwOrderId);
    $paidCount = 0;
    foreach ($gwPayments as $p) {
        if ($p['status'] === 'paid') $paidCount++;
    }
    assertTest($paidCount === 1, "Exactly 1 paid record exists (no duplicate payment double-counting)");

    // -----------------------------------------------------------------
    // 9. Physical Inventory & Branch Isolation Verification
    // -----------------------------------------------------------------
    echo "\n--- 9. Physical Branch Inventory & Accounting Isolation ---\n";

    $finalPhysicalInvCount = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
    $finalPhysicalLotsCount = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

    assertTest($initialPhysicalInvCount === $finalPhysicalInvCount, "Physical 'branch_inventory' row count unchanged ({$initialPhysicalInvCount})");
    assertTest($initialPhysicalLotsCount === $finalPhysicalLotsCount, "Physical 'product_lots' row count unchanged ({$initialPhysicalLotsCount})");

    // Verify POS cash drawer accounts (1012) were NOT mutated
    $posSalesCount = (int)$db->query("SELECT COUNT(*) FROM `sales` WHERE `invoice_no` LIKE 'ORD-ONL-%'")->fetchColumn();
    assertTest($posSalesCount === 0, "Zero online orders leaked into physical POS sales table");

} catch (Throwable $e) {
    echo "  [ERROR EXCEPTION] " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
    $testsFailed++;
} finally {
    // -----------------------------------------------------------------
    // Clean up Synthetic Test Data
    // -----------------------------------------------------------------
    echo "\n--- Cleanup Synthetic Test Fixtures ---\n";

    foreach ($cleanupFiles as $f) {
        if (file_exists($f)) {
            @unlink($f);
        }
    }

    if (!empty($cleanupOrderIds)) {
        $inOrders = implode(',', array_map('intval', $cleanupOrderIds));
        $db->exec("DELETE FROM `online_order_items` WHERE `order_id` IN ({$inOrders})");
        $db->exec("DELETE FROM `online_stock_reservations` WHERE `order_id` IN ({$inOrders})");
        $db->exec("DELETE FROM `online_order_status_history` WHERE `order_id` IN ({$inOrders})");
        $db->exec("DELETE FROM `online_bank_slips` WHERE `order_id` IN ({$inOrders})");
        $db->exec("DELETE FROM `online_payments` WHERE `order_id` IN ({$inOrders})");
        $db->exec("DELETE FROM `online_orders` WHERE `id` IN ({$inOrders})");
        echo "  [CLEANUP] Deleted synthetic online orders (" . count($cleanupOrderIds) . " orders).\n";
    }

    if (!empty($cleanupSlipIds)) {
        $inSlips = implode(',', array_map('intval', $cleanupSlipIds));
        $db->exec("DELETE FROM `online_bank_slips` WHERE `id` IN ({$inSlips})");
    }

    if (!empty($cleanupProductIds)) {
        $inProds = implode(',', array_map('intval', $cleanupProductIds));
        $db->exec("DELETE FROM `online_inventory` WHERE `online_product_id` IN ({$inProds})");
        $db->exec("DELETE FROM `online_products` WHERE `id` IN ({$inProds})");
        echo "  [CLEANUP] Deleted synthetic online products & inventory.\n";
    }
}

echo "\n============================================================\n";
echo " STAGE 07 TEST RESULTS: {$testsPassed} PASSED, {$testsFailed} FAILED\n";
echo "============================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
exit(0);
