<?php
/**
 * Curtiss POS - Online Payment & Bank Proof Verification Service
 * Stage 07: Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/payment/PaymentGatewayAdapterInterface.php';
require_once __DIR__ . '/payment/MockGatewayAdapter.php';
require_once __DIR__ . '/payment/BankCardGatewayAdapter.php';
require_once __DIR__ . '/payment/KokoPaymentAdapter.php';

class OnlinePayment
{
    public const MAX_SLIP_SIZE_BYTES = 5242880; // 5 MB
    public const ALLOWED_SLIP_MIMES   = ['image/jpeg', 'image/png', 'application/pdf'];
    public const ALLOWED_SLIP_EXTS    = ['jpg', 'jpeg', 'png', 'pdf'];

    // -------------------------------------------------------------------------
    // 1. PAYMENT ATTEMPT CREATION & COD WORKFLOW
    // -------------------------------------------------------------------------

    /**
     * Create or record a payment attempt for an order
     */
    public static function createPaymentAttempt(int $orderId, string $method, float $amount, ?string $provider = null, ?string $idempotencyKey = null): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        $providerName = $provider ?: ($method === 'cod' ? 'manual_cod' : ($method === 'bank_transfer' ? 'bank_transfer' : 'gateway'));
        $status = ($method === 'cod') ? 'pending' : 'pending';

        $ins = $db->prepare("
            INSERT INTO `online_payments` (
                `order_id`, `payment_method`, `status`, `amount`, `currency`, `provider`,
                `idempotency_key`, `created_at`
            ) VALUES (
                :oid, :method, :status, :amount, 'LKR', :provider,
                :idem, NOW()
            )
        ");
        $ins->execute([
            ':oid'      => $orderId,
            ':method'   => $method,
            ':status'   => $status,
            ':amount'   => $amount,
            ':provider' => $providerName,
            ':idem'     => $idempotencyKey
        ]);
        $paymentId = (int)$db->lastInsertId();

        // COD Workflow: order is auto-approved to fulfillment readiness ('processing')
        // while payment status remains 'pending' until courier delivery/remittance confirmation
        if ($method === 'cod') {
            $db->prepare("
                UPDATE `online_orders`
                SET `order_status` = 'processing', `payment_status` = 'pending'
                WHERE `id` = :id
            ")->execute([':id' => $orderId]);
        }

        Audit::log('ONLINE_PAYMENT_ATTEMPT_CREATED', 'OnlinePayment', $paymentId, null, [
            'order_id'       => $orderId,
            'payment_method' => $method,
            'amount'         => $amount,
            'provider'       => $providerName
        ]);

        return [
            'success'    => true,
            'payment_id' => $paymentId,
            'status'     => $status,
            'message'    => 'Payment attempt initialized.'
        ];
    }

    // -------------------------------------------------------------------------
    // 2. BANK TRANSFER PROOF UPLOAD & REVIEW ENGINE
    // -------------------------------------------------------------------------

    /**
     * Upload customer bank transfer proof receipt
     * CRITICAL RULE: An uploaded slip NEVER counts as cleared payment on its own.
     * Order moves to awaiting_verification until administrative bank verification.
     */
    public static function uploadBankSlip(int $orderId, array $file, ?int $customerId = null): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        if ($order['order_status'] === 'cancelled') {
            return ['success' => false, 'message' => 'Cannot upload receipt for a cancelled order.'];
        }

        // Validate upload error
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Upload failed. Error code: ' . ($file['error'] ?? 'unknown')];
        }

        // Validate file size
        $fileSize = (int)$file['size'];
        if ($fileSize <= 0 || $fileSize > self::MAX_SLIP_SIZE_BYTES) {
            return ['success' => false, 'message' => 'Receipt file size must be less than 5 MB.'];
        }

        // Validate extension and MIME type
        $origName = basename((string)$file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_SLIP_EXTS, true)) {
            return ['success' => false, 'message' => 'Invalid file format. Only JPG, PNG, and PDF files are allowed.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_SLIP_MIMES, true)) {
            return ['success' => false, 'message' => 'Invalid file type. File MIME must be JPG, PNG, or PDF.'];
        }

        // Ensure upload destination directory exists
        $uploadDir = __DIR__ . '/../../Website/storage/uploads/bank_slips';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        // Generate secure unique filename
        $safeFileName = sprintf('slip_%d_%s_%s.%s', $orderId, date('YmdHis'), bin2hex(random_bytes(4)), $ext);
        $destPath = $uploadDir . '/' . $safeFileName;
        $relPath = 'storage/uploads/bank_slips/' . $safeFileName;

        $moved = false;
        if (is_uploaded_file($file['tmp_name'])) {
            $moved = move_uploaded_file($file['tmp_name'], $destPath);
        } else {
            $moved = copy($file['tmp_name'], $destPath);
        }

        if (!$moved) {
            return ['success' => false, 'message' => 'Failed to securely store uploaded receipt.'];
        }

        $db->beginTransaction();

        try {
            // Find or create bank transfer payment attempt
            $payStmt = $db->prepare("
                SELECT `id` FROM `online_payments`
                WHERE `order_id` = :oid AND `payment_method` = 'bank_transfer'
                ORDER BY `id` DESC LIMIT 1
            ");
            $payStmt->execute([':oid' => $orderId]);
            $paymentId = $payStmt->fetchColumn();

            if (!$paymentId) {
                $payIns = $db->prepare("
                    INSERT INTO `online_payments` (
                        `order_id`, `payment_method`, `status`, `amount`, `currency`, `provider`, `created_at`
                    ) VALUES (
                        :oid, 'bank_transfer', 'awaiting_verification', :amount, 'LKR', 'bank_transfer', NOW()
                    )
                ");
                $payIns->execute([
                    ':oid'    => $orderId,
                    ':amount' => (float)$order['total_amount']
                ]);
                $paymentId = (int)$db->lastInsertId();
            } else {
                $paymentId = (int)$paymentId;
                $db->prepare("UPDATE `online_payments` SET `status` = 'awaiting_verification', `updated_at` = NOW() WHERE `id` = :id")
                   ->execute([':id' => $paymentId]);
            }

            // Insert into online_bank_slips
            $slipIns = $db->prepare("
                INSERT INTO `online_bank_slips` (
                    `order_id`, `payment_id`, `customer_id`, `file_path`, `file_name`,
                    `file_size`, `mime_type`, `status`, `uploaded_at`
                ) VALUES (
                    :oid, :pid, :cid, :fpath, :fname,
                    :fsize, :mime, 'pending_review', NOW()
                )
            ");
            $slipIns->execute([
                ':oid'   => $orderId,
                ':pid'   => $paymentId,
                ':cid'   => $customerId ?: (!empty($order['customer_id']) ? (int)$order['customer_id'] : null),
                ':fpath' => $relPath,
                ':fname' => $origName,
                ':fsize' => $fileSize,
                ':mime'  => $mime
            ]);
            $slipId = (int)$db->lastInsertId();

            // Update order header: attach slip path and change payment_status to awaiting_verification
            $db->prepare("
                UPDATE `online_orders`
                SET `bank_slip_path` = :bpath,
                    `payment_status` = 'awaiting_verification'
                WHERE `id` = :id
            ")->execute([
                ':bpath' => $relPath,
                ':id'    => $orderId
            ]);

            // Append status history
            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, :st_from, :st_to, 'Customer uploaded bank transfer deposit proof. Awaiting administrative verification.', 'Customer', NOW()
                )
            ")->execute([
                ':oid'     => $orderId,
                ':st_from' => $order['order_status'],
                ':st_to'   => $order['order_status']
            ]);

            $db->commit();

            Audit::log('ONLINE_BANK_SLIP_UPLOADED', 'OnlineBankSlip', $slipId, null, [
                'order_id'   => $orderId,
                'file_name'  => $origName,
                'file_size'  => $fileSize,
                'file_path'  => $relPath
            ]);

            return [
                'success'    => true,
                'slip_id'    => $slipId,
                'file_path'  => $relPath,
                'message'    => 'Bank deposit receipt uploaded successfully. Our team will verify the payment.'
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            @unlink($destPath);
            return [
                'success' => false,
                'message' => 'Database error while saving receipt: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Admin Approve Bank Deposit Slip
     * Verifies funds in the bank account, marks payment & order as paid.
     */
    public static function approveBankSlip(int $slipId, string $actor): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_bank_slips` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $slipId]);
        $slip = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$slip) {
            return ['success' => false, 'message' => 'Bank slip record not found.'];
        }

        if ($slip['status'] === 'approved') {
            return ['success' => false, 'message' => 'This bank slip has already been approved.'];
        }

        $orderId = (int)$slip['order_id'];
        $paymentId = !empty($slip['payment_id']) ? (int)$slip['payment_id'] : null;

        $db->beginTransaction();

        try {
            // Update bank slip status
            $db->prepare("
                UPDATE `online_bank_slips`
                SET `status` = 'approved',
                    `reviewed_by` = :actor,
                    `reviewed_at` = NOW(),
                    `rejection_reason` = NULL
                WHERE `id` = :id
            ")->execute([':actor' => $actor, ':id' => $slipId]);

            // Update payment record to paid
            if ($paymentId) {
                $db->prepare("
                    UPDATE `online_payments`
                    SET `status` = 'paid',
                        `verified_by` = :actor,
                        `verified_at` = NOW()
                    WHERE `id` = :pid
                ")->execute([':actor' => $actor, ':pid' => $paymentId]);
            }

            // Update order status: payment_status = paid, order_status = processing (ready for fulfillment)
            $db->prepare("
                UPDATE `online_orders`
                SET `payment_status` = 'paid',
                    `order_status` = 'processing'
                WHERE `id` = :oid
            ")->execute([':oid' => $orderId]);

            // Append status history
            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, 'pending_payment', 'processing', :notes, :actor, NOW()
                )
            ")->execute([
                ':oid'   => $orderId,
                ':notes' => "Bank transfer deposit verified and approved by {$actor}.",
                ':actor' => $actor
            ]);

            $db->commit();

            Audit::log('ONLINE_BANK_SLIP_APPROVED', 'OnlineBankSlip', $slipId, [
                'status' => $slip['status']
            ], [
                'status'   => 'approved',
                'order_id' => $orderId,
                'actor'    => $actor
            ]);

            // Post order sale accounting (idempotent / duplicate-safe)
            try {
                require_once __DIR__ . '/OnlineAccounting.php';
                OnlineAccounting::postOrderSale($orderId, $actor);
            } catch (Throwable $accErr) {
                Logger::error('OnlinePayment approveBankSlip accounting warning: ' . $accErr->getMessage(), $accErr);
            }

            // Queue WhatsApp notification
            try {
                require_once __DIR__ . '/OnlineWhatsApp.php';
                $ordStmt = $db->prepare("SELECT `order_number`, `customer_id`, `customer_name`, `customer_phone`, `total_amount` FROM `online_orders` WHERE `id` = :oid LIMIT 1");
                $ordStmt->execute([':oid' => $orderId]);
                $ord = $ordStmt->fetch(PDO::FETCH_ASSOC);
                if ($ord) {
                    OnlineWhatsApp::dispatchEvent('payment_approved', (string)$ord['customer_phone'], [
                        'customer_name' => $ord['customer_name'],
                        'order_number'  => $ord['order_number'],
                        'total_amount'  => number_format((float)$ord['total_amount'], 2),
                    ], $orderId, !empty($ord['customer_id']) ? (int)$ord['customer_id'] : null);
                }
            } catch (Throwable $waErr) {
                Logger::error('OnlinePayment approveBankSlip WhatsApp warning: ' . $waErr->getMessage(), $waErr);
            }

            return [
                'success' => true,
                'message' => 'Bank deposit receipt approved. Order marked as paid and ready for packing.'
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to approve bank slip: ' . $e->getMessage()];
        }
    }

    /**
     * Admin Reject Bank Deposit Slip
     * Requires a mandatory rejection reason (e.g. illegible slip, amount mismatch, invalid account).
     * Order payment_status moves to 'failed' so customer can re-upload before 3-day reservation expires.
     */
    public static function rejectBankSlip(int $slipId, string $reason, string $actor): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['success' => false, 'message' => 'A mandatory rejection reason must be provided.'];
        }

        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_bank_slips` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $slipId]);
        $slip = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$slip) {
            return ['success' => false, 'message' => 'Bank slip record not found.'];
        }

        $orderId = (int)$slip['order_id'];
        $paymentId = !empty($slip['payment_id']) ? (int)$slip['payment_id'] : null;

        $db->beginTransaction();

        try {
            // Update bank slip status
            $db->prepare("
                UPDATE `online_bank_slips`
                SET `status` = 'rejected',
                    `rejection_reason` = :reason,
                    `reviewed_by` = :actor,
                    `reviewed_at` = NOW()
                WHERE `id` = :id
            ")->execute([
                ':reason' => $reason,
                ':actor'  => $actor,
                ':id'     => $slipId
            ]);

            // Update payment record to failed
            if ($paymentId) {
                $db->prepare("
                    UPDATE `online_payments`
                    SET `status` = 'failed',
                        `notes` = :notes,
                        `verified_by` = :actor,
                        `verified_at` = NOW()
                    WHERE `id` = :pid
                ")->execute([
                    ':notes' => "Bank slip rejected: {$reason}",
                    ':actor' => $actor,
                    ':pid'   => $paymentId
                ]);
            }

            // Update order status: payment_status = failed (keeps reservation open so customer can re-upload)
            $db->prepare("
                UPDATE `online_orders`
                SET `payment_status` = 'failed'
                WHERE `id` = :oid
            ")->execute([':oid' => $orderId]);

            // Append status history
            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, 'awaiting_verification', 'pending_payment', :notes, :actor, NOW()
                )
            ")->execute([
                ':oid'   => $orderId,
                ':notes' => "Bank deposit slip rejected: {$reason} (by {$actor}).",
                ':actor' => $actor
            ]);

            $db->commit();

            Audit::log('ONLINE_BANK_SLIP_REJECTED', 'OnlineBankSlip', $slipId, [
                'status' => $slip['status']
            ], [
                'status'   => 'rejected',
                'order_id' => $orderId,
                'reason'   => $reason,
                'actor'    => $actor
            ]);

            try {
                require_once __DIR__ . '/OnlineWhatsApp.php';
                $ordStmt = $db->prepare("SELECT `order_number`, `customer_id`, `customer_name`, `customer_phone` FROM `online_orders` WHERE `id` = :oid LIMIT 1");
                $ordStmt->execute([':oid' => $orderId]);
                $ord = $ordStmt->fetch(PDO::FETCH_ASSOC);
                if ($ord) {
                    OnlineWhatsApp::dispatchEvent('payment_rejected', (string)$ord['customer_phone'], [
                        'customer_name' => $ord['customer_name'],
                        'order_number'  => $ord['order_number'],
                        'reason'        => $reason,
                    ], $orderId, !empty($ord['customer_id']) ? (int)$ord['customer_id'] : null);
                    OnlineWhatsApp::dispatchAdminAlert('admin_payment_exception', [
                        'order_number' => $ord['order_number'],
                        'reason'       => "Bank slip rejected: {$reason}",
                    ], $orderId);
                }
            } catch (Throwable $waErr) {
                Logger::error('OnlinePayment rejectBankSlip WhatsApp warning: ' . $waErr->getMessage(), $waErr);
            }

            return [
                'success' => true,
                'message' => 'Bank deposit receipt rejected. Reason recorded for customer re-upload.'
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Failed to reject bank slip: ' . $e->getMessage()];
        }
    }

    // -------------------------------------------------------------------------
    // 3. PROVIDER-INDEPENDENT GATEWAY & KOKO ABSTRACTION
    // -------------------------------------------------------------------------

    /**
     * Gateway adapter factory
     */
    public static function getGatewayAdapter(string $provider): PaymentGatewayAdapterInterface
    {
        $provider = strtolower(trim($provider));
        return match ($provider) {
            'koko', 'koko_pay'           => new KokoPaymentAdapter(),
            'sampath', 'sampath_ipg'     => new BankCardGatewayAdapter('sampath'),
            'commercial', 'combank'      => new BankCardGatewayAdapter('commercial'),
            default                      => new MockGatewayAdapter()
        };
    }

    /**
     * Initialize gateway or KOKO payment session
     */
    public static function initializeGatewayPayment(int $orderId, string $provider): array
    {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("SELECT * FROM `online_orders` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        $adapter = self::getGatewayAdapter($provider);
        $initRes = $adapter->initialize([
            'order_id'     => $orderId,
            'order_number' => $order['order_number'],
            'amount'       => (float)$order['total_amount']
        ]);

        if (!$initRes['success']) {
            return $initRes;
        }

        $paymentMethod = ($provider === 'koko' || $provider === 'koko_pay') ? 'koko' : 'card';
        $providerRef = $initRes['provider_ref'] ?? null;

        // Record payment attempt
        $ins = $db->prepare("
            INSERT INTO `online_payments` (
                `order_id`, `payment_method`, `status`, `amount`, `currency`, `provider`,
                `provider_reference`, `created_at`
            ) VALUES (
                :oid, :method, 'pending', :amount, 'LKR', :provider,
                :pref, NOW()
            )
        ");
        $ins->execute([
            ':oid'      => $orderId,
            ':method'   => $paymentMethod,
            ':amount'   => (float)$order['total_amount'],
            ':provider' => $adapter->getProviderCode(),
            ':pref'     => $providerRef
        ]);
        $paymentId = (int)$db->lastInsertId();

        $initRes['payment_id'] = $paymentId;
        $initRes['checkout_url'] = $initRes['redirect_url'] ?? '';
        return $initRes;
    }

    /**
     * Handle Server-to-Server Gateway or KOKO Webhook / Callback
     * ENFORCES IDEMPOTENCY: Duplicate or delayed callbacks for an already-paid order are safely acknowledged.
     */
    public static function handleGatewayCallback(string $provider, array $callbackData): array
    {
        $adapter = self::getGatewayAdapter($provider);
        $verified = $adapter->verifyCallback($callbackData);

        if (!$verified['success']) {
            return $verified;
        }

        $providerRef = (string)($verified['provider_ref'] ?? '');
        $idempotencyKey = (string)($verified['idempotency_key'] ?? '');
        $isPaid = (bool)($verified['is_paid'] ?? false);
        $db = Database::getInstance()->getConnection();

        // 1. IDEMPOTENCY CHECK
        // Check if a payment with this idempotency key or provider reference is already marked 'paid'
        $idemStmt = $db->prepare("
            SELECT `id`, `order_id`, `status` FROM `online_payments`
            WHERE `idempotency_key` = :idem OR (`provider_reference` = :pref AND `provider_reference` IS NOT NULL)
            LIMIT 1
        ");
        $idemStmt->execute([':idem' => $idempotencyKey, ':pref' => $providerRef]);
        $existing = $idemStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing && $existing['status'] === 'paid') {
            return [
                'success'        => true,
                'is_paid'        => true,
                'idempotent'     => true,
                'order_id'       => (int)$existing['order_id'],
                'message'        => 'Duplicate callback safely acknowledged via idempotency guard.'
            ];
        }

        // Find associated payment or order
        $orderId = (int)($callbackData['order_id'] ?? ($existing['order_id'] ?? 0));
        if ($orderId <= 0 && $existing) {
            $orderId = (int)$existing['order_id'];
        }

        if ($orderId <= 0) {
            return ['success' => false, 'message' => 'Unable to resolve order for gateway callback.'];
        }

        $db->beginTransaction();

        try {
            $paymentStatus = $isPaid ? 'paid' : 'failed';
            $orderStatus = $isPaid ? 'processing' : 'pending_payment';
            $rawPayload = json_encode($verified['raw_payload'] ?? $callbackData);

            if ($existing) {
                $db->prepare("
                    UPDATE `online_payments`
                    SET `status` = :st,
                        `provider_reference` = :pref,
                        `idempotency_key` = :idem,
                        `callback_payload` = :payload,
                        `verified_at` = " . ($isPaid ? "NOW()" : "NULL") . "
                    WHERE `id` = :id
                ")->execute([
                    ':st'      => $paymentStatus,
                    ':pref'    => $providerRef,
                    ':idem'    => $idempotencyKey,
                    ':payload' => $rawPayload,
                    ':id'      => $existing['id']
                ]);
            } else {
                $ins = $db->prepare("
                    INSERT INTO `online_payments` (
                        `order_id`, `payment_method`, `status`, `amount`, `currency`,
                        `provider`, `provider_reference`, `idempotency_key`, `callback_payload`,
                        `verified_at`, `created_at`
                    ) VALUES (
                        :oid, 'gateway', :st, :amount, 'LKR',
                        :prov, :pref, :idem, :payload,
                        " . ($isPaid ? "NOW()" : "NULL") . ", NOW()
                    )
                ");
                $ins->execute([
                    ':oid'     => $orderId,
                    ':st'      => $paymentStatus,
                    ':amount'  => (float)($verified['amount'] ?? 0.00),
                    ':prov'    => $adapter->getProviderCode(),
                    ':pref'    => $providerRef,
                    ':idem'    => $idempotencyKey,
                    ':payload' => $rawPayload
                ]);
            }

            // Update order status
            $db->prepare("
                UPDATE `online_orders`
                SET `payment_status` = :pst,
                    `order_status` = " . ($isPaid ? "'processing'" : "`order_status`") . "
                WHERE `id` = :oid
            ")->execute([
                ':pst' => $paymentStatus,
                ':oid' => $orderId
            ]);

            // Append status history
            $histNotes = $isPaid
                ? "Payment verified by {$adapter->getProviderCode()} (Ref: {$providerRef})."
                : "Payment attempt failed or declined via {$adapter->getProviderCode()}.";

            $db->prepare("
                INSERT INTO `online_order_status_history` (
                    `order_id`, `status_from`, `status_to`, `notes`, `created_by`, `created_at`
                ) VALUES (
                    :oid, :from, :to, :notes, 'GatewayCallback', NOW()
                )
            ")->execute([
                ':oid'   => $orderId,
                ':from'  => 'pending_payment',
                ':to'    => $orderStatus,
                ':notes' => $histNotes
            ]);

            $db->commit();

            Audit::log($isPaid ? 'ONLINE_PAYMENT_VERIFIED' : 'ONLINE_PAYMENT_FAILED', 'OnlinePayment', $orderId, null, [
                'provider'        => $adapter->getProviderCode(),
                'provider_ref'    => $providerRef,
                'idempotency_key' => $idempotencyKey,
                'is_paid'         => $isPaid
            ]);

            if ($isPaid) {
                try {
                    require_once __DIR__ . '/OnlineAccounting.php';
                    OnlineAccounting::postOrderSale($orderId, 'GatewayCallback');
                } catch (Throwable $accErr) {
                    Logger::error('OnlinePayment gateway accounting warning: ' . $accErr->getMessage(), $accErr);
                }
            }

            try {
                require_once __DIR__ . '/OnlineWhatsApp.php';
                $ordStmt = $db->prepare("SELECT `order_number`, `customer_id`, `customer_name`, `customer_phone`, `total_amount` FROM `online_orders` WHERE `id` = :oid LIMIT 1");
                $ordStmt->execute([':oid' => $orderId]);
                $ord = $ordStmt->fetch(PDO::FETCH_ASSOC);
                if ($ord) {
                    if ($isPaid) {
                        OnlineWhatsApp::dispatchEvent('payment_approved', (string)$ord['customer_phone'], [
                            'customer_name' => $ord['customer_name'],
                            'order_number'  => $ord['order_number'],
                            'total_amount'  => number_format((float)$ord['total_amount'], 2),
                        ], $orderId, !empty($ord['customer_id']) ? (int)$ord['customer_id'] : null);
                    } else {
                        OnlineWhatsApp::dispatchAdminAlert('admin_payment_exception', [
                            'order_number' => $ord['order_number'],
                            'reason'       => "Gateway callback failed ({$adapter->getProviderCode()})",
                        ], $orderId);
                    }
                }
            } catch (Throwable $waErr) {
                Logger::error('OnlinePayment gateway WhatsApp warning: ' . $waErr->getMessage(), $waErr);
            }

            return [
                'success'    => true,
                'is_paid'    => $isPaid,
                'order_id'   => $orderId,
                'idempotent' => false,
                'message'    => $isPaid ? 'Payment verified and order updated.' : 'Failed payment recorded.'
            ];

        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Database error during callback processing: ' . $e->getMessage()];
        }
    }

    // -------------------------------------------------------------------------
    // 4. RETRIEVAL & QUERY HELPERS
    // -------------------------------------------------------------------------

    public static function getOrderPayments(int $orderId): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `online_payments` WHERE `order_id` = :oid ORDER BY `id` DESC");
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getOrderBankSlips(int $orderId): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `online_bank_slips` WHERE `order_id` = :oid ORDER BY `id` DESC");
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getPendingBankSlips(int $page = 1, int $limit = 25): array
    {
        $db = Database::getInstance()->getConnection();
        $offset = ($page - 1) * $limit;

        $stmt = $db->prepare("
            SELECT s.*, o.`order_number`, o.`customer_name`, o.`customer_phone`, o.`total_amount`
            FROM `online_bank_slips` s
            JOIN `online_orders` o ON s.`order_id` = o.`id`
            WHERE s.`status` = 'pending_review'
            ORDER BY s.`id` DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
