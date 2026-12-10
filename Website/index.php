<?php
/**
 * Curtiss POS - Public E-Commerce Storefront Homepage
 * Kandy Kids Sky Blue & Royal Navy Baby-Care Design (Image 3 Inspired)
 * Features: Multi-Banner Hero Carousel, Live Search Autocomplete, Shop-by-Age,
 * Direct AJAX Add-to-Cart, Ratings, Compare-At Discounts, Interactive Care Steps,
 * Interactive Verified Parent Testimonials & Organization/WebSite JSON-LD
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/../POS/core/OnlineStorefront.php';

$seo = OnlineStorefront::getSeoDefaults();
$seoTitle = $seo['seo_default_title'];
$seoDescription = $seo['seo_default_description'];
$robotsMeta = $seo['seo_robots_directive'];
$baseSiteUrl = 'https://' . ($seo['store_domain'] ?: 'demo.trycurtiss.com');
$canonicalUrl = $baseSiteUrl . '/index.php';
$fullWidthHome = true;

// Structured Data: Organization + WebSite SearchAction
$jsonLdSchema = [
    '@context' => 'https://schema.org',
    '@type'    => 'Organization',
    'name'     => 'CurtissPOS',
    'url'      => $baseSiteUrl,
    'logo'     => $baseSiteUrl . '/Curtiss-bg-removed.png',
    'contactPoint' => [
        '@type'       => 'ContactPoint',
        'telephone'   => '+94-81-222-3344',
        'contactType' => 'customer service',
        'areaServed'  => 'LK',
    ],
];
$jsonLdExtra = [
    '@context'        => 'https://schema.org',
    '@type'           => 'WebSite',
    'name'            => 'CurtissPOS Online Store',
    'url'             => $baseSiteUrl,
    'potentialAction' => [
        '@type'       => 'SearchAction',
        'target'      => $baseSiteUrl . '/shop.php?q={search_term_string}',
        'query-input' => 'required name=search_term_string',
    ],
];

$sections = OnlineStorefront::getPopulatedHomepage();
$heroBanners = OnlineStorefront::getBanners(true, 'hero');
if (empty($heroBanners)) {
    $heroBanners = [[
        'title'      => 'Next-Gen Computing & Hardware',
        'subtitle'   => 'Authentic laptops, desktops, components & accessories delivered island-wide across Sri Lanka.',
        'badge_text' => 'CURTISSPOS COMPUTER & TECH STORE',
        'cta_label'  => 'Shop Collection',
        'cta_url'    => 'shop.php',
        'image_path' => '',
    ]];
}

$categorySection = null;
$brandSection = null;
$productSections = [];

foreach ($sections as $sec) {
    $type = $sec['section_type'];
    if ($type === 'banners') {
        continue;
    } elseif ($type === 'categories') {
        $categorySection = $sec;
    } elseif ($type === 'brands') {
        $brandSection = $sec;
    } else {
        $productSections[] = $sec;
    }
}

// Fetch latest approved verified reviews for Parent Testimonials Carousel
$db = Database::getInstance()->getConnection();
$approvedReviews = $db->query("
    SELECT r.`rating`, r.`title`, r.`review_text`, c.`name` AS `customer_name`, p.`name` AS `product_name`
    FROM `online_product_reviews` r
    LEFT JOIN `customers` c ON c.`id` = r.`customer_id`
    LEFT JOIN `online_products` p ON p.`id` = r.`online_product_id`
    WHERE r.`moderation_status` = 'approved' AND r.`deleted_at` IS NULL
    ORDER BY r.`id` DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

if (empty($approvedReviews)) {
    $approvedReviews = [
        [
            'rating'        => 5,
            'title'         => 'So gentle and authentic',
            'review_text'   => 'Absolutely love shopping from Kandy Kids Online! Everything arrived neatly packed in Kandy within a day, and the baby essentials are 100% genuine.',
            'customer_name' => 'Amaya Perera',
            'product_name'  => 'Verified Parent • Kandy',
        ],
        [
            'rating'        => 5,
            'title'         => 'Fast island-wide delivery',
            'review_text'   => 'The 3-day stock hold and WhatsApp order updates made our newborn shopping completely stress-free. Highly recommended for new parents.',
            'customer_name' => 'Dilshan & Nethmi',
            'product_name'  => 'Verified Parents • Colombo',
        ],
        [
            'rating'        => 5,
            'title'         => 'Trusted quality every time',
            'review_text'   => 'Great selection of mother care and feeding bottles. Being linked to our in-store customer profile makes reordering so simple.',
            'customer_name' => 'Kavindi Silva',
            'product_name'  => 'Verified Parent • Rathnapura',
        ],
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .kk-home-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    .kk-band-white {
        background: #ffffff;
        padding: 54px 0;
    }

    .kk-band-ice {
        background: linear-gradient(180deg, #eef8ff 0%, #f5fbff 100%);
        padding: 60px 0;
        position: relative;
        overflow: hidden;
    }

    .kk-section-eyebrow {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: #0088cc;
        margin-bottom: 6px;
        display: inline-block;
    }

    .kk-section-heading {
        font-size: clamp(24px, 3vw, 32px);
        font-weight: 800;
        color: #003b7a;
        letter-spacing: -0.025em;
        line-height: 1.2;
    }

    .kk-product-card {
        background: #ffffff;
        border: 1px solid #e2f1fc;
        border-radius: 22px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        color: inherit;
        box-shadow: 0 6px 20px rgba(0, 75, 155, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .kk-product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 30px rgba(0, 120, 210, 0.12);
        border-color: #93d5fa;
    }

    .kk-product-cloud-box {
        height: 188px;
        border-radius: 16px;
        background: radial-gradient(circle at 50% 55%, #dff3ff 0%, #f4faff 65%, #ffffff 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
        margin-bottom: 14px;
        text-decoration: none;
    }

    .kk-step-pill {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #ffffff;
        border: 2px solid #93d5fa;
        color: #004b9b;
        font-size: 12px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0, 168, 243, 0.15);
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .kk-step-pill.active, .kk-step-pill:hover {
        background: #00a8f3;
        border-color: #00a8f3;
        color: #ffffff;
        transform: scale(1.08);
    }

    .kk-age-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 999px;
        background: #ffffff;
        border: 1px solid #cde9fb;
        color: #004b9b;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(0, 75, 155, 0.04);
        transition: all 0.15s ease;
    }

    .kk-age-pill:hover {
        background: #00a8f3;
        border-color: #00a8f3;
        color: #ffffff;
    }

    .kk-search-suggest-box {
        display: none;
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        background: #ffffff;
        border: 1px solid #cde9fb;
        border-radius: 18px;
        box-shadow: var(--kk-shadow-lg);
        padding: 10px;
        z-index: 60;
        max-height: 360px;
        overflow-y: auto;
    }

    .kk-hero-slide {
        display: none;
    }
    .kk-hero-slide.active {
        display: flex;
    }

    .kk-rev-avatar {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #ffffff;
        opacity: 0.65;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .kk-rev-avatar.active {
        width: 74px;
        height: 74px;
        border: 4px solid #00a8f3;
        opacity: 1;
        box-shadow: 0 8px 20px rgba(0, 168, 243, 0.24);
    }

    .kk-toast {
        position: fixed;
        bottom: 84px;
        right: 22px;
        background: #004b9b;
        color: #ffffff;
        padding: 12px 20px;
        border-radius: 14px;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 12px 30px rgba(0, 59, 122, 0.25);
        z-index: 999;
        display: none;
        align-items: center;
        gap: 10px;
    }

    @media (max-width: 820px) {
        .kk-split-grid {
            grid-template-columns: 1fr !important;
        }
        .kk-hero-box {
            min-height: 380px !important;
            padding: 28px 22px !important;
        }
    }
</style>

<!-- 1. MULTI-BANNER HERO CAROUSEL & LIVE AUTOCOMPLETE SEARCH -->
<section style="background: linear-gradient(180deg, #f3faff 0%, #ffffff 100%); padding: 24px 0 34px;">
    <div class="kk-home-container">
        <div style="position: relative; border-radius: 28px; overflow: hidden; box-shadow: var(--kk-shadow-lg); background: #d6eefc;">
            <?php foreach ($heroBanners as $bIdx => $ban): ?>
                <?php
                $bgImg = !empty($ban['image_path']) ? '../POS/' . $ban['image_path'] : 'assets/images/hero-baby-care.jpg';
                ?>
                <div class="kk-hero-box kk-hero-slide <?= $bIdx === 0 ? 'active' : '' ?>" style="position: relative; min-height: 440px; align-items: flex-end; padding: 44px 42px; width: 100%;">
                    <img src="<?= htmlspecialchars($bgImg, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($ban['title'], ENT_QUOTES, 'UTF-8') ?>" style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center 25%;">
                    <div style="position: absolute; inset: 0; background: linear-gradient(95deg, rgba(0, 59, 122, 0.84) 0%, rgba(0, 118, 200, 0.48) 52%, rgba(0, 168, 243, 0.12) 100%);"></div>

                    <div style="position: relative; z-index: 2; max-width: 580px; color: #ffffff; display: flex; flex-direction: column; gap: 14px;">
                        <span style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(8px); padding: 5px 14px; border-radius: 999px; width: fit-content; font-size: 11px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;">
                            <span style="width: 7px; height: 7px; border-radius: 50%; background: #7dd3fc;"></span>
                            <?= htmlspecialchars($ban['badge_text'] ?? 'CURTISSPOS COMPUTER & TECH STORE', ENT_QUOTES, 'UTF-8') ?>
                        </span>

                        <?php if ($bIdx === 0): ?>
                            <h1 style="font-size: clamp(28px, 4.2vw, 44px); font-weight: 800; letter-spacing: -0.03em; line-height: 1.12;">
                                <?= htmlspecialchars($ban['title'] ?? 'Gentle Baby Care Made Easy', ENT_QUOTES, 'UTF-8') ?>
                            </h1>
                        <?php else: ?>
                            <h2 style="font-size: clamp(28px, 4.2vw, 44px); font-weight: 800; letter-spacing: -0.03em; line-height: 1.12;">
                                <?= htmlspecialchars($ban['title'], ENT_QUOTES, 'UTF-8') ?>
                            </h2>
                        <?php endif; ?>

                        <p style="font-size: 15px; color: #eaf6ff; line-height: 1.6; max-width: 500px;">
                            <?= htmlspecialchars($ban['subtitle'] ?? 'Authentic baby, newborn & mother care essentials delivered island-wide across Sri Lanka.', ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <div style="display: flex; align-items: center; gap: 12px; margin-top: 6px; flex-wrap: wrap;">
                            <a href="<?= htmlspecialchars($ban['cta_url'] ?? 'shop.php', ENT_QUOTES, 'UTF-8') ?>" class="kk-btn" style="background: #ffffff; color: #004b9b; padding: 11px 24px; font-size: 13.5px;">
                                <span><?= htmlspecialchars($ban['cta_label'] ?? 'Shop Collection', ENT_QUOTES, 'UTF-8') ?></span>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                            </a>
                            <?php if (!$loggedInCustomer): ?>
                                <a href="login.php" class="kk-btn" style="background: rgba(0, 168, 243, 0.35); backdrop-filter: blur(6px); color: #ffffff; border: 1px solid rgba(255,255,255,0.45); padding: 11px 20px; font-size: 13px;">
                                    <span>Phone OTP Sign In</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (count($heroBanners) > 1): ?>
                <button type="button" onclick="shiftHeroSlide(-1)" aria-label="Previous Banner" style="position: absolute; top: 50%; left: 14px; transform: translateY(-50%); z-index: 4; width: 38px; height: 38px; border-radius: 50%; border: none; background: rgba(255,255,255,0.88); color: #004b9b; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.12);">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </button>
                <button type="button" onclick="shiftHeroSlide(1)" aria-label="Next Banner" style="position: absolute; top: 50%; right: 14px; transform: translateY(-50%); z-index: 4; width: 38px; height: 38px; border-radius: 50%; border: none; background: rgba(255,255,255,0.88); color: #004b9b; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.12);">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>
            <?php endif; ?>
        </div>

        <!-- Compact Floating Search Pill with Live Autocomplete -->
        <div style="max-width: 720px; margin: -24px auto 0; position: relative; z-index: 20;">
            <form action="shop.php" method="GET" autocomplete="off" style="background: #ffffff; border: 1px solid #cde9fb; border-radius: 999px; padding: 6px 8px 6px 20px; display: flex; align-items: center; gap: 10px; box-shadow: 0 10px 28px rgba(0, 75, 155, 0.1);">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0088cc" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" id="homeLiveSearchInput" name="q" placeholder="Search baby lotion, feeding bottles, strollers, mother care..." style="flex: 1; border: none; outline: none; font-size: 13.5px; font-family: inherit; color: #0f2942; background: transparent;">
                <button type="submit" class="kk-btn kk-btn-primary" style="padding: 9px 22px;">Search</button>
            </form>
            <div id="homeSearchSuggest" class="kk-search-suggest-box"></div>
        </div>

        <!-- Shop-by-Age Quick Filter Strip -->
        <div style="display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; margin-top: 22px;">
            <a href="shop.php?age=0-3m" class="kk-age-pill">Newborn (0–3M)</a>
            <a href="shop.php?age=3-6m" class="kk-age-pill">3–6 Months</a>
            <a href="shop.php?age=6-12m" class="kk-age-pill">6–12 Months</a>
            <a href="shop.php?age=1-3y" class="kk-age-pill">1–3 Years</a>
            <a href="shop.php?age=3-5y" class="kk-age-pill">3–5 Years</a>
            <a href="shop.php?age=mother" class="kk-age-pill">Mother &amp; Maternity</a>
        </div>
    </div>
</section>

<!-- 2. SPLIT STORY / TRUST SECTION ("Caring For Your Baby, Every Step Of The Way") -->
<section class="kk-band-ice">
    <div class="kk-home-container">
        <div class="kk-split-grid" style="display: grid; grid-template-columns: 1fr 1.15fr; gap: 44px; align-items: center;">
            <div style="position: relative;">
                <div style="border-radius: 28px; overflow: hidden; box-shadow: var(--kk-shadow); border: 4px solid #ffffff; background: #dff3ff;">
                    <img src="assets/images/story-baby-feet.jpg" loading="lazy" alt="Caring for your baby every step of the way" style="width: 100%; height: 340px; object-fit: cover; display: block;">
                </div>
                <div style="position: absolute; bottom: -14px; right: 18px; background: #ffffff; border: 1px solid #d8ecf8; border-radius: 16px; padding: 10px 16px; box-shadow: var(--kk-shadow-sm); display: flex; align-items: center; gap: 10px;">
                    <img src="assets/images/kandy-kids-logo.jpg" loading="lazy" alt="Kandy Kids" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover;">
                    <div>
                        <div style="font-size: 12px; font-weight: 800; color: #004b9b;">Trusted Since Day One</div>
                        <div style="font-size: 10.5px; color: #5b728a;">Kurunegala &amp; Colombo Stores</div>
                    </div>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div>
                    <span class="kk-section-eyebrow">Why CurtissPOS</span>
                    <h2 class="kk-section-heading">Caring For Your Baby,<br>Every Step Of The Way</h2>
                    <p style="font-size: 13.5px; color: #5b728a; margin-top: 10px; line-height: 1.65;">
                        Every product is thoughtfully curated for delicate newborn skin and happy childhood milestones—backed by our physical stores and island-wide delivery.
                    </p>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 6px;">
                    <div style="display: flex; align-items: flex-start; gap: 11px;">
                        <div style="width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #cde9fb; color: #00a8f3; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                        </div>
                        <div>
                            <div style="font-size: 13px; font-weight: 800; color: #004b9b;">100% Genuine Brands</div>
                            <div style="font-size: 11.5px; color: #5b728a;">Safe, authentic baby &amp; mother care</div>
                        </div>
                    </div>
                    <div style="display: flex; align-items: flex-start; gap: 11px;">
                        <div style="width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #cde9fb; color: #00a8f3; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                        </div>
                        <div>
                            <div style="font-size: 13px; font-weight: 800; color: #004b9b;">Island-Wide Delivery</div>
                            <div style="font-size: 11.5px; color: #5b728a;">All 25 districts with live tracking</div>
                        </div>
                    </div>
                    <div style="display: flex; align-items: flex-start; gap: 11px;">
                        <div style="width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #cde9fb; color: #00a8f3; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        </div>
                        <div>
                            <div style="font-size: 13px; font-weight: 800; color: #004b9b;">3-Day Stock Hold</div>
                            <div style="font-size: 11.5px; color: #5b728a;">Instant inventory reservation on order</div>
                        </div>
                    </div>
                    <div style="display: flex; align-items: flex-start; gap: 11px;">
                        <div style="width: 36px; height: 36px; border-radius: 10px; background: #ffffff; border: 1px solid #cde9fb; color: #00a8f3; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                        </div>
                        <div>
                            <div style="font-size: 13px; font-weight: 800; color: #004b9b;">Easy Phone OTP</div>
                            <div style="font-size: 11.5px; color: #5b728a;">Passwordless sign-in &amp; POS link</div>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 8px;">
                    <a href="shop.php" class="kk-btn kk-btn-primary">Explore Essentials</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. DYNAMIC PRODUCT SHOWCASE WITH DIRECT AJAX ADD-TO-CART, RATINGS & DISCOUNTS -->
<?php
$primaryProdSection = $productSections[0] ?? null;
$remainingProdSections = array_slice($productSections, 1);

$renderProductCard = function (array $prod): void {
    $inStock = (float)$prod['available_stock'] > 0;
    $hasVariants = (int)($prod['variant_count'] ?? 0) > 0;
    $sellPrice = (float)$prod['selling_price'];
    $comparePrice = isset($prod['compare_at_price']) ? (float)$prod['compare_at_price'] : 0.0;
    $discountPct = ($comparePrice > $sellPrice && $comparePrice > 0) ? (int)round((($comparePrice - $sellPrice) / $comparePrice) * 100) : 0;
    $avgRating = (float)($prod['avg_rating'] ?? 0);
    $revCount = (int)($prod['review_count'] ?? 0);
    ?>
    <div class="kk-product-card">
        <a href="product.php?slug=<?= urlencode($prod['slug']) ?>" class="kk-product-cloud-box">
            <?php if (!empty($prod['featured_image'])): ?>
                <img src="../POS/<?= htmlspecialchars($prod['featured_image'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy" alt="<?= htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8') ?>" style="max-width: 85%; max-height: 85%; object-fit: contain; position: relative; z-index: 2;">
            <?php else: ?>
                <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="#60b6e8" stroke-width="1.6"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line></svg>
            <?php endif; ?>
            <span class="kk-badge <?= $inStock ? 'kk-badge-blue' : 'kk-badge-gray' ?>" style="position: absolute; top: 10px; left: 10px;">
                <?= $inStock ? 'In Stock' : 'Out of Stock' ?>
            </span>
            <?php if ($discountPct > 0): ?>
                <span style="position: absolute; top: 10px; right: 10px; background: #ef4444; color: #ffffff; font-size: 10px; font-weight: 800; padding: 3px 8px; border-radius: 999px;">
                    -<?= $discountPct ?>%
                </span>
            <?php endif; ?>
        </a>

        <div style="text-align: center; display: flex; flex-direction: column; gap: 5px; flex: 1;">
            <div style="font-size: 11px; font-weight: 700; color: #0088cc; text-transform: uppercase;">
                <?= htmlspecialchars($prod['brand_name'] ?? ($prod['category_name'] ?? 'CurtissPOS'), ENT_QUOTES, 'UTF-8') ?>
            </div>
            <a href="product.php?slug=<?= urlencode($prod['slug']) ?>" style="text-decoration: none; color: #003b7a;">
                <h3 style="font-size: 14.5px; font-weight: 800; line-height: 1.3;">
                    <?= htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8') ?>
                </h3>
            </a>
            <?php if ($revCount > 0): ?>
                <div style="display: flex; align-items: center; justify-content: center; gap: 4px; font-size: 11.5px; font-weight: 700; color: #f59e0b;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    <span style="color: #0f2942;"><?= number_format($avgRating, 1) ?></span>
                    <span style="color: #5b728a;">(<?= $revCount ?>)</span>
                </div>
            <?php endif; ?>

            <div style="margin-top: auto; padding-top: 6px; display: flex; align-items: baseline; justify-content: center; gap: 8px;">
                <span style="font-size: 15px; font-weight: 800; color: #0f2942;">LKR <?= number_format($sellPrice, 2) ?></span>
                <?php if ($comparePrice > $sellPrice): ?>
                    <span style="font-size: 12px; color: #94a3b8; text-decoration: line-through;">LKR <?= number_format($comparePrice, 2) ?></span>
                <?php endif; ?>
            </div>

            <?php if (!$hasVariants && $inStock): ?>
                <button type="button" onclick="homeQuickAddToCart(<?= (int)$prod['id'] ?>, this)" class="kk-btn kk-btn-primary" style="margin-top: 8px; padding: 8px 16px; font-size: 12px; width: 100%;">
                    Add to Cart
                </button>
            <?php else: ?>
                <a href="product.php?slug=<?= urlencode($prod['slug']) ?>" class="kk-btn <?= $inStock ? 'kk-btn-primary' : 'kk-btn-secondary' ?>" style="margin-top: 8px; padding: 8px 16px; font-size: 12px; width: 100%;">
                    <?= $hasVariants ? 'Select Options' : 'View Details' ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php
};
?>
<?php if ($primaryProdSection): ?>
<section class="kk-band-white">
    <div class="kk-home-container">
        <div style="text-align: center; max-width: 580px; margin: 0 auto 36px;">
            <span class="kk-section-eyebrow">Curated Favorites</span>
            <h2 class="kk-section-heading"><?= htmlspecialchars($primaryProdSection['title'], ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if (!empty($primaryProdSection['subtitle'])): ?>
                <p style="font-size: 13.5px; color: #5b728a; margin-top: 6px;"><?= htmlspecialchars($primaryProdSection['subtitle'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>

        <?php if (empty($primaryProdSection['items'])): ?>
            <div style="background: #f5fbff; border: 1px dashed #bce3fa; border-radius: 20px; padding: 32px; text-align: center; color: #5b728a; font-size: 13.5px;">
                Active products added in the Online Catalog will appear here automatically.
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(245px, 1fr)); gap: 22px;">
                <?php foreach ($primaryProdSection['items'] as $prod) { $renderProductCard($prod); } ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- 4. INTERACTIVE WAVE / CURVE CARE BAND ("Care That Puts Your Baby First") -->
<section class="kk-band-ice">
    <svg viewBox="0 0 1440 240" preserveAspectRatio="none" style="position: absolute; top: 38%; left: 0; width: 100%; height: 180px; pointer-events: none; opacity: 0.45;">
        <path fill="none" stroke="#7dd3fc" stroke-width="6" d="M0,160 C320,220 520,20 720,90 C920,160 1160,120 1440,30"></path>
    </svg>

    <div class="kk-home-container" style="position: relative; z-index: 2; text-align: center;">
        <span class="kk-section-eyebrow">Our Care Promise</span>
        <h2 class="kk-section-heading">Care That Puts Your Baby First</h2>

        <div style="display: flex; justify-content: center; align-items: center; gap: 22px; margin: 34px auto 24px; flex-wrap: wrap;">
            <button type="button" class="kk-step-pill active" onclick="selectCareStep(0, this)">01</button>
            <button type="button" class="kk-step-pill" onclick="selectCareStep(1, this)">02</button>
            <div style="width: 240px; height: 200px; border-radius: 44% 56% 52% 48% / 48% 44% 56% 52%; overflow: hidden; border: 5px solid #ffffff; box-shadow: var(--kk-shadow); background: #ffffff;">
                <img src="assets/images/care-mother-baby.jpg" loading="lazy" alt="Mother and baby gentle care" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <button type="button" class="kk-step-pill" onclick="selectCareStep(2, this)">03</button>
            <button type="button" class="kk-step-pill" onclick="selectCareStep(3, this)">04</button>
        </div>

        <h3 id="careStepTitle" style="font-size: 17px; font-weight: 800; color: #004b9b;">01. Gentle On Delicate Skin</h3>
        <p id="careStepDesc" style="font-size: 13.5px; color: #5b728a; max-width: 500px; margin: 8px auto 0; line-height: 1.6;">
            Thoughtfully sourced baby lotions, feeding gear, maternity essentials, and nursery care—verified for quality and delivered safely to your doorstep.
        </p>
    </div>
</section>

<!-- 5. SHOP BY CATEGORY & SHOP BY BRAND -->
<?php if ($categorySection || $brandSection): ?>
<section class="kk-band-white">
    <div class="kk-home-container" style="display: flex; flex-direction: column; gap: 44px;">
        <?php if ($categorySection): ?>
            <?php
            $bentoTiles = [
                ['slug' => 'nursery-travel',     'name' => 'Nursery & Travel',  'tag' => 'Cots, strollers & car seats for happy journeys.',  'img' => 'cat-nursery.jpg',  'cls' => 'bn-a'],
                ['slug' => 'feeding-nursing',    'name' => 'Feeding & Nursing', 'tag' => 'Bottles, sterilizers & mealtime essentials.',      'img' => 'cat-feeding.jpg',  'cls' => 'bn-b'],
                ['slug' => 'clothing-fashion',   'name' => 'Baby Fashion',      'tag' => 'Soft, comfy outfits for little ones.',             'img' => 'cat-clothing.jpg', 'cls' => 'bn-c'],
                ['slug' => 'mother-care',        'name' => 'Mother Care',       'tag' => 'Maternity, nursing & postpartum comfort for mums.', 'img' => 'cat-mother.jpg',   'cls' => 'bn-d'],
                ['slug' => 'toys-learning',      'name' => "Baby's Play",       'tag' => 'Cuddly toys & early learning fun.',                'img' => 'cat-toys.jpg',     'cls' => 'bn-e'],
                ['slug' => 'diapering-wipes',    'name' => 'Diapering',         'tag' => 'Gentle diapers, wipes & rash care.',               'img' => 'cat-diaper.jpg',   'cls' => 'bn-f'],
                ['slug' => 'baby-bath-skincare', 'name' => 'Bath & Skincare',   'tag' => 'Mild, safe care for delicate skin.',               'img' => 'cat-bath.jpg',     'cls' => 'bn-g'],
            ];
            $liveCatBySlug = [];
            foreach (OnlineStorefront::getPublicCategories() as $lc) {
                $liveCatBySlug[$lc['slug']] = $lc;
            }
            ?>
            <style>
                .kk-bento { display: grid; grid-template-columns: 1fr 1fr 1fr; grid-template-rows: 190px 190px 190px; gap: 14px; }
                .bn-a { grid-column: 1; grid-row: 1 / span 2; }
                .bn-b { grid-column: 2; grid-row: 1; }
                .bn-c { grid-column: 3; grid-row: 1; }
                .bn-d { grid-column: 2 / span 2; grid-row: 2; }
                .bn-e { grid-column: 1; grid-row: 3; }
                .bn-f { grid-column: 2; grid-row: 3; }
                .bn-g { grid-column: 3; grid-row: 3; }
                .kk-bento-tile { position: relative; border-radius: 14px; overflow: hidden; display: block; text-decoration: none; background: linear-gradient(135deg, #cfeaff, #eaf6ff); box-shadow: 0 6px 18px rgba(0, 75, 155, 0.08); isolation: isolate; }
                .kk-bento-tile img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; z-index: 0; }
                .kk-bento-tile:hover img { transform: scale(1.06); }
                .kk-bento-tile::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(0, 45, 100, 0.72) 0%, rgba(0, 90, 170, 0.28) 45%, rgba(0, 120, 200, 0) 75%); z-index: 1; }
                .kk-bento-caption { position: absolute; left: 20px; right: 16px; bottom: 16px; z-index: 2; color: #ffffff; }
                .kk-bento-title { font-size: 22px; font-weight: 800; letter-spacing: -0.02em; line-height: 1.15; text-shadow: 0 2px 10px rgba(0, 40, 90, 0.35); }
                .kk-bento-sub { font-size: 12px; font-weight: 500; color: #e3f3ff; margin-top: 4px; line-height: 1.4; }
                .kk-bento-chip { position: absolute; top: 12px; left: 14px; z-index: 2; background: rgba(255, 255, 255, 0.92); color: #004b9b; font-size: 10px; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; padding: 4px 10px; border-radius: 999px; opacity: 0; transform: translateY(-4px); transition: all 0.25s ease; }
                .kk-bento-tile:hover .kk-bento-chip { opacity: 1; transform: translateY(0); }
                @media (max-width: 860px) {
                    .kk-bento { grid-template-columns: 1fr 1fr; grid-template-rows: none; grid-auto-rows: 170px; }
                    .bn-a, .bn-b, .bn-c, .bn-d, .bn-e, .bn-f, .bn-g { grid-column: auto; grid-row: auto; }
                    .bn-a { grid-row: span 2; }
                    .bn-d { grid-column: span 2; }
                    .kk-bento-title { font-size: 17px; }
                }
            </style>
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 18px; gap: 12px; flex-wrap: wrap;">
                    <div>
                        <span class="kk-section-eyebrow">Browse Collections</span>
                        <h2 class="kk-section-heading" style="font-size: 26px;"><?= htmlspecialchars($categorySection['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <a href="shop.php" style="font-size: 13px; font-weight: 700; color: #0088cc; text-decoration: none;">View All &rarr;</a>
                </div>
                <div class="kk-bento">
                    <?php foreach ($bentoTiles as $tile):
                        $live = $liveCatBySlug[$tile['slug']] ?? null;
                        if (!$live) { continue; }
                        $imgSrc = !empty($live['image_path']) ? '../POS/' . $live['image_path'] : 'assets/images/' . $tile['img'];
                    ?>
                        <a href="shop.php?category=<?= urlencode($tile['slug']) ?>" class="kk-bento-tile <?= $tile['cls'] ?>">
                            <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" loading="lazy" alt="<?= htmlspecialchars($tile['name'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="kk-bento-chip">Shop Now &rarr;</span>
                            <div class="kk-bento-caption">
                                <div class="kk-bento-title"><?= htmlspecialchars($tile['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="kk-bento-sub"><?= htmlspecialchars($tile['tag'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($brandSection && !empty($brandSection['items'])): ?>
            <?php
            $allActiveBrands = OnlineStorefront::getPublicBrands();
            $sliderBrands = array_values(array_filter($allActiveBrands, static function ($b) {
                $slug = (string)($b['slug'] ?? '');
                if (stripos($slug, 'test-brand-') === 0) {
                    return false;
                }
                return !empty($b['logo_path']) || !empty($b['name']);
            }));
            usort($sliderBrands, static function ($a, $b) {
                $aHas = !empty($a['logo_path']) ? 0 : 1;
                $bHas = !empty($b['logo_path']) ? 0 : 1;
                if ($aHas !== $bHas) {
                    return $aHas <=> $bHas;
                }
                return strcasecmp((string)$a['name'], (string)$b['name']);
            });
            ?>
            <style>
                .kk-brand-marquee {
                    position: relative;
                    width: 100%;
                    overflow: hidden;
                    padding: 8px 0 12px;
                    -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 5%, #000 95%, transparent 100%);
                    mask-image: linear-gradient(90deg, transparent 0%, #000 5%, #000 95%, transparent 100%);
                }
                .kk-brand-track {
                    display: flex;
                    align-items: center;
                    gap: 16px;
                    width: max-content;
                    animation: kkBrandScroll 34s linear infinite;
                    will-change: transform;
                }
                .kk-brand-marquee:hover .kk-brand-track,
                .kk-brand-marquee:focus-within .kk-brand-track {
                    animation-play-state: paused;
                }
                @keyframes kkBrandScroll {
                    0%   { transform: translate3d(0, 0, 0); }
                    100% { transform: translate3d(-50%, 0, 0); }
                }
                .kk-brand-card {
                    flex: 0 0 auto;
                    width: 190px;
                    height: 94px;
                    padding: 14px 20px;
                    border-radius: 18px;
                    background: #ffffff;
                    border: 1px solid #d8ecf8;
                    box-shadow: var(--kk-shadow-sm);
                    text-decoration: none;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
                }
                .kk-brand-card:hover {
                    transform: translateY(-3px);
                    border-color: #00a8f3;
                    box-shadow: 0 12px 26px rgba(0, 168, 243, 0.14);
                }
                .kk-brand-card img {
                    max-width: 136px;
                    max-height: 48px;
                    width: auto;
                    height: auto;
                    object-fit: contain;
                    display: block;
                }
                .kk-brand-card-name {
                    font-size: 11px;
                    font-weight: 700;
                    color: #5b728a;
                    letter-spacing: 0.02em;
                    white-space: nowrap;
                }
                .kk-brand-card-textonly {
                    font-size: 14px;
                    font-weight: 800;
                    color: #004b9b;
                    text-align: center;
                }
                @media (prefers-reduced-motion: reduce) {
                    .kk-brand-track {
                        animation: none;
                        flex-wrap: wrap;
                        width: 100%;
                        justify-content: center;
                    }
                    .kk-brand-marquee {
                        -webkit-mask-image: none;
                        mask-image: none;
                    }
                }
            </style>
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                    <div>
                        <span class="kk-section-eyebrow">Trusted Partners</span>
                        <h2 class="kk-section-heading" style="font-size: 24px;"><?= htmlspecialchars($brandSection['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <a href="shop.php" class="kk-btn kk-btn-secondary" style="padding: 7px 14px; font-size: 12px;">Explore All Brands &rarr;</a>
                </div>
                <div class="kk-brand-marquee" aria-label="Trusted Partner Brands Slider">
                    <div class="kk-brand-track">
                        <?php for ($dup = 0; $dup < 2; $dup++): ?>
                            <?php foreach ($sliderBrands as $brand): ?>
                                <a href="shop.php?brand=<?= urlencode($brand['slug']) ?>" class="kk-brand-card" title="<?= htmlspecialchars($brand['name'], ENT_QUOTES, 'UTF-8') ?>"<?= $dup === 1 ? ' aria-hidden="true" tabindex="-1"' : '' ?>>
                                    <?php if (!empty($brand['logo_path'])): ?>
                                        <img src="<?= htmlspecialchars($brand['logo_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($brand['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                        <span class="kk-brand-card-name"><?= htmlspecialchars($brand['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span class="kk-brand-card-textonly"><?= htmlspecialchars($brand['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- 6. LIFESTYLE / BUNDLE SPOTLIGHT -->
<section style="background: #ffffff; padding: 42px 0;">
    <div class="kk-home-container">
        <div class="kk-split-grid" style="background: linear-gradient(135deg, #f3faff 0%, #e4f4ff 100%); border: 1px solid #cde9fb; border-radius: 28px; padding: 36px; display: grid; grid-template-columns: 1fr 1.15fr; gap: 36px; align-items: center;">
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <span class="kk-section-eyebrow">Daily Essentials</span>
                <h2 class="kk-section-heading">Extra Care For<br>Happy Little Ones</h2>
                <p style="font-size: 13.5px; color: #5b728a; line-height: 1.65;">
                    From bath-time towels and gentle lotions to feeding bottles and travel strollers, build your baby care basket with confidence and enjoy free delivery over LKR 10,000.
                </p>
                <div style="margin-top: 4px;">
                    <a href="shop.php?sort=featured" class="kk-btn kk-btn-primary">View Baby Care</a>
                </div>
            </div>
            <div style="border-radius: 22px; overflow: hidden; box-shadow: var(--kk-shadow); background: #ffffff;">
                <img src="assets/images/bundle-baby-care.jpg" loading="lazy" alt="Baby Care Essentials Basket" style="width: 100%; height: 300px; object-fit: cover; display: block;">
            </div>
        </div>
    </div>
</section>

<!-- 7. REMAINING VISIBLE CMS PRODUCT SECTIONS -->
<?php
$renderedAnyExtra = false;
foreach ($remainingProdSections as $sec) {
    if (!empty($sec['items'])) { $renderedAnyExtra = true; break; }
}
?>
<?php if ($renderedAnyExtra): ?>
<section class="kk-band-white" style="padding-top: 20px;">
    <div class="kk-home-container" style="display: flex; flex-direction: column; gap: 44px;">
        <?php foreach ($remainingProdSections as $sec): ?>
            <?php if (empty($sec['items'])) continue; ?>
            <div>
                <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 18px; gap: 12px; flex-wrap: wrap;">
                    <div>
                        <span class="kk-section-eyebrow">Collection</span>
                        <h2 class="kk-section-heading" style="font-size: 24px;"><?= htmlspecialchars($sec['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <a href="shop.php" style="font-size: 13px; font-weight: 700; color: #0088cc; text-decoration: none;">See All &rarr;</a>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(235px, 1fr)); gap: 18px;">
                    <?php foreach ($sec['items'] as $prod) { $renderProductCard($prod); } ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- 8. INTERACTIVE PARENT TESTIMONIALS CAROUSEL -->
<section class="kk-band-ice" style="padding: 58px 0;">
    <div class="kk-home-container" style="text-align: center; max-width: 780px;">
        <span class="kk-section-eyebrow">Verified Reviews</span>
        <h2 class="kk-section-heading">Loved By Parents, Made For Babies</h2>

        <?php
        $revThumbs = [
            'assets/images/care-mother-baby.jpg',
            'assets/images/story-baby-feet.jpg',
            'assets/images/bundle-baby-care.jpg',
            'assets/images/bottom-promo-baby.jpg',
            'assets/images/hero-baby-care.jpg',
        ];
        ?>
        <div style="display: flex; justify-content: center; align-items: center; gap: 14px; margin: 28px 0 22px; flex-wrap: wrap;">
            <?php foreach ($approvedReviews as $rIdx => $revItem): ?>
                <img src="<?= $revThumbs[$rIdx % count($revThumbs)] ?>"
                     loading="lazy"
                     alt="Parent review"
                     onclick="selectTestimonial(<?= $rIdx ?>, this)"
                     class="kk-rev-avatar <?= $rIdx === 0 ? 'active' : '' ?>">
            <?php endforeach; ?>
        </div>

        <blockquote id="revQuoteText" style="font-size: 16px; font-weight: 600; color: #0f2942; line-height: 1.65; margin-bottom: 14px; min-height: 52px;">
            &ldquo;<?= htmlspecialchars($approvedReviews[0]['review_text'], ENT_QUOTES, 'UTF-8') ?>&rdquo;
        </blockquote>

        <div id="revStarsBox" style="display: flex; justify-content: center; gap: 4px; color: #f59e0b; margin-bottom: 8px;">
            <?php for ($s = 0; $s < (int)($approvedReviews[0]['rating'] ?? 5); $s++): ?>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
            <?php endfor; ?>
        </div>

        <div id="revAuthorName" style="font-size: 13.5px; font-weight: 800; color: #004b9b;">
            <?= htmlspecialchars($approvedReviews[0]['customer_name'] ?: 'Verified Parent', ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div id="revAuthorMeta" style="font-size: 11.5px; color: #5b728a;">
            <?= htmlspecialchars($approvedReviews[0]['product_name'] ?: 'Verified Purchase', ENT_QUOTES, 'UTF-8') ?>
        </div>
    </div>
</section>

<!-- 9. BOTTOM PROMO BANNER -->
<section style="background: #ffffff; padding: 48px 0 18px;">
    <div class="kk-home-container">
        <div class="kk-split-grid" style="background: linear-gradient(135deg, #dff3ff 0%, #c6e9fc 100%); border-radius: 28px; overflow: hidden; display: grid; grid-template-columns: 1fr 1.1fr; align-items: center; box-shadow: var(--kk-shadow);">
            <div style="padding: 40px 36px; display: flex; flex-direction: column; gap: 14px;">
                <span class="kk-section-eyebrow" style="color: #004b9b;">CurtissPOS Online</span>
                <h2 class="kk-section-heading" style="color: #003b7a;">Give Your Baby The<br>Gentle Care They Deserve</h2>
                <p style="font-size: 13.5px; color: #1e4b75; line-height: 1.6;">
                    Order online with Cash on Delivery, Bank Transfer, Card, or KOKO 3-installment payments.
                </p>
                <div style="margin-top: 6px;">
                    <a href="shop.php" class="kk-btn kk-btn-primary" style="padding: 11px 24px;">Shop All Essentials</a>
                </div>
            </div>
            <div style="height: 290px;">
                <img src="assets/images/bottom-promo-baby.jpg" loading="lazy" alt="Happy baby bath time" style="width: 100%; height: 100%; object-fit: cover; display: block;">
            </div>
        </div>
    </div>
</section>

<div id="homeCartToast" class="kk-toast">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#7dd3fc" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
    <span id="homeCartToastMsg">Added to cart!</span>
</div>

<script>
const homeCsrf = <?= json_encode($csrfToken) ?>;
const careStepsData = [
    { title: '01. Gentle On Delicate Skin', desc: 'Thoughtfully sourced baby lotions, feeding gear, maternity essentials, and nursery care—verified for quality and delivered safely to your doorstep.' },
    { title: '02. 100% Authentic & Quality Checked', desc: 'Every item is inspected and tested by our Kurunegala and Colombo store teams before dispatch so customers receive genuine, warranty-backed hardware every time.' },
    { title: '03. Instant 3-Day Stock Reservation', desc: 'When you place an order, stock is immediately reserved for 3 days while you complete Bank Transfer, Card, KOKO, or COD confirmation.' },
    { title: '04. Trackable Island-Wide Delivery', desc: 'Dispatched with trusted Sri Lankan courier partners across all 25 districts with live order tracking and WhatsApp notifications.' }
];
const testimonialsData = <?= json_encode(array_values($approvedReviews), JSON_UNESCAPED_UNICODE) ?>;

function selectCareStep(idx, btn) {
    const item = careStepsData[idx];
    if (!item) return;
    document.querySelectorAll('.kk-step-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('careStepTitle').textContent = item.title;
    document.getElementById('careStepDesc').textContent = item.desc;
}

function selectTestimonial(idx, imgEl) {
    const rev = testimonialsData[idx];
    if (!rev) return;
    document.querySelectorAll('.kk-rev-avatar').forEach(a => a.classList.remove('active'));
    imgEl.classList.add('active');
    document.getElementById('revQuoteText').textContent = '“' + (rev.review_text || '') + '”';
    document.getElementById('revAuthorName').textContent = rev.customer_name || 'Verified Parent';
    document.getElementById('revAuthorMeta').textContent = rev.product_name || 'Verified Purchase';
}

let heroSlideIdx = 0;
function shiftHeroSlide(delta) {
    const slides = document.querySelectorAll('.kk-hero-slide');
    if (slides.length <= 1) return;
    slides[heroSlideIdx].classList.remove('active');
    heroSlideIdx = (heroSlideIdx + delta + slides.length) % slides.length;
    slides[heroSlideIdx].classList.add('active');
}

// Live Search Autocomplete
let searchTimer = null;
const searchInput = document.getElementById('homeLiveSearchInput');
const suggestBox = document.getElementById('homeSearchSuggest');

if (searchInput && suggestBox) {
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const q = searchInput.value.trim();
        if (q.length < 2) {
            suggestBox.style.display = 'none';
            return;
        }
        searchTimer = setTimeout(async () => {
            try {
                const res = await fetch('api/search_suggest.php?q=' + encodeURIComponent(q));
                const data = await res.json();
                const prods = data.products || [];
                const cats = data.categories || [];
                if (prods.length === 0 && cats.length === 0) {
                    suggestBox.style.display = 'none';
                    return;
                }
                let html = '';
                cats.forEach(c => {
                    html += `<a href="shop.php?category=${encodeURIComponent(c.slug)}" style="display:flex;justify-content:space-between;padding:8px 12px;border-radius:10px;text-decoration:none;color:#004b9b;font-size:12.5px;font-weight:700;background:#f5fbff;margin-bottom:4px;"><span>Category: ${c.name}</span><span>&rarr;</span></a>`;
                });
                prods.forEach(p => {
                    html += `<a href="product.php?slug=${encodeURIComponent(p.slug)}" style="display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border-radius:10px;text-decoration:none;color:#0f2942;font-size:13px;font-weight:700;">
                        <span>${p.name}</span>
                        <span style="color:#0088cc;font-weight:800;">LKR ${Number(p.selling_price).toLocaleString('en-US', {minimumFractionDigits:2})}</span>
                    </a>`;
                });
                suggestBox.innerHTML = html;
                suggestBox.style.display = 'block';
            } catch (e) {
                suggestBox.style.display = 'none';
            }
        }, 250);
    });

    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !suggestBox.contains(e.target)) {
            suggestBox.style.display = 'none';
        }
    });
}

// Direct AJAX Add-to-Cart from Homepage Product Card
async function homeQuickAddToCart(productId, btn) {
    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Adding...';
    try {
        const res = await fetch('api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'add',
                csrf_token: homeCsrf,
                product_id: productId,
                variant_id: null,
                quantity: 1
            })
        });
        const data = await res.json();
        const toast = document.getElementById('homeCartToast');
        const msg = document.getElementById('homeCartToastMsg');
        msg.textContent = data.message || (data.success ? 'Added to cart!' : 'Could not add item.');
        toast.style.display = 'flex';
        setTimeout(() => { toast.style.display = 'none'; }, 2800);

        if (data.success) {
            const countEl = document.getElementById('kkHeaderCartCount');
            if (countEl) {
                countEl.textContent = String((parseInt(countEl.textContent || '0', 10) || 0) + 1);
            }
        }
    } catch (err) {
        alert('Error adding item to cart.');
    } finally {
        btn.disabled = false;
        btn.textContent = origText;
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
