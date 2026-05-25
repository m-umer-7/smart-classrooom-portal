<?php

require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/ClassModel.php';

class DashboardController {
    private $userModel;
    private $classModel;

    public function __construct() {
        Auth::requireLogin();
        $this->userModel = new User();
        $this->classModel = new ClassModel();
    }

    /**
     * Show dashboard based on user role
     */
    public function index() {
        $role = $_SESSION['user_role'];
        $user = $this->userModel->findById($_SESSION['user_id']);
        
        // Get dashboard statistics
        $stats = $this->userModel->getDashboardStats($role);
        
        // Get notifications
        $notifications = $this->userModel->getNotifications(5);
        
        // Role-specific data
        $classes = [];
        if ($role === 'admin') {
            $classes = $this->classModel->getAllClasses();
        } elseif ($role === 'teacher') {
            $classes = $this->classModel->getByTeacherId($_SESSION['user_id']);
        } elseif ($role === 'student') {
            $classes = $this->classModel->getByStudentId($_SESSION['user_id']);
        }
        
        // Prepare data for view
        $data = [
            'user' => $user,
            'stats' => $stats,
            'notifications' => $notifications,
            'classes' => $classes,
            'userRole' => $role,
            'pageTitle' => 'Dashboard'
        ];
        
        // Load view based on role
        if ($role === 'admin') {
            $this->renderView('admin', $data);
        } elseif ($role === 'teacher') {
            $this->renderView('teacher', $data);
        } elseif ($role === 'student') {
            $this->renderView('student', $data);
        } else {
            header('Location: /login');
            exit;
        }
    }
    
    /**
     * Render dashboard view with layout
     */
    private function renderView($viewName, $data) {
        extract($data);
        
        // Start output buffering for content
        ob_start();
        require __DIR__ . "/../views/dashboard/{$viewName}.php";
        $content = ob_get_clean();
        
        // Include layout - we need to make renderSidebarContent available
        require __DIR__ . '/../views/layouts/main.php';
    }
    
    /**
     * Render sidebar content based on role
     */
    public function renderSidebarContent($role) {
        ob_start();
        
        if ($role === 'admin') {
            ?>
            <a href="/dashboard" class="sidebar-nav-item active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="/users" class="sidebar-nav-item">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="/classes" class="sidebar-nav-item">
                <i class="fas fa-chalkboard"></i> Classes
            </a>
            <a href="/departments" class="sidebar-nav-item">
                <i class="fas fa-building"></i> Departments
            </a>
            <a href="/reports" class="sidebar-nav-item">
                <i class="fas fa-chart-line"></i> Reports
            </a>
            <a href="/logs" class="sidebar-nav-item">
                <i class="fas fa-history"></i> Activity Logs
            </a>
            <a href="/settings" class="sidebar-nav-item">
                <i class="fas fa-cog"></i> Settings
            </a>
            <?php
        } elseif ($role === 'teacher') {
            ?>
            <a href="/dashboard" class="sidebar-nav-item active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="/my-classes" class="sidebar-nav-item">
                <i class="fas fa-chalkboard"></i> My Classes
            </a>
            <a href="/attendance" class="sidebar-nav-item">
                <i class="fas fa-clipboard-check"></i> Attendance
            </a>
            <a href="/assignments" class="sidebar-nav-item">
                <i class="fas fa-book"></i> Assignments
            </a>
            <a href="/quizzes" class="sidebar-nav-item">
                <i class="fas fa-question-circle"></i> Quizzes
            </a>
            <a href="/exams" class="sidebar-nav-item">
                <i class="fas fa-file-alt"></i> Exams
            </a>
            <a href="/analytics" class="sidebar-nav-item">
                <i class="fas fa-chart-bar"></i> Analytics
            </a>
            <?php
        } elseif ($role === 'student') {
            ?>
            <a href="/dashboard" class="sidebar-nav-item active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="/my-classes" class="sidebar-nav-item">
                <i class="fas fa-chalkboard"></i> My Classes
            </a>
            <a href="/attendance" class="sidebar-nav-item">
                <i class="fas fa-clipboard-check"></i> Attendance
            </a>
            <a href="/assignments" class="sidebar-nav-item">
                <i class="fas fa-book"></i> Assignments
            </a>
            <a href="/quizzes" class="sidebar-nav-item">
                <i class="fas fa-question-circle"></i> Quizzes
            </a>
            <a href="/grades" class="sidebar-nav-item">
                <i class="fas fa-graduation-cap"></i> Grades
            </a>
            <a href="/timetable" class="sidebar-nav-item">
                <i class="fas fa-calendar-alt"></i> Timetable
            </a>
            <?php
        }
        
        return ob_get_clean();
    }
}
