<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/Admin.php';
require_once __DIR__ . '/../includes/ActivityLogger.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if superadmin is logged in
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_level'] ?? 0) != 2) {
    header('Location: ../login.php');
    exit;
}

$admin = new Admin();
$logger = new ActivityLogger();

if (isset($_GET['id'])) {
    $adminId = (int)$_GET['id'];
    
    try {
        // Get admin info before deletion for logging
        $adminToDelete = $admin->getAdminById($adminId);
        if (!$adminToDelete) {
            throw new Exception('Admin not found');
        }

        // Prevent deleting self
        if ($adminId == $_SESSION['admin_id']) {
            throw new Exception('You cannot delete your own account');
        }

        // Delete the admin
        if ($admin->deleteAdmin($adminId)) {
            // Log the deletion
            $logger->logOperation(
                $_SESSION['admin_id'],
                $_SESSION['username'],
                $_SESSION['admin_level'],
                'delete_admin',
                [
                    'deleted_admin_id' => $adminId,
                    'deleted_username' => $adminToDelete['Username'],
                    'deleted_by' => $_SESSION['username']
                ]
            );

            // Set success message in session
            $_SESSION['delete_message'] = [
                'status' => 'success',
                'message' => 'Admin deleted successfully'
            ];
        } else {
            throw new Exception('Failed to delete admin');
        }
    } catch (Exception $e) {
        // Set error message in session
        $_SESSION['delete_message'] = [
            'status' => 'error',
            'message' => $e->getMessage()
        ];
    }
} else {
    $_SESSION['delete_message'] = [
        'status' => 'error',
        'message' => 'Invalid request'
    ];
}

// Redirect back to admin management page
header('Location: add_admin.php');
exit;
?>