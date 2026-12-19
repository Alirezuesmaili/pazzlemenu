<?php
require_once __DIR__ . '/../db.php';

$pdo = getDB();

// ورودی‌ها
$clientId = (int)($_GET['id'] ?? 0);
$theme = preg_replace('/[^a-z0-9_\-]/', '', (string)($_GET['theme'] ?? 'restoran1'));
$slug = preg_replace('/[^a-z0-9\-]/', '', (string)($_GET['slug'] ?? ''));

$themeDir = __DIR__ . '/../themes/' . $theme;
$menuPath = $themeDir . '/menu.html';
if (!is_file($menuPath)) {
    echo '<!doctype html><html lang="fa" dir="rtl"><body style="font-family:sans-serif;padding:2rem;text-align:center;color:#666">قالب انتخاب‌شده یافت نشد.</body></html>';
    exit;
}

// خواندن داده‌های واقعی از menu.json کلاینت (اگر id/slug داده شده)
$data = null;
if ($clientId > 0) {
    $st = $pdo->prepare("SELECT slug FROM clients WHERE id = ?");
    $st->execute([$clientId]);
    $cslug = (string)$st->fetchColumn();
    if ($cslug !== '') $slug = $cslug;
}
if ($slug !== '') {
    $clientMenu = __DIR__ . '/../clients/' . $slug . '/menu.json';
    if (is_file($clientMenu)) {
        $data = json_decode(file_get_contents($clientMenu), true);
    }
}
if (!is_array($data)) {
    $data = [
        'brand' => ['title' => 'نام کسب‌وکار', 'tagline' => 'شعار کسب‌وکار', 'logo' => 'logo.webp', 'hero_image' => ''],
        'contact' => ['address' => '', 'phone' => '', 'instagram' => '', 'location_url' => ''],
        'categories' => []
    ];
}

// اگر کاربر مقادیر فرم را فرستاده (name, address, phone, instagram) روی داده اعمال کن
if (!empty($_GET['name'])) $data['brand']['title'] = (string)$_GET['name'];
if (!empty($_GET['address'])) $data['contact']['address'] = (string)$_GET['address'];
if (!empty($_GET['phone'])) $data['contact']['phone'] = (string)$_GET['phone'];
if (!empty($_GET['instagram'])) $data['contact']['instagram'] = (string)$_GET['instagram'];

// رندر قالب با تزریق داده‌های واقعی (همان ساختار menu.json)
$html = (string)file_get_contents($menuPath);

$dataJson = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// تزریق داده به صفحه: هم برای پر کردن data-edit و هم برای رندر دسته/محصولات
$inject = '<script>' .
  'window.__PREVIEW_DATA__ = ' . $dataJson . ';' .
  '(function(){' .
  'function apply(){' .
  'var d = window.__PREVIEW_DATA__;' .
  'document.querySelectorAll("[data-edit=\\"brand.title\\"]").forEach(function(el){ el.textContent = d.brand.title || ""; });' .
  'document.querySelectorAll("[data-edit=\\"brand.tagline\\"]").forEach(function(el){ el.textContent = d.brand.tagline || ""; });' .
  'document.querySelectorAll("[data-edit=\\"contact.address\\"]").forEach(function(el){ el.textContent = d.contact.address || ""; });' .
  'document.querySelectorAll("[data-edit=\\"contact.phone\\"]").forEach(function(el){ el.textContent = d.contact.phone || ""; });' .
  'document.querySelectorAll("[data-edit=\\"contact.instagram\\"]").forEach(function(el){ el.textContent = d.contact.instagram || ""; });' .
  'var li = document.getElementById("brandLogo"); if (li && d.brand.logo) li.src = d.brand.logo;' .
  'var menuGrid = document.getElementById("menuGrid");' .
  'var tabs = document.getElementById("categoryTabs");' .
  'if (tabs) { tabs.innerHTML = ""; var all = document.createElement("button"); all.className="cat-btn is-active"; all.textContent="همه"; tabs.appendChild(all);' .
  '  (d.categories||[]).forEach(function(c, ci){ var b=document.createElement("button"); b.className="cat-btn"; b.textContent=c.title||("دسته "+(ci+1)); b.dataset.cat="cat-"+ci; tabs.appendChild(b); });' .
  '}' .
  'if (menuGrid) { menuGrid.innerHTML = ""; (d.categories||[]).forEach(function(c, ci){ (c.items||[]).forEach(function(it, ii){ var card=document.createElement("div"); card.className="menu-card"; card.dataset.cat="cat-"+ci;' .
  '  card.innerHTML = "<div class=\\"media\\">" + (it.image ? "<img src=\\""+it.image+"\\" alt=\\"\\">" : "<div class=\\"media-placeholder\\">🍰</div>") + "</div><h3>"+(it.name||"")+"</h3><p>"+(it.desc||"")+"</p><div class=\\"price\\">"+(it.price||0)+" تومان</div><button class=\\"add-btn\\" type=\\"button\\">افزودن به سبد</button>";' .
  '  menuGrid.appendChild(card); }); }); }' .
  '}' .
  'if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", apply); else apply();' .
  'setTimeout(apply, 500);' .
  '})();' .
  '</script>';

$html = str_replace('</body>', $inject . '</body>', $html);
$html = str_replace('./theme.css', '../themes/' . $theme . '/theme.css', $html);
echo $html;