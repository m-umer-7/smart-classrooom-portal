<?php
/**
 * Authentication Controller
 * Smart Classroom Portal
 */

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    /**
     * Show login page
     */
    public function showLogin() {
        if (Auth::check()) {
            redirect('dashboard.php');
        }
        
        view('auth/login', [
            'title' => 'Login',
            'errors' => [],
            'old' => []
        ]);
    }
    
    /**
     * Process login
     */
    public function login() {
        // Check rate limit
        $ip = Security::getClientIP();
        if (!Security::checkRateLimit("login_{$ip}", 5, 300)) {
            setFlash('error', 'Too many login attempts. Please try again later.');
            redirect('login.php');
        }
        
        // Verify CSRF token
        if (!Security::verifyCSRFToken(post('_token'))) {
            setFlash('error', 'Invalid security token. Please try again.');
            redirect('login.php');
        }
        
        $email = Security::sanitize(post('email'));
        $password = post('password');
        $remember = post('remember') === 'on';
        
        $errors = [];
        
        // Validation
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!Security::validateEmail($email)) {
            $errors[] = 'Invalid email format';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required';
        }
        
        if (!empty($errors)) {
            view('auth/login', [
                'title' => 'Login',
                'errors' => $errors,
                'old' => ['email' => $email]
            ]);
            return;
        }
        
        // Find user
        $user = $this->userModel->findByEmail($email);
        
        if (!$user) {
            $errors[] = 'Invalid email or password';
            view('auth/login', [
                'title' => 'Login',
                'errors' => $errors,
                'old' => ['email' => $email]
            ]);
            return;
        }
        
        // Verify password
        if (!Security::verifyPassword($password, $user['password'])) {
            $errors[] = 'Invalid email or password';
            view('auth/login', [
                'title' => 'Login',
                'errors' => $errors,
                'old' => ['email' => $email]
            ]);
            return;
        }
        
        // Check status
        if ($user['status'] !== 'active') {
            $errors[] = 'Your account has been suspended. Please contact administrator.';
            view('auth/login', [
                'title' => 'Login',
                'errors' => $errors,
                'old' => ['email' => $email]
            ]);
            return;
        }
        
        // Login user
        Auth::login($user, $remember);
        
        setFlash('success', 'Welcome back, ' . $user['name'] . '!');
        
        // Redirect based on role
        switch ($user['role']) {
            case 'admin':
                redirect('admin/dashboard.php');
                break;
            case 'teacher':
                redirect('teacher/dashboard.php');
                break;
            case 'student':
                redirect('student/dashboard.php');
                break;
            default:
                redirect('dashboard.php');
        }
    }
    
    /**
     * Show registration page
     */
    public function showRegister() {
        if (Auth::check()) {
            redirect('dashboard.php');
        }
        
        $config = require CONFIG_PATH . '/app.php';
        $enableRegistration = $config['security']['enable_registration'] ?? true;
        
        if (!$enableRegistration) {
            setFlash('error', 'Registration is currently disabled.');
            redirect('login.php');
        }
        
        view('auth/register', [
            'title' => 'Register',
            'errors' => [],
            'old' => []
        ]);
    }
    
    /**
     * Process registration
     */
    public function register() {
        // Verify CSRF token
        if (!Security::verifyCSRFToken(post('_token'))) {
            setFlash('error', 'Invalid security token. Please try again.');
            redirect('register.php');
        }
        
        $name = Security::sanitize(post('name'));
        $email = Security::sanitize(post('email'));
        $password = post('password');
        $confirmPassword = post('confirm_password');
        $role = 'student'; // Default role for self-registration
        
        $errors = [];
        
        // Validation
        if (empty($name)) {
            $errors[] = 'Name is required';
        } elseif (strlen($name) < 2) {
            $errors[] = 'Name must be at least 2 characters';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!Security::validateEmail($email)) {
            $errors[] = 'Invalid email format';
        } else {
            // Check if email exists
            if ($this->userModel->findByEmail($email)) {
                $errors[] = 'Email already registered';
            }
        }
        
        // Password validation
        if (empty($password)) {
            $errors[] = 'Password is required';
        } else {
            $passwordValidation = Security::validatePassword($password);
            if ($passwordValidation !== true) {
                $errors = array_merge($errors, $passwordValidation);
            }
        }
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match';
        }
        
        if (!empty($errors)) {
            view('auth/register', [
                'title' => 'Register',
                'errors' => $errors,
                'old' => ['name' => $name, 'email' => $email]
            ]);
            return;
        }
        
        // Hash password
        $hashedPassword = Security::hashPassword($password);
        
        // Create user
        $userData = [
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
            'role' => $role,
            'status' => 'active'
        ];
        
        if ($this->userModel->create($userData)) {
            setFlash('success', 'Registration successful! Please login with your credentials.');
            redirect('login.php');
        } else {
            $errors[] = 'Registration failed. Please try again.';
            view('auth/register', [
                'title' => 'Register',
                'errors' => $errors,
                'old' => ['name' => $name, 'email' => $email]
            ]);
        }
    }
    
    /**
     * Logout
     */
    public function logout() {
        Auth::logout();
        setFlash('success', 'You have been logged out successfully.');
        redirect('login.php');
    }
    
    /**
     * Show forgot password page
     */
    public function showForgotPassword() {
        view('auth/forgot-password', [
            'title' => 'Forgot Password',
            'errors' => []
        ]);
    }
    
    /**
     * Process forgot password
     */
    public function forgotPassword() {
        // Verify CSRF token
        if (!Security::verifyCSRFToken(post('_token'))) {
            setFlash('error', 'Invalid security token. Please try again.');
            redirect('forgot-password.php');
        }
        
        $email = Security::sanitize(post('email'));
        $errors = [];
        
        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!Security::validateEmail($email)) {
            $errors[] = 'Invalid email format';
        }
        
        if (!empty($errors)) {
            view('auth/forgot-password', [
                'title' => 'Forgot Password',
                'errors' => $errors
            ]);
            return;
        }
        
        // Find user
        $user = $this->userModel->findByEmail($email);
        
        // Always show success message to prevent email enumeration
        setFlash('success', 'If an account exists with this email, you will receive a password reset link.');
        redirect('login.php');
        
        // Only proceed if user exists
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $this->userModel->setResetToken($email, $token, $expiry);
            
            // In production, send email here
            // For now, log the token for testing
            error_log("Password reset token for {$email}: {$token}");
            
            ActivityLog::log($user['id'], 'password_reset_requested', 'User requested password reset');
        }
    }
    
    /**
     * Show reset password page
     */
    public function showResetPassword($token) {
        // Verify token
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            setFlash('error', 'Invalid or expired reset token.');
            redirect('forgot-password.php');
            return;
        }
        
        view('auth/reset-password', [
            'title' => 'Reset Password',
            'token' => $token,
            'errors' => []
        ]);
    }
    
    /**
     * Process reset password
     */
    public function resetPassword() {
        // Verify CSRF token
        if (!Security::verifyCSRFToken(post('_token'))) {
            setFlash('error', 'Invalid security token. Please try again.');
            redirect('login.php');
        }
        
        $token = post('token');
        $password = post('password');
        $confirmPassword = post('confirm_password');
        
        $errors = [];
        
        // Verify token
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE reset_token = ? AND reset_token_expiry > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $errors[] = 'Invalid or expired reset token';
        }
        
        // Password validation
        if (empty($password)) {
            $errors[] = 'Password is required';
        } else {
            $passwordValidation = Security::validatePassword($password);
            if ($passwordValidation !== true) {
                $errors = array_merge($errors, $passwordValidation);
            }
        }
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match';
        }
        
        if (!empty($errors)) {
            view('auth/reset-password', [
                'title' => 'Reset Password',
                'token' => $token,
                'errors' => $errors
            ]);
            return;
        }
        
        // Hash and update password
        $hashedPassword = Security::hashPassword($password);
        
        if ($this->userModel->resetPassword($token, $hashedPassword)) {
            ActivityLog::log($user['id'], 'password_reset', 'User reset password');
            setFlash('success', 'Password reset successful. Please login with your new password.');
            redirect('login.php');
        } else {
            $errors[] = 'Password reset failed. Please try again.';
            view('auth/reset-password', [
                'title' => 'Reset Password',
                'token' => $token,
                'errors' => $errors
            ]);
        }
    }
}
