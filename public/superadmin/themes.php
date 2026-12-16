<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/../admin/includes/theme.php';

$admin = require_platform_admin();
$pdo = getDB();

$msg = '';
$err = '';

// ===== آپلود تم جدید =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_theme') {
    $themeName = strtolower(trim($_POST['theme_name'] ?? ''));
    $themeName = preg_replace('/[^a-z0-9-]/', '', $themeName);

    if ($themeName === '') {
        $err = 'نام تم نامعتبر است.';
    } elseif (empty($_FILES['theme_zip']) || $_FILES['theme_zip']['error'] !== UPLOAD_ERR_OK) {
        $err = 'فایل ZIP ارسال نشده.';
    } elseif ($_FILES['theme_zip']['size'] > 5 * 1024 * 1024) {
        $err = 'حجم فایل بیش از ۵ مگابایت است.';
    } else {
        $tmp = $_FILES['theme_zip']['tmp_name'];
        $dir = __DIR__ . '/../themes/' . $themeName;

        if (is_dir($dir)) {
            $err = 'تمی با این نام از قبل وجود دارد.';
        } else {
            if (!is_dir($dir)) mkdir($dir, 0755, true);

            $zip = new ZipArchive();
            if ($zip->open($tmp) === true) {
                $zip->extractTo($dir);
                $zip->close();

                if (is_file($dir . '/style.css')) {
                    $msg = "تم «$themeName» با موفقیت آپلود شد.";
                } else {
                    $err = 'فایل style.css در ZIP پیدا نشد.';
                }
            } else {
                $err = 'خطا در باز کردن فایل ZIP.';
            }
        }
    }
}

// ===== حذف تم =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_theme') {
    $themeName = preg_replace('/[^a-z0-9-]/', '', strtolower($_POST['theme_name'] ?? ''));
    if ($themeName && $themeName !== 'default') {
        $dir = __DIR__ . '/../themes/' . $themeName;
        if (is_dir($dir)) {
            // حذف پوشه به صورت بازگشتی
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($it as $f) {
                $f->isDir() ? rmdir($f->getRealPath()) : unlink($f->getRealPath());
            }
            rmdir($dir);
            $msg = "تم «$themeName» حذف شد.";
        }
    }
}

// ===== لیست تم‌ها =====
$themesDir = __DIR__ . '/../themes';
$themesList = [];

if (is_dir($themesDir)) {
    foreach (scandir($themesDir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        if (!is_dir($themesDir . '/' . $entry)) continue;

        $caps = theme_capabilities($entry);
        $themesList[] = [
            'name' => $entry,
            'caps' => $caps,
            'has_preview' => is_file($themesDir . '/' . $entry . '/preview.webp'),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مدیریت تم‌ها | مدیر پلتفرم</title>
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
  <h1>مدیریت تم‌ها</h1>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <section class="menu-category">
    <h2>آپلود تم جدید</h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
      <input type="hidden" name="action" value="upload_theme">
      <label>نام تم (فقط a-z, 0-9, -)
        <input type="text" name="theme_name" placeholder="modern" required>
      </label>
      <label>فایل ZIP تم (باید شامل style.css باشد)
        <input type="file" name="theme_zip" accept=".zip" required>
      </label>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">آپلود</button>
      </div>
    </form>
  </section>

  <h2>تم‌های موجود</h2>
  <?php if (empty($themesList)): ?>
    <p class="muted">هنوز تمی وجود ندارد.</p>
  <?php else: ?>
    <div class="themes-grid">
      <?php foreach ($themesList as $t): ?>
        <div class="theme-card">
          <?php if ($t['has_preview']): ?>
            <img src="../themes/<?= htmlspecialchars($t['name']) ?>/preview.webp" alt="" class="theme-preview">
          <?php else: ?>
            <div class="theme-preview theme-preview--empty">بدون پیش‌نمایش</div>
          <?php endif; ?>
          <h3><?= htmlspecialchars($t['name']) ?></h3>
          <p class="muted"><?= htmlspecialchars($t['caps']['name'] ?? '') ?></p>
          <ul class="theme-caps">
            <li><?= $t['caps']['supports_category_images'] ? '✅' : '❌' ?> عکس دسته‌بندی</li>
            <li><?= $t['caps']['supports_item_images'] ? '✅' : '❌' ?> عکس آیتم</li>
            <li><?= $t['caps']['supports_dark_mode'] ? '✅' : '❌' ?> حالت تیره</li>
          </ul>
          <?php if ($t['name'] !== 'default'): ?>
            <form method="post" onsubmit="return confirm('تم «<?= htmlspecialchars($t['name']) ?>» حذف شود؟');">
              <input type="hidden" name="action" value="delete_theme">
              <input type="hidden" name="theme_name" value="<?= htmlspecialchars($t['name']) ?>">
              <button type="submit" class="btn btn-small btn-danger">حذف</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
</body>
</html>