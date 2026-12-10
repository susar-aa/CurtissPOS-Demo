<?php
/**
 * Curtiss POS - Online Store Orders & Payments Management Controller
 * Stage 06: Cart, Checkout, Delivery Calculation, Order Creation & 3-Day Stock Reservation
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/OnlineContext.php';
require_once __DIR__ . '/core/OnlineOrder.php';
require_once __DIR__ . '/core/OnlinePayment.php';
require_once __DIR__ . '/core/OnlineFulfillment.php';
require_once __DIR__ . '/core/View.php';

// Enforce backend access boundary (Super Admin, Admin, Manager)
OnlineContext::requireAccess();

$pageTitle = 'Online Orders & Payments';
$user = Auth::user();

// Run on-the-fly release of expired 3-day reservations
$releasedExpired = OnlineOrder::releaseExpiredReservations();

$activeTab = trim($_GET['tab'] ?? 'orders');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = max(1, min(100, (int)($_GET['limit'] ?? 25)));
$filters = [
    'status'         => trim($_GET['status'] ?? ''),
    'payment_status' => trim($_GET['payment_status'] ?? ''),
    'search'         => trim($_GET['search'] ?? '')
];

$ordersData = OnlineOrder::getOrders($filters, $page, $limit);
$metrics = OnlineOrder::getOrderMetrics();
$csrfToken = $_SESSION['csrf_token'] ?? '';

// Bank Slips data
$pendingBankSlips = OnlinePayment::getPendingBankSlips(1, 50);
$pendingSlipsCount = count($pendingBankSlips);

// Couriers list for dispatch modal
$couriers = OnlineFulfillment::getCouriers();

View::renderOnline('online/orders', [
    'user'              => $user,
    'ordersData'        => $ordersData,
    'metrics'           => $metrics,
    'filters'           => $filters,
    'csrfToken'         => $csrfToken,
    'releasedExpired'   => $releasedExpired,
    'activeTab'         => $activeTab,
    'pendingBankSlips'  => $pendingBankSlips,
    'pendingSlipsCount' => $pendingSlipsCount,
    'couriers'          => $couriers
], $pageTitle);
