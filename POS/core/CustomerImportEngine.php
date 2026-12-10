<?php
/**
 * Curtiss POS - Customer Import Engine
 * Safe Excel & CSV Import Engine for Customer Master Data with row-level validation,
 * duplicate code/barcode protection, and opening balance migration support.
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Customer.php';

class CustomerImportEngine
{
    /**
     * Map raw header names to internal field keys
     */
    public static function buildHeaderMap(array $rawHeaders): array
    {
        $headerMap = [];
        foreach ($rawHeaders as $idx => $hName) {
            $norm = strtolower(trim((string)$hName));
            if (in_array($norm, ['code', 'customer code', 'customer_code', 'cus_code', 'id_code', 'customerno', 'customer id'])) {
                $headerMap['customer_code'] = $idx;
            } elseif (in_array($norm, ['name', 'customer name', 'customer_name', 'full name', 'client name', 'client'])) {
                $headerMap['name'] = $idx;
            } elseif (in_array($norm, ['phone', 'telephone', 'phone_number', 'mobile_phone', 'mobile', 'contact', 'contact_no', 'phone no', 'tel'])) {
                $headerMap['phone'] = $idx;
            } elseif (in_array($norm, ['whatsapp', 'whatsapp_number', 'wa', 'whatsapp no'])) {
                $headerMap['whatsapp'] = $idx;
            } elseif (in_array($norm, ['address', 'street_address', 'location', 'city', 'address line', 'street'])) {
                $headerMap['address'] = $idx;
            } elseif (in_array($norm, ['card_barcode', 'card barcode', 'barcode', 'customer_card', 'card_no', 'card no', 'member card'])) {
                $headerMap['card_barcode'] = $idx;
            } elseif (in_array($norm, ['credit_limit', 'credit limit', 'limit', 'credit limit (lkr)'])) {
                $headerMap['credit_limit'] = $idx;
            } elseif (in_array($norm, ['opening_balance', 'opening balance', 'opening balance (lkr)', 'credit_balance', 'credit balance', 'outstanding', 'outstanding balance', 'due amount', 'balance'])) {
                $headerMap['opening_balance'] = $idx;
            } elseif (in_array($norm, ['loyalty', 'loyalty_member', 'loyalty member', 'is_loyalty', 'loyalty customer'])) {
                $headerMap['is_loyalty'] = $idx;
            } elseif (in_array($norm, ['status', 'state'])) {
                $headerMap['status'] = $idx;
            }
        }
        return $headerMap;
    }

    /**
     * Preview Import data from an array of rows (either parsed from Excel or CSV)
     */
    public static function previewRows(array $rows, array $options = []): array
    {
        if (empty($rows)) {
            return ['success' => false, 'message' => 'No customer records found to preview.'];
        }

        $mode = $options['mode'] ?? 'create_update'; // 'create_update', 'create_only', 'update_only'
        $ignoreBlanks = isset($options['ignore_blanks']) ? (bool)$options['ignore_blanks'] : true;

        // If rows are 2D arrays (first row headers), map headers
        $firstRow = $rows[0];
        $isAssociative = !isset($firstRow[0]) && is_string(array_key_first($firstRow));

        $headerMap = [];
        $dataRows = [];

        if (!$isAssociative) {
            $rawHeaders = array_shift($rows);
            if (isset($rawHeaders[0])) {
                $rawHeaders[0] = preg_replace('/\x{EF}\x{BB}\x{BF}/', '', $rawHeaders[0]);
            }
            $headerMap = self::buildHeaderMap($rawHeaders);
            $dataRows = $rows;
        } else {
            // Already associative objects with keys like 'name', 'phone', etc.
            $rawHeaders = array_keys($firstRow);
            $headerMap = self::buildHeaderMap($rawHeaders);
            $dataRows = $rows;
        }

        if (!isset($headerMap['name']) && !isset($headerMap['customer_code']) && !isset($headerMap['phone'])) {
            return [
                'success' => false,
                'message' => 'Spreadsheet must contain at least a "Customer Name", "Customer Code", or "Phone" column.'
            ];
        }

        $fileCodes = [];
        $fileBarcodes = [];
        $filePhones = [];

        $totalRows = 0;
        $newCount = 0;
        $updateCount = 0;
        $invalidCount = 0;
        $dupCodesCount = 0;
        $dupBarcodesCount = 0;
        $skippedCount = 0;

        $rowDetails = [];
        $rowNum = 1;

        foreach ($dataRows as $rawRow) {
            $rowNum++;

            // Skip empty rows
            $filteredValues = array_filter((array)$rawRow, function($v) { return trim((string)$v) !== ''; });
            if (empty($filteredValues)) {
                continue;
            }

            $totalRows++;
            $errors = [];

            // Extract values via header mapping or associative keys
            $getVal = function(string $key) use ($rawRow, $headerMap, $isAssociative) {
                if ($isAssociative) {
                    if (isset($rawRow[$key])) return trim((string)$rawRow[$key]);
                    // Check normalized keys
                    foreach ($rawRow as $k => $v) {
                        $normK = strtolower(str_replace([' ', '_', '-'], '', $k));
                        $normTarget = strtolower(str_replace([' ', '_', '-'], '', $key));
                        if ($normK === $normTarget) return trim((string)$v);
                    }
                    return '';
                }
                return isset($headerMap[$key]) ? trim((string)($rawRow[$headerMap[$key]] ?? '')) : '';
            };

            $code = $getVal('customer_code');
            $name = $getVal('name');
            $phone = $getVal('phone');
            $whatsapp = $getVal('whatsapp');
            $address = $getVal('address');
            $cardBarcode = $getVal('card_barcode');
            $creditLimitStr = $getVal('credit_limit');
            $openingBalStr = $getVal('opening_balance');
            $loyaltyStr = strtolower($getVal('is_loyalty'));
            $statusStr = strtolower($getVal('status'));

            $status = in_array($statusStr, ['inactive', 'deactive', '0', 'disabled']) ? 'inactive' : 'active';
            $isLoyalty = in_array($loyaltyStr, ['1', 'yes', 'true', 'y', 'loyalty']) ? 1 : 0;
            $creditLimit = ($creditLimitStr !== '') ? max(0.0, (float)$creditLimitStr) : 0.00;
            $openingBalance = ($openingBalStr !== '') ? max(0.0, (float)$openingBalStr) : 0.00;

            // Walk-in customer code is strictly protected
            if (in_array(strtoupper($code), ['CUST-WALKIN', 'CUS-WALKIN', 'WALKIN'])) {
                $skippedCount++;
                $rowDetails[] = [
                    'row_number' => $rowNum,
                    'action'     => 'skip',
                    'reason'     => 'Walk-in Customer record is system-protected and cannot be modified.',
                    'errors'     => [],
                    'data'       => ['customer_code' => $code, 'name' => $name, 'phone' => $phone]
                ];
                continue;
            }

            // Check existing customer in DB by Code or Phone
            $existingCustomer = null;
            if ($code !== '') {
                $existingCustomer = Database::fetchOne("
                    SELECT * FROM customers WHERE LOWER(customer_code) = LOWER(:code) AND deleted_at IS NULL
                ", [':code' => $code]);
            }
            if (!$existingCustomer && $phone !== '') {
                $existingCustomer = Database::fetchOne("
                    SELECT * FROM customers WHERE phone = :phone AND deleted_at IS NULL AND (is_walkin = 0 OR is_walkin IS NULL)
                ", [':phone' => $phone]);
            }

            // Code duplication check in file
            if ($code !== '') {
                $codeKey = strtolower($code);
                if (isset($fileCodes[$codeKey])) {
                    $errors[] = "Duplicate Customer Code '{$code}' found in spreadsheet rows #{$fileCodes[$codeKey]} and #{$rowNum}.";
                    $dupCodesCount++;
                } else {
                    $fileCodes[$codeKey] = $rowNum;
                }
            }

            // Barcode duplication check in file and DB
            if ($cardBarcode !== '') {
                $barcodeKey = strtolower($cardBarcode);
                if (isset($fileBarcodes[$barcodeKey])) {
                    $errors[] = "Duplicate Card Barcode '{$cardBarcode}' in rows #{$fileBarcodes[$barcodeKey]} and #{$rowNum}.";
                    $dupBarcodesCount++;
                } else {
                    $fileBarcodes[$barcodeKey] = $rowNum;

                    // Check DB for duplicate barcode on OTHER customers
                    $excludeId = $existingCustomer ? (int)$existingCustomer['id'] : 0;
                    $dupDbBarcode = Database::fetchOne("
                        SELECT id, name FROM customers 
                        WHERE card_barcode = :bc AND id != :ex_id AND deleted_at IS NULL
                    ", [':bc' => $cardBarcode, ':ex_id' => $excludeId]);

                    if ($dupDbBarcode) {
                        $errors[] = "Card Barcode '{$cardBarcode}' is already assigned to '{$dupDbBarcode['name']}' in system.";
                        $dupBarcodesCount++;
                    }
                }
            }

            // Action determination
            $action = 'create';
            $reason = '';

            if ($existingCustomer) {
                if ($mode === 'create_only') {
                    $action = 'skip';
                    $reason = "Existing customer '{$existingCustomer['name']}' ({$existingCustomer['customer_code']}) skipped (Create Only mode).";
                    $skippedCount++;
                } else {
                    $action = 'update';
                    $updateCount++;
                }
            } else {
                if ($mode === 'update_only') {
                    $action = 'skip';
                    $reason = "Unknown customer skipped (Update Only mode).";
                    $skippedCount++;
                } else {
                    if (empty($name)) {
                        $errors[] = "Customer Name is required for creating a new customer record.";
                    }
                    $action = 'create';
                    $newCount++;
                }
            }

            if (!empty($errors)) {
                $action = 'invalid';
                $invalidCount++;
                if ($existingCustomer && $mode !== 'create_only') {
                    $updateCount--;
                } elseif (!$existingCustomer && $mode !== 'update_only') {
                    $newCount--;
                }
            }

            $rowDetails[] = [
                'row_number'      => $rowNum,
                'action'          => $action,
                'reason'          => $reason,
                'errors'          => $errors,
                'existing_id'     => $existingCustomer ? (int)$existingCustomer['id'] : null,
                'data'            => [
                    'customer_code'   => $code,
                    'name'            => $name,
                    'phone'           => $phone,
                    'whatsapp'        => $whatsapp,
                    'address'         => $address,
                    'card_barcode'    => $cardBarcode,
                    'credit_limit'    => $creditLimit,
                    'opening_balance' => $openingBalance,
                    'is_loyalty'      => $isLoyalty,
                    'status'          => $status
                ]
            ];
        }

        $readyToCreate = max(0, $newCount);
        $readyToUpdate = max(0, $updateCount);
        $validRows = $readyToCreate + $readyToUpdate;

        $flatPreviewRows = [];
        $collectedErrors = [];
        foreach ($rowDetails as $rd) {
            $d = $rd['data'];
            $flatPreviewRows[] = [
                'row_number'      => $rd['row_number'],
                'action'          => strtoupper($rd['action']),
                'customer_code'   => $d['customer_code'],
                'name'            => $d['name'],
                'phone'           => $d['phone'],
                'whatsapp'        => $d['whatsapp'],
                'address'         => $d['address'],
                'card_barcode'    => $d['card_barcode'],
                'credit_limit'    => $d['credit_limit'],
                'opening_balance' => $d['opening_balance'],
                'is_loyalty'      => $d['is_loyalty'],
                'status'          => $d['status'],
                'notes'           => $rd['reason'],
                'errors'          => $rd['errors']
            ];
            if (!empty($rd['errors'])) {
                foreach ($rd['errors'] as $err) {
                    $collectedErrors[] = "Row {$rd['row_number']}: {$err}";
                }
            }
        }

        $summary = [
            'total_rows'      => $totalRows,
            'valid_rows'      => $validRows,
            'ready_to_create' => $readyToCreate,
            'ready_to_update' => $readyToUpdate,
            'skipped_rows'    => $skippedCount,
            'error_rows'      => $invalidCount
        ];

        return [
            'success'                  => true,
            'summary'                  => $summary,
            'total_rows'               => $totalRows,
            'new_count'                => $readyToCreate,
            'update_count'             => $readyToUpdate,
            'invalid_count'            => $invalidCount,
            'duplicate_codes_count'    => $dupCodesCount,
            'duplicate_barcodes_count' => $dupBarcodesCount,
            'skipped_count'            => $skippedCount,
            'rows'                     => $rowDetails,
            'preview_rows'             => $flatPreviewRows,
            'errors'                   => $collectedErrors
        ];
    }

    /**
     * Preview CSV file from disk
     */
    public static function previewImport(string $filePath, array $options = []): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return ['success' => false, 'message' => 'Import file not found or unreadable.'];
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Failed to open file for reading.'];
        }

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return self::previewRows($rows, $options);
    }

    /**
     * Commit Import from an array of previewed rows inside an atomic database transaction
     */
    public static function commitRows(array $rows, array $options = [], int $userId = 1): array
    {
        $preview = self::previewRows($rows, $options);
        if (!$preview['success']) {
            return $preview;
        }

        if (($preview['new_count'] + $preview['update_count']) === 0) {
            return [
                'success' => false,
                'message' => 'No valid customer records available to import.'
            ];
        }

        $ignoreBlanks = isset($options['ignore_blanks']) ? (bool)$options['ignore_blanks'] : true;
        $branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $createdCount = 0;
            $updatedCount = 0;
            $skippedCount = $preview['skipped_count'];

            foreach ($preview['rows'] as $r) {
                if ($r['action'] === 'invalid' || $r['action'] === 'skip') {
                    continue;
                }

                $d = $r['data'];
                $code = trim($d['customer_code'] ?? '');
                $name = trim($d['name'] ?? '');
                $phone = trim($d['phone'] ?? '');
                $whatsapp = trim($d['whatsapp'] ?? '');
                $address = trim($d['address'] ?? '');
                $cardBarcode = trim($d['card_barcode'] ?? '');
                $creditLimit = (float)($d['credit_limit'] ?? 0.00);
                $openingBalance = (float)($d['opening_balance'] ?? 0.00);
                $isLoyalty = (int)($d['is_loyalty'] ?? 0);
                $status = ($d['status'] === 'inactive') ? 'inactive' : 'active';

                if ($r['action'] === 'create') {
                    if (empty($code)) {
                        $code = Customer::generateCustomerCode();
                    }

                    $stmt = $db->prepare("
                        INSERT INTO customers (
                            customer_code, name, phone, whatsapp, address, 
                            card_barcode, credit_limit, credit_balance, 
                            is_walkin, is_loyalty, status, created_at, updated_at
                        ) VALUES (
                            :code, :name, :phone, :whatsapp, :address, 
                            :card_barcode, :credit_limit, :credit_balance, 
                            0, :is_loyalty, :status, NOW(), NOW()
                        )
                    ");

                    $stmt->execute([
                        ':code'           => $code,
                        ':name'           => $name,
                        ':phone'          => $phone !== '' ? $phone : null,
                        ':whatsapp'       => $whatsapp !== '' ? $whatsapp : null,
                        ':address'        => $address !== '' ? $address : null,
                        ':card_barcode'   => $cardBarcode !== '' ? $cardBarcode : null,
                        ':credit_limit'   => $creditLimit,
                        ':credit_balance' => $openingBalance,
                        ':is_loyalty'     => $isLoyalty,
                        ':status'         => $status
                    ]);

                    $newCustomerId = (int)$db->lastInsertId();

                    // If opening balance > 0, post initial ledger balance
                    if ($openingBalance > 0.00) {
                        $db->prepare("
                            INSERT INTO customer_credit_ledger (
                                customer_id, transaction_type, payment_method, reference_no,
                                invoice_total, amount_paid, amount_due, balance_after,
                                notes, branch_id, user_id, created_at
                            ) VALUES (
                                :customer_id, 'opening_balance', 'opening_balance', 'OPENING-BAL',
                                0.00, 0.00, :amount_due, :balance_after,
                                'Imported opening balance from old system', :branch_id, :user_id, NOW()
                            )
                        ")->execute([
                            ':customer_id'   => $newCustomerId,
                            ':amount_due'    => $openingBalance,
                            ':balance_after' => $openingBalance,
                            ':branch_id'     => $branchId,
                            ':user_id'       => $userId
                        ]);
                    }

                    $createdCount++;
                } elseif ($r['action'] === 'update') {
                    $existingId = $r['existing_id'];
                    $existing = Database::fetchOne("SELECT * FROM customers WHERE id = :id AND deleted_at IS NULL", [':id' => $existingId]);

                    if ($existing) {
                        $finalName = ($ignoreBlanks && $name === '') ? $existing['name'] : $name;
                        $finalPhone = ($ignoreBlanks && $phone === '') ? $existing['phone'] : ($phone !== '' ? $phone : null);
                        $finalWhatsapp = ($ignoreBlanks && $whatsapp === '') ? $existing['whatsapp'] : ($whatsapp !== '' ? $whatsapp : null);
                        $finalAddress = ($ignoreBlanks && $address === '') ? $existing['address'] : ($address !== '' ? $address : null);
                        $finalBarcode = ($ignoreBlanks && $cardBarcode === '') ? $existing['card_barcode'] : ($cardBarcode !== '' ? $cardBarcode : null);
                        $finalLimit = ($ignoreBlanks && empty($d['credit_limit'])) ? (float)$existing['credit_limit'] : $creditLimit;
                        $finalLoyalty = ($ignoreBlanks && !isset($d['is_loyalty'])) ? (int)$existing['is_loyalty'] : $isLoyalty;

                        $db->prepare("
                            UPDATE customers SET 
                                name = :name, phone = :phone, whatsapp = :whatsapp, address = :address, 
                                card_barcode = :card_barcode, credit_limit = :credit_limit, 
                                is_loyalty = :is_loyalty, status = :status, updated_at = NOW()
                            WHERE id = :id
                        ")->execute([
                            ':name'         => $finalName,
                            ':phone'        => $finalPhone,
                            ':whatsapp'     => $finalWhatsapp,
                            ':address'      => $finalAddress,
                            ':card_barcode' => $finalBarcode,
                            ':credit_limit' => $finalLimit,
                            ':is_loyalty'   => $finalLoyalty,
                            ':status'       => $status,
                            ':id'           => $existing['id']
                        ]);

                        // Update opening balance if customer previously had 0 balance and import specifies an opening balance
                        if ((float)$existing['credit_balance'] == 0.00 && $openingBalance > 0.00) {
                            $db->prepare("
                                UPDATE customers SET credit_balance = :bal WHERE id = :id
                            ")->execute([':bal' => $openingBalance, ':id' => $existing['id']]);

                            $db->prepare("
                                INSERT INTO customer_credit_ledger (
                                    customer_id, transaction_type, payment_method, reference_no,
                                    invoice_total, amount_paid, amount_due, balance_after,
                                    notes, branch_id, user_id, created_at
                                ) VALUES (
                                    :customer_id, 'opening_balance', 'opening_balance', 'OPENING-BAL',
                                    0.00, 0.00, :amount_due, :balance_after,
                                    'Imported opening balance from old system', :branch_id, :user_id, NOW()
                                )
                            ")->execute([
                                ':customer_id'   => $existing['id'],
                                ':amount_due'    => $openingBalance,
                                ':balance_after' => $openingBalance,
                                ':branch_id'     => $branchId,
                                ':user_id'       => $userId
                            ]);
                        }

                        $updatedCount++;
                    }
                }
            }

            $db->commit();

            Audit::log('CUSTOMER_IMPORT_COMMITTED', 'customers', '0', null, [
                'total_rows'    => $preview['total_rows'],
                'created_count' => $createdCount,
                'updated_count' => $updatedCount,
                'skipped_count' => $skippedCount,
                'user_id'       => $userId
            ]);

            $summary = [
                'total_rows' => $preview['total_rows'],
                'created'    => $createdCount,
                'updated'    => $updatedCount,
                'skipped'    => $skippedCount,
                'invalid'    => $preview['invalid_count']
            ];

            return [
                'success'       => true,
                'message'       => "Customers import committed successfully: {$createdCount} created, {$updatedCount} updated, {$skippedCount} skipped.",
                'summary'       => $summary,
                'total_rows'    => $preview['total_rows'],
                'created_count' => $createdCount,
                'updated_count' => $updatedCount,
                'skipped_count' => $skippedCount,
                'invalid_count' => $preview['invalid_count']
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Logger::error("Failed to commit customer import: " . $e->getMessage(), $e);
            return [
                'success' => false,
                'message' => 'Database error committing customer import: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Commit CSV file from disk
     */
    public static function commitImport(string $filePath, array $options = [], int $userId = 1): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return ['success' => false, 'message' => 'Import file not found or unreadable.'];
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Failed to open file for reading.'];
        }

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return self::commitRows($rows, $options, $userId);
    }
}
