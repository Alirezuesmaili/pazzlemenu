<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/plan.php';
require_once __DIR__ . '/includes/theme.php';
require_once __DIR__ . '/includes/layout.php';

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
    if (!$clientRow) { http_response_code(404); echo 'Client not found'; exit; }
    $user = ['id'=>0,'client_id'=>$previewClientId,'username'=>'superadmin','role'=>'admin','slug'=>$clientRow['slug'],'plan'=>'vip','theme'=>$theme,'client_name'=>$clientRow['name'],'client_logo'=>null];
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
    if ($slug === '') $slug = $user['slug'] ?? '';
    $theme = '';
    if (!empty($user['client_id'])) {
        $stT = $pdo->prepare("SELECT theme FROM clients WHERE id = ?");
        $stT->execute([$user['client_id']]);
        $theme = (string)$stT->fetchColumn();
    }
    if ($theme === '') $theme = $user['theme'] ?? 'default';
}

$adminBase  = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$publicBase = dirname($adminBase);
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https') || (($_SERVER['SERVER_PORT'] ?? '') == '443');
$scheme = $isHttps ? 'https' : 'http';
$menuUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $publicBase . '/clients/' . rawurlencode($slug) . '/menu.html';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ویرایش منو | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<?php if (!$IS_PREVIEW) render_admin_header($user, 'menu'); ?>

<main class="container admin-main">
  <div class="menu-header"><h1>ویرایش منو</h1></div>

  <?php if (!$menuUrl): ?>
    <div style="padding:2rem;background:#fff;border-radius:12px;text-align:center;">
      <p>فایل منوی کلاینت پیدا نشد.</p>
    </div>
  <?php else: ?>
  <div class="editor-layout" id="editorLayout">
    <div class="editor-frame-wrap">
      <iframe id="menuFrame" src="<?= htmlspecialchars($menuUrl) ?>"></iframe>
    </div>

    <div class="editor-sheet-backdrop" id="editorSheetBackdrop"></div>
    <div class="editor-panel" id="editorPanel">
      <div class="editor-panel__toolbar">
        <button type="button" class="btn btn-primary btn-small" id="btnPanelAddCategory">افزودن دسته</button>
        <button type="button" class="btn btn-primary btn-small" id="btnPanelAddItem">افزودن محصول</button>
      </div>
      <button type="button" class="editor-panel__close" id="editorPanelClose" aria-label="بستن">✕</button>
      <h3>ویرایش بخش</h3>
      <p class="muted" id="editorHint">روی هر بخش منو کلیک کنید تا ویرایش شود.</p>

      <div id="editForm" style="display:none;">
        <div class="form-group"><label>بخش انتخاب‌شده</label><input type="text" id="editField" disabled></div>
        <div class="form-group"><label>مقدار جدید</label><input type="text" id="editValue"></div>
        <button id="btnSave" class="btn btn-primary">ذخیره تغییر</button>
        <button id="btnCancel" class="btn btn-secondary" style="margin-top:8px;">انصراف</button>
      </div>

      <div id="editItemForm" style="display:none;">
        <div class="form-group"><label>نام محصول</label><input type="text" id="itemName"></div>
        <div class="form-group"><label>قیمت</label><input type="text" id="itemPrice" inputmode="numeric" dir="ltr"></div>
        <div class="form-group"><label>توضیح</label><input type="text" id="itemDesc"></div>
        <div class="form-group"><label>برچسب</label><input type="text" id="itemBadge"></div>
        <button id="btnSaveItem" class="btn btn-primary">ذخیره محصول</button>
        <button id="btnDeleteItem" class="btn btn-danger" style="margin-top:8px;">حذف محصول</button>
        <button id="btnCancelItem" class="btn btn-secondary" style="margin-top:8px;">انصراف</button>
      </div>

      <div id="editAddressForm" style="display:none;">
        <h3>ویرایش آدرس و لوکیشن</h3>
        <div class="form-group"><label>متن آدرس</label><input type="text" id="addressText"></div>
        <div class="form-group"><label>لینک گوگل مپ</label><input type="url" id="addressMapUrl" dir="ltr" placeholder="https://maps.google.com/..."></div>
        <button id="btnSaveAddress" class="btn btn-primary">ذخیره</button>
        <button id="btnCancelAddress" class="btn btn-secondary" style="margin-top:8px;">انصراف</button>
      </div>
      <div id="editCategoryForm" style="display:none;">
        <div class="form-group"><label>عنوان دسته</label><input type="text" id="catTitle"></div>
        <div class="form-group"><label>زیرعنوان</label><input type="text" id="catSubtitle"></div>
        <button id="btnSaveCategory" class="btn btn-primary">ذخیره دسته</button>
        <button id="btnDeleteCategory" class="btn btn-danger" style="margin-top:8px;">حذف دسته</button>
        <button id="btnCancelCategory" class="btn btn-secondary" style="margin-top:8px;">انصراف</button>
      </div>

      <div id="addCategoryForm" style="display:none;">
        <div class="form-group"><label>عنوان دسته جدید</label><input type="text" id="newCatTitle"></div>
        <div class="form-group"><label>زیرعنوان (اختیاری)</label><input type="text" id="newCatSubtitle"></div>
        <button id="btnConfirmAddCategory" class="btn btn-primary btn-small">ذخیره دسته</button>
        <button id="btnCancelAddCategory" class="btn btn-secondary btn-small">انصراف</button>
      </div>

      <div id="addItemForm" style="display:none;">
        <div class="form-group"><label>نام محصول جدید</label><input type="text" id="newItemName"></div>
        <div class="form-group"><label>قیمت</label><input type="text" id="newItemPrice" inputmode="numeric" dir="ltr"></div>
        <div class="form-group"><label>توضیح (اختیاری)</label><input type="text" id="newItemDesc"></div>
        <div class="form-group"><label>برچسب (اختیاری)</label><input type="text" id="newItemBadge"></div>
        <div class="form-group"><label>دسته</label><select id="newItemCategory"></select></div>
        <button id="btnConfirmAddItem" class="btn btn-primary btn-small">ذخیره محصول</button>
        <button id="btnCancelAddItem" class="btn btn-secondary btn-small">انصراف</button>
      </div>

      <div id="imageUploadSection" style="display:none;">
        <h3>تغییر تصویر</h3>
        <p class="muted" id="imageTargetLabel" style="direction:ltr;font-size:.78rem"></p>
        <div class="form-group"><label>انتخاب تصویر</label><input type="file" id="imageFileInput" accept="image/*"></div>
        <button id="btnUploadImage" class="btn btn-primary btn-small">آپلود تصویر</button>
        <button id="btnCancelImage" class="btn btn-secondary btn-small" style="margin-top:8px;">انصراف</button>
      </div>
      <div id="logoSection" style="display:none;margin-top:16px;">
        <h3>تغییر لوگو</h3>
        <div class="form-group"><label>فایل لوگو</label><input type="file" id="logoFile" accept="image/*"></div>
        <button id="btnUploadLogo" class="btn btn-primary btn-small">آپلود لوگو</button>
      </div>
    </div>
  </div>
  <?php endif; ?>
