<?php
require __DIR__ . '/db.php';
$pdo = getDB();

// بررسی وجود ستون theme
$cols = $pdo->query("SHOW COLUMNS FROM clients LIKE 'theme'")->fetchAll();
if (!$cols) {
    $pdo->exec("ALTER TABLE clients ADD COLUMN theme VARCHAR(50) DEFAULT 'default'");
    echo "✅ ستون theme به جدول clients اضافه شد.\n";
} else {
    echo "ℹ️ ستون theme از قبل وجود دارد.\n";
}

// تنظیم theme برای cafe-luce
$pdo->exec("UPDATE clients SET theme = 'luce' WHERE slug = 'cafe-luce'");
echo "✅ theme برای cafe-luce روی 'luce' تنظیم شد.\n";