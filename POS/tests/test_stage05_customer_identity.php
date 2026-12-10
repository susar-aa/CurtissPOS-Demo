<?php
/**
 * Curtiss POS - Stage 05 Automated CLI Test Suite
 * Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/OnlineCustomerAuth.php';
require_once __DIR__ . '/../core/OnlineCustomerProfile.php';
require_once __DIR__ . '/../core/Customer.php';

echo "============================================================\n";
echo " STAGE 05: CUSTOMER IDENTITY & PHONE OTP TEST SUITE\n";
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

// Track synthetic IDs for pristine cleanup
$createdCustomerIds = [];
$testPhones = ['0770001122', '0770009988', '0779998877'];

try {
    // -----------------------------------------------------------------
    // 1. Phone Normalization Engine
    // -----------------------------------------------------------------
    echo "--- 1. Phone Number Normalization Engine ---\n";

    $cases = [
        '0771234567'       => ['valid' => true,  'base9' => '771234567', 'local' => '0771234567', 'intl' => '+94771234567'],
        '+94771234567'     => ['valid' => true,  'base9' => '771234567', 'local' => '0771234567', 'intl' => '+94771234567'],
        '0094771234567'    => ['valid' => true,  'base9' => '771234567', 'local' => '0771234567', 'intl' => '+94771234567'],
        '94771234567'      => ['valid' => true,  'base9' => '771234567', 'local' => '0771234567', 'intl' => '+94771234567'],
        '771234567'        => ['valid' => true,  'base9' => '771234567', 'local' => '0771234567', 'intl' => '+94771234567'],
        '077-123 4567'     => ['valid' => true,  'base9' => '771234567', 'local' => '0771234567', 'intl' => '+94771234567'],
        '(077) 123-4567'   => ['valid' => true,  'base9' => '771234567', 'local' => '0771234567', 'intl' => '+94771234567'],
        '0712345678'       => ['valid' => true,  'base9' => '712345678', 'local' => '0712345678', 'intl' => '+94712345678'],
        '0112345678'       => ['valid' => true,  'base9' => '112345678', 'local' => '0112345678', 'intl' => '+94112345678'], // Landline
        '12345'            => ['valid' => false], // too short
        '077123456789'     => ['valid' => false], // too long
        'abcdefghij'       => ['valid' => false], // letters
        ''                 => ['valid' => false], // empty
    ];

    foreach ($cases as $input => $expected) {
        $inputStr = (string)$input;
        $norm = OnlineCustomerAuth::normalizePhone($inputStr);
        if ($expected['valid']) {
            assertTest(
                $norm['valid'] === true &&
                $norm['base9'] === $expected['base9'] &&
                $norm['canonical_local'] === $expected['local'] &&
                $norm['canonical_intl'] === $expected['intl'],
                "Phone normalization for '{$inputStr}' -> '{$expected['local']}'"
            );
        } else {
            assertTest(
                $norm['valid'] === false,
                "Phone normalization properly rejects invalid format '{$inputStr}'"
            );
        }
    }

    // -----------------------------------------------------------------
    // 2. OTP Generation, Expiry, Rate Limiting & Non-Disclosure
    // -----------------------------------------------------------------
    echo "\n--- 2. OTP Generation, Abuse Protection & Non-Disclosure ---\n";

    $phoneA = '0770001122';
    // Clean any prior synthetic OTPs for phoneA
    $db->prepare("DELETE FROM `online_customer_otps` WHERE `phone` = :phone")->execute([':phone' => $phoneA]);

    // Request 1
    $req1 = OnlineCustomerAuth::requestOtp($phoneA, '127.0.0.1');
    assertTest($req1['success'] === true, "First OTP request succeeds");
    assertTest(isset($req1['expires_in']) && $req1['expires_in'] === 300, "OTP expiry configured for 300 seconds (5 minutes)");
    assertTest(!isset($req1['customer_exists']), "Non-disclosure: does NOT reveal if customer exists");

    // Fetch the stored OTP code from DB
    $stmtOtp = $db->prepare("SELECT * FROM `online_customer_otps` WHERE `phone` = :phone ORDER BY `id` DESC LIMIT 1");
    $stmtOtp->execute([':phone' => $phoneA]);
    $otpRecord1 = $stmtOtp->fetch(PDO::FETCH_ASSOC);
    assertTest(!empty($otpRecord1['otp_code']) && strlen($otpRecord1['otp_code']) === 6, "OTP is 6-digit numeric string ({$otpRecord1['otp_code']})");
    assertTest((int)$otpRecord1['is_verified'] === 0, "OTP initial status is unverified (0)");

    // Test Cooldown protection: second request within 60s should be blocked
    $req2 = OnlineCustomerAuth::requestOtp($phoneA, '127.0.0.1');
    assertTest($req2['success'] === false && str_contains($req2['message'], 'Please wait'), "Cooldown blocks immediate second OTP request within 60s");

    // Test Expiry: artificially backdate created_at and expires_at
    $db->prepare("
        UPDATE `online_customer_otps`
        SET `expires_at` = DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        WHERE `id` = :id
    ")->execute([':id' => $otpRecord1['id']]);

    $verifyExpired = OnlineCustomerAuth::verifyOtp($phoneA, $otpRecord1['otp_code'], '127.0.0.1');
    assertTest($verifyExpired['success'] === false && str_contains($verifyExpired['message'], 'expired'), "Expired OTP verification is rejected");

    // Clean up OTP records for phoneA to test attempts
    $db->prepare("DELETE FROM `online_customer_otps` WHERE `phone` = :phone")->execute([':phone' => $phoneA]);

    // Request new OTP for attempt testing
    $req3 = OnlineCustomerAuth::requestOtp($phoneA, '127.0.0.1');
    $stmtOtp->execute([':phone' => $phoneA]);
    $otpRecord2 = $stmtOtp->fetch(PDO::FETCH_ASSOC);

    // Test Invalid Code
    $badVerify = OnlineCustomerAuth::verifyOtp($phoneA, '000000', '127.0.0.1');
    assertTest($badVerify['success'] === false && str_contains($badVerify['message'], 'Invalid verification code'), "Incorrect OTP code is rejected");

    // Check attempts counter incremented
    $stmtOtp->execute([':phone' => $phoneA]);
    $otpRecordAttempt = $stmtOtp->fetch(PDO::FETCH_ASSOC);
    assertTest((int)$otpRecordAttempt['attempts'] === 1, "Failed attempt counter incremented to 1");

    // Artificially max out attempts
    $db->prepare("UPDATE `online_customer_otps` SET `attempts` = 5 WHERE `id` = :id")->execute([':id' => $otpRecord2['id']]);
    $maxAttemptsVerify = OnlineCustomerAuth::verifyOtp($phoneA, $otpRecord2['otp_code'], '127.0.0.1');
    assertTest($maxAttemptsVerify['success'] === false && str_contains($maxAttemptsVerify['message'], 'Maximum verification attempts exceeded'), "Exceeding 5 attempts invalidates OTP");

    // -----------------------------------------------------------------
    // 3. Shared Customer Identity & Existing POS Customer Linking
    // -----------------------------------------------------------------
    echo "\n--- 3. Shared Customer Linking (No Duplicate Masters) ---\n";

    // Create a synthetic existing POS customer with phoneA
    $existingCode = 'CUST-POS-TEST-' . rand(1000, 9999);
    $db->prepare("
        INSERT INTO `customers` (
            `customer_code`, `name`, `phone`, `is_walkin`, `status`, `created_at`
        ) VALUES (
            :code, 'Pre-existing POS Customer', :phone, 0, 'active', NOW()
        )
    ")->execute([
        ':code'  => $existingCode,
        ':phone' => $phoneA
    ]);
    $existingPosCustId = (int)$db->lastInsertId();
    $createdCustomerIds[] = $existingPosCustId;

    assertTest($existingPosCustId > 0, "Created synthetic existing POS customer (ID: {$existingPosCustId})");

    // Clean OTPs and issue a fresh valid OTP
    $db->prepare("DELETE FROM `online_customer_otps` WHERE `phone` = :phone")->execute([':phone' => $phoneA]);
    $reqFresh = OnlineCustomerAuth::requestOtp($phoneA, '127.0.0.1');
    $stmtOtp->execute([':phone' => $phoneA]);
    $freshOtp = $stmtOtp->fetch(PDO::FETCH_ASSOC);

    // Verify OTP using an international formatted number for the same customer (+94770001122)
    $verifyLink = OnlineCustomerAuth::verifyOtp('+94770001122', $freshOtp['otp_code'], '127.0.0.1');
    assertTest($verifyLink['success'] === true, "Verified OTP using international format '+94770001122'");
    assertTest($verifyLink['customer_id'] === $existingPosCustId, "Linked directly to existing POS customer ID ({$existingPosCustId})");
    assertTest($verifyLink['is_new'] === false, "Recognized as existing customer (is_new = false)");

    // Verify no duplicate customer was created in customers table
    $countStmt = $db->prepare("SELECT COUNT(*) FROM `customers` WHERE `phone` = :phone OR `phone_normalized` = '770001122'");
    $countStmt->execute([':phone' => $phoneA]);
    $custCount = (int)$countStmt->fetchColumn();
    assertTest($custCount === 1, "Zero duplicate customer records: exactly 1 customer exists for phone");

    // Verify single-use enforcement: cannot verify same code again
    $reverify = OnlineCustomerAuth::verifyOtp($phoneA, $freshOtp['otp_code'], '127.0.0.1');
    assertTest($reverify['success'] === false, "Single-use enforcement: verified OTP cannot be reused");

    // -----------------------------------------------------------------
    // 4. New Customer Online Registration
    // -----------------------------------------------------------------
    echo "\n--- 4. New Online Customer Registration ---\n";

    $phoneB = '0770009988';
    $db->prepare("DELETE FROM `online_customer_otps` WHERE `phone` = :phone")->execute([':phone' => $phoneB]);
    $db->prepare("DELETE FROM `customers` WHERE `phone` = :phone OR `phone_normalized` = '770009988'")->execute([':phone' => $phoneB]);

    // Request OTP for new phone
    $reqNew = OnlineCustomerAuth::requestOtp($phoneB, '127.0.0.1');
    $stmtOtp->execute([':phone' => $phoneB]);
    $newOtp = $stmtOtp->fetch(PDO::FETCH_ASSOC);

    $verifyNew = OnlineCustomerAuth::verifyOtp($phoneB, $newOtp['otp_code'], '127.0.0.1');
    assertTest($verifyNew['success'] === true, "Verified OTP for new phone number");
    assertTest($verifyNew['is_new'] === true, "Correctly flagged as new registration (is_new = true)");
    $newCustomerId = (int)$verifyNew['customer_id'];
    $createdCustomerIds[] = $newCustomerId;

    assertTest($newCustomerId > 0, "New customer master created (ID: {$newCustomerId})");
    assertTest(str_starts_with($verifyNew['customer']['customer_code'], 'CUST-ONL-'), "New customer code follows 'CUST-ONL-' prefix ({$verifyNew['customer']['customer_code']})");

    // -----------------------------------------------------------------
    // 5. Customer Session Tokens & Authentication
    // -----------------------------------------------------------------
    echo "\n--- 5. Customer Session Tokens & Auth Resolution ---\n";

    $token = $verifyNew['token'];
    assertTest(!empty($token) && strlen($token) === 64, "Generated 64-character secure session token");

    // Resolve customer using token
    $resolvedCust = OnlineCustomerAuth::getAuthenticatedCustomer($token);
    assertTest($resolvedCust !== null && (int)$resolvedCust['id'] === $newCustomerId, "Resolved authenticated customer via token");

    // Logout
    OnlineCustomerAuth::logout($token);
    $resolvedAfterLogout = OnlineCustomerAuth::getAuthenticatedCustomer($token);
    assertTest($resolvedAfterLogout === null, "Logout successfully invalidates session token");

    // -----------------------------------------------------------------
    // 6. Customer Profile & Delivery Addresses
    // -----------------------------------------------------------------
    echo "\n--- 6. Customer Profile & Delivery Addresses ---\n";

    // Update Profile
    $profileUpdate = OnlineCustomerProfile::updateProfile($newCustomerId, [
        'name'  => 'Kamal Perera',
        'email' => 'kamal.test@kandykids.lk'
    ]);
    assertTest($profileUpdate['success'] === true, "Updated customer profile name and email");
    $updatedProfile = OnlineCustomerProfile::getProfile($newCustomerId);
    assertTest($updatedProfile['name'] === 'Kamal Perera', "Persisted profile name matches 'Kamal Perera'");
    assertTest($updatedProfile['email'] === 'kamal.test@kandykids.lk', "Persisted profile email matches");

    // Address 1: Add First Address (Should auto-become default)
    $addr1Result = OnlineCustomerProfile::saveAddress($newCustomerId, [
        'label'           => 'Home',
        'recipient_name'  => 'Kamal Perera',
        'recipient_phone' => '0770009988',
        'address_line1'   => 'No. 12, Peradeniya Road',
        'city'            => 'Kandy',
        'district'        => 'Kandy',
        'postal_code'     => '20000',
        'is_default'      => 0 // First address should auto-promote to 1
    ]);
    assertTest($addr1Result['success'] === true, "Added first delivery address (ID: {$addr1Result['address_id']})");
    $addr1Id = $addr1Result['address_id'];

    $addresses = OnlineCustomerProfile::getAddresses($newCustomerId);
    assertTest(count($addresses) === 1, "Customer address count is 1");
    assertTest((int)$addresses[0]['is_default'] === 1, "First address automatically marked as default");

    // Address 2: Add Second Address with is_default = 1
    $addr2Result = OnlineCustomerProfile::saveAddress($newCustomerId, [
        'label'           => 'Office',
        'recipient_name'  => 'Kamal Perera',
        'recipient_phone' => '0770009988',
        'address_line1'   => 'Level 4, Commercial Complex, Dalada Veediya',
        'city'            => 'Kandy',
        'district'        => 'Kandy',
        'postal_code'     => '20000',
        'is_default'      => 1
    ]);
    assertTest($addr2Result['success'] === true, "Added second delivery address with is_default = 1");
    $addr2Id = $addr2Result['address_id'];

    $addresses2 = OnlineCustomerProfile::getAddresses($newCustomerId);
    assertTest(count($addresses2) === 2, "Customer address count is 2");

    $defaultCount = 0;
    foreach ($addresses2 as $a) {
        if ((int)$a['id'] === $addr2Id) {
            assertTest((int)$a['is_default'] === 1, "Second address is now active default");
        }
        if ((int)$a['id'] === $addr1Id) {
            assertTest((int)$a['is_default'] === 0, "First address previous default was cleared");
        }
        if ((int)$a['is_default'] === 1) $defaultCount++;
    }
    assertTest($defaultCount === 1, "Exactly 1 default address exists");

    // Soft Delete Address 2 (default): should promote Address 1
    $delResult = OnlineCustomerProfile::deleteAddress($newCustomerId, $addr2Id);
    assertTest($delResult['success'] === true, "Soft-deleted address 2");

    $addresses3 = OnlineCustomerProfile::getAddresses($newCustomerId);
    assertTest(count($addresses3) === 1, "Remaining active address count is 1");
    assertTest((int)$addresses3[0]['id'] === $addr1Id && (int)$addresses3[0]['is_default'] === 1, "Remaining address 1 re-promoted to default");

    // -----------------------------------------------------------------
    // 7. Order History & Strict Financial Isolation
    // -----------------------------------------------------------------
    echo "\n--- 7. Order History & Strict Financial Isolation ---\n";

    // Insert synthetic online order
    $testOrderNum = 'ORD-TEST-' . rand(10000, 99999);
    $db->prepare("
        INSERT INTO `online_orders` (
            `order_number`, `customer_id`, `customer_name`, `customer_phone`, `delivery_address`,
            `district`, `city`, `subtotal`, `delivery_fee`, `total_amount`, `payment_method`,
            `payment_status`, `order_status`, `created_at`
        ) VALUES (
            :ord_num, :cid, 'Kamal Perera', '0770009988', 'No. 12, Peradeniya Road',
            'Kandy', 'Kandy', 4500.00, 350.00, 4850.00, 'cod', 'pending', 'processing', NOW()
        )
    ")->execute([
        ':ord_num' => $testOrderNum,
        ':cid'     => $newCustomerId
    ]);
    $testOrderId = (int)$db->lastInsertId();

    $custOnlineOrders = OnlineCustomerProfile::getCustomerOnlineOrders($newCustomerId);
    assertTest($custOnlineOrders['total_orders'] === 1, "Customer online orders count is 1");
    assertTest($custOnlineOrders['orders'][0]['order_number'] === $testOrderNum, "Online order number matches {$testOrderNum}");

    // Query POS in-store purchases
    $custPosInvoices = OnlineCustomerProfile::getCustomerPOSInvoices($newCustomerId);
    assertTest($custPosInvoices['total_invoices'] === 0, "POS in-store invoices count is 0 for newly registered online customer");
    assertTest($custPosInvoices['pos_total_spent'] === 0.00, "POS in-store total spent is 0.00 (Financial Isolation Preserved)");

    // Clean up synthetic online order
    $db->prepare("DELETE FROM `online_orders` WHERE `id` = :id")->execute([':id' => $testOrderId]);

} finally {
    // -----------------------------------------------------------------
    // 8. Pristine Cleanup of Synthetic Test Data
    // -----------------------------------------------------------------
    echo "\n--- 8. Cleanup Synthetic Test Fixtures ---\n";

    foreach ($testPhones as $p) {
        $db->prepare("DELETE FROM `online_customer_otps` WHERE `phone` = :phone")->execute([':phone' => $p]);
    }

    if (!empty($createdCustomerIds)) {
        foreach ($createdCustomerIds as $cid) {
            $db->prepare("DELETE FROM `online_customer_sessions` WHERE `customer_id` = :cid")->execute([':cid' => $cid]);
            $db->prepare("DELETE FROM `online_customer_addresses` WHERE `customer_id` = :cid")->execute([':cid' => $cid]);
            $db->prepare("DELETE FROM `customers` WHERE `id` = :cid")->execute([':cid' => $cid]);
        }
        echo "  [OK] Cleaned up synthetic test customer records.\n";
    }
}

echo "\n============================================================\n";
echo " STAGE 05 TEST RESULTS: {$testsPassed} PASSED, {$testsFailed} FAILED\n";
echo "============================================================\n";

if ($testsFailed > 0) {
    exit(1);
}
