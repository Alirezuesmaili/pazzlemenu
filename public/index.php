<?php
declare(strict_types=1);

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = trim(parse_url($requestUri, PHP_URL_PATH), '/');

// ===== ریشه → سایت فروش =====
if ($path === '') {
    $landing = __DIR__ . '/index.html';
    if (is_file($landing)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($landing);
        exit;
    }
    echo 'سایت فروش هنوز ساخته نشده.';
    exit;
}

// ===== تشخیص مسیر: /<slug>/... → clients/<slug>/... =====
$parts = explode('/', $path);
$slug = array_shift($parts);
$relative = implode('/', $parts);

$clientBase = __DIR__ . '/clients/' . $slug;

if (!is_dir($clientBase)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

if ($relative === '' || is_dir($clientBase . '/' . $relative)) {
    $target = $clientBase . '/' . ($relative === '' ? 'index.html' : $relative . '/index.html');
} else {
    $target = $clientBase . '/' . $relative;
}

if (!is_file($target)) {
    $indexHtml = $clientBase . '/index.html';
    if (is_file($indexHtml)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($indexHtml);
        exit;
    }
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));

if ($ext === 'php') {
    require $target;
    exit;
}

$mimes = [
    'html' => 'text/html; charset=utf-8',
    'css'  => 'text/css; charset=utf-8',
    'js'   => 'application/javascript; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'svg'  => 'image/svg+xml',
    'ico'  => 'image/x-icon',
];
if (isset($mimes[$ext])) {
    header('Content-Type: ' . $mimes[$ext]);
}
readfile($target);
exit;