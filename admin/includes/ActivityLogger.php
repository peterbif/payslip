<?php
class ActivityLogger {
    private $db;
    private $config;
    private $batchQueue = [];
    
    public function __construct() {
        $this->db = (new Database())->connect();
        $this->config = [
            'log_retention_days' => 90,
            'enable_batch' => true,
            'batch_size' => 50,
            'enable_ip_geolocation' => false
        ];
    }
    
    /**
     * Enhanced log activity with backward compatibility
     */
    public function logActivity($adminId, $username, $adminLevel, $activityType, $activityDetails = null, $options = []) {
        // Handle batch logging
        if ($this->config['enable_batch'] && empty($options['immediate'])) {
            return $this->addToBatch($adminId, $username, $adminLevel, $activityType, $activityDetails, $options);
        }
        
        $ipAddress = $this->getClientIp();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $requestUri = $_SERVER['REQUEST_URI'] ?? 'unknown';
        
        // Check if enhanced columns exist
        $hasEnhancedColumns = $this->checkEnhancedColumns();
        
        if ($hasEnhancedColumns) {
            $query = "INSERT INTO admin_activity_log 
                      (admin_id, username, admin_level, activity_type, activity_details, 
                       ip_address, user_agent, request_uri, severity, module, affected_id) 
                      VALUES (:admin_id, :username, :admin_level, :activity_type, :activity_details, 
                              :ip_address, :user_agent, :request_uri, :severity, :module, :affected_id)";
        } else {
            // Fallback to original schema
            $query = "INSERT INTO admin_activity_log 
                      (admin_id, username, admin_level, activity_type, activity_details, 
                       ip_address, user_agent) 
                      VALUES (:admin_id, :username, :admin_level, :activity_type, :activity_details, 
                              :ip_address, :user_agent)";
        }
        
        $stmt = $this->db->prepare($query);
        
        // Bind common parameters
        $stmt->bindParam(':admin_id', $adminId, PDO::PARAM_INT);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':admin_level', $adminLevel, PDO::PARAM_INT);
        $stmt->bindParam(':activity_type', $activityType);
        $stmt->bindParam(':activity_details', $activityDetails);
        $stmt->bindParam(':ip_address', $ipAddress);
        $stmt->bindParam(':user_agent', $userAgent);
        
        // Bind enhanced parameters if available
        if ($hasEnhancedColumns) {
            $severity = $options['severity'] ?? 'info';
            $module = $options['module'] ?? null;
            $affectedId = $options['affected_id'] ?? null;
            
            $stmt->bindParam(':request_uri', $requestUri);
            $stmt->bindParam(':severity', $severity);
            $stmt->bindParam(':module', $module);
            $stmt->bindParam(':affected_id', $affectedId, PDO::PARAM_INT);
        }
        
        $result = $stmt->execute();
        
        // Log duration if requested
        if ($result && isset($options['log_duration']) && $options['log_duration'] && $hasEnhancedColumns) {
            $duration = $options['duration'] ?? 0;
            $this->updateLogDuration($this->db->lastInsertId(), $duration);
        }
        
