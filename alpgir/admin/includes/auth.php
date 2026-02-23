<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/database.php';

class AdminAuth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function login($username, $password) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password'])) {
            if (!in_array($user['role'], ['admin', 'manager', 'editor'])) {
                return ['success' => false, 'message' => 'شما دسترسی به پنل مدیریت را ندارید'];
            }
            
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_role'] = $user['role'];
            
            $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
            
            writeLog("Admin logged in: " . $user['username'], 'info', ['user_id' => $user['id']]);
            
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است'];
    }
    
    public function logout() {
        if (isset($_SESSION['admin_id'])) {
            writeLog("Admin logged out: " . $_SESSION['admin_name'], 'info', ['user_id' => $_SESSION['admin_id']]);
        }
        
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_name']);
        unset($_SESSION['admin_email']);
        unset($_SESSION['admin_role']);
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['admin_id']);
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            setFlashMessage('warning', 'لطفاً ابتدا وارد پنل مدیریت شوید');
            redirect(BASE_URL . '/admin/login.php');
        }
    }
    
    public function hasRole($role) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        if (is_array($role)) {
            return in_array($_SESSION['admin_role'], $role);
        }
        
        return $_SESSION['admin_role'] == $role;
    }
    
    public function requireRole($role) {
        $this->requireLogin();
        
        if (!$this->hasRole($role)) {
            setFlashMessage('error', 'شما دسترسی به این بخش را ندارید');
            redirect(BASE_URL . '/admin/dashboard.php');
        }
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        return $stmt->fetch();
    }
}

$adminAuth = new AdminAuth();

$public_pages = ['login.php', 'forgot-password.php', 'reset-password.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!in_array($current_page, $public_pages)) {
    $adminAuth->requireLogin();
}