<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/plan.php';
require_once __DIR__ . '/includes/theme.php';
require_once __DIR__ . '/includes/layout.php';

// ===== حالت preview (برای superadmin) =====
$IS_PREVIEW = (($_GET['preview'] ?? '') === '1');
$previewClientId = (int)($_GET['id'] ?? 0);

if ($IS_PREVIEW && $previewClientId > 0) {
    require_once __DIR__ . '/../superadmin/includes/auth.php';
    require_platform_admin();

    $pdo = getDB();
    $theme = $_GET['theme'] ?? 'default';

    $st = $pdo->prepare("SELECT id, slug, name, theme FROM clients WHERE id = ?");
    $st->execute([$previewClientId]);
    $clientRow = $st->fetch();

    if (!$clientRow) {
        http_response_code(404);
        echo 'Client not found';
        exit;
    }

    $user = [
        'id' => 0,
        'client_id' => $previewClientId,
        'username' => 'superadmin',
        'role' => 'admin',
        'slug' => $clientRow['slug'],
        'plan' => 'vip',
        'theme' => $theme,
        'client_name' => $clientRow['name'],
        'client_logo' => null,
    ];
    $plan = plan_row($pdo, 'vip');
    $slug = $clientRow['slug'];
} else {
    $user = require_login();
    $pdo = getDB();
    $plan = plan_row($pdo, $user['plan']);

    $slug = '';
    if (!empty($user['client_id'])) {
        $st = $pdo->prepare("SELECT slug FROM clients WHERE id = ?");
        $st->execute([$user['client_id']]);
        $slug = (string)$st->fetchColumn();
    }
    if ($slug === '') {
        $slug = $user['slug'] ?? '';
    }

    $theme = $user['theme'] ?? 'default';
}

// ===== مسیرها =====
$adminBase  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$publicBase = dirname($adminBase);

// ===== تشخیص خودکار http/https (شامل X-Forwarded-Proto برای آروان) =====
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https')
    || (($_SERVER['SERVER_PORT'] ?? '') == '443');
$scheme = $isHttps ? 'https' : 'http';

// ===== تشخیص خودکار http/https =====
$menuUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $publicBase . '/clients/' . rawurlencode($slug) . '/menu.html';

