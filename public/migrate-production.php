<?php
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

require __DIR__ . '/db.php';

$pdo = getDB();

echo "=== MIGRATE PRODUCTION ===\n\n";

// ۱. اضافه کردن تم cafe3
echo "1. اضافه کردن تم cafe3...\n";
try {
    $sql = "INSERT IGNORE INTO `themes` 
            (`code`, `name`, `category`, `supports_logo`, `supports_category_images`, `supports_item_images`, `supports_dark_mode`, `css_path`, `is_active`, `sort_order`) 
            VALUES ('cafe3', 'کافه لوچه', 'cafe', 1, 0, 0, 0, 'themes/cafe3/theme.css', 1, 13)";
    $pdo->exec($sql);
    echo "   ✅ تم cafe3 اضافه شد (یا از قبل بود)\n";
} catch (Throwable $e) {
    echo "   ❌ خطا: " . $e->getMessage() . "\n";
}

// ۲. چک و ساخت کلاینت cafe-luce
echo "\n2. بررسی کلاینت cafe-luce...\n";
try {
    $st = $pdo->prepare("SELECT id, theme FROM clients WHERE slug = ? LIMIT 1");
    $st->execute(['cafe-luce']);
    $client = $st->fetch();
    
    if ($client) {
        echo "   ✅ کلاینت وجود دارد (id={$client['id']}, theme={$client['theme']})\n";
        // آپدیت theme به cafe3
        $pdo->prepare("UPDATE clients SET theme = ? WHERE slug = ?")->execute(['cafe3', 'cafe-luce']);
        echo "   ✅ theme به cafe3 تغییر کرد\n";
    } else {
        echo "   ⚠️ کلاینت وجود ندارد، در حال ساخت...\n";
        // پیدا کردن plan standard
        $planSt = $pdo->prepare("SELECT id FROM plans WHERE code = 'standard' LIMIT 1");
        $planSt->execute();
        $planId = $planSt->fetchColumn();
        
        if (!$planId) {
            echo "   ❌ پلن standard پیدا نشد!\n";
        } else {
            $ins = $pdo->prepare("INSERT INTO clients (slug, name, plan_id, status, theme, start_date, plan_duration_days) VALUES (?, ?, ?, 'active', 'cafe3', CURDATE(), 30)");
            $ins->execute(['cafe-luce', 'کافه لوچه', $planId]);
            echo "   ✅ کلاینت cafe-luce ساخته شد (id=" . $pdo->lastInsertId() . ")\n";
        }
    }
} catch (Throwable $e) {
    echo "   ❌ خطا: " . $e->getMessage() . "\n";
}

// ۳. چک نهایی
echo "\n3. وضعیت نهایی:\n";
try {
    $st = $pdo->prepare("SELECT id, slug, name, theme FROM clients WHERE slug = ?");
    $st->execute(['cafe-luce']);
    $c = $st->fetch();
    if ($c) {
        echo "   clients: id={$c['id']}, slug={$c['slug']}, name={$c['name']}, theme={$c['theme']}\n";
    }
    
    $st2 = $pdo->prepare("SELECT code, name FROM themes WHERE code = ?");
    $st2->execute(['cafe3']);
    $t = $st2->fetch();
    if ($t) {
        echo "   themes: code={$t['code']}, name={$t['name']}\n";
    }
    
    // تعداد دسته‌ها و آیتم‌های cafe-luce
    if ($c) {
        $catCount = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE client_id = ?");
        $catCount->execute([$c['id']]);
        echo "   categories: " . $catCount->fetchColumn() . "\n";
        
        $itemCount = $pdo->prepare("SELECT COUNT(*) FROM items i JOIN categories c ON c.id=i.category_id WHERE c.client_id = ?");
        $itemCount->execute([$c['id']]);
        echo "   items: " . $itemCount->fetchColumn() . "\n";
    }
} catch (Throwable $e) {
    echo "   ❌ خطا: " . $e->getMessage() . "\n";
}

echo "\n=== END ===\n";