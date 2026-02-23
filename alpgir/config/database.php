<?php
/**
 * =====================================================
 *    فایل تنظیمات دیتابیس فروشگاه آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ACCESS_ALLOWED')) {
    die('دسترسی مستقیم به این فایل مجاز نیست');
}

// =====================================================
// تنظیمات اتصال به دیتابیس
// =====================================================
define('DB_HOST', 'localhost');           // آدرس سرور دیتابیس
define('DB_NAME', 'alpgir_db');           // نام دیتابیس
define('DB_USER', 'root');                 // نام کاربری دیتابیس
define('DB_PASS', '');                     // رمز عبور دیتابیس
define('DB_CHARSET', 'utf8mb4');           // مجموعه کاراکتر
define('DB_COLLATION', 'utf8mb4_persian_ci'); // ترتیب‌دهی

// =====================================================
// تنظیمات PDO
// =====================================================
define('DB_DRIVER', 'mysql');              // درایور دیتابیس
define('DB_PORT', '3306');                  // پورت دیتابیس

// گزینه‌های PDO برای امنیت و کارایی بیشتر
define('DB_OPTIONS', serialize([
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,           // گزارش خطاها به صورت استثنا
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      // دریافت نتایج به صورت آرایه انجمنی
    PDO::ATTR_EMULATE_PREPARES => false,                   // استفاده از prepare واقعی
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_persian_ci", // تنظیم encoding
    PDO::ATTR_PERSISTENT => false,                          // اتصال پایدار (ممکن است باعث مشکل شود)
    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,             // استفاده از بافر برای کوئری‌ها
    PDO::ATTR_TIMEOUT => 30                                  // تایم‌اوت اتصال
]));

// =====================================================
// کلاس مدیریت دیتابیس
// =====================================================
class Database {
    
    private static $instance = null;
    private $connection;
    private $queryCount = 0;
    private $queries = [];
    private $lastInsertId = null;
    
    /**
     * سازنده کلاس - اتصال به دیتابیس
     */
    private function __construct() {
        try {
            $dsn = DB_DRIVER . ":host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = unserialize(DB_OPTIONS);
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            $this->handleError($e);
        }
    }
    
    /**
     * دریافت نمونه از کلاس (Singleton)
     */
    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    /**
     * دریافت شیء اتصال PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * اجرای کوئری با پارامترها
     * @param string $sql
     * @param array $params
     * @return PDOStatement
     */
    public function query($sql, $params = []) {
        try {
            $startTime = microtime(true);
            
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            
            $endTime = microtime(true);
            $executionTime = round(($endTime - $startTime) * 1000, 2);
            
            $this->queryCount++;
            $this->queries[] = [
                'sql' => $sql,
                'params' => $params,
                'time' => $executionTime
            ];
            
            // لاگ کوئری‌های کند (بیش از 1 ثانیه)
            if ($executionTime > 1000 && defined('LOG_SLOW_QUERIES') && LOG_SLOW_QUERIES) {
                $this->logSlowQuery($sql, $params, $executionTime);
            }
            
            return $stmt;
            
        } catch (PDOException $e) {
            $this->handleError($e, $sql, $params);
        }
    }
    
    /**
     * دریافت یک رکورد
     * @param string $sql
     * @param array $params
     * @return array|false
     */
    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    /**
     * دریافت تمام رکوردها
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * دریافت یک ستون خاص
     * @param string $sql
     * @param array $params
     * @param int $column
     * @return mixed
     */
    public function fetchColumn($sql, $params = [], $column = 0) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn($column);
    }
    
    /**
     * دریافت یک مقدار (کلید-مقدار)
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function fetchPairs($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $data = [];
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $data[$row[0]] = $row[1];
        }
        return $data;
    }
    
    /**
     * درج رکورد جدید
     * @param string $table
     * @param array $data
     * @return int|false
     */
    public function insert($table, $data) {
        $fields = implode('`, `', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO `$table` (`$fields`) VALUES ($placeholders)";
        
        $stmt = $this->query($sql, $data);
        
        if ($stmt) {
            $this->lastInsertId = $this->connection->lastInsertId();
            return $this->lastInsertId;
        }
        
        return false;
    }
    
    /**
     * درج چند رکورد همزمان
     * @param string $table
     * @param array $dataArray
     * @return int تعداد رکوردهای درج شده
     */
    public function insertMulti($table, $dataArray) {
        if (empty($dataArray)) {
            return 0;
        }
        
        $fields = implode('`, `', array_keys($dataArray[0]));
        $values = [];
        $params = [];
        
        foreach ($dataArray as $index => $data) {
            $rowPlaceholders = [];
            foreach ($data as $key => $value) {
                $paramName = ":" . $key . "_" . $index;
                $rowPlaceholders[] = $paramName;
                $params[$paramName] = $value;
            }
            $values[] = '(' . implode(', ', $rowPlaceholders) . ')';
        }
        
        $sql = "INSERT INTO `$table` (`$fields`) VALUES " . implode(', ', $values);
        
        $stmt = $this->query($sql, $params);
        
        return $stmt->rowCount();
    }
    
    /**
     * به‌روزرسانی رکورد
     * @param string $table
     * @param array $data
     * @param string $where
     * @param array $whereParams
     * @return int تعداد رکوردهای به‌روزرسانی شده
     */
    public function update($table, $data, $where, $whereParams = []) {
        $set = '';
        foreach (array_keys($data) as $field) {
            $set .= "`$field` = :$field, ";
        }
        $set = rtrim($set, ', ');
        
        $sql = "UPDATE `$table` SET $set WHERE $where";
        $params = array_merge($data, $whereParams);
        
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * حذف رکورد
     * @param string $table
     * @param string $where
     * @param array $params
     * @return int تعداد رکوردهای حذف شده
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM `$table` WHERE $where";
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * شروع تراکنش
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * تایید تراکنش
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * برگرداندن تراکنش
     */
    public function rollBack() {
        return $this->connection->rollBack();
    }
    
    /**
     * بررسی وجود جدول
     * @param string $table
     * @return bool
     */
    public function tableExists($table) {
        $sql = "SHOW TABLES LIKE :table";
        $result = $this->fetch($sql, ['table' => $table]);
        return !empty($result);
    }
    
    /**
     * دریافت اطلاعات جداول
     * @return array
     */
    public function getTables() {
        $sql = "SHOW TABLE STATUS";
        return $this->fetchAll($sql);
    }
    
    /**
     * دریافت تعداد رکوردهای یک جدول
     * @param string $table
     * @param string $where
     * @param array $params
     * @return int
     */
    public function count($table, $where = '1', $params = []) {
        $sql = "SELECT COUNT(*) FROM `$table` WHERE $where";
        return $this->fetchColumn($sql, $params);
    }
    
    /**
     * بررسی وجود رکورد
     * @param string $table
     * @param string $where
     * @param array $params
     * @return bool
     */
    public function exists($table, $where, $params = []) {
        return $this->count($table, $where, $params) > 0;
    }
    
    /**
     * دریافت آخرین ID درج شده
     * @return int
     */
    public function lastInsertId() {
        return $this->lastInsertId;
    }
    
    /**
     * دریافت تعداد کوئری‌های اجرا شده
     * @return int
     */
    public function getQueryCount() {
        return $this->queryCount;
    }
    
    /**
     * دریافت لیست کوئری‌های اجرا شده
     * @return array
     */
    public function getQueries() {
        return $this->queries;
    }
    
    /**
     * فرار از کاراکترهای خاص (برای LIKE)
     * @param string $value
     * @return string
     */
    public function escapeLike($value) {
        return str_replace(['%', '_'], ['\\%', '\\_'], $value);
    }
    
    /**
     * مدیریت خطاها
     * @param PDOException $e
     * @param string $sql
     * @param array $params
     */
    private function handleError($e, $sql = '', $params = []) {
        $errorMessage = "خطای دیتابیس: " . $e->getMessage();
        
        if ($sql) {
            $errorMessage .= "\nSQL: " . $sql;
        }
        
        if ($params) {
            $errorMessage .= "\nParams: " . print_r($params, true);
        }
        
        // لاگ خطا
        error_log($errorMessage);
        
        // در محیط توسعه، خطا را نمایش بده
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            die("<pre>$errorMessage</pre>");
        } else {
            die("خطایی در پایگاه داده رخ داده است. لطفاً بعداً تلاش کنید.");
        }
    }
    
    /**
     * لاگ کوئری‌های کند
     * @param string $sql
     * @param array $params
     * @param float $time
     */
    private function logSlowQuery($sql, $params, $time) {
        $logMessage = date('Y-m-d H:i:s') . " - Slow Query ({$time}ms): $sql\n";
        if ($params) {
            $logMessage .= "Params: " . print_r($params, true) . "\n";
        }
        $logMessage .= str_repeat('-', 50) . "\n";
        
        error_log($logMessage, 3, __DIR__ . '/../logs/slow-queries.log');
    }
    
    /**
     * جلوگیری از کلون کردن
     */
    private function __clone() {}
    
    /**
     * جلوگیری از بیدار شدن از خواب
     */
    public function __wakeup() {}
}

// =====================================================
// تابع کمکی برای دسترسی آسان به دیتابیس
// =====================================================
if (!function_exists('db')) {
    function db() {
        return Database::getInstance();
    }
}

// =====================================================
// نمونه اولیه برای استفاده سریع
// =====================================================
$db = Database::getInstance()->getConnection();