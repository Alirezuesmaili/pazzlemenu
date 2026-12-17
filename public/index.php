<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = trim(parse_url($requestUri, PHP_URL_PATH), '/');

// حذف پیشوند پروژه (مثل /pazzlemenu/public)
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$basePath = rtrim(dirname($scriptName), '/');
if ($basePath !== '' && $basePath !== '/' && strpos($path, ltrim($basePath, '/')) === 0) {
    $path = substr($path, strlen(ltrim($basePath, '/')));
    $path = trim($path, '/');
}

// حذف پیشوند clients/ (چون Route از clients/<slug>/... استفاده می‌کنه)
if (strpos($path, 'clients/') === 0) {
    $path = substr($path, strlen('clients/'));
    $path = trim($path, '/');
}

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

// ===== تشخیص مسیر: /<slug>/... =====
$parts = explode('/', $path);
$slug = array_shift($parts);
$relative = implode('/', $parts);

$clientBase = __DIR__ . '/clients/' . $slug;

if (!is_dir($clientBase)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// ===== Route برای menu.html (از themes/<code>/menu.html + CAPS) =====
if ($relative === 'menu.html' || $relative === 'menu.html/') {
    // محاسبه CAPS + theme از DB
    $caps = [];
    $themeCode = 'default';
    try {
        $pdo = getDB();
        $st = $pdo->prepare("
            SELECT c.theme, p.allow_images, p.code AS plan_code
            FROM clients c
            JOIN plans p ON p.id = c.plan_id
            WHERE c.slug = ?
            LIMIT 1
        ");
        $st->execute([$slug]);
        $clientRow = $st->fetch();

        if ($clientRow) {
            require_once __DIR__ . '/admin/includes/theme.php';
            require_once __DIR__ . '/admin/includes/plan.php';

            $themeCode = $clientRow['theme'] ?: 'default';
            $themeCaps = theme_capabilities($themeCode);
            $planAllowsImages = !empty($clientRow['allow_images']);

            if (!empty($themeCaps['supports_logo'])) {
                $caps[] = 'logo';
            }
            if (!empty($themeCaps['supports_category_images'])) {
                $caps[] = 'category';
            }
            if (!empty($themeCaps['supports_item_images']) && $planAllowsImages) {
                $caps[] = 'product';
            }
        } else {
            // _preview یا کلاینت یافت نشد — theme از query string
            $themeCode = $_GET['theme'] ?? 'default';
            if ($themeCode === '') $themeCode = 'default';

            require_once __DIR__ . '/admin/includes/theme.php';
            $themeCaps = theme_capabilities($themeCode);

            if (!empty($themeCaps['supports_logo'])) {
                $caps[] = 'logo';
            }
            if (!empty($themeCaps['supports_category_images'])) {
                $caps[] = 'category';
            }
            if (!empty($themeCaps['supports_item_images'])) {
                $caps[] = 'product';
            }
        }
    } catch (Throwable $e) {
        error_log('DEBUG index.php CATCH: ' . $e->getMessage() . ' | file=' . $e->getFile() . ':' . $e->getLine());
    }

    error_log('DEBUG index.php: themeCode=' . $themeCode . ' | GET_theme=' . ($_GET['theme'] ?? 'NONE') . ' | clientRow=' . (isset($clientRow) && $clientRow ? 'YES' : 'NO'));

    // مسیر menu.html — از themes/<code>/menu.html
    $themeMenuPath = __DIR__ . '/themes/' . $themeCode . '/menu.html';
    if (!is_file($themeMenuPath)) {
        // fallback به menu-template.html
        $themeMenuPath = __DIR__ . '/templates/menu-template.html';
    }
    if (!is_file($themeMenuPath)) {
        http_response_code(404);
        require __DIR__ . '/404.php';
        exit;
    }

    $capsJson = json_encode($caps, JSON_UNESCAPED_UNICODE);
    $capsScript = "<script>window.__CAPS__ = " . $capsJson . ";</script>";

    $html = file_get_contents($themeMenuPath);

    // تزریق CAPS قبل از </head>
    $html = str_replace('</head>', $capsScript . "\n</head>", $html);

    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

// ===== مسیرهای دیگه =====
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
    'webp' => 'image/webp',
    'gif'  => 'image/gif',
    'svg'  => 'image/svg+xml',
    'ico'  => 'image/x-icon',
];
if (isset($mimes[$ext])) {
    header('Content-Type: ' . $mimes[$ext]);
}
readfile($target);
exit;