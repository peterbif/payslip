<?php
require_once "../../functions/admin/f_payslip/f_bulk_send-payslip.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Bulk Payslips</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../styles/admin/send_bulk_payslip.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary:    #0ea75b;
            --primary-dark: #0c8a4a;
            --primary-light: #e8f5ee;
            --secondary:  #198754;
            --gray-100:   #f8f9fa;
            --gray-200:   #e9ecef;
            --gray-600:   #6c757d;
            --danger:     #dc3545;
            --warning:    #ffc107;
            --success:    #198754;
            --radius:     12px;
            --shadow-sm:  0 2px 8px rgba(0,0,0,0.08);
            --shadow-md:  0 6px 20px rgba(0,0,0,0.12);
            --transition: all 0.25s ease;
        }
    </style>
</head>
<body>
    <!-- Bulk Processing Overlay -->
    <div id="bulk-loading-overlay" style="display: none;">
        <div class="overlay-content">
            <div class="spinner"></div>
            <div class="status-text" id="bulk-status-text">Processing bulk payslips...</div>
            
            <!-- Resume Option -->
            <div class="resume-option" id="resumeOption" style="display: none;">
                <div class="alert alert-warning">
                    <i class="fas fa-history me-2"></i>
                    <span id="resumeMessage">Previous session found</span>
                    <div class="mt-2">
                        <button class="btn btn-sm btn-success me-2" id="resumeBtn">
                            <i class="fas fa-play me-1"></i> Resume
                        </button>
                        <button class="btn btn-sm btn-danger" id="restartBtn">
                            <i class="fas fa-redo me-1"></i> Restart
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Current Processing Info -->
            <div class="current-processing" id="currentProcessing" style="display: none;">
                <div class="current-staff-info">
                    <i class="fas fa-user me-2"></i>
                    <span id="currentStaffName">Loading...</span>
                    <small class="text-muted ms-2" id="currentStaffIppis"></small>
                </div>
                <div class="current-status">
                    <span id="currentStatus">Processing...</span>
                </div>
            </div>
            
            <div class="progress-steps">
                <div class="progress-step active" id="bulk-step-1">Preparing</div>
                <div class="progress-step" id="bulk-step-2">Processing Staff</div>
                <div class="progress-step" id="bulk-step-3">Sending Emails</div>
                <div class="progress-step" id="bulk-step-4">Complete</div>
            </div>
            
            <div class="progress-container">
                <div class="progress-bar" id="bulkProgressBar">0%</div>
            </div>
            
            <div class="stats-container" id="bulkStats">
                <div class="stat-item">
                    <span class="stat-label">Total Staff:</span>
                    <span class="stat-value" id="totalStaff">0</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Processed:</span>
                    <span class="stat-value" id="processedStaff">0</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Success:</span>
                    <span class="stat-value text-success" id="successStaff">0</span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Failed:</span>
                    <span class="stat-value text-danger" id="failedStaff">0</span>
                </div>
            </div>
            
            <div class="action-buttons">
                <button class="btn btn-outline-secondary me-2" id="pauseBtn">
                    <i class="fas fa-pause me-1"></i> Pause
                </button>
                <button class="cancel-btn" id="bulkCancelBtn">
                    <i class="fas fa-times me-1"></i> Cancel
                </button>
            </div>
        </div>
    </div>
    
    <div class="container mt-2">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-paper-plane me-2"></i>Send Bulk Payslips
                            <span class="badge bg-warning float-end" id="resumeBadge" style="display: none;">
                                <i class="fas fa-history me-1"></i> Resume Available
                            </span>
                        </h4>
                    </div>
                    <div class="card-body">
                        <!-- Resume Panel -->
                        <div class="resume-panel card mb-4" id="resumePanel" style="display: none;">
                            <div class="card-body bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><i class="fas fa-history text-warning me-2"></i>Previous Session Found</h6>
                                        <p class="mb-0 text-muted" id="resumeInfo">You have an incomplete bulk operation</p>
                                    </div>
                                    <div>
                                        <button class="btn btn-warning btn-sm me-2" id="checkResumeBtn">
                                            <i class="fas fa-sync me-1"></i> Check Status
                                        </button>
                                        <button class="btn btn-success btn-sm me-2" id="startResumeBtn">
                                            <i class="fas fa-play me-1"></i> Resume
                                        </button>
                                        <button class="btn btn-danger btn-sm" id="clearResumeBtn">
                                            <i class="fas fa-trash me-1"></i> Clear
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <!-- <div class="col-md-6">
                                <div class="alert alert-info">
                                    <h5><i class="fas fa-info-circle me-2"></i>Bulk Sending Information</h5>
                                    <p class="mb-1">This feature will send payslips to <strong><?php echo $totalStaff; ?> staff members</strong> with valid 6-digit IPPIS numbers.</p>
                                    <p class="mb-1"><small><i class="fas fa-filter me-1"></i>Note: Staff with IPPIS numbers starting with 'P' (P.12345) are excluded from bulk sending.</small></p>
                                    <p class="mb-0"><small><i class="fas fa-history me-1"></i>Progress is automatically saved. You can resume if the process is interrupted.</small></p>
                                </div>
                            </div> -->
                       
                        
                        
    <div class="col-md-12">
        <div class="card border-info">
            <div class="card-body">
                <h6><i class="fas fa-filter me-2"></i>Filtering Information</h6>
                <div class="filter-summary">
                    <?php
                    // Get counts for different types
                    $allStaffCount = $staff->countAllStaff(); // Get total staff count
                    $sixDigitCount = $totalStaff; // Already calculated earlier
                    $gifmisCount = $staff->countGifmisStaff(); // Need to add this method
                    $invalidCount = $allStaffCount - $sixDigitCount - $gifmisCount;
                    
                    // Ensure non-negative values
                    $gifmisCount = max(0, $gifmisCount);
                    $invalidCount = max(0, $invalidCount);
                    ?>
                    <div class="filter-item">
                        <span class="filter-label">Total Staff in Database:</span>
                        <span class="filter-value"><?php echo $allStaffCount; ?></span>
                    </div>
                    <div class="filter-item">
                        <span class="filter-label text-success">6-digit IPPIS Staff (Included):</span>
                        <span class="filter-value"><?php echo $sixDigitCount; ?></span>
                    </div>
                    <div class="filter-item">
                        <span class="filter-label text-muted">GIFMIS/P-Number Staff (Excluded):</span>
                        <span class="filter-value"><?php echo $gifmisCount; ?></span>
                    </div>
                    <div class="filter-item">
                        <span class="filter-label text-warning">Invalid/Missing IPPIS:</span>
                        <span class="filter-value"><?php echo $invalidCount; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
                        
                        <form id="bulkPayslipForm" method="POST" autocomplete="off">
                            <input type="hidden" id="sessionKey" name="session_key" value="">
                            <input type="hidden" id="isResuming" name="is_resuming" value="0">
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="required-field">Year</label>
                                        <select name="year" id="yearSelect" class="form-select form-select-lg" required>
                                            <?php
                                            $currentYear = date('Y');
                                            for ($i = $currentYear; $i >= $currentYear - 23; $i--) {
                                                echo "<option value=\"$i\"" . ($year == $i ? ' selected' : '') . ">$i</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="required-field">Month(s)</label>
                                        <div class="month-selector-container">
                                            <div class="month-grid">
                                                <?php foreach ($months as $mth): ?>
                                                    <div class="month-option">
                                                        <input type="checkbox" 
                                                               id="bulk-month-<?= strtolower($mth) ?>" 
                                                               name="months[]" 
                                                               value="<?= htmlspecialchars($mth) ?>"
                                                               class="month-checkbox">
                                                        <label for="bulk-month-<?= strtolower($mth) ?>" class="month-label">
                                                            <?= substr(htmlspecialchars($mth), 0, 3) ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="mt-2">
                                                <button type="button" class="btn btn-sm btn-outline-success select-all-months">
                                                    <i class="fas fa-check-circle"></i> Select All
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger clear-months">
                                                    <i class="fas fa-times-circle"></i> Clear
                                                </button>
                                            </div>
                                            <div class="info-text">Select months to send to all staff</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="required-field">Category</label>
                                        <select name="category" id="category" class="form-select form-select-lg" required>
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?= htmlspecialchars($cat['Id']) ?>">
                                                    <?= htmlspecialchars($cat['Cat_Name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="required-field">Sub-Category</label>
                                        <select name="subCategory" id="subCategory" class="form-select form-select-lg" required disabled>
                                            <option value="">Select Sub-Category</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                           <!-- STAFF RANGE SELECTION -->
<div class="row g-3 mb-4">
    <div class="col-md-12">
        <div class="card border-primary">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0">
                    <i class="fas fa-sliders-h me-2"></i>Staff Range Selection
                    <span class="badge bg-light text-success ms-2">
                        <?php echo $totalStaff; ?> staff with 6-digit IPPIS
                    </span>
                </h6>
            </div>
            <div class="card-body">
                <!-- Mode Selection -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="btn-group w-100" role="group" id="rangeMode">
                            <input type="radio" class="btn-check" name="range_mode" id="mode_all" value="all" checked>
                            <label class="btn btn-outline-success" for="mode_all">
                                <i class="fas fa-users me-2"></i> All Staff
                            </label>
                            
                            <input type="radio" class="btn-check" name="range_mode" id="mode_range" value="range">
                            <label class="btn btn-outline-primary" for="mode_range">
                                <i class="fas fa-exchange-alt me-2"></i> Custom Range
                            </label>
                            
                            <input type="radio" class="btn-check" name="range_mode" id="mode_batch" value="batch">
                            <label class="btn btn-outline-info" for="mode_batch">
                                <i class="fas fa-layer-group me-2"></i> Batch Mode
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- ALL STAFF MODE (Default) -->
                <div class="range-mode-content" id="mode_all_content">
                    <div class="alert alert-success">
                        <h6><i class="fas fa-check-circle me-2"></i>Processing All Staff</h6>
                        <p class="mb-0">This will process <strong>all <?php echo $totalStaff; ?> staff members</strong> with valid 6-digit IPPIS numbers.</p>
                        <small><i class="fas fa-filter me-1"></i>Staff with IPPIS starting with 'P' will be automatically skipped.</small>
                    </div>
                </div>
                
                <!-- CUSTOM RANGE MODE -->
                <div class="range-mode-content" id="mode_range_content" style="display: none;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required-field">Start ID</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-play"></i>
                                    </span>
                                    <input type="number" 
                                           name="start_id" 
                                           id="start_id" 
                                           class="form-control form-control-lg" 
                                           value="<?php echo $defaultStartId; ?>"
                                           min="<?php echo $minId; ?>"
                                           max="<?php echo $maxId; ?>"
                                           disabled>
                                    <button type="button" class="btn btn-outline-secondary" id="btnGetRangeStats">
                                        <i class="fas fa-chart-bar"></i> Stats
                                    </button>
                                </div>
                                <div class="info-text">Minimum ID: <?php echo $minId; ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required-field">End ID</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-stop"></i>
                                    </span>
                                    <input type="number" 
                                           name="end_id" 
                                           id="end_id" 
                                           class="form-control form-control-lg" 
                                           value="<?php echo $defaultEndId; ?>"
                                           min="<?php echo $minId; ?>"
                                           max="<?php echo $maxId; ?>"
                                           disabled>
                                    <button type="button" class="btn btn-outline-secondary" id="btnSetMax">
                                        <i class="fas fa-arrow-up"></i> Max
                                    </button>
                                </div>
                                <div class="info-text">Maximum ID: <?php echo $maxId; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Staff Suggestions -->
                    <?php if (!empty($recentStaff)): ?>
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <div class="recent-staff">
                                <label class="form-label">
                                    <i class="fas fa-history me-1"></i>Recent 6-digit IPPIS Staff:
                                </label>
                                <div class="recent-staff-list">
                                    <?php foreach ($recentStaff as $staffMember): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary recent-staff-btn" 
                                                data-id="<?php echo $staffMember['Id']; ?>"
                                                data-ippis="<?php echo $staffMember['IppisNo']; ?>"
                                                data-name="<?php echo htmlspecialchars($staffMember['FirstName'] . ' ' . $staffMember['Surname']); ?>">
                                            #<?php echo $staffMember['Id']; ?> - <?php echo $staffMember['IppisNo']; ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- BATCH MODE -->
                <div class="range-mode-content" id="mode_batch_content" style="display: none;">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required-field">Start ID</label>
                                <input type="number" 
                                       name="batch_start_id" 
                                       id="batch_start_id" 
                                       class="form-control form-control-lg" 
                                       value="<?php echo $minId; ?>"
                                       min="<?php echo $minId; ?>"
                                       max="<?php echo $maxId; ?>"
                                       disabled>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="required-field">Batch Size</label>
                                <div class="input-group">
                                    <input type="number" 
                                           name="batch_size" 
                                           id="batch_size" 
                                           class="form-control form-control-lg" 
                                           value="100"
                                           min="1"
                                           max="1000"
                                           disabled>
                                    <span class="input-group-text">staff</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Batch Buttons -->
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <label class="form-label">Quick Batch Sizes:</label>
                            <div class="btn-group w-100" role="group">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-batch="50">
                                    <i class="fas fa-users"></i> 50 Staff
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-batch="100">
                                    <i class="fas fa-users"></i> 100 Staff
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-batch="200">
                                    <i class="fas fa-users"></i> 200 Staff
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-batch="500">
                                    <i class="fas fa-users"></i> 500 Staff
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Batch Preview -->
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <div class="alert alert-info" id="batchPreview">
                                <h6><i class="fas fa-eye me-2"></i>Batch Preview</h6>
                                <p class="mb-1">Start ID: <strong id="previewStart"><?php echo $minId; ?></strong></p>
                                <p class="mb-1">End ID: <strong id="previewEnd"><?php echo min($minId + 99, $maxId); ?></strong></p>
                                <p class="mb-0">Estimated Staff: <strong id="previewCount">100</strong></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Range Statistics Display (Common for all modes) -->
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="range-stats alert alert-info" id="rangeStats" style="display: none;">
                            <!-- Stats content will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
                       
    
    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
        <a href="send_payslips.php" class="btn btn-secondary btn-lg me-md-2">
            <i class="fas fa-arrow-left me-2"></i> Back to Single
        </a>
        <a href="manage_payslips.php" class="btn btn-outline-secondary btn-lg me-md-2">
            <i class="fas fa-times me-2"></i> Cancel
        </a>
        <button type="submit" name="send_bulk" class="btn btn-success btn-lg" id="bulkSubmitBtn">
            <i class="fas fa-paper-plane me-2"></i> Send to Selected Range
        </button>
    </div>
</form>
                    </div>
                </div>
            </div>
        </div>
    </div>
<div class="auto-save-indicator" id="autoSaveIndicator">
    <i class="fas fa-save me-1"></i> Progress saved
</div>
<script>
// Initialize global variables from PHP
window.staffConfig = {
    minId: <?php echo (int)$minId; ?>,
    maxId: <?php echo (int)$maxId; ?>,
    totalValidStaff: <?php echo (int)$totalStaff; ?>
    
};
</script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../js/admin/send_bulk_payslip.js"></script>
</body>
</html>