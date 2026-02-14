<?php
require_once '../includes/config.php';
require_once '../includes/Admin.php';
require_once '../includes/admin_header.php';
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

// Optional: set page title for header
$pageTitle = "Dashboard";
// Get admin data
$adminData = $admin->getAdminById($_SESSION['admin_id']);

// Get email statistics for different periods
$dailyStats = $admin->getPayslipEmailStats('daily');
$weeklyStats = $admin->getPayslipEmailStats('weekly');
$monthlyStats = $admin->getPayslipEmailStats('monthly');

// Get recent failed sends
$recentFails = $admin->getRecentFailedSends(3);

// Get recent email activities
$recentEmails = $admin->getRecentPayslipEmails(5);

// Get trend data for chart
$trendData = $admin->getPayslipTrendData(30);

// Get recent activity logs (you'll need to add this method to your Admin class)
$recentActivities = $admin->getRecentActivities(8);
?>