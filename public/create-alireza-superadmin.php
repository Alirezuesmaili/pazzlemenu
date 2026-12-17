<?php
require __DIR__ . '/db.php';

$pdo = getDB();

$username = 'alireza';
$password = '123456';
$hash = password_hash($password, PASSWORD_BCRYPT);

$chk = $pdo->prepare("SELECT id FROM platform_admins WHERE username = ?");
$chk->execute([$username]);
$existing = $chk->fetchColumn();

if ($existing) {
    $upd = $pdo->prepare("UPDATE platform_admins SET password_hash = ?, is_active = 1 WHERE id = ?");
    $upd->execute([$hash, $existing]);
    echo "OK: alireza password updated\n";
} else {
    $ins = $pdo->prepare("INSERT INTO platform_admins (username, password_hash, is_active) VALUES (?, ?, 1)");
    $ins->execute([$username, $hash]);
    echo "OK: alireza created for superadmin\n";
}

echo "   username: alireza\n";
echo "   password: 123456\n";