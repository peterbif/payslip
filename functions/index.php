<?php
session_start();
require_once 'admin/includes/config.php';
require_once 'admin/includes/Staff.php';
require_once 'admin/includes/Csrf.php';

$csrf = new Csrf();

if (isset($_SESSION['staff_id'])) {
    header('Location: staff/staff_dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!$csrf->validateToken($token)) {
        $error = 'Invalid or expired session. Please refresh and try again.';
    } else {
        $ippis = trim($_POST['ippis']);

        if (empty($ippis)) {
            $error = 'Please enter your IPPIS number';
        } else {
            $db = new Database();
            $staff = new Staff($db);
            $staffData = $staff->getByIppis($ippis);

            if ($staffData) {
                $_SESSION['staff_id'] = $staffData['Id'];
                $_SESSION['staff_ippis'] = $staffData['IppisNo'];
                $_SESSION['staff_name'] = $staffData['FullName'];
                $_SESSION['staff_email'] = $staffData['Email'];
                $csrf->regenerate(); // optional: rotate token after login
                header('Location: staff/staff_dashboard.php');
                exit;
            } else {
                $error = 'Invalid IPPIS number';
            }
        }
    }
}
?>