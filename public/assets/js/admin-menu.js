'use strict';

let MENU = [];
let PLAN = null;

document.addEventListener('DOMContentLoaded', () => {
  loadMenu();
  document.getElementById('btnAddCategory')?.addEventListener('click', addCategory);
});

/* ===== بارگذاری منو ===== */
async function loadMenu() {
  const container = document.getElementById('menuContainer');
  if (!container) return;

  container.innerHTML = '<p class="muted">در حال بارگذاری...</p>';

  try {
    const res = await fetch('api/menu.php', { credentials: 'same-origin' });
    const data = await res.json();

    if (!data.success) throw new Error(data.message || 'خطا');

    MENU = data.categories || [];
    PLAN = data.plan || {};
    renderMenu();
  } catch (err) {
    console.error(err);
    container.innerHTML = `<p class="muted">خطا در بارگذاری منو: ${escapeHtml(err.message)}</p>`;
  }
}

/* ===== آیکون‌ها ===== */
const ICONS = {
  save: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>',
  del: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>',
  img: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>',
  plus: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>'
};

/* ===== نمایش منو ===== */
function renderMenu() {
  const container = document.getElementById('menuContainer');
  if (!container) return;

  container.innerHTML = '';

  if (!MENU.length) {
    container.innerHTML = '<p class="muted">هنوز دسته‌بندی‌ای وجود ندارد. روی «+ دسته‌بندی جدید» کلیک کنید.</p>';
    return;
  }

  MENU.forEach((cat) => {
    const card = document.createElement('section');
    card.className = 'menu-category';

    const itemsHtml = (cat.items || []).map((item) => `
      <tr data-item-id="${item.id}">
        <td><input type="text" class="input-inline" value="${escapeHtml(item.name || '')}" data-field="name"></td>
        <td><input type="text" class="input-inline" value="${escapeHtml(item.description || '')}" data-field="description"></td>
        <td><input type="number" class="input-inline input-price" value="${item.price ?? 0}" data-field="price"></td>
        <td class="actions">
          <button class="btn-icon btn-save" title="ذخیره">${ICONS.save}</button>
          <button class="btn-icon btn-delete" title="حذف">${ICONS.del}</button>
        </td>
      </tr>
    `).join('');

    const uploadHtml = PLAN?.allow_images && PLAN?.theme_capabilities?.supports_category_images && PLAN?.theme_capabilities?.supports_category_images
      ? `<label class="btn btn-secondary btn-small btn-upload">
           ${ICONS.img} آپلود عکس
           <input type="file" accept="image/*" hidden data-cat="${cat.id}">
         </label>`
      : '';

    card.innerHTML = `
      <div class="menu-category__header">
        <div class="menu-category__title">
          ${cat.icon ? `<img src="../${escapeHtml(cat.icon)}" alt="" class="cat-thumb">` : ''}
          <h2>${escapeHtml(cat.name || '')}</h2>
        </div>
        <div class="menu-category__actions">
          ${uploadHtml}
          <button class="btn btn-primary btn-small btn-add-item" data-cat="${cat.id}">${ICONS.plus} آیتم جدید</button>
          <button class="btn btn-danger btn-small btn-delete-cat" data-cat="${cat.id}">${ICONS.del} حذف دسته</button>
        </div>
      </div>
      <table class="items-table">
        <thead>
          <tr><th>نام</th><th>توضیح</th><th>قیمت</th><th></th></tr>
        </thead>
        <tbody>
          ${itemsHtml || '<tr><td colspan="4" class="muted">آیتمی وجود ندارد.</td></tr>'}
        </tbody>
      </table>
    `;

    container.appendChild(card);

    // دکمه‌های دسته
    card.querySelector('.btn-add-item')?.addEventListener('click', () => addItem(cat.id));
    card.querySelector('.btn-delete-cat')?.addEventListener('click', () => deleteCategory(cat.id, cat.name));

    // آپلود عکس
    const fileInput = card.querySelector('.btn-upload input[type=file]');
    if (fileInput) {
      fileInput.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (file) uploadCategoryImage(cat.id, file);
      });
    }

    // رویدادهای آیتم‌ها
    card.querySelectorAll('tr[data-item-id]').forEach((row) => {
      const itemId = row.dataset.itemId;
      row.querySelector('.btn-save')?.addEventListener('click', (e) => updateItem(row, itemId, e.currentTarget));
      row.querySelector('.btn-delete')?.addEventListener('click', () => deleteItem(itemId));
    });
  });
}

/* ===== عملیات ===== */
async function addCategory() {
  const name = prompt('نام دسته‌بندی جدید:');
  if (!name || !name.trim()) return;

  await apiCall({ action: 'create_category', name: name.trim() });
  await loadMenu();
}

