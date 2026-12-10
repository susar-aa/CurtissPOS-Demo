<?php
/**
 * Curtiss POS - Online Storefront CMS, Public Catalog & SEO Service
 * Stage 10: Public E-Commerce Storefront, CMS/SEO, Verified Reviews & WhatsApp Foundation
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/OnlineContext.php';

class OnlineStorefront
{
    // -------------------------------------------------------------------------
    // 1. HOMEPAGE SECTIONS & BANNERS (CMS)
    // -------------------------------------------------------------------------

    public static function getHomepageSections(bool $visibleOnly = true): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT `id`, `section_key`, `title`, `subtitle`, `section_type`, `sort_order`, `is_visible`, `max_items`, `config_json`, `updated_at`
                FROM `online_homepage_sections`";
        if ($visibleOnly) {
            $sql .= " WHERE `is_visible` = 1";
        }
        $sql .= " ORDER BY `sort_order` ASC, `id` ASC";
        return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function saveHomepageSection(array $data, string $actor = 'Staff'): array
    {
        $db = Database::getInstance()->getConnection();
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Section ID is required.'];
        }

        $stmt = $db->prepare("SELECT * FROM `online_homepage_sections` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            return ['success' => false, 'message' => 'Homepage section not found.'];
        }

        $title = trim((string)($data['title'] ?? $existing['title']));
        if ($title === '') {
            return ['success' => false, 'message' => 'Section title cannot be empty.'];
        }

        $subtitle = trim((string)($data['subtitle'] ?? ($existing['subtitle'] ?? '')));
        $sortOrder = isset($data['sort_order']) ? (int)$data['sort_order'] : (int)$existing['sort_order'];
        $isVisible = isset($data['is_visible']) ? ((int)$data['is_visible'] ? 1 : 0) : (int)$existing['is_visible'];
        $maxItems = isset($data['max_items']) ? max(1, min(24, (int)$data['max_items'])) : (int)$existing['max_items'];
        $configJson = isset($data['config_json']) ? (string)$data['config_json'] : $existing['config_json'];

        $upd = $db->prepare("
            UPDATE `online_homepage_sections`
            SET `title` = :title, `subtitle` = :sub, `sort_order` = :sort,
                `is_visible` = :vis, `max_items` = :max, `config_json` = :cfg, `updated_at` = NOW()
            WHERE `id` = :id
        ");
        $upd->execute([
            ':title' => $title,
            ':sub'   => $subtitle ?: null,
            ':sort'  => $sortOrder,
            ':vis'   => $isVisible,
            ':max'   => $maxItems,
            ':cfg'   => $configJson ?: null,
            ':id'    => $id,
        ]);

        Audit::log('ONLINE_HOMEPAGE_SECTION_UPDATED', 'OnlineHomepageSection', $id, $existing, [
            'title'      => $title,
            'sort_order' => $sortOrder,
            'is_visible' => $isVisible,
            'max_items'  => $maxItems,
            'actor'      => $actor,
        ]);

        return ['success' => true, 'message' => "Section '{$title}' updated."];
    }

    public static function getBanners(bool $activeOnly = true, ?string $position = null): array
    {
        $db = Database::getInstance()->getConnection();
        $where = ["`deleted_at` IS NULL"];
        $params = [];

        if ($activeOnly) {
            $where[] = "`is_active` = 1";
            $where[] = "(`starts_at` IS NULL OR `starts_at` <= NOW())";
            $where[] = "(`ends_at` IS NULL OR `ends_at` >= NOW())";
        }
        if ($position !== null && $position !== '') {
            $where[] = "`position` = :pos";
            $params[':pos'] = $position;
        }

        $sql = "SELECT `id`, `title`, `subtitle`, `badge_text`, `image_path`, `mobile_image_path`, `cta_label`, `cta_url`, `position`, `sort_order`, `is_active`, `starts_at`, `ends_at`
                FROM `online_banners`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY `sort_order` ASC, `id` DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function saveBanner(array $data, string $actor = 'Staff'): array
    {
        $db = Database::getInstance()->getConnection();
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            return ['success' => false, 'message' => 'Banner title is required.'];
        }

        $position = in_array($data['position'] ?? '', ['hero', 'promo_strip', 'mid_banner'], true)
            ? $data['position']
            : 'hero';

        $fields = [
            ':title'   => $title,
            ':sub'     => trim((string)($data['subtitle'] ?? '')) ?: null,
            ':badge'   => trim((string)($data['badge_text'] ?? '')) ?: null,
            ':img'     => trim((string)($data['image_path'] ?? '')) ?: null,
            ':mimg'    => trim((string)($data['mobile_image_path'] ?? '')) ?: null,
            ':ctal'    => trim((string)($data['cta_label'] ?? '')) ?: null,
            ':ctau'    => trim((string)($data['cta_url'] ?? '')) ?: null,
            ':pos'     => $position,
            ':sort'    => (int)($data['sort_order'] ?? 0),
            ':active'  => !empty($data['is_active']) ? 1 : 0,
        ];

        if ($id > 0) {
            $oldStmt = $db->prepare("SELECT * FROM `online_banners` WHERE `id` = :id AND `deleted_at` IS NULL LIMIT 1");
            $oldStmt->execute([':id' => $id]);
            $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
            if (!$old) {
                return ['success' => false, 'message' => 'Banner not found.'];
            }

            $fields[':id'] = $id;
            $db->prepare("
                UPDATE `online_banners`
                SET `title` = :title, `subtitle` = :sub, `badge_text` = :badge,
                    `image_path` = COALESCE(:img, `image_path`),
                    `mobile_image_path` = COALESCE(:mimg, `mobile_image_path`),
                    `cta_label` = :ctal, `cta_url` = :ctau, `position` = :pos,
                    `sort_order` = :sort, `is_active` = :active, `updated_at` = NOW()
                WHERE `id` = :id
            ")->execute($fields);

            Audit::log('ONLINE_BANNER_UPDATED', 'OnlineBanner', $id, $old, ['title' => $title, 'position' => $position, 'actor' => $actor]);
            return ['success' => true, 'banner_id' => $id, 'message' => 'Banner updated successfully.'];
        }

        $db->prepare("
            INSERT INTO `online_banners` (
                `title`, `subtitle`, `badge_text`, `image_path`, `mobile_image_path`,
                `cta_label`, `cta_url`, `position`, `sort_order`, `is_active`, `created_at`
            ) VALUES (
                :title, :sub, :badge, :img, :mimg,
                :ctal, :ctau, :pos, :sort, :active, NOW()
            )
        ")->execute($fields);
        $newId = (int)$db->lastInsertId();

        Audit::log('ONLINE_BANNER_CREATED', 'OnlineBanner', $newId, null, ['title' => $title, 'position' => $position, 'actor' => $actor]);
        return ['success' => true, 'banner_id' => $newId, 'message' => 'Banner created successfully.'];
    }

    public static function deleteBanner(int $id, string $actor = 'Staff'): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE `online_banners` SET `deleted_at` = NOW(), `is_active` = 0 WHERE `id` = :id AND `deleted_at` IS NULL");
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() > 0) {
            Audit::log('ONLINE_BANNER_DELETED', 'OnlineBanner', $id, null, ['deleted_at' => date('Y-m-d H:i:s'), 'actor' => $actor]);
            return true;
        }
        return false;
    }

    // -------------------------------------------------------------------------
    // 2. PUBLIC STOREFRONT CATALOG & PRODUCT QUERIES (ACTIVE PRODUCTS ONLY)
    // -------------------------------------------------------------------------

    public static function getPublicCategories(): array
    {
        $db = Database::getInstance()->getConnection();
        return $db->query("
            SELECT `id`, `parent_id`, `name`, `slug`, `image_path`, `is_featured`, `sort_order`
            FROM `online_categories`
            WHERE `status` = 'active' AND `deleted_at` IS NULL
            ORDER BY `sort_order` ASC, `name` ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getPublicBrands(): array
    {
        $db = Database::getInstance()->getConnection();
        return $db->query("
            SELECT `id`, `name`, `slug`, `logo_path`, `description`
            FROM `online_brands`
            WHERE `status` = 'active' AND `deleted_at` IS NULL
            ORDER BY `name` ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Public Product Listing with search, category/subcategory, brand, price, stock & pagination.
     * STRICT ISOLATION: Only returns `status = 'active'` and `deleted_at IS NULL`.
     * Never exposes draft or inactive products.
     */
    public static function getPublicProducts(array $filters = [], int $page = 1, int $limit = 16): array
    {
        $db = Database::getInstance()->getConnection();
        $where = ["p.`status` = 'active'", "p.`deleted_at` IS NULL"];
        $params = [];
        $joins = "";

        if (!empty($filters['search'])) {
            $term = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(p.`name` LIKE :s1 OR p.`short_description` LIKE :s2 OR b.`name` LIKE :s3 OR c.`name` LIKE :s4)";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }

        if (!empty($filters['category_id'])) {
            $cid = (int)$filters['category_id'];
            $joins .= " LEFT JOIN `online_product_category_mappings` pcm ON pcm.`product_id` = p.`id` AND pcm.`category_id` = :cat_join_id";
            $where[] = "(p.`main_category_id` = :cat_main_id OR pcm.`category_id` IS NOT NULL)";
            $params[':cat_join_id'] = $cid;
            $params[':cat_main_id'] = $cid;
        } elseif (!empty($filters['category_slug'])) {
            $cStmt = $db->prepare("SELECT `id` FROM `online_categories` WHERE `slug` = :slug AND `status` = 'active' AND `deleted_at` IS NULL LIMIT 1");
            $cStmt->execute([':slug' => trim((string)$filters['category_slug'])]);
            $cid = (int)$cStmt->fetchColumn();
            if ($cid > 0) {
                $joins .= " LEFT JOIN `online_product_category_mappings` pcm ON pcm.`product_id` = p.`id` AND pcm.`category_id` = :cat_join_id";
                $where[] = "(p.`main_category_id` = :cat_main_id OR pcm.`category_id` IS NOT NULL)";
                $params[':cat_join_id'] = $cid;
                $params[':cat_main_id'] = $cid;
            } else {
                $where[] = "1 = 0";
            }
        }

        if (!empty($filters['brand_id'])) {
            $where[] = "p.`brand_id` = :brand_id";
            $params[':brand_id'] = (int)$filters['brand_id'];
        } elseif (!empty($filters['brand_slug'])) {
            $where[] = "b.`slug` = :brand_slug";
            $params[':brand_slug'] = trim((string)$filters['brand_slug']);
        }

        if (!empty($filters['age_range'])) {
            $joins .= " INNER JOIN `online_product_age_ranges` opar ON opar.`product_id` = p.`id` AND opar.`age_range` = :age_range";
            $params[':age_range'] = trim((string)$filters['age_range']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $where[] = "p.`selling_price` >= :min_p";
            $params[':min_p'] = (float)$filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $where[] = "p.`selling_price` <= :max_p";
            $params[':max_p'] = (float)$filters['max_price'];
        }

        if (!empty($filters['is_featured'])) {
            $where[] = "p.`is_featured` = 1";
        }
        if (!empty($filters['is_bestseller'])) {
            $where[] = "p.`is_bestseller` = 1";
        }
        if (!empty($filters['is_new_arrival'])) {
            $where[] = "p.`is_new_arrival` = 1";
        }

        $whereSql = implode(' AND ', $where);
        $havingSql = !empty($filters['in_stock_only']) ? "HAVING `available_stock` > 0" : "";

        // Count query
        $countSql = "
            SELECT COUNT(*) FROM (
                SELECT p.`id`, COALESCE(SUM(GREATEST(0, inv.`quantity` - inv.`reserved_quantity`)), 0) AS `available_stock`
                FROM `online_products` p
                LEFT JOIN `online_brands` b ON p.`brand_id` = b.`id`
                LEFT JOIN `online_categories` c ON p.`main_category_id` = c.`id`
                {$joins}
                LEFT JOIN `online_inventory` inv ON inv.`online_product_id` = p.`id`
                WHERE {$whereSql}
                GROUP BY p.`id`
                {$havingSql}
            ) sub
        ";
        $cStmt = $db->prepare($countSql);
        $cStmt->execute($params);
        $total = (int)$cStmt->fetchColumn();

        $sort = $filters['sort'] ?? 'newest';
        $orderBy = match ($sort) {
            'price_asc'   => "p.`selling_price` ASC, p.`id` DESC",
            'price_desc'  => "p.`selling_price` DESC, p.`id` DESC",
            'bestsellers' => "p.`is_bestseller` DESC, p.`id` DESC",
            'featured'    => "p.`is_featured` DESC, p.`id` DESC",
            default       => "p.`id` DESC",
        };

        $limit = max(1, min(100, $limit));
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;

        $sql = "
            SELECT
                p.`id`, p.`name`, p.`slug`, p.`short_description`, p.`selling_price`,
                p.`featured_image`, p.`is_featured`, p.`is_bestseller`, p.`is_new_arrival`,
                b.`name` AS `brand_name`, b.`slug` AS `brand_slug`,
                c.`name` AS `category_name`, c.`slug` AS `category_slug`,
                COALESCE(SUM(GREATEST(0, inv.`quantity` - inv.`reserved_quantity`)), 0) AS `available_stock`,
                COUNT(DISTINCT CASE WHEN v.`is_enabled` = 1 AND v.`deleted_at` IS NULL THEN v.`id` END) AS `variant_count`,
                MAX(CASE WHEN v.`is_enabled` = 1 AND v.`deleted_at` IS NULL THEN v.`compare_at_price` ELSE NULL END) AS `compare_at_price`,
                COALESCE(rev.`avg_rating`, 0) AS `avg_rating`,
                COALESCE(rev.`review_count`, 0) AS `review_count`
            FROM `online_products` p
            LEFT JOIN `online_brands` b ON p.`brand_id` = b.`id`
            LEFT JOIN `online_categories` c ON p.`main_category_id` = c.`id`
            {$joins}
            LEFT JOIN `online_inventory` inv ON inv.`online_product_id` = p.`id`
            LEFT JOIN `online_product_variants` v ON v.`product_id` = p.`id`
            LEFT JOIN (
                SELECT `online_product_id`, ROUND(AVG(`rating`), 1) AS `avg_rating`, COUNT(*) AS `review_count`
                FROM `online_product_reviews`
                WHERE `moderation_status` = 'approved' AND `deleted_at` IS NULL
                GROUP BY `online_product_id`
            ) rev ON rev.`online_product_id` = p.`id`
            WHERE {$whereSql}
            GROUP BY p.`id`, p.`name`, p.`slug`, p.`short_description`, p.`selling_price`,
                     p.`featured_image`, p.`is_featured`, p.`is_bestseller`, p.`is_new_arrival`,
                     b.`name`, b.`slug`, c.`name`, c.`slug`, rev.`avg_rating`, rev.`review_count`
            {$havingSql}
            ORDER BY {$orderBy}
            LIMIT {$limit} OFFSET {$offset}
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'products' => $products,
            'total'    => $total,
            'page'     => $page,
            'limit'    => $limit,
            'pages'    => (int)ceil($total / $limit),
        ];
    }

    /**
     * Live search autocomplete suggestions (active products & categories only)
     */
    public static function getSearchSuggestions(string $query, int $limit = 6): array
    {
        $q = trim($query);
        if (mb_strlen($q) < 2) {
            return ['products' => [], 'categories' => []];
        }

        $db = Database::getInstance()->getConnection();
        $term = '%' . $q . '%';
        $limit = max(1, min(12, $limit));

        $pStmt = $db->prepare("
            SELECT p.`id`, p.`name`, p.`slug`, p.`selling_price`, p.`featured_image`, b.`name` AS `brand_name`
            FROM `online_products` p
            LEFT JOIN `online_brands` b ON b.`id` = p.`brand_id`
            WHERE p.`status` = 'active' AND p.`deleted_at` IS NULL
              AND (p.`name` LIKE :q1 OR b.`name` LIKE :q2 OR p.`barcode` LIKE :q3)
            ORDER BY p.`is_bestseller` DESC, p.`id` DESC
            LIMIT {$limit}
        ");
        $pStmt->execute([':q1' => $term, ':q2' => $term, ':q3' => $term]);

        $cStmt = $db->prepare("
            SELECT `id`, `name`, `slug`
            FROM `online_categories`
            WHERE `status` = 'active' AND `deleted_at` IS NULL AND `name` LIKE :cq
            ORDER BY `sort_order` ASC
            LIMIT 4
        ");
        $cStmt->execute([':cq' => $term]);

        return [
            'products'   => $pStmt->fetchAll(PDO::FETCH_ASSOC),
            'categories' => $cStmt->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    /**
     * Fetch single active product for storefront Product Detail Page.
     * Draft or inactive products return null (404).
     */
    public static function getPublicProduct(string $slugOrId): ?array
    {
        $db = Database::getInstance()->getConnection();
        $isNumeric = ctype_digit($slugOrId);

        $sql = "
            SELECT p.`id`, p.`name`, p.`slug`, p.`brand_id`, p.`main_category_id`,
                   p.`short_description`, p.`description`, p.`selling_price`, p.`barcode`,
                   p.`expiry_date`, p.`seo_title`, p.`seo_description`, p.`featured_image`,
                   p.`is_featured`, p.`is_bestseller`, p.`is_new_arrival`, p.`status`,
                   b.`name` AS `brand_name`, b.`slug` AS `brand_slug`,
                   c.`name` AS `category_name`, c.`slug` AS `category_slug`
            FROM `online_products` p
            LEFT JOIN `online_brands` b ON p.`brand_id` = b.`id`
            LEFT JOIN `online_categories` c ON p.`main_category_id` = c.`id`
            WHERE " . ($isNumeric ? "p.`id` = :ident" : "p.`slug` = :ident") . "
              AND p.`status` = 'active'
              AND p.`deleted_at` IS NULL
            LIMIT 1
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute([':ident' => $isNumeric ? (int)$slugOrId : trim($slugOrId)]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            return null;
        }

        $pid = (int)$product['id'];

        // Gallery images (main + variant images)
        $imgStmt = $db->prepare("
            SELECT `id`, `variant_id`, `image_path`, `sort_order`, `is_featured`
            FROM `online_product_images`
            WHERE `product_id` = :pid
            ORDER BY `is_featured` DESC, `sort_order` ASC, `id` ASC
        ");
        $imgStmt->execute([':pid' => $pid]);
        $product['images'] = $imgStmt->fetchAll(PDO::FETCH_ASSOC);

        // Simple product stock (variant_id IS NULL)
        $simpleStockStmt = $db->prepare("
            SELECT COALESCE(SUM(GREATEST(0, `quantity` - `reserved_quantity`)), 0)
            FROM `online_inventory`
            WHERE `online_product_id` = :pid AND `online_variant_id` IS NULL
        ");
        $simpleStockStmt->execute([':pid' => $pid]);
        $product['simple_available_stock'] = (float)$simpleStockStmt->fetchColumn();

        // Enabled variants with per-variant live available stock
        $varStmt = $db->prepare("
            SELECT v.`id`, v.`sku`, v.`barcode`, v.`selling_price`, v.`compare_at_price`,
                   v.`attribute_summary`, v.`is_enabled`,
                   COALESCE(SUM(GREATEST(0, inv.`quantity` - inv.`reserved_quantity`)), 0) AS `available_stock`
            FROM `online_product_variants` v
            LEFT JOIN `online_inventory` inv ON inv.`online_variant_id` = v.`id`
            WHERE v.`product_id` = :pid AND v.`is_enabled` = 1 AND v.`deleted_at` IS NULL
            GROUP BY v.`id`, v.`sku`, v.`barcode`, v.`selling_price`, v.`compare_at_price`, v.`attribute_summary`, v.`is_enabled`
            ORDER BY v.`id` ASC
        ");
        $varStmt->execute([':pid' => $pid]);
        $variants = $varStmt->fetchAll(PDO::FETCH_ASSOC);

        // Total stock across product + variants
        $totalStock = $product['simple_available_stock'];
        foreach ($variants as $v) {
            $totalStock += (float)$v['available_stock'];
        }
        $product['variants'] = $variants;
        $product['total_available_stock'] = $totalStock;

        return $product;
    }

    /**
     * Build populated homepage sections for Website/index.php
     */
    public static function getPopulatedHomepage(): array
    {
        $sections = self::getHomepageSections(true);
        $banners = self::getBanners(true);
        $categories = self::getPublicCategories();
        $brands = self::getPublicBrands();

        $populated = [];
        foreach ($sections as $sec) {
            $limit = max(1, (int)$sec['max_items']);
            $type = $sec['section_type'];
            $items = [];

            if ($type === 'banners') {
                $items = array_slice($banners, 0, $limit);
            } elseif ($type === 'categories') {
                $items = array_slice($categories, 0, $limit);
            } elseif ($type === 'brands') {
                $items = array_slice($brands, 0, $limit);
            } elseif ($type === 'best_sellers') {
                $items = self::getPublicProducts(['is_bestseller' => 1, 'sort' => 'bestsellers'], 1, $limit)['products'];
                if (empty($items)) {
                    $items = self::getPublicProducts(['sort' => 'bestsellers'], 1, $limit)['products'];
                }
            } elseif ($type === 'new_arrivals') {
                $items = self::getPublicProducts(['is_new_arrival' => 1, 'sort' => 'newest'], 1, $limit)['products'];
                if (empty($items)) {
                    $items = self::getPublicProducts(['sort' => 'newest'], 1, $limit)['products'];
                }
            } elseif ($type === 'featured_products') {
                $items = self::getPublicProducts(['is_featured' => 1, 'sort' => 'featured'], 1, $limit)['products'];
                if (empty($items)) {
                    $items = self::getPublicProducts(['sort' => 'featured'], 1, $limit)['products'];
                }
            } elseif ($type === 'special_offers' || $type === 'recommended_products' || $type === 'custom') {
                $items = self::getPublicProducts(['sort' => 'newest'], 1, $limit)['products'];
            } elseif ($type === 'mother_care' || $type === 'baby_care') {
                $term = ($type === 'mother_care') ? 'mother' : 'baby';
                $items = self::getPublicProducts(['search' => $term], 1, $limit)['products'];
            }

            $sec['items'] = $items;
            $populated[] = $sec;
        }

        return $populated;
    }

    // -------------------------------------------------------------------------
    // 3. SEO SETTINGS & XML SITEMAP GENERATION
    // -------------------------------------------------------------------------

    public static function getSeoDefaults(): array
    {
        $s = OnlineContext::getAllSettings();
        return [
            'seo_default_title'       => $s['seo_default_title'] ?? 'CurtissPOS — Computer & Tech Online Store',
            'seo_default_description' => $s['seo_default_description'] ?? 'Shop genuine computers, laptops, components, and accessories online in Sri Lanka.',
            'seo_robots_directive'    => $s['seo_robots_directive'] ?? 'index, follow',
            'store_domain'            => $s['store_domain'] ?? 'demo.trycurtiss.com',
        ];
    }

    public static function saveSeoSettings(array $data, string $actor = 'Staff'): array
    {
        $allowed = ['seo_default_title', 'seo_default_description', 'seo_robots_directive'];
        foreach ($allowed as $key) {
            if (isset($data[$key])) {
                OnlineContext::setSetting($key, trim((string)$data[$key]));
            }
        }
        Audit::log('ONLINE_SEO_SETTINGS_UPDATED', 'OnlineSettings', 0, null, [
            'updated_keys' => array_keys(array_intersect_key($data, array_flip($allowed))),
            'actor'        => $actor,
        ]);
        return ['success' => true, 'message' => 'SEO default settings saved.'];
    }

    /**
     * Build canonical URL list for sitemap.php (active products/categories/brands only)
     */
    public static function buildSitemapUrls(string $baseUrl): array
    {
        $base = rtrim($baseUrl, '/');
        $db = Database::getInstance()->getConnection();
        $urls = [
            ['loc' => $base . '/index.php', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => $base . '/shop.php',  'changefreq' => 'daily', 'priority' => '0.9'],
        ];

        $cats = $db->query("SELECT `slug`, `updated_at`, `created_at` FROM `online_categories` WHERE `status` = 'active' AND `deleted_at` IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cats as $c) {
            $urls[] = [
                'loc'        => $base . '/shop.php?category=' . rawurlencode($c['slug']),
                'lastmod'    => date('Y-m-d', strtotime($c['updated_at'] ?: $c['created_at'])),
                'changefreq' => 'weekly',
                'priority'   => '0.8',
            ];
        }

        $brands = $db->query("SELECT `slug`, `updated_at`, `created_at` FROM `online_brands` WHERE `status` = 'active' AND `deleted_at` IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($brands as $b) {
            $urls[] = [
                'loc'        => $base . '/shop.php?brand=' . rawurlencode($b['slug']),
                'lastmod'    => date('Y-m-d', strtotime($b['updated_at'] ?: $b['created_at'])),
                'changefreq' => 'weekly',
                'priority'   => '0.7',
            ];
        }

        $prods = $db->query("SELECT `slug`, `updated_at`, `created_at` FROM `online_products` WHERE `status` = 'active' AND `deleted_at` IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($prods as $p) {
            $urls[] = [
                'loc'        => $base . '/product.php?slug=' . rawurlencode($p['slug']),
                'lastmod'    => date('Y-m-d', strtotime($p['updated_at'] ?: $p['created_at'])),
                'changefreq' => 'daily',
                'priority'   => '0.8',
            ];
        }

        return $urls;
    }

    public static function renderSitemapXml(string $baseUrl): string
    {
        $urls = self::buildSitemapUrls($baseUrl);
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $xml .= "    <lastmod>" . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
            }
            $xml .= "    <changefreq>" . htmlspecialchars($u['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</changefreq>\n";
            $xml .= "    <priority>" . htmlspecialchars($u['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";
        return $xml;
    }
}
