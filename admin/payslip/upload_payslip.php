<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Only load these for regular page display
require_once '../includes/admin_header.php';
require_once '../includes/Payslip.php';
require_once '../includes/Category.php';
require_once '../includes/SubCategory.php';
// Regular page load continues below
$payslip = new Payslip();
$category = new Category();
$subCategory = new SubCategory();
// Get all categories for dropdown
$categories = $category->getAllCategories();
$year = date('Y');
$month = date('F');
$categoryId = '';
$subCategoryId = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Payslip</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../styles/admin/upload_payslip.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #0ea75b;
            --primary-dark: #0a8c4a;
            --primary-light: rgba(14, 167, 91, 0.1);
            --secondary-color: #4361ee;
            --accent-color: #3a86ff;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-400: #ced4da;
            --gray-500: #adb5bd;
            --gray-600: #6c757d;
            --gray-700: #495057;
            --gray-800: #343a40;
            --gray-900: #212529;
            
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --card-hover-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --border-radius-lg: 16px;
            --border-radius-md: 12px;
            --border-radius-sm: 8px;
            --gradient-primary: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            --gradient-accent: linear-gradient(135deg, var(--accent-color) 0%, #5a67d8 100%);
        }
    </style>
</head>
<body>
 <!-- Modern Simplified Loading Overlay -->
<div id="loading-overlay" class="loading-overlay">
    <div class="overlay-content">
        <!-- Brand/Logo -->
        <div class="loader-brand">
            <div class="brand-circle">
                <i class="fas fa-file-upload"></i>
            </div>
            <div class="brand-text">Uploading Payslip</div>
        </div>
        
        <!-- Animated Spinner -->
        <div class="spinner-container">
            <div class="modern-spinner">
                <div class="spinner-ring"></div>
                <div class="spinner-dot"></div>
            </div>
        </div>
        
        <!-- Status -->
        <div class="status-section">
            <div class="status-main" id="status-text">Initializing Upload</div>
            <div class="status-sub" id="status-subtext">Preparing your file for processing</div>
        </div>
        
        <!-- Progress Visualization -->
        <div class="progress-section">
            <!-- Circular Progress -->
          <!-- With this: -->
<div class="circular-progress-wrapper">
    <svg width="80" height="80" viewBox="0 0 80 80">
        <defs>
            <linearGradient id="progressGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#0ea75b" />
                <stop offset="100%" stop-color="#4361ee" />
            </linearGradient>
        </defs>
        <circle class="progress-background" cx="40" cy="40" r="36" stroke-width="4" fill="none"/>
        <circle class="progress-fill" cx="40" cy="40" r="36" stroke-width="4" fill="none"
                stroke="url(#progressGradient)" stroke-linecap="round"
                stroke-dasharray="226.1946710584651" stroke-dashoffset="226.1946710584651"
                transform="rotate(-90 40 40)"/>
    </svg>
    <div class="progress-percent" id="progressPercent">0%</div>
</div>
            
            <!-- Linear Progress Bar -->
            <div class="linear-progress">
                <div class="progress-track">
                    <div class="progress-bar" id="progressBar"></div>
                </div>
                <div class="progress-labels">
                    <span class="progress-start">0%</span>
                    <span class="progress-end">100%</span>
                </div>
            </div>
        </div>
        
        <!-- File Information -->
        <div class="file-info-section" id="fileInfoSection">
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-file"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">File Size</div>
                        <div class="info-value" id="fileSize">0 MB</div>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Speed</div>
                        <div class="info-value" id="uploadSpeed">0 KB/s</div>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Time Left</div>
                        <div class="info-value" id="timeLeft">Calculating...</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Chunk Info (for chunked uploads) -->
        <div class="chunk-info" id="chunkInfo">
            <div class="chunk-header">
                <i class="fas fa-layer-group"></i>
                <span>Chunked Upload</span>
            </div>
            <div class="chunk-progress">
                <div class="chunk-bar">
                    <div class="chunk-fill" id="chunkFill"></div>
                </div>
                <div class="chunk-text" id="chunkText">Chunk 0/0</div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="action-section">
            <button class="btn-action btn-pause" id="pauseBtn">
                <i class="fas fa-pause"></i>
                <span>Pause</span>
            </button>
            <button class="btn-action btn-cancel" id="cancelBtn">
                <i class="fas fa-times"></i>
                <span>Cancel</span>
            </button>
        </div>
        
        <!-- Tips -->
        <!-- <div class="tips-section">
            <div class="tip-item">
                <i class="fas fa-shield-alt"></i>
                <span>Your data is securely encrypted during transfer</span>
            </div>
        </div> -->
    </div>
