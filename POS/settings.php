<?php
/**
 * Curtiss POS - System Settings Controller (Stage 17)
 * Enforces Super Admin restriction for Special User masking percentage updates.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Settings.php';
require_once __DIR__ . '/core/SalesTarget.php';
require_once __DIR__ . '/core/Audit.php';
require_once __DIR__ . '/core/View.php';

Auth::requireAuth();

if (!Auth::hasPermission('settings.view') && !Auth::hasPermission('settings.manage')) {
    View::renderBlank('errors/403');
    exit();
}

$user = Auth::user();
$canManageTargets = Auth::hasRole(ROLE_SUPER_ADMIN, ROLE_ADMIN);
$currentTab = trim($_GET['tab'] ?? 'general');

$successMsg = null;
$errorMsg = null;

// Handle Sales Targets Saving
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_sales_targets'])) {
    $currentTab = 'targets';
    if (!$canManageTargets) {
        $errorMsg = 'Unauthorized: Only Administrators and Super Admins can manage monthly sales targets.';
    } else {
        $targetYear = (int)($_POST['year'] ?? date('Y'));
        $targetBranchId = Auth::hasRole(ROLE_SUPER_ADMIN)
            ? (int)($_POST['branch_id'] ?? ($user['active_branch_id'] ?? 1))
            : (int)($user['active_branch_id'] ?? 1);

        $postTargets = $_POST['targets'] ?? [];
        $result = SalesTarget::saveYearTargets($targetBranchId, $targetYear, $postTargets, (int)$user['id']);
        if ($result['success']) {
            $successMsg = $result['message'];
        } else {
            $errorMsg = $result['message'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['settings'])) {
    $currentTab = 'general';

    // 1. Handle Company Logo Upload
    if (!empty($_POST['remove_logo'])) {
        $oldLogo = Settings::get('company_logo');
        if (!empty($oldLogo) && file_exists(__DIR__ . '/' . $oldLogo)) {
            @unlink(__DIR__ . '/' . $oldLogo);
        }
        Settings::set('company_logo', '', $user['id']);
    } elseif (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['company_logo'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExts = ['png', 'jpg', 'jpeg', 'webp', 'svg'];

        if (!in_array($ext, $allowedExts)) {
            $errorMsg = 'Invalid logo format. Please upload PNG, JPG, WEBP, or SVG.';
        } elseif ($file['size'] > 4 * 1024 * 1024) {
            $errorMsg = 'Logo file size exceeds 4MB limit.';
        } else {
            $uploadDir = __DIR__ . '/uploads';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }

            $fileName = 'company_logo_' . time() . '.' . $ext;
            $targetPath = $uploadDir . '/' . $fileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $oldLogo = Settings::get('company_logo');
                if (!empty($oldLogo) && file_exists(__DIR__ . '/' . $oldLogo)) {
                    @unlink(__DIR__ . '/' . $oldLogo);
                }
                Settings::set('company_logo', 'uploads/' . $fileName, $user['id']);
            } else {
                $errorMsg = 'Failed to save uploaded logo file.';
            }
        }
    }

    // 2. Save text settings
    foreach ($_POST['settings'] as $key => $val) {
        $valTrimmed = trim($val);

        if ($key === 'special_user_display_percentage' || $key === 'special_user_visibility_pct') {
            if (!Auth::hasRole(ROLE_SUPER_ADMIN)) {
                continue; // Strictly restrict percentage change to Super Admin
            }

            $oldVal = Settings::get('special_user_display_percentage', '60.00');
            $newVal = number_format((float)$valTrimmed, 2, '.', '');

            if ($oldVal !== $newVal) {
                Audit::log('SPECIAL_USER_PERCENTAGE_UPDATE', 'settings', null, [
                    'old_percentage' => $oldVal
                ], [
                    'new_percentage' => $newVal,
                    'user_id'        => $user['id'],
                    'timestamp'      => date('Y-m-d H:i:s')
                ]);
            }

            Settings::set('special_user_display_percentage', $newVal, $user['id']);
            Settings::set('special_user_visibility_pct', $newVal, $user['id']);
        } else {
            $group = 'general';
            if (preg_match('/^branch_(\d+)_(.+)$/', $key, $matches)) {
                $bId = (int)$matches[1];
                $baseKey = $matches[2];
                $group = 'branch_' . $bId;
                Settings::set($key, $valTrimmed, $user['id'], $group);

                // Synchronize base fallback with Branch 1
                if ($bId === 1) {
                    Settings::set($baseKey, $valTrimmed, $user['id'], 'general');
                }
            } else {
                Settings::set($key, $valTrimmed, $user['id'], $group);
            }
        }
    }

    Audit::log('SETTINGS_UPDATED', 'settings', null, null, $_POST['settings']);
    if (!$errorMsg) {
        $successMsg = 'System settings updated successfully!';
    }
}

$activeBankAccounts = Database::fetchAll("
    SELECT id, bank_name, account_name, account_number 
    FROM bank_accounts 
    WHERE deleted_at IS NULL AND status = 'active' 
    ORDER BY bank_name ASC, account_name ASC
");

// Fetch branches and selected targets data
$branches = Database::fetchAll("
    SELECT id, name, code 
    FROM branches 
    WHERE status = 'active' AND deleted_at IS NULL 
    ORDER BY name ASC
");

$selectedYear = (int)($_GET['year'] ?? ($_POST['year'] ?? date('Y')));
$selectedBranchId = Auth::hasRole(ROLE_SUPER_ADMIN)
    ? (int)($_GET['branch_id'] ?? ($_POST['branch_id'] ?? ($user['active_branch_id'] ?? 1)))
    : (int)($user['active_branch_id'] ?? 1);

$monthlyTargets = [];
if ($canManageTargets) {
    $monthlyTargets = SalesTarget::getTargetsForYear($selectedBranchId, $selectedYear);
}

View::render('settings/index', [
    'successMsg'         => $successMsg,
    'errorMsg'           => $errorMsg,
    'activeBankAccounts' => $activeBankAccounts,
    'canManageTargets'   => $canManageTargets,
    'currentTab'         => $currentTab,
    'branches'           => $branches,
    'selectedYear'       => $selectedYear,
    'selectedBranchId'   => $selectedBranchId,
    'monthlyTargets'     => $monthlyTargets
], 'System Configuration - Curtiss POS');
