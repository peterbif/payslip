<?php
require_once '../../functions/superadmin/f_activitylog.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Activity Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font@7.2.96/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../../styles/superadmin/activitylog.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --info-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }   
    </style>
</head>
<body style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh;">
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h2 mb-1 fw-bold text-dark">Activity Monitor</h1>
                        <p class="text-muted mb-0">Real-time tracking of administrator activities</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="?export=csv&<?= http_build_query($_GET) ?>" class="btn export-btn">
                            <i class="mdi mdi-file-export"></i> Export CSV
                        </a>
                        <button class="btn btn-light" onclick="window.print()">
                            <i class="mdi mdi-printer"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistics Dashboard -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="stat-card total">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75">Total Actions</h6>
                            <h2 class="mb-0 fw-bold"><?= number_format($stats['total_actions'] ?? 0) ?></h2>
                        </div>
                        <i class="mdi mdi-chart-timeline-variant fs-1 opacity-50"></i>
                    </div>
                    <div class="mt-3 d-flex justify-content-between">
                        <small class="opacity-75">Last 30 days</small>
                        <?php if ($hasEnhancedColumns && isset($stats['avg_duration'])): ?>
                            <small class="opacity-75">Avg: <?= round($stats['avg_duration']) ?>ms</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="stat-card admins">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75">Active Admins</h6>
                            <h2 class="mb-0 fw-bold"><?= number_format($stats['unique_admins'] ?? 0) ?></h2>
                        </div>
                        <i class="mdi mdi-account-group fs-1 opacity-50"></i>
                    </div>
                    <div class="mt-3">
                        <small class="opacity-75">Currently active administrators</small>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="stat-card logins">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75">Logins</h6>
                            <h2 class="mb-0 fw-bold"><?= number_format($stats['logins'] ?? 0) ?></h2>
                        </div>
                        <i class="mdi mdi-login fs-1 opacity-50"></i>
                    </div>
                    <div class="mt-3">
                        <small class="opacity-75">Successful authentication attempts</small>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="stat-card ops">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75">Operations</h6>
                            <h2 class="mb-0 fw-bold"><?= number_format($stats['operations'] ?? 0) ?></h2>
                        </div>
                        <i class="mdi mdi-cog fs-1 opacity-50"></i>
                    </div>
                    <div class="mt-3">
                        <small class="opacity-75">Performed administrative actions</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filters Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="glass-card p-4">
                    <h5 class="mb-3 text-dark">
                        <i class="mdi mdi-filter-variant me-2"></i> Filters
                    </h5>
                    <form method="get" class="row g-3">
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label text-dark">Search Admin</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="mdi mdi-account-search"></i>
                                </span>
                                <input type="text" name="search_admin" class="form-control border-start-0" 
                                       placeholder="Username or ID..." value="<?= htmlspecialchars($filters['search_admin']) ?>">
                            </div>
                        </div>
                        
                        <div class="col-xl-2 col-md-4 col-sm-6">
                            <label class="form-label text-dark">Action Type</label>
                            <select name="activity_type" class="form-select">
                                <option value="">All Types</option>
                                <option value="login" <?= $filters['activity_type'] == 'login' ? 'selected' : '' ?>>Login</option>
                                <option value="logout" <?= $filters['activity_type'] == 'logout' ? 'selected' : '' ?>>Logout</option>
                                <option value="operation" <?= $filters['activity_type'] == 'operation' ? 'selected' : '' ?>>Operation</option>
                            </select>
                        </div>
                        
                        <?php if ($hasEnhancedColumns): ?>
                        <div class="col-xl-2 col-md-4 col-sm-6">
                            <label class="form-label text-dark">Severity</label>
                            <select name="severity" class="form-select">
                                <option value="">All Levels</option>
                                <option value="info" <?= $filters['severity'] == 'info' ? 'selected' : '' ?>>Info</option>
                                <option value="warning" <?= $filters['severity'] == 'warning' ? 'selected' : '' ?>>Warning</option>
                                <option value="error" <?= $filters['severity'] == 'error' ? 'selected' : '' ?>>Error</option>
                            </select>
                        </div>
                        
                        <div class="col-xl-2 col-md-4 col-sm-6">
                            <label class="form-label text-dark">Module</label>
                            <select name="module" class="form-select">
                                <option value="">All Modules</option>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?= htmlspecialchars($module) ?>" 
                                        <?= $filters['module'] == $module ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(ucfirst($module)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="col-xl-3 col-md-8 col-sm-12">
                            <label class="form-label text-dark">Date Range</label>
                            <div class="input-group">
                                <input type="date" name="date_from" class="form-control" 
                                       value="<?= htmlspecialchars($filters['date_from']) ?>">
                                <span class="input-group-text bg-light">to</span>
                                <input type="date" name="date_to" class="form-control" 
                                       value="<?= htmlspecialchars($filters['date_to']) ?>">
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label text-dark">IP Address</label>
                            <input type="text" name="ip_address" class="form-control" 
                                   placeholder="Search by IP..." value="<?= htmlspecialchars($filters['ip_address']) ?>">
                        </div>
                        
                        <div class="col-xl-2 col-md-4 col-sm-6">
                            <label class="form-label text-dark">Per Page</label>
                            <select name="per_page" class="form-select" onchange="this.form.submit()">
                                <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10</option>
                                <option value="20" <?= $per_page == 20 ? 'selected' : '' ?>>20</option>
                                <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100</option>
                            </select>
                        </div>
                        
                        <div class="col-xl-7 col-md-8 col-sm-12 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="mdi mdi-filter-apply me-2"></i> Apply Filters
                            </button>
                            <a href="?" class="btn btn-outline-secondary px-4">
                                <i class="mdi mdi-filter-remove me-2"></i> Clear All
                            </a>
                        </div>
                    </form>
                    
                    <!-- Active Filters -->
                    <?php if (array_filter($filters)): ?>
                    <div class="mt-3 pt-3 border-top">
                        <small class="text-muted d-block mb-2">Active Filters:</small>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($filters as $key => $value): ?>
                                <?php if (!empty($value)): ?>
                                    <span class="filter-tag">
                                        <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $key))) ?>: 
                                        <strong><?= htmlspecialchars($value) ?></strong>
                                        <a href="?<?= http_build_query(array_merge($_GET, [$key => ''])) ?>" 
                                           class="ms-2 text-danger">
                                            <i class="mdi mdi-close"></i>
                                        </a>
                                    </span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Activity Timeline -->
        <div class="row">
            <div class="col-12">
                <div class="glass-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0 text-dark">
                            <i class="mdi mdi-timeline-clock me-2"></i> Recent Activities
                            <small class="text-muted ms-2"><?= count($logs) ?> of <?= $total_logs ?> logs</small>
                        </h5>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-secondary btn-sm active" onclick="toggleView('timeline')">
                                <i class="mdi mdi-view-agenda"></i> Timeline
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleView('table')">
                                <i class="mdi mdi-table"></i> Table
                            </button>
                        </div>
                    </div>
                    
                    <!-- Timeline View -->
                    <div id="timelineView" class="activity-timeline">
                        <?php foreach ($logs as $log): 
                            $details = $log['activity_type'] === 'operation' 
                                ? json_decode($log['activity_details'], true) 
                                : null;
                            $activityType = $log['activity_type'] ?? '';
                        ?>
                        <div class="timeline-item">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center">
                                    <div class="admin-avatar">
                                        <?= strtoupper(substr($log['username'], 0, 2)) ?>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold text-dark"><?= htmlspecialchars($log['username']) ?></h6>
                                        <small class="text-muted">
                                            <?= $log['admin_level'] == 2 ? 'Superadmin' : 'Admin' ?>
                                            <?php if ($hasEnhancedColumns && !empty($log['module'])): ?>
                                                • <i class="mdi mdi-folder"></i> <?= htmlspecialchars($log['module']) ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="badge-type badge-<?= $activityType ?> mb-2">
                                        <?= ucfirst($activityType) ?>
                                    </div>
                                    <div>
                                        <small class="text-muted">
                                            <i class="mdi mdi-clock-outline"></i>
                                            <?= date('M d, Y H:i', strtotime($log['created_at'])) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($activityType == 'operation' && $details): ?>
                                <div class="mb-2">
                                    <strong class="text-dark"><?= ucwords(str_replace('_', ' ', $details['operation'] ?? 'Operation')) ?></strong>
                                </div>
                                
                                <?php if (isset($details['details']['changes']) && is_array($details['details']['changes'])): ?>
                                    <div class="changes-container mb-3">
                                        <small class="text-muted d-block mb-2">Changes made:</small>
                                        <?php foreach ($details['details']['changes'] as $field => $change): ?>
                                            <?php if (is_array($change) && isset($change['old'], $change['new'])): ?>
                                                <div class="change-item">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="fw-medium text-dark"><?= htmlspecialchars($field) ?></span>
                                                        <div class="d-flex align-items-center">
                                                            <span class="text-danger me-2">
                                                                <del><?= htmlspecialchars($change['old']) ?></del>
                                                            </span>
                                                            <i class="mdi mdi-arrow-right text-muted me-2"></i>
                                                            <span class="text-success fw-medium">
                                                                <?= htmlspecialchars($change['new']) ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
    <div class="activity-details-content">
        <?php
        $details = $log['activity_details'] ?? 'No details available';
        
        // Check if details is an array or object
        if (is_array($details) || is_object($details)) {
            // Convert array/object to readable format
            $details = json_encode($details, JSON_PRETTY_PRINT);
        }
        
        // Check if it's a JSON string
        if (is_string($details)) {
            // Try to decode to see if it's JSON
            $decoded = json_decode($details, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                // It's valid JSON - display formatted
                echo '<div class="json-details">';
                foreach ($decoded as $key => $value) {
                    $formattedKey = ucwords(str_replace(['_', '-'], ' ', $key));
                    echo '<div class="detail-item mb-2">';
                    echo '<span class="detail-label text-muted">' . htmlspecialchars($formattedKey) . ':</span> ';
                    
                    if (is_array($value) || is_object($value)) {
                        echo '<span class="detail-value">' . htmlspecialchars(json_encode($value, JSON_PRETTY_PRINT)) . '</span>';
                    } else {
                        echo '<span class="detail-value fw-medium">' . htmlspecialchars($value) . '</span>';
                    }
                    echo '</div>';
                }
                echo '</div>';
            } else {
                // It's a regular string
                echo '<div class="text-details">' . nl2br(htmlspecialchars($details)) . '</div>';
            }
        } else {
            // Fallback for other types
            echo '<div class="text-details">' . htmlspecialchars((string)$details) . '</div>';
        }
        ?>
    </div>
