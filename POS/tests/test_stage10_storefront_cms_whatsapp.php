<?php
/**
 * Curtiss POS - Stage 10 Automated CLI Test Suite
 * Public E-Commerce Storefront, CMS/SEO, Verified Reviews, WhatsApp & E2E Integration
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineStorefront.php';
require_once __DIR__ . '/../core/OnlineReviews.php';
require_once __DIR__ . '/../core/OnlineWhatsApp.php';
require_once __DIR__ . '/../core/OnlineOrder.php';
require_once __DIR__ . '/../core/OnlinePayment.php';
require_once __DIR__ . '/../core/OnlineFulfillment.php';
require_once __DIR__ . '/../core/OnlineAccounting.php';
require_once __DIR__ . '/../core/Audit.php';

echo "============================================================\n";
echo " STAGE 10: STOREFRONT CMS, SEO, REVIEWS, WHATSAPP & E2E\n";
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

class MockCliWhatsAppProvider implements WhatsAppProviderInterface
{
    public array $sentMessages = [];
    public function send(string $phone, string $message, ?string $templateId = null, array $vars = []): array
    {
        $this->sentMessages[] = ['phone' => $phone, 'message' => $message];
        return ['success' => true, 'provider_message_id' => 'MOCK-WA-' . count($this->sentMessages)];
    }
}

// Track synthetic IDs for clean teardown
$cleanupProductIds = [];
$cleanupVariantIds = [];
$cleanupInvIds = [];
$cleanupBannerIds = [];
$cleanupReviewIds = [];
$cleanupCustomerIds = [];
$cleanupOrderIds = [];
$cleanupJournalIds = [];
$cleanupWaLogIds = [];

// Record physical POS baseline
$initSales = (int)$db->query("SELECT COUNT(*) FROM `sales`")->fetchColumn();
$initJournals = (int)$db->query("SELECT COUNT(*) FROM `journal_entries`")->fetchColumn();
$initLines = (int)$db->query("SELECT COUNT(*) FROM `journal_lines`")->fetchColumn();
$initBranchInv = (int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn();
$initLots = (int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn();

try {
    // -----------------------------------------------------------------
    // 1. Schema & Migration Verification
    // -----------------------------------------------------------------
    echo "--- 1. Schema & Migration Verification ---\n";
    foreach (['online_homepage_sections', 'online_banners', 'online_product_reviews', 'online_whatsapp_templates', 'online_whatsapp_logs'] as $tbl) {
        $st = $db->query("SHOW TABLES LIKE '{$tbl}'");
        assertTest($st->rowCount() === 1, "Table '{$tbl}' exists");
    }

    $secCount = (int)$db->query("SELECT COUNT(*) FROM `online_homepage_sections`")->fetchColumn();
    assertTest($secCount >= 10, "Seeded >= 10 homepage sections (found {$secCount})");

    $tplCount = (int)$db->query("SELECT COUNT(*) FROM `online_whatsapp_templates`")->fetchColumn();
    assertTest($tplCount >= 10, "Seeded >= 10 WhatsApp notification templates (found {$tplCount})");

    $custCols = $db->query("SHOW COLUMNS FROM `customers`")->fetchAll(PDO::FETCH_COLUMN);
    assertTest(in_array('whatsapp_opt_in', $custCols, true), "'customers.whatsapp_opt_in' column exists");

    // -----------------------------------------------------------------
    // 2. Homepage CMS & Banners Configuration
    // -----------------------------------------------------------------
    echo "\n--- 2. Homepage CMS & Banners Configuration ---\n";
    $sections = OnlineStorefront::getHomepageSections(false);
    $firstSec = $sections[0];
    $origTitle = $firstSec['title'];
    $updSec = OnlineStorefront::saveHomepageSection([
        'id'         => (int)$firstSec['id'],
        'title'      => 'Stage 10 Test Banner Section',
        'sort_order' => (int)$firstSec['sort_order'],
        'is_visible' => 1,
        'max_items'  => 5,
    ], 'TestRunner');
    assertTest($updSec['success'] === true, "Homepage section updated successfully");

    // Restore original title
    OnlineStorefront::saveHomepageSection([
        'id'         => (int)$firstSec['id'],
        'title'      => $origTitle,
        'sort_order' => (int)$firstSec['sort_order'],
        'is_visible' => 1,
        'max_items'  => (int)$firstSec['max_items'],
    ], 'TestRunner');

    $banRes = OnlineStorefront::saveBanner([
        'title'      => 'Stage 10 Promo Banner',
        'subtitle'   => 'Test Banner Subtitle',
        'badge_text' => 'TEST',
        'cta_label'  => 'Shop',
        'cta_url'    => 'shop.php',
        'position'   => 'hero',
        'is_active'  => 1,
    ], 'TestRunner');
    assertTest($banRes['success'] === true && !empty($banRes['banner_id']), "Promotional banner created (ID: {$banRes['banner_id']})");
    $cleanupBannerIds[] = (int)$banRes['banner_id'];

    $delOk = OnlineStorefront::deleteBanner((int)$banRes['banner_id'], 'TestRunner');
    assertTest($delOk === true, "Promotional banner soft-deleted successfully");

    $populated = OnlineStorefront::getPopulatedHomepage();
    assertTest(count($populated) >= 1, "Populated homepage sections returned cleanly");

    // -----------------------------------------------------------------
    // 3. Public Catalog & Draft/Inactive Hiding
    // -----------------------------------------------------------------
    echo "\n--- 3. Public Catalog & Draft/Inactive Product Hiding ---\n";
    $ts = time();
    $insProd = $db->prepare("
        INSERT INTO `online_products` (
            `name`, `slug`, `brand_id`, `main_category_id`, `selling_price`, `cost_price`,
            `barcode`, `seo_title`, `seo_description`, `is_featured`, `status`, `created_at`
        ) VALUES (
            :name, :slug, 1, 1, 2500.00, 1500.00,
            :bc, :stitle, :sdesc, 1, :status, NOW()
        )
    ");

    $activeSlug = "stage10-active-prod-{$ts}";
    $draftSlug = "stage10-draft-prod-{$ts}";
    $inactiveSlug = "stage10-inactive-prod-{$ts}";

    $insProd->execute([':name' => "Stage 10 Active Bottle {$ts}", ':slug' => $activeSlug, ':bc' => "BC-S10A-{$ts}", ':stitle' => 'Active Bottle SEO', ':sdesc' => 'Active SEO desc', ':status' => 'active']);
    $activeProdId = (int)$db->lastInsertId();
    $cleanupProductIds[] = $activeProdId;

    $insProd->execute([':name' => "Stage 10 Draft Item {$ts}", ':slug' => $draftSlug, ':bc' => "BC-S10D-{$ts}", ':stitle' => 'Draft SEO', ':sdesc' => 'Draft desc', ':status' => 'draft']);
    $draftProdId = (int)$db->lastInsertId();
    $cleanupProductIds[] = $draftProdId;

    $insProd->execute([':name' => "Stage 10 Inactive Item {$ts}", ':slug' => $inactiveSlug, ':bc' => "BC-S10I-{$ts}", ':stitle' => 'Inactive SEO', ':sdesc' => 'Inactive desc', ':status' => 'inactive']);
    $inactiveProdId = (int)$db->lastInsertId();
    $cleanupProductIds[] = $inactiveProdId;

    // Seed online inventory for active product: qty 10, reserved 3 => available 7
    $db->prepare("INSERT INTO `online_inventory` (`online_product_id`, `online_variant_id`, `quantity`, `reserved_quantity`, `created_at`) VALUES (:pid, NULL, 10.00, 3.00, NOW())")
       ->execute([':pid' => $activeProdId]);
    $cleanupInvIds[] = (int)$db->lastInsertId();

    $searchRes = OnlineStorefront::getPublicProducts(['search' => "Stage 10"], 1, 20);
    $foundSlugs = array_column($searchRes['products'], 'slug');
    assertTest(in_array($activeSlug, $foundSlugs, true), "Public catalog returns active product");
    assertTest(!in_array($draftSlug, $foundSlugs, true), "Public catalog hides draft product");
    assertTest(!in_array($inactiveSlug, $foundSlugs, true), "Public catalog hides inactive product");

    $pubDetail = OnlineStorefront::getPublicProduct($activeSlug);
    assertTest($pubDetail !== null && (float)$pubDetail['simple_available_stock'] === 7.00, "Public product detail shows live available stock (10 - 3 = 7)");
    assertTest(OnlineStorefront::getPublicProduct($draftSlug) === null, "Draft product detail returns null (404)");
    assertTest(OnlineStorefront::getPublicProduct($inactiveSlug) === null, "Inactive product detail returns null (404)");

    // -----------------------------------------------------------------
    // 4. SEO Defaults, XML Sitemap & Robots.txt
    // -----------------------------------------------------------------
    echo "\n--- 4. SEO Defaults, XML Sitemap & Robots.txt ---\n";
    $xml = OnlineStorefront::renderSitemapXml('https://kandykids.lk');
    assertTest(str_contains($xml, '<urlset') && str_contains($xml, $activeSlug), "XML Sitemap includes active product URL");
    assertTest(!str_contains($xml, $draftSlug) && !str_contains($xml, $inactiveSlug), "XML Sitemap excludes draft and inactive products");
    assertTest(file_exists(__DIR__ . '/../../Website/robots.txt'), "Website/robots.txt exists");

    // -----------------------------------------------------------------
    // 5. Verified-Purchaser Product Reviews & Moderation
    // -----------------------------------------------------------------
    echo "\n--- 5. Verified-Purchaser Reviews & Moderation ---\n";
    $custStmt = $db->prepare("INSERT INTO `customers` (`customer_code`, `name`, `phone`, `whatsapp_opt_in`, `created_at`) VALUES (:code, :name, :phone, 1, NOW())");
    $custStmt->execute([':code' => "CUST-S10A-{$ts}", ':name' => 'Non Buyer', ':phone' => '0771000001']);
    $nonBuyerId = (int)$db->lastInsertId();
    $cleanupCustomerIds[] = $nonBuyerId;

    $custStmt->execute([':code' => "CUST-S10B-{$ts}", ':name' => 'Verified Buyer', ':phone' => '0771000002']);
    $buyerId = (int)$db->lastInsertId();
    $cleanupCustomerIds[] = $buyerId;

    // Non-buyer must be rejected
    $nonBuyerRev = OnlineReviews::submitReview($nonBuyerId, $activeProdId, 5, 'Great', 'Never bought it');
    assertTest($nonBuyerRev['success'] === false, "Non-purchaser review blocked");

    // Create order in 'processing' status (not yet delivered) -> must still block review
    $ordStmt = $db->prepare("
        INSERT INTO `online_orders` (
            `order_number`, `customer_id`, `customer_name`, `customer_phone`,
            `delivery_address`, `district`, `city`, `payment_method`, `payment_status`, `order_status`,
            `subtotal`, `delivery_fee`, `discount_amount`, `total_amount`, `created_at`
        ) VALUES (
            :onum, :cid, 'Verified Buyer', '0771000002',
            '123 Road', 'Kandy', 'Kandy', 'cod', 'paid', :ost,
            2500.00, 0.00, 0.00, 2500.00, NOW()
        )
    ");
    $ordNumRev = "ORD-S10-REV-{$ts}";
    $ordStmt->execute([':onum' => $ordNumRev, ':cid' => $buyerId, ':ost' => 'processing']);
    $revOrderId = (int)$db->lastInsertId();
    $cleanupOrderIds[] = $revOrderId;

    $db->prepare("
        INSERT INTO `online_order_items` (`order_id`, `online_product_id`, `product_title`, `sku`, `unit_price`, `unit_cost`, `quantity`, `subtotal`, `created_at`)
        VALUES (:oid, :pid, 'Stage 10 Active Bottle', 'SKU', 2500.00, 1500.00, 1, 2500.00, NOW())
    ")->execute([':oid' => $revOrderId, ':pid' => $activeProdId]);

    $notDelivRev = OnlineReviews::submitReview($buyerId, $activeProdId, 5, 'Early', 'Not delivered yet');
    assertTest($notDelivRev['success'] === false, "Undelivered order review blocked");

    // Mark order as delivered -> review now allowed
    $db->prepare("UPDATE `online_orders` SET `order_status` = 'delivered' WHERE `id` = :id")->execute([':id' => $revOrderId]);
    $validRev = OnlineReviews::submitReview($buyerId, $activeProdId, 5, 'Excellent quality', 'Very happy with this bottle!');
    assertTest($validRev['success'] === true && $validRev['moderation_status'] === 'pending', "Verified delivered purchaser review submitted (status: pending)");
    $revId = (int)$validRev['review_id'];
    $cleanupReviewIds[] = $revId;

    // Duplicate review blocked
    $dupRev = OnlineReviews::submitReview($buyerId, $activeProdId, 4, 'Again', 'Duplicate spam review');
    assertTest($dupRev['success'] === false, "Duplicate review for same order/product blocked");

    // Pending review hidden from public
    $pubRevsBefore = OnlineReviews::getProductReviews($activeProdId);
    assertTest($pubRevsBefore['total_reviews'] === 0, "Pending review hidden from public product page");

    // Reject without reason blocked
    $badRej = OnlineReviews::moderateReview($revId, 'rejected', '', 'TestAdmin');
    assertTest($badRej['success'] === false, "Review rejection without mandatory reason blocked");

    // Approve review -> visible on public product page
    $appRes = OnlineReviews::moderateReview($revId, 'approved', '', 'TestAdmin');
    assertTest($appRes['success'] === true, "Review approved by admin");
    $pubRevsAfter = OnlineReviews::getProductReviews($activeProdId);
    assertTest($pubRevsAfter['total_reviews'] === 1 && $pubRevsAfter['avg_rating'] === 5.0, "Approved verified review visible publicly with 5.0 rating");

    // -----------------------------------------------------------------
    // 6. WhatsApp Notification Abstraction (Safe Unconfigured & Mock)
    // -----------------------------------------------------------------
    echo "\n--- 6. WhatsApp Notification Foundation ---\n";
    // Unconfigured mode must log skipped_unconfigured without throwing
    $waUnconf = OnlineWhatsApp::dispatchEvent('order_placed', '0771000002', [
        'customer_name' => 'Verified Buyer',
        'order_number'  => $ordNumRev,
        'total_amount'  => '2,500.00',
    ], $revOrderId, $buyerId);
    assertTest($waUnconf['success'] === true && $waUnconf['status'] === 'skipped_unconfigured', "Unconfigured WhatsApp safely logged 'skipped_unconfigured'");
    if (!empty($waUnconf['log_id'])) $cleanupWaLogIds[] = (int)$waUnconf['log_id'];

    // Opt-out customer check
    $db->prepare("UPDATE `customers` SET `whatsapp_opt_in` = 0 WHERE `id` = :id")->execute([':id' => $buyerId]);
    $waOptOut = OnlineWhatsApp::dispatchEvent('order_packed', '0771000002', [
        'customer_name' => 'Verified Buyer',
        'order_number'  => $ordNumRev,
    ], $revOrderId, $buyerId);
    assertTest($waOptOut['success'] === true && $waOptOut['status'] === 'skipped_opt_out', "Opted-out customer skipped with 'skipped_opt_out'");
    if (!empty($waOptOut['log_id'])) $cleanupWaLogIds[] = (int)$waOptOut['log_id'];

    // Mock provider dispatch
    $db->prepare("UPDATE `customers` SET `whatsapp_opt_in` = 1 WHERE `id` = :id")->execute([':id' => $buyerId]);
    $mockWa = new MockCliWhatsAppProvider();
    OnlineWhatsApp::setProviderOverride($mockWa);
    $waMockRes = OnlineWhatsApp::dispatchEvent('order_dispatched', '0771000002', [
        'customer_name'   => 'Verified Buyer',
        'order_number'    => $ordNumRev,
        'courier_name'    => 'Domex Express',
        'tracking_number' => 'DMX-999',
        'tracking_url'    => 'https://kandykids.lk/track.php',
    ], $revOrderId, $buyerId);
    OnlineWhatsApp::setProviderOverride(null);
    assertTest($waMockRes['success'] === true && $waMockRes['status'] === 'sent' && count($mockWa->sentMessages) === 1, "Mock WhatsApp provider rendered placeholders and logged 'sent'");
    if (!empty($waMockRes['log_id'])) $cleanupWaLogIds[] = (int)$waMockRes['log_id'];

    // -----------------------------------------------------------------
    // 7. End-to-End Lifecycle Integration (Order -> Dispatch -> Return -> Accounting)
    // -----------------------------------------------------------------
    echo "\n--- 7. End-to-End Lifecycle & Accounting Integration ---\n";
    // Add stock lot for dispatch FIFO consumption
    $db->prepare("
        INSERT INTO `online_stock_lots` (`online_product_id`, `lot_number`, `unit_cost`, `initial_quantity`, `remaining_quantity`, `status`, `created_at`)
        VALUES (:pid, :lnum, 1500.00, 10.00, 10.00, 'active', NOW())
    ")->execute([':pid' => $activeProdId, ':lnum' => "LOT-S10-{$ts}"]);
    $lotId = (int)$db->lastInsertId();

    $e2eOrder = OnlineOrder::createOrder([
        'customer_id'      => $buyerId,
        'customer_name'    => 'Verified Buyer',
        'customer_phone'   => '0771000002',
        'delivery_address' => '45 Peradeniya Rd',
        'district'         => 'Kandy',
        'city'             => 'Kandy',
        'payment_method'   => 'cod',
        'items'            => [
            [
                'product_id'    => $activeProdId,
                'variant_id'    => null,
                'product_title' => "Stage 10 Active Bottle {$ts}",
                'sku'           => "BC-S10A-{$ts}",
                'unit_price'    => 2500.00,
                'quantity'      => 2,
            ]
        ],
    ]);
    assertTest($e2eOrder['success'] === true && !empty($e2eOrder['order_id']), "E2E COD order created (Order ID: {$e2eOrder['order_id']})");
    $e2eOrderId = (int)$e2eOrder['order_id'];
    $cleanupOrderIds[] = $e2eOrderId;

    // Verify order_sale journal auto-posted without duplicate
    $saleJeStmt = $db->prepare("SELECT `id` FROM `online_journal_entries` WHERE `source_type` = 'order_sale' AND `source_id` = :oid AND `is_reversed` = 0");
    $saleJeStmt->execute([':oid' => $e2eOrderId]);
    $saleJes = $saleJeStmt->fetchAll(PDO::FETCH_COLUMN);
    assertTest(count($saleJes) === 1, "COD order auto-posted single balanced 'order_sale' journal");
    foreach ($saleJes as $jid) $cleanupJournalIds[] = (int)$jid;

    // Pack & Dispatch -> auto-posts COGS journal
    OnlineFulfillment::packOrder($e2eOrderId, 'TestRunner');
    $dispRes = OnlineFulfillment::dispatchOrder($e2eOrderId, [
        'courier_name'    => 'Domex Express',
        'tracking_number' => "TRK-S10-{$ts}",
    ], 'TestRunner');
    assertTest($dispRes['success'] === true, "E2E order dispatched cleanly");

    $cogsJeStmt = $db->prepare("SELECT `id` FROM `online_journal_entries` WHERE `source_type` = 'order_cogs' AND `source_id` = :oid AND `is_reversed` = 0");
    $cogsJeStmt->execute([':oid' => $e2eOrderId]);
    $cogsJes = $cogsJeStmt->fetchAll(PDO::FETCH_COLUMN);
    assertTest(count($cogsJes) === 1, "Dispatch auto-posted single balanced 'order_cogs' journal");
    foreach ($cogsJes as $jid) $cleanupJournalIds[] = (int)$jid;

    // Return -> auto-posts order_return journal
    $oiRow = $db->query("SELECT `id` FROM `online_order_items` WHERE `order_id` = {$e2eOrderId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $retRes = OnlineFulfillment::createOrderReturn($e2eOrderId, [
        'return_type' => 'return',
        'reason'      => 'Stage 10 E2E return test',
        'items'       => [
            [
                'order_item_id'    => (int)$oiRow['id'],
                'product_id'       => $activeProdId,
                'quantity'         => 1,
                'condition_status' => 'reusable',
            ]
        ],
    ], 'TestRunner');
    assertTest($retRes['success'] === true, "E2E order return processed cleanly");

    $retJeStmt = $db->prepare("SELECT `id` FROM `online_journal_entries` WHERE `source_type` = 'order_return' AND `source_id` = :oid AND `is_reversed` = 0");
    $retJeStmt->execute([':oid' => $e2eOrderId]);
    $retJes = $retJeStmt->fetchAll(PDO::FETCH_COLUMN);
    assertTest(count($retJes) === 1, "Return auto-posted single balanced 'order_return' journal");
    foreach ($retJes as $jid) $cleanupJournalIds[] = (int)$jid;

    // Trial balance equilibrium check
    $tb = OnlineAccounting::getTrialBalance(date('Y-m-d'));
    assertTest($tb['is_balanced'] === true, "Trial balance remains in perfect equilibrium ({$tb['total_debit']} == {$tb['total_credit']})");

    // -----------------------------------------------------------------
    // 8. Isolation from Physical POS
    // -----------------------------------------------------------------
    echo "\n--- 8. Strict Isolation from Physical POS ---\n";
    assertTest((int)$db->query("SELECT COUNT(*) FROM `sales`")->fetchColumn() === $initSales, "Physical POS 'sales' untouched");
    assertTest((int)$db->query("SELECT COUNT(*) FROM `journal_entries`")->fetchColumn() === $initJournals, "Physical POS 'journal_entries' untouched");
    assertTest((int)$db->query("SELECT COUNT(*) FROM `journal_lines`")->fetchColumn() === $initLines, "Physical POS 'journal_lines' untouched");
    assertTest((int)$db->query("SELECT COUNT(*) FROM `branch_inventory`")->fetchColumn() === $initBranchInv, "Physical POS 'branch_inventory' untouched");
    assertTest((int)$db->query("SELECT COUNT(*) FROM `product_lots`")->fetchColumn() === $initLots, "Physical POS 'product_lots' untouched");

} catch (Throwable $e) {
    echo "  [ERROR] Exception: " . $e->getMessage() . "\n";
    $testsFailed++;
} finally {
    echo "\n--- 9. Synthetic Test Data Cleanup ---\n";
    if (!empty($cleanupReviewIds)) {
        $db->exec("DELETE FROM `online_product_reviews` WHERE `id` IN (" . implode(',', $cleanupReviewIds) . ")");
    }
    if (!empty($cleanupWaLogIds)) {
        $db->exec("DELETE FROM `online_whatsapp_logs` WHERE `id` IN (" . implode(',', $cleanupWaLogIds) . ")");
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
    if (!empty($cleanupBannerIds)) {
        $db->exec("DELETE FROM `online_banners` WHERE `id` IN (" . implode(',', $cleanupBannerIds) . ")");
    }
    if (!empty($cleanupCustomerIds)) {
        $db->exec("DELETE FROM `customers` WHERE `id` IN (" . implode(',', $cleanupCustomerIds) . ")");
    }
    echo "  [CLEANUP] Synthetic test fixtures cleaned up.\n";
}

echo "\n============================================================\n";
echo " STAGE 10 TEST SUMMARY: {$testsPassed} Passed, {$testsFailed} Failed\n";
echo "============================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
