# PazzleMenu — استاندارد قالب‌نویسی (Theme Standard)

> این سند قرارداد رسمی ساخت قالب‌های منوی دیجیتال است. هر قالب جدید **باید** این استاندارد را رعایت کند تا ویرایشگر بصری و پنل ادمین بدون کد اضافه روی آن کار کنند.

---

## ۱. ساختار پوشه قالب

```text
public/themes/<code>/
├── config.json     (اجباری)
├── menu.html       (اجباری)
├── theme.css       (اختیاری ولی پیشنهادی)
└── preview.webp    (اختیاری)
$ts = Get-Date -Format "yyyyMMdd-HHmmss"
$docPath = "THEME-STANDARD.md"

if (Test-Path $docPath) {
    Copy-Item $docPath "backups\THEME-STANDARD-$ts.md" -Force -ErrorAction SilentlyContinue
}

$content = @'
# PazzleMenu — Theme Authoring Standard

> Official contract for building digital menu themes.
> Every new theme MUST follow this standard so that the visual editor and admin panel work without any code changes.

---

## 1. Theme folder structure

public/themes/<code>/
  config.json     (required)
  menu.html       (required)
  theme.css       (optional, recommended)
  preview.webp    (optional)

<code> must match ^[a-z0-9\-]+$ (lowercase letters, digits, hyphen).
Examples: cafe3, restoran1, fastfood1

---

## 2. config.json

Required structure:

{
  "code": "restoran1",
  "name": "Restoran 1",
  "category": "restoran",
  "capabilities": {
    "logo": true,
    "category_images": true,
    "item_images": true,
    "dark_mode": false
  },
  "colors": {
    "ink": "#1F1B16",
    "amber": "#B7791F",
    "sand": "#CFAC7F",
    "cream": "#F0DFC1"
  }
}

Rules:
- code must equal the folder name exactly.
- name is the display name in the superadmin panel.
- category must be one of: cafe, restoran, fastfood, fitnes, ghamadi, pizza, hotel, other.
- capabilities is REQUIRED and must contain all four boolean keys: logo, category_images, item_images, dark_mode.
- colors defines the default palette (used when creating a client and in live preview).

---

## 3. menu.html

### 3.1. Base requirements
- Self-contained (inline CSS or reference ./theme.css).
- lang="fa" and dir="rtl".
- <meta name="viewport" content="width=device-width, initial-scale=1">.
- Responsive (mobile / tablet / desktop).
- Persian font (Vazirmatn or a fallback).
- Prices may be displayed with Persian digits/commas.

### 3.2. Data loading
- Menu data is loaded from ./menu.json (via fetch).
- The theme must NOT depend on themes/ path; after client creation it is copied into clients/<slug>/ and served from there.
- Image paths:
  - Client logo: ./logo.webp
  - Uploaded images: ../../uploads/... (use a resolveImg helper).

### 3.3. data-edit contract (REQUIRED for the editor)

All content elements MUST use the standard data-edit keys:

| data-edit             | Content type | Source in menu.json |
|-----------------------|--------------|---------------------|
| brand.title           | text         | brand.title         |
| brand.tagline         | text         | brand.tagline       |
| brand.logo            | image        | brand.logo          |
| brand.hero_image      | image        | brand.hero_image    |
| contact.address       | text         | contact.address     |
| contact.phone         | text         | contact.phone       |
| contact.instagram     | text         | contact.instagram   |
| contact.location_url  | text         | contact.location_url|
| category.<id>.title   | text         | categories[].title  |
| category.<id>.subtitle| text         | categories[].subtitle|
| category.<id>.image   | image        | categories[].image  |
| item.<id>.name        | text         | items[].name        |
| item.<id>.price       | number       | items[].price       |
| item.<id>.desc        | text         | items[].desc        |
| item.<id>.badge       | text         | items[].badge       |
| item.<id>.image       | image        | items[].image       |

- <id> MUST be the real database id (not the array index).
- Only elements whose capability is true in config.json should receive image data-edit keys.

### 3.4. Editor mode (iframe) — REQUIRED

Include this line at the end of menu.html so editor behavior is consistent across all themes:

<script src="../../assets/js/theme-editor-hooks.js"></script>

This shared script:
- detects whether the page is inside an iframe,
- captures click/touch on [data-edit] elements,
- posts standard messages to the parent (menu.php):
  - edit-start for brand.* (text) and contact.*
  - edit-image for brand.logo, brand.hero_image, category.*.image, item.*.image
  - edit-category for category.*
  - edit-item for item.*
- blocks navigation in editor mode (except elements with the hero__cta class).

### 3.5. Dynamic rendering
- Categories and items MUST be rendered from menu.json (not hardcoded).
- When rendering category tabs or item cards, attach data-edit at render time (because the real id comes from data).

Example (conceptual):

data.categories.forEach((c, ci) => {
  const btn = document.createElement('button');
  btn.setAttribute('data-edit', 'category.' + c.id + '.title');
  c.items.forEach(it => {
    card.querySelector('.product__title').setAttribute('data-edit', 'item.' + it.id + '.name');
  });
});

### 3.6. Links and buttons
- In normal mode (not inside an iframe), all links must work.
- In editor mode, theme-editor-hooks.js blocks navigation automatically.
- CTA buttons (e.g. "View Menu") should have class hero__cta so they remain clickable in editor mode.

### 3.7. Accessibility and UX
- Adequate text/background contrast.
- Clear focus state for buttons/forms.
- Images use object-fit: contain or cover per design.
- On mobile, no horizontal scrolling and touch targets are comfortable.

---

## 4. theme.css (optional)

- Theme color/spacing variables (aligned with colors in config.json).
- Base styles or overrides.

---

## 5. menu.json (generated by the system)

Standard structure:

{
  "brand": {
    "title": "...",
    "tagline": "...",
    "logo": "logo.webp",
    "hero_image": ""
  },
  "contact": {
    "address": "...",
    "phone": "...",
    "instagram": "...",
    "location_url": "..."
  },
  "categories": [
    {
      "id": 1,
      "title": "...",
      "subtitle": "",
      "image": "",
      "items": [
        { "id": 101, "name": "...", "price": 85000, "desc": "...", "badge": "", "image": "" }
      ]
    }
  ]
}

- id values MUST match categories and items tables in the database.
- Edits are applied via admin/api/visual-edit.php, which also syncs with the database.

---

## 6. Pre-release checklist

- [ ] Folder exists at public/themes/<code>/ with config.json and menu.html (and theme.css if needed).
- [ ] config.json is valid and capabilities is complete.
- [ ] All required data-edit keys (brand, contact, category, item) exist.
- [ ] <script src="../../assets/js/theme-editor-hooks.js"></script> is present.
- [ ] Menu is loaded from ./menu.json and does not depend on themes/.
- [ ] Uploaded images are rendered using ../../uploads/...
- [ ] In normal mode, links and CTA work correctly.
- [ ] In iframe mode, clicking every section opens the correct form.
- [ ] smoke-test passes on a sample client with this theme.
- [ ] Responsive behavior verified on mobile/tablet/desktop.

---

## 7. Automated validation

- validate_theme_for_client() in public/includes/validate-theme.php runs on client creation.
- public/smoke-test.php <slug> verifies editor health and DB/menu.json consistency.

---

## 8. Reference themes

- restoran1: complete theme using theme-editor-hooks.js.
- cafe3: minimal cafe theme (design reference).
---

## 9. Common layout contract (ALL themes MUST follow)

All themes MUST implement the following structure, regardless of visual style.

### 9.1. Sticky / floating top navbar
- Top navbar contains logo + brand name + navigation links (Menu, Contact).
- Over the hero it appears as a translucent glass capsule/pill with white text.
- When scrolling into the menu / light area, it becomes opaque with theme colors and dark text (e.g. class `is-scrolled`).
- Text must have readable text-shadow on dark backgrounds.
- Brand/contact values come from menu.json.

### 9.2. Hero section (first screen)
- Hero MUST be full viewport height (min-height 100vh / 100svh) on desktop and mobile.
- Order inside hero (top to bottom):
  1. Glass capsule with brand image/logo (data-edit="brand.hero_image", fallback brand.logo)
  2. Brand title (data-edit="brand.title")
  3. Slogan / tagline (data-edit="brand.tagline")
  4. Primary CTA button (hero__cta) like "مشاهده منو ↓" that smoothly scrolls to the menu section.
- Background: solid gradient or brand.hero_image (cover, center).
- Hero text stays white/readable on dark hero with subtle shadow.

### 9.3. Menu section (theme-specific)
- Visual layout of menu (cards/grid/list, colors, typography) is theme-specific.
- But it MUST:
  - load data dynamically from ./menu.json,
  - render categories (tabs/filters) and items dynamically,
  - attach standard data-edit keys (category.<id>.title, item.<id>.name, item.<id>.price, item.<id>.desc, item.<id>.badge, item.<id>.image),
  - render item images with object-fit contain or cover according to design,
  - respect item_images true/false in config.json.

### 9.4. Cart and ordering (MUST exist in every theme)
- Product modal: click item (or add button) opens product dialog with image, name, desc, qty, "افزودن به سبد".
- Cart FAB: fixed bottom corner, circular dark button with SVG cart icon, badge showing total qty (hidden when zero).
- Cart modal: lists items (name x qty, line price), total, optional table number input, "ثبت سفارش" button.
- Persistence: localStorage key cart_<slug> with TTL (e.g. 10 min).
- Order API: POST ../../api/orders.php?slug=<slug> with JSON:
  { "table_number": "5", "items": [ { "id": 101, "quantity": 2 } ] }
  API validates client, prices, table number, returns { success, message, data }.
- UX: ignore add-to-cart in editor mode (iframe), toast messages, Persian digit price formatting with Toman.

### 9.5. Editor-mode behavior
- Normal mode: links, CTA, cart, order submission work.
- Editor mode (iframe):
  - clicking [data-edit] sends standard postMessage events (edit-start, edit-image, edit-category, edit-item),
  - cart add / order submit disabled,
  - navigation blocked except hero__cta,
  - theme-editor-hooks.js included at the end of menu.html.

### 9.6. Data and capability contract
- menu.json structure must match section 5.
- config.json capabilities must reflect the theme.
- No dependency on themes/ path at runtime; files copied to clients/<slug>/.
- Images: ./logo.webp for logo, ../../uploads/... for uploaded images.

---

## 10. Theme compliance checklist (updated)

Before publishing any theme, verify:
- [ ] Navbar is a glass pill over hero and switches to theme color on scroll.
- [ ] Hero is full screen and contains logo capsule, title, tagline, CTA.
- [ ] Menu is dynamically rendered with correct data-edit keys.
- [ ] Cart FAB with SVG icon and badge exists.
- [ ] Product modal, cart modal and order API call work end-to-end.
- [ ] Order API returns success and persists order.
- [ ] Editor hooks and data-edit work for brand/contact/category/item/images.
- [ ] All images use proper object-fit.
- [ ] Responsive on mobile and desktop.
- [ ] validate-theme.php returns ok: true.
- [ ] smoke-test.php <slug> passes.
---

## 11. Hero glass-capsule design rule (MUST follow in all themes)

The hero (first screen) must follow the glass-capsule pattern below:

### 11.1. Background & first screen
- Hero is full viewport height (`min-height: 100vh` / `100svh`) on desktop and mobile.
- Background is either a solid/gradient theme color or `brand.hero_image` (cover, center).
- A dark overlay is applied if needed so white text stays readable.

### 11.2. Brand image / logo capsule
- Above the title, show a **glass capsule (translucent, blurred) containing the brand image/logo**.
- The capsule:
  - border-radius large (pill/rounded square), e.g. `24px`
  - `background: rgba(255,255,255,.14–.18)`
  - `border: 1px solid rgba(255,255,255,.25–.35)`
  - `backdrop-filter: blur(12px) saturate(160%)`
  - soft shadow: `0 10px 34px rgba(0,0,0,.3)`
- Image inside uses `object-fit: contain`.

### 11.3. Title and tagline as separate glass pills
- The **brand title** and **tagline** MUST each be inside their own **glass capsule (pill-shaped, border-radius 999px)** — NOT a single shared box.
- Each pill:
  - `background: rgba(255,255,255,.18)`
  - `border: 1px solid rgba(255,255,255,.35)`
  - `backdrop-filter: blur(12px) saturate(160%)`
  - `border-radius: 999px`
  - `padding: ~.7rem 1.6rem`
  - `box-shadow: 0 8px 28px rgba(0,0,0,.32)`
  - white text with a readable `text-shadow`
- Pills are stacked vertically and centered with a small gap (e.g. `gap: .7rem`).
- On mobile, reduce padding and font size to stay clean.

### 11.4. Primary CTA
- Below the pills, place a clear CTA button (e.g. «مشاهده منو ↓») that smoothly scrolls to the menu section.
- CTA has its own rounded/glass style matching the theme.

### 11.5. Top navbar
- A floating glass capsule navbar (logo + brand name + links) appears over the hero.
- On scroll into the menu section, it becomes opaque with theme colors and dark text (`is-scrolled` class).
- Text must have readable shadow on dark backgrounds.

---

## 12. Updated pre-release checklist (add)

- [ ] Brand logo/image is inside a glass capsule at top of hero.
- [ ] Title and tagline are each inside their own separate glass pill (not a shared box).
- [ ] Pills are pill-shaped (border-radius 999px), translucent, blurred, with shadow.
- [ ] Hero is full viewport height on desktop and mobile.
- [ ] Floating glass navbar turns to opaque theme color on scroll.
- [ ] CTA button smoothly scrolls to menu section.
---

## 13. Footer design rule (MUST follow in all themes)

Every theme MUST implement a consistent footer with contact icons and a link to the platform.

### 13.1. Structure
- A footer container (`.site-footer`) with dark theme background and light text.
- A **contact row** (`.site-footer__contact`) containing exactly three circular icon buttons:
  1. Instagram (`data-kind="instagram"`, `data-target="contact.instagram"`)
  2. Phone (`data-kind="phone"`, `data-target="contact.phone"`)
  3. Location (`data-kind="address"`, `data-target="contact.address"`)
- Icons MUST be SVG (no external icon fonts or emoji).
- Icons MUST be placed in **one horizontal row**, centered, with a small gap (e.g. 18–28px).
  - `display: flex; flex-direction: row; flex-wrap: nowrap; justify-content: center; align-items: center;`
  - Do NOT use `flex-direction: column` for the contact row.
  - On mobile, only reduce gap/size — do NOT switch to a column.
- No text labels below the icons; the icons themselves must be clear/recognizable.
- Below the icon row, a single centered address text (`.site-footer__address`) bound to `data-edit="contact.address"`.
- At the bottom, a copyright line:
  - "© برنامه‌نویسی شده توسط <a href="https://pazzelmenu.ir" target="_blank" rel="noopener">دیجی پازل</a>"
  - The "دیجی پازل" text MUST be a link to `https://pazzelmenu.ir`.

