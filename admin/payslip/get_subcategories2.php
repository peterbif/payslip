<?php
require_once '../includes/config.php';
require_once '../includes/SubCategory.php';

header('Content-Type: application/json');

try {
    $category_id = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
    if (!$category_id) {
        throw new Exception("Invalid category ID");
    }

    $subCategory = new SubCategory();
    $subcategories = $subCategory->getSubCategoriesByCatId($category_id);

    if (empty($subcategories)) {
        throw new Exception("No subcategories found for this category");
    }

    echo json_encode([
        'status' => 'success',
        'data' => $subcategories
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}