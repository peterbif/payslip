<?php
require_once '../../functions/superadmin/f_add-admin.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Management Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../styles/superadmin/add_admin.css" rel="stylesheet">
    <!-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" /> -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color:   #0ea75b;
            --secondary-color: #28a745;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
            --light-bg: #f8f9fa;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

       
    </style>
</head>
<body>
    <!-- Main Container -->
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="glass-card p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1" style="color: var(--primary-color);">
                                <i class="fas fa-user-shield me-2"></i>Admin Management
                            </h2>
                            <p class="text-muted mb-0">Manage administrator accounts and permissions</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                            <i class="fas fa-plus-circle me-2"></i>Add New Admin
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <h5 class="mb-0"><?= $total_admins ?></h5>
                            <p class="mb-0 opacity-75">Total Admins</p>
                        </div>
                        <i class="fas fa-chart-line fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stats-card" style="background: linear-gradient(135deg, #06d6a0, #118ab2);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <h5 class="mb-0"><?= $active_admins ?></h5>
                            <p class="mb-0 opacity-75">Active Admins</p>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stats-card" style="background: linear-gradient(135deg, #f72585, #7209b7);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-icon">
                                <i class="fas fa-user-crown"></i>
                            </div>
                            <h5 class="mb-0"><?= $super_admins ?></h5>
                            <p class="mb-0 opacity-75">Super Admins</p>
                        </div>
                        <i class="fas fa-shield-alt fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stats-card" style="background: linear-gradient(135deg, #ff9e00, #ff6b00);">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-icon">
                                <i class="fas fa-history"></i>
                            </div>
                            <h5 class="mb-0"><?= count($recent_activities) ?></h5>
                            <p class="mb-0 opacity-75">Recent Activities</p>
                        </div>
                        <i class="fas fa-clock fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Filter Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="glass-card p-4">
                    <form method="GET" id="searchForm" class="row g-3">
                        <div class="col-md-4">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" class="form-control" name="search" placeholder="Search by username..." 
                                       value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="status" id="statusFilter">
                                <option value="">All Status</option>
                                <option value="1" <?= $status_filter === '1' ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= $status_filter === '0' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="type" id="typeFilter">
                                <option value="">All Types</option>
                                <option value="1" <?= $type_filter === '1' ? 'selected' : '' ?>>Admin</option>
                                <option value="2" <?= $type_filter === '2' ? 'selected' : '' ?>>Super Admin</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-2"></i>Filter
                            </button>
                        </div>
                    </form>

                    <!-- Active Filters Display -->
                    <?php if (!empty($search) || $status_filter !== '' || $type_filter !== ''): ?>
                    <div class="mt-3">
                        <small class="text-muted">Active filters:</small>
                        <?php if (!empty($search)): ?>
                            <span class="filter-chip">
                                Search: "<?= htmlspecialchars($search) ?>"
                                <i class="fas fa-times" onclick="removeFilter('search')"></i>
                            </span>
                        <?php endif; ?>
                        <?php if ($status_filter !== ''): ?>
                            <span class="filter-chip">
                                Status: <?= $status_filter === '1' ? 'Active' : 'Inactive' ?>
                                <i class="fas fa-times" onclick="removeFilter('status')"></i>
                            </span>
                        <?php endif; ?>
                        <?php if ($type_filter !== ''): ?>
                            <span class="filter-chip">
                                Type: <?= $type_filter === '2' ? 'Super Admin' : 'Admin' ?>
                                <i class="fas fa-times" onclick="removeFilter('type')"></i>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($search) || $status_filter !== '' || $type_filter !== ''): ?>
                            <button class="btn btn-sm btn-outline-secondary ms-2" onclick="clearAllFilters()">
                                <i class="fas fa-times"></i> Clear All
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="row">
            <!-- Admins Table -->
          <!-- Admins Table -->
