<?php

class AssignmentController {
    private $assignmentModel;
    private $classModel;

    public function __construct() {
        $this->assignmentModel = new AssignmentModel();
        $this->classModel = new ClassModel();
    }

    /**
     * Display assignments for a class (Teacher view)
     */
    public function index($class_id = null) {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            header('Location: /assignments/my');
            exit;
        }
        
        $data = [
            'page_title' => 'Manage Assignments',
            'user' => $user,
            'class_id' => $class_id,
            'classes' => [],
            'assignments' => []
        ];
        
        // Get classes
        if ($user['role'] === 'admin') {
            $data['classes'] = $this->classModel->getAllClasses();
        } else {
            $data['classes'] = $this->classModel->getTeacherClasses($user['id']);
        }
        
        if ($class_id) {
            // Verify ownership
            $class = $this->classModel->getClassById($class_id);
            if (!$class || ($user['role'] !== 'admin' && $class['teacher_id'] != $user['id'])) {
                ActivityLog::log($user['id'], "Unauthorized assignment access for class $class_id", 'security');
                header('Location: /dashboard?error=unauthorized');
                exit;
            }
            
            $data['assignments'] = $this->assignmentModel->getClassAssignments($class_id, true);
            $data['current_class'] = $class;
        }
        
        return $data;
    }

    /**
     * Display assignments for students (My Assignments)
     */
    public function myAssignments() {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        if ($user['role'] !== 'student') {
            header('Location: /assignments');
            exit;
        }
        
        $classes = $this->classModel->getStudentClasses($user['id']);
        $all_assignments = [];
        
        foreach ($classes as $class) {
            $assignments = $this->assignmentModel->getClassAssignments($class['id']);
            foreach ($assignments as &$assignment) {
                $assignment['class_name'] = $class['class_name'];
                $assignment['submission'] = $this->assignmentModel->getStudentSubmission($assignment['id'], $user['id']);
                $assignment['is_open'] = $this->assignmentModel->isSubmissionOpen($assignment['id']);
            }
            $all_assignments = array_merge($all_assignments, $assignments);
        }
        
        // Sort by deadline
        usort($all_assignments, function($a, $b) {
            return strtotime($a['deadline']) - strtotime($b['deadline']);
        });
        
        $data = [
            'page_title' => 'My Assignments',
            'user' => $user,
            'assignments' => $all_assignments
        ];
        
        return $data;
    }

    /**
     * AJAX: Create new assignment
     */
    public function create() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
        $title = Security::sanitize($_POST['title'] ?? '');
        $description = Security::sanitize($_POST['description'] ?? '');
        $deadline = filter_input(INPUT_POST, 'deadline');
        $max_marks = filter_input(INPUT_POST, 'max_marks', FILTER_VALIDATE_INT) ?? 100;
        $instructions = Security::sanitize($_POST['instructions'] ?? '');
        $allow_late = isset($_POST['allow_late']) ? 1 : 0;
        
        if (!$class_id || !$title || !$deadline) {
            echo json_encode(['success' => false, 'message' => 'All required fields must be filled']);
            exit;
        }
        
        // Verify class ownership
        $class = $this->classModel->getClassById($class_id);
        if (!$class || ($user['role'] !== 'admin' && $class['teacher_id'] != $user['id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        // Handle file upload
        $attachment = null;
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['pdf', 'doc', 'docx', 'zip'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            $file = $_FILES['attachment'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed_types)) {
                echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: PDF, DOC, DOCX, ZIP']);
                exit;
            }
            
            if ($file['size'] > $max_size) {
                echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit']);
                exit;
            }
            
            $upload_dir = UPLOADS_DIR . 'assignments/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $filename = uniqid() . '_' . time() . '.' . $ext;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $attachment = 'assignments/' . $filename;
            }
        }
        
        $data = [
            'class_id' => $class_id,
            'title' => $title,
            'description' => $description,
            'deadline' => $deadline,
            'attachment' => $attachment,
            'instructions' => $instructions,
            'max_marks' => $max_marks,
            'allow_late' => $allow_late,
            'created_by' => $user['id']
        ];
        
        if ($this->assignmentModel->createAssignment($data)) {
            ActivityLog::log($user['id'], "Created assignment '$title' for class $class_id", 'assignment');
            echo json_encode(['success' => true, 'message' => 'Assignment created successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating assignment']);
        }
    }

    /**
     * AJAX: Submit assignment (Student)
     */
    public function submit() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] !== 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $assignment_id = filter_input(INPUT_POST, 'assignment_id', FILTER_VALIDATE_INT);
        $comments = Security::sanitize($_POST['comments'] ?? '');
        
        if (!$assignment_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid assignment']);
            exit;
        }
        
        // Check if submission is open
        if (!$this->assignmentModel->isSubmissionOpen($assignment_id)) {
            echo json_encode(['success' => false, 'message' => 'Submission deadline has passed']);
            exit;
        }
        
        // Handle file upload
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
            exit;
        }
        
        $allowed_types = ['pdf', 'doc', 'docx', 'zip'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file = $_FILES['file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: PDF, DOC, DOCX, ZIP']);
            exit;
        }
        
        if ($file['size'] > $max_size) {
            echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit']);
            exit;
        }
        
        $upload_dir = UPLOADS_DIR . 'submissions/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $filename = 'sub_' . $user['id'] . '_' . uniqid() . '_' . time() . '.' . $ext;
        $filepath = $upload_dir . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to save file']);
            exit;
        }
        
        $relative_path = 'submissions/' . $filename;
        
        if ($this->assignmentModel->submitAssignment($assignment_id, $user['id'], $relative_path, $comments)) {
            ActivityLog::log($user['id'], "Submitted assignment $assignment_id", 'assignment');
            echo json_encode(['success' => true, 'message' => 'Assignment submitted successfully']);
        } else {
            unlink($filepath); // Clean up
            echo json_encode(['success' => false, 'message' => 'Error submitting assignment']);
        }
    }

    /**
     * AJAX: Grade submission
     */
    public function grade() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $submission_id = filter_input(INPUT_POST, 'submission_id', FILTER_VALIDATE_INT);
        $marks = filter_input(INPUT_POST, 'marks', FILTER_VALIDATE_INT);
        $feedback = Security::sanitize($_POST['feedback'] ?? '');
        
        if (!$submission_id || $marks === null) {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
            exit;
        }
        
        // Get submission and verify ownership
        $sql = "SELECT a.class_id FROM submissions s 
                INNER JOIN assignments a ON s.assignment_id = a.id 
                WHERE s.id = ?";
        $db = Database::getInstance();
        $stmt = $db->prepare($sql);
        $stmt->execute([$submission_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Submission not found']);
            exit;
        }
        
        $class = $this->classModel->getClassById($result['class_id']);
        if (!$class || ($user['role'] !== 'admin' && $class['teacher_id'] != $user['id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        if ($this->assignmentModel->gradeSubmission($submission_id, $marks, $feedback, $user['id'])) {
            ActivityLog::log($user['id'], "Graded submission $submission_id with $marks marks", 'assignment');
            echo json_encode(['success' => true, 'message' => 'Submission graded successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error grading submission']);
        }
    }

    /**
     * AJAX: Delete assignment
     */
    public function delete() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $assignment_id = filter_input(INPUT_POST, 'assignment_id', FILTER_VALIDATE_INT);
        
        if (!$assignment_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid assignment ID']);
            exit;
        }
        
        if (!$this->assignmentModel->canModifyAssignment($user['id'], $assignment_id)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        if ($this->assignmentModel->deleteAssignment($assignment_id, $user['role'] === 'admin')) {
            ActivityLog::log($user['id'], "Deleted assignment $assignment_id", 'assignment');
            echo json_encode(['success' => true, 'message' => 'Assignment deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cannot delete assignment with submissions']);
        }
    }

    /**
     * View single assignment details
     */
    public function view($id) {
        Auth::requireLogin();
        
        $user = Auth::user();
        $assignment = $this->assignmentModel->getAssignment($id);
        
        if (!$assignment) {
            header('Location: /dashboard?error=not_found');
            exit;
        }
        
        // Verify access
        $class = $this->classModel->getClassById($assignment['class_id']);
        if (!$class) {
            header('Location: /dashboard?error=not_found');
            exit;
        }
        
        if ($user['role'] === 'student') {
            // Check if enrolled
            $enrolled = $this->classModel->isEnrolled($user['id'], $class['id']);
            if (!$enrolled) {
                header('Location: /dashboard?error=unauthorized');
                exit;
            }
        } elseif ($user['role'] !== 'admin' && $class['teacher_id'] != $user['id']) {
            header('Location: /dashboard?error=unauthorized');
            exit;
        }
        
        $data = [
            'page_title' => $assignment['title'],
            'user' => $user,
            'assignment' => $assignment,
            'submissions' => ($user['role'] !== 'student') ? $this->assignmentModel->getAssignmentSubmissions($id) : null,
            'my_submission' => ($user['role'] === 'student') ? $this->assignmentModel->getStudentSubmission($id, $user['id']) : null,
            'is_open' => $this->assignmentModel->isSubmissionOpen($id)
        ];
        
        return $data;
    }
}
