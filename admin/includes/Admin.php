<?php
class Admin {
    private $db;
    private $table = 'admin';

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    // Update the login method to check active status
    public function login($username, $password) {
        $query = "SELECT * FROM {$this->table} WHERE Username = :username AND is_active = 1 LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            if (password_verify($password, $admin['Password'])) {
                $this->updateLastLogin($admin['Id']);
                return $admin;
            }
        }
        return false;
    }

    public function getAdminById($adminId) {
        $query = "SELECT * FROM {$this->table} WHERE Id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $adminId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

   // In Admin.php, update these methods:

public function getLastLogin($adminId) {
    $query = "SELECT last_login FROM {$this->table} WHERE Id = :id LIMIT 1";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':id', $adminId);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['last_login'] ?? null;
}

private function updateLastLogin($adminId) {
    $query = "UPDATE {$this->table} SET last_login = NOW() WHERE Id = :id";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':id', $adminId);
    $stmt->execute();
}

// Also update the login method to update last_login
// public function login($username, $password) {
//     $query = "SELECT * FROM {$this->table} WHERE Username = :username AND is_active = 1 LIMIT 1";
//     $stmt = $this->db->prepare($query);
//     $stmt->bindParam(':username', $username);
//     $stmt->execute();

//     if ($stmt->rowCount() > 0) {
//         $admin = $stmt->fetch(PDO::FETCH_ASSOC);
//         if (password_verify($password, $admin['Password'])) {
//             $this->updateLastLogin($admin['Id']); // This will update last_login
//             return $admin;
//         }
//     }
//     return false;
// }
public function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

    public function getCount($table) {
        $sql = "SELECT COUNT(*) as count FROM $table";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }

    public function isSuperAdmin() {
        return isset($_SESSION['admin_level']) && $_SESSION['admin_level'] == 2;
    }

    public function getAdminLevel() {
        return $_SESSION['admin_level'] ?? 0;
    }

    public function getAllAdmins() {
        $query = "SELECT * FROM admin ORDER BY admin_level DESC, Username ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function usernameExists($username, $excludeId = null) {
        $query = "SELECT COUNT(*) FROM admin WHERE Username = :username";
        if ($excludeId !== null) {
            $query .= " AND Id != :excludeId";
        }
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        if ($excludeId !== null) {
            $stmt->bindParam(':excludeId', $excludeId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }
    
    public function addAdmin($username, $password, $admin_level) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $query = "INSERT INTO admin (Username, Password, admin_level) VALUES (:username, :password, :admin_level)";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':admin_level', $admin_level, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // public function updateAdmin($id, $username, $admin_level, $is_active, $password = null) {
    //     try {
    //         $query = "UPDATE admin SET 
    //                  Username = :username, 
    //                  admin_level = :admin_level, 
    //                  is_active = :is_active" . 
    //                  ($password ? ", Password = :password" : "") . " 
    //                  WHERE Id = :id";
            
    //         $stmt = $this->db->prepare($query);
    //         $stmt->bindParam(':username', $username);
    //         $stmt->bindParam(':admin_level', $admin_level, PDO::PARAM_INT);
    //         $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);
    //         $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            
    //         if ($password) {
    //             $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    //             $stmt->bindParam(':password', $hashedPassword);
    //         }
            
    //         return $stmt->execute();
    //     } catch (PDOException $e) {
    //         error_log("Error updating admin: " . $e->getMessage());
    //         return false;
    //     }
    // }
public function updateAdmin($id, $username, $admin_level, $is_active, $password = null) {
    try {
        // Start transaction
        $this->db->beginTransaction();
        
        $query = "UPDATE admin SET 
                 Username = :username, 
                 admin_level = :admin_level, 
                 is_active = :is_active" . 
                 ($password ? ", Password = :password" : "") . " 
                 WHERE Id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->bindParam(':admin_level', $admin_level, PDO::PARAM_INT);
        $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        
        if ($password) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
        }
        
        $result = $stmt->execute();
        
        // Verify exactly 1 row was affected
        if ($stmt->rowCount() !== 1) {
            $this->db->rollBack();
            error_log("Update affected " . $stmt->rowCount() . " rows, expected 1");
            return false;
        }
        
        $this->db->commit();
        return true;
    } catch (PDOException $e) {
        $this->db->rollBack();
        error_log("Error updating admin: " . $e->getMessage());
        return false;
    }
}
    public function countAdminsByLevel($level) {
        $query = "SELECT COUNT(*) FROM admin WHERE admin_level = :level";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':level', $level, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    public function getRecentActivities($limit = 5) {
        $stmt = $this->db->prepare("SELECT * FROM admin_activity_log ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStaffByDepartment() {
        $stmt = $this->db->prepare("SELECT Department, COUNT(*) as count FROM staff GROUP BY Department");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPayslipStatus() {
        $stmt = $this->db->prepare("SELECT status, COUNT(*) as count FROM payslips GROUP BY status");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activateAdmin($adminId) {
        $query = "UPDATE admin SET is_active = 1 WHERE Id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $adminId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function deactivateAdmin($adminId) {
        // Prevent deactivating the last active superadmin
        $admin = $this->getAdminById($adminId);
        if ($admin['admin_level'] == 2) {
            $activeSuperadmins = $this->countActiveAdminsByLevel(2);
            if ($activeSuperadmins <= 1) {
                throw new Exception('Cannot deactivate the last active superadmin');
            }
        }
        
        $query = "UPDATE admin SET is_active = 0 WHERE Id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $adminId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function countActiveAdminsByLevel($level) {
        $query = "SELECT COUNT(*) FROM admin WHERE admin_level = :level AND is_active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':level', $level, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    public function deleteAdmin($adminId) {
        try {
            // Prevent deleting the last superadmin
            $admin = $this->getAdminById($adminId);
            if ($admin['admin_level'] == 2) {
                $superadminCount = $this->countAdminsByLevel(2);
                if ($superadminCount <= 1) {
                    throw new Exception('Cannot delete the last superadmin');
                }
            }

            // Prevent deleting yourself
            if ($adminId == ($_SESSION['admin_id'] ?? 0)) {
                throw new Exception('You cannot delete your own account');
            }

            $query = "DELETE FROM admin WHERE Id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $adminId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error deleting admin: " . $e->getMessage());
            return false;
        }
    }
    
    // In your Admin class
public function getPayslipEmailStats($period = 'daily') {
    $dateCondition = '';
    switch ($period) {
        case 'daily':
            $dateCondition = "DATE(sent_at) = CURDATE()";
            break;
        case 'weekly':
            $dateCondition = "YEARWEEK(sent_at, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'monthly':
            $dateCondition = "YEAR(sent_at) = YEAR(CURDATE()) AND MONTH(sent_at) = MONTH(CURDATE())";
            break;
        default:
            $dateCondition = "DATE(sent_at) = CURDATE()";
    }
    
    $sql = "SELECT 
                COUNT(*) as total_attempts,
                SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
                ROUND(SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) / COUNT(*) * 100, 2) as success_rate
            FROM payslip_email_log
            WHERE $dateCondition";
    
    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

public function getRecentFailedSends($limit = 5) {
    $sql = "SELECT 
                pel.*, 
                s.FullName,
                up.Month,
                up.Year
            FROM payslip_email_log pel
            LEFT JOIN staff s ON pel.staff_id = s.Id
            LEFT JOIN upload_payslip up ON pel.payslip_id = up.Id
            WHERE pel.status = 'failed'
            ORDER BY pel.sent_at DESC
            LIMIT :limit";
    
    $stmt = $this->db->prepare($sql);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
public function getPayslipTrendData($days = 30) {
    $sql = "SELECT 
                DATE(sent_at) as date,
                COUNT(*) as total_sent,
                SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count
            FROM payslip_email_log
            WHERE sent_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(sent_at)
            ORDER BY date";
    
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$days]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// public function getRecentPayslipEmails($limit = 10) {
//     $limit = (int)$limit; // Ensure it's an integer to prevent injection
//     $sql = "SELECT pel.*, s.FullName, up.Month, up.Year 
//             FROM payslip_email_log pel
//             JOIN staff s ON pel.staff_id = s.Id
//             JOIN upload_payslip up ON pel.payslip_id = up.Id
//             ORDER BY pel.sent_at DESC
//             LIMIT $limit"; // Directly insert integer
    
//     $stmt = $this->db->prepare($sql);
//     $stmt->execute();
//     return $stmt->fetchAll(PDO::FETCH_ASSOC);
// }

// Add to your Admin class

// Add these methods to your Admin class
public function getAdminsPaginated($conditions = [], $params = [], $limit = 10, $offset = 0) {
    $where_clause = '';
    if (!empty($conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $conditions);
    }
    
    $query = "SELECT * FROM admin $where_clause ORDER BY admin_level DESC, Username ASC LIMIT :limit OFFSET :offset";
    $stmt = $this->db->prepare($query);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    
    // Bind additional parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// public function countAdmins($conditions = [], $params = []) {
//     $where_clause = '';
//     if (!empty($conditions)) {
//         $where_clause = 'WHERE ' . implode(' AND ', $conditions);
//     }
    
//     $query = "SELECT COUNT(*) as total FROM admin $where_clause";
//     $stmt = $this->db->prepare($query);
    
//     foreach ($params as $key => $value) {
//         $stmt->bindValue($key, $value);
//     }
    
//     $stmt->execute();
//     $result = $stmt->fetch(PDO::FETCH_ASSOC);
//     return $result['total'];
// }

public function getAdminTheme($adminId) {
    $stmt = $this->db->prepare("SELECT theme_preference FROM admin WHERE id = ?");
    $stmt->execute([$adminId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['theme_preference'] ?? 'light';
}

public function countAdmins($conditions = [], $params = []) {
    $where_clause = '';
    if (!empty($conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $conditions);
    }
    
    $query = "SELECT COUNT(*) as total FROM admin $where_clause";
    $stmt = $this->db->prepare($query);
    
    // Bind additional parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'] ?? 0;
}

// Add this method to your Admin.php class
public function getDb() {
    return $this->db;
}


public function getRecentPayslipEmails($limit = 10) {
    try {
        $sql = "SELECT 
                    pel.*, 
                    s.FullName,
                    s.Email as staff_email,
                    up.Month as payslip_month,
                    up.Year as payslip_year
                FROM payslip_email_log pel
                LEFT JOIN staff s ON pel.staff_id = s.Id
                LEFT JOIN upload_payslip up ON pel.payslip_id = up.Id
                ORDER BY pel.sent_at DESC
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Error in getRecentPayslipEmails: " . $e->getMessage());
        return [];
    }
}
}
?>