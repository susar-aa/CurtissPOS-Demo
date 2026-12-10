<?php
/**
 * Curtiss POS - Dynamic Storefront XML Sitemap
 * Stage 10: SEO & Indexing
 */

declare(strict_types=1);

header('Content-Type: application/xml; charset=utf-8');

require_once __DIR__ . '/../POS/config/config.php';
require_once __DIR__ . '/../POS/core/Database.php';
require_once __DIR__ . '/../POS/core/OnlineStorefront.php';

$seo = OnlineStorefront::getSeoDefaults();
$baseUrl = 'https://' . ($seo['store_domain'] ?: 'demo.trycurtiss.com');

echo OnlineStorefront::renderSitemapXml($baseUrl);
