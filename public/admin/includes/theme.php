<?php
/**
 * theme.php — قابلیت‌های هر تم (از DB)
 */

/**
 * خواندن همه تم‌ها از DB (با cache)
 */
function theme_all(?PDO $pdo = null): array {
    static $cache = null;
    if ($cache !== null) return $cache;

    if ($pdo === null) {
        try { $pdo = getDB(); } catch (Throwable $e) { return []; }
    }

    try {
        $st = $pdo->query("SELECT * FROM themes WHERE is_active = 1 ORDER BY sort_order, name");
        $rows = $st->fetchAll();
        $cache = [];
        foreach ($rows as $r) {
            $colors = json_decode($r['colors_json'] ?? '{}', true) ?: [];
            $cache[$r['code']] = [
                'code' => $r['code'],
                'name' => $r['name'],
                'category' => $r['category'],
                'supports_logo' => !empty($r['supports_logo']),
                'supports_category_images' => !empty($r['supports_category_images']),
                'supports_item_images' => !empty($r['supports_item_images']),
                'supports_dark_mode' => !empty($r['supports_dark_mode']),
                'colors' => $colors,
                'css_path' => $r['css_path'],
                'preview_image' => $r['preview_image'],
            ];
        }
        return $cache;
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * قابلیت‌های یک تم (بر اساس code)
 */
function theme_capabilities(string $theme): array {
    $all = theme_all();
    if (isset($all[$theme])) {
        return [
            'name' => $all[$theme]['name'],
            'supports_category_images' => $all[$theme]['supports_category_images'],
            'supports_item_images' => $all[$theme]['supports_item_images'],
            'supports_logo' => $all[$theme]['supports_logo'],
            'supports_dark_mode' => $all[$theme]['supports_dark_mode'],
        ];
    }
    // fallback
    return [
        'name' => 'تم پیش‌فرض',
        'supports_category_images' => false,
        'supports_item_images' => false,
        'supports_logo' => true,
        'supports_dark_mode' => false,
    ];
}

function theme_supports_category_images(string $theme): bool {
    return !empty(theme_capabilities($theme)['supports_category_images']);
}

function theme_supports_item_images(string $theme): bool {
    return !empty(theme_capabilities($theme)['supports_item_images']);
}

function theme_supports_logo(string $theme): bool {
    return !empty(theme_capabilities($theme)['supports_logo']);
}

function theme_supports_dark_mode(string $theme): bool {
    return !empty(theme_capabilities($theme)['supports_dark_mode']);
}

/**
 * لیست همه تم‌ها (برای select در superadmin)
 */
function theme_list(): array {
    return theme_all();
}

/**
 * رنگ‌های یک تم (از DB)
 */
function theme_colors(string $theme): array {
    $all = theme_all();
    if (isset($all[$theme]['colors'])) {
        return $all[$theme]['colors'];
    }
    return ['ink' => '#1F3123', 'amber' => '#BE6C11', 'sand' => '#CFAC7F', 'cream' => '#F0DFC1'];
}
// تضمین پشتیبانی تصویر محصول برای قالب restoran1
if (!function_exists('theme_supports_item_images')) {
    function theme_supports_item_images(string $theme): bool {
        if ($theme === 'restoran1') return true;
        $cfg = __DIR__ . '/../../themes/' . $theme . '/config.json';
        if (is_file($cfg)) {
            $j = json_decode(file_get_contents($cfg), true);
            return !empty($j['capabilities']['item_images']);
        }
        return false;
    }
}