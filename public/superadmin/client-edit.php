<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../includes/menu-sync.php';
require_platform_admin();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$clients = $pdo->query("SELECT id, slug, name FROM clients ORDER BY id DESC")->fetchAll();
$plans = $pdo->query("SELECT id, name FROM plans ORDER BY price_monthly")->fetchAll();
$themes = $pdo->query("SELECT code, name FROM themes WHERE is_active = 1 ORDER BY sort_order, id")->fetchAll();

$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    $name = trim((string)($_POST['name'] ?? ''));
    $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
    $planId = (int)($_POST['plan_id'] ?? 0);
    $duration = max(1, (int)($_POST['plan_duration_days'] ?? 30));
    $theme = preg_replace('/[^a-z0-9_\-]/', '', (string)($_POST['theme'] ?? ''));
    $status = ($_POST['status'] ?? 'active') === 'active' ? 'active' : 'inactive';

    $contact = [
        'address' => trim((string)($_POST['contact_address'] ?? '')),
        'phone' => trim((string)($_POST['contact_phone'] ?? '')),
        'instagram' => trim((string)($_POST['contact_instagram'] ?? '')),
        'location_url' => trim((string)($_POST['contact_location_url'] ?? '')),
    ];

    if ($name === '') $errors[] = 'نام کلاینت الزامی است.';
    if (!preg_match('/^[a-z0-9\-]{3,}$/', $slug)) $errors[] = 'اسلاگ معتبر نیست.';
    if ($planId <= 0) $errors[] = 'پلن انتخاب نشده است.';
    if ($theme === '' || !is_dir(__DIR__ . '/../themes/' . $theme)) $errors[] = 'قالب معتبر نیست.';

    $stSlug = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE slug = ? AND id <> ?");
    $stSlug->execute([$slug, $id]);
    if ((int)$stSlug->fetchColumn() > 0) $errors[] = 'این اسلاگ قبلاً ثبت شده است.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stOld = $pdo->prepare("SELECT slug, theme FROM clients WHERE id=?");
            $stOld->execute([$id]);
            $old = $stOld->fetch();
            $oldSlug = $old['slug'];
            $oldTheme = $old['theme'];

            $pdo->prepare("UPDATE clients SET name=?, slug=?, plan_id=?, plan_duration_days=?, theme=?, status=? WHERE id=?")
                ->execute([$name, $slug, $planId, $duration, $theme, $status, $id]);

            $oldDir = __DIR__ . '/../clients/' . $oldSlug;
            $newDir = __DIR__ . '/../clients/' . $slug;

            if ($oldSlug !== $slug && is_dir($oldDir) && !is_dir($newDir)) {
                rename($oldDir, $newDir);
            }
            if (!is_dir($newDir)) mkdir($newDir, 0777, true);

            // کپی فایل‌های قالب جدید در صورت تغییر theme
            if ($oldTheme !== $theme) {
                $themeDir = __DIR__ . '/../themes/' . $theme;
                if (is_file($themeDir . '/menu.html')) copy($themeDir . '/menu.html', $newDir . '/menu.html');
                if (is_file($themeDir . '/theme.css')) copy($themeDir . '/theme.css', $newDir . '/theme.css');
            }

            // menu.json موجود
            $menuPath = $newDir . '/menu.json';
            $menu = is_file($menuPath) ? (json_decode(file_get_contents($menuPath), true) ?: []) : [];
            $menu['brand'] = $menu['brand'] ?? ['title'=>$name,'tagline'=>$name,'logo'=>'logo.webp','hero_image'=>''];
            if (empty($menu['brand']['title'])) $menu['brand']['title'] = $name;
            $menu['contact'] = array_merge($menu['contact'] ?? [], $contact);

            // آپلود لوگو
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
                        $w=imagesx($src); $h=imagesy($src);
                        $nw=400; $nh=(int)round($h*400/$w);
                        $dst=imagecreatetruecolor($nw,$nh);
                        imagealphablending($dst,false); imagesavealpha($dst,true);
                        imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h);
                        imagewebp($dst, $newDir.'/logo.webp', 80);
                        imagedestroy($src); imagedestroy($dst);
                        $menu['brand']['logo'] = 'logo.webp';
                        $pdo->prepare("UPDATE clients SET logo = ? WHERE id = ?")->execute(['logo.webp', $id]);
                    }
                }
            }

            // آپلود بنر
            if (!empty($_FILES['hero_image']['tmp_name']) && is_uploaded_file($_FILES['hero_image']['tmp_name'])) {
                $info = @getimagesize($_FILES['hero_image']['tmp_name']);
                if ($info) {
                    $src = null;
                    switch ($info['mime']) {
                        case 'image/jpeg': $src = imagecreatefromjpeg($_FILES['hero_image']['tmp_name']); break;
                        case 'image/png':  $src = imagecreatefrompng($_FILES['hero_image']['tmp_name']); break;
                        case 'image/webp': $src = imagecreatefromwebp($_FILES['hero_image']['tmp_name']); break;
                    }
                    if ($src) {
                        $w=imagesx($src); $h=imagesy($src);
                        $nw=1600; $nh=(int)round($h*1600/$w);
                        $dst=imagecreatetruecolor($nw,$nh);
                        imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h);
                        imagewebp($dst, $newDir.'/hero.webp', 80);
                        imagedestroy($src); imagedestroy($dst);
                        $menu['brand']['hero_image'] = 'hero.webp';
                    }
                }
            }

            file_put_contents($menuPath, json_encode($menu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

            // preserveHero: حفظ hero_image و logo و contact بعد از sync
            $menuAfter = is_file($menuPath) ? (json_decode(file_get_contents($menuPath), true) ?: []) : [];
            $menuAfter['brand'] = $menuAfter['brand'] ?? [];
            if (!empty($menu['brand']['hero_image'])) $menuAfter['brand']['hero_image'] = $menu['brand']['hero_image'];
            if (!empty($menu['brand']['logo']))       $menuAfter['brand']['logo'] = $menu['brand']['logo'];
            if (!empty($menu['contact']))            $menuAfter['contact'] = array_merge($menuAfter['contact'] ?? [], $menu['contact']);
            file_put_contents($menuPath, json_encode($menuAfter, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
            sync_menu_json($pdo, $id);
            $menuFinal = is_file($menuPath) ? (json_decode(file_get_contents($menuPath), true) ?: []) : [];
            $menuFinal['brand'] = $menuFinal['brand'] ?? [];
            if (!empty($menu['brand']['hero_image'])) $menuFinal['brand']['hero_image'] = $menu['brand']['hero_image'];
            if (!empty($menu['brand']['logo']))       $menuFinal['brand']['logo'] = $menu['brand']['logo'];
            if (!empty($menu['contact']))            $menuFinal['contact'] = array_merge($menuFinal['contact'] ?? [], $menu['contact']);
            file_put_contents($menuPath, json_encode($menuFinal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

            $pdo->commit();
            header('Location: client-edit.php?id=' . $id . '&saved=1');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'خطا در ذخیره: ' . $e->getMessage();
        }
    }
}

$selected = null;
$contact = ['address'=>'','phone'=>'','instagram'=>'','location_url'=>''];
if ($id > 0) {
    $st = $pdo->prepare("SELECT c.*, p.name AS plan_name FROM clients c LEFT JOIN plans p ON p.id=c.plan_id WHERE c.id=?");
    $st->execute([$id]);
    $selected = $st->fetch();
    if ($selected) {
        $menuPath = __DIR__ . '/../clients/' . $selected['slug'] . '/menu.json';
        if (is_file($menuPath)) {
            $m = json_decode(file_get_contents($menuPath), true);
            if (is_array($m['contact'] ?? null)) $contact = array_merge($contact, $m['contact']);
        }
    }
}
$saved = isset($_GET['saved']);
$previewUrl = '';
if ($selected) {
    $previewUrl = '../clients/' . rawurlencode($selected['slug']) . '/menu.html?t=' . time();
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ویرایش کلاینت | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
.edit-wrap{display:grid;grid-template-columns:1fr 420px;gap:20px;align-items:start}
.edit-card{background:var(--surface);border:1px solid var(--border-soft);border-radius:20px;box-shadow:var(--shadow-md);padding:22px}
.edit-card h2{margin:0 0 14px;font-size:1.05rem;font-weight:800;border-bottom:1px solid var(--border-soft);padding-bottom:10px}
.edit-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}
.edit-grid .full{grid-column:1/-1}
.edit-card label{display:flex;flex-direction:column;gap:6px;font-size:.78rem;font-weight:700;color:var(--muted)}
.edit-card input,.edit-card select{padding:10px 12px;border:1px solid var(--border);border-radius:12px;font-family:inherit;font-size:.88rem;background:var(--surface);color:var(--text)}
.edit-card input:focus,.edit-card select:focus{outline:none;border-color:var(--accent);box-shadow:var(--shadow-focus)}
.edit-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:18px}
.preview-card{background:var(--surface);border:1px solid var(--border-soft);border-radius:20px;box-shadow:var(--shadow-md);padding:12px;position:sticky;top:80px}
.preview-card iframe{width:100%;height:640px;border:1px solid var(--border);border-radius:14px;background:#fff}
@media (max-width:900px){.edit-wrap{grid-template-columns:1fr}.preview-card{position:static}}
</style>
</head>
<body class="admin-body">
<?php render_superadmin_header('clients'); ?>
<main class="container admin-main">
  <div class="menu-header"><h1>ویرایش کلاینت</h1></div>

  <?php if ($saved): ?><div class="alert alert-success">اطلاعات کلاینت ذخیره شد.</div><?php endif; ?>
  <?php if ($errors): ?><div class="alert alert-error"><?= htmlspecialchars(implode(' | ', $errors)) ?></div><?php endif; ?>

  <div class="edit-card" style="margin-bottom:16px">
    <form method="get" class="edit-grid">
      <label class="full">انتخاب کلاینت
        <select name="id" onchange="this.form.submit()">
          <option value="0">— انتخاب کنید —</option>
          <?php foreach ($clients as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $id === (int)$c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['slug']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    </form>
  </div>

  <?php if ($selected): ?>
  <div class="edit-wrap">
    <form method="post" action="client-edit.php?id=<?= (int)$selected['id'] ?>" enctype="multipart/form-data">
      <div class="edit-card" style="margin-bottom:16px">
        <h2>اطلاعات اصلی</h2>
        <div class="edit-grid">
          <label>نام کلاینت <input type="text" name="name" value="<?= htmlspecialchars($selected['name']) ?>" required></label>
          <label>اسلاگ <input type="text" name="slug" value="<?= htmlspecialchars($selected['slug']) ?>" required></label>
          <label>پلن
            <select name="plan_id">
              <?php foreach ($plans as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= (int)$selected['plan_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>مدت اشتراک (روز) <input type="number" name="plan_duration_days" value="<?= (int)($selected['plan_duration_days'] ?? 30) ?>" min="1"></label>
          <label>قالب
            <select name="theme">
              <?php foreach ($themes as $t): ?>
                <option value="<?= htmlspecialchars($t['code']) ?>" <?= $selected['theme'] === $t['code'] ? 'selected' : '' ?>><?= htmlspecialchars($t['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>وضعیت
            <select name="status">
              <option value="active" <?= $selected['status']==='active'?'selected':'' ?>>فعال</option>
              <option value="inactive" <?= $selected['status']!=='active'?'selected':'' ?>>غیرفعال</option>
            </select>
          </label>
        </div>
      </div>

      <div class="edit-card" style="margin-bottom:16px">
        <h2>اطلاعات تماس</h2>
        <div class="edit-grid">
          <label class="full">آدرس <input type="text" name="contact_address" value="<?= htmlspecialchars($contact['address']) ?>"></label>
          <label>تلفن <input type="text" name="contact_phone" dir="ltr" value="<?= htmlspecialchars($contact['phone']) ?>"></label>
          <label>اینستاگرام <input type="text" name="contact_instagram" dir="ltr" value="<?= htmlspecialchars($contact['instagram']) ?>"></label>
          <label class="full">لینک نقشه <input type="url" name="contact_location_url" dir="ltr" value="<?= htmlspecialchars($contact['location_url']) ?>"></label>
          <label class="full">تغییر بنر هیرو (اختیاری) <input type="file" name="hero_image" accept="image/*"></label>
          <label class="full">تغییر لوگو (اختیاری) <input type="file" name="logo" accept="image/*"></label>
        </div>
      </div>

      <div class="edit-actions">
        <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
        <a href="clients.php" class="btn btn-secondary">بازگشت به لیست</a>
      </div>
    </form>

    <aside class="preview-card">
      <h3>پیش‌نمایش منو</h3>
      <iframe id="previewFrame" src="<?= htmlspecialchars($previewUrl) ?>"></iframe>
    </aside>
  </div>
  <?php endif; ?>
</main>
<?php render_superadmin_footer(); ?>
</body>
</html>