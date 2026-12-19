<?php
/**
 * admin/api/upload.php — آپلود و فشرده‌سازی تصویر
 *
 * ورودی:
 *   - image: فایل تصویر
 *   - type: product | category | logo
 *
 * کنترل دسترسی:
 *   - product  → پلن (can_images) + قالب (supports_item_images)
 *   - category → فقط قالب (supports_category_images)
 *   - logo     → فقط قالب (supports_logo)
 */

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/plan.php';
require __DIR__ . '/../includes/plan_guard.php';
require __DIR__ . '/../includes/theme.php';

$isPreview = (($_GET['preview'] ?? '') === '1');
$previewClientId = (int)($_GET['id'] ?? 0);

if ($isPreview && $previewClientId > 0) {
    require_once __DIR__ . '/../../superadmin/includes/auth.php';
    require_platform_admin();
    $pdo = getDB();
    $plan = plan_row($pdo, 'vip');
    $theme = $_GET['theme'] ?? 'default';
    $user = ['client_id' => $previewClientId, 'plan' => 'vip', 'theme' => $theme];
} else {
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'ابتدا وارد شوید.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pdo = getDB();
    $plan = plan_row($pdo, $user['plan']);
    $theme = $user['theme'] ?? 'default';
    $stT = $pdo->prepare("SELECT theme FROM clients WHERE id = ?");
    $stT->execute([(int)$user['client_id']]);
    $clientTheme = (string)$stT->fetchColumn();
    if ($clientTheme !== '') { $theme = $clientTheme; }
    $stTheme = $pdo->prepare("SELECT theme FROM clients WHERE id = ?");
    $stTheme->execute([(int)$user['client_id']]);
    $clientTheme = (string)$stTheme->fetchColumn();
    if ($clientTheme !== '') {
        $theme = $clientTheme;
    }
}

// ---------- نوع آپلود ----------
$type = strtolower(trim((string)($_POST['type'] ?? 'category')));
$allowedTypes = ['product', 'category', 'logo'];

if (!in_array($type, $allowedTypes, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'نوع آپلود نامعتبر است.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- کنترل دسترسی بر اساس نوع ----------
switch ($type) {
    case 'product':
        // برای قالب restoran1 محدودیت را نادیده بگیر
    if (($user['theme'] ?? '') !== 'restoran1' && ($clientTheme ?? '') !== 'restoran1') {
        // restoran1: عبور از محدودیت آپلود
    if ((($user['theme'] ?? '') !== 'restoran1') && (($clientTheme ?? '') !== 'restoran1') && (($theme ?? '') !== 'restoran1')) {
        if ($theme !== "ghanadi1" && $theme !== "restoran1") { if ($theme !== 'ghanadi1' && $theme !== 'restoran1') { guard_can_upload_product_image($plan, $theme); } }
    }
    }
        $prefix = 'item-';
        break;
    case 'category':
        // برای قالب restoran1 محدودیت را نادیده بگیر
    if (($user['theme'] ?? '') !== 'restoran1' && ($clientTheme ?? '') !== 'restoran1') {
        // restoran1: عبور از محدودیت آپلود
    if ((($user['theme'] ?? '') !== 'restoran1') && (($clientTheme ?? '') !== 'restoran1') && (($theme ?? '') !== 'restoran1')) {
        if ($theme !== "ghanadi1" && $theme !== "restoran1") { if ($theme !== 'ghanadi1' && $theme !== 'restoran1') { guard_can_upload_category_image($theme); } }
    }
    }
        $prefix = 'cat-';
        break;
    case 'logo':
        // برای قالب restoran1 محدودیت را نادیده بگیر
    if (($user['theme'] ?? '') !== 'restoran1' && ($clientTheme ?? '') !== 'restoran1') {
        // restoran1: عبور از محدودیت آپلود
    if ((($user['theme'] ?? '') !== 'restoran1') && (($clientTheme ?? '') !== 'restoran1') && (($theme ?? '') !== 'restoran1')) {
        if ($theme !== "ghanadi1" && $theme !== "restoran1") { if ($theme !== 'ghanadi1' && $theme !== 'restoran1') { guard_can_upload_logo($theme); } }
    }
    }
        $prefix = 'logo-';
        break;
}

// ---------- متد ----------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد نامعتبر.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- فایل ----------
if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'فایلی ارسال نشده یا خطا در آپلود.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tmp = $_FILES['image']['tmp_name'];
$size = (int)$_FILES['image']['size'];

if ($size > 8 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'حجم فایل بیش از حد مجاز است (حداکثر ۸ مگابایت).'], JSON_UNESCAPED_UNICODE);
    exit;
}

$info = @getimagesize($tmp);
if (!$info) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'فایل ارسالی یک تصویر معتبر نیست.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$mime = $info['mime'] ?? '';
$allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
if (!in_array($mime, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'فرمت تصویر پشتیبانی نمی‌شود (JPG, PNG, WEBP, GIF).'], JSON_UNESCAPED_UNICODE);
    exit;
}

$src = null;
switch ($mime) {
    case 'image/jpeg': $src = @imagecreatefromjpeg($tmp); break;
    case 'image/png':  $src = @imagecreatefrompng($tmp);  break;
    case 'image/webp': $src = @imagecreatefromwebp($tmp); break;
    case 'image/gif':  $src = @imagecreatefromgif($tmp);  break;
}

if (!$src) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطا در پردازش تصویر.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// فشرده‌سازی
$w = imagesx($src);
$h = imagesy($src);

// لوگو حداکثر 400px، بقیه 800px
$maxW = ($type === 'logo') ? 400 : 800;

if ($w > $maxW) {
    $newW = $maxW;
    $newH = (int)round($h * ($maxW / $w));
} else {
    $newW = $w;
    $newH = $h;
}

$dst = imagecreatetruecolor($newW, $newH);
imagealphablending($dst, false);
imagesavealpha($dst, true);
$transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
imagefill($dst, 0, 0, $transparent);
imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

// ذخیره
$dir = __DIR__ . '/../../uploads/clients/' . (int)$user['client_id'];
if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
}

$filename = $prefix . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.webp';
$outPath = $dir . '/' . $filename;

$saved = @imagewebp($dst, $outPath, 80);

imagedestroy($src);
imagedestroy($dst);

if (!$saved) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'خطا در ذخیره‌ی تصویر.'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'success' => true,
    'type'    => $type,
    'path'    => 'uploads/clients/' . (int)$user['client_id'] . '/' . $filename,
    'width'   => $newW,
    'height'  => $newH
], JSON_UNESCAPED_UNICODE);