<?php
class Admin {
    private $db;
    private $table = 'admin';

    public function __construct() {
        $this->db = (new Database())->connect();
    }

   // In your Admin class, modify the login method:
public function login($username, $password) {
    try {
        $query = "SELECT * FROM {$this->table} WHERE Username = :username LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verify password
            if (password_verify($password, $admin['Password'])) {
                $this->updateLastLogin($admin['Id']);
                return $admin;
            }
        }
        return false;
    } catch (PDOException $e) {
        error_log("Admin login error: " . $e->getMessage());
        return false;
    }
}

    public function getAdminById($adminId) {
        $query = "SELECT * FROM {$this->table} WHERE Id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $adminId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getLastLogin($adminId) {
        $query = "SELECT last_login FROM {$this->table} WHERE Id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $adminId);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['last_login'] ?? null;
    }

    private function updateLastLogin($adminId) {
        $query = "UPDATE {$this->table} SET RegDate = NOW() WHERE Id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $adminId);
        $stmt->execute();
    }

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

    public function updateAdmin($id, $username, $admin_level, $password = nul,) {
        try {
            if ($password) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $query = "UPDATE admin SET Username = :username, Password = :password, admin_level = :admin_level WHERE Id = :id";
            } else {
                $query = "UPDATE admin SET Username = :username, admin_level = :admin_level WHERE Id = :id";
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':admin_level', $admin_level, PDO::PARAM_INT);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            if ($password) {
                $stmt->bindParam(':password', $hashedPassword);
            }
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating admin: " . $e->getMessage());
            return false;
        }
    }

}
?>