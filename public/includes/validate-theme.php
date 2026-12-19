<?php
/**
 * includes/validate-theme.php
 * اعتبارسنجی قالب قبل از ساخت کلاینت (جلوگیری از قالب ناقص)
 */

if (!function_exists('validate_theme_for_client')) {

    /**
     * بررسی می‌کند قالب استانداردهای لازم را دارد یا نه.
     *
     * @param string $themeCode  کد قالب (مثلاً restoran1)
     * @param string|null $publicRoot
     * @return array{ok:bool, errors:string[], warnings:string[]}
     */
    function validate_theme_for_client(string $themeCode, ?string $publicRoot = null): array
    {
        $publicRoot = $publicRoot ?? dirname(__DIR__);
        $errors = [];
        $warnings = [];

        $themeDir = $publicRoot . '/themes/' . $themeCode;
        if (!is_dir($themeDir)) {
            return ['ok' => false, 'errors' => ["پوشه قالب وجود ندارد: $themeCode"], 'warnings' => []];
        }

        // ۱) config.json
        $cfgPath = $themeDir . '/config.json';
        if (!is_file($cfgPath)) {
            $errors[] = 'config.json وجود ندارد.';
        } else {
            $cfg = json_decode((string)file_get_contents($cfgPath), true);
            if (!is_array($cfg)) {
                $errors[] = 'config.json نامعتبر است (JSON خراب).';
            } else {
                if (empty($cfg['code'])) $warnings[] = 'کلید code در config.json خالی است.';
                if (empty($cfg['capabilities']) || !is_array($cfg['capabilities'])) {
                    $errors[] = 'بخش capabilities در config.json وجود ندارد.';
                } else {
                    $caps = $cfg['capabilities'];
                    foreach (['logo', 'category_images', 'item_images', 'dark_mode'] as $k) {
                        if (!array_key_exists($k, $caps)) {
                            $warnings[] = "قابلیت $k در config.json تعریف نشده (پیش‌فرض false).";
                        }
                    }
                }
            }
        }

        // ۲) menu.html
        $menuPath = $themeDir . '/menu.html';
        if (!is_file($menuPath)) {
            $errors[] = 'menu.html وجود ندارد.';
        } else {
            $menuHtml = (string)file_get_contents($menuPath);

            // data-editهای حیاتی
            $requiredDataEdits = [
                'brand.title'    => 'عنوان برند',
                'brand.logo'     => 'لوگوی برند',
                'contact.address'=> 'آدرس تماس',
            ];
            foreach ($requiredDataEdits as $needle => $label) {
                if (strpos($menuHtml, 'data-edit="' . $needle . '"') === false) {
                    $warnings[] = "data-edit=\"$needle\" ($label) در menu.html یافت نشد.";
                }
            }

            // اگر قالب قابلیت تصویر محصول دارد، باید منطق data-edit تصویر محصول هم باشد
            if (isset($caps['item_images']) && $caps['item_images'] === true) {
                if (strpos($menuHtml, '.image') === false && strpos($menuHtml, 'theme-editor-hooks.js') === false) {
                    $warnings[] = 'قالب item_images=true دارد ولی هیچ اشاره‌ای به data-edit تصویر محصول یا theme-editor-hooks.js در menu.html نیست.';
                }
            }

            // اتصال به hooks مشترک
            if (strpos($menuHtml, 'theme-editor-hooks.js') === false) {
                $warnings[] = 'menu.html به assets/js/theme-editor-hooks.js متصل نیست (رفتار ویرایشگر ممکن است ناقص باشد).';
            }
        }

        // ۳) وجود theme-editor-hooks.js در پروژه
        $hooksPath = $publicRoot . '/assets/js/theme-editor-hooks.js';
        if (!is_file($hooksPath)) {
            $errors[] = 'فایل مشترک assets/js/theme-editor-hooks.js وجود ندارد.';
        }

        // ۴) theme.css (هشدار نه خطا)
        if (!is_file($themeDir . '/theme.css')) {
            $warnings[] = 'theme.css در قالب وجود ندارد (پیش‌فرض استفاده خواهد شد).';
        }

        return [
            'ok'       => empty($errors),
            'errors'   => $errors,
            'warnings' => $warnings,
        ];
    }
}