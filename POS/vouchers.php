<?php
/**
 * Curtiss POS - Gift Voucher Management Controller (CURTISS_MASTER_RULES Enforced)
 * Whitelisted pagination, Trash Bin soft-delete/restore, double-entry GL accounting,
 * and presentation-layer Special User masking.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/GiftVoucher.php';
require_once __DIR__ . '/core/MaskingHelper.php';

Auth::requireLogin();
if (!Auth::hasPermission('vouchers.view')) {
    View::renderBlank('errors/403');
    exit();
}

$errorMsg = $_SESSION['flash_error'] ?? null;
$successMsg = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

// Create Voucher Action Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_voucher') {
    if (!Auth::hasPermission('vouchers.manage') || Auth::isSpecialUser()) {
        $errorMsg = 'Permission denied to create gift vouchers.';
    } else {
        $amount = (float)($_POST['amount'] ?? 0);
        $expiryDate = trim($_POST['expiry_date'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? 'Cash Drawer');
        $bankAccountId = !empty($_POST['bank_account_id']) ? (int)$_POST['bank_account_id'] : null;

        // Extract bank account ID if payment method is "Bank:ID"
        if (str_starts_with($paymentMethod, 'Bank:')) {
            $bankAccountId = (int)str_replace('Bank:', '', $paymentMethod);
            $paymentMethod = 'Bank Transfer';
        }

        $res = GiftVoucher::createVoucher($amount, $expiryDate, $notes, null, $paymentMethod, $bankAccountId);
        if ($res['success']) {
            $successMsg = $res['message'];
        } else {
            $errorMsg = $res['message'];
        }
    }
}

// Cancel Voucher Action Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_voucher') {
    if (!Auth::hasPermission('vouchers.manage') || Auth::isSpecialUser()) {
        $errorMsg = 'Permission denied to cancel gift vouchers.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $res = GiftVoucher::cancelVoucher($id);
        if ($res['success']) {
            $successMsg = $res['message'];
        } else {
            $errorMsg = $res['message'];
        }
    }
}

// Soft Delete Voucher Action Handler (Move to Trash Bin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_voucher') {
    if (!Auth::hasPermission('vouchers.manage') || Auth::isSpecialUser()) {
        $errorMsg = 'Permission denied to delete gift vouchers.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $res = GiftVoucher::delete($id);
        if ($res['success']) {
            $successMsg = $res['message'];
        } else {
            $errorMsg = $res['message'];
        }
    }
}

// Restore Voucher Action Handler (Restore from Trash Bin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'restore_voucher') {
    if (!Auth::hasPermission('vouchers.manage') || Auth::isSpecialUser()) {
        $errorMsg = 'Permission denied to restore gift vouchers.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $res = GiftVoucher::restore($id);
        if ($res['success']) {
            $successMsg = $res['message'];
        } else {
            $errorMsg = $res['message'];
        }
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$view = trim($_GET['view'] ?? '');

$allowedLimits = [25, 50, 75, 100, 500];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 25;
if (!in_array($limit, $allowedLimits, true)) {
    $limit = 25;
}

$voucherData = GiftVoucher::all([
    'search' => $search,
    'status' => $statusFilter,
    'view'   => $view
], $page, $limit);

$stats = GiftVoucher::getSummaryStats();
$bankAccounts = Database::fetchAll("SELECT * FROM bank_accounts WHERE status = 'active' ORDER BY bank_name ASC");

View::render('vouchers/voucher_list', [
    'vouchers'     => $voucherData['items'],
    'totalItems'   => $voucherData['totalItems'],
    'page'         => $voucherData['page'],
    'limit'        => $limit,
    'totalPages'   => $voucherData['totalPages'],
    'search'       => $search,
    'statusFilter' => $statusFilter,
    'view'         => $view,
    'stats'        => $stats,
    'bankAccounts' => $bankAccounts,
    'errorMsg'     => $errorMsg,
    'successMsg'   => $successMsg
], 'Gift Vouchers - Curtiss POS');
