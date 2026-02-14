<?php
require_once 'config.php';
require_once 'Admin.php';

$admin = new Admin();

if (!$admin->isLoggedIn()) {
    header('Location: ' . ADMIN_URL . '/login.php');
    exit;
}

$isSuperAdmin = ($_SESSION['admin_level'] ?? 0) == 2;
$adminData    = $admin->getAdminById($_SESSION['admin_id']);
$currentPage  = basename($_SERVER['PHP_SELF']);

// Load saved theme preference - Check in this order:
// 1. First check if theme is in session
// 2. If not, get from database
// 3. Default to 'light'
if (isset($_SESSION['theme'])) {
    $currentTheme = $_SESSION['theme'];
} elseif (isset($_COOKIE['theme'])) {
    $currentTheme = $_COOKIE['theme'];
    $_SESSION['theme'] = $currentTheme;
} else {
    $currentTheme = $admin->getAdminTheme($_SESSION['admin_id']);
    $_SESSION['theme'] = $currentTheme;
}

$currentTheme = in_array($currentTheme, ['light', 'dark']) ? $currentTheme : 'light';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $currentTheme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip System - <?= htmlspecialchars($pageTitle ?? 'Admin') ?></title>

    <!-- Core CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker@3.1/daterangepicker.css" />
    <link href="https://cdn.jsdelivr.net/npm/apexcharts@3.45.0/dist/apexcharts.css" rel="stylesheet">

     <!-- Add this script before any styles to prevent flash -->
    <script>
        // Prevent flash of wrong theme
        (function() {
            const savedTheme = localStorage.getItem('theme');
            const preferredTheme = savedTheme || 'light';
            document.documentElement.setAttribute('data-bs-theme', preferredTheme);
            
            // Also set a class for immediate styling
            document.documentElement.classList.add('theme-' + preferredTheme);
        })();
    </script>

    <link rel="stylesheet" href="../../styles/admin_header.css">

    <style>
        :root {
            --primary-color:   #0ea75b;
            --secondary-color: #28a745;
            --sidebar-width:   260px;
            --sidebar-collapsed: 78px;
            --border-radius:   10px;
            --shadow:          0 6px 24px rgba(0,0,0,0.08);
            --transition:      all 0.28s ease;
        }

        /* Dark Theme Variables */
        [data-bs-theme="dark"] {
            --body-bg: #121212;
            --card-bg: #1e1e1e;
            --card-border: #2d2d2d;
            --text-primary: #f8f9fa;
            --text-secondary: #adb5bd;
            --text-muted: #6c757d;
            --surface-bg: #252525;
            --border-color: #444;
            --hover-bg: rgba(255,255,255,0.05);
            --shadow: 0 6px 24px rgba(0,0,0,0.3);
        }

        /* Light Theme Variables */
        [data-bs-theme="light"] {
            --body-bg: #f6f9fc;
            --card-bg: #ffffff;
            --card-border: #e0e0e0;
            --text-primary: #212529;
            --text-secondary: #495057;
            --text-muted: #6c757d;
            --surface-bg: #ffffff;
            --border-color: #dee2e6;
            --hover-bg: rgba(0,0,0,0.05);
            --shadow: 0 6px 24px rgba(0,0,0,0.08);
        }


    </style>
</head>
<body>

<button class="mobile-toggle" id="mobileToggle">
    <i class="bi bi-list"></i>
