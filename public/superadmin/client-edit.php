<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$admin = require_platform_admin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: clients.php');
    exit;
}

$msg = '';
$err = '';

// پردازش فرم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $planId = (int)($_POST['plan_id'] ?? 0);
    $theme = trim($_POST['theme'] ?? 'default');
    $status = $_POST['status'] ?? 'active';

    try {
        if ($name === '' || $planId <= 0) {
            throw new Exception('نام و پلن الزامی هستند.');
        }
        $pdo->prepare("UPDATE clients SET name = ?, plan_id = ?, theme = ?, status = ? WHERE id = ?")
            ->execute([$name, $planId, $theme, $status, $id]);
        $msg = 'تغییرات ذخیره شد.';
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// خواندن کلاینت
$st = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$st->execute([$id]);
$client = $st->fetch();

if (!$client) {
    header('Location: clients.php');
    exit;
}

$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly")->fetchAll();

// کاربران این کلاینت
$usersStmt = $pdo->prepare("SELECT * FROM users WHERE client_id = ? ORDER BY id");
$usersStmt->execute([$id]);
$users = $usersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ویرایش کلاینت | مدیر پلتفرم</title>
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
      <a href="logout.php">خروج</a>
    </nav>
  </div>
</header>

<main class="container admin-main">
  <h1>ویرایش کلاینت: <?= htmlspecialchars($client['name']) ?></h1>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <section class="menu-category">
    <h2>اطلاعات کلاینت</h2>
    <form method="post" class="form-grid">
      <label>نام
        <input type="text" name="name" value="<?= htmlspecialchars($client['name']) ?>" required>
      </label>

      <label>اسلاگ
        <input type="text" value="<?= htmlspecialchars($client['slug']) ?>" disabled>
      </label>

      <label>پلن
        <select name="plan_id" required>
          <?php foreach ($plans as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= $p['id'] == $client['plan_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($p['name']) ?> — <?= number_format((int)$p['price_monthly']) ?> تومان
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>تم
        <input type="text" name="theme" value="<?= htmlspecialchars($client['theme'] ?? 'default') ?>">
      </label>

      <label>وضعیت
        <select name="status">
          <option value="active" <?= $client['status'] === 'active' ? 'selected' : '' ?>>فعال</option>
          <option value="suspended" <?= $client['status'] === 'suspended' ? 'selected' : '' ?>>معلق</option>
        </select>
      </label>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
        <a href="clients.php" class="btn btn-secondary">بازگشت</a>
      </div>
    </form>
  </section>

  <section class="menu-category">
    <h2>کاربران این کلاینت (<?= count($users) ?>)</h2>
    <?php if (empty($users)): ?>
      <p class="muted">کاربری ثبت نشده.</p>
    <?php else: ?>
      <table class="items-table">
        <thead>
          <tr><th>نام کاربری</th><th>نقش</th><th>وضعیت</th><th>آخرین ورود</th></tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= htmlspecialchars($u['username']) ?></td>
              <td><?= htmlspecialchars($u['role']) ?></td>
              <td><?= $u['is_active'] ? 'فعال' : 'غیرفعال' ?></td>
              <td><?= htmlspecialchars($u['last_login'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</main>
</body>
</html>