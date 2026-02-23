<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/permissions.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/auth.php';

$db = Database::getInstance()->getConnection();

$settings = [];
$stmt = $db->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'پنل مدیریت';
switch ($current_page) {
    case 'dashboard.php':
        $page_title = 'داشبورد';
        break;
    case 'products.php':
        $page_title = 'مدیریت محصولات';
        break;
    case 'orders.php':
        $page_title = 'مدیریت سفارشات';
        break;
    case 'users.php':
        $page_title = 'مدیریت کاربران';
        break;
    case 'comments.php':
        $page_title = 'مدیریت نظرات';
        break;
    case 'discounts.php':
        $page_title = 'مدیریت تخفیف‌ها';
        break;
    case 'reports.php':
        $page_title = 'گزارشات';
        break;
    case 'settings.php':
        $page_title = 'تنظیمات';
        break;
}

$unread_comments = $db->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
$pending_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$low_stock_products = $db->query("SELECT COUNT(*) FROM products WHERE stock <= low_stock_alert AND status = 'published'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | <?php echo $settings['site_name'] ?? 'آلپ‌گیر'; ?> پنل مدیریت</title>
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/rtl.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/admin/assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">