</main>

<?php render_admin_footer(); ?>

<div class="ui-modal-backdrop" id="uiModalBackdrop" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="ui-modal" id="uiModal">
    <h3 class="ui-modal__title" id="uiModalTitle">تأیید</h3>
    <p class="ui-modal__body" id="uiModalBody"></p>
    <div class="ui-modal__actions">
      <button type="button" class="btn btn-secondary" id="uiModalCancel">انصراف</button>
      <button type="button" class="btn btn-danger" id="uiModalConfirm">تأیید</button>
    </div>
  </div>
</div>

<?php if ($menuUrl): ?>
<script>
(function () {
  const iframe = document.getElementById('menuFrame');
  const panel = document.getElementById('editorPanel');
  const backdrop = document.getElementById('editorSheetBackdrop');
  const editForm = document.getElementById('editForm');
  const editItemForm = document.getElementById('editItemForm');
  const editCategoryForm = document.getElementById('editCategoryForm');
  const addCategoryForm = document.getElementById('addCategoryForm');
  const addItemForm = document.getElementById('addItemForm');
  const logoSection = document.getElementById('logoSection');
  const editHint = document.getElementById('editorHint');
  const allForms = [editForm, editItemForm, editCategoryForm, addCategoryForm, addItemForm, logoSection, document.getElementById('imageUploadSection'), document.getElementById('editAddressForm')];
  let currentEditId = null;
  let menuDataCache = null;

  function openPanel(){ panel?.classList.add('is-open'); backdrop?.classList.add('is-open'); }
  function closePanel(){
    panel?.classList.remove('is-open'); backdrop?.classList.remove('is-open');
    allForms.forEach(f => { if (f) f.style.display = 'none'; });
    if (editHint) editHint.style.display = 'block';
    currentEditId = null; window.__currentItemCtx = null; window.__currentCategoryCtx = null;
  }
  function showOnly(form){ allForms.forEach(f => { if (f) f.style.display = 'none'; }); if (form) form.style.display = 'block'; if (editHint) editHint.style.display = 'none'; }

  document.getElementById('editorPanelClose')?.addEventListener('click', closePanel);
  backdrop?.addEventListener('click', closePanel);

  function loadMenuData(){
    return new Promise(function(resolve){
      if (menuDataCache) return resolve(menuDataCache);
      const jsonUrl = iframe.src.split('?')[0].replace(/menu\.html$/, 'menu.json');
      fetch(jsonUrl + '?t=' + Date.now()).then(r => r.json()).then(d => { menuDataCache = d; resolve(d); }).catch(() => resolve(null));
    });
  }

  window.addEventListener('message', async function(e){
    if (!e.data || !e.data.type) return;
    const data = e.data;

    if (data.type === 'edit-item') {
      const imgSec = document.getElementById('imageUploadSection');
      if (imgSec) imgSec.style.display = 'none';
      window.__currentImageTarget = null;
      openPanel();
      document.getElementById('itemName').value = data.item?.name || '';
      document.getElementById('itemPrice').value = data.item?.price || '';
      document.getElementById('itemDesc').value = data.item?.desc || '';
      document.getElementById('itemBadge').value = data.item?.badge || '';
      window.__currentItemCtx = { catIndex: data.categoryIndex, itemIndex: data.itemIndex, itemId: data.itemId };
      if (data.itemId != null) {
        menuDataCache = null;
        const menu2 = await loadMenuData();
        if (menu2) {
          (menu2.categories || []).forEach((c, ci) => {
            (c.items || []).forEach((it, ii) => {
              if (String(it.id) === String(data.itemId)) {
                document.getElementById('itemName').value = it.name || '';
                document.getElementById('itemPrice').value = it.price || '';
                document.getElementById('itemDesc').value = it.desc || '';
                document.getElementById('itemBadge').value = it.badge || '';
                window.__currentItemCtx = { catIndex: ci, itemIndex: ii, itemId: data.itemId };
              }
            });
          });
        }
      }
      showOnly(editItemForm);
      return;
    }
    if (false) {
      openPanel();
      document.getElementById('itemName').value = data.item?.name || '';
      document.getElementById('itemPrice').value = data.item?.price || '';
      document.getElementById('itemDesc').value = data.item?.desc || '';
      document.getElementById('itemBadge').value = data.item?.badge || '';
      window.__currentItemCtx = { catIndex: data.categoryIndex, itemIndex: data.itemIndex, itemId: data.itemId };
      if (data.itemId != null) {
        menuDataCache = null;
        const menu2 = await loadMenuData();
        if (menu2) {
          (menu2.categories || []).forEach((c, ci) => {
            (c.items || []).forEach((it, ii) => {
              if (String(it.id) === String(data.itemId)) {
                document.getElementById('itemName').value = it.name || '';
                document.getElementById('itemPrice').value = it.price || '';
                document.getElementById('itemDesc').value = it.desc || '';
                document.getElementById('itemBadge').value = it.badge || '';
                window.__currentItemCtx = { catIndex: ci, itemIndex: ii, itemId: data.itemId };
              }
            });
          });
        }
      }
      showOnly(editItemForm);
      return;
    }

    if (data.type === 'edit-category') {
      const imgSec2 = document.getElementById('imageUploadSection');
      if (imgSec2) imgSec2.style.display = 'none';
      window.__currentImageTarget = null;
      openPanel();
      document.getElementById('catTitle').value = data.category?.title || '';
      document.getElementById('catSubtitle').value = data.category?.subtitle || '';
      window.__currentCategoryCtx = { catIndex: data.categoryIndex, catId: data.catId };
      showOnly(editCategoryForm);
      return;
    }

    if (data.type === 'edit-image') {
      openPanel();
      window.__currentItemCtx = null;
      window.__currentCategoryCtx = null;
      openPanel();
      window.__currentImageTarget = data.target || '';
      document.getElementById('imageTargetLabel').textContent = 'هدف: ' + (data.target || '');
      document.getElementById('imageFileInput').value = '';
      showOnly(document.getElementById('imageUploadSection'));
      return;
    }
    if (data.type === 'edit-logo') {
      openPanel(); showOnly(logoSection); return;
    }

    if (data.type === 'edit-start' && data.editId === 'contact.address') {
        openPanel();
        const menu = await loadMenuData();
        const c = menu?.contact || {};
        document.getElementById('addressText').value = c.address || '';
        document.getElementById('addressMapUrl').value = c.location_url || '';
        showOnly(document.getElementById('editAddressForm'));
        return;
      }
      if (data.type === 'edit-start') {
      const startId = data.editId || '';
      if (startId === 'brand.hero_image' || startId === 'brand.logo') {
        openPanel();
        window.__currentImageTarget = startId;
        document.getElementById('imageTargetLabel').textContent = 'هدف: ' + startId;
        document.getElementById('imageFileInput').value = '';
        showOnly(document.getElementById('imageUploadSection'));
        return;
      }
      const eid = data.editId || '';
      if (eid.indexOf('item.') === 0) {
        const parts = eid.split('.');
        const itemId = parts[1];
        const menu = await loadMenuData();
        let found = null, catIndex = -1, itemIndex = -1;
        (menu?.categories || []).forEach(function(c, ci){
          (c.items || []).forEach(function(it, ii){
            if (String(it.id) === String(itemId)) { found = it; catIndex = ci; itemIndex = ii; }
          });
        });
        if (found) {
          openPanel();
          document.getElementById('itemName').value = found.name || '';
          document.getElementById('itemPrice').value = found.price || '';
          document.getElementById('itemDesc').value = found.desc || '';
          document.getElementById('itemBadge').value = found.badge || '';
          window.__currentItemCtx = { catIndex: catIndex, itemIndex: itemIndex, itemId: itemId };
          showOnly(editItemForm);
          return;
        }
      }
      const editId = data.editId || '';
      if (!editId) return;
      openPanel(); menuDataCache = null;
      const menu = await loadMenuData();
      currentEditId = editId;
      document.getElementById('editField').value = editId;
      let val = '';
      const parts = editId.split('.');
      if (parts[0] === 'brand') val = menu?.brand?.[parts[1]] || '';
      else if (parts[0] === 'contact') val = menu?.contact?.[parts[1]] || '';
      document.getElementById('editValue').value = val;
      showOnly(editForm);
    }
  });

  document.getElementById('btnSave').addEventListener('click', async function(){
    if (!currentEditId) return;
    const val = document.getElementById('editValue').value.trim();
    const res = await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'edit', editId: currentEditId, text: val}) });
    const d = await res.json();
    if (!d.success) { await uiAlert({title:'خطا', body: d.message||'خطا'}); return; }
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); closePanel();
  });
  document.getElementById('btnCancel').addEventListener('click', closePanel);

  document.getElementById('btnSaveItem').addEventListener('click', async function(){
    const ctx = window.__currentItemCtx; if (!ctx) return;
    const id = ctx.itemId;
    const fields = [['name','itemName'],['price','itemPrice'],['desc','itemDesc'],['badge','itemBadge']];
    for (const [k, elId] of fields) {
      await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'edit', editId:'item.'+id+'.'+k, text: document.getElementById(elId).value.trim()}) });
    }
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); closePanel();
  });
  document.getElementById('btnCancelItem').addEventListener('click', closePanel);

  document.getElementById('btnDeleteItem').addEventListener('click', async function(){
    const ctx = window.__currentItemCtx; if (!ctx) return;
    const ok = await uiConfirm({title:'تأیید', body:'آیا از حذف این محصول مطمئن هستید؟', danger:true});
    if (!ok) return;
    const payload = (ctx.itemId != null) ? { action:'delete-item', id: ctx.itemId } : { action:'delete-item', categoryIndex: ctx.catIndex, itemIndex: ctx.itemIndex };
    const res = await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
    const d = await res.json();
    if (!d.success) { await uiAlert({title:'خطا', body: d.message||'خطا'}); return; }
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); closePanel();
  });

  document.getElementById('btnSaveCategory').addEventListener('click', async function(){
    const ctx = window.__currentCategoryCtx; if (!ctx) return;
    const id = ctx.catId;
    await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'edit', editId:'category.'+id+'.title', text: document.getElementById('catTitle').value.trim()}) });
    await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'edit', editId:'category.'+id+'.subtitle', text: document.getElementById('catSubtitle').value.trim()}) });
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); closePanel();
  });
  document.getElementById('btnCancelCategory').addEventListener('click', closePanel);

  document.getElementById('btnDeleteCategory').addEventListener('click', async function(){
    const ctx = window.__currentCategoryCtx; if (!ctx) return;
    const ok = await uiConfirm({title:'تأیید', body:'آیا از حذف این دسته مطمئن هستید؟', danger:true});
    if (!ok) return;
    const payload = (ctx.catId != null) ? { action:'delete-category', id: ctx.catId } : { action:'delete-category', index: ctx.catIndex };
    const res = await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
    const d = await res.json();
    if (!d.success) { await uiAlert({title:'خطا', body: d.message||'خطا'}); return; }
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); closePanel();
  });

  document.getElementById('btnPanelAddCategory').addEventListener('click', function(){ openPanel(); showOnly(addCategoryForm); });
  document.getElementById('btnCancelAddCategory').addEventListener('click', closePanel);
  document.getElementById('btnConfirmAddCategory').addEventListener('click', async function(){
    const title = document.getElementById('newCatTitle').value.trim();
    const subtitle = document.getElementById('newCatSubtitle').value.trim();
    if (!title) { await uiAlert({title:'پیام', body:'عنوان خالی است'}); return; }
    await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'add-category', title:title, subtitle:subtitle}) });
    document.getElementById('newCatTitle').value=''; document.getElementById('newCatSubtitle').value='';
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); closePanel();
  });

  document.getElementById('btnPanelAddItem').addEventListener('click', async function(){
    openPanel(); showOnly(addItemForm);
    const sel = document.getElementById('newItemCategory'); sel.innerHTML='';
    menuDataCache = null; const menu = await loadMenuData();
    (menu?.categories||[]).forEach((c, i) => { const opt = document.createElement('option'); opt.value = (c.id != null ? c.id : i); opt.textContent = c.title || ('دسته '+(i+1)); sel.appendChild(opt); });
  });
  document.getElementById('btnCancelAddItem').addEventListener('click', closePanel);
  document.getElementById('btnConfirmAddItem').addEventListener('click', async function(){
    const name = document.getElementById('newItemName').value.trim();
    const price = document.getElementById('newItemPrice').value.trim();
    const desc = document.getElementById('newItemDesc').value.trim();
    const badge = document.getElementById('newItemBadge').value.trim();
    const catId = document.getElementById('newItemCategory').value;
    if (!name) { await uiAlert({title:'پیام', body:'نام خالی است'}); return; }
    await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'add-item', categoryId:catId, name:name, price:price, desc:desc, badge:badge}) });
    document.getElementById('newItemName').value=''; document.getElementById('newItemPrice').value=''; document.getElementById('newItemDesc').value=''; document.getElementById('newItemBadge').value='';
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); closePanel();
  });

  document.getElementById('btnCancelImage')?.addEventListener('click', closePanel);
  document.getElementById('btnUploadImage')?.addEventListener('click', async function(){
    const target = window.__currentImageTarget || '';
    const fileInput = document.getElementById('imageFileInput');
    if (!target) { await uiAlert({title:'پیام', body:'هدف نامشخص است'}); return; }
    if (!fileInput.files.length) { await uiAlert({title:'پیام', body:'فایل انتخاب نشده'}); return; }
    const type = (target === 'brand.logo' || target === 'brand.hero_image') ? 'logo' : (target.indexOf('category.') === 0 ? 'category' : 'product');
    const fd = new FormData(); fd.append('image', fileInput.files[0]); fd.append('type', type);
    const r1 = await fetch('api/upload.php', { method:'POST', credentials:'same-origin', body: fd });
    const d1 = await r1.json();
    if (!d1.success) { await uiAlert({title:'خطا', body: d1.message || 'خطا در آپلود'}); return; }
    const r2 = await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'set-image', target: target, path: d1.path }) });
    const d2 = await r2.json();
    if (!d2.success) { await uiAlert({title:'خطا', body: d2.message || 'خطا در ذخیره'}); return; }
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); closePanel();
  });

  document.getElementById('btnUploadLogo').addEventListener('click', async function(){
    const fileInput = document.getElementById('logoFile');
    if (!fileInput.files.length) { await uiAlert({title:'پیام', body:'فایل انتخاب نشده'}); return; }
    const fd = new FormData(); fd.append('image', fileInput.files[0]); fd.append('type','logo');
    const r1 = await fetch('api/upload.php', { method:'POST', credentials:'same-origin', body: fd });
    const d1 = await r1.json();
    if (!d1.success) { await uiAlert({title:'خطا', body: d1.message||'خطا'}); return; }
    await fetch('api/visual-edit.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action:'set-image', target:'brand.logo', path:d1.path}) });
    menuDataCache = null; iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now(); fileInput.value=''; closePanel();
  });

  ['itemPrice','newItemPrice'].forEach(function(id){
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', function(){ this.value = this.value.replace(/[^0-9]/g, ''); });
  });
})();
</script>
<?php endif; ?>