<?php endif; ?>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div>
                                    <span class="ip-tag">
                                        <i class="mdi mdi-ip-network"></i>
                                        <?= htmlspecialchars($log['ip_address']) ?>
                                    </span>
                                    <?php if ($hasEnhancedColumns && !empty($log['duration_ms'])): ?>
                                        <span class="duration-badge ms-2">
                                            <i class="mdi mdi-timer-outline"></i>
                                            <?= $log['duration_ms'] ?>ms
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    ID: #<?= $log['id'] ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($logs)): ?>
                            <div class="text-center py-5">
                                <i class="mdi mdi-inbox-outline fs-1 text-muted mb-3"></i>
                                <h5 class="text-muted">No activity logs found</h5>
                                <p class="text-muted">Try adjusting your filters</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Table View (Hidden by default) -->
                    <div id="tableView" class="d-none">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Admin</th>
                                        <th>Action</th>
                                        <th>Details</th>
                                        <th>IP</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td>#<?= $log['id'] ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="admin-avatar me-2">
                                                    <?= strtoupper(substr($log['username'], 0, 2)) ?>
                                                </div>
                                                <?= htmlspecialchars($log['username']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge-type badge-<?= $log['activity_type'] ?>">
                                                <?= ucfirst($log['activity_type']) ?>
                                            </span>
                                        </td>
                                       <td>
                                    <td>
                                        <div class="activity-preview" style="cursor: pointer; max-width: 300px;" 
                                            data-activity='<?= htmlspecialchars(json_encode($log), ENT_QUOTES, 'UTF-8') ?>'
                                            onclick="showActivityDetails(this)">
                                            <div class="text-truncate" style="color: #495057;">
                                                <?php
                                                $details = $log['activity_details'] ?? 'No details';
                                                if (is_array($details) || is_object($details)) {
                                                    $text = json_encode($details);
                                                } else {
                                                    $text = (string)$details;
                                                }
                                                echo htmlspecialchars(substr($text, 0, 100));
                                                ?>
                                            </div>
                                            <small class="text-primary" style="font-size: 0.8rem;">
                                                <i class="fas fa-eye me-1"></i>View details
                                            </small>
                                        </div>
                                    </td>
                                        <td>
                                            <span class="ip-tag"><?= htmlspecialchars($log['ip_address']) ?></span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?= date('M d, H:i', strtotime($log['created_at'])) ?>
                                            </small>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>


                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="mt-4 pt-3 border-top">
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=1&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>">
                                            <i class="mdi mdi-chevron-double-left"></i>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page-1 ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>">
                                            <i class="mdi mdi-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page+1 ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>">
                                            <i class="mdi mdi-chevron-right"></i>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $total_pages ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>">
                                            <i class="mdi mdi-chevron-double-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <div class="text-center mt-2">
                            <small class="text-muted">
                                Page <?= $page ?> of <?= $total_pages ?> • 
                                <?= $total_logs ?> total records
                            </small>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
<!-- Simple Activity Details Modal -->
<div class="modal fade" id="activityDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <!-- Header -->
            <div class="modal-header bg-light border-bottom">
                <div class="d-flex align-items-center w-100">
                    <div class="me-3 text-primary">
                        <i class="fas fa-clipboard-check fa-lg"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h5 class="modal-title fw-semibold mb-0">Activity Details</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Body -->
            <div class="modal-body p-4">
                <!-- Quick Info Row -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 bg-white">
                            <div class="text-muted small mb-1">
                                <i class="fas fa-user me-1"></i>User
                            </div>
                            <div class="fw-semibold" id="modalUsername">-</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 bg-white">
                            <div class="text-muted small mb-1">
                                <i class="fas fa-calendar me-1"></i>Time
                            </div>
                            <div class="fw-semibold" id="modalTimestamp">-</div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 bg-white">
                            <div class="text-muted small mb-1">
                                <i class="fas fa-cog me-1"></i>Action
                            </div>
                            <div class="fw-semibold text-capitalize" id="modalAction">-</div>
                        </div>
                    </div>
                </div>

                <!-- Details Card -->
                <div class="card border">
                    <div class="card-header bg-light border-bottom py-3">
                        <h6 class="mb-0 fw-semibold">
                            <i class="fas fa-info-circle me-2 text-primary"></i>Activity Details
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="bg-light p-4 rounded border" style="max-height: 300px; overflow-y: auto;">
                            <div id="modalDetails" style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6;">
                                Loading...
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer bg-light border-top">
                <div class="d-flex justify-content-between w-100 align-items-center">
                    <div class="text-muted small">
                        <i class="fas fa-hashtag me-1"></i>
                        ID: <span id="modalActivityId" class="fw-semibold">-</span>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal">
                            Close
                        </button>
                        <button type="button" class="btn btn-primary" onclick="copyActivityDetails()">
                            <i class="fas fa-copy me-1"></i>Copy
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
        
        <!-- Top Admins Card -->
        <?php if (!empty($topAdmins)): ?>
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="glass-card p-4 h-100">
                    <h5 class="text-dark mb-3">
                        <i class="mdi mdi-trophy me-2"></i> Top Active Admins
                        <small class="text-muted ms-2">Last 30 days</small>
                    </h5>
                    <div class="list-group">
                        <?php foreach ($topAdmins as $index => $admin): ?>
                        <div class="list-group-item border-0 px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="admin-avatar me-3">
                                        <?= strtoupper(substr($admin['username'], 0, 2)) ?>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 text-dark"><?= htmlspecialchars($admin['username']) ?></h6>
                                        <small class="text-muted">
                                            <?= $admin['admin_level'] == 2 ? 'Superadmin' : 'Admin' ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-primary rounded-pill">
                                        <?= $admin['activity_count'] ?> actions
                                    </span>
                                    <div class="text-muted mt-1">
                                        <small>
                                            <i class="mdi mdi-clock-outline"></i>
                                            <?= date('M d', strtotime($admin['last_activity'])) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Activity Chart -->
            <div class="col-md-6">
                <div class="glass-card p-4 h-100">
                    <h5 class="text-dark mb-3">
                        <i class="mdi mdi-chart-line me-2"></i> Activity Overview
                        <small class="text-muted ms-2">Last 7 days</small>
                    </h5>
                    <canvas id="activityChart" height="250"></canvas>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <script src="../../js/superadmin/activitylog.js"></script>
    <script>
        // Initialize chart
        document.addEventListener('DOMContentLoaded', function() {
            const activityData = <?= json_encode($activityByDate) ?>;
            
            if (activityData.length > 0) {
                const ctx = document.getElementById('activityChart').getContext('2d');
                const dates = activityData.map(d => d.date);
                const counts = activityData.map(d => d.count);
                const logins = activityData.map(d => d.logins);
                const logouts = activityData.map(d => d.logouts);
                
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: dates,
                        datasets: [
                            {
                                label: 'Total Activities',
                                data: counts,
                                borderColor: '#667eea',
                                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                                tension: 0.4,
                                fill: true
                            },
                            {
                                label: 'Logins',
                                data: logins,
                                borderColor: '#4facfe',
                                backgroundColor: 'rgba(79, 172, 254, 0.1)',
                                tension: 0.4,
                                fill: true
                            },
                            {
                                label: 'Logouts',
                                data: logouts,
                                borderColor: '#f5576c',
                                backgroundColor: 'rgba(245, 87, 108, 0.1)',
                                tension: 0.4,
                                fill: true
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            }
        });
        </script>
</body>
</html>