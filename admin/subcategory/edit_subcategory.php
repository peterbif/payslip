<?php
require_once '../includes/config.php';
require_once '../includes/Category.php';
require_once '../includes/SubCategory.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$category = new Category();
$subcategory = new SubCategory();
$popup_script = "";
$popup_icon = "error";
$redirect = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $catId = $_POST['catId'];
    $subCatName = trim($_POST['subCatName']);
    $subCatId = $_POST['subCatId'];

    // Validate input
    if (empty($subCatName)) {
        $popup_script = "SubCategory name cannot be empty";
    } elseif ($subcategory->subcategoryExists($subCatName, $catId)) {
        $popup_script = "SubCategory already exists";
    } elseif ($subcategory->updateSubCategory($subCatId, $subCatName)) { // <-- corrected
        $popup_icon = "success";
        $popup_script = "SubCategory updated successfully";
        $redirect = true;
    } else {
        $popup_script = "Failed to update SubCategory";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit SubCategory</title>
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
        <?= $redirect ? "window.location.href = 'add_subcategory.php';" : "history.back();" ?>
    });
</script>
</body>
</html>
