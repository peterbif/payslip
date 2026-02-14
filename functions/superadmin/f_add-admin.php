<?php
require_once '../includes/config.php';
require_once '../includes/admin_header.php';
require_once '../includes/Admin.php';
require_once '../includes/ActivityLogger.php';

// Check if superadmin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

// Only allow superadmins to access this page
if (($_SESSION['admin_level'] ?? 0) != 2) {
    header('Location: ../login.php');
    exit;
}

$admin = new Admin();
$logger = new ActivityLogger();

// Search and filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// Build query conditions
$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "(Username LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($status_filter !== '') {
    $conditions[] = "is_active = :status";
    $params[':status'] = $status_filter;
}

if ($type_filter !== '') {
    $conditions[] = "admin_level = :type";
    $params[':type'] = $type_filter;
}

// Pagination settings
$records_per_page = 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, $current_page);
$offset = ($current_page - 1) * $records_per_page;

// Get total count using Admin class method
$total_records = $admin->countAdmins($conditions, $params);
$total_pages = ceil($total_records / $records_per_page);


// Get paginated data using Admin class method
$admins = $admin->getAdminsPaginated($conditions, $params, $records_per_page, $offset);

// Get stats for dashboard
$total_admins = $admin->getCount('admin');
$active_admins = $admin->countActiveAdminsByLevel(1) + $admin->countActiveAdminsByLevel(2);
$super_admins = $admin->countAdminsByLevel(2);
$recent_activities = $admin->getRecentActivities(5);


$popup_script = "";
$isEditMode = false;
$adminData = ['is_active' => 1, 'admin_level' => 1];

// Check if we're editing an existing admin
if (isset($_GET['edit_id'])) {
    $adminData = $admin->getAdminById($_GET['edit_id']);
    if (!$adminData) {
        $_SESSION['delete_message'] = [
            'status' => 'error',
            'message' => 'Admin not found'
        ];
        header('Location: add_admin.php');
        exit;
    }
    $isEditMode = true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $admin_level = intval($_POST['admin_level']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $adminId = isset($_POST['adminId']) ? intval($_POST['adminId']) : null;

    // Log the operation
    $logger->logOperation(
        $_SESSION['admin_id'],
        $_SESSION['username'],
        $_SESSION['admin_level'],
        $isEditMode ? 'update_admin' : 'add_admin',
        [
            'username' => $username,
            'admin_level' => $admin_level == 2 ? 'superadmin' : 'admin',
            'is_active' => $is_active ? 'active' : 'inactive'
        ]
    );
    
    // Validate input
    if (empty($username)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Username cannot be empty',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif (!$isEditMode && (empty($password) || $password !== $confirm_password)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: '".(empty($password) ? 'Password cannot be empty' : 'Passwords do not match')."',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif ($admin->usernameExists($username, $adminId)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Username already exists',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } else {
        // Handle add or update
        if ($isEditMode) {
            // For edit, only update password if provided
            $result = $admin->updateAdmin(
                $adminId,
                $username,
                $admin_level,
                $is_active,
                !empty($password) ? $password : null
            );
            $successMessage = 'Admin updated successfully';
        } else {
            $result = $admin->addAdmin($username, $password, $admin_level, $is_active);
            $successMessage = 'Admin added successfully';
        }

        if ($result) {
            $popup_script = "<script>
                Swal.fire({
                    title: 'Success!',
                    text: '$successMessage',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    willClose: () => {
                        // Reload with current filters
                        const url = new URL(window.location.href);
                        window.location.href = url.pathname + url.search;
                    }
                });
            </script>";
        } else {
            $popup_script = "<script>
                Swal.fire({
                    title: 'Error!',
                    text: 'Failed to " . ($isEditMode ? 'update' : 'add') . " admin',
                    icon: 'error',
                    confirmButtonText: 'OK'
                }).then(() => { history.back(); });
            </script>";
        }
    }
}

// Display delete message if exists
if (isset($_SESSION['delete_message'])) {
    $popup_script = "<script>
        Swal.fire({
            title: '" . ($_SESSION['delete_message']['status'] == 'success' ? 'Success!' : 'Error!') . "',
            text: '" . addslashes($_SESSION['delete_message']['message']) . "',
            icon: '" . $_SESSION['delete_message']['status'] . "',
            confirmButtonText: 'OK',
            willClose: () => {
                // Reload with current filters
                const url = new URL(window.location.href);
                window.location.href = url.pathname + url.search;
            }
        });
    </script>";
    unset($_SESSION['delete_message']);
}

echo $popup_script;
?>