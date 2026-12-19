/**
 * theme-editor-hooks.js
 * هوشمندسازی کلیک/تاچ روی عناصر دارای data-edit در حالت iframe (ویرایشگر بصری)
 *
 * قرارداد data-edit:
 *   brand.title | brand.tagline | brand.logo | brand.hero_image
 *   contact.address | contact.phone | contact.instagram | contact.location_url
 *   category.<id>.title | category.<id>.subtitle | category.<id>.image
 *   item.<id>.name | item.<id>.price | item.<id>.desc | item.<id>.badge | item.<id>.image
 *
 * پیام‌های ارسالی به والد (menu.php):
 *   edit-start    (متن: brand/contact)
 *   edit-image    (تصویر: brand/logo/hero/category/item)
 *   edit-category (دسته)
 *   edit-item     (محصول)
 */
(function () {
  // فقط در حالت ویرایشگر (iframe) فعال باشد
  var isEditor = window.parent !== window;
  if (!isEditor) return;

  function send(payload) {
    try { window.parent.postMessage(payload, '*'); } catch (e) {}
  }

  function resolveCategoryContext(catId, el) {
    var catIndex = -1;
    var catTitle = el ? el.textContent.trim() : '';
    var catSubtitle = '';
    try {
      var tabs = document.querySelectorAll('.cat-btn');
      tabs.forEach(function (tab, i) {
        if (String(tab.dataset.catId) === String(catId)) catIndex = i;
      });
    } catch (e) {}
    return { catIndex: catIndex, catTitle: catTitle, catSubtitle: catSubtitle };
  }

  function resolveItemContext(itemId, el) {
    var catIndex = -1, itemIndex = -1;
    var card = el ? el.closest('.product') : null;
    if (card && card.dataset && card.dataset.cat) {
      var m = /^cat-(\d+)$/.exec(card.dataset.cat || '');
      if (m) catIndex = parseInt(m[1], 10);
      var siblings = card.parentElement ? Array.prototype.slice.call(card.parentElement.querySelectorAll('.product')) : [];
      itemIndex = siblings.indexOf(card);
    }
    var data = {
      name: card && card.querySelector('.product__title') ? card.querySelector('.product__title').textContent.trim() : '',
      price: card && card.querySelector('.product__price') ? card.querySelector('.product__price').textContent.replace(/[^0-9]/g, '') : '',
      desc: card && card.querySelector('.product__desc') ? card.querySelector('.product__desc').textContent.trim() : '',
      badge: card && card.querySelector('.product__badge') ? card.querySelector('.product__badge').textContent.trim() : ''
    };
    return { catIndex: catIndex, itemIndex: itemIndex, data: data };
  }

  function handleActivate(e) {
    var el = e.target.closest ? e.target.closest('[data-edit]') : null;
    if (!el) {
      // در حالت ویرایش، ناوبری لینک‌ها مسدود شود (به‌جز دکمه CTA)
      var a = e.target.closest ? e.target.closest('a') : null;
      if (a && !a.classList.contains('hero__cta')) {
        e.preventDefault(); e.stopPropagation();
      }
      return;
    }

    var id = el.getAttribute('data-edit') || '';
    if (!id) return;
    e.preventDefault();
    e.stopPropagation();

    var parts = id.split('.');
    var head = parts[0];

    if (head === 'brand') {
      if (parts[1] === 'logo' || parts[1] === 'hero_image') {
        send({ type: 'edit-image', target: id });
      } else {
        send({ type: 'edit-start', editId: id });
      }
      return;
    }

    if (head === 'contact') {
      send({ type: 'edit-start', editId: id });
      return;
    }

    if (head === 'category') {
      var catId = parts[1];
      var ctx = resolveCategoryContext(catId, el);
      send({
        type: 'edit-category',
        catId: catId,
        categoryIndex: ctx.catIndex,
        category: { title: ctx.catTitle, subtitle: ctx.catSubtitle }
      });
      return;
    }

    if (head === 'item') {
      var itemId = parts[1];
      var field = parts[2];
      if (field === 'image') {
        send({ type: 'edit-image', target: id });
      } else {
        var ctxItem = resolveItemContext(itemId, el);
        send({
          type: 'edit-item',
          itemId: itemId,
          categoryIndex: ctxItem.catIndex,
          itemIndex: ctxItem.itemIndex,
          item: ctxItem.data
        });
      }
      return;
    }
  }

  document.addEventListener('click', handleActivate, true);
  document.addEventListener('touchend', function (e) {
    if (e.target.closest && e.target.closest('[data-edit]')) handleActivate(e);
  }, true);

  // جلوگیری از submit فرم‌ها در حالت ویرایش
  document.addEventListener('submit', function (e) { e.preventDefault(); }, true);
})();