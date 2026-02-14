<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../admin/includes/config.php';
require_once '../admin/includes/Staff.php';

$db = new Database();
$staff = new Staff($db);

// Check if staff is logged in
if (!$staff->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Get staff data
$staffData = $staff->getStaffById($_SESSION['staff_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip System - Staff Dashboard</title>
    
    <!-- CSS Imports - Use CDN instead of local file for reliability -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        /* Your existing styles remain the same */
        .logo {
            height: 50px;
            width: auto;
            transition: all 0.3s ease;
        }
        .text-gradient {
            background: linear-gradient(90deg, #fff, #e6ffe6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            font-weight: 600;
        }
        .hover-underline-animation {
            position: relative;
        }
        .hover-underline-animation::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background-color: #fff;
            transition: width 0.3s ease;
        }
        .hover-underline-animation:hover::after {
            width: 100%;
        }
        .hover-item {
            transition: all 0.2s ease;
            border-radius: 4px;
            padding: 8px 12px;
            margin: 2px 8px;
        }
        .hover-item:hover {
            background-color: rgba(0, 100, 0, 0.1) !important;
            transform: translateX(5px);
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .shadow-lg {
            box-shadow: 0 10px 20px rgba(0, 80, 0, 0.2);
        }
        .dashboard-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 10px;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 80, 0, 0.25);
        }
        .card-icon {
            font-size: 2rem;
            margin-bottom: 15px;
        }
        @media (max-width: 992px) {
            .navbar-collapse {
                background-color: rgba(0, 100, 0, 0.95);
                padding: 15px;
                border-radius: 10px;
                margin-top: 10px;
            }
            .nav-item {
                margin: 5px 0;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success p-2 shadow-lg">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="dashboard.php">
                <img src="../admin/img/UCHLOGO.png" alt="Company Logo" class="logo me-2 pulse-animation">
                <span class="text-gradient">Payslip Staff Portal</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" 
                    aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav ms-auto">
                    <!-- <li class="nav-item">
                        <a class="nav-link mx-2 hover-underline-animation active" href="dashboard.php">
                            <i class="bi bi-house-door-fill me-1"></i> Dashboard
                        </a>
                    </li> -->
                    <!-- <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle mx-2 hover-underline-animation" href="#" id="staffDropdown" 
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-people-fill me-1"></i> Staff Management
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="staffDropdown">
                            <li><a class="dropdown-item hover-item" href="../staff/add_staff.php">
                                <i class="bi bi-person-plus me-2 text-primary"></i>Add Staff
                            </a></li>
                            <li><a class="dropdown-item hover-item" href="../staff/manage_staff.php">
                                <i class="bi bi-person-lines-fill me-2 text-primary"></i>Manage Staff
                            </a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle mx-2 hover-underline-animation" href="#" id="payslipDropdown" 
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-file-earmark-text-fill me-1"></i> Payslips
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="payslipDropdown">
                        <li><a class="dropdown-item hover-item" href="../payslip/send_payslips.php">
                                <i class="bi bi-send me-2 text-primary"></i>Send Payslips
                            </a></li>
                            <li><a class="dropdown-item hover-item" href="../payslip/upload_payslip.php">
                                <i class="bi bi-upload me-2 text-primary"></i>Upload Payslips
                            </a></li>
                            <li><a class="dropdown-item hover-item" href="../payslip/manage_payslips.php">
                                <i class="bi bi-folder me-2 text-primary"></i>Manage Payslips
                            </a></li>
                           
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle mx-2 hover-underline-animation" href="#" id="staffDropdown" 
       role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-tags-fill me-1"></i> Category Management
    </a>
    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="staffDropdown">
        <li>
            <a class="dropdown-item hover-item" href="../category/add_category.php">
                <i class="bi bi-plus-circle me-2 text-primary"></i> Add Category
            </a>
        </li>
        <li>
            <a class="dropdown-item hover-item" href="../subcategory/add_subcategory.php">
                <i class="bi bi-plus-square me-2 text-primary"></i> Add Sub-Category
            </a>
        </li> -->
        <!-- <li>
            <a class="dropdown-item hover-item" href="../category/manage_category.php">
                <i class="bi bi-gear me-2 text-primary"></i> Manage Category
            </a>
        </li>
        <li>
            <a class="dropdown-item hover-item" href="../subcategory/manage_subcategory.php">
                <i class="bi bi-tools me-2 text-primary"></i> Manage Sub-Category
            </a>
        </li> -->
        <li class="nav-item">
                    <form id="logoutForm" action="logout.php" method="post" class="d-inline">
                        <button type="submit" class="nav-link dropdown-toggle mx-2 hover-underline-animation active">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </button>
                    </form>
                </li>
    </ul>
            </div>
        </div>
    </nav>

    <!-- <div class="container mt-4">
         Welcome Section 
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card bg-light">
                    <div class="card-body">
                        <p class="card-text">
                            <strong>Username:</strong> <?= htmlspecialchars($adminData['Username']) ?><br>
                        </p>
                        <a href="profile.php" class="btn btn-primary">
                            <i class="bi bi-person-circle me-1"></i> View Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div> -->

    <!-- JavaScript - Correct order with all dependencies -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
    
    <script>
    // Initialize dropdowns explicitly
    document.addEventListener('DOMContentLoaded', function() {
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
            return new bootstrap.Dropdown(dropdownToggleEl);
        });
        
        // Add active class to nav items
        document.querySelectorAll('.nav-link').forEach(function(link) {
            if (link.href === window.location.href) {
                link.classList.add('active');
            }
        });
    });
    </script>
    <script>
document.getElementById('logoutForm').addEventListener('submit', function(e) {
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
            e.target.submit();
        }
    });
});
</script>
</body>
</html>
