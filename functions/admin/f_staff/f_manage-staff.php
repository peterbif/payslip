<?php
// Clear all output buffers immediately
while (ob_get_level()) {
    ob_end_clean();
}

// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle AJAX requests FIRST - before any includes or output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Set JSON header 
    header('Content-Type: application/json');
    
    require_once '../includes/config.php';
    require_once '../includes/Staff.php';
    
    // Check authentication
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $staff = new Staff();
    
  // Handle bulk actions FIRST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    try {
        $action = $_POST['bulk_action'];
        $staffIds = $_POST['staff_ids'] ?? [];
        
        if (empty($staffIds)) {
            throw new Exception('No staff members selected');
        }
        
        $successCount = 0;
        $errorCount = 0;
        $deletedStaff = []; // For logging deleted staff
        
        foreach ($staffIds as $staffId) {
            $staffId = (int)$staffId;
            $staffData = $staff->getStaffById($staffId);
            
            if ($staffData) {
                if ($action === 'delete') {
                    // DELETE ACTION
                    $result = $staff->deleteStaff($staffId);
                    if ($result) {
                        $successCount++;
                        $deletedStaff[] = [
                            'staff_id' => $staffId,
                            'staff_name' => $staffData['FullName'],
                            'email' => $staffData['Email'],
                            'ippis_no' => $staffData['IppisNo']
                        ];
                    } else {
                        $errorCount++;
                    }
                } else {
                    // STATUS UPDATE ACTIONS (activate/deactivate)
                    $newStatus = $action === 'activate' ? 'Active' : 'Inactive';
                    
                    // Update staff status
                    $result = $staff->updateStaff(
                        $staffId,
                        $staffData['IppisNo'],
                        $staffData['FirstName'],
                        $staffData['MiddleName'] ?? '',
                        $staffData['Surname'],
                        $staffData['Department'],
                        $staffData['Email'],
                        $newStatus
                    );
                    
                    if ($result) {
                        $successCount++;
                        
                        // Log the operation
                        if (class_exists('ActivityLogger')) {
                            require_once '../includes/ActivityLogger.php';
                            $logger = new ActivityLogger();
                            $logger->logOperation(
                                $_SESSION['admin_id'],
                                $_SESSION['username'],
                                $_SESSION['admin_level'],
                                'bulk_status_change',
                                [
                                    'staff' => [
                                        'staff_id' => $staffId,
                                        'staff_name' => $staffData['FullName'],
                                        'email' => $staffData['Email'],
                                        'ippis_no' => $staffData['IppisNo']
                                    ],
                                    'action' => $action,
                                    'new_status' => $newStatus
                                ]
                            );
                        }
                    } else {
                        $errorCount++;
                    }
                }
            } else {
                $errorCount++;
            }
        }
        
        // Log bulk deletion if any staff were deleted
        if ($action === 'delete' && !empty($deletedStaff) && class_exists('ActivityLogger')) {
            require_once '../includes/ActivityLogger.php';
            $logger = new ActivityLogger();
            $logger->logOperation(
                $_SESSION['admin_id'],
                $_SESSION['username'],
                $_SESSION['admin_level'],
                'bulk_delete_staff',
                [
                    'deleted_staff' => $deletedStaff,
                    'total_deleted' => $successCount,
                    'deleted_at' => date('Y-m-d H:i:s')
                ]
            );
        }
        
        $actionVerb = $action === 'delete' ? 'deleted' : 'updated';
        $message = "Bulk action completed: {$successCount} staff members {$actionVerb}";
        if ($errorCount > 0) {
            $message .= ", {$errorCount} failed";
        }
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'updated_count' => $successCount,
            'action' => $action
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

    // Handle staff status toggle
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_staff_status') {
        try {
            // Validate required fields
            if (empty($_POST['id']) || empty($_POST['current_status']) || empty($_POST['new_status'])) {
                throw new Exception('Missing required fields for status toggle');
            }

            $staffId = (int)$_POST['id'];
            $currentStatus = trim($_POST['current_status']);
            $newStatus = trim($_POST['new_status']);

            // Get staff data for logging
            $staffData = $staff->getStaffById($staffId);
            if (!$staffData) {
                throw new Exception('Staff member not found');
            }

            // Perform status update
            $result = $staff->updateStaff(
                $staffId,
                $staffData['IppisNo'],
                $staffData['FirstName'],
                $staffData['MiddleName'] ?? '',
                $staffData['Surname'],
                $staffData['Department'],
                $staffData['Email'],
                $newStatus
            );

            if (!$result) {
                throw new Exception('Failed to update staff status');
            }

            // Log the operation
            if (class_exists('ActivityLogger')) {
                require_once '../includes/ActivityLogger.php';
                $logger = new ActivityLogger();
                $logger->logOperation(
                    $_SESSION['admin_id'],
                    $_SESSION['username'],
                    $_SESSION['admin_level'],
                    'toggle_staff_status',
                    [
                        'staff' => [
                            'staff_id' => $staffId,
                            'staff_name' => $staffData['FullName'],
                            'email' => $staffData['Email'],
                            'ippis_no' => $staffData['IppisNo']
                        ],
                        'status_change' => [
                            'from' => $currentStatus,
                            'to' => $newStatus
                        ]
                    ]
                );
            }

            echo json_encode([
                'success' => true,
                'message' => 'Staff status updated successfully'
            ]);

        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }

    // Handle AJAX update request
    if (isset($_POST['action']) && $_POST['action'] === 'update_staff') {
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

            // Log the operation
            if (class_exists('ActivityLogger')) {
                require_once '../includes/ActivityLogger.php';
                $logger = new ActivityLogger();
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
            }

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
        exit;
    }
}

// ========== REGULAR PAGE LOAD ==========
// Only execute this for normal page loads, not AJAX requests

require_once '../includes/config.php';
require_once '../includes/Staff.php';

// Check authentication for regular page load
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$staff = new Staff();

// Rest of your existing code for search and display...
$search = $_GET['search'] ?? '';
$searchField = $_GET['search_field'] ?? 'all';
$departmentFilter = $_GET['department'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$hasSearch = !empty($search) || !empty($departmentFilter) || !empty($statusFilter);
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 25;
$limit = max(min($limit, 100), 5);
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);
$offset = ($page - 1) * $limit;

// Only get staff data when there's an active search/filter
if ($hasSearch) {
    $staffList = $staff->getFilteredStaff($search, $departmentFilter, $statusFilter, $limit, $offset);
    $totalRecords = $staff->countFilteredStaff($search, $departmentFilter, $statusFilter);
    $totalPages = ceil($totalRecords / $limit);
} else {
    // Empty data when no search/filter
    $staffList = [];
    $totalRecords = 0;
    $totalPages = 0;
}

// Get unique departments from staff table
$departments = $staff->getUniqueDepartments();

// Helper function to build URL with preserved parameters
function buildUrlWithParams($newParams = []) {
    $currentParams = $_GET;
    $mergedParams = array_merge($currentParams, $newParams);
    return '?' . http_build_query($mergedParams);
}

require_once '../includes/admin_header.php';
?>