/* ============================================================
   MAIN — Site Interactions
   ============================================================ */

   'use strict';

   (function () {
     /* ===== Header scroll state ===== */
     const header = document.getElementById('siteHeader');
     const SCROLL_THRESHOLD = 40;
   
     const updateHeaderState = () => {
       header.classList.toggle('scrolled', window.scrollY > SCROLL_THRESHOLD);
     };
   
     window.addEventListener('scroll', updateHeaderState, { passive: true });
     updateHeaderState();
   
     /* ===== Mobile navigation ===== */
     const navToggle = document.getElementById('navToggle');
     const navList = document.getElementById('navList');
   
     const setNavState = (isOpen) => {
       navList.classList.toggle('is-open', isOpen);
       navToggle.setAttribute('aria-expanded', String(isOpen));
     };
   
     navToggle.addEventListener('click', () => {
       setNavState(!navList.classList.contains('is-open'));
     });
   
     navList.addEventListener('click', (event) => {
       if (event.target.closest('.nav__link')) {
         setNavState(false);
       }
     });
   
     document.addEventListener('keydown', (event) => {
       if (event.key === 'Escape' && navList.classList.contains('is-open')) {
         setNavState(false);
       }
     });
   
     /* ===== Reveal on scroll ===== */
     const revealTargets = document.querySelectorAll('.product-card, .pricing-card');
     const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
   
     if (prefersReducedMotion || !('IntersectionObserver' in window)) {
       revealTargets.forEach((el) => el.classList.add('is-visible'));
     } else {
       const observer = new IntersectionObserver(
         (entries) => {
           entries.forEach((entry) => {
             if (!entry.isIntersecting) return;
             entry.target.classList.add('is-visible');
             observer.unobserve(entry.target);
           });
         },
         { threshold: 0.15 }
       );
   
       revealTargets.forEach((el, index) => {
         el.style.transitionDelay = `${index * 80}ms`;
         observer.observe(el);
       });
     }
   
     /* ===== Demo category tabs ===== */
     const demoCats = document.getElementById('demoCats');
     const demoItems = document.getElementById('demoItems');
   
     if (demoCats && demoItems) {
       const cats = demoCats.querySelectorAll('.demo__cat');
       const items = demoItems.querySelectorAll('.demo__item');
   
       cats.forEach((cat) => {
         cat.addEventListener('click', () => {
           const targetCat = Number(cat.dataset.cat);
   
           cats.forEach((c) => c.classList.remove('demo__cat--active'));
           cat.classList.add('demo__cat--active');
   
           items.forEach((item) => {
             const itemCat = Number(item.dataset.category);
             item.classList.toggle('is-hidden', itemCat !== targetCat);
           });
         });
       });
    }
      /* ===== Portfolio filter ===== */
  /* ===== Portfolio filter (multi-select) + Lightbox ===== */
  const portfolioFilters = document.getElementById('portfolioFilters');
  const portfolioGrid = document.getElementById('portfolioGrid');

  if (portfolioFilters && portfolioGrid) {
    const filterButtons = portfolioFilters.querySelectorAll('.portfolio-filter');
    const portfolioCards = portfolioGrid.querySelectorAll('.portfolio-card');

    // ذخیره دسته‌های فعال؛ «all» یعنی همه
    let activeCategories = new Set(['all']);

    const updateCards = () => {
      portfolioCards.forEach((card) => {
        const cardCat = card.dataset.category;
        const show = activeCategories.has('all') || activeCategories.has(cardCat);
        card.classList.toggle('is-hidden', !show);
      });
    };

    filterButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const filter = btn.dataset.filter;

        // «همه» → بقیه رو ریست کن
        if (filter === 'all') {
          activeCategories.clear();
          activeCategories.add('all');
        } else {
          // اگه «همه» فعال بود، برش دار
          activeCategories.delete('all');

          // toggle دسته
          if (activeCategories.has(filter)) {
            activeCategories.delete(filter);
          } else {
            activeCategories.add(filter);
          }

          // اگه همه دسته‌ها غیرفعال شدن، برگرد به «همه»
          if (activeCategories.size === 0) {
            activeCategories.add('all');
          }
        }

        // UI را همگام کن
        filterButtons.forEach((b) => {
          const f = b.dataset.filter;
          const isActive = activeCategories.has(f);
          b.classList.toggle('portfolio-filter--active', isActive);
          b.setAttribute('aria-selected', String(isActive));
        });

        updateCards();
      });
    });

    // Reveal animation
    if (!prefersReducedMotion && 'IntersectionObserver' in window) {
      const portfolioObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            portfolioObserver.unobserve(entry.target);
          });
        },
        { threshold: 0.1 }
      );

      portfolioCards.forEach((card, index) => {
        card.style.transitionDelay = `${index * 60}ms`;
        portfolioObserver.observe(card);
      });
    } else {
      portfolioCards.forEach((card) => card.classList.add('is-visible'));
    }
  }
    /* ===== Portfolio Lightbox ===== */
    const portfolioGrid2 = document.getElementById('portfolioGrid');

    if (portfolioGrid2) {
      // ساخت ساختار لایت‌باکس
      const lightbox = document.createElement('div');
      lightbox.className = 'lightbox';
      lightbox.setAttribute('role', 'dialog');
      lightbox.setAttribute('aria-modal', 'true');
      lightbox.setAttribute('aria-label', 'نمایش نمونه کار');
      lightbox.innerHTML = `
        <div class="lightbox__backdrop" data-close></div>
        <div class="lightbox__content">
          <button class="lightbox__close" aria-label="بستن" data-close>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <line x1="6" y1="6" x2="18" y2="18"/>
              <line x1="18" y1="6" x2="6" y2="18"/>
            </svg>
          </button>
          <div class="lightbox__visual"></div>
          <div class="lightbox__body">
            <span class="lightbox__cat"></span>
            <h3 class="lightbox__title"></h3>
            <p class="lightbox__desc"></p>
            <div class="lightbox__meta"></div>
          </div>
        </div>
      `;
      document.body.appendChild(lightbox);
  
      const lbVisual = lightbox.querySelector('.lightbox__visual');
      const lbCat = lightbox.querySelector('.lightbox__cat');
      const lbTitle = lightbox.querySelector('.lightbox__title');
      const lbDesc = lightbox.querySelector('.lightbox__desc');
      const lbMeta = lightbox.querySelector('.lightbox__meta');
      const lbClose = lightbox.querySelector('.lightbox__close');
  
      const openLightbox = (card) => {
        const visual = card.querySelector('.portfolio-card__visual');
        const cat = card.querySelector('.portfolio-card__cat');
        const title = card.querySelector('.portfolio-card__title');
        const desc = card.querySelector('.portfolio-card__desc');
        const meta = card.querySelector('.portfolio-card__meta');
  
        // کپی کلاس گرادیان
        lbVisual.className = 'lightbox__visual ' + visual.className;
        lbVisual.innerHTML = visual.innerHTML;
  
        lbCat.textContent = cat ? cat.textContent : '';
        lbTitle.textContent = title ? title.textContent : '';
        lbDesc.textContent = desc ? desc.textContent : '';
        lbMeta.innerHTML = meta ? meta.innerHTML : '';
  
        lightbox.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        lbClose.focus();
      };
  
      const closeLightbox = () => {
        lightbox.classList.remove('is-open');
        document.body.style.overflow = '';
      };
  
      // کلیک روی کارت‌ها
      portfolioGrid2.addEventListener('click', (event) => {
        const card = event.target.closest('.portfolio-card');
        if (card) openLightbox(card);
      });
  
      // بستن
      lightbox.addEventListener('click', (event) => {
        if (event.target.closest('[data-close]')) closeLightbox();
      });
  
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && lightbox.classList.contains('is-open')) {
          closeLightbox();
        }
      });
    }
      /* ===== Scroll Spy — هایلایت لینک بخش فعال ===== */
  const navLinks = document.querySelectorAll('.nav__link');
  const sections = Array.from(document.querySelectorAll('main section[id]'));

  if (navLinks.length && sections.length) {
    const linkMap = new Map();
    navLinks.forEach((link) => {
      const href = link.getAttribute('href');
      if (href && href.startsWith('#')) {
        linkMap.set(href.slice(1), link);
      }
    });

    const setActive = (id) => {
      navLinks.forEach((link) => link.classList.remove('is-active'));
      const activeLink = linkMap.get(id);
      if (activeLink) activeLink.classList.add('is-active');
    };

    // روش ۱: IntersectionObserver — دقیق‌تر برای بخش‌های بلند
    if ('IntersectionObserver' in window) {
      const visibleSections = new Map();

      const spyObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              visibleSections.set(entry.target.id, entry.intersectionRatio);
            } else {
              visibleSections.delete(entry.target.id);
            }
          });

          if (visibleSections.size > 0) {
            // بخشی که بیشترین visibility رو داره انتخاب کن
            let bestId = null;
            let bestRatio = -1;
            visibleSections.forEach((ratio, id) => {
              if (ratio > bestRatio) {
                bestRatio = ratio;
                bestId = id;
              }
            });
            if (bestId) setActive(bestId);
          }
        },
        {
          rootMargin: '-40% 0px -50% 0px', // نقطه تمرکز وسط صفحه
          threshold: [0, 0.25, 0.5, 0.75, 1],
        }
      );

      sections.forEach((section) => spyObserver.observe(section));
    } else {
      // fallback ساده برای مرورگرهای قدیمی
      const onScroll = () => {
        const scrollPos = window.scrollY + window.innerHeight * 0.4;
        let currentId = null;
        sections.forEach((section) => {
          if (section.offsetTop <= scrollPos) currentId = section.id;
        });
        if (currentId) setActive(currentId);
      };
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
    }

    // وقتی روی لینک کلیک می‌کنی، فوراً فعالش کن (تجربه بهتر)
    navLinks.forEach((link) => {
      link.addEventListener('click', () => {
        const href = link.getAttribute('href');
        if (href && href.startsWith('#')) {
          setActive(href.slice(1));
        }
      });
    });

    // اگه صفحه در بالاترین نقطه بود (هیرو)، هیچ لینکی فعال نباشه
    window.addEventListener(
      'scroll',
      () => {
        if (window.scrollY < 100) {
          navLinks.forEach((link) => link.classList.remove('is-active'));
        }
      },
      { passive: true }
    );
  }
     
   })();