<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/permissions.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

$settings = [];
$stmt = $db->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$categories = $db->query("SELECT * FROM categories WHERE status = 'active' ORDER BY sort_order")->fetchAll();

$user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}

$cart_count = 0;
if (isset($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $settings['site_name'] ?? 'آلپ‌گیر'; ?> | فروشگاه تخصصی کوهنوردی</title>
    <meta name="description" content="<?php echo $settings['site_description'] ?? ''; ?>">
    <meta name="keywords" content="<?php echo $settings['site_keywords'] ?? ''; ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/rtl.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/responsive.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="<?php echo BASE_URL; ?>/index.php" class="logo">
                <i class="fas fa-mountain"></i>
                <span><?php echo $settings['site_name'] ?? 'آلپ‌گیر'; ?></span>
            </a>
            <div class="hamburger"><i class="fas fa-bars"></i></div>
            <nav class="nav">
                <ul>
                    <li><a href="<?php echo BASE_URL; ?>/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">صفحه اصلی</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/shop.php">فروشگاه</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/blog.php">بلاگ</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/tours.php">تورها</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/contact.php">تماس با ما</a></li>
                </ul>
            </nav>
            <div class="header-icons">
                <a href="<?php echo BASE_URL; ?>/search.php"><i class="fas fa-search"></i></a>
                <?php if ($user): ?>
                <div class="user-dropdown">
                    <a href="#"><i class="fas fa-user"></i></a>
                    <div class="dropdown-content">
                        <a href="<?php echo BASE_URL; ?>/user/dashboard.php"><i class="fas fa-home"></i> پنل کاربری</a>
                        <a href="<?php echo BASE_URL; ?>/user/orders.php"><i class="fas fa-shopping-bag"></i> سفارش‌های من</a>
                        <a href="<?php echo BASE_URL; ?>/user/wishlist.php"><i class="fas fa-heart"></i> علاقه‌مندی‌ها</a>
                        <a href="<?php echo BASE_URL; ?>/user/profile.php"><i class="fas fa-user-edit"></i> اطلاعات حساب</a>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo BASE_URL; ?>/user/logout.php"><i class="fas fa-sign-out-alt"></i> خروج</a>
                    </div>
                </div>
                <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/login.php"><i class="fas fa-user"></i></a>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>/cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cart_count > 0): ?>
                    <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>
    <main>