        return $result;
    }
    
    /**
     * Operation logging with timing
     */
    public function logOperation($adminId, $username, $adminLevel, $operationType, $details = [], $options = []) {
        $startTime = microtime(true);
        
        $logData = [
            'operation' => $operationType,
            'details' => $details,
            'timestamp' => date('Y-m-d H:i:s'),
            'session_id' => session_id() ?? 'none'
        ];
        
        $result = $this->logActivity(
            $adminId,
            $username,
            $adminLevel,
            'operation',
            json_encode($logData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            $options
        );
        
        // Calculate and store duration
        if ($result && ($options['log_duration'] ?? false)) {
            $duration = round((microtime(true) - $startTime) * 1000);
            $logId = $this->db->lastInsertId();
            
            // Update duration if column exists
            if ($this->checkColumnExists('duration_ms')) {
                $this->updateLogDuration($logId, $duration);
            }
        }
        
        return $result;
    }
    
    /**
     * Staff operation logging (backward compatible)
     */
    public function logStaffOperation($adminId, $username, $adminLevel, $operation, $details) {
        $defaultDetails = [
            'staff_id' => 'N/A',
            'changes' => [],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $details = array_merge($defaultDetails, $details);
        
        return $this->logOperation(
            $adminId,
            $username,
            $adminLevel,
            $operation,
            $details,
            [
                'module' => 'staff_management',
                'affected_id' => $details['staff_id'] ?? null,
                'log_duration' => true
            ]
        );
    }
    
    /**
     * Batch logging for performance
     */
    private function addToBatch($adminId, $username, $adminLevel, $activityType, $activityDetails, $options) {
        $this->batchQueue[] = [
            'admin_id' => $adminId,
            'username' => $username,
            'admin_level' => $adminLevel,
            'activity_type' => $activityType,
            'activity_details' => $activityDetails,
            'options' => $options
        ];
        
        if (count($this->batchQueue) >= $this->config['batch_size']) {
            return $this->flushBatch();
        }
        
        return true;
    }
    
    private function flushBatch() {
        if (empty($this->batchQueue)) return true;
        
        $hasEnhancedColumns = $this->checkEnhancedColumns();
        
        if ($hasEnhancedColumns) {
            $columns = ['admin_id', 'username', 'admin_level', 'activity_type', 'activity_details', 
                       'ip_address', 'user_agent', 'request_uri', 'severity', 'module', 'affected_id'];
        } else {
            $columns = ['admin_id', 'username', 'admin_level', 'activity_type', 'activity_details', 
                       'ip_address', 'user_agent'];
        }
        
        $placeholders = [];
        $values = [];
        $defaultIp = $this->getClientIp();
        $defaultUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $defaultRequestUri = $_SERVER['REQUEST_URI'] ?? 'unknown';
        
        foreach ($this->batchQueue as $log) {
            $placeholders[] = '(' . implode(',', array_fill(0, count($columns), '?')) . ')';
            
            $values[] = $log['admin_id'];
            $values[] = $log['username'];
            $values[] = $log['admin_level'];
            $values[] = $log['activity_type'];
            $values[] = $log['activity_details'];
            $values[] = $defaultIp;
            $values[] = $defaultUserAgent;
            
            if ($hasEnhancedColumns) {
                $options = $log['options'];
                $values[] = $defaultRequestUri;
                $values[] = $options['severity'] ?? 'info';
                $values[] = $options['module'] ?? null;
                $values[] = $options['affected_id'] ?? null;
            }
        }
        
        $sql = "INSERT INTO admin_activity_log (" . implode(',', $columns) . ") VALUES " . implode(',', $placeholders);
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($values);
        
        if ($result) {
            $this->batchQueue = [];
        }
        
        return $result;
    }
    
    /**
     * Get logs with advanced filtering
     */
    public function getActivityLogs($limit = 20, $offset = 0, $filters = []) {
        $query = "SELECT * FROM admin_activity_log WHERE 1=1";
        $params = [];
        
        // Apply filters
        if (!empty($filters['search_admin'])) {
            $query .= " AND (username LIKE :search OR admin_id = :admin_id)";
            $params[':search'] = "%{$filters['search_admin']}%";
            $params[':admin_id'] = $filters['search_admin'];
        }
        
        if (!empty($filters['activity_type'])) {
            $query .= " AND activity_type = :activity_type";
            $params[':activity_type'] = $filters['activity_type'];
        }
        
        if (!empty($filters['date_from'])) {
            $query .= " AND DATE(created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $query .= " AND DATE(created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        
        if (!empty($filters['ip_address'])) {
            $query .= " AND ip_address LIKE :ip_address";
            $params[':ip_address'] = "%{$filters['ip_address']}%";
        }
        
        // Enhanced filters (only if columns exist)
        if ($this->checkColumnExists('severity') && !empty($filters['severity'])) {
            $query .= " AND severity = :severity";
            $params[':severity'] = $filters['severity'];
        }
        
        if ($this->checkColumnExists('module') && !empty($filters['module'])) {
            $query .= " AND module = :module";
            $params[':module'] = $filters['module'];
        }
        
        $query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        $stmt = $this->db->prepare($query);
        
        foreach ($params as $key => $value) {
            if (in_array($key, [':limit', ':offset'])) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get statistics
     */
    public function getStatistics($days = 30) {
        $hasEnhancedColumns = $this->checkEnhancedColumns();
        
        if ($hasEnhancedColumns) {
            $query = "SELECT 
                        COUNT(*) as total_actions,
                        COUNT(DISTINCT admin_id) as unique_admins,
                        COUNT(CASE WHEN activity_type = 'login' THEN 1 END) as logins,
                        COUNT(CASE WHEN activity_type = 'logout' THEN 1 END) as logouts,
                        COUNT(CASE WHEN activity_type = 'operation' THEN 1 END) as operations,
                        MIN(created_at) as first_activity,
                        MAX(created_at) as last_activity,
                        AVG(duration_ms) as avg_duration
                      FROM admin_activity_log 
                      WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)";
        } else {
            $query = "SELECT 
                        COUNT(*) as total_actions,
                        COUNT(DISTINCT admin_id) as unique_admins,
                        COUNT(CASE WHEN activity_type = 'login' THEN 1 END) as logins,
                        COUNT(CASE WHEN activity_type = 'logout' THEN 1 END) as logouts,
                        COUNT(CASE WHEN activity_type = 'operation' THEN 1 END) as operations,
                        MIN(created_at) as first_activity,
                        MAX(created_at) as last_activity
                      FROM admin_activity_log 
                      WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)";
        }
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get modules list (if enhanced columns exist)
     */
    public function getModules() {
        if (!$this->checkColumnExists('module')) {
            return [];
        }
        
        $query = "SELECT DISTINCT module FROM admin_activity_log 
                  WHERE module IS NOT NULL AND module != '' 
                  ORDER BY module";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Get top active admins
     */
    public function getTopAdmins($limit = 10, $days = 30) {
        $query = "SELECT 
                    admin_id,
                    username,
                    admin_level,
                    COUNT(*) as activity_count,
                    MAX(created_at) as last_activity
                  FROM admin_activity_log 
                  WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                  GROUP BY admin_id, username, admin_level
                  ORDER BY activity_count DESC
                  LIMIT :limit";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Cleanup old logs
     */
    public function cleanupOldLogs($days = 90) {
        $query = "DELETE FROM admin_activity_log 
                  WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    /**
     * Count logs with filters
     */
    public function countActivityLogs($filters = []) {
        $query = "SELECT COUNT(*) as total FROM admin_activity_log WHERE 1=1";
        $params = [];
        
        if (!empty($filters['search_admin'])) {
            $query .= " AND (username LIKE :search OR admin_id = :admin_id)";
            $params[':search'] = "%{$filters['search_admin']}%";
            $params[':admin_id'] = $filters['search_admin'];
        }
        
        if (!empty($filters['activity_type'])) {
            $query .= " AND activity_type = :activity_type";
            $params[':activity_type'] = $filters['activity_type'];
        }
        
        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
    /**
     * Helper methods
     */
    private function getClientIp() {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
        
        return $ip;
    }
    
    private function checkEnhancedColumns() {
        static $hasColumns = null;
        
        if ($hasColumns === null) {
            try {
                $stmt = $this->db->query("SHOW COLUMNS FROM admin_activity_log LIKE 'severity'");
                $hasColumns = $stmt->rowCount() > 0;
            } catch (Exception $e) {
                $hasColumns = false;
            }
        }
        
        return $hasColumns;
    }
    
    private function checkColumnExists($columnName) {
        try {
            $stmt = $this->db->prepare("SHOW COLUMNS FROM admin_activity_log LIKE ?");
            $stmt->execute([$columnName]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function updateLogDuration($logId, $duration) {
        if (!$this->checkColumnExists('duration_ms')) {
            return false;
        }
        
        $query = "UPDATE admin_activity_log SET duration_ms = :duration WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':duration', $duration, PDO::PARAM_INT);
        $stmt->bindValue(':id', $logId, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    /**
     * Export to CSV
     */
    public function exportToCSV($filters = []) {
        $logs = $this->getActivityLogs(10000, 0, $filters);
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="activity_logs_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Write headers
        $headers = ['ID', 'Admin ID', 'Username', 'Admin Level', 'Activity Type', 
                   'Details', 'IP Address', 'User Agent', 'Timestamp'];
        
        if ($this->checkEnhancedColumns()) {
            $headers = array_merge($headers, ['Severity', 'Module', 'Affected ID', 'Request URI']);
        }
        
        fputcsv($output, $headers);
        
        // Write data
        foreach ($logs as $log) {
            $row = [
                $log['id'],
                $log['admin_id'],
                $log['username'],
                $log['admin_level'] == 2 ? 'Superadmin' : 'Admin',
                $log['activity_type'],
                $log['activity_details'],
                $log['ip_address'],
                $log['user_agent'],
                $log['created_at']
            ];
            
            if ($this->checkEnhancedColumns()) {
                $row = array_merge($row, [
                    $log['severity'] ?? '',
                    $log['module'] ?? '',
                    $log['affected_id'] ?? '',
                    $log['request_uri'] ?? ''
                ]);
            }
            
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Get activity summary by date
     */
    public function getActivityByDate($days = 7) {
        $query = "SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as count,
                    COUNT(CASE WHEN activity_type = 'login' THEN 1 END) as logins,
                    COUNT(CASE WHEN activity_type = 'logout' THEN 1 END) as logouts
                  FROM admin_activity_log 
                  WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                  GROUP BY DATE(created_at)
                  ORDER BY date";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Destructor - flush any remaining batch logs
     */
    public function __destruct() {
        if (!empty($this->batchQueue)) {
            $this->flushBatch();
        }
    }
}
?>