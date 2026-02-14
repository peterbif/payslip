<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

require_once '../includes/config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

// Handle AJAX request
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    try {
        // Validate required fields
        $required = ['year', 'month', 'category', 'identifier', 'subCategory'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("The {$field} field is required");
            }
        }

        // Get and validate months
        $months = is_array($_POST['month']) ? $_POST['month'] : [$_POST['month']];
        $months = array_map('trim', $months);
        
        // Sanitize inputs
        $year = (int)$_POST['year'];
        $categoryId = (int)$_POST['category'];
        $subCategoryId = (int)$_POST['subCategory'];
        $identifier = trim($_POST['identifier']);
        
        $payslip = new Payslip();
        $staff = new Staff();
        $logger = new ActivityLogger();
        
        $results = [];
        $staffDetails = [];
        
        foreach ($months as $month) {
            $result = $payslip->sendIndividualPayslip(
                $year, 
                $month, 
                $categoryId, 
                $subCategoryId, 
                $identifier
            );
            
            if ($result !== true) {
                throw new Exception("Failed to send payslip for $month: $result");
            }
            
            $results[] = $month;
            
        } 
      
      // Initialize staff details array
if (is_numeric($identifier)) {
    $staffData = $staff->getStaffById($identifier);
    
    if ($staffData) {
        $staffDetails = [
            'staff_id' => $identifier,
            'staff_name' => $staffData['FullName'] ?? $staffData['FirstName'] . ' ' . $staffData['Surname'],
            'email' => $staffData['Email'],
            // 'department' => $staffData['Department'] ?? 'N/A',
            // 'position' => $staffData['Position'] ?? 'N/A',
            // 'ippis_no' => $staffData['IPPIS'] ?? 'N/A'
        ];
    } else {
        $staffDetails = [
            'staff_id' => $identifier,
            // 'staff_name' => 'NOT FOUND',
            // 'email' => 'NOT FOUND',
            // 'department' => 'NOT FOUND',
            // 'position' => 'NOT FOUND',
            // 'ippis_no' => 'NOT FOUND'
        ];
    }

    // You can still add logging of months, year, etc. by appending to $staffDetails
    $staffDetails['months_sent'] = implode(', ', $months);
    $staffDetails['year'] = $year;
    $staffDetails['total_sent'] = count($months);

    // Use logStaffOperation instead
    $logger->logStaffOperation(
        $_SESSION['admin_id'],
        $_SESSION['username'],
        $_SESSION['admin_level'],
        'send_payslips',
        $staffDetails
    );
}

// if (is_numeric($identifier)) {
//     $staffData = $staff->getStaffById($identifier);
    
//     if ($staffData) {
//         // Use the exact field names from your Staff class
//         $staffDetails[] = [
//             'staff_id' => $identifier,
//             'staff_name' => $staffData['FullName'], // Guaranteed to exist from your addStaff() method
//             'email' => $staffData['Email'] // Note uppercase 'E' in Email
//         ];
        
//         // DEBUG: Verify what we're storing
//         error_log("Staff Details: " . print_r(end($staffDetails), true));
//     } else {
//         $staffDetails[] = [
//             'staff_id' => $identifier,
//             'staff_name' => 'STAFF NOT FOUND',
//             'email' => 'NOT FOUND'
//         ];
//     }
// }
// }

// // Log the operation
// $logger->logOperation(
//     $_SESSION['admin_id'],
//     $_SESSION['username'],
//     $_SESSION['admin_level'],
//     'send_payslips',
//     [
//         'months' => $months,
//         'year' => $year,
//         'staff_affected' => $staffDetails,
//         'total_sent' => count($months)
//     ]
// );


            
        //     // Get staff details for logging
        //     if (is_numeric($identifier)) {
        //         $staffData = $staff->getStaffById($identifier);
        //         if ($staffData) {
        //             $staffDetails[] = [
        //                 'staff_id' => $identifier,
        //                 'staff_name' => $staffData['firstName'] . ' ' . $staffData['surname'],
        //                 'email' => $staffData['email']
        //             ];
        //         }
        //     }
        // }

        // // Log the operation with detailed information
        // $logger->logOperation(
        //     $_SESSION['admin_id'],
        //     $_SESSION['username'],
        //     $_SESSION['admin_level'],
        //     'send_payslips',
        //     [
        //         'months' => $months,
        //         'year' => $year,
        //         'category_id' => $categoryId,
        //         'subcategory_id' => $subCategoryId,
        //         'identifier_type' => is_numeric($identifier) ? 'staff_id' : 'batch',
        //         'identifier_value' => $identifier,
        //         'staff_affected' => $staffDetails,
        //         'total_sent' => count($months)
        //     ]
        // );

        echo json_encode([
            'status' => 'success',
            'message' => 'Payslips sent for months: ' . implode(', ', $results),
            'months' => $months,
            'count' => count($months)
        ]);
        exit;
        
    } catch (Exception $e) {
        error_log("Send payslip error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
        exit;
    }
}

// Regular page load continues below
require_once '../includes/admin_header.php';
require_once '../includes/Payslip.php';
require_once '../includes/Staff.php';
require_once '../includes/ActivityLogger.php';

// Initialize variables
$categoryId = $_GET['categoryId'] ?? null;
$subCategoryId = $_GET['subCategory'] ?? null;

// Get dropdown data
$payslip = new Payslip();
$years = $payslip->getDistinctYears();
$months = ['January', 'February', 'March', 'April', 'May', 'June', 
           'July', 'August', 'September', 'October', 'November', 'December'];
$categories = $payslip->getDistinctCategories();
$subcategories = [];

// Load subcategories if category is selected
if (!empty($categoryId)) {
    $subcategories = $payslip->getSubCategoriesByCatId($categoryId);
}

// Set default values
$year = date('Y');
$month = date('F');
?>