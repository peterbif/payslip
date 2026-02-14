<?php
// Clear any existing output
while (ob_get_level()) {
    ob_end_clean();
}

// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header immediately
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

// Now include required files
require_once 'config.php';
require_once 'Payslip.php';
require_once 'ActivityLogger.php';

// Initialize objects
$payslip = new Payslip();
$logger = new ActivityLogger();

try {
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

    // Get category and subcategory names from their respective tables
    $categoryName = $payslip->getCategoryNameById($payslipData['Cat_Id']);
    $subCategoryName = $payslip->getSubCategoryNameById($payslipData['Sub_Cat_Id']);

    // Perform deletion
    $result = $payslip->deletePayslip($payslipId);
    if (!$result) {
        throw new Exception('Failed to delete payslip record from database');
    }

    // Prepare log data with actual field names from your table
    $logData = [
        'payslip_id' => $payslipId,
        'year' => $payslipData['Year'] ?? 'Unknown',
        'month' => $payslipData['Month'] ?? 'Unknown',
        'category' => $categoryName ?? 'N/A',
        'sub_category' => $subCategoryName ?? 'N/A',
        'document_name' => $payslipData['Doc_Name'] ?? 'Unknown',
        'cat_id' => $payslipData['Cat_Id'] ?? 'N/A',
        'sub_cat_id' => $payslipData['Sub_Cat_Id'] ?? 'N/A',
        'deleted_at' => date('Y-m-d H:i:s')
    ];

    // Log the operation
    $logger->logOperation(
        $_SESSION['admin_id'],
        $_SESSION['username'],
        $_SESSION['admin_level'],
        'delete_payslip',
        $logData
    );

    echo json_encode([
        'success' => true,
        'message' => 'Payslip deleted successfully',
        'deleted_id' => $payslipId
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}