<?php
/**
 * migrate.php — ساخت جداول دیتابیس و وارد کردن پلن‌های پیش‌فرض
 * این فایل را فقط یک بار اجرا کنید (از مرورگر یا CLI).
 */

require __DIR__ . '/db.php';

$pdo = getDB();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ===== ۱) جدول پلن‌ها =====
$pdo->exec("
CREATE TABLE IF NOT EXISTS plans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(50) NOT NULL,
    max_items INT DEFAULT NULL,
    max_categories INT DEFAULT NULL,
    allow_images TINYINT(1) DEFAULT 0,
    allow_admin TINYINT(1) DEFAULT 0,
    allow_cashier TINYINT(1) DEFAULT 0,
    max_users INT DEFAULT 0,
    price_monthly BIGINT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ===== ۲) جدول کلاینت‌ها =====
$pdo->exec("
CREATE TABLE IF NOT EXISTS clients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    slug VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    plan_id INT NOT NULL,
    domain VARCHAR(100) DEFAULT NULL,
    status ENUM('active','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ===== ۳) جدول کاربران =====
$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','cashier') DEFAULT 'admin',
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user (client_id, username),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ===== ۴) جدول دسته‌بندی‌ها =====
$pdo->exec("
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ===== ۵) جدول آیتم‌ها =====
$pdo->exec("
CREATE TABLE IF NOT EXISTS items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price BIGINT DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    is_available TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ===== ۶) جدول سفارش‌ها (پلن PRO) =====
$pdo->exec("
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    table_number VARCHAR(20) DEFAULT NULL,
    status ENUM('pending','preparing','served','paid','cancelled') DEFAULT 'pending',
    total BIGINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT DEFAULT 1,
    price BIGINT DEFAULT 0,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// ===== ۷) وارد کردن پلن‌های پیش‌فرض =====
$plans = [
    ['economy', 'ECONOMY', 25, 4, 0, 0, 0, 0, 990000],
    ['standard', 'STANDARD', 60, 10, 0, 1, 0, 2, 1790000],
    ['pro', 'PRO', null, null, 1, 1, 1, 3, 3790000],
    ['vip', 'VIP', null, null, 1, 1, 1, null, 8790000],
];

$stmt = $pdo->prepare("
    INSERT INTO plans (code, name, max_items, max_categories, allow_images, allow_admin, allow_cashier, max_users, price_monthly)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        name = VALUES(name),
        max_items = VALUES(max_items),
        max_categories = VALUES(max_categories),
        allow_images = VALUES(allow_images),
        allow_admin = VALUES(allow_admin),
        allow_cashier = VALUES(allow_cashier),
        max_users = VALUES(max_users),
        price_monthly = VALUES(price_monthly)
");

foreach ($plans as $p) {
    $stmt->execute($p);
}

echo "✅ جداول ساخته شدند و پلن‌های پیش‌فرض وارد شدند.";