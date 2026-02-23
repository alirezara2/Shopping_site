<?php
/**
 * =====================================================
 *    تعریف سطح دسترسی‌های فروشگاه آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ACCESS_ALLOWED')) {
    die('دسترسی مستقیم به این فایل مجاز نیست');
}

// =====================================================
// تعریف ثابت‌های دسترسی
// =====================================================

// محصولات
define('PERM_VIEW_PRODUCTS', 'view_products');
define('PERM_CREATE_PRODUCTS', 'create_products');
define('PERM_EDIT_PRODUCTS', 'edit_products');
define('PERM_DELETE_PRODUCTS', 'delete_products');
define('PERM_MANAGE_CATEGORIES', 'manage_categories');
define('PERM_MANAGE_BRANDS', 'manage_brands');
define('PERM_MANAGE_ATTRIBUTES', 'manage_attributes');

// سفارشات
define('PERM_VIEW_ORDERS', 'view_orders');
define('PERM_EDIT_ORDERS', 'edit_orders');
define('PERM_UPDATE_ORDER_STATUS', 'update_order_status');
define('PERM_DELETE_ORDERS', 'delete_orders');
define('PERM_MANAGE_SHIPPING', 'manage_shipping');

// کاربران
define('PERM_VIEW_USERS', 'view_users');
define('PERM_CREATE_USERS', 'create_users');
define('PERM_EDIT_USERS', 'edit_users');
define('PERM_DELETE_USERS', 'delete_users');
define('PERM_MANAGE_ROLES', 'manage_roles');

// نظرات
define('PERM_VIEW_COMMENTS', 'view_comments');
define('PERM_EDIT_COMMENTS', 'edit_comments');
define('PERM_APPROVE_COMMENTS', 'approve_comments');
define('PERM_DELETE_COMMENTS', 'delete_comments');
define('PERM_REPLY_COMMENTS', 'reply_comments');

// تخفیف‌ها
define('PERM_VIEW_DISCOUNTS', 'view_discounts');
define('PERM_CREATE_DISCOUNTS', 'create_discounts');
define('PERM_EDIT_DISCOUNTS', 'edit_discounts');
define('PERM_DELETE_DISCOUNTS', 'delete_discounts');

// بلاگ
define('PERM_VIEW_BLOG', 'view_blog');
define('PERM_CREATE_BLOG', 'create_blog');
define('PERM_EDIT_BLOG', 'edit_blog');
define('PERM_DELETE_BLOG', 'delete_blog');

// گزارشات
define('PERM_VIEW_REPORTS', 'view_reports');
define('PERM_EXPORT_REPORTS', 'export_reports');

// تنظیمات
define('PERM_VIEW_SETTINGS', 'view_settings');
define('PERM_EDIT_SETTINGS', 'edit_settings');
define('PERM_MANAGE_PAYMENT', 'manage_payment');
define('PERM_MANAGE_SHIPPING', 'manage_shipping_methods');

// دسترسی‌های عمومی
define('PERM_VIEW_DASHBOARD', 'view_dashboard');

// =====================================================
// تعریف نقش‌ها و دسترسی‌های آنها
// =====================================================

class Permissions {
    
    /**
     * لیست تمام دسترسی‌ها با توضیحات
     */
    public static $allPermissions = [
        // محصولات
        PERM_VIEW_PRODUCTS => 'مشاهده محصولات',
        PERM_CREATE_PRODUCTS => 'ایجاد محصول جدید',
        PERM_EDIT_PRODUCTS => 'ویرایش محصولات',
        PERM_DELETE_PRODUCTS => 'حذف محصولات',
        PERM_MANAGE_CATEGORIES => 'مدیریت دسته‌بندی‌ها',
        PERM_MANAGE_BRANDS => 'مدیریت برندها',
        PERM_MANAGE_ATTRIBUTES => 'مدیریت ویژگی‌ها',
        
        // سفارشات
        PERM_VIEW_ORDERS => 'مشاهده سفارشات',
        PERM_EDIT_ORDERS => 'ویرایش سفارشات',
        PERM_UPDATE_ORDER_STATUS => 'به‌روزرسانی وضعیت سفارش',
        PERM_DELETE_ORDERS => 'حذف سفارشات',
        PERM_MANAGE_SHIPPING => 'مدیریت روش‌های ارسال',
        
        // کاربران
        PERM_VIEW_USERS => 'مشاهده کاربران',
        PERM_CREATE_USERS => 'ایجاد کاربر جدید',
        PERM_EDIT_USERS => 'ویرایش کاربران',
        PERM_DELETE_USERS => 'حذف کاربران',
        PERM_MANAGE_ROLES => 'مدیریت نقش‌ها',
        
        // نظرات
        PERM_VIEW_COMMENTS => 'مشاهده نظرات',
        PERM_EDIT_COMMENTS => 'ویرایش نظرات',
        PERM_APPROVE_COMMENTS => 'تایید نظرات',
        PERM_DELETE_COMMENTS => 'حذف نظرات',
        PERM_REPLY_COMMENTS => 'پاسخ به نظرات',
        
        // تخفیف‌ها
        PERM_VIEW_DISCOUNTS => 'مشاهده تخفیف‌ها',
        PERM_CREATE_DISCOUNTS => 'ایجاد تخفیف جدید',
        PERM_EDIT_DISCOUNTS => 'ویرایش تخفیف‌ها',
        PERM_DELETE_DISCOUNTS => 'حذف تخفیف‌ها',
        
        // بلاگ
        PERM_VIEW_BLOG => 'مشاهده مقالات',
        PERM_CREATE_BLOG => 'نوشتن مقاله جدید',
        PERM_EDIT_BLOG => 'ویرایش مقالات',
        PERM_DELETE_BLOG => 'حذف مقالات',
        
        // گزارشات
        PERM_VIEW_REPORTS => 'مشاهده گزارشات',
        PERM_EXPORT_REPORTS => 'خروجی گرفتن از گزارشات',
        
        // تنظیمات
        PERM_VIEW_SETTINGS => 'مشاهده تنظیمات',
        PERM_EDIT_SETTINGS => 'ویرایش تنظیمات',
        PERM_MANAGE_PAYMENT => 'مدیریت درگاه‌های پرداخت',
        PERM_MANAGE_SHIPPING => 'مدیریت روش‌های ارسال',
        
        // عمومی
        PERM_VIEW_DASHBOARD => 'مشاهده داشبورد'
    ];
    
    /**
     * دسترسی‌های نقش ادمین (دسترسی کامل)
     */
    public static $roleAdmin = [
        PERM_VIEW_PRODUCTS,
        PERM_CREATE_PRODUCTS,
        PERM_EDIT_PRODUCTS,
        PERM_DELETE_PRODUCTS,
        PERM_MANAGE_CATEGORIES,
        PERM_MANAGE_BRANDS,
        PERM_MANAGE_ATTRIBUTES,
        PERM_VIEW_ORDERS,
        PERM_EDIT_ORDERS,
        PERM_UPDATE_ORDER_STATUS,
        PERM_DELETE_ORDERS,
        PERM_MANAGE_SHIPPING,
        PERM_VIEW_USERS,
        PERM_CREATE_USERS,
        PERM_EDIT_USERS,
        PERM_DELETE_USERS,
        PERM_MANAGE_ROLES,
        PERM_VIEW_COMMENTS,
        PERM_EDIT_COMMENTS,
        PERM_APPROVE_COMMENTS,
        PERM_DELETE_COMMENTS,
        PERM_REPLY_COMMENTS,
        PERM_VIEW_DISCOUNTS,
        PERM_CREATE_DISCOUNTS,
        PERM_EDIT_DISCOUNTS,
        PERM_DELETE_DISCOUNTS,
        PERM_VIEW_BLOG,
        PERM_CREATE_BLOG,
        PERM_EDIT_BLOG,
        PERM_DELETE_BLOG,
        PERM_VIEW_REPORTS,
        PERM_EXPORT_REPORTS,
        PERM_VIEW_SETTINGS,
        PERM_EDIT_SETTINGS,
        PERM_MANAGE_PAYMENT,
        PERM_MANAGE_SHIPPING,
        PERM_VIEW_DASHBOARD
    ];
    
    /**
     * دسترسی‌های نقش مدیر (مدیر فروشگاه)
     */
    public static $roleManager = [
        PERM_VIEW_PRODUCTS,
        PERM_CREATE_PRODUCTS,
        PERM_EDIT_PRODUCTS,
        PERM_MANAGE_CATEGORIES,
        PERM_MANAGE_BRANDS,
        PERM_VIEW_ORDERS,
        PERM_EDIT_ORDERS,
        PERM_UPDATE_ORDER_STATUS,
        PERM_VIEW_USERS,
        PERM_CREATE_USERS,
        PERM_EDIT_USERS,
        PERM_VIEW_COMMENTS,
        PERM_EDIT_COMMENTS,
        PERM_APPROVE_COMMENTS,
        PERM_REPLY_COMMENTS,
        PERM_VIEW_DISCOUNTS,
        PERM_CREATE_DISCOUNTS,
        PERM_EDIT_DISCOUNTS,
        PERM_VIEW_BLOG,
        PERM_CREATE_BLOG,
        PERM_EDIT_BLOG,
        PERM_VIEW_REPORTS,
        PERM_EXPORT_REPORTS,
        PERM_VIEW_SETTINGS,
        PERM_EDIT_SETTINGS,
        PERM_VIEW_DASHBOARD
    ];
    
    /**
     * دسترسی‌های نقش ویرایشگر (محتوا)
     */
    public static $roleEditor = [
        PERM_VIEW_PRODUCTS,
        PERM_EDIT_PRODUCTS,
        PERM_VIEW_ORDERS,
        PERM_VIEW_COMMENTS,
        PERM_EDIT_COMMENTS,
        PERM_APPROVE_COMMENTS,
        PERM_REPLY_COMMENTS,
        PERM_VIEW_BLOG,
        PERM_CREATE_BLOG,
        PERM_EDIT_BLOG,
        PERM_VIEW_DASHBOARD
    ];
    
    /**
     * دسترسی‌های نقش کاربر عادی
     */
    public static $roleUser = [
        // کاربر عادی دسترسی به پنل مدیریت ندارد
    ];
    
    /**
     * دریافت دسترسی‌های یک نقش
     * @param string $role
     * @return array
     */
    public static function getRolePermissions($role) {
        switch ($role) {
            case ROLE_ADMIN:
                return self::$roleAdmin;
            case ROLE_MANAGER:
                return self::$roleManager;
            case ROLE_EDITOR:
                return self::$roleEditor;
            default:
                return self::$roleUser;
        }
    }
    
    /**
     * بررسی دسترسی کاربر جاری
     * @param string $permission
     * @param int|null $userId
     * @return bool
     */
    public static function hasPermission($permission, $userId = null) {
        if (!$userId && !isLoggedIn()) {
            return false;
        }
        
        $userId = $userId ?? currentUserId();
        $userRole = $_SESSION['user_role'] ?? null;
        
        if (!$userRole) {
            // دریافت نقش کاربر از دیتابیس
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $userRole = $stmt->fetchColumn();
        }
        
        $permissions = self::getRolePermissions($userRole);
        return in_array($permission, $permissions);
    }
    
    /**
     * بررسی چند دسترسی (حداقل یکی)
     * @param array $permissions
     * @param int|null $userId
     * @return bool
     */
    public static function hasAnyPermission($permissions, $userId = null) {
        foreach ($permissions as $permission) {
            if (self::hasPermission($permission, $userId)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * بررسی همه دسترسی‌ها
     * @param array $permissions
     * @param int|null $userId
     * @return bool
     */
    public static function hasAllPermissions($permissions, $userId = null) {
        foreach ($permissions as $permission) {
            if (!self::hasPermission($permission, $userId)) {
                return false;
            }
        }
        return true;
    }
}

// =====================================================
// تابع کمکی برای بررسی دسترسی
// =====================================================
if (!function_exists('can')) {
    function can($permission) {
        return Permissions::hasPermission($permission);
    }
}

if (!function_exists('canAny')) {
    function canAny($permissions) {
        return Permissions::hasAnyPermission($permissions);
    }
}

if (!function_exists('canAll')) {
    function canAll($permissions) {
        return Permissions::hasAllPermissions($permissions);
    }
}