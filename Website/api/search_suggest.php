<?php
/**
 * Curtiss POS - Storefront Live Search Autocomplete API
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../POS/config/config.php';
require_once __DIR__ . '/../../POS/core/Database.php';
require_once __DIR__ . '/../../POS/core/OnlineStorefront.php';

$q = trim((string)($_GET['q'] ?? ''));
$suggestions = OnlineStorefront::getSearchSuggestions($q, 6);

echo json_encode([
    'success'    => true,
    'products'   => $suggestions['products'],
    'categories' => $suggestions['categories'],
]);
