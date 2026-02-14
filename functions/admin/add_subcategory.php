<?php
require_once '../includes/config.php';
require_once '../includes/admin_header.php';
require_once '../includes/Category.php';
require_once '../includes/SubCategory.php'; // Add the SubCategory class

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$category = new Category();
$categories = $category->getAllCategories(); // Fetch categories for dropdown

$subcategory = new SubCategory();
$popup_script = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $catId = $_POST['catId'];
    $subCatName = trim($_POST['subCatName']);

    // Validate input
    if (empty($subCatName)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Subcategory name cannot be empty',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif ($subcategory->subcategoryExists($subCatName, $catId)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Subcategory already exists under this category',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    } elseif ($subcategory->addSubCategory($catId, $subCatName)) {
        $popup_script = "<script>
            Swal.fire({
                title: 'Success!',
                text: 'Subcategory added successfully',
                icon: 'success',
                confirmButtonText: 'OK'
            }).then(() => { window.location.href = 'add_subcategory.php'; });
        </script>";
    } else {
        $popup_script = "<script>
            Swal.fire({
                title: 'Error!',
                text: 'Failed to add subcategory',
                icon: 'error',
                confirmButtonText: 'OK'
            }).then(() => { history.back(); });
        </script>";
    }
}
if (isset($_SESSION['delete_success'])) {
    $popup_script = "<script>
        Swal.fire({
            title: 'Success!',
            text: 'Subcategory deleted successfully',
            icon: 'success',
            confirmButtonText: 'OK'
        });
    </script>";
    unset($_SESSION['delete_success']);
}

if (isset($_SESSION['delete_error'])) {
    $popup_script = "<script>
        Swal.fire({
            title: 'Error!',
            text: 'Failed to delete subcategory',
            icon: 'error',
            confirmButtonText: 'OK'
        });
    </script>";
    unset($_SESSION['delete_error']);
}
?>
