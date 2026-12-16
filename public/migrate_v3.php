<?php
require __DIR__ . '/db.php';
$pdo = getDB();

// ستون start_date
$cols = $pdo->query("SHOW COLUMNS FROM clients LIKE 'start_date'")->fetchAll();
if (!$cols) {
    $pdo->exec("ALTER TABLE clients ADD COLUMN start_date DATE DEFAULT NULL");
    echo "✅ ستون start_date اضافه شد.\n";
} else {
    echo "ℹ️ ستون start_date از قبل وجود دارد.\n";
}

// ستون plan_duration_days
$cols = $pdo->query("SHOW COLUMNS FROM clients LIKE 'plan_duration_days'")->fetchAll();
if (!$cols) {
    $pdo->exec("ALTER TABLE clients ADD COLUMN plan_duration_days INT DEFAULT 30");
    echo "✅ ستون plan_duration_days اضافه شد.\n";
} else {
    echo "ℹ️ ستون plan_duration_days از قبل وجود دارد.\n";
}

// مقدار پیش‌فرض برای cafe-luce (اگر خالی است)
$pdo->exec("UPDATE clients SET start_date = CURDATE(), plan_duration_days = 30 WHERE slug = 'cafe-luce' AND start_date IS NULL");
echo "✅ مقدار پیش‌فرض برای cafe-luce تنظیم شد.\n";

echo "\n🎉 Migration v3 تمام شد.\n";