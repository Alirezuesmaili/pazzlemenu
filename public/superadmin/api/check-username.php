<?php
/**
 * public/superadmin/api/check-username.php
 * چک زنده یکتا بودن نام کاربری (برای مودال تأیید درخواست)
 */

declare(strict_types=1);

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';

// فقط superadmin لاگین‌شده
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['platform_admin_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

$username = trim((string)($_GET['username'] ?? ''));

if ($username === '') {
    echo json_encode(['ok' => false, 'error' => 'empty'], JSON_UNESCAPED_UNICODE);
    exit;
}

// اعتبارسنجی کاراکترها
if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
    echo json_encode(['ok' => false, 'error' => 'invalid', 'message' => 'فقط حروف، اعداد، نقطه، خط تیره و آندرلاین (۳ تا ۵۰ کاراکتر)'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = getDB();

$inUsers = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
$inUsers->execute([$username]);

$inAdmins = $pdo->prepare("SELECT id FROM platform_admins WHERE username = ? LIMIT 1");
$inAdmins->execute([$username]);

if ($inUsers->fetch()) {
    echo json_encode(['ok' => false, 'error' => 'taken', 'message' => 'این نام کاربری قبلاً استفاده شده است.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($inAdmins->fetch()) {
    echo json_encode(['ok' => false, 'error' => 'taken', 'message' => 'این نام کاربری با مدیر پلتفرم تداخل دارد.'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => true, 'message' => 'این نام کاربری آزاد است.'], JSON_UNESCAPED_UNICODE);