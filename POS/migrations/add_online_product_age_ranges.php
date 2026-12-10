<?php
/**
 * Curtiss POS - Online Product Age Ranges Migration
 * Creates `online_product_age_ranges` mapping table and seeds initial age ranges for existing products.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Database.php';

echo "============================================================\n";
echo " MIGRATION: ONLINE PRODUCT AGE RANGES\n";
echo "============================================================\n\n";

$db = Database::getInstance()->getConnection();

try {
    $db->exec("
        CREATE TABLE IF NOT EXISTS `online_product_age_ranges` (
            `product_id` INT UNSIGNED NOT NULL,
            `age_range` VARCHAR(30) NOT NULL,
            PRIMARY KEY (`product_id`, `age_range`),
            INDEX `idx_opar_age` (`age_range`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "  [OK] Table 'online_product_age_ranges' is ready.\n";

    // Seed initial age ranges for existing active products if table is empty
    $cnt = (int)$db->query("SELECT COUNT(*) FROM `online_product_age_ranges`")->fetchColumn();
    if ($cnt === 0) {
        $prods = $db->query("SELECT `id`, `main_category_id`, `name` FROM `online_products` WHERE `deleted_at` IS NULL")->fetchAll(PDO::FETCH_ASSOC);
        $ins = $db->prepare("INSERT IGNORE INTO `online_product_age_ranges` (`product_id`, `age_range`) VALUES (:pid, :age)");
        foreach ($prods as $p) {
            $mc = (int)$p['main_category_id'];
            $nameLower = strtolower((string)$p['name']);
            $ages = [];
            if ($mc === 5 || str_contains($nameLower, 'mother') || str_contains($nameLower, 'maternity') || str_contains($nameLower, 'breast') || str_contains($nameLower, 'postpartum')) {
                $ages = ['mother'];
            } elseif (str_contains($nameLower, 'newborn') || str_contains($nameLower, 'hospital') || str_contains($nameLower, 'swaddle')) {
                $ages = ['0-3m', '3-6m'];
            } elseif ($mc === 18 || str_contains($nameLower, 'blocks') || str_contains($nameLower, 'book') || str_contains($nameLower, 'stacking')) {
                $ages = ['6-12m', '1-3y', '3-5y'];
            } elseif ($mc === 22 || $mc === 1 || $mc === 9) {
                $ages = ['0-3m', '3-6m', '6-12m', '1-3y'];
            } else {
                $ages = ['0-3m', '3-6m', '6-12m', '1-3y', '3-5y'];
            }
            foreach ($ages as $a) {
                $ins->execute([':pid' => (int)$p['id'], ':age' => $a]);
            }
        }
        echo "  [OK] Seeded initial age ranges for existing online products.\n";
    }
} catch (Throwable $e) {
    echo "  [ERROR] " . $e->getMessage() . "\n";
    exit(1);
}
