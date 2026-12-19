<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_platform_admin();

$pdo = getDB();
$rows = $pdo->query("SELECT c.id, c.slug, c.name, c.status, c.theme, p.name AS plan_name FROM clients c LEFT JOIN plans p ON p.id = c.plan_id ORDER BY c.id DESC")->fetchAll();
$plans = $pdo->query("SELECT id, name FROM plans ORDER BY price_monthly")->fetchAll();
$themes = $pdo->query("SELECT code, name FROM themes WHERE is_active = 1 ORDER BY sort_order, id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>لیست کلاینت‌ها | دیجی پازل</title>
<link rel="stylesheet" href="../assets/css/admin.css">
<style>
/* ===== لیست کلاینت‌ها (طراحی برجسته) ===== */
.clients-wrap{
  background:linear-gradient(180deg,#ffffff,#f7f7fb);
  border:1px solid var(--border-soft);
  border-radius:20px;
  box-shadow:0 12px 34px rgba(0,40,120,.08);
  padding:20px;
}
.clients-head{
  display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;
  margin-bottom:16px;
}
.clients-head h1{
  margin:0;font-size:1.35rem;font-weight:900;color:var(--text);
  letter-spacing:-.01em;
}
.clients-toolbar{
  display:flex;gap:10px;flex-wrap:wrap;align-items:center;
  background:#fff;border:1px solid var(--border-soft);
  border-radius:14px;padding:10px;
  box-shadow:0 4px 14px rgba(0,40,120,.05);
  margin-bottom:16px;
}
.clients-toolbar input,.clients-toolbar select{
  padding:9px 12px;border:1px solid var(--border);border-radius:10px;
  font-family:inherit;font-size:.85rem;background:#fff;
}
.clients-toolbar input:focus,.clients-toolbar select:focus{
  outline:none;border-color:var(--accent);box-shadow:var(--shadow-focus);
}
.clients-toolbar .search{flex:1 1 220px}
.clients-toolbar .btn-clear{
  background:#f1f5f9;border:1px solid var(--border);border-radius:10px;
  padding:9px 12px;font-weight:700;cursor:pointer;font-family:inherit;
}

.clients-table{
  width:100%;border-collapse:separate;border-spacing:0 8px;
}
.clients-table thead th{
  text-align:right;font-size:.78rem;color:var(--muted);font-weight:800;
  padding:8px 10px;
}
.clients-table tbody tr{
  background:#fff;
  box-shadow:0 4px 14px rgba(0,40,120,.06);
  transition:transform .18s ease, box-shadow .18s ease;
}
.clients-table tbody tr:hover{
  transform:translateY(-2px);
  box-shadow:0 10px 24px rgba(0,40,120,.10);
}
.clients-table tbody td{
  padding:12px 10px;
  border-top:1px solid var(--border-soft);
  border-bottom:1px solid var(--border-soft);
  font-size:.88rem;vertical-align:middle;
}
.clients-table tbody td:first-child{border-right:1px solid var(--border-soft);border-radius:0 12px 12px 0}
.clients-table tbody td:last-child{border-left:1px solid var(--border-soft);border-radius:12px 0 0 12px}
.clients-table .name{font-weight:800;color:var(--text)}
.clients-table .slug{font-size:.8rem;color:var(--muted);direction:ltr}
.clients-table .badge{
  display:inline-flex;align-items:center;gap:6px;
  padding:4px 10px;border-radius:999px;font-size:.72rem;font-weight:800;
}
.clients-table .badge-ok{background:var(--success-soft);color:#166534}
.clients-table .badge-off{background:var(--danger-soft);color:#b91c1c}
.clients-table .actions{display:flex;gap:6px;flex-wrap:wrap}
.clients-table .actions .btn{padding:6px 10px;font-size:.78rem;border-radius:10px}
.clients-empty{
  padding:32px;text-align:center;color:var(--muted);
  background:#fff;border:1px dashed var(--border);border-radius:14px;
}
@media (max-width:768px){
  .clients-table thead{display:none}
  .clients-table tbody tr{display:block;margin-bottom:12px;padding:10px;border-radius:14px}
  .clients-table tbody td{display:flex;justify-content:space-between;border:none;padding:6px 4px}
  .clients-table tbody td::before{content:attr(data-label);font-weight:800;color:var(--muted);font-size:.75rem}
  .clients-table tbody td:first-child,
  .clients-table tbody td:last-child{border:none;border-radius:0}
}
</style>

<style>
/* چیدمان منظم دکمه‌های عملیات در لیست کلاینت‌ها */
.clients-table .actions{
  display:flex !important;
  justify-content:flex-start !important;
  align-items:center !important;
  gap:8px !important;
  flex-wrap:wrap !important;
}
.clients-table .actions .btn{
  margin:0 !important;
  padding:6px 12px !important;
  border-radius:10px !important;
  font-size:.78rem !important;
  white-space:nowrap;
}
</style>

<style>
/* جمع‌وجور کردن ستون عملیات */
.clients-table th:last-child,
.clients-table td.actions{
  width:1% !important;
  white-space:nowrap !important;
  text-align:left !important;
  padding-inline-start:8px !important;
}
.clients-table .actions{
  display:flex !important;
  justify-content:flex-start !important;
  align-items:center !important;
  gap:8px !important;
  flex-wrap:nowrap !important;
}
.clients-table .actions .btn{
  margin:0 !important;
  padding:6px 12px !important;
  border-radius:10px !important;
  font-size:.78rem !important;
  white-space:nowrap !important;
}
</style>
</head>
<body class="admin-body">
<?php render_superadmin_header('clients'); ?>
<main class="container admin-main">
  <div class="clients-wrap">
    <div class="clients-head">
      <h1>لیست کلاینت‌ها</h1>
      <a href="client-create.php" class="btn btn-primary btn-small">ساخت کلاینت جدید</a>
    </div>

    <div class="clients-toolbar">
      <input type="text" id="q" class="search" placeholder="جستجو بر اساس نام یا اسلاگ...">
      <select id="fPlan">
        <option value="">همه پلن‌ها</option>
        <?php foreach ($plans as $p): ?>
          <option value="<?= htmlspecialchars($p['name']) ?>"><?= htmlspecialchars($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="fTheme">
        <option value="">همه قالب‌ها</option>
        <?php foreach ($themes as $t): ?>
          <option value="<?= htmlspecialchars($t['code']) ?>"><?= htmlspecialchars($t['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="fStatus">
        <option value="">همه وضعیت‌ها</option>
        <option value="active">فعال</option>
        <option value="inactive">غیرفعال</option>
      </select>
      <button type="button" class="btn-clear" id="btnClear">پاک کردن فیلتر</button>
    </div>

    <?php if (empty($rows)): ?>
      <div class="clients-empty">هنوز کلاینتی ثبت نشده است.</div>
    <?php else: ?>
    <table class="clients-table" id="clientsTable">
      <thead>
        <tr>
          <th>#</th><th>نام</th><th>اسلاگ</th><th>پلن</th><th>قالب</th><th>وضعیت</th><th>عملیات</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr data-name="<?= htmlspecialchars(mb_strtolower($r['name'])) ?>"
            data-slug="<?= htmlspecialchars($r['slug']) ?>"
            data-plan="<?= htmlspecialchars($r['plan_name'] ?? '') ?>"
            data-theme="<?= htmlspecialchars($r['theme'] ?? '') ?>"
            data-status="<?= htmlspecialchars($r['status']) ?>">
          <td data-label="#"><?= (int)$r['id'] ?></td>
          <td data-label="نام" class="name"><?= htmlspecialchars($r['name']) ?></td>
          <td data-label="اسلاگ" class="slug"><?= htmlspecialchars($r['slug']) ?></td>
          <td data-label="پلن"><?= htmlspecialchars($r['plan_name'] ?? '-') ?></td>
          <td data-label="قالب"><?= htmlspecialchars($r['theme'] ?? '-') ?></td>
          <td data-label="وضعیت">
            <span class="badge <?= $r['status'] === 'active' ? 'badge-ok' : 'badge-off' ?>">
              <?= $r['status'] === 'active' ? 'فعال' : 'غیرفعال' ?>
            </span>
          </td>
          <td data-label="عملیات" class="actions">
            <a href="client-edit.php?id=<?= (int)$r['id'] ?>" class="btn btn-secondary btn-small">ویرایش</a>
            <a href="../admin/menu.php?preview=1&id=<?= (int)$r['id'] ?>&theme=<?= urlencode($r['theme'] ?? '') ?>" class="btn btn-primary btn-small" target="_blank">ویرایش منو</a>
            <a href="../clients/<?= htmlspecialchars($r['slug']) ?>/menu.html" target="_blank" class="btn btn-secondary btn-small">مشاهده منو</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</main>
<?php render_superadmin_footer(); ?>
<script>
(function(){
  var q = document.getElementById('q');
  var fPlan = document.getElementById('fPlan');
  var fTheme = document.getElementById('fTheme');
  var fStatus = document.getElementById('fStatus');
  var btnClear = document.getElementById('btnClear');
  var table = document.getElementById('clientsTable');
  function apply(){
    if (!table) return;
    var qv = (q.value||'').trim().toLowerCase();
    var pv = fPlan.value, tv = fTheme.value, sv = fStatus.value;
    table.querySelectorAll('tbody tr').forEach(function(tr){
      var ok = true;
      if (qv && !(tr.dataset.name.indexOf(qv) !== -1 || tr.dataset.slug.indexOf(qv) !== -1)) ok = false;
      if (pv && tr.dataset.plan !== pv) ok = false;
      if (tv && tr.dataset.theme !== tv) ok = false;
      if (sv && tr.dataset.status !== sv) ok = false;
      tr.style.display = ok ? '' : 'none';
    });
  }
  [q,fPlan,fTheme,fStatus].forEach(function(el){ if (el) el.addEventListener('input', apply); });
  btnClear.addEventListener('click', function(){ q.value=''; fPlan.value=''; fTheme.value=''; fStatus.value=''; apply(); });
})();
</script>
</body>
</html>