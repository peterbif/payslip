<?php
require_once '../includes/config.php';
require_once '../includes/Admin.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

$admin = new Admin();

// Enhanced permission check
if (!$admin->isLoggedIn()) {
    error_log("Not logged in - redirecting to login");
    header('Location: ../login.php');
    exit;
}

if ($_SESSION['admin_level'] != 2) {
    error_log("Access denied for admin level: " . $_SESSION['admin_level']);
    header('Location: dashboard.php');
    exit;
}

// Get admin data
 $adminData = $admin->getAdminById($_SESSION['admin_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip System - Admin Dashboard</title>
    
    <!-- CSS Imports - Use CDN instead of local file for reliability -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
         <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker@3.1/daterangepicker.css" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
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
        /* Stats Cards */
.stats-card-success {
    background-color: rgba(40, 167, 69, 0.1);
    border-left: 4px solid #28a745;
}

.stats-card-danger {
    background-color: rgba(220, 53, 69, 0.1);
    border-left: 4px solid #dc3545;
}

.stats-card-info {
    background-color: rgba(23, 162, 184, 0.1);
    border-left: 4px solid #17a2b8;
}

/* Error message tooltip */
.error-tooltip {
    position: relative;
    cursor: pointer;
}

.error-tooltip:hover::after {
    content: attr(data-error);
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    background: #dc3545;
    color: white;
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    white-space: nowrap;
    z-index: 100;
}
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success p-2 shadow-lg">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="dashboard.php">
                <img src="../../admin/img/UCHLOGO.png" alt="Company Logo" class="logo me-2 pulse-animation">
                <span class="text-gradient">Payslip Admin Portal</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" 
                    aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link mx-2 hover-underline-animation active" href="dashboard.php">
                            <i class="bi bi-house-door-fill me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item dropdown">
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
                            <li><a class="dropdown-item hover-item" href="../payslip/send_bulks_payslips.php">
                                <i class="bi bi-send me-2 text-primary"></i> Send Bulk Payslips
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
        </li>
    </ul>
</li>

<li class="nav-item">
    <a class="nav-link mx-2 hover-underline-animation" href="#" id="logoutBtn">
        <i class="bi bi-box-arrow-right me-1"></i> Logout
    </a>
</li>
                </ul>
            </div>
        </div>
    </nav>


    <div class="container mt-4">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card dashboard-card bg-white border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-1 text-success">Welcome back, <?= htmlspecialchars($adminData['Username']) ?></h4>
                            <p class="text-muted mb-0"><?= date('l, F j, Y') ?></p>
                        </div>
                        <div class="avatar avatar-lg bg-success bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-person-check-fill text-success fs-3"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <?php
        // Get counts from database
        $staffCount = $admin->getCount('staff');
        $payslipCount = $admin->getCount('upload_payslip');
        $adminCount = $admin->getCount('admin');
        ?>
        
        <!-- Staff Count Card -->
       <div class="col-md-6 col-lg-4 mb-4">
    <div class="card dashboard-card border-0 bg-primary bg-opacity-10">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-2 text-primary">Total Staff</h6>
                    <h2 class="mb-0"><?= $staffCount ?></h2>
                </div>
               <div class="d-flex align-items-center justify-content-center rounded-circle shadow-sm"
     style="width: 60px; height: 60px; background-color: rgba(13, 110, 253, 0.2);">
    <i class="bi bi-people-fill text-primary" style="font-size: 1.5rem;"></i>
</div>
            </div>
            <div class="mt-3">
                <a href="../staff/manage_staff.php" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-people me-1"></i> Manage Staff
                </a>
            </div>
        </div>
    </div>
</div>
        <!-- Payslip Count Card -->
       <div class="col-md-6 col-lg-4 mb-4">
    <div class="card dashboard-card border-0 bg-info bg-opacity-10">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-2 text-info">Total Payslips</h6>
                    <h2 class="mb-0"><?= $payslipCount ?></h2>
                </div>
               <div class="d-flex align-items-center justify-content-center rounded-circle shadow-sm"
     style="width: 60px; height: 60px; background-color: rgba(13, 202, 240, 0.2);">
    <i class="bi bi-file-earmark-text-fill text-info" style="font-size: 1.5rem;"></i>
</div>
            </div>
            <div class="mt-3">
                <a href="../payslip/manage_payslips.php" class="btn btn-sm btn-outline-info w-100">
                    <i class="bi bi-file-earmark-text me-1"></i> Manage Payslips
                </a>
            </div>
        </div>
    </div>
</div>
        
        <!-- Quick Actions Card -->
<!--     <div class="col-md-6 col-lg-4 mb-4">-->
<!--    <div class="card dashboard-card border-0 bg-success bg-opacity-10">-->
<!--        <div class="card-body p-4">-->
<!--            <div class="d-flex justify-content-between align-items-center mb-3">-->
<!--                <div>-->
<!--                    <h6 class="mb-2 text-success">Quick Actions</h6>-->
                    <!--<h2 class="mb-0"><?= $adminCount ?></h2>-->
<!--                </div>-->
                
<!--                <div class="d-flex align-items-center justify-content-center rounded-circle" -->
<!--                     style="width: 60px; height: 60px; background-color: rgba(25, 135, 84, 0.2);">-->
<!--                    <i class="bi bi-lightning-charge-fill text-success" style="font-size: 1.5rem;"></i>-->
<!--                </div>-->
<!--            </div>-->
<!--            <div class="d-flex gap-2 mt-3">-->
<!--                <a href="staff/add_staff.php" class="btn btn-sm btn-outline-success flex-grow-1">-->
<!--                    <i class="bi bi-person-plus me-2"></i> Add New Staff-->
<!--                </a>-->
<!--                <a href="payslip/upload_payslip.php" class="btn btn-sm btn-outline-success flex-grow-1">-->
<!--                    <i class="bi bi-cloud-arrow-up-fill me-2"></i> Upload Payslip-->
<!--                </a>-->
<!--            </div>-->
<!--        </div>-->
<!--    </div>-->
<!--</div>-->

        <!-- Admin Count Card -->
    <div class="col-md-6 col-lg-4 mb-4">
    <div class="card dashboard-card border-0 bg-danger bg-opacity-10">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-2 text-danger">Total Admins</h6>
                    <h2 class="mb-0"><?= $adminCount ?></h2>
                </div>
                <div class="d-flex align-items-center justify-content-center rounded-circle" 
                     style="width: 60px; height: 60px; background-color: rgba(220, 53, 69, 0.2);">
                    <i class="bi bi-shield-lock text-danger" style="font-size: 1.5rem;"></i>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <a href="add_admin.php" class="btn btn-sm btn-outline-danger flex-grow-1">
                    <i class="bi bi-plus-circle me-1"></i> Add Admin
                </a>
                <a href="activity_log.php" class="btn btn-sm btn-outline-danger flex-grow-1">
                    <i class="bi bi-clock-history me-1"></i> Logs
                </a>
            </div>
        </div>
    </div>
</div>



<!-- Payslip Email Statistics Section -->
<!-- Redesigned Modern Payslip Email Analytics -->
<!-- Modern Payslip Email Analytics Dashboard -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 py-3">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                    <div class="mb-2 mb-md-0">
                        <h5 class="mb-0 text-dark fw-semibold">
                            <i class="bi bi-send-check text-primary me-2"></i>Payslip Email Analytics
                        </h5>
                        <p class="small text-muted mb-0">Track and analyze payslip email delivery performance</p>
                    </div>
                    
                    <div class="d-flex flex-column flex-md-row gap-2">
                        <div class="input-group input-group-sm" style="width: 220px;">
                            <span class="input-group-text bg-white"><i class="bi bi-calendar"></i></span>
                            <input type="text" class="form-control date-range-picker" id="dateRangePicker" placeholder="Select date range">
                        </div>
                        <button class="btn btn-sm btn-primary" id="applyFilterBtn">
                            <i class="bi bi-funnel me-1"></i> Apply
                        </button>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <!-- Stats Overview Cards -->
                <div class="row g-3 mb-4" id="statsContainer">
                    <?php
                        $stats = $admin->getPayslipEmailStats('monthly');
                        $successCount = $stats['success_count'] ?? 0;
                        $failedCount = $stats['failed_count'] ?? 0;
                        $total = $successCount + $failedCount;
                        $successRate = $total > 0 ? round(($successCount / $total) * 100) : 0;
                    ?>
                    
                    <!-- Success Rate Card -->
                    <div class="col-md-3">
                        <div class="card border-0 bg-primary bg-opacity-10 h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 p-2 rounded-3 me-3">
                                        <i class="bi bi-check-all text-primary fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">Success Rate</h6>
                                        <h3 class="mb-0 fw-bold text-primary"><?= $successRate ?>%</h3>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar bg-primary" style="width: <?= $successRate ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?= $successCount ?> of <?= $total ?> emails</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Successful Sends Card -->
                    <div class="col-md-3">
                        <div class="card border-0 bg-success bg-opacity-10 h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-success bg-opacity-10 p-2 rounded-3 me-3">
                                        <i class="bi bi-check-circle text-success fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">Successful</h6>
                                        <h3 class="mb-0 fw-bold text-success"><?= $stats['success_count'] ?? 0 ?></h3>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <small class="text-muted">Delivered successfully</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Failed Sends Card -->
                    <div class="col-md-3">
                        <div class="card border-0 bg-danger bg-opacity-10 h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-danger bg-opacity-10 p-2 rounded-3 me-3">
                                        <i class="bi bi-exclamation-triangle text-danger fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">Failed</h6>
                                        <h3 class="mb-0 fw-bold text-danger"><?= $stats['failed_count'] ?? 0 ?></h3>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <small class="text-muted">Requires attention</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Last Updated Card -->
                    <div class="col-md-3">
                        <div class="card border-0 bg-info bg-opacity-10 h-100">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-info bg-opacity-10 p-2 rounded-3 me-3">
                                        <i class="bi bi-clock-history text-info fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted mb-1">Last Updated</h6>
                                        <h3 class="mb-0 fw-bold text-info"><?= date('H:i') ?></h3>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <small class="text-muted"><?= date('M j, Y') ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Detailed Analytics with Tabs -->
                <div class="mt-4">
                    <ul class="nav nav-tabs" id="payslipTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity" type="button" role="tab">
                                <i class="bi bi-list-check me-1"></i> Recent Activity
                            </button>
                        </li>
                        <!--<li class="nav-item" role="presentation">-->
                        <!--    <button class="nav-link" id="successful-tab" data-bs-toggle="tab" data-bs-target="#successful" type="button" role="tab">-->
                        <!--        <i class="bi bi-check-circle me-1"></i> Successful (<?= $successCount ?>)-->
                        <!--    </button>-->
                        <!--</li>-->
                        <!--<li class="nav-item" role="presentation">-->
                        <!--    <button class="nav-link" id="failed-tab" data-bs-toggle="tab" data-bs-target="#failed" type="button" role="tab">-->
                        <!--        <i class="bi bi-exclamation-triangle me-1"></i> Failed (<?= $failedCount ?>)-->
                        <!--    </button>-->
                        </li>
                    </ul>
                    
                    <div class="tab-content p-3 border border-top-0 rounded-bottom-3" id="payslipTabsContent">
                        <!-- Recent Activity Tab -->
                        <div class="tab-pane fade show active" id="activity" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Employee</th>
                                            <th>Status</th>
                                            <th>Email</th>
                                            <th>Date Sent</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $recentSends = $admin->getRecentPayslipEmails(5);
                                        foreach ($recentSends as $send):
                                            $statusClass = ($send['status'] ?? '') === 'success' ? 'success' : 'danger';
                                            $icon = ($send['status'] ?? '') === 'success' ? 'check-circle' : 'exclamation-triangle';
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar avatar-sm me-2 bg-<?= $statusClass ?>-subtle text-<?= $statusClass ?> rounded-2">
                                                        <i class="bi bi-<?= $icon ?>"></i>
                                                    </div>
                                                    <span><?= htmlspecialchars($send['FullName'] ?? $send['identifier']) ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $statusClass ?>-subtle text-<?= $statusClass ?>">
                                                    <?= ucfirst($send['status'] ?? 'unknown') ?>
                                                </span>
                                            </td>
                                            <td class="text-truncate" style="max-width: 200px;">
                                                <?= htmlspecialchars($send['email'] ?? 'N/A') ?>
                                            </td>
                                            <td><?= date('M j, Y g:i a', strtotime($send['sent_at'])) ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-eye"></i> View
                                                </button>
                                                <?php if($statusClass === 'danger'): ?>
                                                <button class="btn btn-sm btn-outline-danger ms-1">
                                                    <i class="bi bi-send"></i> Resend
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div class="text-muted small">
                                    Showing <?= min(5, count($recentSends)) ?> of <?= $total ?> records
                                </div>
                                <a href="#" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-list-ul me-1"></i> View All Activity
                                </a>
                            </div>
                        </div>
                        
                        <!-- Successful Tab -->
                        <div class="tab-pane fade" id="successful" role="tabpanel">
                            <div class="alert alert-success bg-success bg-opacity-10 border-0">
                                <i class="bi bi-check-circle-fill me-2"></i>
                                All successful payslip deliveries within the selected date range.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle" id="successfulTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Employee</th>
                                            <th>Email</th>
                                            <th>Date Sent</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Data will be loaded via AJAX -->
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div class="text-muted small" id="successfulCount">
                                    Loading successful payslips...
                                </div>
                                <button class="btn btn-sm btn-outline-success" id="exportSuccessfulBtn">
                                    <i class="bi bi-download me-1"></i> Export CSV
                                </button>
                            </div>
                        </div>
                        
                        <!-- Failed Tab -->
                        <div class="tab-pane fade" id="failed" role="tabpanel">
                            <div class="alert alert-danger bg-danger bg-opacity-10 border-0">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                Failed payslip deliveries that require attention.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle" id="failedTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Employee</th>
                                            <th>Email</th>
                                            <th>Error</th>
                                            <th>Date Sent</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Data will be loaded via AJAX -->
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div class="text-muted small" id="failedCount">
                                    Loading failed payslips...
                                </div>
                                <div>
                                    <button class="btn btn-sm btn-outline-danger" id="retryFailedBtn">
                                        <i class="bi bi-arrow-repeat me-1"></i> Retry All
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary ms-1" id="exportFailedBtn">
                                        <i class="bi bi-download me-1"></i> Export CSV
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Styles -->
<style>
    .card {
        transition: all 0.2s ease;
        border: 1px solid rgba(0,0,0,0.05);
    }
    .card:hover {
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        transform: translateY(-2px);
    }
    .avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
    }
    .nav-tabs .nav-link {
        border: none;
        color: #6c757d;
        font-weight: 500;
        padding: 0.75rem 1.25rem;
    }
    .nav-tabs .nav-link.active {
        color: #0d6efd;
        background-color: transparent;
        border-bottom: 3px solid #0d6efd;
    }
    .table-hover tbody tr:hover {
        background-color: rgba(13, 110, 253, 0.03);
    }
    .date-range-picker {
        background-color: white;
        cursor: pointer;
    }
</style>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize date range picker
    $('#dateRangePicker').daterangepicker({
        opens: 'left',
        ranges: {
            'Today': [moment(), moment()],
            'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
            'Last 7 Days': [moment().subtract(6, 'days'), moment()],
            'Last 30 Days': [moment().subtract(29, 'days'), moment()],
            'This Month': [moment().startOf('month'), moment().endOf('month')],
            'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
        },
        locale: {
            format: 'MMM D, YYYY'
        }
    });

    // Load initial data
    loadStats();
    loadSuccessfulPayslips();
    loadFailedPayslips();

    // Apply filter button
    $('#applyFilterBtn').click(function() {
        loadStats();
        loadSuccessfulPayslips();
        loadFailedPayslips();
    });

    // Tab change events
    $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
        const target = $(e.target).attr('href');
        if (target === '#successful') {
            loadSuccessfulPayslips();
        } else if (target === '#failed') {
            loadFailedPayslips();
        }
    });

    // Function to load stats
    function loadStats() {
        const range = $('#dateRangePicker').val();
        
        // Show loading state
        $('#statsContainer').html(`
            <div class="col-12 text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 text-muted">Loading statistics...</p>
            </div>
        `);
        
        // In a real implementation, you would fetch this from your server
        setTimeout(() => {
            // Simulate API call
            const stats = {
                success_count: Math.floor(Math.random() * 100) + 50,
                failed_count: Math.floor(Math.random() * 20),
                period: range
            };
            
            const total = stats.success_count + stats.failed_count;
            const successRate = total > 0 ? Math.round((stats.success_count / total) * 100) : 0;
            
            $('#statsContainer').html(`
                <div class="col-md-3">
                    <div class="card border-0 bg-primary bg-opacity-10 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 p-2 rounded-3 me-3">
                                    <i class="bi bi-check-all text-primary fs-4"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Success Rate</h6>
                                    <h3 class="mb-0 fw-bold text-primary">${successRate}%</h3>
                                </div>
                            </div>
                            <div class="mt-3">
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-primary" style="width: ${successRate}%"></div>
                                </div>
                                <small class="text-muted">${stats.success_count} of ${total} emails</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 bg-success bg-opacity-10 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-success bg-opacity-10 p-2 rounded-3 me-3">
                                    <i class="bi bi-check-circle text-success fs-4"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Successful</h6>
                                    <h3 class="mb-0 fw-bold text-success">${stats.success_count}</h3>
                                </div>
                            </div>
                            <div class="mt-3">
                                <small class="text-muted">Delivered successfully</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 bg-danger bg-opacity-10 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-danger bg-opacity-10 p-2 rounded-3 me-3">
                                    <i class="bi bi-exclamation-triangle text-danger fs-4"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Failed</h6>
                                    <h3 class="mb-0 fw-bold text-danger">${stats.failed_count}</h3>
                                </div>
                            </div>
                            <div class="mt-3">
                                <small class="text-muted">Requires attention</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 bg-info bg-opacity-10 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-info bg-opacity-10 p-2 rounded-3 me-3">
                                    <i class="bi bi-clock-history text-info fs-4"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Last Updated</h6>
                                    <h3 class="mb-0 fw-bold text-info">${new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</h3>
                                </div>
                            </div>
                            <div class="mt-3">
                                <small class="text-muted">${new Date().toLocaleDateString([], {month: 'short', day: 'numeric', year: 'numeric'})}</small>
                            </div>
                        </div>
                    </div>
                </div>
            `);
        }, 800);
    }

    // Function to load successful payslips
    function loadSuccessfulPayslips() {
        const range = $('#dateRangePicker').val();
        
        $('#successfulTable tbody').html(`
            <tr>
                <td colspan="4" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading successful payslips...</p>
                </td>
            </tr>
        `);
        
        // Simulate API call
        setTimeout(() => {
            const mockData = Array.from({length: 5}, (_, i) => ({
                id: 1000 + i,
                name: `Employee ${i+1}`,
                email: `employee${i+1}@company.com`,
                date: moment().subtract(i, 'days').format('MMM D, YYYY h:mm a'),
                status: 'success'
            }));
            
            $('#successfulTable tbody').html(
                mockData.map(item => `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-sm me-2 bg-success-subtle text-success rounded-2">
                                    <i class="bi bi-person"></i>
                                </div>
                                <span>${item.name}</span>
                            </div>
                        </td>
                        <td>${item.email}</td>
                        <td>${item.date}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye"></i> View
                            </button>
                        </td>
                    </tr>
                `).join('')
            );
            
            $('#successfulCount').html(`Showing ${mockData.length} of ${mockData.length * 3} records`);
        }, 800);
    }

    // Function to load failed payslips
    function loadFailedPayslips() {
        const range = $('#dateRangePicker').val();
        
        $('#failedTable tbody').html(`
            <tr>
                <td colspan="5" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading failed payslips...</p>
                </td>
            </tr>
        `);
        
        // Simulate API call
        setTimeout(() => {
            const mockData = Array.from({length: 3}, (_, i) => ({
                id: 2000 + i,
                name: `Employee ${i+6}`,
                email: `employee${i+6}@company.com`,
                error: i % 2 === 0 ? 'Invalid email' : 'Server timeout',
                date: moment().subtract(i, 'days').format('MMM D, YYYY h:mm a'),
                status: 'failed'
            }));
            
            $('#failedTable tbody').html(
                mockData.map(item => `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-sm me-2 bg-danger-subtle text-danger rounded-2">
                                    <i class="bi bi-person"></i>
                                </div>
                                <span>${item.name}</span>
                            </div>
                        </td>
                        <td>${item.email}</td>
                        <td>
                            <span class="badge bg-danger-subtle text-danger">${item.error}</span>
                        </td>
                        <td>${item.date}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye"></i> View
                            </button>
                            <button class="btn btn-sm btn-outline-danger ms-1">
                                <i class="bi bi-send"></i> Resend
                            </button>
                        </td>
                    </tr>
                `).join('')
            );
            
            $('#failedCount').html(`Showing ${mockData.length} failed payslips`);
        }, 800);
    }

    // Export buttons
    $('#exportSuccessfulBtn').click(function() {
        alert('Exporting successful payslips to CSV...');
        // In a real implementation, this would trigger a download
    });
    
    $('#exportFailedBtn').click(function() {
        alert('Exporting failed payslips to CSV...');
        // In a real implementation, this would trigger a download
    });
    
    // Retry failed button
    $('#retryFailedBtn').click(function() {
        if(confirm('Are you sure you want to retry all failed payslip emails?')) {
            alert('Retrying all failed payslips...');
            // In a real implementation, this would trigger the retry process
        }
    });
});
</script>
          <!-- Failed Attempts Section -->
