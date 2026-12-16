<?php
session_start();

// فقط session مدیر پلتفرم را پاک کن
unset($_SESSION['platform_admin_id']);
unset($_SESSION['platform_admin_username']);

// اگر session کاملاً خالی شد، آن را نابود کن
if (empty($_SESSION)) {
    session_destroy();
}

header('Location: login.php');
exit;