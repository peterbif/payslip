<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/Admin.php';
require_once __DIR__ . '/../includes/ActivityLogger.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if superadmin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

// Only allow superadmins to access this page
if (($_SESSION['admin_level'] ?? 0) != 2) {
    header('Location: ../dashboard.php');
    exit;
}

$admin = new Admin();
$logger = new ActivityLogger();
$popup_script = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // Validate required fields
        if (empty($_POST['adminId']) || empty($_POST['username'])) {
            throw new Exception('All required fields must be filled');
        }

        $adminId = (int)$_POST['adminId'];
        
        // Get original admin data
        $originalAdmin = $admin->getAdminById($adminId);
        if (!$originalAdmin) {
            throw new Exception('Admin not found');
        }

        $username = trim($_POST['username']);
        $password = !empty(trim($_POST['password'])) ? trim($_POST['password']) : null;
        $admin_level = (int)$_POST['admin_level'];
        $is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : $originalAdmin['is_active'];

        // Check username availability
        if ($admin->usernameExists($username, $adminId)) {
            throw new Exception('Username already exists');
        }

        // Prevent demoting or deactivating the last superadmin
        if ($originalAdmin['admin_level'] == 2) {
            $superadminCount = $admin->countAdminsByLevel(2);
            
            if ($admin_level != 2 && $superadminCount <= 1) {
                throw new Exception('Cannot demote the last superadmin');
            }
            
            if ($is_active == 0 && $superadminCount <= 1) {
                throw new Exception('Cannot deactivate the last superadmin');
            }
        }

        // Update admin
        $updateResult = $admin->updateAdmin($adminId, $username, $admin_level, $is_active, $password);
        
        if (!$updateResult) {
            throw new Exception('Failed to update admin');
        }

        // Log the operation
        $logger->logOperation(
            $_SESSION['admin_id'],
            $_SESSION['username'],
            $_SESSION['admin_level'],
            'update_admin',
            [
                'admin_id' => $adminId,
                'original_username' => $originalAdmin['Username'],
                'changes' => [
                    'username' => $username,
                    'admin_level' => $admin_level,
                    'is_active' => $is_active,
                    'password_changed' => ($password ? 'yes' : 'no')
                ],
                'changed_by' => $_SESSION['username']
            ]
        );

        $popup_script = "<script>
            Swal.fire({
                title: 'Success!',
                text: 'Admin updated successfully',
                icon: 'success',
                confirmButtonText: 'OK'
            }).then(() => { window.location.href = 'add_admin.php'; });
        </script>";

    } catch (Exception $e) {
        error_log("Admin update error: " . $e->getMessage());
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: '" . addslashes($e->getMessage()) . "',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    }
}

// Output the HTML
echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Admin</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>';

echo $popup_script;

echo '</body>
</html>';
?>