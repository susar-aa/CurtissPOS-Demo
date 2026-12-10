<?php
/**
 * Curtiss POS - Online Store Foundation & System Isolation Migration
 * Stage 01: Creates online_settings table and establishes permission foundation.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    echo "Starting Online Store Foundation migration...\n";

    // 1. Create online_settings table
    $sqlSettings = "CREATE TABLE IF NOT EXISTS `online_settings` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `setting_key` varchar(100) NOT NULL,
        `setting_value` text DEFAULT NULL,
        `setting_group` varchar(50) NOT NULL DEFAULT 'general',
        `description` varchar(255) DEFAULT NULL,
        `updated_by` int(10) unsigned DEFAULT NULL,
        `created_at` datetime NOT NULL DEFAULT current_timestamp(),
        `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_online_setting_key` (`setting_key`),
        KEY `idx_online_setting_group` (`setting_group`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sqlSettings);
    echo "[OK] online_settings table created or verified.\n";

    // 2. Seed initial foundation settings
    $defaultSettings = [
        [
            'key'   => 'store_name',
            'value' => 'Kandy Kids Online Store',
            'group' => 'general',
            'desc'  => 'Official public storefront name',
        ],
        [
            'key'   => 'store_domain',
            'value' => 'kandykids.lk',
            'group' => 'general',
            'desc'  => 'Primary e-commerce domain',
        ],
        [
            'key'   => 'store_status',
            'value' => 'active',
            'group' => 'general',
            'desc'  => 'Store status: active or maintenance',
        ],
        [
            'key'   => 'store_contact_phone',
            'value' => '0770000000',
            'group' => 'general',
            'desc'  => 'Customer care hotline',
        ],
        [
            'key'   => 'store_contact_email',
            'value' => 'support@kandykids.lk',
            'group' => 'general',
            'desc'  => 'Customer support email address',
        ],
        [
            'key'   => 'stock_reservation_days',
            'value' => '3',
            'group' => 'inventory',
            'desc'  => 'Maximum stock reservation hold duration in days',
        ],
        [
            'key'   => 'islandwide_delivery_enabled',
            'value' => '1',
            'group' => 'shipping',
            'desc'  => 'Island-wide Sri Lanka delivery active flag (1 or 0)',
        ],
        [
            'key'   => 'default_delivery_fee',
            'value' => '450.00',
            'group' => 'shipping',
            'desc'  => 'Standard island-wide courier rate in LKR',
        ],
        [
            'key'   => 'free_delivery_threshold',
            'value' => '10000.00',
            'group' => 'shipping',
            'desc'  => 'Order subtotal threshold for free courier delivery in LKR',
        ],
        [
            'key'   => 'environment_identifier',
            'value' => 'ONLINE',
            'group' => 'system',
            'desc'  => 'Permanent system environment context code',
        ],
    ];

    $stmtCheck = $db->prepare("SELECT id FROM online_settings WHERE setting_key = :k");
    $stmtInsert = $db->prepare("
        INSERT INTO online_settings (setting_key, setting_value, setting_group, description)
        VALUES (:k, :v, :g, :d)
    ");

    $insertedSettings = 0;
    foreach ($defaultSettings as $s) {
        $stmtCheck->execute([':k' => $s['key']]);
        if (!$stmtCheck->fetchColumn()) {
            $stmtInsert->execute([
                ':k' => $s['key'],
                ':v' => $s['value'],
                ':g' => $s['group'],
                ':d' => $s['desc'],
            ]);
            $insertedSettings++;
        }
    }
    echo "[OK] Seeded {$insertedSettings} foundation settings into online_settings.\n";

    // 3. Register permissions for online_store module
    $permissions = [
        [
            'code' => 'online.store.access',
            'desc' => 'Access Online Store management portal & dashboard shell',
        ],
        [
            'code' => 'online.dashboard.view',
            'desc' => 'View Online Store overview metrics & system status',
        ],
        [
            'code' => 'online.settings.manage',
            'desc' => 'Manage Online Store configuration, domain, and policies',
        ],
        [
            'code' => 'online.transfers.manage',
            'desc' => 'Full permission for Physical-to-Online stock transfers (create, approve, dispatch, receive)',
        ],
        [
            'code' => 'online.orders.view',
            'desc' => 'View Online Store customer orders and reservations',
        ],
        [
            'code' => 'online.inventory.view',
            'desc' => 'View Online Store stock levels and lot reserves',
        ],
    ];

    $checkPerm = $db->prepare("SELECT id FROM permissions WHERE permission_code = :code");
    $insertPerm = $db->prepare("
        INSERT INTO permissions (permission_code, module, description)
        VALUES (:code, 'online_store', :desc)
    ");

    $permMap = [];
    foreach ($permissions as $p) {
        $checkPerm->execute([':code' => $p['code']]);
        $existingId = $checkPerm->fetchColumn();
        if ($existingId) {
            $permMap[$p['code']] = (int)$existingId;
        } else {
            $insertPerm->execute([
                ':code' => $p['code'],
                ':desc' => $p['desc'],
            ]);
            $permMap[$p['code']] = (int)$db->lastInsertId();
            echo " - Registered permission: {$p['code']}\n";
        }
    }

    // 4. Role Assignments
    // Roles: 1 = super_admin, 2 = admin, 3 = manager
    $rolePermissions = [
        1 => ['online.store.access', 'online.dashboard.view', 'online.settings.manage', 'online.transfers.manage', 'online.orders.view', 'online.inventory.view'],
        2 => ['online.store.access', 'online.dashboard.view', 'online.settings.manage', 'online.transfers.manage', 'online.orders.view', 'online.inventory.view'],
        3 => ['online.store.access', 'online.dashboard.view', 'online.transfers.manage', 'online.orders.view', 'online.inventory.view'],
    ];

    $checkRolePerm = $db->prepare("
        SELECT 1 FROM role_permissions WHERE role_id = :rid AND permission_id = :pid
    ");
    $insertRolePerm = $db->prepare("
        INSERT INTO role_permissions (role_id, permission_id) VALUES (:rid, :pid)
    ");

    $grantedCount = 0;
    foreach ($rolePermissions as $roleId => $permCodes) {
        foreach ($permCodes as $code) {
            if (isset($permMap[$code])) {
                $pid = $permMap[$code];
                $checkRolePerm->execute([':rid' => $roleId, ':pid' => $pid]);
                if (!$checkRolePerm->fetchColumn()) {
                    $insertRolePerm->execute([':rid' => $roleId, ':pid' => $pid]);
                    $grantedCount++;
                }
            }
        }
    }
    echo "[OK] Granted {$grantedCount} role permissions across Super Admin, Admin, and Manager roles.\n";
    echo "Online Store Foundation migration completed successfully.\n";

} catch (Throwable $e) {
    echo "[ERROR] Migration failed: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
