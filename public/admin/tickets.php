<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plan.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_admin();
$pdo = getDB();
$plan = plan_row($pdo, $user['plan']);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تیکت‌ها | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<?php render_admin_header($user, 'tickets'); ?>

<main class="container admin-main">
  <div class="menu-header">
    <h1>تیکت‌های پشتیبانی</h1>
    <button id="btnNewTicket" class="btn btn-primary btn-small">+ تیکت جدید</button>
  </div>

  <div id="ticketsContainer">
    <p class="muted">در حال بارگذاری...</p>
  </div>
</main>

<?php render_admin_footer(); ?>
<script src="../assets/js/admin-tickets.js"></script>
</body>
</html>