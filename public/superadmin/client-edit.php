<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$admin = require_platform_admin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: clients.php'); exit; }

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $planId = (int)($_POST['plan_id'] ?? 0);
    $theme = trim($_POST['theme'] ?? 'default');
    $status = $_POST['status'] ?? 'active';
    $startDateRaw = trim(<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';

$admin = require_platform_admin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: clients.php'); exit; }

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $planId = (int)($_POST['plan_id'] ?? 0);
    $theme = trim($_POST['theme'] ?? 'default');
    $status = $_POST['status'] ?? 'active';
    $startDate = $_POST['start_date'] ?? null;
    $duration = (int)($_POST['plan_duration_days'] ?? 30);
    $adminUsername = trim($_POST['admin_username'] ?? '');

    try {
        if ($name === '' || $planId <= 0) throw new Exception('نام و پلن الزامی هستند.');
        if (!in_array($duration, [30, 180, 365], true)) throw new Exception('مدت پلن نامعتبر.');

        // تغییر نام کاربری ادمین (اگر فرستاده شده)
        if ($adminUsername !== '') {
            $cur = $pdo->prepare("SELECT id, username FROM users WHERE client_id = ? AND role = 'admin' LIMIT 1");
            $cur->execute([$id]);
            $adminRow = $cur->fetch();
            if ($adminRow && $adminRow['username'] !== $adminUsername) {
                if (username_exists($pdo, $adminUsername)) {
                    throw new Exception('این نام کاربری قبلاً در سیستم استفاده شده است.');
                }
                $pdo->prepare("UPDATE users SET username = ? WHERE id = ?")->execute([$adminUsername, $adminRow['id']]);
            }
        }

        // لوگو
        $logoPath = null;
        if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['logo']['tmp_name'];
            $info = @getimagesize($tmp);
            if (!$info) throw new Exception('فایل لوگو معتبر نیست.');
            $mime = $info['mime'] ?? '';
            $allowed = ['image/jpeg','image/png','image/webp','image/svg+xml'];
            if (!in_array($mime, $allowed, true)) throw new Exception('فرمت لوگو پشتیبانی نمی‌شود.');
            $ext = $mime === 'image/svg+xml' ? 'svg' : 'webp';
            $dir = __DIR__ . '/../uploads/clients/' . $id;
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $filename = 'logo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $dir . '/' . $filename;
            if ($mime === 'image/svg+xml') {
                move_uploaded_file($tmp, $dest);
            } else {
                $src = null;
                switch ($mime) {
                    case 'image/jpeg': $src = @imagecreatefromjpeg($tmp); break;
                    case 'image/png':  $src = @imagecreatefrompng($tmp);  break;
                    case 'image/webp': $src = @imagecreatefromwebp($tmp); break;
                }
                if ($src) {
                    $w = imagesx($src); $h = imagesy($src);
                    $maxW = 400; $newW = $w > $maxW ? $maxW : $w;
                    $newH = (int)round($h * ($newW / $w));
                    $dst = imagecreatetruecolor($newW, $newH);
                    imagealphablending($dst, false); imagesavealpha($dst, true);
                    $t = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                    imagefill($dst, 0, 0, $t);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
                    imagewebp($dst, $dest, 80);
                    imagedestroy($src); imagedestroy($dst);
                } else { move_uploaded_file($tmp, $dest); }
            }
            $logoPath = 'uploads/clients/' . $id . '/' . $filename;
        }

        $sql = "UPDATE clients SET name=?, plan_id=?, theme=?, status=?, start_date=?, plan_duration_days=?";
        $params = [$name, $planId, $theme, $status, $startDate ?: null, $duration];
        if ($logoPath) { $sql .= ", logo=?"; $params[] = $logoPath; }
        $sql .= " WHERE id=?";
        $params[] = $id;
        $pdo->prepare($sql)->execute($params);

        $msg = 'تغییرات ذخیره شد.';
    } catch (Exception $e) { $err = $e->getMessage(); }
}

$st = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$st->execute([$id]);
$client = $st->fetch();
if (!$client) { header('Location: clients.php'); exit; }

$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly")->fetchAll();

