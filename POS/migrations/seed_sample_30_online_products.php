<?php
/**
 * Curtiss POS - Local XAMPP Sample Catalog Seeder (30 Online Products)
 * Downloads real baby/mother care images from the internet into POS/uploads/online_catalog/
 * and inserts 30 isolated online_products + categories + images + inventory + lots.
 * ZERO TOUCH to physical POS tables.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

echo "============================================================\n";
echo " SEEDING 30 SAMPLE ONLINE STORE PRODUCTS & IMAGES\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();
$uploadDir = __DIR__ . '/../uploads/online_catalog';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// Curated Unsplash baby, mother care, nursery, feeding, clothing & toy photo IDs
$unsplashPool = [
    'https://images.unsplash.com/photo-1519689680058-324335c77eba?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1522771930-78848d9293e8?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1555252333-9f8e92e65df9?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1544126592-807ade215a0b?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1566004100631-35d015d6a491?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1519340241574-2cec6aef0c01?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1513885535751-8b9238bd345a?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1584839404042-8bc21d240e91?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1516627145497-ae6968895b74?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1607453998774-d533f65dac99?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1560707303-4e980ce876ad?auto=format&fit=crop&w=700&q=80',
    'https://images.unsplash.com/photo-1594824476967-48c8b964273f?auto=format&fit=crop&w=700&q=80',
];

$products = [
    // Baby Care (main=1, subs=2,3,4)
    ['name' => 'Gentle Baby Moisturizing Lotion 300ml', 'brand' => 6, 'main' => 1, 'sub' => 3, 'cost' => 1150, 'price' => 1650, 'compare' => 1950, 'qty' => 35, 'feat' => 1, 'best' => 1, 'new' => 0, 'desc' => 'Hypoallergenic daily baby moisturizing lotion enriched with chamomile and vitamin E for soft newborn skin.'],
    ['name' => 'No-More-Tears Baby Hair & Body Wash 500ml', 'brand' => 6, 'main' => 1, 'sub' => 3, 'cost' => 1450, 'price' => 2100, 'compare' => 0, 'qty' => 28, 'feat' => 1, 'best' => 1, 'new' => 0, 'desc' => 'Soap-free, pH-balanced mild cleanser formulated specifically for delicate baby hair and skin.'],
    ['name' => 'Organic Baby Water Wipes (3x80 Pack)', 'brand' => 5, 'main' => 1, 'sub' => 2, 'cost' => 1600, 'price' => 2250, 'compare' => 2600, 'qty' => 45, 'feat' => 0, 'best' => 1, 'new' => 1, 'desc' => '99.9% purified water baby wipes free from alcohol, fragrance, and parabens.'],
    ['name' => 'Diaper Rash Barrier Cream with Zinc 100g', 'brand' => 3, 'main' => 1, 'sub' => 2, 'cost' => 1200, 'price' => 1750, 'compare' => 0, 'qty' => 24, 'feat' => 0, 'best' => 0, 'new' => 1, 'desc' => 'Fast-acting protective barrier cream that soothes redness and prevents nappy rash overnight.'],
    ['name' => 'Digital Baby Forehead & Ear Thermometer', 'brand' => 4, 'main' => 1, 'sub' => 4, 'cost' => 3200, 'price' => 4600, 'compare' => 5200, 'qty' => 15, 'feat' => 1, 'best' => 0, 'new' => 1, 'desc' => '1-second infrared reading with silent night mode and fever alert indicator.'],

    // Mother Care (main=5, subs=6,7,8)
    ['name' => 'Electric Double Breast Pump (USB Rechargeable)', 'brand' => 2, 'main' => 5, 'sub' => 7, 'cost' => 12500, 'price' => 16900, 'compare' => 19500, 'qty' => 10, 'feat' => 1, 'best' => 1, 'new' => 0, 'desc' => 'Ultra-quiet hospital-grade suction with 9 massage and expression levels and soft silicone cushions.'],
    ['name' => 'Breathable Cotton Maternity Nursing Bra', 'brand' => 1, 'main' => 5, 'sub' => 6, 'cost' => 1800, 'price' => 2650, 'compare' => 0, 'qty' => 30, 'feat' => 0, 'best' => 1, 'new' => 0, 'desc' => 'Wire-free comfort nursing bra with one-hand drop-down feeding clips and adjustable back band.'],
    ['name' => 'Disposable Honeycomb Nursing Breast Pads (60s)', 'brand' => 5, 'main' => 5, 'sub' => 7, 'cost' => 1100, 'price' => 1590, 'compare' => 1850, 'qty' => 40, 'feat' => 0, 'best' => 0, 'new' => 1, 'desc' => 'Ultra-thin leak-proof absorbent pads with breathable backing for all-day comfort.'],
    ['name' => 'Postpartum Belly Support Recovery Wrap', 'brand' => 1, 'main' => 5, 'sub' => 8, 'cost' => 2900, 'price' => 4200, 'compare' => 0, 'qty' => 18, 'feat' => 1, 'best' => 0, 'new' => 1, 'desc' => 'Gentle lumbar and abdominal compression belt designed for C-section and natural recovery.'],
    ['name' => 'Mother Care Nipple Soothing Lanolin Balm 30g', 'brand' => 5, 'main' => 5, 'sub' => 7, 'cost' => 1350, 'price' => 1950, 'compare' => 0, 'qty' => 22, 'feat' => 0, 'best' => 0, 'new' => 0, 'desc' => '100% pure medical-grade lanolin safe for mother and baby without needing to wipe off before feeds.'],

    // Feeding & Nursing (main=9, subs=10,11,12)
    ['name' => 'Natural Anti-Colic Feeding Bottle 260ml (Twin Pack)', 'brand' => 2, 'main' => 9, 'sub' => 10, 'cost' => 3600, 'price' => 4950, 'compare' => 5600, 'qty' => 26, 'feat' => 1, 'best' => 1, 'new' => 0, 'desc' => 'Breast-shaped slow-flow teat with AirFree vent designed to reduce colic, gas, and reflux.'],
    ['name' => '3-in-1 Electric Steam Bottle Sterilizer & Dryer', 'brand' => 2, 'main' => 9, 'sub' => 11, 'cost' => 14500, 'price' => 19800, 'compare' => 22500, 'qty' => 8, 'feat' => 1, 'best' => 1, 'new' => 1, 'desc' => 'Kills 99.9% of germs in 10 minutes with natural steam and HEPA-filtered hot air drying.'],
    ['name' => 'Silicone Catch-All Waterproof Baby Bib (Set of 2)', 'brand' => 4, 'main' => 9, 'sub' => 12, 'cost' => 950, 'price' => 1450, 'compare' => 0, 'qty' => 36, 'feat' => 0, 'best' => 0, 'new' => 1, 'desc' => 'BPA-free food-grade soft silicone bib with deep crumb pocket and adjustable neck buttons.'],
    ['name' => 'Foldable Compact Baby High Chair with Tray', 'brand' => 3, 'main' => 9, 'sub' => 12, 'cost' => 13800, 'price' => 18500, 'compare' => 21000, 'qty' => 9, 'feat' => 1, 'best' => 0, 'new' => 0, 'desc' => '5-point safety harness, wipe-clean seat pad, and 3-position recline for growing babies.'],
    ['name' => 'Glass Wide-Neck Feeding Bottle 160ml', 'brand' => 5, 'main' => 9, 'sub' => 10, 'cost' => 1950, 'price' => 2750, 'compare' => 0, 'qty' => 25, 'feat' => 0, 'best' => 1, 'new' => 0, 'desc' => 'Heat-resistant borosilicate glass bottle with Peristaltic Plus soft silicone nipple.'],

    // Clothing & Fashion (main=13, subs=14,15,16,17)
    ['name' => 'Newborn Organic Cotton 5-Piece Hospital Gift Set', 'brand' => 1, 'main' => 13, 'sub' => 14, 'cost' => 2600, 'price' => 3850, 'compare' => 4500, 'qty' => 22, 'feat' => 1, 'best' => 1, 'new' => 1, 'desc' => 'Includes kimono bodysuit, footed pants, cap, mittens, and swaddle wrap in 100% combed cotton.'],
    ['name' => 'Pastel Sky Blue Baby Elephant Zip Sleepsuit', 'brand' => 1, 'main' => 13, 'sub' => 17, 'cost' => 1400, 'price' => 2150, 'compare' => 0, 'qty' => 32, 'feat' => 1, 'best' => 1, 'new' => 1, 'desc' => 'Two-way concealed zip romper for quick midnight diaper changes with fold-over foot cuffs.'],
    ['name' => 'Baby Boy Denim & Polo 2-Piece Summer Outfit', 'brand' => 1, 'main' => 13, 'sub' => 15, 'cost' => 1900, 'price' => 2850, 'compare' => 3300, 'qty' => 19, 'feat' => 0, 'best' => 0, 'new' => 1, 'desc' => 'Lightweight breathable cotton polo paired with soft elastic-waist chambray shorts.'],
    ['name' => 'Baby Girl Floral Cotton Smocked Frock', 'brand' => 1, 'main' => 13, 'sub' => 16, 'cost' => 2100, 'price' => 3100, 'compare' => 0, 'qty' => 20, 'feat' => 0, 'best' => 1, 'new' => 0, 'desc' => 'Hand-smocked pastel cotton dress with matching bloomers for warm Sri Lankan weather.'],
    ['name' => 'Muslin Swaddle Blankets 120x120cm (Pack of 3)', 'brand' => 1, 'main' => 13, 'sub' => 14, 'cost' => 2200, 'price' => 3250, 'compare' => 3800, 'qty' => 28, 'feat' => 1, 'best' => 0, 'new' => 0, 'desc' => 'Pre-washed ultra-soft bamboo-cotton muslin wraps for swaddling, nursing cover, or stroller shade.'],

    // Toys & Learning (main=18, subs=19,20,21)
    ['name' => 'Cuddly Sky Blue Baby Elephant Plush Toy 30cm', 'brand' => 1, 'main' => 18, 'sub' => 19, 'cost' => 1250, 'price' => 1950, 'compare' => 0, 'qty' => 30, 'feat' => 1, 'best' => 1, 'new' => 1, 'desc' => 'Super-soft embroidered plush elephant safe from birth with zero detachable plastic parts.'],
    ['name' => 'Musical Piano Kick & Play Baby Activity Gym', 'brand' => 3, 'main' => 18, 'sub' => 20, 'cost' => 6200, 'price' => 8900, 'compare' => 10500, 'qty' => 12, 'feat' => 1, 'best' => 1, 'new' => 0, 'desc' => 'Padded tummy-time playmat with detachable musical kick piano and 5 sensory hanging rattles.'],
    ['name' => 'Soft Silicone Stacking Cups & Sensory Rings', 'brand' => 4, 'main' => 18, 'sub' => 21, 'cost' => 1300, 'price' => 1990, 'compare' => 0, 'qty' => 27, 'feat' => 0, 'best' => 0, 'new' => 1, 'desc' => 'Chew-safe pastel stacking cups for bath time, color recognition, and fine motor skills.'],
    ['name' => 'Wooden Alphabet & Animal Building Blocks (40pcs)', 'brand' => 1, 'main' => 18, 'sub' => 21, 'cost' => 2100, 'price' => 3150, 'compare' => 3600, 'qty' => 16, 'feat' => 0, 'best' => 0, 'new' => 0, 'desc' => 'Smooth rounded beechwood blocks painted with non-toxic water-based child-safe dyes.'],
    ['name' => 'High-Contrast Crinkle Soft Cloth Baby Book', 'brand' => 4, 'main' => 18, 'sub' => 19, 'cost' => 850, 'price' => 1350, 'compare' => 0, 'qty' => 34, 'feat' => 0, 'best' => 1, 'new' => 1, 'desc' => 'Machine-washable sensory cloth book with crinkle pages and peek-a-boo flaps.'],

    // Nursery & Travel (main=22, subs=23,24,25)
    ['name' => 'Lightweight Cabin-Fold Baby Travel Stroller', 'brand' => 3, 'main' => 22, 'sub' => 23, 'cost' => 26500, 'price' => 34900, 'compare' => 39500, 'qty' => 8, 'feat' => 1, 'best' => 1, 'new' => 0, 'desc' => 'One-hand compact fold stroller with UPF 50+ sun canopy, full recline, and under-seat basket.'],
    ['name' => 'Ergonomic 360° Breathable Mesh Baby Carrier', 'brand' => 3, 'main' => 22, 'sub' => 25, 'cost' => 5800, 'price' => 8200, 'compare' => 9500, 'qty' => 14, 'feat' => 1, 'best' => 0, 'new' => 1, 'desc' => 'Hip-healthy M-position ergonomic carrier with padded lumbar support for newborn to 15kg.'],
    ['name' => 'Foldable Mosquito Net Baby Bassinet Bed', 'brand' => 1, 'main' => 22, 'sub' => 24, 'cost' => 4200, 'price' => 5950, 'compare' => 0, 'qty' => 17, 'feat' => 0, 'best' => 1, 'new' => 0, 'desc' => 'Portable breathable mesh travel crib with soft mattress pad and musical mobile toy.'],
    ['name' => '360° Isofix Convertible Infant Car Seat (0–36kg)', 'brand' => 3, 'main' => 22, 'sub' => 23, 'cost' => 34000, 'price' => 44500, 'compare' => 49900, 'qty' => 6, 'feat' => 1, 'best' => 0, 'new' => 1, 'desc' => 'Side-impact protection, 360-degree swivel base, and plush newborn head support cushion.'],
    ['name' => 'Waterproof Quilted Baby Cot Mattress Protector', 'brand' => 1, 'main' => 22, 'sub' => 24, 'cost' => 1750, 'price' => 2550, 'compare' => 0, 'qty' => 29, 'feat' => 0, 'best' => 0, 'new' => 0, 'desc' => '100% cotton top layer with noiseless breathable waterproof TPU backing for standard cots.'],
];

function downloadOrFallbackImage(string $url, string $destPath, string $label): bool
{
    if (file_exists($destPath) && @getimagesize($destPath) !== false) {
        return true;
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        ]);
        $bin = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300 && !empty($bin)) {
            file_put_contents($destPath, $bin);
            if (@getimagesize($destPath) !== false) {
                return true;
            }
            @unlink($destPath);
        }
    }

    // Clean GD fallback if network blocks a specific URL
    if (function_exists('imagecreatetruecolor')) {
        $im = imagecreatetruecolor(600, 600);
        $bg = imagecolorallocate($im, 235, 247, 255);
        $fg = imagecolorallocate($im, 0, 75, 155);
        imagefill($im, 0, 0, $bg);
        imagestring($im, 5, 60, 290, substr($label, 0, 42), $fg);
        imagejpeg($im, $destPath, 88);
        imagedestroy($im);
        return true;
    }

    return false;
}

$inserted = 0;
$skipped = 0;

$checkStmt = $db->prepare("SELECT `id` FROM `online_products` WHERE `slug` = :slug LIMIT 1");
$prodIns = $db->prepare("
    INSERT INTO `online_products` (
        `brand_id`, `main_category_id`, `name`, `title`, `slug`,
        `short_description`, `description`, `cost_price`, `selling_price`,
        `barcode`, `seo_title`, `seo_description`, `featured_image`,
        `is_featured`, `is_bestseller`, `is_new_arrival`, `status`, `created_at`
    ) VALUES (
        :bid, :mcid, :name, :title, :slug,
        :short, :desc, :cost, :price,
        :bc, :stitle, :sdesc, :fimg,
        :feat, :best, :newarr, 'active', NOW()
    )
");
$mapIns = $db->prepare("INSERT IGNORE INTO `online_product_category_mappings` (`product_id`, `category_id`, `is_main`) VALUES (:pid, :cid, :ismain)");
$imgIns = $db->prepare("INSERT INTO `online_product_images` (`product_id`, `variant_id`, `image_path`, `sort_order`, `is_featured`, `created_at`) VALUES (:pid, NULL, :path, 0, 1, NOW())");
$invIns = $db->prepare("INSERT INTO `online_inventory` (`online_product_id`, `online_variant_id`, `quantity`, `reserved_quantity`, `created_at`) VALUES (:pid, NULL, :qty, 0.00, NOW())");
$lotIns = $db->prepare("INSERT INTO `online_stock_lots` (`online_product_id`, `online_variant_id`, `lot_number`, `unit_cost`, `initial_quantity`, `remaining_quantity`, `status`, `created_at`) VALUES (:pid, NULL, :lot, :cost, :iqty, :rqty, 'active', NOW())");
$varIns = $db->prepare("
    INSERT INTO `online_product_variants` (
        `product_id`, `online_product_id`, `sku`, `barcode`, `cost_price`, `selling_price`, `compare_at_price`,
        `attribute_summary`, `combination_hash`, `is_enabled`, `created_at`
    ) VALUES (
        :pid, :opid, :sku, :bc, :cost, :price, :cmp,
        :attr, :hash, 1, NOW()
    )
");

// Clean up any partial rows from interrupted prior run
$db->exec("DELETE FROM `online_products` WHERE `slug` IN ('gentle-baby-moisturizing-lotion-300ml', 'organic-baby-water-wipes-3x80-pack') AND `id` NOT IN (SELECT DISTINCT `online_product_id` FROM `online_product_variants` WHERE `online_product_id` IS NOT NULL)");

foreach ($products as $idx => $p) {
    $num = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
    $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $p['name']), '-'));

    $checkStmt->execute([':slug' => $slug]);
    if ($checkStmt->fetchColumn()) {
        $skipped++;
        continue;
    }

    $imgUrl = $unsplashPool[$idx % count($unsplashPool)];
    $relImgPath = "uploads/online_catalog/sample_prod_{$num}.jpg";
    $absImgPath = $uploadDir . "/sample_prod_{$num}.jpg";
    downloadOrFallbackImage($imgUrl, $absImgPath, $p['name']);

    $barcode = 'KK-ONL-' . $num . '-' . substr((string)crc32($slug), 0, 4);
    $seoTitle = $p['name'] . ' | Kandy Kids Sri Lanka';

    $prodIns->execute([
        ':bid'    => $p['brand'],
        ':mcid'   => $p['main'],
        ':name'   => $p['name'],
        ':title'  => $p['name'],
        ':slug'   => $slug,
        ':short'  => $p['desc'],
        ':desc'   => $p['desc'] . ' 100% genuine product available with island-wide Sri Lanka delivery from Kandy Kids.',
        ':cost'   => $p['cost'],
        ':price'  => $p['price'],
        ':bc'     => $barcode,
        ':stitle' => $seoTitle,
        ':sdesc'  => $p['desc'],
        ':fimg'   => $relImgPath,
        ':feat'   => $p['feat'],
        ':best'   => $p['best'],
        ':newarr' => $p['new'],
    ]);
    $pid = (int)$db->lastInsertId();

    $mapIns->execute([':pid' => $pid, ':cid' => $p['main'], ':ismain' => 1]);
    $mapIns->execute([':pid' => $pid, ':cid' => $p['sub'], ':ismain' => 0]);
    $imgIns->execute([':pid' => $pid, ':path' => $relImgPath]);
    $invIns->execute([':pid' => $pid, ':qty' => $p['qty']]);
    $lotIns->execute([
        ':pid'  => $pid,
        ':lot'  => "LOT-SEED-{$num}-" . date('Ymd'),
        ':cost' => $p['cost'],
        ':iqty' => $p['qty'],
        ':rqty' => $p['qty'],
    ]);

    // Add default variant with compare_at_price for discounted items
    if ($p['compare'] > 0) {
        $varIns->execute([
            ':pid'   => $pid,
            ':opid'  => $pid,
            ':sku'   => "SKU-KK-{$num}-STD",
            ':bc'    => $barcode . '-V1',
            ':cost'  => $p['cost'],
            ':price' => $p['price'],
            ':cmp'   => $p['compare'],
            ':attr'  => 'Standard Edition',
            ':hash'  => md5($pid . '-std'),
        ]);
        // Also seed variant inventory so product detail shows live variant stock
        $vid = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO `online_inventory` (`online_product_id`, `online_variant_id`, `quantity`, `reserved_quantity`, `created_at`) VALUES (:pid, :vid, :qty, 0.00, NOW())")
           ->execute([':pid' => $pid, ':vid' => $vid, ':qty' => $p['qty']]);
    }

    $inserted++;
    echo "  [OK] #{$num} {$p['name']} (LKR " . number_format($p['price'], 2) . ") -> {$relImgPath}\n";
}

echo "\n============================================================\n";
echo " SEED COMPLETE: {$inserted} inserted, {$skipped} already existed\n";
echo "============================================================\n";
