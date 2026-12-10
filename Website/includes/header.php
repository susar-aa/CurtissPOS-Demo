<?php
/**
 * Curtiss POS - Website Header Component
 * Redesigned with Kandy Kids Sky Blue & Royal Navy Baby-Care Theme
 * Features: Live Cart Badge, Category Dropdown, Mobile Hamburger Drawer & SEO Tags
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/../../POS/core/OnlineStorefront.php';

$loggedInCustomer = WebAuth::getCustomer();
$pageTitle = $seoTitle ?? ($pageTitle ?? 'CurtissPOS — Computer & Tech Store');
$metaDesc = $seoDescription ?? 'Shop genuine laptops, desktops, components, and tech accessories online in Sri Lanka with island-wide delivery from CurtissPOS.';
$metaRobots = $robotsMeta ?? 'index, follow';
$csrfToken = WebAuth::getCsrfToken();
$isHomeFull = !empty($fullWidthHome);

// Compute live cart item count
$headerCartCount = 0;
try {
    $dbHdr = Database::getInstance()->getConnection();
    $hdrCid = $loggedInCustomer ? (int)$loggedInCustomer['id'] : null;
    $hdrToken = WebAuth::getToken();
    if ($hdrCid) {
        $cSt = $dbHdr->prepare("
            SELECT COALESCE(SUM(ci.`quantity`), 0)
            FROM `online_cart_items` ci
            INNER JOIN `online_cart` c ON c.`id` = ci.`cart_id`
            WHERE c.`customer_id` = :cid
        ");
        $cSt->execute([':cid' => $hdrCid]);
        $headerCartCount = (int)$cSt->fetchColumn();
    } elseif ($hdrToken) {
        $cSt = $dbHdr->prepare("
            SELECT COALESCE(SUM(ci.`quantity`), 0)
            FROM `online_cart_items` ci
            INNER JOIN `online_cart` c ON c.`id` = ci.`cart_id`
            WHERE c.`session_token` = :tok
        ");
        $cSt->execute([':tok' => $hdrToken]);
        $headerCartCount = (int)$cSt->fetchColumn();
    }
} catch (Throwable $e) {
    $headerCartCount = 0;
}

// Fetch active categories for header dropdown & mobile drawer
$headerCategories = [];
try {
    $allCats = OnlineStorefront::getPublicCategories();
    foreach ($allCats as $cat) {
        if (empty($cat['parent_id'])) {
            $headerCategories[] = $cat;
        }
    }
} catch (Throwable $e) {
    $headerCategories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/images/favicon-192x192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/images/apple-touch-icon.png">
    <meta name="description" content="<?= htmlspecialchars($metaDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots" content="<?= htmlspecialchars($metaRobots, ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($canonicalUrl)): ?>
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php if (!empty($jsonLdSchema)): ?>
    <script type="application/ld+json"><?= json_encode($jsonLdSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
    <?php endif; ?>
    <?php if (!empty($jsonLdExtra)): ?>
    <script type="application/ld+json"><?= json_encode($jsonLdExtra, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
    <?php endif; ?>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --kk-bg: #ffffff;
            --kk-ice: #eef8ff;
            --kk-ice-soft: #f5fbff;
            --kk-sky: #00a8f3;
            --kk-sky-dark: #0088cc;
            --kk-navy: #004b9b;
            --kk-surface: #ffffff;
            --kk-border: #d8ecf8;
            --kk-border-focus: #00a8f3;
            --kk-text: #0f2942;
            --kk-text-muted: #5b728a;
            --kk-primary: #00a8f3;
            --kk-primary-hover: #004b9b;
            --kk-accent-green: #15803d;
            --kk-accent-green-bg: #dcfce7;
            --kk-accent-red: #b91c1c;
            --kk-accent-red-bg: #fee2e2;
            --kk-shadow-sm: 0 2px 8px rgba(0, 75, 155, 0.05);
            --kk-shadow: 0 8px 24px rgba(0, 75, 155, 0.08);
            --kk-shadow-lg: 0 18px 40px rgba(0, 75, 155, 0.12);
            --kk-font: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'SF Pro Text', 'SF Pro Display', sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--kk-font);
            background-color: var(--kk-bg);
            color: var(--kk-text);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            padding-left: 72px;
        }

        /* Top Announcement Strip */
        .kk-announcement {
            background: linear-gradient(90deg, #004b9b 0%, #008cd6 50%, #004b9b 100%);
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 700;
            padding: 7px 16px;
            text-align: center;
            letter-spacing: 0.02em;
        }

        /* Collapsible Hover-Expand Sidebar */
        .kk-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 72px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-right: 1px solid #e2eff9;
            box-shadow: 4px 0 20px rgba(0, 75, 155, 0.05);
            z-index: 1100;
            display: flex;
            flex-direction: column;
            padding: 14px 12px;
            transition: width 0.24s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.24s ease;
            overflow-x: hidden;
            overflow-y: auto;
            scrollbar-width: none;
        }

        .kk-sidebar::-webkit-scrollbar {
            display: none;
        }

        .kk-sidebar:hover,
        .kk-sidebar.is-expanded {
            width: 256px;
            box-shadow: 14px 0 38px rgba(0, 75, 155, 0.14);
        }

        .kk-sb-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--kk-text);
            padding: 4px 2px 14px;
            margin-bottom: 10px;
            border-bottom: 1px solid #eaf4fc;
            flex-shrink: 0;
            min-width: 0;
        }

        .kk-brand-logo-img {
            width: 44px;
            height: 44px;
            min-width: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #004b9b;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(0, 75, 155, 0.14);
        }

        .kk-brand-text {
            display: flex;
            flex-direction: column;
            white-space: nowrap;
            opacity: 0;
            transform: translateX(-6px);
            transition: opacity 0.18s ease, transform 0.18s ease;
            pointer-events: none;
        }

        .kk-sidebar:hover .kk-brand-text,
        .kk-sidebar.is-expanded .kk-brand-text {
            opacity: 1;
            transform: translateX(0);
            pointer-events: auto;
        }

        .kk-brand-name {
            font-weight: 800;
            font-size: 16.5px;
            letter-spacing: -0.02em;
            line-height: 1.15;
            color: var(--kk-navy);
        }

        .kk-brand-sub {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--kk-sky-dark);
        }

        .kk-sb-nav {
            display: flex;
            flex-direction: column;
            gap: 6px;
            list-style: none;
            flex: 1;
        }

        .kk-sb-link {
            position: relative;
            display: flex;
            align-items: center;
            gap: 13px;
            height: 44px;
            padding: 0 12px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--kk-text-muted);
            font-size: 13.5px;
            font-weight: 700;
            background: transparent;
            border: none;
            width: 100%;
            cursor: pointer;
            font-family: inherit;
            transition: background 0.15s ease, color 0.15s ease;
            white-space: nowrap;
        }

        .kk-sb-link:hover {
            background: var(--kk-ice);
            color: var(--kk-navy);
        }

        .kk-sb-link.active {
            background: linear-gradient(135deg, #e6f5ff 0%, #d4eeff 100%);
            color: var(--kk-navy);
        }

        .kk-sb-link.active .kk-sb-icon {
            color: var(--kk-sky-dark);
        }

        .kk-sb-icon {
            width: 24px;
            min-width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: relative;
            flex-shrink: 0;
        }

        .kk-sb-label {
            opacity: 0;
            transform: translateX(-6px);
            transition: opacity 0.16s ease, transform 0.16s ease;
            overflow: hidden;
            text-overflow: ellipsis;
            flex: 1;
            text-align: left;
        }

        .kk-sidebar:hover .kk-sb-label,
        .kk-sidebar.is-expanded .kk-sb-label {
            opacity: 1;
            transform: translateX(0);
        }

        .kk-sb-chevron {
            opacity: 0;
            transition: opacity 0.16s ease, transform 0.2s ease;
            flex-shrink: 0;
        }

        .kk-sidebar:hover .kk-sb-chevron,
        .kk-sidebar.is-expanded .kk-sb-chevron {
            opacity: 1;
        }

        .kk-sb-cat-group.open .kk-sb-chevron {
            transform: rotate(180deg);
        }

        .kk-sb-submenu {
            display: none;
            flex-direction: column;
            gap: 3px;
            padding: 4px 0 6px 40px;
        }

        .kk-sidebar:hover .kk-sb-cat-group.open .kk-sb-submenu,
        .kk-sidebar.is-expanded .kk-sb-cat-group.open .kk-sb-submenu {
            display: flex;
        }

        .kk-sb-sublink {
            padding: 6px 10px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--kk-text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: background 0.12s ease, color 0.12s ease;
        }

        .kk-sb-sublink:hover {
            background: var(--kk-ice);
            color: var(--kk-navy);
        }

        .kk-sb-bottom {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #eaf4fc;
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex-shrink: 0;
        }

        .kk-cart-count-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            background: var(--kk-sky);
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 800;
            line-height: 1;
            position: absolute;
            top: -5px;
            right: -7px;
            border: 2px solid #ffffff;
            transition: all 0.18s ease;
        }

        .kk-sb-link-primary {
            background: linear-gradient(135deg, #00a8f3 0%, #0077cc 100%);
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(0, 168, 243, 0.22);
        }

        .kk-sb-link-primary:hover {
            background: linear-gradient(135deg, #004b9b 0%, #003875 100%);
            color: #ffffff !important;
        }

        .kk-sb-link-danger {
            color: #dc2626 !important;
        }

        .kk-sb-link-danger:hover {
            background: #fee2e2 !important;
            color: #b91c1c !important;
        }

        /* Mobile Top Header (shown <= 860px) */
        .kk-mobile-navbar {
            display: none;
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid #e6f3fc;
            box-shadow: 0 4px 16px rgba(0, 75, 155, 0.05);
        }

        .kk-nav-container {
            padding: 0 14px;
            height: 62px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .kk-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--kk-text);
            flex-shrink: 0;
        }

        .kk-nav-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .kk-mobile-toggle {
            display: inline-flex;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid var(--kk-border);
            background: #ffffff;
            color: var(--kk-navy);
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .kk-mobile-drawer {
            display: none;
            background: #ffffff;
            border-bottom: 1px solid var(--kk-border);
            padding: 14px 20px 18px;
            flex-direction: column;
            gap: 10px;
        }

        .kk-mobile-drawer.open {
            display: flex;
        }

        .kk-dropdown-link {
            padding: 8px 12px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            color: var(--kk-navy);
            transition: background 0.12s ease;
        }

        .kk-dropdown-link:hover {
            background: var(--kk-ice);
            color: var(--kk-sky-dark);
        }

        .kk-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 19px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.18s ease;
            border: 1px solid transparent;
            line-height: 1.2;
        }

        .kk-btn-primary {
            background: linear-gradient(135deg, #00a8f3 0%, #0077cc 100%);
            color: #ffffff;
            border-color: #0095e0;
            box-shadow: 0 4px 12px rgba(0, 168, 243, 0.25);
        }

        .kk-btn-primary:hover {
            background: linear-gradient(135deg, #004b9b 0%, #003875 100%);
            border-color: #004b9b;
            transform: translateY(-1px);
        }

        .kk-btn-secondary {
            background: #ffffff;
            color: var(--kk-navy);
            border-color: var(--kk-border);
        }

        .kk-btn-secondary:hover {
            background: var(--kk-ice);
            border-color: var(--kk-sky);
        }

        .kk-btn-danger {
            background: #fee2e2;
            color: #dc2626;
            border-color: #fca5a5;
        }

        .kk-btn-danger:hover {
            background: #fecaca;
        }

        .kk-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }

        .kk-badge-green {
            background: var(--kk-accent-green-bg);
            color: var(--kk-accent-green);
        }

        .kk-badge-blue {
            background: #dff3ff;
            color: var(--kk-navy);
        }

        .kk-badge-gray {
            background: #f1f5f9;
            color: #475569;
        }

        .kk-main-wrap {
            flex: 1;
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
            padding: 32px 20px;
        }

        .kk-main-full {
            flex: 1;
            width: 100%;
            margin: 0;
            padding: 0;
        }

        @media (max-width: 860px) {
            body {
                padding-left: 0;
            }
            .kk-sidebar {
                display: none;
            }
            .kk-mobile-navbar {
                display: block;
            }
            .kk-main-wrap {
                padding: 20px 16px;
            }
            .kk-brand-logo-img {
                width: 38px;
                height: 38px;
                min-width: 38px;
            }
            .kk-hide-sm {
                display: none;
            }
            .kk-cart-count-pill {
                position: static;
                border: none;
            }
        }
    </style>
</head>
<body>
<?php $currentScript = basename($_SERVER['PHP_SELF'] ?? 'index.php'); ?>

    <!-- Desktop Collapsible Icon-Rail Sidebar (Expands on Hover, Collapses Automatically) -->
    <aside class="kk-sidebar" id="kkSidebar" aria-label="Main Navigation" onmouseleave="var g=document.getElementById('sbCatGroup'); if(g) g.classList.remove('open');">
        <a href="index.php" class="kk-sb-brand" title="CurtissPOS — Computer &amp; Tech Store">
            <img src="../Curtiss-bg-removed.png" alt="CurtissPOS Logo" class="kk-brand-logo-img" style="object-fit: contain;">
            <div class="kk-brand-text">
                <span class="kk-brand-name">CurtissPOS</span>
                <span class="kk-brand-sub">Computer &amp; Tech Store</span>
            </div>
        </a>

        <ul class="kk-sb-nav">
            <li>
                <a href="index.php" class="kk-sb-link <?= $currentScript === 'index.php' ? 'active' : '' ?>" title="Home">
                    <span class="kk-sb-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    </span>
                    <span class="kk-sb-label">Home</span>
                </a>
            </li>
            <li>
                <a href="shop.php" class="kk-sb-link <?= $currentScript === 'shop.php' ? 'active' : '' ?>" title="Shop">
                    <span class="kk-sb-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                    </span>
                    <span class="kk-sb-label">Shop</span>
                </a>
            </li>
            <li class="kk-sb-cat-group" id="sbCatGroup">
                <button type="button" class="kk-sb-link" title="Categories" onclick="document.getElementById('sbCatGroup').classList.toggle('open')">
                    <span class="kk-sb-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect></svg>
                    </span>
                    <span class="kk-sb-label">Categories</span>
                    <svg class="kk-sb-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </button>
                <div class="kk-sb-submenu">
                    <a href="shop.php" class="kk-sb-sublink">All Computer &amp; Tech</a>
                    <?php foreach ($headerCategories as $hCat): ?>
                        <a href="shop.php?category=<?= urlencode($hCat['slug']) ?>" class="kk-sb-sublink">
                            <?= htmlspecialchars($hCat['name'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </li>
            <li>
                <a href="track.php" class="kk-sb-link <?= $currentScript === 'track.php' ? 'active' : '' ?>" title="Track Delivery">
                    <span class="kk-sb-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                    </span>
                    <span class="kk-sb-label">Track Delivery</span>
                </a>
            </li>
            <li>
                <button type="button" class="kk-sb-link" title="Branches" onclick="alert('Visit our physical stores: Main Branch (Kurunegala, Sri Lanka) & Colombo Branch.');">
                    <span class="kk-sb-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    </span>
                    <span class="kk-sb-label">Branches</span>
                </button>
            </li>
        </ul>

        <div class="kk-sb-bottom">
            <a href="cart.php" class="kk-sb-link <?= $currentScript === 'cart.php' ? 'active' : '' ?>" title="Cart">
                <span class="kk-sb-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span id="kkHeaderCartCount" class="kk-cart-count-pill"><?= $headerCartCount ?></span>
                </span>
                <span class="kk-sb-label">Cart</span>
            </a>

            <?php if ($loggedInCustomer): ?>
                <a href="profile.php" class="kk-sb-link kk-sb-link-primary" title="My Account">
                    <span class="kk-sb-icon">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </span>
                    <span class="kk-sb-label"><?= htmlspecialchars(!empty($loggedInCustomer['name']) && $loggedInCustomer['name'] !== 'Online Customer' ? $loggedInCustomer['name'] : $loggedInCustomer['phone'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
                <a href="logout.php" class="kk-sb-link kk-sb-link-danger" title="Sign Out">
                    <span class="kk-sb-icon">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                    </span>
                    <span class="kk-sb-label">Sign Out</span>
                </a>
            <?php else: ?>
                <a href="login.php" class="kk-sb-link kk-sb-link-primary" title="Sign In">
                    <span class="kk-sb-icon">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                            <polyline points="10 17 15 12 10 7"></polyline>
                            <line x1="15" y1="12" x2="3" y2="12"></line>
                        </svg>
                    </span>
                    <span class="kk-sb-label">Sign In</span>
                </a>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Announcement Bar -->
    <div class="kk-announcement">
        100% Genuine Mother &amp; Baby Care • Free Island-Wide Delivery Over LKR 10,000 • Safe Online, KOKO &amp; COD Payments
    </div>

    <!-- Mobile Navigation Header (<= 860px) -->
    <header class="kk-mobile-navbar">
        <div class="kk-nav-container">
            <a href="index.php" class="kk-brand">
                <img src="../Curtiss-bg-removed.png" alt="CurtissPOS Logo" class="kk-brand-logo-img" style="object-fit: contain;">
                <div style="display: flex; flex-direction: column;">
                    <span class="kk-brand-name">CurtissPOS</span>
                    <span class="kk-brand-sub">Computer &amp; Tech Store</span>
                </div>
            </a>

            <div class="kk-nav-right">
                <a href="cart.php" class="kk-btn kk-btn-secondary" title="View Cart" style="padding: 8px 12px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span class="kk-cart-count-pill"><?= $headerCartCount ?></span>
                </a>
                <?php if ($loggedInCustomer): ?>
                    <a href="profile.php" class="kk-btn kk-btn-primary" title="View Account & Orders" style="padding: 8px 12px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="kk-btn kk-btn-primary" style="padding: 8px 14px;">Sign In</a>
                <?php endif; ?>

                <button type="button" class="kk-mobile-toggle" aria-label="Toggle Menu" onclick="document.getElementById('kkMobileDrawer').classList.toggle('open')">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                </button>
            </div>
        </div>

        <!-- Mobile Slide-Down Drawer -->
        <nav id="kkMobileDrawer" class="kk-mobile-drawer">
            <a href="index.php" class="kk-dropdown-link">Home</a>
            <a href="shop.php" class="kk-dropdown-link">Shop All Products</a>
            <?php foreach (array_slice($headerCategories, 0, 5) as $mCat): ?>
                <a href="shop.php?category=<?= urlencode($mCat['slug']) ?>" class="kk-dropdown-link" style="padding-left: 22px; font-weight: 600; color: #5b728a;">
                    &bull; <?= htmlspecialchars($mCat['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
            <a href="cart.php" class="kk-dropdown-link">Cart &amp; Checkout</a>
            <a href="track.php" class="kk-dropdown-link">Track Delivery</a>
            <?php if ($loggedInCustomer): ?>
                <a href="profile.php" class="kk-dropdown-link">My Account</a>
                <a href="logout.php" class="kk-dropdown-link" style="color: #dc2626;">Sign Out</a>
            <?php else: ?>
                <a href="login.php" class="kk-dropdown-link">Sign In with Phone OTP</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="<?= $isHomeFull ? 'kk-main-full' : 'kk-main-wrap' ?>">
