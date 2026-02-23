<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function login($username, $password, $remember = false) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
            
            if ($remember) {
                $token = generateRandomString(60);
                setCookieSecure('remember_token', $token, REMEMBER_ME_DAYS);
                
                $this->db->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
            }
            
            writeLog("User logged in: " . $user['username'], 'info', ['user_id' => $user['id']]);
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است'];
    }
    
    public function loginWithToken($token) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE remember_token = ? AND status = 'active'");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
            return true;
        }
        
        return false;
    }
    
    public function register($data) {
        $data['password'] = hashPassword($data['password']);
        $data['created_at'] = date('Y-m-d H:i:s');
        
        try {
            $db = Database::getInstance();
            $user_id = $db->insert('users', $data);
            
            writeLog("New user registered: " . $data['username'], 'info', ['user_id' => $user_id]);
            return ['success' => true, 'user_id' => $user_id];
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                return ['success' => false, 'message' => 'نام کاربری یا ایمیل تکراری است'];
            }
            return ['success' => false, 'message' => 'خطا در ثبت‌نام'];
        }
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            writeLog("User logged out: " . $_SESSION['user_name'], 'info', ['user_id' => $_SESSION['user_id']]);
        }
        
        $_SESSION = array();
        
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        deleteCookie('remember_token');
        session_destroy();
    }
    
    public function check() {
        return isset($_SESSION['user_id']);
    }
    
    public function user() {
        if (!$this->check()) {
            return null;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
    
    public function requireLogin() {
        if (!$this->check()) {
            setFlashMessage('warning', 'برای دسترسی به این صفحه باید وارد شوید');
            redirect(BASE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        }
    }
    
    public function requireRole($role) {
        $this->requireLogin();
        
        if (!hasRole($role)) {
            setFlashMessage('error', 'شما دسترسی به این صفحه را ندارید');
            redirect(BASE_URL . '/index.php');
        }
    }
    
    public function requirePermission($permission) {
        $this->requireLogin();
        
        if (!can($permission)) {
            setFlashMessage('error', 'شما دسترسی به این بخش را ندارید');
            redirect(BASE_URL . '/index.php');
        }
    }
}

$auth = new Auth();

if (!$auth->check() && getCookie('remember_token')) {
    $auth->loginWithToken(getCookie('remember_token'));
}