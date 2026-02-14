<?php
require_once '../includes/config.php';
require_once '../includes/Payslip.php';

header('Content-Type: application/json');



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $year = trim($_POST['year']);
    $month = trim($_POST['month']);
    $category = trim($_POST['category']);
    $subcategory = trim($_POST['subcategory']);
    $identifier = trim($_POST['identifier']);

    $payslip = new Payslip();

    $result = $payslip->sendIndividualPayslip($year, $month, $category, $subcategory, $identifier);

    if ($result === true) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $result]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
