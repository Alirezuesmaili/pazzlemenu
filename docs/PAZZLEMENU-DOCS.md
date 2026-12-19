# PazzleMenu (Digi Puzzle) — Complete Documentation

## 1 - Project Overview and Structure

### Overview
PazzleMenu is a SaaS platform for digital menus of restaurants and cafes.

### Architecture
Superadmin -> Admin -> Public
     |          |        |
        MySQL Database
              |
        File System (public/)

### Key Architecture Note
After creating a client, everything is copied to client folder:
- clients/<slug>/menu.html
- clients/<slug>/theme.css
- clients/<slug>/menu.json
- clients/<slug>/logo.webp

The client should NOT depend on themes/. themes/ is only for initial creation by superadmin.

### File Tree
public/
- index.php                    (Router)
- db.php                       (DB connection)
- 404.php                      (Error page)
- router.php                   (PHP built-in server router)
- .htaccess                    (Rewrite rules)
- robots.txt, sitemap.xml      (SEO)
- index.html                   (Landing page)
- consult.php                  (فرم درخواست مشاوره تلفنی رایگان — POST + CSRF)
- includes/
  - security.php               (CSRF, Rate Limit, Honeypot, phone validation)
- admin/
  - login.php, logout.php, forgot_password.php
  - dashboard.php, menu.php, users.php, orders.php, tickets.php, security.php
  - includes/
    - auth.php (current_user, require_login, require_admin)
    - layout.php (render_admin_header, render_admin_footer)
    - plan.php (plan_row, can_images, max_items, max_categories, max_users)
    - plan_guard.php (guard_can_add_category, guard_can_add_item, guard_can_upload_*)
    - theme.php (theme_all, theme_capabilities, theme_supports_*)
  - api/
    - menu.php, orders.php, tickets.php, users.php, upload.php, visual-edit.php
- superadmin/
  - login.php, logout.php, forgot_password.php
  - dashboard.php, clients.php, client-edit.php, plans.php, themes.php, tickets.php, security.php
  - signup-requests.php        (مدیریت درخواست‌های مشاوره — لیست + تأیید/رد)
  - includes/auth.php, includes/layout.php
  - includes/client-create.php (تابع مشترک create_client_full — DRY)
  - api/check-username.php     (چک زنده یکتا بودن یوزرنیم)
- api/menu.php
- assets/css/ (admin.css, main.css, auth.css)
- assets/js/ (admin-menu.js, admin-orders.js, admin-tickets.js, admin-users.js, auto-logout.js, main.js)
- assets/img/ (logo.svg, logo.webp, favicon.svg, hero-bg.webp)
- clients/cafe-luce/ (menu.html, menu.json, theme.css, logo.webp, .gitkeep)
- clients/_preview/ (menu.json, theme.css)
- themes/cafe1/, cafe2/, cafe3/, fastfood1/, fastfood2/, fitnes1/, fitnes2/, ghamadi1/, ghamadi2/, hotel1/, hotel2/, pizza1/, restoran1/
- templates/menu-template.html
- demo/cafe1.html, cafe2.html, ...
- uploads/clients/1/ (logo-*.webp)

### Roles
| Role | Access | URL |
|------|--------|-----|
| Superadmin | Manage clients, plans, themes | /superadmin/ |
| Admin (client) | Edit menu, users, orders | /admin/ |
| Public | View menu | /clients/<slug>/menu.html |

### Plans
| Code | max_items | max_categories | allow_images | allow_admin | allow_cashier | max_users | Price |
|------|-----------|----------------|--------------|-------------|---------------|-----------|-------|
| economy | 25 | 4 | 0 | 0 | 0 | 0 | 990,000 |
| standard | 60 | 10 | 0 | 1 | 0 | 2 | 1,790,000 |
| pro | NULL | NULL | 1 | 1 | 1 | 3 | 3,790,000 |
| vip | NULL | NULL | 1 | 1 | 1 | NULL | 8,790,000 |

### Themes (13)
cafe1, cafe2, cafe3, fastfood1, fastfood2, fitnes1, fitnes2, ghamadi1, ghamadi2, hotel1, hotel2, pizza1, restoran1

