<?php
/**
 * Curtiss POS - Public Storefront Product Detail Page
 * Stage 10: Variant Selector, Galleries, Live Stock, SEO JSON-LD & Verified Reviews
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/../POS/core/OnlineStorefront.php';
require_once __DIR__ . '/../POS/core/OnlineReviews.php';

$slugOrId = trim((string)($_GET['slug'] ?? ($_GET['id'] ?? '')));
$product = $slugOrId !== '' ? OnlineStorefront::getPublicProduct($slugOrId) : null;

if (!$product) {
    http_response_code(404);
    $seoTitle = 'Product Not Found — CurtissPOS Online';
    $robotsMeta = 'noindex, nofollow';
    require_once __DIR__ . '/includes/header.php';
    echo '<div style="background:#ffffff;border:1px solid var(--kk-border);border-radius:18px;padding:48px 24px;text-align:center;">
            <h1 style="font-size:22px;font-weight:800;color:#0f172a;">Product Not Available</h1>
            <p style="font-size:13.5px;color:#64748b;margin-top:8px;">This product is either unavailable, discontinued, or does not exist.</p>
            <a href="shop.php" class="kk-btn kk-btn-primary" style="margin-top:16px;">Browse Active Products</a>
          </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

$seo = OnlineStorefront::getSeoDefaults();
$seoTitle = !empty($product['seo_title']) ? $product['seo_title'] : ($product['name'] . ' — CurtissPOS Online');
$seoDescription = !empty($product['seo_description']) ? $product['seo_description'] : ($product['short_description'] ?: $seo['seo_default_description']);
$canonicalUrl = 'https://' . $seo['store_domain'] . '/product.php?slug=' . rawurlencode($product['slug']);
$robotsMeta = $seo['seo_robots_directive'];

$reviewData = OnlineReviews::getProductReviews((int)$product['id']);
$eligibleOrderId = $loggedInCustomer ? OnlineReviews::findEligibleOrderForReview((int)$loggedInCustomer['id'], (int)$product['id']) : null;

$jsonLdSchema = [
    '@context'    => 'https://schema.org/',
    '@type'       => 'Product',
    'name'        => $product['name'],
    'description' => strip_tags((string)$seoDescription),
    'sku'         => $product['barcode'] ?: ('ONL-' . $product['id']),
    'brand'       => ['@type' => 'Brand', 'name' => $product['brand_name'] ?: 'CurtissPOS'],
    'offers'      => [
        '@type'         => 'Offer',
        'priceCurrency' => 'LKR',
        'price'         => number_format((float)$product['selling_price'], 2, '.', ''),
        'availability'  => ($product['total_available_stock'] > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url'           => $canonicalUrl,
    ],
];
if ($reviewData['total_reviews'] > 0) {
    $jsonLdSchema['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => (string)$reviewData['avg_rating'],
        'reviewCount' => (string)$reviewData['total_reviews'],
    ];
}

require_once __DIR__ . '/includes/header.php';

$variants = $product['variants'];
$hasVariants = !empty($variants);
$initialPrice = $hasVariants ? (float)$variants[0]['selling_price'] : (float)$product['selling_price'];
$initialStock = $hasVariants ? (float)$variants[0]['available_stock'] : (float)$product['simple_available_stock'];
$initialVariantId = $hasVariants ? (int)$variants[0]['id'] : null;
?>

<div style="display: flex; flex-direction: column; gap: 32px;">

    <!-- Breadcrumb -->
    <div style="font-size: 12.5px; color: #64748b; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
        <a href="index.php" style="color: #64748b; text-decoration: none;">Home</a>
        <span>/</span>
        <a href="shop.php" style="color: #64748b; text-decoration: none;">Shop</a>
        <?php if (!empty($product['category_name'])): ?>
            <span>/</span>
            <a href="shop.php?category=<?= urlencode($product['category_slug']) ?>" style="color: #64748b; text-decoration: none;"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endif; ?>
        <span>/</span>
        <span style="color: #0f172a; font-weight: 700;"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></span>
    </div>

    <!-- Main Product Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 32px; align-items: start;">

        <!-- Image Gallery -->
        <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 20px; box-shadow: var(--kk-shadow-sm);">
            <div id="mainImageBox" style="height: 360px; background: #f8fafc; border-radius: 14px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                <?php
                $mainImgPath = $product['featured_image'] ?: ($product['images'][0]['image_path'] ?? '');
                ?>
                <?php if ($mainImgPath): ?>
                    <img id="mainProductImg" src="../POS/<?= htmlspecialchars($mainImgPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                <?php else: ?>
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line></svg>
                <?php endif; ?>
            </div>
            <?php if (!empty($product['images'])): ?>
                <div style="display: flex; gap: 10px; margin-top: 12px; overflow-x: auto;">
                    <?php foreach ($product['images'] as $img): ?>
                        <button type="button" onclick="selectGalleryImage('../POS/<?= htmlspecialchars($img['image_path'], ENT_QUOTES, 'UTF-8') ?>')" data-variant-id="<?= (int)($img['variant_id'] ?? 0) ?>" style="width: 64px; height: 64px; border: 1px solid var(--kk-border); border-radius: 10px; overflow: hidden; background: #f8fafc; cursor: pointer; padding: 0; flex-shrink: 0;">
                            <img src="../POS/<?= htmlspecialchars($img['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Gallery thumbnail" style="width: 100%; height: 100%; object-fit: cover;">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product Info & Add to Cart -->
        <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 28px; display: flex; flex-direction: column; gap: 16px; box-shadow: var(--kk-shadow-sm);">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <span style="font-size: 11.5px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">
                    <?= htmlspecialchars($product['brand_name'] ?? 'CurtissPOS', ENT_QUOTES, 'UTF-8') ?>
                </span>
                <?php if ($reviewData['total_reviews'] > 0): ?>
                    <span style="font-size: 12px; font-weight: 800; color: #0f172a; background: #f1f5f9; padding: 3px 10px; border-radius: 999px;">
                        <?= number_format($reviewData['avg_rating'], 1) ?> / 5 (<?= $reviewData['total_reviews'] ?> verified)
                    </span>
                <?php endif; ?>
            </div>

            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em; line-height: 1.25;">
                <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
            </h1>

            <div style="display: flex; align-items: baseline; gap: 12px;">
                <span id="displayPrice" style="font-size: 26px; font-weight: 800; color: #0f172a;">LKR <?= number_format($initialPrice, 2) ?></span>
                <span id="stockBadge" class="kk-badge <?= $initialStock > 0 ? 'kk-badge-green' : 'kk-badge-gray' ?>">
                    <?= $initialStock > 0 ? ((int)$initialStock . ' In Stock') : 'Out of Stock' ?>
                </span>
            </div>

            <?php if (!empty($product['short_description'])): ?>
                <p style="font-size: 13.5px; color: #475569; line-height: 1.6;">
                    <?= htmlspecialchars($product['short_description'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($hasVariants): ?>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="font-size: 11.5px; font-weight: 800; color: #0f172a; text-transform: uppercase;">Select Option / Variant</label>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px;" id="variantButtons">
                        <?php foreach ($variants as $idx => $v): ?>
                            <button type="button"
                                    onclick="selectVariant(<?= (int)$v['id'] ?>, <?= (float)$v['selling_price'] ?>, <?= (float)$v['available_stock'] ?>, this)"
                                    class="kk-btn <?= $idx === 0 ? 'kk-btn-primary' : 'kk-btn-secondary' ?>"
                                    style="font-size: 12.5px; padding: 7px 14px;">
                                <?= htmlspecialchars($v['attribute_summary'] ?: $v['sku'], ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quantity & Add to Cart -->
            <div style="display: flex; gap: 12px; align-items: center; margin-top: 8px;">
                <input type="number" id="qtyInput" value="1" min="1" max="<?= max(1, (int)$initialStock) ?>" style="width: 78px; height: 42px; border: 1px solid var(--kk-border); border-radius: 10px; text-align: center; font-size: 14px; font-weight: 700;">
                <button type="button" id="addToCartBtn" onclick="addProductToCart()" <?= $initialStock <= 0 ? 'disabled' : '' ?> class="kk-btn kk-btn-primary" style="flex: 1; height: 42px; justify-content: center; font-size: 14px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                    <span><?= $initialStock > 0 ? 'Add to Cart' : 'Out of Stock' ?></span>
                </button>
            </div>
            <div id="cartFeedback" style="font-size: 12.5px; font-weight: 700; display: none;"></div>

            <?php if (!empty($product['description'])): ?>
                <div style="border-top: 1px solid var(--kk-border); padding-top: 16px; margin-top: 8px;">
                    <h3 style="font-size: 13px; font-weight: 800; text-transform: uppercase; color: #0f172a; margin-bottom: 8px;">Product Description</h3>
                    <div style="font-size: 13px; color: #475569; line-height: 1.65;">
                        <?= nl2br(htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Verified-Purchaser Reviews Section -->
    <section style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 28px; box-shadow: var(--kk-shadow-sm);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h2 style="font-size: 18px; font-weight: 800; color: #0f172a;">Verified Customer Reviews</h2>
                <p style="font-size: 12.5px; color: #64748b;">Only customers with a delivered purchase of this item can submit a review.</p>
            </div>
            <div style="font-size: 14px; font-weight: 800; color: #0f172a;">
                <?= $reviewData['total_reviews'] ?> Approved Review(s)
            </div>
        </div>

        <?php if ($eligibleOrderId): ?>
            <form onsubmit="submitVerifiedReview(event)" style="background: #f8fafc; border: 1px solid var(--kk-border); border-radius: 14px; padding: 18px; margin-bottom: 22px; display: flex; flex-direction: column; gap: 12px;">
                <div style="font-size: 13px; font-weight: 800; color: #0f172a;">Write a Verified Purchase Review</div>
                <div style="display: grid; grid-template-columns: 160px 1fr; gap: 12px;">
                    <select id="revRating" required style="height: 38px; border: 1px solid var(--kk-border); border-radius: 9px; padding: 0 10px; font-size: 13px; background: #fff;">
                        <option value="5">5 Stars — Excellent</option>
                        <option value="4">4 Stars — Good</option>
                        <option value="3">3 Stars — Average</option>
                        <option value="2">2 Stars — Fair</option>
                        <option value="1">1 Star — Poor</option>
                    </select>
                    <input type="text" id="revTitle" placeholder="Review headline (optional)" style="height: 38px; border: 1px solid var(--kk-border); border-radius: 9px; padding: 0 12px; font-size: 13px;">
                </div>
                <textarea id="revText" rows="3" required placeholder="Share your experience with this product..." style="border: 1px solid var(--kk-border); border-radius: 9px; padding: 10px 12px; font-size: 13px; font-family: inherit;"></textarea>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span id="revMsg" style="font-size: 12.5px; font-weight: 700;"></span>
                    <button type="submit" class="kk-btn kk-btn-primary" style="font-size: 12.5px;">Submit Verified Review</button>
                </div>
            </form>
        <?php endif; ?>

        <?php if (empty($reviewData['reviews'])): ?>
            <div style="padding: 20px; text-align: center; color: #64748b; font-size: 13px; border: 1px dashed var(--kk-border); border-radius: 12px;">
                No approved reviews yet for this product.
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <?php foreach ($reviewData['reviews'] as $rev): ?>
                    <div style="border: 1px solid var(--kk-border); border-radius: 12px; padding: 16px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; flex-wrap: wrap; gap: 8px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <strong style="font-size: 13.5px; color: #0f172a;"><?= htmlspecialchars($rev['customer_name'] ?: 'Verified Buyer', ENT_QUOTES, 'UTF-8') ?></strong>
                                <span class="kk-badge kk-badge-green">Verified Purchase</span>
                            </div>
                            <span style="font-size: 12px; font-weight: 800; color: #0f172a;"><?= (int)$rev['rating'] ?> / 5 Stars</span>
                        </div>
                        <?php if (!empty($rev['title'])): ?>
                            <div style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-bottom: 4px;"><?= htmlspecialchars($rev['title'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <p style="font-size: 13px; color: #475569; line-height: 1.55;"><?= htmlspecialchars($rev['review_text'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<script>
let selectedVariantId = <?= $initialVariantId !== null ? (int)$initialVariantId : 'null' ?>;
const productId = <?= (int)$product['id'] ?>;
const csrfToken = <?= json_encode($csrfToken) ?>;

function selectGalleryImage(src) {
    const img = document.getElementById('mainProductImg');
    if (img) img.src = src;
}

function selectVariant(vid, price, stock, btn) {
    selectedVariantId = vid;
    document.getElementById('displayPrice').textContent = 'LKR ' + Number(price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const badge = document.getElementById('stockBadge');
    const cartBtn = document.getElementById('addToCartBtn');
    const qtyInput = document.getElementById('qtyInput');
    if (stock > 0) {
        badge.className = 'kk-badge kk-badge-green';
        badge.textContent = Math.floor(stock) + ' In Stock';
        cartBtn.disabled = false;
        cartBtn.querySelector('span').textContent = 'Add to Cart';
        qtyInput.max = Math.floor(stock);
    } else {
        badge.className = 'kk-badge kk-badge-gray';
        badge.textContent = 'Out of Stock';
        cartBtn.disabled = true;
        cartBtn.querySelector('span').textContent = 'Out of Stock';
    }
    document.querySelectorAll('#variantButtons button').forEach(b => {
        b.className = 'kk-btn kk-btn-secondary';
    });
    btn.className = 'kk-btn kk-btn-primary';
}

async function addProductToCart() {
    const qty = Math.max(1, parseInt(document.getElementById('qtyInput').value || '1', 10));
    const fb = document.getElementById('cartFeedback');
    fb.style.display = 'none';
    const res = await fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'add',
            csrf_token: csrfToken,
            product_id: productId,
            variant_id: selectedVariantId,
            quantity: qty
        })
    });
    const data = await res.json();
    fb.style.display = 'block';
    fb.style.color = data.success ? '#15803d' : '#b91c1c';
    fb.textContent = data.message || (data.success ? 'Added to cart!' : 'Could not add to cart.');
}

async function submitVerifiedReview(e) {
    e.preventDefault();
    const msg = document.getElementById('revMsg');
    const res = await fetch('api/reviews.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            csrf_token: csrfToken,
            product_id: productId,
            variant_id: selectedVariantId,
            rating: parseInt(document.getElementById('revRating').value, 10),
            title: document.getElementById('revTitle').value,
            review_text: document.getElementById('revText').value
        })
    });
    const data = await res.json();
    msg.style.color = data.success ? '#15803d' : '#b91c1c';
    msg.textContent = data.message || '';
    if (data.success) {
        setTimeout(() => window.location.reload(), 1200);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
