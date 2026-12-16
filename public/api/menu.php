<?php
/**
 * api/menu.php — API عمومی منو
 * ورودی: ?slug=cafe-luce
 * خروجی: JSON با categories و items (فقط is_available = 1)
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require __DIR__ . '/../db.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'پارامتر slug الزامی است.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getDB();

    // پیدا کردن کلاینت
    $clientStmt = $pdo->prepare("
        SELECT c.id, c.name, c.theme, c.logo, c.status, p.code AS plan_code
        FROM clients c
        JOIN plans p ON p.id = c.plan_id
        WHERE c.slug = ? AND c.status = 'active'
        LIMIT 1
    ");
    $clientStmt->execute([$slug]);
    $client = $clientStmt->fetch();

    if (!$client) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'کلاینت پیدا نشد.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $clientId = (int)$client['id'];

    // خواندن دسته‌بندی‌ها
    $catsStmt = $pdo->prepare("
        SELECT id, name, icon, sort_order
        FROM categories
        WHERE client_id = ?
        ORDER BY sort_order, id
    ");
    $catsStmt->execute([$clientId]);
    $categories = $catsStmt->fetchAll();

    // خواندن آیتم‌ها برای هر دسته
    foreach ($categories as &$cat) {
        $itemsStmt = $pdo->prepare("
            SELECT id, name, description, price, image, is_available, sort_order
            FROM items
            WHERE category_id = ? AND is_available = 1
            ORDER BY sort_order, id
        ");
        $itemsStmt->execute([$cat['id']]);
        $cat['items'] = $itemsStmt->fetchAll();
    }
    unset($cat);

    echo json_encode([
        'success' => true,
        'client' => [
            'slug' => $slug,
            'name' => $client['name'],
            'theme' => $client['theme'],
            'plan' => $client['plan_code'],
        ],
        'categories' => $categories,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطا در خواندن منو.'], JSON_UNESCAPED_UNICODE);
}