---

## 2 - Database

### Tables
plans: id, code, name, max_items, max_categories, allow_images, allow_admin, allow_cashier, max_users, price_monthly
clients: id, slug, name, plan_id, domain, status, theme, logo, start_date, plan_duration_days
users: id, client_id, username, password_hash, role, is_active, last_login, recovery_code
platform_admins: id, username, password_hash, is_active, last_login, recovery_code
themes: id, code, name, category, supports_logo, supports_category_images, supports_item_images, supports_dark_mode, colors_json, css_path, is_active, sort_order
categories: id, client_id, name, icon, sort_order
items: id, category_id, name, description, price, image, is_available, sort_order
orders: id, client_id, table_number, status, total, created_at
order_items: id, order_id, item_id, quantity, price
tickets: id, client_id, user_id, subject, body, status, reply, replied_at
activity_logs: id, client_id, user_id, action, details
signup_requests: id, business_name, contact_name, category, phone, notes, status (pending/approved/rejected), admin_note, ip_address, created_at, reviewed_at, reviewed_by

### Seed Data
Plans (4): economy, standard, pro, vip
Themes (13): cafe1, cafe2, cafe3, fastfood1, fastfood2, fitnes1, fitnes2, ghamadi1, ghamadi2, hotel1, hotel2, pizza1, restoran1

---

## 3 - Auth and Security

### Admin Auth (users table)
- login.php: username + password, password_verify with bcrypt
- Session keys: user_id, client_id, username, role, slug
- auth.php: current_user(), require_login(), require_admin()
- forgot_password.php: username + recovery_code, then set new password
- Roles: admin (full access), cashier (orders only)

### Superadmin Auth (platform_admins table)
- login.php: username + password
- Session keys: platform_admin_id, platform_admin_username
- auth.php: require_platform_admin()
- forgot_password.php: same as admin

### Security
- CSRF: tokens in superadmin forms + `includes/security.php` (csrf_token, csrf_field, csrf_verify)
- CSRF در consult.php: token در فرم + `hash_equals`
- Honeypot: فیلد مخفی `website` در consult.php (ضد اسپم)
- Rate limiting: `rate_limit_check()` — ۳ درخواست در ساعت از هر IP
- Phone validation: `is_valid_iran_mobile()` + `normalize_phone()` (تبدیل اعداد فارسی/عربی)
- Input sanitization: `clean_str()` (حذف کاراکترهای کنترلی + محدودیت طول)
- Username uniqueness: چک در users + platform_admins (هم زنده با API هم سمت سرور)
- SQL Injection: PDO with prepared statements
- XSS: htmlspecialchars() for output
- Password: password_hash() with bcrypt
- Session: PHP native
- Upload: getimagesize() check, max 8MB, random filename
- Temporary files: must be deleted after use

### Local Credentials
| Role | Username | Password |
|------|----------|----------|
| Superadmin | alireza | 123456 |
| Admin (cafe-luce) | admin | 123456 |

---

## 4 - Main Site (Landing)

### Files
- public/index.html (landing page, static)
- public/index.php (router for /clients/<slug>/menu.html)

### Features
- Landing page for selling the platform
- Route for client menus: /clients/<slug>/menu.html
- 404 page for not found
- sitemap.xml, robots.txt for SEO
- فرم درخواست مشاوره تلفنی رایگان: `consult.php`
  - POST مستقیم (بدون API جدا)
  - CSRF + Honeypot + Rate limiting
  - اعتبارسنجی سمت سرور (نام، دسته، موبایل ایرانی)
  - ذخیره در جدول `signup_requests` با status=pending
- دکمه‌های هدر لندینگ:
  - دسکتاپ: «ورود» (ghost) + «مشاوره رایگان» (primary)
  - موبایل: «مشاوره رایگان» کنار تاگل + «ورود» داخل منوی کشویی
- منوی موبایل شکیل: هدر (لوگو + نام) + دکمه ورود + لینک‌ها با خط جداکننده + دکمه مشاوره

