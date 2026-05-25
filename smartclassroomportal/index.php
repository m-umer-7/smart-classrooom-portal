<?php
/**
 * Main Entry Point
 * Smart Classroom Portal
 */

// Load bootstrap
require_once __DIR__ . '/app/helpers/bootstrap.php';

// Simple router for demo
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = str_replace('\\', '/', dirname(__DIR__));
$requestUri = str_replace($basePath, '', $requestUri);
$requestUri = trim($requestUri, '/');

// Handle API routes
if (strpos($requestUri, 'api/') === 0) {
    // API routing will be implemented separately
    jsonResponse(['error' => 'API endpoint not found'], 404);
}

// Public routes
switch ($requestUri) {
    case '':
    case 'index.php':
        if (Auth::check()) {
            redirect('dashboard.php');
        } else {
            redirect('login.php');
        }
        break;
        
    case 'login.php':
        $controller = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->login();
        } else {
            $controller->showLogin();
        }
        break;
        
    case 'register.php':
        $controller = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->register();
        } else {
            $controller->showRegister();
        }
        break;
        
    case 'logout.php':
        $controller = new AuthController();
        $controller->logout();
        break;
        
    default:
        // Check if file exists in public directory
        $filePath = PUBLIC_PATH . '/' . $requestUri;
        if (file_exists($filePath) && is_file($filePath)) {
            require_once $filePath;
        } else {
            http_response_code(404);
            echo "404 - Page Not Found";
        }
        break;
}
