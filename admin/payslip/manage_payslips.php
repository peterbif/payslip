<?php
require_once "../../functions/admin/f_payslip/f_manage-payslip.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Payslips - UCH Ibadan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../../styles/admin/manage_payslip.css">
</head>
<body>

<div class="container-fluid table-container">
    <!-- Page Header -->
    <div class="page-header">
        <h3><i class="bi bi-file-earmark-text me-2"></i>Manage Payslips</h3>
        <p class="mb-0 opacity-75">Upload, view, and manage staff payslip documents</p>
    </div>

    <!-- Search and Controls -->
    <div class="search-container">
        <form class="row g-3 align-items-end" method="get">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Search Payslips</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="text" name="search" class="form-control border-start-0" 
                           placeholder="Search by document name, year, month, or category..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Records</label>
                <select name="limit" class="form-select" onchange="this.form.submit()">
                    <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
                    <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
                    <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                    <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Records Info -->
    <div class="records-control d-flex justify-content-between align-items-center">
        <div class="records-info">
            <span class="text-muted">
                Showing <?= ($page - 1) * $limit + 1 ?> to <?= min($page * $limit, $totalRecords) ?> 
                of <?= $totalRecords ?> records
            </span>
        </div>
        <div class="records-actions">
            <a href="upload_payslip.php" class="btn btn-success btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Upload New Payslip
            </a>
        </div>
    </div>

    <!-- Modern Table -->
    <div class="table-responsive">
        <table class="modern-table">
            <thead>
                <tr>
                    <th width="10%">Year</th>
                    <th width="12%">Month</th>
                    <th width="18%">Category</th>
                    <th width="18%">Sub-Category</th>
                    <th width="22%">Document Name</th>
                    <th width="12%">Upload Date</th>
                    <th width="8%">Actions</th>
                </tr>
            </thead>
            <tbody id="payslips-table-body">
                <?php if (!empty($payslipList)): ?>
                    <?php foreach ($payslipList as $payslip): ?>
                        <tr data-payslip-id="<?= $payslip['Id'] ?>">
                            <td>
                                <span class="year-badge"><?= htmlspecialchars($payslip['Year']) ?></span>
                            </td>
                            <td>
                                <span class="month-badge"><?= htmlspecialchars($payslip['Month']) ?></span>
                            </td>
                            <td>
                                <span class="category-badge"><?= htmlspecialchars($payslip['Category']) ?></span>
                            </td>
                            <td>
                                <span class="text-muted"><?= htmlspecialchars($payslip['Sub_Category'] ?? 'N/A') ?></span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>
                                    <span class="document-name"><?= htmlspecialchars($payslip['Doc_Name']) ?></span>
                                </div>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?= date('M j, Y', strtotime($payslip['Created_At'])) ?>
                                </small>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <!--<button class="btn-action btn-view" -->
                                    <!--        onclick="viewPayslip(<?= $payslip['Id'] ?>)"-->
                                    <!--        title="View Payslip">-->
                                    <!--    <i class="bi bi-eye"></i>-->
                                    <!--</button>-->
                                    <!--<button class="btn-action btn-edit" -->
                                    <!--        onclick="openEditModal(<?= htmlspecialchars(json_encode($payslip), ENT_QUOTES, 'UTF-8') ?>)"-->
                                    <!--        title="Edit Payslip">-->
                                    <!--    <i class="bi bi-pencil"></i>-->
                                    <!--</button>-->
                                    <button class="btn-action btn-delete" 
                                            onclick="confirmDelete(<?= $payslip['Id'] ?>, '<?= addslashes($payslip['Year']) ?>', '<?= addslashes($payslip['Month']) ?>', '<?= addslashes($payslip['Category']) ?>', '<?= addslashes($payslip['Sub_Category'] ?? 'N/A') ?>', '<?= addslashes($payslip['Doc_Name']) ?>')"
                                            title="Delete Payslip">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="bi bi-file-earmark-excel"></i>
                                <h5>No payslips found</h5>
                                <p class="text-muted">
                                    <?= $search ? 'Try adjusting your search criteria' : 'Get started by uploading a new payslip' ?>
                                </p>
                                <?php if (!$search): ?>
                                    <a href="upload_payslip.php" class="btn btn-primary">
                                        <i class="bi bi-upload me-1"></i> Upload First Payslip
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination-container">
        <nav aria-label="Payslip pagination">
            <ul class="pagination justify-content-center mb-0">
                <!-- Previous Page -->
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&limit=<?= $limit ?>&page=<?= $page - 1 ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>

                <!-- Page Numbers -->
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?search=<?= urlencode($search) ?>&limit=<?= $limit ?>&page=<?= $p ?>">
                            <?= $p ?>
                        </a>
                    </li>
                <?php endfor; ?>

                <!-- Next Page -->
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&limit=<?= $limit ?>&page=<?= $page + 1 ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<!-- Enhanced Delete Confirmation Modal -->
<div class="modal fade" id="deletePayslipModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle me-2"></i>Confirm Deletion
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Warning:</strong> This action cannot be undone. The payslip file will be permanently deleted from the system.
                </div>

                <!-- Payslip Details -->
                <div class="payslip-details-card p-3 mb-3 border rounded">
                    <h6 class="fw-semibold mb-3 text-danger">Payslip to be deleted:</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <small class="text-muted">Year:</small>
                            <div class="fw-semibold" id="deleteYear"></div>
                        </div>
                        <div class="col-6">
                            <small class="text-muted">Month:</small>
                            <div class="fw-semibold" id="deleteMonth"></div>
                        </div>
                        <div class="col-6">
                            <small class="text-muted">Category:</small>
                            <div class="fw-semibold" id="deleteCategory"></div>
                        </div>
                        <div class="col-6">
                            <small class="text-muted">Sub-Category:</small>
                            <div class="fw-semibold" id="deleteSubCategory"></div>
                        </div>
                        <div class="col-12">
                            <small class="text-muted">Document:</small>
                            <div class="fw-semibold text-truncate" id="deleteDocName"></div>
                        </div>
                    </div>
                </div>

                <!-- Security Verification -->
                <div class="security-verification">
                    <label class="form-label fw-semibold text-danger">
                        <i class="bi bi-shield-lock me-1"></i>Security Verification
                    </label>
                    <p class="small text-muted mb-2">
                        To confirm deletion, please enter the passkey:
                    </p>
                    <div class="input-group">
                        <span class="input-group-text bg-light">
                            <i class="bi bi-person-check text-muted"></i>
                        </span>
                        <input type="text" class="form-control" id="superadminUsername" 
                               placeholder="Enter 'passkey' to confirm" autocomplete="off">
                    </div>
                    <div class="form-text text-muted">
                        Type the passkey  to proceed with deletion.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn" disabled>
                    <i class="bi bi-trash me-1"></i> Delete Permanently
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap and JS -->
<!--<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>-->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../js/admin/manage_payslip.js"></script>
</body>
</html>