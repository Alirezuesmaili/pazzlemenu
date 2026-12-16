<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$admin = require_platform_admin();
$pdo = getDB();

// آمار کلی
$clientsCount = (int)$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
$usersCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$itemsCount = (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();

// لیست کلاینت‌ها با پلن و تعداد کاربر/آیتم
$clients = $pdo->query("
    SELECT c.*, p.code AS plan_code, p.name AS plan_name,
           (SELECT COUNT(*) FROM users u WHERE u.client_id = c.id) AS users_count,
           (SELECT COUNT(*) FROM items i JOIN categories cat ON cat.id = i.category_id WHERE cat.client_id = c.id) AS items_count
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
<title>پنل مدیر پلتفرم | دیجی پازل</title>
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
  <h1>داشبورد مدیر پلتفرم</h1>
  <p>خوش آمدید، <strong><?= htmlspecialchars($admin['username']) ?></strong></p>

  <div class="stats">
    <div class="stat-card"><span><?= $clientsCount ?></span><small>کلاینت</small></div>
    <div class="stat-card"><span><?= $usersCount ?></span><small>کاربر</small></div>
    <div class="stat-card"><span><?= $itemsCount ?></span><small>آیتم</small></div>
  </div>

  <h2>کلاینت‌ها</h2>
  <?php if (empty($clients)): ?>
    <p class="muted">هنوز کلاینتی ثبت نشده.</p>
  <?php else: ?>
    <table class="items-table">
      <thead>
        <tr>
          <th>نام</th>
          <th>Slug</th>
          <th>پلن</th>
          <th>کاربر</th>
          <th>آیتم</th>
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
            <td><?= (int)$c['users_count'] ?></td>
            <td><?= (int)$c['items_count'] ?></td>
            <td><?= htmlspecialchars($c['status']) ?></td>
            <td><a href="client-edit.php?id=<?= (int)$c['id'] ?>" class="btn btn-small btn-primary">ویرایش</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body>
</html>