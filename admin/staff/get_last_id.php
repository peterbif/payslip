<?php
require_once '../includes/config.php';
require_once '../includes/Staff.php';

header('Content-Type: application/json');

try {
    $staff = new Staff();
    $stats = $staff->getStaffStats(); // This now returns an array with both values
    
    echo json_encode([
        'success' => true,
        'lastId' => $stats['lastId'],
        'totalStaff' => $stats['totalStaff']
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}