async function deleteCategory(id, name) {
  if (!confirm(`دسته «${name}» حذف شود؟`)) return;
  await apiCall({ action: 'delete_category', id });
  await loadMenu();
}

function addItem(catId) {
  const card = document.querySelector(`.menu-category [data-cat="${catId}"]`)?.closest('.menu-category');
  if (!card) return;

  const tbody = card.querySelector('.items-table tbody');
  if (!tbody) return;

  // اگر ردیف خالی قبلاً هست، فوکوس کن
  const existingNew = tbody.querySelector('tr[data-item-id="new"]');
  if (existingNew) {
    existingNew.querySelector('input[data-field="name"]')?.focus();
    return;
  }

  // حذف پیام «آیتمی وجود ندارد»
  const emptyRow = tbody.querySelector('tr td[colspan]');
  if (emptyRow) emptyRow.parentElement.remove();

  const tr = document.createElement('tr');
  tr.dataset.itemId = 'new';
  tr.dataset.categoryId = catId;
  tr.innerHTML = `
    <td><input type="text" class="input-inline" placeholder="نام آیتم" data-field="name"></td>
    <td><input type="text" class="input-inline" placeholder="توضیحات" data-field="description"></td>
    <td><input type="number" class="input-inline input-price" placeholder="قیمت" value="0" data-field="price"></td>
    <td class="actions">
      <button class="btn-icon btn-save" title="ذخیره">${ICONS.save}</button>
      <button class="btn-icon btn-delete" title="انصراف">${ICONS.del}</button>
    </td>
  `;

  tbody.appendChild(tr);

  tr.querySelector('.btn-save')?.addEventListener('click', (e) => saveNewItem(tr, catId, e.currentTarget));
  tr.querySelector('.btn-delete')?.addEventListener('click', () => tr.remove());

  tr.querySelector('input[data-field="name"]')?.focus();
}

async function saveNewItem(row, catId, btn) {
  const name = row.querySelector('input[data-field="name"]').value.trim();
  const description = row.querySelector('input[data-field="description"]').value.trim();
  const price = parseInt(row.querySelector('input[data-field="price"]').value.replace(/\D/g, ''), 10) || 0;

  if (!name) {
    alert('نام آیتم نمی‌تواند خالی باشد.');
    row.querySelector('input[data-field="name"]')?.focus();
    return;
  }

  if (btn) btn.disabled = true;

  const ok = await apiCall({
    action: 'create_item',
    category_id: catId,
    name,
    description,
    price
  });

  if (btn) btn.disabled = false;

  if (ok) {
    await loadMenu();
  }
}

async function updateItem(row, itemId, btn) {
  const name = row.querySelector('input[data-field="name"]').value.trim();
  const description = row.querySelector('input[data-field="description"]').value.trim();
  const price = parseInt(row.querySelector('input[data-field="price"]').value.replace(/\D/g, ''), 10) || 0;

  if (!name) {
    alert('نام نمی‌تواند خالی باشد.');
    return;
  }

  if (btn) btn.disabled = true;

  const ok = await apiCall({ action: 'update_item', id: itemId, name, description, price });

  if (btn) btn.disabled = false;

  if (ok) {
    // بعد از ذخیره، سبز کردن ردیف
    row.classList.add('is-saved');
    setTimeout(() => row.classList.remove('is-saved'), 1200);
  }
}

async function deleteItem(itemId) {
  if (!confirm('این آیتم حذف شود؟')) return;
  await apiCall({ action: 'delete_item', id: itemId });
  await loadMenu();
}

async function uploadCategoryImage(catId, file) {
  const form = new FormData();
  form.append('image', file);

  try {
    const res = await fetch('api/upload.php', {
      method: 'POST',
      credentials: 'same-origin',
      body: form
    });

    const data = await res.json();

    if (!data.success) {
      alert(data.message || 'خطا در آپلود تصویر');
      return;
    }

    // ذخیره‌ی مسیر تصویر روی دسته‌بندی
    const ok = await apiCall({ action: 'update_category', id: catId, name: findCategoryName(catId), icon: data.path });
    if (ok) {
      await loadMenu();
    }
  } catch (err) {
    console.error(err);
    alert('خطا در آپلود تصویر');
  }
}

function findCategoryName(catId) {
  const cat = MENU.find((c) => String(c.id) === String(catId));
  return cat ? cat.name : '';
}

/* ===== API ===== */
async function apiCall(payload) {
  try {
    const res = await fetch('api/menu.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (!data.success) {
      alert(data.message || 'خطا در انجام عملیات');
      return false;
    }
    return true;
  } catch (err) {
    console.error(err);
    alert('خطا در ارتباط با سرور');
    return false;
  }
}

/* ===== کمکی ===== */
function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}