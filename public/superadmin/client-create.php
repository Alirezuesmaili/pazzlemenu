<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_platform_admin();

// ============================================================
// client-create-post : handle POST (create client)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDB();

    $name = trim((string)($_POST['name'] ?? ''));
    $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
    $planId = (int)($_POST['plan_id'] ?? 0);
    $duration = max(1, (int)($_POST['plan_duration_days'] ?? 30));
    $adminUser = trim((string)($_POST['admin_username'] ?? ''));
    $adminPass = (string)($_POST['admin_password'] ?? '');
    $theme = preg_replace('/[^a-z0-9_\-]/', '', (string)($_POST['theme'] ?? ''));

    $contact = [
        'address' => trim((string)($_POST['contact_address'] ?? '')),
        'phone' => trim((string)($_POST['contact_phone'] ?? '')),
        'instagram' => trim((string)($_POST['contact_instagram'] ?? '')),
        'location_url' => trim((string)($_POST['contact_location_url'] ?? '')),
    ];

    $errors = [];
    if ($name === '') $errors[] = 'نام کلاینت الزامی است.';
    if (!preg_match('/^[a-z0-9\-]{3,}$/', $slug)) $errors[] = 'اسلاگ معتبر نیست.';
    if ($planId <= 0) $errors[] = 'پلن انتخاب نشده است.';
    if (!preg_match('/^[A-Za-z0-9_.\-]{3,}$/', $adminUser)) $errors[] = 'نام کاربری ادمین معتبر نیست.';
    if (strlen($adminPass) < 6) $errors[] = 'رمز عبور ادمین باید حداقل ۶ کاراکتر باشد.';
    if ($theme === '' || !is_dir(__DIR__ . '/../themes/' . $theme)) $errors[] = 'قالب انتخاب‌شده معتبر نیست.';
    if (username_exists($pdo, $adminUser)) $errors[] = 'نام کاربری ادمین قبلاً استفاده شده است.';

    $stSlug = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE slug = ?");
    $stSlug->execute([$slug]);
    if ((int)$stSlug->fetchColumn() > 0) $errors[] = 'این اسلاگ قبلاً ثبت شده است.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // ساخت کلاینت
            $st = $pdo->prepare("INSERT INTO clients (slug, name, plan_id, status, theme, start_date, plan_duration_days) VALUES (?, ?, ?, 'active', ?, CURDATE(), ?)");
            $st->execute([$slug, $name, $planId, $theme, $duration]);
            $clientId = (int)$pdo->lastInsertId();

            // کاربر ادمین
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $stU = $pdo->prepare("INSERT INTO users (client_id, username, password_hash, role, is_active) VALUES (?, ?, ?, 'admin', 1)");
            $stU->execute([$clientId, $adminUser, $hash]);

            // پوشه کلاینت و کپی فایل‌های قالب
            $clientDir = __DIR__ . '/../clients/' . $slug;
            if (!is_dir($clientDir)) mkdir($clientDir, 0777, true);
            copy(__DIR__ . '/../themes/' . $theme . '/menu.html', $clientDir . '/menu.html');
            if (is_file(__DIR__ . '/../themes/' . $theme . '/theme.css')) copy(__DIR__ . '/../themes/' . $theme . '/theme.css', $clientDir . '/theme.css');

            // لوگو (اختیاری) یا پیش‌فرض
            if (!empty($_FILES['logo']['tmp_name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
                $info = @getimagesize($_FILES['logo']['tmp_name']);
                if ($info) {
                    $src = null;
                    switch ($info['mime']) {
                        case 'image/jpeg': $src = imagecreatefromjpeg($_FILES['logo']['tmp_name']); break;
                        case 'image/png':  $src = imagecreatefrompng($_FILES['logo']['tmp_name']); break;
                        case 'image/webp': $src = imagecreatefromwebp($_FILES['logo']['tmp_name']); break;
                    }
                    if ($src) {
                        $w = imagesx($src); $h = imagesy($src);
                        $nw = 400; $nh = (int)round($h * 400 / $w);
                        $dst = imagecreatetruecolor($nw, $nh);
                        imagealphablending($dst, false); imagesavealpha($dst, true);
                        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                        imagewebp($dst, $clientDir . '/logo.webp', 80);
                        imagedestroy($src); imagedestroy($dst);
                    }
                }
            } else {
                copy(__DIR__ . '/../assets/img/logo.webp', $clientDir . '/logo.webp');
            }

            // menu.json اولیه
            $menu = [
                'brand' => ['title' => $name, 'tagline' => $name, 'logo' => 'logo.webp', 'hero_image' => ''],
                'contact' => $contact,
                'categories' => [],
            ];
            file_put_contents($clientDir . '/menu.json', json_encode($menu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

            $pdo->commit();
            header('Location: clients.php?created=1');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'خطا در ساخت کلاینت: ' . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        echo '<div class="alert alert-error" style="margin:16px">' . htmlspecialchars(implode(' | ', $errors)) . '</div>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDB();

    $name = trim((string)($_POST['name'] ?? ''));
    $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
    $planId = (int)($_POST['plan_id'] ?? 0);
    $duration = max(1, (int)($_POST['plan_duration_days'] ?? 30));
    $adminUser = trim((string)($_POST['admin_username'] ?? ''));
    $adminPass = (string)($_POST['admin_password'] ?? '');
    $theme = preg_replace('/[^a-z0-9_\-]/', '', (string)($_POST['theme'] ?? ''));

    $contact = [
        'address' => trim((string)($_POST['contact_address'] ?? '')),
        'phone' => trim((string)($_POST['contact_phone'] ?? '')),
        'instagram' => trim((string)($_POST['contact_instagram'] ?? '')),
        'location_url' => trim((string)($_POST['contact_location_url'] ?? '')),
    ];

    $errors = [];
    if ($name === '') $errors[] = 'نام کلاینت الزامی است.';
    if (!preg_match('/^[a-z0-9\-]{3,}$/', $slug)) $errors[] = 'اسلاگ معتبر نیست (حروف کوچک انگلیسی، عدد و خط تیره، حداقل ۳ کاراکتر).';
    if ($planId <= 0) $errors[] = 'پلن انتخاب نشده است.';
    if (!preg_match('/^[A-Za-z0-9_.\-]{3,}$/', $adminUser)) $errors[] = 'نام کاربری ادمین معتبر نیست.';
    if (strlen($adminPass) < 6) $errors[] = 'رمز عبور ادمین باید حداقل ۶ کاراکتر باشد.';
    if ($theme === '' || !is_dir(__DIR__ . '/../themes/' . $theme)) $errors[] = 'قالب انتخاب‌شده معتبر نیست.';
    if (username_exists($pdo, $adminUser)) $errors[] = 'نام کاربری ادمین قبلاً استفاده شده است.';

    $stSlug = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE slug = ?");
    $stSlug->execute([$slug]);
    if ((int)$stSlug->fetchColumn() > 0) $errors[] = 'این اسلاگ قبلاً ثبت شده است.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $st = $pdo->prepare("INSERT INTO clients (slug, name, plan_id, status, theme, start_date, plan_duration_days) VALUES (?, ?, ?, 'active', ?, CURDATE(), ?)");
            $st->execute([$slug, $name, $planId, $theme, $duration]);
            $clientId = (int)$pdo->lastInsertId();

            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $stU = $pdo->prepare("INSERT INTO users (client_id, username, password_hash, role, is_active) VALUES (?, ?, ?, 'admin', 1)");
            $stU->execute([$clientId, $adminUser, $hash]);

            $clientDir = __DIR__ . '/../clients/' . $slug;
            if (!is_dir($clientDir)) mkdir($clientDir, 0777, true);
            copy(__DIR__ . '/../themes/' . $theme . '/menu.html', $clientDir . '/menu.html');
            if (is_file(__DIR__ . '/../themes/' . $theme . '/theme.css')) copy(__DIR__ . '/../themes/' . $theme . '/theme.css', $clientDir . '/theme.css');

            if (!empty($_FILES['logo']['tmp_name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
                $info = @getimagesize($_FILES['logo']['tmp_name']);
                if ($info) {
                    $src = null;
                    switch ($info['mime']) {
                        case 'image/jpeg': $src = imagecreatefromjpeg($_FILES['logo']['tmp_name']); break;
                        case 'image/png': $src = imagecreatefrompng($_FILES['logo']['tmp_name']); break;
                        case 'image/webp': $src = imagecreatefromwebp($_FILES['logo']['tmp_name']); break;
                    }
                    if ($src) {
                        $w = imagesx($src); $h = imagesy($src);
                        $nw = 400; $nh = (int)round($h * 400 / $w);
                        $dst = imagecreatetruecolor($nw, $nh);
                        imagealphablending($dst, false); imagesavealpha($dst, true);
                        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                        imagewebp($dst, $clientDir . '/logo.webp', 80);
                        imagedestroy($src); imagedestroy($dst);
                    }
                }
            } else {
                copy(__DIR__ . '/../assets/img/logo.webp', $clientDir . '/logo.webp');
            }

            $menu = [
                'brand' => ['title' => $name, 'tagline' => $name, 'logo' => 'logo.webp', 'hero_image' => ''],
                'contact' => [
                    'address' => $contact['address'],
                    'phone' => $contact['phone'],
                    'instagram' => $contact['instagram'],
                    'location_url' => $contact['location_url'],
                ],
                'categories' => [],
            ];
            file_put_contents($clientDir . '/menu.json', json_encode($menu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

            $pdo->commit();
            header('Location: clients.php?created=1');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'خطا در ساخت کلاینت: ' . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        echo '<div class="alert alert-error" style="margin:16px">' . htmlspecialchars(implode(' | ', $errors)) . '</div>';
    }
}

$pdo = getDB();
$plans = $pdo->query("SELECT id, code, name, allow_images FROM plans ORDER BY price_monthly")->fetchAll();
$themes = $pdo->query("SELECT code, name FROM themes WHERE is_active=1 ORDER BY sort_order, id")->fetchAll();

$themesData = [];
foreach ($themes as $t) {
    $cfgPath = __DIR__ . '/../themes/' . $t['code'] . '/config.json';
    $cfg = is_file($cfgPath) ? json_decode(file_get_contents($cfgPath), true) : [];
    $themesData[] = [
        'code' => $t['code'],
        'name' => $t['name'],
        'capabilities' => $cfg['capabilities'] ?? [],
        'colors' => $cfg['colors'] ?? []
    ];
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ساخت کلاینت جدید | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
.create-wrap{display:grid;grid-template-columns:1fr 420px;gap:20px;align-items:start}
.create-card{background:var(--surface);border:1px solid var(--border-soft);border-radius:var(--radius-lg);padding:20px;box-shadow:var(--shadow-sm)}
.create-card h2{font-size:1rem;margin:0 0 14px;font-weight:800;border-bottom:1px solid var(--border-soft);padding-bottom:8px}
.create-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.create-grid .full{grid-column:1/-1}
.field{display:flex;flex-direction:column;gap:6px;font-size:.78rem;color:var(--muted);font-weight:600}
.field input,.field select{padding:9px 10px;border:1px solid var(--border);border-radius:var(--radius-md);font-family:inherit;font-size:.85rem;background:var(--surface);color:var(--text)}
.field input:focus,.field select:focus{outline:none;border-color:var(--accent);box-shadow:var(--shadow-focus)}
.field.is-valid input{border-color:var(--success)}
.field.is-invalid input{border-color:var(--danger)}
.field-msg{font-size:.7rem;font-weight:600;min-height:14px}
.field-msg.ok{color:var(--success)}
.field-msg.err{color:var(--danger)}
.pw-wrap{position:relative;display:flex;align-items:center}
.pw-wrap input{flex:1;padding-left:36px}
.pw-toggle{position:absolute;left:6px;width:28px;height:28px;border:none;background:transparent;cursor:pointer;color:var(--muted);font-size:1rem;display:inline-flex;align-items:center;justify-content:center}
.pw-toggle:hover{color:var(--accent)}
.theme-caps{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.preview-card{background:var(--surface);border:1px solid var(--border-soft);border-radius:var(--radius-lg);padding:12px;box-shadow:var(--shadow-sm);position:sticky;top:80px}
.preview-card .preview-title{font-size:.8rem;font-weight:700;color:var(--muted);margin-bottom:8px}
.preview-card iframe{width:100%;height:600px;border:1px solid var(--border);border-radius:var(--radius-md);background:#fff}
details.color-details{margin-top:12px;border:1px solid var(--border-soft);border-radius:var(--radius-md);padding:10px 12px}
details.color-details summary{cursor:pointer;font-size:.8rem;font-weight:700;color:var(--muted)}
.color-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px}
@media (max-width:900px){
  .create-wrap{grid-template-columns:1fr}
  .create-grid{grid-template-columns:1fr}
  .preview-card{position:static}
}
</style>
</head>
<body class="admin-body">
<?php render_superadmin_header('clients'); ?>

<main class="container admin-main">
  <div class="menu-header"><h1>ساخت کلاینت جدید</h1></div>

  <form id="clientCreateForm" method="post" enctype="multipart/form-data" autocomplete="off">
    <div class="create-wrap">
      <div class="create-card">
        <h2>اطلاعات کلاینت و دسترسی</h2>
        <div class="create-grid">
          <label class="field" id="fldName">نام کلاینت
            <input type="text" name="name" id="cName" required>
            <span class="field-msg" id="msgName"></span>
          </label>

          <label class="field" id="fldSlug">اسلاگ (آدرس)
            <input type="text" name="slug" id="cSlug" required pattern="[a-z0-9\-]+" minlength="3">
            <span class="field-msg" id="msgSlug">حروف کوچک انگلیسی، عدد و خط تیره (حداقل ۳ کاراکتر)</span>
          </label>

          <label class="field">پلن
            <select name="plan_id" id="cPlan" required>
              <?php foreach ($plans as $p): ?>
                <option value="<?= (int)$p['id'] ?>" data-allow-images="<?= (int)$p['allow_images'] ?>">
                  <?= htmlspecialchars($p['name']) ?><?= $p['allow_images'] ? ' (تصاویر)' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <label class="field">مدت اشتراک (روز)
            <input type="number" name="plan_duration_days" id="cDuration" value="30" min="1" max="3650">
          </label>

          <label class="field" id="fldAdminUser">نام کاربری ادمین
            <input type="text" name="admin_username" id="cAdminUser" required minlength="3" autocomplete="off">
            <span class="field-msg" id="msgAdminUser">حداقل ۳ کاراکتر، فقط انگلیسی/عدد/خط تیره</span>
          </label>

          <label class="field" id="fldAdminPass">رمز عبور ادمین (حداقل ۶ کاراکتر)
            <div class="pw-wrap">
              <input type="password" name="admin_password" id="cAdminPass" required minlength="6">
              <button type="button" class="pw-toggle" id="togglePass" aria-label="نمایش رمز">
                <svg id="eyeOpen" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg id="eyeClosed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
              </button>
            </div>
            <span class="field-msg" id="msgAdminPass"></span>
          </label>
        </div>

        <h2 style="margin-top:20px">اطلاعات تماس اولیه</h2>
        <div class="create-grid">
          <label class="field">آدرس
            <input type="text" name="contact_address" id="cAddress" placeholder="تهران، خیابان ولیعصر">
          </label>
          <label class="field">شماره تماس
            <input type="text" name="contact_phone" id="cPhone" dir="ltr" placeholder="021-12345678">
          </label>
          <label class="field">اینستاگرام
            <input type="text" name="contact_instagram" id="cInstagram" dir="ltr" placeholder="@cafe.luce">
          </label>
          <label class="field">لینک نقشه (اختیاری)
            <input type="url" name="contact_location_url" id="cLocation" dir="ltr" placeholder="https://maps.google.com/...">
          </label>
          <label class="field">موبایل مالک (اختیاری)
            <input type="text" name="owner_phone" id="cOwnerPhone" dir="ltr" placeholder="09121234567">
          </label>
          <label class="field">یادداشت داخلی (اختیاری)
            <input type="text" name="internal_note" id="cNote" placeholder="یادداشت پشتیبانی">
          </label>
        </div>

        <h2 style="margin-top:20px">قالب منو</h2>
        <div class="create-grid">
          <label class="field">انتخاب قالب
            <select name="theme" id="cTheme" required>
              <?php foreach ($themesData as $t): ?>
                <option value="<?= htmlspecialchars($t['code']) ?>" data-caps='<?= htmlspecialchars(json_encode($t['capabilities']), ENT_QUOTES) ?>' data-colors='<?= htmlspecialchars(json_encode($t['colors']), ENT_QUOTES) ?>'>
                  <?= htmlspecialchars($t['name']) ?> (<?= htmlspecialchars($t['code']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="full"><div class="theme-caps" id="themeCaps"></div></div>
          <label class="field full">لوگو (اختیاری)
            <input type="file" name="logo" id="cLogo" accept="image/*">
          </label>
        </div>

        <details class="color-details">
          <summary>سفارشی‌سازی رنگ‌ها (اختیاری)</summary>
          <div class="color-grid">
            <label class="field">رنگ اصلی (Ink) HEX
              <input type="text" name="color_ink" id="cColorInk" dir="ltr" placeholder="#1F1B16">
            </label>
            <label class="field">رنگ دوم (Amber) HEX
              <input type="text" name="color_amber" id="cColorAmber" dir="ltr" placeholder="#B7791F">
            </label>
            <label class="field">رنگ سوم (Sand) HEX
              <input type="text" name="color_sand" id="cColorSand" dir="ltr" placeholder="#CFAC7F">
            </label>
            <label class="field">رنگ چهارم (Cream) HEX
              <input type="text" name="color_cream" id="cColorCream" dir="ltr" placeholder="#F0DFC1">
            </label>
          </div>
          <p class="form-hint" style="margin-top:6px">اگر خالی بمانند، رنگ‌های پیش‌فرض قالب استفاده می‌شود.</p>
        </details>

        <div class="form-actions" style="margin-top:18px">
          <button type="submit" class="btn btn-primary" id="btnCreate">ساخت کلاینت</button>
        </div>
      </div>

      <aside class="preview-card">
        <div class="preview-title">پیش‌نمایش زنده قالب</div>
        <iframe id="previewFrame" src="" title="پیش‌نمایش"></iframe>
      </aside>
    </div>
  </form>
</main>

<?php render_superadmin_footer(); ?>

<script>
(function(){
  const themeSel = document.getElementById('cTheme');
  const capsBox = document.getElementById('themeCaps');
  const slugInput = document.getElementById('cSlug');
  const preview = document.getElementById('previewFrame');
  const planSel = document.getElementById('cPlan');
  const adminUser = document.getElementById('cAdminUser');
  const adminPass = document.getElementById('cAdminPass');
  const msgAdminUser = document.getElementById('msgAdminUser');
  const fldAdminUser = document.getElementById('fldAdminUser');
  const fldAdminPass = document.getElementById('fldAdminPass');
  const msgAdminPass = document.getElementById('msgAdminPass');
  const togglePass = document.getElementById('togglePass');

  // ۱) نمایش/مخفی کردن رمز
  togglePass.addEventListener('click', function(){
    const open = document.getElementById('eyeOpen');
    const closed = document.getElementById('eyeClosed');
    if (adminPass.type === 'password') {
      adminPass.type = 'text';
      if (open) open.style.display = 'none';
      if (closed) closed.style.display = '';
    } else {
      adminPass.type = 'password';
      if (open) open.style.display = '';
      if (closed) closed.style.display = 'none';
    }
  });

  // ۲) اعتبارسنجی زنده نام کاربری ادمین + یکتایی از طریق API
  let userCheckTimer = null;
  let usernameAvailable = false;
  adminUser.addEventListener('input', function(){
    const val = this.value.trim();
    clearTimeout(userCheckTimer);
    usernameAvailable = false;
    if (!/^[a-zA-Z0-9_.-]{3,}$/.test(val)) {
      fldAdminUser.classList.remove('is-valid');
      fldAdminUser.classList.add('is-invalid');
      msgAdminUser.className = 'field-msg err';
      msgAdminUser.textContent = 'حداقل ۳ کاراکتر، فقط انگلیسی/عدد/_ . -';
      return;
    }
    msgAdminUser.className = 'field-msg';
    msgAdminUser.textContent = 'در حال بررسی یکتایی...';
    userCheckTimer = setTimeout(async function(){
      try {
        const res = await fetch('../superadmin/api/check-username.php?username=' + encodeURIComponent(val));
        const data = await res.json();
        if (data && data.available) {
          usernameAvailable = true;
          fldAdminUser.classList.remove('is-invalid');
          fldAdminUser.classList.add('is-valid');
          msgAdminUser.className = 'field-msg ok';
          msgAdminUser.textContent = '✓ این نام کاربری آزاد است';
        } else {
          fldAdminUser.classList.remove('is-valid');
          fldAdminUser.classList.add('is-invalid');
          msgAdminUser.className = 'field-msg err';
          msgAdminUser.textContent = 'این نام کاربری قبلاً استفاده شده است';
        }
      } catch(e) {
        msgAdminUser.className = 'field-msg err';
        msgAdminUser.textContent = 'خطا در بررسی یکتایی';
      }
    }, 400);
  });

  // ۳) اعتبارسنجی زنده رمز
  adminPass.addEventListener('input', function(){
    const val = this.value;
    if (val.length >= 6) {
      fldAdminPass.classList.remove('is-invalid');
      fldAdminPass.classList.add('is-valid');
      msgAdminPass.className = 'field-msg ok';
      msgAdminPass.textContent = '✓ رمز مناسب است';
    } else {
      fldAdminPass.classList.remove('is-valid');
      fldAdminPass.classList.add('is-invalid');
      msgAdminPass.className = 'field-msg err';
      msgAdminPass.textContent = 'رمز باید حداقل ۶ کاراکتر باشد';
    }
  });

  // ۴) قابلیت‌های قالب
  function renderCaps(){
    const opt = themeSel.selectedOptions[0];
    if (!opt) return;
    let caps = {}; try { caps = JSON.parse(opt.dataset.caps || '{}'); } catch(e){}
    const items = [['logo','لوگو'],['category_images','تصویر دسته'],['item_images','تصویر محصول'],['dark_mode','دارک مود']];
    capsBox.innerHTML = items.map(([k,l]) => '<span class="badge ' + (caps[k] ? 'badge-ok' : 'badge-off') + '">' + l + (caps[k] ? ' ✓' : ' ✗') + '</span>').join(' ');
    let colors = {}; try { colors = JSON.parse(opt.dataset.colors || '{}'); } catch(e){}
    document.getElementById('cColorInk').placeholder = colors.ink || '#1F1B16';
    document.getElementById('cColorAmber').placeholder = colors.amber || colors.accent || '#B7791F';
    document.getElementById('cColorSand').placeholder = colors.sand || '#CFAC7F';
    document.getElementById('cColorCream').placeholder = colors.cream || colors.bg || '#F0DFC1';
  }

  // ۵) پیش‌نمایش زنده
  function updatePreview(){
    const slug = slugInput.value.trim();
    if (!slug) { preview.src = 'about:blank'; return; }
    const theme = themeSel.value;
    const name = document.getElementById('cName').value.trim();
    const tagline = document.getElementById('cName').value.trim();
    const address = document.getElementById('cAddress').value.trim();
    const phone = document.getElementById('cPhone').value.trim();
    const instagram = document.getElementById('cInstagram').value.trim();
    const qs = new URLSearchParams({ theme, name, tagline, address, phone, instagram }).toString();
    preview.src = '../superadmin/preview-theme.php?' + qs + '&t=' + Date.now();
  }

  themeSel.addEventListener('change', function(){ renderCaps(); updatePreview(); });
  ['cName','cAddress','cPhone','cInstagram'].forEach(function(id){ var el=document.getElementById(id); if(el) el.addEventListener('input', updatePreview); });
  renderCaps();
  updatePreview();

  // ۶) جلوگیری از ارسال در صورت نام کاربری نامعتبر
  document.getElementById('clientCreateForm').addEventListener('submit', function(e){
    if (!usernameAvailable) {
      e.preventDefault();
      alert('نام کاربری ادمین باید معتبر و یکتا باشد.');
      adminUser.focus();
      return;
    }
    const planOpt = planSel.selectedOptions[0];
    const themeOpt = themeSel.selectedOptions[0];
    const allowImages = planOpt && planOpt.dataset.allowImages === '1';
    let caps = {}; try { caps = JSON.parse(themeOpt.dataset.caps || '{}'); } catch(err){}
    if (caps.item_images && !allowImages) {
      if (!confirm('قالب تصویر محصول دارد ولی پلن فعلی اجازه تصویر نمی‌دهد. ادامه می‌دهید؟')) {
        e.preventDefault();
      }
    }
  });
})();
</script>
</body>
</html>