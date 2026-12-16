<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';

    $stmt = getDB()->prepare("
        SELECT u.*, c.plan_id, c.slug, c.theme, c.name AS client_name, c.logo AS client_logo, p.code AS plan_code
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
        $_SESSION['username']  = $row['username'];
        $_SESSION['role']      = $row['role'];
        $_SESSION['plan']      = $row['plan_code'];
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
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="auth-body">
  <div class="auth-card">
    <h1 class="auth-title">ورود به پنل دیجی پازل</h1>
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