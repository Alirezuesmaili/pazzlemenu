'use strict';

let TICKETS = [];

document.addEventListener('DOMContentLoaded', () => {
  loadTickets();
  document.getElementById('btnNewTicket')?.addEventListener('click', openNewTicketForm);
});

/* ===== بارگذاری تیکت‌ها ===== */
async function loadTickets() {
  const container = document.getElementById('ticketsContainer');
  if (!container) return;

  container.innerHTML = '<p class="muted">در حال بارگذاری...</p>';

  try {
    const res = await fetch('api/tickets.php', { credentials: 'same-origin' });
    const data = await res.json();

    if (!data.success) throw new Error(data.message || 'خطا');

    TICKETS = data.tickets || [];
    renderTickets();
  } catch (err) {
    console.error(err);
    container.innerHTML = `<p class="muted">خطا در بارگذاری تیکت‌ها: ${escapeHtml(err.message)}</p>`;
  }
}

/* ===== نمایش تیکت‌ها ===== */
function renderTickets() {
  const container = document.getElementById('ticketsContainer');
  if (!container) return;

  container.innerHTML = '';

  if (!TICKETS.length) {
    container.innerHTML = '<p class="muted">هنوز تیکتی ارسال نکرده‌اید.</p>';
    return;
  }

  TICKETS.forEach((t) => {
    const card = document.createElement('section');
    card.className = 'menu-category ticket-card';

    const statusLabel = {
      open: 'در انتظار پاسخ',
      answered: 'پاسخ داده شده',
      closed: 'بسته شده'
    }[t.status] || t.status;

    const statusClass = `ticket-status ticket-status--${t.status}`;

    card.innerHTML = `
      <div class="menu-category__header">
        <div class="menu-category__title">
          <h2>${escapeHtml(t.subject)}</h2>
          <span class="${statusClass}">${statusLabel}</span>
        </div>
        <div class="menu-category__actions">
          <span class="muted" style="font-size:.75rem">${escapeHtml(t.created_at || '')}</span>
        </div>
      </div>
      <div class="ticket-body">
        <p>${escapeHtml(t.body)}</p>
      </div>
      ${t.reply ? `
        <div class="ticket-reply">
          <strong>پاسخ پشتیبانی:</strong>
          <p>${escapeHtml(t.reply)}</p>
          ${t.replied_at ? `<span class="muted" style="font-size:.72rem">${escapeHtml(t.replied_at)}</span>` : ''}
        </div>
      ` : ''}
    `;

    container.appendChild(card);
  });
}

/* ===== فرم تیکت جدید ===== */
function openNewTicketForm() {
  const container = document.getElementById('ticketsContainer');
  if (!container) return;

  const form = document.createElement('section');
  form.className = 'menu-category';
  form.innerHTML = `
    <div class="menu-category__header">
      <h2>تیکت جدید</h2>
      <button class="btn btn-secondary btn-small" id="btnCancelTicket">انصراف</button>
    </div>
    <form id="newTicketForm" class="form-grid">
      <label>موضوع
        <input type="text" name="subject" required>
      </label>
      <label style="grid-column:1/-1">متن پیام
        <textarea name="body" rows="4" required></textarea>
      </label>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">ارسال تیکت</button>
      </div>
    </form>
  `;

  container.prepend(form);

  form.querySelector('#btnCancelTicket')?.addEventListener('click', () => form.remove());

  form.querySelector('#newTicketForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const payload = {
      action: 'create_ticket',
      subject: fd.get('subject'),
      body: fd.get('body')
    };

    const ok = await apiCall(payload);
    if (ok) {
      form.remove();
      await loadTickets();
    }
  });
}

/* ===== API ===== */
async function apiCall(payload) {
  try {
    const res = await fetch('api/tickets.php', {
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