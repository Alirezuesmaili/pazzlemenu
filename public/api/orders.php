<?php
/**
 * public/api/orders.php — API عمومی ثبت سفارش
 *
 * POST /api/orders.php
 * Body (JSON):
 * {
 *   "client_slug": "cafe-luce",
 *   "table_number": "5",
 *   "items": [
 *     { "item_id": 1, "quantity": 2 },
 *     { "item_id": 3, "quantity": 1 }
 *   ]
 * }
 *
 * Response:
 * { "success": true, "message": "...", "data": { "order_id": 123, "total": 420000 } }
 */

// ===== Headers =====
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// فقط POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== Rate Limiting (۱۰ درخواست / دقیقه / IP) =====
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = sys_get_temp_dir() . '/orders_rate_' . md5($ip);
$now = time();
$rateData = file_exists($rateFile) ? json_decode(file_get_contents($rateFile), true) : null;
if (!$rateData || !isset($rateData['reset']) || $now > $rateData['reset']) {
    $rateData = ['count' => 0, 'reset' => $now + 60];
}
$rateData['count']++;
@file_put_contents($rateFile, json_encode($rateData));
if ($rateData['count'] > 10) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'تعداد درخواست زیاد — کمی صبر کنید'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== DB =====
require_once __DIR__ . '/../db.php';

$pdo = getDB();

// ===== خواندن body =====
$raw = file_get_contents('php://input');
$body = json_decode($raw, true);

if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON body'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== اعتبارسنجی =====
// client_slug فقط از URL (GET) — امن
$clientSlug = trim((string)($_GET['slug'] ?? ''));
if ($clientSlug === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'slug الزامی است'], JSON_UNESCAPED_UNICODE);
    exit;
}
$tableNumber = trim((string)($body['table_number'] ?? ''));
$items = $body['items'] ?? [];

if ($clientSlug === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'client_slug الزامی است'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_array($items) || count($items) === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'سبد خرید خالی است'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== پیدا کردن کلاینت =====
try {
    $stmt = $pdo->prepare("SELECT id, slug, name, status FROM clients WHERE slug = ? LIMIT 1");
    $stmt->execute([$clientSlug]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$client) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'کلاینت پیدا نشد'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (($client['status'] ?? '') !== 'active') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'این منو غیرفعال است'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ===== اعتبارسنجی items و محاسبه total =====
    // پشتیبانی از item_id عددی (دیتابیس) و name (برای دمو)
    $itemKeys = [];
    $itemQty = [];
    $itemNames = [];
    foreach ($items as $it) {
        $id = $it['item_id'] ?? '';
        $name = trim((string)($it['name'] ?? ''));
        $qty = (int)($it['quantity'] ?? 0);
        if ($qty <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'تعداد نامعتبر در سبد'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        // اگر id عددی بود → استفاده از id
        if (is_numeric($id) && (int)$id > 0) {
            $itemKeys[] = ['id' => (int)$id];
        } elseif ($name !== '') {
            $itemKeys[] = ['name' => $name];
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'آیتم نامعتبر در سبد'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $itemNames[] = $name;
        $itemQty[$id] = ($itemQty[$id] ?? 0) + $qty;
    }

    // خواندن قیمت‌ها از دیتابیس (نه از مرورگر!)
    $dbItems = [];
    foreach ($itemKeys as $key) {
        if (isset($key['id'])) {
            $stmt = $pdo->prepare("
                SELECT i.id, i.name, i.price, i.is_available, c.client_id
                FROM items i
                JOIN categories c ON c.id = i.category_id
                WHERE i.id = ? AND c.client_id = ?
            ");
            $stmt->execute([$key['id'], $client['id']]);
        } else {
            $stmt = $pdo->prepare("
                SELECT i.id, i.name, i.price, i.is_available, c.client_id
                FROM items i
                JOIN categories c ON c.id = i.category_id
                WHERE i.name = ? AND c.client_id = ?
            ");
            $stmt->execute([$key['name'], $client['id']]);
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) $dbItems[] = $row;
    }

    if (count($dbItems) === 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'محصولات سبد یافت نشد'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $total = 0;
    $orderItemsData = [];
    foreach ($dbItems as $dbi) {
        if (!(int)$dbi['is_available']) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'محصول "' . $dbi['name'] . '" موجود نیست'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        // پیدا کردن تعداد بر اساس id یا name
        $qty = 0;
        if (isset($itemQty[$dbi['id']])) $qty = $itemQty[$dbi['id']];
        if ($qty === 0 && isset($itemQty[$dbi['name']])) $qty = $itemQty[$dbi['name']];
        // جستجو در itemKeys برای name
        if ($qty === 0) {
            foreach ($itemKeys as $k) {
                if (isset($k['name']) && $k['name'] === $dbi['name']) {
                    // تعداد از itemQty با کلید رشته‌ای
                    foreach ($itemQty as $k2 => $v2) {
                        if ((string)$k2 === $dbi['name']) { $qty = $v2; break 2; }
                    }
                }
            }
        }
        if ($qty <= 0) continue;
        $price = (int)$dbi['price'];
        if ($price <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'محصول "' . $dbi['name'] . '" قیمت معتبر ندارد'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $total += $price * $qty;
        $orderItemsData[] = [
            'item_id' => (int)$dbi['id'],
            'quantity' => $qty,
            'price' => $price,
        ];
    }

    // ===== ثبت سفارش (تراکنش) =====
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO orders (client_id, table_number, status, total, created_at)
        VALUES (?, ?, 'pending', ?, NOW())
    ");
    $stmt->execute([$client['id'], $tableNumber !== '' ? $tableNumber : null, $total]);
    $orderId = (int)$pdo->lastInsertId();

    $stmtItem = $pdo->prepare("
        INSERT INTO order_items (order_id, item_id, quantity, price)
        VALUES (?, ?, ?, ?)
    ");
    foreach ($orderItemsData as $oi) {
        $stmtItem->execute([$orderId, $oi['item_id'], $oi['quantity'], $oi['price']]);
    }

    $pdo->commit();

    // ===== پاسخ موفق =====
    echo json_encode([
        'success' => true,
        'message' => 'سفارش با موفقیت ثبت شد',
        'data' => [
            'order_id' => $orderId,
            'total' => $total,
            'table_number' => $tableNumber,
            'status' => 'pending',
        ],
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('orders.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطا در ثبت سفارش'], JSON_UNESCAPED_UNICODE);
}