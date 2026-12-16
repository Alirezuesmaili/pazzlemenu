<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$admin = require_platform_admin();
$pdo = getDB();

$msg = '';
$err = '';

// پردازش پاسخ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reply_ticket') {
    $id = (int)($_POST['id'] ?? 0);
    $reply = trim($_POST['reply'] ?? '');

    try {
        if ($id <= 0 || $reply === '') throw new Exception('شناسه و پاسخ الزامی هستند.');

        $chk = $pdo->prepare("SELECT id FROM tickets WHERE id = ?");
        $chk->execute([$id]);
        if (!$chk->fetch()) throw new Exception('تیکت پیدا نشد.');

        $pdo->prepare("UPDATE tickets SET reply = ?, status = 'answered', replied_at = NOW() WHERE id = ?")
            ->execute([$reply, $id]);

        $msg = 'پاسخ ارسال شد.';
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// بستن تیکت
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'close_ticket') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("UPDATE tickets SET status = 'closed' WHERE id = ?")->execute([$id]);
        $msg = 'تیکت بسته شد.';
    }
}

// خواندن تیکت‌ها
$tickets = $pdo->query("
    SELECT t.*, u.username, c.name AS client_name
    FROM tickets t
    JOIN users u ON u.id = t.user_id
    JOIN clients c ON c.id = t.client_id
    ORDER BY 
        CASE t.status WHEN 'open' THEN 0 WHEN 'answered' THEN 1 ELSE 2 END,
        t.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تیکت‌ها | مدیر پلتفرم</title>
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
  <h1>تیکت‌های پشتیبانی</h1>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <?php if (empty($tickets)): ?>
    <p class="muted">هنوز تیکتی ثبت نشده.</p>
  <?php else: ?>
    <?php foreach ($tickets as $t): ?>
      <section class="menu-category ticket-card">
        <div class="menu-category__header">
          <div class="menu-category__title">
            <h2><?= htmlspecialchars($t['subject']) ?></h2>
            <span class="ticket-status ticket-status--<?= htmlspecialchars($t['status']) ?>">
              <?= $t['status'] === 'open' ? 'در انتظار' : ($t['status'] === 'answered' ? 'پاسخ داده شده' : 'بسته شده') ?>
            </span>
          </div>
          <div class="menu-category__actions">
            <span class="muted" style="font-size:.75rem">
              <?= htmlspecialchars($t['client_name']) ?> — <?= htmlspecialchars($t['username']) ?>
            </span>
          </div>
        </div>

        <div class="ticket-body">
          <p><?= nl2br(htmlspecialchars($t['body'])) ?></p>
          <span class="muted" style="font-size:.72rem"><?= htmlspecialchars($t['created_at']) ?></span>
        </div>

        <?php if ($t['reply']): ?>
          <div class="ticket-reply">
            <strong>پاسخ شما:</strong>
            <p><?= nl2br(htmlspecialchars($t['reply'])) ?></p>
          </div>
        <?php endif; ?>

        <form method="post" class="reply-form">
          <input type="hidden" name="action" value="reply_ticket">
          <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <textarea name="reply" rows="2" placeholder="پاسخ خود را بنویسید..." required><?= htmlspecialchars($t['reply'] ?? '') ?></textarea>
          <div class="reply-actions">
            <button type="submit" class="btn btn-primary btn-small">ارسال پاسخ</button>
            <?php if ($t['status'] !== 'closed'): ?>
              <button type="submit" name="action" value="close_ticket" class="btn btn-secondary btn-small">بستن تیکت</button>
            <?php endif; ?>
          </div>
        </form>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
</body>
</html>