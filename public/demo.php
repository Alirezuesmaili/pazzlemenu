<?php
/**
 * demo.php — نمایش دموی زنده قالب‌ها
 *
 * استفاده: demo.php?theme=cafe3
 *
 * این فایل menu.html قالب مورد نظر رو لود می‌کنه
 * و مسیر menu.json رو به clients/_preview/menu.json تغییر می‌ده
 * تا دمو با یه منوی نمونه نمایش داده بشه.
 */

// قالب‌های مجاز (فقط قالب‌های باقی‌مانده)
$allowedThemes = [
    'cafe3',
    'fastfood1',
    'fastfood2',
    'fitnes2',
    'ghamadi1',
    'ghamadi2',
    'pizza1',
    'restoran1',
];

// دریافت و اعتبارسنجی theme
$theme = $_GET['theme'] ?? 'cafe3';
if (!in_array($theme, $allowedThemes, true)) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>قالب پیدا نشد</title></head><body style="font-family:Tahoma;text-align:center;padding:50px"><h1>قالب پیدا نشد</h1><p>قالب مورد نظر وجود ندارد.</p><a href="/">بازگشت به سایت</a></body></html>';
    exit;
}

// مسیر فایل menu.html قالب
$menuHtmlPath = __DIR__ . "/themes/$theme/menu.html";
if (!file_exists($menuHtmlPath)) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>قالب پیدا نشد</title></head><body style="font-family:Tahoma;text-align:center;padding:50px"><h1>فایل قالب پیدا نشد</h1></body></html>';
    exit;
}

// خوندن menu.html
$html = file_get_contents($menuHtmlPath);

// تغییر مسیر menu.json به _preview/menu.json
// الگوی ۱: قالب‌های استاندارد (fastfood1, fastfood2, ...)
$html = str_replace(
    "var MENU_URL = window.location.pathname.replace(/menu\\.html$/, '') + 'menu.json';",
    "var MENU_URL = 'clients/_preview/menu.json';",
    $html
);

// الگوی ۲: قالب cafe3 (مسیر hardcoded)
$html = str_replace(
    "var jsonUrl = '../../clients/cafe-luce/menu.json?t=' + Date.now();",
    "var jsonUrl = 'clients/_preview/menu.json?t=' + Date.now();",
    $html
);


// تغییر مسیر theme.css به themes/<theme>/theme.css
$html = str_replace(
    'href="theme.css"',
    'href="themes/' . $theme . '/theme.css"',
    $html
);
// هدرها
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow'); // دمو نباید ایندکس بشه

echo $html;