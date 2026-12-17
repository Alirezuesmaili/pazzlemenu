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

    // ==== گرفتن slug مطمئن از DB ====
    $slug = '';
    if (!empty($user['client_id'])) {
        $st = $pdo->prepare("SELECT slug FROM clients WHERE id = ?");
        $st->execute([$user['client_id']]);
        $slug = (string)$st->fetchColumn();
    }
    if ($slug === '') {
        $slug = $user['slug'] ?? '';
    }
}

// ==== مسیرها ====
$adminBase  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$publicBase = dirname($adminBase);
// ==== قابلیت‌ها (برای UI) ====
if ($IS_PREVIEW && $previewClientId > 0) {
    $theme = $_GET['theme'] ?? 'default';
} else {
    $theme = $user['theme'] ?? 'default';
}
$canProductImage = can_images($plan) && theme_supports_item_images($theme);
$canCategoryImage = theme_supports_category_images($theme);
$canLogo = theme_supports_logo($theme);


$menuUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $publicBase . '/clients/' . rawurlencode($slug) . '/menu.html';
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

    // ==== گرفتن slug مطمئن از DB ====
    $slug = '';
    if (!empty($user['client_id'])) {
        $st = $pdo->prepare("SELECT slug FROM clients WHERE id = ?");
        $st->execute([$user['client_id']]);
        $slug = (string)$st->fetchColumn();
    }
    if ($slug === '') {
        $slug = $user['slug'] ?? '';
    }
}

// ==== مسیرها ====
$adminBase  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$publicBase = dirname($adminBase);
// ==== قابلیت‌ها (برای UI) ====
if ($IS_PREVIEW && $previewClientId > 0) {
    $theme = $_GET['theme'] ?? 'default';
} else {
    $theme = $user['theme'] ?? 'default';
}
$canProductImage = can_images($plan) && theme_supports_item_images($theme);
$canCategoryImage = theme_supports_category_images($theme);
$canLogo = theme_supports_logo($theme);


$menuUrl    = $publicBase . '/clients/' . rawurlencode($slug) . '/menu.html';

