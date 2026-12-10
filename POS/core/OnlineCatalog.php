<?php
/**
 * Curtiss POS - Online Store Catalog Service & Variant Combination Engine
 * Stage 03: Complete Business Logic for Categories, Brands, Products & Variations
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/OnlineContext.php';

class OnlineCatalog
{
    public const AGE_RANGES = [
        '0-3m'   => 'Newborn (0–3 Months)',
        '3-6m'   => '3–6 Months',
        '6-12m'  => '6–12 Months',
        '1-3y'   => '1–3 Years',
        '3-5y'   => '3–5 Years',
        '5+y'    => '5+ Years',
        'mother' => 'Mother & Maternity',
    ];

    // =========================================================================
    // 1. CATEGORIES & SUBCATEGORIES MANAGEMENT
    // =========================================================================

    /**
     * Get two-level category tree (Main categories with nested subcategories).
     */
    public static function getCategoriesTree(bool $onlyActive = true): array
    {
        $db = Database::getInstance()->getConnection();
        $where = $onlyActive ? "WHERE deleted_at IS NULL AND status = 'active'" : "WHERE deleted_at IS NULL";
        
        $sql = "SELECT id, parent_id, name, slug, image_path, sort_order, status 
                FROM online_categories 
                {$where} 
                ORDER BY parent_id ASC, sort_order ASC, name ASC";
        $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $tree = [];
        $subcategories = [];

        foreach ($rows as $row) {
            if ($row['parent_id'] === null) {
                $row['subcategories'] = [];
                $tree[$row['id']] = $row;
            } else {
                $subcategories[] = $row;
            }
        }

        foreach ($subcategories as $sub) {
            $parentId = (int)$sub['parent_id'];
            if (isset($tree[$parentId])) {
                $tree[$parentId]['subcategories'][] = $sub;
            }
        }

        return array_values($tree);
    }

    /**
     * Get all Main Categories (parent_id IS NULL).
     */
    public static function getMainCategories(bool $onlyActive = true): array
    {
        $db = Database::getInstance()->getConnection();
        $where = $onlyActive ? "WHERE parent_id IS NULL AND deleted_at IS NULL AND status = 'active'" : "WHERE parent_id IS NULL AND deleted_at IS NULL";
        $sql = "SELECT id, name, slug, image_path, sort_order, status 
                FROM online_categories 
                {$where} 
                ORDER BY sort_order ASC, name ASC";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get Subcategories for a given parent category ID or all subcategories.
     */
    public static function getSubcategories(?int $parentId = null, bool $onlyActive = true): array
    {
        $db = Database::getInstance()->getConnection();
        $params = [];
        $where = ["c.parent_id IS NOT NULL", "c.deleted_at IS NULL"];

        if ($onlyActive) {
            $where[] = "c.status = 'active'";
        }
        if ($parentId !== null) {
            $where[] = "c.parent_id = :pid";
            $params[':pid'] = $parentId;
        }

        $whereClause = implode(' AND ', $where);
        $sql = "SELECT c.id, c.parent_id, c.name, c.slug, c.image_path, c.sort_order, c.status, p.name AS parent_name
                FROM online_categories c
                LEFT JOIN online_categories p ON c.parent_id = p.id
                WHERE {$whereClause}
                ORDER BY c.parent_id ASC, c.sort_order ASC, c.name ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Save (Create or Update) Category or Subcategory.
     */
    public static function saveCategory(array $data, ?int $userId = null): array
    {
        $db = Database::getInstance()->getConnection();
        $id = !empty($data['id']) ? (int)$data['id'] : null;
        $name = trim($data['name'] ?? '');
        $parentId = !empty($data['parent_id']) ? (int)$data['parent_id'] : null;
        $status = in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active';
        $sortOrder = isset($data['sort_order']) ? (int)$data['sort_order'] : 0;
        $imagePath = trim($data['image_path'] ?? '');

        if ($name === '') {
            return ['success' => false, 'error' => 'Category name is required.'];
        }

        // Generate / sanitize slug
        $rawSlug = !empty($data['slug']) ? trim($data['slug']) : $name;
        $slug = self::generateSlug($rawSlug);

        // Check slug uniqueness
        $checkSlug = $db->prepare("SELECT id FROM online_categories WHERE slug = :s AND (:id IS NULL OR id != :id2) AND deleted_at IS NULL LIMIT 1");
        $checkSlug->execute([':s' => $slug, ':id' => $id, ':id2' => $id]);
        if ($checkSlug->fetchColumn()) {
            return ['success' => false, 'error' => "Category slug '{$slug}' is already in use."];
        }

        $uId = $userId ?? ($_SESSION['user_id'] ?? 1);

        if ($id === null) {
            $stmt = $db->prepare("
                INSERT INTO online_categories (parent_id, name, slug, image_path, sort_order, status, created_at)
                VALUES (:pid, :name, :slug, :img, :sort, :status, NOW())
            ");
            $stmt->execute([
                ':pid'    => $parentId,
                ':name'   => $name,
                ':slug'   => $slug,
                ':img'    => $imagePath !== '' ? $imagePath : null,
                ':sort'   => $sortOrder,
                ':status' => $status,
            ]);
            $newId = (int)$db->lastInsertId();

            Audit::log('ONLINE_CATEGORY_CREATE', 'online_categories', (string)$newId, null, [
                'name' => $name, 'slug' => $slug, 'parent_id' => $parentId, 'status' => $status
            ], $uId);

            return ['success' => true, 'id' => $newId, 'message' => 'Category created successfully.'];
        } else {
            // Fetch old values for audit
            $stmtOld = $db->prepare("SELECT * FROM online_categories WHERE id = :id LIMIT 1");
            $stmtOld->execute([':id' => $id]);
            $old = $stmtOld->fetch(PDO::FETCH_ASSOC);

            $stmt = $db->prepare("
                UPDATE online_categories 
                SET parent_id = :pid, name = :name, slug = :slug, image_path = :img, 
                    sort_order = :sort, status = :status, updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':pid'    => $parentId,
                ':name'   => $name,
                ':slug'   => $slug,
                ':img'    => $imagePath !== '' ? $imagePath : null,
                ':sort'   => $sortOrder,
                ':status' => $status,
                ':id'     => $id,
            ]);

            Audit::log('ONLINE_CATEGORY_UPDATE', 'online_categories', (string)$id, $old, [
                'name' => $name, 'slug' => $slug, 'parent_id' => $parentId, 'status' => $status
            ], $uId);

            return ['success' => true, 'id' => $id, 'message' => 'Category updated successfully.'];
        }
    }

    /**
     * Soft delete a category.
     */
    public static function deleteCategory(int $id, ?int $userId = null): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE online_categories SET deleted_at = NOW() WHERE id = :id");
        $success = $stmt->execute([':id' => $id]);
        if ($success) {
            Audit::log('ONLINE_CATEGORY_DELETE', 'online_categories', (string)$id, null, ['deleted' => true], $userId);
        }
        return (bool)$success;
    }

    // =========================================================================
    // 2. BRANDS MANAGEMENT
    // =========================================================================

    /**
     * Get all Brands with assigned product count.
     */
    public static function getBrands(bool $onlyActive = true): array
    {
        $db = Database::getInstance()->getConnection();
        $where = $onlyActive ? "WHERE b.deleted_at IS NULL AND b.status = 'active'" : "WHERE b.deleted_at IS NULL";
        
        $sql = "SELECT b.id, b.name, b.slug, b.logo_path, b.description, b.status, b.created_at,
                       COUNT(p.id) AS products_count
                FROM online_brands b
                LEFT JOIN online_products p ON b.id = p.brand_id AND p.deleted_at IS NULL
                {$where}
                GROUP BY b.id
                ORDER BY b.name ASC";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Save (Create or Update) Brand.
     */
    public static function saveBrand(array $data, ?int $userId = null): array
    {
        $db = Database::getInstance()->getConnection();
        $id = !empty($data['id']) ? (int)$data['id'] : null;
        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');
        $status = in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active';
        $logoPath = trim($data['logo_path'] ?? '');

        if ($name === '') {
            return ['success' => false, 'error' => 'Brand name is required.'];
        }

        $rawSlug = !empty($data['slug']) ? trim($data['slug']) : $name;
        $slug = self::generateSlug($rawSlug);

        $checkSlug = $db->prepare("SELECT id FROM online_brands WHERE slug = :s AND (:id IS NULL OR id != :id2) AND deleted_at IS NULL LIMIT 1");
        $checkSlug->execute([':s' => $slug, ':id' => $id, ':id2' => $id]);
        if ($checkSlug->fetchColumn()) {
            return ['success' => false, 'error' => "Brand slug '{$slug}' is already in use."];
        }

        $uId = $userId ?? ($_SESSION['user_id'] ?? 1);

        if ($id === null) {
            $stmt = $db->prepare("
                INSERT INTO online_brands (name, slug, logo_path, description, status, created_at)
                VALUES (:name, :slug, :logo, :desc, :status, NOW())
            ");
            $stmt->execute([
                ':name'   => $name,
                ':slug'   => $slug,
                ':logo'   => $logoPath !== '' ? $logoPath : null,
                ':desc'   => $description !== '' ? $description : null,
                ':status' => $status,
            ]);
            $newId = (int)$db->lastInsertId();

            Audit::log('ONLINE_BRAND_CREATE', 'online_brands', (string)$newId, null, [
                'name' => $name, 'slug' => $slug, 'status' => $status
            ], $uId);

            return ['success' => true, 'id' => $newId, 'message' => 'Brand created successfully.'];
        } else {
            $stmtOld = $db->prepare("SELECT * FROM online_brands WHERE id = :id LIMIT 1");
            $stmtOld->execute([':id' => $id]);
            $old = $stmtOld->fetch(PDO::FETCH_ASSOC);

            $stmt = $db->prepare("
                UPDATE online_brands 
                SET name = :name, slug = :slug, logo_path = :logo, description = :desc, 
                    status = :status, updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':name'   => $name,
                ':slug'   => $slug,
                ':logo'   => $logoPath !== '' ? $logoPath : null,
                ':desc'   => $description !== '' ? $description : null,
                ':status' => $status,
                ':id'     => $id,
            ]);

            Audit::log('ONLINE_BRAND_UPDATE', 'online_brands', (string)$id, $old, [
                'name' => $name, 'slug' => $slug, 'status' => $status
            ], $uId);

            return ['success' => true, 'id' => $id, 'message' => 'Brand updated successfully.'];
        }
    }

    /**
     * Soft delete a brand.
     */
    public static function deleteBrand(int $id, ?int $userId = null): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE online_brands SET deleted_at = NOW() WHERE id = :id");
        $success = $stmt->execute([':id' => $id]);
        if ($success) {
            Audit::log('ONLINE_BRAND_DELETE', 'online_brands', (string)$id, null, ['deleted' => true], $userId);
        }
        return (bool)$success;
    }

    // =========================================================================
    // 3. GLOBAL VARIATION ATTRIBUTES & VALUES
    // =========================================================================

    /**
     * Get all Global Variation Attributes with nested values.
     */
    public static function getAttributes(bool $withValues = true): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT id, name, slug, sort_order, status 
                FROM online_attributes 
                WHERE status = 'active' 
                ORDER BY sort_order ASC, name ASC";
        $attrs = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        if ($withValues && !empty($attrs)) {
            $attrIds = array_column($attrs, 'id');
            $inClause = implode(',', array_map('intval', $attrIds));
            $sqlVals = "SELECT id, attribute_id, value, color_code, sort_order 
                        FROM online_attribute_values 
                        WHERE attribute_id IN ({$inClause}) 
                        ORDER BY sort_order ASC, value ASC";
            $vals = $db->query($sqlVals)->fetchAll(PDO::FETCH_ASSOC);

            $valMap = [];
            foreach ($vals as $v) {
                $valMap[$v['attribute_id']][] = $v;
            }

            foreach ($attrs as &$a) {
                $a['values'] = $valMap[$a['id']] ?? [];
            }
        }

        return $attrs;
    }

    /**
     * Save (Create or Update) Global Attribute.
     */
    public static function saveAttribute(array $data, ?int $userId = null): array
    {
        $db = Database::getInstance()->getConnection();
        $id = !empty($data['id']) ? (int)$data['id'] : null;
        $name = trim($data['name'] ?? '');
        $sortOrder = isset($data['sort_order']) ? (int)$data['sort_order'] : 0;
        $status = in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active';

        if ($name === '') {
            return ['success' => false, 'error' => 'Attribute name is required.'];
        }

        $rawSlug = !empty($data['slug']) ? trim($data['slug']) : $name;
        $slug = self::generateSlug($rawSlug);

        $checkSlug = $db->prepare("SELECT id FROM online_attributes WHERE slug = :s AND (:id IS NULL OR id != :id2) LIMIT 1");
        $checkSlug->execute([':s' => $slug, ':id' => $id, ':id2' => $id]);
        if ($checkSlug->fetchColumn()) {
            return ['success' => false, 'error' => "Attribute slug '{$slug}' already exists."];
        }

        $uId = $userId ?? ($_SESSION['user_id'] ?? 1);

        if ($id === null) {
            $stmt = $db->prepare("INSERT INTO online_attributes (name, slug, sort_order, status, created_at) VALUES (:name, :slug, :sort, :status, NOW())");
            $stmt->execute([':name' => $name, ':slug' => $slug, ':sort' => $sortOrder, ':status' => $status]);
            $newId = (int)$db->lastInsertId();
            Audit::log('ONLINE_ATTRIBUTE_CREATE', 'online_attributes', (string)$newId, null, ['name' => $name, 'slug' => $slug], $uId);
            return ['success' => true, 'id' => $newId, 'message' => 'Attribute created successfully.'];
        } else {
            $stmt = $db->prepare("UPDATE online_attributes SET name = :name, slug = :slug, sort_order = :sort, status = :status WHERE id = :id");
            $stmt->execute([':name' => $name, ':slug' => $slug, ':sort' => $sortOrder, ':status' => $status, ':id' => $id]);
            Audit::log('ONLINE_ATTRIBUTE_UPDATE', 'online_attributes', (string)$id, null, ['name' => $name, 'slug' => $slug], $uId);
            return ['success' => true, 'id' => $id, 'message' => 'Attribute updated successfully.'];
        }
    }

    /**
     * Save (Create or Update) Attribute Value.
     */
    public static function saveAttributeValue(int $attributeId, array $data, ?int $userId = null): array
    {
        $db = Database::getInstance()->getConnection();
        $id = !empty($data['id']) ? (int)$data['id'] : null;
        $value = trim($data['value'] ?? '');
        $colorCode = !empty($data['color_code']) ? trim($data['color_code']) : null;
        $sortOrder = isset($data['sort_order']) ? (int)$data['sort_order'] : 0;

        if ($value === '') {
            return ['success' => false, 'error' => 'Attribute value cannot be empty.'];
        }

        // Duplicate value check under same attribute
        $checkVal = $db->prepare("SELECT id FROM online_attribute_values WHERE attribute_id = :aid AND LOWER(value) = LOWER(:val) AND (:id IS NULL OR id != :id2) LIMIT 1");
        $checkVal->execute([':aid' => $attributeId, ':val' => $value, ':id' => $id, ':id2' => $id]);
        if ($checkVal->fetchColumn()) {
            return ['success' => false, 'error' => "Value '{$value}' already exists for this attribute."];
        }

        if ($id === null) {
            $stmt = $db->prepare("INSERT INTO online_attribute_values (attribute_id, value, color_code, sort_order, created_at) VALUES (:aid, :val, :color, :sort, NOW())");
            $stmt->execute([':aid' => $attributeId, ':val' => $value, ':color' => $colorCode, ':sort' => $sortOrder]);
            return ['success' => true, 'id' => (int)$db->lastInsertId(), 'message' => 'Value added successfully.'];
        } else {
            $stmt = $db->prepare("UPDATE online_attribute_values SET value = :val, color_code = :color, sort_order = :sort WHERE id = :id");
            $stmt->execute([':val' => $value, ':color' => $colorCode, ':sort' => $sortOrder, ':id' => $id]);
            return ['success' => true, 'id' => $id, 'message' => 'Value updated successfully.'];
        }
    }

    // =========================================================================
    // 4. ONLINE PRODUCTS MANAGEMENT
    // =========================================================================

    /**
     * Get paginated products with filtering.
     */
    public static function getProducts(array $filters = []): array
    {
        $db = Database::getInstance()->getConnection();
        $params = [];
        $where = ["p.deleted_at IS NULL"];

        if (!empty($filters['search'])) {
            $searchTerm = '%' . trim($filters['search']) . '%';
            $where[] = "(p.name LIKE :s1 OR p.slug LIKE :s2 OR p.barcode LIKE :s3 OR b.name LIKE :s4 OR c.name LIKE :s5)";
            $params[':s1'] = $searchTerm;
            $params[':s2'] = $searchTerm;
            $params[':s3'] = $searchTerm;
            $params[':s4'] = $searchTerm;
            $params[':s5'] = $searchTerm;
        }

        if (!empty($filters['category_id'])) {
            $where[] = "(p.main_category_id = :cid OR EXISTS (SELECT 1 FROM online_product_category_mappings map WHERE map.product_id = p.id AND map.category_id = :cid2))";
            $params[':cid'] = (int)$filters['category_id'];
            $params[':cid2'] = (int)$filters['category_id'];
        }

        if (!empty($filters['brand_id'])) {
            $where[] = "p.brand_id = :bid";
            $params[':bid'] = (int)$filters['brand_id'];
        }

        if (!empty($filters['status'])) {
            $where[] = "p.status = :status";
            $params[':status'] = $filters['status'];
        }

        $whereClause = implode(' AND ', $where);

        // Count total matching records
        $stmtCount = $db->prepare("
            SELECT COUNT(DISTINCT p.id) 
            FROM online_products p
            LEFT JOIN online_brands b ON p.brand_id = b.id
            LEFT JOIN online_categories c ON p.main_category_id = c.id
            WHERE {$whereClause}
        ");
        $stmtCount->execute($params);
        $totalRecords = (int)$stmtCount->fetchColumn();

        $limit = isset($filters['limit']) ? max(1, min(500, (int)$filters['limit'])) : 25;
        $offset = isset($filters['offset']) ? max(0, (int)$filters['offset']) : 0;

        $sql = "SELECT p.id, p.name, p.slug, p.brand_id, p.main_category_id, p.cost_price, p.selling_price, 
                       p.barcode, p.expiry_date, p.seo_title, p.featured_image, p.status, p.created_at,
                       b.name AS brand_name, c.name AS main_category_name,
                       COUNT(v.id) AS variants_count,
                       SUM(CASE WHEN v.is_enabled = 1 AND v.deleted_at IS NULL THEN 1 ELSE 0 END) AS active_variants_count
                FROM online_products p
                LEFT JOIN online_brands b ON p.brand_id = b.id
                LEFT JOIN online_categories c ON p.main_category_id = c.id
                LEFT JOIN online_product_variants v ON (p.id = v.product_id OR p.id = v.online_product_id) AND v.deleted_at IS NULL
                WHERE {$whereClause}
                GROUP BY p.id
                ORDER BY p.id DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'products'      => $products,
            'total_records' => $totalRecords,
            'limit'         => $limit,
            'offset'        => $offset,
        ];
    }

    /**
     * Get single product with subcategory mappings, images, and variants.
     */
    public static function getProduct(int $id): ?array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT p.*, b.name AS brand_name, c.name AS main_category_name
            FROM online_products p
            LEFT JOIN online_brands b ON p.brand_id = b.id
            LEFT JOIN online_categories c ON p.main_category_id = c.id
            WHERE p.id = :id AND p.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            return null;
        }

        // Fetch mapped subcategories
        $stmtCats = $db->prepare("
            SELECT c.id, c.name, c.slug, m.is_main
            FROM online_product_category_mappings m
            JOIN online_categories c ON m.category_id = c.id
            WHERE m.product_id = :pid AND c.deleted_at IS NULL
            ORDER BY m.is_main DESC, c.name ASC
        ");
        $stmtCats->execute([':pid' => $id]);
        $product['categories'] = $stmtCats->fetchAll(PDO::FETCH_ASSOC);
        $product['subcategory_ids'] = array_map('intval', array_column($product['categories'], 'id'));

        // Fetch gallery images
        $stmtImgs = $db->prepare("
            SELECT id, variant_id, image_path, sort_order, is_featured
            FROM online_product_images
            WHERE product_id = :pid
            ORDER BY sort_order ASC, id ASC
        ");
        $stmtImgs->execute([':pid' => $id]);
        $product['images'] = $stmtImgs->fetchAll(PDO::FETCH_ASSOC);

        // Fetch variants
        $stmtVars = $db->prepare("
            SELECT v.* 
            FROM online_product_variants v
            WHERE (v.product_id = :pid OR v.online_product_id = :pid2) AND v.deleted_at IS NULL
            ORDER BY v.id ASC
        ");
        $stmtVars->execute([':pid' => $id, ':pid2' => $id]);
        $product['variants'] = $stmtVars->fetchAll(PDO::FETCH_ASSOC);

        // Fetch assigned age ranges
        $stmtAges = $db->prepare("SELECT `age_range` FROM `online_product_age_ranges` WHERE `product_id` = :pid ORDER BY `age_range` ASC");
        $stmtAges->execute([':pid' => $id]);
        $product['age_ranges'] = $stmtAges->fetchAll(PDO::FETCH_COLUMN);

        return $product;
    }

    /**
     * Automatically suggest SEO Title & Description from product info.
     */
    public static function suggestSeo(string $name, ?string $brandName = null, ?string $categoryName = null, ?string $shortDesc = null): array
    {
        $titleParts = [trim($name)];
        if (!empty($brandName)) {
            $titleParts[] = trim($brandName);
        }
        $title = implode(' - ', $titleParts) . ' | CurtissPOS Online Store';

        $desc = '';
        if (!empty($shortDesc)) {
            $desc = trim(strip_tags($shortDesc));
        } else {
            $desc = "Shop " . trim($name);
            if (!empty($brandName)) {
                $desc .= " by " . trim($brandName);
            }
            if (!empty($categoryName)) {
                $desc .= " under " . trim($categoryName);
            }
            $desc .= ". Authentic computer hardware & accessories with island-wide delivery from CurtissPOS.";
        }

        if (mb_strlen($desc) > 160) {
            $desc = mb_substr($desc, 0, 157) . '...';
        }

        return [
            'seo_title'       => $title,
            'seo_description' => $desc,
        ];
    }

    /**
     * Save (Create or Update) Online Product.
     */
    public static function saveProduct(array $data, ?int $userId = null): array
    {
        $db = Database::getInstance()->getConnection();
        $id = !empty($data['id']) ? (int)$data['id'] : null;
        $name = trim($data['name'] ?? ($data['title'] ?? ''));
        $mainCatId = !empty($data['main_category_id']) ? (int)$data['main_category_id'] : null;
        $brandId = !empty($data['brand_id']) ? (int)$data['brand_id'] : null;
        $costPrice = isset($data['cost_price']) ? max(0.0, (float)$data['cost_price']) : 0.00;
        $sellingPrice = isset($data['selling_price']) ? max(0.0, (float)$data['selling_price']) : 0.00;
        $barcode = !empty($data['barcode']) ? trim($data['barcode']) : null;
        $expiryDate = !empty($data['expiry_date']) ? trim($data['expiry_date']) : null;
        $shortDesc = trim($data['short_description'] ?? '');
        $description = trim($data['description'] ?? '');
        $status = in_array($data['status'] ?? '', ['draft', 'active', 'inactive'], true) ? $data['status'] : 'draft';
        $featuredImage = trim($data['featured_image'] ?? '');
        $subCatIds = !empty($data['subcategory_ids']) && is_array($data['subcategory_ids']) ? array_map('intval', $data['subcategory_ids']) : [];

        if ($name === '') {
            return ['success' => false, 'error' => 'Product name is required.'];
        }
        if ($mainCatId === null) {
            return ['success' => false, 'error' => 'Main category selection is required.'];
        }

        // Generate / Validate Slug
        $rawSlug = !empty($data['slug']) ? trim($data['slug']) : $name;
        $slug = self::generateSlug($rawSlug);

        $checkSlug = $db->prepare("SELECT id FROM online_products WHERE slug = :s AND (:id IS NULL OR id != :id2) AND deleted_at IS NULL LIMIT 1");
        $checkSlug->execute([':s' => $slug, ':id' => $id, ':id2' => $id]);
        if ($checkSlug->fetchColumn()) {
            return ['success' => false, 'error' => "Product slug '{$slug}' already exists."];
        }

        // Validate Barcode uniqueness if supplied
        if ($barcode !== null) {
            $checkBc = $db->prepare("SELECT id FROM online_products WHERE barcode = :bc AND (:id IS NULL OR id != :id2) AND deleted_at IS NULL LIMIT 1");
            $checkBc->execute([':bc' => $barcode, ':id' => $id, ':id2' => $id]);
            if ($checkBc->fetchColumn()) {
                return ['success' => false, 'error' => "Barcode '{$barcode}' is already in use by another online product."];
            }
        }

        // SEO Title & Description auto-suggestion if left blank
        $seoTitle = trim($data['seo_title'] ?? '');
        $seoDesc = trim($data['seo_description'] ?? '');
        if ($seoTitle === '' || $seoDesc === '') {
            $brandName = '';
            if ($brandId) {
                $bStmt = $db->prepare("SELECT name FROM online_brands WHERE id = :bid");
                $bStmt->execute([':bid' => $brandId]);
                $brandName = (string)$bStmt->fetchColumn();
            }
            $catName = '';
            if ($mainCatId) {
                $cStmt = $db->prepare("SELECT name FROM online_categories WHERE id = :cid");
                $cStmt->execute([':cid' => $mainCatId]);
                $catName = (string)$cStmt->fetchColumn();
            }
            $autoSeo = self::suggestSeo($name, $brandName, $catName, $shortDesc);
            if ($seoTitle === '') $seoTitle = $autoSeo['seo_title'];
            if ($seoDesc === '') $seoDesc = $autoSeo['seo_description'];
        }

        $uId = $userId ?? ($_SESSION['user_id'] ?? 1);

        try {
            $db->beginTransaction();

            if ($id === null) {
                $stmt = $db->prepare("
                    INSERT INTO online_products (
                        name, slug, brand_id, main_category_id, short_description, description,
                        cost_price, selling_price, barcode, expiry_date, seo_title, seo_description,
                        featured_image, status, created_at
                    ) VALUES (
                        :name, :slug, :brand_id, :main_cat, :short_desc, :desc,
                        :cost, :price, :barcode, :expiry, :seo_title, :seo_desc,
                        :feat_img, :status, NOW()
                    )
                ");
                $stmt->execute([
                    ':name'       => $name,
                    ':slug'       => $slug,
                    ':brand_id'   => $brandId,
                    ':main_cat'   => $mainCatId,
                    ':short_desc' => $shortDesc !== '' ? $shortDesc : null,
                    ':desc'       => $description !== '' ? $description : null,
                    ':cost'       => $costPrice,
                    ':price'      => $sellingPrice,
                    ':barcode'    => $barcode,
                    ':expiry'     => $expiryDate !== '' ? $expiryDate : null,
                    ':seo_title'  => $seoTitle,
                    ':seo_desc'   => $seoDesc,
                    ':feat_img'   => $featuredImage !== '' ? $featuredImage : null,
                    ':status'     => $status,
                ]);
                $id = (int)$db->lastInsertId();

                Audit::log('ONLINE_PRODUCT_CREATE', 'online_products', (string)$id, null, [
                    'name' => $name, 'slug' => $slug, 'selling_price' => $sellingPrice, 'status' => $status
                ], $uId);
            } else {
                $stmtOld = $db->prepare("SELECT * FROM online_products WHERE id = :id LIMIT 1");
                $stmtOld->execute([':id' => $id]);
                $old = $stmtOld->fetch(PDO::FETCH_ASSOC);

                $stmt = $db->prepare("
                    UPDATE online_products SET
                        name = :name, slug = :slug, brand_id = :brand_id, main_category_id = :main_cat,
                        short_description = :short_desc, description = :desc, cost_price = :cost,
                        selling_price = :price, barcode = :barcode, expiry_date = :expiry,
                        seo_title = :seo_title, seo_description = :seo_desc, featured_image = :feat_img,
                        status = :status, updated_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name'       => $name,
                    ':slug'       => $slug,
                    ':brand_id'   => $brandId,
                    ':main_cat'   => $mainCatId,
                    ':short_desc' => $shortDesc !== '' ? $shortDesc : null,
                    ':desc'       => $description !== '' ? $description : null,
                    ':cost'       => $costPrice,
                    ':price'      => $sellingPrice,
                    ':barcode'    => $barcode,
                    ':expiry'     => $expiryDate !== '' ? $expiryDate : null,
                    ':seo_title'  => $seoTitle,
                    ':seo_desc'   => $seoDesc,
                    ':feat_img'   => $featuredImage !== '' ? $featuredImage : null,
                    ':status'     => $status,
                    ':id'         => $id,
                ]);

                Audit::log('ONLINE_PRODUCT_UPDATE', 'online_products', (string)$id, $old, [
                    'name' => $name, 'slug' => $slug, 'selling_price' => $sellingPrice, 'status' => $status
                ], $uId);
            }

            // Sync category mappings in online_product_category_mappings
            $db->prepare("DELETE FROM online_product_category_mappings WHERE product_id = :pid")->execute([':pid' => $id]);

            $stmtMap = $db->prepare("INSERT IGNORE INTO online_product_category_mappings (product_id, category_id, is_main) VALUES (:pid, :cid, :is_main)");
            // Main category mapping
            $stmtMap->execute([':pid' => $id, ':cid' => $mainCatId, ':is_main' => 1]);

            // Subcategory mappings
            foreach ($subCatIds as $subId) {
                if ($subId > 0 && $subId !== $mainCatId) {
                    $stmtMap->execute([':pid' => $id, ':cid' => $subId, ':is_main' => 0]);
                }
            }

            // Sync age_ranges in online_product_age_ranges
            if (isset($data['age_ranges']) && is_array($data['age_ranges'])) {
                $db->prepare("DELETE FROM `online_product_age_ranges` WHERE `product_id` = :pid")->execute([':pid' => $id]);
                $stmtAge = $db->prepare("INSERT IGNORE INTO `online_product_age_ranges` (`product_id`, `age_range`) VALUES (:pid, :age)");
                foreach ($data['age_ranges'] as $ageKey) {
                    $ageKey = trim((string)$ageKey);
                    if (array_key_exists($ageKey, self::AGE_RANGES)) {
                        $stmtAge->execute([':pid' => $id, ':age' => $ageKey]);
                    }
                }
            }

            // Multi-image gallery handling if provided
            if (isset($data['gallery_images']) && is_array($data['gallery_images'])) {
                $db->prepare("DELETE FROM online_product_images WHERE product_id = :pid AND variant_id IS NULL")->execute([':pid' => $id]);
                $stmtImg = $db->prepare("INSERT INTO online_product_images (product_id, image_path, sort_order, is_featured, created_at) VALUES (:pid, :path, :sort, :feat, NOW())");
                $sort = 0;
                foreach ($data['gallery_images'] as $img) {
                    $path = trim((string)$img);
                    if ($path !== '') {
                        $isFeat = ($path === $featuredImage) ? 1 : 0;
                        $stmtImg->execute([':pid' => $id, ':path' => $path, ':sort' => $sort++, ':feat' => $isFeat]);
                    }
                }
            }

            $db->commit();
            return ['success' => true, 'id' => $id, 'message' => 'Product saved successfully.'];
        } catch (Throwable $e) {
            $db->rollBack();
            Logger::error("Failed saving online product: " . $e->getMessage(), $e);
            return ['success' => false, 'error' => 'Database error saving product: ' . $e->getMessage()];
        }
    }

    /**
     * Soft delete a product and its variants.
     */
    public static function deleteProduct(int $id, ?int $userId = null): bool
    {
        $db = Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();
            $db->prepare("UPDATE online_products SET deleted_at = NOW() WHERE id = :id")->execute([':id' => $id]);
            $db->prepare("UPDATE online_product_variants SET deleted_at = NOW() WHERE product_id = :pid")->execute([':pid' => $id]);
            $db->commit();
            Audit::log('ONLINE_PRODUCT_DELETE', 'online_products', (string)$id, null, ['deleted' => true], $userId);
            return true;
        } catch (Throwable $e) {
            $db->rollBack();
            return false;
        }
    }

    // =========================================================================
    // 5. VARIANT COMBINATION MATRIX ENGINE
    // =========================================================================

    /**
     * Automatically generate Cartesian combinations matrix from selected attributes and values.
     * Prevents duplicate combinations and generates deterministic hashes & SKUs.
     */
    public static function generateCombinationsMatrix(
        int $productId,
        array $selectedAttributeValuesMatrix,
        float $defaultPrice = 0.0,
        float $defaultCost = 0.0
    ): array {
        if (empty($selectedAttributeValuesMatrix)) {
            return [];
        }

        $db = Database::getInstance()->getConnection();

        // 1. Fetch existing combinations for this product to prevent duplicates
        $stmtExisting = $db->prepare("
            SELECT combination_hash, sku 
            FROM online_product_variants 
            WHERE (product_id = :pid OR online_product_id = :pid2) AND deleted_at IS NULL
        ");
        $stmtExisting->execute([':pid' => $productId, ':pid2' => $productId]);
        $existingHashes = array_fill_keys(array_column($stmtExisting->fetchAll(PDO::FETCH_ASSOC), 'combination_hash'), true);

        // 2. Fetch value details and attribute names for clear labels
        $allValIds = [];
        foreach ($selectedAttributeValuesMatrix as $attrId => $valIds) {
            foreach ($valIds as $vid) {
                $allValIds[] = (int)$vid;
            }
        }
        $allValIds = array_unique($allValIds);

        if (empty($allValIds)) {
            return [];
        }

        $inClause = implode(',', $allValIds);
        $sqlVals = "SELECT v.id AS val_id, v.value, v.color_code, a.id AS attr_id, a.name AS attr_name, a.slug AS attr_slug
                    FROM online_attribute_values v
                    JOIN online_attributes a ON v.attribute_id = a.id
                    WHERE v.id IN ({$inClause})
                    ORDER BY a.sort_order ASC, v.sort_order ASC";
        $valRows = $db->query($sqlVals)->fetchAll(PDO::FETCH_ASSOC);

        $valDetailsMap = [];
        foreach ($valRows as $r) {
            $valDetailsMap[$r['val_id']] = $r;
        }

        // 3. Build array of option lists for Cartesian product
        $arraysToCombine = [];
        foreach ($selectedAttributeValuesMatrix as $attrId => $valIds) {
            $currentAttrVals = [];
            foreach ($valIds as $vid) {
                if (isset($valDetailsMap[$vid])) {
                    $currentAttrVals[] = $valDetailsMap[$vid];
                }
            }
            if (!empty($currentAttrVals)) {
                $arraysToCombine[] = $currentAttrVals;
            }
        }

        if (empty($arraysToCombine)) {
            return [];
        }

        // 4. Calculate Cartesian Product
        $cartesian = self::cartesianProduct($arraysToCombine);

        // 5. Generate combination items
        $results = [];
        $seq = count($existingHashes) + 1;

        foreach ($cartesian as $combo) {
            $sortedValIds = array_map(fn($item) => (int)$item['val_id'], $combo);
            sort($sortedValIds, SORT_NUMERIC);
            $comboHash = md5(implode(',', $sortedValIds));

            $isAlreadyExisting = isset($existingHashes[$comboHash]);

            // Human readable label: "Color: Pink | Size: 0-3M"
            $labelParts = [];
            $skuParts = ["KK-P{$productId}"];
            foreach ($combo as $item) {
                $labelParts[] = $item['attr_name'] . ': ' . $item['value'];
                $skuSlug = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', substr($item['value'], 0, 4)));
                $skuParts[] = $skuSlug;
            }
            $summaryLabel = implode(' | ', $labelParts);
            $suggestedSku = implode('-', $skuParts);

            $results[] = [
                'combination_hash'  => $comboHash,
                'attribute_summary' => $summaryLabel,
                'suggested_sku'     => $suggestedSku,
                'selling_price'     => $defaultPrice,
                'cost_price'        => $defaultCost,
                'is_already_exists' => $isAlreadyExisting,
                'attribute_values'  => $combo,
            ];
        }

        return $results;
    }

    /**
     * Save / Persist a single variant combination.
     */
    public static function saveVariant(int $productId, array $data, ?int $userId = null): array
    {
        $db = Database::getInstance()->getConnection();
        $id = !empty($data['id']) ? (int)$data['id'] : null;
        $sku = trim($data['sku'] ?? '');
        $barcode = !empty($data['barcode']) ? trim($data['barcode']) : null;
        $costPrice = isset($data['cost_price']) ? max(0.0, (float)$data['cost_price']) : 0.00;
        $sellingPrice = isset($data['selling_price']) ? max(0.0, (float)$data['selling_price']) : 0.00;
        $compareAtPrice = !empty($data['compare_at_price']) ? max(0.0, (float)$data['compare_at_price']) : null;
        $summary = trim($data['attribute_summary'] ?? '');
        $comboHash = trim($data['combination_hash'] ?? '');
        $isEnabled = isset($data['is_enabled']) ? ((int)$data['is_enabled'] ? 1 : 0) : 1;
        $attributeValueIds = !empty($data['attribute_value_ids']) && is_array($data['attribute_value_ids']) ? array_map('intval', $data['attribute_value_ids']) : [];

        if ($sku === '') {
            return ['success' => false, 'error' => 'Variant SKU is required.'];
        }
        if ($summary === '') {
            return ['success' => false, 'error' => 'Variant attribute summary is required.'];
        }

        // Validate SKU uniqueness
        $checkSku = $db->prepare("SELECT id FROM online_product_variants WHERE LOWER(sku) = LOWER(:sku) AND (:id IS NULL OR id != :id2) AND deleted_at IS NULL LIMIT 1");
        $checkSku->execute([':sku' => $sku, ':id' => $id, ':id2' => $id]);
        if ($checkSku->fetchColumn()) {
            return ['success' => false, 'error' => "SKU '{$sku}' is already in use by another variant."];
        }

        // Validate Barcode uniqueness if supplied
        if ($barcode !== null) {
            $checkBc = $db->prepare("SELECT id FROM online_product_variants WHERE barcode = :bc AND (:id IS NULL OR id != :id2) AND deleted_at IS NULL LIMIT 1");
            $checkBc->execute([':bc' => $barcode, ':id' => $id, ':id2' => $id]);
            if ($checkBc->fetchColumn()) {
                return ['success' => false, 'error' => "Barcode '{$barcode}' is already in use by another variant."];
            }
        }

        // Prevent duplicate combination hash for same product
        if ($comboHash !== '') {
            $checkCombo = $db->prepare("SELECT id FROM online_product_variants WHERE (product_id = :pid OR online_product_id = :pid2) AND combination_hash = :hash AND (:id IS NULL OR id != :id2) AND deleted_at IS NULL LIMIT 1");
            $checkCombo->execute([':pid' => $productId, ':pid2' => $productId, ':hash' => $comboHash, ':id' => $id, ':id2' => $id]);
            if ($checkCombo->fetchColumn()) {
                return ['success' => false, 'error' => "This attribute combination already exists for this product."];
            }
        }

        $uId = $userId ?? ($_SESSION['user_id'] ?? 1);

        try {
            $db->beginTransaction();

            if ($id === null) {
                $stmt = $db->prepare("
                    INSERT INTO online_product_variants (
                        online_product_id, product_id, sku, variant_title, barcode, price, cost_price, selling_price, compare_at_price,
                        attribute_summary, combination_hash, is_enabled, created_at
                    ) VALUES (
                        :online_pid, :pid, :sku, :title, :bc, :price_leg, :cost, :price, :compare,
                        :summary, :hash, :enabled, NOW()
                    )
                ");
                $stmt->execute([
                    ':online_pid' => $productId,
                    ':pid'        => $productId,
                    ':sku'        => $sku,
                    ':title'      => $summary,
                    ':bc'         => $barcode,
                    ':price_leg'  => $sellingPrice,
                    ':cost'       => $costPrice,
                    ':price'      => $sellingPrice,
                    ':compare'    => $compareAtPrice,
                    ':summary'    => $summary,
                    ':hash'       => $comboHash !== '' ? $comboHash : null,
                    ':enabled'    => $isEnabled,
                ]);
                $id = (int)$db->lastInsertId();

                Audit::log('ONLINE_VARIANT_CREATE', 'online_product_variants', (string)$id, null, [
                    'product_id' => $productId, 'sku' => $sku, 'selling_price' => $sellingPrice, 'summary' => $summary
                ], $uId);
            } else {
                $stmtOld = $db->prepare("SELECT * FROM online_product_variants WHERE id = :id LIMIT 1");
                $stmtOld->execute([':id' => $id]);
                $old = $stmtOld->fetch(PDO::FETCH_ASSOC);

                $stmt = $db->prepare("
                    UPDATE online_product_variants SET
                        sku = :sku, variant_title = :title, barcode = :bc, price = :price_leg, cost_price = :cost, selling_price = :price,
                        compare_at_price = :compare, attribute_summary = :summary,
                        combination_hash = :hash, is_enabled = :enabled, updated_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':sku'       => $sku,
                    ':title'     => $summary,
                    ':bc'        => $barcode,
                    ':price_leg' => $sellingPrice,
                    ':cost'      => $costPrice,
                    ':price'     => $sellingPrice,
                    ':compare'   => $compareAtPrice,
                    ':summary'   => $summary,
                    ':hash'      => $comboHash !== '' ? $comboHash : null,
                    ':enabled'   => $isEnabled,
                    ':id'        => $id,
                ]);

                Audit::log('ONLINE_VARIANT_UPDATE', 'online_product_variants', (string)$id, $old, [
                    'product_id' => $productId, 'sku' => $sku, 'selling_price' => $sellingPrice, 'summary' => $summary
                ], $uId);
            }

            // Map attribute values in online_variant_attribute_values
            if (!empty($attributeValueIds)) {
                $db->prepare("DELETE FROM online_variant_attribute_values WHERE variant_id = :vid")->execute([':vid' => $id]);
                $stmtAttrMap = $db->prepare("
                    INSERT IGNORE INTO online_variant_attribute_values (variant_id, attribute_id, attribute_value_id)
                    SELECT :vid, attribute_id, id FROM online_attribute_values WHERE id = :valid
                ");
                foreach ($attributeValueIds as $valid) {
                    $stmtAttrMap->execute([':vid' => $id, ':valid' => $valid]);
                }
            }

            $db->commit();
            return ['success' => true, 'id' => $id, 'message' => 'Variant saved successfully.'];
        } catch (Throwable $e) {
            $db->rollBack();
            Logger::error("Failed saving variant: " . $e->getMessage(), $e);
            return ['success' => false, 'error' => 'Database error saving variant: ' . $e->getMessage()];
        }
    }

    /**
     * Toggle variant enabled / disabled status.
     */
    public static function toggleVariantStatus(int $variantId, bool $isEnabled, ?int $userId = null): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE online_product_variants SET is_enabled = :en, updated_at = NOW() WHERE id = :id");
        $success = $stmt->execute([':en' => $isEnabled ? 1 : 0, ':id' => $variantId]);
        if ($success) {
            Audit::log('ONLINE_VARIANT_TOGGLE', 'online_product_variants', (string)$variantId, null, ['is_enabled' => $isEnabled ? 1 : 0], $userId);
        }
        return (bool)$success;
    }

    /**
     * Soft delete a variant.
     */
    public static function deleteVariant(int $variantId, ?int $userId = null): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE online_product_variants SET deleted_at = NOW() WHERE id = :id");
        $success = $stmt->execute([':id' => $variantId]);
        if ($success) {
            Audit::log('ONLINE_VARIANT_DELETE', 'online_product_variants', (string)$variantId, null, ['deleted' => true], $userId);
        }
        return (bool)$success;
    }

    // =========================================================================
    // 6. HELPER UTILITIES
    // =========================================================================

    /**
     * Clean URL slug generator.
     */
    public static function generateSlug(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9\-]/', '-', $text);
        $text = preg_replace('/-+/', '-', $text);
        return trim($text, '-');
    }

    /**
     * Cartesian Product of multiple arrays.
     */
    private static function cartesianProduct(array $arrays): array
    {
        $result = [[]];
        foreach ($arrays as $key => $values) {
            $append = [];
            foreach ($result as $product) {
                foreach ($values as $item) {
                    $product[$key] = $item;
                    $append[] = $product;
                }
            }
            $result = $append;
        }
        return $result;
    }
}
