<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$admin = require_platform_admin();
$pdo = getDB();

$msg = '';
$err = '';

// پردازش ویرایش پلن
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_plan') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $maxItems = $_POST['max_items'] === '' ? null : (int)$_POST['max_items'];
    $maxCats = $_POST['max_categories'] === '' ? null : (int)$_POST['max_categories'];
    $maxUsers = $_POST['max_users'] === '' ? null : (int)$_POST['max_users'];
    $allowImages = isset($_POST['allow_images']) ? 1 : 0;
    $allowAdmin = isset($_POST['allow_admin']) ? 1 : 0;
    $allowCashier = isset($_POST['allow_cashier']) ? 1 : 0;
    $price = (int)($_POST['price_monthly'] ?? 0);

    try {
        if ($id <= 0 || $name === '') throw new Exception('اطلاعات نامعتبر.');
        $st = $pdo->prepare("
            UPDATE plans SET
                name = ?, max_items = ?, max_categories = ?, max_users = ?,
                allow_images = ?, allow_admin = ?, allow_cashier = ?, price_monthly = ?
            WHERE id = ?
        ");
        $st->execute([$name, $maxItems, $maxCats, $maxUsers, $allowImages, $allowAdmin, $allowCashier, $price, $id]);
        $msg = 'پلن ذخیره شد.';
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت پلن‌ها | مدیر پلتفرم</title>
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
  <h1>مدیریت پلن‌ها</h1>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <?php foreach ($plans as $p): ?>
    <section class="menu-category">
      <div class="menu-category__header">
        <h2><?= htmlspecialchars($p['name']) ?> <small style="color:var(--muted);font-size:.8rem">(<?= htmlspecialchars($p['code']) ?>)</small></h2>
      </div>
      <form method="post" class="form-grid">
        <input type="hidden" name="action" value="update_plan">
        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

        <label>نام
          <input type="text" name="name" value="<?= htmlspecialchars($p['name']) ?>" required>
        </label>

        <label>قیمت ماهانه (تومان)
          <input type="number" name="price_monthly" value="<?= (int)$p['price_monthly'] ?>">
        </label>

        <label>حداکثر آیتم (خالی = نامحدود)
          <input type="number" name="max_items" value="<?= $p['max_items'] === null ? '' : (int)$p['max_items'] ?>">
        </label>

        <label>حداکثر دسته‌بندی (خالی = نامحدود)
          <input type="number" name="max_categories" value="<?= $p['max_categories'] === null ? '' : (int)$p['max_categories'] ?>">
        </label>

        <label>حداکثر کاربر (خالی = نامحدود)
          <input type="number" name="max_users" value="<?= $p['max_users'] === null ? '' : (int)$p['max_users'] ?>">
        </label>

        <label class="checkbox">
          <input type="checkbox" name="allow_images" <?= $p['allow_images'] ? 'checked' : '' ?>> اجازه‌ی تصویر
        </label>
        <label class="checkbox">
          <input type="checkbox" name="allow_admin" <?= $p['allow_admin'] ? 'checked' : '' ?>> پنل ادمین
        </label>
        <label class="checkbox">
          <input type="checkbox" name="allow_cashier" <?= $p['allow_cashier'] ? 'checked' : '' ?>> صندوقدار
        </label>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">ذخیره</button>
        </div>
      </form>
    </section>
  <?php endforeach; ?>
</main>
</body>
</html>