<div class="card-footer bg-white border-0 p-4">
    <h6 class="mb-3 text-danger fw-semibold">
        <i class="bi bi-exclamation-octagon-fill me-2"></i> Recent Failed Attempts
    </h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle text-nowrap">
            <thead class="table-light">
                <tr>
                    <th class="small">Time</th>
                    <th class="small">Staff</th>
                    <th class="small">Period</th>
                    <th class="small">Error</th>
                    <th class="small text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $failedSends = $admin->getRecentFailedSends(5);
                foreach ($failedSends as $send): ?>
                <tr>
                    <td><?= date('H:i', strtotime($send['sent_at'])) ?></td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="avatar-xs rounded-circle bg-danger bg-opacity-10 text-danger d-flex justify-content-center align-items-center me-2" style="width:32px;height:32px;">
                                <i class="bi bi-person-fill"></i>
                            </div>
                            <div>
                                <strong><?= isset($send['FullName']) ? htmlspecialchars($send['FullName']) : htmlspecialchars($send['identifier'] ?? 'Unknown') ?></strong><br>
                                <small class="text-muted"><?= isset($send['email']) ? htmlspecialchars($send['email']) : '' ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php
                        $month = $send['Month'] ?? $send['month'] ?? null;
                        $year = $send['Year'] ?? $send['year'] ?? null;
                        
                        if ($month || $year) {
                            echo htmlspecialchars(trim(($month ? $month . ' ' : '') . ($year ? $year : '')));
                        } else {
                            // Check for combined period field if separate month/year not available
                            $period = $send['period'] ?? $send['Period'] ?? null;
                            echo $period ? htmlspecialchars($period) : 'N/A';
                        }
                        ?>
                    </td>
                  <td>
    <?php
    $errorMsg = $send['error_message'] ?? 
               $send['status_message'] ?? 
               ($send['status'] === 'failed' ? 'Sending failed' : 'No error details');
    ?>
    <span class="badge bg-danger bg-opacity-10 text-danger" 
          title="<?= htmlspecialchars($errorMsg) ?>">
        <?= htmlspecialchars(substr($errorMsg, 0, 20)) . '...' ?>
    </span>
