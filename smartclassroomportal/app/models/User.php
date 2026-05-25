<?php
/**
 * User Model
 * Smart Classroom Portal
 */

class User {
    private $db;
    private $table = 'users';
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Find user by ID
     */
    public function find($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Find user by email
     */
    public function findByEmail($email) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
    
    /**
     * Find user by remember token
     */
    public function findByRememberToken($token) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE remember_token = ?");
        $stmt->execute([$token]);
        return $stmt->fetch();
    }
    
    /**
     * Get all users with pagination
     */
    public function getAll($page = 1, $perPage = 10, $filters = []) {
        $offset = ($page - 1) * $perPage;
        
        $where = [];
        $params = [];
        
        if (!empty($filters['role'])) {
            $where[] = "role = ?";
            $params[] = $filters['role'];
        }
        
        if (!empty($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $where[] = "(name LIKE ? OR email LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }
        
        $sql = "SELECT * FROM {$this->table}";
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get user count
     */
    public function getCount($filters = []) {
        $where = [];
        $params = [];
        
        if (!empty($filters['role'])) {
            $where[] = "role = ?";
            $params[] = $filters['role'];
        }
        
        if (!empty($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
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
     * Create new user
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (name, email, password, role, phone, status, email_verified, verification_token) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        
        $verificationToken = bin2hex(random_bytes(32));
        
        return $stmt->execute([
            $data['name'],
            $data['email'],
            $data['password'],
            $data['role'] ?? 'student',
            $data['phone'] ?? null,
            $data['status'] ?? 'active',
            $data['email_verified'] ?? 0,
            $verificationToken
        ]);
    }
    
    /**
     * Update user
     */
    public function update($id, $data) {
        $fields = [];
        $values = [];
        
        $allowedFields = ['name', 'email', 'phone', 'profile_image', 'status', 'role'];
        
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
     * Update password
     */
    public function updatePassword($id, $password) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET password = ? WHERE id = ?");
        return $stmt->execute([$password, $id]);
    }
    
    /**
     * Set reset token
     */
    public function setResetToken($email, $token, $expiry) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET reset_token = ?, reset_token_expiry = ? WHERE email = ?");
        return $stmt->execute([$token, $expiry, $email]);
    }
    
    /**
     * Reset password with token
     */
    public function resetPassword($token, $password) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE reset_token = ? AND reset_token_expiry > NOW()");
        return $stmt->execute([$password, $token]);
    }
    
    /**
     * Verify email
     */
    public function verifyEmail($token) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET email_verified = 1, verification_token = NULL WHERE verification_token = ?");
        return $stmt->execute([$token]);
    }
    
    /**
     * Delete user
     */
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Suspend user
     */
    public function suspend($id) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET status = 'suspended' WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Activate user
     */
    public function activate($id) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET status = 'active' WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Get teachers
     */
    public function getTeachers() {
        $stmt = $this->db->prepare("SELECT id, name, email, profile_image FROM {$this->table} WHERE role = 'teacher' AND status = 'active' ORDER BY name ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get students
     */
    public function getStudents() {
        $stmt = $this->db->prepare("SELECT id, name, email, profile_image FROM {$this->table} WHERE role = 'student' AND status = 'active' ORDER BY name ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get dashboard stats for user
     */
    public function getDashboardStats($userId, $role) {
        $stats = [];
        
        switch ($role) {
            case 'admin':
                $stats['total_users'] = $this->getCount();
                $stats['total_teachers'] = $this->getCount(['role' => 'teacher']);
                $stats['total_students'] = $this->getCount(['role' => 'student']);
                $stats['active_users'] = $this->getCount(['status' => 'active']);
                break;
                
            case 'teacher':
                // Get classes count
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM classes WHERE teacher_id = ?");
                $stmt->execute([$userId]);
                $stats['total_classes'] = $stmt->fetchColumn();
                
                // Get total students
                $stmt = $this->db->prepare("
                    SELECT COUNT(DISTINCT e.student_id) 
                    FROM enrollments e
                    JOIN classes c ON e.class_id = c.id
                    WHERE c.teacher_id = ?
                ");
                $stmt->execute([$userId]);
                $stats['total_students'] = $stmt->fetchColumn();
                break;
                
            case 'student':
                // Get enrolled classes
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND status = 'enrolled'");
                $stmt->execute([$userId]);
                $stats['total_classes'] = $stmt->fetchColumn();
                
                // Get attendance percentage
                $stmt = $this->db->prepare("
                    SELECT ROUND((SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2)
                    FROM attendance WHERE student_id = ?
                ");
                $stmt->execute([$userId]);
                $stats['attendance_percentage'] = $stmt->fetchColumn() ?? 0;
                break;
        }
        
        return $stats;
    }
}
