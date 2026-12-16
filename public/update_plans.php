<?php
require __DIR__ . '/db.php';
$pdo = getDB();

// فعال کردن allow_images برای standard (عکس دسته‌بندی)
$pdo->exec("UPDATE plans SET allow_images = 1 WHERE code = 'standard'");

echo "✅ allow_images برای standard فعال شد.\n";