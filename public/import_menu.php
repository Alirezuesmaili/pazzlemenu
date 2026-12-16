<?php
require __DIR__ . '/db.php';

$pdo = getDB();

// پیدا کردن کلاینت cafe-luce
$clientStmt = $pdo->prepare("SELECT id FROM clients WHERE slug = ?");
$clientStmt->execute(['cafe-luce']);
$client = $clientStmt->fetch();

if (!$client) {
    die('کلاینت cafe-luce پیدا نشد. اول seed_client.php را اجرا کن.');
}

$clientId = (int)$client['id'];

// خواندن menu.json
$menuJson = __DIR__ . '/clients/cafe-luce/menu.json';
if (!is_file($menuJson)) {
    die('فایل menu.json پیدا نشد.');
}

$data = json_decode(file_get_contents($menuJson), true);
if (!$data || !isset($data['categories'])) {
    die('ساختار menu.json نامعتبر است.');
}

// پاک کردن داده‌های قبلی این کلاینت
$pdo->prepare("DELETE FROM items WHERE category_id IN (SELECT id FROM categories WHERE client_id = ?)")->execute([$clientId]);
$pdo->prepare("DELETE FROM categories WHERE client_id = ?")->execute([$clientId]);

// درج دسته‌ها و آیتم‌ها
$catInsert = $pdo->prepare("INSERT INTO categories (client_id, name, icon, sort_order) VALUES (?, ?, ?, ?)");
$itemInsert = $pdo->prepare("INSERT INTO items (category_id, name, description, price, sort_order) VALUES (?, ?, ?, ?, ?)");

$catCount = 0;
$itemCount = 0;

foreach ($data['categories'] as $catIndex => $cat) {
    $catInsert->execute([
        $clientId,
        $cat['name'] ?? 'بدون نام',
        $cat['id'] ?? null,
        $catIndex
    ]);
    $categoryId = (int)$pdo->lastInsertId();
    $catCount++;

    $items = $cat['items'] ?? [];
    foreach ($items as $itemIndex => $item) {
        $price = is_numeric($item['price'] ?? '') ? (int)$item['price'] : 0;
        $itemInsert->execute([
            $categoryId,
            $item['name'] ?? 'بدون نام',
            $item['desc'] ?? '',
            $price,
            $itemIndex
        ]);
        $itemCount++;
    }
}

echo "✅ $catCount دسته‌بندی و $itemCount آیتم به دیتابیس منتقل شدند.\n";