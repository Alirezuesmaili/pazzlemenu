<?php
/**
 * admin/includes/layout.php — هدر و فوتر مشترک پنل ادمین
 */

if (!function_exists('render_admin_header')) {
    function render_admin_header(array $user, string $activePage = ''): void
    {
        $name = $user['client_name'] ?? 'دیجی پازل';
        $logo = $user['client_logo'] ?? null;
        $logoUrl = $logo ? '../' . htmlspecialchars($logo) : '../assets/img/logo.webp';

        $plan = plan_row(getDB(), $user['plan']);

        $navItems = [
            'dashboard' => ['label' => 'داشبورد', 'href' => 'dashboard.php', 'show' => true],
            'menu'      => ['label' => 'منو',      'href' => 'menu.php',      'show' => $user['role'] === 'admin'],
            'users'     => ['label' => 'کاربران',  'href' => 'users.php',     'show' => $user['role'] === 'admin' && can_admin($plan)],
            'orders'    => ['label' => 'سفارش‌ها', 'href' => 'orders.php',    'show' => ($user['role'] === 'cashier') || ($user['role'] === 'admin' && can_cashier($plan))],
            'tickets'   => ['label' => 'تیکت‌ها',  'href' => 'tickets.php',   'show' => $user['role'] === 'admin'],
            'security'  => ['label' => 'امنیت',    'href' => 'security.php',  'show' => true],
        ];
        ?>
        <header class="admin-header">
  <div class="container admin-header__inner">
    <a href="dashboard.php" class="brand">
      <img src="<?= $logoUrl ?>" alt="<?= htmlspecialchars($name) ?>" class="brand__logo">
      <span class="brand__text">
        <strong><?= htmlspecialchars($name) ?></strong>
        <small>پنل مدیریت</small>
      </span>
    </a>
    <button class="nav-toggle" id="adminNavToggle" type="button" aria-label="باز کردن منو" aria-expanded="false">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <line x1="3" y1="6" x2="21" y2="6"/>
        <line x1="3" y1="12" x2="21" y2="12"/>
        <line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>
    <nav class="admin-nav admin-nav--desktop">
      <?php foreach ($navItems as $key => $item): ?>
        <?php if (!$item['show']) continue; ?>
        <a href="<?= $item['href'] ?>" class="<?= $activePage === $key ? 'is-active' : '' ?>">
          <?= $item['label'] ?>
        </a>
      <?php endforeach; ?>
      <a href="logout.php" onclick="return confirm('از حساب خارج می‌شوید؟');">خروج</a>
    </nav>
  </div>
</header>

        <aside class="admin-drawer" id="adminDrawer" aria-hidden="true">
          <div class="admin-drawer__head">
            <span>منوی پنل</span>
            <button class="nav-close" id="adminNavClose" type="button" aria-label="بستن منو">✕</button>
          </div>
          <nav class="admin-drawer__nav">
            <?php foreach ($navItems as $key => $item): ?>
              <?php if (!$item['show']) continue; ?>
              <a href="<?= $item['href'] ?>" class="<?= $activePage === $key ? 'is-active' : '' ?>">
                <?= $item['label'] ?>
              </a>
            <?php endforeach; ?>
            <a href="logout.php" class="nav-logout" onclick="return confirm('از حساب خارج می‌شوید؟');">خروج</a>
          </nav>
        </aside>

        <div class="nav-backdrop" id="adminNavBackdrop"></div>
        <script>
        (function() {
          var toggle = document.getElementById('adminNavToggle');
          var drawer = document.getElementById('adminDrawer');
          var backdrop = document.getElementById('adminNavBackdrop');
          var closeBtn = document.getElementById('adminNavClose');
          if (!toggle || !drawer || !backdrop) return;

          function openNav() {
            drawer.classList.add('is-open');
            backdrop.classList.add('is-open');
            drawer.setAttribute('aria-hidden', 'false');
            toggle.setAttribute('aria-expanded', 'true');
          }
          function closeNav() {
            drawer.classList.remove('is-open');
            backdrop.classList.remove('is-open');
            drawer.setAttribute('aria-hidden', 'true');
            toggle.setAttribute('aria-expanded', 'false');
          }
          toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            if (drawer.classList.contains('is-open')) { closeNav(); } else { openNav(); }
          });
          if (closeBtn) closeBtn.addEventListener('click', closeNav);
          backdrop.addEventListener('click', closeNav);
          document.addEventListener('click', function(e) {
            if (drawer.classList.contains('is-open') && !drawer.contains(e.target) && e.target !== toggle) {
              closeNav();
            }
          });
          document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeNav();
          });
        })();
        </script>
        <?php
    }
}

if (!function_exists('render_admin_footer')) {
    function render_admin_footer(): void
    {
        ?>
        <footer class="admin-footer">
          <div class="container">
            <div class="admin-footer__links">
              <a href="https://pazzelmenu.ir" target="_blank" rel="noopener">سایت دیجی پازل</a>
              <span>·</span>
              <a href="https://pazzelmenu.ir/#contact" target="_blank" rel="noopener">تماس با ما</a>
              <span>·</span>
              <a href="tickets.php">درخواست تیکت</a>
            </div>
            <div class="admin-footer__copy">© ۱۴۰۴ دیجی پازل — تمامی حقوق محفوظ است.</div>
          </div>
        </footer>
        <script src="../assets/js/auto-logout.js"></script>
        <?php
    }
}