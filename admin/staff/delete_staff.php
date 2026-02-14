<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear output buffers
while (ob_get_level()) {
    ob_end_clean();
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

// Include required files
require_once '../includes/config.php';
require_once '../includes/Staff.php';
require_once '../includes/ActivityLogger.php';

try {
    // Validate input
    if (empty($_POST['id'])) {
        throw new Exception('Staff ID is required');
    }

    $staffId = (int)$_POST['id'];
    $staff = new Staff();
    $logger = new ActivityLogger();

    // Get staff data before deletion
    $staffData = $staff->getStaffById($staffId);
    if (!$staffData) {
        throw new Exception('Staff member not found');
    }

    // Perform deletion
    $result = $staff->deleteStaff($staffId);
    if (!$result) {
        throw new Exception('Failed to delete staff record');
    }

    // Log the operation
    $logger->logOperation(
        $_SESSION['admin_id'],
        $_SESSION['username'],
        $_SESSION['admin_level'],
        'delete_staff',
        [
            'staff_id' => $staffId,
            'staff_name' => $staffData['FirstName'] . ' ' . $staffData['Surname'],
            'department' => $staffData['Department'],
            'deleted_at' => date('Y-m-d H:i:s')
        ]
    );

    echo json_encode([
        'success' => true,
        'message' => 'Staff deleted successfully'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}