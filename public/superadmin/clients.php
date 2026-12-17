<?php
require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../admin/includes/theme.php';

$admin = require_platform_admin();
$pdo = getDB();

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_client') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $planId = (int)($_POST['plan_id'] ?? 0);
    $theme = trim($_POST['theme'] ?? 'default');
    $adminUser = trim($_POST['admin_username'] ?? '');
    $adminPass = $_POST['admin_password'] ?? '';
    $cInk = trim($_POST['c_ink'] ?? '#1F3123');
    $cAmber = trim($_POST['c_amber'] ?? '#BE6C11');
    $cSand = trim($_POST['c_sand'] ?? '#CFAC7F');
    $cCream = trim($_POST['c_cream'] ?? '#F0DFC1');

    try {
        if ($name === '' || $slug === '' || $planId <= 0) throw new Exception('نام، اسلاگ و پلن الزامی هستند.');
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) throw new Exception('اسلاگ فقط حروف کوچک، اعداد و خط تیره.');
        if ($adminUser === '' || strlen($adminPass) < 6) throw new Exception('نام کاربری ادمین و رمز حداقل ۶ کاراکتر الزامی است.');

        $chk = $pdo->prepare("SELECT id FROM clients WHERE slug = ?");
        $chk->execute([$slug]);
        if ($chk->fetch()) throw new Exception('این اسلاگ قبلاً استفاده شده است.');

        if (username_exists($pdo, $adminUser)) throw new Exception('این نام کاربری قبلاً در سیستم استفاده شده است.');

        $pdo->beginTransaction();
        $ins = $pdo->prepare("INSERT INTO clients (slug, name, plan_id, theme, status) VALUES (?, ?, ?, ?, 'active')");
        $ins->execute([$slug, $name, $planId, $theme]);
        $clientId = (int)$pdo->lastInsertId();

        $hash = password_hash($adminPass, PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (client_id, username, password_hash, role, is_active) VALUES (?, ?, ?, 'admin', 1)")
            ->execute([$clientId, $adminUser, $hash]);

        // ساخت پوشه کلاینت + theme.css + menu.json خالی
        $clientDir = __DIR__ . '/../clients/' . $slug;
        if (!is_dir($clientDir)) mkdir($clientDir, 0755, true);

        $themeCss = ":root {\n  --c-ink: $cInk;\n  --c-amber: $cAmber;\n  --c-sand: $cSand;\n  --c-cream: $cCream;\n}\n";
        file_put_contents($clientDir . '/theme.css', $themeCss);

        $menuJson = [
            'brand' => [
                'title' => $name,
                'tagline' => '',
                'logo' => '',
            ],
            'contact' => [
                'address' => '',
                'phone' => '',
                'instagram' => '',
            ],
            'categories' => [],
        ];
        $menuJsonStr = json_encode($menuJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        file_put_contents($clientDir . '/menu.json', $menuJsonStr);

        // menu.html ساخته نمی‌شود — از Route (templates/menu-template.html) استفاده می‌کنیم

        $pdo->commit();

        $msg = 'کلاینت با موفقیت ساخته شد.';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_client') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
        $msg = 'کلاینت حذف شد.';
    }
}

$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly")->fetchAll();
$themesList = theme_list();