</div>
   
    <div class="container">
        <div class="form-container">
            <h4 class="form-title">Upload Staff Payslip</h4>
            <form id="uploadForm" method="POST" autocomplete="off" enctype="multipart/form-data">
                <!-- Your existing form fields -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="required-field">Year</label>
                            <select name="year" class="form-select form-select-lg" required>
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
                            <label class="required-field">Month</label>
                            <select name="month" class="form-select form-select-lg" required>
                                <?php
                                $months = ['January', 'February', 'March', 'April', 'May', 'June',
                                          'July', 'August', 'September', 'October', 'November', 'December'];
                                foreach ($months as $m) {
                                    echo "<option value=\"$m\"" . ($month == $m ? ' selected' : '') . ">$m</option>";
                                }
                                ?>
                            </select>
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
                                    <option value="<?= htmlspecialchars($cat['Id']) ?>"
                                            data-cat-name="<?= htmlspecialchars($cat['Cat_Name']) ?>">
                                        <?= htmlspecialchars($cat['Cat_Name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="required-field">Sub-Category</label>
                            <select name="subCategory" id="subCategory" class="form-select form-select-lg" required <?= empty($categoryId) ? 'disabled' : '' ?>>
                                <option value="">Select Sub-Category</option>
                                <?php $subcategories = $subCategory->getSubCategoriesByCatId($categoryId); ?>
                                <?php foreach ($subcategories as $sub): ?>
                                    <option value="<?= $sub['Id'] ?>" <?= $subCategoryId == $sub['Id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($sub['Sub_Cat_Name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
               
                <div class="row mb-4">
                    <div class="col-12">
                        <label class="form-label fw-bold mb-2">Payslip Upload <span class="text-danger">*</span></label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="payslipFile" id="payslipFile" accept=".pdf" required class="file-upload-input">
                            <div class="file-upload-content text-center p-4">
                                <div class="file-upload-icon mb-3">
                                    <i class="fas fa-file-pdf fa-4x text-success"></i>
                                </div>
                                <h5 class="file-upload-title mb-2">Upload Your Payslip</h5>
                                <p class="file-upload-text mb-3">Drag & drop your PDF file here or click to browse</p>
                                <div class="file-upload-details">
                                    <span class="badge bg-light text-dark">
                                        <i class="fas fa-info-circle me-1"></i> Max. 300MB • PDF only
                                    </span>
                                </div>
                                <div class="file-upload-preview mt-3 d-none">
                                    <span class="file-name d-block text-truncate"></span>
                                    <span class="file-size text-muted small"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mt-3">
    <div class="card-body">
        <h6 class="card-title">Chunk Management</h6>
        <p class="card-text text-muted small mb-3">
            Temporary chunk files are automatically cleaned up after 1 hour.
            You can manually trigger cleanup if needed.
        </p>
        <button id="manualCleanupBtn" class="btn btn-warning btn-sm">
            <i class="fas fa-trash-alt me-2"></i> Clean Up Old Chunks
        </button>
        <div id="cleanupStatus" class="mt-2 small"></div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#manualCleanupBtn').on('click', function() {
        const $btn = $(this);
        const originalText = $btn.html();
        
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Cleaning...');
        $('#cleanupStatus').html('').removeClass('text-success text-danger');
        
        $.ajax({
            url: 'upload_chunked_fixed.php',
            type: 'GET',
            data: { action: 'cleanup', hours: 1 },
            dataType: 'json'
        }).done(function(response) {
            if (response.status === 'success') {
                $('#cleanupStatus').addClass('text-success').html(response.message);
                Swal.fire('Success', response.message, 'success');
            } else {
                $('#cleanupStatus').addClass('text-danger').html(response.message);
                Swal.fire('Error', response.message, 'error');
            }
        }).fail(function() {
            $('#cleanupStatus').addClass('text-danger').html('Cleanup failed');
            Swal.fire('Error', 'Failed to clean up chunks', 'error');
        }).always(function() {
            $btn.prop('disabled', false).html(originalText);
        });
    });
});
</script>
                </div>

           

               
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="manage_payslips.php" class="btn btn-secondary btn-lg me-md-2">
                        <i class="fas fa-arrow-left me-2"></i> Cancel
                    </a>
                    <button type="submit" name="submit" class="btn btn-success btn-lg" id="submitBtn">
                        <i class="fas fa-upload me-2"></i> Upload Payslip
                    </button>
                </div>
            </form>
        </div>
    </div>
   
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../../js/admin/upload_payslip_chunked.js"></script>
</body>
</html>