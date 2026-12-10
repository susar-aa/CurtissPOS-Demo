<?php
/**
 * Curtiss POS - Public E-Commerce Storefront Shop & Catalog Listing
 * Stage 10: Product Search, Category/Brand Filtering & Server-Side Pagination
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/../POS/core/OnlineStorefront.php';
require_once __DIR__ . '/../POS/core/OnlineCatalog.php';

$ageRanges = OnlineCatalog::AGE_RANGES;
$filters = [
    'search'        => trim((string)($_GET['q'] ?? '')),
    'category_slug' => trim((string)($_GET['category'] ?? '')),
    'brand_slug'    => trim((string)($_GET['brand'] ?? '')),
    'age_range'     => trim((string)($_GET['age'] ?? '')),
    'min_price'     => $_GET['min_price'] ?? '',
    'max_price'     => $_GET['max_price'] ?? '',
    'in_stock_only' => !empty($_GET['in_stock']),
    'sort'          => trim((string)($_GET['sort'] ?? 'newest')),
];
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 16;

$catalog = OnlineStorefront::getPublicProducts($filters, $page, $limit);
$categories = OnlineStorefront::getPublicCategories();
$brands = OnlineStorefront::getPublicBrands();
$seo = OnlineStorefront::getSeoDefaults();

$seoTitle = 'Shop All Products — ' . $seo['seo_default_title'];
if ($filters['category_slug'] !== '') {
    $seoTitle = ucwords(str_replace('-', ' ', $filters['category_slug'])) . ' — CurtissPOS Online';
} elseif ($filters['brand_slug'] !== '') {
    $seoTitle = ucwords(str_replace('-', ' ', $filters['brand_slug'])) . ' — CurtissPOS Online';
}
$seoDescription = $seo['seo_default_description'];
$canonicalUrl = 'https://' . $seo['store_domain'] . '/shop.php';

require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; flex-direction: column; gap: 24px;">

    <!-- Shop Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="font-size: 26px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">Shop Online Catalog</h1>
            <p style="font-size: 13px; color: #64748b;">Showing <?= count($catalog['products']) ?> of <?= $catalog['total'] ?> active product(s)</p>
        </div>
        <a href="shop.php" class="kk-btn kk-btn-secondary" style="font-size: 12px;">Reset Filters</a>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="shop.php" style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 16px; padding: 18px; display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; align-items: end; box-shadow: var(--kk-shadow-sm);">
        <div>
            <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 5px;">Search</label>
            <input type="text" name="q" value="<?= htmlspecialchars($filters['search'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Keyword..." style="width: 100%; height: 38px; border: 1px solid var(--kk-border); border-radius: 9px; padding: 0 12px; font-size: 13px;">
        </div>

        <div>
            <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 5px;">Category</label>
            <select name="category" style="width: 100%; height: 38px; border: 1px solid var(--kk-border); border-radius: 9px; padding: 0 10px; font-size: 13px; background: #fff;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= htmlspecialchars($c['slug'], ENT_QUOTES, 'UTF-8') ?>" <?= $filters['category_slug'] === $c['slug'] ? 'selected' : '' ?>>
                        <?= $c['parent_id'] ? '↳ ' : '' ?><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 5px;">Brand</label>
            <select name="brand" style="width: 100%; height: 38px; border: 1px solid var(--kk-border); border-radius: 9px; padding: 0 10px; font-size: 13px; background: #fff;">
                <option value="">All Brands</option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= htmlspecialchars($b['slug'], ENT_QUOTES, 'UTF-8') ?>" <?= $filters['brand_slug'] === $b['slug'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 5px;">Age Range</label>
            <select name="age" style="width: 100%; height: 38px; border: 1px solid var(--kk-border); border-radius: 9px; padding: 0 10px; font-size: 13px; background: #fff;">
                <option value="">All Ages</option>
                <?php foreach ($ageRanges as $aKey => $aLabel): ?>
                    <option value="<?= htmlspecialchars($aKey, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['age_range'] === $aKey ? 'selected' : '' ?>>
                        <?= htmlspecialchars($aLabel, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label style="display: block; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 5px;">Sort By</label>
            <select name="sort" style="width: 100%; height: 38px; border: 1px solid var(--kk-border); border-radius: 9px; padding: 0 10px; font-size: 13px; background: #fff;">
                <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                <option value="bestsellers" <?= $filters['sort'] === 'bestsellers' ? 'selected' : '' ?>>Best Sellers</option>
                <option value="featured" <?= $filters['sort'] === 'featured' ? 'selected' : '' ?>>Featured</option>
                <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; height: 38px;">
            <input type="checkbox" id="in_stock_cb" name="in_stock" value="1" <?= $filters['in_stock_only'] ? 'checked' : '' ?>>
            <label for="in_stock_cb" style="font-size: 12.5px; font-weight: 700; color: #0f172a; cursor: pointer;">In Stock Only</label>
        </div>

        <div>
            <button type="submit" class="kk-btn kk-btn-primary" style="width: 100%; height: 38px; justify-content: center;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                <span>Apply</span>
            </button>
        </div>
    </form>

    <!-- Products Grid -->
    <?php if (empty($catalog['products'])): ?>
        <div style="background: #ffffff; border: 1px dashed var(--kk-border); border-radius: 18px; padding: 48px 24px; text-align: center;">
            <h3 style="font-size: 17px; font-weight: 800; color: #0f172a;">No matching products found</h3>
            <p style="font-size: 13px; color: #64748b; margin-top: 6px;">Try clearing filters or searching with a different keyword.</p>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 18px;">
            <?php foreach ($catalog['products'] as $prod): ?>
                <?php $inStock = (float)$prod['available_stock'] > 0; ?>
                <a href="product.php?slug=<?= urlencode($prod['slug']) ?>" style="text-decoration: none; color: inherit; background: #ffffff; border: 1px solid var(--kk-border); border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; box-shadow: var(--kk-shadow-sm);">
                    <div style="height: 185px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;">
                        <?php if (!empty($prod['featured_image'])): ?>
                            <img src="../POS/<?= htmlspecialchars($prod['featured_image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8') ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.6"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line></svg>
                        <?php endif; ?>
                        <span style="position: absolute; top: 10px; left: 10px; font-size: 10px; font-weight: 800; padding: 3px 8px; border-radius: 999px; background: <?= $inStock ? '#dcfce7' : '#fee2e2' ?>; color: <?= $inStock ? '#15803d' : '#b91c1c' ?>;">
                            <?= $inStock ? ((int)$prod['available_stock'] . ' Available') : 'Out of Stock' ?>
                        </span>
                    </div>
                    <div style="padding: 16px; display: flex; flex-direction: column; gap: 6px; flex: 1;">
                        <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">
                            <?= htmlspecialchars($prod['brand_name'] ?? ($prod['category_name'] ?? 'CurtissPOS'), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div style="font-size: 14.5px; font-weight: 800; color: #0f172a; line-height: 1.35;">
                            <?= htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <?php if (!empty($prod['short_description'])): ?>
                            <p style="font-size: 12px; color: #64748b; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($prod['short_description'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                        <div style="margin-top: auto; padding-top: 10px; display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 15.5px; font-weight: 800; color: #0f172a;">LKR <?= number_format((float)$prod['selling_price'], 2) ?></span>
                            <span style="font-size: 12px; font-weight: 700; color: #0f172a;">Details &rarr;</span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($catalog['pages'] > 1): ?>
            <div style="display: flex; justify-content: center; gap: 8px; margin-top: 8px; flex-wrap: wrap;">
                <?php for ($p = 1; $p <= $catalog['pages']; $p++): ?>
                    <?php
                    $qs = $_GET;
                    $qs['page'] = $p;
                    $url = 'shop.php?' . http_build_query($qs);
                    ?>
                    <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" class="kk-btn <?= $p === $catalog['page'] ? 'kk-btn-primary' : 'kk-btn-secondary' ?>" style="padding: 6px 14px; font-size: 12.5px;">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
