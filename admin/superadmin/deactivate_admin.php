<?php
require_once '../includes/config.php';
require_once '../includes/Admin.php';
require_once '../includes/ActivityLogger.php';

// Start session and check permissions
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_level'] ?? 0) != 2) {
    header('Location: ../login.php');
    exit;
}

$admin = new Admin();
$logger = new ActivityLogger();

if (isset($_GET['id'])) {
    $adminId = (int)$_GET['id'];
    
    try {
        if ($admin->deactivateAdmin($adminId)) {
            // Log the activity
            $logger->logOperation(
                $_SESSION['admin_id'],
                $_SESSION['username'],
                $_SESSION['admin_level'],
                'deactivate_admin',
                ['admin_id' => $adminId]
            );
            
            header('Location: add_admin.php?success=1');
            exit;
        }
    } catch (Exception $e) {
        header('Location: add_admin.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

header('Location: add_admin.php?error=Invalid request');
exit;
?>