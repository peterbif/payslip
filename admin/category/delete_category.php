<?php
require_once '../includes/config.php';
require_once '../includes/Category.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$category = new Category();
$popup_script = "";

if (isset($_GET['id'])) {
    $catId = $_GET['id'];
    
    if ($category->deleteCategory($catId)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Success!',
                text: 'Category deleted successfully',
                icon: 'success',
                confirmButtonText: 'OK'
            }).then(() => { window.location.href = 'category.php'; });
        </script>";
    } else {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Failed to delete category',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { window.location.href = 'category.php'; });
        </script>";
    }
}

echo $popup_script;
?>