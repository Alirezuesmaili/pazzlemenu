<?php
/**
 * menu-sync.php — همگام‌سازی menu.json از دیتابیس
 * 
 * این فایل تابع مشترک sync_menu_json() را فراهم می‌کند تا
 * از هر جایی (visual-edit, api/menu, client-create) قابل استفاده باشد.
 * 
 * قرارداد menu.json:
 * {
 *   "brand": { "title", "tagline", "logo" },
 *   "contact": { "address", "phone", "instagram", "location_url" },
 *   "categories": [
 *     { "id", "title", "subtitle", "image",
 *       "items": [ { "id", "name", "price", "desc", "badge", "image" } ]
 *     }
 *   ]
 * }
 */

if (!function_exists('sync_menu_json')) {

    /**
     * ساخت/بازسازی menu.json از DB برای یک کلاینت
     *
     * @param PDO    $pdo
     * @param int    $clientId
     * @param string $publicRoot مسیر ریشه public (پیش‌فرض: dirname(__DIR__))
     * @return array{success:bool, message:string, path?:string, categories?:int, items?:int}
     */
    function sync_menu_json(PDO $pdo, int $clientId, ?string $publicRoot = null): array
    {
        $publicRoot = $publicRoot ?? dirname(__DIR__);

        // ۱) اطلاعات کلاینت
        $st = $pdo->prepare("SELECT id, slug, name, logo FROM clients WHERE id = ?");
        $st->execute([$clientId]);
        $client = $st->fetch(PDO::FETCH_ASSOC);
        if (!$client) {
            return ['success' => false, 'message' => 'کلاینت پیدا نشد'];
        }
        $slug = (string)$client['slug'];
        $clientDir = $publicRoot . '/clients/' . $slug;
        if (!is_dir($clientDir)) {
            return ['success' => false, 'message' => 'پوشه کلاینت وجود ندارد: ' . $clientDir];
        }

        // ۲) دسته‌ها
        $st = $pdo->prepare("SELECT id, name, icon, sort_order FROM categories WHERE client_id = ? ORDER BY sort_order, id");
        $st->execute([$clientId]);
        $catRows = $st->fetchAll(PDO::FETCH_ASSOC);

        // ۳) آیتم‌ها
        $catIds = array_column($catRows, 'id');
        $itemsByCat = [];
        if ($catIds) {
            $in = implode(',', array_fill(0, count($catIds), '?'));
            $st = $pdo->prepare("SELECT id, category_id, name, price, description, image, is_available, sort_order
                                 FROM items WHERE category_id IN ($in) ORDER BY sort_order, id");
            $st->execute($catIds);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $itemsByCat[(int)$r['category_id']][] = $r;
            }
        }

        // ۴) ساخت آرایه menu.json
        $categories = [];
        $itemCount = 0;
        foreach ($catRows as $cat) {
            $cid = (int)$cat['id'];
            $items = [];
            foreach ($itemsByCat[$cid] ?? [] as $it) {
                $items[] = [
                    'id'    => (int)$it['id'],
                    'name'  => (string)$it['name'],
                    'price' => (int)$it['price'],
                    'desc'  => (string)($it['description'] ?? ''),
                    'badge' => '',
                    'image' => (string)($it['image'] ?? ''),
                ];
                $itemCount++;
            }
            $categories[] = [
                'id'       => $cid,
                'title'    => (string)$cat['name'],
                'subtitle' => '',
                'image'    => (string)($cat['icon'] ?? ''),
                'items'    => $items,
            ];
        }

        // ۵) تلاش برای خواندن مقادیر brand/contact از menu.json فعلی (برای حفظ داده‌های دستی)
        $menuPath = $clientDir . '/menu.json';
        $existing = ['brand' => [], 'contact' => []];
        if (is_file($menuPath)) {
            $raw = @file_get_contents($menuPath);
            $decoded = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $existing['brand']   = is_array($decoded['brand']   ?? null) ? $decoded['brand']   : [];
                $existing['contact'] = is_array($decoded['contact'] ?? null) ? $decoded['contact'] : [];
            }
        }

        // brand: title از DB (name کلاینت) اگر موجود نبود، از menu.json قبلی
        $brandTitle = (string)($existing['brand']['title'] ?? $existing['brand']['name'] ?? '');
        if ($brandTitle === '') {
            $brandTitle = (string)$client['name'];
        }
        $brandExisting = $existing['brand'] ?? [];
        $brand = [
            'title'   => $brandTitle,
            'tagline' => (string)($existing['brand']['tagline'] ?? ''),
            'logo'    => (string)($existing['brand']['logo'] ?? ($client['logo'] ?: 'logo.webp')),
        ];
        // alias: اگه name داشتیم، نگه نداریم
        unset($brand['name']);

        $contact = [
            'address'      => (string)($existing['contact']['address'] ?? ''),
            'phone'        => (string)($existing['contact']['phone'] ?? ''),
            'instagram'    => (string)($existing['contact']['instagram'] ?? ''),
            'location_url' => (string)($existing['contact']['location_url'] ?? ''),
        ];

        $menu = [
            'brand'      => $brand,
            'contact'    => $contact,
            'categories' => $categories,
        ];

        // ۶) نوشتن با UTF-8 بدون BOM
        $json = json_encode($menu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) {
            return ['success' => false, 'message' => 'خطا در encode JSON'];
        }
        $ok = @file_put_contents($menuPath, $json, LOCK_EX);
        if ($ok === false) {
            return ['success' => false, 'message' => 'خطا در نوشتن menu.json'];
        }

        return [
            'success'    => true,
            'message'    => 'menu.json همگام‌سازی شد',
            'path'       => $menuPath,
            'categories' => count($categories),
            'items'      => $itemCount,
        ];
    }
}