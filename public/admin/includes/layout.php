<?php
/**
 * layout.php — هدر و فوتر مشترک پنل ادمین
 */

function render_admin_header(array $user, string $activePage = ''): void
{
    $name = $user['client_name'] ?: 'دیجی پازل';
    $logo = $user['client_logo'];
    $logoUrl = $logo ? '../' . htmlspecialchars($logo) : null;

    $navItems = [
        'dashboard' => ['label' => 'داشبورد', 'href' => 'dashboard.php'],
        'menu' => ['label' => 'منو', 'href' => 'menu.php', 'show' => $user['role'] === 'admin'],
        'users' => ['label' => 'کاربران', 'href' => 'users.php', 'show' => $user['role'] === 'admin' && can_admin(plan_row(getDB(), $user['plan']))],
        'orders' => ['label' => 'سفارش‌ها', 'href' => 'orders.php', 'show' => ($user['role'] === 'cashier') || ($user['role'] === 'admin' && can_cashier(plan_row(getDB(), $user['plan'])))],
        'tickets' => ['label' => 'تیکت‌ها', 'href' => 'tickets.php', 'show' => $user['role'] === 'admin'],
    ];
    ?>
    <header class="admin-header">
      <div class="container admin-header__inner">
        <a href="dashboard.php" class="brand">
          <?php if ($logoUrl): ?>
            <img src="<?= $logoUrl ?>" alt="<?= htmlspecialchars($name) ?>" class="brand__logo">
          <?php else: ?>
            <span class="brand__logo brand__logo--empty"><?= mb_substr($name, 0, 1) ?></span>
          <?php endif; ?>
          <strong><?= htmlspecialchars($name) ?></strong>
        </a>
        <nav>
          <?php foreach ($navItems as $key => $item): ?>
            <?php if (isset($item['show']) && !$item['show']) continue; ?>
            <a href="<?= $item['href'] ?>" class="<?= $activePage === $key ? 'is-active' : '' ?>">
              <?= $item['label'] ?>
            </a>
          <?php endforeach; ?>
          <a href="logout.php">خروج</a>
        </nav>
      </div>
    </header>
    <?php
}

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
        <div class="admin-footer__copy">
          © ۱۴۰۴ دیجی پازل — تمامی حقوق محفوظ است.
        </div>
      </div>
    </footer>
    <?php
}