<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function platform_user(): ?array {
    if (empty($_SESSION['platform_admin_id'])) return null;
    return [
        'id' => $_SESSION['platform_admin_id'],
        'username' => $_SESSION['platform_admin_username'] ?? '',
    ];
}

function require_platform_admin(): array {
    $u = platform_user();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    return $u;
}