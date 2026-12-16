<?php
/**
 * admin/api/users.php — API مدیریت کاربران (فقط صندوق‌دار برای ادمین کلاینت)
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

// فقط نقش admin می‌تواند کاربران را مدیریت کند
if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// بررسی allow_admin
if (!can_admin($plan)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'پلن فعلی شما اجازه‌ی مدیریت کاربران را ندارد.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== GET: لیست کاربران (فقط صندوق‌دارها + خود ادمین) =====
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare("SELECT id, username, role, is_active, last_login, created_at FROM users WHERE client_id = ? ORDER BY role, id");
    $st->execute([$clientId]);

    echo json_encode([
        'success' => true,
        'users' => $st->fetchAll(),
        'plan' => [
            'code' => $plan['code'],
            'allow_cashier' => can_cashier($plan),
            'max_cashiers' => $plan['code'] === 'pro' ? 2 : ($plan['code'] === 'vip' ? null : 0),
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ===== POST: عملیات =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;

    $action = $data['action'] ?? '';

    try {
        switch ($action) {

            // --- ایجاد صندوق‌دار ---
            case 'create_user':
                if (!can_cashier($plan)) {
                    throw new Exception('پلن فعلی شما اجازه‌ی ساخت صندوق‌دار را ندارد.');
                }

                // محدودیت تعداد صندوق‌دار
                $maxCashiers = $plan['code'] === 'pro' ? 2 : ($plan['code'] === 'vip' ? null : 0);
                if ($maxCashiers !== null) {
                    $cnt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE client_id = ? AND role = 'cashier'");
                    $cnt->execute([$clientId]);
                    if ((int)$cnt->fetchColumn() >= $maxCashiers) {
                        throw new Exception("به سقف صندوق‌دارها ($maxCashiers) رسیده‌اید.");
                    }
                }

                $username = trim($data['username'] ?? '');
                $password = $data['password'] ?? '';

                if ($username === '' || strlen($password) < 6) {
                    throw new Exception('نام کاربری الزامی و رمز باید حداقل ۶ کاراکتر باشد.');
                }

                // یکتایی سراسری نام کاربری
                if (username_exists($pdo, $username)) {
                    throw new Exception('این نام کاربری قبلاً در سیستم استفاده شده است.');
                }

                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins = $pdo->prepare("INSERT INTO users (client_id, username, password_hash, role, is_active) VALUES (?, ?, ?, 'cashier', 1)");
                $ins->execute([$clientId, $username, $hash]);

                echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
                break;

            // --- ویرایش صندوق‌دار ---
            case 'update_user':
                $id = (int)($data['id'] ?? 0);
                $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;
                $newPassword = $data['password'] ?? '';

                if ($id <= 0) throw new Exception('شناسه نامعتبر.');

                // کاربر نباید ادمین اصلی باشد (نمی‌توان صندوق‌دار را ادمین کرد یا ادمین را ویرایش کرد)
                $chk = $pdo->prepare("SELECT id, role FROM users WHERE id = ? AND client_id = ?");
                $chk->execute([$id, $clientId]);
                $target = $chk->fetch();
                if (!$target) throw new Exception('کاربر پیدا نشد.');
                if ($target['role'] !== 'cashier') {
                    throw new Exception('فقط صندوق‌دارها قابل ویرایش هستند.');
                }

                $params = [$isActive];
                $sql = "UPDATE users SET is_active = ?";

                if ($newPassword !== '') {
                    if (strlen($newPassword) < 6) throw new Exception('رمز جدید باید حداقل ۶ کاراکتر باشد.');
                    $sql .= ", password_hash = ?";
                    $params[] = password_hash($newPassword, PASSWORD_BCRYPT);
                }

                $sql .= " WHERE id = ? AND client_id = ?";
                $params[] = $id;
                $params[] = $clientId;

                $pdo->prepare($sql)->execute($params);

                echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                break;

            // --- حذف صندوق‌دار ---
            case 'delete_user':
                $id = (int)($data['id'] ?? 0);
                if ($id <= 0) throw new Exception('شناسه نامعتبر.');

                $chk = $pdo->prepare("SELECT id, role FROM users WHERE id = ? AND client_id = ?");
                $chk->execute([$id, $clientId]);
                $target = $chk->fetch();
                if (!$target) throw new Exception('کاربر پیدا نشد.');
                if ($target['role'] !== 'cashier') {
                    throw new Exception('فقط صندوق‌دارها قابل حذف هستند.');
                }

                $pdo->prepare("DELETE FROM users WHERE id = ? AND client_id = ?")->execute([$id, $clientId]);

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