<div class="col-xl-12 col-lg-7">
    <div class="glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0">Admin List</h5>
            <div class="text-muted">
                Showing <?= count($admins) ?> of <?= $total_records ?> admins
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th width="60" class="text-center">S/N</th>
                        <th>Admin</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th width="180" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($admins)): ?>
                        <?php 
                        // Calculate starting serial number based on pagination
                        $serial_number = ($current_page - 1) * $records_per_page + 1;
                        ?>
                        <?php foreach($admins as $admin_item): ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $serial_number ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center me-3" 
                                         style="width: 40px; height: 40px;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div>
                                        <strong><?= htmlspecialchars($admin_item['Username'] ?? $admin_item['username']) ?></strong>
                                        <div class="text-muted small">
                                            Joined <?= date('M d, Y', strtotime($admin_item['RegDate'] ?? $admin_item['regdate'])) ?>
                                            <br>
                                            <small>ID: #<?= $admin_item['Id'] ?? $admin_item['id'] ?></small>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= ($admin_item['admin_level'] ?? $admin_item['admin_level']) == 2 ? 'badge-superadmin' : 'badge-admin' ?>">
                                    <i class="fas <?= ($admin_item['admin_level'] ?? $admin_item['admin_level']) == 2 ? 'fa-crown' : 'fa-user-tie' ?> me-1"></i>
                                    <?= ($admin_item['admin_level'] ?? $admin_item['admin_level']) == 2 ? 'Super Admin' : 'Admin' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= ($admin_item['is_active'] ?? $admin_item['is_active']) ? 'badge-active' : 'badge-inactive' ?>">
                                    <i class="fas <?= ($admin_item['is_active'] ?? $admin_item['is_active']) ? 'fa-check-circle' : 'fa-times-circle' ?> me-1"></i>
                                    <?= ($admin_item['is_active'] ?? $admin_item['is_active']) ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                    $regDate = $admin_item['RegDate'] ?? $admin_item['regdate'] ?? null;
                                    if ($regDate) {
                                        echo date('M d, Y', strtotime($regDate));
                                    } else {
                                        echo '<span class="text-muted">N/A</span>';
                                    }
                                ?>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-primary action-btn" title="Edit"
                                        onclick="setEditData(
                                            <?= $admin_item['Id'] ?? $admin_item['id'] ?>, 
                                            '<?= addslashes($admin_item['Username'] ?? $admin_item['username']) ?>', 
                                            <?= $admin_item['admin_level'] ?? $admin_item['admin_level'] ?>, 
                                            <?= $admin_item['is_active'] ?? $admin_item['is_active'] ?>)"
                                        data-bs-toggle="modal" data-bs-target="#editAdminModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                
                                <?php if (($admin_item['Id'] ?? $admin_item['id']) != $_SESSION['admin_id']): ?>
                                    <?php if ($admin_item['is_active'] ?? $admin_item['is_active']): ?>
                                        <button class="btn btn-sm btn-outline-warning action-btn" title="Deactivate"
                                                onclick="confirmDeactivate(
                                                    <?= $admin_item['Id'] ?? $admin_item['id'] ?>, 
                                                    '<?= addslashes($admin_item['Username'] ?? $admin_item['username']) ?>')">
                                            <i class="fas fa-eye-slash"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-success action-btn" title="Activate"
                                                onclick="confirmActivate(
                                                    <?= $admin_item['Id'] ?? $admin_item['id'] ?>, 
                                                    '<?= addslashes($admin_item['Username'] ?? $admin_item['username']) ?>')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-outline-danger action-btn" title="Delete"
                                            onclick="confirmDelete(
                                                <?= $admin_item['Id'] ?? $admin_item['id'] ?>, 
                                                '<?= addslashes($admin_item['Username'] ?? $admin_item['username']) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php 
                        $serial_number++; // Increment serial number for next row
                        ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="fas fa-user-slash fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No admins found</h5>
                            <p class="text-muted">Try adjusting your search or filters</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <!-- Previous Page -->
                <li class="page-item <?= $current_page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page - 1])) ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                
                <!-- Page Numbers -->
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == 1 || $i == $total_pages || ($i >= $current_page - 2 && $i <= $current_page + 2)): ?>
                        <li class="page-item <?= $i == $current_page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php elseif ($i == $current_page - 3 || $i == $current_page + 3): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <!-- Next Page -->
                <li class="page-item <?= $current_page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page + 1])) ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

            <!-- Recent Activity Sidebar -->
            <!-- <div class="col-xl-4 col-lg-5 mt-4 mt-lg-0">
                <div class="glass-card p-4 h-100">
                    <h5 class="mb-4">
                        <i class="fas fa-history me-2"></i>Recent Activities
                    </h5>
                    
                    <div class="recent-activity">
                        <?php if (!empty($recent_activities)): ?>
                            <?php foreach($recent_activities as $activity): ?>
                            <div class="activity-item">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0">
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" 
                                             style="width: 36px; height: 36px;">
                                            <i class="fas fa-user-cog"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="d-flex justify-content-between">
                                            <strong><?= htmlspecialchars($activity['username']) ?></strong>
                                            <small class="text-muted">
                                                <?= date('H:i', strtotime($activity['created_at'])) ?>
                                            </small>
                                        </div>
                                        <p class="mb-1 small"><?= htmlspecialchars($activity['action']) ?></p>
                                        <small class="text-muted">
                                            <?= date('M d', strtotime($activity['created_at'])) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-clock fa-2x text-muted mb-3"></i>
                                <p class="text-muted mb-0">No recent activities</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div> -->
   </div>

    <!-- Add Admin Modal -->
    <div class="modal fade" id="addAdminModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Add New Admin
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="add_admin.php" method="POST" id="addAdminForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required
                                   placeholder="Enter username">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password" name="password" required
                                       placeholder="Enter password" oninput="checkPasswordStrength(this.value)">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                            <small class="text-muted">Password strength: <span id="strengthText">None</span></small>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required
                                       placeholder="Confirm password">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="mt-1" id="passwordMatch"></div>
                        </div>
                        <div class="mb-3">
                            <label for="admin_level" class="form-label">Admin Type</label>
                            <select class="form-select" id="admin_level" name="admin_level" required>
                                <option value="1">Admin</option>
                                <option value="2">Super Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Admin</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Admin Modal -->
    <div class="modal fade" id="editAdminModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-edit me-2"></i>Edit Admin
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="edit_admin.php" method="POST" id="editAdminForm">
                    <input type="hidden" id="editAdminId" name="adminId">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editUsername" class="form-label">Username</label>
                            <input type="text" class="form-control" id="editUsername" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="editPassword" class="form-label">New Password (leave blank to keep current)</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="editPassword" name="password" 
                                       placeholder="Enter new password" oninput="checkPasswordStrength(this.value, 'edit')">
                                <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('editPassword')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="editPasswordStrength"></div>
                            <small class="text-muted">Password strength: <span id="editStrengthText">None</span></small>
                        </div>
                        <div class="mb-3">
                            <label for="editAdminLevel" class="form-label">Admin Type</label>
                            <select class="form-select" id="editAdminLevel" name="admin_level" required>
                                <option value="1">Admin</option>
                                <option value="2">Super Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="is_active" id="editActive1" value="1">
                                    <label class="form-check-label" for="editActive1">
                                        <i class="fas fa-check-circle text-success me-1"></i>Active
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="is_active" id="editActive0" value="0">
                                    <label class="form-check-label" for="editActive0">
                                        <i class="fas fa-times-circle text-danger me-1"></i>Inactive
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Admin</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="../../js/superadmin/add_admin.js"></script>
    <!-- <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> -->
    <?= $popup_script ?>
</body>
</html>