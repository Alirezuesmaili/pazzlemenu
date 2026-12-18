<?php
if (!function_exists('render_superadmin_header')) {
    function render_superadmin_header(string $activePage = ''): void
    {
        $navItems = [
            'dashboard' => ['label' => 'داشبورد',   'href' => 'dashboard.php'],
            'clients'   => ['label' => 'کلاینت‌ها', 'href' => 'clients.php'],
            'signup-requests' => ['label' => 'درخواست‌ها', 'href' => 'signup-requests.php'],
            'plans'     => ['label' => 'پلن‌ها',    'href' => 'plans.php'],
            'themes'    => ['label' => 'تم‌ها',     'href' => 'themes.php'],
            'tickets'   => ['label' => 'تیکت‌ها',   'href' => 'tickets.php'],
            'security'  => ['label' => 'امنیت',     'href' => 'security.php'],
            'logout'    => ['label' => 'خروج',      'href' => 'logout.php'],
        ];
        ?>
        <header class="admin-header">
          <div class="container sa-header__inner">
            <a href="dashboard.php" class="sa-brand">
              <img src="../assets/img/logo.webp" alt="دیجی پازل" class="sa-brand__logo">
              <span class="sa-brand__text">
                <strong>دیجی پازل</strong>
                <small>مدیر پلتفرم</small>
              </span>
            </a>
            <nav class="sa-nav">
              <?php foreach ($navItems as $key => $item): ?>
                <a href="<?= $item['href'] ?>" class="sa-nav__link <?= $activePage === $key ? 'is-active' : '' ?>"
                   <?= $key === 'logout' ? 'onclick="return confirm(\'از حساب خارج می‌شوید؟\');"' : '' ?>>
                  <?= $item['label'] ?>
                </a>
              <?php endforeach; ?>
            </nav>
          </div>
        </header>
        <?php
    }
}

if (!function_exists('render_superadmin_footer')) {
    function render_superadmin_footer(): void
    {
        ?>
        <footer class="sa-footer">
          <div class="container">
            <div class="sa-footer__links">
              <a href="https://pazzelmenu.ir" target="_blank" rel="noopener">سایت دیجی پازل</a>
              <span>·</span>
              <a href="https://pazzelmenu.ir/#contact" target="_blank" rel="noopener">تماس با ما</a>
            </div>
            <div class="sa-footer__copy">© ۱۴۰۴ دیجی پازل — مدیر پلتفرم</div>
          </div>
        </footer>
<script src="../assets/js/auto-logout.js"></script>
        <?php
    }
}