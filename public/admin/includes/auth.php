<?php
session_start();

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id' => $_SESSION['user_id'],
        'client_id' => $_SESSION['client_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'role' => $_SESSION['role'] ?? 'admin',
        'slug' => $_SESSION['slug'] ?? '',
        'plan' => (function() {
            if (empty($_SESSION['client_id'])) return 'economy';
            try {
                $pdo = getDB();
                $st = $pdo->prepare("SELECT p.code FROM clients c JOIN plans p ON p.id = c.plan_id WHERE c.id = ?");
                $st->execute([$_SESSION['client_id']]);
                return $st->fetchColumn() ?: 'economy';
            } catch (Exception $e) { return 'economy'; }
        })(),
    ];
}

function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    return $u;
}

function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); die('دسترسی غیرمجاز'); }
    return $u;
}