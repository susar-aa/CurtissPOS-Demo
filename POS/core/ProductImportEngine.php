<?php
/**
 * Curtiss POS - Scalable Product Import & Master File Engine (Section 1)
 * High-performance batch processor for 10,000+ product catalogs:
 *  - CSV / TSV file parsing with UTF-8 BOM removal & leading-zero SKU string preservation
 *  - Preview Validation (Zero DB mutations during preview)
 *  - 3 Import Modes: 'create_and_update', 'update_existing_only', 'create_new_only'
 *  - Field Mapping Interface with standard Curtiss template auto-matching
 *  - Blank Cell Protection ('ignore_blank_cells' default = true)
 *  - Stock Safety Rule: Opening Stock ONLY initializes NEW products; existing live stock is NEVER overwritten
 *  - Auto Master Creation: Optional auto-creation of missing Brand/Category/Supplier
 *  - Import History Batch Audit (`product_import_batches`)
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/Brand.php';
require_once __DIR__ . '/Category.php';
require_once __DIR__ . '/Supplier.php';

class ProductImportEngine
{
    /**
     * Standard Curtiss Product Import CSV Header Template
     */
    public static function getStandardTemplateHeaders(): array
    {
        return [
            'Barcode',
            'Brand',
            'Category',
            'Product Name',
            'Supplier',
            'Cost',
            'Selling Price',
            'Opening Stock',
            'Low Stock Threshold',
            'Status'
        ];
    }

    /**
     * Generate downloadable CSV template
     */
    public static function generateCsvTemplate(): string
    {
        $headers = self::getStandardTemplateHeaders();
        $sampleRows = [
            ['893450001001', 'Atlas', 'Stationery', 'Atlas Ball Pen Blue 0.5mm', 'Atlas Suppliers', '20.00', '30.00', '100.00', '10.00', 'active'],
            ['893450001002', 'Maped', 'Stationery', 'Maped Scissors 17cm', 'Maped Sri Lanka', '120.00', '180.00', '50.00', '5.00', 'active']
        ];

        $output = implode(',', $headers) . "\r\n";
        foreach ($sampleRows as $row) {
            $escaped = array_map(function($val) {
                return '"' . str_replace('"', '""', $val) . '"';
            }, $row);
            $output .= implode(',', $escaped) . "\r\n";
        }
        return $output;
    }

    /**
     * Parse CSV file into raw array of rows
     */
    public static function parseCsvFile(string $filePath): array
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        if (!file_exists($filePath) || !is_readable($filePath)) {
            return ['success' => false, 'message' => 'File not found or unreadable.'];
        }

        // Check if file is XLSX (ZIP archive signature PK\x03\x04)
        $handle = @fopen($filePath, 'rb');
        if (!$handle) {
            return ['success' => false, 'message' => 'File could not be opened.'];
        }
        $magic = fread($handle, 4);
        if ($magic === "PK\x03\x04") {
            fclose($handle);
            return self::parseXlsxFile($filePath);
        }

        // Check for UTF-16 LE / BE (common in Excel Unicode exports)
        $isUtf16Le = (substr($magic, 0, 2) === "\xFF\xFE");
        $isUtf16Be = (substr($magic, 0, 2) === "\xFE\xFF");

        if ($isUtf16Le || $isUtf16Be) {
            fclose($handle);
            $rawContent = file_get_contents($filePath);
            $encoding = $isUtf16Le ? 'UTF-16LE' : 'UTF-16BE';
            $converted = mb_convert_encoding(substr($rawContent, 2), 'UTF-8', $encoding);
            unset($rawContent);
            $tmpConverted = tempnam(sys_get_temp_dir(), 'csv_utf8_');
            file_put_contents($tmpConverted, $converted);
            unset($converted);
            $result = self::streamParseCsv($tmpConverted);
            @unlink($tmpConverted);
            return $result;
        }

        fclose($handle);
        return self::streamParseCsv($filePath);
    }

    /**
     * Stream parse CSV file line-by-line with O(1) memory footprint and empty-row skipping
     */
    private static function streamParseCsv(string $filePath): array
    {
        $handle = @fopen($filePath, 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'File could not be read.'];
        }

        // Check for UTF-8 BOM (\xEF\xBB\xBF)
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        // Detect delimiter (comma, semicolon, or tab) using first 8KB sample
        $sample = fread($handle, 8192);
        $delimiter = ',';
        if ($sample !== false && $sample !== '') {
            $firstLine = strtok($sample, "\r\n");
            if ($firstLine !== false) {
                $countComma = substr_count($firstLine, ',');
                $countSemi  = substr_count($firstLine, ';');
                $countTab   = substr_count($firstLine, "\t");
                if ($countSemi > $countComma && $countSemi > $countTab) {
                    $delimiter = ';';
                } elseif ($countTab > $countComma && $countTab > $countSemi) {
                    $delimiter = "\t";
                }
            }
        }

        // Reset file pointer to after BOM (if present)
        rewind($handle);
        if ($bom === "\xEF\xBB\xBF") {
            fseek($handle, 3);
        }

        $headers = null;
        $rows = [];

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            // Check if row has any non-empty data
            $hasData = false;
            $cleaned = [];
            foreach ($data as $cell) {
                $val = trim((string)$cell);
                if (is_numeric($val)) {
                    if (stripos($val, 'e') !== false) {
                        $val = sprintf('%.0f', (float)$val);
                    } elseif (preg_match('/^(\d+)\.0+$/', $val, $m)) {
                        $val = $m[1];
                    }
                }
                if (!mb_check_encoding($val, 'UTF-8')) {
                    $val = mb_convert_encoding($val, 'UTF-8', 'Windows-1252');
                }
                if ($val !== '') {
                    $hasData = true;
                }
                $cleaned[] = $val;
            }

            // Skip completely empty rows (e.g. trailing empty commas exported by Excel)
            if (!$hasData) {
                continue;
            }

            if ($headers === null) {
                $headers = $cleaned;
            } else {
                $rows[] = $cleaned;
            }
        }

        fclose($handle);

        if ($headers === null || empty($rows)) {
            return ['success' => false, 'message' => 'Import file is empty or contains only headers.'];
        }

        return [
            'success' => true,
            'headers' => $headers,
            'rows'    => $rows
        ];
    }

    /**
     * Parse Excel XLSX file using native PHP ZipArchive and SimpleXML
     */
    public static function parseXlsxFile(string $filePath): array
    {
        if (!class_exists('ZipArchive')) {
            return ['success' => false, 'message' => 'ZipArchive PHP extension is required to import XLSX files. Please save file as CSV (UTF-8) or enable zip in php.ini.'];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return ['success' => false, 'message' => 'Unable to open Excel XLSX archive.'];
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $tVal = '';
                        foreach ($si->r as $r) {
                            $tVal .= (string)$r->t;
                        }
                        $sharedStrings[] = $tVal;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                    $sheetXml = $zip->getFromName($name);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXml === false) {
            return ['success' => false, 'message' => 'No worksheet found in Excel file.'];
        }

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData)) {
            return ['success' => false, 'message' => 'Invalid worksheet structure in Excel file.'];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowCells = [];
            $maxColIdx = 0;
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $colLetters = preg_replace('/[0-9]/', '', $ref);
                $colIdx = 0;
                $len = strlen($colLetters);
                for ($k = 0; $k < $len; $k++) {
                    $colIdx = $colIdx * 26 + (ord(strtoupper($colLetters[$k])) - ord('A') + 1);
                }
                $colIdx -= 1;

                $val = '';
                $type = (string)$c['t'];
                if ($type === 's') {
                    $sIdx = (int)$c->v;
                    $val = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                    $val = (string)$c->is->t;
                } elseif (isset($c->v)) {
                    $val = (string)$c->v;
                }

                $cleanVal = trim($val);
                if (is_numeric($cleanVal)) {
                    if (stripos($cleanVal, 'e') !== false) {
                        $cleanVal = sprintf('%.0f', (float)$cleanVal);
                    } elseif (preg_match('/^(\d+)\.0+$/', $cleanVal, $m)) {
                        $cleanVal = $m[1];
                    }
                }

                $rowCells[$colIdx] = mb_convert_encoding($cleanVal, 'UTF-8', 'UTF-8');
                if ($colIdx > $maxColIdx) $maxColIdx = $colIdx;
            }

            $fullRow = [];
            for ($c = 0; $c <= $maxColIdx; $c++) {
                $fullRow[$c] = $rowCells[$c] ?? '';
            }
            if (!empty(array_filter($fullRow, fn($v) => $v !== ''))) {
                $rows[] = $fullRow;
            }
        }

        if (empty($rows)) {
            return ['success' => false, 'message' => 'Excel worksheet is empty.'];
        }

        $headers = array_map(function($h) {
            return trim((string)$h);
        }, array_shift($rows));

        return [
            'success' => true,
            'headers' => $headers,
            'rows'    => $rows
        ];
    }

    /**
     * Clean and parse numeric input (removes commas, currency symbols like Rs/LKR/$, spaces)
     * Returns float value if valid, null if empty/blank, false if unparseable/invalid
     */
    public static function parseCleanNumber($val)
    {
        if ($val === null) {
            return null;
        }
        $str = trim((string)$val);
        if ($str === '' || $str === '-' || strtolower($str) === 'n/a' || strtolower($str) === 'na' || strtolower($str) === 'none' || strtolower($str) === 'null') {
            return null;
        }
        // Remove currency prefixes (rs., lkr, $, etc.), commas and spaces
        $cleaned = preg_replace('/^(rs\.?|lkr|\$)\s*/i', '', $str);
        $cleaned = str_replace([',', ' '], '', $cleaned);
        if (!is_numeric($cleaned)) {
            return false;
        }
        return (float)$cleaned;
    }

    /**
     * Auto-detect column index mapping from headers
     */
    public static function autoDetectMapping(array $headers): array
    {
        $mapping = [
            'barcode'             => -1,
            'brand'               => -1,
            'category'            => -1,
            'name'                => -1,
            'supplier'            => -1,
            'cost'                => -1,
            'selling_price'       => -1,
            'opening_stock'       => -1,
            'low_stock_threshold' => -1,
            'status'              => -1
        ];

        foreach ($headers as $idx => $h) {
            $clean = strtolower(trim($h));
            if ($clean === 'barcode' || $clean === 'ean' || $clean === 'upc' || $clean === 'sku' || $clean === 'item_code' || $clean === 'code') {
                $mapping['barcode'] = $idx;
            } elseif ($clean === 'brand' || $clean === 'brand_name') {
                $mapping['brand'] = $idx;
            } elseif ($clean === 'category' || $clean === 'category_name') {
                $mapping['category'] = $idx;
            } elseif ($clean === 'product name' || $clean === 'name' || $clean === 'product_name' || $clean === 'item_name') {
                $mapping['name'] = $idx;
            } elseif ($clean === 'supplier' || $clean === 'supplier_name') {
                $mapping['supplier'] = $idx;
            } elseif (
                $clean === 'cost' || $clean === 'unit_cost' || $clean === 'purchase_price' ||
                $clean === 'cost price' || $clean === 'cost_price' || $clean === 'buying_price' ||
                $clean === 'cost (lkr)' || $clean === 'unit cost' || strpos($clean, 'cost') !== false
            ) {
                $mapping['cost'] = $idx;
            } elseif (
                $clean === 'selling price' || $clean === 'selling_price' || $clean === 'price' ||
                $clean === 'retail_price' || $clean === 'selling (lkr)' || $clean === 'selling_price (lkr)' ||
                $clean === 'selling price (lkr)' || strpos($clean, 'selling') !== false
            ) {
                $mapping['selling_price'] = $idx;
            } elseif ($clean === 'opening stock' || $clean === 'opening_stock' || $clean === 'initial_stock' || $clean === 'qty' || $clean === 'stock') {
                $mapping['opening_stock'] = $idx;
            } elseif ($clean === 'low stock threshold' || $clean === 'low_stock_threshold' || $clean === 'reorder_level') {
                $mapping['low_stock_threshold'] = $idx;
            } elseif ($clean === 'status') {
                $mapping['status'] = $idx;
            }
        }

        // If barcode was not mapped by header label, default to first column (index 0)
        if ($mapping['barcode'] === -1 && count($headers) > 0) {
            $mapping['barcode'] = 0;
        }

        return $mapping;
    }

    /**
     * Preview and Validate Import File without mutating Database
     */
    public static function preview(array $parsedData, array $mapping, string $importMode = 'create_and_update', array $options = []): array
    {
        $headers = $parsedData['headers'] ?? [];
        $rawRows = $parsedData['rows'] ?? [];

        $ignoreBlank = $options['ignore_blank_cells'] ?? true;
        $autoCreateMasters = $options['auto_create_masters'] ?? true;
        $branchId = (int)($options['branch_id'] ?? ($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1));

        $db = Database::getInstance()->getConnection();

        // Pre-fetch existing products by Barcode and SKU with current stock in active branch
        $existingBarcodeMap = [];
        $stmtBarcodes = $db->prepare("
            SELECT p.id, p.barcode, p.sku, p.name, p.cost, p.selling_price, p.brand_id, p.category_id, p.supplier_id, p.status,
                   COALESCE(bi.quantity, 0.00) AS current_stock
            FROM products p
            LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :branch_id1
            WHERE p.branch_id = :branch_id2 AND p.deleted_at IS NULL
        ");
        $stmtBarcodes->execute([':branch_id1' => $branchId, ':branch_id2' => $branchId]);
        while ($r = $stmtBarcodes->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($r['barcode'])) {
                $existingBarcodeMap[strtolower(trim($r['barcode']))] = $r;
            }
            if (!empty($r['sku'])) {
                $existingBarcodeMap[strtolower(trim($r['sku']))] = $r;
            }
        }

        // Pre-fetch Master Lookups (Brand, Category, Supplier) for active branch
        $masterBrandNames = [];
        $brandMap = [];
        foreach (Brand::all(true, $branchId) as $b) {
            $masterBrandNames[] = $b['name'];
            $brandMap[strtolower(trim($b['name']))] = (int)$b['id'];
        }

        $masterCategoryNames = [];
        $categoryMap = [];
        foreach (Category::all(true, $branchId) as $c) {
            $masterCategoryNames[] = $c['name'];
            $categoryMap[strtolower(trim($c['name']))] = (int)$c['id'];
        }

        $masterSupplierNames = [];
        $supplierMap = [];
        foreach (Supplier::allUnique(true, $branchId) as $s) {
            $masterSupplierNames[] = $s['name'];
            $supplierMap[strtolower(trim($s['name']))] = (int)$s['id'];
        }

        $totalRows = count($rawRows);
        $newCount = 0;
        $updateCount = 0;
        $lotCount = 0;
        $skippedCount = 0;

        $validItems = [];
        $issueItems = [];

        // Track barcodes seen in this CSV file to distinguish the primary product row from subsequent price lots
        $seenCsvBarcodes = [];
        $seenLotsInCsv = [];

        foreach ($rawRows as $rowIdx => $row) {
            $lineNo = $rowIdx + 2; // +1 for 0-index, +1 for header row

            // Extract mapped fields as string text (preserve leading zeros for Barcode)
            $rawBarcode = isset($mapping['barcode']) && isset($row[$mapping['barcode']]) ? trim((string)$row[$mapping['barcode']]) : '';
            $rawSku     = $rawBarcode; // Keep rawSku identical to barcode for DB compatibility

            $rawBrand      = isset($mapping['brand']) && isset($row[$mapping['brand']]) ? trim((string)$row[$mapping['brand']]) : '';
            $rawCategory   = isset($mapping['category']) && isset($row[$mapping['category']]) ? trim((string)$row[$mapping['category']]) : '';
            $rawName       = isset($mapping['name']) && isset($row[$mapping['name']]) ? trim((string)$row[$mapping['name']]) : '';
            $rawSupplier   = isset($mapping['supplier']) && isset($row[$mapping['supplier']]) ? trim((string)$row[$mapping['supplier']]) : '';
            $rawCost       = isset($mapping['cost']) && isset($row[$mapping['cost']]) ? trim((string)$row[$mapping['cost']]) : '';
            $rawSelling    = isset($mapping['selling_price']) && isset($row[$mapping['selling_price']]) ? trim((string)$row[$mapping['selling_price']]) : '';
            $rawStock      = isset($mapping['opening_stock']) && isset($row[$mapping['opening_stock']]) ? trim((string)$row[$mapping['opening_stock']]) : '';
            $rawThreshold  = isset($mapping['low_stock_threshold']) && isset($row[$mapping['low_stock_threshold']]) ? trim((string)$row[$mapping['low_stock_threshold']]) : '';
            $rawStatus     = isset($mapping['status']) && isset($row[$mapping['status']]) ? strtolower(trim((string)$row[$mapping['status']])) : 'active';

            $rowIssues = [];

            // 1. Barcode presence check
            if ($rawBarcode === '') {
                $rowIssues[] = [
                    'field'   => 'barcode',
                    'type'    => 'empty',
                    'message' => "Missing required Barcode."
                ];
                $issueItems[] = [
                    'row_idx'             => $rowIdx,
                    'line'                => $lineNo,
                    'barcode'             => '',
                    'sku'                 => '',
                    'brand'               => $rawBrand,
                    'category'            => $rawCategory,
                    'name'                => $rawName,
                    'supplier'            => $rawSupplier,
                    'cost'                => $rawCost,
                    'selling_price'       => $rawSelling,
                    'opening_stock'       => $rawStock,
                    'low_stock_threshold' => $rawThreshold,
                    'status'              => $rawStatus,
                    'issues'              => $rowIssues,
                    'error_message'       => "Missing required Barcode.",
                    'action'              => 'issue'
                ];
                continue;
            }

            $barcodeLower = strtolower($rawBarcode);
            $existingProduct = $existingBarcodeMap[$barcodeLower] ?? null;

            // Numeric check for duplicate lot detection
            $costValPre = self::parseCleanNumber($rawCost);
            $sellingValPre = self::parseCleanNumber($rawSelling);
            $stockValPre = self::parseCleanNumber($rawStock);
            $cleanCostKey = ($costValPre !== false && $costValPre !== null) ? number_format($costValPre, 2, '.', '') : '0.00';
            $cleanSellingKey = ($sellingValPre !== false && $sellingValPre !== null) ? number_format($sellingValPre, 2, '.', '') : '0.00';
            $lotKey = $barcodeLower . '|' . $cleanCostKey . '|' . $cleanSellingKey;

            if (isset($seenLotsInCsv[$lotKey])) {
                $skippedCount++;
                $validItems[] = [
                    'row_idx'             => $rowIdx,
                    'line'                => $lineNo,
                    'barcode'             => $rawBarcode,
                    'sku'                 => $rawBarcode,
                    'brand'               => $rawBrand,
                    'category'            => $rawCategory,
                    'name'                => $rawName ?: ($existingProduct['name'] ?? 'Duplicate Lot'),
                    'supplier'            => $rawSupplier,
                    'cost'                => ($costValPre !== false && $costValPre !== null) ? number_format($costValPre, 2, '.', '') : $rawCost,
                    'selling_price'       => ($sellingValPre !== false && $sellingValPre !== null) ? number_format($sellingValPre, 2, '.', '') : $rawSelling,
                    'opening_stock'       => ($stockValPre !== false && $stockValPre !== null) ? number_format($stockValPre, 2, '.', '') : $rawStock,
                    'low_stock_threshold' => $rawThreshold,
                    'status'              => $rawStatus,
                    'action'              => 'skipped',
                    'product_id'          => $existingProduct['id'] ?? null,
                    'stock_note'          => 'Exact duplicate price lot in file (skipped)',
                    'issues'              => []
                ];
                continue;
            }
            $seenLotsInCsv[$lotKey] = true;

            $isLotOccurrence = isset($seenCsvBarcodes[$barcodeLower]);

            // ── CASE A: SUBSEQUENT OCCURRENCE IN CSV = PRICE LOT ──
            if ($isLotOccurrence) {
                // Numeric validations
                $costVal = self::parseCleanNumber($rawCost);
                $sellingVal = self::parseCleanNumber($rawSelling);
                $stockVal = self::parseCleanNumber($rawStock);

                if ($rawCost !== '') {
                    if ($costVal === false) {
                        $rowIssues[] = [
                            'field'   => 'cost',
                            'type'    => 'invalid_number',
                            'message' => "Invalid Cost '{$rawCost}'. Must be a valid non-negative number."
                        ];
                    } elseif ($costVal < 0) {
                        $rowIssues[] = [
                            'field'   => 'cost',
                            'type'    => 'invalid_number',
                            'message' => "Cost cannot be negative (found '{$rawCost}')."
                        ];
                    }
                }
                if ($rawSelling !== '') {
                    if ($sellingVal === false) {
                        $rowIssues[] = [
                            'field'   => 'selling_price',
                            'type'    => 'invalid_number',
                            'message' => "Invalid Selling Price '{$rawSelling}'. Must be a valid non-negative number."
                        ];
                    } elseif ($sellingVal < 0) {
                        $rowIssues[] = [
                            'field'   => 'selling_price',
                            'type'    => 'invalid_number',
                            'message' => "Selling Price cannot be negative (found '{$rawSelling}')."
                        ];
                    }
                }
                if ($rawStock !== '') {
                    if ($stockVal === false) {
                        $rowIssues[] = [
                            'field'   => 'opening_stock',
                            'type'    => 'invalid_number',
                            'message' => "Invalid Opening Stock '{$rawStock}'. Must be a valid non-negative number."
                        ];
                    } elseif ($stockVal < 0) {
                        $stockVal = 0.00;
                        $rawStock = '0.00';
                    }
                }
                if ($costVal !== false && $sellingVal !== false && $costVal !== null && $sellingVal !== null) {
                    if ($costVal > 0 && $sellingVal > 0 && $sellingVal < $costVal) {
                        $rowIssues[] = [
                            'field'   => 'selling_price',
                            'type'    => 'warning',
                            'message' => "Selling Price (LKR " . number_format($sellingVal, 2) . ") is lower than Cost (LKR " . number_format($costVal, 2) . "). Negative profit margin."
                        ];
                    }
                }

                $displayCost = ($costVal !== false && $costVal !== null) ? number_format($costVal, 2, '.', '') : $rawCost;
                $displaySelling = ($sellingVal !== false && $sellingVal !== null) ? number_format($sellingVal, 2, '.', '') : $rawSelling;
                $displayStock = ($stockVal !== false && $stockVal !== null) ? number_format($stockVal, 2, '.', '') : $rawStock;

                if (!empty($rowIssues)) {
                    $issueItems[] = [
                        'row_idx'             => $rowIdx,
                        'line'                => $lineNo,
                        'barcode'             => $rawBarcode,
                        'sku'                 => $rawBarcode,
                        'brand'               => $rawBrand ?: ($seenCsvBarcodes[$barcodeLower]['brand'] ?? ($existingProduct['brand_name'] ?? '')),
                        'category'            => $rawCategory ?: ($seenCsvBarcodes[$barcodeLower]['category'] ?? ($existingProduct['category_name'] ?? '')),
                        'name'                => $rawName ?: ($seenCsvBarcodes[$barcodeLower]['name'] ?? ($existingProduct['name'] ?? 'Price Lot')),
                        'supplier'            => $rawSupplier ?: ($seenCsvBarcodes[$barcodeLower]['supplier'] ?? ($existingProduct['supplier_name'] ?? '')),
                        'cost'                => $displayCost,
                        'selling_price'       => $displaySelling,
                        'opening_stock'       => $displayStock,
                        'low_stock_threshold' => $rawThreshold,
                        'status'              => $rawStatus,
                        'issues'              => $rowIssues,
                        'error_message'       => implode(' | ', array_column($rowIssues, 'message')),
                        'action'              => 'issue'
                    ];
                } else {
                    $costFmt = is_numeric($displayCost) ? number_format((float)$displayCost, 2) : '-';
                    $priceFmt = is_numeric($displaySelling) ? number_format((float)$displaySelling, 2) : '-';
                    $stockFmt = is_numeric($displayStock) ? number_format((float)$displayStock, 2) : '0.00';
                    $lotCount++;

                    $validItems[] = [
                        'row_idx'             => $rowIdx,
                        'line'                => $lineNo,
                        'barcode'             => $rawBarcode,
                        'sku'                 => $rawBarcode,
                        'brand'               => $rawBrand ?: ($seenCsvBarcodes[$barcodeLower]['brand'] ?? ($existingProduct['brand_name'] ?? '-')),
                        'category'            => $rawCategory ?: ($seenCsvBarcodes[$barcodeLower]['category'] ?? ($existingProduct['category_name'] ?? '-')),
                        'name'                => $rawName ?: ($seenCsvBarcodes[$barcodeLower]['name'] ?? ($existingProduct['name'] ?? 'Price Lot')),
                        'supplier'            => $rawSupplier ?: ($seenCsvBarcodes[$barcodeLower]['supplier'] ?? ($existingProduct['supplier_name'] ?? '-')),
                        'cost'                => $displayCost,
                        'selling_price'       => $displaySelling,
                        'opening_stock'       => $displayStock,
                        'low_stock_threshold' => $rawThreshold,
                        'status'              => $rawStatus,
                        'action'              => 'price_lot',
                        'product_id'          => $existingProduct['id'] ?? null,
                        'stock_note'          => "Price Lot: Cost LKR {$costFmt}, Price LKR {$priceFmt}, Stock {$stockFmt}",
                        'issues'              => $rowIssues
                    ];
                }
                continue;
            }


            // Record first occurrence
            $seenCsvBarcodes[$barcodeLower] = [
                'line'     => $lineNo,
                'name'     => $rawName,
                'brand'    => $rawBrand,
                'category' => $rawCategory,
                'supplier' => $rawSupplier
            ];

            // ── CASE B: PRIMARY PRODUCT OCCURRENCE ──
            // Mode constraint: Create New Only
            if ($importMode === 'create_new_only' && $existingProduct) {
                $rowIssues[] = [
                    'field'   => 'barcode',
                    'type'    => 'exists',
                    'message' => "Product already exists in catalog (Barcode: {$existingProduct['barcode']}). Skipped under 'Create New Barcodes Only' mode."
                ];
            }

            // Product Name check
            if ($rawName === '' && !$existingProduct) {
                $rowIssues[] = [
                    'field'   => 'name',
                    'type'    => 'empty',
                    'message' => "Missing required Product Name for new product."
                ];
            }

            // Numeric validations
            $costVal = self::parseCleanNumber($rawCost);
            $sellingVal = self::parseCleanNumber($rawSelling);
            $stockVal = self::parseCleanNumber($rawStock);

            if ($rawCost !== '') {
                if ($costVal === false) {
                    $rowIssues[] = [
                        'field'   => 'cost',
                        'type'    => 'invalid_number',
                        'message' => "Invalid Cost '{$rawCost}'. Must be a valid non-negative number."
                    ];
                } elseif ($costVal < 0) {
                    $rowIssues[] = [
                        'field'   => 'cost',
                        'type'    => 'invalid_number',
                        'message' => "Cost cannot be negative (found '{$rawCost}')."
                    ];
                }
            }
            if ($rawSelling !== '') {
                if ($sellingVal === false) {
                    $rowIssues[] = [
                        'field'   => 'selling_price',
                        'type'    => 'invalid_number',
                        'message' => "Invalid Selling Price '{$rawSelling}'. Must be a valid non-negative number."
                    ];
                } elseif ($sellingVal < 0) {
                    $rowIssues[] = [
                        'field'   => 'selling_price',
                        'type'    => 'invalid_number',
                        'message' => "Selling Price cannot be negative (found '{$rawSelling}')."
                    ];
                }
            }
            if ($rawStock !== '') {
                if ($stockVal === false) {
                    $rowIssues[] = [
                        'field'   => 'opening_stock',
                        'type'    => 'invalid_number',
                        'message' => "Invalid Opening Stock '{$rawStock}'. Must be a valid non-negative number."
                    ];
                } elseif ($stockVal < 0) {
                    // Standard retail POS behavior: negative stock indicators (e.g. -1 for untracked/zero inventory) default to 0.00
                    $stockVal = 0.00;
                    $rawStock = '0.00';
                }
            }

            // Selling Price Lower than Cost Warning
            $isWarningOnly = false;
            if ($costVal !== false && $sellingVal !== false && $costVal !== null && $sellingVal !== null) {
                if ($costVal > 0 && $sellingVal > 0 && $sellingVal < $costVal) {
                    $rowIssues[] = [
                        'field'   => 'selling_price',
                        'type'    => 'warning',
                        'message' => "Selling Price (LKR " . number_format($sellingVal, 2) . ") is lower than Cost (LKR " . number_format($costVal, 2) . "). Negative profit margin."
                    ];
                }
            }

            // Master lookups validation when auto_create_masters is disabled
            if (!empty($rawBrand) && !isset($brandMap[strtolower($rawBrand)]) && !$autoCreateMasters) {
                $rowIssues[] = [
                    'field'   => 'brand',
                    'type'    => 'unknown_master',
                    'message' => "Unknown Brand '{$rawBrand}'. Enable auto-create or select an existing brand."
                ];
            }
            if (!empty($rawCategory) && !isset($categoryMap[strtolower($rawCategory)]) && !$autoCreateMasters) {
                $rowIssues[] = [
                    'field'   => 'category',
                    'type'    => 'unknown_master',
                    'message' => "Unknown Category '{$rawCategory}'. Enable auto-create or select an existing category."
                ];
            }
            if (!empty($rawSupplier) && !isset($supplierMap[strtolower($rawSupplier)]) && !$autoCreateMasters) {
                $rowIssues[] = [
                    'field'   => 'supplier',
                    'type'    => 'unknown_master',
                    'message' => "Unknown Supplier '{$rawSupplier}'. Enable auto-create or select an existing supplier."
                ];
            }

            // Clean numeric representations for display/inputs (avoid comma formatting in type="number")
            $displayCost = ($costVal !== false && $costVal !== null) ? number_format($costVal, 2, '.', '') : $rawCost;
            $displaySelling = ($sellingVal !== false && $sellingVal !== null) ? number_format($sellingVal, 2, '.', '') : $rawSelling;
            $displayStock = ($stockVal !== false && $stockVal !== null) ? number_format($stockVal, 2, '.', '') : $rawStock;

            // Segregate: If any errors/warnings exist, place in issueItems
            if (!empty($rowIssues)) {
                $issueItems[] = [
                    'row_idx'             => $rowIdx,
                    'line'                => $lineNo,
                    'barcode'             => $rawBarcode,
                    'sku'                 => $rawBarcode,
                    'brand'               => $rawBrand,
                    'category'            => $rawCategory,
                    'name'                => $rawName ?: ($existingProduct['name'] ?? ''),
                    'supplier'            => $rawSupplier,
                    'cost'                => $displayCost,
                    'selling_price'       => $displaySelling,
                    'opening_stock'       => $displayStock,
                    'low_stock_threshold' => $rawThreshold,
                    'status'              => $rawStatus,
                    'issues'              => $rowIssues,
                    'error_message'       => implode(' | ', array_column($rowIssues, 'message')),
                    'action'              => 'issue'
                ];
                continue;
            }


            // Otherwise, determine valid action: NEW, UPDATE, or SKIPPED
            if ($existingProduct) {
                if ($importMode === 'create_new_only') {
                    $skippedCount++;
                    $validItems[] = [
                        'row_idx'             => $rowIdx,
                        'line'                => $lineNo,
                        'barcode'             => $rawBarcode,
                        'sku'                 => $rawBarcode,
                        'brand'               => $rawBrand,
                        'category'            => $rawCategory,
                        'name'                => $rawName ?: $existingProduct['name'],
                        'supplier'            => $rawSupplier,
                        'cost'                => $displayCost,
                        'selling_price'       => $displaySelling,
                        'opening_stock'       => $displayStock,
                        'low_stock_threshold' => $rawThreshold,
                        'status'              => $rawStatus,
                        'action'              => 'skipped',
                        'product_id'          => $existingProduct['id'],
                        'stock_note'          => 'Existing Barcode skipped in Create New Only mode',
                        'issues'              => $rowIssues
                    ];
                } else {
                    $updateCount++;
                    $costFmt = is_numeric($displayCost) ? number_format((float)$displayCost, 2) : '-';
                    $priceFmt = is_numeric($displaySelling) ? number_format((float)$displaySelling, 2) : '-';
                    $stockFmt = is_numeric($displayStock) ? number_format((float)$displayStock, 2) : '0.00';
                    $stockNote = $displayStock !== '' ? "Lot: Cost LKR {$costFmt}, Price LKR {$priceFmt}, Target Stock {$stockFmt}" : "Stock preserved";

                    $validItems[] = [
                        'row_idx'             => $rowIdx,
                        'line'                => $lineNo,
                        'barcode'             => $rawBarcode,
                        'sku'                 => $rawBarcode,
                        'brand'               => $rawBrand,
                        'category'            => $rawCategory,
                        'name'                => $rawName ?: $existingProduct['name'],
                        'supplier'            => $rawSupplier,
                        'cost'                => $displayCost,
                        'selling_price'       => $displaySelling,
                        'opening_stock'       => $displayStock,
                        'low_stock_threshold' => $rawThreshold,
                        'status'              => $rawStatus,
                        'action'              => 'update',
                        'product_id'          => $existingProduct['id'],
                        'stock_note'          => $stockNote,
                        'issues'              => $rowIssues
                    ];
                }
            } else {
                if ($importMode === 'update_existing_only') {
                    $skippedCount++;
                    $validItems[] = [
                        'row_idx'             => $rowIdx,
                        'line'                => $lineNo,
                        'barcode'             => $rawBarcode,
                        'sku'                 => $rawBarcode,
                        'brand'               => $rawBrand,
                        'category'            => $rawCategory,
                        'name'                => $rawName,
                        'supplier'            => $rawSupplier,
                        'cost'                => $displayCost,
                        'selling_price'       => $displaySelling,
                        'opening_stock'       => $displayStock,
                        'low_stock_threshold' => $rawThreshold,
                        'status'              => $rawStatus,
                        'action'              => 'skipped',
                        'stock_note'          => 'Unknown Barcode skipped in Update Existing Only mode',
                        'issues'              => $rowIssues
                    ];
                } else {
                    $newCount++;
                    $validItems[] = [
                        'row_idx'             => $rowIdx,
                        'line'                => $lineNo,
                        'barcode'             => $rawBarcode,
                        'sku'                 => $rawBarcode,
                        'brand'               => $rawBrand,
                        'category'            => $rawCategory,
                        'name'                => $rawName,
                        'supplier'            => $rawSupplier,
                        'cost'                => $displayCost,
                        'selling_price'       => $displaySelling,
                        'opening_stock'       => $displayStock,
                        'low_stock_threshold' => $rawThreshold,
                        'status'              => $rawStatus,
                        'action'              => 'create',
                        'stock_note'          => $displayStock !== '' ? "Initial opening stock set to {$displayStock}" : "Default opening stock = 0",
                        'issues'              => $rowIssues
                    ];
                }
            }
        }

        $allErrors = array_map(function($item) {
            return [
                'line'    => $item['line'],
                'barcode' => $item['barcode'] ?: 'N/A',
                'name'    => $item['name'] ?: 'N/A',
                'message' => $item['error_message']
            ];
        }, $issueItems);

        return [
            'success'           => true,
            'import_mode'       => $importMode,
            'summary'           => [
                'total_rows'    => $totalRows,
                'valid_count'   => count($validItems),
                'issue_count'   => count($issueItems),
                'new_count'     => $newCount,
                'update_count'  => $updateCount,
                'lot_count'     => $lotCount,
                'skipped_count' => $skippedCount,
                'invalid_count' => count($issueItems)
            ],
            'issue_items'       => $issueItems,
            'valid_items'       => $validItems,
            'items'             => array_slice(array_merge($validItems, $issueItems), 0, 100),
            'errors'            => $allErrors,
            'available_masters' => [
                'brands'     => $masterBrandNames,
                'categories' => $masterCategoryNames,
                'suppliers'  => $masterSupplierNames
            ]
        ];
    }

    /**
     * Execute Final Batch Import with Full Transaction, Stock Safety, and Row Fix Overrides
     */
    public static function commitImport(array $parsedData, array $mapping, string $importMode = 'create_and_update', array $options = [], int $userId = 1): array
    {
        $fileName = $options['file_name'] ?? 'product_import.csv';
        $ignoreBlank = $options['ignore_blank_cells'] ?? true;
        $autoCreateMasters = $options['auto_create_masters'] ?? true;
        $branchId = (int)($options['branch_id'] ?? ($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1));

        $rowOverrides = $options['row_overrides'] ?? [];
        if (!is_array($rowOverrides)) $rowOverrides = [];

        $excludedIndices = $options['excluded_indices'] ?? [];
        if (!is_array($excludedIndices)) $excludedIndices = [];
        $excludedMap = array_flip(array_map('intval', $excludedIndices));

        $rawRows = $parsedData['rows'] ?? [];

        $db = Database::getInstance()->getConnection();
        $isNested = $db->inTransaction();
        if (!$isNested) {
            $db->beginTransaction();
        }

        try {
            // Generate Import Batch Number
            $batchNo = 'IMP-' . date('Ymd-His') . '-' . rand(100, 999);
            $batchNo = strtoupper(str_replace(' ', '', $batchNo));

            // Load Lookups for active branch
            $brandMap = [];
            foreach (Brand::all(true, $branchId) as $b) {
                $brandMap[strtolower(trim($b['name']))] = (int)$b['id'];
            }

            $categoryMap = [];
            foreach (Category::all(true, $branchId) as $c) {
                $categoryMap[strtolower(trim($c['name']))] = (int)$c['id'];
            }

            $supplierMap = [];
            foreach (Supplier::allUnique(true, $branchId) as $s) {
                $supplierMap[strtolower(trim($s['name']))] = (int)$s['id'];
            }

            $createdCount     = 0;
            $updatedCount     = 0;
            $createdLotsCount = 0;
            $skippedCount     = 0;
            $failedCount      = 0;

            // Track barcodes and lots in this commit batch
            $seenBarcodesInBatch = [];
            $seenLotsInBatch = [];

            foreach ($rawRows as $rowIdx => $row) {
                // Check if user excluded this row from import
                if (isset($excludedMap[$rowIdx])) {
                    $skippedCount++;
                    continue;
                }

                // Check if user edited/fixed this row
                if (isset($rowOverrides[$rowIdx]) && is_array($rowOverrides[$rowIdx])) {
                    $ov = $rowOverrides[$rowIdx];
                    $rawBarcode    = isset($ov['barcode']) ? trim((string)$ov['barcode']) : (isset($ov['sku']) ? trim((string)$ov['sku']) : '');
                    $rawSku        = $rawBarcode;
                    $rawBrand      = isset($ov['brand']) ? trim((string)$ov['brand']) : '';
                    $rawCategory   = isset($ov['category']) ? trim((string)$ov['category']) : '';
                    $rawName       = isset($ov['name']) ? trim((string)$ov['name']) : '';
                    $rawSupplier   = isset($ov['supplier']) ? trim((string)$ov['supplier']) : '';
                    $rawCost       = isset($ov['cost']) ? trim((string)$ov['cost']) : '';
                    $rawSelling    = isset($ov['selling_price']) ? trim((string)$ov['selling_price']) : '';
                    $rawStock      = isset($ov['opening_stock']) ? trim((string)$ov['opening_stock']) : '';
                    $rawThreshold  = isset($ov['low_stock_threshold']) ? trim((string)$ov['low_stock_threshold']) : '';
                    $rawStatus     = isset($ov['status']) ? strtolower(trim((string)$ov['status'])) : 'active';
                } else {
                    $rawBarcode = isset($mapping['barcode']) && isset($row[$mapping['barcode']]) ? trim((string)$row[$mapping['barcode']]) : '';
                    $rawSku     = $rawBarcode;

                    $rawBrand      = isset($mapping['brand']) && isset($row[$mapping['brand']]) ? trim((string)$row[$mapping['brand']]) : '';
                    $rawCategory   = isset($mapping['category']) && isset($row[$mapping['category']]) ? trim((string)$row[$mapping['category']]) : '';
                    $rawName       = isset($mapping['name']) && isset($row[$mapping['name']]) ? trim((string)$row[$mapping['name']]) : '';
                    $rawSupplier   = isset($mapping['supplier']) && isset($row[$mapping['supplier']]) ? trim((string)$row[$mapping['supplier']]) : '';
                    $rawCost       = isset($mapping['cost']) && isset($row[$mapping['cost']]) ? trim((string)$row[$mapping['cost']]) : '';
                    $rawSelling    = isset($mapping['selling_price']) && isset($row[$mapping['selling_price']]) ? trim((string)$row[$mapping['selling_price']]) : '';
                    $rawStock      = isset($mapping['opening_stock']) && isset($row[$mapping['opening_stock']]) ? trim((string)$row[$mapping['opening_stock']]) : '';
                    $rawThreshold  = isset($mapping['low_stock_threshold']) && isset($row[$mapping['low_stock_threshold']]) ? trim((string)$row[$mapping['low_stock_threshold']]) : '';
                    $rawStatus     = isset($mapping['status']) && isset($row[$mapping['status']]) ? strtolower(trim((string)$row[$mapping['status']])) : 'active';
                }

                if ($rawBarcode === '') {
                    $failedCount++;
                    continue;
                }

                $barcodeLower = strtolower($rawBarcode);
                $cleanCost    = self::parseCleanNumber($rawCost) ?? 0.00;
                $cleanSelling = self::parseCleanNumber($rawSelling) ?? 0.00;
                $cleanStock   = self::parseCleanNumber($rawStock) ?? 0.00;
                if ($cleanStock < 0) {
                    $cleanStock = 0.00;
                }

                // Skip exact duplicate lot line in same file (same barcode, cost, price)
                $lotKey = $barcodeLower . '|' . number_format($cleanCost, 2, '.', '') . '|' . number_format($cleanSelling, 2, '.', '');
                if (isset($seenLotsInBatch[$lotKey])) {
                    $skippedCount++;
                    continue;
                }
                $seenLotsInBatch[$lotKey] = true;

                $isFirstInBatch = !isset($seenBarcodesInBatch[$barcodeLower]);

                // ── CASE 1: PRIMARY PRODUCT OCCURRENCE ──
                if ($isFirstInBatch) {
                    // Resolve Brand ID
                    $brandId = 0;
                    if (!empty($rawBrand)) {
                        $lowerB = strtolower($rawBrand);
                        if (isset($brandMap[$lowerB])) {
                            $brandId = $brandMap[$lowerB];
                        } elseif ($autoCreateMasters) {
                            $bRes = Brand::create($rawBrand, 'active', $branchId);
                            if ($bRes['success']) {
                                $brandId = (int)$bRes['id'];
                                $brandMap[$lowerB] = $brandId;
                            }
                        }
                    }
                    if ($brandId <= 0) {
                        $firstB = Brand::all(true, $branchId);
                        $brandId = !empty($firstB) ? (int)$firstB[0]['id'] : 1;
                    }

                    // Resolve Category ID
                    $categoryId = 0;
                    if (!empty($rawCategory)) {
                        $lowerC = strtolower($rawCategory);
                        if (isset($categoryMap[$lowerC])) {
                            $categoryId = $categoryMap[$lowerC];
                        } elseif ($autoCreateMasters) {
                            $cRes = Category::create($rawCategory, 'active', $branchId);
                            if ($cRes['success']) {
                                $categoryId = (int)$cRes['id'];
                                $categoryMap[$lowerC] = $categoryId;
                            }
                        }
                    }
                    if ($categoryId <= 0) {
                        $firstC = Category::all(true, $branchId);
                        $categoryId = !empty($firstC) ? (int)$firstC[0]['id'] : 1;
                    }

                    // Resolve Supplier ID
                    $supplierId = 0;
                    if (!empty($rawSupplier)) {
                        $lowerS = strtolower($rawSupplier);
                        if (isset($supplierMap[$lowerS])) {
                            $supplierId = $supplierMap[$lowerS];
                        } elseif ($autoCreateMasters) {
                            $sRes = Supplier::create($rawSupplier, null, null, null, 'active', null, null, null, null, null, $branchId);
                            if ($sRes['success']) {
                                $supplierId = (int)$sRes['id'];
                                $supplierMap[$lowerS] = $supplierId;
                            }
                        }
                    }
                    if ($supplierId <= 0) {
                        $firstS = Supplier::allUnique(true, $branchId);
                        $supplierId = !empty($firstS) ? (int)$firstS[0]['id'] : 1;
                    }

                    // Find existing product by Barcode
                    $existingProduct = Product::findByBarcode($rawBarcode, $branchId);

                    if ($existingProduct) {
                        // UPDATE Existing Product
                        if ($importMode === 'create_new_only') {
                            $skippedCount++;
                            $seenBarcodesInBatch[$barcodeLower] = ['status' => 'skipped', 'product_id' => (int)$existingProduct['id']];
                            continue;
                        }

                        $upName       = ($ignoreBlank && $rawName === '') ? $existingProduct['name'] : $rawName;
                        $upBarcode    = ($ignoreBlank && $rawBarcode === '') ? $existingProduct['barcode'] : $rawBarcode;
                        $upCost       = ($ignoreBlank && $rawCost === '') ? (float)$existingProduct['cost'] : $cleanCost;
                        $upSelling    = ($ignoreBlank && $rawSelling === '') ? (float)$existingProduct['selling_price'] : $cleanSelling;
                        $upThreshold  = ($ignoreBlank && $rawThreshold === '') ? (float)$existingProduct['low_stock_threshold'] : (self::parseCleanNumber($rawThreshold) ?? 10.00);
                        $upBrandId    = ($ignoreBlank && empty($rawBrand)) ? (int)$existingProduct['brand_id'] : $brandId;
                        $upCategoryId = ($ignoreBlank && empty($rawCategory)) ? (int)$existingProduct['category_id'] : $categoryId;
                        $upSupplierId = ($ignoreBlank && empty($rawSupplier)) ? (int)$existingProduct['supplier_id'] : $supplierId;
                        $upStatus     = ($ignoreBlank && empty($rawStatus)) ? $existingProduct['status'] : ($rawStatus === 'inactive' ? 'inactive' : 'active');

                        $upData = [
                            'barcode'             => $upBarcode,
                            'sku'                 => $upBarcode,
                            'brand_id'            => $upBrandId,
                            'category_id'         => $upCategoryId,
                            'name'                => $upName,
                            'supplier_id'         => $upSupplierId,
                            'cost'                => $upCost,
                            'selling_price'       => $upSelling,
                            'opening_stock'       => (float)$existingProduct['opening_stock'], // Preserve stored opening stock field
                            'low_stock_threshold' => $upThreshold,
                            'status'              => $upStatus
                        ];

                        $resUp = Product::update((int)$existingProduct['id'], $upData, $branchId);
                        if ($resUp['success']) {
                            $updatedCount++;
                            $productId = (int)$existingProduct['id'];
                            $seenBarcodesInBatch[$barcodeLower] = [
                                'status'     => 'active',
                                'product_id' => $productId
                            ];

                            // Synchronize this specific price lot to Excel quantity
                            if ($rawStock !== '' || !$ignoreBlank) {
                                self::syncLotStock(
                                    $branchId,
                                    $productId,
                                    $upCost,
                                    $upSelling,
                                    $cleanStock,
                                    $batchNo,
                                    $userId,
                                    $upName ?: ($existingProduct['name'] ?? ''),
                                    $rawBarcode
                                );
                            }
                        } else {
                            $failedCount++;
                            $seenBarcodesInBatch[$barcodeLower] = ['status' => 'failed', 'product_id' => (int)$existingProduct['id']];
                        }
                    } else {
                        // CREATE New Product
                        if ($importMode === 'update_existing_only') {
                            $skippedCount++;
                            $seenBarcodesInBatch[$barcodeLower] = ['status' => 'skipped', 'product_id' => null];
                            continue;
                        }

                        $newThresh = self::parseCleanNumber($rawThreshold) ?? 10.00;

                        $newData = [
                            'barcode'             => $rawBarcode,
                            'sku'                 => $rawBarcode,
                            'brand_id'            => $brandId,
                            'category_id'         => $categoryId,
                            'name'                => $rawName ?: ('Product ' . $rawBarcode),
                            'supplier_id'         => $supplierId,
                            'cost'                => $cleanCost,
                            'selling_price'       => $cleanSelling,
                            'opening_stock'       => $cleanStock, // Product::create initializes opening stock & creates the first lot
                            'low_stock_threshold' => $newThresh,
                            'status'              => $rawStatus === 'inactive' ? 'inactive' : 'active',
                            'branch_id'           => $branchId
                        ];

                        $resCreate = Product::create($newData);
                        if ($resCreate['success']) {
                            $newId = (int)$resCreate['id'];
                            $createdCount++;
                            $seenBarcodesInBatch[$barcodeLower] = [
                                'status'     => 'active',
                                'product_id' => $newId
                            ];
                        } else {
                            $failedCount++;
                            $seenBarcodesInBatch[$barcodeLower] = ['status' => 'failed', 'product_id' => null];
                        }
                    }
                } else {
                    // ── CASE 2: SUBSEQUENT OCCURRENCE OF SAME BARCODE IN BATCH (PRICE LOT) ──
                    $batchInfo = $seenBarcodesInBatch[$barcodeLower] ?? null;
                    if ($batchInfo && ($batchInfo['status'] === 'skipped' || $batchInfo['status'] === 'failed')) {
                        $skippedCount++;
                        continue;
                    }

                    $productId = $batchInfo['product_id'] ?? null;
                    if (!$productId) {
                        $p = Product::findByBarcode($rawBarcode, $branchId);
                        $productId = $p ? (int)$p['id'] : null;
                    }

                    if ($productId > 0) {
                        $lotRes = self::syncLotStock(
                            $branchId,
                            $productId,
                            $cleanCost,
                            $cleanSelling,
                            $cleanStock,
                            $batchNo,
                            $userId,
                            $rawName ?: ('Product ' . $rawBarcode),
                            $rawBarcode
                        );

                        if ($lotRes['type'] === 'created') {
                            $createdLotsCount++;
                        } else {
                            $updatedCount++;
                        }
                    } else {
                        $failedCount++;
                    }
                }
            }

            // Insert Batch History Record
            $totalRows = count($rawRows);
            $stmtBatch = $db->prepare("
                INSERT INTO product_import_batches (batch_no, file_name, user_id, import_date, import_mode, total_rows, created_count, updated_count, skipped_count, failed_count, notes)
                VALUES (:batch_no, :file_name, :user_id, NOW(), :import_mode, :total_rows, :created_count, :updated_count, :skipped_count, :failed_count, :notes)
            ");
            $stmtBatch->execute([
                ':batch_no'      => $batchNo,
                ':file_name'     => $fileName,
                ':user_id'       => $userId,
                ':import_mode'   => $importMode,
                ':total_rows'    => $totalRows,
                ':created_count' => $createdCount,
                ':updated_count' => $updatedCount,
                ':skipped_count' => $skippedCount,
                ':failed_count'  => $failedCount,
                ':notes'         => "Import executed in $importMode mode ($createdLotsCount price lots added)."
            ]);

            if (!$isNested) {
                $db->commit();
            }

            Audit::log('PRODUCT_IMPORT_COMMITTED', 'products', null, null, [
                'batch_no' => $batchNo, 'mode' => $importMode, 'created' => $createdCount, 'lots_added' => $createdLotsCount, 'updated' => $updatedCount, 'skipped' => $skippedCount, 'failed' => $failedCount
            ]);

            return [
                'success'       => true,
                'batch_no'      => $batchNo,
                'summary'       => [
                    'total_rows'         => $totalRows,
                    'created_count'      => $createdCount,
                    'created_lots_count' => $createdLotsCount,
                    'updated_count'      => $updatedCount,
                    'skipped_count'      => $skippedCount,
                    'failed_count'       => $failedCount
                ],
                'message'       => "Product catalog import completed successfully! Created: {$createdCount} products, Added: {$createdLotsCount} price lots, Updated: {$updatedCount}, Skipped: {$skippedCount}."
            ];

        } catch (Throwable $e) {
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to commit product import batch: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error during import execution: ' . $e->getMessage()];
        }
    }

    /**
     * Synchronize a specific price lot quantity to target stock from Excel (supports multi-lot products, re-uploads, stock ledger, and COA)
     */
    public static function syncLotStock(
        int $branchId,
        int $productId,
        float $cost,
        float $sellingPrice,
        float $targetLotQty,
        string $batchNo,
        int $userId,
        string $productName,
        string $barcode
    ): array {
        $db = Database::getInstance()->getConnection();
        $retType = 'updated';
        $lotId = null;

        // 1. Look for existing lot with matching cost and selling price
        $lot = Database::fetchOne("
            SELECT id, lot_number, initial_quantity, remaining_quantity, cost, selling_price, status 
            FROM product_lots 
            WHERE branch_id = :b AND product_id = :p 
              AND ABS(cost - :c) < 0.01 AND ABS(selling_price - :sp) < 0.01
            ORDER BY (status = 'active') DESC, id DESC 
            LIMIT 1 
            FOR UPDATE
        ", [':b' => $branchId, ':p' => $productId, ':c' => $cost, ':sp' => $sellingPrice]);

        if ($lot) {
            $lotId = (int)$lot['id'];
            $currentLotQty = (float)$lot['remaining_quantity'];
            $diff = round($targetLotQty - $currentLotQty, 2);
            $newStatus = ($targetLotQty > 0) ? 'active' : 'depleted';
            $newInit = max((float)$lot['initial_quantity'], $targetLotQty);

            $db->prepare("
                UPDATE product_lots 
                SET remaining_quantity = :rem, 
                    initial_quantity = :init, 
                    status = :status, 
                    cost = :c,
                    selling_price = :sp,
                    updated_at = NOW() 
                WHERE id = :id
            ")->execute([
                ':rem'    => $targetLotQty,
                ':init'   => $newInit,
                ':status' => $newStatus,
                ':c'      => $cost,
                ':sp'     => $sellingPrice,
                ':id'     => $lotId
            ]);

            if (abs($diff) > 0.0001) {
                // Recompute total active stock for balance_after in ledger
                $totalActiveStock = (float)Database::fetchValue("
                    SELECT COALESCE(SUM(remaining_quantity), 0.00) 
                    FROM product_lots 
                    WHERE product_id = :p AND branch_id = :b AND status = 'active'
                ", [':p' => $productId, ':b' => $branchId]);

                // Record in stock_ledger
                $db->prepare("
                    INSERT INTO stock_ledger (branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id)
                    VALUES (:b, :p, :lot_id, 'adjustment', :diff, :bal, :ref, :notes, :u)
                ")->execute([
                    ':b'      => $branchId,
                    ':p'      => $productId,
                    ':lot_id' => $lotId,
                    ':diff'   => $diff,
                    ':bal'    => $totalActiveStock,
                    ':ref'    => $batchNo,
                    ':notes'  => "Import updated lot #{$lotId} to {$targetLotQty} (" . ($diff > 0 ? "+{$diff}" : $diff) . ")",
                    ':u'      => $userId
                ]);

                // Double-Entry COA Posting (Rule 23)
                if ($cost > 0) {
                    try {
                        require_once __DIR__ . '/Accounting.php';
                        $invAccId = Accounting::getAccountIdByCode(Accounting::CODE_INVENTORY_ASSET);
                        $equityAccId = Accounting::getAccountIdByCode(Accounting::CODE_EQUITY);
                        $val = round(abs($diff) * $cost, 2);
                        if ($val > 0) {
                            $jeHeader = [
                                'branch_id'   => $branchId,
                                'entry_date'  => date('Y-m-d'),
                                'source_type' => 'inventory_adjustment',
                                'source_id'   => $productId,
                                'description' => "Import stock update for Product: {$productName} ({$barcode}) - Qty: " . ($diff > 0 ? "+{$diff}" : $diff) . " @ Cost: LKR " . number_format($cost, 2) . " [Val: LKR " . number_format($val, 2) . "]",
                                'created_by'  => $userId
                            ];
                            if ($diff > 0) {
                                $jeLines = [
                                    ['account_id' => $invAccId, 'debit' => $val, 'credit' => 0.00, 'memo' => "Inventory Asset: {$productName} Lot #{$lotId}"],
                                    ['account_id' => $equityAccId, 'debit' => 0.00, 'credit' => $val, 'memo' => "Opening Balance Equity: {$productName} Lot #{$lotId}"]
                                ];
                            } else {
                                $jeLines = [
                                    ['account_id' => $equityAccId, 'debit' => $val, 'credit' => 0.00, 'memo' => "Opening Balance Equity: {$productName} Lot #{$lotId}"],
                                    ['account_id' => $invAccId, 'debit' => 0.00, 'credit' => $val, 'memo' => "Inventory Asset: {$productName} Lot #{$lotId}"]
                                ];
                            }
                            Accounting::postJournalEntry($jeHeader, $jeLines);
                        }
                    } catch (Throwable $e) {
                        Logger::error("COA posting failed for stock import update: " . $e->getMessage(), $e);
                    }
                }
            }
            $retType = 'updated';
        } else {
            // 2. Create new price lot for this product
            $lotNo = 'LOT-IMP-' . $productId . '-' . date('Ymd') . '-' . rand(100, 999);
            $status = ($targetLotQty > 0) ? 'active' : 'depleted';
            $stmtNewLot = $db->prepare("
                INSERT INTO product_lots (
                    lot_number, product_id, branch_id, cost, selling_price,
                    initial_quantity, remaining_quantity, status, source_type, source_id, created_at, updated_at
                ) VALUES (
                    :lot_no, :p, :b, :cost, :price,
                    :qty1, :qty2, :status, 'opening_stock', :source_id, NOW(), NOW()
                )
            ");
            $stmtNewLot->execute([
                ':lot_no'    => $lotNo,
                ':p'         => $productId,
                ':b'         => $branchId,
                ':cost'      => $cost,
                ':price'     => $sellingPrice,
                ':qty1'      => $targetLotQty,
                ':qty2'      => $targetLotQty,
                ':status'    => $status,
                ':source_id' => $productId
            ]);
            $lotId = (int)$db->lastInsertId();

            // Calculate new total stock
            $totalActiveStock = (float)Database::fetchValue("
                SELECT COALESCE(SUM(remaining_quantity), 0.00) 
                FROM product_lots 
                WHERE product_id = :p AND branch_id = :b AND status = 'active'
            ", [':p' => $productId, ':b' => $branchId]);

            // Record in stock_ledger
            $db->prepare("
                INSERT INTO stock_ledger (branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id)
                VALUES (:b, :p, :lot_id, 'opening_stock', :qty, :bal, :ref, :notes, :u)
            ")->execute([
                ':b'      => $branchId,
                ':p'      => $productId,
                ':lot_id' => $lotId,
                ':qty'    => $targetLotQty,
                ':bal'    => $totalActiveStock,
                ':ref'    => $batchNo,
                ':notes'  => "Opening stock price lot created via import: {$targetLotQty}",
                ':u'      => $userId
            ]);

            // Double-Entry COA Posting (Rule 23)
            if ($targetLotQty > 0 && $cost > 0) {
                $lotOpeningVal = round($targetLotQty * $cost, 2);
                try {
                    require_once __DIR__ . '/Accounting.php';
                    $invAccId = Accounting::getAccountIdByCode(Accounting::CODE_INVENTORY_ASSET);
                    $equityAccId = Accounting::getAccountIdByCode(Accounting::CODE_EQUITY);

                    $jeHeader = [
                        'branch_id'   => $branchId,
                        'entry_date'  => date('Y-m-d'),
                        'source_type' => 'opening_balance',
                        'source_id'   => $lotId,
                        'description' => "Opening Stock Price Lot for Product: {$productName} ({$barcode}) - Qty: {$targetLotQty} @ Cost: LKR " . number_format($cost, 2) . " [Val: LKR " . number_format($lotOpeningVal, 2) . "]",
                        'created_by'  => $userId
                    ];
                    $jeLines = [
                        ['account_id' => $invAccId, 'debit' => $lotOpeningVal, 'credit' => 0.00, 'memo' => "Inventory Asset: {$productName} Lot #{$lotId}"],
                        ['account_id' => $equityAccId, 'debit' => 0.00, 'credit' => $lotOpeningVal, 'memo' => "Opening Balance Equity: {$productName} Lot #{$lotId}"]
                    ];
                    Accounting::postJournalEntry($jeHeader, $jeLines);
                } catch (Throwable $e) {
                    Logger::error("Failed to post opening stock lot journal: " . $e->getMessage(), $e);
                }
            }
            $retType = 'created';
        }

        // Always update branch_inventory and products.opening_stock to exact sum of active lots
        $totalActiveStock = (float)Database::fetchValue("
            SELECT COALESCE(SUM(remaining_quantity), 0.00) 
            FROM product_lots 
            WHERE product_id = :p AND branch_id = :b AND status = 'active'
        ", [':p' => $productId, ':b' => $branchId]);

        $invRow = Database::fetchOne("
            SELECT id FROM branch_inventory WHERE branch_id = :b AND product_id = :p
        ", [':b' => $branchId, ':p' => $productId]);

        if ($invRow) {
            $db->prepare("
                UPDATE branch_inventory SET quantity = :q, updated_at = NOW() 
                WHERE branch_id = :b AND product_id = :p
            ")->execute([':q' => $totalActiveStock, ':b' => $branchId, ':p' => $productId]);
        } else {
            $db->prepare("
                INSERT INTO branch_inventory (branch_id, product_id, quantity, low_stock_threshold)
                VALUES (:b, :p, :q, 10.00)
            ")->execute([':b' => $branchId, ':p' => $productId, ':q' => $totalActiveStock]);
        }

        $db->prepare("
            UPDATE products SET opening_stock = :os, updated_at = NOW() 
            WHERE id = :id AND branch_id = :b
        ")->execute([':os' => $totalActiveStock, ':id' => $productId, ':b' => $branchId]);

        return ['type' => $retType, 'lot_id' => $lotId, 'total_stock' => $totalActiveStock];
    }

    /**
     * Adjust live product stock to match target stock from Excel (reconciles lots, branch inventory, stock ledger, and COA)
     */
    public static function adjustProductStockToTarget(
        int $branchId,
        int $productId,
        float $currentStock,
        float $targetStock,
        float $diff,
        float $cost,
        float $sellingPrice,
        string $batchNo,
        int $userId,
        string $productName,
        string $barcode
    ): void {
        $db = Database::getInstance()->getConnection();

        if ($diff > 0.00) {
            // Need to increase stock by $diff so total matches $targetStock
            $lot = Database::fetchOne("
                SELECT id, initial_quantity, remaining_quantity, cost, selling_price 
                FROM product_lots 
                WHERE branch_id = :b AND product_id = :p AND status IN ('active', 'depleted')
                ORDER BY (source_type = 'opening_stock') DESC, id DESC 
                LIMIT 1 
                FOR UPDATE
            ", [':b' => $branchId, ':p' => $productId]);

            if ($lot) {
                $lotId = (int)$lot['id'];
                $newRem = round((float)$lot['remaining_quantity'] + $diff, 2);
                $newInit = round((float)$lot['initial_quantity'] + $diff, 2);
                $db->prepare("
                    UPDATE product_lots 
                    SET remaining_quantity = :rem, 
                        initial_quantity = :init, 
                        cost = :c,
                        selling_price = :sp,
                        status = 'active', 
                        updated_at = NOW() 
                    WHERE id = :id
                ")->execute([':rem' => $newRem, ':init' => $newInit, ':c' => $cost, ':sp' => $sellingPrice, ':id' => $lotId]);
            } else {
                $lotNo = 'LOT-IMP-' . $productId . '-' . date('Ymd') . '-' . rand(100, 999);
                $stmtNewLot = $db->prepare("
                    INSERT INTO product_lots (
                        lot_number, product_id, branch_id, cost, selling_price,
                        initial_quantity, remaining_quantity, status, source_type, source_id, created_at, updated_at
                    ) VALUES (
                        :lot_no, :p, :b, :cost, :price,
                        :qty, :qty, 'active', 'opening_stock', :p, NOW(), NOW()
                    )
                ");
                $stmtNewLot->execute([
                    ':lot_no' => $lotNo,
                    ':p'      => $productId,
                    ':b'      => $branchId,
                    ':cost'   => $cost,
                    ':price'  => $sellingPrice,
                    ':qty'    => $targetStock
                ]);
                $lotId = (int)$db->lastInsertId();
            }

            // Update or insert branch_inventory to exact $targetStock
            $invExists = Database::fetchOne("
                SELECT id FROM branch_inventory WHERE branch_id = :b AND product_id = :p
            ", [':b' => $branchId, ':p' => $productId]);

            if ($invExists) {
                $db->prepare("
                    UPDATE branch_inventory SET quantity = :q, updated_at = NOW() 
                    WHERE branch_id = :b AND product_id = :p
                ")->execute([':q' => $targetStock, ':b' => $branchId, ':p' => $productId]);
            } else {
                $db->prepare("
                    INSERT INTO branch_inventory (branch_id, product_id, quantity, low_stock_threshold)
                    VALUES (:b, :p, :q, 10.00)
                ")->execute([':b' => $branchId, ':p' => $productId, ':q' => $targetStock]);
            }

            // Record in stock_ledger
            $db->prepare("
                INSERT INTO stock_ledger (branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id)
                VALUES (:b, :p, :lot_id, 'adjustment', :diff, :bal, :ref, :notes, :u)
            ")->execute([
                ':b'      => $branchId,
                ':p'      => $productId,
                ':lot_id' => $lotId,
                ':diff'   => $diff,
                ':bal'    => $targetStock,
                ':ref'    => $batchNo,
                ':notes'  => "Stock updated via Excel import to {$targetStock} (+{$diff})",
                ':u'      => $userId
            ]);

            // Update products.opening_stock
            $db->prepare("UPDATE products SET opening_stock = :os, updated_at = NOW() WHERE id = :id AND branch_id = :b")
               ->execute([':os' => $targetStock, ':id' => $productId, ':b' => $branchId]);

            // Double-Entry COA Posting (Rule 23)
            if ($cost > 0 && $diff > 0) {
                try {
                    require_once __DIR__ . '/Accounting.php';
                    $invAccId = Accounting::getAccountIdByCode(Accounting::CODE_INVENTORY_ASSET);
                    $equityAccId = Accounting::getAccountIdByCode(Accounting::CODE_EQUITY);
                    $val = round($diff * $cost, 2);
                    if ($val > 0) {
                        $jeHeader = [
                            'branch_id'   => $branchId,
                            'entry_date'  => date('Y-m-d'),
                            'source_type' => 'inventory_adjustment',
                            'source_id'   => $productId,
                            'description' => "Import stock update for Product: {$productName} ({$barcode}) - Qty: +{$diff} @ Cost: LKR " . number_format($cost, 2) . " [Val: LKR " . number_format($val, 2) . "]",
                            'created_by'  => $userId
                        ];
                        $jeLines = [
                            ['account_id' => $invAccId, 'debit' => $val, 'credit' => 0.00, 'memo' => "Inventory Asset: {$productName}"],
                            ['account_id' => $equityAccId, 'debit' => 0.00, 'credit' => $val, 'memo' => "Opening Balance Equity: {$productName}"]
                        ];
                        Accounting::postJournalEntry($jeHeader, $jeLines);
                    }
                } catch (Throwable $e) {
                    Logger::error("COA posting failed for stock import update: " . $e->getMessage(), $e);
                }
            }

        } elseif ($diff < 0.00) {
            // Need to decrease stock by abs($diff) so total matches $targetStock
            $toDeduct = abs($diff);

            $lots = Database::fetchAll("
                SELECT id, remaining_quantity 
                FROM product_lots 
                WHERE branch_id = :b AND product_id = :p AND remaining_quantity > 0 AND status = 'active'
                ORDER BY id ASC 
                FOR UPDATE
            ", [':b' => $branchId, ':p' => $productId]);

            $lastLotId = null;
            foreach ($lots as $l) {
                $rem = (float)$l['remaining_quantity'];
                $take = min($rem, $toDeduct);
                $newRem = round($rem - $take, 2);
                $st = ($newRem > 0) ? 'active' : 'depleted';
                $db->prepare("UPDATE product_lots SET remaining_quantity = :r, status = :st, updated_at = NOW() WHERE id = :id")
                   ->execute([':r' => $newRem, ':st' => $st, ':id' => (int)$l['id']]);
                $lastLotId = (int)$l['id'];
                $toDeduct = round($toDeduct - $take, 2);
                if ($toDeduct <= 0) break;
            }

            // Update branch_inventory
            $db->prepare("
                UPDATE branch_inventory SET quantity = :q, updated_at = NOW() 
                WHERE branch_id = :b AND product_id = :p
            ")->execute([':q' => $targetStock, ':b' => $branchId, ':p' => $productId]);

            // Record in stock_ledger
            $db->prepare("
                INSERT INTO stock_ledger (branch_id, product_id, lot_id, movement_type, quantity, balance_after, reference_no, notes, user_id)
                VALUES (:b, :p, :lot_id, 'adjustment', :diff, :bal, :ref, :notes, :u)
            ")->execute([
                ':b'      => $branchId,
                ':p'      => $productId,
                ':lot_id' => $lastLotId,
                ':diff'   => $diff, // negative
                ':bal'    => $targetStock,
                ':ref'    => $batchNo,
                ':notes'  => "Stock updated via Excel import to {$targetStock} ({$diff})",
                ':u'      => $userId
            ]);

            // Update products.opening_stock
            $db->prepare("UPDATE products SET opening_stock = :os, updated_at = NOW() WHERE id = :id AND branch_id = :b")
               ->execute([':os' => $targetStock, ':id' => $productId, ':b' => $branchId]);

            // Double-Entry COA Posting
            if ($cost > 0 && abs($diff) > 0) {
                try {
                    require_once __DIR__ . '/Accounting.php';
                    $invAccId = Accounting::getAccountIdByCode(Accounting::CODE_INVENTORY_ASSET);
                    $equityAccId = Accounting::getAccountIdByCode(Accounting::CODE_EQUITY);
                    $val = round(abs($diff) * $cost, 2);
                    if ($val > 0) {
                        $jeHeader = [
                            'branch_id'   => $branchId,
                            'entry_date'  => date('Y-m-d'),
                            'source_type' => 'inventory_adjustment',
                            'source_id'   => $productId,
                            'description' => "Import stock reduction for Product: {$productName} ({$barcode}) - Qty: {$diff} @ Cost: LKR " . number_format($cost, 2) . " [Val: LKR " . number_format($val, 2) . "]",
                            'created_by'  => $userId
                        ];
                        $jeLines = [
                            ['account_id' => $equityAccId, 'debit' => $val, 'credit' => 0.00, 'memo' => "Opening Balance Equity: {$productName}"],
                            ['account_id' => $invAccId, 'debit' => 0.00, 'credit' => $val, 'memo' => "Inventory Asset: {$productName}"]
                        ];
                        Accounting::postJournalEntry($jeHeader, $jeLines);
                    }
                } catch (Throwable $e) {
                    Logger::error("COA posting failed for stock import deduction: " . $e->getMessage(), $e);
                }
            }
        }
    }

    /**
     * Get Import Batches History
     */
    public static function getImportHistory(int $limit = 20): array
    {
        try {
            return Database::fetchAll("
                SELECT b.*, u.full_name AS user_name
                FROM product_import_batches b
                JOIN users u ON b.user_id = u.id
                ORDER BY b.id DESC
                LIMIT $limit
            ");
        } catch (Throwable $e) {
            Logger::error("Failed to fetch import history: " . $e->getMessage(), $e);
            return [];
        }
    }
}
