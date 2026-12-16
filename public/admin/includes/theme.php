<?php
/**
 * theme.php — قابلیت‌های هر تم
 */

function theme_capabilities(string $theme): array {
    $all = [
        'luce' => [
            'name' => 'کافه لوچه (گرم و لوکس)',
            'supports_category_images' => true,
            'supports_item_images' => false,
            'supports_dark_mode' => false,
        ],
        'default' => [
            'name' => 'تم پیش‌فرض',
            'supports_category_images' => false,
            'supports_item_images' => false,
            'supports_dark_mode' => false,
        ],
        'modern' => [
            'name' => 'تم مدرن',
            'supports_category_images' => true,
            'supports_item_images' => true,
            'supports_dark_mode' => true,
        ],
    ];

    return $all[$theme] ?? $all['default'];
}

function theme_supports_category_images(string $theme): bool {
    return !empty(theme_capabilities($theme)['supports_category_images']);
}