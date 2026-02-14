<?php
// config_local.php - Save this on your LOCAL machine
session_start();

// Local paths
define('LOCAL_APP_ROOT', __DIR__);
define('LOCAL_TEMP_DIR', sys_get_temp_dir());

// REMOTE cPanel Database Connection
define('REMOTE_DB_HOST', 'uchibada.org.ng'); // Your cPanel domain
define('REMOTE_DB_NAME', 'uchibada_payslip_db');
define('REMOTE_DB_USER', 'uchibada_payslip_admin');
define('REMOTE_DB_PASS', 'rt)F&6RC+@N,');

// SMTP Configuration (use your cPanel email)
define('SMTP_HOST', 'mail.uch-ibadan.org.ng');
define('SMTP_PORT', 465);
define('SMTP_USER', 'sendpayslip@uch-ibadan.org.ng');
define('SMTP_PASS', $_ENV['PAYSLIP_EMAIL_PASSWORD']); // Use environment variable

// FTP Configuration (to download PDFs from cPanel)
define('FTP_HOST', 'uchibada.org.ng');
define('FTP_USER', 'uchibada_user'); // Your cPanel FTP username
define('FTP_PASS', $_ENV['FTP_PASSWORD']); // Store in environment variable
define('REMOTE_UPLOADS_PATH', '/home/uchibada/public_html/payslip/admin/uploads/payslips/');

// Enable local debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('memory_limit', '2048M');
set_time_limit(300);

// Load Composer autoloader locally
require_once LOCAL_APP_ROOT . '/vendor/autoload.php';