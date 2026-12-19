<?php
/**
 * public/superadmin/includes/client-create.php
 * تابع مشترک ساخت کلاینت کامل (DRY)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../admin/includes/theme.php';

if (!function_exists('create_client_full')) {
    /**
     * ساخت کلاینت کامل در یک تراکنش
     *
     * @param PDO $pdo
     * @param array $data
     * @return array ['success' => bool, 'client_id' => int|null, 'error' => string]
     */
    require_once __DIR__ . '/../../includes/validate-theme.php';

function create_client_full(PDO $pdo, array $data): array
    {
        
    // اعتبارسنجی قالب قبل از ساخت کلاینت
    if (isset($data['theme'])) {
        $validation = validate_theme_for_client((string)$data['theme']);
        if (!$validation['ok']) {
            return ['success' => false, 'message' => 'قالب نامعتبر است: ' . implode(' | ', $validation['errors'])];
        }
    }
$name = trim((string)($data['name'] ?? ''));
        $slug = trim((string)($data['slug'] ?? ''));
        $planId = (int)($data['plan_id'] ?? 0);
        $theme = trim((string)($data['theme'] ?? 'default'));
        $adminUser = trim((string)($data['admin_username'] ?? ''));
        $adminPass = (string)($data['admin_password'] ?? '');
        $cInk   = trim((string)($data['c_ink'] ?? '#1F3123'));
        $cAmber = trim((string)($data['c_amber'] ?? '#BE6C11'));
        $cSand  = trim((string)($data['c_sand'] ?? '#CFAC7F'));
        $cCream = trim((string)($data['c_cream'] ?? '#F0DFC1'));

        // ===== اعتبارسنجی =====
        if ($name === '' || $slug === '' || $planId <= 0) {
            return ['success' => false, 'client_id' => null, 'error' => 'نام، اسلاگ و پلن الزامی هستند.'];
        }
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            return ['success' => false, 'client_id' => null, 'error' => 'اسلاگ فقط حروف کوچک، اعداد و خط تیره.'];
        }
        if ($adminUser === '' || strlen($adminPass) < 6) {
            return ['success' => false, 'client_id' => null, 'error' => 'نام کاربری ادمین و رمز حداقل ۶ کاراکتر الزامی است.'];
        }

        // چک تکراری بودن اسلاگ
        $chk = $pdo->prepare("SELECT id FROM clients WHERE slug = ?");
        $chk->execute([$slug]);
        if ($chk->fetch()) {
            return ['success' => false, 'client_id' => null, 'error' => 'این اسلاگ قبلاً استفاده شده است.'];
        }

        // چک تکراری بودن یوزرنیم در users
        $chkUser = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $chkUser->execute([$adminUser]);
        if ($chkUser->fetch()) {
            return [
                'success' => false,
                'client_id' => null,
                'error' => 'نام کاربری «' . $adminUser . '» قبلاً در سیستم استفاده شده است. لطفاً نام دیگری انتخاب کنید.',
            ];
        }

        // چک تکراری بودن یوزرنیم در platform_admins
        $chkAdmin = $pdo->prepare("SELECT id FROM platform_admins WHERE username = ? LIMIT 1");
        $chkAdmin->execute([$adminUser]);
        if ($chkAdmin->fetch()) {
            return [
                'success' => false,
                'client_id' => null,
                'error' => 'نام کاربری «' . $adminUser . '» با مدیر پلتفرم تداخل دارد. لطفاً نام دیگری انتخاب کنید.',
            ];
        }

        try {
            $pdo->beginTransaction();

            // ۱) کلاینت
            $ins = $pdo->prepare("INSERT INTO clients (slug, name, plan_id, theme, status) VALUES (?, ?, ?, ?, 'active')");
            $ins->execute([$slug, $name, $planId, $theme]);
            $clientId = (int)$pdo->lastInsertId();

            // ۲) کاربر ادمین
            $hash = password_hash($adminPass, PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO users (client_id, username, password_hash, role, is_active) VALUES (?, ?, ?, 'admin', 1)")
                ->execute([$clientId, $adminUser, $hash]);

            // ۳) پوشه کلاینت
            $clientDir = __DIR__ . '/../../clients/' . $slug;
            if (!is_dir($clientDir)) mkdir($clientDir, 0755, true);

            // ۴) theme.css
            $themeCss = ":root {\n  --c-ink: $cInk;\n  --c-amber: $cAmber;\n  --c-sand: $cSand;\n  --c-cream: $cCream;\n}\n";
            file_put_contents($clientDir . '/theme.css', $themeCss);

            // ۵) menu.json خالی
            $menuJson = [
                'brand' => [
                    'title' => $name,
                    'tagline' => '',
                    'logo' => '',
                ],
                'contact' => [
                    'address' => '',
                    'phone' => '',
                    'instagram' => '',
                ],
                'categories' => [],
            ];
            $menuJsonStr = json_encode($menuJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            file_put_contents($clientDir . '/menu.json', $menuJsonStr);

            $pdo->commit();

            return ['success' => true, 'client_id' => $clientId, 'error' => ''];

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('create_client_full error: ' . $e->getMessage());
            return ['success' => false, 'client_id' => null, 'error' => 'خطا در ساخت کلاینت: ' . $e->getMessage()];
        }
    }
}