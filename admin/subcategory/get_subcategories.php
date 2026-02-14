<?php
require_once '../includes/config.php';
require_once '../includes/SubCategory.php';

$sub = new SubCategory();

if (isset($_GET['catId'])) {
    echo json_encode($sub->getSubCategoriesByCatId($_GET['catId']));
}
