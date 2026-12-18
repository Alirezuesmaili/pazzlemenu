<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';

    $stmt = getDB()->prepare("
        SELECT u.*, c.plan_id, c.slug, c.name AS client_name, c.logo AS client_logo, p.code AS plan_code
        FROM users u
        JOIN clients c ON c.id = u.client_id
        JOIN plans p ON p.id = c.plan_id
        WHERE u.username = ? AND u.is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$u]);
    $row = $stmt->fetch();

    if ($row && password_verify($p, $row['password_hash'])) {
        $_SESSION['user_id']   = $row['id'];
        $_SESSION['client_id'] = $row['client_id'];
    // ==== اضافه شده: گرفتن slug از DB ====
    try {
        $__st = getDB()->prepare("SELECT slug FROM clients WHERE id = ?");
        $__st->execute([$_SESSION['client_id']]);
        $_SESSION['slug'] = (string)$__st->fetchColumn();
    } catch (Throwable $e) {
        $_SESSION['slug'] = '';
    }
    // ==== پایان ====
        $_SESSION['username']  = $row['username'];
        $_SESSION['role']      = $row['role'];
        $_SESSION['plan']      = $row['plan_code'];
        getDB()->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$row['id']]);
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
<title>ورود | دیجی پازل</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
<link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body class="auth-body">
  <div class="auth-shell">
    <div class="auth-card">
      <div class="auth-logo">
        <img src="../assets/img/logo.webp" alt="دیجی پازل" style="width:100%; height:100%; object-fit:contain;">
      </div>

      <h1 class="auth-title">ورود به پنل دیجی پازل</h1>
      <p class="auth-desc">برای مدیریت منو و سفارش‌ها وارد شوید</p>

      <?php if ($err): ?>
        <div class="alert alert-error"><?= htmlspecialchars($err) ?></div>
      <?php endif; ?>

      <form method="post" autocomplete="on" novalidate>
        <div class="form-group">
          <label for="username">نام کاربری</label>
          <input id="username" type="text" name="username" autocomplete="username" required autofocus>
        </div>
        <div class="form-group">
          <label for="password">رمز عبور</label>
          <input id="password" type="password" name="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">ورود</button>
      </form>

      <div class="auth-links">
        <a href="forgot_password.php" class="auth-forgot">فراموشی رمز عبور</a>
        <a href="../index.html" class="auth-back">→ بازگشت به سایت</a>
      </div>

      <div style="margin-top:16px; text-align:center; font-size:.72rem; color:#9ca3af;">
        © ۱۴۰۴ دیجی پازل — تمامی حقوق محفوظ است.
      </div>
    </div>
  </div>
</body>
</html>