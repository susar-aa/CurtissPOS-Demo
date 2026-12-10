<?php
/**
 * Curtiss POS - POS Billing Core AJAX API (Stage 6)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Sale.php';
require_once __DIR__ . '/core/Customer.php';
require_once __DIR__ . '/core/DiscountEngine.php';
require_once __DIR__ . '/core/Logger.php';

try {
    if (!Auth::isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized session.']);
        exit;
    }

    if ((!Auth::hasPermission('pos.access') && !Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER, ROLE_CASHIER)) || Auth::isSpecialUser()) {
        echo json_encode(['success' => false, 'message' => 'Access denied: Special User is strictly view-only or unauthorized.']);
        exit;
    }

    $branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? Auth::getCurrentBranchId() ?? 1);
    if (!empty($_GET['branch_id'])) {
        $branchId = (int)$_GET['branch_id'];
    }
    $userId = Auth::getUserId();

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    // Support raw JSON body for complex payloads
    $inputData = [];
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $parsed = json_decode($rawInput, true);
        if (is_array($parsed)) {
            $inputData = $parsed;
        }
    }
    if (empty($action) && !empty($inputData['action'])) {
        $action = $inputData['action'];
    }

    switch ($action) {
        case 'search_products':
            $q = trim($_GET['q'] ?? $_POST['q'] ?? $inputData['q'] ?? '');
            $products = Sale::searchProducts($branchId, $q);
            echo json_encode(['success' => true, 'data' => $products]);
            break;

        case 'get_product_lots':
            $productId = (int)($_GET['product_id'] ?? $_POST['product_id'] ?? $inputData['product_id'] ?? 0);
            if ($productId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
                exit;
            }
            $lots = Sale::getAvailableLotsForProduct($productId, $branchId);
            echo json_encode(['success' => true, 'data' => $lots]);
            break;

        case 'search_customers':
            $q = trim($_GET['q'] ?? $_POST['q'] ?? $inputData['q'] ?? '');
            $res = Customer::all(['search' => $q, 'status' => 'active'], 1, 10);
            echo json_encode(['success' => true, 'data' => $res['items']]);
            break;

        case 'quick_create_customer':
            $name = trim($inputData['name'] ?? $_POST['name'] ?? '');
            $phone = trim($inputData['phone'] ?? $_POST['phone'] ?? '');
            $whatsapp = trim($inputData['whatsapp'] ?? $_POST['whatsapp'] ?? '');

            if (empty($name)) {
                echo json_encode(['success' => false, 'message' => 'Customer name is required.']);
                exit;
            }

            // Limit phone and whatsapp to max 10 numeric digits
            $cleanPhone = !empty($phone) ? substr(preg_replace('/[^0-9]/', '', $phone), 0, 10) : null;
            $cleanWhatsapp = !empty($whatsapp) ? substr(preg_replace('/[^0-9]/', '', $whatsapp), 0, 10) : null;

            $hasCreditLimit = !empty($inputData['has_credit_limit']) || !empty($_POST['has_credit_limit']);
            $creditLimit = null;
            if ($hasCreditLimit) {
                $rawLimit = $inputData['credit_limit'] ?? $_POST['credit_limit'] ?? null;
                $creditLimit = ($rawLimit !== null && $rawLimit !== '') ? (float)$rawLimit : 0.00;
            }

            $createRes = Customer::create([
                'name'             => $name,
                'phone'            => $cleanPhone,
                'whatsapp'         => $cleanWhatsapp,
                'has_credit_limit' => $hasCreditLimit,
                'credit_limit'     => $creditLimit,
                'status'           => 'active'
            ]);

            if ($createRes['success']) {
                $newCust = Customer::find((int)$createRes['id']);
                echo json_encode([
                    'success'  => true,
                    'id'       => $createRes['id'],
                    'customer' => $newCust,
                    'message'  => "Customer '{$name}' created successfully."
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => $createRes['message']]);
            }
            break;

        case 'get_walkin_customer':
            $walkin = Database::fetchOne("SELECT * FROM customers WHERE is_walkin = 1 AND status = 'active' LIMIT 1");
            if (!$walkin) {
                $walkin = Database::fetchOne("SELECT * FROM customers WHERE customer_code = 'CUST-WALKIN' LIMIT 1");
            }
            if (!$walkin) {
                // Self-heal default Walk-in record if missing
                Database::execute("
                    INSERT INTO customers (customer_code, name, address, is_walkin, status, credit_limit, credit_balance)
                    VALUES ('CUST-WALKIN', 'Walk-in Customer', 'Default POS General Customer', 1, 'active', 0.00, 0.00)
                ");
                $walkin = Database::fetchOne("SELECT * FROM customers WHERE customer_code = 'CUST-WALKIN' LIMIT 1");
            }
            echo json_encode(['success' => true, 'data' => $walkin]);
            break;

        case 'parse_discount':
            $discountStr = $_GET['discount'] ?? $_POST['discount'] ?? $inputData['discount'] ?? '';
            $subtotal = (float)($_GET['subtotal'] ?? $_POST['subtotal'] ?? $inputData['subtotal'] ?? 0);
            $eligibleSubtotal = isset($_GET['eligible_subtotal']) ? (float)$_GET['eligible_subtotal'] : (isset($_POST['eligible_subtotal']) ? (float)$_POST['eligible_subtotal'] : (isset($inputData['eligible_subtotal']) ? (float)$inputData['eligible_subtotal'] : $subtotal));
            $parsed = Sale::parseDiscount($discountStr, $eligibleSubtotal);
            $suggestion = Sale::calculateRoundupSuggestion(max(0, $subtotal - $parsed['total_discount']));
            echo json_encode([
                'success'    => true, 
                'parsed'     => $parsed,
                'suggestion' => $suggestion
            ]);
            break;

        case 'evaluate_discounts':
            $items = $inputData['items'] ?? (isset($_POST['items']) ? (is_array($_POST['items']) ? $_POST['items'] : json_decode($_POST['items'], true)) : []);
            if (!is_array($items)) {
                $items = [];
            }
            $context = [
                'branch_id'               => (int)($inputData['branch_id'] ?? $_POST['branch_id'] ?? $branchId),
                'customer_id'             => !empty($inputData['customer_id'] ?? $_POST['customer_id']) ? (int)($inputData['customer_id'] ?? $_POST['customer_id']) : null,
                'coupon_code'             => trim($inputData['coupon_code'] ?? $_POST['coupon_code'] ?? ''),
                'payment_method'          => trim($inputData['payment_method'] ?? $_POST['payment_method'] ?? ''),
                'manual_invoice_discount' => trim($inputData['manual_invoice_discount'] ?? $_POST['manual_invoice_discount'] ?? ''),
            ];
            $result = DiscountEngine::evaluateCart($items, $context);
            echo json_encode([
                'success' => true,
                'data'    => $result
            ]);
            break;

        case 'validate_coupon':
            $couponCode = trim($inputData['coupon_code'] ?? $_POST['coupon_code'] ?? $_GET['coupon_code'] ?? '');
            $customerId = !empty($inputData['customer_id'] ?? $_POST['customer_id']) ? (int)($inputData['customer_id'] ?? $_POST['customer_id']) : null;
            $res = DiscountEngine::validateCoupon($couponCode, $branchId, $customerId);
            echo json_encode($res);
            break;

        case 'hold_invoice':
            if (!Auth::hasPermission('sales.hold') && !Auth::hasPermission('sales.create')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to hold invoices.']);
                exit;
            }
            $payload = !empty($inputData['items']) ? $inputData : $_POST;
            $res = Sale::holdInvoice($payload, $userId, $branchId);
            echo json_encode($res);
            break;

        case 'get_held_invoices':
            if (!Auth::hasPermission('sales.hold')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to view held invoices.']);
                exit;
            }
            $heldList = Sale::getHeldInvoices($branchId);
            echo json_encode(['success' => true, 'data' => $heldList]);
            break;

        case 'get_sales_history':
            $page = max(1, (int)($_GET['page'] ?? $inputData['page'] ?? 1));
            $limit = max(10, min(100, (int)($_GET['limit'] ?? $inputData['limit'] ?? 25)));
            $search = trim($_GET['search'] ?? $inputData['search'] ?? '');
            $preset = trim($_GET['date_preset'] ?? $inputData['date_preset'] ?? 'today');
            
            $filters = [];
            if (!empty($search)) {
                $filters['search'] = $search;
                // If searching for a specific invoice/customer, do not restrict to today so older receipts can be found
                if ($preset === 'today') {
                    $preset = 'all';
                }
            }
            if (!empty($preset) && $preset !== 'all') {
                $filters['date_preset'] = $preset;
            }
            if (!empty($_GET['status']) || !empty($inputData['status'])) {
                $filters['status'] = trim($_GET['status'] ?? $inputData['status']);
            }

            $res = Sale::getList($branchId, $filters, $page, $limit);
            echo json_encode([
                'success' => true,
                'data' => $res['items'],
                'pagination' => [
                    'page' => $res['page'],
                    'limit' => $res['limit'],
                    'totalItems' => $res['totalItems'],
                    'totalPages' => $res['totalPages']
                ]
            ]);
            break;

        case 'get_sale_details':
            $saleId = (int)($_GET['sale_id'] ?? $inputData['sale_id'] ?? 0);
            if ($saleId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid sale ID.']);
                exit;
            }
            $sale = Sale::getSaleDetails($saleId);
            if (!$sale) {
                echo json_encode(['success' => false, 'message' => 'Sale not found.']);
                exit;
            }
            echo json_encode([
                'success'  => true,
                'sale'     => $sale['sale'],
                'items'    => $sale['items'],
                'payments' => $sale['payments']
            ]);
            break;

        case 'resume_invoice':
            if (!Auth::hasPermission('sales.hold')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to resume held invoices.']);
                exit;
            }
            $saleId = (int)($_GET['sale_id'] ?? $_POST['sale_id'] ?? $inputData['sale_id'] ?? 0);
            $saleData = Sale::getSaleWithItems($saleId, $branchId);
            if (!$saleData) {
                echo json_encode(['success' => false, 'message' => 'Held invoice not found.']);
                exit;
            }
            echo json_encode(['success' => true, 'data' => $saleData]);
            break;

        case 'cancel_invoice':
            if (!Auth::hasPermission('sales.create')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to cancel sale.']);
                exit;
            }
            $saleId = (int)($_GET['sale_id'] ?? $_POST['sale_id'] ?? $inputData['sale_id'] ?? 0);
            $reason = trim($_GET['reason'] ?? $_POST['reason'] ?? $inputData['reason'] ?? 'Cancelled by Cashier');
            $res = Sale::cancelInvoice($saleId, $userId, $branchId, $reason);
            echo json_encode($res);
            break;

        case 'prepare_draft':
            if (!Auth::hasPermission('sales.create')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to create sales.']);
                exit;
            }
            $payload = !empty($inputData['items']) ? $inputData : $_POST;
            $res = Sale::prepareDraftSale($payload, $userId, $branchId);
            echo json_encode($res);
            break;

        case 'finalize_sale':
            if (!Auth::hasPermission('sales.create')) {
                echo json_encode(['success' => false, 'message' => 'Permission denied to finalize sales.']);
                exit;
            }
            $saleId = (int)($inputData['sale_id'] ?? $_POST['sale_id'] ?? 0);
            $payments = $inputData['payments'] ?? $_POST['payments'] ?? [];
            if (!empty($inputData['applied_promotions']) && is_array($inputData['applied_promotions'])) {
                $payments['applied_promotions'] = $inputData['applied_promotions'];
            }
            if (!empty($inputData['sales_rep_id'])) {
                $payments['sales_rep_id'] = (int)$inputData['sales_rep_id'];
            }
            $customerId = !empty($inputData['customer_id']) ? (int)$inputData['customer_id'] : (!empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null);
            $res = Sale::finalizeSale($saleId, $payments, $userId, $branchId, $customerId);
            echo json_encode($res);
            break;

        case 'update_draft_customer':
            $saleId = (int)($inputData['sale_id'] ?? $_POST['sale_id'] ?? 0);
            $customerId = (int)($inputData['customer_id'] ?? $_POST['customer_id'] ?? 0);
            if ($saleId > 0 && $customerId > 0) {
                Database::execute("
                    UPDATE sales SET customer_id = :cid WHERE id = :sid AND status = 'draft'
                ", [':cid' => $customerId, ':sid' => $saleId]);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
            }
            break;

        case 'get_bank_accounts':
            $bankAccounts = Database::fetchAll("
                SELECT id, bank_name, account_name, account_number 
                FROM bank_accounts 
                WHERE status = 'active' 
                  AND deleted_at IS NULL
                  AND show_on_pos = 1 
                  AND (branch_id IS NULL OR branch_id = :b)
                ORDER BY bank_name ASC, account_name ASC
            ", [':b' => $branchId]);
            echo json_encode(['success' => true, 'data' => $bankAccounts]);
            break;

        case 'get_card_machines':
            require_once __DIR__ . '/core/CardMachine.php';
            $cardMachines = CardMachine::getActiveByBranch($branchId);
            echo json_encode(['success' => true, 'data' => $cardMachines]);
            break;

        case 'validate_voucher':
            require_once __DIR__ . '/core/GiftVoucher.php';
            $code = trim($_GET['code'] ?? $_POST['code'] ?? $inputData['code'] ?? '');
            $payable = (float)($_GET['payable'] ?? $_POST['payable'] ?? $inputData['payable'] ?? 0);
            $valRes = GiftVoucher::validateVoucher($code, $payable);
            echo json_encode($valRes);
            break;

        case 'validate_credit_note':
            require_once __DIR__ . '/core/CustomerCreditNote.php';
            $code = trim($_GET['code'] ?? $_POST['code'] ?? $inputData['code'] ?? $_GET['credit_note_no'] ?? $_POST['credit_note_no'] ?? $inputData['credit_note_no'] ?? '');
            $requestedAmount = (float)($_GET['amount'] ?? $_POST['amount'] ?? $inputData['amount'] ?? 0);
            $valRes = CustomerCreditNote::validateForRedemption($code, $branchId, $requestedAmount);
            echo json_encode($valRes);
            break;

        case 'get_credit_note_details':
            require_once __DIR__ . '/core/CustomerCreditNote.php';
            $code = trim($_GET['code'] ?? $_POST['code'] ?? $inputData['code'] ?? $_GET['credit_note_no'] ?? '');
            $note = CustomerCreditNote::getByNoteNo($code, null);
            if (!$note) {
                echo json_encode(['success' => false, 'message' => "Credit note '{$code}' not found."]);
            } else {
                echo json_encode(['success' => true, 'note' => $note]);
            }
            break;

        case 'check_gift_card_code':
            $code = trim($_GET['code'] ?? $_POST['code'] ?? $inputData['code'] ?? '');
            if (empty($code)) {
                echo json_encode(['success' => false, 'duplicate' => false, 'available' => false, 'message' => 'Gift card code is required.']);
                exit;
            }
            $existing = Database::fetchOne("
                SELECT id, voucher_code, status 
                FROM gift_vouchers 
                WHERE LOWER(voucher_code) = LOWER(:c) AND deleted_at IS NULL
            ", [':c' => $code]);
            if ($existing) {
                echo json_encode([
                    'success'   => true, 
                    'duplicate' => true, 
                    'available' => false,
                    'message'   => "Gift Card Code '{$code}' already exists in system (Status: {$existing['status']}). Please enter a unique code."
                ]);
            } else {
                echo json_encode([
                    'success'   => true, 
                    'duplicate' => false, 
                    'available' => true,
                    'message'   => 'Gift Card Code is available.'
                ]);
            }
            break;

        case 'get_gift_card_system_info':
            $gcInfo = Sale::getOrCreateGiftCardSystemProduct($branchId);
            echo json_encode(['success' => true, 'data' => $gcInfo]);
            break;

        case 'search_sales_reps':
            require_once __DIR__ . '/core/Employee.php';
            $q = trim($_GET['q'] ?? $_POST['q'] ?? $inputData['q'] ?? '');
            $reps = Employee::getSalesReps($branchId);
            if (!empty($q)) {
                $qLower = strtolower($q);
                $reps = array_values(array_filter($reps, function($r) use ($qLower) {
                    return strpos(strtolower($r['full_name']), $qLower) !== false ||
                           strpos(strtolower($r['employee_code']), $qLower) !== false;
                }));
            }
            echo json_encode(['success' => true, 'data' => $reps]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid POS action requested.']);
            break;
    }
} catch (Throwable $e) {
    Logger::error("POS API Exception: " . $e->getMessage(), $e);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
