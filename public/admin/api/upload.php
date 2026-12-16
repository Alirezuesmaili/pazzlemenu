<?php
/**
 * admin/api/upload.php — آپلود و فشرده‌سازی تصویر دسته‌بندی
 * فقط برای پلن‌هایی که allow_images=1 دارند.
 */

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../../db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/plan.php';
require __DIR__ . '/../includes/plan_guard.php';

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'ابتدا وارد شوید.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = getDB();
$plan = plan_row($pdo, $user['plan']);

guard_can_upload_image($plan, $user['theme'] ?? 'default');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد نامعتبر.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'فایلی ارسال نشده یا خطا در آپلود.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tmp = $_FILES['image']['tmp_name'];
$size = (int)$_FILES['image']['size'];

if ($size > 8 * 1024 * 1024) { // 8MB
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

// فشرده‌سازی: حداکثر عرض 800px
$w = imagesx($src);
$h = imagesy($src);
$maxW = 800;

if ($w > $maxW) {
    $newW = $maxW;
    $newH = (int)round($h * ($maxW / $w));
} else {
    $newW = $w;
    $newH = $h;
}

$dst = imagecreatetruecolor($newW, $newH);

// حفظ شفافیت PNG/GIF/WebP
imagealphablending($dst, false);
imagesavealpha($dst, true);
$transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
imagefill($dst, 0, 0, $transparent);

imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

// ذخیره در uploads/clients/<client_id>/
$dir = __DIR__ . '/../../uploads/clients/' . (int)$user['client_id'];
if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
}

$filename = 'cat-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.webp';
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
    'path' => 'uploads/clients/' . (int)$user['client_id'] . '/' . $filename,
    'width' => $newW,
    'height' => $newH
], JSON_UNESCAPED_UNICODE);