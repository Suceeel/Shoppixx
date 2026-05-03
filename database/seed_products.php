<?php
/**
 * Seeds 20 products using filenames from assets/uploads/ (repeats images in a cycle).
 * Ensures default-product.jpg exists (copied from first upload if missing).
 *
 * Run from project root: php database/seed_products.php
 */
require_once __DIR__ . '/../includes/config.php';

$uploadDir = realpath(__DIR__ . '/../assets/uploads/');
if ($uploadDir === false || !is_dir($uploadDir)) {
    die("Uploads folder missing. Expected: assets/uploads/\n");
}

$found = [];
foreach (glob($uploadDir . DIRECTORY_SEPARATOR . '*') as $f) {
    if (is_file($f) && preg_match('/\.(jpe?g|png|webp|gif)$/i', $f)) {
        $found[] = basename($f);
    }
}
if ($found === []) {
    die("No images in assets/uploads. Add some images first.\n");
}

$defaultPath = $uploadDir . DIRECTORY_SEPARATOR . 'default-product.jpg';
if (!is_file($defaultPath)) {
    $src = $uploadDir . DIRECTORY_SEPARATOR . $found[0];
    if (!@copy($src, $defaultPath)) {
        die("Could not create default-product.jpg\n");
    }
    echo "Created default-product.jpg from {$found[0]}\n";
}

$pool = array_values(array_filter($found, static fn ($n) => strcasecmp($n, 'default-product.jpg') !== 0));
if ($pool === []) {
    $pool = $found;
}

$categories = ['Smartphones', 'Watches', 'Gaming Accessories', 'Electronics', 'Audio', 'Accessories'];
$names = [
    'NovaPhone X1', 'PixelEdge Pro', 'SoundWave Buds', 'ChronoFit Smartwatch', 'GameDeck Pro Console',
    'ThunderPad Controller', 'VisionTab Air', 'Pulse Speaker Mini', 'AeroLuxe Earbuds', 'NightGuard Router',
    'CrystalView Monitor', 'TravelCharge Brick', 'StreamStick 4K', 'MechKey RGB', 'DroneEye Nano',
    'FlexCam 360', 'PowerVault Bank', 'WaveLink Headset', 'SteelSeries Mat', 'IceCool RGB Fan',
];

$db->begin_transaction();
try {
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    $db->query('TRUNCATE TABLE product_images');
    $db->query('DELETE FROM products');
    $db->query('ALTER TABLE products AUTO_INCREMENT = 1');
    $db->query('SET FOREIGN_KEY_CHECKS=1');

    $stmt = $db->prepare(
        'INSERT INTO products (name, description, price, category, image, stock, brand_id) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $n = count($names);
    for ($i = 0; $i < $n; $i++) {
        $img = $pool[$i % count($pool)];
        $cat = $categories[$i % count($categories)];
        $brand = ($i % 5) + 1;
        $price = 999 + ($i * 500) + ($i % 7) * 99;
        $desc = "Quality {$cat} — in stock and ready to ship.";
        $stock = 20 + $i;
        $name = $names[$i];
        $stmt->bind_param('ssdssii', $name, $desc, $price, $cat, $img, $stock, $brand);
        $stmt->execute();
    }
    $db->commit();
    echo "OK: inserted {$n} products using " . count($pool) . " image file(s) in rotation.\n";
} catch (Throwable $e) {
    $db->rollback();
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
