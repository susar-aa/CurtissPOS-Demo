<?php
/**
 * Curtiss POS Mobile - Dedicated Mobile API Engine
 * Reuses existing backend models, authentication, branch isolation,
 * and Chart of Accounts / Audit loggers without duplicating business logic.
 */

$posBasePath = file_exists(__DIR__ . '/../POS/config/config.php') ? __DIR__ . '/../POS' : __DIR__ . '/..';
require_once $posBasePath . '/config/config.php';
require_once $posBasePath . '/core/Auth.php';
require_once $posBasePath . '/core/Database.php';
require_once $posBasePath . '/core/Sale.php';
require_once $posBasePath . '/core/AdvancedInventory.php';
require_once $posBasePath . '/core/GRN.php';
require_once $posBasePath . '/core/BusinessDay.php';
require_once $posBasePath . '/core/Audit.php';
require_once $posBasePath . '/core/DashboardAnalytics.php';

header('Content-Type: application/json; charset=utf-8');

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');
$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true) ?? [];
$inputData = !empty($jsonInput) ? $jsonInput : $_POST;

// 1. PUBLIC ACTIONS (No login required)
if ($action === 'login') {
    $loginType = trim($inputData['login_type'] ?? 'pin');

    if ($loginType === 'pin') {
        $pin = trim($inputData['pin'] ?? '');
        if (empty($pin)) {
            echo json_encode(['success' => false, 'message' => 'PIN code is required.']);
            exit;
        }
        $res = Auth::attemptPin($pin);
    } else {
        $username = trim($inputData['username'] ?? '');
        $password = trim($inputData['password'] ?? '');
        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Username and password are required.']);
            exit;
        }
        $res = Auth::attempt($username, $password);
    }

    if ($res['success']) {
        $user = Auth::user();
        $userRole = strtolower($user['role_code'] ?? 'cashier');
        
        // Determine default landing page for mobile
        $redirect = 'index.php?page=pos';
        if (in_array($userRole, ['admin', 'super_admin', 'manager'])) {
            $redirect = 'index.php?page=dashboard';
        }

        echo json_encode([
            'success'  => true,
            'message'  => 'Welcome back, ' . htmlspecialchars($user['name'] ?? $user['username']),
            'redirect' => $redirect,
            'role'     => $userRole,
            'csrf_token' => Auth::generateCsrfToken()
        ]);
    } else {
        echo json_encode($res);
    }
    exit;
}

// 2. AUTHENTICATED ACTIONS CHECK
if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session expired. Please sign in again.', 'redirect' => 'index.php?page=login']);
    exit;
}

$user = Auth::user();
$userId = (int)$user['id'];
$userRole = strtolower($user['role_code'] ?? 'cashier');
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $user['active_branch_id'] ?? 1);

// CSRF Validation for mutating requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($action, ['logout'])) {
    $token = $inputData['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!Auth::validateCsrfToken($token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh.']);
        exit;
    }
}

