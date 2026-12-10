<?php
/**
 * Curtiss POS - Card Machine Management Controller
 * Handles administrative management of physical and virtual card machines,
 * linked bank accounts, and merchant fee accounting.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/CardMachine.php';
require_once __DIR__ . '/core/Banking.php';

Auth::requireLogin();
if (!Auth::hasPermission('view_bank_accounts')) {
    header('Location: dashboard');
    exit;
}

$user = Auth::user();
$userId = (int)$user['id'];
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

$view = $_GET['view'] ?? 'active';
$isDeletedView = ($view === 'deleted');

$machines = CardMachine::getAll($branchId, false, $isDeletedView);
$bankAccounts = Banking::getBankAccounts($branchId, true, false);

View::render('card_machines/index', [
    'user'         => $user,
    'userId'       => $userId,
    'branchId'     => $branchId,
    'view'         => $view,
    'machines'     => $machines,
    'bankAccounts' => $bankAccounts,
], 'Card Machine Management - Curtiss POS');

