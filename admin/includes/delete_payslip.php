<?php
require_once '../includes/config.php';
require_once '../includes/Payslip.php';
require_once '../includes/ActivityLogger.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Initialize objects
$payslip = new Payslip();
$logger = new ActivityLogger();

try {
    // Debug: Log the received POST data
    error_log("DELETE PAYSLIP - POST data: " . print_r($_POST, true));

    // Validate input
    if (empty($_POST['id'])) {
        throw new Exception('Payslip ID is required');
    }

    $payslipId = (int)$_POST['id'];
    
    // Validate that ID is a positive integer
    if ($payslipId <= 0) {
        throw new Exception('Invalid payslip ID: ' . $payslipId);
    }

    // Get payslip data before deletion for logging
    $payslipData = $payslip->getPayslipById($payslipId);
    if (!$payslipData) {
        throw new Exception('Payslip not found with ID: ' . $payslipId);
    }

    // Debug: Log the payslip data
    error_log("DELETE PAYSLIP - Found payslip: " . print_r($payslipData, true));

    // Perform deletion
    $result = $payslip->deletePayslip($payslipId);
    if (!$result) {
        throw new Exception('Failed to delete payslip record from database');
    }

    // Log the operation
    $logger->logOperation(
        $_SESSION['admin_id'],
        $_SESSION['username'],
        $_SESSION['admin_level'],
        'delete_payslip',
        [
            'payslip_id' => $payslipId,
            'year' => $payslipData['Year'],
            'month' => $payslipData['Month'],
            'category' => $payslipData['Category'],
            'sub_category' => $payslipData['Sub_Category'],
            'document_name' => $payslipData['Doc_Name'],
            'deleted_at' => date('Y-m-d H:i:s')
        ]
    );

    echo json_encode([
        'success' => true,
        'message' => 'Payslip deleted successfully',
        'deleted_id' => $payslipId
    ]);

} catch (Exception $e) {
    error_log("DELETE PAYSLIP ERROR: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => 'Invalid payslip ID'
    ]);
}