</button>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="dashboard.php" class="sidebar-logo">
            <img src="../img/UCHLOGO.png" alt="Logo">
            <span class="sidebar-logo-text">Payslip Admin</span>
        </a>
        <button class="sidebar-toggle-btn" id="sidebarToggleBtn" title="Collapse sidebar">
            <i class="bi bi-chevron-left"></i>
        </button>
    </div>

    <div class="sidebar-content mt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" 
   href="<?= ADMIN_BASE_URL ?>dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span class="sidebar-text">Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link dropdown-toggle <?= strpos($currentPage, 'staff/') !== false ? 'active' : '' ?>"
                   data-bs-toggle="collapse" href="#staffMenu">
                    <i class="bi bi-people-fill"></i>
                    <span class="sidebar-text">Staff Management</span>
                </a>
                <div class="collapse <?= strpos($currentPage, '') !== false ? 'show' : '' ?>" id="staffMenu">
                   <a class="nav-link" href="<?= ADMIN_BASE_URL ?>staff/add_staff.php">
                        <i class="bi bi-person-plus"></i>
                        <span class="sidebar-text">Add Staff</span>
                    </a>
                   <a class="nav-link" href="<?= ADMIN_BASE_URL ?>staff/manage_staff.php">
                        <i class="bi bi-person-lines-fill"></i>
                        <span class="sidebar-text">Manage Staff</span>
                    </a>
                </div>
            </li>

            <li class="nav-item">
                <a class="nav-link dropdown-toggle <?= strpos($currentPage, 'payslip/') !== false ? 'active' : '' ?>"
                   data-bs-toggle="collapse" href="#payslipMenu">
                    <i class="bi bi-file-earmark-text-fill"></i>
                    <span class="sidebar-text">Payslips</span>
                </a>
                <div class="collapse <?= strpos($currentPage, 'payslip/') !== false ? 'show' : '' ?>" id="payslipMenu">
                    <a class="nav-link" href="<?= ADMIN_BASE_URL ?>payslip/send_payslips.php">
                        <i class="bi bi-send"></i>
                        <span class="sidebar-text">Send Payslips</span>
                    </a>

                    <?php if ($isSuperAdmin): ?>
                   <a class="nav-link" href="<?= ADMIN_BASE_URL ?>payslip/send_bulk_payslips.php">
                        <i class="bi bi-send-check"></i>
                        <span class="sidebar-text">Bulk Send</span>
                    </a>
                   <a class="nav-link" href="<?= ADMIN_BASE_URL ?>payslip/upload_payslip.php">
                        <i class="bi bi-upload"></i>
                        <span class="sidebar-text">Upload</span>
                    </a>
                    <a class="nav-link" href="<?= ADMIN_BASE_URL ?>payslip/manage_payslips.php">
                        <i class="bi bi-folder"></i>
                        <span class="sidebar-text">Manage</span>
                    </a>
                    <?php endif; ?>
                </div>
            </li>

            <?php if ($isSuperAdmin): ?>
            <li class="nav-item">
                <a class="nav-link dropdown-toggle" data-bs-toggle="collapse" href="#categoryMenu">
                    <i class="bi bi-tags-fill"></i>
                    <span class="sidebar-text">Categories</span>
                </a>
                <div class="collapse" id="categoryMenu">
                   <a class="nav-link" href="<?= ADMIN_BASE_URL ?>category/add_category.php">
                        <i class="bi bi-plus-circle"></i>
                        <span class="sidebar-text">Add Category</span>
                    </a>
                   <a class="nav-link" href="<?= ADMIN_BASE_URL ?>subcategory/add_subcategory.php">
                        <i class="bi bi-plus-square"></i>
                        <span class="sidebar-text">Add Sub-category</span>
                    </a>
                </div>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="<?= ADMIN_BASE_URL ?>superadmin/add_admin.php">
                    <i class="bi bi-person-plus-fill"></i>
                    <span class="sidebar-text">Add Admin</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="<?= ADMIN_BASE_URL ?>superadmin/activity_log.php">
                    <i class="bi bi-clock-history"></i>
                    <span class="sidebar-text">Activity Log</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <div class="mt-auto p-3">
            <a href="#" id="logoutBtn" class="btn btn-danger w-100">
                <i class="bi bi-box-arrow-right me-2"></i>
                <span class="sidebar-text">Logout</span>
            </a>
        </div>
         <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <div class="footer-content">
                <div class="footer-text">
                    <div>ITD UCH IBADAN</div>
                    <div class="footer-copyright">© <?= date('Y') ?></div>
                </div>
                <div class="footer-version">v2.17</div>
            </div>
        </div>
    </div>
</nav>

<!-- Main Content Wrapper -->
<div class="main-content">

    <!-- Top Header -->
    <div class="top-header">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-sm btn-outline-success d-none d-lg-inline" id="desktopToggle">
                <i class="bi bi-list"></i>
            </button>
            <div>
                <h4 class="mb-0 fw-semibold">
                    <?= htmlspecialchars($pageTitle ?? ucfirst(str_replace(['.php','_'], ['',' '], $currentPage))) ?>
                </h4>
                <small class="text-muted">
                    <?= $isSuperAdmin ? 'Super Administrator' : 'Administrator' ?> • <?= date('D, M j, Y') ?>
                </small>
            </div>
        </div>

        <div class="user-dropdown dropdown">
            <div data-bs-toggle="dropdown">
                <div class="d-flex align-items-center gap-3">
                    <div class="user-avatar">
                        <?= strtoupper(substr($adminData['Username'] ?? 'A', 0, 2)) ?>
                    </div>
                    <div class="d-none d-md-block">
                        <div class="fw-medium"><?= htmlspecialchars($adminData['Username'] ?? 'Admin') ?></div>
                        <div>
                            <span class="admin-badge <?= $isSuperAdmin ? 'badge-super' : 'badge-admin' ?>">
                                <?= $isSuperAdmin ? 'SUPER' : 'ADMIN' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i> Profile</a></li>
                <li>
                    <a class="dropdown-item" href="#" id="themeToggle">
                        <i class="bi me-2 theme-icon"></i>
                        <span class="theme-text">Theme</span>
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="#" id="logoutBtnTop"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>
    </div>

    <!-- Your page content goes here -->

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../js/admin_header.js"></script>
</body>
</html>