<?php
require_once '..includes/config.php';
require_once '..includes/Payslip.php';

$payslip = new Payslip();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catId = $_POST['category'];
    $subCatId = $_POST['subcategory'];
    $year = $_POST['year'];
    $month = $_POST['month'];

    if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === 0) {
        $file = $_FILES['pdf'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);

        if (strtolower($ext) !== 'pdf') {
            echo json_encode(['success' => false, 'message' => 'Only PDF files are allowed.']);
            exit;
        }

        $uniqueName = uniqid('payslip_', true) . '.' . $ext;
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $target = $uploadDir . $uniqueName;
        if (move_uploaded_file($file['tmp_name'], $target)) {
            $uploaded = $payslip->uploadPayslip($catId, $subCatId, $year, $month, $uniqueName, $file['name']);
            echo json_encode(['success' => $uploaded, 'message' => $uploaded ? 'Payslip uploaded successfully.' : 'Failed to insert into database.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error.']);
    }
}
