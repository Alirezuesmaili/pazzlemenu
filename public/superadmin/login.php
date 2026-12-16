<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';

    $stmt = getDB()->prepare("
        SELECT * FROM platform_admins
        WHERE username = ? AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$u]);
    $row = $stmt->fetch();

    if ($row && password_verify($p, $row['password_hash'])) {
        $_SESSION['platform_admin_id'] = $row['id'];
        $_SESSION['platform_admin_username'] = $row['username'];

        // به‌روزرسانی last_login
        $upd = getDB()->prepare("UPDATE platform_admins SET last_login = NOW() WHERE id = ?");
        $upd->execute([$row['id']]);

        header('Location: dashboard.php');
        exit;
    } else {
        $err = 'نام کاربری یا رمز عبور اشتباه است.';
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ورود مدیر پلتفرم | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="auth-body">
  <div class="auth-card">
    <h1 class="auth-title">ورود مدیر پلتفرم</h1>
    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <form method="post" class="form">
      <label>نام کاربری
        <input type="text" name="username" required autofocus>
      </label>
      <label>رمز عبور
        <input type="password" name="password" required>
      </label>
      <button class="btn btn-primary" type="submit">ورود</button>
    </form>
  </div>
</body>
</html>