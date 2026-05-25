<?php
/**
 * Class Model
 * Smart Classroom Portal
 */

class ClassModel {
    private $db;
    private $table = 'classes';
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Find class by ID
     */
    public function find($id) {
        $stmt = $this->db->prepare("
            SELECT c.*, u.name as teacher_name, u.email as teacher_email, d.department_name
            FROM {$this->table} c
            LEFT JOIN users u ON c.teacher_id = u.id
            LEFT JOIN departments d ON c.department_id = d.id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Find class by code
     */
    public function findByCode($code) {
        $stmt = $this->db->prepare("
            SELECT c.*, u.name as teacher_name, u.email as teacher_email
            FROM {$this->table} c
            LEFT JOIN users u ON c.teacher_id = u.id
            WHERE c.class_code = ? AND c.status = 'active'
        ");
        $stmt->execute([$code]);
        return $stmt->fetch();
    }
    
    /**
     * Get all classes with filters
     */
    public function getAll($filters = [], $page = 1, $perPage = 10) {
        $offset = ($page - 1) * $perPage;
        
        $where = [];
        $params = [];
        
        if (!empty($filters['teacher_id'])) {
            $where[] = "c.teacher_id = ?";
            $params[] = $filters['teacher_id'];
        }
        
        if (!empty($filters['department_id'])) {
            $where[] = "c.department_id = ?";
            $params[] = $filters['department_id'];
        }
        
        if (!empty($filters['status'])) {
            $where[] = "c.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = "(c.class_name LIKE ? OR c.description LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }
        
        $sql = "
            SELECT c.*, u.name as teacher_name, d.department_name
            FROM {$this->table} c
            LEFT JOIN users u ON c.teacher_id = u.id
            LEFT JOIN departments d ON c.department_id = d.id
        ";
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $sql .= " ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get classes for student
     */
    public function getStudentClasses($studentId) {
        $stmt = $this->db->prepare("
            SELECT c.*, u.name as teacher_name, e.enrollment_date
            FROM {$this->table} c
            JOIN enrollments e ON c.id = e.class_id
            JOIN users u ON c.teacher_id = u.id
            WHERE e.student_id = ? AND e.status = 'enrolled' AND c.status = 'active'
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get count
     */
    public function getCount($filters = []) {
        $where = [];
        $params = [];
        
        if (!empty($filters['teacher_id'])) {
            $where[] = "teacher_id = ?";
            $params[] = $filters['teacher_id'];
        }
        
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
    
    /**
     * Create new class
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (teacher_id, department_id, class_name, class_code, description, banner_image, academic_year, semester, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        
        // Generate unique class code
        $classCode = $this->generateUniqueClassCode();
        
        return $stmt->execute([
            $data['teacher_id'],
            $data['department_id'] ?? null,
            $data['class_name'],
            $classCode,
            $data['description'] ?? null,
            $data['banner_image'] ?? null,
            $data['academic_year'] ?? null,
            $data['semester'] ?? null,
            'active'
        ]);
    }
    
    /**
     * Generate unique class code
     */
    private function generateUniqueClassCode($length = 8) {
        do {
            $code = Security::generateClassCode($length);
            $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE class_code = ?");
            $stmt->execute([$code]);
        } while ($stmt->fetch());
        
        return $code;
    }
    
    /**
     * Update class
     */
    public function update($id, $data) {
        $fields = [];
        $values = [];
        
        $allowedFields = ['class_name', 'description', 'banner_image', 'academic_year', 'semester', 'status'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $values[] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }
    
    /**
     * Delete class
     */
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Archive class
     */
    public function archive($id) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET status = 'archived' WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Enroll student in class
     */
    public function enrollStudent($studentId, $classId) {
        $sql = "INSERT INTO enrollments (student_id, class_id, status) VALUES (?, ?, 'enrolled')
                ON DUPLICATE KEY UPDATE status = 'enrolled', enrollment_date = CURRENT_TIMESTAMP";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$studentId, $classId]);
    }
    
    /**
     * Get enrolled students
     */
    public function getEnrolledStudents($classId) {
        $stmt = $this->db->prepare("
            SELECT u.id, u.name, u.email, u.profile_image, e.enrollment_date, e.status
            FROM enrollments e
            JOIN users u ON e.student_id = u.id
            WHERE e.class_id = ? AND e.status = 'enrolled'
            ORDER BY u.name ASC
        ");
        $stmt->execute([$classId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get student count for class
     */
    public function getStudentCount($classId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM enrollments WHERE class_id = ? AND status = 'enrolled'");
        $stmt->execute([$classId]);
        return $stmt->fetchColumn();
    }
    
    /**
     * Remove student from class
     */
    public function removeStudent($studentId, $classId) {
        $stmt = $this->db->prepare("UPDATE enrollments SET status = 'dropped' WHERE student_id = ? AND class_id = ?");
        return $stmt->execute([$studentId, $classId]);
    }
    
    /**
     * Check if student is enrolled
     */
    public function isStudentEnrolled($studentId, $classId) {
        $stmt = $this->db->prepare("SELECT id FROM enrollments WHERE student_id = ? AND class_id = ? AND status = 'enrolled'");
        $stmt->execute([$studentId, $classId]);
        return $stmt->fetch() !== false;
    }
    
    /**
     * Verify teacher owns class
     */
    public function verifyTeacherOwnership($classId, $teacherId) {
        $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$classId, $teacherId]);
        return $stmt->fetch() !== false;
    }
    
    /**
     * Get class analytics
     */
    public function getClassAnalytics($classId) {
        $analytics = [];
        
        // Student count
        $analytics['student_count'] = $this->getStudentCount($classId);
        
        // Average attendance
        $stmt = $this->db->prepare("
            SELECT ROUND(AVG(
                CASE WHEN status = 'present' THEN 100 
                     WHEN status = 'late' THEN 50 
                     ELSE 0 
                END
            ), 2) as avg_attendance
            FROM attendance WHERE class_id = ?
        ");
        $stmt->execute([$classId]);
        $analytics['average_attendance'] = $stmt->fetchColumn() ?? 0;
        
        // Assignment count
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM assignments WHERE class_id = ?");
        $stmt->execute([$classId]);
        $analytics['assignment_count'] = $stmt->fetchColumn();
        
        // Quiz count
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM quizzes WHERE class_id = ?");
        $stmt->execute([$classId]);
        $analytics['quiz_count'] = $stmt->fetchColumn();
        
        return $analytics;
    }
}
