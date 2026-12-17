<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/plan.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_login();
$pdo = getDB();
$plan = plan_row($pdo, $user['plan']);

$clientStmt = $pdo->prepare("SELECT created_at, start_date, plan_duration_days FROM clients WHERE id = ?");
$clientStmt->execute([$user['client_id']]);
$clientRow = $clientStmt->fetch() ?: [];

$startRaw = $clientRow['start_date'] ?? $clientRow['created_at'] ?? null;
$duration = (int)($clientRow['plan_duration_days'] ?? 30);

$startDate = $startRaw ? date('Y-m-d', strtotime($startRaw)) : null;
$endDate = $startRaw ? date('Y-m-d', strtotime($startRaw . ' +' . $duration . ' days')) : null;

$daysLeft = null;
if ($endDate) {
    $today = new DateTime('today');
    $end = new DateTime($endDate);
    $diff = $today->diff($end);
    $daysLeft = (int)$diff->format('%r%a'); // اگر منفی باشد یعنی گذشته
}

$catCount = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE client_id = ?");
$catCount->execute([$user['client_id']]);
$cats = (int)$catCount->fetchColumn();

$itemCount = $pdo->prepare("SELECT COUNT(*) FROM items i JOIN categories c ON c.id = i.category_id WHERE c.client_id = ?");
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
<?php render_admin_header($user, 'dashboard'); ?>

<main class="container admin-main">
  <div class="sa-hero">
    <div>
      <h1>داشبورد</h1>
      <p>خوش آمدید، <strong><?= htmlspecialchars($user['username']) ?></strong> (نقش: <?= htmlspecialchars($user['role']) ?>)</p>
    </div>
    <a href="../clients/<?= htmlspecialchars($user['slug'] ?? '') ?>/menu.html" target="_blank" class="btn btn-secondary">مشاهده منو</a>
  </div>

  <div class="info-row">
    <div class="info-item"><span>تاریخ شروع پنل</span><strong><?= $startDate ? jalali_date($startDate) : '-' ?></strong></div>
    <div class="info-item"><span>تاریخ پایان اشتراک</span><strong><?= $endDate ? jalali_date($endDate) : '-' ?></strong></div>
    <div class="info-item">
      <span>روزهای باقی‌مانده</span>
      <strong>
        <?php if ($daysLeft === null): ?>
          -
        <?php elseif ($daysLeft < 0): ?>
          <span style="color:#b91c1c;">منقضی شده</span>
        <?php elseif ($daysLeft === 0): ?>
          <span style="color:#92400e;">امروز آخرین روز</span>
        <?php else: ?>
          <?= $daysLeft ?> روز
        <?php endif; ?>
      </strong>
    </div>
  </div>

  <?php if ($itemsFull || $catsFull): ?>
    <div class="alert alert-warning">
      <?php if ($catsFull): ?>به سقف دسته‌بندی‌ها (<?= $maxCats ?>) رسیده‌اید. <?php endif; ?>
      <?php if ($itemsFull): ?>به سقف آیتم‌ها (<?= $maxItems ?>) رسیده‌اید. <?php endif; ?>
      برای افزایش سقف، پلن خود را ارتقا دهید.
    </div>
  <?php endif; ?>

  <div class="stats">
    <div class="stat-card">
      <span><?= $cats ?><?= $maxCats !== null ? ' / ' . $maxCats : ' / نامحدود' ?></span>
      <small>دسته‌بندی</small>
    </div>
    <div class="stat-card">
      <span><?= $items ?><?= $maxItems !== null ? ' / ' . $maxItems : ' / نامحدود' ?></span>
      <small>آیتم</small>
    </div>
    <div class="stat-card"><span><?= htmlspecialchars($user['plan']) ?></span><small>پلن فعلی</small></div>
  </div>
</main>

<?php render_admin_footer(); ?>
</body>
</html>