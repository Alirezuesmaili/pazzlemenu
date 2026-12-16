<?php
/**
 * plan_guard.php — بررسی محدودیت‌های پلن قبل از عملیات نوشتن
 */

function guard_can_add_category(PDO $pdo, array $user, array $plan): void {
    $max = max_categories($plan);
    if ($max === null) return; // نامحدود

    $st = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE client_id = ?");
    $st->execute([$user['client_id']]);
    $count = (int)$st->fetchColumn();

    if ($count >= $max) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => "به سقف دسته‌بندی‌ها ($max) رسیده‌اید. برای افزایش، پلن را ارتقا دهید."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function guard_can_add_item(PDO $pdo, array $user, array $plan): void {
    $max = max_items($plan);
    if ($max === null) return; // نامحدود

    $st = $pdo->prepare("
        SELECT COUNT(*) FROM items i
        JOIN categories c ON c.id = i.category_id
        WHERE c.client_id = ?
    ");
    $st->execute([$user['client_id']]);
    $count = (int)$st->fetchColumn();

    if ($count >= $max) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => "به سقف آیتم‌ها ($max) رسیده‌اید. برای افزایش، پلن را ارتقا دهید."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function guard_can_upload_image(array $plan, string $theme = 'default'): void {
    if (!can_images($plan)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'پلن فعلی شما اجازه‌ی آپلود تصویر ندارد.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!theme_supports_category_images($theme)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'تم فعلی شما از عکس دسته‌بندی پشتیبانی نمی‌کند.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}