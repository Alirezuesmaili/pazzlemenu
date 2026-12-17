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
            <nav>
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