<?php
/**
 * db.php — اتصال مرکزی به دیتابیس MySQL هوش گراف
 * از متغیرهای محیطی (DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD) می‌خواند.
 */

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'mysql';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_DATABASE') ?: 'app';
    $user = getenv('DB_USERNAME') ?: 'app';
    $pass = getenv('DB_PASSWORD') ?: '';

    $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        // در محیط production خطا را نمایش نده
        error_log('DB connection failed: ' . $e->getMessage());
        throw new RuntimeException('اتصال به دیتابیس برقرار نشد.');
    }
}
/**
 * بررسی یکتایی نام کاربری در کل سیستم (users + platform_admins)
 */
function username_exists(PDO $pdo, string $username): bool {
    $st1 = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $st1->execute([$username]);
    if ($st1->fetch()) return true;

    $st2 = $pdo->prepare("SELECT id FROM platform_admins WHERE username = ? LIMIT 1");
    $st2->execute([$username]);
    if ($st2->fetch()) return true;

    return false;
}
