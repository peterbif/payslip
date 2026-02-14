<?php
class Admin {
    private $db;
    private $table = 'admin';

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    public function login($username, $password) {
        try {
            $query = "SELECT * FROM {$this->table} WHERE Username = :username LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Verify password (now properly hashed)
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

}
?>