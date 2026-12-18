<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/includes/security.php';

$pdo = getDB();
$errors = [];
$success = false;



// ===== پردازش POST =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1) CSRF
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'نشست شما منقضی شده. لطفاً صفحه را رفرش کنید و دوباره تلاش کنید.';
    }

    // 2) Honeypot — اگه پر شده بود، ربات هست
    if (!empty($_POST['website'] ?? '')) {
        $errors[] = 'خطا در ارسال.';
    }

    // 3) Rate limiting (۳ درخواست در ساعت از هر IP)
    if (empty($errors) && !rate_limit_check($pdo, 'consult', 3)) {
        $errors[] = 'تعداد درخواست‌های شما زیاد بوده. لطفاً بعداً تلاش کنید.';
    }

    // 4) پاکسازی و اعتبارسنجی
    $businessName = clean_str($_POST['business_name'] ?? '', 150);
    $contactName  = clean_str($_POST['contact_name'] ?? '', 150);
    $category     = clean_str($_POST['category'] ?? '', 100);
    $phoneRaw     = clean_str($_POST['phone'] ?? '', 20);
    $notes        = clean_str($_POST['notes'] ?? '', 1000);

    if ($businessName === '') $errors[] = 'نام کسب‌وکار الزامی است.';
    if ($contactName === '')  $errors[] = 'نام و نام خانوادگی مسئول الزامی است.';
    if ($category === '')     $errors[] = 'دسته‌بندی کسب‌وکار الزامی است.';

    $phone = normalize_phone($phoneRaw);
    if (!is_valid_iran_mobile($phone)) {
        $errors[] = 'شماره تماس معتبر نیست (مثلاً ۰۹۱۲۳۴۵۶۷۸۹).';
    }

    // 5) ذخیره در DB
    if (empty($errors)) {
        try {
            $st = $pdo->prepare("
                INSERT INTO signup_requests
                    (business_name, contact_name, category, phone, notes, ip_address, status)
                VALUES
                    (?, ?, ?, ?, ?, ?, 'pending')
            ");
            $st->execute([
                $businessName,
                $contactName,
                $category,
                $phone,
                $notes !== '' ? $notes : null,
                client_ip(),
            ]);

            $success = true;

            // پاک کردن CSRF token بعد از موفقیت (جلوگیری از replay)
            unset($_SESSION['csrf_token']);
        } catch (Throwable $e) {
            error_log('consult.php DB error: ' . $e->getMessage());
            $errors[] = 'خطا در ثبت درخواست. لطفاً بعداً تلاش کنید.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>درخواست مشاوره تلفنی رایگان | دیجی پازل</title>
<meta name="description" content="درخواست مشاوره تلفنی رایگان برای منوی دیجیتال دیجی پازل. فرم را پر کنید تا با شما تماس بگیریم.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
<link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="auth-body">
  <div class="auth-shell">
    <div class="auth-card">
      <div class="auth-logo">
        <img src="assets/img/logo.webp" alt="دیجی پازل">
      </div>

      <?php if ($success): ?>

        <div class="alert alert-success" style="text-align:center;">
          ✅ درخواست شما با موفقیت ثبت شد!<br>
          کارشناسان ما در اسرع وقت با شما تماس خواهند گرفت.
        </div>

        <div class="auth-links">
          <a href="index.html" class="auth-back">→ بازگشت به صفحه اصلی</a>
        </div>

      <?php else: ?>

        <h1 class="auth-title">درخواست مشاوره تلفنی رایگان</h1>
        
        <p class="auth-desc">فرم زیر را پر کنید تا کارشناسان ما در اسرع وقت با شما تماس بگیرند.</p>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
              <div>• <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="consult.php" novalidate>
          <?= csrf_field() ?>
          

          <!-- Honeypot (مخفی برای کاربر، قابل دیدن برای ربات) -->
          <div style="position:absolute; left:-9999px;" aria-hidden="true">
            <label>وب‌سایت
              <input type="text" name="website" tabindex="-1" autocomplete="off">
            </label>
          </div>

          <div class="form-group">
            <label for="business_name">نام کسب‌وکار <span style="color:#dc2626">*</span></label>
            <input id="business_name" type="text" name="business_name"
                   value="<?= htmlspecialchars($_POST['business_name'] ?? '') ?>"
                   maxlength="150" required autofocus>
          </div>

          <div class="form-group">
            <label for="contact_name">نام و نام خانوادگی مسئول <span style="color:#dc2626">*</span></label>
            <input id="contact_name" type="text" name="contact_name"
                   value="<?= htmlspecialchars($_POST['contact_name'] ?? '') ?>"
                   maxlength="150" required>
          </div>

          <div class="form-group">
            <label for="category">دسته‌بندی کسب‌وکار <span style="color:#dc2626">*</span></label>
            <input id="category" type="text" name="category"
                   value="<?= htmlspecialchars($_POST['category'] ?? '') ?>"
                   maxlength="100" required>
          </div>

          <div class="form-group">
            <label for="phone">شماره تماس <span style="color:#dc2626">*</span></label>
            <input id="phone" type="tel" name="phone"
                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                   pattern="09[0-9]{9}" inputmode="numeric" maxlength="11" required>
          </div>

          <div class="form-group">
            <label for="notes">توضیحات (اختیاری)</label>
            <textarea id="notes" name="notes" maxlength="1000"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn btn--primary btn--block">ثبت درخواست مشاوره</button>
        </form>

        <div class="auth-links">
          <a href="admin/login.php" class="auth-forgot">قبلاً ثبت‌نام کردی؟ ورود به پنل</a>
          <a href="index.html" class="auth-back">→ بازگشت به صفحه اصلی</a>
        </div>

      <?php endif; ?>

      <div class="auth-footer">
        © ۱۴۰۴ دیجی پازل — تمامی حقوق محفوظ است.
      </div>
    </div>
  </div>
</body>
</html>