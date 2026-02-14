<?php
require_once "../../functions/admin/f_staff/f_manage-staff.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!--<meta name="viewport" content="width=device-width, initial-scale=1.0">-->
    <title>Staff Management</title>
     <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<link href="../../styles/admin/manage_staff.css" rel="stylesheet" />
</head>
<body>
    <div class="container-fluid mt-4" style="max-width: 1600px;">
        <div class="card modern-card">
            <div class="card-header modern-header">
                <div class="header-content">
                    <div class="title-section">
                        <i class="bi bi-people me-2"></i>
                        <h5 class="mb-0">Manage Staff</h5>
                        <span class="badge bg-light text-dark ms-2"><?= count($staffList) ?> of <?= $totalPages ?> staff</span>
                    </div>
                    <div class="header-actions">
                        <a href="add_staff.php" class="btn btn-add">
                            <i class="bi bi-plus-lg me-1"></i> Add New Staff
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card-body">
                <!-- Bulk Actions Header -->
                <div class="bulk-header mb-3">
                    <div class="bulk-actions-container">
                        <button class="btn btn-activate-all" onclick="activateAllStaff()" disabled>
                            <i class="bi bi-check-circle me-1"></i> Activate All
                        </button>
                        <button class="btn btn-deactivate-all" onclick="deactivateAllStaff()" disabled>
                            <i class="bi bi-x-circle me-1"></i> Deactivate All
                        </button>
                    </div>
                </div>

               <!-- Modern Search and Filters -->
<div class="filters-section mb-4">
    <form method="get" class="filters-form">
        <div class="filters-container">
            <div class="filter-group">
                <i class="bi bi-search filter-icon"></i>
                <input type="text" name="search" class="filter-input" 
                       placeholder="Search by Name...  IPPIS... Email..." 
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            
            <div class="filter-group">
    <i class="bi bi-building filter-icon"></i>
    <select class="filter-select select2-department" name="department" id="department">
        <option value="">All Departments</option>
        <?php foreach ($departments as $dept): ?>
            <option value="<?= htmlspecialchars($dept) ?>" <?= $departmentFilter == $dept ? 'selected' : '' ?>>
                <?= htmlspecialchars($dept) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
            
            <div class="filter-group">
                <i class="bi bi-circle-fill filter-icon"></i>
                <select class="filter-select" name="status" id="status">
                    <option value="">All Statuses</option>
                    <option value="Active" <?= $statusFilter == 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $statusFilter == 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            
            <button class="filter-btn" type="submit">
                <i class="bi bi-funnel me-1"></i> Search
            </button>
            
            <?php if ($hasSearch): ?>
                <a href="manage_staff.php" class="clear-filters" title="Clear search">
                    <i class="bi bi-x-circle"></i> Clear
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Records Per Page Selector (only show when there are results) -->
<?php if ($hasSearch && $totalRecords > 0): ?>
<div class="records-selector mb-3">
    <label for="recordsPerPage" class="records-label">Show:</label>
    <select id="recordsPerPage" class="records-select">
        <option value="5" <?= $limit == 5 ? 'selected' : '' ?>>5</option>
        <option value="25" <?= $limit == 25 || !isset($_GET['limit']) ? 'selected' : '' ?>>25</option>
        <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
        <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
    </select>
</div>
<?php endif; ?>

               <!-- Bulk Actions Form -->
<form method="post" id="bulkActionForm" class="bulk-actions-form mb-3">
    <div class="bulk-form-container">
        <div class="bulk-select-group">
            <select class="bulk-action-select" name="bulk_action" id="bulkAction">
                <option value="">Bulk Actions</option>
                <option value="activate">Activate Selected</option>
                <option value="deactivate">Deactivate Selected</option>
                <option value="delete">Delete Selected</option>
            </select>
            <button type="button" class="btn btn-apply-bulk" onclick="applyBulkAction()">
                <i class="bi bi-check2 me-1"></i> Apply
            </button>
        </div>
        
        <div class="select-all-group">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="selectAll">
                <label class="form-check-label" for="selectAll">Select All</label>
            </div>
        </div>
    </div>