### Router Logic
index.php:
- Remove /clients/ prefix if present
- Get slug from first path segment
- Check clients/<slug>/ exists (404 if not)
- If relative is menu.html: serve clients/<slug>/menu.html
- Else: serve files from clients/<slug>/

---

## 5 - Superadmin Panel

### Files
public/superadmin/
- dashboard.php, clients.php, client-edit.php, plans.php, themes.php, tickets.php, security.php
- login.php, logout.php, forgot_password.php
- includes/auth.php, includes/layout.php

### Features
- Clients management: list, create, edit, delete
- Plans management: edit limits
- Themes management: activate/deactivate
- Tickets: view and reply
- Security: password change
- **درخواست‌های مشاوره (`signup-requests.php`)**:
  - لیست درخواست‌ها با فیلتر status (all/pending/approved/rejected)
  - آمار کلی (کل، در انتظار، تأیید شده، رد شده)
  - مودال تأیید: نام کسب‌وکار، اسلاگ (خودکار)، پلن، قالب، یوزرنیم/رمز ادمین (خودکار)، رنگ‌ها + iframe پیش‌نمایش زنده
  - چک زنده یکتا بودن یوزرنیم با API `api/check-username.php`
  - مودال رد با یادداشت
  - تأیید → فراخوانی `create_client_full()` (DRY)

### Client Creation
1. Insert into clients table
2. Create clients/<slug>/ folder
3. Create default admin user
4. Copy theme files (menu.html, theme.css) to client folder
5. Create menu.json from DB

---

## 6 - Admin Panel

### Files
public/admin/
- dashboard.php, menu.php, users.php, orders.php, tickets.php, security.php
- login.php, logout.php, forgot_password.php
- includes/auth.php, layout.php, plan.php, plan_guard.php, theme.php
- api/menu.php, orders.php, tickets.php, users.php, upload.php, visual-edit.php

### Features
- Dashboard: stats (categories, items, plan limits, dates)
- Menu editor: iframe with visual editor
- Users: CRUD cashiers (admin only)
- Orders: list and update status (admin/cashier)
- Tickets: create and view
- Security: password change

---

## 7 - Themes System

### Structure
themes/<code>/
- config.json      (code, name, category, capabilities, colors)
- menu.html        (HTML template with inline CSS + JS)
- theme.css        (CSS variables only)

### Capabilities
- logo: show logo in header
- category_images: show category image
- item_images: show item image
- dark_mode: dark mode toggle

### Available Themes (13)
cafe1, cafe2, cafe3, fastfood1, fastfood2, fitnes1, fitnes2, ghamadi1, ghamadi2, hotel1, hotel2, pizza1, restoran1

### Theme cafe3 (Cafe Luce)
- Palette: cream #F7F1E8, brown #9A7B5F, wine #7A3B3F, dark #2B2422
- Design: white rounded cards, dashed lines, prices with comma and Toman
- Capabilities: logo yes, category images no, item images no
- CSS inlined in menu.html

### Expectations
Each theme should be similar to cafe3:
- Clean and minimal design
- RTL support
- Persian numbers and comma for prices
- Responsive
- Editor hooks (data-edit attributes)

---

## 8 - Client Menu

### Folder
clients/<slug>/
- menu.html        (copied from theme, with relative paths)
- menu.json        (data from DB, updated by visual-edit.php)
- theme.css        (copied from theme)
- logo.webp        (client logo)
- .gitkeep

### URLs
Local: http://localhost/pazzlemenu/public/clients/<slug>/menu.html
Production: https://pazzelmenu.ir/clients/<slug>/menu.html

### How menu.html Works
1. Fetch menu.json from same folder (./menu.json)
2. Render brand, contact, categories, items
3. If in editor mode (window.parent !== window), enable click editing

### Relative Paths
- CSS: ./theme.css
- Logo: ./logo.webp
- JSON: ./menu.json
- Assets: ../../assets/...

---

## 9 - APIs

### Superadmin APIs
- `/superadmin/api/check-username.php` (GET): چک زنده یکتا بودن یوزرنیم (برای مودال تأیید)

