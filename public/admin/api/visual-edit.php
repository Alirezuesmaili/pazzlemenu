<?php
declare(strict_types=1);

/**
 * admin/api/visual-edit.php
 * ذخیره تغییرات ویرایشگر بصری در menu.json
 *
 * action:
 *   - edit          → ویرایش متن (editId + text)
 *   - add-category  → افزودن دسته (title, subtitle)
 *   - delete-category → حذف دسته (index)
 *   - add-item      → افزودن محصول (categoryIndex, name, price, desc, badge)
 *   - delete-item   → حذف محصول (categoryIndex, itemIndex)
 *   - set-image     → ذخیره مسیر تصویر (target, path)
 *                     target: "brand.logo" | "categories.<i>.image" | "categories.<i>.items.<j>.image"
 */

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/plan.php';
require __DIR__ . '/../includes/plan_guard.php';
require __DIR__ . '/../includes/theme.php';

header('Content-Type: application/json; charset=utf-8');

// ---------- احراز هویت ----------
$isPreview = (($_GET['preview'] ?? '') === '1');
$previewClientId = (int)($_GET['id'] ?? 0);

if ($isPreview && $previewClientId > 0) {
    try {
        require_once __DIR__ . '/../../superadmin/includes/auth.php';
        require_platform_admin();
    } catch (Throwable $e) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'احراز هویت نشده']);
        exit;
    }
    $user = [
        'id' => 0,
        'client_id' => $previewClientId,
        'username' => 'superadmin',
        'role' => 'admin',
        'plan' => 'vip',
        'theme' => $_GET['theme'] ?? 'default',
    ];
} else {
    try {
        $user = require_login();
    } catch (Throwable $e) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'احراز هویت نشده']);
        exit;
    }
}

// ---------- ورودی ----------
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ورودی نامعتبر']);
    exit;
}

$action = trim((string)($data['action'] ?? 'edit'));

// ---------- گرفتن slug کلاینت ----------
$pdo = getDB();

if ($isPreview && $previewClientId > 0) {
    $st = $pdo->prepare("SELECT slug FROM clients WHERE id = ?");
    $st->execute([$previewClientId]);
    $slug = (string)$st->fetchColumn();
    if ($slug === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'کلاینت یافت نشد']);
        exit;
    }
} else {
    $slug = '';
    if (!empty($user['client_id'])) {
        $st = $pdo->prepare("SELECT slug FROM clients WHERE id = ?");
        $st->execute([$user['client_id']]);
        $slug = (string)$st->fetchColumn();
    }
    if ($slug === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'کلاینت یافت نشد']);
        exit;
    }
}

// ---------- مسیر menu.json ----------
$menuJsonPath = __DIR__ . '/../../clients/' . $slug . '/menu.json';

if (!is_file($menuJsonPath)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'menu.json یافت نشد']);
    exit;
}

// ---------- خواندن JSON ----------
$menu = json_decode(file_get_contents($menuJsonPath), true);

if (!is_array($menu)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'JSON نامعتبر']);
    exit;
}

// ---------- plan & theme ----------
if ($isPreview && $previewClientId > 0) {
    $plan = plan_row($pdo, 'vip');
    $theme = $_GET['theme'] ?? 'default';
} else {
    $plan = plan_row($pdo, $user['plan']);
    $theme = $user['theme'] ?? 'default';
}

// ---------- helper: ذخیره JSON ----------
function save_menu(string $path, array $menu): void {
    $json = json_encode($menu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'خطا در تولید JSON']);
        exit;
    }
    if (file_put_contents($path, $json) === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'خطا در ذخیره فایل']);
        exit;
    }
}

// ============================================================
// action: edit
// ============================================================
if ($action === 'edit') {
    $editId = trim((string)($data['editId'] ?? ''));
    $text   = trim((string)($data['text'] ?? ''));

    if ($editId === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'editId خالی است']);
        exit;
    }

    $path = explode('.', $editId);
    $ref = &$menu;
    foreach ($path as $segment) {
        if (is_array($ref) && array_key_exists($segment, $ref)) {
            $ref = &$ref[$segment];
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'مسیر editId یافت نشد: ' . $editId]);
            exit;
        }
    }
    $ref = $text;
    unset($ref);

    save_menu($menuJsonPath, $menu);

    echo json_encode(['success' => true, 'message' => 'تغییر ذخیره شد', 'editId' => $editId, 'text' => $text]);
    exit;
}

// ============================================================
// action: add-category
// ============================================================
if ($action === 'add-category') {
    guard_can_add_category($pdo, $user, $plan);

    $title    = trim((string)($data['title'] ?? 'دسته جدید'));
    $subtitle = trim((string)($data['subtitle'] ?? ''));

    $newId = 'cat-' . bin2hex(random_bytes(3));

    $menu['categories'][] = [
        'id'       => $newId,
        'title'    => $title,
        'subtitle' => $subtitle,
        'image'    => '',
        'items'    => [],
    ];

    save_menu($menuJsonPath, $menu);

    // ===== همگام‌سازی با دیتابیس =====
    try {
        $insCat = $pdo->prepare("INSERT INTO categories (client_id, name, sort_order) VALUES (?, ?, 0)");
        $insCat->execute([$user['client_id'], $title]);
    } catch (Throwable $e) {
        error_log('sync add-category DB error: ' . $e->getMessage());
    }

    echo json_encode(['success' => true, 'message' => 'دسته اضافه شد', 'id' => $newId]);
    exit;
}

