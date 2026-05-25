<?php
/**
 * Smart Classroom Portal
 * Main Entry Point
 */

// Start session with secure settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
session_start();

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define root path
define('ROOT_PATH', __DIR__);
define('APP_PATH', __DIR__ . '/app');
define('PUBLIC_PATH', __DIR__ . '/public');

// Load bootstrap
require_once APP_PATH . '/helpers/bootstrap.php';

// Simple routing
$request = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

// Remove query string
$request = strtok($request, '?');

// Route mapping
$routes = [
    'GET' => [
        '/' => ['AuthController', 'showLogin'],
        '/login' => ['AuthController', 'showLogin'],
        '/register' => ['AuthController', 'showRegister'],
        '/forgot-password' => ['AuthController', 'showForgotPassword'],
        '/dashboard' => ['DashboardController', 'index'],
        '/logout' => ['AuthController', 'logout'],
    ],
    'POST' => [
        '/login' => ['AuthController', 'login'],
        '/register' => ['AuthController', 'register'],
        '/forgot-password' => ['AuthController', 'forgotPassword'],
        '/reset-password' => ['AuthController', 'resetPassword'],
    ]
];

// Find matching route
$controller = null;
$action = null;

if (isset($routes[$method][$request])) {
    list($controllerName, $actionName) = $routes[$method][$request];
    
    $controllerFile = APP_PATH . "/controllers/{$controllerName}.php";
    
    if (file_exists($controllerFile)) {
        require_once $controllerFile;
        $controller = new $controllerName();
        $action = $actionName;
    } else {
        http_response_code(500);
        die("Controller not found: {$controllerName}");
    }
} else {
    // Check for API routes
    if (strpos($request, '/api/') === 0) {
        // API routing logic here
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'API endpoint not found']);
        exit;
    }
    
    http_response_code(404);
    die("Page not found: {$request}");
}

// Execute controller action
if ($controller && method_exists($controller, $action)) {
    call_user_func([$controller, $action]);
} else {
    http_response_code(500);
    die("Action not found: {$action}");
}
