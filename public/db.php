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

/**
 * تبدیل تاریخ میلادی به شمسی (بدون نیاز به افزونه intl)
 */
function gregorian_to_jalali(int $gy, int $gm, int $gd): array {
    $g_d_m = [0,31,59,90,120,151,181,212,243,273,304,334];
    if ($gm > 2) $gy -= 1;
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * ((int)($days / 12053)));
    $days %= 12053;
    $jy += 4 * ((int)($days / 1461));
    $days %= 1461;
    if ($days > 365) {
        $jy += (int)(($days - 1) / 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + (int)($days / 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

function jalali_date(?string $isoDate): string {
    if (!$isoDate) return '-';
    $ts = strtotime($isoDate);
    if (!$ts) return '-';
    [$jy, $jm, $jd] = gregorian_to_jalali((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
    return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
}

/**
 * تبدیل تاریخ شمسی به میلادی
 */
function jalali_to_gregorian(int $jy, int $jm, int $jd): string {
    $jy += 1595;
    $days = -355668 + (365 * $jy) + ((int)($jy / 33) * 8) + ((int)((($jy % 33) + 3) / 4)) + $jd + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
    $gy = 400 * ((int)($days / 146097));
    $days %= 146097;
    if ($days > 36524) {
        $gy += 100 * ((int)(--$days / 36524));
        $days %= 36524;
        if ($days >= 365) $days++;
    }
    $gy += 4 * ((int)($days / 1461));
    $days %= 1461;
    if ($days > 365) {
        $gy += (int)(($days - 1) / 365);
        $days = ($days - 1) % 365;
    }
    $gd = $days + 1;
    $sal_a = [0,31,($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0) ? 29 : 28,31,30,31,30,31,31,30,31,30,31];
    for ($gm = 0; $gm < 13 && $gd > $sal_a[$gm]; $gm++) $gd -= $sal_a[$gm];
    return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
}
