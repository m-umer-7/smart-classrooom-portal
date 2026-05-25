<?php
/**
 * Bootstrap File
 * Smart Classroom Portal
 * Initialize application
 */

// Error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Timezone
date_default_timezone_set('UTC');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Define root path
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('CONFIG_PATH', ROOT_PATH . '/config');

// Autoloader
spl_autoload_register(function ($class) {
    $paths = [
        APP_PATH . '/helpers/',
        APP_PATH . '/models/',
        APP_PATH . '/controllers/',
        APP_PATH . '/middleware/',
        APP_PATH . '/services/',
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return true;
        }
    }
    return false;
});

// Load helper files
require_once APP_PATH . '/helpers/Database.php';
require_once APP_PATH . '/helpers/Auth.php';
require_once APP_PATH . '/helpers/Security.php';
require_once APP_PATH . '/helpers/ActivityLog.php';

// Load configuration
$appConfig = require CONFIG_PATH . '/app.php';

// Set error display based on environment
if ($appConfig['app']['env'] === 'production') {
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', ROOT_PATH . '/logs/error.log');
}

// Base URL function
function baseUrl($path = '') {
    $config = require CONFIG_PATH . '/app.php';
    return rtrim($config['app']['url'], '/') . '/' . ltrim($path, '/');
}

// Asset URL function
function asset($path) {
    return baseUrl('public/' . ltrim($path, '/'));
}

// Redirect function
function redirect($path) {
    header("Location: " . baseUrl($path));
    exit;
}

// JSON response function
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// View render function
function view($template, $data = []) {
    extract($data);
    $templatePath = APP_PATH . '/views/' . $template . '.php';
    
    if (file_exists($templatePath)) {
        require_once $templatePath;
    } else {
        throw new Exception("View not found: {$template}");
    }
}

// CSRF token function
function csrfToken() {
    return Security::generateCSRFToken();
}

// CSRF field function
function csrfField() {
    echo '<input type="hidden" name="_token" value="' . csrfToken() . '">';
}

// Escape output function
function e($string) {
    return Security::escapeOutput($string);
}

// Check if request is AJAX
function isAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

// Get POST data
function post($key = null, $default = null) {
    if ($key === null) {
        return $_POST;
    }
    return $_POST[$key] ?? $default;
}

// Get GET data
function get($key = null, $default = null) {
    if ($key === null) {
        return $_GET;
    }
    return $_GET[$key] ?? $default;
}

// Flash message functions
function setFlash($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function getFlash($type = null) {
    if ($type === null) {
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flash;
    }
    
    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

function hasFlash($type) {
    return isset($_SESSION['flash'][$type]);
}

// Pagination helper
function paginate($totalCount, $currentPage, $perPage = 10) {
    $totalPages = ceil($totalCount / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    
    return [
        'current_page' => $currentPage,
        'per_page' => $perPage,
        'total' => $totalCount,
        'total_pages' => $totalPages,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'prev_page' => $currentPage - 1,
        'next_page' => $currentPage + 1,
    ];
}

// Initialize database connection
try {
    $db = Database::getInstance();
} catch (Exception $e) {
    if ($appConfig['app']['debug']) {
        die("Database Error: " . $e->getMessage());
    }
    die("Database connection failed. Please contact administrator.");
}

// Check remember me
if (!Auth::check()) {
    Auth::checkRememberMe();
}
