<?php
/**
 * Curtiss POS - Physical-to-Online Multi-Branch Stock Transfer Controller
 * Stage 04: Full Multi-Branch Stock Transfers & Dedicated Online Inventory Management
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/OnlineContext.php';
require_once __DIR__ . '/core/OnlineTransfer.php';
require_once __DIR__ . '/core/View.php';

// 1. Enforce backend access boundary
OnlineContext::requireAccess();

// 2. Enforce equal transfer management permission (Super Admin, Admin, Manager)
if (!OnlineContext::canManageTransfers()) {
    OnlineContext::logUnauthorizedAccess('ONLINE_TRANSFERS_PAGE_DENIED');
    http_response_code(403);
    echo "<h1>403 Forbidden</h1><p>You do not have permission to manage stock transfers.</p>";
    exit();
}

$user = Auth::user();
$csrfToken = Auth::generateCsrfToken();
$pageTitle = 'Physical-to-Online Stock Transfers';

// 3. Load Physical Branches for Source Selection
$db = Database::getInstance()->getConnection();
$branches = $db->query("
    SELECT id, name, code, status 
    FROM branches 
    WHERE status = 'active' 
    ORDER BY name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// 4. Initial Transfers List
$transfersResult = OnlineTransfer::getTransfers([
    'limit'  => 25,
    'offset' => 0,
]);

// 5. Target Online Catalog (for quick modal lookups)
$onlineCatalog = OnlineTransfer::getOnlineTargetCatalog();

// 6. Online Inventory Balances
$onlineInventory = OnlineTransfer::getOnlineInventory();

// 7. Render View
View::renderOnline('online/transfers', [
    'user'            => $user,
    'csrfToken'       => $csrfToken,
    'branches'        => $branches,
    'transfers'       => $transfersResult['transfers'],
    'totalRecords'    => $transfersResult['total_records'],
    'limit'           => $transfersResult['limit'],
    'offset'          => $transfersResult['offset'],
    'onlineCatalog'   => $onlineCatalog,
    'onlineInventory' => $onlineInventory,
], $pageTitle);
