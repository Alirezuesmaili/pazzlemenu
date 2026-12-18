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
          <input type="text" id="itemPrice" inputmode="numeric" pattern="[0-9]*" dir="ltr" placeholder="مثلاً 120000">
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
        <button id="btnDeleteItem" class="btn btn-danger" style="background:#ff3b30;color:#fff;margin-top:8px;">حذف محصول</button>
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
        <button id="btnDeleteCategory" class="btn btn-danger" style="background:#ff3b30;color:#fff;margin-top:8px;">حذف دسته</button>
        <button id="btnCancelCategory" class="btn btn-secondary" style="margin-top:8px;">انصراف</button>
      </div>

      <div id="editHint" class="muted">هیچ بخشی انتخاب نشده.</div>

      <div class="editor-actions">
        <button id="btnAddCategory" class="btn btn-primary btn-small">افزودن دسته</button>
        <button id="btnAddItem" class="btn btn-primary btn-small">افزودن محصول</button>
      </div>
      <!-- فرم افزودن دسته -->
      <div id="addCategoryForm" style="display:none;">
        <div class="form-group">
          <label>عنوان دسته جدید</label>
          <input type="text" id="newCatTitle" placeholder="مثلاً نوشیدنی‌های گرم">
        </div>
        <div class="form-group">
          <label>زیرعنوان (اختیاری)</label>
          <input type="text" id="newCatSubtitle" placeholder="مثلاً Hot Drinks">
        </div>
        <button id="btnConfirmAddCategory" class="btn btn-primary btn-small">ذخیره دسته</button>
        <button id="btnCancelAddCategory" class="btn btn-secondary btn-small">انصراف</button>
      </div>

      <!-- فرم افزودن محصول -->
      <div id="logoSection" style="display:none;margin-top:16px;">
        <h3>تغییر لوگو</h3>
        <div class="form-group">
          <label>فایل لوگو</label>
          <input type="file" id="logoFile" accept="image/*">
        </div>
        <button id="btnUploadLogo" class="btn btn-primary btn-small">آپلود لوگو</button>
      </div>
      <div id="addItemForm" style="display:none;">
        <div class="form-group">
          <label>نام محصول جدید</label>
          <input type="text" id="newItemName" placeholder="مثلاً اسپرسو تک">
        </div>
        <div class="form-group">
          <label>قیمت</label>
          <input type="text" id="newItemPrice" inputmode="numeric" pattern="[0-9]*" dir="ltr" placeholder="مثلاً 120000">
        </div>
        <div class="form-group">
          <label>توضیح (اختیاری)</label>
          <input type="text" id="newItemDesc">
        </div>
        <div class="form-group">
          <label>برچسب (اختیاری)</label>
          <input type="text" id="newItemBadge" placeholder="مثلاً پرفروش">
        </div>
        <div class="form-group">
          <label>دسته</label>
          <select id="newItemCategory"></select>
        </div>
        <button id="btnConfirmAddItem" class="btn btn-primary btn-small">ذخیره محصول</button>
        <button id="btnCancelAddItem" class="btn btn-secondary btn-small">انصراف</button>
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




  // ===== فرم افزودن دسته =====
  document.getElementById('btnAddCategory').addEventListener('click', function () {
    document.getElementById('addCategoryForm').style.display = 'block';
    document.getElementById('addItemForm').style.display = 'none';
    editForm.style.display = 'none';
    document.getElementById('editItemForm').style.display = 'none';
    document.getElementById('editCategoryForm').style.display = 'none';
    editHint.style.display = 'none';
  });

  document.getElementById('btnCancelAddCategory').addEventListener('click', function () {
    document.getElementById('addCategoryForm').style.display = 'none';
  });

  document.getElementById('btnConfirmAddCategory').addEventListener('click', async function () {
    const title = document.getElementById('newCatTitle').value.trim();
    const subtitle = document.getElementById('newCatSubtitle').value.trim();
    if (!title) { alert('عنوان نمی‌تواند خالی باشد.'); return; }
    try {
      const res = await fetch('api/visual-edit.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add-category', title: title, subtitle: subtitle })
      });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'خطا'); return; }
      document.getElementById('addCategoryForm').style.display = 'none';
      document.getElementById('newCatTitle').value = '';
      document.getElementById('newCatSubtitle').value = '';
      iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
    } catch (err) { console.error(err); alert('خطا در افزودن دسته'); }
  });

  // ===== فرم افزودن محصول =====
  document.getElementById('btnAddItem').addEventListener('click', function () {
    document.getElementById('addItemForm').style.display = 'block';
    document.getElementById('addCategoryForm').style.display = 'none';
    editForm.style.display = 'none';
    document.getElementById('editItemForm').style.display = 'none';
    document.getElementById('editCategoryForm').style.display = 'none';
    editHint.style.display = 'none';

    // پر کردن select دسته‌ها
    const sel = document.getElementById('newItemCategory');
    sel.innerHTML = '';
    try {
      const jsonUrl = iframe.src.split("?")[0].replace(/menu\.html$/, 'menu.json');
      fetch(jsonUrl + '?t=' + Date.now())
        .then(r => r.json())
        .then(data => {
          (data.categories || []).forEach((cat, i) => {
            const opt = document.createElement('option');
            opt.value = i;
            opt.textContent = cat.title || ('دسته ' + (i + 1));
            sel.appendChild(opt);
          });
        });
    } catch (e) {}
  });

  document.getElementById('btnCancelAddItem').addEventListener('click', function () {
    document.getElementById('addItemForm').style.display = 'none';
  });

  document.getElementById('btnConfirmAddItem').addEventListener('click', async function () {
    const name = document.getElementById('newItemName').value.trim();
    const price = document.getElementById('newItemPrice').value.trim();
    const desc = document.getElementById('newItemDesc').value.trim();
    const badge = document.getElementById('newItemBadge').value.trim();
    const catIndex = parseInt(document.getElementById('newItemCategory').value, 10) || 0;
    if (!name) { alert('نام نمی‌تواند خالی باشد.'); return; }
    try {
      const res = await fetch('api/visual-edit.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'add-item',
          categoryIndex: catIndex,
          name: name,
          price: price,
          desc: desc,
          badge: badge
        })
      });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'خطا'); return; }
      document.getElementById('addItemForm').style.display = 'none';
      document.getElementById('newItemName').value = '';
      document.getElementById('newItemPrice').value = '';
      document.getElementById('newItemDesc').value = '';
      document.getElementById('newItemBadge').value = '';
      iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
    } catch (err) { console.error(err); alert('خطا در افزودن محصول'); }
  });


  // ===== فیلتر فیلدهای قیمت به عدد =====
  function attachPriceFilter(inputId) {
    const el = document.getElementById(inputId);
    if (!el) return;
    el.addEventListener('input', function () {
      // حذف هر چیزی به‌جز عدد
      this.value = this.value.replace(/[^0-9]/g, '');
    });
  }
  attachPriceFilter('itemPrice');
  attachPriceFilter('newItemPrice');


  // ===== حذف محصول =====
  document.getElementById('btnDeleteItem').addEventListener('click', async function () {
    if (!window.__currentItemCtx) return;
    if (!confirm('آیا از حذف این محصول مطمئن هستید؟')) return;
    const ctx = window.__currentItemCtx;
    try {
      const res = await fetch('api/visual-edit.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete-item', categoryIndex: ctx.catIndex, itemIndex: ctx.itemIndex })
      });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'خطا'); return; }
      iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
      document.getElementById('editItemForm').style.display = 'none';
      window.__currentItemCtx = null;
    } catch (err) { console.error(err); alert('خطا در حذف محصول'); }
  });

  // ===== حذف دسته =====
  document.getElementById('btnDeleteCategory').addEventListener('click', async function () {
    if (!window.__currentCategoryCtx) return;
    if (!confirm('آیا از حذف این دسته و همه محصولاتش مطمئن هستید؟')) return;
    const ctx = window.__currentCategoryCtx;
    try {
      const res = await fetch('api/visual-edit.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete-category', index: ctx.catIndex })
      });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'خطا'); return; }
      iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
      document.getElementById('editCategoryForm').style.display = 'none';
      window.__currentCategoryCtx = null;
    } catch (err) { console.error(err); alert('خطا در حذف دسته'); }
  });

  // ===== تغییر لوگو =====
  document.getElementById('brandLogo').addEventListener('click', function () {
    document.getElementById('logoSection').style.display = 'block';
    editForm.style.display = 'none';
    document.getElementById('editItemForm').style.display = 'none';
    document.getElementById('editCategoryForm').style.display = 'none';
    document.getElementById('addCategoryForm').style.display = 'none';
    document.getElementById('addItemForm').style.display = 'none';
    editHint.style.display = 'none';
  });

  document.getElementById('btnUploadLogo').addEventListener('click', async function () {
    const fileInput = document.getElementById('logoFile');
    if (!fileInput.files.length) { alert('فایل انتخاب نشده.'); return; }
    const formData = new FormData();
    formData.append('image', fileInput.files[0]);
    formData.append('type', 'logo');
    try {
      const res = await fetch('api/upload.php', {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
      });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'خطا'); return; }
      // ذخیره مسیر لوگو در menu.json
      const res2 = await fetch('api/visual-edit.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'set-image', target: 'brand.logo', path: data.path })
      });
      const data2 = await res2.json();
      if (!data2.success) { alert(data2.message || 'خطا'); return; }
      iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
      document.getElementById('logoSection').style.display = 'none';
      fileInput.value = '';
    } catch (err) { console.error(err); alert('خطا در آپلود لوگو'); }
  });

})();
</script>
<?php endif; ?>
</body>
</html>