</form>

                <!-- Records Per Page Selector -->
                <!--<div class="records-selector mb-3">-->
                <!--    <label for="recordsPerPage" class="records-label">Show:</label>-->
                <!--    <select id="recordsPerPage" class="records-select">-->
                <!--        <option value="5" <?= $limit == 5 ? 'selected' : '' ?>>5</option>-->
                <!--        <option value="25" <?= $limit == 25 || !isset($_GET['limit']) ? 'selected' : '' ?>>25</option>-->
                <!--        <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>-->
                <!--        <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>-->
                <!--    </select>-->
                <!--</div>-->

                <!-- Modern Table -->
<div class="table-modern">
    <table class="modern-table">
        <thead>
            <tr>
                <th class="col-checkbox">
                    <input type="checkbox" id="selectAllRows">
                </th>
                <th class="col-ippis">IPPIS No</th>
                <th class="col-fullname">Full Name</th>
                <th class="col-department">Department</th>
                <th class="col-email">Email</th>
                <th class="col-status">Status</th>
                <th class="col-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($hasSearch && !empty($staffList)): ?>
                <?php $counter = ($page - 1) * $limit + 1; ?>
                <?php foreach ($staffList as $index => $staffMember): ?>
                <?php
                // Skip invalid records
                if (!is_array($staffMember) || empty($staffMember['IppisNo'])) {
                    error_log("Skipping invalid record at index $index: " . print_r($staffMember, true));
                    continue;
                }
                
                // Properly escape ALL data
                $id = htmlspecialchars($staffMember['Id'] ?? '', ENT_QUOTES, 'UTF-8');
                $ippis = htmlspecialchars($staffMember['IppisNo'] ?? '', ENT_QUOTES, 'UTF-8');
                $fullname = htmlspecialchars($staffMember['FullName'] ?? '', ENT_QUOTES, 'UTF-8');
                $department = htmlspecialchars($staffMember['Department'] ?? '', ENT_QUOTES, 'UTF-8');
                $email = htmlspecialchars($staffMember['Email'] ?? '', ENT_QUOTES, 'UTF-8');
                $status = htmlspecialchars($staffMember['Status'] ?? 'Unknown', ENT_QUOTES, 'UTF-8');
                $firstName = htmlspecialchars($staffMember['FirstName'] ?? '', ENT_QUOTES, 'UTF-8');
                $middleName = htmlspecialchars($staffMember['MiddleName'] ?? '', ENT_QUOTES, 'UTF-8');
                $surname = htmlspecialchars($staffMember['Surname'] ?? '', ENT_QUOTES, 'UTF-8');
                ?>
                <tr id="row-<?= $id ?>">
                    <td class="col-checkbox">
                        <input type="checkbox" class="staff-checkbox" name="staff_ids[]" value="<?= $id ?>">
                    </td>
                    <td class="col-ippis">
                        <span class="ippis-no"><?= $ippis ?></span>
                    </td>
                    <td class="col-fullname">
                        <span class="fullname"><?= $fullname ?></span>
                    </td>
                    <td class="col-department">
                        <span class="department"><?= $department ?></span>
                    </td>
                    <td class="col-email">
                        <span class="email"><?= $email ?></span>
                    </td>
                    <td class="col-status">
                        <span class="status-badge status-<?= strtolower($status) ?>">
                            <?= $status ?>
                        </span>
                    </td>
                    <td class="col-actions">
                        <div class="action-buttons">
                          <!-- Edit Button -->
<button class="btn-action btn-edit" 
        onclick="openEditModal(<?= htmlspecialchars(json_encode($staffMember), ENT_QUOTES, 'UTF-8') ?>)"
        title="Edit Staff">
    <i class="bi bi-pencil"></i>
