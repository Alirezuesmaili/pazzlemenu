<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$step = 'verify'; // verify → reset → done
$err = '';
$msg = '';
$userId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'verify') {
        $u = trim($_POST['username'] ?? '');
        $code = trim($_POST['recovery_code'] ?? '');

        $stmt = getDB()->prepare("SELECT * FROM platform_admins WHERE username = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$u]);
        $row = $stmt->fetch();

        if ($row && $row['recovery_code'] && hash_equals((string)$row['recovery_code'], $code)) {
            $step = 'reset';
            $userId = $row['id'];
        } else {
            $err = 'نام کاربری یا کد بازیابی اشتباه است.';
        }
    } elseif ($action === 'reset') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $pass = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';

        if (strlen($pass) < 6) {
            $err = 'رمز جدید باید حداقل ۶ کاراکتر باشد.';
            $step = 'reset';
        } elseif ($pass !== $confirm) {
            $err = 'رمز جدید و تکرار آن یکسان نیستند.';
            $step = 'reset';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            getDB()->prepare("UPDATE platform_admins SET password_hash = ?, recovery_code = NULL WHERE id = ?")->execute([$hash, $userId]);
            $step = 'done';
            $msg = 'رمز عبور با موفقیت تغییر کرد. حالا می‌توانید وارد شوید.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>فراموشی رمز عبور | مدیر پلتفرم</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
  body.auth-body {
    background:
      radial-gradient(1200px 500px at 85% -10%, rgba(0,113,227,.18), transparent 60%),
      radial-gradient(900px 400px at -10% 110%, rgba(0,113,227,.12), transparent 60%),
      linear-gradient(180deg, #f7f9fc 0%, #eef4ff 100%);
    min-height: 100vh;
    display: grid;
    place-items: center;
    padding: 2rem 1rem;
    font-family: Vazirmatn, Tahoma, sans-serif;
  }
  .auth-shell { width: 100%; max-width: 430px; }
  .auth-card-modern {
    background: rgba(255,255,255,.94);
    backdrop-filter: blur(16px) saturate(160%);
    border: 1px solid rgba(0, 113, 227, .12);
    border-radius: 24px;
    padding: 34px 28px 24px;
    box-shadow: 0 24px 60px rgba(0, 60, 150, .14), 0 2px 6px rgba(0,0,0,.04);
    text-align: center;
  }
  .auth-logo {
    width: 64px; height: 64px;
    margin: 0 auto 14px;
    display: grid; place-items: center;
    background: #fff;
    border: 1px solid rgba(0, 113, 227, .15);
    border-radius: 18px;
    box-shadow: 0 10px 28px rgba(0, 113, 227, .18);
  }
  .auth-logo img { width: 100%; height: 100%; object-fit: contain; }
  .auth-card-modern h1 { margin: 0 0 6px; font-size: 1.2rem; font-weight: 800; color: #0f172a; }
  .auth-sub { margin: 0 0 20px; font-size: .82rem; color: #6b7280; }
  .form-group { text-align: right; margin-bottom: 14px; }
  label { display: block; font-size: .78rem; font-weight: 600; color: #4b5563; margin-bottom: 6px; }
  input {
    width: 100%;
    padding: 11px 14px;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    font-family: inherit;
    font-size: .9rem;
    background: #fff;
  }
  input:focus { outline: none; border-color: #0071e3; box-shadow: 0 0 0 4px rgba(0,113,227,.15); }
  .btn-submit {
    width: 100%;
    margin-top: 8px;
    padding: 12px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(180deg, #0b7df0, #0071e3);
    color: #fff;
    font-family: inherit;
    font-weight: 700;
    font-size: .95rem;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(0,113,227,.28);
  }
  .btn-submit:hover { transform: translateY(-1px); }
  .auth-error { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 10px; padding: 10px 12px; font-size: .82rem; margin-bottom: 16px; }
  .auth-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; border-radius: 10px; padding: 10px 12px; font-size: .82rem; margin-bottom: 16px; }
  .auth-links { margin-top: 16px; font-size: .78rem; }
  .auth-links a { color: #0071e3; text-decoration: none; font-weight: 600; }
  .auth-links a:hover { text-decoration: underline; }
</style>
</head>
<body class="auth-body">
  <div class="auth-shell">
    <div class="auth-card-modern">
      <div class="auth-logo"><img src="../assets/img/logo.svg" alt="دیجی پازل"></div>

      <?php if ($step === 'verify'): ?>
        <h1>فراموشی رمز عبور</h1>
        <p class="auth-sub">نام کاربری و کد بازیابی خود را وارد کنید</p>

        <?php if ($err): ?><div class="auth-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <form method="post">
          <input type="hidden" name="action" value="verify">
          <div class="form-group">
            <label>نام کاربری</label>
            <input type="text" name="username" required autofocus>
          </div>
          <div class="form-group">
            <label>کد بازیابی (۶ رقمی)</label>
            <input type="text" name="recovery_code" inputmode="numeric" maxlength="6" placeholder="123456" required>
          </div>
          <button type="submit" class="btn-submit">تأیید کد بازیابی</button>
        </form>

      <?php elseif ($step === 'reset'): ?>
        <h1>تعیین رمز جدید</h1>
        <p class="auth-sub">رمز عبور جدید خود را وارد کنید</p>

        <?php if ($err): ?><div class="auth-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <form method="post">
          <input type="hidden" name="action" value="reset">
          <input type="hidden" name="user_id" value="<?= (int)$userId ?>">
          <div class="form-group">
            <label>رمز جدید (حداقل ۶ کاراکتر)</label>
            <input type="password" name="password" minlength="6" required autofocus>
          </div>
          <div class="form-group">
            <label>تکرار رمز جدید</label>
            <input type="password" name="confirm" minlength="6" required>
          </div>
          <button type="submit" class="btn-submit">تغییر رمز</button>
        </form>

      <?php else: ?>
        <h1>رمز تغییر کرد ✅</h1>
        <div class="auth-success"><?= htmlspecialchars($msg) ?></div>
        <a href="login.php" class="btn-submit" style="display:block; text-decoration:none; text-align:center;">ورود به پنل</a>
      <?php endif; ?>

      <div class="auth-links">
        <a href="login.php">بازگشت به صفحه ورود</a>
      </div>
    </div>
  </div>
</body>
</html>