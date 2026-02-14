<?php
require_once '../includes/config.php';
require_once '../includes/Payslip.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if this is an AJAX request
$isAjax = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']));

if ($isAjax) {
    // Handle AJAX request - no HTML output
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    $payslip = new Payslip();
    require_once '../includes/ActivityLogger.php';
    $logger = new ActivityLogger();

    try {
        if (empty($_POST['id'])) {
            throw new Exception('Payslip ID is required');
        }

        $payslipId = (int)$_POST['id'];
        
        if ($payslipId <= 0) {
            throw new Exception('Invalid payslip ID: ' . $payslipId);
        }

        $payslipData = $payslip->getPayslipById($payslipId);
        if (!$payslipData) {
            throw new Exception('Payslip not found with ID: ' . $payslipId);
        }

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
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit; // Stop execution here for AJAX requests
}

// ========== REGULAR PAGE LOAD ==========
// Only execute this for normal page loads, not AJAX requests

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$payslip = new Payslip();
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 25;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Always fetch data
$payslipList = $payslip->getAllPayslips($limit, $offset, $search);
$totalRecords = $payslip->countAllPayslips($search);
$totalPages = ceil($totalRecords / $limit);

require_once '../includes/admin_header.php';
?>
