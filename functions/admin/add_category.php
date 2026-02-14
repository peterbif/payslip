<?php
require_once '../includes/config.php';
require_once '../includes/admin_header.php';
require_once '../includes/Category.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$category = new Category();
$categories = $category->getAllCategories(); // <-- Add this line
$popup_script = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $catName = trim($_POST['catName']);
    
    // Validate input
    if (empty($catName)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Category name cannot be empty',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif ($category->categoryExists($catName)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Category already exists',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif ($category->addCategory($catName)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Success!',
                text: 'Category added successfully',
                icon: 'success',
                confirmButtonText: 'OK'
            }).then(() => { window.location.href = 'add_category.php'; });
        </script>";
    } else {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Failed to add category',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    }
}

echo $popup_script;
?>