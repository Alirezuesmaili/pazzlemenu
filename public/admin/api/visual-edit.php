<?php
declare(strict_types=1);

/**
 * admin/api/visual-edit.php
 * ویرایشگر بصری: ذخیره در menu.json + همگام‌سازی با DB
 * پشتیبانی کامل از قالب‌های restoran1 و cafe3 و ...
 */

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/plan.php';
require __DIR__ . '/../includes/plan_guard.php';
require __DIR__ . '/../includes/theme.php';

header('Content-Type: application/json; charset=utf-8');

$isPreview = (($_GET['preview'] ?? '') === '1');
$previewClientId = (int)($_GET['id'] ?? 0);

if ($isPreview && $previewClientId > 0) {
    require_once __DIR__ . '/../../superadmin/includes/auth.php';
    require_platform_admin();
    $user = ['id'=>0,'client_id'=>$previewClientId,'username'=>'superadmin','role'=>'admin','plan'=>'vip','theme'=>$_GET['theme'] ?? 'restoran1'];
} else {
    $user = require_login();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'ورودی نامعتبر']);
    exit;
}

$action = trim((string)($data['action'] ?? 'edit'));
$pdo = getDB();
$clientId = (int)$user['client_id'];

// خواندن slug و theme واقعی کلاینت از DB
$st = $pdo->prepare("SELECT slug, theme FROM clients WHERE id = ?");
$st->execute([$clientId]);
$clientRow = $st->fetch(PDO::FETCH_ASSOC);
if (!$clientRow) {
    http_response_code(404);
    echo json_encode(['success'=>false,'message'=>'کلاینت یافت نشد']);
    exit;
}
$slug = (string)$clientRow['slug'];
$clientTheme = (string)($clientRow['theme'] ?: ($user['theme'] ?? 'default'));

$menuJsonPath = __DIR__ . '/../../clients/' . $slug . '/menu.json';
if (!is_file($menuJsonPath)) {
    http_response_code(404);
    echo json_encode(['success'=>false,'message'=>'menu.json یافت نشد']);
    exit;
}

$menu = json_decode(file_get_contents($menuJsonPath), true);
if (!is_array($menu)) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'JSON نامعتبر']);
    exit;
}

$plan = plan_row($pdo, $user['plan'] ?? 'economy');

