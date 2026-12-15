'use strict';

(function () {
  const header = document.getElementById('siteHeader');
  if (header) {
    const update = () => header.classList.toggle('scrolled', window.scrollY > 10);
    window.addEventListener('scroll', update, { passive: true });
    update();
  }

  const navToggle = document.getElementById('navToggle');
  const navList = document.getElementById('navList');
  if (navToggle && navList) {
    navToggle.addEventListener('click', () => {
      const isOpen = navList.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', String(isOpen));
    });
    navList.addEventListener('click', (e) => {
      if (e.target.closest('.nav__link')) {
        navList.classList.remove('is-open');
        navToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  const navLinks = document.querySelectorAll('.nav__link');
  const sections = document.querySelectorAll('main section[id]');
  if (navLinks.length && sections.length && 'IntersectionObserver' in window) {
    const linkMap = new Map();
    navLinks.forEach((link) => {
      const href = link.getAttribute('href');
      if (href && href.startsWith('#')) linkMap.set(href.slice(1), link);
    });
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          navLinks.forEach((l) => l.classList.remove('is-active'));
          const active = linkMap.get(entry.target.id);
          if (active) active.classList.add('is-active');
        }
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    sections.forEach((s) => observer.observe(s));
  }

  const demoCats = document.getElementById('demoCats');
  const demoItems = document.getElementById('demoItems');
  if (demoCats && demoItems) {
    const cats = demoCats.querySelectorAll('.demo__cat');
    const items = demoItems.querySelectorAll('.demo__item');
    const filter = (cat) => {
      items.forEach((item) => { item.style.display = item.dataset.category === cat ? '' : 'none'; });
    };
    cats.forEach((c) => {
      c.addEventListener('click', () => {
        cats.forEach((x) => x.classList.remove('active'));
        c.classList.add('active');
        filter(c.dataset.cat);
      });
    });
    if (cats.length) filter(cats[0].dataset.cat);
  }

  /* ===== SLIDER ===== */
  function initSlider(trackSelector) {
    const track = document.querySelector(trackSelector);
    if (!track || track.dataset.sliderInit) return;
    track.dataset.sliderInit = '1';
    track.classList.add('slider-track');

    const cards = Array.from(track.children);
    if (!cards.length) return;

    const wrap = document.createElement('div');
    wrap.className = 'slider-wrap';
    track.parentNode.insertBefore(wrap, track);
    wrap.appendChild(track);

    // دکمه قبلی (سمت راست) — نوک پیکان به سمت راست
    const prevBtn = document.createElement('button');
    prevBtn.className = 'slider-nav slider-nav--prev';
    prevBtn.setAttribute('aria-label', 'قبلی');
    prevBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';

    // دکمه بعدی (سمت چپ) — نوک پیکان به سمت چپ
    const nextBtn = document.createElement('button');
    nextBtn.className = 'slider-nav slider-nav--next';
    nextBtn.setAttribute('aria-label', 'بعدی');
    nextBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';

    wrap.appendChild(prevBtn);
    wrap.appendChild(nextBtn);

    const dotsWrap = document.createElement('div');
    dotsWrap.className = 'slider-dots';
    wrap.appendChild(dotsWrap);

    const getGap = () => parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 16;
    const getCardWidth = () => cards[0].getBoundingClientRect().width;

    function getVisibleCount() {
      const step = getCardWidth() + getGap();
      return Math.max(1, Math.round(track.clientWidth / step));
    }

    function getPageCount() {
      return Math.max(1, Math.ceil(cards.length / getVisibleCount()));
    }

    function getCurrentPage() {
      const step = getCardWidth() + getGap();
      const visible = getVisibleCount();
      const pageWidth = visible * step;
      const scrollPos = Math.abs(track.scrollLeft);
      return Math.min(getPageCount() - 1, Math.round(scrollPos / Math.max(1, pageWidth)));
    }

    function scrollToPage(pageIndex) {
      pageIndex = Math.max(0, Math.min(getPageCount() - 1, pageIndex));
      const visible = getVisibleCount();
      const targetCard = pageIndex * visible;
      const el = cards[Math.min(targetCard, cards.length - 1)];
      if (!el) return;
      el.scrollIntoView({ behavior: 'smooth', inline: 'start', block: 'nearest' });
    }

    function renderDots() {
      const count = getPageCount();
      if (dotsWrap.dataset.count === String(count)) return;
      dotsWrap.dataset.count = String(count);
      dotsWrap.innerHTML = '';
      for (let i = 0; i < count; i++) {
        const dot = document.createElement('button');
        dot.className = 'slider-dot' + (i === 0 ? ' is-active' : '');
        dot.addEventListener('click', () => scrollToPage(i));
        dotsWrap.appendChild(dot);
      }
    }

    function updateDots() {
      const dots = dotsWrap.querySelectorAll('.slider-dot');
      if (!dots.length) return;
      const current = getCurrentPage();
      dots.forEach((d, i) => d.classList.toggle('is-active', i === current));
    }

    function updateButtons() {
      const current = getCurrentPage();
      const total = getPageCount();
      prevBtn.disabled = current <= 0;
      nextBtn.disabled = current >= total - 1;
    }

    // در RTL: «بعدی» می‌ره به صفحه بعد (کارت‌های سمت چپ)، «قبلی» به صفحه قبل
    nextBtn.addEventListener('click', () => scrollToPage(getCurrentPage() + 1));
    prevBtn.addEventListener('click', () => scrollToPage(getCurrentPage() - 1));

    let scrollTimeout;
    track.addEventListener('scroll', () => {
      updateButtons();
      clearTimeout(scrollTimeout);
      scrollTimeout = setTimeout(updateDots, 80);
    }, { passive: true });

    let resizeTimeout;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimeout);
      resizeTimeout = setTimeout(() => {
        renderDots();
        updateButtons();
        updateDots();
      }, 200);
    });

    renderDots();
    updateButtons();
    updateDots();
  }

  initSlider('.products-slider');
  initSlider('.portfolio-slider');
  initSlider('.pricing-slider');


})();

