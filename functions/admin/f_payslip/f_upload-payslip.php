<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// FIRST include config.php which contains database connection
require_once  '../includes/config.php';

// Maximum file size (65MB in bytes)
define('MAX_FILE_SIZE', 65 * 1024 * 1024);

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    // Ensure no output has been sent
    if (headers_sent()) {
        die(json_encode(['status' => 'error', 'message' => 'Headers already sent']));
    }

    header('Content-Type: application/json');
    
    try {
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Check admin authentication
        if (!isset($_SESSION['admin_id'])) {
            throw new Exception("Unauthorized access");
        }

        // Validate required fields
        $required = ['year', 'month', 'category', 'subCategory'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("The {$field} field is required");
            }
        }

        // Check file upload
        if (empty($_FILES['payslipFile']) || $_FILES['payslipFile']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("File upload failed or no file was uploaded");
        }

        // Validate file size
        if ($_FILES['payslipFile']['size'] > MAX_FILE_SIZE) {
            throw new Exception("File size exceeds maximum limit of 65MB");
        }

        // Validate file type
        $allowedTypes = ['application/pdf', 'application/octet-stream'];
        $fileType = $_FILES['payslipFile']['type'];
        $fileExt = pathinfo($_FILES['payslipFile']['name'], PATHINFO_EXTENSION);
        
        if (!in_array($fileType, $allowedTypes) || strtolower($fileExt) !== 'pdf') {
            throw new Exception("Only PDF files are allowed");
        }

        // Sanitize inputs
        $year = (int)$_POST['year'];
        $month = trim($_POST['month']);
        $categoryId = (int)$_POST['category'];
        $subCategoryId = (int)$_POST['subCategory'];

        // Now we can safely instantiate Payslip
        $payslip = new Payslip();
        $docName = $payslip->generateDocName($month, $year);

        // Check for duplicates
        if ($payslip->payslipExists($docName, $year, $month, $categoryId, $subCategoryId)) {
            throw new Exception("Payslip with the same month and year already exists");
        }

        // Use absolute path (safe for deployment)
        $uploadDir = realpath(__DIR__ . '/../uploads/payslips/') . '/';
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception("Failed to create upload directory");
            }
        }

        // Verify directory is writable
        if (!is_writable($uploadDir)) {
            throw new Exception("Upload directory is not writable. Please check permissions.");
        }

        $fileName = $docName . '.pdf';
        $targetPath = $uploadDir . $fileName;

        // Move uploaded file
        if (!move_uploaded_file($_FILES['payslipFile']['tmp_name'], $targetPath)) {
            $error = error_get_last();
            throw new Exception("Failed to move uploaded file: " . ($error['message'] ?? 'Unknown error'));
        }

        // Add to database
        $result = $payslip->uploadPayslip(
            $categoryId,
            $subCategoryId,
            $year,
            $month,
            $targetPath,
            $docName
        );

        if (!$result) {
            // Clean up file if DB operation failed
            if (file_exists($targetPath)) {
                unlink($targetPath);
            }
            throw new Exception("Failed to save payslip to database");
        }

        // Log the upload activity with detailed information
        $logger = new ActivityLogger();
        $logger->logOperation(
            $_SESSION['admin_id'],
            $_SESSION['username'],
            $_SESSION['admin_level'],
            'upload_payslip',
            [
                'file_name' => $fileName,
                'month' => $month,
                'year' => $year,
                'category_id' => $categoryId,
                'subcategory_id' => $subCategoryId,
                'file_size' => round($_FILES['payslipFile']['size'] / 1024 / 1024, 2) . 'MB',
                'upload_path' => $targetPath
            ]
        );

        echo json_encode([
            'status' => 'success',
            'message' => 'Payslip uploaded successfully!',
            'file_name' => $fileName
        ]);

    } catch (Exception $e) {
        error_log("Upload error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Only load these AFTER AJAX handling
require_once '../includes/admin_header.php';
require_once '../includes/Payslip.php';
require_once '../includes/Category.php';
require_once '../includes/SubCategory.php';
require_once '../includes/ActivityLogger.php';

// Regular page load continues below
$payslip = new Payslip();
$category = new Category();
$subCategory = new SubCategory();

// Get all categories for dropdown
$categories = $category->getAllCategories();
$year = date('Y');
$month = date('F');
$categoryId = '';
$subCategoryId = '';
?>