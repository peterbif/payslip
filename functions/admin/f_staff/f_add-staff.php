<?php
require_once '../includes/config.php';
require_once '../includes/Staff.php';
require_once '../includes/ActivityLogger.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$staff = new Staff();
$logger = new ActivityLogger();
$success = false;

// Form fields with default values
$ippisNo = '';
$firstName = '';
$middleName = '';
$surname = '';
$department = '';
$email = '';
$status = 'Active';

// Handle AJAX request for adding staff
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'add_staff') {
    header('Content-Type: application/json');
    
    try {
        // Sanitize inputs
        $ippisNo = trim($_POST['ippisNo']);
        $firstName = trim($_POST['firstName']);
        $middleName = trim($_POST['middleName']);
        $surname = trim($_POST['surname']);
        $department = trim($_POST['department']);
        $email = trim($_POST['email']);
        $status = trim($_POST['status']);

        // Validate required fields
        $requiredFields = ['ippisNo', 'firstName', 'surname', 'department', 'email'];
        $missingFields = [];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                $missingFields[] = $field;
            }
        }
        
        if (!empty($missingFields)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missingFields));
        }

        // Default password is the IPPIS number
        $password = password_hash($ippisNo, PASSWORD_DEFAULT);
        
        // Add staff to database
        $result = $staff->addStaff(
            $ippisNo,
            $firstName,
            $middleName,
            $surname,
            $department,
            $email,
            $status,
            $password
        );
        
        if ($result === true) {
            $newStaffId = $staff->getLastInsertId();
            
            // Log the operation
            $logger->logStaffOperation(
                $_SESSION['admin_id'],
                $_SESSION['username'],
                $_SESSION['admin_level'],
                'add_staff',
                [
                    'staff_id' => $newStaffId,
                    'staff_name' => $firstName . ' ' . $surname,
                    'department' => $department,
                    'ippis_no' => $ippisNo,
                    'added_by' => $_SESSION['username']
                ]
            );
            
            echo json_encode([
                'success' => true,
                'message' => 'Staff added successfully! Default login is their IPPIS number.'
            ]);
            
        } elseif ($result === "duplicate") {
            echo json_encode([
                'success' => false,
                'message' => 'A staff with this IPPIS number or email already exists.'
            ]);
        } else {
            throw new Exception('An unexpected error occurred while adding the staff.');
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}
// Get unique departments from staff table
$departments = $staff->getUniqueDepartments();
require_once '../includes/admin_header.php';
?>