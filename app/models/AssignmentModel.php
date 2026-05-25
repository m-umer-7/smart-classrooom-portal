<?php

class AssignmentModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new assignment
     */
    public function createAssignment($data) {
        $sql = "INSERT INTO assignments (class_id, title, description, deadline, attachment, instructions, max_marks, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['class_id'],
            $data['title'],
            $data['description'],
            $data['deadline'],
            $data['attachment'] ?? null,
            $data['instructions'] ?? null,
            $data['max_marks'] ?? 100,
            $data['created_by']
        ]);
    }

    /**
     * Get assignment by ID with class ownership verification
     */
    public function getAssignment($id) {
        $sql = "SELECT a.*, c.class_name, c.teacher_id, u.name as teacher_name 
                FROM assignments a
                INNER JOIN classes c ON a.class_id = c.id
                LEFT JOIN users u ON c.teacher_id = u.id
                WHERE a.id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get all assignments for a class
     */
    public function getClassAssignments($class_id, $include_submissions = false) {
        if ($include_submissions) {
            $sql = "SELECT a.*, 
                    COUNT(s.id) as submission_count,
                    SUM(CASE WHEN s.marks IS NOT NULL THEN 1 ELSE 0 END) as graded_count
                    FROM assignments a
                    LEFT JOIN submissions s ON a.id = s.assignment_id
                    WHERE a.class_id = ?
                    GROUP BY a.id
                    ORDER BY a.deadline ASC";
        } else {
            $sql = "SELECT * FROM assignments WHERE class_id = ? ORDER BY deadline ASC";
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$class_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check if assignment is still accepting submissions
     */
    public function isSubmissionOpen($assignment_id) {
        $sql = "SELECT deadline, allow_late FROM assignments WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$assignment_id]);
        $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$assignment) {
            return false;
        }
        
        $now = new DateTime();
        $deadline = new DateTime($assignment['deadline']);
        
        if ($now <= $deadline) {
            return true;
        }
        
        // Allow late submission if enabled and within grace period (24 hours)
        if ($assignment['allow_late']) {
            $grace_period = clone $deadline;
            $grace_period->modify('+24 hours');
            return $now <= $grace_period;
        }
        
        return false;
    }

    /**
     * Submit assignment
     */
    public function submitAssignment($assignment_id, $student_id, $file_path, $comments = null) {
        // Check if already submitted
        $checkSql = "SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?";
        $checkStmt = $this->db->prepare($checkSql);
        $checkStmt->execute([$assignment_id, $student_id]);
        
        if ($checkStmt->fetch()) {
            // Update existing submission
            $sql = "UPDATE submissions SET file = ?, comments = ?, submitted_at = NOW(), resubmitted = 1 
                    WHERE assignment_id = ? AND student_id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$file_path, $comments, $assignment_id, $student_id]);
        } else {
            // New submission
            $sql = "INSERT INTO submissions (assignment_id, student_id, file, comments, submitted_at) 
                    VALUES (?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$assignment_id, $student_id, $file_path, $comments]);
        }
    }

    /**
     * Get student's submission for an assignment
     */
    public function getStudentSubmission($assignment_id, $student_id) {
        $sql = "SELECT s.*, a.title, a.deadline 
                FROM submissions s
                INNER JOIN assignments a ON s.assignment_id = a.id
                WHERE s.assignment_id = ? AND s.student_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$assignment_id, $student_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Grade a submission
     */
    public function gradeSubmission($submission_id, $marks, $feedback, $graded_by) {
        $sql = "UPDATE submissions SET marks = ?, feedback = ?, graded_by = ?, graded_at = NOW() 
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$marks, $feedback, $graded_by, $submission_id]);
    }

    /**
     * Get all submissions for an assignment
     */
    public function getAssignmentSubmissions($assignment_id) {
        $sql = "SELECT s.*, u.name as student_name, u.email, 
                CASE WHEN s.submitted_at > a.deadline THEN 1 ELSE 0 END as is_late
                FROM submissions s
                INNER JOIN users u ON s.student_id = u.id
                INNER JOIN assignments a ON s.assignment_id = a.id
                WHERE s.assignment_id = ?
                ORDER BY s.submitted_at ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$assignment_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verify teacher owns the assignment's class
     */
    public function canModifyAssignment($teacher_id, $assignment_id) {
        $sql = "SELECT a.id FROM assignments a
                INNER JOIN classes c ON a.class_id = c.id
                WHERE a.id = ? AND c.teacher_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$assignment_id, $teacher_id]);
        return $stmt->fetch() !== false;
    }

    /**
     * Delete assignment (only if no submissions or admin)
     */
    public function deleteAssignment($assignment_id, $is_admin = false) {
        if (!$is_admin) {
            // Check for submissions
            $checkSql = "SELECT COUNT(*) as count FROM submissions WHERE assignment_id = ?";
            $checkStmt = $this->db->prepare($checkSql);
            $checkStmt->execute([$assignment_id]);
            $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                return false; // Cannot delete with submissions
            }
        }
        
        $sql = "DELETE FROM assignments WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$assignment_id]);
    }

    /**
     * Get pending grading count for a teacher
     */
    public function getPendingGradingCount($teacher_id) {
        $sql = "SELECT COUNT(*) as count 
                FROM submissions s
                INNER JOIN assignments a ON s.assignment_id = a.id
                INNER JOIN classes c ON a.class_id = c.id
                WHERE c.teacher_id = ? AND s.marks IS NULL";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$teacher_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }
}
