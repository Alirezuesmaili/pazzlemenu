<?php
declare(strict_types=1);

// ============================================
//  menu-cafe-luce.php
//  Serve کردن menu.html تم cafe3 برای cafe-luce
// ============================================

$themeMenu = __DIR__ . '/themes/cafe3/menu.html';

if (!is_file($themeMenu)) {
    http_response_code(404);
    echo 'Theme menu.html not found';
    exit;
}

$html = file_get_contents($themeMenu);

// تزریق CAPS (برای سازگاری با تم‌های دیگه)
$capsScript = '<script>window.__CAPS__ = { logo: true, category: false, product: false };</script>';
$html = str_replace('</head>', $capsScript . "\n</head>", $html);

header('Content-Type: text/html; charset=utf-8');
echo $html;
exit;