</td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="bi bi-arrow-repeat"></i> Retry
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($failedSends)): ?>
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">
                        <i class="bi bi-check-circle-fill text-success me-2"></i> No failed attempts found
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
        </div>

<!-- Modern Styling -->
<style>
    .hover-scale {
        transition: all 0.3s ease-in-out;
    }
    .hover-scale:hover {
        transform: scale(1.02);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.07) !important;
    }
    .avatar-xs {
        font-size: 14px;
        font-weight: bold;
    }
    .backdrop-blur {
        backdrop-filter: blur(8px);
    }
</style>

<script>
    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    });
</script>
    
                <!-- Recent Failed Sends -->
    
<!-- Add this section below your stats cards -->
<div class="row mb-4">
    <!-- Main Chart Section -->
    <div class="col-lg-8 mb-4">
        <div class="card dashboard-card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title text-success">
                    <i class="bi bi-bar-chart-fill me-2"></i> System Overview
                </h5>
                <div class="chart-container" style="position: relative; height: 300px;">
                    <canvas id="mainChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity Section -->
    <div class="col-lg-4 mb-4">
    <div class="card dashboard-card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="card-title text-success">
                <i class="bi bi-clock-history me-2"></i> Recent Activity
            </h5>
            <div class="activity-feed" style="max-height: 300px; overflow-y: auto;">
                <?php
                $recentActivities = $admin->getRecentActivities(5);
                if (!empty($recentActivities)) {
                    foreach ($recentActivities as $activity) {
                        echo '<div class="mb-3 border-bottom pb-2">';
                        echo '<div class="d-flex justify-content-between">';
                        echo '<span class="fw-bold">' . htmlspecialchars($activity['activity_type'] ?? '') . '</span>';
                        echo '<small class="text-muted">' . date('M d, Y h:i A', strtotime($activity['created_at'] ?? 'now')) . '</small>';
                        echo '</div>';
                        echo '<small class="text-primary">By: ' . htmlspecialchars($activity['username'] ?? 'Unknown') . '</small><br>';
                        echo '<small class="text-muted">' . htmlspecialchars($activity['activity_details'] ?? '') . '</small>';
                        echo '</div>';
                    }
                } else {
                    echo '<p class="text-muted">No recent activity</p>';
                }
                ?>
            </div>
            <a href="activity_log.php" class="btn btn-sm btn-outline-success mt-3 w-100">
                View All Activity
            </a>
        </div>
    </div>