// ===== قابلیت‌ها =====
$canProductImage = can_images($plan) && theme_supports_item_images($theme);
$canCategoryImage = theme_supports_category_images($theme);
$canLogo = theme_supports_logo($theme);
$canAddCategory = true;
$canAddItem = true;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ویرایش منو | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
  .editor-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
  .editor-panel h3 { margin-top: 0; }
  .editor-panel .form-group { margin-bottom: 10px; }
  .editor-panel .btn { margin-top: 4px; }
  .editor-panel hr { border: 0; border-top: 1px solid var(--border, #e5e5ea); margin: 16px 0; }
  .editor-panel input[type="file"] { font-size: 0.8rem; }
  .editor-panel select { width: 100%; padding: 8px; border-radius: 8px; border: 1px solid var(--border, #e5e5ea); background: #fff; font-family: inherit; }
  .editor-panel .small-note { font-size: 0.72rem; color: #6e6e73; margin-top: 4px; }
</style>
</head>
<body class="admin-body">
<?php if (!$IS_PREVIEW) render_admin_header($user, 'menu'); ?>

<main class="container admin-main">
  <div class="menu-header">
    <h1>ویرایش منو</h1>
    <?php if ($menuUrl): ?>
      <a href="<?= htmlspecialchars($menuUrl) ?>" target="_blank" class="btn btn-secondary btn-small">مشاهده در تب جدید</a>
    <?php endif; ?>
  </div>

  <?php if (!$menuUrl): ?>
    <div style="padding:2rem;background:#fff;border-radius:12px;text-align:center;">
      <p>فایل منوی کلاینت پیدا نشد.</p>
    </div>
  <?php else: ?>
  <div class="editor-layout">
    <div class="editor-frame-wrap">
      <iframe id="menuFrame" src="<?= htmlspecialchars($menuUrl) ?>"></iframe>
    </div>

    <div class="editor-panel">
      <h3>ویرایش بخش</h3>
      <p class="muted">روی هر بخش منو کلیک کنید تا ویرایش شود.</p>

      <div id="editForm" style="display:none;">
        <div class="form-group">
          <label>بخش انتخاب‌شده</label>
          <input type="text" id="editField" disabled>
        </div>
        <div class="form-group">
          <label>مقدار جدید</label>
          <input type="text" id="editValue">
        </div>
        <button id="btnSave" class="btn btn-primary">ذخیره تغییر</button>
        <button id="btnCancel" class="btn btn-secondary" style="margin-top:8px;">انصراف</button>
      </div>

      <div id="editItemForm" style="display:none;">
        <div class="form-group">
          <label>نام محصول</label>
          <input type="text" id="itemName">
        </div>
        <div class="form-group">
          <label>قیمت</label>
          <input type="text" id="itemPrice" inputmode="numeric" dir="ltr" placeholder="مثلاً ۱۲۰,۰۰۰">
        </div>
        <div class="form-group">
          <label>توضیح</label>
          <input type="text" id="itemDesc">
        </div>
        <div class="form-group">
          <label>برچسب</label>
          <input type="text" id="itemBadge">
        </div>
        <button id="btnSaveItem" class="btn btn-primary">ذخیره محصول</button>
        <button id="btnCancelItem" class="btn btn-secondary" style="margin-top:8px;">انصراف</button>
      </div>

      <div id="editCategoryForm" style="display:none;">
        <div class="form-group">
          <label>عنوان دسته</label>
          <input type="text" id="catTitle">
        </div>
        <div class="form-group">
          <label>زیرعنوان</label>
          <input type="text" id="catSubtitle">
        </div>
        <button id="btnSaveCategory" class="btn btn-primary">ذخیره دسته</button>
        <button id="btnCancelCategory" class="btn btn-secondary" style="margin-top:8px;">انصراف</button>
      </div>

      <div id="editHint" class="muted">هیچ بخشی انتخاب نشده.</div>

      <div class="editor-actions">
        <button id="btnAddCategory" class="btn btn-primary btn-small">افزودن دسته</button>
        <button id="btnAddItem" class="btn btn-primary btn-small">افزودن محصول</button>
      </div>
    </div>
  </div>
  <?php endif; ?>
</main>

<?php render_admin_footer(); ?>

<?php if ($menuUrl): ?>
<script>
(function () {
  const iframe = document.getElementById('menuFrame');
  const editForm = document.getElementById('editForm');
  const editField = document.getElementById('editField');
  const editValue = document.getElementById('editValue');
  const editHint = document.getElementById('editHint');
  const btnSave = document.getElementById('btnSave');
  const btnCancel = document.getElementById('btnCancel');
  let currentEditId = null;

  window.__IS_PREVIEW__ = <?= $IS_PREVIEW ? 'true' : 'false' ?>;
  window.__PREVIEW_CLIENT_ID__ = <?= (int)$previewClientId ?>;
  window.__PREVIEW_THEME__ = <?= json_encode($theme) ?>;

  window.addEventListener('message', function (e) {
    if (!e.data || !e.data.type) return;

    if (e.data.type === 'edit-item') {
      document.getElementById('itemName').value = e.data.item.name || '';
      document.getElementById('itemPrice').value = e.data.item.price || '';
      document.getElementById('itemDesc').value = e.data.item.desc || '';
      document.getElementById('itemBadge').value = e.data.item.badge || '';
      window.__currentItemCtx = { catIndex: e.data.categoryIndex, itemIndex: e.data.itemIndex };
      document.getElementById('editItemForm').style.display = 'block';
      editForm.style.display = 'none';
      document.getElementById('editCategoryForm').style.display = 'none';
      editHint.style.display = 'none';
      return;
    }

    if (e.data.type === 'edit-category') {
      document.getElementById('catTitle').value = e.data.category.title || '';
      document.getElementById('catSubtitle').value = e.data.category.subtitle || '';
      window.__currentCategoryCtx = { catIndex: e.data.categoryIndex };
      document.getElementById('editCategoryForm').style.display = 'block';
      editForm.style.display = 'none';
      document.getElementById('editItemForm').style.display = 'none';
      editHint.style.display = 'none';
      return;
    }

    if (e.data.type === 'edit-field') {
      currentEditId = e.data.editId;
      editField.value = e.data.editId;
      editValue.value = e.data.text;
      editForm.style.display = 'block';
      editHint.style.display = 'none';
      document.getElementById('editItemForm').style.display = 'none';
      document.getElementById('editCategoryForm').style.display = 'none';
      return;
    }
  });

  btnSave.addEventListener('click', async function () {
    if (!currentEditId) return;
    const newText = editValue.value.trim();
    if (!newText) { alert('مقدار نمی‌تواند خالی باشد.'); return; }
    try {
      const res = await fetch('api/visual-edit.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'edit', editId: currentEditId, text: newText })
      });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'خطا'); return; }
      iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
      editForm.style.display = 'none';
      editHint.style.display = 'block';
      currentEditId = null;
    } catch (err) { console.error(err); alert('خطا در ارتباط با سرور'); }
  });

  btnCancel.addEventListener('click', function () {
    editForm.style.display = 'none';
    editHint.style.display = 'block';
    currentEditId = null;
  });

  document.getElementById('btnSaveItem').addEventListener('click', async function () {
    if (!window.__currentItemCtx) return;
    const ctx = window.__currentItemCtx;
    const fields = [
      ['name', document.getElementById('itemName').value.trim()],
      ['price', document.getElementById('itemPrice').value.trim()],
      ['desc', document.getElementById('itemDesc').value.trim()],
      ['badge', document.getElementById('itemBadge').value.trim()]
    ];
    try {
      for (let i = 0; i < fields.length; i++) {
        const editId = 'categories.' + ctx.catIndex + '.items.' + ctx.itemIndex + '.' + fields[i][0];
        await fetch('api/visual-edit.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'edit', editId: editId, text: fields[i][1] })
        });
      }
      iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
      document.getElementById('editItemForm').style.display = 'none';
      window.__currentItemCtx = null;
    } catch (err) { console.error(err); alert('خطا در ذخیره محصول'); }
  });

  document.getElementById('btnCancelItem').addEventListener('click', function () {
    document.getElementById('editItemForm').style.display = 'none';
    window.__currentItemCtx = null;
  });

  document.getElementById('btnSaveCategory').addEventListener('click', async function () {
    if (!window.__currentCategoryCtx) return;
    const ctx = window.__currentCategoryCtx;
    const fields = [
      ['title', document.getElementById('catTitle').value.trim()],
      ['subtitle', document.getElementById('catSubtitle').value.trim()]
    ];
    try {
      for (let i = 0; i < fields.length; i++) {
        const editId = 'categories.' + ctx.catIndex + '.' + fields[i][0];
        await fetch('api/visual-edit.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'edit', editId: editId, text: fields[i][1] })
        });
      }
      iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
      document.getElementById('editCategoryForm').style.display = 'none';
      window.__currentCategoryCtx = null;
    } catch (err) { console.error(err); alert('خطا در ذخیره دسته'); }
  });

  document.getElementById('btnCancelCategory').addEventListener('click', function () {
    document.getElementById('editCategoryForm').style.display = 'none';
    window.__currentCategoryCtx = null;
  });
})();
</script>
<?php endif; ?>
</body>
</html>