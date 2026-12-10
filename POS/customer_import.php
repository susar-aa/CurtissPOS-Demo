<?php
/**
 * Curtiss POS - Customer Import Endpoint & Controller
 * Supports Excel (.xlsx, .xls) & CSV imports, template downloads, and previews.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/CustomerImportEngine.php';

Auth::requireAuth();

if (!Auth::hasPermission('customers.import') && !Auth::hasPermission('customers.manage')) {
    http_response_code(403);
    die('Unauthorized: You do not have permission to import customers.');
}

$action = $_POST['action'] ?? $_GET['action'] ?? 'view';

// 1. Download Customer Import Template
if ($action === 'template') {
    $format = $_GET['format'] ?? 'csv';
    $filename = 'customer_import_template.' . ($format === 'csv' ? 'csv' : 'csv');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    // Write UTF-8 BOM so Excel opens it with proper character encoding
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

    // Template Headers
    fputcsv($out, [
        'Customer Code',
        'Customer Name',
        'Phone',
        'WhatsApp',
        'Address',
        'Card Barcode',
        'Credit Limit (LKR)',
        'Opening Balance (LKR)',
        'Loyalty Member',
        'Status'
    ]);

    // Sample Row 1 (Regular Customer with credit limit)
    fputcsv($out, [
        'CUST-0001',
        'Kamal Perera',
        '0771234567',
        '0771234567',
        'No. 45, Main Street, Kurunegala',
        '99001122',
        '50000.00',
        '0.00',
        'Yes',
        'active'
    ]);

    // Sample Row 2 (Customer migrating with existing debt / opening credit balance from old system)
    fputcsv($out, [
        'CUST-0002',
        'Nimal Fernando',
        '0719876543',
        '0719876543',
        'No. 12, Galle Road, Colombo 03',
        '',
        '25000.00',
        '12500.00',
        'No',
        'active'
    ]);

    // Sample Row 3 (Minimal info - code will be auto-generated)
    fputcsv($out, [
        '',
        'Sunil Shantha',
        '0785556677',
        '',
        'Peradeniya',
        '',
        '0.00',
        '0.00',
        'No',
        'active'
    ]);

    fclose($out);
    exit();
}

// 2. Handle POST Actions (Preview & Commit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    @ini_set('memory_limit', '512M');
    header('Content-Type: application/json');

    $rawInput = file_get_contents('php://input');
    $jsonData = json_decode($rawInput, true);

    if (empty($jsonData) && !empty($_POST)) {
        $jsonData = $_POST;
    }

    $mode = $jsonData['mode'] ?? $_POST['mode'] ?? 'create_update';
    $ignoreBlanks = isset($jsonData['ignore_blanks']) 
        ? (bool)$jsonData['ignore_blanks'] 
        : (isset($_POST['ignore_blanks']) ? ($_POST['ignore_blanks'] === '1' || $_POST['ignore_blanks'] === 'true') : true);

    $options = [
        'mode'          => $mode,
        'ignore_blanks' => $ignoreBlanks
    ];

    $userId = (int)(Auth::user()['id'] ?? 1);

    if ($action === 'preview') {
        // Option A: Direct rows payload from client-side Excel parser (SheetJS)
        if (!empty($jsonData['rows']) && is_array($jsonData['rows'])) {
            if (count($jsonData['rows']) > 5001) {
                echo json_encode([
                    'success' => false,
                    'message' => 'The file has ' . (count($jsonData['rows']) - 1) . ' rows. Maximum allowed per batch is 5,000 customers. Please split large files.'
                ]);
                exit();
            }
            $res = CustomerImportEngine::previewRows($jsonData['rows'], $options);
            echo json_encode($res);
            exit();
        }

        // Option B: CSV file upload
        $filePath = $_FILES['import_file']['tmp_name'] ?? $_FILES['csv_file']['tmp_name'] ?? '';
        if (empty($filePath)) {
            echo json_encode(['success' => false, 'message' => 'Please select an Excel or CSV file to import.']);
            exit();
        }

        $res = CustomerImportEngine::previewImport($filePath, $options);
        echo json_encode($res);
        exit();
    }

    if ($action === 'commit') {
        // Option A: Direct rows payload from client-side Excel parser (SheetJS)
        if (!empty($jsonData['rows']) && is_array($jsonData['rows'])) {
            $res = CustomerImportEngine::commitRows($jsonData['rows'], $options, $userId);
            echo json_encode($res);
            exit();
        }

        // Option B: CSV file upload
        $filePath = $_FILES['import_file']['tmp_name'] ?? $_FILES['csv_file']['tmp_name'] ?? '';
        if (empty($filePath)) {
            echo json_encode(['success' => false, 'message' => 'Please select an Excel or CSV file to commit.']);
            exit();
        }

        $res = CustomerImportEngine::commitImport($filePath, $options, $userId);
        echo json_encode($res);
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Invalid import action specified.']);
    exit();
}

// 3. Fallback GET: Redirect to Customers page and open Import Modal
header('Location: customers.php?open_import=1');
exit();
