'use strict';

(function () {
  const container = document.getElementById('menu-categories');
  if (!container) return;

  const ICONS_PATH = 'assets/icons/';
  const API_URL = '../../api/menu.php?slug=cafe-luce';

  async function loadMenu() {
    try {
      const res = await fetch(API_URL, { credentials: 'same-origin' });
      const data = await res.json();

      if (!data.success) throw new Error(data.message || 'خطا در خواندن منو');

      renderMenu(data);
    } catch (err) {
      console.error('خطا در خواندن منو:', err);
      container.innerHTML = `
        <div class="category-card">
          <p style="text-align:center; color: var(--text-muted);">
            متأسفانه منو در حال حاضر در دسترس نیست.
          </p>
        </div>
      `;
    }
  }

  function renderMenu(data) {
    container.innerHTML = '';

    // لوگوی کلاینت در هدر
    const brandImg = document.querySelector('.brand img');
    if (brandImg && data.client && data.client.logo) {
      brandImg.src = '../../' + data.client.logo;
    }

    const categories = data.categories || [];

    if (!categories.length) {
      container.innerHTML = `
        <div class="category-card">
          <p style="text-align:center; color: var(--text-muted);">
            هنوز دسته‌بندی‌ای ثبت نشده.
          </p>
        </div>
      `;
      return;
    }

    categories.forEach((category) => {
      const card = document.createElement('div');
      card.className = 'category-card';

      const header = document.createElement('div');
      header.className = 'category-card__header';

      const icon = document.createElement('img');
      icon.className = 'category-card__icon';
      icon.src = category.icon
        ? '../../' + category.icon
        : ICONS_PATH + category.id + '.webp';
      icon.alt = category.name || '';
      icon.loading = 'lazy';
      icon.onerror = function () {
        this.style.display = 'none';
      };

      const title = document.createElement('h2');
      title.className = 'category-card__title';
      title.textContent = category.name || '';

      header.appendChild(icon);
      header.appendChild(title);
      card.appendChild(header);

      const items = category.items || [];
      if (items.length === 0) {
        const empty = document.createElement('p');
        empty.style.cssText = 'text-align:center; color:var(--text-dim); font-size:.8rem; padding:.5rem 0;';
        empty.textContent = 'آیتمی در این دسته وجود ندارد.';
        card.appendChild(empty);
      } else {
        items.forEach((item) => {
          const row = document.createElement('div');
          row.className = 'menu-item';

          const info = document.createElement('div');
          info.className = 'menu-item__info';

          const name = document.createElement('div');
          name.className = 'menu-item__name';
          name.textContent = item.name || '';

          const desc = document.createElement('div');
          desc.className = 'menu-item__desc';
          desc.textContent = item.description || '';

          info.appendChild(name);
          if (item.description) info.appendChild(desc);

          const price = document.createElement('div');
          price.className = 'menu-item__price';
          price.textContent = formatPrice(item.price) + ' تومان';

          row.appendChild(info);
          row.appendChild(price);
          card.appendChild(row);
        });
      }

      container.appendChild(card);
    });
  }

  function formatPrice(value) {
    if (value === null || value === undefined || value === '') return '۰';
    let clean = String(value).replace(/\D/g, '');
    if (clean === '') return '۰';
    return clean.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  loadMenu();

  const header = document.getElementById('siteHeader');
  if (header) {
    const update = () => header.classList.toggle('scrolled', window.scrollY > 10);
    window.addEventListener('scroll', update, { passive: true });
    update();
  }
})();