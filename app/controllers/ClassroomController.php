<?php

require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../models/ClassModel.php';
require_once __DIR__ . '/../helpers/Security.php';
require_once __DIR__ . '/../helpers/ActivityLog.php';

class ClassroomController {
    private $classModel;
    
    public function __construct() {
        $this->classModel = new ClassModel();
    }

    /**
     * Display teacher's manage classes page
     */
    public function manageClasses() {
        // Verify user is teacher
        if (!Auth::check() || Auth::user()['role'] !== 'teacher') {
            header('Location: /dashboard');
            exit;
        }
        
        $user = Auth::user();
        $classes = $this->classModel->getByTeacherId($user['id']);
        $departments = $this->classModel->getDepartments();
        
        require_once __DIR__ . '/../views/teacher/manage_classes.php';
    }

    /**
     * Display student's browse/join classes page
     */
    public function browseClasses() {
        // Verify user is student
        if (!Auth::check() || Auth::user()['role'] !== 'student') {
            header('Location: /dashboard');
            exit;
        }
        
        $user = Auth::user();
        $classes = $this->classModel->getByStudentId($user['id']);
        
        require_once __DIR__ . '/../views/student/browse_classes.php';
    }

    /**
     * API: Create a new class (Teacher only)
     */
    public function createClass() {
        header('Content-Type: application/json');
        
        // Verify authentication and role
        if (!Auth::check()) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
            exit;
        }
        
        $user = Auth::user();
        
        if ($user['role'] !== 'teacher') {
            ActivityLog::log($user['id'], 'unauthorized_access', 'Attempted to create class without teacher role');
            echo json_encode(['success' => false, 'error' => 'Access denied. Teachers only.']);
            exit;
        }
        
