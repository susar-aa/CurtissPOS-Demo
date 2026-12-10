<?php
/**
 * Curtiss POS - Online Customer Profile, Addresses & Order History Service
 * Stage 05: Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';

class OnlineCustomerProfile
{
    /**
     * Get Customer Profile Master Record
     */
    public static function getProfile(int $customerId): ?array
    {
        if ($customerId <= 0) {
            return null;
        }

        return Database::fetchOne("
            SELECT `id`, `customer_code`, `name`, `phone`, `phone_normalized`, `whatsapp`,
                   `email`, `address`, `status`, `online_registered_at`, `created_at`
            FROM `customers`
            WHERE `id` = :id AND `deleted_at` IS NULL
            LIMIT 1
        ", [':id' => $customerId]);
    }

    /**
     * Update Customer Profile Information
     */
    public static function updateProfile(int $customerId, array $data): array
    {
        if ($customerId <= 0) {
            return ['success' => false, 'message' => 'Invalid customer ID.'];
        }

        $existing = self::getProfile($customerId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Customer profile not found.'];
        }

        $name = trim($data['name'] ?? $existing['name']);
        $email = trim($data['email'] ?? ($existing['email'] ?? ''));
        $whatsapp = trim($data['whatsapp'] ?? ($existing['whatsapp'] ?? ''));

        if ($name === '') {
            return ['success' => false, 'message' => 'Full name cannot be empty.'];
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email address format.'];
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            UPDATE `customers`
            SET `name` = :name, `email` = :email, `whatsapp` = :whatsapp, `updated_at` = NOW()
            WHERE `id` = :id
        ");
        $stmt->execute([
            ':name'     => $name,
            ':email'    => $email !== '' ? $email : null,
            ':whatsapp' => $whatsapp !== '' ? $whatsapp : null,
            ':id'       => $customerId
        ]);

        Audit::log('ONLINE_CUSTOMER_PROFILE_UPDATED', 'OnlineCustomer', $customerId, [
            'name'     => $existing['name'],
            'email'    => $existing['email'],
            'whatsapp' => $existing['whatsapp']
        ], [
            'name'     => $name,
            'email'    => $email,
            'whatsapp' => $whatsapp
        ]);

        return [
            'success' => true,
            'message' => 'Customer profile updated successfully.'
        ];
    }

    /**
     * Get all active delivery addresses for a customer
     */
    public static function getAddresses(int $customerId): array
    {
        if ($customerId <= 0) {
            return [];
        }

        return Database::fetchAll("
            SELECT *
            FROM `online_customer_addresses`
            WHERE `customer_id` = :cid AND `deleted_at` IS NULL
            ORDER BY `is_default` DESC, `id` DESC
        ", [':cid' => $customerId]);
    }

    /**
     * Save (create or update) a customer delivery address
     */
    public static function saveAddress(int $customerId, array $data): array
    {
        if ($customerId <= 0) {
            return ['success' => false, 'message' => 'Invalid customer ID.'];
        }

        $recipientName = trim($data['recipient_name'] ?? '');
        $recipientPhone = trim($data['recipient_phone'] ?? '');
        $addressLine1 = trim($data['address_line1'] ?? '');
        $addressLine2 = trim($data['address_line2'] ?? '');
        $city = trim($data['city'] ?? '');
        $district = trim($data['district'] ?? '');
        $postalCode = trim($data['postal_code'] ?? '');
        $label = trim($data['label'] ?? 'Home');
        $instructions = trim($data['delivery_instructions'] ?? '');
        $isDefault = !empty($data['is_default']) ? 1 : 0;
        $addressId = !empty($data['id']) ? (int)$data['id'] : null;

        if ($recipientName === '' || $recipientPhone === '' || $addressLine1 === '' || $city === '' || $district === '') {
            return [
                'success' => false,
                'message' => 'Recipient name, phone, address line 1, city, and district are required.'
            ];
        }

        $db = Database::getInstance()->getConnection();

        // Check if customer has any existing active addresses
        $countStmt = $db->prepare("
            SELECT COUNT(*) FROM `online_customer_addresses`
            WHERE `customer_id` = :cid AND `deleted_at` IS NULL
              " . ($addressId ? "AND `id` != :aid" : "") . "
        ");
        $countParams = [':cid' => $customerId];
        if ($addressId) {
            $countParams[':aid'] = $addressId;
        }
        $countStmt->execute($countParams);
        $existingCount = (int)$countStmt->fetchColumn();

        // First address is automatically set as default
        if ($existingCount === 0) {
            $isDefault = 1;
        }

        // If setting this address as default, unset default on other addresses
        if ($isDefault === 1) {
            $db->prepare("
                UPDATE `online_customer_addresses`
                SET `is_default` = 0
                WHERE `customer_id` = :cid
            ")->execute([':cid' => $customerId]);
        }

        if ($addressId) {
            // Update existing address
            $updateStmt = $db->prepare("
                UPDATE `online_customer_addresses`
                SET `label` = :label,
                    `recipient_name` = :rname,
                    `recipient_phone` = :rphone,
                    `address_line1` = :line1,
                    `address_line2` = :line2,
                    `city` = :city,
                    `district` = :district,
                    `postal_code` = :postal,
                    `is_default` = :is_def,
                    `delivery_instructions` = :inst,
                    `updated_at` = NOW()
                WHERE `id` = :aid AND `customer_id` = :cid AND `deleted_at` IS NULL
            ");
            $updateStmt->execute([
                ':label'   => $label,
                ':rname'   => $recipientName,
                ':rphone'  => $recipientPhone,
                ':line1'   => $addressLine1,
                ':line2'   => $addressLine2 ?: null,
                ':city'    => $city,
                ':district'=> $district,
                ':postal'  => $postalCode ?: null,
                ':is_def'  => $isDefault,
                ':inst'    => $instructions ?: null,
                ':aid'     => $addressId,
                ':cid'     => $customerId
            ]);

            Audit::log('ONLINE_CUSTOMER_ADDRESS_UPDATED', 'OnlineCustomerAddress', $addressId, null, [
                'customer_id' => $customerId,
                'city'        => $city,
                'is_default'  => $isDefault
            ]);

            return [
                'success'    => true,
                'address_id' => $addressId,
                'message'    => 'Delivery address updated successfully.'
            ];
        }

        // Insert new address
        $insertStmt = $db->prepare("
            INSERT INTO `online_customer_addresses` (
                `customer_id`, `label`, `recipient_name`, `recipient_phone`,
                `address_line1`, `address_line2`, `city`, `district`, `postal_code`,
                `is_default`, `delivery_instructions`, `created_at`
            ) VALUES (
                :cid, :label, :rname, :rphone,
                :line1, :line2, :city, :district, :postal,
                :is_def, :inst, NOW()
            )
        ");
        $insertStmt->execute([
            ':cid'     => $customerId,
            ':label'   => $label,
            ':rname'   => $recipientName,
            ':rphone'  => $recipientPhone,
            ':line1'   => $addressLine1,
            ':line2'   => $addressLine2 ?: null,
            ':city'    => $city,
            ':district'=> $district,
            ':postal'  => $postalCode ?: null,
            ':is_def'  => $isDefault,
            ':inst'    => $instructions ?: null
        ]);
        $newId = (int)$db->lastInsertId();

        Audit::log('ONLINE_CUSTOMER_ADDRESS_CREATED', 'OnlineCustomerAddress', $newId, null, [
            'customer_id' => $customerId,
            'city'        => $city,
            'is_default'  => $isDefault
        ]);

        return [
            'success'    => true,
            'address_id' => $newId,
            'message'    => 'Delivery address saved successfully.'
        ];
    }

    /**
     * Soft-delete a delivery address with automatic default re-promotion
     */
    public static function deleteAddress(int $customerId, int $addressId): array
    {
        if ($customerId <= 0 || $addressId <= 0) {
            return ['success' => false, 'message' => 'Invalid parameters.'];
        }

        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT * FROM `online_customer_addresses`
            WHERE `id` = :aid AND `customer_id` = :cid AND `deleted_at` IS NULL
            LIMIT 1
        ");
        $stmt->execute([':aid' => $addressId, ':cid' => $customerId]);
        $address = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$address) {
            return ['success' => false, 'message' => 'Address not found or already deleted.'];
        }

        $wasDefault = (int)$address['is_default'] === 1;

        // Soft delete address
        $db->prepare("
            UPDATE `online_customer_addresses`
            SET `deleted_at` = NOW(), `is_default` = 0
            WHERE `id` = :aid AND `customer_id` = :cid
        ")->execute([':aid' => $addressId, ':cid' => $customerId]);

        // If deleted address was default, promote the newest active remaining address
        if ($wasDefault) {
            $db->prepare("
                UPDATE `online_customer_addresses`
                SET `is_default` = 1
                WHERE `id` = (
                    SELECT `id` FROM (
                        SELECT `id` FROM `online_customer_addresses`
                        WHERE `customer_id` = :cid AND `deleted_at` IS NULL
                        ORDER BY `id` DESC
                        LIMIT 1
                    ) AS `t`
                )
            ")->execute([':cid' => $customerId]);
        }

        Audit::log('ONLINE_CUSTOMER_ADDRESS_DELETED', 'OnlineCustomerAddress', $addressId, null, [
            'customer_id' => $customerId,
            'was_default' => $wasDefault
        ]);

        return [
            'success' => true,
            'message' => 'Delivery address deleted successfully.'
        ];
    }

    /**
     * Set an address as default for a customer
     */
    public static function setDefaultAddress(int $customerId, int $addressId): array
    {
        if ($customerId <= 0 || $addressId <= 0) {
            return ['success' => false, 'message' => 'Invalid parameters.'];
        }

        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            SELECT `id` FROM `online_customer_addresses`
            WHERE `id` = :aid AND `customer_id` = :cid AND `deleted_at` IS NULL
            LIMIT 1
        ");
        $stmt->execute([':aid' => $addressId, ':cid' => $customerId]);
        if (!$stmt->fetch()) {
            return ['success' => false, 'message' => 'Address not found.'];
        }

        // Reset others and set target
        $db->prepare("UPDATE `online_customer_addresses` SET `is_default` = 0 WHERE `customer_id` = :cid")
           ->execute([':cid' => $customerId]);

        $db->prepare("UPDATE `online_customer_addresses` SET `is_default` = 1 WHERE `id` = :aid")
           ->execute([':aid' => $addressId]);

        return ['success' => true, 'message' => 'Default delivery address updated.'];
    }

    /**
     * Get Customer Online Store Order History (Financial Isolation Preserved)
     */
    public static function getCustomerOnlineOrders(int $customerId, int $page = 1, int $limit = 20): array
    {
        if ($customerId <= 0) {
            return ['total_orders' => 0, 'online_total_spent' => 0.00, 'orders' => []];
        }

        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $db = Database::getInstance()->getConnection();

        $countStmt = $db->prepare("
            SELECT COUNT(*) AS `total`, COALESCE(SUM(`total_amount`), 0.00) AS `spent`
            FROM `online_orders`
            WHERE `customer_id` = :cid
        ");
        $countStmt->execute([':cid' => $customerId]);
        $stats = $countStmt->fetch(PDO::FETCH_ASSOC);

        $totalOrders = (int)($stats['total'] ?? 0);
        $totalSpent  = (float)($stats['spent'] ?? 0.00);

        $ordersStmt = $db->prepare("
            SELECT `id`, `order_number`, `customer_id`, `customer_name`, `customer_phone`,
                   `delivery_address`, `district`, `city`, `subtotal`, `delivery_fee`,
                   `discount_amount`, `total_amount`, `payment_method`, `payment_status`,
                   `order_status`, `bank_slip_path`, `created_at`
            FROM `online_orders`
            WHERE `customer_id` = :cid
            ORDER BY `id` DESC
            LIMIT :limit OFFSET :offset
        ");
        $ordersStmt->bindValue(':cid', $customerId, PDO::PARAM_INT);
        $ordersStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $ordersStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $ordersStmt->execute();
        $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'total_orders'       => $totalOrders,
            'online_total_spent' => $totalSpent,
            'orders'             => $orders,
            'page'               => $page,
            'limit'              => $limit
        ];
    }

    /**
     * Get Customer In-Store POS Purchases History (Financial Isolation Preserved)
     */
    public static function getCustomerPOSInvoices(int $customerId, int $page = 1, int $limit = 20): array
    {
        if ($customerId <= 0) {
            return ['total_invoices' => 0, 'pos_total_spent' => 0.00, 'invoices' => []];
        }

        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $db = Database::getInstance()->getConnection();

        $countStmt = $db->prepare("
            SELECT COUNT(*) AS `total`, COALESCE(SUM(`total_amount`), 0.00) AS `spent`
            FROM `sales`
            WHERE `customer_id` = :cid AND `status` = 'completed'
        ");
        $countStmt->execute([':cid' => $customerId]);
        $stats = $countStmt->fetch(PDO::FETCH_ASSOC);

        $totalInvoices = (int)($stats['total'] ?? 0);
        $posSpent      = (float)($stats['spent'] ?? 0.00);

        $invStmt = $db->prepare("
            SELECT s.`id`, s.`invoice_no`, s.`branch_id`, b.`name` AS `branch_name`,
                   s.`total_amount`, s.`subtotal`, s.`discount_amount`, s.`status`,
                   s.`created_at`, DATE_FORMAT(s.`created_at`, '%Y-%m-%d %H:%i') AS `date`
            FROM `sales` s
            LEFT JOIN `branches` b ON s.`branch_id` = b.`id`
            WHERE s.`customer_id` = :cid AND s.`status` = 'completed'
            ORDER BY s.`id` DESC
            LIMIT :limit OFFSET :offset
        ");
        $invStmt->bindValue(':cid', $customerId, PDO::PARAM_INT);
        $invStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $invStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $invStmt->execute();
        $invoices = $invStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'total_invoices'  => $totalInvoices,
            'pos_total_spent' => $posSpent,
            'invoices'        => $invoices,
            'page'            => $page,
            'limit'           => $limit
        ];
    }
}
