<?php
require_once "../../functions/admin/add_subcategory.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Subcategory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../styles/admin/add_subcategory.php" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-header  text-black d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Subcategory Management</h5>
            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addSubCategoryModal">
                <i class="bi bi-plus-circle me-1"></i> Add Subcategory
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <!-- <th width="80" class="text-center">ID</th> -->
                            <th>Subcategory Name</th>
                            <th>Category Name</th>
                            <th width="120" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
    <?php 
    $subcategories = $subcategory->getAllSubCategories();
    foreach($subcategories as $subcat): 
    ?>
    <tr>
        <!-- <td class="text-center"><?= htmlspecialchars($subcat['Id']) ?></td> -->
        <td><?= htmlspecialchars($subcat['Sub_Cat_Name']) ?></td>
        <td><?= htmlspecialchars($subcat['Cat_Name']) ?></td> <!-- Display associated category name -->
        <td class="text-center">
            <div class="btn-group btn-group-sm" role="group">
                <button class="btn btn-outline-warning" title="Edit" 
                        onclick="setEditData(<?= $subcat['Id'] ?>, '<?= addslashes($subcat['Sub_Cat_Name']) ?>', <?= $subcat['Cat_Id'] ?>)"
                        data-bs-toggle="modal" data-bs-target="#editSubCategoryModal">
                    <i class="bi bi-pencil-square"></i>
                </button>
                <button class="btn btn-outline-danger" title="Delete" 
                        onclick="confirmDelete(<?= $subcat['Id'] ?>)">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
</tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Subcategory Modal -->
<div class="modal fade" id="addSubCategoryModal" tabindex="-1" aria-labelledby="addSubCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addSubCategoryModalLabel">Add New Subcategory</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="add_subcategory.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="catId" class="form-label">Category Name</label>
                        <select class="form-select" id="catId" name="catId" required>
                            <option value="" disabled selected>Select Category</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['Id'] ?>"><?= htmlspecialchars($cat['Cat_Name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="subCatName" class="form-label">Subcategory Name</label>
                        <input type="text" class="form-control" id="subCatName" name="subCatName" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Subcategory</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Subcategory Modal -->
<div class="modal fade" id="editSubCategoryModal" tabindex="-1" aria-labelledby="editSubCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="editSubCategoryModalLabel">Edit Subcategory</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="edit_subcategory.php" method="POST">
                <input type="hidden" id="editSubCatId" name="subCatId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editCatId" class="form-label">Category Name</label>
                        <select class="form-select" id="editCatId" name="catId" required>
                            <option value="" disabled selected>Select Category</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['Id'] ?>"><?= htmlspecialchars($cat['Cat_Name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="editSubCatName" class="form-label">Subcategory Name</label>
                        <input type="text" class="form-control" id="editSubCatName" name="subCatName" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Update Subcategory</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="../../js/admin/add_subcategory.php"></script>

<?= $popup_script ?>
</body>
</html>
