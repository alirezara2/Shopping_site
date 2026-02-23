<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-mountain"></i>
        </div>
        <h2><?php echo $settings['site_name'] ?? 'آلپ‌گیر'; ?> <span>پنل مدیریت</span></h2>
    </div>
    
    <div class="admin-info">
        <div class="admin-avatar">
            <i class="fas fa-user"></i>
        </div>
        <div class="admin-details">
            <h4><?php echo $_SESSION['user_name'] ?? 'مدیر سیستم'; ?></h4>
            <p><?php echo $_SESSION['user_email'] ?? ''; ?></p>
        </div>
    </div>
    
    <nav class="sidebar-menu">
        <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>داشبورد</span>
        </a>
        
        <div class="menu-divider"></div>
        
        <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="<?php echo strpos($current_page, 'products') !== false ? 'active' : ''; ?>">
            <i class="fas fa-shopping-bag"></i>
            <span>محصولات</span>
            <?php if ($low_stock_products > 0): ?>
            <span class="badge"><?php echo $low_stock_products; ?></span>
            <?php endif; ?>
        </a>
        
        <a href="<?php echo BASE_URL; ?>/admin/orders/index.php" class="<?php echo strpos($current_page, 'orders') !== false ? 'active' : ''; ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>سفارشات</span>
            <?php if ($pending_orders > 0): ?>
            <span class="badge"><?php echo $pending_orders; ?></span>
            <?php endif; ?>
        </a>
        
        <a href="<?php echo BASE_URL; ?>/admin/users/index.php" class="<?php echo strpos($current_page, 'users') !== false ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>کاربران</span>
        </a>
        
        <a href="<?php echo BASE_URL; ?>/admin/comments/index.php" class="<?php echo strpos($current_page, 'comments') !== false ? 'active' : ''; ?>">
            <i class="fas fa-comments"></i>
            <span>نظرات</span>
            <?php if ($unread_comments > 0): ?>
            <span class="badge"><?php echo $unread_comments; ?></span>
            <?php endif; ?>
        </a>
        
        <a href="<?php echo BASE_URL; ?>/admin/discounts/index.php" class="<?php echo strpos($current_page, 'discounts') !== false ? 'active' : ''; ?>">
            <i class="fas fa-tags"></i>
            <span>تخفیف‌ها</span>
        </a>
        
        <div class="menu-divider"></div>
        
        <a href="<?php echo BASE_URL; ?>/admin/reports/index.php" class="<?php echo strpos($current_page, 'reports') !== false ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>
            <span>گزارشات</span>
        </a>
        
        <a href="<?php echo BASE_URL; ?>/admin/settings/index.php" class="<?php echo strpos($current_page, 'settings') !== false ? 'active' : ''; ?>">
            <i class="fas fa-cog"></i>
            <span>تنظیمات</span>
        </a>
        
        <div class="menu-divider"></div>
        
        <a href="<?php echo BASE_URL; ?>/index.php" target="_blank">
            <i class="fas fa-external-link-alt"></i>
            <span>مشاهده سایت</span>
        </a>
        
        <a href="<?php echo BASE_URL; ?>/admin/logout.php">
            <i class="fas fa-sign-out-alt"></i>
            <span>خروج</span>
        </a>
    </nav>
    
    <div class="sidebar-toggle">
        <i class="fas fa-chevron-right"></i>
    </div>
</aside>

<main class="admin-main">
    <div class="top-bar">
        <div class="page-title">
            <h1><?php echo $page_title; ?></h1>
            <p><?php echo date('Y/m/d - H:i'); ?></p>
        </div>
        <div class="top-actions">
            <div class="search-box">
                <input type="text" placeholder="جستجو..." class="table-search">
                <button><i class="fas fa-search"></i></button>
            </div>
            <div class="notifications">
                <i class="fas fa-bell"></i>
                <?php if ($pending_orders + $unread_comments + $low_stock_products > 0): ?>
                <span class="badge"><?php echo $pending_orders + $unread_comments + $low_stock_products; ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>