<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');

// بررسی احراز هویت
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'دسترسی غیرمجاز']);
    exit;
}

// خواندن ورودی
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if ($data === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'داده‌های ارسالی نامعتبر است.']);
    exit;
}

// اعتبارسنجی ساده
if (!isset($data['categories']) || !is_array($data['categories'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ساختار داده نامعتبر است.']);
    exit;
}

// نوشتن فایل
$newJsonContent = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
$filename = __DIR__ . '/menu.json';

// پشتیبان‌گیری قبل از نوشتن
if (is_file($filename)) {
    copy($filename, $filename . '.bak');
}

if (file_put_contents($filename, $newJsonContent) !== false) {
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'تغییرات با موفقیت اعمال شد.']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطا در نوشتن روی فایل.']);
}
