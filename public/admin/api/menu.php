<?php
/**
 * admin/api/menu.php — API مدیریت منو
 * عملیات: GET (خواندن), POST با action (ایجاد/ویرایش/حذف)
 */

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/plan.php';
require __DIR__ . '/../includes/plan_guard.php';
require __DIR__ . '/../includes/theme.php';

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'ابتدا وارد شوید.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = getDB();
$plan = plan_row($pdo, $user['plan']);
$clientId = (int)$user['client_id'];

// ===== GET: خواندن منو =====
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $catsStmt = $pdo->prepare("SELECT * FROM categories WHERE client_id = ? ORDER BY sort_order, id");
    $catsStmt->execute([$clientId]);
    $categories = $catsStmt->fetchAll();

    foreach ($categories as &$c) {
        $st = $pdo->prepare("SELECT * FROM items WHERE category_id = ? ORDER BY sort_order, id");
        $st->execute([$c['id']]);
        $c['items'] = $st->fetchAll();
    }
    unset($c);

    echo json_encode([
        'success' => true,
        'categories' => $categories,
        'plan' => [
            'code' => $plan['code'],
            'max_items' => max_items($plan),
            'max_categories' => max_categories($plan),
            'allow_images' => can_images($plan),
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== POST: عملیات =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data)) {
        $data = $_POST;
    }

    $action = $data['action'] ?? '';

    try {
        switch ($action) {

            // --- ایجاد دسته‌بندی ---
            case 'create_category':
                guard_can_add_category($pdo, $user, $plan);

                $name = trim($data['name'] ?? '');
                $icon = trim($data['icon'] ?? '');
                if ($name === '') {
                    throw new Exception('نام دسته‌بندی نمی‌تواند خالی باشد.');
                }

                $st = $pdo->prepare("INSERT INTO categories (client_id, name, icon, sort_order) VALUES (?, ?, ?, ?)");
                $st->execute([$clientId, $name, $icon ?: null, 0]);

                echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
                break;

            // --- ویرایش دسته‌بندی ---
            case 'update_category':
                $id = (int)($data['id'] ?? 0);
                $name = trim($data['name'] ?? '');
                $icon = trim($data['icon'] ?? '');

                if ($id <= 0 || $name === '') {
                    throw new Exception('اطلاعات نامعتبر.');
                }

                $st = $pdo->prepare("UPDATE categories SET name = ?, icon = ? WHERE id = ? AND client_id = ?");
                $st->execute([$name, $icon ?: null, $id, $clientId]);

                echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                break;

            // --- حذف دسته‌بندی ---
            case 'delete_category':
                $id = (int)($data['id'] ?? 0);
                if ($id <= 0) throw new Exception('شناسه نامعتبر.');

                $st = $pdo->prepare("DELETE FROM categories WHERE id = ? AND client_id = ?");
                $st->execute([$id, $clientId]);

                echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                break;

            // --- ایجاد آیتم ---
            case 'create_item':
                guard_can_add_item($pdo, $user, $plan);

                $catId = (int)($data['category_id'] ?? 0);
                $name = trim($data['name'] ?? '');
                $desc = trim($data['description'] ?? '');
                $price = (int)($data['price'] ?? 0);

                if ($catId <= 0 || $name === '') {
                    throw new Exception('اطلاعات نامعتبر.');
                }

                // بررسی اینکه دسته‌بندی متعلق به همین کلاینت است
                $chk = $pdo->prepare("SELECT id FROM categories WHERE id = ? AND client_id = ?");
                $chk->execute([$catId, $clientId]);
                if (!$chk->fetch()) throw new Exception('دسته‌بندی پیدا نشد.');

                $st = $pdo->prepare("INSERT INTO items (category_id, name, description, price, sort_order) VALUES (?, ?, ?, ?, ?)");
                $st->execute([$catId, $name, $desc, $price, 0]);

                echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
                break;

            // --- ویرایش آیتم ---
            case 'update_item':
                $id = (int)($data['id'] ?? 0);
                $name = trim($data['name'] ?? '');
                $desc = trim($data['description'] ?? '');
                $price = (int)($data['price'] ?? 0);

                if ($id <= 0 || $name === '') {
                    throw new Exception('اطلاعات نامعتبر.');
                }

                // بررسی تعلق آیتم به کلاینت
                $chk = $pdo->prepare("
                    SELECT i.id FROM items i
                    JOIN categories c ON c.id = i.category_id
                    WHERE i.id = ? AND c.client_id = ?
                ");
                $chk->execute([$id, $clientId]);
                if (!$chk->fetch()) throw new Exception('آیتم پیدا نشد.');

                $st = $pdo->prepare("UPDATE items SET name = ?, description = ?, price = ? WHERE id = ?");
                $st->execute([$name, $desc, $price, $id]);

                echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                break;

            // --- حذف آیتم ---
            case 'delete_item':
                $id = (int)($data['id'] ?? 0);
                if ($id <= 0) throw new Exception('شناسه نامعتبر.');

                $chk = $pdo->prepare("
                    SELECT i.id FROM items i
                    JOIN categories c ON c.id = i.category_id
                    WHERE i.id = ? AND c.client_id = ?
                ");
                $chk->execute([$id, $clientId]);
                if (!$chk->fetch()) throw new Exception('آیتم پیدا نشد.');

                $st = $pdo->prepare("DELETE FROM items WHERE id = ?");
                $st->execute([$id]);

                echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                break;

            default:
                throw new Exception('عملیات نامعتبر.');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'متد پشتیبانی نمی‌شود.'], JSON_UNESCAPED_UNICODE);