<script>
(function(){
  var backdrop = document.getElementById('uiModalBackdrop');
  var titleEl = document.getElementById('uiModalTitle');
  var bodyEl = document.getElementById('uiModalBody');
  var btnOk = document.getElementById('uiModalConfirm');
  var btnCancel = document.getElementById('uiModalCancel');
  if (!backdrop || !btnOk || !btnCancel) return;
  var resolver = null;
  function openModal(opts, resolve){
    titleEl.textContent = opts.title || 'تأیید';
    bodyEl.textContent = opts.body || '';
    btnOk.textContent = opts.okText || 'تأیید';
    btnOk.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
    btnCancel.textContent = opts.cancelText || 'انصراف';
    btnCancel.style.display = opts.hideCancel ? 'none' : '';
    resolver = resolve;
    backdrop.classList.add('is-open');
    backdrop.setAttribute('aria-hidden','false');
  }
  function closeModal(result){
    backdrop.classList.remove('is-open');
    backdrop.setAttribute('aria-hidden','true');
    if (resolver) { var r = resolver; resolver = null; r(result); }
  }
  btnOk.addEventListener('click', function(){ closeModal(true); });
  btnCancel.addEventListener('click', function(){ closeModal(false); });
  backdrop.addEventListener('click', function(e){ if (e.target === backdrop) closeModal(false); });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && backdrop.classList.contains('is-open')) closeModal(false); });
  window.uiConfirm = function(opts){ return new Promise(function(resolve){ openModal(opts, resolve); }); };
  window.uiAlert = function(opts){ return new Promise(function(resolve){ openModal({title: opts.title||'پیام', body: opts.body||'', okText: opts.okText||'باشه', hideCancel: true}, resolve); }); };
})();
</script>

