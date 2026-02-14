<?php
require_once '../includes/config.php';
require_once '../includes/admin_header.php';
require_once '../includes/Admin.php';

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
$admins = $admin->getAllAdmins();
$popup_script = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $admin_level = intval($_POST['admin_level']);
    
    // Validate input
    if (empty($username) || empty($password)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Username and password cannot be empty',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif ($password !== $confirm_password) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Passwords do not match',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif ($admin->usernameExists($username)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Username already exists',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif ($admin->addAdmin($username, $password, $admin_level)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Success!',
                text: 'Admin added successfully',
                icon: 'success',
                confirmButtonText: 'OK'
            }).then(() => { window.location.href = 'add_admin.php'; });
        </script>";
    } else {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Failed to add admin',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    }
}

echo $popup_script;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background-color: #f8f9fa;
        }
        .form-container {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            margin: 30px auto;
        }
        .form-title {
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 600;
        }
        .required-field::after {
            content: " *";
            color: red;
        }
        .badge-admin {
            background-color: #0dcaf0;
            color: #000;
        }
        .badge-superadmin {
            background-color: #ffc107;
            color: #000;
        }
    </style>
</head>
<body>
<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-header text-black d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Admin Management</h5>
            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                <i class="bi bi-plus-circle me-1"></i> Add Admin
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="80" class="text-center">ID</th>
                            <th>Username</th>
                            <th>Account Type</th>
                            <th>Registration Date</th>
                            <th width="120" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($admins as $admin): ?>
                        <tr>
                            <td class="text-center"><?= htmlspecialchars($admin['Id']) ?></td>
                            <td><?= htmlspecialchars($admin['Username']) ?></td>
                            <td>
                                <span class="badge <?= $admin['admin_level'] == 2 ? 'badge-superadmin' : 'badge-admin' ?>">
                                    <?= $admin['admin_level'] == 2 ? 'Super Admin' : 'Admin' ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y', strtotime($admin['RegDate'])) ?></td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button class="btn btn-outline-warning" title="Edit" 
                                            onclick="setEditData(<?= $admin['Id'] ?>, '<?= addslashes($admin['Username']) ?>', <?= $admin['admin_level'] ?>)"
                                            data-bs-toggle="modal" data-bs-target="#editAdminModal">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <?php if ($admin['Id'] != $_SESSION['admin_id']): ?>
                                    <button class="btn btn-outline-danger" title="Delete" 
                                            onclick="confirmDelete(<?= $admin['Id'] ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Admin Modal -->
<div class="modal fade" id="addAdminModal" tabindex="-1" aria-labelledby="addAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addAdminModalLabel">Add New Admin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="add_admin.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    <div class="mb-3">
                        <label for="admin_level" class="form-label">Admin Type</label>
                        <select class="form-select" id="admin_level" name="admin_level" required>
                            <option value="1">Admin</option>
                            <option value="2">Super Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Add Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Admin Modal -->
<div class="modal fade" id="editAdminModal" tabindex="-1" aria-labelledby="editAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="editAdminModalLabel">Edit Admin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="edit_admin.php" method="POST">
                <input type="hidden" id="editAdminId" name="adminId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editUsername" class="form-label">Username</label>
                        <input type="text" class="form-control" id="editUsername" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="editPassword" class="form-label">New Password (leave blank to keep current)</label>
                        <input type="password" class="form-control" id="editPassword" name="password">
                    </div>
                    <div class="mb-3">
                        <label for="editAdminLevel" class="form-label">Admin Type</label>
                        <select class="form-select" id="editAdminLevel" name="admin_level" required>
                            <option value="1">Admin</option>
                            <option value="2">Super Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Update Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Function to populate edit modal
function setEditData(id, username, adminLevel) {
    document.getElementById('editAdminId').value = id;
    document.getElementById('editUsername').value = username;
    document.getElementById('editAdminLevel').value = adminLevel;
}

// Delete confirmation
function confirmDelete(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'delete_admin.php?id=' + id;
        }
    });
}
</script>

<?= $popup_script ?>
</body>
</html>