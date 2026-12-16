<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plan.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$pdo = getDB();
$plan = plan_row($pdo, $user['plan']);

// تاریخ شروع کلاینت
$clientStmt = $pdo->prepare("SELECT created_at FROM clients WHERE id = ?");
$clientStmt->execute([$user['client_id']]);
$clientCreated = $clientStmt->fetchColumn();

$startDate = $clientCreated ? date('Y-m-d', strtotime($clientCreated)) : '-';
$endDate = $clientCreated ? date('Y-m-d', strtotime($clientCreated . ' +1 month')) : '-';

// آمار
$catCount = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE client_id = ?");
$catCount->execute([$user['client_id']]);
$cats = (int)$catCount->fetchColumn();

$itemCount = $pdo->prepare("
    SELECT COUNT(*) FROM items i
    JOIN categories c ON c.id = i.category_id
    WHERE c.client_id = ?
");
$itemCount->execute([$user['client_id']]);
$items = (int)$itemCount->fetchColumn();

$maxItems = max_items($plan);
$maxCats = max_categories($plan);

$itemsFull = ($maxItems !== null && $items >= $maxItems);
$catsFull = ($maxCats !== null && $cats >= $maxCats);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>داشبورد | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<header class="admin-header">
  <div class="container admin-header__inner">
    <strong>دیجی پازل — پنل مدیریت</strong>
    <nav>
      <a href="dashboard.php">داشبورد</a>
      <a href="menu.php">منو</a>
      <?php if (can_admin($plan)): ?><a href="users.php">کاربران</a><?php endif; ?>
      <?php if (can_cashier($plan) || $user['role'] === 'cashier'): ?><a href="orders.php">سفارش‌ها</a><?php endif; ?>
      <a href="logout.php">خروج</a>
    </nav>
  </div>
</header>

<main class="container admin-main">
  <h1>داشبورد</h1>
  <p>خوش آمدید، <strong><?= htmlspecialchars($user['username']) ?></strong>
     (نقش: <?= htmlspecialchars($user['role']) ?>)</p>

  <div class="info-row">
    <div class="info-item"><span>تاریخ شروع پنل</span><strong><?= $startDate ?></strong></div>
    <div class="info-item"><span>تاریخ پایان اشتراک</span><strong><?= $endDate ?></strong></div>
  </div>

  <?php if ($itemsFull || $catsFull): ?>
    <div class="alert alert-warning">
      <?php if ($catsFull): ?>به سقف دسته‌بندی‌ها (<?= $maxCats ?>) رسیده‌اید. <?php endif; ?>
      <?php if ($itemsFull): ?>به سقف آیتم‌ها (<?= $maxItems ?>) رسیده‌اید. <?php endif; ?>
      برای افزایش سقف، پلن خود را ارتقا دهید.
    </div>
  <?php endif; ?>

  <div class="stats">
    <div class="stat-card"><span><?= $cats ?></span><small>دسته‌بندی</small></div>
    <div class="stat-card"><span><?= $items ?></span><small>آیتم</small></div>
    <div class="stat-card"><span><?= htmlspecialchars($user['plan']) ?></span><small>پلن فعلی</small></div>
  </div>
</main><?php render_admin_footer(); ?><?php render_admin_footer(); ?>
</body>
</html>