<?php
require_once "../../functions/admin/f_staff/f_add-staff.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<link href="../../styles/admin/add_staff.css" rel="stylesheet">
<style>
:root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --success-color: #4cc9f0;
            --info-color: #4895ef;
            --warning-color: #f72585;
            --light-bg: #f8f9fa;
            --dark-bg: #212529;
            --sidebar-width: 280px;
            --sidebar-collapsed-width: 70px;
            --border-radius: 12px;
            --shadow: 0 8px 30px rgba(0,0,0,0.08);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
</style>

</head>
<body>
    <div class="container">
        <div class="form-container">
        <div class="form-header d-flex justify-content-between align-items-center mb-4">
    <h4 class="form-title mb-0">Add New Staff Member</h4>
    <div>
        <a href="download_sample.php" class="btn btn-info btn-sm me-2">
            <i class="fas fa-file-excel me-2"></i> Sample
        </a>
        <button type="button" class="btn btn-primary btn-sm me-2" data-bs-toggle="modal" data-bs-target="#importModal">
            <i class="fas fa-file-import me-2"></i> Import
        </a>
       <button type="button" class="btn btn-warning btn-sm me-2" id="checkStaffStats">
                <i class="fas fa-database"></i> Check Staff Stats
            </button>
    </div>
</div>
            <form id="addStaffForm" method="POST" autocomplete="off">
                <div class="row g-3 mb-4">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="required-field">IPPIS No / Gifmis No</label>
                            <input type="text" name="ippisNo" value="<?= htmlspecialchars($ippisNo) ?>" 
                                   class="form-control form-control-lg" required>
                        </div>
                    </div>
                    
                    </div>
                    
                    <div class="row g-3 mb-4">
      <div class="col-md-12">
    <div class="form-group">
        <label class="required-field">Department</label>
        <select name="department" id="addDepartment" class="form-select select2-department-add" required>
            <option value="">Select or type department...</option>
            <?php if (!empty($departments)): ?>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= htmlspecialchars($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dept) ?>
                    </option>
                <?php endforeach; ?>
            <?php else: ?>
                <option value="" disabled>No departments found</option>
            <?php endif; ?>
        </select>
        <div class="form-text">
            <i class="fas fa-info-circle me-1"></i>
            Select from existing departments or type a new one
        </div>
    </div>
</div>

                </div>
                
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="required-field">First Name</label>
                            <input type="text" name="firstName" value="<?= htmlspecialchars($firstName) ?>" 
                                   class="form-control form-control-lg" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Middle Name</label>
                            <input type="text" name="middleName" value="<?= htmlspecialchars($middleName) ?>" 
                                   class="form-control form-control-lg">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="required-field">Surname</label>
                            <input type="text" name="surname" value="<?= htmlspecialchars($surname) ?>" 
                                   class="form-control form-control-lg" required>
                        </div>
                    </div>
                </div>
                
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label class="required-field">Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" 
                                   class="form-control form-control-lg" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="required-field">Status</label>
                            <select name="status" class="form-select form-select-lg" required>
                                <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                                <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
            <a href="manage_staff.php" class="btn btn-secondary btn-lg me-md-2">
                <i class="fas fa-arrow-left me-2"></i> Cancel
            </a>
            <button type="submit" class="btn btn-success btn-lg" id="submitBtn">
                <i class="fas fa-save me-2"></i> Save Staff
            </button>
        </div>
            </form>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!--<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>-->
        <!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- Import Excel Modal -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importModalLabel">Import Staff from Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="importForm" method="POST" enctype="multipart/form-data" action="import_staff.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="excelFile" class="form-label">Select Excel File</label>
                        <input class="form-control" type="file" id="excelFile" name="excelFile" accept=".xlsx, .xls" required>
                    </div>
                    <div class="alert alert-info">
                        <strong>Note:</strong> 
                        <ul>
                            <li>Download the staff (sample) format first to ensure proper formatting</li>
                            <li>First row should contain column headers</li>
                            <li>Check the Last staff ID by clicking on check last ID Button</li>
                            <li>File must be in Excel format (.xlsx, .xls)</li>
                            <li>Default login will be the staff's IPPIS number</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>
    
</div>

<script src="../../js/admin/add_staff.js"></script>
</body>
</html>