### Admin APIs
- /admin/api/visual-edit.php (POST): edit, add-category, delete-category, add-item, delete-item, set-image
- /admin/api/upload.php (POST): image upload (product/category/logo)
- /admin/api/menu.php (GET/POST): CRUD for categories and items
- /admin/api/users.php (GET/POST): CRUD for users
- /admin/api/orders.php (GET/POST): list and update status
- /admin/api/tickets.php (GET/POST): list and create tickets

### Public APIs
- /api/menu.php (GET): menu data for a client

### Response Format
{ "success": true, "message": "...", "data": {} }

On error: { "success": false, "message": "..." }

### Error Codes
200 OK, 400 Bad Request, 401 Unauthorized, 403 Forbidden (plan limit), 404 Not Found, 405 Method Not Allowed, 500 Server Error

---

## 10 - Monitoring

### Current State
- No monitoring system implemented yet
- No logging system (except error_log in PHP)
- No uptime monitoring
- No error tracking (Sentry, etc.)

### Future
- Add error logging to file
- Add activity logs (table exists)
- Add uptime monitoring
- Add performance monitoring

---

## 11 - SEO and DNS

### Current State
- sitemap.xml exists
- robots.txt exists
- No Google Search Console setup
- No custom domain for clients (e.g., cafe-luce.pazzelmenu.ir)
- No meta tags optimization

### Future
- Add Google Search Console
- Add meta tags for each client menu
- Custom domain for clients (needs DNS wildcard support)
- Structured data (JSON-LD) for menus
- Open Graph tags for social sharing

---

## 12 - AI Workflow

### Role
AI must act like a professional software engineer:
- Coding principles: SOLID, DRY, KISS
- Security: SQL Injection, XSS, CSRF, Path Traversal
- Clean code: readable, documented, no duplication
- Testing: test locally before any change
- Step by step: small changes
- PowerShell code: always provide PowerShell, not raw PHP

### Workflow
1. AI provides PowerShell code
2. User pastes in PowerShell and runs
3. User provides output to AI
4. AI provides next step
5. Test locally
6. Push to GitHub
7. Auto deploy
8. Test production

### Rules
- Always PowerShell (not raw PHP)
- Step by step (small changes)
- Explain each step
- DRY, KISS, Security
- Backup before DB changes
- Delete temporary files after use
- No BOM in PHP files
- Relative paths (../../)
- X-Forwarded-Proto for HTTPS detection
- Sync DB after visual-edit
- Themes only for initial creation

### What AI Should NOT Do
- No automatic push
- No modifying files outside section
- No deleting critical files
- No DB changes without backup
- No raw PHP code
- No big changes at once

### Local Credentials
| Role | Username | Password |
|------|----------|----------|
| Superadmin | alireza | 123456 |
| Admin (cafe-luce) | admin | 123456 |

---

## 13 - Changelog (نسخه ثبت‌نام/مشاوره — 20261218-135331)

### فایل‌های جدید
- `public/consult.php` — فرم درخواست مشاوره تلفنی رایگان (POST + امنیت)
- `public/includes/security.php` — توابع امنیتی مشترک (CSRF, Rate Limit, Honeypot, phone)
- `public/superadmin/signup-requests.php` — مدیریت درخواست‌های مشاوره
- `public/superadmin/includes/client-create.php` — تابع مشترک `create_client_full()` (DRY)
- `public/superadmin/api/check-username.php` — API چک زنده یوزرنیم
- `public/assets/css/auth.css` — استایل مشترک صفحات احراز هویت (ورود / مشاوره)

### فایل‌های تغییر یافته
- `public/index.html` — دکمه‌های هدر (ورود + مشاوره) + منوی موبایل شکیل
- `public/assets/css/main.css` — استایل هدر (header-actions) + منوی موبایل + منوی دسکتاپ
- `public/admin/login.php` — لود auth.css + لینک «بازگشت به سایت»
- `public/superadmin/login.php` — لود auth.css + لینک «بازگشت به سایت»
- `public/superadmin/includes/layout.php` — لینک «درخواست‌ها» در منو

### جدول جدید
- `signup_requests` — درخواست‌های مشاوره (با status, ip_address, reviewed_at, reviewed_by)