<script>
(function(){
  document.addEventListener('click', async function(e){
    const btn = e.target.closest('#btnSaveAddress');
    if (!btn) return;
    e.preventDefault();
    const textEl = document.getElementById('addressText');
    const linkEl = document.getElementById('addressMapUrl');
    const text = textEl ? textEl.value.trim() : '';
    const link = linkEl ? linkEl.value.trim() : '';

    try {
      const r1 = await fetch('api/visual-edit.php', {
        method:'POST', credentials:'same-origin',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ action:'edit', editId:'contact.address', text: text })
      });
      const d1 = await r1.json();
      const r2 = await fetch('api/visual-edit.php', {
        method:'POST', credentials:'same-origin',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ action:'edit', editId:'contact.location_url', text: link })
      });
      const d2 = await r2.json();

      const iframe = document.getElementById('menuFrame');
      if (iframe) iframe.src = iframe.src.split('?')[0] + '?t=' + Date.now();

      const panel = document.getElementById('editorPanel');
      const backdrop = document.getElementById('editorSheetBackdrop');
      if (panel) panel.classList.remove('is-open');
      if (backdrop) backdrop.classList.remove('is-open');

      if (!(d1 && d1.success) || !(d2 && d2.success)) {
        alert('خطا در ذخیره: ' + ((d1 && d1.message) || (d2 && d2.message) || 'نامشخص'));
      }
    } catch(err) {
      alert('خطا در ارتباط با سرور');
    }
  }, true);
})();
</script>
</body>
</html>