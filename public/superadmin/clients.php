<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$admin = require_platform_admin();
$pdo = getDB();

// پیام‌ها
$msg = '';
$err = '';

// ===== پردازش فرم ساخت کلاینت جدید =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_client') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $planId = (int)($_POST['plan_id'] ?? 0);
    $theme = trim($_POST['theme'] ?? 'default');
    $adminUser = trim($_POST['admin_username'] ?? '');
    $adminPass = $_POST['admin_password'] ?? '';

    try {
        if ($name === '' || $slug === '' || $planId <= 0) {
            throw new Exception('نام، اسلاگ و پلن الزامی هستند.');
        }
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            throw new Exception('اسلاگ فقط می‌تواند شامل حروف کوچک انگلیسی، اعداد و خط تیره باشد.');
        }
        if ($adminUser === '' || strlen($adminPass) < 6) {
            throw new Exception('نام کاربری ادمین الزامی و رمز باید حداقل ۶ کاراکتر باشد.');
        }

        // بررسی تکراری نبودن اسلاگ
        $chk = $pdo->prepare("SELECT id FROM clients WHERE slug = ?");
        $chk->execute([$slug]);
        if ($chk->fetch()) {
            throw new Exception('این اسلاگ قبلاً استفاده شده است.');
        }

        // بررسی یکتایی نام کاربری ادمین (سراسری)
        if (username_exists($pdo, $adminUser)) {
            throw new Exception('این نام کاربری قبلاً در سیستم استفاده شده است.');
        }

        $pdo->beginTransaction();

        $ins = $pdo->prepare("INSERT INTO clients (slug, name, plan_id, theme, status) VALUES (?, ?, ?, ?, 'active')");
        $ins->execute([$slug, $name, $planId, $theme]);
        $clientId = (int)$pdo->lastInsertId();

        $hash = password_hash($adminPass, PASSWORD_BCRYPT);
        $insUser = $pdo->prepare("INSERT INTO users (client_id, username, password_hash, role, is_active) VALUES (?, ?, ?, 'admin', 1)");
        $insUser->execute([$clientId, $adminUser, $hash]);

        $pdo->commit();
        $msg = "کلاینت «" . htmlspecialchars($name) . "» با موفقیت ساخته شد.";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $e->getMessage();
    }
}

// ===== حذف کلاینت =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_client') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
        $msg = 'کلاینت حذف شد.';
    }
}

// خواندن پلن‌ها
$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly")->fetchAll();

// خواندن کلاینت‌ها
$clients = $pdo->query("
    SELECT c.*, p.code AS plan_code, p.name AS plan_name
    FROM clients c
    JOIN plans p ON p.id = c.plan_id
    ORDER BY c.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت کلاینت‌ها | مدیر پلتفرم</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<header class="admin-header">
  <div class="container admin-header__inner">
    <strong>دیجی پازل — مدیر پلتفرم</strong>
    <nav>
      <a href="dashboard.php">داشبورد</a>
      <a href="clients.php">کلاینت‌ها</a>
      <a href="plans.php">پلن‌ها</a>
      <a href="themes.php">تم‌ها</a>
      <a href="tickets.php">تیکت‌ها</a>
      <a href="logout.php">خروج</a>
    </nav>
  </div>
</header>

<main class="container admin-main">
  <h1>مدیریت کلاینت‌ها</h1>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <!-- فرم ساخت کلاینت جدید -->
  <section class="menu-category">
    <h2>ساخت کلاینت جدید</h2>
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="create_client">

      <label>نام کلاینت
        <input type="text" name="name" placeholder="کافه لوچه" required>
      </label>

      <label>اسلاگ (آدرس)
        <input type="text" name="slug" placeholder="cafe-luce" required>
      </label>

      <label>پلن
        <select name="plan_id" required>
          <option value="">انتخاب کنید</option>
          <?php foreach ($plans as $p): ?>
            <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?> — <?= number_format((int)$p['price_monthly']) ?> تومان</option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>تم
        <input type="text" name="theme" placeholder="luce" value="default">
      </label>

      <label>نام کاربری ادمین
        <input type="text" name="admin_username" placeholder="admin" required>
      </label>

      <label>رمز عبور ادمین
        <input type="password" name="admin_password" placeholder="حداقل ۶ کاراکتر" required minlength="6">
      </label>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">ساخت کلاینت</button>
      </div>
    </form>
  </section>

  <!-- لیست کلاینت‌ها -->
  <h2>لیست کلاینت‌ها</h2>
  <?php if (empty($clients)): ?>
    <p class="muted">هنوز کلاینتی ثبت نشده.</p>
  <?php else: ?>
    <table class="items-table">
      <thead>
        <tr>
          <th>نام</th>
          <th>Slug</th>
          <th>پلن</th>
          <th>تم</th>
          <th>وضعیت</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clients as $c): ?>
          <tr>
            <td><?= htmlspecialchars($c['name']) ?></td>
            <td><?= htmlspecialchars($c['slug']) ?></td>
            <td><?= htmlspecialchars($c['plan_name']) ?></td>
            <td><?= htmlspecialchars($c['theme'] ?? 'default') ?></td>
            <td><?= htmlspecialchars($c['status']) ?></td>
            <td class="actions">
              <a href="client-edit.php?id=<?= (int)$c['id'] ?>" class="btn btn-small btn-primary">ویرایش</a>
              <form method="post" style="display:inline" onsubmit="return confirm('حذف کلاینت «<?= htmlspecialchars($c['name']) ?>» و همه‌ی داده‌هایش؟');">
                <input type="hidden" name="action" value="delete_client">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button type="submit" class="btn btn-small btn-danger">حذف</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body>
</html>