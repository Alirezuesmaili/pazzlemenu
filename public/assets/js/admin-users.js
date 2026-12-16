'use strict';

let USERS = [];
let PLAN = null;

document.addEventListener('DOMContentLoaded', () => {
  loadUsers();
  document.getElementById('btnAddUser')?.addEventListener('click', addCashier);
});

/* ===== آیکون‌ها ===== */
const ICONS = {
  save: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>',
  del: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>'
};

/* ===== بارگذاری کاربران ===== */
async function loadUsers() {
  const container = document.getElementById('usersContainer');
  if (!container) return;

  container.innerHTML = '<p class="muted">در حال بارگذاری...</p>';

  try {
    const res = await fetch('api/users.php', { credentials: 'same-origin' });
    const data = await res.json();

    if (!data.success) throw new Error(data.message || 'خطا');

    USERS = data.users || [];
    PLAN = data.plan || {};
    renderUsers();
  } catch (err) {
    console.error(err);
    container.innerHTML = `<p class="muted">خطا در بارگذاری کاربران: ${escapeHtml(err.message)}</p>`;
  }
}

/* ===== نمایش کاربران ===== */
function renderUsers() {
  const container = document.getElementById('usersContainer');
  if (!container) return;

  container.innerHTML = '';

  if (!USERS.length) {
    container.innerHTML = '<p class="muted">هنوز کاربری ثبت نشده.</p>';
    return;
  }

  // نمایش دکمه‌ی ساخت صندوق‌دار فقط اگر پلن اجازه بدهد
  const addBtn = document.getElementById('btnAddUser');
  if (addBtn) {
    addBtn.style.display = PLAN?.allow_cashier ? '' : 'none';
  }

  // متن شمارش
  const cashiersCount = USERS.filter(u => u.role === 'cashier').length;
  const maxCashiers = PLAN?.max_cashiers;
  const countText = maxCashiers === null
    ? `${cashiersCount} صندوق‌دار (نامحدود)`
    : `${cashiersCount} از ${maxCashiers} صندوق‌دار`;

  const header = document.createElement('p');
  header.className = 'muted';
  header.style.marginBottom = '12px';
  header.textContent = countText;
  container.appendChild(header);

  const table = document.createElement('table');
  table.className = 'items-table';
  table.innerHTML = `
    <thead>
      <tr>
        <th>نام کاربری</th>
        <th>نقش</th>
        <th>وضعیت</th>
        <th>آخرین ورود</th>
        <th></th>
      </tr>
    </thead>
    <tbody></tbody>
  `;

  const tbody = table.querySelector('tbody');

  USERS.forEach((u) => {
    const tr = document.createElement('tr');
    tr.dataset.userId = u.id;

    // ادمین اصلی: فقط خواندنی (غیرقابل ویرایش/حذف)
    const isMainAdmin = u.role === 'admin';

    tr.innerHTML = `
      <td><input type="text" class="input-inline" value="${escapeHtml(u.username)}" disabled></td>
      <td>${isMainAdmin ? '<strong>ادمین اصلی</strong>' : 'صندوق‌دار'}</td>
      <td>
        ${isMainAdmin
          ? '<span class="muted">همیشه فعال</span>'
          : `<select class="input-inline" data-field="is_active">
               <option value="1" ${u.is_active == 1 ? 'selected' : ''}>فعال</option>
               <option value="0" ${u.is_active == 0 ? 'selected' : ''}>غیرفعال</option>
             </select>`
        }
      </td>
      <td>${escapeHtml(u.last_login || '-')}</td>
      <td class="actions">
        ${isMainAdmin
          ? '<span class="muted">—</span>'
          : `<button class="btn-icon btn-save" title="ذخیره">${ICONS.save}</button>
             <button class="btn-icon btn-delete" title="حذف">${ICONS.del}</button>`
        }
      </td>
    `;

    tbody.appendChild(tr);

    if (!isMainAdmin) {
      tr.querySelector('.btn-save')?.addEventListener('click', (e) => saveCashierRow(tr, u.id, e.currentTarget));
      tr.querySelector('.btn-delete')?.addEventListener('click', () => deleteCashier(u.id, u.username));
    }
  });

  container.appendChild(table);
}

/* ===== عملیات ===== */
async function addCashier() {
  const username = prompt('نام کاربری صندوق‌دار جدید:');
  if (!username || !username.trim()) return;

  const password = prompt('رمز عبور (حداقل ۶ کاراکتر):');
  if (!password || password.length < 6) {
    alert('رمز عبور باید حداقل ۶ کاراکتر باشد.');
    return;
  }

  const ok = await apiCall({ action: 'create_user', username: username.trim(), password });
  if (ok) await loadUsers();
}

async function saveCashierRow(row, userId, btn) {
  const isActive = parseInt(row.querySelector('select[data-field="is_active"]').value, 10);
  const newPassword = prompt('رمز عبور جدید (خالی = بدون تغییر):') || '';

  if (btn) btn.disabled = true;

  const ok = await apiCall({
    action: 'update_user',
    id: userId,
    is_active: isActive,
    password: newPassword
  });

  if (btn) btn.disabled = false;

  if (ok) {
    row.classList.add('is-saved');
    setTimeout(() => row.classList.remove('is-saved'), 1200);
  }
}

async function deleteCashier(id, username) {
  if (!confirm(`صندوق‌دار «${username}» حذف شود؟`)) return;

  const ok = await apiCall({ action: 'delete_user', id });
  if (ok) await loadUsers();
}

/* ===== API ===== */
async function apiCall(payload) {
  try {
    const res = await fetch('api/users.php', {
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