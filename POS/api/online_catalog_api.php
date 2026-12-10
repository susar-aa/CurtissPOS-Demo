<?php
/**
 * Curtiss POS - Online Store Catalog API Endpoint
 * Stage 03: Categories, Brands, Attributes, Products & Variant Combination Engine
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineCatalog.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Authentication & Online Management Authorization
if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.'], JSON_UNESCAPED_SLASHES);
    exit();
}

$user = Auth::user();
$roleId = (int)($user['role_id'] ?? 0);

if (!in_array($roleId, [OnlineContext::ROLE_SUPER_ADMIN, OnlineContext::ROLE_ADMIN, OnlineContext::ROLE_MANAGER], true)) {
    http_response_code(403);
    Audit::log('ONLINE_ACCESS_DENIED', 'online_catalog_api', null, null, [
        'user_id' => $user['id'] ?? 0,
        'role_id' => $roleId,
        'action'  => $_REQUEST['action'] ?? 'unknown',
    ]);
    echo json_encode(['success' => false, 'error' => 'Permission denied: Requires Admin, Super Admin, or Manager role.'], JSON_UNESCAPED_SLASHES);
    exit();
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];
$userId = (int)($user['id'] ?? 1);

// CSRF check helper for POST requests
function verifyCsrfOrExit(array $inputData): void {
    $token = $inputData['csrf_token'] ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Security token invalid or expired (CSRF).'], JSON_UNESCAPED_SLASHES);
        exit();
    }
}

// Decode JSON body if present
$jsonData = [];
$rawInput = file_get_contents('php://input');
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $jsonData = $decoded;
        if (empty($action) && isset($jsonData['action'])) {
            $action = (string)$jsonData['action'];
        }
    }
}
$payload = array_merge($_POST, $jsonData);

try {
    switch ($action) {
        // -----------------------------------------------------------------
        // Categories & Subcategories
        // -----------------------------------------------------------------
        case 'get_categories_tree':
            $onlyActive = !isset($_GET['all']) || $_GET['all'] !== '1';
            $tree = OnlineCatalog::getCategoriesTree($onlyActive);
            echo json_encode(['success' => true, 'data' => $tree, 'categories' => $tree], JSON_UNESCAPED_SLASHES);
            break;

        case 'get_main_categories':
            $onlyActive = !isset($_GET['all']) || $_GET['all'] !== '1';
            $main = OnlineCatalog::getMainCategories($onlyActive);
            echo json_encode(['success' => true, 'data' => $main, 'main_categories' => $main], JSON_UNESCAPED_SLASHES);
            break;

        case 'get_subcategories':
            $parentId = isset($_GET['parent_id']) && $_GET['parent_id'] !== '' ? (int)$_GET['parent_id'] : null;
            $onlyActive = !isset($_GET['all']) || $_GET['all'] !== '1';
            $subs = OnlineCatalog::getSubcategories($parentId, $onlyActive);
            echo json_encode(['success' => true, 'data' => $subs, 'subcategories' => $subs], JSON_UNESCAPED_SLASHES);
            break;

        case 'save_category':
            verifyCsrfOrExit($payload);
            $res = OnlineCatalog::saveCategory($payload, $userId);
            if (!$res['success']) {
                http_response_code(422);
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES);
            break;

        case 'delete_category':
            verifyCsrfOrExit($payload);
            $catId = (int)($payload['id'] ?? 0);
            if ($catId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid category ID.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $ok = OnlineCatalog::deleteCategory($catId, $userId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Category deleted.' : 'Failed deleting category.'], JSON_UNESCAPED_SLASHES);
            break;

        // -----------------------------------------------------------------
        // Brands
        // -----------------------------------------------------------------
        case 'get_brands':
            $onlyActive = !isset($_GET['all']) || $_GET['all'] !== '1';
            $brands = OnlineCatalog::getBrands($onlyActive);
            echo json_encode(['success' => true, 'data' => $brands, 'brands' => $brands], JSON_UNESCAPED_SLASHES);
            break;

        case 'save_brand':
            verifyCsrfOrExit($payload);
            if (!empty($_FILES['logo_file']) && ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['logo_file'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'error' => 'Logo upload failed (code ' . (int)$file['error'] . ').'], JSON_UNESCAPED_SLASHES);
                    break;
                }
                if ((int)$file['size'] > 2 * 1024 * 1024) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'error' => 'Logo image must be 2MB or smaller.'], JSON_UNESCAPED_SLASHES);
                    break;
                }
                $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
                $allowedExts = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
                if (!in_array($ext, $allowedExts, true)) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'error' => 'Invalid logo format. Allowed: PNG, JPG, WEBP, SVG.'], JSON_UNESCAPED_SLASHES);
                    break;
                }
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string)$finfo->file($file['tmp_name']);
                $allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml', 'text/plain', 'text/xml', 'application/xml'];
                if (!in_array($mime, $allowedMimes, true)) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'error' => 'Invalid image MIME type (' . $mime . ').'], JSON_UNESCAPED_SLASHES);
                    break;
                }
                $uploadDir = realpath(__DIR__ . '/../../Website') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'brands';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $rawSlug = preg_replace('/[^a-z0-9\-]+/', '-', strtolower(trim((string)($payload['slug'] ?? $payload['name'] ?? 'brand'))));
                $rawSlug = trim((string)$rawSlug, '-') ?: 'brand';
                $filename = $rawSlug . '-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

                if ($ext === 'svg') {
                    $svgContent = (string)file_get_contents($file['tmp_name']);
                    if (stripos($svgContent, '<svg') === false) {
                        http_response_code(422);
                        echo json_encode(['success' => false, 'error' => 'Invalid SVG file content.'], JSON_UNESCAPED_SLASHES);
                        break;
                    }
                    $svgContent = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $svgContent);
                    $svgContent = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svgContent);
                    if (file_put_contents($destPath, $svgContent) === false) {
                        http_response_code(500);
                        echo json_encode(['success' => false, 'error' => 'Failed saving SVG logo file.'], JSON_UNESCAPED_SLASHES);
                        break;
                    }
                } else {
                    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                        http_response_code(500);
                        echo json_encode(['success' => false, 'error' => 'Failed moving uploaded logo file.'], JSON_UNESCAPED_SLASHES);
                        break;
                    }
                }
                $payload['logo_path'] = 'assets/images/brands/' . $filename;
            }
            $res = OnlineCatalog::saveBrand($payload, $userId);
            if (!$res['success']) {
                http_response_code(422);
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES);
            break;

        case 'delete_brand':
            verifyCsrfOrExit($payload);
            $brandId = (int)($payload['id'] ?? 0);
            if ($brandId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid brand ID.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $ok = OnlineCatalog::deleteBrand($brandId, $userId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Brand deleted.' : 'Failed deleting brand.'], JSON_UNESCAPED_SLASHES);
            break;

        // -----------------------------------------------------------------
        // Global Variation Attributes & Values
        // -----------------------------------------------------------------
        case 'get_attributes':
            $attrs = OnlineCatalog::getAttributes(true);
            echo json_encode(['success' => true, 'data' => $attrs, 'attributes' => $attrs], JSON_UNESCAPED_SLASHES);
            break;

        case 'save_attribute':
            verifyCsrfOrExit($payload);
            $res = OnlineCatalog::saveAttribute($payload, $userId);
            if (!$res['success']) {
                http_response_code(422);
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES);
            break;

        case 'save_attribute_value':
            verifyCsrfOrExit($payload);
            $attrId = (int)($payload['attribute_id'] ?? 0);
            if ($attrId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Valid attribute ID is required.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $res = OnlineCatalog::saveAttributeValue($attrId, $payload, $userId);
            if (!$res['success']) {
                http_response_code(422);
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES);
            break;

        // -----------------------------------------------------------------
        // Products
        // -----------------------------------------------------------------
        case 'get_products':
            $filters = [
                'search'      => $_GET['search'] ?? ($payload['search'] ?? ''),
                'category_id' => $_GET['category_id'] ?? ($payload['category_id'] ?? null),
                'brand_id'    => $_GET['brand_id'] ?? ($payload['brand_id'] ?? null),
                'status'      => $_GET['status'] ?? ($payload['status'] ?? ''),
                'limit'       => isset($_GET['limit']) ? (int)$_GET['limit'] : (isset($payload['limit']) ? (int)$payload['limit'] : 25),
                'offset'      => isset($_GET['offset']) ? (int)$_GET['offset'] : (isset($payload['offset']) ? (int)$payload['offset'] : 0),
            ];
            $result = OnlineCatalog::getProducts($filters);
            echo json_encode(array_merge(['success' => true, 'data' => $result], $result), JSON_UNESCAPED_SLASHES);
            break;

        case 'get_product':
            $prodId = (int)($_GET['id'] ?? ($payload['id'] ?? 0));
            if ($prodId <= 0) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Product not found.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $product = OnlineCatalog::getProduct($prodId);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Product not found.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            echo json_encode(['success' => true, 'data' => $product, 'product' => $product], JSON_UNESCAPED_SLASHES);
            break;

        case 'save_product':
            verifyCsrfOrExit($payload);
            $res = OnlineCatalog::saveProduct($payload, $userId);
            if (!$res['success']) {
                http_response_code(422);
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES);
            break;

        case 'delete_product':
            verifyCsrfOrExit($payload);
            $prodId = (int)($payload['id'] ?? 0);
            if ($prodId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid product ID.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $ok = OnlineCatalog::deleteProduct($prodId, $userId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Product deleted.' : 'Failed deleting product.'], JSON_UNESCAPED_SLASHES);
            break;

        case 'suggest_seo':
            $pName = trim($_GET['name'] ?? ($payload['name'] ?? ''));
            $bName = trim($_GET['brand_name'] ?? ($payload['brand_name'] ?? ''));
            $cName = trim($_GET['category_name'] ?? ($payload['category_name'] ?? ''));
            $desc  = trim($_GET['short_desc'] ?? ($payload['short_desc'] ?? ''));
            $seo = OnlineCatalog::suggestSeo($pName, $bName, $cName, $desc);
            echo json_encode(['success' => true, 'data' => $seo, 'seo_title' => $seo['seo_title'], 'seo_description' => $seo['seo_description']], JSON_UNESCAPED_SLASHES);
            break;

        // -----------------------------------------------------------------
        // Variant Matrix & Combination Generator
        // -----------------------------------------------------------------
        case 'generate_combinations':
        case 'generate_matrix':
            verifyCsrfOrExit($payload);
            $productId = (int)($payload['product_id'] ?? 0);
            $matrix = $payload['attribute_matrix'] ?? ($payload['selected_matrix'] ?? []);
            $defaultPrice = isset($payload['default_price']) ? (float)$payload['default_price'] : 0.0;
            $defaultCost = isset($payload['default_cost']) ? (float)$payload['default_cost'] : 0.0;

            if ($productId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Valid product ID is required to generate combinations.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            if (empty($matrix) || !is_array($matrix)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Please select at least one variation attribute and value.'], JSON_UNESCAPED_SLASHES);
                break;
            }

            $combos = OnlineCatalog::generateCombinationsMatrix($productId, $matrix, $defaultPrice, $defaultCost);
            echo json_encode(['success' => true, 'data' => $combos, 'combinations' => $combos], JSON_UNESCAPED_SLASHES);
            break;

        case 'save_variant':
            verifyCsrfOrExit($payload);
            $productId = (int)($payload['product_id'] ?? 0);
            if ($productId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Product ID is required.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $res = OnlineCatalog::saveVariant($productId, $payload, $userId);
            if (!$res['success']) {
                http_response_code(422);
            }
            echo json_encode($res, JSON_UNESCAPED_SLASHES);
            break;

        case 'toggle_variant':
            verifyCsrfOrExit($payload);
            $varId = (int)($payload['id'] ?? 0);
            $enabled = !empty($payload['is_enabled']);
            if ($varId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid variant ID.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $ok = OnlineCatalog::toggleVariantStatus($varId, $enabled, $userId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Variant status updated.' : 'Failed updating variant status.'], JSON_UNESCAPED_SLASHES);
            break;

        case 'delete_variant':
            verifyCsrfOrExit($payload);
            $varId = (int)($payload['id'] ?? 0);
            if ($varId <= 0) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Invalid variant ID.'], JSON_UNESCAPED_SLASHES);
                break;
            }
            $ok = OnlineCatalog::deleteVariant($varId, $userId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Variant deleted.' : 'Failed deleting variant.'], JSON_UNESCAPED_SLASHES);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => "Unknown or missing action '{$action}'."], JSON_UNESCAPED_SLASHES);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    Logger::error("Online Catalog API Error: " . $e->getMessage(), $e);
    echo json_encode(['success' => false, 'error' => 'Internal server error: ' . $e->getMessage()], JSON_UNESCAPED_SLASHES);
}
