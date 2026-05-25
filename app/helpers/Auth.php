<?php
/**
 * Authentication Helper Functions
 * Smart Classroom Portal
 */

class Auth {
    /**
     * Check if user is logged in
     */
    public static function check() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Get current user ID
     */
    public static function id() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user role
     */
    public static function role() {
        return $_SESSION['role'] ?? null;
    }
    
    /**
     * Get current user data
     */
    public static function user() {
        if (!self::check()) {
            return null;
        }
        
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT id, name, email, role, profile_image, status FROM users WHERE id = ?");
        $stmt->execute([self::id()]);
        return $stmt->fetch();
    }
    
    /**
     * Check if user has specific role
     */
    public static function hasRole($role) {
        return self::check() && self::role() === $role;
    }
    
    /**
     * Check if user is admin
     */
    public static function isAdmin() {
        return self::hasRole('admin');
    }
    
    /**
     * Check if user is teacher
     */
    public static function isTeacher() {
        return self::hasRole('teacher');
    }
    
    /**
     * Check if user is student
     */
    public static function isStudent() {
        return self::hasRole('student');
    }
    
    /**
     * Login user
     */
    public static function login($user, $remember = false) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['logged_in_at'] = time();
        
        // Update last login
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        // Log activity
        ActivityLog::log($user['id'], 'login', 'User logged in');
        
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $stmt->execute([$token, $user['id']]);
            setcookie('remember_token', $token, time() + (86400 * 30), '/');
            setcookie('remember_user', $user['id'], time() + (86400 * 30), '/');
        }
        
        return true;
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        if (self::check()) {
            ActivityLog::log(self::id(), 'logout', 'User logged out');
        }
        
        session_unset();
        session_destroy();
        
        if (isset($_COOKIE['remember_token'])) {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
            $stmt->execute([$_COOKIE['remember_user']]);
            setcookie('remember_token', '', time() - 3600, '/');
            setcookie('remember_user', '', time() - 3600, '/');
        }
        
        session_start();
        session_regenerate_id(true);
    }
    
    /**
     * Check remember me token
     */
    public static function checkRememberMe() {
        if (isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_user'])) {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND remember_token = ?");
            $stmt->execute([$_COOKIE['remember_user'], $_COOKIE['remember_token']]);
            $user = $stmt->fetch();
            
            if ($user && $user['status'] === 'active') {
                return self::login($user);
            }
        }
        return false;
    }
    
    /**
     * Require authentication
     */
    public static function requireAuth($redirectUrl = '/login.php') {
        if (!self::check()) {
            if (self::checkRememberMe()) {
                return true;
            }
            header("Location: $redirectUrl");
            exit;
        }
        
        // Check session timeout
        $config = require __DIR__ . '/../config/app.php';
        $timeout = $config['security']['session_timeout'];
        if (time() - ($_SESSION['logged_in_at'] ?? 0) > $timeout) {
            self::logout();
            header("Location: $redirectUrl?timeout=1");
            exit;
        }
        
        // Update last activity
        $_SESSION['logged_in_at'] = time();
        return true;
    }
    
    /**
     * Require specific role
     */
    public static function requireRole($role, $redirectUrl = '/dashboard.php') {
        self::requireAuth();
        
        if (!self::hasRole($role)) {
            header("Location: $redirectUrl?access_denied=1");
            exit;
        }
        
        return true;
    }
    
    /**
     * Require admin role
     */
    public static function requireAdmin($redirectUrl = '/dashboard.php') {
        return self::requireRole('admin', $redirectUrl);
    }
    
    /**
     * Require teacher role
     */
    public static function requireTeacher($redirectUrl = '/dashboard.php') {
        return self::requireRole('teacher', $redirectUrl);
    }
    
    /**
     * Require student role
     */
    public static function requireStudent($redirectUrl = '/dashboard.php') {
        return self::requireRole('student', $redirectUrl);
    }
}