$usersStmt = $pdo->prepare("SELECT * FROM users WHERE client_id = ? ORDER BY id");
$usersStmt->execute([$id]);
$users = $usersStmt->fetchAll();

$adminStmt = $pdo->prepare("SELECT username FROM users WHERE client_id = ? AND role = 'admin' LIMIT 1");
$adminStmt->execute([$id]);
$adminUsername = $adminStmt->fetchColumn() ?: '';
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
      <a href="tickets.php">تیکت‌ها</a>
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
    <form method="post" class="form-grid" enctype="multipart/form-data">
      <label>نام
        <input type="text" name="name" value="<?= htmlspecialchars($client['name']) ?>" required>
      </label>

      <label>اسلاگ
        <input type="text" value="<?= htmlspecialchars($client['slug']) ?>" disabled>
      </label>

      <label>نام کاربری ادمین
        <input type="text" name="admin_username" value="<?= htmlspecialchars($adminUsername) ?>" required>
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

      <label>مدت پلن
        <select name="plan_duration_days">
          <option value="30" <?= (int)($client['plan_duration_days'] ?? 30) === 30 ? 'selected' : '' ?>>۱ ماه</option>
          <option value="180" <?= (int)($client['plan_duration_days'] ?? 30) === 180 ? 'selected' : '' ?>>۶ ماه</option>
          <option value="365" <?= (int)($client['plan_duration_days'] ?? 30) === 365 ? 'selected' : '' ?>>۱ سال</option>
        </select>
      </label>

      <label>تاریخ شروع (میلادی)
        <input type="text" name="start_date" placeholder="1405/01/01" value="<?= $client['start_date'] ? jalali_date($client['start_date']) : '' ?>">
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

      <label>لوگوی کلاینت (اختیاری)
        <input type="file" name="logo" accept="image/*">
      </label>

      <?php if (!empty($client['logo'])): ?>
        <div class="logo-preview">
          <img src="../<?= htmlspecialchars($client['logo']) ?>" alt="لوگوی فعلی">
          <span>لوگوی فعلی</span>
        </div>
      <?php endif; ?>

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
        <thead><tr><th>نام کاربری</th><th>نقش</th><th>وضعیت</th><th>آخرین ورود</th></tr></thead>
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
</html>POST['start_date'] ?? '');
        $startDate = null;
        if ($startDateRaw !== '') {
            if (preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $startDateRaw, $m)) {
                $startDate = jalali_to_gregorian((int)$m[1], (int)$m[2], (int)$m[3]);
            } else {
                $startDate = $startDateRaw; // اگر میلادی بود
            }
        }
    $duration = (int)($_POST['plan_duration_days'] ?? 30);
    $adminUsername = trim($_POST['admin_username'] ?? '');

    try {
        if ($name === '' || $planId <= 0) throw new Exception('نام و پلن الزامی هستند.');
        if (!in_array($duration, [30, 180, 365], true)) throw new Exception('مدت پلن نامعتبر.');

        // تغییر نام کاربری ادمین (اگر فرستاده شده)
        if ($adminUsername !== '') {
            $cur = $pdo->prepare("SELECT id, username FROM users WHERE client_id = ? AND role = 'admin' LIMIT 1");
            $cur->execute([$id]);
            $adminRow = $cur->fetch();
            if ($adminRow && $adminRow['username'] !== $adminUsername) {
                if (username_exists($pdo, $adminUsername)) {
                    throw new Exception('این نام کاربری قبلاً در سیستم استفاده شده است.');
                }
                $pdo->prepare("UPDATE users SET username = ? WHERE id = ?")->execute([$adminUsername, $adminRow['id']]);
            }
        }

        // لوگو
        $logoPath = null;
        if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['logo']['tmp_name'];
            $info = @getimagesize($tmp);
            if (!$info) throw new Exception('فایل لوگو معتبر نیست.');
            $mime = $info['mime'] ?? '';
            $allowed = ['image/jpeg','image/png','image/webp','image/svg+xml'];
            if (!in_array($mime, $allowed, true)) throw new Exception('فرمت لوگو پشتیبانی نمی‌شود.');
            $ext = $mime === 'image/svg+xml' ? 'svg' : 'webp';
            $dir = __DIR__ . '/../uploads/clients/' . $id;
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $filename = 'logo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $dir . '/' . $filename;
            if ($mime === 'image/svg+xml') {
                move_uploaded_file($tmp, $dest);
            } else {
                $src = null;
                switch ($mime) {
                    case 'image/jpeg': $src = @imagecreatefromjpeg($tmp); break;
                    case 'image/png':  $src = @imagecreatefrompng($tmp);  break;
                    case 'image/webp': $src = @imagecreatefromwebp($tmp); break;
                }
                if ($src) {
                    $w = imagesx($src); $h = imagesy($src);
                    $maxW = 400; $newW = $w > $maxW ? $maxW : $w;
                    $newH = (int)round($h * ($newW / $w));
                    $dst = imagecreatetruecolor($newW, $newH);
                    imagealphablending($dst, false); imagesavealpha($dst, true);
                    $t = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                    imagefill($dst, 0, 0, $t);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
                    imagewebp($dst, $dest, 80);
                    imagedestroy($src); imagedestroy($dst);
                } else { move_uploaded_file($tmp, $dest); }
            }
            $logoPath = 'uploads/clients/' . $id . '/' . $filename;
        }

        $sql = "UPDATE clients SET name=?, plan_id=?, theme=?, status=?, start_date=?, plan_duration_days=?";
        $params = [$name, $planId, $theme, $status, $startDate ?: null, $duration];
        if ($logoPath) { $sql .= ", logo=?"; $params[] = $logoPath; }
        $sql .= " WHERE id=?";
        $params[] = $id;
        $pdo->prepare($sql)->execute($params);

        $msg = 'تغییرات ذخیره شد.';
    } catch (Exception $e) { $err = $e->getMessage(); }
}

