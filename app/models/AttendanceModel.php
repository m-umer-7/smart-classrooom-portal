<?php

class AttendanceModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Mark attendance for a student in a specific class on a specific date
     */
    public function markAttendance($student_id, $class_id, $date, $status, $marked_by) {
        // Check if attendance already exists for this date
        $checkSql = "SELECT id FROM attendance WHERE student_id = ? AND class_id = ? AND date = ?";
        $checkStmt = $this->db->prepare($checkSql);
        $checkStmt->execute([$student_id, $class_id, $date]);
        
        if ($checkStmt->fetch()) {
            // Update existing record
            $sql = "UPDATE attendance SET status = ?, marked_by = ? WHERE student_id = ? AND class_id = ? AND date = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$status, $marked_by, $student_id, $class_id, $date]);
        } else {
            // Insert new record
            $sql = "INSERT INTO attendance (student_id, class_id, date, status, marked_by) VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$student_id, $class_id, $date, $status, $marked_by]);
        }
    }

    /**
     * Bulk mark attendance for multiple students
     */
    public function bulkMarkAttendance($records, $marked_by) {
        $this->db->beginTransaction();
        try {
            foreach ($records as $record) {
                $this->markAttendance(
                    $record['student_id'],
                    $record['class_id'],
                    $record['date'],
                    $record['status'],
                    $marked_by
                );
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Get all students in a class with their attendance status for a specific date
     */
    public function getClassAttendanceForDate($class_id, $date) {
        $sql = "SELECT u.id, u.name, u.email, a.status 
                FROM users u
                INNER JOIN enrollments e ON u.id = e.student_id
                LEFT JOIN attendance a ON u.id = a.student_id AND a.class_id = e.class_id AND a.date = ?
                WHERE e.class_id = ? AND u.role = 'student' AND u.status = 'active'
                ORDER BY u.name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$date, $class_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get attendance statistics for a class
     */
    public function getClassAttendanceStats($class_id, $start_date = null, $end_date = null) {
        $dateFilter = "";
        $params = [$class_id];
        
        if ($start_date && $end_date) {
            $dateFilter = "AND a.date BETWEEN ? AND ?";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $sql = "SELECT 
                COUNT(DISTINCT a.student_id) as total_students,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count
                FROM attendance a
                WHERE a.class_id = ? $dateFilter";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get individual student's attendance percentage for a class
     */
    public function getStudentAttendancePercentage($student_id, $class_id, $start_date = null, $end_date = null) {
        $dateFilter = "";
        $params = [$student_id, $class_id];
        
        if ($start_date && $end_date) {
            $dateFilter = "AND a.date BETWEEN ? AND ?";
            $params[] = $start_date;
            $params[] = $end_date;
        }
        
        $sql = "SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = 'late' THEN 0.5 ELSE 0 END) as late_days
                FROM attendance
                WHERE student_id = ? AND class_id = ? $dateFilter";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total_days'] == 0) {
            return 0;
        }
        
        $effective_present = $result['present_days'] + $result['late_days'];
        return round(($effective_present / $result['total_days']) * 100, 2);
    }

    /**
     * Get student's detailed attendance record
     */
    public function getStudentAttendanceRecord($student_id, $class_id, $limit = 30) {
        $sql = "SELECT a.date, a.status, u.name as marked_by_name
                FROM attendance a
                LEFT JOIN users u ON a.marked_by = u.id
                WHERE a.student_id = ? AND a.class_id = ?
                ORDER BY a.date DESC
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$student_id, $class_id, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get monthly attendance report for a class
     */
    public function getMonthlyReport($class_id, $month, $year) {
        $start_date = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
        $end_date = date('Y-m-t', strtotime($start_date)); // Last day of month
        
        $sql = "SELECT u.id, u.name, u.email,
                COUNT(a.id) as total_days,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_days
                FROM users u
                INNER JOIN enrollments e ON u.id = e.student_id
                LEFT JOIN attendance a ON u.id = a.student_id AND a.class_id = e.class_id AND a.date BETWEEN ? AND ?
                WHERE e.class_id = ? AND u.role = 'student' AND u.status = 'active'
                GROUP BY u.id, u.name, u.email
                ORDER BY u.name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$start_date, $end_date, $class_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Edit attendance record (with logging)
     */
    public function editAttendance($id, $status, $edited_by) {
        $sql = "UPDATE attendance SET status = ?, marked_by = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$status, $edited_by, $id]);
    }

    /**
     * Export attendance data to CSV format
     */
    public function exportToCSV($class_id, $start_date, $end_date) {
        $sql = "SELECT u.name as student_name, u.email, a.date, a.status, u2.name as marked_by
                FROM attendance a
                INNER JOIN users u ON a.student_id = u.id
                INNER JOIN enrollments e ON a.student_id = e.student_id AND a.class_id = e.class_id
                LEFT JOIN users u2 ON a.marked_by = u2.id
                WHERE a.class_id = ? AND a.date BETWEEN ? AND ?
                ORDER BY a.date DESC, u.name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$class_id, $start_date, $end_date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verify if user has permission to modify attendance for a class
     */
    public function canModifyAttendance($user_id, $class_id, $role) {
        if ($role === 'admin') {
            return true;
        }
        
        if ($role === 'teacher') {
            $sql = "SELECT id FROM classes WHERE id = ? AND teacher_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$class_id, $user_id]);
            return $stmt->fetch() !== false;
        }
        
        return false; // Students and others cannot modify
    }
}
