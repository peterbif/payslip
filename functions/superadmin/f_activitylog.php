<?php
require_once '../includes/config.php';
require_once '../includes/ActivityLogger.php';

// Check if user is superadmin
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_level'] != 2) {
    header('Location: ../login.php');
    exit;
}

$logger = new ActivityLogger();

// Handle export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    $logger->exportToCSV($_GET);
}

// Get statistics
$stats = $logger->getStatistics(30);
$topAdmins = $logger->getTopAdmins(5, 30);

// Check if enhanced features are available
$hasEnhancedColumns = false;
try {
    // Try to access modules - if successful, enhanced features exist
    if (method_exists($logger, 'getModules')) {
        $modules = $logger->getModules();
        $hasEnhancedColumns = true;
    }
} catch (Exception $e) {
    $modules = [];
    $hasEnhancedColumns = false;
}

// Setup filters
$filters = [
    'search_admin' => $_GET['search_admin'] ?? '',
    'activity_type' => $_GET['activity_type'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'ip_address' => $_GET['ip_address'] ?? ''
];

if ($hasEnhancedColumns) {
    $filters['severity'] = $_GET['severity'] ?? '';
    $filters['module'] = $_GET['module'] ?? '';
}

// Pagination
$per_page = $_GET['per_page'] ?? 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);

// Get logs
$total_logs = $logger->countActivityLogs($filters);
$total_pages = ceil($total_logs / $per_page);
$logs = $logger->getActivityLogs($per_page, ($page - 1) * $per_page, $filters);

// Get activity by date for chart
$activityByDate = $logger->getActivityByDate(7);
require_once '../includes/admin_header.php';
?>