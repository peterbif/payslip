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
    
    // public function searchStaff($search = '', $limit = 10, $offset = 0) {
    //     $query = "SELECT * FROM {$this->table} WHERE FullName LIKE :search OR IppisNo LIKE :search ORDER BY RegDate DESC LIMIT :limit OFFSET :offset";
    //     $stmt = $this->db->prepare($query);
    //     $searchTerm = "%$search%";
    //     $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
    //     $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    //     $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    //     $stmt->execute();
    //     return $stmt->fetchAll(PDO::FETCH_ASSOC);
    // }
    
    
    
     // Get staff based on search or all staff if no search
    public function getStaff($search = '', $searchField = 'all', $limit = 10, $offset = 0) {
        // If search is provided, use search logic
        if (!empty(trim($search))) {
            return $this->searchStaff($search, $searchField, $limit, $offset);
        }
        
        // If no search, get all staff
        $query = "SELECT * FROM {$this->table} ORDER BY RegDate DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
      public function searchStaff($search = '', $searchField = 'all', $limit = 10, $offset = 0) {
    // If search is empty, return empty array
    if (empty(trim($search))) {
        return [];
    }
    
    $searchTerm = "%$search%";
    $params = [':search' => $searchTerm];
    
    switch($searchField) {
        case 'ippis':
            $query = "SELECT * FROM {$this->table} WHERE IppisNo LIKE :search ORDER BY FullName ASC LIMIT :limit OFFSET :offset";
            break;
        case 'name':
            $query = "SELECT * FROM {$this->table} WHERE FullName LIKE :search ORDER BY FullName ASC LIMIT :limit OFFSET :offset";
            break;
        case 'department':
            $query = "SELECT * FROM {$this->table} WHERE Department LIKE :search ORDER BY Department, FullName ASC LIMIT :limit OFFSET :offset";
            break;
        case 'email':
            $query = "SELECT * FROM {$this->table} WHERE Email LIKE :search ORDER BY Email ASC LIMIT :limit OFFSET :offset";
            break;
        default: // 'all'
            $query = "SELECT * FROM {$this->table} WHERE 
                      (IppisNo LIKE :search OR 
                       FullName LIKE :search OR 
                       Department LIKE :search OR 
                       Email LIKE :search) 
                      ORDER BY 
                        CASE 
                            WHEN FullName LIKE :search THEN 1
                            WHEN IppisNo LIKE :search THEN 2
                            WHEN Department LIKE :search THEN 3
                            WHEN Email LIKE :search THEN 4
                            ELSE 5
                        END,
                      FullName ASC 
                      LIMIT :limit OFFSET :offset";
            break;
    }
    
    try {
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Debug: Log the number of results
        error_log("Search found: " . count($results) . " results for: " . $search);
        
        return $results;
    } catch (PDOException $e) {
        error_log("Search error: " . $e->getMessage());
        return [];
    }
}
    
    // public function countStaff($search = '') {
    //     $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE FullName LIKE :search OR IppisNo LIKE :search";
    //     $stmt = $this->db->prepare($query);
    //     $searchTerm = "%$search%";
    //     $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
    //     $stmt->execute();
    //     return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    // }
    
    // Add this method to get all staff (for when no search term is provided)
    // public function getAllStaff($limit = 10, $offset = 0) {
    //     $query = "SELECT * FROM {$this->table} ORDER BY RegDate DESC LIMIT :limit OFFSET :offset";
    //     $stmt = $this->db->prepare($query);
    //     $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    //     $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    //     $stmt->execute();
    //     return $stmt->fetchAll(PDO::FETCH_ASSOC);
    // }
    
    // Add this method to count all staff
    public function countAllStaff() {
        $query = "SELECT COUNT(*) as total FROM {$this->table}";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
    // Count staff based on search or all staff if no search
    public function countStaff($search = '', $searchField = 'all') {
        // If search is provided, use search count logic
        if (!empty(trim($search))) {
            return $this->countSearchStaff($search, $searchField);
        }
        
        // If no search, count all staff
        $query = "SELECT COUNT(*) as total FROM {$this->table}";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
    
    
      public function countSearchStaff($search = '', $searchField = 'all') {
        $searchTerm = "%$search%";
        
        switch($searchField) {
            case 'ippis':
                $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE IppisNo LIKE :search";
                break;
            case 'name':
                $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE FullName LIKE :search";
                break;
            case 'department':
                $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE Department LIKE :search";
                break;
            case 'email':
                $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE Email LIKE :search";
                break;
            default: // 'all'
                $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE 
                          (IppisNo LIKE :search OR 
                           FullName LIKE :search OR 
                           Department LIKE :search OR 
                           Email LIKE :search)";
                break;
        }
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
 public function getUniqueDepartments() {
        try {
            $query = "SELECT DISTINCT Department FROM {$this->table} WHERE Department IS NOT NULL AND Department != '' ORDER BY Department";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log("Error fetching departments: " . $e->getMessage());
            return [];
        }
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

    // In Staff.php class, add these methods:

/**
 * Count all staff in database
 */
// public function countAllStaff() {
//     $query = "SELECT COUNT(*) FROM staff";
//     $stmt = $this->db->prepare($query);
//     $stmt->execute();
//     return $stmt->fetchColumn();
// }

/**
 * Count GIFMIS staff (IPPIS starting with P)
 */
public function countGifmisStaff() {
    $query = "SELECT COUNT(*) 
              FROM staff 
              WHERE IppisNo LIKE 'P%' 
              OR IppisNo LIKE 'p%'";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    return $stmt->fetchColumn();
}

/**
 * Count staff with invalid or missing IPPIS
 */
public function countInvalidIppisStaff() {
    $query = "SELECT COUNT(*) 
              FROM staff 
              WHERE IppisNo IS NULL 
              OR IppisNo = '' 
              OR (IppisNo NOT LIKE 'P%' 
                  AND IppisNo NOT REGEXP '^[0-9]{6}$')";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    return $stmt->fetchColumn();
}
    // In Staff.php class
public function getAllStaff() {
    $query = "SELECT Id, IppisNo, FirstName, Surname, Email 
              FROM staff 
              WHERE Email IS NOT NULL AND Email != '' 
              ORDER BY FirstName, Surname";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// public function getSixDigitIppisStaff() {
//     $query = "SELECT Id, IppisNo, FirstName, Surname, Email 
//               FROM staff 
//               WHERE IppisNo REGEXP '^[0-9]{6}$'
//               AND Email IS NOT NULL 
//               AND Email != '' 
//               ORDER BY FirstName, Surname";
//     $stmt = $this->db->prepare($query);
//     $stmt->execute();
//     return $stmt->fetchAll(PDO::FETCH_ASSOC);

// }

public function getSixDigitIppisStaff() {
    $query = "SELECT Id, IppisNo, FirstName, Surname, Email 
              FROM staff 
              WHERE LENGTH(IppisNo) = 6 
              AND IppisNo NOT LIKE 'P%'
              AND IppisNo NOT LIKE '%.%'
              AND IppisNo REGEXP '^[0-9]+$'
              AND Email IS NOT NULL 
              AND Email != '' 
              ORDER BY FirstName, Surname";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// In Staff.php class, add these methods:

/**
 * Get staff with 6-digit IPPIS numbers within ID range
 */
public function getSixDigitIppisStaffByRange($startId, $endId) {
    $query = "SELECT Id, IppisNo, FirstName, Surname, Email 
              FROM staff 
              WHERE Id BETWEEN :start_id AND :end_id
              AND IppisNo REGEXP '^[0-9]{6}$'
              AND Email IS NOT NULL 
              AND Email != '' 
              ORDER BY Id ASC";
    
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':start_id', $startId, PDO::PARAM_INT);
    $stmt->bindParam(':end_id', $endId, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Count staff with 6-digit IPPIS numbers within ID range
 */
public function countSixDigitIppisStaffByRange($startId, $endId) {
    $query = "SELECT COUNT(*) 
              FROM staff 
              WHERE Id BETWEEN :start_id AND :end_id
              AND IppisNo REGEXP '^[0-9]{6}$'
              AND Email IS NOT NULL 
              AND Email != ''";
    
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':start_id', $startId, PDO::PARAM_INT);
    $stmt->bindParam(':end_id', $endId, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchColumn();
}

/**
 * Get first staff with 6-digit IPPIS in range
 */
public function getFirstSixDigitStaffInRange($startId, $endId) {
    $query = "SELECT Id, IppisNo, FirstName, Surname 
              FROM staff 
              WHERE Id BETWEEN :start_id AND :end_id
              AND IppisNo REGEXP '^[0-9]{6}$'
              AND Email IS NOT NULL 
              AND Email != ''
              ORDER BY Id ASC 
              LIMIT 1";
    
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':start_id', $startId, PDO::PARAM_INT);
    $stmt->bindParam(':end_id', $endId, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get last staff with 6-digit IPPIS in range
 */
public function getLastSixDigitStaffInRange($startId, $endId) {
    $query = "SELECT Id, IppisNo, FirstName, Surname 
              FROM staff 
              WHERE Id BETWEEN :start_id AND :end_id
              AND IppisNo REGEXP '^[0-9]{6}$'
              AND Email IS NOT NULL 
              AND Email != ''
              ORDER BY Id DESC 
              LIMIT 1";
    
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':start_id', $startId, PDO::PARAM_INT);
    $stmt->bindParam(':end_id', $endId, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get staff ID range (min and max)
 */
public function getStaffIdRange() {
    $query = "SELECT MIN(Id) as min_id, MAX(Id) as max_id FROM staff";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Get range statistics
 */
public function getRangeStatistics($startId, $endId) {
    // Total staff in range
    $query = "SELECT COUNT(*) as total_in_range 
              FROM staff 
              WHERE Id BETWEEN :start_id AND :end_id";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':start_id', $startId, PDO::PARAM_INT);
    $stmt->bindParam(':end_id', $endId, PDO::PARAM_INT);
    $stmt->execute();
    $totalInRange = $stmt->fetchColumn();
    
    // 6-digit IPPIS staff in range
    $query = "SELECT COUNT(*) as valid_ippis_count 
              FROM staff 
              WHERE Id BETWEEN :start_id AND :end_id
              AND IppisNo REGEXP '^[0-9]{6}$'
              AND Email IS NOT NULL 
              AND Email != ''";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':start_id', $startId, PDO::PARAM_INT);
    $stmt->bindParam(':end_id', $endId, PDO::PARAM_INT);
    $stmt->execute();
    $validIppisCount = $stmt->fetchColumn();
    
    // GIFMIS staff in range
    $query = "SELECT COUNT(*) as gifmis_count 
              FROM staff 
              WHERE Id BETWEEN :start_id AND :end_id
              AND IppisNo LIKE 'P%'";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':start_id', $startId, PDO::PARAM_INT);
    $stmt->bindParam(':end_id', $endId, PDO::PARAM_INT);
    $stmt->execute();
    $gifmisCount = $stmt->fetchColumn();
    
    // Invalid or missing IPPIS
    $invalidCount = $totalInRange - $validIppisCount - $gifmisCount;
    
    // First and last valid staff
    $firstStaff = $this->getFirstSixDigitStaffInRange($startId, $endId);
    $lastStaff = $this->getLastSixDigitStaffInRange($startId, $endId);
    
    return [
        'total_in_range' => $totalInRange,
        'valid_ippis_count' => $validIppisCount,
        'gifmis_count' => $gifmisCount,
        'invalid_count' => $invalidCount,
        'first_staff' => $firstStaff,
        'last_staff' => $lastStaff,
        'start_id' => $startId,
        'end_id' => $endId
    ];
}

/**
 * Get recent staff with 6-digit IPPIS for suggestions
 */
public function getRecentSixDigitStaff($limit = 10) {
    $query = "SELECT Id, IppisNo, FirstName, Surname 
              FROM staff 
              WHERE IppisNo REGEXP '^[0-9]{6}$'
              ORDER BY Id DESC 
              LIMIT :limit";
    
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Count staff with 6-digit IPPIS numbers
 */
public function countSixDigitIppisStaff() {
    $query = "SELECT COUNT(*) 
              FROM staff 
              WHERE IppisNo REGEXP '^[0-9]{6}$'
              AND Email IS NOT NULL 
              AND Email != ''";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    return $stmt->fetchColumn();
}
    
    public function getByIppis($ippis) {
        $query = "SELECT * FROM staff WHERE IppisNo = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$ippis]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    // Other staff-related methods...
    // public function getLastStaffId() {
    //     $sql = "SELECT MAX(Id) as lastId FROM staff";
    //     $stmt = $this->db->query($sql);
    //     $result = $stmt->fetch(PDO::FETCH_ASSOC);
    //     return $result['lastId'] ? (int)$result['lastId'] : 0;
    // }
    
    public function getStaffStats() {
    $sql = "SELECT 
              MAX(Id) as lastId, 
              COUNT(*) as totalStaff 
            FROM staff";
    
    $stmt = $this->db->query($sql);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'lastId' => $result['lastId'] ? (int)$result['lastId'] : 0,
        'totalStaff' => (int)$result['totalStaff']
    ];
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

public function getFilteredStaff($search = '', $department = '', $status = '', $limit = 10, $offset = 0) {
    $params = [];
    $whereConditions = [];
    
    // Build WHERE conditions based on filters
    if (!empty(trim($search))) {
        $whereConditions[] = "(FullName LIKE :search OR IppisNo LIKE :search OR Email LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($department)) {
        $whereConditions[] = "Department = :department";
        $params[':department'] = $department;
    }
    
    if (!empty($status)) {
        $whereConditions[] = "Status = :status";
        $params[':status'] = $status;
    }
    
    // Build the query
    $query = "SELECT * FROM {$this->table}";
    if (!empty($whereConditions)) {
        $query .= " WHERE " . implode(" AND ", $whereConditions);
    }
    $query .= " ORDER BY FullName ASC LIMIT :limit OFFSET :offset";
    
    try {
        $stmt = $this->db->prepare($query);
        
        // Bind parameters
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Filter staff error: " . $e->getMessage());
        return [];
    }
}

public function countFilteredStaff($search = '', $department = '', $status = '') {
    $params = [];
    $whereConditions = [];
    
    // Build WHERE conditions based on filters
    if (!empty(trim($search))) {
        $whereConditions[] = "(FullName LIKE :search OR IppisNo LIKE :search OR Email LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if (!empty($department)) {
        $whereConditions[] = "Department = :department";
        $params[':department'] = $department;
    }
    
    if (!empty($status)) {
        $whereConditions[] = "Status = :status";
        $params[':status'] = $status;
    }
    
    // Build the query
    $query = "SELECT COUNT(*) as total FROM {$this->table}";
    if (!empty($whereConditions)) {
        $query .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    try {
        $stmt = $this->db->prepare($query);
        
        // Bind parameters
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    } catch (PDOException $e) {
        error_log("Count filtered staff error: " . $e->getMessage());
        return 0;
    }
}
}
?>