<?php

class AttendanceController {
    private $attendanceModel;
    private $classModel;

    public function __construct() {
        $this->attendanceModel = new AttendanceModel();
        $this->classModel = new ClassModel();
    }

    /**
     * Display attendance page for teachers (mark/view)
     */
    public function index($class_id = null) {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        // Teachers and Admins only
        if ($user['role'] === 'student') {
            header('Location: /attendance/my');
            exit;
        }
        
        $data = [
            'page_title' => 'Manage Attendance',
            'user' => $user,
            'class_id' => $class_id,
            'classes' => [],
            'students' => [],
            'current_date' => date('Y-m-d')
        ];
        
        // Get classes user can manage
        if ($user['role'] === 'admin') {
            $data['classes'] = $this->classModel->getAllClasses();
        } else {
            $data['classes'] = $this->classModel->getTeacherClasses($user['id']);
        }
        
        // If class selected, get students
        if ($class_id) {
            // Verify ownership
            if (!$this->attendanceModel->canModifyAttendance($user['id'], $class_id, $user['role'])) {
                ActivityLog::log($user['id'], 'Unauthorized attendance access attempt', 'security');
                header('Location: /dashboard?error=unauthorized');
                exit;
            }
            
            $data['students'] = $this->attendanceModel->getClassAttendanceForDate($class_id, $data['current_date']);
        }
        
        return $data;
    }

    /**
     * Display attendance page for students (view only)
     */
    public function myAttendance() {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        if ($user['role'] !== 'student') {
            header('Location: /attendance');
            exit;
        }
        
        $data = [
            'page_title' => 'My Attendance',
            'user' => $user,
            'classes' => $this->classModel->getStudentClasses($user['id']),
            'attendance_data' => []
        ];
        
        foreach ($data['classes'] as &$class) {
            $percentage = $this->attendanceModel->getStudentAttendancePercentage($user['id'], $class['id']);
            $class['attendance_percentage'] = $percentage;
            $class['attendance_color'] = $this->getAttendanceColor($percentage);
        }
        
        return $data;
    }

    /**
     * AJAX: Mark bulk attendance
     */
    public function markAttendance() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        // Only teachers and admins
        if ($user['role'] === 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
        $date = filter_input(INPUT_POST, 'date');
        $attendance_data = $_POST['attendance'] ?? [];
        
        if (!$class_id || !$date) {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
            exit;
        }
        
        // Verify ownership
        if (!$this->attendanceModel->canModifyAttendance($user['id'], $class_id, $user['role'])) {
            ActivityLog::log($user['id'], 'Unauthorized attendance modification attempt', 'security');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        try {
            $records = [];
            foreach ($attendance_data as $student_id => $status) {
                $records[] = [
                    'student_id' => $student_id,
                    'class_id' => $class_id,
                    'date' => $date,
                    'status' => in_array($status, ['present', 'absent', 'late']) ? $status : 'absent'
                ];
            }
            
            $this->attendanceModel->bulkMarkAttendance($records, $user['id']);
            
            ActivityLog::log($user['id'], "Marked attendance for class $class_id on $date", 'attendance');
            
            echo json_encode(['success' => true, 'message' => 'Attendance marked successfully']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error marking attendance']);
        }
    }

    /**
     * AJAX: Edit single attendance record
     */
    public function editAttendance() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $attendance_id = filter_input(INPUT_POST, 'attendance_id', FILTER_VALIDATE_INT);
        $status = filter_input(INPUT_POST, 'status');
        
        if (!$attendance_id || !in_array($status, ['present', 'absent', 'late'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
            exit;
        }
        
        // Get attendance record to verify class ownership
        $sql = "SELECT class_id FROM attendance WHERE id = ?";
        $db = Database::getInstance();
        $stmt = $db->prepare($sql);
        $stmt->execute([$attendance_id]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$record || !$this->attendanceModel->canModifyAttendance($user['id'], $record['class_id'], $user['role'])) {
            ActivityLog::log($user['id'], "Unauthorized attendance edit attempt for ID $attendance_id", 'security');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        if ($this->attendanceModel->editAttendance($attendance_id, $status, $user['id'])) {
            ActivityLog::log($user['id'], "Edited attendance record $attendance_id to $status", 'attendance');
            echo json_encode(['success' => true, 'message' => 'Attendance updated']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating attendance']);
        }
    }

    /**
     * AJAX: Export attendance to CSV
     */
    public function exportCSV() {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            http_response_code(403);
            exit('Unauthorized');
        }
        
        $class_id = filter_input(GET, 'class_id', FILTER_VALIDATE_INT);
        $start_date = filter_input(GET, 'start_date');
        $end_date = filter_input(GET, 'end_date');
        
        if (!$class_id || !$start_date || !$end_date) {
            http_response_code(400);
            exit('Invalid parameters');
        }
        
        // Verify ownership
        if (!$this->attendanceModel->canModifyAttendance($user['id'], $class_id, $user['role'])) {
            http_response_code(403);
            exit('Unauthorized');
        }
        
        $data = $this->attendanceModel->exportToCSV($class_id, $start_date, $end_date);
        
        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="attendance_report_' . $class_id . '_' . $start_date . '_to_' . $end_date . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Student Name', 'Email', 'Date', 'Status', 'Marked By']);
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }

    /**
     * AJAX: Get attendance statistics
     */
    public function getStats() {
        Auth::requireLogin();
        
        $user = Auth::user();
        $class_id = filter_input(GET, 'class_id', FILTER_VALIDATE_INT);
        
        if (!$class_id) {
            echo json_encode(['error' => 'Invalid class ID']);
            exit;
        }
        
        // Verify access
        if ($user['role'] === 'student') {
            // Students can only see their own stats
            $percentage = $this->attendanceModel->getStudentAttendancePercentage($user['id'], $class_id);
            echo json_encode(['percentage' => $percentage]);
            exit;
        }
        
        if (!$this->attendanceModel->canModifyAttendance($user['id'], $class_id, $user['role'])) {
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }
        
        $stats = $this->attendanceModel->getClassAttendanceStats($class_id);
        echo json_encode($stats);
    }

    /**
     * Helper: Get color code for attendance percentage
     */
    private function getAttendanceColor($percentage) {
        if ($percentage >= 90) return 'success';
        if ($percentage >= 75) return 'primary';
        if ($percentage >= 60) return 'warning';
        return 'danger';
    }
}
