<?php
require __DIR__ . '/db.php';
getDB()->exec("UPDATE plans SET allow_images = 1 WHERE code = 'standard'");
echo "✅ allow_images برای standard فعال شد.";