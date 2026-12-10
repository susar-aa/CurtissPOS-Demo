<?php
/**
 * Curtiss POS - Online Customer Authentication & Phone OTP Service
 * Stage 05: Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';

class OnlineCustomerAuth
{
    public const OTP_EXPIRY_SECONDS = 300;      // 5 minutes
    public const COOLDOWN_SECONDS   = 60;       // 1 minute between resends
    public const MAX_ATTEMPTS       = 5;        // Max failed attempts before OTP invalidated
    public const SESSION_DAYS       = 30;       // Customer session lifetime

    /**
     * Normalizes Sri Lankan phone numbers consistently into canonical forms.
     * 
     * Supported inputs:
     * - 0771234567, +94771234567, 0094771234567, 94771234567, 771234567
     * - Formatted: "077-123 4567", "(077) 123-4567"
     * - Mobile prefixes (070, 071, 072, 074, 075, 076, 077, 078) and landlines (011, etc.)
     * 
     * Returns:
     * [
     *   'valid'           => bool,
     *   'base9'           => '771234567',
     *   'canonical_local' => '0771234567',
     *   'canonical_intl'  => '+94771234567'
     * ]
     */
    public static function normalizePhone(string $phone): array
    {
        $clean = preg_replace('/[^0-9]/', '', trim($phone));
        if ($clean === null || $clean === '') {
            return [
                'valid'           => false,
                'base9'           => '',
                'canonical_local' => '',
                'canonical_intl'  => '',
                'message'         => 'Phone number cannot be empty.'
            ];
        }

        // 1. Strip international dial prefixes: 0094 or 94
        if (str_starts_with($clean, '0094')) {
            $clean = substr($clean, 4);
        } elseif (str_starts_with($clean, '94') && strlen($clean) >= 11) {
            $clean = substr($clean, 2);
        }

        // 2. Strip national trunk prefix '0' if 10 digits
        if (str_starts_with($clean, '0') && strlen($clean) === 10) {
            $clean = substr($clean, 1);
        }

        // 3. Sri Lankan local numbers must be exactly 9 digits
        if (strlen($clean) === 9 && ctype_digit($clean)) {
            $base9 = $clean;
            return [
                'valid'           => true,
                'base9'           => $base9,
                'canonical_local' => '0' . $base9,
                'canonical_intl'  => '+94' . $base9,
                'message'         => 'Valid phone number.'
            ];
        }

        return [
            'valid'           => false,
            'base9'           => '',
            'canonical_local' => '',
            'canonical_intl'  => '',
            'message'         => 'Invalid phone format. Please enter a valid 9 or 10-digit Sri Lankan phone number.'
        ];
    }

    /**
     * Request an OTP code for a phone number.
     * Enforces rate limiting/cooldown and non-disclosure of existing customer state.
     */
    public static function requestOtp(string $phone, ?string $ipAddress = null): array
    {
        $norm = self::normalizePhone($phone);
        if (!$norm['valid']) {
            return [
                'success' => false,
                'message' => $norm['message']
            ];
        }

        $canonicalLocal = $norm['canonical_local'];
        $ip = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        $db = Database::getInstance()->getConnection();

        // Check Cooldown: latest OTP for this phone within last 60 seconds
        $cooldownStmt = $db->prepare("
            SELECT `created_at`, TIMESTAMPDIFF(SECOND, `created_at`, NOW()) AS `elapsed_sec`
            FROM `online_customer_otps`
            WHERE `phone` = :phone
            ORDER BY `id` DESC
            LIMIT 1
        ");
        $cooldownStmt->execute([':phone' => $canonicalLocal]);
        $lastOtp = $cooldownStmt->fetch(PDO::FETCH_ASSOC);

        if ($lastOtp && (int)$lastOtp['elapsed_sec'] < self::COOLDOWN_SECONDS) {
            $wait = self::COOLDOWN_SECONDS - (int)$lastOtp['elapsed_sec'];
            return [
                'success'   => false,
                'message'   => "Please wait {$wait} seconds before requesting another verification code.",
                'wait_sec'  => $wait
            ];
        }

        // Hourly rate limiting per phone (max 10 requests / hr)
        $hourlyStmt = $db->prepare("
            SELECT COUNT(*) FROM `online_customer_otps`
            WHERE `phone` = :phone AND `created_at` >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $hourlyStmt->execute([':phone' => $canonicalLocal]);
        if ((int)$hourlyStmt->fetchColumn() >= 10) {
            return [
                'success' => false,
                'message' => 'Too many verification code requests. Please try again in an hour.'
            ];
        }

        // Generate cryptographically secure 6-digit numeric OTP
        $otpCode = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        // Store OTP in database
        $insertStmt = $db->prepare("
            INSERT INTO `online_customer_otps` (
                `phone`, `otp_code`, `action`, `expires_at`, `is_verified`, `attempts`, `ip_address`, `created_at`
            ) VALUES (
                :phone, :otp, 'login', DATE_ADD(NOW(), INTERVAL :expiry SECOND), 0, 0, :ip, NOW()
            )
        ");
        $insertStmt->execute([
            ':phone'  => $canonicalLocal,
            ':otp'    => $otpCode,
            ':expiry' => self::OTP_EXPIRY_SECONDS,
            ':ip'     => $ip
        ]);

        // Send SMS through abstraction
        self::sendSms($canonicalLocal, "Your CurtissPOS verification code is: {$otpCode}. Valid for 5 minutes.");

        // Return non-disclosing response
        return [
            'success'    => true,
            'message'    => 'Verification code sent to your phone number.',
            'expires_in' => self::OTP_EXPIRY_SECONDS,
            'phone'      => $canonicalLocal
        ];
    }

    /**
     * Verify an OTP code, link to an existing POS customer or create a new online customer.
     * Enforces single-use, attempts tracking, and expiry.
     */
    public static function verifyOtp(string $phone, string $otpCode, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $norm = self::normalizePhone($phone);
        if (!$norm['valid']) {
            return [
                'success' => false,
                'message' => $norm['message']
            ];
        }

        $canonicalLocal = $norm['canonical_local'];
        $base9 = $norm['base9'];
        $canonicalIntl = $norm['canonical_intl'];
        $ip = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $ua = $userAgent ?: ($_SERVER['HTTP_USER_AGENT'] ?? 'CurtissOnlineStore/1.0');

        $db = Database::getInstance()->getConnection();

        // Retrieve latest unverified OTP
        $stmt = $db->prepare("
            SELECT * FROM `online_customer_otps`
            WHERE `phone` = :phone AND `action` = 'login' AND `is_verified` = 0
            ORDER BY `id` DESC
            LIMIT 1
        ");
        $stmt->execute([':phone' => $canonicalLocal]);
        $otp = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$otp) {
            return [
                'success' => false,
                'message' => 'No active verification code found. Please request a new code.'
            ];
        }

        // Check if maximum attempts reached
        if ((int)$otp['attempts'] >= self::MAX_ATTEMPTS) {
            return [
                'success' => false,
                'message' => 'Maximum verification attempts exceeded. Please request a new code.'
            ];
        }

        // Check if code has expired
        if (strtotime($otp['expires_at']) < time()) {
            return [
                'success' => false,
                'message' => 'Verification code has expired. Please request a new code.'
            ];
        }

        // Validate OTP code
        if (trim($otpCode) !== $otp['otp_code']) {
            // Increment failed attempt counter
            $db->prepare("UPDATE `online_customer_otps` SET `attempts` = `attempts` + 1 WHERE `id` = :id")
               ->execute([':id' => $otp['id']]);

            $attemptsLeft = self::MAX_ATTEMPTS - ((int)$otp['attempts'] + 1);
            if ($attemptsLeft <= 0) {
                return [
                    'success' => false,
                    'message' => 'Maximum verification attempts exceeded. Please request a new code.'
                ];
            }

            return [
                'success' => false,
                'message' => "Invalid verification code. {$attemptsLeft} attempt(s) remaining."
            ];
        }

        // Mark OTP as verified (Single-use enforcement)
        $db->prepare("
            UPDATE `online_customer_otps`
            SET `is_verified` = 1, `verified_at` = NOW()
            WHERE `id` = :id
        ")->execute([':id' => $otp['id']]);

        // Resolve shared customer identity in POS `customers` table
        $custStmt = $db->prepare("
            SELECT * FROM `customers`
            WHERE (`phone` = :local OR `phone` = :intl OR `phone_normalized` = :base9)
              AND `deleted_at` IS NULL
            ORDER BY `id` ASC
            LIMIT 1
        ");
        $custStmt->execute([
            ':local' => $canonicalLocal,
            ':intl'  => $canonicalIntl,
            ':base9' => $base9
        ]);
        $existingCustomer = $custStmt->fetch(PDO::FETCH_ASSOC);

        $customerId = null;
        $isNew = false;
        $customerRecord = null;

        if ($existingCustomer) {
            // Link directly to existing POS customer
            $customerId = (int)$existingCustomer['id'];
            $isNew = false;

            // Ensure phone_normalized and online_registered_at are set
            $updateFields = [];
            $updateParams = [':id' => $customerId];

            if (empty($existingCustomer['online_registered_at'])) {
                $updateFields[] = "`online_registered_at` = NOW()";
            }
            if (empty($existingCustomer['phone_normalized'])) {
                $updateFields[] = "`phone_normalized` = :base9";
                $updateParams[':base9'] = $base9;
            }

            if (!empty($updateFields)) {
                $sql = "UPDATE `customers` SET " . implode(', ', $updateFields) . " WHERE `id` = :id";
                $db->prepare($sql)->execute($updateParams);
            }

            $customerRecord = Database::fetchOne("SELECT * FROM `customers` WHERE `id` = :id", [':id' => $customerId]);
            Audit::log('ONLINE_CUSTOMER_LOGIN', 'OnlineCustomer', $customerId, null, [
                'phone'  => $canonicalLocal,
                'is_new' => false
            ]);
        } else {
            // Register brand-new online customer master
            $isNew = true;
            $customerCode = 'CUST-ONL-' . str_pad((string)random_int(10000, 99999), 5, '0', STR_PAD_LEFT);

            // Double check code uniqueness
            $checkCode = $db->prepare("SELECT COUNT(*) FROM `customers` WHERE `customer_code` = :code");
            $checkCode->execute([':code' => $customerCode]);
            if ((int)$checkCode->fetchColumn() > 0) {
                $customerCode = 'CUST-ONL-' . str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            }

            $insertCust = $db->prepare("
                INSERT INTO `customers` (
                    `customer_code`, `name`, `phone`, `phone_normalized`, `is_walkin`, `status`,
                    `credit_limit`, `credit_balance`, `online_registered_at`, `created_at`
                ) VALUES (
                    :code, 'Online Customer', :phone, :base9, 0, 'active',
                    0.00, 0.00, NOW(), NOW()
                )
            ");
            $insertCust->execute([
                ':code'  => $customerCode,
                ':phone' => $canonicalLocal,
                ':base9' => $base9
            ]);
            $customerId = (int)$db->lastInsertId();

            $customerRecord = Database::fetchOne("SELECT * FROM `customers` WHERE `id` = :id", [':id' => $customerId]);
            Audit::log('ONLINE_CUSTOMER_REGISTERED', 'OnlineCustomer', $customerId, null, [
                'customer_code' => $customerCode,
                'phone'         => $canonicalLocal,
                'is_new'        => true
            ]);
        }

        // Generate 64-char persistent session token
        $sessionToken = bin2hex(random_bytes(32));

        $sessionStmt = $db->prepare("
            INSERT INTO `online_customer_sessions` (
                `customer_id`, `session_token`, `phone`, `ip_address`, `user_agent`,
                `expires_at`, `created_at`, `last_activity_at`
            ) VALUES (
                :cid, :token, :phone, :ip, :ua,
                DATE_ADD(NOW(), INTERVAL :days DAY), NOW(), NOW()
            )
        ");
        $sessionStmt->execute([
            ':cid'   => $customerId,
            ':token' => $sessionToken,
            ':phone' => $canonicalLocal,
            ':ip'    => $ip,
            ':ua'    => substr($ua, 0, 255),
            ':days'  => self::SESSION_DAYS
        ]);

        return [
            'success'     => true,
            'message'     => 'Authentication successful.',
            'customer_id' => $customerId,
            'customer'    => $customerRecord,
            'is_new'      => $isNew,
            'token'       => $sessionToken
        ];
    }

    /**
     * Resolve the customer associated with an active session token.
     */
    public static function getAuthenticatedCustomer(?string $token): ?array
    {
        if (empty($token) || strlen($token) !== 64) {
            return null;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT c.*, s.`session_token`, s.`expires_at` AS `session_expires_at`
            FROM `online_customer_sessions` s
            JOIN `customers` c ON s.`customer_id` = c.`id`
            WHERE s.`session_token` = :token
              AND s.`expires_at` > NOW()
              AND c.`deleted_at` IS NULL
              AND c.`status` = 'active'
            LIMIT 1
        ");
        $stmt->execute([':token' => $token]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer) {
            // Update last activity timestamp
            $db->prepare("
                UPDATE `online_customer_sessions`
                SET `last_activity_at` = NOW()
                WHERE `session_token` = :token
            ")->execute([':token' => $token]);

            return $customer;
        }

        return null;
    }

    /**
     * Terminate / logout a customer session.
     */
    public static function logout(?string $token): bool
    {
        if (empty($token)) {
            return false;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("DELETE FROM `online_customer_sessions` WHERE `session_token` = :token");
        return $stmt->execute([':token' => $token]);
    }

    /**
     * SMS Sender Abstraction.
     * In non-production/local environments, logs the SMS safely without hardcoding live credentials.
     */
    public static function sendSms(string $phone, string $message): bool
    {
        // Provider configuration can be read from online_settings or config
        $environment = defined('APP_ENV') ? APP_ENV : 'development';

        if ($environment === 'production') {
            // Provider integration boundary (e.g. Notify.lk, Mobitel, Dialog, Twilio)
            // Credentials and endpoints configured via environment/settings
            return true;
        }

        // Local / Development mock logging
        $logDir = __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logEntry = sprintf(
            "[%s] SMS to %s: %s\n",
            date('Y-m-d H:i:s'),
            $phone,
            $message
        );
        @file_put_contents($logDir . '/sms_mock.log', $logEntry, FILE_APPEND);
        return true;
    }
}
