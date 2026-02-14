<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

require_once '../includes/config.php';
require_once '../includes/Payslip.php';
require_once '../includes/Staff.php';
require_once '../includes/ActivityLogger.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

// ============================================
// AJAX REQUEST HANDLERS
// ============================================

// Handle individual staff processing
// Handle individual staff processing
// Handle individual staff processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_staff'])) {
    require_once '../includes/Payslip.php';
    require_once '../includes/Staff.php';
    require_once '../includes/ActivityLogger.php';
    
    header('Content-Type: application/json');
    
    // Debug logging
    error_log("=== PROCESS_STAFF REQUEST ===");
    error_log("POST data: " . print_r($_POST, true));
    
    try {
        // Validate required fields
        $required = ['year', 'months', 'category', 'subCategory'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("The {$field} field is required");
            }
        }

        // Get data
        $year = (int)$_POST['year'];
        $categoryId = (int)$_POST['category'];
        $subCategoryId = (int)$_POST['subCategory'];
        
        // Get range parameters if provided
        $startId = isset($_POST['start_id']) ? (int)$_POST['start_id'] : null;
        $endId = isset($_POST['end_id']) ? (int)$_POST['end_id'] : null;
        $rangeMode = isset($_POST['range_mode']) ? $_POST['range_mode'] : 'all';
        
        // Handle months (could be array or string)
        $months = [];
        if (isset($_POST['months'])) {
            if (is_array($_POST['months'])) {
                $months = $_POST['months'];
            } else {
                $months = explode(',', $_POST['months']);
            }
        }
        $months = array_map('trim', $months);
        
        if (empty($months)) {
            throw new Exception("The months field is required");
        }
        
        // Get staff index and total
        $staffIndex = isset($_POST['staff_index']) ? (int)$_POST['staff_index'] : 0;
        $staffTotal = isset($_POST['staff_total']) ? (int)$_POST['staff_total'] : 0;
        
        $payslip = new Payslip();
        $staff = new Staff();
        
        // Create a unique session key based on all parameters
        $sessionKey = 'bulk_' . md5(serialize([
            $year, $months, $categoryId, $subCategoryId, 
            $startId, $endId, $rangeMode
        ]));
        
        error_log("Session key: " . $sessionKey);
        
        if (!isset($_SESSION[$sessionKey])) {
            // Get staff list based on range mode
            $allStaff = [];
            
            switch($rangeMode) {
                case 'all':
                    $allStaff = $staff->getSixDigitIppisStaff();
                    break;
                    
                case 'range':
                case 'batch':
                    if ($startId && $endId) {
                        $allStaff = $staff->getSixDigitIppisStaffByRange($startId, $endId);
                    } else {
                        throw new Exception("Start ID and End ID are required for range/batch mode");
                    }
                    break;
                    
                default:
                    throw new Exception("Invalid range mode: " . $rangeMode);
            }
            
            if (empty($allStaff)) {
                throw new Exception("No staff members found with valid 6-digit IPPIS numbers");
            }
            
            $_SESSION[$sessionKey] = [
                'staff_list' => $allStaff,
                'processed' => [],
                'success' => [],
                'failed' => [],
                'failed_details' => [],
                'last_processed_index' => -1,
                'range_mode' => $rangeMode,
                'start_id' => $startId,
                'end_id' => $endId
            ];
            
            error_log("New session created with " . count($allStaff) . " staff");
        }
        
        $bulkData = $_SESSION[$sessionKey];
        $allStaff = $bulkData['staff_list'];
        
        // Check if we've processed all staff
        if (count($bulkData['processed']) >= count($allStaff)) {
            // Finalize and log
            $logger = new ActivityLogger();
            $logger->logStaffOperation(
                $_SESSION['admin_id'],
                $_SESSION['username'],
                $_SESSION['admin_level'],
                'send_bulk_payslips_' . $rangeMode,
                [
                    'year' => $year,
                    'months' => $months,
                    'range_mode' => $rangeMode,
                    'start_id' => $bulkData['start_id'],
                    'end_id' => $bulkData['end_id'],
                    'total_staff' => count($allStaff),
                    'success_count' => count($bulkData['success']),
                    'failed_count' => count($bulkData['failed']),
                    'failed_staff' => $bulkData['failed_details']
                ]
            );
            
            // Clear session
            unset($_SESSION[$sessionKey]);
            
            echo json_encode([
                'status' => 'complete',
                'total' => count($allStaff),
                'processed' => count($bulkData['processed']),
                'success' => count($bulkData['success']),
                'failed' => count($bulkData['failed']),
                'failed_details' => $bulkData['failed_details'],
                'range_mode' => $rangeMode,
                'range_info' => [
                    'start_id' => $bulkData['start_id'],
                    'end_id' => $bulkData['end_id'],
                    'actual_start' => $allStaff[0]['Id'] ?? 0,
                    'actual_end' => end($allStaff)['Id'] ?? 0
                ]
            ]);
            exit;
        }
        
        // Find next unprocessed staff
        $nextIndex = $bulkData['last_processed_index'] + 1;
        
        // If we're resuming from a specific index
        if ($staffIndex >= 0 && $staffIndex < count($allStaff) && !in_array($staffIndex, $bulkData['processed'])) {
            $nextIndex = $staffIndex;
        } elseif ($staffIndex >= count($allStaff)) {
            // If we're trying to process beyond the list, we're done
            echo json_encode([
                'status' => 'complete',
                'total' => count($allStaff),
                'processed' => count($bulkData['processed']),
                'success' => count($bulkData['success']),
                'failed' => count($bulkData['failed']),
                'failed_details' => $bulkData['failed_details'],
                'range_mode' => $rangeMode,
                'range_info' => [
                    'start_id' => $bulkData['start_id'],
                    'end_id' => $bulkData['end_id'],
                    'actual_start' => $allStaff[0]['Id'] ?? 0,
                    'actual_end' => end($allStaff)['Id'] ?? 0
                ]
            ]);
            exit;
        }
        
        // Process staff member
        $staffMember = $allStaff[$nextIndex];
        $identifier = $staffMember['IppisNo'];
        $staffSuccess = true;
        $staffErrors = [];
        
        // Validate it's a 6-digit number
        if (!preg_match('/^[0-9]{6}$/', $identifier)) {
            $staffSuccess = false;
            $staffErrors[] = 'Invalid IPPIS format (skipped)';
        } else {
            // Process each month
            foreach ($months as $month) {
                $result = $payslip->sendIndividualPayslip(
                    $year, 
                    trim($month), 
                    $categoryId, 
                    $subCategoryId, 
                    $identifier
                );
                
                if ($result !== true) {
                    $staffSuccess = false;
                    $staffErrors[$month] = $result;
                }
            }
        }
        
        // Update session data
        $bulkData['processed'][] = $nextIndex;
        $bulkData['last_processed_index'] = $nextIndex;
        
        if ($staffSuccess) {
            $bulkData['success'][] = $nextIndex;
        } else {
            $bulkData['failed'][] = $nextIndex;
            $bulkData['failed_details'][$identifier] = [
                'name' => $staffMember['FirstName'] . ' ' . $staffMember['Surname'],
                'email' => $staffMember['Email'],
                'errors' => $staffErrors,
                'index' => $nextIndex,
                'staff_id' => $staffMember['Id']
            ];
        }
        
        // Save updated session
        $_SESSION[$sessionKey] = $bulkData;
        
        // Return current progress
        echo json_encode([
            'status' => 'processing',
            'current_index' => $nextIndex,
            'current_staff' => [
                'id' => $staffMember['Id'],
                'ippis' => $identifier,
                'name' => $staffMember['FirstName'] . ' ' . $staffMember['Surname'],
                'success' => $staffSuccess,
                'errors' => $staffErrors
            ],
            'total' => count($allStaff),
            'processed' => count($bulkData['processed']),
            'success' => count($bulkData['success']),
            'failed' => count($bulkData['failed']),
            'progress' => round((count($bulkData['processed']) / count($allStaff)) * 100, 2),
            'range_mode' => $rangeMode,
            'range_info' => [
                'start_id' => $bulkData['start_id'],
                'end_id' => $bulkData['end_id']
            ],
            'session_key' => $sessionKey
        ]);
        
    } catch (Exception $e) {
        error_log("Staff processing error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}



// Handle resume check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_resume'])) {
    require_once '../includes/Staff.php';
    
    header('Content-Type: application/json');
    
    try {
        // Get form data
        $year = isset($_POST['year']) ? (int)$_POST['year'] : 0;
        $categoryId = isset($_POST['category']) ? (int)$_POST['category'] : 0;
        $subCategoryId = isset($_POST['subCategory']) ? (int)$_POST['subCategory'] : 0;
        
        // Handle months
        $months = [];
        if (isset($_POST['months'])) {
            if (is_array($_POST['months'])) {
                $months = $_POST['months'];
            } else {
                $months = explode(',', $_POST['months']);
            }
        }
        $months = array_map('trim', $months);
        
        if (empty($months) || $year === 0 || $categoryId === 0 || $subCategoryId === 0) {
            echo json_encode([
                'status' => 'no_session',
                'message' => 'No previous session found'
            ]);
            exit;
        }
        
        $sessionKey = 'bulk_' . md5(serialize([$year, $months, $categoryId, $subCategoryId]));
        
        if (isset($_SESSION[$sessionKey])) {
            $bulkData = $_SESSION[$sessionKey];
            $staff = new Staff();
            $allStaff = $staff->getSixDigitIppisStaff();
            
            echo json_encode([
                'status' => 'resumable',
                'total' => count($allStaff),
                'processed' => count($bulkData['processed']),
                'success' => count($bulkData['success']),
                'failed' => count($bulkData['failed']),
                'progress' => round((count($bulkData['processed']) / count($allStaff)) * 100, 2),
                'message' => 'Found previous session. You can resume from ' . count($bulkData['processed']) . ' of ' . count($allStaff) . ' staff.'
            ]);
        } else {
            echo json_encode([
                'status' => 'no_session',
                'message' => 'No previous session found'
            ]);
        }
        
    } catch (Exception $e) {
        error_log("Resume check error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}
// Handle cancel/reset session
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_session'])) {
    header('Content-Type: application/json');
    
    try {
        if (empty($_POST['session_key'])) {
            throw new Exception("Session key is required");
        }
        
        $sessionKey = $_POST['session_key'];
        
        if (isset($_SESSION[$sessionKey])) {
            unset($_SESSION[$sessionKey]);
            echo json_encode([
                'status' => 'success',
                'message' => 'Session cleared successfully'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Session not found'
            ]);
        }
        
    } catch (Exception $e) {
        error_log("Cancel session error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Handle get_range_stats FIRST, before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['get_range_stats'])) {
    // Make sure no output has been sent yet
    if (headers_sent()) {
        die(json_encode(['status' => 'error', 'message' => 'Headers already sent']));
    }
    
    header('Content-Type: application/json');
    
    try {
        // Check if start_id and end_id are provided
        if (!isset($_GET['start_id']) || !isset($_GET['end_id'])) {
            throw new Exception("Start ID and End ID are required");
        }
        
        $startId = (int)$_GET['start_id'];
        $endId = (int)$_GET['end_id'];
        
        // Validate inputs
        if ($startId <= 0 || $endId <= 0) {
            throw new Exception("Invalid ID range");
        }
        
        if ($startId > $endId) {
            throw new Exception("Start ID cannot be greater than End ID");
        }
        
        $staff = new Staff();
        
        // Check if Staff class has the method
        if (!method_exists($staff, 'getRangeStatistics')) {
            throw new Exception("getRangeStatistics method not found in Staff class");
        }
        
        $stats = $staff->getRangeStatistics($startId, $endId);
        
        if (!$stats) {
            throw new Exception("Failed to retrieve statistics");
        }
        
        echo json_encode([
            'status' => 'success',
            'data' => $stats
        ]);
        
    } catch (Exception $e) {
        error_log("Range stats error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit; // IMPORTANT: Stop script execution here
}

// Handle bulk start with mode
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_bulk'])) {
    header('Content-Type: application/json');

    // DEBUG LOGGING
    error_log("=== START_BULK REQUEST ===");
    error_log("POST data received: " . print_r($_POST, true));
    
    // Check for range_mode specifically
    error_log("range_mode received: " . (isset($_POST['range_mode']) ? $_POST['range_mode'] : 'NOT SET'));
    
    try {
        // Validate required fields
        $required = ['year', 'months', 'category', 'subCategory', 'range_mode'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("The {$field} field is required");
            }
        }

        // Get and validate months
        $months = is_array($_POST['months']) ? $_POST['months'] : explode(',', $_POST['months']);
        $months = array_map('trim', $months);
        
        // Sanitize inputs
        $year = (int)$_POST['year'];
        $categoryId = (int)$_POST['category'];
        $subCategoryId = (int)$_POST['subCategory'];
        $mode = $_POST['range_mode'];
        $startId = isset($_POST['start_id']) ? (int)$_POST['start_id'] : null;
        $endId = isset($_POST['end_id']) ? (int)$_POST['end_id'] : null;
        
        $staff = new Staff();
        $idRange = $staff->getStaffIdRange();
        $minId = $idRange['min_id'];
        $maxId = $idRange['max_id'];
        
        // Handle different modes
        switch($mode) {
            case 'all':
                // Process all staff
                $startId = $minId;
                $endId = $maxId;
                $staffCount = $staff->countSixDigitIppisStaff();
                $firstStaff = $staff->getFirstSixDigitStaffInRange($minId, $maxId);
                $lastStaff = $staff->getLastSixDigitStaffInRange($minId, $maxId);
                break;
                
            case 'range':
                // Custom range
                if (!$startId || !$endId) {
                    throw new Exception("Start ID and End ID are required for range mode");
                }
                
                if ($startId > $endId) {
                    throw new Exception("Start ID cannot be greater than End ID");
                }
                
                if ($startId < $minId) {
                    $startId = $minId;
                }
                
                if ($endId > $maxId) {
                    $endId = $maxId;
                }
                
                $staffCount = $staff->countSixDigitIppisStaffByRange($startId, $endId);
                $firstStaff = $staff->getFirstSixDigitStaffInRange($startId, $endId);
                $lastStaff = $staff->getLastSixDigitStaffInRange($startId, $endId);
                break;
                
            case 'batch':
                // Batch mode
                if (!$startId) {
                    $startId = $minId;
                }
                
                // Note: Batch size is handled client-side, server just gets start and end IDs
                if (!$endId) {
                    throw new Exception("End ID is required for batch mode");
                }
                
                if ($startId > $endId) {
                    throw new Exception("Start ID cannot be greater than End ID");
                }
                
                $staffCount = $staff->countSixDigitIppisStaffByRange($startId, $endId);
                $firstStaff = $staff->getFirstSixDigitStaffInRange($startId, $endId);
                $lastStaff = $staff->getLastSixDigitStaffInRange($startId, $endId);
                break;
                
            default:
                throw new Exception("Invalid range mode selected");
        }
        
        if ($staffCount == 0) {
            throw new Exception("No staff members found in the selected range with valid 6-digit IPPIS numbers");
        }
        
        // Initialize session for progress tracking
        session_regenerate_id(true);
        $_SESSION['bulk_params'] = [
            'year' => $year,
            'months' => $months,
            'category' => $categoryId,
            'subCategory' => $subCategoryId,
            'start_id' => $startId,
            'end_id' => $endId,
            'range_mode' => $mode
        ];
        
        echo json_encode([
            'status' => 'ready',
            'total_staff' => $staffCount,
            'months' => $months,
            'year' => $year,
            'range_mode' => $mode,
            'range_info' => [
                'start_id' => $startId,
                'end_id' => $endId,
                'actual_start' => $firstStaff['Id'] ?? $startId,
                'actual_end' => $lastStaff['Id'] ?? $endId,
                'min_id' => $minId,
                'max_id' => $maxId
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Bulk start error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// ============================================
// REGULAR PAGE LOAD
// ============================================

require_once '../includes/admin_header.php';


$payslip = new Payslip();
$staff = new Staff();
$years = $payslip->getDistinctYears();
$months = ['January', 'February', 'March', 'April', 'May', 'June', 
           'July', 'August', 'September', 'October', 'November', 'December'];
$categories = $payslip->getDistinctCategories();

// Get staff statistics
$totalStaff = $staff->countSixDigitIppisStaff();
$idRange = $staff->getStaffIdRange();
$minId = $idRange['min_id'];
$maxId = $idRange['max_id'];

// Get recent staff for suggestions
$recentStaff = $staff->getRecentSixDigitStaff(10);

// Set default values
$year = date('Y');
$defaultStartId = $minId;
$defaultEndId = min($minId + 99, $maxId); // Default 100 staff batch
?>
