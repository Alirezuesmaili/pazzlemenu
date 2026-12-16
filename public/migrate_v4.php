<?php
require __DIR__ . '/db.php';
$pdo = getDB();

// ستون start_date
$cols = $pdo->query("SHOW COLUMNS FROM clients LIKE 'start_date'")->fetchAll();
if (!$cols) {
    $pdo->exec("ALTER TABLE clients ADD COLUMN start_date DATE DEFAULT NULL");
    echo "✅ start_date اضافه شد.\n";
} else {
    echo "ℹ️ start_date وجود دارد.\n";
}

// ستون plan_duration_days
$cols = $pdo->query("SHOW COLUMNS FROM clients LIKE 'plan_duration_days'")->fetchAll();
if (!$cols) {
    $pdo->exec("ALTER TABLE clients ADD COLUMN plan_duration_days INT DEFAULT 30");
    echo "✅ plan_duration_days اضافه شد.\n";
} else {
    echo "ℹ️ plan_duration_days وجود دارد.\n";
}

$pdo->exec("UPDATE clients SET start_date = CURDATE(), plan_duration_days = 30 WHERE start_date IS NULL");
echo "✅ مقدار پیش‌فرض تنظیم شد.\n";