<?php
/**
 * Curtiss POS - Categories Controller (Stage 2 Product Master)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Category.php';

Auth::requireAuth();

if (!Auth::hasPermission('categories.view') && !Auth::hasPermission('categories.manage')) {
    View::renderBlank('errors/403');
    exit();
}

$activeBranchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
$errorMsg = null;
$successMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update' || $action === 'toggle') {
        if (!Auth::hasPermission('categories.manage')) {
            $errorMsg = 'Permission denied: You do not have permission to manage categories.';
        }
    } elseif ($action === 'delete' || $action === 'restore') {
        if (!Auth::hasPermission('categories.delete') && !Auth::hasPermission('categories.manage')) {
            $errorMsg = 'Permission denied: You do not have permission to delete or restore categories.';
        }
    }

    if (empty($errorMsg)) {
        if ($action === 'create') {
            $name = $_POST['name'] ?? '';
            $status = $_POST['status'] ?? 'active';
            $res = Category::create($name, $status, null, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $name = $_POST['name'] ?? '';
            $status = $_POST['status'] ?? 'active';
            $res = Category::update($id, $name, $status, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Category::toggleStatus($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Category::delete($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        } elseif ($action === 'restore') {
            $id = (int)($_POST['id'] ?? 0);
            $res = Category::restore($id, $activeBranchId);
            if ($res['success']) {
                $successMsg = $res['message'];
            } else {
                $errorMsg = $res['message'];
            }
        }
    }
}

$viewMode = $_GET['view'] ?? 'active';
$categories = Category::all(false, $activeBranchId);
$deletedCategories = Category::deleted($activeBranchId);

View::render('categories/index', [
    'categories'        => $categories,
    'deletedCategories' => $deletedCategories,
    'viewMode'          => $viewMode,
    'errorMsg'          => $errorMsg,
    'successMsg'        => $successMsg
], 'Categories - Curtiss POS');
