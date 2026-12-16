<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['authenticated' => false]);
    exit;
}

http_response_code(200);
echo json_encode([
    'authenticated' => true,
    'user_id' => $_SESSION['user_id'],
    'username' => $_SESSION['username'] ?? null,
    'role' => $_SESSION['role'] ?? 'admin'
]);