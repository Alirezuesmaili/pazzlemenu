<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plan.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$pdo = getDB();
$plan = plan_row($pdo, $user['plan']);

$canOrders = ($user['role'] === 'cashier') || ($user['role'] === 'admin' && can_cashier($plan));
if (!$canOrders) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>سفارش‌ها | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<?php render_admin_header($user, 'orders'); ?>

<main class="container admin-main">
  <h1>سفارش‌ها</h1>
  <div id="ordersContainer">
    <p class="muted">در حال بارگذاری...</p>
  </div>
</main>

<?php render_admin_footer(); ?>
<script src="../assets/js/admin-orders.js"></script>
</body>
</html>