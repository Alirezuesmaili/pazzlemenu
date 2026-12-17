<?php
if (!function_exists('hexToRgbString')) {
    function hexToRgbString(string $hex): string {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        if (strlen($hex) !== 6) return '0, 0, 0';
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return "$r, $g, $b";
    }
}require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../admin/includes/theme.php';

$admin = require_platform_admin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: clients.php');
    exit;
}

$st = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$st->execute([$id]);
$client = $st->fetch();
if (!$client) {
    header('Location: clients.php');
    exit;
}

$msg = ''; $err = '';

// ---------- ذخیره تغییرات مدیر ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $planId = (int)($_POST['plan_id'] ?? 0);
    $theme = trim($_POST['theme'] ?? 'default');
    $cInk = trim($_POST['c_ink'] ?? '#1F3123');
    $cAmber = trim($_POST['c_amber'] ?? '#BE6C11');
    $cSand = trim($_POST['c_sand'] ?? '#CFAC7F');
    $cCream = trim($_POST['c_cream'] ?? '#F0DFC1');

    try {
        if ($name === '' || $slug === '' || $planId <= 0) throw new Exception('نام، اسلاگ و پلن الزامی هستند.');
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) throw new Exception('اسلاگ فقط حروف کوچک، اعداد و خط تیره.');

        // چک اسلاگ تکراری (به‌جز خودش)
        $chk = $pdo->prepare("SELECT id FROM clients WHERE slug = ? AND id != ?");
        $chk->execute([$slug, $id]);
        if ($chk->fetch()) throw new Exception('این اسلاگ قبلاً استفاده شده است.');

        $pdo->prepare("UPDATE clients SET name = ?, slug = ?, plan_id = ?, theme = ? WHERE id = ?")
            ->execute([$name, $slug, $planId, $theme, $id]);

        // theme.css
        $clientDir = __DIR__ . '/../clients/' . $slug;
        if (!is_dir($clientDir)) mkdir($clientDir, 0755, true);

        $themeCss = ":root {\n  --c-ink: $cInk;\n  --c-amber: $cAmber;\n  --c-sand: $cSand;\n  --c-cream: $cCream;\n}\n";
        file_put_contents($clientDir . '/theme.css', $themeCss);

        $msg = 'تغییرات ذخیره شد.';
        // رفرش client (برای نمایش جدید)
        $st = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $st->execute([$id]);
        $client = $st->fetch();
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// ---------- تغییر کد بازیابی ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_recovery') {
    $newCode = trim($_POST['new_recovery_code'] ?? '');
    $adminUserId = (int)($_POST['admin_user_id'] ?? 0);
    try {
        if ($adminUserId <= 0) throw new Exception('کاربر ادمین یافت نشد.');
        // اگه خالی بود → کد تصادفی ۶ رقمی بساز
        if ($newCode === '') {
            $newCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        }
        if (!preg_match('/^[0-9]{6}$/', $newCode)) throw new Exception('کد بازیابی باید ۶ رقم باشد.');
        $pdo->prepare("UPDATE users SET recovery_code = ? WHERE id = ? AND client_id = ?")
            ->execute([$newCode, $adminUserId, $id]);
        $msg = "کد بازیابی تغییر کرد: $newCode";
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// ---------- تغییر رمز ادمین ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $newPass = $_POST['new_password'] ?? '';
    $adminUserId = (int)($_POST['admin_user_id'] ?? 0);
    try {
        if (strlen($newPass) < 6) throw new Exception('رمز حداقل ۶ کاراکتر.');
        if ($adminUserId <= 0) throw new Exception('کاربر ادمین یافت نشد.');
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND client_id = ?")
            ->execute([$hash, $adminUserId, $id]);
        $msg = 'رمز ادمین تغییر کرد.';
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

// ---------- داده‌ها ----------
$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly")->fetchAll();
$themesList = theme_list();
$adminUser = $pdo->prepare("SELECT id, username, recovery_code FROM users WHERE client_id = ? AND role = 'admin' LIMIT 1");
$adminUser->execute([$id]);
$adminUserRow = $adminUser->fetch();

// ---------- رنگ‌های فعلی (از theme.css) ----------
$themeCssPath = __DIR__ . '/../clients/' . $client['slug'] . '/theme.css';
$cInk = '#1F3123'; $cAmber = '#BE6C11'; $cSand = '#CFAC7F'; $cCream = '#F0DFC1';
if (is_file($themeCssPath)) {
    $css = file_get_contents($themeCssPath);
    if (preg_match('/--c-ink:\s*(#[0-9a-fA-F]{6})/', $css, $m)) $cInk = $m[1];
    if (preg_match('/--c-amber:\s*(#[0-9a-fA-F]{6})/', $css, $m)) $cAmber = $m[1];
    if (preg_match('/--c-sand:\s*(#[0-9a-fA-F]{6})/', $css, $m)) $cSand = $m[1];
    if (preg_match('/--c-cream:\s*(#[0-9a-fA-F]{6})/', $css, $m)) $cCream = $m[1];
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ویرایش کلاینت | مدیر پلتفرم</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
  .sa-edit-layout {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 24px;
    align-items: start;
  }
  @media (max-width: 1100px) {
    .sa-edit-layout { grid-template-columns: 1fr; }
  }
  .sa-edit-form {
    background: #fff;
    border-radius: 14px;
    padding: 20px;
    border: 1px solid var(--border, #e5e5ea);
  }
  .sa-edit-form h2 {
    margin-top: 0;
    font-size: 1.1rem;
  }
  .sa-preview-wrap {
    background: #fff;
    border-radius: 14px;
    padding: 12px;
    border: 1px solid var(--border, #e5e5ea);
  }
  .sa-preview-wrap iframe {
    width: 100%;
    height: 700px;
    border: 0;
    border-radius: 10px;
    background: #f5f5f7;
    display: block;
  }
  .sa-preview-label {
    font-size: 0.8rem;
    color: #6e6e73;
    margin-bottom: 8px;
  }
  .color-row {
    display: flex;
    gap: 6px;
    align-items: center;
  }
  .color-row input[type="color"] {
    width: 40px;
    height: 36px;
    padding: 0;
    border: 1px solid var(--border, #e5e5ea);
    border-radius: 8px;
    cursor: pointer;
    flex-shrink: 0;
  }
  .color-row input[type="text"] {
    flex: 1;
    min-width: 0;
    font-family: monospace;
    font-size: 0.8rem;
    padding: 6px 8px;
    border: 1px solid var(--border, #e5e5ea);
    border-radius: 8px;
  }

  /* ===== رسپانسیو موبایل ===== */
  @media (max-width: 900px) {
    .sa-edit-layout {
      grid-template-columns: 1fr;
      gap: 16px;
    }
    .sa-edit-form {
      padding: 16px;
    }
    .sa-preview-wrap iframe {
      height: 500px;
    }
    .sa-edit-form h2 {
      font-size: 1rem;
    }
    .sa-edit-layout .form-grid {
      grid-template-columns: 1fr;
    }
    .color-row {
      flex-wrap: wrap;
    }
    .color-row input[type="color"] {
      width: 100%;
      height: 44px;
    }
    .color-row input[type="text"] {
      flex: 1 1 calc(50% - 3px);
    }
  }

  @media (max-width: 600px) {
    .sa-preview-wrap iframe {
      height: 400px;
    }
    .sa-preview-label {
      font-size: 0.75rem;
    }
  }
</style>
</head>
<body class="admin-body">
<?php render_superadmin_header('clients'); ?>

<main class="container admin-main">
  <h1>ویرایش کلاینت: <?= htmlspecialchars($client['name']) ?></h1>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="sa-edit-layout">

    <!-- فرم مدیر (سمت چپ) -->
    <div class="sa-edit-form">
      <h2>تنظیمات مدیر</h2>
      <form method="post" class="form-grid" id="settingsForm">
        <input type="hidden" name="action" value="save_settings">

        <label>نام کلاینت
          <input type="text" name="name" id="fName" value="<?= htmlspecialchars($client['name']) ?>" required>
        </label>

        <label>اسلاگ
          <input type="text" name="slug" value="<?= htmlspecialchars($client['slug']) ?>" required>
        </label>

        <label>پلن
          <select name="plan_id" required>
            <?php foreach ($plans as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= (int)$p['id'] === (int)$client['plan_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['name']) ?> — <?= number_format((int)$p['price_monthly']) ?> تومان
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>قالب منو (Theme)
          <select name="theme" id="fTheme" required>
            <?php foreach ($themesList as $code => $t): ?>
              <option value="<?= htmlspecialchars($code) ?>" <?= $client['theme'] === $code ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['name'] ?? $code) ?> (<?= htmlspecialchars($t['category'] ?? '—') ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>رنگ اصلی (Ink) — HEX
          <div class="color-row">
            <input type="color" name="c_ink" id="fInk" value="<?= htmlspecialchars($cInk) ?>" required>
            <input type="text" id="fInkHex" value="<?= htmlspecialchars($cInk) ?>" maxlength="7">
            <input type="text" id="fInkRgb" value="<?= hexToRgbString($cInk) ?>">
          </div>
        </label>
        <label>رنگ دوم (Amber) — HEX
          <div class="color-row">
            <input type="color" name="c_amber" id="fAmber" value="<?= htmlspecialchars($cAmber) ?>" required>
            <input type="text" id="fAmberHex" value="<?= htmlspecialchars($cAmber) ?>" maxlength="7">
            <input type="text" id="fAmberRgb" value="<?= hexToRgbString($cAmber) ?>">
          </div>
        </label>
        <label>رنگ سوم (Sand) — HEX
          <div class="color-row">
            <input type="color" name="c_sand" id="fSand" value="<?= htmlspecialchars($cSand) ?>" required>
            <input type="text" id="fSandHex" value="<?= htmlspecialchars($cSand) ?>" maxlength="7">
            <input type="text" id="fSandRgb" value="<?= hexToRgbString($cSand) ?>">
          </div>
        </label>
        <label>رنگ چهارم (Cream) — HEX
          <div class="color-row">
            <input type="color" name="c_cream" id="fCream" value="<?= htmlspecialchars($cCream) ?>" required>
            <input type="text" id="fCreamHex" value="<?= htmlspecialchars($cCream) ?>" maxlength="7">
            <input type="text" id="fCreamRgb" value="<?= hexToRgbString($cCream) ?>">
          </div>
        </label>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">ذخیره تغییرات مدیر</button>
        </div>
      </form>
    </div>

    <!-- iframe ابزار ویرایش منو (سمت راست) -->
    <div class="sa-preview-wrap">
      <div class="sa-preview-label">ابزار ویرایش منو (همون ابزار ادمین)</div>
      <iframe id="menuFrame" src="about:blank"></iframe>
    </div>

  </div>

  <!-- بخش رمز ادمین -->
  <section class="sa-section" style="margin-top:24px;">
    <h2>کاربر ادمین</h2>
    <?php if ($adminUserRow): ?>
      <p>نام کاربری: <code><?= htmlspecialchars($adminUserRow['username']) ?></code></p>

      <h3>تغییر رمز</h3>
      <form method="post" class="form-grid" style="max-width:400px;">
        <input type="hidden" name="action" value="change_password">
        <input type="hidden" name="admin_user_id" value="<?= (int)$adminUserRow['id'] ?>">
        <label>رمز جدید
          <input type="password" name="new_password" minlength="6" required placeholder="حداقل ۶ کاراکتر">
        </label>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">تغییر رمز</button>
        </div>
      </form>

      <h3 style="margin-top:24px;">کد بازیابی</h3>
      <p>کد بازیابی فعلی: <code><?= htmlspecialchars($adminUserRow['recovery_code'] ?: '—') ?></code></p>
      <form method="post" class="form-grid" style="max-width:400px;">
        <input type="hidden" name="action" value="change_recovery">
        <input type="hidden" name="admin_user_id" value="<?= (int)$adminUserRow['id'] ?>">
        <label>کد بازیابی جدید (۶ رقم)
          <input type="text" name="new_recovery_code" maxlength="6" pattern="[0-9]{6}" placeholder="خالی بگذارید = تصادفی">
        </label>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">تغییر کد بازیابی</button>
        </div>
      </form>
    <?php else: ?>
      <p class="muted">کاربر ادمین یافت نشد.</p>
    <?php endif; ?>
  </section>
</main>

<?php render_superadmin_footer(); ?>

<script>
(function () {
  var iframe = document.getElementById('menuFrame');
  var fTheme = document.getElementById('fTheme');
  var fInk = document.getElementById('fInk');
  var fAmber = document.getElementById('fAmber');
  var fSand = document.getElementById('fSand');
  var fCream = document.getElementById('fCream');
  var clientId = <?= (int)$client['id'] ?>;

  // ===== آپدیت iframe ابزار ویرایش منو =====
  function updateMenuFrame() {
    if (!iframe) return;
    var params = new URLSearchParams({
      preview: '1',
      id: clientId,
      theme: fTheme.value || 'default',
      c_ink: fInk.value || '#1F3123',
      c_amber: fAmber.value || '#BE6C11',
      c_sand: fSand.value || '#CFAC7F',
      c_cream: fCream.value || '#F0DFC1',
      t: Date.now()
    });
    iframe.src = '../admin/menu.php?' + params.toString();
  }

  [fTheme, fInk, fAmber, fSand, fCream].forEach(function (el) {
    if (el) {
      el.addEventListener('input', updateMenuFrame);
      el.addEventListener('change', updateMenuFrame);
    }
  });

  updateMenuFrame();

  // ===== همگام‌سازی HEX / RGB / Color Picker =====
  function hexToRgb(hex) {
    hex = hex.replace('#', '');
    if (hex.length === 3) hex = hex.split('').map(function(c){return c+c;}).join('');
    var m = /^([0-9a-fA-F]{6})$/.exec(hex);
    if (!m) return null;
    var n = parseInt(m[1], 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
  }
  function rgbToHex(r, g, b) {
    return '#' + [r, g, b].map(function(x){
      var s = Math.max(0, Math.min(255, x)).toString(16);
      return s.length === 1 ? '0' + s : s;
    }).join('').toUpperCase();
  }
  function syncColorGroup(colorId, hexId, rgbId) {
    var color = document.getElementById(colorId);
    var hex = document.getElementById(hexId);
    var rgb = document.getElementById(rgbId);
    if (!color || !hex || !rgb) return;

    color.addEventListener('input', function () {
      hex.value = color.value.toUpperCase();
      var c = hexToRgb(color.value);
      if (c) rgb.value = c.join(', ');
      updateMenuFrame();
    });

    hex.addEventListener('input', function () {
      var v = hex.value.trim();
      if (!v.startsWith('#')) v = '#' + v;
      var c = hexToRgb(v);
      if (c) {
        color.value = rgbToHex(c[0], c[1], c[2]).toLowerCase();
        rgb.value = c.join(', ');
        updateMenuFrame();
      }
    });

    rgb.addEventListener('input', function () {
      var parts = rgb.value.split(',').map(function(x){ return parseInt(x.trim(), 10); });
      if (parts.length === 3 && parts.every(function(n){ return !isNaN(n) && n >= 0 && n <= 255; })) {
        var hexVal = rgbToHex(parts[0], parts[1], parts[2]);
        color.value = hexVal.toLowerCase();
        hex.value = hexVal;
        updateMenuFrame();
      }
    });
  }

  syncColorGroup('fInk', 'fInkHex', 'fInkRgb');
  syncColorGroup('fAmber', 'fAmberHex', 'fAmberRgb');
  syncColorGroup('fSand', 'fSandHex', 'fSandRgb');
  syncColorGroup('fCream', 'fCreamHex', 'fCreamRgb');
})();
</script>
</body>
</html>