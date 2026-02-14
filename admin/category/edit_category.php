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
$popup_icon = "error";
$redirect = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $catId = $_POST['catId'];
    $catName = trim($_POST['catName']);

    if (empty($catName)) {
        $popup_script = "Category name cannot be empty";
    } elseif ($category->categoryExists($catName, $catId)) {
        $popup_script = "Category already exists";
    } elseif ($category->updateCategory($catId, $catName)) {
        $popup_icon = "success";
        $popup_script = "Category updated successfully";
        $redirect = true;
    } else {
        $popup_script = "Failed to update category";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Category</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<script>
    Swal.fire({
        title: "<?= $popup_icon === 'success' ? 'Success!' : 'Error!' ?>",
        text: "<?= $popup_script ?>",
        icon: "<?= $popup_icon ?>",
        confirmButtonText: "OK"
    }).then(() => {
        <?= $redirect ? "window.location.href = 'add_category.php';" : "history.back();" ?>
    });
</script>
</body>
</html>
