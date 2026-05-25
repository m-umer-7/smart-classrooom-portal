<?php

require_once __DIR__ . '/../helpers/Database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get user by ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get dashboard statistics based on role
     */
    public function getDashboardStats($role) {
        $stats = [];
        
        try {
            if ($role === 'admin') {
                // Total Users
                $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
                $stats['total_users'] = $stmt->fetch()->count;
                
                // Total Teachers
                $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher' AND status = 'active'");
                $stats['total_teachers'] = $stmt->fetch()->count;
                
                // Total Students
                $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND status = 'active'");
                $stats['total_students'] = $stmt->fetch()->count;
                
                // Total Classes
                $stmt = $this->db->query("SELECT COUNT(*) as count FROM classes");
                $stats['total_classes'] = $stmt->fetch()->count;
                
                // Recent Activity
                $stmt = $this->db->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10");
                $stats['recent_activity'] = $stmt->fetchAll();
                
                // Department Count
                $stmt = $this->db->query("SELECT COUNT(*) as count FROM departments");
                $stats['total_departments'] = $stmt->fetch()->count;
                
            } elseif ($role === 'teacher') {
                $teacher_id = $_SESSION['user_id'];
                
                // My Classes Count
                $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM classes WHERE teacher_id = ?");
                $stmt->execute([$teacher_id]);
                $stats['my_classes'] = $stmt->fetch()->count;
                
                // Total Students in my classes
                $stmt = $this->db->prepare("
                    SELECT COUNT(DISTINCT e.student_id) as count 
                    FROM enrollments e 
                    JOIN classes c ON e.class_id = c.id 
                    WHERE c.teacher_id = ?
                ");
                $stmt->execute([$teacher_id]);
                $stats['total_students'] = $stmt->fetch()->count;
                
                // Pending Assignments to Grade
                $stmt = $this->db->prepare("
                    SELECT COUNT(*) as count 
                    FROM submissions s 
                    JOIN assignments a ON s.assignment_id = a.id 
                    JOIN classes c ON a.class_id = c.id 
                    WHERE c.teacher_id = ? AND (s.marks IS NULL OR s.marks = '')
                ");
                $stmt->execute([$teacher_id]);
                $stats['pending_grading'] = $stmt->fetch()->count;
                
                // Upcoming Quizzes
                $stmt = $this->db->prepare("
                    SELECT COUNT(*) as count 
                    FROM quizzes q 
                    JOIN classes c ON q.class_id = c.id 
                    WHERE c.teacher_id = ? AND q.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                ");
                $stmt->execute([$teacher_id]);
                $stats['recent_quizzes'] = $stmt->fetch()->count;
                
            } elseif ($role === 'student') {
                $student_id = $_SESSION['user_id'];
                
                // My Classes Count
                $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ?");
                $stmt->execute([$student_id]);
                $stats['my_classes'] = $stmt->fetch()->count;
                
                // Overall Attendance Percentage
                $stmt = $this->db->prepare("
                    SELECT 
                        COUNT(CASE WHEN status = 'present' THEN 1 END) * 100.0 / COUNT(*) as percentage
                    FROM attendance 
                    WHERE student_id = ?
                ");
                $stmt->execute([$student_id]);
                $result = $stmt->fetch();
                $stats['attendance_percentage'] = $result ? round($result->percentage, 1) : 0;
                
                // Pending Assignments
                $stmt = $this->db->prepare("
                    SELECT COUNT(*) as count 
                    FROM assignments a 
                    JOIN enrollments e ON a.class_id = e.class_id 
                    LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = ?
                    WHERE e.student_id = ? AND s.id IS NULL AND a.deadline > NOW()
                ");
                $stmt->execute([$student_id, $student_id]);
                $stats['pending_assignments'] = $stmt->fetch()->count;
                
                // Average GPA (Placeholder until Exam module)
                $stats['gpa'] = 3.8;
                
                // Upcoming Deadlines
                $stmt = $this->db->prepare("
                    SELECT a.title, a.deadline, c.class_name 
                    FROM assignments a 
                    JOIN enrollments e ON a.class_id = e.class_id 
                    JOIN classes c ON a.class_id = c.id
                    LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = ?
                    WHERE e.student_id = ? AND s.id IS NULL AND a.deadline > NOW()
                    ORDER BY a.deadline ASC LIMIT 5
                ");
                $stmt->execute([$student_id, $student_id]);
                $stats['upcoming_deadlines'] = $stmt->fetchAll();
            }
            
            return $stats;
            
        } catch (PDOException $e) {
            error_log("Dashboard Stats Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent notifications for a user
     */
    public function getNotifications($limit = 5) {
        if (!isset($_SESSION['user_id'])) {
            return [];
        }
        
        $user_id = $_SESSION['user_id'];
        try {
            $stmt = $this->db->prepare("SELECT * FROM notifications WHERE user_id = ? OR user_id IS NULL ORDER BY created_at DESC LIMIT ?");
            $stmt->execute([$user_id, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($data) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET name = ?, profile_image = ? WHERE id = ?");
            return $stmt->execute([$data['name'], $data['profile_image'] ?? null, $_SESSION['user_id']]);
        } catch (PDOException $e) {
            error_log("Profile Update Error: " . $e->getMessage());
            return false;
        }
    }
}