</button>

<!-- Toggle Status Button -->
<button class="btn-action btn-toggle-status" 
        onclick="toggleStaffStatus(<?= $id ?>, '<?= $status ?>', this)"
        title="<?= $status === 'Active' ? 'Deactivate' : 'Activate' ?> Staff">
    <i class="bi bi-power"></i>
</button>

<!-- Delete Button with staff name for confirmation -->
<!-- Delete Button with staff name for confirmation -->
<button class="btn-action btn-delete" 
        onclick="confirmDelete(<?= $id ?>, '<?= addslashes($firstName . ' ' . $surname) ?>')"
        title="Delete Staff">
    <i class="bi bi-trash"></i>
</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php elseif ($hasSearch && empty($staffList)): ?>
                <tr>
                    <td colspan="7" class="no-data">
                        <div class="no-data-content">
                            <i class="bi bi-search"></i>
                            <p>No staff members found</p>
                            <small>Try adjusting your search terms or filters</small>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="no-data">
                        <div class="no-data-content">
                            <i class="bi bi-people"></i>
                            <p>No search performed</p>
                            <small>Use the search filters above to find staff members</small>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination (only show when there are results) -->
<?php if ($hasSearch && $totalPages > 1): ?>
<div class="pagination-section">
    <div class="pagination-info">
        Page <?= $page ?> of <?= $totalPages ?>
    </div>
    <nav class="modern-pagination">
        <?php if ($page > 1): ?>
            <a class="pagination-btn" 
               href="?search=<?= urlencode($search) ?>&department=<?= urlencode($departmentFilter) ?>&status=<?= urlencode($statusFilter) ?>&limit=<?= $limit ?>&page=<?= $page - 1 ?>">
                <i class="bi bi-chevron-left"></i>
            </a>
        <?php endif; ?>
        
        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
            <a class="pagination-btn <?= $p === $page ? 'active' : '' ?>" 
               href="?search=<?= urlencode($search) ?>&department=<?= urlencode($departmentFilter) ?>&status=<?= urlencode($statusFilter) ?>&limit=<?= $limit ?>&page=<?= $p ?>">
                <?= $p ?>
            </a>
        <?php endfor; ?>
        
        <?php if ($page < $totalPages): ?>
            <a class="pagination-btn" 
               href="?search=<?= urlencode($search) ?>&department=<?= urlencode($departmentFilter) ?>&status=<?= urlencode($statusFilter) ?>&limit=<?= $limit ?>&page=<?= $page + 1 ?>">
                <i class="bi bi-chevron-right"></i>
            </a>
        <?php endif; ?>
    </nav>
</div>
<?php endif; ?>

     <!-- Edit Staff Modal -->
<div class="modal fade" id="editStaffModal" tabindex="-1" aria-labelledby="editStaffModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="editStaffModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Staff</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editStaffForm">
                <div class="modal-body">
                    <input type="hidden" name="id" id="editStaffId">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label required-field">IPPIS No</label>
                            <input type="text" name="ippisNo" id="editIppis" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required-field">Email</label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label required-field">First Name</label>
                            <input type="text" name="firstName" id="editFirstName" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Middle Name</label>
                            <input type="text" name="middleName" id="editMiddleName" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required-field">Surname</label>
                            <input type="text" name="surname" id="editSurname" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label required-field">Department</label>
                            <select name="department" id="editDepartment" class="form-select select2-department-edit" required>
                                <option value="">Select or type department...</option>
                                <?php if (!empty($departments)): ?>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>No departments found</option>
                                <?php endif; ?>
                            </select>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                Select from existing departments or type a new one
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required-field">Status</label>
                            <select name="status" id="editStatus" class="form-select" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    <!-- Bootstrap 5 JS -->
    <!--<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>-->
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
   
    <!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
   <script src="../../js/admin/manage_staff.js"></script>
</body>
</html>