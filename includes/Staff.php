<?php
class Staff {
    private $db;
    private $table = 'staff';

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    public function addStaff($ippisNo, $firstName, $middleName, $surname, $department, $email, $status) {
        try {
            if ($this->staffExists($ippisNo, $email)) {
                return "duplicate"; // Indicate a duplicate record
            }
    
            $fullName = $firstName . (!empty($middleName) ? ' ' . $middleName : '') . ' ' . $surname;
    
            $query = "INSERT INTO {$this->table} 
                      (IppisNo, FullName, Surname, FirstName, MiddleName, Department, Email, Status, RegDate) 
                      VALUES (:ippisNo, :fullName, :surname, :firstName, :middleName, :department, :email, :status, NOW())";
    
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':ippisNo', $ippisNo);
            $stmt->bindParam(':fullName', $fullName);
            $stmt->bindParam(':surname', $surname);
            $stmt->bindParam(':firstName', $firstName);
            $stmt->bindParam(':middleName', $middleName);
            $stmt->bindParam(':department', $department);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':status', $status);
    
            return $stmt->execute() ? true : false;
        } catch (PDOException $e) {
            // Temporarily show the error directly on the page for debugging
            echo "<div style='background-color:#ffe5e5; padding:15px; border:1px solid red; color:#b30000;'>";
            echo "<strong>Database Error:</strong> " . $e->getMessage();
            echo "</div>";
            return false;
        }
    }
    
    public function staffExists($ippisNo, $email) {
        $query = "SELECT COUNT(*) FROM {$this->table} WHERE IppisNo = :ippisNo OR Email = :email";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':ippisNo', $ippisNo);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }
    
    public function searchStaff($search = '', $limit = 10, $offset = 0) {
        $query = "SELECT * FROM {$this->table} WHERE FullName LIKE :search OR IppisNo LIKE :search ORDER BY RegDate DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($query);
        $searchTerm = "%$search%";
        $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function countStaff($search = '') {
        $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE FullName LIKE :search OR IppisNo LIKE :search";
        $stmt = $this->db->prepare($query);
        $searchTerm = "%$search%";
        $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
    public function getStaffById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE Id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    // Add this method to check if staff is logged in
    public function isLoggedIn() {
        return isset($_SESSION['staff_id']);
    }
    
    public function updateStaff($id, $ippisNo, $firstName, $middleName, $surname, $department, $email, $status) {
        try {
            $fullName = $firstName . (!empty($middleName) ? ' ' . $middleName : '') . ' ' . $surname;
            $stmt = $this->db->prepare("UPDATE {$this->table} 
                SET IppisNo = :ippisNo, FullName = :fullName, FirstName = :firstName, 
                    MiddleName = :middleName, Surname = :surname, 
                    Department = :department, Email = :email, Status = :status 
                WHERE Id = :id");
    
            $stmt->bindParam(':ippisNo', $ippisNo);
            $stmt->bindParam(':fullName', $fullName);
            $stmt->bindParam(':firstName', $firstName);
            $stmt->bindParam(':middleName', $middleName);
            $stmt->bindParam(':surname', $surname);
            $stmt->bindParam(':department', $department);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Update Staff Error: " . $e->getMessage());
            return false;
        }
    }
    
    public function deleteStaff($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE Id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Delete Staff Error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getByIppis($ippis) {
        $query = "SELECT * FROM staff WHERE IppisNo = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$ippis]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    // Other staff-related methods...
    public function getLastStaffId() {
        $sql = "SELECT MAX(Id) as lastId FROM staff";
        $stmt = $this->db->query($sql);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['lastId'] ? (int)$result['lastId'] : 0;
    }
    
    public function importStaff($ippisNo, $firstName, $middleName, $surname, $department, $email, $status, $password, $id = null) {
        // Check for duplicate IPPIS number or email
        $sqlCheck = "SELECT Id FROM staff WHERE IppisNo = ? OR Email = ?";
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute([$ippisNo, $email]);
        
        if ($stmtCheck->rowCount() > 0) {
            return "duplicate";
        }
        
        // Prepare SQL based on whether ID is provided
        if ($id) {
            $sql = "INSERT INTO staff (Id, IppisNo, FirstName, MiddleName, Surname, Department, Email, Status, PasswordHash, RegDate) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())";
            $params = [$id, $ippisNo, $firstName, $middleName, $surname, $department, $email, $status, $password];
        } else {
            $sql = "INSERT INTO staff (IppisNo, FirstName, MiddleName, Surname, Department, Email, Status, PasswordHash, RegDate) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, UNIX_TIMESTAMP())";
            $params = [$ippisNo, $firstName, $middleName, $surname, $department, $email, $status, $password];
        }
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
    
    public function getLastInsertId() {
    return $this->db->lastInsertId();
}
}
?>