<?php
/**
 * Curtiss POS - Suppliers Controller (with Opening Balance & Details Panel support)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Supplier.php';
require_once __DIR__ . '/core/SupplierOpeningBalance.php';
require_once __DIR__ . '/core/SupplierPayment.php';

Auth::requireAuth();

if (!Auth::hasPermission('suppliers.view') && !Auth::hasPermission('suppliers.manage')) {
    View::renderBlank('errors/403');
    exit();
}

$user = Auth::user();
$userId = (int)($user['id'] ?? 1);

// Handle Super Admin / Admin branch switching via GET parameter
if (Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN) && isset($_GET['branch_id'])) {
    $reqBranchId = (int)$_GET['branch_id'];
    if ($reqBranchId > 0) {
        Auth::switchBranch($reqBranchId);
    }
}

$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

$errorMsg = null;
$successMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update' || $action === 'toggle' || $action === 'post_opening_balance' || $action === 'reverse_opening_balance' || $action === 'process_supplier_payment') {
        if (!Auth::hasPermission('suppliers.manage')) {
            $errorMsg = 'Permission denied: You do not have permission to manage suppliers.';
        }
    } elseif ($action === 'delete' || $action === 'restore') {
        if (!Auth::hasPermission('suppliers.delete') && !Auth::hasPermission('suppliers.manage')) {
            $errorMsg = 'Permission denied: You do not have permission to delete or restore suppliers.';
        }
    }

    if (empty($errorMsg)) {
        if ($action === 'create') {
            $name = $_POST['name'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $whatsapp = $_POST['whatsapp'] ?? '';
            $address = $_POST['address'] ?? '';
            $status = $_POST['status'] ?? 'active';
            $supplierCode = $_POST['supplier_code'] ?? null;
            $bankName = $_POST['bank_name'] ?? null;
            $bankAccountName = $_POST['bank_account_name'] ?? null;
            $bankAccountNo = $_POST['bank_account_no'] ?? null;
            $bankBranch = $_POST['bank_branch'] ?? null;

            $res = Supplier::create($name, $phone, $whatsapp, $address, $status, $supplierCode, $bankName, $bankAccountName, $bankAccountNo, $bankBranch, $branchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $name = $_POST['name'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $whatsapp = $_POST['whatsapp'] ?? '';
            $address = $_POST['address'] ?? '';
            $status = $_POST['status'] ?? 'active';
            $supplierCode = $_POST['supplier_code'] ?? null;
            $bankName = $_POST['bank_name'] ?? null;
            $bankAccountName = $_POST['bank_account_name'] ?? null;
            $bankAccountNo = $_POST['bank_account_no'] ?? null;
            $bankBranch = $_POST['bank_branch'] ?? null;

            $res = Supplier::update($id, $name, $phone, $whatsapp, $address, $status, $supplierCode, $bankName, $bankAccountName, $bankAccountNo, $bankBranch, $branchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Supplier::toggleStatus($id, $branchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Supplier::delete($id, $branchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'restore') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Supplier::restore($id, $branchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'post_opening_balance') {
            $targetBranchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : $branchId;
            $res = SupplierOpeningBalance::postOpeningBalance($_POST, $userId, $targetBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'reverse_opening_balance') {
            $obId = (int)($_POST['opening_balance_id'] ?? 0);
            $reason = $_POST['reversal_reason'] ?? '';
            $targetBranchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : $branchId;
            $res = SupplierOpeningBalance::reverseOpeningBalance($obId, $reason, $userId, $targetBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'process_supplier_payment') {
            $targetBranchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : $branchId;
            $res = SupplierPayment::processPayment($_POST, $userId, $targetBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        }
    }
}

$viewMode = ($_GET['view'] ?? '') === 'deleted' ? 'deleted' : 'active';
$search = $_GET['search'] ?? null;

$deletedSuppliers = Supplier::deleted($branchId);
$deletedCount = count($deletedSuppliers);

if ($viewMode === 'deleted') {
    $suppliers = $deletedSuppliers;
} else {
    $suppliers = Supplier::all(false, $search, $branchId);
}

// Fetch active bank accounts and cash accounts scoped to current branch for supplier payment options
$bankAccounts = Database::fetchAll("SELECT * FROM bank_accounts WHERE status = 'active' AND (branch_id = :bid OR branch_id IS NULL) ORDER BY bank_name ASC", [':bid' => $branchId]);
$cashAccounts = Accounting::getCashAccounts($branchId);

// Fetch active branch name for context display and all branches for filter selector
$branchInfo = Database::fetchOne("SELECT name FROM branches WHERE id = :id", [':id' => $branchId]);
$branchName = $branchInfo['name'] ?? "Branch #{$branchId}";
$branches = Database::fetchAll("SELECT id, name, code FROM branches WHERE status = 'active' AND deleted_at IS NULL ORDER BY id ASC");

// Enrich suppliers list with outstanding balances, active OB, and summary stats using single batched query
$incompleteCount = 0;
$supplierIds = array_column($suppliers, 'id');
$batchSummaries = !empty($supplierIds) ? SupplierPayment::getBatchSupplierSummaries($supplierIds, $branchId) : [];

foreach ($suppliers as &$s) {
    $sId = (int)$s['id'];
    $summary = $batchSummaries[$sId] ?? [];
    $s['total_outstanding']      = $summary['total_outstanding'] ?? 0.00;
    $s['total_credit_balance']   = $summary['total_credit_balance'] ?? 0.00;
    $s['active_opening_balance'] = $summary['active_opening_balance'] ?? null;
    $s['approved_grns_count']    = (int)($summary['approved_grns_count'] ?? 0);
    $s['payment_history_count']  = (int)($summary['payment_history_count'] ?? 0);
    $s['latest_outstanding_date'] = $summary['latest_outstanding_date'] ?? null;
    $s['oldest_outstanding_date'] = $summary['oldest_outstanding_date'] ?? null;
    $s['activity_ledger']        = []; // Loaded on-demand via AJAX when opening slide-in drawer
    $s['needs_review']           = (empty(trim($s['phone'] ?? '')) && empty(trim($s['address'] ?? '')));
    if ($s['needs_review'] && $viewMode !== 'deleted') {
        $incompleteCount++;
    }
}
unset($s);

$currentSort = $_GET['sort'] ?? 'outstanding_date_desc';
$currentDue  = $_GET['due'] ?? 'all';

// Apply due status filter
if ($currentDue === 'has_due') {
    $suppliers = array_values(array_filter($suppliers, function($s) {
        return (float)($s['total_outstanding'] ?? 0) > 0.001;
    }));
} elseif ($currentDue === 'settled') {
    $suppliers = array_values(array_filter($suppliers, function($s) {
        return (float)($s['total_outstanding'] ?? 0) <= 0.001;
    }));
}

// Apply multi-option sorting
usort($suppliers, function($a, $b) use ($currentSort, $viewMode) {
    switch ($currentSort) {
        case 'outstanding_desc':
            $cmp = ((float)($b['total_outstanding'] ?? 0)) <=> ((float)($a['total_outstanding'] ?? 0));
            if ($cmp !== 0) return $cmp;
            return strcasecmp($a['name'] ?? '', $b['name'] ?? '');

        case 'outstanding_asc':
            $cmp = ((float)($a['total_outstanding'] ?? 0)) <=> ((float)($b['total_outstanding'] ?? 0));
            if ($cmp !== 0) return $cmp;
            return strcasecmp($a['name'] ?? '', $b['name'] ?? '');

        case 'outstanding_date_desc': // Latest outstanding to oldest
            $aHasDue = ((float)($a['total_outstanding'] ?? 0) > 0.001) ? 1 : 0;
            $bHasDue = ((float)($b['total_outstanding'] ?? 0) > 0.001) ? 1 : 0;
            if ($aHasDue !== $bHasDue) {
                return $bHasDue <=> $aHasDue;
            }
            if ($aHasDue && $bHasDue) {
                $aDate = $a['latest_outstanding_date'] ?? $a['oldest_outstanding_date'] ?? '';
                $bDate = $b['latest_outstanding_date'] ?? $b['oldest_outstanding_date'] ?? '';
                $dateCmp = strcmp($bDate, $aDate); // newest first
                if ($dateCmp !== 0) return $dateCmp;
                $amtCmp = ((float)($b['total_outstanding'] ?? 0)) <=> ((float)($a['total_outstanding'] ?? 0));
                if ($amtCmp !== 0) return $amtCmp;
            }
            return strcasecmp($a['name'] ?? '', $b['name'] ?? '');

        case 'outstanding_date_asc': // Oldest outstanding to latest (aging first)
            $aHasDue = ((float)($a['total_outstanding'] ?? 0) > 0.001 && !empty($a['oldest_outstanding_date'])) ? 1 : 0;
            $bHasDue = ((float)($b['total_outstanding'] ?? 0) > 0.001 && !empty($b['oldest_outstanding_date'])) ? 1 : 0;
            if ($aHasDue !== $bHasDue) {
                return $bHasDue <=> $aHasDue;
            }
            if ($aHasDue && $bHasDue) {
                $dateCmp = strcmp($a['oldest_outstanding_date'], $b['oldest_outstanding_date']); // oldest first
                if ($dateCmp !== 0) return $dateCmp;
                return ((float)($b['total_outstanding'] ?? 0)) <=> ((float)($a['total_outstanding'] ?? 0));
            }
            return strcasecmp($a['name'] ?? '', $b['name'] ?? '');

        case 'name_desc':
            return strcasecmp($b['name'] ?? '', $a['name'] ?? '');

        case 'newest':
            $tA = !empty($a['created_at']) ? strtotime($a['created_at']) : 0;
            $tB = !empty($b['created_at']) ? strtotime($b['created_at']) : 0;
            if ($tA !== $tB) return $tB <=> $tA;
            return ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0));

        case 'oldest':
            $tA = !empty($a['created_at']) ? strtotime($a['created_at']) : 0;
            $tB = !empty($b['created_at']) ? strtotime($b['created_at']) : 0;
            if ($tA !== $tB) return $tA <=> $tB;
            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));

        case 'orders_desc':
            $cmp = ((int)($b['approved_grns_count'] ?? 0)) <=> ((int)($a['approved_grns_count'] ?? 0));
            if ($cmp !== 0) return $cmp;
            return strcasecmp($a['name'] ?? '', $b['name'] ?? '');

        case 'name_asc':
        default:
            return strcasecmp($a['name'] ?? '', $b['name'] ?? '');
    }
});

View::render('suppliers/index', [
    'suppliers'       => $suppliers,
    'bankAccounts'    => $bankAccounts,
    'cashAccounts'    => $cashAccounts,
    'branchId'        => $branchId,
    'branchName'      => $branchName,
    'branches'        => $branches,
    'incompleteCount' => $incompleteCount,
    'deletedCount'    => $deletedCount,
    'viewMode'        => $viewMode,
    'search'          => $search,
    'currentSort'     => $currentSort,
    'currentDue'      => $currentDue,
    'errorMsg'        => $errorMsg,
    'successMsg'      => $successMsg
], 'Suppliers - Curtiss POS');
