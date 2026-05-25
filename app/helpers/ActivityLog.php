<?php
/**
 * Activity Logging Helper
 * Smart Classroom Portal
 */

class ActivityLog {
    /**
     * Log user activity
     */
    public static function log($userId, $action, $description = null, $tableAffected = null, $recordId = null) {
        $db = Database::getInstance()->getConnection();
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $stmt = $db->prepare("
            INSERT INTO activity_logs (user_id, action, description, table_affected, record_id, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        try {
            $stmt->execute([
                $userId,
                $action,
                $description,
                $tableAffected,
                $recordId,
                $ipAddress,
                $userAgent
            ]);
            return true;
        } catch (PDOException $e) {
            error_log("Activity logging failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user activity logs
     */
    public static function getUserLogs($userId, $limit = 50, $offset = 0) {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("
            SELECT * FROM activity_logs 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get all activity logs (admin only)
     */
    public static function getAllLogs($limit = 100, $offset = 0, $filters = []) {
        $db = Database::getInstance()->getConnection();
        
        $where = [];
        $params = [];
        
        if (!empty($filters['action'])) {
            $where[] = "action = ?";
            $params[] = $filters['action'];
        }
        
        if (!empty($filters['user_id'])) {
            $where[] = "user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        if (!empty($filters['date_from'])) {
            $where[] = "created_at >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $where[] = "created_at <= ?";
            $params[] = $filters['date_to'];
        }
        
        $sql = "SELECT al.*, u.name as user_name, u.email as user_email 
                FROM activity_logs al 
                LEFT JOIN users u ON al.user_id = u.id";
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get activity count
     */
    public static function getCount($filters = []) {
        $db = Database::getInstance()->getConnection();
        
        $where = [];
        $params = [];
        
        if (!empty($filters['action'])) {
            $where[] = "action = ?";
            $params[] = $filters['action'];
        }
        
        if (!empty($filters['user_id'])) {
            $where[] = "user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        $sql = "SELECT COUNT(*) FROM activity_logs";
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
    
    /**
     * Clear old logs
     */
    public static function clearOldLogs($days = 90) {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        $stmt->execute([$days]);
        
        return $stmt->rowCount();
    }
}
