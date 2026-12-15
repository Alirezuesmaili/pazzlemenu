const APP = {
  menuData: null,
  
  fallbackIcons: {
    'espresso-bar': `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/></svg>`,
    'bar-garm': `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 1 18 20H6a6 6 0 0 1 0-12Z"/><path d="M12 2v2"/><path d="M4.93 4.93l1.41 1.41"/><path d="M19.07 4.93l-1.41 1.41"/></svg>`,
    'bar-sard': `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07"/><path d="M15 9l-3 3-3-3M9 15l3-3 3 3"/></svg>`,
    'sobhane-mianvade': `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M2 12h20"/><path d="M8 8a4 4 0 1 1 8 0v8a4 4 0 1 1-8 0Z"/></svg>`,
    'cake-cookie': `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12v10H4V12"/><path d="M2 7h20v5H2z"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7Z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7Z"/></svg>`,
    'ghaza-salad': `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 21h10a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z"/><path d="M3 9h18"/><path d="M9 5V3"/><path d="M15 5V3"/></svg>`,
    'luce-shop': `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>`
  },

  async init() {
    try {
      const res = await fetch('menu.json');
      this.menuData = await res.json();
      
      this.renderTabs();
      this.renderAllCategories();
      this.bindScrollSpy();
    } catch (error) {
      document.getElementById('items').innerHTML = '<p style="text-align:center; margin-top:2rem;">خطا در بارگذاری منو</p>';
    }
  },

  renderTabs() {
    const tabsEl = document.getElementById('tabs');
    let html = '';
    
    this.menuData.categories.forEach((cat, i) => {
      html += `<button class="tab" data-target="section-${cat.id}" onclick="APP.scrollToSection('section-${cat.id}')">${cat.name}</button>`;
    });
    tabsEl.innerHTML = html;
  },

  renderAllCategories() {
    const itemsEl = document.getElementById('items');
    let html = '';

    this.menuData.categories.forEach((category, index) => {
      if (index > 0) {
        html += `<div class="section-divider"></div>`;
      }

      html += `<div class="category-section" id="section-${category.id}">`;
      
      const fallbackSvg = this.fallbackIcons[category.id] || '';
      
      // استفاده از تگ img به صورت عادی (دیگه ماسک نداریم که غیب بشه)
      html += `
        <div class="category-header">
          <div class="title-icon-container">
            <img src="icons/${category.id}.png" 
                 alt="${category.name}" 
                 class="png-icon" 
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <span class="svg-icon" style="display: none;">${fallbackSvg}</span>
          </div>
          <h2 class="category-title">${category.name}</h2>
        </div>
      `;
      
      if (category.items && category.items.length > 0) {
        html += `<div class="item-list">`;
        category.items.forEach((item) => {
          html += `
            <div class="item">
              <div class="item-info">
                <h3>${item.name}</h3>
                <p>${item.desc || ''}</p>
              </div>
              <div class="item-price">${item.price} تومان</div>
            </div>
          `;
        });
        html += `</div>`;
      } else {
        html += '<p style="text-align:center;color:var(--color-mid);">به زودی...</p>';
      }
      
      html += `</div>`; 
    });

    itemsEl.innerHTML = html;
  },

  scrollToSection(sectionId) {
    const el = document.getElementById(sectionId);
    if (el) {
      el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  },

  bindScrollSpy() {
    const sections = document.querySelectorAll('.category-section');
    const tabs = document.querySelectorAll('.tab');
    const tabsEl = document.getElementById('tabs');
    
    const observerOptions = {
      root: null,
      rootMargin: '0px 0px -60% 0px', 
      threshold: 0
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const activeId = entry.target.id;
          
          tabs.forEach(tab => {
            tab.classList.remove('active');
            if (tab.getAttribute('data-target') === activeId) {
              tab.classList.add('active');
              
              const scrollLeft = tab.offsetLeft - (tabsEl.clientWidth / 2) + (tab.clientWidth / 2);
              tabsEl.scrollTo({ left: scrollLeft, behavior: 'smooth' });
            }
          });
        }
      });
    }, observerOptions);

    sections.forEach(section => observer.observe(section));
  }
};

document.addEventListener('DOMContentLoaded', () => APP.init());