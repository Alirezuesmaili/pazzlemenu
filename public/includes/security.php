<?php
/**
 * public/includes/security.php
 * توابع مشترک امنیتی — CSRF، Rate Limiting، Honeypot
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * تولید یا دریافت توکن CSRF
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * فیلد hidden آماده برای فرم
 */
function csrf_field(): string {
    $token = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * اعتبارسنجی توکن CSRF (مقایسه امن)
 */
function csrf_verify(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * دریافت IP کاربر (با در نظر گرفتن proxy)
 */
function client_ip(): string {
    $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '0.0.0.0';
}

/**
 * Rate limiting ساده بر اساس IP + action
 * برمی‌گردونه: true اگه مجاز، false اگه محدود شده
 */
function rate_limit_check(PDO $pdo, string $action, int $maxPerHour = 3): bool {
    $ip = client_ip();
    $since = date('Y-m-d H:i:s', time() - 3600);

    // جدول rate_limits اگه نبود، ساخته نمی‌شه — از signup_requests استفاده می‌کنیم
    // (چون فقط همین action رو داریم فعلاً)
    $st = $pdo->prepare("
        SELECT COUNT(*) FROM signup_requests
        WHERE ip_address = ? AND created_at >= ?
    ");
    $st->execute([$ip, $since]);
    $count = (int)$st->fetchColumn();

    return $count < $maxPerHour;
}

/**
 * پاکسازی ورودی رشته‌ای
 */
function clean_str(?string $s, int $maxLen = 200): string {
    $s = trim((string)$s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s); // حذف کاراکترهای کنترلی
    if (mb_strlen($s, 'UTF-8') > $maxLen) {
        $s = mb_substr($s, 0, $maxLen, 'UTF-8');
    }
    return $s;
}

/**
 * اعتبارسنجی شماره موبایل ایرانی (۰۹xxxxxxxxx)
 */
function is_valid_iran_mobile(string $phone): bool {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    // تبدیل اعداد فارسی/عربی به انگلیسی
    $phone = strtr($phone, [
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4',
        '۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4',
        '٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
    ]);
    return (bool)preg_match('/^09[0-9]{9}$/', $phone);
}

/**
 * نرمال‌سازی شماره موبایل (حذف فاصله/خط تیره، تبدیل فارسی به انگلیسی)
 */
function normalize_phone(string $phone): string {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    $phone = strtr($phone, [
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4',
        '۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4',
        '٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
    ]);
    return $phone;
}