'use strict';

/* ============================================================
   کافه لوچه — منطق پنل ادمین
   ============================================================ */

let menuData = null;

// اجرا بعد از بارگذاری کامل صفحه
window.addEventListener('load', async () => {
  // بررسی احراز هویت
  try {
    const authRes = await fetch('check_auth.php');
    if (!authRes.ok) { window.location.href = 'login.php'; return; }
  } catch (e) {
    window.location.href = 'login.php';
    return;
  }

  initTabs();
  loadMenuData();
  loadSettings();

  document.getElementById('btn-add-category')?.addEventListener('click', addCategory);
  document.getElementById('btn-save-json')?.addEventListener('click', saveMenu);
  document.getElementById('btn-reload')?.addEventListener('click', loadMenuData);
  document.getElementById('btn-save-settings')?.addEventListener('click', saveSettings);
});

/* ===== تب‌ها ===== */
function initTabs() {
  const tabs = document.querySelectorAll('.tab');
  const panels = document.querySelectorAll('.tab-panel');

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const target = tab.dataset.tab;

      tabs.forEach((t) => t.classList.remove('is-active'));
      panels.forEach((p) => p.classList.remove('is-active'));

      tab.classList.add('is-active');
      document.getElementById('tab-' + target)?.classList.add('is-active');
    });
  });
}

/* ===== بارگذاری منو ===== */
async function loadMenuData() {
  try {
    const res = await fetch('menu.json?t=' + Date.now());
    menuData = await res.json();
    renderAdminUI();
  } catch (error) {
    console.error('خطا در خواندن menu.json:', error);
    showToast('خطا در خواندن فایل منو');
  }
}

/* ===== بارگذاری تنظیمات ===== */
async function loadSettings() {
  try {
    const res = await fetch('settings.json?t=' + Date.now());
    if (!res.ok) return;
    const data = await res.json();

    const nameInput = document.getElementById('setting-name');
    const descInput = document.getElementById('setting-desc');

    if (nameInput && data.name) nameInput.value = data.name;
    if (descInput && data.desc !== undefined) descInput.value = data.desc;
  } catch (e) {
    console.error('خطا در بارگذاری تنظیمات:', e);
  }
}

/* ===== رندر UI ===== */
function renderAdminUI() {
  const container = document.getElementById('admin-categories');
  if (!container || !menuData) return;

  container.innerHTML = '';

  if (!menuData.categories || menuData.categories.length === 0) {
    container.innerHTML = `
      <div class="category-card-admin">
        <p style="text-align:center; color:var(--text-muted);">
          هنوز دسته‌بندی‌ای وجود ندارد. روی «+ دسته‌بندی جدید» کلیک کنید.
        </p>
      </div>
    `;
    return;
  }

  menuData.categories.forEach((category, catIndex) => {
    const card = document.createElement('div');
    card.className = 'category-card-admin';

    card.innerHTML = `
      <div class="category-card-admin__header">
        <h2>${escapeHtml(category.name || '')}</h2>
        <button class="btn-add-item" data-cat="${catIndex}">+ افزودن آیتم</button>
      </div>
      <div class="items-container" id="items-container-${catIndex}"></div>
    `;

    container.appendChild(card);

    card.querySelector('.btn-add-item').addEventListener('click', () => addItem(catIndex));

    const itemsContainer = document.getElementById('items-container-' + catIndex);
    renderItemsForCategory(itemsContainer, category.items || [], catIndex);
  });
}

function renderItemsForCategory(container, items, catIndex) {
  container.innerHTML = '';

  if (items.length === 0) {
    const empty = document.createElement('p');
    empty.style.cssText = 'text-align:center; color:var(--text-dim); font-size:.8rem; padding:.5rem 0;';
    empty.textContent = 'آیتمی وجود ندارد.';
    container.appendChild(empty);
    return;
  }

  items.forEach((item, itemIndex) => {
    const row = document.createElement('div');
    row.className = 'item-row';

    row.innerHTML = `
      <div class="input-group input-name-group">
        <label>نام آیتم</label>
        <input type="text" class="input-name" placeholder="نام" value="${escapeHtml(item.name || '')}">
      </div>
      <div class="input-group input-desc-group">
        <label>توضیحات</label>
        <input type="text" class="input-desc" placeholder="توضیحات" value="${escapeHtml(item.desc || '')}">
      </div>
      <div class="input-group input-price-group">
        <label>قیمت</label>
        <input type="text" class="input-price" placeholder="قیمت" value="${escapeHtml(item.price || '')}">
      </div>
      <button class="btn-delete-item" title="حذف">✕</button>
    `;

    row.querySelector('.input-name').addEventListener('input', (e) => {
      menuData.categories[catIndex].items[itemIndex].name = e.target.value;
    });

    row.querySelector('.input-desc').addEventListener('input', (e) => {
      menuData.categories[catIndex].items[itemIndex].desc = e.target.value;
    });

    row.querySelector('.input-price').addEventListener('input', (e) => {
      const formatted = formatPriceInput(e.target.value);
      e.target.value = formatted;
      menuData.categories[catIndex].items[itemIndex].price = formatted;
    });

    row.querySelector('.btn-delete-item').addEventListener('click', () => deleteItem(catIndex, itemIndex));

    container.appendChild(row);
  });
}

/* ===== عملیات ===== */
function addCategory() {
  const name = prompt('نام دسته‌بندی جدید (مثلاً: بستنی):');
  if (!name || name.trim() === '') return;

  const id = name.trim()
    .toLowerCase()
    .replace(/\s+/g, '-')
    .replace(/[^a-z0-9-]/g, '');

  if (!id) {
    showToast('نام دسته‌بندی معتبر نیست');
    return;
  }

  menuData.categories.push({
    id: id,
    name: name.trim(),
    items: []
  });

  renderAdminUI();
  showToast('دسته‌بندی جدید ساخته شد');
}

function addItem(catIndex) {
  if (!menuData.categories[catIndex]) return;
  if (!menuData.categories[catIndex].items) menuData.categories[catIndex].items = [];

  menuData.categories[catIndex].items.push({
    name: '',
    desc: '',
    price: ''
  });

  renderAdminUI();
}

function deleteItem(catIndex, itemIndex) {
  if (!menuData.categories[catIndex]) return;
  if (!confirm('این آیتم حذف شود؟')) return;

  menuData.categories[catIndex].items.splice(itemIndex, 1);
  renderAdminUI();
}

/* ===== ذخیره ===== */
async function saveMenu() {
  try {
    const res = await fetch('save_menu.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(menuData)
    });

    if (!res.ok) throw new Error('HTTP ' + res.status);
    showToast('تغییرات با موفقیت ذخیره شد!');
  } catch (error) {
    console.error('خطا در ذخیره:', error);
    showToast('خطا در ذخیره تغییرات');
  }
}

async function saveSettings() {
  const name = document.getElementById('setting-name')?.value || '';
  const desc = document.getElementById('setting-desc')?.value || '';

  try {
    const res = await fetch('save_settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ name, desc })
    });

    if (!res.ok) throw new Error('HTTP ' + res.status);
    showToast('تنظیمات ذخیره شد');
  } catch (error) {
    console.error('خطا:', error);
    showToast('خطا در ذخیره تنظیمات');
  }
}

/* ===== کمکی ===== */
function formatPriceInput(value) {
  const clean = String(value).replace(/\D/g, '');
  if (clean === '') return '';
  return clean.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function showToast(message) {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 2500);
}