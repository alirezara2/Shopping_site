<?php
/**
 * =====================================================
 *    ثابت‌های سراسری فروشگاه آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ACCESS_ALLOWED')) {
    define('ACCESS_ALLOWED', true);
}

// =====================================================
// تنظیمات محیط اجرا
// =====================================================
define('ENVIRONMENT', 'development'); // development, production, testing
define('DEBUG_MODE', true); // نمایش خطاها در محیط توسعه
define('LOG_SLOW_QUERIES', true); // لاگ کوئری‌های کند

// =====================================================
// تنظیمات مسیرها
// =====================================================
define('BASE_PATH', dirname(__DIR__)); // مسیر اصلی پروژه
define('CONFIG_PATH', BASE_PATH . '/config');
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('CLASSES_PATH', BASE_PATH . '/classes');
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('LOGS_PATH', BASE_PATH . '/logs');
define('TEMPLATES_PATH', BASE_PATH . '/templates');

// =====================================================
// تنظیمات آدرس‌ها
// =====================================================
define('BASE_URL', 'http://localhost/alpgir'); // آدرس اصلی سایت
define('ASSETS_URL', BASE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMAGES_URL', ASSETS_URL . '/images');
define('UPLOAD_URL', BASE_URL . '/uploads');

// =====================================================
// تنظیمات سایت
// =====================================================
define('SITE_NAME', 'آلپ‌گیر');
define('SITE_DESCRIPTION', 'فروشگاه تخصصی تجهیزات کوهنوردی');
define('SITE_KEYWORDS', 'کوهنوردی, تجهیزات کوهنوردی, کوله پشتی, کرامپون, لباس کوهنوردی');
define('SITE_LOGO', 'logo.png');
define('SITE_FAVICON', 'favicon.ico');

// =====================================================
// تنظیمات صفحه‌بندی
// =====================================================
define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE', 20);
define('USERS_PER_PAGE', 20);
define('COMMENTS_PER_PAGE', 20);
define('BLOG_POSTS_PER_PAGE', 9);

// =====================================================
// تنظیمات مالی
// =====================================================
define('CURRENCY', 'تومان');
define('TAX_RATE', 9); // درصد مالیات
define('SHIPPING_COST', 25000); // هزینه ارسال پیش‌فرض
define('FREE_SHIPPING_MIN', 1000000); // حداقل مبلغ برای ارسال رایگان

// =====================================================
// تنظیمات امنیتی
// =====================================================
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_MAX_LENGTH', 50);
define('LOGIN_MAX_ATTEMPTS', 5); // حداکثر تلاش برای ورود
define('LOGIN_LOCKOUT_TIME', 15); // دقیقه قفل شدن پس از تلاش ناموفق
define('SESSION_TIMEOUT', 3600); // زمان اعتبار سشن (ثانیه)
define('REMEMBER_ME_DAYS', 30); // مدت اعتبار "مرا به خاطر بسپار"

// =====================================================
// تنظیمات آپلود فایل
// =====================================================
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // حداکثر حجم فایل (2 مگابایت)
define('ALLOWED_IMAGE_TYPES', serialize(['jpg', 'jpeg', 'png', 'gif', 'webp']));
define('ALLOWED_FILE_TYPES', serialize(['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx']));
define('IMAGE_QUALITY', 80); // کیفیت فشرده‌سازی تصاویر

// =====================================================
// تنظیمات ایمیل
// =====================================================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');
define('SMTP_ENCRYPTION', 'tls'); // tls یا ssl
define('FROM_EMAIL', 'noreply@alpgir.com');
define('FROM_NAME', 'آلپ‌گیر');

// =====================================================
// تنظیمات پیامک
// =====================================================
define('SMS_PROVIDER', 'kavenegar'); // kavenegar, farazsms, ...
define('SMS_API_KEY', 'your-api-key');
define('SMS_LINE_NUMBER', '10002020');

// =====================================================
// تنظیمات درگاه پرداخت
// =====================================================
define('PAYMENT_GATEWAY', 'zarinpal'); // zarinpal, idpay, paypal, ...
define('MERCHANT_ID', 'your-merchant-id');
define('PAYMENT_CALLBACK_URL', BASE_URL . '/payment/verify.php');
define('PAYMENT_SANDBOX', true); // حالت آزمایشی

// =====================================================
// تنظیمات کش
// =====================================================
define('CACHE_ENABLED', false);
define('CACHE_DIR', BASE_PATH . '/cache');
define('CACHE_TIME', 3600); // زمان اعتبار کش (ثانیه)

// =====================================================
// تنظیمات سشن
// =====================================================
define('SESSION_NAME', 'alpgir_session');
define('SESSION_LIFETIME', 7200); // زمان اعتبار سشن (ثانیه)

// =====================================================
// تنظیمات کوکی
// =====================================================
define('COOKIE_PATH', '/');
define('COOKIE_DOMAIN', '');
define('COOKIE_SECURE', false); // true برای HTTPS
define('COOKIE_HTTP_ONLY', true);

// =====================================================
// تنظیمات زمان
// =====================================================
date_default_timezone_set('Asia/Tehran');
setlocale(LC_ALL, 'fa_IR');

// =====================================================
// تنظیمات خطا
// =====================================================
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOGS_PATH . '/php-errors.log');
}

// =====================================================
// ثابت‌های نقش‌های کاربری
// =====================================================
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_EDITOR', 'editor');
define('ROLE_USER', 'user');

// =====================================================
// ثابت‌های وضعیت‌ها
// =====================================================
define('STATUS_ACTIVE', 'active');
define('STATUS_INACTIVE', 'inactive');
define('STATUS_BANNED', 'banned');
define('STATUS_PENDING', 'pending');
define('STATUS_APPROVED', 'approved');
define('STATUS_REJECTED', 'rejected');

// =====================================================
// ثابت‌های وضعیت سفارش
// =====================================================
define('ORDER_PENDING', 'pending');
define('ORDER_PROCESSING', 'processing');
define('ORDER_SHIPPED', 'shipped');
define('ORDER_DELIVERED', 'delivered');
define('ORDER_CANCELLED', 'cancelled');
define('ORDER_REFUNDED', 'refunded');

// =====================================================
// ثابت‌های وضعیت پرداخت
// =====================================================
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_PAID', 'paid');
define('PAYMENT_FAILED', 'failed');
define('PAYMENT_REFUNDED', 'refunded');

// =====================================================
// ثابت‌های روش‌های پرداخت
// =====================================================
define('PAYMENT_ONLINE', 'online');
define('PAYMENT_CARD_TO_CARD', 'card_to_card');
define('PAYMENT_COD', 'cod');

// =====================================================
// ثابت‌های روش‌های ارسال
// =====================================================
define('SHIPPING_POST', 'post');
define('SHIPPING_TIPAX', 'tipax');
define('SHIPPING_PISHTAZ', 'pishtaz');
define('SHIPPING_EXPRESS', 'express');

// =====================================================
// ثابت‌های نوع تخفیف
// =====================================================
define('DISCOUNT_PERCENT', 'percent');
define('DISCOUNT_FIXED', 'fixed');
define('DISCOUNT_SHIPPING', 'shipping');

// =====================================================
// ثابت‌های وضعیت تخفیف
// =====================================================
define('DISCOUNT_ACTIVE', 'active');
define('DISCOUNT_INACTIVE', 'inactive');
define('DISCOUNT_EXPIRED', 'expired');
define('DISCOUNT_SCHEDULED', 'scheduled');

// =====================================================
// بررسی جلسه
// =====================================================
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}