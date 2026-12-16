<?php
require __DIR__ . '/db.php';

$pdo = getDB();

// ===== ۱) پیدا کردن پلن STANDARD =====
$planStmt = $pdo->prepare("SELECT id FROM plans WHERE code = ?");
$planStmt->execute(['standard']);
$plan = $planStmt->fetch();

if (!$plan) {
    die('پلن STANDARD پیدا نشد. اول migrate.php را اجرا کن.');
}

$planId = $plan['id'];

// ===== ۲) ساخت کلاینت cafe-luce (اگر وجود ندارد) =====
$clientStmt = $pdo->prepare("SELECT id FROM clients WHERE slug = ?");
$clientStmt->execute(['cafe-luce']);
$client = $clientStmt->fetch();

if (!$client) {
    $insert = $pdo->prepare("
        INSERT INTO clients (slug, name, plan_id, status)
        VALUES (?, ?, ?, 'active')
    ");
    $insert->execute(['cafe-luce', 'کافه لوچه', $planId]);
    $clientId = (int)$pdo->lastInsertId();
    echo "✅ کلاینت cafe-luce ساخته شد (ID: $clientId)\n";
} else {
    $clientId = (int)$client['id'];
    echo "ℹ️ کلاینت cafe-luce از قبل وجود دارد (ID: $clientId)\n";
}

// ===== ۳) ساخت کاربر ادمین =====
$userStmt = $pdo->prepare("SELECT id FROM users WHERE client_id = ? AND username = ?");
$userStmt->execute([$clientId, 'admin']);
$user = $userStmt->fetch();

if (!$user) {
    $passwordHash = password_hash('admin123', PASSWORD_BCRYPT);
    $insertUser = $pdo->prepare("
        INSERT INTO users (client_id, username, password_hash, role, is_active)
        VALUES (?, ?, ?, 'admin', 1)
    ");
    $insertUser->execute([$clientId, 'admin', $passwordHash]);
    echo "✅ کاربر admin ساخته شد (رمز: admin123)\n";
} else {
    echo "ℹ️ کاربر admin از قبل وجود دارد\n";
}

echo "\n🎉 آماده است!\n";
echo "کلاینت ID: $clientId\n";
echo "ورود: username=admin, password=admin123\n";