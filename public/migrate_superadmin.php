<?php
require __DIR__ . '/db.php';
$pdo = getDB();

// ساخت جدول
$pdo->exec("
CREATE TABLE IF NOT EXISTS platform_admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

echo "✅ جدول platform_admins ساخته شد.\n";

// ساخت کاربر پیش‌فرض اگر وجود ندارد
$st = $pdo->prepare("SELECT id FROM platform_admins WHERE username = ?");
$st->execute(['superadmin']);
if (!$st->fetch()) {
    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $ins = $pdo->prepare("INSERT INTO platform_admins (username, password_hash, is_active) VALUES (?, ?, 1)");
    $ins->execute(['superadmin', $hash]);
    echo "✅ کاربر superadmin ساخته شد (رمز: admin123)\n";
} else {
    echo "ℹ️ کاربر superadmin از قبل وجود دارد.\n";
}

echo "\n🎉 آماده است!\n";