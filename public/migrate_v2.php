<?php
require __DIR__ . '/db.php';
$pdo = getDB();

// ۱) ستون logo به clients
$cols = $pdo->query("SHOW COLUMNS FROM clients LIKE 'logo'")->fetchAll();
if (!$cols) {
    $pdo->exec("ALTER TABLE clients ADD COLUMN logo VARCHAR(255) DEFAULT NULL");
    echo "✅ ستون logo به clients اضافه شد.\n";
} else {
    echo "ℹ️ ستون logo از قبل وجود دارد.\n";
}

// ۲) جدول تیکت‌ها
$pdo->exec("
CREATE TABLE IF NOT EXISTS tickets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    user_id INT NOT NULL,
    subject VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('open','answered','closed') DEFAULT 'open',
    reply TEXT DEFAULT NULL,
    replied_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✅ جدول tickets ساخته شد.\n";

// ۳) جدول لاگ فعالیت‌ها (برای لاگ ۱ روزه سفارش‌ها)
$pdo->exec("
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✅ جدول activity_logs ساخته شد.\n";

echo "\n🎉 Migration v2 تمام شد.\n";