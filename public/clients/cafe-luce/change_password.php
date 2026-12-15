<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'دسترسی غیرمجاز']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['current_password']) || !isset($data['new_password']) || !isset($data['recovery_password'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'اطلاعات ناقص است']);
    exit;
}

$settingsFile = __DIR__ . '/settings.json';
$settings = file_exists($settingsFile)
    ? json_decode(file_get_contents($settingsFile), true)
    : ['password' => '123456', 'recovery_password' => 'my_strong_recovery_2024'];

if (trim($data['current_password']) !== $settings['password']) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'رمز عبور فعلی اشتباه است']);
    exit;
}

$settings['password'] = trim($data['new_password']);
$settings['recovery_password'] = trim($data['recovery_password']);

if (file_put_contents($settingsFile, json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) !== false) {
    echo json_encode(['status' => 'success']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطا در ذخیره فایل']);
}