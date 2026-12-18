<?php
/**
 * db-migrate-signup-requests.php
 * Migration یکبارمصرف — ساخت جدول signup_requests
 *
 * ⚠️ بعد از اجرا روی production، این فایل را حذف کنید!
 */

declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: text/plain; charset=utf-8');

// فقط از CLI یا با توکن امن اجرا شود
$token = $_GET['token'] ?? '';
$validToken = 'migrate-' . date('Ymd');

if (PHP_SAPI !== 'cli' && $token !== $validToken) {
    http_response_code(403);
    echo "403 Forbidden\n";
    echo "Use: ?token=$validToken\n";
    exit;
}

try {
    $pdo = getDB();

    $sql = "
    CREATE TABLE IF NOT EXISTS signup_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        business_name VARCHAR(150) NOT NULL,
        contact_name VARCHAR(150) NOT NULL,
        category VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        notes TEXT NULL,
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        admin_note TEXT NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reviewed_at TIMESTAMP NULL,
        reviewed_by INT NULL,
        INDEX idx_status (status),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    $pdo->exec($sql);
    echo "✅ جدول signup_requests با موفقیت ساخته شد.\n";

    $check = $pdo->query("SHOW TABLES LIKE 'signup_requests'")->fetchColumn();
    if ($check === 'signup_requests') {
        echo "✅ تأیید شد: جدول در دیتابیس وجود دارد.\n";
    }

    $count = (int)$pdo->query("SELECT COUNT(*) FROM signup_requests")->fetchColumn();
    echo "📊 تعداد ردیف‌های فعلی: $count\n";

} catch (Throwable $e) {
    http_response_code(500);
    echo "❌ خطا: " . $e->getMessage() . "\n";
}

echo "\n⚠️ بعد از اجرا، این فایل را از سرور حذف کنید.\n";