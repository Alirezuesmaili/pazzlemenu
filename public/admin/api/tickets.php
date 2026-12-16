<?php
/**
 * admin/api/tickets.php — API تیکت‌ها (برای ادمین کلاینت)
 */

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'ابتدا وارد شوید.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = getDB();
$clientId = (int)$user['client_id'];

// ===== GET: لیست تیکت‌های کلاینت =====
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare("
        SELECT t.*, u.username
        FROM tickets t
        JOIN users u ON u.id = t.user_id
        WHERE t.client_id = ?
        ORDER BY t.created_at DESC
    ");
    $st->execute([$clientId]);

    echo json_encode(['success' => true, 'tickets' => $st->fetchAll()], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== POST: ارسال تیکت جدید =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $action = $data['action'] ?? '';

    try {
        if ($action === 'create_ticket') {
            $subject = trim($data['subject'] ?? '');
            $body = trim($data['body'] ?? '');

            if ($subject === '' || $body === '') {
                throw new Exception('موضوع و متن تیکت الزامی هستند.');
            }

            $ins = $pdo->prepare("
                INSERT INTO tickets (client_id, user_id, subject, body, status)
                VALUES (?, ?, ?, ?, 'open')
            ");
            $ins->execute([$clientId, $user['id'], $subject, $body]);

            echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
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