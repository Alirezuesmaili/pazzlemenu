<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/client-create.php';
require_once __DIR__ . '/../admin/includes/theme.php';

$admin = require_platform_admin();
$pdo = getDB();

$msg = '';
$err = '';

// ===== پردازش POST: تأیید یا رد =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $requestId = (int)($_POST['request_id'] ?? 0);

    if ($requestId <= 0) {
        $err = 'درخواست یافت نشد.';
    } else {
        $st = $pdo->prepare("SELECT * FROM signup_requests WHERE id = ? LIMIT 1");
        $st->execute([$requestId]);
        $req = $st->fetch();

        if (!$req) {
            $err = 'درخواست یافت نشد.';
        } elseif ($req['status'] !== 'pending') {
            $err = 'این درخواست قبلاً بررسی شده است.';
        } else {

            // ===== تأیید =====
            if ($action === 'approve') {
                $slug = trim($_POST['slug'] ?? '');
                $planId = (int)($_POST['plan_id'] ?? 0);
                $theme = trim($_POST['theme'] ?? 'default');
                $adminUser = trim($_POST['admin_username'] ?? '');
                $adminPass = (string)($_POST['admin_password'] ?? '');
                $cInk = trim($_POST['c_ink'] ?? '#1F3123');
                $cAmber = trim($_POST['c_amber'] ?? '#BE6C11');
                $cSand = trim($_POST['c_sand'] ?? '#CFAC7F');
                $cCream = trim($_POST['c_cream'] ?? '#F0DFC1');

                if ($adminPass === '') {
                    $adminPass = substr(bin2hex(random_bytes(4)), 0, 8);
                }

                $result = create_client_full($pdo, [
                    'name' => $req['business_name'],
                    'slug' => $slug,
                    'plan_id' => $planId,
                    'theme' => $theme,
                    'admin_username' => $adminUser,
                    'admin_password' => $adminPass,
                    'c_ink' => $cInk,
                    'c_amber' => $cAmber,
                    'c_sand' => $cSand,
                    'c_cream' => $cCream,
                ]);

                if ($result['success']) {
                    $pdo->prepare("UPDATE signup_requests SET status = 'approved', reviewed_at = NOW(), reviewed_by = ?, admin_note = ? WHERE id = ?")
                        ->execute([$admin['id'] ?? null, $req['phone'], $requestId]);

                    $msg = "کلاینت «{$req['business_name']}» ساخته شد. یوزرنیم: $adminUser | رمز: $adminPass";
                } else {
                    $err = $result['error'];
                }
            }

            // ===== رد =====
            elseif ($action === 'reject') {
                $note = trim($_POST['admin_note'] ?? '');
                $pdo->prepare("UPDATE signup_requests SET status = 'rejected', reviewed_at = NOW(), reviewed_by = ?, admin_note = ? WHERE id = ?")
                    ->execute([$admin['id'] ?? null, $note, $requestId]);
                $msg = 'درخواست رد شد.';
            }
        }
    }
}

