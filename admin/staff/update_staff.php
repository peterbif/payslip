<?php
// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/config.php';
require_once '../includes/Staff.php';
require_once '../includes/ActivityLogger.php';

// Set JSON header
header('Content-Type: application/json');

// Debug session (remove this in production)
error_log("Session debug - admin_id: " . ($_SESSION['admin_id'] ?? 'not set'));
error_log("Session debug - session_id: " . session_id());

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'message' => 'Unauthorized access - Please login again',
        'session_status' => 'invalid'
    ]);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Initialize objects
$staff = new Staff();
$logger = new ActivityLogger();

try {
    // Validate required fields
    $requiredFields = ['id', 'ippisNo', 'firstName', 'surname', 'department', 'email', 'status'];
    $missingFields = [];
    
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            $missingFields[] = $field;
        }
    }
    
    if (!empty($missingFields)) {
        throw new Exception('Missing required fields: ' . implode(', ', $missingFields));
    }

    // Sanitize input
    $staffId = (int)$_POST['id'];
    $ippisNo = trim($_POST['ippisNo']);
    $firstName = trim($_POST['firstName']);
    $middleName = trim($_POST['middleName'] ?? '');
    $surname = trim($_POST['surname']);
    $department = trim($_POST['department']);
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $status = trim($_POST['status']);

    // Get original data for logging
    $originalData = $staff->getStaffById($staffId);
    if (!$originalData) {
        throw new Exception('Staff member not found');
    }

    // Perform update
    $result = $staff->updateStaff(
        $staffId,
        $ippisNo,
        $firstName,
        $middleName,
        $surname,
        $department,
        $email,
        $status
    );

    if (!$result) {
        throw new Exception('Failed to update staff record');
    }

    $logger->logOperation(
        $_SESSION['admin_id'],
        $_SESSION['username'],
        $_SESSION['admin_level'],
        'update_staff',
        [
            'staff' => [
                'staff_id' => $staffId,
                'staff_name' => $firstName . ' ' . $surname,
                'email' => $email,
                'ippis_no' => $ippisNo
            ],
            'changes' => [
                'Email' => ['old' => $originalData['Email'], 'new' => $email],
                'IPPIS No' => ['old' => $originalData['IppisNo'], 'new' => $ippisNo],
                'First Name' => ['old' => $originalData['FirstName'], 'new' => $firstName],
                'Surname' => ['old' => $originalData['Surname'], 'new' => $surname],
                'Department' => ['old' => $originalData['Department'], 'new' => $department],
                'Status' => ['old' => $originalData['Status'], 'new' => $status]
            ]
        ]
    );

    echo json_encode([
        'success' => true,
        'message' => 'Staff updated successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>