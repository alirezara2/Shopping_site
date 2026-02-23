<?php
/**
 * =====================================================
 *    توابع کمکی فروشگاه آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ACCESS_ALLOWED')) {
    die('دسترسی مستقیم به این فایل مجاز نیست');
}

// =====================================================
// توابع امنیتی
// =====================================================

/**
 * هش کردن رمز عبور
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * بررسی رمز عبور
 * @param string $password
 * @param string $hash
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * تولید توکن CSRF
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * بررسی توکن CSRF
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

/**
 * فرار از کاراکترهای HTML
 * @param string $data
 * @return string
 */
function escape($data) {
    if (is_array($data)) {
        return array_map('escape', $data);
    }
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * پاکسازی ورودی
 * @param string $data
 * @return string
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * تولید رمز تصادفی
 * @param int $length
 * @return string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

/**
 * تولید کد تخفیف تصادفی
 * @param int $length
 * @return string
 */
function generateCouponCode($length = 8) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $charactersLength = strlen($characters);
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, $charactersLength - 1)];
    }
    return $code;
}

// =====================================================
// توابع تاریخ
// =====================================================

/**
 * تبدیل تاریخ میلادی به شمسی
 * @param string $date
 * @param string $format
 * @return string
 */
function toJalali($date, $format = 'Y/m/d') {
    if (!$date) return '';
    
    require_once CLASSES_PATH . '/Jalali.php'; // کلاس تبدیل تاریخ
    
    $timestamp = strtotime($date);
    return Jalali::date($format, $timestamp);
}

/**
 * تبدیل تاریخ شمسی به میلادی
 * @param string $date
 * @param string $separator
 * @return string
 */
function toGregorian($date, $separator = '/') {
    if (!$date) return '';
    
    require_once CLASSES_PATH . '/Jalali.php';
    
    $parts = explode($separator, $date);
    if (count($parts) != 3) return '';
    
    list($year, $month, $day) = $parts;
    $gregorian = Jalali::toGregorian($year, $month, $day);
    
    return $gregorian[0] . '-' . str_pad($gregorian[1], 2, '0', STR_PAD_LEFT) . '-' . str_pad($gregorian[2], 2, '0', STR_PAD_LEFT);
}

/**
 * دریافت تاریخ و زمان فعلی
 * @param string $format
 * @return string
 */
function now($format = 'Y-m-d H:i:s') {
    return date($format);
}

/**
 * دریافت تاریخ فعلی
 * @param string $format
 * @return string
 */
function today($format = 'Y-m-d') {
    return date($format);
}

/**
 * زمان نسبی (مثل: ۲ ساعت پیش)
 * @param string $datetime
 * @return string
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'چند لحظه پیش';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' دقیقه پیش';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' ساعت پیش';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . ' روز پیش';
    } elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return $months . ' ماه پیش';
    } else {
        $years = floor($diff / 31536000);
        return $years . ' سال پیش';
    }
}

// =====================================================
// توابع فرمت‌کننده
// =====================================================

/**
 * فرمت قیمت
 * @param int|float $price
 * @param bool $withCurrency
 * @return string
 */
function formatPrice($price, $withCurrency = true) {
    $formatted = number_format($price, 0, '', ',');
    return $withCurrency ? $formatted . ' ' . CURRENCY : $formatted;
}

/**
 * فرمت درصد تخفیف
 * @param float $discount
 * @return string
 */
function formatDiscount($discount) {
    return number_format($discount, 0) . '٪';
}

/**
 * فرمت شماره تلفن
 * @param string $phone
 * @return string
 */
function formatPhone($phone) {
    $phone = preg_replace('/\D/', '', $phone);
    
    if (strlen($phone) == 11) {
        return substr($phone, 0, 4) . ' ' . substr($phone, 4, 3) . ' ' . substr($phone, 7, 4);
    } elseif (strlen($phone) == 10) {
        return substr($phone, 0, 3) . ' ' . substr($phone, 3, 3) . ' ' . substr($phone, 6, 4);
    }
    
    return $phone;
}

/**
 * فرمت شماره کارت
 * @param string $cardNumber
 * @return string
 */
function formatCardNumber($cardNumber) {
    $cardNumber = preg_replace('/\D/', '', $cardNumber);
    return chunk_split($cardNumber, 4, '-');
}

/**
 * فرمت کد پستی
 * @param string $postalCode
 * @return string
 */
function formatPostalCode($postalCode) {
    $postalCode = preg_replace('/\D/', '', $postalCode);
    return chunk_split($postalCode, 5, ' ');
}

/**
 * خلاصه‌سازی متن
 * @param string $text
 * @param int $length
 * @param string $suffix
 * @return string
 */
function truncate($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    
    return mb_substr($text, 0, $length, 'UTF-8') . $suffix;
}

// =====================================================
// توابع آرایه
// =====================================================

/**
 * مرتب‌سازی آرایه بر اساس یک فیلد
 * @param array $array
 * @param string $field
 * @param string $order (asc, desc)
 * @return array
 */
function sortByField($array, $field, $order = 'asc') {
    usort($array, function($a, $b) use ($field, $order) {
        if ($order == 'asc') {
            return $a[$field] <=> $b[$field];
        } else {
            return $b[$field] <=> $a[$field];
        }
    });
    
    return $array;
}

/**
 * گروه‌بندی آرایه بر اساس یک فیلد
 * @param array $array
 * @param string $field
 * @return array
 */
function groupBy($array, $field) {
    $result = [];
    foreach ($array as $item) {
        $key = $item[$field];
        if (!isset($result[$key])) {
            $result[$key] = [];
        }
        $result[$key][] = $item;
    }
    return $result;
}

