<?php
require_once '../includes/config.php';
require_once '../includes/SubCategory.php';

header('Content-Type: application/json');

try {
    if (!isset($_GET['cat_id']) || !is_numeric($_GET['cat_id'])) {
        throw new Exception('Invalid category ID');
    }

    $payslip = new Payslip();
    $subcategories = $payslip->getSubcategoriesByCategory($_GET['cat_id']);
    
    if (empty($subcategories)) {
        echo json_encode(['error' => 'No subcategories found']);
    } else {
        echo json_encode($subcategories);
    }
} catch (Exception $e) {
    error_log('Error in get_subcategories.php: ' . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}