<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../includes/config.php';
require_once '../includes/SubCategory.php';

header('Content-Type: application/json');

try {
    // Create database connection
    $database = new Database();
    $db = $database->connect();

    // Validate input
    $category_id = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
    if ($category_id === false || $category_id < 1) {
        throw new Exception('Invalid category ID');
    }

    // Prepare and execute query
    $stmt = $db->prepare("SELECT Id, Sub_Cat_Name FROM subcategory WHERE Cat_Id = ?");
    $stmt->execute([$category_id]);
    $subcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'data' => $subcategories ?: []
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}