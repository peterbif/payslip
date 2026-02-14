<?php
require_once 'config.php';
require_once 'Admin.php';

$admin = new Admin();

if (!$admin->isLoggedIn()) {
    header('Location: ' . ADMIN_URL . '/login.php');
    exit;
}

$isSuperAdmin = ($_SESSION['admin_level'] ?? 0) == 2;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip System - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        /* Your existing styles remain unchanged */
        .logo { height: 50px; width: auto; transition: all 0.3s ease; }
        .text-gradient {
            background: linear-gradient(90deg, #fff, #e6ffe6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            font-weight: 600;
        }
        .admin-badge {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            font-weight: bold;
        }
        .superadmin-badge { background-color: #ffc107; color: #000; }
        .admin-badge { background-color: #0dcaf0; color: #000; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success p-2 shadow-lg">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="dashboard.php">
                <img src="../img/UCHLOGO.png" alt="Company Logo" class="logo me-2 pulse-animation">
                <span class="text-gradient">Payslip Admin Portal</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" 
                    aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link mx-2 hover-underline-animation active" href="../dashboard.php">
                            <i class="bi bi-house-door-fill me-1"></i> Dashboard
                        </a>
                    </li>
                    
                    <!-- STAFF MANAGEMENT - For both admin and superadmin -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle mx-2 hover-underline-animation" href="#" id="staffDropdown" 
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-people-fill me-1"></i> Staff
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="staffDropdown">
                            <li><a class="dropdown-item hover-item" href="../staff/add_staff.php">
                                <i class="bi bi-person-plus me-2 text-primary"></i> Add Staff
                            </a></li>
                            <li><a class="dropdown-item hover-item" href="../staff/manage_staff.php">
                                <i class="bi bi-person-lines-fill me-2 text-primary"></i> Manage Staff
                            </a></li>
                        </ul>
                    </li>
                    
                    <!-- PAYSLIP MANAGEMENT - Different options based on admin level -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle mx-2 hover-underline-animation" href="#" id="payslipDropdown" 
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-file-earmark-text-fill me-1"></i> Payslips
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="payslipDropdown">
                            <li><a class="dropdown-item hover-item" href="../payslip/send_payslips.php">
                                <i class="bi bi-send me-2 text-primary"></i> Send Payslips
                            </a></li>
                            <?php if ($isSuperAdmin): ?>
                                <li><a class="dropdown-item hover-item" href="../payslip/send_bulk_payslips.php">
                                <i class="bi bi-send me-2 text-primary"></i> Send Bulk Payslips
                            </a></li>
                            <li><a class="dropdown-item hover-item" href="../payslip/upload_payslip.php">
                                <i class="bi bi-upload me-2 text-primary"></i> Upload Payslips
                            </a></li>
                            <li><a class="dropdown-item hover-item" href="../payslip/manage_payslips.php">
                                <i class="bi bi-folder me-2 text-primary"></i> Manage Payslips
                            </a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    
                    <!-- CATEGORY MANAGEMENT - Only for superadmin -->
                    <?php if ($isSuperAdmin): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle mx-2 hover-underline-animation" href="#" id="categoryDropdown" 
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-tags-fill me-1"></i> Categories
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="categoryDropdown">
                            <li><a class="dropdown-item hover-item" href="../category/add_category.php">
                                <i class="bi bi-plus-circle me-2 text-primary"></i> Add Category
                            </a></li>
                            <li><a class="dropdown-item hover-item" href="../subcategory/add_subcategory.php">
                                <i class="bi bi-plus-square me-2 text-primary"></i> Add Sub-Category
                            </a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                    
                    <!-- LOGOUT - For both -->
                    
                <li class="nav-item">
                    <a class="nav-link mx-2 hover-underline-animation" href="#" id="logoutBtn">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                </li>


                    
                    <!-- Admin type badge -->
                    <li class="nav-item">
                        <span class="admin-badge <?php echo $isSuperAdmin ? 'superadmin-badge' : 'admin-badge'; ?>">
                            <?php echo $isSuperAdmin ? 'Super Admin' : 'Admin'; ?>
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Your existing scripts remain the same -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
            return new bootstrap.Dropdown(dropdownToggleEl);
        });
        
        document.querySelectorAll('.nav-link').forEach(function(link) {
            if (link.href === window.location.href) {
                link.classList.add('active');
            }
        });
         // Logout functionality
    document.getElementById('logoutBtn').addEventListener('click', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Logout?',
            text: 'Are you sure you want to log out?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, log out'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to logout.php
                window.location.href = '../logout.php';
            }
        });
    });
    });
    </script>
</body>
</html>