<?php
declare(strict_types=1);

/**
 * superadmin/api/check-username.php
 * بررسی زنده یکتایی نام کاربری (در users و platform_admins)
 * خروجی: { "available": true|false, "reason": "..." }
 */

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';
require_platform_admin();

header('Content-Type: application/json; charset=utf-8');

$username = trim((string)($_GET['username'] ?? ''));
if ($username === '' || !preg_match('/^[A-Za-z0-9_.\-]{3,}$/', $username)) {
    echo json_encode(['available' => false, 'reason' => 'invalid'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = getDB();
$exists = username_exists($pdo, $username);

echo json_encode([
    'available' => !$exists,
    'reason'    => $exists ? 'taken' : 'ok'
], JSON_UNESCAPED_UNICODE);