$st = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$st->execute([$id]);
$client = $st->fetch();
if (!$client) { header('Location: clients.php'); exit; }

$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly")->fetchAll();

$usersStmt = $pdo->prepare("SELECT * FROM users WHERE client_id = ? ORDER BY id");
$usersStmt->execute([$id]);
$users = $usersStmt->fetchAll();

$adminStmt = $pdo->prepare("SELECT username FROM users WHERE client_id = ? AND role = 'admin' LIMIT 1");
$adminStmt->execute([$id]);
$adminUsername = $adminStmt->fetchColumn() ?: '';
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
      <a href="tickets.php">تیکت‌ها</a>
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
    <form method="post" class="form-grid" enctype="multipart/form-data">
      <label>نام
        <input type="text" name="name" value="<?= htmlspecialchars($client['name']) ?>" required>
      </label>

      <label>اسلاگ
        <input type="text" value="<?= htmlspecialchars($client['slug']) ?>" disabled>
      </label>

      <label>نام کاربری ادمین
        <input type="text" name="admin_username" value="<?= htmlspecialchars($adminUsername) ?>" required>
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

      <label>مدت پلن
        <select name="plan_duration_days">
          <option value="30" <?= (int)($client['plan_duration_days'] ?? 30) === 30 ? 'selected' : '' ?>>۱ ماه</option>
          <option value="180" <?= (int)($client['plan_duration_days'] ?? 30) === 180 ? 'selected' : '' ?>>۶ ماه</option>
          <option value="365" <?= (int)($client['plan_duration_days'] ?? 30) === 365 ? 'selected' : '' ?>>۱ سال</option>
        </select>
      </label>

      <label>تاریخ شروع (میلادی)
        <input type="text" name="start_date" placeholder="1405/01/01" value="<?= $client['start_date'] ? jalali_date($client['start_date']) : '' ?>">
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

      <label>لوگوی کلاینت (اختیاری)
        <input type="file" name="logo" accept="image/*">
      </label>

      <?php if (!empty($client['logo'])): ?>
        <div class="logo-preview">
          <img src="../<?= htmlspecialchars($client['logo']) ?>" alt="لوگوی فعلی">
          <span>لوگوی فعلی</span>
        </div>
      <?php endif; ?>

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
        <thead><tr><th>نام کاربری</th><th>نقش</th><th>وضعیت</th><th>آخرین ورود</th></tr></thead>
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