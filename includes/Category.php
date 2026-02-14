<?php

class Category {
    private $db;
    private $table = 'category'; // Assuming your table is named 'category'

    public function __construct() {
        $this->db = (new Database())->connect();
    }

    // Get all categories
    public function getAllCategories() {
        try {
            $query = "SELECT * FROM {$this->table} ORDER BY Cat_Name ASC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching categories: " . $e->getMessage());
            return [];
        }
    }

    // Get single category by ID
    public function getCategoryById($id) {
        try {
            $query = "SELECT * FROM {$this->table} WHERE Id = :id LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching category: " . $e->getMessage());
            return false;
        }
    }

    // Add new category
    public function addCategory($categoryName) {
        try {
            $query = "INSERT INTO {$this->table} (Cat_Name) VALUES (:catName)";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':catName', $categoryName);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error adding category: " . $e->getMessage());
            return false;
        }
    }

    // Update existing category
    public function updateCategory($id, $categoryName) {
        try {
            $query = "UPDATE {$this->table} SET Cat_Name = :catName WHERE Id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':catName', $categoryName);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating category: " . $e->getMessage());
            return false;
        }
    }

    // Delete category
    public function deleteCategory($id) {
        try {
            $query = "DELETE FROM {$this->table} WHERE Id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error deleting category: " . $e->getMessage());
            return false;
        }
    }

    // Check if category exists (for validation)
    public function categoryExists($categoryName, $excludeId = null) {
        try {
            $query = "SELECT COUNT(*) FROM {$this->table} WHERE Cat_Name = :catName";
            if ($excludeId) {
                $query .= " AND Id != :excludeId";
            }
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':catName', $categoryName);
            if ($excludeId) {
                $stmt->bindParam(':excludeId', $excludeId, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("Error checking category existence: " . $e->getMessage());
            return false;
        }
    }
}