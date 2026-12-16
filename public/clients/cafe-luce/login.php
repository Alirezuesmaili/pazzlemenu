<?php
session_start();

// اگر قبلاً وارد شده، برو به پنل
if (!empty($_SESSION['user_id'])) {
    header('Location: admin.html');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'لطفاً نام کاربری و رمز عبور را وارد کنید.';
    } else {
        // TODO: اتصال به دیتابیس (فعلاً ساده)
        if ($username === 'admin' && $password === 'admin123') {
            $_SESSION['user_id'] = 1;
            $_SESSION['username'] = $username;
            header('Location: admin.html');
            exit;
        } else {
            $error = 'نام کاربری یا رمز عبور اشتباه است.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ورود | کافه لوچه</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/webp" href="assets/icons/logo.webp">
  <link rel="stylesheet" href="assets/css/main.css">
</head>
<body style="display:flex; align-items:center; justify-content:center; min-height:100vh; padding:1rem;">

  <div class="auth-card">
    <img src="assets/icons/logo.webp" alt="کافه لوچه" class="auth-logo">
    <h1 class="auth-title">ورود به پنل مدیریت</h1>

    <?php if ($error): ?>
      <div class="auth-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="auth-form">
      <div class="form-group">
        <label>نام کاربری</label>
        <input type="text" name="username" required autofocus>
      </div>
      <div class="form-group">
        <label>رمز عبور</label>
        <input type="password" name="password" required>
      </div>
      <button type="submit" class="btn-primary" style="width:100%;">ورود</button>
    </form>

    <div class="auth-links">
      <a href="recover_password.html">فراموشی رمز عبور</a>
      <a href="index.html">بازگشت به سایت</a>
    </div>
  </div>

</body>
</html>