$clients = $pdo->query("
    SELECT c.*, p.code AS plan_code, p.name AS plan_name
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
<title>مدیریت کلاینت‌ها | مدیر پلتفرم</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
  .sa-create-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    align-items: start;
  }
  @media (max-width: 1100px) {
    .sa-create-layout { grid-template-columns: 1fr; }
  }
  .sa-preview-wrap {
    background: #fff;
    border-radius: 14px;
    padding: 12px;
    border: 1px solid var(--border, #e5e5ea);
  }
  .sa-preview-wrap iframe {
    width: 100%;
    height: 600px;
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
</style>
</head>
<body class="admin-body">
<?php render_superadmin_header('clients'); ?>

<main class="container admin-main">
  <h1>مدیریت کلاینت‌ها</h1>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <section class="menu-category">
    <h2>ساخت کلاینت جدید</h2>
    <div class="sa-create-layout">

      <!-- فرم -->
      <form method="post" class="form-grid" id="createClientForm">
        <input type="hidden" name="action" value="create_client">

        <label>نام کلاینت
          <input type="text" name="name" id="fName" placeholder="کافه لوچه" required>
        </label>

        <label>اسلاگ (آدرس)
          <input type="text" name="slug" placeholder="cafe-luce" required>
        </label>

        <label>پلن
          <select name="plan_id" required>
            <option value="">انتخاب کنید</option>
            <?php foreach ($plans as $p): ?>
              <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?> — <?= number_format((int)$p['price_monthly']) ?> تومان</option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>نام کاربری ادمین
          <input type="text" name="admin_username" placeholder="admin" required>
        </label>

        <label>رمز عبور ادمین
          <input type="password" name="admin_password" placeholder="حداقل ۶ کاراکتر" required minlength="6">
        </label>

        <label>قالب منو (Theme)
          <select name="theme" id="fTheme" required>
            <?php foreach ($themesList as $code => $t): ?>
              <option value="<?= htmlspecialchars($code) ?>" data-category="<?= htmlspecialchars($t['category'] ?? '') ?>">
                <?= htmlspecialchars($t['name'] ?? $code) ?> (<?= htmlspecialchars($t['category'] ?? '—') ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>رنگ اصلی (Ink) — HEX
          <div class="color-row">
            <input type="color" name="c_ink" id="fInk" value="#1F3123" required>
            <input type="text" id="fInkHex" value="#1F3123" placeholder="#1F3123" maxlength="7">
            <input type="text" id="fInkRgb" value="31, 49, 35" placeholder="31, 49, 35">
          </div>
        </label>
        <label>رنگ دوم (Amber) — HEX
          <div class="color-row">
            <input type="color" name="c_amber" id="fAmber" value="#BE6C11" required>
            <input type="text" id="fAmberHex" value="#BE6C11" placeholder="#BE6C11" maxlength="7">
            <input type="text" id="fAmberRgb" value="190, 108, 17" placeholder="190, 108, 17">
          </div>
        </label>
        <label>رنگ سوم (Sand) — HEX
          <div class="color-row">
            <input type="color" name="c_sand" id="fSand" value="#CFAC7F" required>
            <input type="text" id="fSandHex" value="#CFAC7F" placeholder="#CFAC7F" maxlength="7">
            <input type="text" id="fSandRgb" value="207, 172, 127" placeholder="207, 172, 127">
          </div>
        </label>
        <label>رنگ چهارم (Cream) — HEX
          <div class="color-row">
            <input type="color" name="c_cream" id="fCream" value="#F0DFC1" required>
            <input type="text" id="fCreamHex" value="#F0DFC1" placeholder="#F0DFC1" maxlength="7">
            <input type="text" id="fCreamRgb" value="240, 223, 193" placeholder="240, 223, 193">
          </div>
        </label>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">ساخت کلاینت</button>
        </div>
      </form>

      <!-- iframe پیش‌نمایش -->
      <div class="sa-preview-wrap">
        <div class="sa-preview-label">پیش‌نمایش زنده</div>
        <iframe id="previewFrame" src="about:blank"></iframe>
      </div>

    </div>
  </section>

  <section class="sa-section">
    <div class="sa-section__head">
      <h2>لیست کلاینت‌ها</h2>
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
              <td data-label="وضعیت">
                <span class="badge <?= $c['status'] === 'active' ? 'badge-ok' : 'badge-off' ?>">
                  <?= $c['status'] === 'active' ? 'فعال' : 'معلق' ?>
                </span>
              </td>
              <td class="actions" data-label="عملیات">
                <a href="client-edit.php?id=<?= (int)$c['id'] ?>" class="btn btn-small btn-primary">ویرایش</a>
                <a href="../clients/<?= htmlspecialchars($c['slug']) ?>/menu.html" target="_blank" class="btn btn-small btn-secondary">مشاهده منو</a>
                <form method="post" style="display:inline" onsubmit="return confirm('کلاینت حذف شود؟');">
                  <input type="hidden" name="action" value="delete_client">
                  <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <button type="submit" class="btn btn-small btn-danger">حذف</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</main>

<?php render_superadmin_footer(); ?>

<script>
(function () {
  var iframe = document.getElementById('previewFrame');
  var fName  = document.getElementById('fName');
  var fTheme = document.getElementById('fTheme');
  var fInk   = document.getElementById('fInk');
  var fAmber = document.getElementById('fAmber');
  var fSand  = document.getElementById('fSand');
  var fCream = document.getElementById('fCream');

  function updatePreview() {
    if (!iframe) return;
    var params = new URLSearchParams({
      theme: fTheme.value || 'default',
      name: fName.value || 'کلاینت جدید',
      c_ink: fInk.value || '#1F3123',
      c_amber: fAmber.value || '#BE6C11',
      c_sand: fSand.value || '#CFAC7F',
      c_cream: fCream.value || '#F0DFC1',
      t: Date.now()
    });
    iframe.src = '../preview.php?' + params.toString();
  }

  [fName, fTheme, fInk, fAmber, fSand, fCream].forEach(function (el) {
    if (el) {
      el.addEventListener('input', updatePreview);
      el.addEventListener('change', updatePreview);
    }
  });

  updatePreview();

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
      updatePreview();
    });

    hex.addEventListener('input', function () {
      var v = hex.value.trim();
      if (!v.startsWith('#')) v = '#' + v;
      var c = hexToRgb(v);
      if (c) {
        color.value = rgbToHex(c[0], c[1], c[2]).toLowerCase();
        rgb.value = c.join(', ');
        updatePreview();
      }
    });

    rgb.addEventListener('input', function () {
      var parts = rgb.value.split(',').map(function(x){ return parseInt(x.trim(), 10); });
      if (parts.length === 3 && parts.every(function(n){ return !isNaN(n) && n >= 0 && n <= 255; })) {
        var hexVal = rgbToHex(parts[0], parts[1], parts[2]);
        color.value = hexVal.toLowerCase();
        hex.value = hexVal;
        updatePreview();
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