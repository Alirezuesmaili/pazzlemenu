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
    container.innerHTML = `<p class="muted">خطا در بارگذاری منو: ${err.message}</p>`;
  }
}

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
          <button class="btn-icon btn-save" title="ذخیره">💾</button>
          <button class="btn-icon btn-delete" title="حذف">🗑</button>
        </td>
      </tr>
    `).join('');

    card.innerHTML = `
      <div class="menu-category__header">
        <h2>${escapeHtml(cat.name || '')}</h2>
        <div class="menu-category__actions">
          <button class="btn btn-primary btn-small btn-add-item" data-cat="${cat.id}">+ آیتم جدید</button>
          <button class="btn btn-danger btn-small btn-delete-cat" data-cat="${cat.id}">حذف دسته</button>
        </div>
      </div>
      <table class="items-table">
        <thead>
          <tr>
            <th>نام</th>
            <th>توضیح</th>
            <th>قیمت</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          ${itemsHtml || '<tr><td colspan="4" class="muted">آیتمی وجود ندارد.</td></tr>'}
        </tbody>
      </table>
    `;

    container.appendChild(card);

    // رویدادهای دسته
    card.querySelector('.btn-add-item')?.addEventListener('click', () => addItem(cat.id));
    card.querySelector('.btn-delete-cat')?.addEventListener('click', () => deleteCategory(cat.id, cat.name));

    // رویدادهای آیتم‌ها
    card.querySelectorAll('tr[data-item-id]').forEach((row) => {
      const itemId = row.dataset.itemId;
      row.querySelector('.btn-save')?.addEventListener('click', () => updateItem(row, itemId));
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

async function addItem(catId) {
  const name = prompt('نام آیتم:');
  if (!name || !name.trim()) return;

  const description = prompt('توضیحات (اختیاری):') || '';
  const priceStr = prompt('قیمت (تومان):') || '0';
  const price = parseInt(priceStr.replace(/\D/g, ''), 10) || 0;

  await apiCall({ action: 'create_item', category_id: catId, name: name.trim(), description, price });
  await loadMenu();
}

async function updateItem(row, itemId) {
  const name = row.querySelector('input[data-field="name"]').value.trim();
  const description = row.querySelector('input[data-field="description"]').value.trim();
  const price = parseInt(row.querySelector('input[data-field="price"]').value.replace(/\D/g, ''), 10) || 0;

  if (!name) {
    alert('نام نمی‌تواند خالی باشد.');
    return;
  }

  await apiCall({ action: 'update_item', id: itemId, name, description, price });
}

async function deleteItem(itemId) {
  if (!confirm('این آیتم حذف شود؟')) return;
  await apiCall({ action: 'delete_item', id: itemId });
  await loadMenu();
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