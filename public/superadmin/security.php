<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$admin = require_platform_admin();
$pdo = getDB();

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_password') {
        $current = $_POST['current'] ?? '';
        $new = $_POST['new'] ?? '';
        $confirm = $_POST['confirm'] ?? '';

        $st = $pdo->prepare("SELECT password_hash FROM platform_admins WHERE id = ?");
        $st->execute([$admin['id']]);
        $row = $st->fetch();

        if (!$row || !password_verify($current, $row['password_hash'])) {
            $err = 'رمز فعلی اشتباه است.';
        } elseif (strlen($new) < 6) {
            $err = 'رمز جدید باید حداقل ۶ کاراکتر باشد.';
        } elseif ($new !== $confirm) {
            $err = 'رمز جدید و تکرار آن یکسان نیستند.';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE platform_admins SET password_hash = ? WHERE id = ?")->execute([$hash, $admin['id']]);
            $msg = 'رمز عبور با موفقیت تغییر کرد.';
        }
    } elseif ($action === 'update_recovery') {
        $code = trim($_POST['recovery_code'] ?? '');
        if (!preg_match('/^\d{6}$/', $code)) {
            $err = 'کد بازیابی باید دقیقاً ۶ رقم باشد.';
        } else {
            $pdo->prepare("UPDATE platform_admins SET recovery_code = ? WHERE id = ?")->execute([$code, $admin['id']]);
            $msg = 'کد بازیابی به‌روز شد.';
        }
    }
}

$st = $pdo->prepare("SELECT username, recovery_code, last_login FROM platform_admins WHERE id = ?");
$st->execute([$admin['id']]);
$me = $st->fetch();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>امنیت حساب | مدیر پلتفرم</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<?php render_superadmin_header('security'); ?>

<main class="container admin-main">
  <h1>امنیت حساب</h1>
  <p class="muted">نام کاربری: <strong><?= htmlspecialchars($me['username']) ?></strong>
     — آخرین ورود: <?= htmlspecialchars($me['last_login'] ?? '-') ?></p>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <section class="menu-category">
    <h2>تغییر رمز عبور</h2>
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="change_password">
      <label>رمز فعلی
        <input type="password" name="current" required>
      </label>
      <label>رمز جدید (حداقل ۶ کاراکتر)
        <input type="password" name="new" minlength="6" required>
      </label>
      <label>تکرار رمز جدید
        <input type="password" name="confirm" minlength="6" required>
      </label>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">تغییر رمز</button>
      </div>
    </form>
  </section>

  <section class="menu-category">
    <h2>کد بازیابی</h2>
    <p class="muted" style="margin-bottom:12px;">
      این کد ۶ رقمی برای بازیابی رمز عبور در صورت فراموشی استفاده می‌شود. آن را در جای امن نگه دارید.
    </p>
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="update_recovery">
      <label>کد بازیابی (۶ رقم)
        <input type="text" name="recovery_code" value="<?= htmlspecialchars($me['recovery_code'] ?? '') ?>" maxlength="6" pattern="\d{6}" inputmode="numeric" style="font-family:monospace; text-align:center; letter-spacing:2px;">
      </label>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره کد بازیابی</button>
      </div>
    </form>
  </section>
</main>

<?php render_superadmin_footer(); ?>
</body>
</html>