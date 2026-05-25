<?php

require_once __DIR__ . '/../helpers/Database.php';

class ClassModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all classes for admin
     */
    public function getAllClasses() {
        $stmt = $this->db->query("
            SELECT c.*, u.name as teacher_name, d.department_name 
            FROM classes c 
            JOIN users u ON c.teacher_id = u.id 
            LEFT JOIN departments d ON c.department_id = d.id 
            ORDER BY c.created_at DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Get classes by teacher ID
     */
    public function getByTeacherId($teacher_id) {
        $stmt = $this->db->prepare("
            SELECT c.*, d.department_name 
            FROM classes c 
            LEFT JOIN departments d ON c.department_id = d.id 
            WHERE c.teacher_id = ? 
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$teacher_id]);
        return $stmt->fetchAll();
    }

    /**
     * Get classes by student ID
     */
    public function getByStudentId($student_id) {
        $stmt = $this->db->prepare("
            SELECT c.*, u.name as teacher_name, d.department_name 
            FROM classes c 
            JOIN enrollments e ON c.id = e.class_id 
            JOIN users u ON c.teacher_id = u.id 
            LEFT JOIN departments d ON c.department_id = d.id 
            WHERE e.student_id = ? 
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$student_id]);
        return $stmt->fetchAll();
    }

    /**
     * Get class by ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM classes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get class by code
     */
    public function findByCode($code) {
        $stmt = $this->db->prepare("SELECT * FROM classes WHERE class_code = ?");
        $stmt->execute([$code]);
        return $stmt->fetch();
    }

    /**
     * Create a new class
     */
    public function create($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO classes (teacher_id, department_id, class_name, class_code, description) 
                VALUES (?, ?, ?, ?, ?)
            ");
            return $stmt->execute([
                $data['teacher_id'],
                $data['department_id'] ?? null,
                $data['class_name'],
                $data['class_code'],
                $data['description'] ?? ''
            ]);
        } catch (PDOException $e) {
            error_log("Create Class Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update a class
     */
    public function update($id, $data) {
        try {
            $stmt = $this->db->prepare("
                UPDATE classes 
                SET class_name = ?, description = ?, department_id = ? 
                WHERE id = ?
            ");
            return $stmt->execute([
                $data['class_name'],
                $data['description'] ?? '',
                $data['department_id'] ?? null,
                $id
            ]);
        } catch (PDOException $e) {
            error_log("Update Class Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a class
     */
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM classes WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Delete Class Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Enroll student in class
     */
    public function enrollStudent($student_id, $class_id) {
        try {
            // Check if already enrolled
            $stmt = $this->db->prepare("SELECT id FROM enrollments WHERE student_id = ? AND class_id = ?");
            $stmt->execute([$student_id, $class_id]);
            if ($stmt->fetch()) {
                return false; // Already enrolled
            }
            
            $stmt = $this->db->prepare("INSERT INTO enrollments (student_id, class_id) VALUES (?, ?)");
            return $stmt->execute([$student_id, $class_id]);
        } catch (PDOException $e) {
            error_log("Enroll Student Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get enrolled students for a class
     */
    public function getEnrolledStudents($class_id) {
        $stmt = $this->db->prepare("
            SELECT u.*, e.joined_at 
            FROM enrollments e 
            JOIN users u ON e.student_id = u.id 
            WHERE e.class_id = ? AND u.role = 'student'
            ORDER BY e.joined_at DESC
        ");
        $stmt->execute([$class_id]);
        return $stmt->fetchAll();
    }

    /**
     * Get enrollment count for a class
     */
    public function getEnrollmentCount($class_id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM enrollments WHERE class_id = ?");
        $stmt->execute([$class_id]);
        return $stmt->fetch()->count;
    }

    /**
     * Get attendance statistics for a class
     */
    public function getClassAttendanceStats($class_id) {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
                COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
                COUNT(*) as total_records
            FROM attendance 
            WHERE class_id = ?
        ");
        $stmt->execute([$class_id]);
        return $stmt->fetch();
    }

    /**
     * Get recent assignments for a class
     */
    public function getRecentAssignments($class_id, $limit = 5) {
        $stmt = $this->db->prepare("
            SELECT * FROM assignments 
            WHERE class_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$class_id, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get recent quizzes for a class
     */
    public function getRecentQuizzes($class_id, $limit = 5) {
        $stmt = $this->db->prepare("
            SELECT * FROM quizzes 
            WHERE class_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$class_id, $limit]);
        return $stmt->fetchAll();
    }
}
