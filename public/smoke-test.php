<?php
/**
 * smoke-test.php — تست خودکار ویرایشگر برای یک کلاینت
 * استفاده: php public/smoke-test.php [slug]
 * مثال: php public/smoke-test.php restoran-demo
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }

require __DIR__ . '/db.php';
require __DIR__ . '/includes/menu-sync.php';

$slug = $argv[1] ?? 'restoran-demo';
$pdo = getDB();
$st = $pdo->prepare("SELECT id, slug, theme FROM clients WHERE slug = ?");
$st->execute([$slug]);
$client = $st->fetch(PDO::FETCH_ASSOC);
if (!$client) { fwrite(STDERR, "Client not found: $slug\n"); exit(1); }

$clientId = (int)$client['id'];
$theme = (string)$client['theme'];
$menuPath = __DIR__ . '/clients/' . $slug . '/menu.json';

echo "=== SMOKE TEST: $slug (id=$clientId, theme=$theme) ===\n";

$fail = 0;

function check($label, $ok, $extra = '') {
    global $fail;
    echo ($ok ? "  ✅ " : "  ❌ ") . $label . ($extra !== '' ? " — $extra" : '') . "\n";
    if (!$ok) $fail++;
}

// ۱) menu.json وجود و ساختار
check('menu.json exists', is_file($menuPath), $menuPath);
$menu = is_file($menuPath) ? json_decode((string)file_get_contents($menuPath), true) : null;
check('menu.json valid JSON', is_array($menu));
check('brand.title exists', isset($menu['brand']['title']), (string)($menu['brand']['title'] ?? ''));
check('brand.logo exists', array_key_exists('logo', $menu['brand'] ?? []));

// ۲) خواندن دسته و آیتم اول
$cat = $menu['categories'][0] ?? null;
$item = $cat['items'][0] ?? null;
check('has at least one category', $cat !== null, $cat['title'] ?? '');
check('has at least one item', $item !== null, $item['name'] ?? '');

// ۳) تست تغییرات از طریق توابع داخلی visual-edit (بدون HTTP) — شبیه‌سازی مستقیم
// چون visual-edit به auth وابسته است، اینجا فقط DB و menu.json را بررسی می‌کنیم
// که sync عمل می‌کند و ساختار منسجم است.

// ۴) بررسی consistency بین menu.json و DB (تعداد دسته‌ها/آیتم‌ها)
$stc = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE client_id = ?");
$stc->execute([$clientId]);
$dbCatCount = (int)$stc->fetchColumn();
$jsonCatCount = is_array($menu['categories'] ?? null) ? count($menu['categories']) : 0;
check('categories count matches DB', $dbCatCount === $jsonCatCount, "db=$dbCatCount json=$jsonCatCount");

$sti = $pdo->prepare("SELECT COUNT(*) FROM items WHERE category_id IN (SELECT id FROM categories WHERE client_id = ?)");
$sti->execute([$clientId]);
$dbItemCount = (int)$sti->fetchColumn();
$jsonItemCount = 0;
if (is_array($menu['categories'] ?? null)) foreach ($menu['categories'] as $c) { $jsonItemCount += count($c['items'] ?? []); }
check('items count matches DB', $dbItemCount === $jsonItemCount, "db=$dbItemCount json=$jsonItemCount");

// ۵) بررسی شناسه‌های id در menu.json با DB
if ($cat) {
    $stId = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id = ? AND client_id = ?");
    $stId->execute([(int)$cat['id'], $clientId]);
    check('category id exists in DB', (int)$stId->fetchColumn() === 1, 'catId=' . ($cat['id'] ?? 'null'));
}
if ($item) {
    $stId2 = $pdo->prepare("SELECT COUNT(*) FROM items WHERE id = ?");
    $stId2->execute([(int)$item['id']]);
    check('item id exists in DB', (int)$stId2->fetchColumn() === 1, 'itemId=' . ($item['id'] ?? 'null'));
}

// ۶) بررسی اتصال menu.html به hooks
$htmlPath = __DIR__ . '/clients/' . $slug . '/menu.html';
$html = is_file($htmlPath) ? (string)file_get_contents($htmlPath) : '';
check('menu.html exists', is_file($htmlPath));
check('menu.html references theme-editor-hooks.js', strpos($html, 'theme-editor-hooks.js') !== false);
check('menu.html has brand.title data-edit', strpos($html, 'data-edit="brand.title"') !== false);
check('menu.html has brand.logo data-edit', strpos($html, 'data-edit="brand.logo"') !== false);

echo "\n=== RESULT: " . ($fail === 0 ? "ALL OK" : "$fail FAILED") . " ===\n";
exit($fail === 0 ? 0 : 1);