// ===== فیلتر status =====
$filter = $_GET['status'] ?? 'all';
$allowedFilters = ['all', 'pending', 'approved', 'rejected'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

// ===== آمار =====
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
    FROM signup_requests
")->fetch();

// ===== لیست درخواست‌ها =====
$sql = "SELECT * FROM signup_requests";
$params = [];
if ($filter !== 'all') {
    $sql .= " WHERE status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY created_at DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$requests = $st->fetchAll();

// ===== داده‌های کمکی برای مودال =====
$plans = $pdo->query("SELECT * FROM plans ORDER BY price_monthly")->fetchAll();
$themesList = theme_list();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>درخواست‌های مشاوره | مدیر پلتفرم</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
  .sr-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }
  .sr-stat { position: relative; background: #fff; border: 1px solid #e5e5ea; border-radius: 18px; padding: 22px 18px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,.04); transition: all .3s; overflow: hidden; }
  .sr-stat::before { content: ''; position: absolute; top: 0; inset-inline: 0; height: 4px; background: #e5e5ea; }
  .sr-stat:hover { transform: translateY(-4px); box-shadow: 0 12px 28px rgba(0,0,0,.10); border-color: #0071e3; }
  .sr-stat__num { font-size: 2rem; font-weight: 800; color: #1d1d1f; line-height: 1.1; }
  .sr-stat__label { font-size: .78rem; color: #6e6e73; margin-top: 6px; }
  .sr-stat--pending::before  { background: #f59e0b; }
  .sr-stat--pending .sr-stat__num  { color: #b45309; }
  .sr-stat--approved::before { background: #22c55e; }
  .sr-stat--approved .sr-stat__num { color: #166534; }
  .sr-stat--rejected::before { background: #ef4444; }
  .sr-stat--rejected .sr-stat__num { color: #b91c1c; }

  .sr-filters { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
  .sr-filter { padding: 9px 18px; border-radius: 999px; font-size: .82rem; font-weight: 600; text-decoration: none; color: #6e6e73; background: #f5f5f7; border: 1.5px solid transparent; transition: all .25s; }
  .sr-filter:hover { color: #1d1d1f; background: #e5e5ea; }
  .sr-filter.is-active { color: #fff; background: #0071e3; border-color: #0071e3; box-shadow: 0 4px 14px rgba(0,113,227,.28); }

  .items-table { width: 100%; border-collapse: separate; border-spacing: 0; background: #fff; border-radius: 18px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,.06); border: 1px solid #e5e5ea; }
  .items-table thead th { background: #f5f5f7; color: #6e6e73; font-size: .78rem; font-weight: 700; text-align: right; padding: 14px 16px; border-bottom: 1px solid #e5e5ea; white-space: nowrap; }
  .items-table tbody td { padding: 14px 16px; font-size: .85rem; color: #1d1d1f; border-bottom: 1px solid #f0f0f3; vertical-align: middle; }
  .items-table tbody tr:last-child td { border-bottom: none; }
  .items-table tbody tr:hover { background: #fafbfc; }

  .sr-phone { direction: ltr; display: inline-block; font-family: monospace; font-size: .85rem; color: #0071e3; text-decoration: none; font-weight: 700; padding: 4px 10px; border-radius: 8px; background: #e8f0fe; transition: all .2s; }
  .sr-phone:hover { background: #0071e3; color: #fff; }

  .sr-status { display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; border-radius: 999px; font-size: .74rem; font-weight: 700; white-space: nowrap; }
  .sr-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
  .sr-status--pending  { background: #fef3c7; color: #b45309; }
  .sr-status--approved { background: #dcfce7; color: #166534; }
  .sr-status--rejected { background: #fee2e2; color: #b91c1c; }

  .sr-date { font-size: .78rem; color: #1d1d1f; white-space: nowrap; font-weight: 600; }
  .sr-notes { font-size: .78rem; color: #6e6e73; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; }

  .sr-actions { display: flex; gap: 6px; flex-wrap: wrap; }
  .btn-action { display: inline-flex; align-items: center; justify-content: center; padding: 6px 12px; border-radius: 8px; font-size: .74rem; font-weight: 600; border: none; cursor: pointer; transition: all .2s; font-family: inherit; white-space: nowrap; }
  .btn-approve { background: #dcfce7; color: #166534; }
  .btn-approve:hover { background: #22c55e; color: #fff; }
  .btn-reject { background: #fee2e2; color: #b91c1c; }
  .btn-reject:hover { background: #ef4444; color: #fff; }

  /* ===== مودال ===== */
  .sr-modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,.5); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 9999; padding: 20px; overflow-y: auto; }
  .sr-modal-backdrop.is-open { display: flex; }
  .sr-modal { background: #fff; border-radius: 20px; width: 100%; max-width: 580px; max-height: 92vh; overflow-y: auto; box-shadow: 0 30px 80px rgba(0,0,0,.3); animation: srModalIn .3s; }
  @keyframes srModalIn { from { opacity: 0; transform: translateY(20px) scale(.96); } to { opacity: 1; transform: translateY(0) scale(1); } }
  .sr-modal__header { display: flex; align-items: center; justify-content: space-between; padding: 20px 24px 12px; border-bottom: 1px solid #f0f0f3; }
  .sr-modal__title { font-size: 1.1rem; font-weight: 800; color: #1d1d1f; margin: 0; }
  .sr-modal__close { width: 32px; height: 32px; border-radius: 50%; border: none; background: #f5f5f7; color: #6e6e73; cursor: pointer; font-size: 1.1rem; display: grid; place-items: center; transition: all .2s; }
  .sr-modal__close:hover { background: #fee2e2; color: #b91c1c; }
  .sr-modal__body { padding: 16px 24px; }
  .sr-modal__footer { display: flex; gap: 8px; justify-content: flex-end; padding: 12px 24px 20px; border-top: 1px solid #f0f0f3; }
  .sr-modal__field { margin-bottom: 14px; }
  .sr-modal__field label { display: block; font-size: .78rem; font-weight: 600; color: #1d1d1f; margin-bottom: 6px; }
  .sr-modal__field input, .sr-modal__field select, .sr-modal__field textarea { width: 100%; padding: 10px 14px; border: 1.5px solid #e5e5ea; border-radius: 10px; font-family: inherit; font-size: .85rem; color: #1d1d1f; outline: none; transition: all .2s; background: #fff; }
  .sr-modal__field input:focus, .sr-modal__field select:focus, .sr-modal__field textarea:focus { border-color: #0071e3; box-shadow: 0 0 0 3px rgba(0,113,227,.12); }
  .sr-modal__info { background: #f5f5f7; border-radius: 10px; padding: 10px 14px; font-size: .8rem; color: #6e6e73; margin-bottom: 16px; }
  .btn-modal-primary { padding: 10px 20px; border-radius: 999px; border: none; background: #0071e3; color: #fff; font-weight: 600; font-size: .82rem; cursor: pointer; transition: all .2s; font-family: inherit; }
  .btn-modal-primary:hover { background: #0077ed; box-shadow: 0 6px 20px rgba(0,113,227,.3); }
  .btn-modal-danger { padding: 10px 20px; border-radius: 999px; border: none; background: #dc2626; color: #fff; font-weight: 600; font-size: .82rem; cursor: pointer; transition: all .2s; font-family: inherit; }
  .btn-modal-danger:hover { background: #b91c1c; box-shadow: 0 6px 20px rgba(220,38,38,.3); }
  .btn-modal-cancel { padding: 10px 20px; border-radius: 999px; border: 1.5px solid #d2d2d7; background: #fff; color: #1d1d1f; font-weight: 600; font-size: .82rem; cursor: pointer; transition: all .2s; font-family: inherit; }
  .btn-modal-cancel:hover { background: #f5f5f7; border-color: #86868b; }

  .color-row { display: flex; gap: 6px; align-items: center; margin-bottom: 8px; }
  .color-row input[type="color"] { width: 40px; height: 36px; padding: 0; border: 1px solid #e5e5ea; border-radius: 8px; cursor: pointer; flex-shrink: 0; }
  .color-row input[type="text"] { flex: 1; min-width: 0; font-family: monospace; font-size: .8rem; padding: 6px 8px; border: 1px solid #e5e5ea; border-radius: 8px; }

  .sa-preview-wrap { background: #fff; border-radius: 14px; padding: 12px; border: 1px solid #e5e5ea; margin-top: 12px; }
  .sa-preview-wrap iframe { width: 100%; height: 400px; border: 0; border-radius: 10px; background: #f5f5f7; display: block; }
  .sa-preview-label { font-size: 0.8rem; color: #6e6e73; margin-bottom: 8px; }

  @media (max-width: 900px) {
    .sr-stats { grid-template-columns: repeat(2, 1fr); gap: 12px; }
    .sr-stat { padding: 18px 14px; }
    .sr-stat__num { font-size: 1.6rem; }
  }
  @media (max-width: 640px) {
    .sr-filters { gap: 6px; }
    .sr-filter { padding: 7px 14px; font-size: .76rem; }
    .items-table, .items-table thead, .items-table tbody, .items-table th, .items-table td, .items-table tr { display: block; }
    .items-table thead { display: none; }
    .items-table tbody tr { margin-bottom: 14px; border: 1px solid #e5e5ea; border-radius: 14px; padding: 12px; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.04); }
    .items-table tbody td { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 8px 4px; border-bottom: 1px solid #f0f0f3; text-align: left; font-size: .82rem; }
    .items-table tbody td:last-child { border-bottom: none; }
    .items-table tbody td::before { content: attr(data-label); font-weight: 700; color: #6e6e73; font-size: .74rem; flex-shrink: 0; }
    .sr-notes { max-width: 180px; }
  }
</style>
</head>
<body class="admin-body">
<?php render_superadmin_header('signup-requests'); ?>

<main class="container admin-main">
  <h1>درخواست‌های مشاوره</h1>

  <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <div class="sr-stats">
    <div class="sr-stat">
      <div class="sr-stat__num"><?= (int)$stats['total'] ?></div>
      <div class="sr-stat__label">کل</div>
    </div>
    <div class="sr-stat sr-stat--pending">
      <div class="sr-stat__num"><?= (int)$stats['pending'] ?></div>
      <div class="sr-stat__label">در انتظار</div>
    </div>
    <div class="sr-stat sr-stat--approved">
      <div class="sr-stat__num"><?= (int)$stats['approved'] ?></div>
      <div class="sr-stat__label">تأیید شده</div>
    </div>
    <div class="sr-stat sr-stat--rejected">
      <div class="sr-stat__num"><?= (int)$stats['rejected'] ?></div>
      <div class="sr-stat__label">رد شده</div>
    </div>
  </div>

  <div class="sr-filters">
    <a href="?status=all" class="sr-filter <?= $filter === 'all' ? 'is-active' : '' ?>">همه</a>
    <a href="?status=pending" class="sr-filter <?= $filter === 'pending' ? 'is-active' : '' ?>">در انتظار</a>
    <a href="?status=approved" class="sr-filter <?= $filter === 'approved' ? 'is-active' : '' ?>">تأیید شده</a>
    <a href="?status=rejected" class="sr-filter <?= $filter === 'rejected' ? 'is-active' : '' ?>">رد شده</a>
  </div>

  <?php if (empty($requests)): ?>
    <p class="muted">درخواستی با این فیلتر یافت نشد.</p>
  <?php else: ?>
    <table class="items-table">
      <thead>
        <tr>
          <th>#</th>
          <th>کسب‌وکار</th>
          <th>مسئول</th>
          <th>دسته</th>
          <th>تماس</th>
          <th>توضیحات</th>
          <th>وضعیت</th>
          <th>تاریخ</th>
          <th>عملیات</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($requests as $r): ?>
          <tr>
            <td data-label="#"><?= (int)$r['id'] ?></td>
            <td data-label="کسب‌وکار"><?= htmlspecialchars($r['business_name']) ?></td>
            <td data-label="مسئول"><?= htmlspecialchars($r['contact_name']) ?></td>
            <td data-label="دسته"><?= htmlspecialchars($r['category']) ?></td>
            <td data-label="تماس">
              <a href="tel:<?= htmlspecialchars($r['phone']) ?>" class="sr-phone"><?= htmlspecialchars($r['phone']) ?></a>
            </td>
            <td data-label="توضیحات">
              <?php if (!empty($r['notes'])): ?>
                <span class="sr-notes" title="<?= htmlspecialchars($r['notes']) ?>"><?= htmlspecialchars($r['notes']) ?></span>
              <?php else: ?>
                <span class="muted">—</span>
              <?php endif; ?>
            </td>
            <td data-label="وضعیت">
              <?php
                $statusMap = [
                  'pending'  => ['label' => 'در انتظار',  'class' => 'sr-status--pending'],
                  'approved' => ['label' => 'تأیید شده', 'class' => 'sr-status--approved'],
                  'rejected' => ['label' => 'رد شده',    'class' => 'sr-status--rejected'],
                ];
                $s = $statusMap[$r['status']] ?? ['label' => $r['status'], 'class' => ''];
              ?>
              <span class="sr-status <?= $s['class'] ?>"><?= htmlspecialchars($s['label']) ?></span>
            </td>
            <td data-label="تاریخ">
              <span class="sr-date"><?= htmlspecialchars(jalali_date($r['created_at'])) ?> <span style="color:#86868b;font-size:.72rem;"><?= date('H:i', strtotime($r['created_at'])) ?></span></span>
            </td>
            <td data-label="عملیات">
              <?php if ($r['status'] === 'pending'): ?>
                <div class="sr-actions">
                  <button type="button" class="btn-action btn-approve" onclick="openApproveModal(<?= (int)$r['id'] ?>)">تأیید</button>
                  <button type="button" class="btn-action btn-reject" onclick="openRejectModal(<?= (int)$r['id'] ?>)">رد</button>
                </div>
              <?php else: ?>
                <span class="muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>

<!-- ===== مودال تأیید ===== -->
<div class="sr-modal-backdrop" id="approveModal">
  <div class="sr-modal">
    <div class="sr-modal__header">
      <h2 class="sr-modal__title">تأیید درخواست و ساخت کلاینت</h2>
      <button type="button" class="sr-modal__close" onclick="closeModal('approveModal')">×</button>
    </div>
    <form method="post" id="approveForm">
      <input type="hidden" name="action" value="approve">
      <input type="hidden" name="request_id" id="approve_request_id">

      <div class="sr-modal__body">
        <div class="sr-modal__info" id="approve_info"></div>

        <div class="sr-modal__field">
          <label>نام کسب‌وکار</label>
          <input type="text" name="name" id="approve_name" required>
        </div>

        <div class="sr-modal__field">
          <label>اسلاگ (آدرس کلاینت) <span style="color:#dc2626">*</span></label>
          <input type="text" name="slug" id="approve_slug" placeholder="cafe-luce" required pattern="[a-z0-9-]+">
        </div>

        <div class="sr-modal__field">
          <label>پلن <span style="color:#dc2626">*</span></label>
          <select name="plan_id" id="approve_plan_id" required>
            <option value="">انتخاب کنید</option>
            <?php foreach ($plans as $p): ?>
              <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?> — <?= number_format((int)$p['price_monthly']) ?> تومان</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="sr-modal__field">
          <label>قالب منو <span style="color:#dc2626">*</span></label>
          <select name="theme" id="approve_theme" required>
            <?php foreach ($themesList as $code => $t): ?>
              <option value="<?= htmlspecialchars($code) ?>"><?= htmlspecialchars($t['name'] ?? $code) ?> (<?= htmlspecialchars($t['category'] ?? '—') ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="sr-modal__field">
          <label>نام کاربری ادمین <span style="color:#dc2626">*</span></label>
          <input type="text" name="admin_username" id="approve_admin_username" placeholder="admin" required minlength="3" maxlength="50" autocomplete="off">
          <small id="username_status" style="font-size:.74rem; margin-top:4px; display:block; min-height:16px;"></small>
        </div>

        <div class="sr-modal__field">
          <label>رمز عبور ادمین <span style="color:#dc2626">*</span></label>
          <input type="text" name="admin_password" id="approve_admin_password" placeholder="حداقل ۶ کاراکتر" required minlength="6">
        </div>

        <div class="sr-modal__field">
          <label>رنگ اصلی (Ink)</label>
          <div class="color-row">
            <input type="color" name="c_ink" id="approve_c_ink" value="#1F3123">
            <input type="text" id="approve_c_ink_hex" value="#1F3123" maxlength="7">
          </div>
        </div>
        <div class="sr-modal__field">
          <label>رنگ دوم (Amber)</label>
          <div class="color-row">
            <input type="color" name="c_amber" id="approve_c_amber" value="#BE6C11">
            <input type="text" id="approve_c_amber_hex" value="#BE6C11" maxlength="7">
          </div>
        </div>
        <div class="sr-modal__field">
          <label>رنگ سوم (Sand)</label>
          <div class="color-row">
            <input type="color" name="c_sand" id="approve_c_sand" value="#CFAC7F">
            <input type="text" id="approve_c_sand_hex" value="#CFAC7F" maxlength="7">
          </div>
        </div>
        <div class="sr-modal__field">
          <label>رنگ چهارم (Cream)</label>
          <div class="color-row">
            <input type="color" name="c_cream" id="approve_c_cream" value="#F0DFC1">
            <input type="text" id="approve_c_cream_hex" value="#F0DFC1" maxlength="7">
          </div>
        </div>

        <!-- پیش‌نمایش زنده -->
        <div class="sa-preview-wrap">
          <div class="sa-preview-label">پیش‌نمایش زنده</div>
          <iframe id="approvePreviewFrame" src="about:blank"></iframe>
        </div>
      </div>

      <div class="sr-modal__footer">
        <button type="button" class="btn-modal-cancel" onclick="closeModal('approveModal')">انصراف</button>
        <button type="submit" class="btn-modal-primary">تأیید و ساخت کلاینت</button>
      </div>
    </form>
  </div>
</div>

<!-- ===== مودال رد ===== -->
<div class="sr-modal-backdrop" id="rejectModal">
  <div class="sr-modal">
    <div class="sr-modal__header">
      <h2 class="sr-modal__title">رد درخواست</h2>
      <button type="button" class="sr-modal__close" onclick="closeModal('rejectModal')">×</button>
    </div>
    <form method="post">
      <input type="hidden" name="action" value="reject">
      <input type="hidden" name="request_id" id="reject_request_id">
      <div class="sr-modal__body">
        <div class="sr-modal__info" id="reject_info"></div>
        <div class="sr-modal__field">
          <label>یادداشت (اختیاری)</label>
          <textarea name="admin_note" rows="3" placeholder="دلیل رد درخواست..."></textarea>
        </div>
      </div>
      <div class="sr-modal__footer">
        <button type="button" class="btn-modal-cancel" onclick="closeModal('rejectModal')">انصراف</button>
        <button type="submit" class="btn-modal-danger">رد درخواست</button>
      </div>
    </form>
  </div>
</div>

<?php render_superadmin_footer(); ?>

<script>
const REQ = <?= json_encode($requests, JSON_UNESCAPED_UNICODE) ?>;

function openApproveModal(id) {
  const r = REQ.find(x => x.id === id);
  if (!r) return;

  document.getElementById('approve_request_id').value = r.id;
  document.getElementById('approve_info').innerHTML =
    '<b>' + escapeHtml(r.business_name) + '</b> — ' + escapeHtml(r.contact_name) +
    ' — ' + escapeHtml(r.phone);

  document.getElementById('approve_name').value = r.business_name;
  document.getElementById('approve_slug').value = r.business_name
    .replace(/\s+/g, '-')
    .replace(/[^a-zA-Z0-9-]/g, '')
    .toLowerCase();

  document.getElementById('approve_admin_username').value = 'admin';
  document.getElementById('approve_admin_password').value = Math.random().toString(36).slice(2, 10);

  // پیش‌نمایش زنده
  updatePreview();

  document.getElementById('approveModal').classList.add('is-open');
}

function openRejectModal(id) {
  const r = REQ.find(x => x.id === id);
  if (!r) return;

  document.getElementById('reject_request_id').value = r.id;
  document.getElementById('reject_info').innerHTML =
    '<b>' + escapeHtml(r.business_name) + '</b> — ' + escapeHtml(r.contact_name) +
    ' — ' + escapeHtml(r.phone);

  document.getElementById('rejectModal').classList.add('is-open');
}

function closeModal(id) {
  document.getElementById(id).classList.remove('is-open');
}

function escapeHtml(s) {
  const div = document.createElement('div');
  div.textContent = s;
  return div.innerHTML;
}

// ===== پیش‌نمایش زنده (شبیه clients.php) =====
function updatePreview() {
  const iframe = document.getElementById('approvePreviewFrame');
  if (!iframe) return;
  const params = new URLSearchParams({
    theme: document.getElementById('approve_theme').value || 'default',
    name: document.getElementById('approve_name').value || 'کلاینت جدید',
    c_ink: document.getElementById('approve_c_ink').value || '#1F3123',
    c_amber: document.getElementById('approve_c_amber').value || '#BE6C11',
    c_sand: document.getElementById('approve_c_sand').value || '#CFAC7F',
    c_cream: document.getElementById('approve_c_cream').value || '#F0DFC1',
    t: Date.now()
  });
  iframe.src = '../preview.php?' + params.toString();
}

['approve_name', 'approve_theme', 'approve_c_ink', 'approve_c_amber', 'approve_c_sand', 'approve_c_cream'].forEach(id => {
  const el = document.getElementById(id);
  if (el) {
    el.addEventListener('input', updatePreview);
    el.addEventListener('change', updatePreview);
  }
});

// همگام‌سازی color picker با hex
function syncColor(colorId, hexId) {
  const color = document.getElementById(colorId);
  const hex = document.getElementById(hexId);
  if (!color || !hex) return;

  color.addEventListener('input', () => {
    hex.value = color.value.toUpperCase();
    updatePreview();
  });

  hex.addEventListener('input', () => {
    let v = hex.value.trim();
    if (!v.startsWith('#')) v = '#' + v;
    if (/^#[0-9a-fA-F]{6}$/.test(v)) {
      color.value = v.toLowerCase();
      updatePreview();
    }
  });
}
syncColor('approve_c_ink', 'approve_c_ink_hex');
syncColor('approve_c_amber', 'approve_c_amber_hex');
syncColor('approve_c_sand', 'approve_c_sand_hex');
syncColor('approve_c_cream', 'approve_c_cream_hex');

// ===== چک زنده یوزرنیم =====
let usernameTimer = null;
let usernameController = null;

function checkUsername(value) {
  const statusEl = document.getElementById('username_status');
  if (!statusEl) return;

  if (!value || value.length < 3) {
    statusEl.textContent = '';
    statusEl.style.color = '';
    return;
  }

  // نمایش «در حال بررسی»
  statusEl.textContent = 'در حال بررسی...';
  statusEl.style.color = '#86868b';

  // لغو درخواست قبلی
  if (usernameController) usernameController.abort();
  usernameController = new AbortController();

  fetch('api/check-username.php?username=' + encodeURIComponent(value), {
    signal: usernameController.signal
  })
    .then(res => res.json())
    .then(data => {
      if (data.ok) {
        statusEl.textContent = '✓ ' + (data.message || 'آزاد است');
        statusEl.style.color = '#16a34a';
      } else {
        statusEl.textContent = '✗ ' + (data.message || 'در دسترس نیست');
        statusEl.style.color = '#dc2626';
      }
    })
    .catch(err => {
      if (err.name === 'AbortError') return;
      statusEl.textContent = '';
    });
}

document.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('approve_admin_username');
  if (el) {
    el.addEventListener('input', () => {
      clearTimeout(usernameTimer);
      usernameTimer = setTimeout(() => checkUsername(el.value.trim()), 400);
    });

    el.addEventListener('blur', () => {
      clearTimeout(usernameTimer);
      checkUsername(el.value.trim());
    });
  }
});

// بستن مودال با کلیک بیرون
document.querySelectorAll('.sr-modal-backdrop').forEach(el => {
  el.addEventListener('click', e => {
    if (e.target === el) el.classList.remove('is-open');
  });
});

// ESC
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.sr-modal-backdrop.is-open').forEach(el => el.classList.remove('is-open'));
  }
});
</script>
</body>
</html>