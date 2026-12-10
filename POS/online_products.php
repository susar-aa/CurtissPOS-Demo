<?php
/**
 * Curtiss POS - Online Store Catalog & Variation Management Controller
 * Stage 03: Categories, Subcategories, Brands, Online Products & Dynamic Variation Engine
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/OnlineContext.php';
require_once __DIR__ . '/core/OnlineCatalog.php';
require_once __DIR__ . '/core/View.php';

// 1. Enforce backend access boundary (Super Admin, Admin, Manager)
OnlineContext::requireAccess();

$csrfToken = Auth::generateCsrfToken();
$user = Auth::user();
$pageTitle = 'Online Catalog & Variants';

// 2. Load Initial Data Sets
$categoriesTree = OnlineCatalog::getCategoriesTree(false);
$mainCategories = OnlineCatalog::getMainCategories(false);
$brands = OnlineCatalog::getBrands(false);
$attributes = OnlineCatalog::getAttributes(true);

// 3. Initial Products Page
$productsResult = OnlineCatalog::getProducts([
    'limit'  => 25,
    'offset' => 0,
]);

// 4. Render within Dedicated Online Store Layout
View::renderOnline('online/products', [
    'user'           => $user,
    'csrfToken'      => $csrfToken,
    'categoriesTree' => $categoriesTree,
    'mainCategories' => $mainCategories,
    'brands'         => $brands,
    'attributes'     => $attributes,
    'products'       => $productsResult['products'],
    'totalRecords'   => $productsResult['total_records'],
    'limit'          => $productsResult['limit'],
    'offset'         => $productsResult['offset'],
], $pageTitle);
