<?php
/**
 * Curtiss POS - Online Storefront CMS, SEO, Verified Reviews & WhatsApp Controller
 * Stage 10: Public E-Commerce Storefront, CMS/SEO, Verified Reviews & WhatsApp Foundation
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/OnlineContext.php';
require_once __DIR__ . '/core/OnlineStorefront.php';
require_once __DIR__ . '/core/OnlineReviews.php';
require_once __DIR__ . '/core/OnlineWhatsApp.php';
require_once __DIR__ . '/core/View.php';

// Enforce backend access boundary (Super Admin, Admin, Manager)
OnlineContext::requireAccess();

$pageTitle = 'Storefront CMS, Reviews & WhatsApp';
$user = Auth::user();
$db = Database::getInstance()->getConnection();

$sections = OnlineStorefront::getHomepageSections(false);
$banners = OnlineStorefront::getBanners(false);
$seoDefaults = OnlineStorefront::getSeoDefaults();
$reviewsData = OnlineReviews::getAdminReviews([], 1, 25);
$waConfig = OnlineWhatsApp::getConfig();
$waTemplates = OnlineWhatsApp::getTemplates();
$waLogsData = OnlineWhatsApp::getLogs([], 1, 25);

$activeProductsCount = (int)$db->query("SELECT COUNT(*) FROM `online_products` WHERE `status` = 'active' AND `deleted_at` IS NULL")->fetchColumn();
$pendingReviewsCount = (int)$db->query("SELECT COUNT(*) FROM `online_product_reviews` WHERE `moderation_status` = 'pending' AND `deleted_at` IS NULL")->fetchColumn();

View::renderOnline('online/website', [
    'user'                => $user,
    'sections'            => $sections,
    'banners'             => $banners,
    'seoDefaults'         => $seoDefaults,
    'reviewsData'         => $reviewsData,
    'waConfig'            => $waConfig,
    'waTemplates'         => $waTemplates,
    'waLogsData'          => $waLogsData,
    'activeProductsCount' => $activeProductsCount,
    'pendingReviewsCount' => $pendingReviewsCount,
], $pageTitle);
