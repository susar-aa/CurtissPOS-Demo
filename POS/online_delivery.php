<?php
/**
 * Curtiss POS - Online Store Delivery & Logistics Management Controller
 * Stage 08: Order Fulfillment, Dispatching, Courier Tracking & Returns/Cancellations
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/OnlineContext.php';
require_once __DIR__ . '/core/OnlineFulfillment.php';
require_once __DIR__ . '/core/View.php';

// Enforce backend access boundary (Super Admin, Admin, Manager)
OnlineContext::requireAccess();

$pageTitle = 'Delivery & Logistics';
$user = Auth::user();

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = max(1, min(100, (int)($_GET['limit'] ?? 25)));
$filters = [
    'status'     => trim((string)($_GET['status'] ?? '')),
    'cod_status' => trim((string)($_GET['cod_status'] ?? '')),
    'search'     => trim((string)($_GET['search'] ?? ''))
];

$shipmentsData = OnlineFulfillment::getShipmentsList($filters, $page, $limit);
$metrics = OnlineFulfillment::getDeliveryMetrics();
$couriers = OnlineFulfillment::getCouriers();
$csrfToken = $_SESSION['csrf_token'] ?? '';

View::renderOnline('online/delivery', [
    'user'          => $user,
    'shipmentsData' => $shipmentsData,
    'metrics'       => $metrics,
    'couriers'      => $couriers,
    'filters'       => $filters,
    'csrfToken'     => $csrfToken
], $pageTitle);
