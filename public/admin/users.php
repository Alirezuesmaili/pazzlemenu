<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plan.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_admin();
$pdo = getDB();
$plan = plan_row($pdo, $user['plan']);

if (!can_admin($plan)) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت کاربران | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<header class="admin-header">
  <div class="container admin-header__inner">
    <strong>دیجی پازل — پنل مدیریت</strong>
    <nav>
      <a href="dashboard.php">داشبورد</a>
      <a href="menu.php">منو</a>
      <a href="users.php">کاربران</a>
      <?php if (can_cashier($plan) || $user['role'] === 'cashier'): ?><a href="orders.php">سفارش‌ها</a><?php endif; ?>
      <a href="logout.php">خروج</a>
    </nav>
  </div>
</header>

<main class="container admin-main">
  <div class="menu-header">
    <h1>مدیریت کاربران</h1>
    <button id="btnAddUser" class="btn btn-primary btn-small">+ کاربر جدید</button>
  </div>

  <div id="usersContainer">
    <p class="muted">در حال بارگذاری...</p>
  </div>
</main><?php render_admin_footer(); ?><?php render_admin_footer(); ?>

<script src="../assets/js/admin-users.js"></script>
</body>
</html>