        // Verify CSRF token
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.']);
            exit;
        }
        
        // Validate required fields
        if (empty($_POST['class_name'])) {
            echo json_encode(['success' => false, 'error' => 'Class name is required']);
            exit;
        }
        
        if (strlen($_POST['class_name']) > 100) {
            echo json_encode(['success' => false, 'error' => 'Class name must be less than 100 characters']);
            exit;
        }
        
        // Prepare data
        $data = [
            'class_name' => $_POST['class_name'],
            'description' => $_POST['description'] ?? '',
            'department_id' => $_POST['department_id'] ?? null,
            'banner' => $_FILES['banner'] ?? null
        ];
        
        // Create class
        $result = $this->classModel->createClass($user['id'], $data);
        
        echo json_encode($result);
        exit;
    }

    /**
     * API: Join class with code (Student only)
     */
    public function joinClass() {
        header('Content-Type: application/json');
        
        // Verify authentication and role
        if (!Auth::check()) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
            exit;
        }
        
        $user = Auth::user();
        
        if ($user['role'] !== 'student') {
            ActivityLog::log($user['id'], 'unauthorized_access', 'Attempted to join class without student role');
            echo json_encode(['success' => false, 'error' => 'Access denied. Students only.']);
            exit;
        }
        
        // Verify CSRF token
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.']);
            exit;
        }
        
        // Validate class code
        if (empty($_POST['class_code'])) {
            echo json_encode(['success' => false, 'error' => 'Class code is required']);
            exit;
        }
        
        $class_code = trim($_POST['class_code']);
        
        if (!preg_match('/^[A-Z0-9]{6}$/', strtoupper($class_code))) {
            echo json_encode(['success' => false, 'error' => 'Invalid class code format. Must be 6 alphanumeric characters.']);
            exit;
        }
        
        // Join class
        $result = $this->classModel->joinClassWithCode($user['id'], $class_code);
        
        echo json_encode($result);
        exit;
    }

    /**
     * View class details with access verification
     */
    public function viewClass($class_id) {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }
        
        $user = Auth::user();
        $class_id = (int)$class_id;
        
        // Verify access to this class
        if (!$this->classModel->verifyClassAccess($class_id, $user['id'], $user['role'])) {
            ActivityLog::log($user['id'], 'unauthorized_access', "Attempted to access class ID $class_id without permission");
            
            // Show 403 error
            http_response_code(403);
            require_once __DIR__ . '/../views/errors/403.php';
            exit;
        }
        
        // Get class details with stats
        $class = $this->classModel->getClassWithStats($class_id);
        
        // Get stream data
        $stream = $this->classModel->getClassStream($class_id);
        
        // Get enrolled students if teacher or admin
        $students = [];
        if ($user['role'] === 'teacher' || $user['role'] === 'admin') {
            $students = $this->classModel->getEnrolledStudents($class_id);
        }
        
        require_once __DIR__ . '/../views/classroom/view_class.php';
    }

    /**
     * API: Get class details
     */
    public function getClassDetails() {
        header('Content-Type: application/json');
        
        if (!Auth::check()) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        
        $user = Auth::user();
        $class_id = $_GET['class_id'] ?? 0;
        
        if (!$class_id) {
            echo json_encode(['success' => false, 'error' => 'Class ID required']);
            exit;
        }
        
        // Verify access
        if (!$this->classModel->verifyClassAccess($class_id, $user['id'], $user['role'])) {
            echo json_encode(['success' => false, 'error' => 'Access denied']);
            exit;
        }
        
        $class = $this->classModel->getClassWithStats($class_id);
        
        if (!$class) {
            echo json_encode(['success' => false, 'error' => 'Class not found']);
            exit;
        }
        
        echo json_encode(['success' => true, 'class' => $class]);
        exit;
    }

    /**
     * API: Remove student from class (Teacher only)
     */
    public function removeStudent() {
        header('Content-Type: application/json');
        
        if (!Auth::check()) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        
        $user = Auth::user();
        
        if ($user['role'] !== 'teacher') {
            echo json_encode(['success' => false, 'error' => 'Access denied']);
            exit;
        }
        
        // Verify CSRF
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'error' => 'Invalid token']);
            exit;
        }
        
        $class_id = $_POST['class_id'] ?? 0;
        $student_id = $_POST['student_id'] ?? 0;
        
        // Verify teacher owns this class
        $class = $this->classModel->findById($class_id);
        if (!$class || $class['teacher_id'] != $user['id']) {
            echo json_encode(['success' => false, 'error' => 'You do not own this class']);
            exit;
        }
        
        $result = $this->classModel->removeStudent($student_id, $class_id);
        
        if ($result) {
            ActivityLog::log($user['id'], 'remove_student', "Removed student $student_id from class $class_id");
            echo json_encode(['success' => true, 'message' => 'Student removed successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to remove student']);
        }
        
        exit;
    }

    /**
     * API: Update class details (Teacher only)
     */
    public function updateClass() {
        header('Content-Type: application/json');
        
        if (!Auth::check()) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        
        $user = Auth::user();
        
        if ($user['role'] !== 'teacher') {
            echo json_encode(['success' => false, 'error' => 'Access denied']);
            exit;
        }
        
        // Verify CSRF
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'error' => 'Invalid token']);
            exit;
        }
        
        $class_id = $_POST['class_id'] ?? 0;
        
        // Verify teacher owns this class
        $class = $this->classModel->findById($class_id);
        if (!$class || $class['teacher_id'] != $user['id']) {
            echo json_encode(['success' => false, 'error' => 'You do not own this class']);
            exit;
        }
        
        $data = [
            'class_name' => Security::sanitize($_POST['class_name'] ?? ''),
            'description' => Security::sanitize($_POST['description'] ?? ''),
            'department_id' => $_POST['department_id'] ?? null
        ];
        
        if (empty($data['class_name'])) {
            echo json_encode(['success' => false, 'error' => 'Class name is required']);
            exit;
        }
        
        $result = $this->classModel->update($class_id, $data);
        
        if ($result) {
            ActivityLog::log($user['id'], 'update_class', "Updated class $class_id");
            echo json_encode(['success' => true, 'message' => 'Class updated successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update class']);
        }
        
        exit;
    }

    /**
     * API: Delete class (Teacher only)
     */
    public function deleteClass() {
        header('Content-Type: application/json');
        
        if (!Auth::check()) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        
        $user = Auth::user();
        
        if ($user['role'] !== 'teacher') {
            echo json_encode(['success' => false, 'error' => 'Access denied']);
            exit;
        }
        
        // Verify CSRF
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'error' => 'Invalid token']);
            exit;
        }
        
        $class_id = $_POST['class_id'] ?? 0;
        
        // Verify teacher owns this class
        $class = $this->classModel->findById($class_id);
        if (!$class || $class['teacher_id'] != $user['id']) {
            echo json_encode(['success' => false, 'error' => 'You do not own this class']);
            exit;
        }
        
        $result = $this->classModel->delete($class_id);
        
        if ($result) {
            ActivityLog::log($user['id'], 'delete_class', "Deleted class $class_id");
            echo json_encode(['success' => true, 'message' => 'Class deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to delete class']);
        }
        
        exit;
    }
}