### 13.2. Smart behavior (outside editor)
- Click on Instagram icon → open `https://instagram.com/<username>` (strip leading `@`) in a new tab.
- Click on Phone icon → `tel:` with digits only.
- Click on Location icon OR the address text → open an address modal containing:
  - the full address text,
  - a button/link "مشاهده در گوگل مپ" pointing to `contact.location_url` (hidden if empty).
- All contact values are read from `menu.json` (`contact.instagram`, `contact.phone`, `contact.address`, `contact.location_url`).

### 13.3. Editor mode behavior
- In editor mode (iframe), clicking any footer icon or the address text MUST NOT navigate; instead it sends a `postMessage` to the parent to edit the corresponding contact field:
  - `edit-start` with `editId` = `contact.instagram` / `contact.phone` / `contact.address`.
- The admin panel MUST show a dedicated form for `contact.address` with two fields:
  - **متن آدرس** (text) → saved as `contact.address`
  - **لینک گوگل مپ** (url) → saved as `contact.location_url`

### 13.4. CSS rules (must be explicit, no legacy overrides)
- Do not leave old CSS blocks for `.site-footer__contact` / `.site-footer__item` with `flex-direction: column`.
- Use `display:flex; flex-direction:row; flex-wrap:nowrap; justify-content:center; align-items:center;` on `.site-footer__contact`.
- Each `.site-footer__item` must have `flex: 0 0 auto`.
- Circular icon size: ~56px desktop, ~46px mobile; SVG ~22px desktop, ~19px mobile.