/* ============================================================
   HERO FADE — عکس با اسکرول محو می‌شه، سپس سفید
   ============================================================ */
(function () {
  const hero = document.getElementById('hero');
  const heroBg = document.getElementById('heroBg');
  if (!hero || !heroBg) return;

  let currentOpacity = 1;
  let targetOpacity = 1;
  let rafId = null;

  function lerp(a, b, t) {
    return a + (b - a) * t;
  }

  function animate() {
    currentOpacity = lerp(currentOpacity, targetOpacity, 0.1);
    heroBg.style.opacity = currentOpacity.toFixed(3);

    if (Math.abs(currentOpacity - targetOpacity) > 0.001) {
      rafId = requestAnimationFrame(animate);
    } else {
      rafId = null;
    }
  }

  function onScroll() {
    const scrollY = window.scrollY || window.pageYOffset || 0;
    const viewportH = window.innerHeight || document.documentElement.clientHeight;

    // progress: از ۰ تا ۱ در طول یه صفحه اسکرول
    const rawProgress = Math.min(1, Math.max(0, scrollY / viewportH));

    // easing نرم (ease-out cubic)
    const eased = 1 - Math.pow(1 - rawProgress, 3);

    // opacity از ۱ به ۰
    targetOpacity = 1 - eased;

    if (!rafId) {
      rafId = requestAnimationFrame(animate);
    }
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  window.addEventListener('touchmove', onScroll, { passive: true });

  onScroll();
})();

/* ============================================================
   PHONE FOLDER — پوشه‌ی آیفونی
   ============================================================ */
(function () {
  const folders = {
    cafe: {
      title: 'کافه',
      items: [
        { name: 'دمو ۱', file: 'demo/cafe1.html' },
        { name: 'دمو ۲', file: 'demo/cafe2.html' }
      ]
    },
    restoran: {
      title: 'رستوران',
      items: [
        { name: 'دمو ۱', file: 'demo/restoran1.html' }
      ]
    },
    fastfood: {
      title: 'فست‌فود',
      items: [
        { name: 'دمو ۱', file: 'demo/fastfood1.html' },
        { name: 'دمو ۲', file: 'demo/fastfood2.html' },
        { name: 'دمو ۳', file: 'demo/pizza1.html' }
      ]
    },
    fitnes: {
      title: 'باشگاه',
      items: [
        { name: 'دمو ۱', file: 'demo/fitnes1.html' },
        { name: 'دمو ۲', file: 'demo/fitnes2.html' }
      ]
    },
    ghamadi: {
      title: 'قنادی',
      items: [
        { name: 'دمو ۱', file: 'demo/ghamadi1.html' },
        { name: 'دمو ۲', file: 'demo/ghamadi2.html' }
      ]
    },
    hotel: {
      title: 'هتل',
      items: [
        { name: 'دمو ۱', file: 'demo/hotel1.html' },
        { name: 'دمو ۲', file: 'demo/hotel2.html' }
      ]
    }
  };

  const home = document.getElementById('phoneHome');
  const folder = document.getElementById('phoneFolder');
  const folderTitle = document.getElementById('folderTitle');
  const folderGrid = document.getElementById('folderGrid');
  const backBtn = document.getElementById('folderBack');

  if (!home || !folder || !folderTitle || !folderGrid || !backBtn) return;

  // باز کردن پوشه
  function openFolder(key) {
    const data = folders[key];
    if (!data) return;

    folderTitle.textContent = data.title;
    folderGrid.innerHTML = '';

    data.items.forEach((item) => {
      const a = document.createElement('a');
      a.href = item.file;
      a.target = '_blank';
      a.className = 'phone__folder-item';
      a.innerHTML = `
        <div class="phone__folder-item-icon">${item.name.replace('دمو ', '')}</div>
        <div class="phone__folder-item-name">${item.name}</div>
      `;
      folderGrid.appendChild(a);
    });

    home.style.display = 'none';
    folder.classList.add('is-open');
  }

  // بستن پوشه
  function closeFolder() {
    folder.classList.remove('is-open');
    home.style.display = 'grid';
  }

  // کلیک روی آیکون‌ها
  home.querySelectorAll('.phone__app').forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.dataset.folder;
      if (key) openFolder(key);
    });
  });

  backBtn.addEventListener('click', closeFolder);
})();