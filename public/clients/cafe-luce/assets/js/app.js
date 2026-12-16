'use strict';

/* ============================================================
   کافه لوچه — منطق مشتری
   خواندن menu.json و نمایش دسته‌بندی‌ها و آیتم‌ها
   ============================================================ */

(function () {
  const container = document.getElementById('menu-categories');
  if (!container) return;

  // مسیر فایل‌های تصویر
  const ICONS_PATH = 'assets/icons/';

  // بارگذاری منو
  async function loadMenu() {
    try {
      const res = await fetch('menu.json?t=' + Date.now());
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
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

  // نمایش منو
  function renderMenu(data) {
    container.innerHTML = '';

    if (!data || !Array.isArray(data.categories) || data.categories.length === 0) {
      container.innerHTML = `
        <div class="category-card">
          <p style="text-align:center; color: var(--text-muted);">
            هنوز دسته‌بندی‌ای ثبت نشده.
          </p>
        </div>
      `;
      return;
    }

    data.categories.forEach((category) => {
      const card = document.createElement('div');
      card.className = 'category-card';

      // هدر دسته‌بندی
      const header = document.createElement('div');
      header.className = 'category-card__header';

      // آیکون
      const icon = document.createElement('img');
      icon.className = 'category-card__icon';
      icon.src = ICONS_PATH + category.id + '.webp';
      icon.alt = category.name || '';
      icon.loading = 'lazy';
      icon.onerror = function () {
        // اگر تصویر پیدا نشد، آیکون پیش‌فرض
        this.style.display = 'none';
      };

      // عنوان
      const title = document.createElement('h2');
      title.className = 'category-card__title';
      title.textContent = category.name || '';

      header.appendChild(icon);
      header.appendChild(title);
      card.appendChild(header);

      // آیتم‌ها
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
          desc.textContent = item.desc || '';

          info.appendChild(name);
          if (item.desc) info.appendChild(desc);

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

  // فرمت قیمت (اضافه کردن کاما)
  function formatPrice(value) {
    if (value === null || value === undefined || value === '') return '۰';
    let clean = String(value).replace(/\D/g, '');
    if (clean === '') return '۰';
    return clean.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  // شروع
  loadMenu();

  // هدر: تغییر حالت با اسکرول
  const header = document.getElementById('siteHeader');
  if (header) {
    const update = () => header.classList.toggle('scrolled', window.scrollY > 10);
    window.addEventListener('scroll', update, { passive: true });
    update();
  }
})();