// توابع کمکی
function save_menu(string $path, array $menu): void {
    $json = json_encode($menu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    file_put_contents($path, $json, LOCK_EX);
}
function find_category_index(array $menu, $catId): ?int {
    foreach ($menu['categories'] ?? [] as $i => $c) {
        if (isset($c['id']) && (string)$c['id'] === (string)$catId) return $i;
    }
    return null;
}
function find_item_location(array $menu, $itemId): ?array {
    foreach ($menu['categories'] ?? [] as $ci => $c) {
        foreach ($c['items'] ?? [] as $ii => $it) {
            if (isset($it['id']) && (string)$it['id'] === (string)$itemId) return ['catIndex'=>$ci,'itemIndex'=>$ii];
        }
    }
    return null;
}
function resolve_edit_path(array $menu, string $editId): ?array {
    $parts = explode('.', $editId);
    $head = $parts[0] ?? '';
    $n = count($parts);
    if ($head === 'brand' || $head === 'contact') {
        if ($head === 'contact' && ($parts[1] ?? '') === 'location_url') {
            if (!isset($menu['contact'])) $menu['contact'] = [];
            return $parts;
        }
        if ($head === 'contact' && ($parts[1] ?? '') === 'location_url') {
            if (!isset($menu['contact'])) $menu['contact'] = [];
            return $parts;
        }
        return (array_key_exists($parts[1] ?? '', $menu[$head] ?? [])) ? $parts : null;
    }
    if ($head === 'category' && $n === 3) {
        $ci = find_category_index($menu, $parts[1]);
        return ($ci !== null && array_key_exists($parts[2], $menu['categories'][$ci])) ? ['categories',$ci,$parts[2]] : null;
    }
    if ($head === 'item' && $n === 3) {
        $loc = find_item_location($menu, $parts[1]);
        return ($loc && array_key_exists($parts[2], $menu['categories'][$loc['catIndex']]['items'][$loc['itemIndex']]))
            ? ['categories',$loc['catIndex'],'items',$loc['itemIndex'],$parts[2]] : null;
    }
    if ($head === 'categories' && $n === 3 && is_numeric($parts[1])) {
        $ci = (int)$parts[1];
        return (isset($menu['categories'][$ci]) && array_key_exists($parts[2], $menu['categories'][$ci])) ? ['categories',$ci,$parts[2]] : null;
    }
    if ($head === 'categories' && $n === 5 && $parts[2] === 'items') {
        $ci = (int)$parts[1]; $ii = (int)$parts[3];
        return (isset($menu['categories'][$ci]['items'][$ii]) && array_key_exists($parts[4], $menu['categories'][$ci]['items'][$ii]))
            ? ['categories',$ci,'items',$ii,$parts[4]] : null;
    }
    return null;
}

function sync_edit_to_db(PDO $pdo, int $clientId, string $editId, $value): void {
    $parts = explode('.', $editId);
    $head = $parts[0] ?? '';
    $n = count($parts);
    try {
        if ($head === 'brand' && ($parts[1] ?? '') === 'title') {
            $pdo->prepare("UPDATE clients SET name = ? WHERE id = ?")->execute([(string)$value, $clientId]);
        } elseif ($head === 'brand' && ($parts[1] ?? '') === 'logo') {
            $pdo->prepare("UPDATE clients SET logo = ? WHERE id = ?")->execute([(string)$value, $clientId]);
        } elseif ($head === 'category' && $n === 3 && $parts[2] === 'title') {
            $pdo->prepare("UPDATE categories SET name = ? WHERE id = ? AND client_id = ?")->execute([(string)$value, (int)$parts[1], $clientId]);
        } elseif ($head === 'category' && $n === 3 && $parts[2] === 'image') {
            $pdo->prepare("UPDATE categories SET icon = ? WHERE id = ? AND client_id = ?")->execute([(string)$value, (int)$parts[1], $clientId]);
        } elseif ($head === 'item' && $n === 3 && $parts[2] === 'name') {
            $pdo->prepare("UPDATE items SET name = ? WHERE id = ? AND category_id IN (SELECT id FROM categories WHERE client_id = ?)")->execute([(string)$value, (int)$parts[1], $clientId]);
        } elseif ($head === 'item' && $n === 3 && $parts[2] === 'price') {
            $price = is_numeric($value) ? (int)$value : (int)preg_replace('/[^0-9]/', '', (string)$value);
            $pdo->prepare("UPDATE items SET price = ? WHERE id = ? AND category_id IN (SELECT id FROM categories WHERE client_id = ?)")->execute([$price, (int)$parts[1], $clientId]);
        } elseif ($head === 'item' && $n === 3 && $parts[2] === 'desc') {
            $pdo->prepare("UPDATE items SET description = ? WHERE id = ? AND category_id IN (SELECT id FROM categories WHERE client_id = ?)")->execute([(string)$value, (int)$parts[1], $clientId]);
        } elseif ($head === 'item' && $n === 3 && $parts[2] === 'image') {
            $pdo->prepare("UPDATE items SET image = ? WHERE id = ? AND category_id IN (SELECT id FROM categories WHERE client_id = ?)")->execute([(string)$value, (int)$parts[1], $clientId]);
        }
    } catch (Throwable $e) {
        error_log('sync_edit_to_db: ' . $e->getMessage());
    }
}

// ============================================================
// action: edit
// ============================================================
if ($action === 'edit') {
    $editId = trim((string)($data['editId'] ?? ''));
    $text   = trim((string)($data['text'] ?? ''));
    if ($editId === '') { http_response_code(400); echo json_encode(['success'=>false,'message'=>'editId خالی']); exit; }
    $realPath = resolve_edit_path($menu, $editId);
    if ($realPath === null) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'مسیر یافت نشد: '.$editId]); exit; }
    if (preg_match('/\.price$/', $editId)) {
        $text = preg_replace('/[^0-9]/', '', $text);
    }
    $ref = &$menu;
    foreach ($realPath as $seg) { $ref = &$ref[$seg]; }
    $ref = $text; unset($ref);
    save_menu($menuJsonPath, $menu);
    sync_edit_to_db($pdo, $clientId, $editId, $text);
    echo json_encode(['success'=>true,'message'=>'ذخیره شد','editId'=>$editId,'text'=>$text]);
    exit;
}

