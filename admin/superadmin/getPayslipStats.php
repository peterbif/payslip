<?php
require_once '../includes/config.php';
require_once '../includes/Admin.php';

$admin = new Admin();
$period = $_GET['period'] ?? 'monthly';

// Validate period
$validPeriods = ['daily', 'weekly', 'monthly'];
if (!in_array($period, $validPeriods)) {
    $period = 'monthly';
}

$stats = $admin->getPayslipEmailStats($period);

// Ensure we're returning numbers, not strings
$stats['success_count'] = (int)($stats['success_count'] ?? 0);
$stats['failed_count'] = (int)($stats['failed_count'] ?? 0);

header('Content-Type: application/json');
echo json_encode($stats);
?>