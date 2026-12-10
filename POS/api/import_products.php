<?php
/**
 * Curtiss POS - Product Master Import API Endpoint
 * Handles import preview validation and committed batch execution.
 */

@ini_set('display_errors', '0');
@error_reporting(E_ALL);
@set_time_limit(600);
@ini_set('memory_limit', '1024M');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/ProductImportEngine.php';
require_once __DIR__ . '/../core/Auth.php';

header('Content-Type: application/json; charset=utf-8');

register_shutdown_function(function() {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => false,
            'message' => 'Fatal Error during import: ' . $err['message'] . ' in ' . basename($err['file']) . ' line ' . $err['line']
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
});

try {

    Auth::requirePermission('products.import');

    $action = $_REQUEST['action'] ?? '';

    if ($action === 'template') {
        $csvContent = ProductImportEngine::generateCsvTemplate();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=curtiss_product_import_template.csv');
        echo "\xEF\xBB\xBF" . $csvContent;
        exit();
    }

    if ($action === 'preview') {
        if (empty($_FILES['import_file']['tmp_name'])) {
            echo json_encode(['success' => false, 'message' => 'Please upload a valid CSV or Excel file.']);
            exit();
        }

        $filePath = $_FILES['import_file']['tmp_name'];
        $parsed = ProductImportEngine::parseCsvFile($filePath);
        if (!$parsed['success']) {
            echo json_encode($parsed);
            exit();
        }

        $headers = $parsed['headers'];
        $mapping = ProductImportEngine::autoDetectMapping($headers);
        $importMode = $_POST['import_mode'] ?? 'create_and_update';
        $options = [
            'ignore_blank_cells'  => isset($_POST['ignore_blank_cells']) ? (bool)$_POST['ignore_blank_cells'] : true,
            'auto_create_masters' => isset($_POST['auto_create_masters']) ? (bool)$_POST['auto_create_masters'] : true
        ];

        // Store parsed rows in temporary storage to prevent PHP session memory bloat
        $tmpDir = __DIR__ . '/../storage/tmp';
        if (!is_dir($tmpDir)) @mkdir($tmpDir, 0777, true);
        $userId = (int)($_SESSION['user_id'] ?? 1);
        $tmpPendingFile = $tmpDir . '/pending_import_' . $userId . '.json';
        file_put_contents($tmpPendingFile, json_encode($parsed, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        $_SESSION['pending_import_file_path'] = $tmpPendingFile;
        $_SESSION['pending_import_file_name'] = $_FILES['import_file']['name'] ?? 'product_import.csv';

        $previewResult = ProductImportEngine::preview($parsed, $mapping, $importMode, $options);
        $previewResult['mapping'] = $mapping;
        $previewResult['headers'] = $headers;

        $out = json_encode($previewResult, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($out === false) {
            echo json_encode(['success' => false, 'message' => 'JSON encode error: ' . json_last_error_msg()]);
        } else {
            echo $out;
        }
        exit();
    }

    if ($action === 'commit') {
        $parsed = null;
        $tmpPendingFile = $_SESSION['pending_import_file_path'] ?? '';
        if ($tmpPendingFile && file_exists($tmpPendingFile)) {
            $raw = file_get_contents($tmpPendingFile);
            $parsed = json_decode($raw, true);
        }
        if (!$parsed && isset($_SESSION['pending_import_parsed'])) {
            $parsed = $_SESSION['pending_import_parsed'];
        }

        if (!$parsed) {
            echo json_encode(['success' => false, 'message' => 'No pending import found. Please upload file again.']);
            exit();
        }

        $headers = $parsed['headers'];
        $mapping = ProductImportEngine::autoDetectMapping($headers);

        // Allow user override of mapping if provided
        if (!empty($_POST['mapping'])) {
            $userMap = json_decode($_POST['mapping'], true);
            if (is_array($userMap)) {
                $mapping = array_merge($mapping, $userMap);
            }
        }

        $importMode = $_POST['import_mode'] ?? 'create_and_update';

        $rowOverrides = [];
        if (!empty($_POST['row_overrides'])) {
            $decoded = is_string($_POST['row_overrides']) ? json_decode($_POST['row_overrides'], true) : $_POST['row_overrides'];
            if (is_array($decoded)) {
                $rowOverrides = $decoded;
            }
        }

        $excludedIndices = [];
        if (!empty($_POST['excluded_indices'])) {
            $decoded = is_string($_POST['excluded_indices']) ? json_decode($_POST['excluded_indices'], true) : $_POST['excluded_indices'];
            if (is_array($decoded)) {
                $excludedIndices = $decoded;
            }
        }

        $options = [
            'file_name'           => $_SESSION['pending_import_file_name'] ?? 'product_import.csv',
            'ignore_blank_cells'  => isset($_POST['ignore_blank_cells']) ? (bool)$_POST['ignore_blank_cells'] : true,
            'auto_create_masters' => isset($_POST['auto_create_masters']) ? (bool)$_POST['auto_create_masters'] : true,
            'branch_id'           => (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1),
            'row_overrides'       => $rowOverrides,
            'excluded_indices'    => $excludedIndices
        ];

        $userId = (int)($_SESSION['user_id'] ?? 1);

        $commitResult = ProductImportEngine::commitImport($parsed, $mapping, $importMode, $options, $userId);

        // Clean up temporary storage and session
        if ($tmpPendingFile && file_exists($tmpPendingFile)) {
            @unlink($tmpPendingFile);
        }
        unset($_SESSION['pending_import_file_path']);
        unset($_SESSION['pending_import_parsed']);
        unset($_SESSION['pending_import_file_name']);

        $out = json_encode($commitResult, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($out === false) {
            echo json_encode(['success' => false, 'message' => 'JSON encode error: ' . json_last_error_msg()]);
        } else {
            echo $out;
        }
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);

} catch (Throwable $e) {
    Logger::error("Product import API error: " . $e->getMessage(), $e);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
