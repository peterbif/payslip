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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $adminId = intval($_POST['adminId']);
    $username = trim($_POST['username']);
    $password = !empty(trim($_POST['password'])) ? trim($_POST['password']) : null;
    $admin_level = intval($_POST['admin_level']);
    
    // Validate input
    if (empty($username)) {
        $popup_script = "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <script>
                Swal.fire({
                    title: 'Error!',
                    text: 'Username cannot be empty',
                    icon: 'error',
                    confirmButtonText: 'OK'
                }).then(() => { history.back(); });
            </script>";
    } elseif ($admin->usernameExists($username, $adminId)) {
        $popup_script = "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <script>
                Swal.fire({
                    title: 'Error!',
                    text: 'Username already exists',
                    icon: 'error',
                    confirmButtonText: 'OK'
                }).then(() => { history.back(); });
            </script>";
    } else {
        if ($admin->updateAdmin($adminId, $username, $admin_level, $password)) {
            $popup_script = "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
                <script>
                    Swal.fire({
                        title: 'Success!',
                        text: 'Admin updated successfully',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => { window.location.href = 'add_admin.php'; });
                </script>";
        } else {
            $popup_script = "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
                <script>
                    Swal.fire({
                        title: 'Error!',
                        text: 'Failed to update admin',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    }).then(() => { history.back(); });
                </script>";
        }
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