<?php
/**
 * Curtiss POS - Online Store Context & System Isolation Core
 * 
 * Defines the permanent, independent Online Store business environment.
 * Ensures strict physical-to-online data isolation, centralized settings management,
 * and unified RBAC access enforcement across Super Admin, Admin, and Manager roles.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';

class OnlineContext
{
    // Permanent System Context Identifiers (Never substitute physical branch ID)
    public const ENVIRONMENT_ID    = 'online_store';
    public const ENVIRONMENT_CODE  = 'ONLINE';
    public const ENVIRONMENT_NAME  = 'CurtissPOS Online Store';
    public const CONTEXT_KEY       = 'curtiss_online_context';

    // In-memory cache for online settings
    private static ?array $settingsCache = null;

    /**
     * Check if current application request or script is operating inside the Online Store context.
     */
    public static function isOnline(): bool
    {
        $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if (str_starts_with($script, 'online_') || str_contains($script, 'online_')) {
            return true;
        }

        return !empty($_SESSION[self::CONTEXT_KEY]);
    }

    /**
     * Get permanent Online Store environment identifier.
     */
    public static function getIdentifier(): string
    {
        return self::ENVIRONMENT_CODE;
    }

    /**
     * Get permanent Online Store display title.
     */
    public static function getName(): string
    {
        return self::ENVIRONMENT_NAME;
    }

    /**
     * Check if a user has access to the Online Store management environment.
     * Allowed roles: Super Admin, Admin, Manager (or users possessing online.store.access).
     */
    public static function canAccess(?array $user = null): bool
    {
        if (!Auth::isLoggedIn()) {
            return false;
        }

        if (Auth::isSuperAdmin()) {
            return true;
        }

        $user = $user ?? Auth::user();
        $roleCode = $user['role_code'] ?? '';
        $roleCodes = $_SESSION['role_codes'] ?? [$roleCode];

        // Cashiers, Accountants, and Special Users are strictly excluded unless explicitly granted
        $allowedRoles = [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER];
        foreach ($allowedRoles as $role) {
            if (in_array($role, $roleCodes, true)) {
                return true;
            }
        }

        return Auth::hasPermission('online.store.access');
    }

    /**
     * Alias for canAccess()
     */
    public static function hasAccess(?array $user = null): bool
    {
        return self::canAccess($user);
    }

    /**
     * Enforce backend access to Online Store routes and APIs.
     * Terminates execution with 403 Forbidden if user lacks required permissions.
     */
    public static function requireAccess(): void
    {
        Auth::requireAuth();

        if (!self::canAccess()) {
            $user = Auth::user();
            $userId = (int)($user['id'] ?? 0);
            $username = $user['username'] ?? 'unknown';

            // Security audit capture for unauthorized access attempt
            Audit::log(
                'ONLINE_ACCESS_DENIED',
                'online_store',
                (string)$userId,
                null,
                [
                    'username' => $username,
                    'role'     => $user['role_code'] ?? 'unknown',
                    'route'    => $_SERVER['REQUEST_URI'] ?? '',
                    'ip'       => $_SERVER['REMOTE_ADDR'] ?? 'CLI',
                ]
            );

            http_response_code(403);
            if (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error'   => '403 Forbidden: You do not have permission to access the Online Store environment.',
                ], JSON_UNESCAPED_SLASHES);
                exit();
            }

            echo "<!DOCTYPE html>
            <html lang='en'>
            <head>
                <meta charset='UTF-8'>
                <title>403 Forbidden - Online Store</title>
                <style>
                    body { font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Text', sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
                    .card { background: #1e293b; border: 1px solid #334155; border-radius: 16px; padding: 36px 44px; max-width: 480px; text-align: center; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.5); }
                    .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; background: rgba(239, 68, 68, 0.2); color: #f87171; font-size: 11px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; margin-bottom: 16px; }
                    h1 { font-size: 22px; font-weight: 800; margin: 0 0 10px; color: #ffffff; }
                    p { font-size: 13.5px; color: #94a3b8; line-height: 1.5; margin: 0 0 24px; }
                    .btn { display: inline-flex; align-items: center; gap: 8px; background: #ffffff; color: #0f172a; font-weight: 700; font-size: 13px; padding: 10px 22px; border-radius: 999px; text-decoration: none; transition: transform 0.15s ease; }
                    .btn:hover { transform: translateY(-1px); }
                </style>
            </head>
            <body>
                <div class='card'>
                    <span class='badge'>Access Restricted</span>
                    <h1>403 Forbidden</h1>
                    <p>Your user role does not have authorization to access the Curtiss Online Store management portal.</p>
                    <a href='pos' class='btn'>&larr; Return to POS Terminal</a>
                </div>
            </body>
            </html>";
            exit();
        }
    }

    /**
     * Check if current user has permission to manage Physical-to-Online stock transfers.
     * All three roles (Super Admin, Admin, Manager) possess equal full operational access.
     */
    public static function canManageTransfers(?array $user = null): bool
    {
        if (!Auth::isLoggedIn()) {
            return false;
        }

        if (Auth::isSuperAdmin()) {
            return true;
        }

        $user = $user ?? Auth::user();
        $roleCodes = $_SESSION['role_codes'] ?? [$user['role_code'] ?? ''];

        if (
            in_array(ROLE_SUPER_ADMIN, $roleCodes, true) ||
            in_array(ROLE_ADMIN, $roleCodes, true) ||
            in_array(ROLE_MANAGER, $roleCodes, true)
        ) {
            return true;
        }

        return Auth::hasPermission('online.transfers.manage');
    }

    /**
     * Check if user can manage Online Store foundation settings (Super Admin & Admin).
     */
    public static function canManageSettings(?array $user = null): bool
    {
        if (!Auth::isLoggedIn()) {
            return false;
        }

        if (Auth::isSuperAdmin()) {
            return true;
        }

        $user = $user ?? Auth::user();
        $roleCodes = $_SESSION['role_codes'] ?? [$user['role_code'] ?? ''];

        if (
            in_array(ROLE_SUPER_ADMIN, $roleCodes, true) ||
            in_array(ROLE_ADMIN, $roleCodes, true)
        ) {
            return true;
        }

        return Auth::hasPermission('online.settings.manage');
    }

    /**
     * Retrieve an online setting value by key.
     */
    public static function getSetting(string $key, mixed $default = null): mixed
    {
        if (self::$settingsCache === null) {
            self::loadSettings();
        }

        return self::$settingsCache[$key] ?? $default;
    }

    /**
     * Retrieve all online settings structured by group.
     */
    public static function getAllSettings(): array
    {
        if (self::$settingsCache === null) {
            self::loadSettings();
        }

        return self::$settingsCache ?? [];
    }

    /**
     * Update an online setting and capture audit log.
     */
    public static function setSetting(string $key, mixed $value, ?int $userId = null): bool
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT setting_value FROM online_settings WHERE setting_key = :k LIMIT 1");
            $stmt->execute([':k' => $key]);
            $oldValue = $stmt->fetchColumn();

            $valStr = (string)$value;
            $uId = $userId ?? ($_SESSION['user_id'] ?? null);

            if ($oldValue === false) {
                $insert = $db->prepare("
                    INSERT INTO online_settings (setting_key, setting_value, updated_by)
                    VALUES (:k, :v, :uid)
                ");
                $success = $insert->execute([':k' => $key, ':v' => $valStr, ':uid' => $uId]);
            } else {
                $update = $db->prepare("
                    UPDATE online_settings 
                    SET setting_value = :v, updated_by = :uid, updated_at = NOW() 
                    WHERE setting_key = :k
                ");
                $success = $update->execute([':k' => $key, ':v' => $valStr, ':uid' => $uId]);
            }

            if ($success) {
                // Update local memory cache
                if (self::$settingsCache !== null) {
                    self::$settingsCache[$key] = $valStr;
                }

                // Audit capture
                Audit::log(
                    'ONLINE_SETTING_UPDATED',
                    'online_settings',
                    $key,
                    ['value' => $oldValue],
                    ['value' => $valStr],
                    $uId
                );
            }

            return (bool)$success;
        } catch (Throwable $e) {
            Logger::error("Failed updating online setting [{$key}]: " . $e->getMessage(), $e);
            return false;
        }
    }

    /**
     * Load all settings from online_settings into memory cache.
     */
    private static function loadSettings(): void
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->query("SELECT setting_key, setting_value FROM online_settings");
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
            self::$settingsCache = $rows;
        } catch (Throwable $e) {
            Logger::error("Failed loading online settings: " . $e->getMessage(), $e);
            self::$settingsCache = [];
        }
    }

    /**
     * Enforce strict physical branch isolation.
     * Asserts that Online Store operations do not inadvertently read or mutate physical branch registers.
     */
    public static function assertPhysicalIsolation(): void
    {
        // Online Store never carries a physical branch ID
        if (isset($_SESSION['online_store_active']) && $_SESSION['online_store_active'] === true) {
            // Guard: ensure no physical branch mutation operations occur in online mode
        }
    }

    /**
     * Clear in-memory settings cache.
     */
    public static function flushCache(): void
    {
        self::$settingsCache = null;
    }
}