### نکات امنیتی پیاده‌شده
- CSRF token در consult.php
- Honeypot field (`website`)
- Rate limiting (۳ درخواست در ساعت از هر IP)
- اعتبارسنجی موبایل ایرانی (با پشتیبانی اعداد فارسی/عربی)
- پاکسازی ورودی‌ها (`clean_str`)
- چک یکتا بودن یوزرنیم (هم زنده، هم سمت سرور — در users و platform_admins)
- PDO Prepared Statements در همه کوئری‌ها
- `htmlspecialchars()` در همه خروجی‌ها

### جریان کاری
1. کاربر فرم `consult.php` را پر می‌کند
2. درخواست در `signup_requests` با `status = pending` ذخیره می‌شود
3. superadmin در `signup-requests.php` درخواست را می‌بیند
4. با «تأیید» → مودال باز می‌شود → انتخاب پلن، قالب، یوزرنیم/رمز، رنگ‌ها
5. `create_client_full()` کلاینت + کاربر ادمین + پوشه + theme.css + menu.json را می‌سازد
6. وضعیت درخواست به `approved` تغییر می‌کند

---

## 14 - Theme Authoring Workflow (short version)

### 14.1 Build/Rewrite Procedure (5 steps)

| Step | Output | Tool |
|------|--------|------|
| 1 | config.json and sample menu.json | PowerShell |
| 2 | menu.html skeleton, CSS, glass navbar, capsule hero | PowerShell |
| 3 | Dynamic menu, tabs, cards, data-edit | PowerShell |
| 4 | Cart: FAB, product modal, cart modal, orders.php | PowerShell |
| 5 | Three-icon footer, address modal, theme-editor-hooks.js | PowerShell |

Optional add-ons after the 5 steps:
- Live search (.menu-search) synced with tabs.
- Card quantity badges (.item-card__qty-badge).
- Mobile responsive (@media (max-width: 767px)).
- Final rewrite into one clean single file.

### 14.2 Golden Rules (12 items)
1. Always PowerShell, never raw PHP or HTML.
2. Step by step; one script per step.
3. Backup before each step: themes/_backups/<code>-menu-<step>-<ts>.html.
4. No BOM; always UTF8Encoding($false).
5. Relative paths: ./menu.json, ./logo.webp, ../../uploads/..., ../../assets/..., ../../api/....
6. Theme independent of themes/; copied to clients/<slug>/ on client creation.
7. No external JS libraries; Vanilla JS only (ES5, var).
8. All dynamic output escaped via escapeHtml().
9. Events via Event Delegation: one document.addEventListener('click') and closest().
10. theme-editor-hooks.js loaded only in iframe.
11. No changes outside the target theme folder.
12. Correct isEditor detection; cart disabled in iframe.

### 14.3 PowerShell Replace Pattern
Wrong: using -replace with multi-line strings that contain special characters.

Right: using IndexOf and Substring to insert blocks.

### 14.4 Idempotency
Check if the feature already exists before adding it.

### 14.5 Automated Verification After Each Step
Read the file back and check markers; print OK or FAIL per check.

### 14.6 Reference Standard Theme
- themes/fitnes1/ is the first fully standard theme after 5 steps, search, card badges, responsive, and final rewrite.
- Files: config.json, menu.json, menu.html (about 75 KB).
- Features: glass navbar, capsule hero without logo capsule, dynamic menu, tabs, search, cart, card quantity badges, three-icon footer, address modal, full responsive, iframe editor.

### 14.7 Final Theme Checklist (summary)
Full details in THEME-STANDARD.md section 21.

- config.json valid.
- menu.json valid.
- Glass navbar and is-scrolled.
- Hero 100vh with separate title and tagline pills, CTA, hero__fade.
- Dynamic menu, tabs, search, real data-edit ids.
- Full cart: FAB, product modal, cart modal, orders.php.
- Card quantity badges.
- Three-icon footer in one horizontal row, address, modal, DigiPuzzle link.
- Conditional theme-editor-hooks.js only in iframe.
- Complete @media (max-width: 767px) block.
- No BOM, no inline onclick, no external libraries.
- Global Event Delegation.
- Automated checks pass.