// =====================================================
// توابع سشن و کوکی
// =====================================================

/**
 * تنظیم پیام فلش
 * @param string $type
 * @param string $message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * دریافت پیام فلش
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * نمایش پیام فلش
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if ($flash) {
        $type = $flash['type'];
        $message = $flash['message'];
        
        $class = $type === 'success' ? 'success' : ($type === 'error' ? 'danger' : 'warning');
        
        echo "<div class='alert alert-{$class} alert-dismissible fade show' role='alert'>";
        echo $message;
        echo "<button type='button' class='btn-close' data-bs-dismiss='alert'></button>";
        echo "</div>";
    }
}

/**
 * تنظیم کوکی
 * @param string $name
 * @param string $value
 * @param int $days
 */
function setCookieSecure($name, $value, $days = 30) {
    setcookie(
        $name,
        $value,
        time() + ($days * 24 * 60 * 60),
        COOKIE_PATH,
        COOKIE_DOMAIN,
        COOKIE_SECURE,
        COOKIE_HTTP_ONLY
    );
}

/**
 * دریافت کوکی
 * @param string $name
 * @return string|null
 */
function getCookie($name) {
    return $_COOKIE[$name] ?? null;
}

/**
 * حذف کوکی
 * @param string $name
 */
function deleteCookie($name) {
    setcookie($name, '', time() - 3600, COOKIE_PATH);
}

// =====================================================
// توابع احراز هویت
// =====================================================

/**
 * بررسی لاگین بودن کاربر
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * بررسی نقش کاربر
 * @param string|array $role
 * @return bool
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_array($role)) {
        return in_array($_SESSION['user_role'], $role);
    }
    
    return $_SESSION['user_role'] == $role;
}

/**
 * بررسی دسترسی ادمین
 * @return bool
 */
function isAdmin() {
    return hasRole([ROLE_ADMIN, ROLE_MANAGER]);
}

/**
 * دریافت ID کاربر جاری
 * @return int|null
 */
function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * دریافت نقش کاربر جاری
 * @return string|null
 */
function currentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

// =====================================================
// توابع آپلود فایل
// =====================================================

/**
 * آپلود فایل
 * @param array $file
 * @param string $destination
 * @param array $allowedTypes
 * @return array
 */
function uploadFile($file, $destination, $allowedTypes = null) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'خطا در آپلود فایل'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'حجم فایل بیش از حد مجاز است'];
    }
    
    $allowedTypes = $allowedTypes ?? unserialize(ALLOWED_IMAGE_TYPES);
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'message' => 'نوع فایل مجاز نیست'];
    }
    
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $uploadPath = UPLOAD_PATH . '/' . $destination . '/' . $filename;
    
    if (!is_dir(dirname($uploadPath))) {
        mkdir(dirname($uploadPath), 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $destination . '/' . $filename,
            'url' => UPLOAD_URL . '/' . $destination . '/' . $filename
        ];
    }
    
    return ['success' => false, 'message' => 'خطا در ذخیره فایل'];
}

/**
 * حذف فایل
 * @param string $path
 * @return bool
 */
function deleteFile($path) {
    $fullPath = UPLOAD_PATH . '/' . $path;
    if (file_exists($fullPath) && is_file($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

// =====================================================
// توابع لاگ
// =====================================================

/**
 * نوشتن لاگ
 * @param string $message
 * @param string $type
 * @param array $data
 */
function writeLog($message, $type = 'info', $data = []) {
    $logFile = LOGS_PATH . '/' . $type . '-' . date('Y-m-d') . '.log';
    $logMessage = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    
    if (!empty($data)) {
        $logMessage .= ' ' . json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    
    $logMessage .= PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

/**
 * لاگ خطا
 * @param Exception $e
 */
function logError($e) {
    writeLog(
        $e->getMessage(),
        'error',
        [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]
    );
}

// =====================================================
// توابع متفرقه
// =====================================================

/**
 * ریدایرکت به آدرس
 * @param string $url
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * بازگشت به صفحه قبلی
 */
function back() {
    $referer = $_SERVER['HTTP_REFERER'] ?? BASE_URL;
    redirect($referer);
}

/**
 * دریافت آدرس فعلی
 * @return string
 */
function currentUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    return $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * نمایش پیام ۴۰۴
 */
function show404() {
    header('HTTP/1.0 404 Not Found');
    include BASE_PATH . '/page-404.php';
    exit;
}

/**
 * بررسی درخواست AJAX
 * @return bool
 */
function isAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * ارسال پاسخ JSON
 * @param array $data
 */
function jsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * دریافت IP کاربر
 * @return string
 */
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

/**
 * دریافت User Agent
 * @return string
 */
function getUserAgent() {
    return $_SERVER['HTTP_USER_AGENT'] ?? '';
}

/**
 * بررسی وجود متد در کلاس
 * @param object $object
 * @param string $method
 * @return bool
 */
function hasMethod($object, $method) {
    return method_exists($object, $method) && is_callable([$object, $method]);
}

/**
 * مقدار پیش‌فرض برای آرایه
 * @param array $array
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function arrayGet($array, $key, $default = null) {
    return isset($array[$key]) ? $array[$key] : $default;
}

/**
 * دریافت تنظیمات سایت
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function getSetting($key, $default = null) {
    static $settings = null;
    
    if ($settings === null) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    
    return $settings[$key] ?? $default;
}

/**
 * به‌روزرسانی تنظیمات
 * @param string $key
 * @param string $value
 * @return bool
 */
function updateSetting($key, $value) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("UPDATE settings SET setting_value = :value WHERE setting_key = :key");
    return $stmt->execute(['key' => $key, 'value' => $value]);
}