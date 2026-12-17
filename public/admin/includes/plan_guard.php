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

/**
 * تصویر محصول — هم پلن باید اجازه بده هم قالب پشتیبانی کنه
 */
function guard_can_upload_product_image(array $plan, string $theme): void {
    if (!can_images($plan)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'پلن فعلی شما اجازه‌ی آپلود تصویر محصول را ندارد.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!theme_supports_item_images($theme)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'تم فعلی شما از تصویر محصول پشتیبانی نمی‌کند.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/**
 * تصویر دسته‌بندی — فقط قالب (ربطی به پلن ندارد)
 */
function guard_can_upload_category_image(string $theme): void {
    if (!theme_supports_category_images($theme)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'تم فعلی شما از تصویر دسته‌بندی پشتیبانی نمی‌کند.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/**
 * لوگو — فقط قالب (ربطی به پلن ندارد)
 */
function guard_can_upload_logo(string $theme): void {
    if (!theme_supports_logo($theme)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'تم فعلی شما از لوگو پشتیبانی نمی‌کند.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}