// چک وجود menu.html — از Route استفاده می‌کنیم، پس فایل فیزیکی لازم نیست
// فقط چک می‌کنیم که template وجود داره
$templatePath = __DIR__ . '/../templates/menu-template.html';
if (!is_file($templatePath)) {
    $menuUrl = '';
}
$canAddCategory = (max_categories($plan) === null) || true; // فعلاً همیشه
$canAddItem = (max_items($plan) === null) || true;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ویرایش منو | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
  .editor-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
  }
  .editor-panel h3 {
    margin-top: 0;
  }
  .editor-panel .form-group {
    margin-bottom: 10px;
  }
  .editor-panel .btn {
    margin-top: 4px;
  }
  .editor-panel hr {
    border: 0;
    border-top: 1px solid var(--border, #e5e5ea);
    margin: 16px 0;
  }
  .editor-panel input[type="file"] {
    font-size: 0.8rem;
  }
  .editor-panel select {
    width: 100%;
    padding: 8px;
    border-radius: 8px;
    border: 1px solid var(--border, #e5e5ea);
    background: #fff;
    font-family: inherit;
  }
  .editor-panel .small-note {
    font-size: 0.72rem;
    color: #6e6e73;
    margin-top: 4px;
  }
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
      <p class="muted">slug: <code><?= htmlspecialchars($slug ?: '(خالی)') ?></code></p>
      <p class="muted">مسیر: <code>public/clients/<?= htmlspecialchars($slug) ?>/menu.html</code></p>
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

      <!-- فرم کامل محصول -->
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
        <hr style="margin:12px 0;border:0;border-top:1px solid #e5e5ea;">
        <button id="btnDeleteItem" class="btn btn-danger" style="background:#ff3b30;color:#fff;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-inline-end:4px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>حذف محصول</button>
      </div>

      <!-- فرم کامل دسته -->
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
        <hr style="margin:12px 0;border:0;border-top:1px solid #e5e5ea;">
        <button id="btnDeleteCategory" class="btn btn-danger" style="background:#ff3b30;color:#fff;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-inline-end:4px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>حذف دسته</button>
      </div>

      <div id="editHint" class="muted">
        هیچ بخشی انتخاب نشده.
      </div>

<div id="imageSection" style="display:none;"><h3>تصویر</h3>
      <div class="form-group">
        <label>نوع تصویر</label>
        <select id="imageType">
          <?php if ($canLogo): ?>
            <option value="logo">لوگو</option>
          <?php endif; ?>
          <?php if ($canCategoryImage): ?>
            <option value="category">تصویر دسته</option>
          <?php endif; ?>
          <?php if ($canProductImage): ?>
            <option value="product">تصویر محصول</option>
          <?php endif; ?>
        </select>
      </div>

      <div class="form-group" id="imageCategoryWrap" style="display:none;">
        <label>دسته</label>
        <select id="imageCategoryIndex"></select>
      </div>

      <div class="form-group" id="imageItemWrap" style="display:none;">
        <label>محصول</label>
        <select id="imageItemIndex"></select>
      </div>

      <div class="form-group">
        <label>فایل تصویر</label>
        <input type="file" id="imageFile" accept="image/jpeg,image/png,image/webp,image/gif">
        <div class="small-note">حداکثر ۸ مگابایت — JPG/PNG/WEBP/GIF</div>
      </div>

      <button id="btnUploadImage" class="btn btn-primary btn-small">آپلود تصویر</button>

      <div id="imageHint" class="muted" style="margin-top:8px;"></div></div>

<div class="editor-actions">
        <button id="btnAddCategory" class="btn btn-primary btn-small"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-inline-end:4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>افزودن دسته</button>
        <button id="btnAddItem" class="btn btn-primary btn-small"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-inline-end:4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>افزودن محصول</button>
      </div>

      <div id="addCategoryForm" style="display:none;">
        <div class="form-group">
          <label>عنوان دسته</label>
          <input type="text" id="newCatTitle" placeholder="مثلاً نوشیدنی‌های گرم">
        </div>
        <div class="form-group">
          <label>زیرعنوان (اختیاری)</label>
          <input type="text" id="newCatSubtitle" placeholder="مثلاً Hot Drinks">
        </div>
        <button id="btnConfirmAddCategory" class="btn btn-primary btn-small">ذخیره دسته</button>
        <button id="btnCancelAddCategory" class="btn btn-secondary btn-small">انصراف</button>
      </div>

      <div id="addItemForm" style="display:none;">
        <div class="form-group">
          <label>دسته</label>
          <select id="newItemCategory"></select>
        </div>

      <hr>

      
        <div class="form-group">
          <label>نام محصول</label>
          <input type="text" id="newItemName" placeholder="مثلاً اسپرسو تک">
        </div>
        <div class="form-group">
          <label>قیمت</label>
          <input type="text" id="newItemPrice" inputmode="numeric" dir="ltr" placeholder="مثلاً ۱۲۰,۰۰۰">
        </div>
        <div class="form-group">
          <label>توضیح (اختیاری)</label>
          <input type="text" id="newItemDesc">
        </div>
        <div class="form-group">
          <label>برچسب (اختیاری)</label>
          <input type="text" id="newItemBadge" placeholder="مثلاً پرفروش">
        </div>
        <button id="btnConfirmAddItem" class="btn btn-primary btn-small">ذخیره محصول</button>
        <button id="btnCancelAddItem" class="btn btn-secondary btn-small">انصراف</button>
      </div>

      <hr>

      
    </div>
  </div>
  <?php endif; ?>
</main>

<?php render_admin_footer(); ?>

<?php if ($menuUrl): ?>
<script>
(function () {
  const iframe = document.getElementById('menuFrame');
  // ===== همگام‌سازی خودکار menu.json با DB =====
  async function syncMenuToDb() {
    try {
      await fetch('../sync-menu-to-db.php?slug=' + encodeURIComponent(window.__CLIENT_SLUG__ || 'cafe-luce') + '&t=' + Date.now(), {
        credentials: 'same-origin'
      });
    } catch (e) {
      console.warn('sync-menu-to-db failed:', e);
    }
  }
  const editForm = document.getElementById('editForm');
  const editField = document.getElementById('editField');
  const editValue = document.getElementById('editValue');
  const editHint = document.getElementById('editHint');
  const btnSave = document.getElementById('btnSave');
  const btnCancel = document.getElementById('btnCancel');

  let currentEditId = null;

  // ---------- دریافت پیام از iframe ----------
  window.__IS_PREVIEW__ = <?= $IS_PREVIEW ? 'true' : 'false' ?>;
  window.__PREVIEW_CLIENT_ID__ = <?= (int)$previewClientId ?>;
  window.__PREVIEW_THEME__ = <?= json_encode($theme) ?>;
  window.addEventListener('message', function (e) {
    if (!e.data || !e.data.type) return;

    // ===== edit-image (کلیک روی placeholder تصویر) =====
    if (e.data.type === 'edit-image') {
      var target = e.data.target;
      var type = 'category';
      if (target === 'brand.logo') type = 'logo';
      else if (/^categories\.\d+\.image$/.test(target)) type = 'category';
      else if (/^categories\.\d+\.items\.\d+\.image$/.test(target)) type = 'product';

      // نمایش بخش تصویر
      var imageSection = document.getElementById('imageSection');
      if (imageSection) imageSection.style.display = 'block';

      if (imageType) {
        imageType.value = type;
        updateImageSelectors();
      }
      window.__pendingImageTarget = target;

      var uploadSection = document.getElementById('btnUploadImage');
      if (uploadSection) uploadSection.scrollIntoView({ behavior: 'smooth', block: 'center' });

      imageHint.textContent = 'تصویر انتخاب‌شده: ' + target + ' — فایل جدید را انتخاب و آپلود کنید.';
      imageHint.style.color = '#0071e3';

      // مخفی کردن فرم‌های دیگر
      document.getElementById('editForm').style.display = 'none';
      document.getElementById('editItemForm').style.display = 'none';
      document.getElementById('editCategoryForm').style.display = 'none';
      editHint.style.display = 'block';
      return;
    }

    // ===== edit-item =====
    if (e.data.type === 'edit-item') {
      var form = document.getElementById('editItemForm');
      document.getElementById('itemName').value = e.data.item.name || '';
      document.getElementById('itemPrice').value = e.data.item.price || '';
      document.getElementById('itemDesc').value = e.data.item.desc || '';
      document.getElementById('itemBadge').value = e.data.item.badge || '';
      window.__currentItemCtx = { catIndex: e.data.categoryIndex, itemIndex: e.data.itemIndex };
      form.style.display = 'block';
      document.getElementById('editForm').style.display = 'none';
      document.getElementById('editCategoryForm').style.display = 'none';
      document.getElementById('imageSection').style.display = 'none';
      return;
    }

    // ===== edit-category =====
    if (e.data.type === 'edit-category') {
      var form = document.getElementById('editCategoryForm');
      document.getElementById('catTitle').value = e.data.category.title || '';
      document.getElementById('catSubtitle').value = e.data.category.subtitle || '';
      window.__currentCategoryCtx = { catIndex: e.data.categoryIndex };
      form.style.display = 'block';
      document.getElementById('editForm').style.display = 'none';
      document.getElementById('editItemForm').style.display = 'none';
      document.getElementById('imageSection').style.display = 'none';
      return;
    }

    // ===== reorder-categories =====
    if (e.data.type === 'reorder-categories') {
      var from = e.data.from;
      var to = e.data.to;
      if (from === to) return;
      fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'reorder-categories', from: from, to: to })
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.success) { alert(d.message || 'خطا'); return; }
        iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now();
      })
      .catch(function (err) {
        console.error('reorder-categories error:', err);
        alert('خطا در جابه‌جایی دسته‌ها');
      });
      return;
    }

    // ===== reorder-items =====
    if (e.data.type === 'reorder-items') {
      var catIndex = e.data.categoryIndex;
      var from = e.data.from;
      var to = e.data.to;
      if (from === to) return;
      fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'reorder-items', categoryIndex: catIndex, from: from, to: to })
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.success) { alert(d.message || 'خطا'); return; }
        iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now();
      })
      .catch(function (err) {
        console.error('reorder-items error:', err);
        alert('خطا در جابه‌جایی محصولات');
      });
      return;
    }
    // ===== edit-field =====
    if (e.data.type === 'edit-field') {
      const editId = e.data.editId;

      if (editId === 'brand.logo' || editId.includes('.image')) {
        let type = 'category';
        if (editId === 'brand.logo') type = 'logo';
        else if (/^categories\.\d+\.image$/.test(editId)) type = 'category';
        else if (/^categories\.\d+\.items\.\d+\.image$/.test(editId)) type = 'product';

        if (imageType) {
          imageType.value = type;
          updateImageSelectors();
        }
        window.__pendingImageTarget = editId;

        const uploadSection = document.getElementById('btnUploadImage');
        if (uploadSection) uploadSection.scrollIntoView({ behavior: 'smooth', block: 'center' });

        imageHint.textContent = 'تصویر انتخاب‌شده: ' + editId;
        imageHint.style.color = '#0071e3';
        editForm.style.display = 'none';
        editHint.style.display = 'block';
        return;
      }

      currentEditId = editId;
      editField.value = editId;
      editValue.value = e.data.text;
      editForm.style.display = 'block';
      editHint.style.display = 'none';
      document.getElementById('editItemForm').style.display = 'none';
      document.getElementById('editCategoryForm').style.display = 'none';
      document.getElementById('imageSection').style.display = 'none';
      editValue.focus();
    }
  });

  // ============================================================
  // فرمت قیمت: فقط عدد + جداکننده ۳ رقمی
  // ============================================================
  function toEnglishDigits(str) {
    var map = { '۰':'0','۱':'1','۲':'2','۳':'3','۴':'4','۵':'5','۶':'6','۷':'7','۸':'8','۹':'9' };
    return String(str).replace(/[۰-۹]/g, function (d) { return map[d]; });
  }
  function toPersianDigits(str) {
    var map = { '0':'۰','1':'۱','2':'۲','3':'۳','4':'۴','5':'۵','6':'۶','7':'۷','8':'۸','9':'۹' };
    return String(str).replace(/[0-9]/g, function (d) { return map[d]; });
  }
  function formatPriceInput(el) {
    if (!el) return;
    el.addEventListener('input', function () {
      // تبدیل به انگلیسی
      var v = toEnglishDigits(el.value);
      // فقط رقم
      v = v.replace(/[^0-9]/g, '');
      // جداکننده ۳ رقمی
      if (v.length > 3) {
        v = v.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
      }
      // برگشت به فارسی
      el.value = toPersianDigits(v);
    });
  }
  // اعمال به فیلدهای قیمت
  formatPriceInput(document.getElementById('itemPrice'));
  formatPriceInput(document.getElementById('newItemPrice'));
  // ===== ذخیره محصول =====
  var btnSaveItem = document.getElementById('btnSaveItem');
  if (btnSaveItem) {
    btnSaveItem.addEventListener('click', async function () {
      if (!window.__currentItemCtx) return;
      var ctx = window.__currentItemCtx;
      // تبدیل قیمت به عدد خام (حذف کاما، تومان، ارقام فارسی)
      function parsePriceValue(text) {
        var clean = String(text || '')
          .replace(/[۰-۹]/g, function(d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
          .replace(/[^\d]/g, '');
        return parseInt(clean, 10) || 0;
      }

      var fields = [
        ['name', document.getElementById('itemName').value.trim()],
        ['price', String(parsePriceValue(document.getElementById('itemPrice').value))],
        ['desc', document.getElementById('itemDesc').value.trim()],
        ['badge', document.getElementById('itemBadge').value.trim()]
      ];
      try {
        for (var i = 0; i < fields.length; i++) {
          var editId = 'categories.' + ctx.catIndex + '.items.' + ctx.itemIndex + '.' + fields[i][0];
          await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'edit', editId: editId, text: fields[i][1] })
          });
        }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        document.getElementById('editItemForm').style.display = 'none';
        window.__currentItemCtx = null;
      } catch (err) {
        console.error(err);
        alert('خطا در ذخیره محصول');
      }
    });
  }
  var btnCancelItem = document.getElementById('btnCancelItem');
  if (btnCancelItem) {
    btnCancelItem.addEventListener('click', function () {
      document.getElementById('editItemForm').style.display = 'none';
      window.__currentItemCtx = null;
    });
  }

  // ===== حذف محصول =====
  var btnDeleteItem = document.getElementById('btnDeleteItem');
  if (btnDeleteItem) {
    btnDeleteItem.addEventListener('click', async function () {
      if (!window.__currentItemCtx) return;
      if (!confirm('این محصول حذف شود؟')) return;
      var ctx = window.__currentItemCtx;
      try {
        var res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'delete-item',
            categoryIndex: ctx.catIndex,
            itemIndex: ctx.itemIndex
          })
        });
        var data = await res.json();
        if (!data.success) { alert(data.message || 'خطا'); return; }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        document.getElementById('editItemForm').style.display = 'none';
        window.__currentItemCtx = null;
      } catch (err) {
        console.error(err);
        alert('خطا در حذف محصول');
      }
    });
  }

  // ===== ذخیره دسته =====
  var btnSaveCategory = document.getElementById('btnSaveCategory');
  if (btnSaveCategory) {
    btnSaveCategory.addEventListener('click', async function () {
      if (!window.__currentCategoryCtx) return;
      var ctx = window.__currentCategoryCtx;
      var fields = [
        ['title', document.getElementById('catTitle').value.trim()],
        ['subtitle', document.getElementById('catSubtitle').value.trim()]
      ];
      try {
        for (var i = 0; i < fields.length; i++) {
          var editId = 'categories.' + ctx.catIndex + '.' + fields[i][0];
          await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'edit', editId: editId, text: fields[i][1] })
          });
        }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        document.getElementById('editCategoryForm').style.display = 'none';
        window.__currentCategoryCtx = null;
      } catch (err) {
        console.error(err);
        alert('خطا در ذخیره دسته');
      }
    });
  }
  var btnCancelCategory = document.getElementById('btnCancelCategory');
  if (btnCancelCategory) {
    btnCancelCategory.addEventListener('click', function () {
      document.getElementById('editCategoryForm').style.display = 'none';
      window.__currentCategoryCtx = null;
    });
  }

  // ===== حذف دسته =====
  var btnDeleteCategory = document.getElementById('btnDeleteCategory');
  if (btnDeleteCategory) {
    btnDeleteCategory.addEventListener('click', async function () {
      if (!window.__currentCategoryCtx) return;
      if (!confirm('این دسته و همه محصولاتش حذف شود؟')) return;
      var ctx = window.__currentCategoryCtx;
      try {
        var res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'delete-category',
            index: ctx.catIndex
          })
        });
        var data = await res.json();
        if (!data.success) { alert(data.message || 'خطا'); return; }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        document.getElementById('editCategoryForm').style.display = 'none';
        window.__currentCategoryCtx = null;
      } catch (err) {
        console.error(err);
        alert('خطا در حذف دسته');
      }
    });
  }

  // ---------- ذخیره ویرایش ----------
  btnCancel.addEventListener('click', function () {
    editForm.style.display = 'none';
    editHint.style.display = 'block';
    currentEditId = null;
  });

  btnSave.addEventListener('click', async function () {
    if (!currentEditId) return;
    const newText = editValue.value.trim();
    if (!newText) { alert('مقدار نمی‌تواند خالی باشد.'); return; }

    try {
      const res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'edit', editId: currentEditId, text: newText })
      });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'خطا'); return; }

      await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
      editForm.style.display = 'none';
      editHint.style.display = 'block';
      currentEditId = null;
    } catch (err) {
      console.error(err);
      alert('خطا در ارتباط با سرور');
    }
  });

  // ============================================================
  // افزودن دسته
  // ============================================================
  const btnAddCategory = document.getElementById('btnAddCategory');
  const addCategoryForm = document.getElementById('addCategoryForm');
  const btnConfirmAddCategory = document.getElementById('btnConfirmAddCategory');
  const btnCancelAddCategory = document.getElementById('btnCancelAddCategory');

  if (btnAddCategory) {
    btnAddCategory.addEventListener('click', function () {
      addCategoryForm.style.display = 'block';
      addItemForm.style.display = 'none';
    });
  }
  if (btnCancelAddCategory) {
    btnCancelAddCategory.addEventListener('click', function () {
      addCategoryForm.style.display = 'none';
    });
  }
  if (btnConfirmAddCategory) {
    btnConfirmAddCategory.addEventListener('click', async function () {
      const title = document.getElementById('newCatTitle').value.trim();
      const subtitle = document.getElementById('newCatSubtitle').value.trim();
      if (!title) { alert('عنوان دسته نمی‌تواند خالی باشد.'); return; }
      try {
        const res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'add-category', title: title, subtitle: subtitle })
        });
        const data = await res.json();
        if (!data.success) { alert(data.message || 'خطا'); return; }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        addCategoryForm.style.display = 'none';
        document.getElementById('newCatTitle').value = '';
        document.getElementById('newCatSubtitle').value = '';
      } catch (err) {
        console.error(err);
        alert('خطا در ارتباط با سرور');
      }
    });
  }

  // ============================================================
  // افزودن محصول
  // ============================================================
  const btnAddItem = document.getElementById('btnAddItem');
  const addItemForm = document.getElementById('addItemForm');
  const btnConfirmAddItem = document.getElementById('btnConfirmAddItem');
  const btnCancelAddItem = document.getElementById('btnCancelAddItem');

  async function loadCategories() {
    try {
      // ساخت مسیر menu.json بدون query string
      var base = iframe.src.split('?')[0];
      var jsonUrl = base.replace(/menu\.html$/, 'menu.json');
      const res = await fetch(jsonUrl + '?t=' + Date.now());
      const menu = await res.json();
      const sel = document.getElementById('newItemCategory');
      if (!sel) return;
      sel.innerHTML = '';
      menu.categories.forEach(function (cat, i) {
        const opt = document.createElement('option');
        opt.value = i;
        opt.textContent = cat.title || ('دسته ' + (i + 1));
        sel.appendChild(opt);
      });
    } catch (err) {
      console.error('خطا در بارگذاری دسته‌ها:', err);
    }
  }

  if (btnAddItem) {
    btnAddItem.addEventListener('click', function () {
      addItemForm.style.display = 'block';
      addCategoryForm.style.display = 'none';
      loadCategories();
    });
  }
  if (btnCancelAddItem) {
    btnCancelAddItem.addEventListener('click', function () {
      addItemForm.style.display = 'none';
    });
  }
  if (btnConfirmAddItem) {
    btnConfirmAddItem.addEventListener('click', async function () {
      const categoryIndex = parseInt(document.getElementById('newItemCategory').value, 10);
      const name = document.getElementById('newItemName').value.trim();
      const price = document.getElementById('newItemPrice').value.trim();
      const desc = document.getElementById('newItemDesc').value.trim();
      const badge = document.getElementById('newItemBadge').value.trim();
      if (!name) { alert('نام محصول نمی‌تواند خالی باشد.'); return; }
      try {
        const res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'add-item',
            categoryIndex: categoryIndex,
            name: name,
            price: price || '۰',
            desc: desc,
            badge: badge
          })
        });
        const data = await res.json();
        if (!data.success) { alert(data.message || 'خطا'); return; }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        addItemForm.style.display = 'none';
        document.getElementById('newItemName').value = '';
        document.getElementById('newItemPrice').value = '';
        document.getElementById('newItemDesc').value = '';
        document.getElementById('newItemBadge').value = '';
      } catch (err) {
        console.error(err);
        alert('خطا در ارتباط با سرور');
      }
    });
  }

  // ============================================================
  // آپلود تصویر
  // ============================================================
  const imageType = document.getElementById('imageType');
  const imageCategoryWrap = document.getElementById('imageCategoryWrap');
  const imageItemWrap = document.getElementById('imageItemWrap');
  const imageCategoryIndex = document.getElementById('imageCategoryIndex');
  const imageItemIndex = document.getElementById('imageItemIndex');
  const btnUploadImage = document.getElementById('btnUploadImage');
  const imageHint = document.getElementById('imageHint');

  function updateImageSelectors() {
    if (!imageType) return;
    const val = imageType.value;
    imageCategoryWrap.style.display = (val === 'category' || val === 'product') ? 'block' : 'none';
    imageItemWrap.style.display = (val === 'product') ? 'block' : 'none';
    if (val === 'category' || val === 'product') {
      loadImageCategories();
    }
  }

  async function loadImageCategories() {
    try {
      var base = iframe.src.split('?')[0];
      var jsonUrl = base.replace(/menu\.html$/, 'menu.json');
      const res = await fetch(jsonUrl + '?t=' + Date.now());
      const menu = await res.json();
      if (imageCategoryIndex) {
        imageCategoryIndex.innerHTML = '';
        menu.categories.forEach(function (cat, i) {
          const opt = document.createElement('option');
          opt.value = i;
          opt.textContent = cat.title || ('دسته ' + (i + 1));
          imageCategoryIndex.appendChild(opt);
        });
      }
      if (imageItemIndex) {
        loadImageItems(menu);
      }
      window.__menuData = menu;
    } catch (err) {
      console.error('خطا در بارگذاری menu.json:', err);
    }
  }

  function loadImageItems(menu) {
    if (!imageCategoryIndex || !imageItemIndex) return;
    const catIdx = parseInt(imageCategoryIndex.value, 10) || 0;
    const cat = menu.categories[catIdx];
    imageItemIndex.innerHTML = '';
    if (cat && cat.items) {
      cat.items.forEach(function (item, j) {
        const opt = document.createElement('option');
        opt.value = j;
        opt.textContent = item.name || ('محصول ' + (j + 1));
        imageItemIndex.appendChild(opt);
      });
    }
  }

  if (imageType) {
    imageType.addEventListener('change', updateImageSelectors);
  }
  if (imageCategoryIndex) {
    imageCategoryIndex.addEventListener('change', function () {
      if (window.__menuData) loadImageItems(window.__menuData);
    });
  }

  if (btnUploadImage) {
    btnUploadImage.addEventListener('click', async function () {
      const fileInput = document.getElementById('imageFile');
      if (!fileInput.files || !fileInput.files[0]) {
        alert('لطفاً یک فایل تصویر انتخاب کنید.');
        return;
      }
      const type = imageType.value;
      const formData = new FormData();
      formData.append('image', fileInput.files[0]);
      formData.append('type', type);

      imageHint.textContent = 'در حال آپلود...';

      try {
        const res = await fetch('api/upload.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          body: formData
        });
        const data = await res.json();
        if (!data.success) {
          imageHint.textContent = '';
          alert(data.message || 'خطا در آپلود');
          return;
        }

        // مسیر target — اولویت با target انتخاب‌شده از کلیک
        let target = window.__pendingImageTarget || '';
        if (!target) {
          if (type === 'logo') {
            target = 'brand.logo';
          } else if (type === 'category') {
            const catIdx = parseInt(imageCategoryIndex.value, 10);
            target = 'categories.' + catIdx + '.image';
          } else if (type === 'product') {
            const catIdx = parseInt(imageCategoryIndex.value, 10);
            const itemIdx = parseInt(imageItemIndex.value, 10);
            target = 'categories.' + catIdx + '.items.' + itemIdx + '.image';
          }
        }
        window.__pendingImageTarget = null;

        // ذخیره مسیر در menu.json
        const res2 = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'set-image', target: target, path: data.path })
        });
        const data2 = await res2.json();
        if (!data2.success) {
          imageHint.textContent = '';
          alert(data2.message || 'خطا در ذخیره مسیر تصویر');
          return;
        }

        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        imageHint.textContent = '✅ تصویر با موفقیت ذخیره شد';
        fileInput.value = '';
      } catch (err) {
        console.error(err);
        imageHint.textContent = '';
        alert('خطا در ارتباط با سرور');
      }
    });
  }

  // ============================================================
  // حذف دسته و محصول (با کلیک روی iframe)
  // ============================================================
  // این بخش از طریق پیام‌های iframe کار می‌کنه (بعداً اضافه می‌شه)
})();
</script>
<?php endif; ?>
</body>
</html>SERVER['HTTP_HOST'] ?? 'localhost') . $publicBase . '/clients/' . rawurlencode($slug) . '/menu.html';

