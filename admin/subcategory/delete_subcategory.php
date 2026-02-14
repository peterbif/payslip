<?php
require_once '../includes/config.php';
require_once '../includes/SubCategory.php';

session_start(); // Make sure session is started

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$subcategory = new SubCategory();

if (isset($_GET['id'])) {
    $catId = $_GET['id'];

    if ($subcategory->deleteSubCategory($catId)) {
        $_SESSION['delete_success'] = true;
    } else {
        $_SESSION['delete_error'] = true;
    }
}

header('Location: add_subcategory.php');
exit;