### 13.5. Accessibility
- Each icon button has an accessible title/aria-label (e.g. "اینستاگرام", "تماس", "لوکیشن").
- Keyboard focus outline is visible.

### 13.6. Footer checklist
- [ ] Three icons in **one horizontal row** on desktop and mobile.
- [ ] No labels under icons.
- [ ] Address text below the icon row, bound to `contact.address`.
- [ ] "دیجی پازل" link points to `https://pazzelmenu.ir`.
- [ ] Instagram/phone/location actions work outside editor.
- [ ] Location opens address modal with "مشاهده در گوگل مپ".
- [ ] In editor mode, clicking icons/address opens the correct edit form (including two fields for address + map link).
---

## 14. Hero-to-Menu transition (MUST follow)

### 14.1. Fade on hero edge with scroll
- The bottom edge of the hero (banner) must fade smoothly into the menu background color (no hard line).
- The fade element must live on the banner element (.hero__banner::after or .hero-fade), not only on .hero.
- Initial opacity must be 0 (when scrollY = 0); as the user scrolls, opacity increases smoothly (Math.min(1, scrollY / (heroHeight * 0.5))).
- Recommended gradient:
  linear-gradient(to bottom, rgba(255,220,220,0) 0%, rgba(255,220,220,.35) 40%, rgba(255,220,220,.85) 80%, var(--pink) 100%).
