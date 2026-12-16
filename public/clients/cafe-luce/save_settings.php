<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز']);
    exit;
}

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if ($data === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'داده نامعتبر']);
    exit;
}

$name = trim($data['name'] ?? '');
$desc = trim($data['desc'] ?? '');

if ($name === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'نام خالی است']);
    exit;
}

$settings = [
    'name' => $name,
    'desc' => $desc,
    'updated_at' => date('Y-m-d H:i:s')
];

$filename = __DIR__ . '/settings.json';
$content = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

$result = @file_put_contents($filename, $content);

if ($result === false) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطا در نوشتن فایل. دسترسی نوشتن را بررسی کنید.',
        'file' => $filename,
        'writable' => is_writable(__DIR__) ? 'yes' : 'no'
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'ذخیره شد',
    'saved_name' => $name,
    'bytes_written' => $result
]);