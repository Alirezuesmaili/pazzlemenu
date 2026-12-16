<?php
function plan_row(PDO $pdo, string $code): array {
    $st = $pdo->prepare("SELECT * FROM plans WHERE code = ?");
    $st->execute([$code]);
    $row = $st->fetch();
    return $row ?: [
        'code' => 'economy',
        'allow_images' => 0,
        'allow_admin' => 0,
        'allow_cashier' => 0,
        'max_items' => 25,
        'max_categories' => 4,
        'max_users' => 0,
    ];
}

function can_images(array $p): bool  { return !empty($p['allow_images']); }
function can_admin(array $p): bool   { return !empty($p['allow_admin']); }
function can_cashier(array $p): bool { return !empty($p['allow_cashier']); }