<?php
header('Content-Type: text/plain; charset=utf-8');

echo "=== DEBUG CAFE-LUCE ===\n\n";

// ۱. چک پوشه
$clientDir = __DIR__ . '/clients/cafe-luce';
echo "1. پوشه clients/cafe-luce: " . (is_dir($clientDir) ? "✅ وجود دارد" : "❌ وجود ندارد") . "\n";
if (is_dir($clientDir)) {
    echo "   محتوا: " . implode(', ', scandir($clientDir)) . "\n";
}

// ۲. چک menu.json
$menuJson = $clientDir . '/menu.json';
echo "2. menu.json: " . (is_file($menuJson) ? "✅ وجود دارد (" . filesize($menuJson) . " bytes)" : "❌ وجود ندارد") . "\n";

// ۳. چک DB
echo "3. دیتابیس:\n";
try {
    require __DIR__ . '/db.php';
    $pdo = getDB();
    
    $st = $pdo->prepare("SELECT id, slug, name, theme, plan_id FROM clients WHERE slug = ? LIMIT 1");
    $st->execute(['cafe-luce']);
    $client = $st->fetch();
    
    if ($client) {
        echo "   ✅ کلاینت cafe-luce پیدا شد:\n";
        echo "      id: {$client['id']}\n";
        echo "      name: {$client['name']}\n";
        echo "      theme: {$client['theme']}\n";
        echo "      plan_id: {$client['plan_id']}\n";
    } else {
        echo "   ❌ کلاینت cafe-luce در جدول clients وجود ندارد!\n";
        echo "   کلاینت‌های موجود:\n";
        $all = $pdo->query("SELECT id, slug, name, theme FROM clients")->fetchAll();
        foreach ($all as $c) {
            echo "      - id={$c['id']} slug={$c['slug']} theme={$c['theme']}\n";
        }
    }
    
    // ۴. چک جدول themes
    echo "4. جدول themes:\n";
    $tcount = $pdo->query("SELECT COUNT(*) FROM themes")->fetchColumn();
    echo "   تعداد تم‌ها: $tcount\n";
    $themes = $pdo->query("SELECT code, name FROM themes ORDER BY code")->fetchAll();
    foreach ($themes as $t) {
        echo "      - {$t['code']}: {$t['name']}\n";
    }
    
    // ۵. چک تم cafe3
    echo "5. تم cafe3: ";
    $st2 = $pdo->prepare("SELECT code FROM themes WHERE code = ?");
    $st2->execute(['cafe3']);
    echo $st2->fetchColumn() ? "✅ در جدول themes هست\n" : "❌ در جدول themes نیست!\n";
    
} catch (Throwable $e) {
    echo "   ❌ خطا در DB: " . $e->getMessage() . "\n";
}

// ۶. چک پوشه themes/cafe3
echo "6. پوشه themes/cafe3: " . (is_dir(__DIR__ . '/themes/cafe3') ? "✅ وجود دارد" : "❌ وجود ندارد") . "\n";
if (is_dir(__DIR__ . '/themes/cafe3')) {
    echo "   محتوا: " . implode(', ', scandir(__DIR__ . '/themes/cafe3')) . "\n";
}

echo "\n=== END ===\n";