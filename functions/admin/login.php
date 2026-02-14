<?php
require_once 'includes/config.php';
require_once 'includes/Admin.php';
require_once 'includes/ActivityLogger.php';
require_once 'includes/Csrf.php';

$csrf = new Csrf();

$admin = new Admin();
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Validate CSRF token first
    $token = $_POST['csrf_token'] ?? '';
    if (!$csrf->validateToken($token)) {
        $error_message = "Invalid or expired session. Please refresh and try again.";
    } else {
        // Initialize variables
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? trim($_POST['password']) : '';
        
        $adminData = $admin->login($username, $password);
        
        if ($adminData) {
            $_SESSION['admin_id'] = $adminData['Id'];
            $_SESSION['username'] = $adminData['Username'];
            $_SESSION['admin_level'] = $adminData['admin_level'];
            $_SESSION['login_time'] = date('Y-m-d H:i:s'); // For logout duration

            // Load theme preference from database
            // CORRECTED: Use the object method to get theme
            $theme = $admin->getAdminTheme($adminData['Id']);
            $_SESSION['theme'] = $theme;

            // Also set in response header for instant application
            header("X-Theme: $theme");
            
            // Log successful login
            $logger = new ActivityLogger();
            $logger->logActivity(
                $adminData['Id'], 
                $adminData['Username'], 
                $adminData['admin_level'], 
                'login',
                'Logged in from ' . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown device')
            );

            // Optional: Regenerate CSRF token for next session
            $csrf->regenerate();

            // Redirect based on admin level
            if ($adminData['admin_level'] == 2) {
                header('Location: superadmin/dashboard.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $error_message = "Invalid username or password";

            // Log failed login attempt
            $logger = new ActivityLogger();
            $logger->logActivity(
                0, 
                $username, 
                0, 
                'failed_login',
                'Failed login attempt from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')
            );
        }
    }
}
?>