<?php
/**
 * Curtiss POS - Customer Logout Handler
 * Stage 05: Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';

WebAuth::clearSessionToken();

header('Location: login.php?logged_out=1');
exit();
