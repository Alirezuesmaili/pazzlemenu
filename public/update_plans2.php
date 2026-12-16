<?php
require __DIR__ . '/db.php';
$pdo = getDB();

$pdo->exec("UPDATE plans SET allow_images = 1 WHERE code IN ('standard','pro','vip')");
echo "✅ allow_images برای standard, pro, vip فعال شد.\n";

// نمایش وضعیت
$rows = $pdo->query("SELECT code, allow_images FROM plans")->fetchAll();
foreach ($rows as $r) {
    echo $r['code'] . ": allow_images=" . $r['allow_images'] . "\n";
}