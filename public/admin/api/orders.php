<?php
/**
 * admin/api/orders.php — API مدیریت سفارش‌ها
 */

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/plan.php';

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'ابتدا وارد شوید.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = getDB();
$plan = plan_row($pdo, $user['plan']);
$clientId = (int)$user['client_id'];

// بررسی دسترسی: نقش cashier یا (admin با پلن allow_cashier)
$canOrders = ($user['role'] === 'cashier') || ($user['role'] === 'admin' && can_cashier($plan));
if (!$canOrders) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== GET: لیست سفارش‌ها =====
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare("
        SELECT o.*, 
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
        FROM orders o
        WHERE o.client_id = ?
        ORDER BY o.created_at DESC
        LIMIT 100
    ");
    $st->execute([$clientId]);
    $orders = $st->fetchAll();

    // خواندن آیتم‌های هر سفارش
    foreach ($orders as &$o) {
        $it = $pdo->prepare("
            SELECT oi.*, i.name AS item_name
            FROM order_items oi
            JOIN items i ON i.id = oi.item_id
            WHERE oi.order_id = ?
        ");
        $it->execute([$o['id']]);
        $o['items'] = $it->fetchAll();
    }
    unset($o);

    echo json_encode(['success' => true, 'orders' => $orders], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== POST: تغییر وضعیت =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $action = $data['action'] ?? '';

    try {
        if ($action === 'update_status') {
            $id = (int)($data['id'] ?? 0);
            $status = $data['status'] ?? '';

            if ($id <= 0) throw new Exception('شناسه نامعتبر.');

            $allowed = ['pending', 'preparing', 'served', 'paid', 'cancelled'];
            if (!in_array($status, $allowed, true)) {
                throw new Exception('وضعیت نامعتبر.');
            }

            // بررسی تعلق سفارش به کلاینت
            $chk = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND client_id = ?");
            $chk->execute([$id, $clientId]);
            if (!$chk->fetch()) throw new Exception('سفارش پیدا نشد.');

            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $id]);

            echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }

        throw new Exception('عملیات نامعتبر.');

    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'متد پشتیبانی نمی‌شود.'], JSON_UNESCAPED_UNICODE);