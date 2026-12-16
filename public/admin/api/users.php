<?php
/**
 * admin/api/users.php — API مدیریت کاربران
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

// ===== GET: لیست کاربران =====
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $st = $pdo->prepare("SELECT id, username, role, is_active, last_login, created_at FROM users WHERE client_id = ? ORDER BY id");
    $st->execute([$clientId]);

    echo json_encode([
        'success' => true,
        'users' => $st->fetchAll(),
        'plan' => [
            'code' => $plan['code'],
            'max_users' => max_users($plan),
            'allow_cashier' => can_cashier($plan),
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

            // --- ایجاد کاربر ---
            case 'create_user':
                $max = max_users($plan);
                if ($max !== null) {
                    $cnt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE client_id = ?");
                    $cnt->execute([$clientId]);
                    if ((int)$cnt->fetchColumn() >= $max) {
                        throw new Exception("به سقف کاربران ($max) رسیده‌اید.");
                    }
                }

                $username = trim($data['username'] ?? '');
                $password = $data['password'] ?? '';
                $role = $data['role'] ?? 'admin';

                if ($username === '' || strlen($password) < 6) {
                    throw new Exception('نام کاربری الزامی و رمز باید حداقل ۶ کاراکتر باشد.');
                }

                if (!in_array($role, ['admin', 'cashier'], true)) {
                    throw new Exception('نقش نامعتبر.');
                }

                if ($role === 'cashier' && !can_cashier($plan)) {
                    throw new Exception('پلن فعلی شما اجازه‌ی نقش صندوقدار را ندارد.');
                }

                $chk = $pdo->prepare("SELECT id FROM users WHERE client_id = ? AND username = ?");
                $chk->execute([$clientId, $username]);
                if ($chk->fetch()) {
                    throw new Exception('این نام کاربری قبلاً ثبت شده است.');
                }

                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins = $pdo->prepare("INSERT INTO users (client_id, username, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)");
                $ins->execute([$clientId, $username, $hash, $role]);

                echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
                break;

            // --- ویرایش کاربر ---
            case 'update_user':
                $id = (int)($data['id'] ?? 0);
                $role = $data['role'] ?? 'admin';
                $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;
                $newPassword = $data['password'] ?? '';

                if ($id <= 0) throw new Exception('شناسه نامعتبر.');
                if (!in_array($role, ['admin', 'cashier'], true)) throw new Exception('نقش نامعتبر.');
                if ($role === 'cashier' && !can_cashier($plan)) throw new Exception('پلن فعلی شما اجازه‌ی نقش صندوقدار را ندارد.');

                // کاربر نباید خودش را غیرفعال یا نقشش را عوض کند
                if ($id === (int)$user['id']) {
                    if ($role !== 'admin' || $isActive !== 1) {
                        throw new Exception('نمی‌توانید نقش یا وضعیت خودتان را تغییر دهید.');
                    }
                }

                $chk = $pdo->prepare("SELECT id FROM users WHERE id = ? AND client_id = ?");
                $chk->execute([$id, $clientId]);
                if (!$chk->fetch()) throw new Exception('کاربر پیدا نشد.');

                $params = [$role, $isActive];
                $sql = "UPDATE users SET role = ?, is_active = ?";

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

            // --- حذف کاربر ---
            case 'delete_user':
                $id = (int)($data['id'] ?? 0);
                if ($id <= 0) throw new Exception('شناسه نامعتبر.');
                if ($id === (int)$user['id']) throw new Exception('نمی‌توانید خودتان را حذف کنید.');

                $chk = $pdo->prepare("SELECT id FROM users WHERE id = ? AND client_id = ?");
                $chk->execute([$id, $clientId]);
                if (!$chk->fetch()) throw new Exception('کاربر پیدا نشد.');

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