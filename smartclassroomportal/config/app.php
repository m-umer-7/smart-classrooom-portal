<?php
/**
 * Application Configuration
 * Smart Classroom Portal
 */

return [
    'app' => [
        'name' => 'Smart Classroom Portal',
        'url' => getenv('APP_URL') ?: 'http://localhost/smartclassroomportal',
        'env' => getenv('APP_ENV') ?: 'development',
        'debug' => getenv('APP_DEBUG') ?: true,
        'timezone' => 'UTC',
        'locale' => 'en',
    ],
    
    'session' => [
        'lifetime' => 120,
        'expire_on_close' => false,
        'encrypt' => false,
        'files' => '/workspace/smartclassroomportal/storage/sessions',
        'table' => 'sessions',
        'lottery' => [2, 100],
        'cookie' => 'smartclassroom_session',
        'path' => '/',
        'domain' => null,
        'secure' => false,
        'http_only' => true,
        'same_site' => 'lax',
    ],
    
    'security' => [
        'csrf_tokens' => true,
        'csrf_token_name' => '_token',
        'password_min_length' => 8,
        'max_login_attempts' => 5,
        'lockout_time' => 300,
        'session_timeout' => 7200,
    ],
    
    'upload' => [
        'max_size' => 10 * 1024 * 1024, // 10MB
        'allowed_types' => ['pdf', 'docx', 'pptx', 'png', 'jpg', 'jpeg', 'zip'],
        'blocked_types' => ['exe', 'php', 'js', 'sh', 'bat'],
        'upload_path' => '/workspace/smartclassroomportal/public/uploads/',
    ],
    
    'pagination' => [
        'per_page' => 10,
        'page_name' => 'page',
    ],
    
    'roles' => [
        'admin' => 1,
        'teacher' => 2,
        'student' => 3,
    ],
    
    'status' => [
        'active' => 'active',
        'inactive' => 'inactive',
        'suspended' => 'suspended',
    ],
];
