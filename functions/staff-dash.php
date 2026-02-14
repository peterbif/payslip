<?php
require_once '../admin/includes/config.php';
require_once '../admin/includes/Staff.php';
require_once '../admin/includes/Payslip.php';
// Check staff authentication
if (!isset($_SESSION['staff_id'])) {
    header('Location: ../index.php');
    exit;
}

// Handle AJAX request
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    try {
        // Validate ALL required fields
        $required = ['year', 'month', 'category', 'subCategory'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("The {$field} field is required");
            }
        }

        $payslip = new Payslip();
        $result = $payslip->sendIndividualPayslip(
            trim($_POST['year']),
            trim($_POST['month']),
            (int)$_POST['category'],
            (int)$_POST['subCategory'],
            trim($_SESSION['staff_ippis'])
        );
        
        if ($result !== true) {
            throw new Exception($result);
        }
        
        echo json_encode(['status' => 'success']);
        
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}
// Regular page load continues below
require_once 'staff_header.php';

$db = new Database();
$staff = new Staff($db);
$payslip = new Payslip($db);

// Get staff details
$staffData = $staff->getByIppis($_SESSION['staff_ippis']);

// Get categoryId from POST or existing data
$categoryId = $_POST['categoryId'] ?? ($_GET['categoryId'] ?? null);
$subCategoryId = $_POST['subCategory'] ?? ($_GET['subCategory'] ?? null);

// Validate categoryId exists before using it
$subcategories = [];
if (!empty($categoryId)) {
    $subcategories = $payslip->getSubCategoriesByCatId($categoryId);
}

// Fetch distinct years, months, categories for dropdowns
$years = $payslip->getDistinctYears();
$months = ['January', 'February', 'March', 'April', 'May', 'June', 
           'July', 'August', 'September', 'October', 'November', 'December'];
$categories = $payslip->getDistinctCategories();

// Form fields with default values
$year = date('Y');
$month = date('F');
$category = '';
$subcategory = '';
$identifier = $_SESSION['staff_ippis']; // Auto-populate with logged-in staff's IPPIS
?>
