<?php
require_once '../includes/config.php';
require_once '../includes/Admin.php';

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
$popup_script = "";

if (isset($_GET['id'])) {
    $adminId = intval($_GET['id']);
    
    // Prevent deleting yourself
    if ($adminId == $_SESSION['admin_id']) {
        $popup_script = "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <script>
                Swal.fire({
                    title: 'Error!',
                    text: 'You cannot delete your own account',
                    icon: 'error',
                    confirmButtonText: 'OK'
                }).then(() => { window.location.href = 'add_admin.php'; });
            </script>";
    } elseif ($admin->deleteAdmin($adminId)) {
        $popup_script = "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <script>
                Swal.fire({
                    title: 'Success!',
                    text: 'Admin deleted successfully',
                    icon: 'success',
                    confirmButtonText: 'OK'
                }).then(() => { window.location.href = 'add_admin.php'; });
            </script>";
    } else {
        $popup_script = "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <script>
                Swal.fire({
                    title: 'Error!',
                    text: 'Failed to delete admin',
                    icon: 'error',
                    confirmButtonText: 'OK'
                }).then(() => { window.location.href = 'add_admin.php'; });
            </script>";
    }
} else {
    $popup_script = "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                title: 'Error!',
                text: 'Invalid admin ID',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { window.location.href = 'add_admin.php'; });
        </script>";
}

// Output the HTML with SweetAlert included
echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Admin</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>';

echo $popup_script;

echo '</body>
</html>';
?>