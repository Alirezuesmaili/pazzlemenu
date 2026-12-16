'use strict';

let ORDERS = [];

document.addEventListener('DOMContentLoaded', () => {
  loadOrders();
});

/* ===== آیکون‌ها ===== */
const ICONS = {
  refresh: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>'
};

const STATUS_LABELS = {
  pending:   { label: 'در انتظار',   color: '#f59e0b', bg: '#fef3c7' },
  preparing: { label: 'در حال آماده‌سازی', color: '#3b82f6', bg: '#dbeafe' },
  served:    { label: 'سرو شده',     color: '#10b981', bg: '#d1fae5' },
  paid:      { label: 'پرداخت شده',  color: '#6b7280', bg: '#f3f4f6' },
  cancelled: { label: 'لغو شده',     color: '#ef4444', bg: '#fee2e2' }
};

/* ===== بارگذاری سفارش‌ها ===== */
async function loadOrders() {
  const container = document.getElementById('ordersContainer');
  if (!container) return;

  container.innerHTML = '<p class="muted">در حال بارگذاری...</p>';

  try {
    const res = await fetch('api/orders.php', { credentials: 'same-origin' });
    const data = await res.json();

    if (!data.success) throw new Error(data.message || 'خطا');

    ORDERS = data.orders || [];
    renderOrders();
  } catch (err) {
    console.error(err);
    container.innerHTML = `<p class="muted">خطا در بارگذاری سفارش‌ها: ${escapeHtml(err.message)}</p>`;
  }
}

/* ===== نمایش سفارش‌ها ===== */
function renderOrders() {
  const container = document.getElementById('ordersContainer');
  if (!container) return;

  container.innerHTML = '';

  if (!ORDERS.length) {
    container.innerHTML = '<p class="muted">هنوز سفارشی ثبت نشده.</p>';
    return;
  }

  const toolbar = document.createElement('div');
  toolbar.className = 'menu-header';
  toolbar.innerHTML = `
    <span class="muted">${ORDERS.length} سفارش</span>
    <button class="btn btn-secondary btn-small" id="btnRefresh">${ICONS.refresh} بارگذاری مجدد</button>
  `;
  container.appendChild(toolbar);
  toolbar.querySelector('#btnRefresh')?.addEventListener('click', loadOrders);

  ORDERS.forEach((o) => {
    const card = document.createElement('section');
    card.className = 'menu-category';

    const statusInfo = STATUS_LABELS[o.status] || { label: o.status, color: '#6b7280', bg: '#f3f4f6' };

    const itemsHtml = (o.items || []).map((item) => `
      <li>${escapeHtml(item.item_name)} × ${item.quantity} — ${formatPrice(item.price * item.quantity)} تومان</li>
    `).join('');

    card.innerHTML = `
      <div class="menu-category__header">
        <div class="menu-category__title">
          <h2>سفارش #${o.id}</h2>
          <span style="display:inline-block;padding:2px 10px;border-radius:999px;font-size:.72rem;font-weight:700;color:${statusInfo.color};background:${statusInfo.bg};">${statusInfo.label}</span>
        </div>
        <div class="menu-category__actions">
          <select class="input-inline" data-order-id="${o.id}" style="width:auto;">
            ${Object.entries(STATUS_LABELS).map(([key, val]) =>
              `<option value="${key}" ${o.status === key ? 'selected' : ''}>${val.label}</option>`
            ).join('')}
          </select>
        </div>
      </div>
      <div class="order-meta">
        <span>میز: <strong>${escapeHtml(o.table_number || '-')}</strong></span>
        <span>زمان: <strong>${escapeHtml(o.created_at || '-')}</strong></span>
        <span>جمع: <strong>${formatPrice(o.total)} تومان</strong></span>
      </div>
      ${itemsHtml ? `<ul class="order-items">${itemsHtml}</ul>` : '<p class="muted">آیتمی ثبت نشده.</p>'}
    `;

    container.appendChild(card);

    const select = card.querySelector('select[data-order-id]');
    select?.addEventListener('change', (e) => changeStatus(o.id, e.target.value));
  });
}

/* ===== تغییر وضعیت ===== */
async function changeStatus(orderId, status) {
  try {
    const res = await fetch('api/orders.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'update_status', id: orderId, status })
    });

    const data = await res.json();
    if (!data.success) {
      alert(data.message || 'خطا در تغییر وضعیت');
      return;
    }

    await loadOrders();
  } catch (err) {
    console.error(err);
    alert('خطا در ارتباط با سرور');
  }
}

/* ===== کمکی ===== */
function formatPrice(value) {
  if (value === null || value === undefined) return '۰';
  const clean = String(value).replace(/\D/g, '');
  if (clean === '') return '۰';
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