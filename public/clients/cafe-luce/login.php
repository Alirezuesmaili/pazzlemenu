<?php
session_start();

if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: admin.html");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_btn'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $settingsFile = __DIR__ . '/settings.json';
    $admin_pass = '123456';

    if (file_exists($settingsFile)) {
        $settings = json_decode(file_get_contents($settingsFile), true);
        if (is_array($settings) && isset($settings['password'])) {
            $admin_pass = $settings['password'];
        }
    }

    $admin_user = 'admin';

    if ($username === $admin_user && $password === $admin_pass) {
        $_SESSION['loggedin'] = true;
        header("Location: admin.html");
        exit;
    } else {
        $error = 'نام کاربری یا رمز عبور اشتباه است!';
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ورود به پنل مدیریت</title>
  <style>
    :root { --color-light:#E8D5B7; --color-mid:#A67B5B; --color-accent:#6B2D2D; --color-dark:#2B2B2B; --bg-body:#F9F5F0; }
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:Tahoma,Arial,sans-serif; background-color:var(--bg-body); color:var(--color-dark); direction:rtl; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
    .login-card { background:#ffffff; padding:3rem 2.5rem; border-radius:16px; box-shadow:0 10px 30px rgba(107,45,45,0.05); border:1px solid rgba(166,123,91,0.15); width:100%; max-width:400px; text-align:center; }
    .login-card h2 { color:var(--color-accent); margin-bottom:2rem; font-size:1.4rem; }
    .input-group { margin-bottom:1.5rem; text-align:right; }
    .input-group input { width:100%; padding:1rem; border:1px solid rgba(166,123,91,0.3); border-radius:8px; font-family:inherit; font-size:0.95rem; background:#FAFAFA; transition:all 0.3s; }
    .input-group input:focus { outline:none; border-color:var(--color-accent); background:#fff; box-shadow:0 0 0 3px rgba(107,45,45,0.1); }
    .btn-login { width:100%; background-color:var(--color-accent); color:white; padding:1rem; border:none; border-radius:8px; font-family:inherit; font-size:1rem; font-weight:bold; cursor:pointer; transition:background 0.3s; }
    .btn-login:hover { background-color:var(--color-dark); }
    .error-msg { color:#c62828; background:#ffebee; padding:0.8rem; border-radius:8px; margin-bottom:1.5rem; font-size:0.9rem; }
    .forgot-password { display:block; margin-top:1.5rem; font-size:0.85rem; color:var(--color-mid); text-decoration:none; }
    .forgot-password:hover { color:var(--color-accent); }
  </style>
</head>
<body>
  <div class="login-card">
    <h2>ورود مدیر</h2>
    <?php if ($error): ?>
      <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="">
      <div class="input-group"><input type="text" name="username" placeholder="نام کاربری" required></div>
      <div class="input-group"><input type="password" name="password" placeholder="رمز عبور" required></div>
      <button type="submit" name="login_btn" class="btn-login">ورود به پنل</button>
    </form>
    <a href="recover_password.html" class="forgot-password">رمز عبور را فراموش کرده‌اید؟</a>
  </div>
</body>
</html>