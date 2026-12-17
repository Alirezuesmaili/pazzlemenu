<?php
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

require __DIR__ . '/db.php';

$pdo = getDB();

echo "=== FIX THEMES TABLE ===\n\n";

// ۱. ساخت جدول themes (اگه وجود نداره)
echo "1. ساخت جدول themes...\n";
try {
    $sql = "
    CREATE TABLE IF NOT EXISTS `themes` (
      `id` int NOT NULL AUTO_INCREMENT,
      `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
      `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
      `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
      `supports_logo` tinyint(1) DEFAULT '1',
      `supports_category_images` tinyint(1) DEFAULT '0',
      `supports_item_images` tinyint(1) DEFAULT '0',
      `supports_dark_mode` tinyint(1) DEFAULT '0',
      `colors_json` text COLLATE utf8mb4_unicode_ci,
      `css_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
      `preview_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
      `is_active` tinyint(1) DEFAULT '1',
      `sort_order` int DEFAULT '0',
      `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `code` (`code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    $pdo->exec($sql);
    echo "   ✅ جدول themes ساخته شد (یا از قبل بود)\n";
} catch (Throwable $e) {
    echo "   ❌ خطا: " . $e->getMessage() . "\n";
    exit;
}

// ۲. seed تم‌ها
echo "\n2. اضافه کردن تم‌ها...\n";
$themes = [
    ['cafe1', 'کافه گرم ۱', 'cafe', 1, 1, 0, 0, 'themes/cafe1/theme.css', 1, 1],
    ['cafe2', 'کافه گرم ۲', 'cafe', 1, 1, 0, 0, 'themes/cafe2/theme.css', 1, 2],
    ['cafe3', 'کافه لوچه', 'cafe', 1, 0, 0, 0, 'themes/cafe3/theme.css', 1, 13],
    ['fastfood1', 'فست‌فود ۱', 'fastfood', 1, 1, 0, 0, 'themes/fastfood1/theme.css', 1, 3],
    ['fastfood2', 'فست‌فود ۲', 'fastfood', 1, 1, 0, 0, 'themes/fastfood2/theme.css', 1, 4],
    ['fitnes1', 'باشگاه ۱', 'fitnes', 1, 1, 0, 0, 'themes/fitnes1/theme.css', 1, 5],
    ['fitnes2', 'باشگاه ۲', 'fitnes', 1, 1, 0, 0, 'themes/fitnes2/theme.css', 1, 6],
    ['ghamadi1', 'قنادی ۱', 'ghamadi', 1, 1, 0, 0, 'themes/ghamadi1/theme.css', 1, 7],
    ['ghamadi2', 'قنادی ۲', 'ghamadi', 1, 1, 0, 0, 'themes/ghamadi2/theme.css', 1, 8],
    ['hotel1', 'هتل ۱', 'hotel', 1, 1, 0, 0, 'themes/hotel1/theme.css', 1, 9],
    ['hotel2', 'هتل ۲', 'hotel', 1, 1, 0, 0, 'themes/hotel2/theme.css', 1, 10],
    ['pizza1', 'پیتزا ۱', 'pizza', 1, 1, 0, 0, 'themes/pizza1/theme.css', 1, 11],
    ['restoran1', 'رستوران ۱', 'restoran', 1, 1, 0, 0, 'themes/restoran1/theme.css', 1, 12],
];

$stmt = $pdo->prepare("
    INSERT IGNORE INTO themes 
    (code, name, category, supports_logo, supports_category_images, supports_item_images, supports_dark_mode, css_path, is_active, sort_order) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$added = 0;
foreach ($themes as $t) {
    $stmt->execute($t);
    $added++;
}
echo "   ✅ $added تم اضافه شد (یا از قبل بود)\n";

// ۳. بررسی نهایی
echo "\n3. وضعیت نهایی:\n";
$count = $pdo->query("SELECT COUNT(*) FROM themes")->fetchColumn();
echo "   تعداد کل تم‌ها: $count\n";
echo "   تم‌ها:\n";
$all = $pdo->query("SELECT code, name FROM themes ORDER BY sort_order, code")->fetchAll();
foreach ($all as $t) {
    echo "      - {$t['code']}: {$t['name']}\n";
}

// ۴. چک کلاینت cafe-luce
echo "\n4. بررسی cafe-luce:\n";
$st = $pdo->prepare("SELECT id, slug, name, theme FROM clients WHERE slug = ?");
$st->execute(['cafe-luce']);
$c = $st->fetch();
if ($c) {
    echo "   ✅ clients: id={$c['id']}, name={$c['name']}, theme={$c['theme']}\n";
    
    $catCount = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE client_id = ?");
    $catCount->execute([$c['id']]);
    echo "   categories: " . $catCount->fetchColumn() . "\n";
    
    $itemCount = $pdo->prepare("SELECT COUNT(*) FROM items i JOIN categories c ON c.id=i.category_id WHERE c.client_id = ?");
    $itemCount->execute([$c['id']]);
    echo "   items: " . $itemCount->fetchColumn() . "\n";
}

echo "\n=== END ===\n";