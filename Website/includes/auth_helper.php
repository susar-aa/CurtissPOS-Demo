<?php
/**
 * Curtiss POS - Website Customer Authentication Helper
 * Stage 05: Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../POS/config/config.php';
require_once __DIR__ . '/../../POS/core/Database.php';
require_once __DIR__ . '/../../POS/core/OnlineCustomerAuth.php';
require_once __DIR__ . '/../../POS/core/OnlineCustomerProfile.php';

class WebAuth
{
    public const COOKIE_NAME = 'curtiss_demo_cust_token';

    /**
     * Get active session token from cookie or PHP session
     */
    public static function getToken(): ?string
    {
        if (!empty($_COOKIE[self::COOKIE_NAME]) && strlen($_COOKIE[self::COOKIE_NAME]) === 64) {
            return $_COOKIE[self::COOKIE_NAME];
        }

        if (!empty($_SESSION['online_customer_token']) && strlen($_SESSION['online_customer_token']) === 64) {
            return $_SESSION['online_customer_token'];
        }

        return null;
    }

    /**
     * Set active customer session token in cookie and PHP session
     */
    public static function setSessionToken(string $token): void
    {
        $_SESSION['online_customer_token'] = $token;
        setcookie(self::COOKIE_NAME, $token, [
            'expires'  => time() + (86400 * 30), // 30 days
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ]);
    }

    /**
     * Clear active session token
     */
    public static function clearSessionToken(): void
    {
        $token = self::getToken();
        if ($token) {
            OnlineCustomerAuth::logout($token);
        }

        unset($_SESSION['online_customer_token']);
        setcookie(self::COOKIE_NAME, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    /**
     * Retrieve current authenticated customer or null
     */
    public static function getCustomer(): ?array
    {
        $token = self::getToken();
        if (!$token) {
            return null;
        }

        return OnlineCustomerAuth::getAuthenticatedCustomer($token);
    }

    /**
     * Check if visitor is logged in as a verified customer
     */
    public static function isLoggedIn(): bool
    {
        return self::getCustomer() !== null;
    }

    /**
     * Require customer authentication; redirect to login if guest
     */
    public static function requireLogin(string $redirectUrl = ''): array
    {
        $customer = self::getCustomer();
        if (!$customer) {
            $redirect = $redirectUrl ?: ($_SERVER['REQUEST_URI'] ?? 'profile.php');
            header('Location: login.php?redirect=' . urlencode($redirect));
            exit();
        }

        return $customer;
    }

    /**
     * Generate or fetch CSRF token
     */
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['online_web_csrf']) || strlen($_SESSION['online_web_csrf']) !== 64) {
            $_SESSION['online_web_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['online_web_csrf'];
    }

    /**
     * Validate CSRF token
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['online_web_csrf'])) {
            return false;
        }
        return hash_equals($_SESSION['online_web_csrf'], $token);
    }
}
