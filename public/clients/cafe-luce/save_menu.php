<?php
session_start();

// بررسی لاگین
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'دسترسی غیرمجاز']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if ($data === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'داده‌های ارسالی نامعتبر است.']);
    exit;
}

$newJsonContent = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
$filename = __DIR__ . '/menu.json';

if (file_put_contents($filename, $newJsonContent) !== false) {
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'تغییرات با موفقیت اعمال شد.']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطا در نوشتن روی فایل.']);
}