switch ($action) {

    case 'logout':
        Auth::logout();
        echo json_encode(['success' => true, 'redirect' => 'index.php?page=login']);
        break;

    case 'get_user_info':
        echo json_encode([
            'success' => true,
            'user' => [
                'id'       => $userId,
                'name'     => $user['name'] ?? $user['username'],
                'username' => $user['username'],
                'role'     => $userRole,
                'role_name'=> $user['role_name'] ?? ucfirst($userRole)
            ],
            'branch' => [
                'id'   => $branchId,
                'name' => $user['active_branch_name'] ?? ('Branch #' . $branchId)
            ],
            'csrf_token' => Auth::generateCsrfToken()
        ]);
        break;

    case 'get_user_branches':
        $branches = Auth::getUserBranches($userId, $userRole);
        echo json_encode(['success' => true, 'branches' => $branches, 'active_branch_id' => $branchId]);
        break;

    case 'switch_branch':
        $targetBranch = (int)($inputData['branch_id'] ?? 0);
        if ($targetBranch <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid branch selected.']);
            exit;
        }
        $ok = Auth::switchBranch($targetBranch);
        if ($ok) {
            echo json_encode(['success' => true, 'message' => 'Branch switched successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'You do not have permission to access this branch.']);
        }
        break;

    // ──────────────────────── POS & PRODUCT SEARCH ────────────────────────
    case 'search_products':
        $query = trim($_GET['q'] ?? $inputData['q'] ?? '');
        $catId = (int)($_GET['category_id'] ?? $inputData['category_id'] ?? 0);
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 30)));

        $where = ["p.status = 'active'", "p.deleted_at IS NULL"];
        $params = [':b' => $branchId];

        if (!empty($query)) {
            $where[] = "(p.name LIKE :q1 OR p.barcode LIKE :q2 OR p.sku LIKE :q3)";
            $params[':q1'] = '%' . $query . '%';
            $params[':q2'] = '%' . $query . '%';
            $params[':q3'] = '%' . $query . '%';
        }

        if ($catId > 0) {
            $where[] = "p.category_id = :cat";
            $params[':cat'] = $catId;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "
            SELECT 
                p.id, 
                p.name, 
                p.barcode, 
                p.sku, 
                p.cost,
                p.selling_price,
                p.selling_price AS unit_price, 
                c.name AS category_name, 
                b.name AS brand_name,
                COALESCE(SUM(pl.remaining_quantity), 0) AS total_stock,
                COALESCE(MIN(pl.selling_price), p.selling_price) AS min_price,
                COALESCE(MAX(pl.selling_price), p.selling_price) AS max_price,
                COUNT(pl.id) AS lot_count
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN brands b ON p.brand_id = b.id
            LEFT JOIN product_lots pl ON p.id = pl.product_id 
                AND pl.branch_id = :b 
                AND pl.status = 'active'
                AND pl.remaining_quantity > 0
            WHERE {$whereSql}
            GROUP BY p.id
            ORDER BY total_stock DESC, p.name ASC
            LIMIT {$limit}
        ";

        $products = Database::fetchAll($sql, $params);
        echo json_encode(['success' => true, 'products' => $products]);
        break;

    case 'get_product_lots':
        $productId = (int)($_GET['product_id'] ?? $inputData['product_id'] ?? 0);
        $barcode = trim($_GET['barcode'] ?? $inputData['barcode'] ?? '');

        if ($productId <= 0 && !empty($barcode)) {
            $cleanBc = trim($barcode);
            $cleanNoZero = ltrim($cleanBc, '0');
            $cleanWithZero = '0' . $cleanBc;

            // Tier 1: Exact match on barcode or SKU (case-insensitive & trimmed, unique PDO params)
            $prod = Database::fetchOne("
                SELECT id, name, barcode, sku, cost, selling_price, selling_price AS unit_price 
                FROM products 
                WHERE (
                    LOWER(TRIM(barcode)) = LOWER(:bc1) 
                    OR LOWER(TRIM(sku)) = LOWER(:bc2)
                    OR (barcode IS NOT NULL AND TRIM(barcode) = :nz1)
                    OR (sku IS NOT NULL AND TRIM(sku) = :nz2)
                    OR (barcode IS NOT NULL AND TRIM(barcode) = :wz)
                ) 
                AND deleted_at IS NULL 
                LIMIT 1
            ", [
                ':bc1' => $cleanBc,
                ':bc2' => $cleanBc,
                ':nz1' => $cleanNoZero !== '' ? $cleanNoZero : $cleanBc,
                ':nz2' => $cleanNoZero !== '' ? $cleanNoZero : $cleanBc,
                ':wz'  => $cleanWithZero
            ]);

            // Tier 2: Check product_lots lot_number
            if (!$prod) {
                $prod = Database::fetchOne("
                    SELECT p.id, p.name, p.barcode, p.sku, p.cost, p.selling_price, p.selling_price AS unit_price
                    FROM product_lots pl
                    JOIN products p ON pl.product_id = p.id
                    WHERE LOWER(TRIM(pl.lot_number)) = LOWER(:lt1)
                    AND p.deleted_at IS NULL
                    LIMIT 1
                ", [':lt1' => $cleanBc]);
            }

            // Tier 3: Substring / Prefix match (matching search_products logic)
            if (!$prod) {
                $prod = Database::fetchOne("
                    SELECT id, name, barcode, sku, cost, selling_price, selling_price AS unit_price 
                    FROM products 
                    WHERE (
                        barcode LIKE :bcl1
                        OR sku LIKE :bcl2
                        OR name LIKE :bcl3
                    ) 
                    AND deleted_at IS NULL 
                    ORDER BY 
                        (LOWER(TRIM(barcode)) = LOWER(:obc1)) DESC, 
                        (LOWER(TRIM(sku)) = LOWER(:obc2)) DESC, 
                        (barcode LIKE :obcp) DESC, 
                        id DESC
                    LIMIT 1
                ", [
                    ':bcl1' => '%' . $cleanBc . '%',
                    ':bcl2' => '%' . $cleanBc . '%',
                    ':bcl3' => '%' . $cleanBc . '%',
                    ':obc1' => $cleanBc,
                    ':obc2' => $cleanBc,
                    ':obcp' => $cleanBc . '%'
                ]);
            }

            if ($prod) {
                $productId = (int)$prod['id'];
            }
        }

        if ($productId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Product not found.']);
            exit;
        }

        $product = Database::fetchOne("
            SELECT p.id, p.name, p.barcode, p.sku, p.cost, p.selling_price, p.selling_price AS unit_price, c.name AS category_name, b.name AS brand_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN brands b ON p.brand_id = b.id
            WHERE p.id = :id AND p.deleted_at IS NULL
        ", [':id' => $productId]);

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found.']);
            exit;
        }

        // Fetch all lots for this branch (aliasing remaining_quantity as quantity)
        $lots = Database::fetchAll("
            SELECT 
                pl.id, 
                pl.lot_number, 
                pl.remaining_quantity AS quantity, 
                pl.cost, 
                pl.selling_price, 
                pl.expiry_date,
                pl.created_at
            FROM product_lots pl
            WHERE pl.product_id = :p 
              AND pl.branch_id = :b 
              AND pl.status IN ('active', 'depleted')
            ORDER BY (pl.remaining_quantity > 0) DESC, pl.id DESC
        ", [':p' => $productId, ':b' => $branchId]);

        // Auto-provision initial stock lot for branch if no lot exists yet
        if (empty($lots)) {
            $initLotNum = 'LOT-' . date('Ymd') . '-' . str_pad($productId, 4, '0', STR_PAD_LEFT);
            $cost = (float)($product['cost'] ?? 0);
            $price = (float)($product['selling_price'] ?? 0);
            
            Database::execute("
                INSERT INTO product_lots (branch_id, product_id, lot_number, cost, selling_price, initial_quantity, remaining_quantity, status, created_at)
                VALUES (:b, :p, :lot, :cost, :price, 0.00, 0.00, 'active', NOW())
            ", [
                ':b'     => $branchId,
                ':p'     => $productId,
                ':lot'   => $initLotNum,
                ':cost'  => $cost,
                ':price' => $price
            ]);
            
            $lots = Database::fetchAll("
                SELECT pl.id, pl.lot_number, pl.remaining_quantity AS quantity, pl.cost, pl.selling_price, pl.expiry_date, pl.created_at
                FROM product_lots pl
                WHERE pl.product_id = :p AND pl.branch_id = :b AND pl.status IN ('active', 'depleted')
                ORDER BY pl.id DESC
            ", [':p' => $productId, ':b' => $branchId]);
        }

        echo json_encode([
            'success' => true,
            'product' => $product,
            'lots'    => $lots
        ]);
        break;

    case 'get_categories':
        $categories = Database::fetchAll("
            SELECT id, name 
            FROM categories 
            WHERE status = 'active' AND deleted_at IS NULL 
            ORDER BY name ASC
        ");
        echo json_encode(['success' => true, 'categories' => $categories]);
        break;

    // ──────────────────────── STOCK ADJUSTMENT ────────────────────────
    case 'save_stock_adjustment':
        // Check authorization (Cashier, Manager, Admin)
        if (!Auth::hasPermission('manage_stock_adjustments') && !Auth::hasRole('super_admin', 'admin', 'manager', 'cashier')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied to post stock adjustments.']);
            exit;
        }

        $productId = (int)($inputData['product_id'] ?? 0);
        $lotId     = (int)($inputData['lot_id'] ?? 0);
        $adjType   = strtolower(trim($inputData['adjustment_type'] ?? ''));
        $adjQty    = round((float)($inputData['quantity'] ?? 0), 2);
        $reason    = trim($inputData['reason'] ?? '');
        if ($reason === '') {
            $reason = 'Mobile App Stock Adjustment';
        }
        $notes     = trim($inputData['notes'] ?? '');

        if ($productId <= 0 || $lotId <= 0 || $adjQty <= 0 || !in_array($adjType, ['increase', 'decrease'])) {
            echo json_encode(['success' => false, 'message' => 'Valid product, lot, adjustment type and quantity > 0 are required.']);
            exit;
        }

        // Guarantee active session context for Audit::log
        $_SESSION['user_id']          = $userId;
        $_SESSION['branch_id']        = $branchId;
        $_SESSION['active_branch_id'] = $branchId;

        $payload = [
            'branch_id'       => $branchId,
            'product_id'      => $productId,
            'lot_id'          => $lotId,
            'adjustment_type' => $adjType,
            'quantity'        => $adjQty,
            'reason'          => $reason,
            'notes'           => !empty($notes) ? $notes : 'Mobile App Stock Adjustment',
            'source'          => 'mobile_app'
        ];

        $res = AdvancedInventory::createAdjustment($payload, $userId);

        if (!empty($res['success']) && !empty($res['adjustment_id'])) {
            $adjIdStr = (string)$res['adjustment_id'];
            $existingAudit = Database::fetchOne("
                SELECT id FROM audit_logs
                WHERE module = 'inventory' AND action = 'STOCK_ADJUSTMENT_POSTED' AND record_id = :rid
                ORDER BY id DESC LIMIT 1
            ", [':rid' => $adjIdStr]);

            if (!$existingAudit) {
                $sb = $res['stock_before'] ?? null;
                $sa = $res['stock_after'] ?? null;
                Audit::log(
                    'STOCK_ADJUSTMENT_POSTED',
                    'inventory',
                    $adjIdStr,
                    ['product_id' => $productId, 'lot_id' => $lotId, 'stock_before' => $sb],
                    [
                        'adjustment_number' => $res['adjustment_number'] ?? ('ADJ-' . $adjIdStr),
                        'source'            => 'mobile_app',
                        'product_id'        => $productId,
                        'lot_id'            => $lotId,
                        'type'              => $adjType,
                        'quantity'          => $adjQty,
                        'stock_before'      => $sb,
                        'stock_after'       => $sa,
                        'reason'            => $reason,
                        'notes'             => $payload['notes']
                    ],
                    $userId,
                    $branchId
                );
                $existingAudit = Database::fetchOne("
                    SELECT id FROM audit_logs
                    WHERE module = 'inventory' AND action = 'STOCK_ADJUSTMENT_POSTED' AND record_id = :rid
                    ORDER BY id DESC LIMIT 1
                ", [':rid' => $adjIdStr]);
            }

            $res['audit_id'] = $existingAudit ? (int)$existingAudit['id'] : null;
        }

        echo json_encode($res);
        break;

    case 'get_recent_adjustments':
        if (!Auth::hasPermission('manage_stock_adjustments') && !Auth::hasRole('super_admin', 'admin', 'manager', 'cashier')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied.']);
            exit;
        }

        $limit = max(1, min(50, (int)($_GET['limit'] ?? 10)));
        $productId = (int)($_GET['product_id'] ?? 0);
        $lotId = (int)($_GET['lot_id'] ?? 0);

        $where = ["sa.branch_id = :b"];
        $params = [':b' => $branchId];

        if ($productId > 0) {
            $where[] = "sa.product_id = :pid";
            $params[':pid'] = $productId;
        }
        if ($lotId > 0) {
            $where[] = "sa.lot_id = :lid";
            $params[':lid'] = $lotId;
        }

        $whereSql = implode(' AND ', $where);
        $hasCols = AdvancedInventory::hasAdjustmentStockColumns();
        $stockSelect = $hasCols
            ? "COALESCE(sa.stock_before, CASE WHEN sl.id IS NOT NULL THEN ROUND(sl.balance_after - sl.quantity, 2) ELSE NULL END) AS stock_before,
               COALESCE(sa.stock_after, sl.balance_after) AS stock_after"
            : "CASE WHEN sl.id IS NOT NULL THEN ROUND(sl.balance_after - sl.quantity, 2) ELSE NULL END AS stock_before,
               sl.balance_after AS stock_after";

        $rows = Database::fetchAll("
            SELECT sa.id, sa.adjustment_number, sa.adjustment_type, sa.quantity, sa.cost, sa.reason, sa.notes, sa.created_at,
                   {$stockSelect},
                   p.name AS product_name, p.barcode, pl.lot_number,
                   COALESCE(u.full_name, u.username, 'System') AS creator_name
            FROM stock_adjustments sa
            JOIN products p ON sa.product_id = p.id
            JOIN product_lots pl ON sa.lot_id = pl.id
            LEFT JOIN users u ON sa.created_by = u.id
            LEFT JOIN stock_ledger sl ON sl.reference_no = sa.adjustment_number AND sl.branch_id = sa.branch_id AND sl.product_id = sa.product_id AND sl.movement_type = 'adjustment'
            WHERE {$whereSql}
            ORDER BY sa.id DESC
            LIMIT {$limit}
        ", $params);

        echo json_encode(['success' => true, 'adjustments' => $rows]);
        break;

    // ──────────────────────── POS CHECKOUT & SALE ────────────────────────
    case 'checkout_sale':
        if (!Auth::hasPermission('sales.create') && !Auth::hasRole('super_admin', 'admin', 'manager', 'cashier')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied to finalize sales.']);
            exit;
        }

        $items = $inputData['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
            exit;
        }

        $customerId = !empty($inputData['customer_id']) ? (int)$inputData['customer_id'] : 1;
        $discountAmount = round((float)($inputData['discount_amount'] ?? 0), 2);
        $paymentMethod = trim($inputData['payment_method'] ?? 'Cash in Hand');
        $paidAmount = round((float)($inputData['paid_amount'] ?? 0), 2);

        // Step 1: Prepare Draft Sale
        $draftData = [
            'customer_id'     => $customerId,
            'items'           => $items,
            'discount_amount' => $discountAmount
        ];

        $draftRes = Sale::prepareDraftSale($draftData, $userId, $branchId);
        if (!$draftRes['success']) {
            echo json_encode($draftRes);
            exit;
        }

        $saleId = (int)$draftRes['sale_id'];

        // Step 2: Finalize Sale with Payment
        $payments = [
            [
                'payment_method' => $paymentMethod,
                'amount'         => $paidAmount > 0 ? $paidAmount : (float)$draftRes['total']
            ]
        ];

        $finalRes = Sale::finalizeSale($saleId, $payments, $userId, $branchId, $customerId);

        if ($finalRes['success']) {
            // Append formatted receipt data
            $receiptPrefix = file_exists(__DIR__ . '/../pos_receipt.php') ? '../pos_receipt.php' : '../POS/pos_receipt.php';
            $finalRes['receipt_url'] = $receiptPrefix . '?id=' . $saleId;
            $finalRes['whatsapp_url'] = 'https://api.whatsapp.com/send?text=' . urlencode("Thank you for shopping at CurtissPOS! Receipt: #" . ($finalRes['sale_number'] ?? $saleId));
        }

        echo json_encode($finalRes);
        break;

    // ──────────────────────── MANAGER & ADMIN DASHBOARD ────────────────────────
    case 'get_dashboard':
        if (!Auth::hasRole('super_admin', 'admin', 'manager')) {
            echo json_encode(['success' => false, 'message' => 'Access denied to dashboard analytics.']);
            exit;
        }

        $preset = trim($_GET['preset'] ?? 'today');
        if (!in_array($preset, ['today', 'yesterday', 'this_week', 'this_month'])) {
            $preset = 'today';
        }

        $dateRange = DashboardAnalytics::resolveDateRange($preset);
        $filters = [
            'preset'    => $preset,
            'branch_id' => $branchId
        ];

        $salesAnalytics = DashboardAnalytics::getSalesAnalytics($filters);
        $topProducts = DashboardAnalytics::getProductPerformance($filters, 5);
        $fromTime = ($dateRange['current']['from_date'] ?? date('Y-m-d')) . ' 00:00:00';
        $toTime   = ($dateRange['current']['to_date'] ?? date('Y-m-d')) . ' 23:59:59';

        $paymentBreakdown = Database::fetchAll("
            SELECT p.payment_method, SUM(p.amount) AS total_amount, COUNT(p.id) AS payment_count
            FROM payments p
            JOIN sales s ON p.sale_id = s.id
            WHERE s.branch_id = :b 
              AND s.status = 'completed'
              AND s.created_at BETWEEN :from AND :to
            GROUP BY p.payment_method
            ORDER BY total_amount DESC
        ", [':b' => $branchId, ':from' => $fromTime, ':to' => $toTime]);

        $curr = $salesAnalytics['current'] ?? [];
        $isSpecialUser = Auth::isSpecialUser();

        $grossProfit  = (float)($curr['gross_profit'] ?? 0);
        $profitMargin = (float)($curr['gross_margin_pct'] ?? 0);

        if ($isSpecialUser) {
            $grossProfit  = round($grossProfit * 0.70, 2);
            $profitMargin = round($profitMargin * 0.70, 2);
        }

        $analyticsFormatted = [
            'period'            => $preset,
            'gross_sales'       => (float)($curr['gross_sales'] ?? 0),
            'net_sales'         => (float)($curr['net_sales'] ?? 0),
            'total_discount'    => (float)($curr['total_discounts'] ?? 0),
            'order_count'       => (int)($curr['invoice_count'] ?? 0),
            'gross_profit'      => $grossProfit,
            'profit_margin'     => $profitMargin,
            'avg_order_value'   => (float)($curr['avg_transaction_value'] ?? 0),
            'total_items_sold'  => (int)($curr['units_sold'] ?? 0),
            'current'           => array_merge($curr, [
                'gross_profit'     => $grossProfit,
                'gross_margin_pct' => $profitMargin
            ]),
            'previous'          => $salesAnalytics['previous'] ?? []
        ];

        echo json_encode([
            'success'          => true,
            'preset'           => $preset,
            'date_from'        => $dateRange['current']['from_date'] ?? null,
            'date_to'          => $dateRange['current']['to_date'] ?? null,
            'analytics'        => $analyticsFormatted,
            'top_products'     => $topProducts['items'] ?? [],
            'payment_breakdown'=> $paymentBreakdown,
            'is_special_user'  => $isSpecialUser
        ]);
        break;

    // ──────────────────────── ADMIN AUDIT LOGS ────────────────────────
    case 'get_audit_logs':
        if (!Auth::hasPermission('audit.view') && !Auth::hasRole('super_admin', 'admin', 'manager')) {
            echo json_encode(['success' => false, 'message' => 'Access denied to audit logs.']);
            exit;
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 25)));
        $search = trim($_GET['search'] ?? '');
        $module = trim($_GET['module'] ?? '');
        $actionFilter = trim($_GET['action_filter'] ?? $_GET['action_name'] ?? '');
        $reqBranch = trim($_GET['branch_id'] ?? '');

        // Determine branch filter matching desktop POS:
        // Superadmin views all branches by default unless a specific branch is selected
        $filterBranch = '';
        if ($reqBranch !== '' && $reqBranch !== 'all' && is_numeric($reqBranch)) {
            $filterBranch = (int)$reqBranch;
        } elseif (!Auth::hasRole('super_admin')) {
            $filterBranch = $branchId;
        }

        $filters = [
            'search'    => $search,
            'module'    => $module,
            'action'    => $actionFilter,
            'branch_id' => $filterBranch
        ];

        $paginated = Audit::paginate($filters, $page, $limit);

        echo json_encode([
            'success'    => true,
            'logs'       => $paginated['data'],
            'totalItems' => $paginated['total'],
            'page'       => $paginated['page'],
            'totalPages' => $paginated['total_pages'],
            'modules'    => Audit::getModules(),
            'actions'    => Audit::getActions()
        ]);
        break;

    // ──────────────────────── ADMIN PAYMENTS (VIEW-ONLY: CUSTOMER + SUPPLIER) ────────────────────────
    case 'get_payments':
        if (!Auth::hasRole('super_admin', 'admin')) {
            echo json_encode(['success' => false, 'message' => 'Access denied to payments.']);
            exit;
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 20)));
        $search = trim($_GET['search'] ?? '');
        $type = strtolower(trim($_GET['type'] ?? 'all')); // all | customer | supplier
        if (!in_array($type, ['all', 'customer', 'supplier'], true)) {
            $type = 'all';
        }

        $custWhere = ["p.branch_id = :cb"];
        $supWhere = ["sp.branch_id = :sb"];
        $params = [];

        if ($type !== 'supplier') {
            $params[':cb'] = $branchId;
        }
        if ($type !== 'customer') {
            $params[':sb'] = $branchId;
        }

        if ($search !== '') {
            $st = '%' . $search . '%';
            if ($type !== 'supplier') {
                $custWhere[] = "(p.payment_no LIKE :cs1 OR s.invoice_no LIKE :cs2 OR c.name LIKE :cs3 OR p.payment_method LIKE :cs4 OR p.reference_no LIKE :cs5)";
                for ($i = 1; $i <= 5; $i++) {
                    $params[":cs{$i}"] = $st;
                }
            }
            if ($type !== 'customer') {
                $supWhere[] = "(sp.payment_no LIKE :ss1 OR sup.name LIKE :ss2 OR sup.supplier_code LIKE :ss3 OR sp.payment_method LIKE :ss4 OR sp.reference_no LIKE :ss5)";
                for ($i = 1; $i <= 5; $i++) {
                    $params[":ss{$i}"] = $st;
                }
            }
        }

        $custSql = "
            SELECT
                'customer' AS payment_source,
                p.id,
                p.payment_no,
                p.sale_id AS ref_id,
                s.invoice_no AS doc_no,
                COALESCE(c.name, 'Walk-in Customer') AS party_name,
                p.payment_method,
                p.amount,
                p.reference_no,
                p.settlement_status AS status_label,
                COALESCE(u.full_name, u.username, 'System') AS operator_name,
                p.created_at
            FROM payments p
            INNER JOIN sales s ON p.sale_id = s.id
            LEFT JOIN customers c ON (p.customer_id = c.id OR s.customer_id = c.id)
            LEFT JOIN users u ON p.user_id = u.id
            WHERE " . implode(' AND ', $custWhere);

        $supSql = "
            SELECT
                'supplier' AS payment_source,
                sp.id,
                sp.payment_no,
                sp.supplier_id AS ref_id,
                sup.supplier_code AS doc_no,
                COALESCE(sup.name, 'Supplier') AS party_name,
                sp.payment_method,
                sp.total_amount AS amount,
                sp.reference_no,
                'paid' AS status_label,
                COALESCE(u.full_name, u.username, 'System') AS operator_name,
                sp.created_at
            FROM supplier_payments sp
            INNER JOIN suppliers sup ON sp.supplier_id = sup.id
            LEFT JOIN users u ON sp.created_by = u.id
            WHERE " . implode(' AND ', $supWhere);

        if ($type === 'customer') {
            $unionSql = $custSql;
        } elseif ($type === 'supplier') {
            $unionSql = $supSql;
        } else {
            $unionSql = "({$custSql}) UNION ALL ({$supSql})";
        }

        $totalRow = Database::fetchOne("SELECT COUNT(*) AS total FROM ({$unionSql}) AS combined_payments", $params);
        $totalItems = (int)($totalRow['total'] ?? 0);

        $offset = ($page - 1) * $limit;
        $payments = Database::fetchAll("
            SELECT *
            FROM ({$unionSql}) AS combined_payments
            ORDER BY created_at DESC, id DESC
            LIMIT {$limit} OFFSET {$offset}
        ", $params);

        echo json_encode([
            'success'    => true,
            'payments'   => $payments,
            'totalItems' => $totalItems,
            'page'       => $page,
            'totalPages' => max(1, (int)ceil($totalItems / $limit))
        ]);
        break;

    case 'get_payment_detail':
        if (!Auth::hasRole('super_admin', 'admin')) {
            echo json_encode(['success' => false, 'message' => 'Access denied.']);
            exit;
        }

        $source = strtolower(trim($_GET['source'] ?? ''));
        $id = (int)($_GET['id'] ?? 0);
        if (!$id || !in_array($source, ['customer', 'supplier'], true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid payment reference.']);
            exit;
        }

        if ($source === 'customer') {
            $pay = Database::fetchOne("
                SELECT p.id, p.payment_no, p.sale_id, p.payment_method, p.amount, p.reference_no, p.settlement_status, p.created_at
                FROM payments p
                WHERE p.id = :id AND p.branch_id = :b
            ", [':id' => $id, ':b' => $branchId]);

            if (!$pay) {
                echo json_encode(['success' => false, 'message' => 'Customer payment not found.']);
                exit;
            }

            $sale = Database::fetchOne("
                SELECT
                    s.id, s.invoice_no, s.subtotal, s.discount_amount, s.promo_discount_amount,
                    s.roundup_amount, s.total_amount, s.status, s.created_at,
                    COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                    c.phone AS customer_phone,
                    COALESCE(u.full_name, u.username, 'System') AS cashier_name
                FROM sales s
                LEFT JOIN customers c ON s.customer_id = c.id
                LEFT JOIN users u ON s.user_id = u.id
                WHERE s.id = :sid AND s.branch_id = :b
            ", [':sid' => (int)$pay['sale_id'], ':b' => $branchId]);

            $items = Database::fetchAll("
                SELECT
                    si.id, si.quantity, si.unit_price, si.discount_amount, si.promo_discount_amount, si.line_total,
                    COALESCE(pr.name, 'Item') AS product_name,
                    pr.sku
                FROM sale_items si
                LEFT JOIN products pr ON si.product_id = pr.id
                WHERE si.sale_id = :sid
                ORDER BY si.id ASC
            ", [':sid' => (int)$pay['sale_id']]);

            $invoicePayments = Database::fetchAll("
                SELECT id, payment_no, payment_method, amount, reference_no, settlement_status, created_at
                FROM payments
                WHERE sale_id = :sid AND branch_id = :b
                ORDER BY id ASC
            ", [':sid' => (int)$pay['sale_id'], ':b' => $branchId]);

            echo json_encode([
                'success'  => true,
                'source'   => 'customer',
                'payment'  => $pay,
                'sale'     => $sale,
                'items'    => $items,
                'payments' => $invoicePayments
            ]);
        } else {
            $sp = Database::fetchOne("
                SELECT
                    sp.id, sp.payment_no, sp.supplier_id, sp.payment_date, sp.payment_method,
                    sp.total_amount, sp.reference_no, sp.bank_name, sp.notes, sp.created_at,
                    sup.name AS supplier_name, sup.supplier_code, sup.phone AS supplier_phone, sup.address AS supplier_address,
                    ba.bank_name AS account_bank_name, ba.account_name AS account_name, ba.account_number AS account_number,
                    COALESCE(u.full_name, u.username, 'System') AS operator_name
                FROM supplier_payments sp
                INNER JOIN suppliers sup ON sp.supplier_id = sup.id
                LEFT JOIN bank_accounts ba ON sp.bank_account_id = ba.id
                LEFT JOIN users u ON sp.created_by = u.id
                WHERE sp.id = :id AND sp.branch_id = :b
            ", [':id' => $id, ':b' => $branchId]);

            if (!$sp) {
                echo json_encode(['success' => false, 'message' => 'Supplier payment not found.']);
                exit;
            }

            $allocations = Database::fetchAll("
                SELECT spg.id, spg.grn_id, spg.allocated_amount, g.grn_number, g.status AS grn_status
                FROM supplier_payment_grns spg
                LEFT JOIN grns g ON spg.grn_id = g.id
                WHERE spg.supplier_payment_id = :spid
                ORDER BY spg.id ASC
            ", [':spid' => $id]);

            echo json_encode([
                'success'     => true,
                'source'      => 'supplier',
                'payment'     => $sp,
                'allocations' => $allocations
            ]);
        }
        break;

    // ──────────────────────── ADMIN GRNS (VIEW-ONLY) ────────────────────────
    case 'get_grns':
        if (!Auth::hasRole('super_admin', 'admin')) {
            echo json_encode(['success' => false, 'message' => 'Access denied to GRNs.']);
            exit;
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 20)));
        $search = trim($_GET['search'] ?? '');

        $filters = ['search' => $search];
        $result = GRN::getList($branchId, $filters, $page, $limit);

        $items = $result['items'] ?? [];
        if (!empty($items)) {
            $grnIds = array_column($items, 'id');
            $placeholders = implode(',', array_fill(0, count($grnIds), '?'));
            $counts = Database::fetchAll("
                SELECT grn_id, COUNT(*) AS cnt 
                FROM grn_items 
                WHERE grn_id IN ($placeholders) 
                GROUP BY grn_id
            ", $grnIds);
            $countsMap = array_column($counts, 'cnt', 'grn_id');

            foreach ($items as &$g) {
                $g['total_amount'] = (float)($g['actual_grn_total'] ?? $g['supplier_invoice_amount'] ?? 0);
                $g['total_cost']   = $g['total_amount'];
                $g['item_count']   = (int)($countsMap[$g['id']] ?? 1);
            }
            unset($g);
        }

        echo json_encode([
            'success'    => true,
            'grns'       => $items,
            'totalItems' => $result['totalItems'] ?? 0,
            'page'       => $page,
            'totalPages' => ceil(($result['totalItems'] ?? 0) / $limit)
        ]);
        break;

    case 'get_grn_details':
        if (!Auth::hasRole('super_admin', 'admin')) {
            echo json_encode(['success' => false, 'message' => 'Access denied.']);
            exit;
        }

        $grnId = (int)($_GET['id'] ?? 0);
        $grn = GRN::find($grnId);
        if ($grn) {
            $grn['total_amount'] = (float)($grn['actual_grn_total'] ?? $grn['supplier_invoice_amount'] ?? 0);
            $grn['total_cost']   = $grn['total_amount'];
            $grn['supplier_invoice_number'] = $grn['supplier_invoice_no'] ?? '';

            $items = $grn['items'] ?? [];
            foreach ($items as &$it) {
                $it['total_cost'] = (float)($it['line_total'] ?? ((float)($it['quantity'] ?? 0) * (float)($it['unit_cost'] ?? 0)));
                $it['received_quantity'] = (float)($it['quantity'] ?? 0);
            }
            unset($it);

            echo json_encode(['success' => true, 'grn' => $grn, 'items' => $items]);
        } else {
            echo json_encode(['success' => false, 'message' => 'GRN not found.']);
        }
        break;

    // ──────────────────────── REAL-TIME PULSE ────────────────────────
    case 'pulse':
        $lastCheck = !empty($_GET['last_check']) ? trim($_GET['last_check']) : null;
        $lastSig   = !empty($_GET['last_sig']) ? trim($_GET['last_sig']) : null;
        $pulse = DashboardAnalytics::getRealtimePulse($branchId, $lastCheck, $lastSig);
        echo json_encode(['success' => true, 'data' => $pulse]);
        break;

    // ──────────────────────── COMPLETE DAY END REPORT ────────────────────────
    case 'get_day_end':
        if (!Auth::hasRole('super_admin', 'admin', 'manager')) {
            echo json_encode(['success' => false, 'message' => 'Access denied to day end reports.']);
            exit;
        }

        require_once $posBasePath . '/core/Settings.php';

        $activeDay = BusinessDay::getActiveDay($branchId);
        $rawRequestedDate = trim($_GET['date'] ?? '');
        $requestedDate = $rawRequestedDate;
        $requestedDayId = (int)($_GET['day_id'] ?? 0);
        $targetBday = null;
        $isTodayPreset = ($requestedDate === '' || $requestedDate === 'today');
        $todayStr = date('Y-m-d');
        $yesterdayStr = date('Y-m-d', strtotime('-1 day'));

        if ($requestedDayId > 0) {
            $targetBday = Database::fetchOne("
                SELECT bd.*,
                       u1.username AS opener_name, u1.full_name AS opener_full_name,
                       u2.username AS closer_name, u2.full_name AS closer_full_name,
                       b.name AS branch_name, b.code AS branch_code
                FROM business_days bd
                LEFT JOIN users u1 ON bd.opened_by = u1.id
                LEFT JOIN users u2 ON bd.closed_by = u2.id
                LEFT JOIN branches b ON bd.branch_id = b.id
                WHERE bd.id = :id AND bd.branch_id = :b
            ", [':id' => $requestedDayId, ':b' => $branchId]);
        } else {
            if ($isTodayPreset) {
                $requestedDate = $todayStr;
            } elseif ($requestedDate === 'yesterday') {
                $requestedDate = $yesterdayStr;
            }

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate)) {
                $bdaySelectSql = "
                    SELECT bd.*,
                           u1.username AS opener_name, u1.full_name AS opener_full_name,
                           u2.username AS closer_name, u2.full_name AS closer_full_name,
                           b.name AS branch_name, b.code AS branch_code
                    FROM business_days bd
                    LEFT JOIN users u1 ON bd.opened_by = u1.id
                    LEFT JOIN users u2 ON bd.closed_by = u2.id
                    LEFT JOIN branches b ON bd.branch_id = b.id
                ";

                if ($isTodayPreset) {
                    // 1. Check if a business day was closed today (this is the completed Day End Report for today)
                    $closedToday = Database::fetchOne($bdaySelectSql . "
                        WHERE bd.branch_id = :b AND bd.status = 'closed' AND DATE(bd.closed_at) = :d
                        ORDER BY bd.id DESC
                        LIMIT 1
                    ", [':b' => $branchId, ':d' => $todayStr]);

                    $liveOpenDay = ($activeDay && !empty($activeDay['id'])) ? Database::fetchOne($bdaySelectSql . "
                        WHERE bd.id = :id AND bd.branch_id = :b
                    ", [':id' => (int)$activeDay['id'], ':b' => $branchId]) : null;

                    // If a day was closed today, default to that completed Day End Report (e.g. Day #8 with 152k sales)
                    // If no day closed today yet, show the active open shift
                    if ($closedToday) {
                        $targetBday = $closedToday;
                        $alternateDay = $liveOpenDay;
                    } elseif ($liveOpenDay) {
                        $targetBday = $liveOpenDay;
                    } else {
                        $targetBday = Database::fetchOne($bdaySelectSql . "
                            WHERE bd.branch_id = :b AND (bd.business_date = :d1 OR DATE(bd.opened_at) = :d2)
                            ORDER BY bd.id DESC
                            LIMIT 1
                        ", [':b' => $branchId, ':d1' => $requestedDate, ':d2' => $requestedDate]);
                    }
                } else {
                    // For specific past dates / Yesterday: prioritize the Day End Date (DATE(closed_at)) first
                    $targetBday = Database::fetchOne($bdaySelectSql . "
                        WHERE bd.branch_id = :b AND bd.status = 'closed' AND DATE(bd.closed_at) = :d
                        ORDER BY bd.id DESC
                        LIMIT 1
                    ", [':b' => $branchId, ':d' => $requestedDate]);

                    // Fallback: exact business_date match (e.g. open register or unclosed day)
                    if (!$targetBday) {
                        $targetBday = Database::fetchOne($bdaySelectSql . "
                            WHERE bd.branch_id = :b AND bd.business_date = :d
                            ORDER BY bd.id DESC
                            LIMIT 1
                        ", [':b' => $branchId, ':d' => $requestedDate]);
                    }

                    // Fallback: match by opening date
                    if (!$targetBday) {
                        $targetBday = Database::fetchOne($bdaySelectSql . "
                            WHERE bd.branch_id = :b AND DATE(bd.opened_at) = :d1
                            ORDER BY bd.id DESC
                            LIMIT 1
                        ", [':b' => $branchId, ':d1' => $requestedDate]);
                    }
                }
            }
        }

        // Helper: build calendar-date sales summary & invoice list when no register row matches or when scoping multi-day open register
        $buildCalendarSales = function (int $bId, string $dateStr): array {
            $start = $dateStr . ' 00:00:00';
            $end   = $dateStr . ' 23:59:59';

            $agg = Database::fetchOne("
                SELECT
                    COUNT(id) AS total_invoices,
                    COALESCE(SUM(subtotal), 0) AS gross_sales,
                    COALESCE(SUM(discount_amount), 0) AS manual_discounts,
                    COALESCE(SUM(promo_discount_amount), 0) AS promo_discounts,
                    COALESCE(SUM(discount_amount + promo_discount_amount), 0) AS total_discounts,
                    COALESCE(SUM(total_amount), 0) AS net_sales,
                    COALESCE(SUM(total_cost), 0) AS total_cogs
                FROM sales
                WHERE branch_id = :b
                  AND status = 'completed'
                  AND created_at >= :start_dt AND created_at <= :end_dt
            ", [':b' => $bId, ':start_dt' => $start, ':end_dt' => $end]);

            $itemsAgg = Database::fetchOne("
                SELECT COALESCE(SUM(si.quantity), 0) AS total_items_sold
                FROM sale_items si
                INNER JOIN sales s ON si.sale_id = s.id
                WHERE s.branch_id = :b
                  AND s.status = 'completed'
                  AND s.created_at >= :start_dt AND s.created_at <= :end_dt
            ", [':b' => $bId, ':start_dt' => $start, ':end_dt' => $end]);

            $pmRows = Database::fetchAll("
                SELECT p.payment_method, COUNT(p.id) AS tx_count, COALESCE(SUM(p.amount), 0) AS total_amount
                FROM payments p
                INNER JOIN sales s ON p.sale_id = s.id
                WHERE s.branch_id = :b
                  AND s.status = 'completed'
                  AND s.created_at >= :start_dt AND s.created_at <= :end_dt
                GROUP BY p.payment_method
                ORDER BY total_amount DESC
            ", [':b' => $bId, ':start_dt' => $start, ':end_dt' => $end]);

            $netSales = (float)($agg['net_sales'] ?? 0);
            $totalCogs = (float)($agg['total_cogs'] ?? 0);
            $grossProfit = $netSales - $totalCogs;
            $grossMargin = $netSales > 0 ? round(($grossProfit / $netSales) * 100, 2) : 0;

            return [
                'total_invoices'   => (int)($agg['total_invoices'] ?? 0),
                'total_items_sold' => (float)($itemsAgg['total_items_sold'] ?? 0),
                'gross_sales'      => (float)($agg['gross_sales'] ?? 0),
                'manual_discounts' => (float)($agg['manual_discounts'] ?? 0),
                'promo_discounts'  => (float)($agg['promo_discounts'] ?? 0),
                'total_discounts'  => (float)($agg['total_discounts'] ?? 0),
                'net_sales'        => $netSales,
                'total_cogs'       => $totalCogs,
                'gross_profit'     => $grossProfit,
                'gross_margin'     => $grossMargin,
                'payment_methods'  => $pmRows
            ];
        };

        $branchInfo = Settings::getBranchInfo((int)($targetBday['branch_id'] ?? $branchId));

        if (!$targetBday) {
            // Even without a business_days row, check if sales exist on that calendar date
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate)) {
                $calSummary = $buildCalendarSales($branchId, $requestedDate);
                $calInvoices = Database::fetchAll("
                    SELECT s.id, s.invoice_no, s.total_amount, s.discount_amount, s.promo_discount_amount, s.created_at,
                           COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                           COALESCE(u.full_name, u.username, 'System') AS cashier_name,
                           COALESCE(GROUP_CONCAT(DISTINCT p.payment_method SEPARATOR ', '), 'cash') AS payment_methods
                    FROM sales s
                    LEFT JOIN customers c ON s.customer_id = c.id
                    LEFT JOIN users u ON s.user_id = u.id
                    LEFT JOIN payments p ON p.sale_id = s.id
                    WHERE s.branch_id = :b AND s.status = 'completed'
                      AND s.created_at >= :start_dt AND s.created_at <= :end_dt
                    GROUP BY s.id
                    ORDER BY s.id DESC
                    LIMIT 100
                ", [':b' => $branchId, ':start_dt' => $requestedDate . ' 00:00:00', ':end_dt' => $requestedDate . ' 23:59:59']);

                if ($calSummary['total_invoices'] > 0 || $isTodayPreset) {
                    echo json_encode([
                        'success'             => true,
                        'found'               => true,
                        'synthetic_daily'     => true,
                        'business_day'        => [
                            'id'            => 0,
                            'branch_id'     => $branchId,
                            'business_date' => $requestedDate,
                            'status'        => $isTodayPreset ? 'open' : 'closed',
                            'opened_at'     => $requestedDate . ' 00:00:00',
                            'closed_at'     => $isTodayPreset ? null : ($requestedDate . ' 23:59:59'),
                            'opener_name'   => 'Daily Summary',
                            'branch_name'   => $branchInfo['name'] ?? ('Branch #' . $branchId),
                            'branch_code'   => $branchInfo['code'] ?? ''
                        ],
                        'branch_info'          => $branchInfo,
                        'sales_summary'        => $calSummary,
                        'recent_invoices'      => $calInvoices,
                        'customer_collections' => [],
                        'supplier_payments'    => [],
                        'employee_advances'    => [],
                        'petty_cash_expenses'  => [],
                        'petty_cash_reimbursements' => [],
                        'general_expenses'     => [],
                        'payroll_payments'     => [],
                        'refunds'              => [],
                        'manual_movements'     => [],
                        'card_machine_summary' => [],
                        'drawer_summary'       => [],
                        'closing_transfers'    => [],
                        'denominations'        => null,
                        'is_active_day'        => $isTodayPreset
                    ]);
                    exit;
                }
            }

            echo json_encode([
                'success'        => true,
                'found'          => false,
                'requested_date' => $requestedDate,
                'message'        => 'No business day record found for ' . ($requestedDate ?: $todayStr) . '.',
                'active_day'     => $activeDay
            ]);
            exit;
        }

        $bdayId = (int)$targetBday['id'];
        $reportData = BusinessDay::getDayComprehensiveSummary($bdayId);

        // Determine window for invoice list (if viewing a past date on a multi-day open register, scope sales & invoices strictly to that calendar date!)
        $isPastDateOnOpenReg = (!$requestedDayId && $targetBday['status'] === 'open' && $requestedDate < $todayStr && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate));
        if ($isPastDateOnOpenReg) {
            $invStart = $requestedDate . ' 00:00:00';
            $invEnd   = $requestedDate . ' 23:59:59';
            $reportData['sales_summary'] = $buildCalendarSales((int)$targetBday['branch_id'], $requestedDate);
        } elseif ($isTodayPreset && $targetBday['status'] === 'open' && $targetBday['business_date'] < $todayStr) {
            // Multi-day open register viewed under "Today": show today's live calendar sales in sales_summary while preserving drawer totals
            $invStart = $todayStr . ' 00:00:00';
            $invEnd   = date('Y-m-d H:i:s');
            $todayCalSales = $buildCalendarSales((int)$targetBday['branch_id'], $todayStr);
            if ($todayCalSales['total_invoices'] > 0) {
                $reportData['sales_summary'] = $todayCalSales;
            }
        } else {
            $invStart = $targetBday['opened_at'];
            $invEnd   = !empty($targetBday['closed_at']) ? $targetBday['closed_at'] : date('Y-m-d H:i:s');
        }

        $recentInvoices = Database::fetchAll("
            SELECT s.id, s.invoice_no, s.total_amount, s.discount_amount, s.promo_discount_amount, s.created_at,
                   COALESCE(c.name, 'Walk-in Customer') AS customer_name,
                   COALESCE(u.full_name, u.username, 'System') AS cashier_name,
                   COALESCE(GROUP_CONCAT(DISTINCT p.payment_method SEPARATOR ', '), 'cash') AS payment_methods
            FROM sales s
            LEFT JOIN customers c ON s.customer_id = c.id
            LEFT JOIN users u ON s.user_id = u.id
            LEFT JOIN payments p ON p.sale_id = s.id
            WHERE s.branch_id = :b AND s.status = 'completed'
              AND s.created_at >= :start_dt AND s.created_at <= :end_dt
            GROUP BY s.id
            ORDER BY s.id DESC
            LIMIT 100
        ", [':b' => (int)$targetBday['branch_id'], ':start_dt' => $invStart, ':end_dt' => $invEnd]);

        // Closing split transfers resolution
        $closingTransfers = [];
        if (!empty($targetBday['split_transfers'])) {
            $rawSplits = is_array($targetBday['split_transfers']) ? $targetBday['split_transfers'] : json_decode($targetBday['split_transfers'], true);
            if (!empty($rawSplits) && is_array($rawSplits)) {
                $bankIds = [];
                foreach ($rawSplits as $rs) {
                    if (!empty($rs['bank_account_id'])) {
                        $bankIds[] = (int)$rs['bank_account_id'];
                    }
                }
                $bankMap = [];
                if (!empty($bankIds)) {
                    $inCl = implode(',', array_unique($bankIds));
                    $banks = Database::fetchAll("SELECT id, bank_name, account_number FROM bank_accounts WHERE id IN ($inCl)");
                    foreach ($banks as $bk) {
                        $bankMap[$bk['id']] = $bk['bank_name'] . ' (' . $bk['account_number'] . ')';
                    }
                }
                foreach ($rawSplits as $rs) {
                    $closingTransfers[] = [
                        'destination_type' => $rs['type'] ?? 'safe',
                        'amount'           => (float)($rs['amount'] ?? 0),
                        'bank_name'        => !empty($rs['bank_account_id']) ? ($bankMap[$rs['bank_account_id']] ?? 'Bank') : '',
                        'notes'            => $rs['notes'] ?? ''
                    ];
                }
            }
        }

        // Cash denominations
        $denomData = !empty($targetBday['cash_denominations']) 
            ? (is_array($targetBday['cash_denominations']) ? $targetBday['cash_denominations'] : json_decode($targetBday['cash_denominations'], true)) 
            : null;

        $branchInfo = Settings::getBranchInfo((int)($targetBday['branch_id'] ?? $branchId));
        $canViewProfit = Auth::hasRole('super_admin', 'admin');
        $salesSummaryOut = $reportData['sales_summary'] ?? [];
        if (!$canViewProfit && is_array($salesSummaryOut)) {
            unset($salesSummaryOut['total_cogs'], $salesSummaryOut['gross_profit'], $salesSummaryOut['gross_margin_pct']);
        }

        echo json_encode([
            'success'            => true,
            'found'              => true,
            'can_view_profit'    => $canViewProfit,
            'business_day'       => $targetBday,
            'branch_info'        => $branchInfo,
            'sales_summary'      => $salesSummaryOut,
            'recent_invoices'    => $recentInvoices ?? [],
            'customer_collections' => $reportData['customer_collections'] ?? [],
            'supplier_payments'  => $reportData['supplier_payments'] ?? [],
            'employee_advances'  => $reportData['employee_advances'] ?? [],
            'petty_cash_expenses'=> $reportData['petty_cash_expenses'] ?? [],
            'petty_cash_reimbursements' => $reportData['petty_cash_reimbursements'] ?? [],
            'general_expenses'   => $reportData['general_expenses'] ?? [],
            'payroll_payments'   => $reportData['payroll_payments'] ?? [],
            'refunds'            => $reportData['refunds'] ?? [],
            'manual_movements'   => $reportData['manual_movements'] ?? [],
            'card_machine_summary'=> $reportData['card_machine_summary'] ?? BusinessDay::getCardMachineSummary($bdayId),
            'drawer_summary'     => $reportData['drawer_summary'] ?? [],
            'closing_transfers'  => $closingTransfers,
            'denominations'      => $denomData,
            'is_active_day'      => ($activeDay && (int)$activeDay['id'] === $bdayId),
            'alternate_day'      => $alternateDay ?? null,
            'closed_day_today'   => $closedToday ?? null,
            'live_open_day'      => $liveOpenDay ?? null
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown mobile API action: ' . htmlspecialchars($action)]);
        break;
}
