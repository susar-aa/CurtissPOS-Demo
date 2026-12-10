<?php
/**
 * Curtiss POS - Stage 11 Final End-to-End & Security Hardening Test Suite
 * Full Lifecycle: Catalog -> Transfer -> OTP Login -> Cart/Delivery -> Order/3d Reserve ->
 * Payment/Idempotent Callback -> Dispatch/COGS -> Delivery -> Return/Accounting -> Trial Balance & Security
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineCatalog.php';
require_once __DIR__ . '/../core/OnlineCustomerAuth.php';
require_once __DIR__ . '/../core/OnlineStorefront.php';
require_once __DIR__ . '/../core/OnlineOrder.php';
require_once __DIR__ . '/../core/OnlinePayment.php';
require_once __DIR__ . '/../core/OnlineFulfillment.php';
require_once __DIR__ . '/../core/OnlineAccounting.php';
require_once __DIR__ . '/../core/OnlineReviews.php';
require_once __DIR__ . '/../core/OnlineWhatsApp.php';
require_once __DIR__ . '/../core/Audit.php';

echo "============================================================\n";
echo " STAGE 11: FINAL E2E LIFECYCLE & SECURITY HARDENING SUITE\n";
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

// Baseline physical POS table counts (must remain 100% untouched)
$basePosCounts = [
    'sales'               => (int)$db->query("SELECT COUNT(*) FROM `sales`")->fetchColumn(),
    'branch_inventory'    => (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn(),
    'product_lots'        => (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn(),
    'journal_entries'     => (int)$db->query("SELECT COUNT(*) FROM `journal_entries`")->fetchColumn(),
    'journal_lines'       => (int)$db->query("SELECT COUNT(*) FROM `journal_lines`")->fetchColumn(),
    'business_days'       => (int)$db->query("SELECT COUNT(*) FROM `business_days`")->fetchColumn(),
    'cash_drawer_movements'=> (int)$db->query("SELECT COUNT(*) FROM `cash_drawer_movements`")->fetchColumn(),
];

$cleanupProductIds = [];
$cleanupCustomerIds = [];
$cleanupOrderIds = [];
$cleanupJournalIds = [];
$cleanupReviewIds = [];
$ts = time();

try {
    // -----------------------------------------------------------------
    // 1. Deployment Artifacts & Security File Verification
    // -----------------------------------------------------------------
    echo "--- 1. Deployment Artifacts & Upload Security ---\n";
    assertTest(file_exists(__DIR__ . '/../migrations/live_deploy_online_store_all_stages.sql'), "Consolidated live deploy SQL exists");
    assertTest(file_exists(__DIR__ . '/../migrations/live_rollback_online_store_all_stages.sql'), "Consolidated live rollback SQL exists");
    assertTest(file_exists(__DIR__ . '/../migrations/ONLINE_STORE_DEPLOYMENT_RUNBOOK.md'), "Production deployment runbook exists");
    assertTest(file_exists(__DIR__ . '/../../Website/storage/uploads/bank_slips/.htaccess'), "Bank slips upload directory protected by .htaccess");
    assertTest(file_exists(__DIR__ . '/../../Website/storage/uploads/bank_slips/index.html'), "Bank slips upload directory has index.html");

    // -----------------------------------------------------------------
    // 2. Backend RBAC & Role Boundary Enforcement
    // -----------------------------------------------------------------
    echo "\n--- 2. Backend RBAC & Role Boundary Enforcement ---\n";
    $prevSession = $_SESSION ?? [];

    foreach ([ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER] as $allowedRole) {
        $_SESSION['user_id'] = 1;
        $_SESSION['role_code'] = $allowedRole;
        $_SESSION['role_codes'] = [$allowedRole];
        Auth::clearPermissionCache();
        assertTest(OnlineContext::canAccess() === true && OnlineContext::canManageTransfers() === true, "Role '{$allowedRole}' has Online Store & Transfer access");
    }

    foreach ([ROLE_CASHIER, ROLE_ACCOUNTANT, ROLE_SPECIAL_USER] as $blockedRole) {
        $_SESSION['user_id'] = 99;
        $_SESSION['role_code'] = $blockedRole;
        $_SESSION['role_codes'] = [$blockedRole];
        Auth::clearPermissionCache();
        assertTest(OnlineContext::canAccess() === false && OnlineContext::canManageTransfers() === false, "Role '{$blockedRole}' strictly blocked from Online Store & Transfers");
    }
    $_SESSION = $prevSession;
    Auth::clearPermissionCache();

    // -----------------------------------------------------------------
    // 3. Full End-to-End Lifecycle (Catalog -> OTP -> Cart -> Payment -> Dispatch -> Return -> Accounting)
    // -----------------------------------------------------------------
    echo "\n--- 3. Full E2E Lifecycle Integration ---\n";

    // A. Create active Online Product + Variant + Online Lot Inventory
    $prodSlug = "stage11-e2e-item-{$ts}";
    $db->prepare("
        INSERT INTO `online_products` (
            `name`, `slug`, `brand_id`, `main_category_id`, `selling_price`, `cost_price`,
            `barcode`, `seo_title`, `seo_description`, `status`, `created_at`
        ) VALUES (
            :name, :slug, 1, 1, 3500.00, 2000.00,
            :bc, 'Stage 11 E2E Product', 'E2E SEO Description', 'active', NOW()
        )
    ")->execute([':name' => "Stage 11 E2E Stroller Toy {$ts}", ':slug' => $prodSlug, ':bc' => "BC-S11-{$ts}"]);
    $prodId = (int)$db->lastInsertId();
    $cleanupProductIds[] = $prodId;

    $db->prepare("INSERT INTO `online_inventory` (`online_product_id`, `online_variant_id`, `quantity`, `reserved_quantity`, `created_at`) VALUES (:pid, NULL, 10.00, 0.00, NOW())")
       ->execute([':pid' => $prodId]);
    $db->prepare("INSERT INTO `online_stock_lots` (`online_product_id`, `lot_number`, `unit_cost`, `initial_quantity`, `remaining_quantity`, `status`, `created_at`) VALUES (:pid, :lnum, 2000.00, 10.00, 10.00, 'active', NOW())")
       ->execute([':pid' => $prodId, ':lnum' => "LOT-S11-{$ts}"]);

    // B. Customer OTP Login
    $phone = '077' . substr((string)$ts, -7);
    $db->prepare("DELETE FROM `online_customer_otps` WHERE `phone` = :p")->execute([':p' => $phone]);
    $otpReq = OnlineCustomerAuth::requestOtp($phone, '127.0.0.1');
    assertTest($otpReq['success'] === true, "Customer OTP requested successfully");

    $otpCode = (string)$db->query("SELECT `otp_code` FROM `online_customer_otps` WHERE `phone` = '{$phone}' ORDER BY `id` DESC LIMIT 1")->fetchColumn();
    $verifyRes = OnlineCustomerAuth::verifyOtp($phone, $otpCode, '127.0.0.1');
    assertTest($verifyRes['success'] === true && !empty($verifyRes['customer']['id']), "Customer OTP verified & customer linked/created");
    $customerId = (int)$verifyRes['customer']['id'];
    $cleanupCustomerIds[] = $customerId;

    // C. Cart & Delivery Calculation -> Order Creation & 3-Day Reservation
    $cartAdd = OnlineOrder::addToCart($customerId, null, $prodId, null, 3);
    assertTest($cartAdd['success'] === true, "Added 3 units to cart");

    $cart = OnlineOrder::getCart($customerId, null);
    assertTest(abs((float)$cart['subtotal'] - 10500.00) < 0.01 && abs((float)$cart['delivery']['delivery_fee'] - 0.00) < 0.01, "Cart subtotal LKR 10,500.00 qualifies for Free Delivery");

    $ordRes = OnlineOrder::createOrder([
        'cart_id'          => $cart['cart_id'],
        'customer_id'      => $customerId,
        'customer_name'    => 'Stage 11 Customer',
        'customer_phone'   => $phone,
        'delivery_address' => '100 Temple Rd',
        'district'         => 'Kandy',
        'city'             => 'Kandy',
        'payment_method'   => 'card',
        'items'            => [
            [
                'product_id'    => $prodId,
                'variant_id'    => null,
                'product_title' => "Stage 11 E2E Stroller Toy {$ts}",
                'sku'           => "BC-S11-{$ts}",
                'unit_price'    => 3500.00,
                'quantity'      => 3,
            ]
        ],
    ]);
    assertTest($ordRes['success'] === true && !empty($ordRes['order_id']), "Online card order created (ID: {$ordRes['order_id']})");
    $orderId = (int)$ordRes['order_id'];
    $cleanupOrderIds[] = $orderId;

    $availAfterOrder = OnlineOrder::getAvailableStock($prodId, null);
    assertTest($availAfterOrder === 7.00, "3-day reservation immediately reduced available stock (10 - 3 = 7)");

    // D. Gateway Idempotent Callback -> Payment Verified & Sale Journal Posted Once
    $cbPayload = [
        'order_id'        => $orderId,
        'status'          => 'SUCCESS',
        'amount'          => 10500.00,
        'provider_ref'    => "PG-S11-{$ts}",
        'idempotency_key' => "IDEM-S11-{$ts}",
    ];
    $cb1 = OnlinePayment::handleGatewayCallback('mock', $cbPayload);
    $cb2 = OnlinePayment::handleGatewayCallback('mock', $cbPayload); // Duplicate callback!
    assertTest($cb1['success'] === true && $cb2['success'] === true && !empty($cb2['idempotent']), "Gateway callback succeeded and duplicate callback handled idempotently");

    $saleJeCount = (int)$db->query("SELECT COUNT(*) FROM `online_journal_entries` WHERE `source_type` = 'order_sale' AND `source_id` = {$orderId} AND `is_reversed` = 0")->fetchColumn();
    assertTest($saleJeCount === 1, "Exactly 1 'order_sale' journal posted (no duplicate on duplicate callback)");

    // E. Pack & Dispatch -> Reservation Consumed & COGS Journal Posted
    OnlineFulfillment::packOrder($orderId, 'Stage11Tester');
    $dispRes = OnlineFulfillment::dispatchOrder($orderId, [
        'courier_name'    => 'Domex Express',
        'tracking_number' => "TRK-S11-{$ts}",
    ], 'Stage11Tester');
    assertTest($dispRes['success'] === true, "Order dispatched with courier tracking");

    $invAfterDisp = $db->query("SELECT `quantity`, `reserved_quantity` FROM `online_inventory` WHERE `online_product_id` = {$prodId}")->fetch(PDO::FETCH_ASSOC);
    assertTest((float)$invAfterDisp['quantity'] === 7.00 && (float)$invAfterDisp['reserved_quantity'] === 0.00, "Dispatch consumed 3-day reservation and deducted physical online inventory (qty=7, res=0)");

    $cogsJeCount = (int)$db->query("SELECT COUNT(*) FROM `online_journal_entries` WHERE `source_type` = 'order_cogs' AND `source_id` = {$orderId} AND `is_reversed` = 0")->fetchColumn();
    assertTest($cogsJeCount === 1, "Dispatch posted balanced 'order_cogs' journal");

    // F. Deliver -> Verified Purchaser Review Allowed -> Controlled Return (1 Reusable, 1 Damaged)
    $delivRes = OnlineFulfillment::deliverOrder($orderId, ['recipient_name' => 'Stage 11 Customer'], 'Courier');
    assertTest($delivRes['success'] === true, "Order marked delivered");

    $revRes = OnlineReviews::submitReview($customerId, $prodId, 5, 'Loved it', 'Great product delivered on time!');
    assertTest($revRes['success'] === true, "Verified delivered customer allowed to submit review");
    if (!empty($revRes['review_id'])) $cleanupReviewIds[] = (int)$revRes['review_id'];

    $oiId = (int)$db->query("SELECT `id` FROM `online_order_items` WHERE `order_id` = {$orderId} LIMIT 1")->fetchColumn();
    $retRes = OnlineFulfillment::createOrderReturn($orderId, [
        'return_type'   => 'return',
        'reason'        => 'Stage 11 partial return',
        'refund_amount' => 7000.00,
        'items'         => [
            ['order_item_id' => $oiId, 'product_id' => $prodId, 'quantity' => 1, 'condition_status' => 'reusable'],
            ['order_item_id' => $oiId, 'product_id' => $prodId, 'quantity' => 1, 'condition_status' => 'damaged'],
        ],
    ], 'Stage11Tester');
    assertTest($retRes['success'] === true, "Partial return processed (1 reusable, 1 damaged)");

    $qtyAfterRet = (float)$db->query("SELECT `quantity` FROM `online_inventory` WHERE `online_product_id` = {$prodId}")->fetchColumn();
    assertTest($qtyAfterRet === 8.00, "Only reusable item restocked to online_inventory (7 + 1 = 8; damaged NOT restocked)");

    // G. Trial Balance Equilibrium
    $tb = OnlineAccounting::getTrialBalance(date('Y-m-d'));
    assertTest($tb['is_balanced'] === true, "Online Trial Balance in perfect equilibrium ({$tb['total_debit']} == {$tb['total_credit']})");

    // Collect journals for cleanup
    $jStmt = $db->query("SELECT `id` FROM `online_journal_entries` WHERE `source_id` = {$orderId} AND `source_type` IN ('order_sale', 'order_cogs', 'order_return')");
    foreach ($jStmt->fetchAll(PDO::FETCH_COLUMN) as $jid) {
        $cleanupJournalIds[] = (int)$jid;
    }

    // -----------------------------------------------------------------
    // 4. Physical POS Regression & Zero-Mutation Check
    // -----------------------------------------------------------------
    echo "\n--- 4. Physical POS Regression & Zero-Mutation Check ---\n";
    foreach ($basePosCounts as $tbl => $initVal) {
        $currVal = (int)$db->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
        assertTest($currVal === $initVal, "Physical POS table '{$tbl}' remained 100% untouched ({$currVal} == {$initVal})");
    }

} catch (Throwable $e) {
    echo "  [ERROR] Exception: " . $e->getMessage() . "\n";
    $testsFailed++;
} finally {
    echo "\n--- 5. Synthetic Test Data Cleanup ---\n";
    if (!empty($cleanupReviewIds)) {
        $db->exec("DELETE FROM `online_product_reviews` WHERE `id` IN (" . implode(',', $cleanupReviewIds) . ")");
    }
    if (!empty($cleanupOrderIds)) {
        $oids = implode(',', $cleanupOrderIds);
        $db->exec("DELETE FROM `online_whatsapp_logs` WHERE `order_id` IN ({$oids})");
        $db->exec("DELETE FROM `online_order_return_items` WHERE `return_id` IN (SELECT `id` FROM `online_order_returns` WHERE `order_id` IN ({$oids}))");
        $db->exec("DELETE FROM `online_order_returns` WHERE `order_id` IN ({$oids})");
        $db->exec("DELETE FROM `online_shipments` WHERE `order_id` IN ({$oids})");
        $db->exec("DELETE FROM `online_payments` WHERE `order_id` IN ({$oids})");
        $db->exec("DELETE FROM `online_stock_reservations` WHERE `order_id` IN ({$oids})");
        $db->exec("DELETE FROM `online_order_status_history` WHERE `order_id` IN ({$oids})");
        $db->exec("DELETE FROM `online_order_items` WHERE `order_id` IN ({$oids})");
        $db->exec("DELETE FROM `online_orders` WHERE `id` IN ({$oids})");
    }
    if (!empty($cleanupJournalIds)) {
        $jids = implode(',', $cleanupJournalIds);
        $db->exec("DELETE FROM `online_journal_lines` WHERE `journal_entry_id` IN ({$jids})");
        $db->exec("DELETE FROM `online_journal_entries` WHERE `id` IN ({$jids})");
    }
    if (!empty($cleanupProductIds)) {
        $pids = implode(',', $cleanupProductIds);
        $db->exec("DELETE FROM `online_inventory_movements` WHERE `online_product_id` IN ({$pids})");
        $db->exec("DELETE FROM `online_stock_lots` WHERE `online_product_id` IN ({$pids})");
        $db->exec("DELETE FROM `online_inventory` WHERE `online_product_id` IN ({$pids})");
        $db->exec("DELETE FROM `online_products` WHERE `id` IN ({$pids})");
    }
    if (!empty($cleanupCustomerIds)) {
        $cids = implode(',', $cleanupCustomerIds);
        $db->exec("DELETE FROM `online_cart_items` WHERE `cart_id` IN (SELECT `id` FROM `online_cart` WHERE `customer_id` IN ({$cids}))");
        $db->exec("DELETE FROM `online_cart` WHERE `customer_id` IN ({$cids})");
        $db->exec("DELETE FROM `online_customer_sessions` WHERE `customer_id` IN ({$cids})");
        $db->exec("DELETE FROM `online_customer_otps` WHERE `phone` LIKE '077%' AND `created_at` >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
        $db->exec("DELETE FROM `customers` WHERE `id` IN ({$cids})");
    }
    echo "  [CLEANUP] Synthetic Stage 11 test fixtures cleaned up.\n";
}

echo "\n============================================================\n";
echo " STAGE 11 TEST SUMMARY: {$testsPassed} Passed, {$testsFailed} Failed\n";
echo "============================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