// چک وجود menu.html — از Route استفاده می‌کنیم، پس فایل فیزیکی لازم نیست
// فقط چک می‌کنیم که template وجود داره
$templatePath = __DIR__ . '/../templates/menu-template.html';
if (!is_file($templatePath)) {
    $menuUrl = '';
}
$canAddCategory = (max_categories($plan) === null) || true; // فعلاً همیشه
$canAddItem = (max_items($plan) === null) || true;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ویرایش منو | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
  .editor-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
  }
  .editor-panel h3 {
    margin-top: 0;
  }
  .editor-panel .form-group {
    margin-bottom: 10px;
  }
  .editor-panel .btn {
    margin-top: 4px;
  }
  .editor-panel hr {
    border: 0;
    border-top: 1px solid var(--border, #e5e5ea);
    margin: 16px 0;
  }
  .editor-panel input[type="file"] {
    font-size: 0.8rem;
  }
  .editor-panel select {
    width: 100%;
    padding: 8px;
    border-radius: 8px;
    border: 1px solid var(--border, #e5e5ea);
    background: #fff;
    font-family: inherit;
  }
  .editor-panel .small-note {
    font-size: 0.72rem;
    color: #6e6e73;
    margin-top: 4px;
  }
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
      <p class="muted">slug: <code><?= htmlspecialchars($slug ?: '(خالی)') ?></code></p>
      <p class="muted">مسیر: <code>public/clients/<?= htmlspecialchars($slug) ?>/menu.html</code></p>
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

      <!-- فرم کامل محصول -->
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
        <hr style="margin:12px 0;border:0;border-top:1px solid #e5e5ea;">
        <button id="btnDeleteItem" class="btn btn-danger" style="background:#ff3b30;color:#fff;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-inline-end:4px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>حذف محصول</button>
      </div>

      <!-- فرم کامل دسته -->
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
        <hr style="margin:12px 0;border:0;border-top:1px solid #e5e5ea;">
        <button id="btnDeleteCategory" class="btn btn-danger" style="background:#ff3b30;color:#fff;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-inline-end:4px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>حذف دسته</button>
      </div>

      <div id="editHint" class="muted">
        هیچ بخشی انتخاب نشده.
      </div>

<div id="imageSection" style="display:none;"><h3>تصویر</h3>
      <div class="form-group">
        <label>نوع تصویر</label>
        <select id="imageType">
          <?php if ($canLogo): ?>
            <option value="logo">لوگو</option>
          <?php endif; ?>
          <?php if ($canCategoryImage): ?>
            <option value="category">تصویر دسته</option>
          <?php endif; ?>
          <?php if ($canProductImage): ?>
            <option value="product">تصویر محصول</option>
          <?php endif; ?>
        </select>
      </div>

      <div class="form-group" id="imageCategoryWrap" style="display:none;">
        <label>دسته</label>
        <select id="imageCategoryIndex"></select>
      </div>

      <div class="form-group" id="imageItemWrap" style="display:none;">
        <label>محصول</label>
        <select id="imageItemIndex"></select>
      </div>

      <div class="form-group">
        <label>فایل تصویر</label>
        <input type="file" id="imageFile" accept="image/jpeg,image/png,image/webp,image/gif">
        <div class="small-note">حداکثر ۸ مگابایت — JPG/PNG/WEBP/GIF</div>
      </div>

      <button id="btnUploadImage" class="btn btn-primary btn-small">آپلود تصویر</button>

      <div id="imageHint" class="muted" style="margin-top:8px;"></div></div>

<div class="editor-actions">
        <button id="btnAddCategory" class="btn btn-primary btn-small"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-inline-end:4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>افزودن دسته</button>
        <button id="btnAddItem" class="btn btn-primary btn-small"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-inline-end:4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>افزودن محصول</button>
      </div>

      <div id="addCategoryForm" style="display:none;">
        <div class="form-group">
          <label>عنوان دسته</label>
          <input type="text" id="newCatTitle" placeholder="مثلاً نوشیدنی‌های گرم">
        </div>
        <div class="form-group">
          <label>زیرعنوان (اختیاری)</label>
          <input type="text" id="newCatSubtitle" placeholder="مثلاً Hot Drinks">
        </div>
        <button id="btnConfirmAddCategory" class="btn btn-primary btn-small">ذخیره دسته</button>
        <button id="btnCancelAddCategory" class="btn btn-secondary btn-small">انصراف</button>
      </div>

      <div id="addItemForm" style="display:none;">
        <div class="form-group">
          <label>دسته</label>
          <select id="newItemCategory"></select>
        </div>

      <hr>

      
        <div class="form-group">
          <label>نام محصول</label>
          <input type="text" id="newItemName" placeholder="مثلاً اسپرسو تک">
        </div>
        <div class="form-group">
          <label>قیمت</label>
          <input type="text" id="newItemPrice" inputmode="numeric" dir="ltr" placeholder="مثلاً ۱۲۰,۰۰۰">
        </div>
        <div class="form-group">
          <label>توضیح (اختیاری)</label>
          <input type="text" id="newItemDesc">
        </div>
        <div class="form-group">
          <label>برچسب (اختیاری)</label>
          <input type="text" id="newItemBadge" placeholder="مثلاً پرفروش">
        </div>
        <button id="btnConfirmAddItem" class="btn btn-primary btn-small">ذخیره محصول</button>
        <button id="btnCancelAddItem" class="btn btn-secondary btn-small">انصراف</button>
      </div>

      <hr>

      
    </div>
  </div>
  <?php endif; ?>
</main>

<?php render_admin_footer(); ?>

<?php if ($menuUrl): ?>
<script>
(function () {
  const iframe = document.getElementById('menuFrame');
  // ===== همگام‌سازی خودکار menu.json با DB =====
  async function syncMenuToDb() {
    try {
      await fetch('../sync-menu-to-db.php?slug=' + encodeURIComponent(window.__CLIENT_SLUG__ || 'cafe-luce') + '&t=' + Date.now(), {
        credentials: 'same-origin'
      });
    } catch (e) {
      console.warn('sync-menu-to-db failed:', e);
    }
  }
  const editForm = document.getElementById('editForm');
  const editField = document.getElementById('editField');
  const editValue = document.getElementById('editValue');
  const editHint = document.getElementById('editHint');
  const btnSave = document.getElementById('btnSave');
  const btnCancel = document.getElementById('btnCancel');

  let currentEditId = null;

  // ---------- دریافت پیام از iframe ----------
  window.__IS_PREVIEW__ = <?= $IS_PREVIEW ? 'true' : 'false' ?>;
  window.__PREVIEW_CLIENT_ID__ = <?= (int)$previewClientId ?>;
  window.__PREVIEW_THEME__ = <?= json_encode($theme) ?>;
  window.addEventListener('message', function (e) {
    if (!e.data || !e.data.type) return;

    // ===== edit-image (کلیک روی placeholder تصویر) =====
    if (e.data.type === 'edit-image') {
      var target = e.data.target;
      var type = 'category';
      if (target === 'brand.logo') type = 'logo';
      else if (/^categories\.\d+\.image$/.test(target)) type = 'category';
      else if (/^categories\.\d+\.items\.\d+\.image$/.test(target)) type = 'product';

      // نمایش بخش تصویر
      var imageSection = document.getElementById('imageSection');
      if (imageSection) imageSection.style.display = 'block';

      if (imageType) {
        imageType.value = type;
        updateImageSelectors();
      }
      window.__pendingImageTarget = target;

      var uploadSection = document.getElementById('btnUploadImage');
      if (uploadSection) uploadSection.scrollIntoView({ behavior: 'smooth', block: 'center' });

      imageHint.textContent = 'تصویر انتخاب‌شده: ' + target + ' — فایل جدید را انتخاب و آپلود کنید.';
      imageHint.style.color = '#0071e3';

      // مخفی کردن فرم‌های دیگر
      document.getElementById('editForm').style.display = 'none';
      document.getElementById('editItemForm').style.display = 'none';
      document.getElementById('editCategoryForm').style.display = 'none';
      editHint.style.display = 'block';
      return;
    }

    // ===== edit-item =====
    if (e.data.type === 'edit-item') {
      var form = document.getElementById('editItemForm');
      document.getElementById('itemName').value = e.data.item.name || '';
      document.getElementById('itemPrice').value = e.data.item.price || '';
      document.getElementById('itemDesc').value = e.data.item.desc || '';
      document.getElementById('itemBadge').value = e.data.item.badge || '';
      window.__currentItemCtx = { catIndex: e.data.categoryIndex, itemIndex: e.data.itemIndex };
      form.style.display = 'block';
      document.getElementById('editForm').style.display = 'none';
      document.getElementById('editCategoryForm').style.display = 'none';
      document.getElementById('imageSection').style.display = 'none';
      return;
    }

    // ===== edit-category =====
    if (e.data.type === 'edit-category') {
      var form = document.getElementById('editCategoryForm');
      document.getElementById('catTitle').value = e.data.category.title || '';
      document.getElementById('catSubtitle').value = e.data.category.subtitle || '';
      window.__currentCategoryCtx = { catIndex: e.data.categoryIndex };
      form.style.display = 'block';
      document.getElementById('editForm').style.display = 'none';
      document.getElementById('editItemForm').style.display = 'none';
      document.getElementById('imageSection').style.display = 'none';
      return;
    }

    // ===== reorder-categories =====
    if (e.data.type === 'reorder-categories') {
      var from = e.data.from;
      var to = e.data.to;
      if (from === to) return;
      fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'reorder-categories', from: from, to: to })
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.success) { alert(d.message || 'خطا'); return; }
        iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now();
      })
      .catch(function (err) {
        console.error('reorder-categories error:', err);
        alert('خطا در جابه‌جایی دسته‌ها');
      });
      return;
    }

    // ===== reorder-items =====
    if (e.data.type === 'reorder-items') {
      var catIndex = e.data.categoryIndex;
      var from = e.data.from;
      var to = e.data.to;
      if (from === to) return;
      fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'reorder-items', categoryIndex: catIndex, from: from, to: to })
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.success) { alert(d.message || 'خطا'); return; }
        iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now();
      })
      .catch(function (err) {
        console.error('reorder-items error:', err);
        alert('خطا در جابه‌جایی محصولات');
      });
      return;
    }
    // ===== edit-field =====
    if (e.data.type === 'edit-field') {
      const editId = e.data.editId;

      if (editId === 'brand.logo' || editId.includes('.image')) {
        let type = 'category';
        if (editId === 'brand.logo') type = 'logo';
        else if (/^categories\.\d+\.image$/.test(editId)) type = 'category';
        else if (/^categories\.\d+\.items\.\d+\.image$/.test(editId)) type = 'product';

        if (imageType) {
          imageType.value = type;
          updateImageSelectors();
        }
        window.__pendingImageTarget = editId;

        const uploadSection = document.getElementById('btnUploadImage');
        if (uploadSection) uploadSection.scrollIntoView({ behavior: 'smooth', block: 'center' });

        imageHint.textContent = 'تصویر انتخاب‌شده: ' + editId;
        imageHint.style.color = '#0071e3';
        editForm.style.display = 'none';
        editHint.style.display = 'block';
        return;
      }

      currentEditId = editId;
      editField.value = editId;
      editValue.value = e.data.text;
      editForm.style.display = 'block';
      editHint.style.display = 'none';
      document.getElementById('editItemForm').style.display = 'none';
      document.getElementById('editCategoryForm').style.display = 'none';
      document.getElementById('imageSection').style.display = 'none';
      editValue.focus();
    }
  });

  // ============================================================
  // فرمت قیمت: فقط عدد + جداکننده ۳ رقمی
  // ============================================================
  function toEnglishDigits(str) {
    var map = { '۰':'0','۱':'1','۲':'2','۳':'3','۴':'4','۵':'5','۶':'6','۷':'7','۸':'8','۹':'9' };
    return String(str).replace(/[۰-۹]/g, function (d) { return map[d]; });
  }
  function toPersianDigits(str) {
    var map = { '0':'۰','1':'۱','2':'۲','3':'۳','4':'۴','5':'۵','6':'۶','7':'۷','8':'۸','9':'۹' };
    return String(str).replace(/[0-9]/g, function (d) { return map[d]; });
  }
  function formatPriceInput(el) {
    if (!el) return;
    el.addEventListener('input', function () {
      // تبدیل به انگلیسی
      var v = toEnglishDigits(el.value);
      // فقط رقم
      v = v.replace(/[^0-9]/g, '');
      // جداکننده ۳ رقمی
      if (v.length > 3) {
        v = v.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
      }
      // برگشت به فارسی
      el.value = toPersianDigits(v);
    });
  }
  // اعمال به فیلدهای قیمت
  formatPriceInput(document.getElementById('itemPrice'));
  formatPriceInput(document.getElementById('newItemPrice'));
  // ===== ذخیره محصول =====
  var btnSaveItem = document.getElementById('btnSaveItem');
  if (btnSaveItem) {
    btnSaveItem.addEventListener('click', async function () {
      if (!window.__currentItemCtx) return;
      var ctx = window.__currentItemCtx;
      // تبدیل قیمت به عدد خام (حذف کاما، تومان، ارقام فارسی)
      function parsePriceValue(text) {
        var clean = String(text || '')
          .replace(/[۰-۹]/g, function(d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
          .replace(/[^\d]/g, '');
        return parseInt(clean, 10) || 0;
      }

      var fields = [
        ['name', document.getElementById('itemName').value.trim()],
        ['price', String(parsePriceValue(document.getElementById('itemPrice').value))],
        ['desc', document.getElementById('itemDesc').value.trim()],
        ['badge', document.getElementById('itemBadge').value.trim()]
      ];
      try {
        for (var i = 0; i < fields.length; i++) {
          var editId = 'categories.' + ctx.catIndex + '.items.' + ctx.itemIndex + '.' + fields[i][0];
          await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'edit', editId: editId, text: fields[i][1] })
          });
        }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        document.getElementById('editItemForm').style.display = 'none';
        window.__currentItemCtx = null;
      } catch (err) {
        console.error(err);
        alert('خطا در ذخیره محصول');
      }
    });
  }
  var btnCancelItem = document.getElementById('btnCancelItem');
  if (btnCancelItem) {
    btnCancelItem.addEventListener('click', function () {
      document.getElementById('editItemForm').style.display = 'none';
      window.__currentItemCtx = null;
    });
  }

  // ===== حذف محصول =====
  var btnDeleteItem = document.getElementById('btnDeleteItem');
  if (btnDeleteItem) {
    btnDeleteItem.addEventListener('click', async function () {
      if (!window.__currentItemCtx) return;
      if (!confirm('این محصول حذف شود؟')) return;
      var ctx = window.__currentItemCtx;
      try {
        var res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'delete-item',
            categoryIndex: ctx.catIndex,
            itemIndex: ctx.itemIndex
          })
        });
        var data = await res.json();
        if (!data.success) { alert(data.message || 'خطا'); return; }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        document.getElementById('editItemForm').style.display = 'none';
        window.__currentItemCtx = null;
      } catch (err) {
        console.error(err);
        alert('خطا در حذف محصول');
      }
    });
  }

  // ===== ذخیره دسته =====
  var btnSaveCategory = document.getElementById('btnSaveCategory');
  if (btnSaveCategory) {
    btnSaveCategory.addEventListener('click', async function () {
      if (!window.__currentCategoryCtx) return;
      var ctx = window.__currentCategoryCtx;
      var fields = [
        ['title', document.getElementById('catTitle').value.trim()],
        ['subtitle', document.getElementById('catSubtitle').value.trim()]
      ];
      try {
        for (var i = 0; i < fields.length; i++) {
          var editId = 'categories.' + ctx.catIndex + '.' + fields[i][0];
          await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'edit', editId: editId, text: fields[i][1] })
          });
        }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        document.getElementById('editCategoryForm').style.display = 'none';
        window.__currentCategoryCtx = null;
      } catch (err) {
        console.error(err);
        alert('خطا در ذخیره دسته');
      }
    });
  }
  var btnCancelCategory = document.getElementById('btnCancelCategory');
  if (btnCancelCategory) {
    btnCancelCategory.addEventListener('click', function () {
      document.getElementById('editCategoryForm').style.display = 'none';
      window.__currentCategoryCtx = null;
    });
  }

  // ===== حذف دسته =====
  var btnDeleteCategory = document.getElementById('btnDeleteCategory');
  if (btnDeleteCategory) {
    btnDeleteCategory.addEventListener('click', async function () {
      if (!window.__currentCategoryCtx) return;
      if (!confirm('این دسته و همه محصولاتش حذف شود؟')) return;
      var ctx = window.__currentCategoryCtx;
      try {
        var res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'delete-category',
            index: ctx.catIndex
          })
        });
        var data = await res.json();
        if (!data.success) { alert(data.message || 'خطا'); return; }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        document.getElementById('editCategoryForm').style.display = 'none';
        window.__currentCategoryCtx = null;
      } catch (err) {
        console.error(err);
        alert('خطا در حذف دسته');
      }
    });
  }

  // ---------- ذخیره ویرایش ----------
  btnCancel.addEventListener('click', function () {
    editForm.style.display = 'none';
    editHint.style.display = 'block';
    currentEditId = null;
  });

  btnSave.addEventListener('click', async function () {
    if (!currentEditId) return;
    const newText = editValue.value.trim();
    if (!newText) { alert('مقدار نمی‌تواند خالی باشد.'); return; }

    try {
      const res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'edit', editId: currentEditId, text: newText })
      });
      const data = await res.json();
      if (!data.success) { alert(data.message || 'خطا'); return; }

      await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
      editForm.style.display = 'none';
      editHint.style.display = 'block';
      currentEditId = null;
    } catch (err) {
      console.error(err);
      alert('خطا در ارتباط با سرور');
    }
  });

  // ============================================================
  // افزودن دسته
  // ============================================================
  const btnAddCategory = document.getElementById('btnAddCategory');
  const addCategoryForm = document.getElementById('addCategoryForm');
  const btnConfirmAddCategory = document.getElementById('btnConfirmAddCategory');
  const btnCancelAddCategory = document.getElementById('btnCancelAddCategory');

  if (btnAddCategory) {
    btnAddCategory.addEventListener('click', function () {
      addCategoryForm.style.display = 'block';
      addItemForm.style.display = 'none';
    });
  }
  if (btnCancelAddCategory) {
    btnCancelAddCategory.addEventListener('click', function () {
      addCategoryForm.style.display = 'none';
    });
  }
  if (btnConfirmAddCategory) {
    btnConfirmAddCategory.addEventListener('click', async function () {
      const title = document.getElementById('newCatTitle').value.trim();
      const subtitle = document.getElementById('newCatSubtitle').value.trim();
      if (!title) { alert('عنوان دسته نمی‌تواند خالی باشد.'); return; }
      try {
        const res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'add-category', title: title, subtitle: subtitle })
        });
        const data = await res.json();
        if (!data.success) { alert(data.message || 'خطا'); return; }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        addCategoryForm.style.display = 'none';
        document.getElementById('newCatTitle').value = '';
        document.getElementById('newCatSubtitle').value = '';
      } catch (err) {
        console.error(err);
        alert('خطا در ارتباط با سرور');
      }
    });
  }

  // ============================================================
  // افزودن محصول
  // ============================================================
  const btnAddItem = document.getElementById('btnAddItem');
  const addItemForm = document.getElementById('addItemForm');
  const btnConfirmAddItem = document.getElementById('btnConfirmAddItem');
  const btnCancelAddItem = document.getElementById('btnCancelAddItem');

  async function loadCategories() {
    try {
      // ساخت مسیر menu.json بدون query string
      var base = iframe.src.split('?')[0];
      var jsonUrl = base.replace(/menu\.html$/, 'menu.json');
      const res = await fetch(jsonUrl + '?t=' + Date.now());
      const menu = await res.json();
      const sel = document.getElementById('newItemCategory');
      if (!sel) return;
      sel.innerHTML = '';
      menu.categories.forEach(function (cat, i) {
        const opt = document.createElement('option');
        opt.value = i;
        opt.textContent = cat.title || ('دسته ' + (i + 1));
        sel.appendChild(opt);
      });
    } catch (err) {
      console.error('خطا در بارگذاری دسته‌ها:', err);
    }
  }

  if (btnAddItem) {
    btnAddItem.addEventListener('click', function () {
      addItemForm.style.display = 'block';
      addCategoryForm.style.display = 'none';
      loadCategories();
    });
  }
  if (btnCancelAddItem) {
    btnCancelAddItem.addEventListener('click', function () {
      addItemForm.style.display = 'none';
    });
  }
  if (btnConfirmAddItem) {
    btnConfirmAddItem.addEventListener('click', async function () {
      const categoryIndex = parseInt(document.getElementById('newItemCategory').value, 10);
      const name = document.getElementById('newItemName').value.trim();
      const price = document.getElementById('newItemPrice').value.trim();
      const desc = document.getElementById('newItemDesc').value.trim();
      const badge = document.getElementById('newItemBadge').value.trim();
      if (!name) { alert('نام محصول نمی‌تواند خالی باشد.'); return; }
      try {
        const res = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'add-item',
            categoryIndex: categoryIndex,
            name: name,
            price: price || '۰',
            desc: desc,
            badge: badge
          })
        });
        const data = await res.json();
        if (!data.success) { alert(data.message || 'خطا'); return; }
        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        addItemForm.style.display = 'none';
        document.getElementById('newItemName').value = '';
        document.getElementById('newItemPrice').value = '';
        document.getElementById('newItemDesc').value = '';
        document.getElementById('newItemBadge').value = '';
      } catch (err) {
        console.error(err);
        alert('خطا در ارتباط با سرور');
      }
    });
  }

  // ============================================================
  // آپلود تصویر
  // ============================================================
  const imageType = document.getElementById('imageType');
  const imageCategoryWrap = document.getElementById('imageCategoryWrap');
  const imageItemWrap = document.getElementById('imageItemWrap');
  const imageCategoryIndex = document.getElementById('imageCategoryIndex');
  const imageItemIndex = document.getElementById('imageItemIndex');
  const btnUploadImage = document.getElementById('btnUploadImage');
  const imageHint = document.getElementById('imageHint');

  function updateImageSelectors() {
    if (!imageType) return;
    const val = imageType.value;
    imageCategoryWrap.style.display = (val === 'category' || val === 'product') ? 'block' : 'none';
    imageItemWrap.style.display = (val === 'product') ? 'block' : 'none';
    if (val === 'category' || val === 'product') {
      loadImageCategories();
    }
  }

  async function loadImageCategories() {
    try {
      var base = iframe.src.split('?')[0];
      var jsonUrl = base.replace(/menu\.html$/, 'menu.json');
      const res = await fetch(jsonUrl + '?t=' + Date.now());
      const menu = await res.json();
      if (imageCategoryIndex) {
        imageCategoryIndex.innerHTML = '';
        menu.categories.forEach(function (cat, i) {
          const opt = document.createElement('option');
          opt.value = i;
          opt.textContent = cat.title || ('دسته ' + (i + 1));
          imageCategoryIndex.appendChild(opt);
        });
      }
      if (imageItemIndex) {
        loadImageItems(menu);
      }
      window.__menuData = menu;
    } catch (err) {
      console.error('خطا در بارگذاری menu.json:', err);
    }
  }

  function loadImageItems(menu) {
    if (!imageCategoryIndex || !imageItemIndex) return;
    const catIdx = parseInt(imageCategoryIndex.value, 10) || 0;
    const cat = menu.categories[catIdx];
    imageItemIndex.innerHTML = '';
    if (cat && cat.items) {
      cat.items.forEach(function (item, j) {
        const opt = document.createElement('option');
        opt.value = j;
        opt.textContent = item.name || ('محصول ' + (j + 1));
        imageItemIndex.appendChild(opt);
      });
    }
  }

  if (imageType) {
    imageType.addEventListener('change', updateImageSelectors);
  }
  if (imageCategoryIndex) {
    imageCategoryIndex.addEventListener('change', function () {
      if (window.__menuData) loadImageItems(window.__menuData);
    });
  }

  if (btnUploadImage) {
    btnUploadImage.addEventListener('click', async function () {
      const fileInput = document.getElementById('imageFile');
      if (!fileInput.files || !fileInput.files[0]) {
        alert('لطفاً یک فایل تصویر انتخاب کنید.');
        return;
      }
      const type = imageType.value;
      const formData = new FormData();
      formData.append('image', fileInput.files[0]);
      formData.append('type', type);

      imageHint.textContent = 'در حال آپلود...';

      try {
        const res = await fetch('api/upload.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          body: formData
        });
        const data = await res.json();
        if (!data.success) {
          imageHint.textContent = '';
          alert(data.message || 'خطا در آپلود');
          return;
        }

        // مسیر target — اولویت با target انتخاب‌شده از کلیک
        let target = window.__pendingImageTarget || '';
        if (!target) {
          if (type === 'logo') {
            target = 'brand.logo';
          } else if (type === 'category') {
            const catIdx = parseInt(imageCategoryIndex.value, 10);
            target = 'categories.' + catIdx + '.image';
          } else if (type === 'product') {
            const catIdx = parseInt(imageCategoryIndex.value, 10);
            const itemIdx = parseInt(imageItemIndex.value, 10);
            target = 'categories.' + catIdx + '.items.' + itemIdx + '.image';
          }
        }
        window.__pendingImageTarget = null;

        // ذخیره مسیر در menu.json
        const res2 = await fetch('api/visual-edit.php' + (window.__IS_PREVIEW__ ? '?preview=1&id=' + window.__PREVIEW_CLIENT_ID__ + '&theme=' + encodeURIComponent(window.__PREVIEW_THEME__) : ''), {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'set-image', target: target, path: data.path })
        });
        const data2 = await res2.json();
        if (!data2.success) {
          imageHint.textContent = '';
          alert(data2.message || 'خطا در ذخیره مسیر تصویر');
          return;
        }

        await syncMenuToDb(); iframe.src = iframe.src.split("?")[0] + "?t=" + Date.now();
        imageHint.textContent = '✅ تصویر با موفقیت ذخیره شد';
        fileInput.value = '';
      } catch (err) {
        console.error(err);
        imageHint.textContent = '';
        alert('خطا در ارتباط با سرور');
      }
    });
  }

  // ============================================================
  // حذف دسته و محصول (با کلیک روی iframe)
  // ============================================================
  // این بخش از طریق پیام‌های iframe کار می‌کنه (بعداً اضافه می‌شه)
})();
</script>
<?php endif; ?>
</body>
</html>