// ============================================================
// action: add-category
// ============================================================
if ($action === 'add-category') {
    $title = trim((string)($data['title'] ?? 'دسته جدید'));
    $subtitle = trim((string)($data['subtitle'] ?? ''));
    $ins = $pdo->prepare("INSERT INTO categories (client_id, name, sort_order) VALUES (?, ?, 0)");
    $ins->execute([$clientId, $title]);
    $newId = (int)$pdo->lastInsertId();
    $menu['categories'][] = ['id'=>$newId,'title'=>$title,'subtitle'=>$subtitle,'image'=>'','items'=>[]];
    save_menu($menuJsonPath, $menu);
    echo json_encode(['success'=>true,'message'=>'دسته اضافه شد','id'=>$newId]);
    exit;
}

// ============================================================
// action: delete-category
// ============================================================
if ($action === 'delete-category') {
    $catId = $data['id'] ?? null;
    $index = (int)($data['index'] ?? -1);
    $ci = ($catId !== null) ? find_category_index($menu, $catId) : (($index >= 0 && isset($menu['categories'][$index])) ? $index : null);
    if ($ci === null) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'دسته یافت نشد']); exit; }
    $removed = $menu['categories'][$ci];
    array_splice($menu['categories'], $ci, 1);
    save_menu($menuJsonPath, $menu);
    if (isset($removed['id']) && is_numeric($removed['id'])) {
        $pdo->prepare("DELETE FROM categories WHERE id = ? AND client_id = ?")->execute([(int)$removed['id'], $clientId]);
    }
    echo json_encode(['success'=>true,'message'=>'دسته حذف شد']);
    exit;
}

// ============================================================
// action: add-item
// ============================================================
if ($action === 'add-item') {
    $catId = $data['categoryId'] ?? null;
    $catIndex = (int)($data['categoryIndex'] ?? -1);
    $ci = ($catId !== null) ? find_category_index($menu, $catId) : (($catIndex >= 0 && isset($menu['categories'][$catIndex])) ? $catIndex : null);
    if ($ci === null) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'دسته یافت نشد']); exit; }
    $name = trim((string)($data['name'] ?? 'محصول جدید'));
    $price = (int)preg_replace('/[^0-9]/', '', (string)($data['price'] ?? '0'));
    $desc = trim((string)($data['desc'] ?? ''));
    $badge = trim((string)($data['badge'] ?? ''));
    $dbCatId = (int)($menu['categories'][$ci]['id'] ?? 0);
    if ($dbCatId <= 0) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'id دسته یافت نشد']); exit; }
    $ins = $pdo->prepare("INSERT INTO items (category_id, name, description, price, is_available, sort_order) VALUES (?, ?, ?, ?, 1, 0)");
    $ins->execute([$dbCatId, $name, $desc, $price]);
    $newItemId = (int)$pdo->lastInsertId();
    $menu['categories'][$ci]['items'][] = ['id'=>$newItemId,'name'=>$name,'price'=>$price,'desc'=>$desc,'badge'=>$badge,'image'=>''];
    save_menu($menuJsonPath, $menu);
    echo json_encode(['success'=>true,'message'=>'محصول اضافه شد','id'=>$newItemId]);
    exit;
}

