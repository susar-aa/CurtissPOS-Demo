<?php
/**
 * Curtiss POS - Brands Controller (Stage 2 Product Master)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Brand.php';

Auth::requireAuth();

if (!Auth::hasPermission('brands.view') && !Auth::hasPermission('brands.manage')) {
    View::renderBlank('errors/403');
    exit();
}

$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
$errorMsg = null;
$successMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update' || $action === 'toggle') {
        if (!Auth::hasPermission('brands.manage')) {
            $errorMsg = 'Permission denied: You do not have permission to manage brands.';
        }
    } elseif ($action === 'delete' || $action === 'restore') {
        if (!Auth::hasPermission('brands.delete') && !Auth::hasPermission('brands.manage')) {
            $errorMsg = 'Permission denied: You do not have permission to delete or restore brands.';
        }
    }

    if (empty($errorMsg)) {
        if ($action === 'create') {
            $name = $_POST['name'] ?? '';
            $status = $_POST['status'] ?? 'active';
            $res = Brand::create($name, $status, null, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $name = $_POST['name'] ?? '';
            $status = $_POST['status'] ?? 'active';
            $res = Brand::update($id, $name, $status, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Brand::toggleStatus($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Brand::delete($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'restore') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Brand::restore($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        }
    }
}

$viewMode = $_GET['view'] ?? 'active';
$brands = Brand::all(false, $activeBranchId);
$deletedBrands = Brand::deleted($activeBranchId);

View::render('brands/index', [
    'brands'        => $brands,
    'deletedBrands' => $deletedBrands,
    'viewMode'      => $viewMode,
    'errorMsg'      => $errorMsg,
    'successMsg'    => $successMsg
], 'Brands - Curtiss POS');
