<?php
// router.php — برای سرور داخلی PHP (php -S)

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $uri;

// اگر فایل واقعی وجود داشت، مستقیم سرو کن
if ($uri !== '/' && is_file($file)) {
    return false;
}

// وگرنه برو به index.php
require __DIR__ . '/index.php';