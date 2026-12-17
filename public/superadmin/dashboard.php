<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$admin = require_platform_admin();
$pdo = getDB();

$clientsCount = (int)$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
$usersCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$itemsCount = (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
$ticketsOpen = (int)$pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'")->fetchColumn();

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
<title>داشبورد مدیر پلتفرم | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<?php render_superadmin_header('dashboard'); ?>

<main class="container admin-main">
  <div class="sa-hero">
    <div>
      <h1>داشبورد مدیر پلتفرم</h1>
      <p>خوش آمدید، <strong><?= htmlspecialchars($admin['username']) ?></strong></p>
    </div>
    <a href="clients.php" class="btn btn-primary">مدیریت کلاینت‌ها</a>
  </div>

  <div class="stats">
    <div class="stat-card"><span><?= $clientsCount ?></span><small>کلاینت</small></div>
    <div class="stat-card"><span><?= $usersCount ?></span><small>کاربر</small></div>
    <div class="stat-card"><span><?= $itemsCount ?></span><small>آیتم</small></div>
    <div class="stat-card"><span><?= $ticketsOpen ?></span><small>تیکت باز</small></div>
  </div>

  <section class="sa-section" style="margin-top:20px;">
    <div class="sa-section__head">
      <h2>کلاینت‌ها</h2>
      <a href="clients.php" class="sa-link">مشاهده همه →</a>
    </div>

    <?php if (empty($clients)): ?>
      <p class="muted">هنوز کلاینتی ثبت نشده.</p>
    <?php else: ?>
      <table class="items-table sa-table">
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
              <td data-label="نام"><?= htmlspecialchars($c['name']) ?></td>
              <td data-label="Slug"><code><?= htmlspecialchars($c['slug']) ?></code></td>
              <td data-label="پلن"><span class="badge badge-plan"><?= htmlspecialchars($c['plan_name']) ?></span></td>
              <td data-label="کاربر"><?= (int)$c['users_count'] ?></td>
              <td data-label="آیتم"><?= (int)$c['items_count'] ?></td>
              <td data-label="وضعیت">
                <span class="badge <?= $c['status'] === 'active' ? 'badge-ok' : 'badge-off' ?>">
                  <?= $c['status'] === 'active' ? 'فعال' : 'معلق' ?>
                </span>
              </td>
              <td class="actions" data-label="عملیات">
                <a href="client-edit.php?id=<?= (int)$c['id'] ?>" class="btn btn-small btn-primary">ویرایش</a>
                <a href="../clients/<?= htmlspecialchars($c['slug']) ?>/menu.html" target="_blank" class="btn btn-small btn-secondary">مشاهده منو</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</main>

<?php render_superadmin_footer(); ?>
</body>
</html>