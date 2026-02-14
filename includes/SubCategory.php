<?php

class SubCategory {
    
    private $db;

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    // Method to add a new subcategory
    public function addSubCategory($catId, $subCatName) {
        // Prevent SQL injection by using prepared statements
        $query = "INSERT INTO subcategory (Cat_Id, Sub_Cat_Name) VALUES (:catId, :subCatName)";
        $stmt = $this->db->prepare($query);

        // Bind parameters
        $stmt->bindParam(':catId', $catId);
        $stmt->bindParam(':subCatName', $subCatName);

        // Execute the query and return true if the operation was successful
        return $stmt->execute();
    }

    // Method to check if a subcategory already exists under the same category
    public function subcategoryExists($subCatName, $catId) {
        $query = "SELECT COUNT(*) FROM subcategory WHERE Sub_Cat_Name = :subCatName AND Cat_Id = :catId";
        $stmt = $this->db->prepare($query);

        // Bind parameters
        $stmt->bindParam(':subCatName', $subCatName);
        $stmt->bindParam(':catId', $catId);

        // Execute the query
        $stmt->execute();

        // If the count is greater than 0, it means the subcategory exists
        return $stmt->fetchColumn() > 0;
    }

    // Method to get all subcategories with their associated category name
    public function getAllSubCategories() {
        $query = "SELECT subcategory.Id, subcategory.Sub_Cat_Name, category.Cat_Name, subcategory.Cat_Id
                  FROM subcategory
                  INNER JOIN category ON subcategory.Cat_Id = category.Id";
        $stmt = $this->db->prepare($query);
        $stmt->execute();

        // Fetch all subcategories and return as an associative array
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Method to get subcategory by its ID
    public function getSubCategoryById($id) {
        $query = "SELECT * FROM subcategory WHERE Id = :id";
        $stmt = $this->db->prepare($query);

        // Bind the ID parameter
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        // Return the subcategory data
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateSubCategory($id, $subCatName) {
        try {
            $query = "UPDATE subcategory SET Sub_Cat_Name = :subCatName WHERE Id = :id";
            $stmt = $this->db->prepare($query);
    
            if (!$stmt) {
                error_log("Prepare failed: " . implode(", ", $this->db->errorInfo()));
                return false;
            }
    
            $stmt->bindParam(':subCatName', $subCatName);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
            if ($stmt->execute()) {
                if ($stmt->rowCount() > 0) {
                    return true; // Update successful and a row was changed
                } else {
                    error_log("Update executed but no rows affected. ID: $id, Name: $subCatName");
                    return false; // No change happened
                }
            } else {
                error_log("Execute failed: " . implode(", ", $stmt->errorInfo()));
                return false;
            }
    
        } catch (PDOException $e) {
            error_log("Error updating subcategory: " . $e->getMessage());
            return false;
        }
    }
    
    public function getSubCategoriesByCatId($catId) {
        $stmt = $this->db->prepare("SELECT Id, Sub_Cat_Name FROM subcategory WHERE Cat_Id = :catId");
        $stmt->bindParam(':catId', $catId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    // Method to delete a subcategory by its ID
    public function deleteSubCategory($id) {
        $query = "DELETE FROM subcategory WHERE Id = :id";
        $stmt = $this->db->prepare($query);

        // Bind the ID parameter
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>
