<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['recovery_password']) || !isset($data['new_password'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'اطلاعات ناقص است']);
    exit;
}

$settingsFile = __DIR__ . '/settings.json';
$settings = file_exists($settingsFile)
    ? json_decode(file_get_contents($settingsFile), true)
    : ['password' => '123456', 'recovery_password' => 'my_strong_recovery_2024'];

// رمز بازیابی ثابت (Master)
$master_recovery_code = "luce_cafe_master_1403";

$input_recovery = trim($data['recovery_password']);

if ($input_recovery !== $master_recovery_code && $input_recovery !== $settings['recovery_password']) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'رمز بازیابی اشتباه است']);
    exit;
}

$settings['password'] = trim($data['new_password']);

if (file_put_contents($settingsFile, json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) !== false) {
    echo json_encode(['status' => 'success']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'خطا در ذخیره فایل']);
}