- Transition on opacity must be fast (0.08s linear) to avoid lag.

### 14.2. Smooth CTA scroll (native)
- Clicking the hero CTA (hero__cta) must scroll smoothly to #menu.
- Use html { scroll-behavior: smooth; } and window.scrollTo({ top: targetY, behavior: 'smooth' });
- Do NOT use custom requestAnimationFrame animation (it feels laggy on mobile).
- Offset target by ~40px to account for the floating navbar.

---

## 15. Footer (final standard)

- Footer background is dark theme color (#4a3333 or similar).
- Contact row (.site-footer__contact) has three circular SVG icons in one horizontal row:
  - Instagram (data-kind="instagram", data-target="contact.instagram")
  - Phone (data-kind="phone", data-target="contact.phone")
  - Location (data-kind="address", data-target="contact.address")
- No text labels under the icons.
- A single address text (.site-footer__address) sits centered below the icons, bound to data-edit="contact.address".
- Copyright line: © برنامه‌نویسی شده توسط <a href="https://pazzelmenu.ir">دیجی پازل</a>.

### Smart behaviors
- Instagram → opens https://instagram.com/<username> in a new tab.
- Phone → tel:<digits>.
- Location icon or address text → opens a modal with the address and a "مشاهده در گوگل مپ" button linked to contact.location_url.
- In editor mode (iframe), clicks send postMessage (edit-start with editId=contact.instagram|contact.phone|contact.address); no navigation.

### Editor address form
- Clicking the location icon or address text opens a dedicated form in the admin panel with two fields:
  - متن آدرس → contact.address
  - لینک گوگل مپ → contact.location_url
- Saving this form updates menu.json and closes the panel.

---

## 16. Admin editor UX rules

- Only one edit form must be visible at a time (showOnly(form)).
- Clicking location/address must close all other forms (product/category/text) and show only the address form.
- Save and Cancel buttons of every form must call closePanel() after success.
- The panel uses a bottom sheet in mobile and a side panel in desktop; all form fields use standard data-edit IDs.
- The admin menu.php must load current values from menu.json before showing the form (editValue, itemName/Price/Desc/Badge, catTitle/Subtitle, addressText/addressMapUrl).

---

## 17. Updated pre-release checklist

- [ ] Hero edge fades into menu smoothly with scroll (opacity starts at 0).
- [ ] Hero CTA uses native smooth scroll (behavior:'smooth') with ~40px offset.
- [ ] Footer has 3 circular SVG icons in one row (Instagram / Phone / Location), no labels.
- [ ] Address text below icons bound to contact.address.
- [ ] Instagram/phone/location actions work in normal mode.
- [ ] Location opens address modal with Google Maps link.
- [ ] Editor: location/address click shows dedicated form with address + map URL fields.
- [ ] Editor: only one form visible; save/cancel close the panel.
- [ ] theme-editor-hooks.js included at end of menu.html.
- [ ] config.json capabilities complete (logo, category_images, item_images, dark_mode).
- [ ] menu.json includes brand.hero_image key (even empty).

---

## 18. Theme Authoring Workflow (Step-by-Step)

Official workflow for building or rewriting a theme. Every theme MUST follow these steps, one PowerShell script per step, with a backup before each step.

### 18.1 Ground Rules
- Always provide PowerShell code (not raw PHP/HTML) to the operator.
- One step at a time. Never dump the whole theme at once (except final rewrite).
- Before every step, create a backup: themes/_backups/<code>-menu-<step>-<timestamp>.html.
- After every step, verify with automated checks.
- Never touch files outside the target theme folder.
- Never add BOM to files. Use UTF8Encoding($false).
- All paths must be relative (./menu.json, ./logo.webp, ../../uploads/..., ../../assets/..., ../../api/...).
- The theme must NOT depend on themes/ at runtime. It is copied into clients/<slug>/ and served from there.

### 18.2 The 5-Step Build (from scratch)

Step 1 - Data files
- Create public/themes/<code>/config.json with code, name, category, capabilities, colors.
- Create public/themes/<code>/menu.json with sample data: brand, contact, categories, items.
- Validate both JSON files with ConvertFrom-Json.

Step 2 - HTML skeleton + CSS + navbar + hero
- Create menu.html with <!DOCTYPE html>, lang="fa" dir="rtl", viewport, Vazirmatn.
- Full CSS variables block: palette, radius, shadows, easing, container.
- Noise overlay and ambient background.
- Glass capsule navbar (fixed, blur, is-scrolled on scroll).
- Full-viewport hero (100vh / 100svh) with background gradient or brand.hero_image, separate glass pills for title and tagline, CTA (hero__cta), hero__fade.
- data-edit on brand.title, brand.tagline, brand.logo.
- fetch('./menu.json') and brand update.
- Scroll listeners for navbar and hero fade.
- Do NOT include the logo capsule inside hero (logo only in navbar).

Step 3 - Dynamic menu + tabs + cards + data-edit
- Menu CSS: .menu-section, .menu-tabs, .menu-category, .item-card, .menu-grid.
- HTML placeholders: header, tabs container, categories container, empty state.
- JS: escapeHtml, toPersianDigits, formatPrice (Persian digits, comma, Toman), resolveImg.
- renderTabs (tab "همه" plus one per category), renderCategoryBlock, renderItemCard (with all data-edit: item.<id>.name/price/desc/image), renderMenu, filterCategories.

Step 4 - Cart (FAB + product modal + cart modal + orders.php)
- Cart CSS: .cart-fab, .modal, .product-modal__*, .cart-modal__*, .toast, body.is-editor .cart-fab { display: none }.
- HTML: FAB with SVG and badge, product modal with qty stepper, cart modal with list/total/table number/submit, toast.
- JS: loadCart and saveCart (localStorage, key cart_<code>, TTL 10 min), cartTotalQty, cartTotalPrice, updateBadge, openProductModal (sets currentQty = 1, updates pmQtyValue), addToCart, updateCartItemQty, renderCartModal, submitOrder (POST to ../../api/orders.php?slug=...), showToast.
- CRITICAL: use event delegation on document (not per-element listeners).
- isEditor detection (window.parent !== window) disables FAB and modals.

Step 5 - Footer + address modal + editor hooks
- Footer CSS: .site-footer, .site-footer__contact with row/nowrap, .site-footer__item, .site-footer__address, .site-footer__copy, .address-modal__*.
- HTML: footer with three SVG icons in one horizontal row, address text, DigiPuzzle link, address modal.
- JS: getContactData, updateFooterFromData, openAddressModal, handleFooterAction (normal: instagram/tel/modal; editor: postMessage({ type: 'edit-start', editId: 'contact.*' })).
- theme-editor-hooks.js loaded conditionally, only inside an iframe.

### 18.3 Post-Build Add-Ons (optional)
- Search: .menu-search input and .menu-search-empty, JS normalizeSearch, matchesSearch, applySearch, bindSearchEvents. Must respect active tab and vice versa.
- Card qty badges: .item-card__qty-badge on card media, updateCardQtyBadges() called in addToCart, updateCartItemQty, renderMenu, submitOrder.
- Mobile responsive: @media (max-width: 767px) block with smaller navbar/hero/search/tabs, single-column grid, bottom-sheet modals (align-items: flex-end, border-radius: 20px 20px 0 0), smaller FAB, 46px footer icons, input { font-size: 16px } to prevent iOS zoom.

### 18.4 Final Rewrite (clean single-file version)
- Merge all CSS and JS into one consistent file.
- Remove duplicate listeners and temporary fixes.
- Use a single bindAll() delegation.
- Keep all features: hero, menu, tabs, search, cart, badges, footer, address modal, responsive, conditional hooks.
- Never touch config.json or menu.json.

---

## 19. Coding Rules (JavaScript)

### 19.1 General
- IIFE wrapper: (function () { 'use strict'; ... })();
- var for ES5 compatibility; no let or const.
- No external JS libraries.
- No inline onclick attributes.
- All dynamic HTML must use escapeHtml().
- All image paths must use resolveImg().

### 19.2 Event Handling - REQUIRED: Event Delegation
- Do NOT bind listeners to dynamically rendered elements one-by-one.
- Use a single document.addEventListener('click', ...) with e.target.closest(...).

### 19.3 Editor Mode
- var isEditor = (window.parent && window.parent !== window);
- If editor: add body.is-editor; hide FAB; disable card clicks and cart actions.
- theme-editor-hooks.js loaded ONLY in iframe mode.
- All data-edit elements must use the real database id.

### 19.4 Cart State
- localStorage key: cart_<code> (for example cart_fitnes1).
- TTL: 10 minutes (CART_TTL_MS = 10 * 60 * 1000).
- Structure: { items: [{ id, name, price, image, quantity }], updatedAt }.
- Validate parsed JSON structure before use.

### 19.5 Order Submission
- Endpoint: ../../api/orders.php?slug=<slug>.
- Slug resolution: query param ?slug=, else path segment before menu.html under /clients/<slug>/.
- Payload: { table_number: "...", items: [{ id, quantity }] }.
- Response: { success, message, data }.
- Disable submit button during request, re-enable in finally.

### 19.6 Search Normalization
- Lowercase, remove ZWNJ and direction marks.
- Normalize Arabic/Persian letters.
- Remove diacritics, collapse whitespace.
- Search in: item name, description, badge, category title.

### 19.7 Anti-Patterns (DO NOT)
- Do not use element.addEventListener on elements that may not exist at bind time.
- Do not use PowerShell -replace with multi-line strings containing special characters. Use IndexOf and Substring.
- Do not generate inline onclick attributes.
- Do not hardcode item data in menu.html; data must come from menu.json.
- Do not reference themes/ path at runtime.
- Do not add BOM to PHP/HTML/JS files.
- Do not modify files outside the target theme folder.
- Do not call stopPropagation() on card clicks; it breaks nested buttons.
- Do not load theme-editor-hooks.js unconditionally; it breaks normal clicks.

---

## 20. PowerShell Conventions (for AI)

### 20.1 Replace Strategy
- Never use -replace with multi-line strings containing regex-special characters.
- Always use IndexOf and Substring for inserting blocks.

### 20.2 File Writing
- Always use [System.IO.File]::WriteAllText($path, $content, (New-Object System.Text.UTF8Encoding($false))).
- Always back up before writing: themes/_backups/<code>-menu-<tag>-<ts>.html.

### 20.3 Verification
- Read back and check markers with Get-Content -Raw -Encoding UTF8.

### 20.4 Idempotency
- Before adding a feature, check if it already exists using a unique marker and exit early if found.

---

## 21. Full Theme Checklist (final)

Structure
- config.json valid: code equals folder name, category allowed, all four capabilities present.
- menu.json valid: brand, contact, categories with real ids.
- menu.html single file, no external JS libraries, Vazirmatn font.

Navbar & Hero
- Glass capsule navbar, is-scrolled on scroll.
- Full viewport hero, separate glass pills for title and tagline.
- CTA hero__cta scrolls smoothly to #menu.
- hero__fade opacity increases from 0 on scroll.
- No logo capsule in hero; logo only in navbar.
- data-edit on brand.title, brand.tagline, brand.logo, brand.hero_image.

Menu
- Data loaded from ./menu.json.
- Dynamic tabs, categories, and item cards.
- data-edit on category title/subtitle and item name/price/desc/image.
- Persian prices with comma and Toman.
- Tab filter works.
- Search input works: normalized, debounced, synced with tab.
- Empty search state message shown when no results.

Cart
- FAB with SVG icon and badge.
- Product modal with qty stepper.
- Cart modal with list, totals, table number, submit.
- localStorage key cart_<code>, TTL 10 min.
- POST to ../../api/orders.php?slug=...
- Card qty badges update in sync.
- Cart disabled in editor mode.

Footer
- Three SVG icons in one horizontal row with flex-direction: row and flex-wrap: nowrap.
- Address text below icons, data-edit="contact.address".
- DigiPuzzle link to https://pazzelmenu.ir.
- Instagram, phone, and address actions work.
- Address modal with Google Maps link.
- Editor: postMessage to parent with edit-start contact.*.

Editor
- isEditor detection.
- body.is-editor class added.
- theme-editor-hooks.js loaded ONLY in iframe.
- Hovering [data-edit] shows dashed outline.

Responsive
- @media (max-width: 767px) block present.
- Single-column grid on mobile.
- Modals as bottom sheets on mobile.
- input { font-size: 16px } prevents iOS zoom.
- No horizontal overflow at 320px.

Security
- All output escaped via escapeHtml().
- No inline onclick.
- No BOM.
- No SQL or server-side code in theme.

Final
- Automated checks pass (all green).
- validate-theme.php passes.
- smoke-test.php <slug> passes.
- Visual test on mobile and desktop.
- Editor test in iframe passes.