// ============================================================
// action: delete-category
// ============================================================
if ($action === 'delete-category') {
    $index = (int)($data['index'] ?? -1);

    if ($index < 0 || !isset($menu['categories'][$index])) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'دسته یافت نشد']);
        exit;
    }

    array_splice($menu['categories'], $index, 1);

    save_menu($menuJsonPath, $menu);

    echo json_encode(['success' => true, 'message' => 'دسته حذف شد']);
    exit;
}

// ============================================================
// action: add-item
// ============================================================
if ($action === 'add-item') {
    guard_can_add_item($pdo, $user, $plan);

    $catIndex = (int)($data['categoryIndex'] ?? -1);
    if ($catIndex < 0 || !isset($menu['categories'][$catIndex])) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'دسته یافت نشد']);
        exit;
    }

    $name  = trim((string)($data['name'] ?? 'محصول جدید'));
    $price = trim((string)($data['price'] ?? '۰'));
    $desc  = trim((string)($data['desc'] ?? ''));
    $badge = trim((string)($data['badge'] ?? ''));

    $newId = 'item-' . bin2hex(random_bytes(3));

    $menu['categories'][$catIndex]['items'][] = [
        'id'    => $newId,
        'name'  => $name,
        'price' => $price,
        'desc'  => $desc,
        'badge' => $badge,
        'image' => '',
    ];

    save_menu($menuJsonPath, $menu);

    // ===== همگام‌سازی با دیتابیس =====
    try {
        $catTitle = $menu['categories'][$catIndex]['title'] ?? '';
        $catSt = $pdo->prepare("SELECT id FROM categories WHERE client_id = ? AND name = ? LIMIT 1");
        $catSt->execute([$user['client_id'], $catTitle]);
        $dbCatId = $catSt->fetchColumn();

        if ($dbCatId) {
            $insItem = $pdo->prepare("INSERT INTO items (category_id, name, description, price, is_available, sort_order) VALUES (?, ?, ?, ?, 1, 0)");
            $insItem->execute([$dbCatId, $name, $desc, (int)$price]);
        }
    } catch (Throwable $e) {
        // خطای DB نباید مانع ذخیره‌ی menu.json بشه
        error_log('sync add-item DB error: ' . $e->getMessage());
    }

    echo json_encode(['success' => true, 'message' => 'محصول اضافه شد', 'id' => $newId]);
    exit;
}

// ============================================================
// action: delete-item
// ============================================================
if ($action === 'delete-item') {
    $catIndex  = (int)($data['categoryIndex'] ?? -1);
    $itemIndex = (int)($data['itemIndex'] ?? -1);

    if ($catIndex < 0 || !isset($menu['categories'][$catIndex])) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'دسته یافت نشد']);
        exit;
    }
    if ($itemIndex < 0 || !isset($menu['categories'][$catIndex]['items'][$itemIndex])) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'محصول یافت نشد']);
        exit;
    }

    $removedItem = $menu['categories'][$catIndex]['items'][$itemIndex] ?? null;
    array_splice($menu['categories'][$catIndex]['items'], $itemIndex, 1);

    save_menu($menuJsonPath, $menu);

    // ===== همگام‌سازی با دیتابیس =====
    try {
        if ($removedItem && isset($removedItem['name'])) {
            $catTitle = $menu['categories'][$catIndex]['title'] ?? '';
            $catSt = $pdo->prepare("SELECT id FROM categories WHERE client_id = ? AND name = ? LIMIT 1");
            $catSt->execute([$user['client_id'], $catTitle]);
            $dbCatId = $catSt->fetchColumn();

            if ($dbCatId) {
                $delSt = $pdo->prepare("DELETE FROM items WHERE category_id = ? AND name = ? LIMIT 1");
                $delSt->execute([$dbCatId, $removedItem['name']]);
            }
        }
    } catch (Throwable $e) {
        error_log('sync delete-item DB error: ' . $e->getMessage());
    }

    echo json_encode(['success' => true, 'message' => 'محصول حذف شد']);
    exit;
}

// ============================================================
// action: set-image
// ============================================================
if ($action === 'set-image') {
    $target = trim((string)($data['target'] ?? ''));
    $path   = trim((string)($data['path'] ?? ''));

    if ($target === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'target خالی است']);
        exit;
    }

    // کنترل دسترسی بر اساس نوع target
    if ($target === 'brand.logo') {
        guard_can_upload_logo($theme);
    } elseif (preg_match('/^categories\.\d+\.image$/', $target)) {
        guard_can_upload_category_image($theme);
    } elseif (preg_match('/^categories\.\d+\.items\.\d+\.image$/', $target)) {
        guard_can_upload_product_image($plan, $theme);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'target نامعتبر: ' . $target]);
        exit;
    }

    $segments = explode('.', $target);
    $ref = &$menu;
    foreach ($segments as $segment) {
        if (is_array($ref) && array_key_exists($segment, $ref)) {
            $ref = &$ref[$segment];
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'مسیر target یافت نشد: ' . $target]);
            exit;
        }
    }
    $ref = $path;
    unset($ref);

    save_menu($menuJsonPath, $menu);

    echo json_encode(['success' => true, 'message' => 'تصویر ذخیره شد', 'target' => $target, 'path' => $path]);
    exit;
}

// ============================================================
// action نامعتبر
// ============================================================
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'action نامعتبر: ' . $action]);