</div>

<!-- Recent Payslip Sends -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card dashboard-card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title text-success">
                    <i class="bi bi-clock-history me-2"></i> Recent Payslip Emails
                </h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Staff</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Month/Year</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $recentSends = $admin->getRecentPayslipEmails(10);
                            
                            if (!empty($recentSends)) {
                                foreach ($recentSends as $send):
                                    // Get month/year either from joined table or log table
                                    $month = $send['payslip_month'] ?? $send['month'] ?? 'N/A';
                                    $year = $send['payslip_year'] ?? $send['year'] ?? 'N/A';
                                    $monthYear = ($month !== 'N/A' && $year !== 'N/A') ? "$month $year" : 'N/A';
                            ?>
                            <tr>
                                <td><?= !empty($send['sent_at']) ? date('M j, Y H:i', strtotime($send['sent_at'])) : 'N/A' ?></td>
                                <td><?= !empty($send['FullName']) ? htmlspecialchars($send['FullName']) : 
                                      (!empty($send['identifier']) ? htmlspecialchars($send['identifier']) : 'Unknown') ?></td>
                                <td><?= !empty($send['email']) ? htmlspecialchars($send['email']) : 
                                     (!empty($send['staff_email']) ? htmlspecialchars($send['staff_email']) : 'N/A') ?></td>
                                <td>
                                    <span class="badge bg-<?= ($send['status'] ?? '') === 'success' ? 'success' : 'danger' ?>">
                                        <?= ucfirst($send['status'] ?? 'unknown') ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($monthYear) ?></td>
                            </tr>
                            <?php 
                                endforeach;
                            } else {
                            ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    <i class="bi bi-info-circle me-2"></i> No recent payslip emails found
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Additional Mini Charts -->
<div class="row mb-4">
    <!-- Staff Distribution Chart -->
    <div class="col-md-4 mb-4">
        <div class="card dashboard-card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="card-title text-primary">
                    <i class="bi bi-people-fill me-2"></i> Staff by Department
                </h6>
                <div class="chart-container" style="position: relative; height: 200px;">
                    <canvas id="departmentChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payslip Status Chart -->
    <div class="col-md-4 mb-4">
        <div class="card dashboard-card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="card-title text-info">
                    <i class="bi bi-file-earmark-text-fill me-2"></i> Payslip Status
                </h6>
                <div class="chart-container" style="position: relative; height: 200px;">
                    <canvas id="payslipStatusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Admin Activity Chart -->
    <div class="col-md-4 mb-4">
        <div class="card dashboard-card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="card-title text-danger">
                    <i class="bi bi-shield-lock me-2"></i> Admin Actions
                </h6>
                <div class="chart-container" style="position: relative; height: 200px;">
                    <canvas id="adminActivityChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Chart.js to your JavaScript imports -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Main Chart
    const mainCtx = document.getElementById('mainChart').getContext('2d');
    const mainChart = new Chart(mainCtx, {
        type: 'bar',
        data: {
            labels: ['Staff', 'Payslips', 'Admins'],
            datasets: [{
                label: 'System Counts',
                data: [<?= $staffCount ?>, <?= $payslipCount ?>, <?= $adminCount ?>],
                backgroundColor: [
                    'rgba(13, 110, 253, 0.7)',
                    'rgba(13, 202, 240, 0.7)',
                    'rgba(220, 53, 69, 0.7)'
                ],
                borderColor: [
                    'rgba(13, 110, 253, 1)',
                    'rgba(13, 202, 240, 1)',
                    'rgba(220, 53, 69, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Department Distribution Chart (example data)
    const deptCtx = document.getElementById('departmentChart').getContext('2d');
    const deptChart = new Chart(deptCtx, {
        type: 'doughnut',
        data: {
            labels: ['CLinical', 'Non-CLinical'],
            datasets: [{
                data: [65, 30],
                backgroundColor: [
                    'rgba(13, 110, 253, 0.7)',
                    'rgba(25, 135, 84, 0.7)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Payslip Status Chart (example data)
    const payslipCtx = document.getElementById('payslipStatusChart').getContext('2d');
    const payslipChart = new Chart(payslipCtx, {
        type: 'pie',
        data: {
            labels: ['Processed', 'Pending', 'Failed'],
            datasets: [{
                data: [95, 0, 5],
                backgroundColor: [
                    'rgba(25, 135, 84, 0.7)',
                    'rgba(255, 193, 7, 0.7)',
                    'rgba(220, 53, 69, 0.7)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Admin Activity Chart (example data)
    const adminCtx = document.getElementById('adminActivityChart').getContext('2d');
    const adminChart = new Chart(adminCtx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Admin Actions',
                data: [12, 19, 15, 25, 22, 30],
                fill: false,
                borderColor: 'rgba(220, 53, 69, 0.7)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
});


// After your existing chart code
const trendData = <?php echo json_encode($admin->getPayslipTrendData(30)); ?>;

const trendLabels = trendData.map(item => item.date);
const trendSuccess = trendData.map(item => item.success_count);
const trendTotal = trendData.map(item => item.total_sent);

const trendCtx = document.getElementById('payslipTrendChart').getContext('2d');
const trendChart = new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [
            {
                label: 'Successful Sends',
                data: trendSuccess,
                borderColor: 'rgba(40, 167, 69, 0.8)',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.3,
                fill: true
            },
            {
                label: 'Total Attempts',
                data: trendTotal,
                borderColor: 'rgba(13, 110, 253, 0.8)',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                tension: 0.3,
                fill: true
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Number of Payslips'
                }
            },
            x: {
                title: {
                    display: true,
                    text: 'Date'
                }
            }
        },
        plugins: {
            tooltip: {
                mode: 'index',
                intersect: false
            },
            legend: {
                position: 'top'
            }
        }
    }
});
</script>
    </div>
</div>

    <!-- JavaScript - Correct order with all dependencies -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/daterangepicker@3.1/daterangepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dropdowns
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

//error tooltips
$(document).ready(function() {
    // Enable tooltips for error messages
    $('[data-toggle="error-tooltip"]').tooltip({
        trigger: 'hover',
        placement: 'top'
    });
});
</script>
</body>
</html>