// ============================================================
// action: delete-item
// ============================================================
if ($action === 'delete-item') {
    $itemId = $data['id'] ?? null;
    $catIndex = (int)($data['categoryIndex'] ?? -1);
    $itemIndex = (int)($data['itemIndex'] ?? -1);
    if ($itemId !== null) {
        $loc = find_item_location($menu, $itemId);
        if (!$loc) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'محصول یافت نشد']); exit; }
        $ci = $loc['catIndex']; $ii = $loc['itemIndex'];
    } else {
        if ($catIndex < 0 || !isset($menu['categories'][$catIndex]['items'][$itemIndex])) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'محصول یافت نشد']); exit; }
        $ci = $catIndex; $ii = $itemIndex;
    }
    $removed = $menu['categories'][$ci]['items'][$ii];
    array_splice($menu['categories'][$ci]['items'], $ii, 1);
    save_menu($menuJsonPath, $menu);
    if (isset($removed['id']) && is_numeric($removed['id'])) {
        $pdo->prepare("DELETE FROM items WHERE id = ? AND category_id IN (SELECT id FROM categories WHERE client_id = ?)")->execute([(int)$removed['id'], $clientId]);
    }
    echo json_encode(['success'=>true,'message'=>'محصول حذف شد']);
    exit;
}

// ============================================================
// action: set-image
// ============================================================
if ($action === 'set-image') {
    $target = trim((string)($data['target'] ?? ''));
    $path   = trim((string)($data['path'] ?? ''));
    if ($target === '') { http_response_code(400); echo json_encode(['success'=>false,'message'=>'target خالی']); exit; }

    // کنترل پشتیبانی تصویر بر اساس قالب و پلن (restoran1 همیشه مجاز)
    $isRestoran = ($clientTheme === 'restoran1' || $clientTheme === 'ghanadi1');
    if ($target === 'brand.logo' || $target === 'brand.hero_image') {
        // همیشه مجاز
    } elseif (preg_match('/^category\.\d+\.image$/', $target) || preg_match('/^categories\.\d+\.image$/', $target)) {
        if (!$isRestoran && function_exists('guard_can_upload_category_image')) guard_can_upload_category_image($clientTheme);
    } elseif (preg_match('/^item\.\d+\.image$/', $target) || preg_match('/^categories\.\d+\.items\.\d+\.image$/', $target)) {
        if (!$isRestoran && $clientTheme !== 'ghanadi1' && function_exists('guard_can_upload_product_image')) guard_can_upload_product_image($plan, $clientTheme);
    } else {
        http_response_code(400);
        echo json_encode(['success'=>false,'message'=>'target نامعتبر: '.$target]);
        exit;
    }

    $realPath = resolve_edit_path($menu, $target);
    if ($realPath === null && $target === 'brand.hero_image') {
        $menu['brand']['hero_image'] = $path;
        save_menu($menuJsonPath, $menu);
        sync_edit_to_db($pdo, $clientId, $target, $path);
        echo json_encode(['success'=>true,'message'=>'تصویر هیرو ذخیره شد','target'=>$target,'path'=>$path]);
        exit;
    }
    if ($realPath === null) {
        // اگر تصویر موردنظر در menu.json نبود، اضافه کن (مثلاً برای brand.logo)
        $parts = explode('.', $target);
        if ($parts[0] === 'brand' && ($parts[1] ?? '') === 'logo') {
            $menu['brand']['logo'] = $path;
            save_menu($menuJsonPath, $menu);
            sync_edit_to_db($pdo, $clientId, $target, $path);
            echo json_encode(['success'=>true,'message'=>'لوگو ذخیره شد','target'=>$target,'path'=>$path]);
            exit;
        }
        http_response_code(404);
        echo json_encode(['success'=>false,'message'=>'مسیر target یافت نشد: '.$target]);
        exit;
    }

    $ref = &$menu;
    foreach ($realPath as $seg) { $ref = &$ref[$seg]; }
    $ref = $path; unset($ref);
    save_menu($menuJsonPath, $menu);
    sync_edit_to_db($pdo, $clientId, $target, $path);
    echo json_encode(['success'=>true,'message'=>'تصویر ذخیره شد','target'=>$target,'path'=>$path]);
    exit;
}

http_response_code(400);
echo json_encode(['success'=>false,'message'=>'action نامعتبر: '.$action]);