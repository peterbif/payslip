<?php
require_once 'config.php';
require_once 'Payslip.php';

header('Content-Type: application/json');

try {
    // Validate ID
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        throw new Exception('Invalid payslip ID');
    }

    $id = (int)$_GET['id'];
    
    $db = new Database();
    $payslip = new Payslip($db);
    
    // Perform deletion
    $success = $payslip->deletePayslip($id);
    
    if (!$success) {
        throw new Exception('Failed to delete payslip');
    }
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>