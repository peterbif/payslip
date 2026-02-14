<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// FIRST include config.php which contains database connection
require_once __DIR__ . '/../includes/config.php';
// Maximum file size (50MB in bytes)
define('MAX_FILE_SIZE', 65 * 1024 * 1024); // 50MB

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    // Ensure no output has been sent
    if (headers_sent()) {
        die(json_encode(['status' => 'error', 'message' => 'Headers already sent']));
    }

    header('Content-Type: application/json');
    
    try {
        // Validate required fields
        $required = ['year', 'month', 'category', 'subCategory'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("The {$field} field is required");
            }
        }

        // Check file upload
        if (empty($_FILES['payslipFile'])) {
            throw new Exception("No file was uploaded");
        }

         // Validate file size
    if ($_FILES['payslipFile']['size'] > MAX_FILE_SIZE) {
        throw new Exception("File size exceeds maximum limit of 50MB");
    }

     // Validate file type
     $allowedTypes = ['application/pdf'];
     $fileType = $_FILES['payslipFile']['type'];
     if (!in_array($fileType, $allowedTypes)) {
         throw new Exception("Only PDF files are allowed");
     }
 
        // Sanitize inputs
        $year = trim($_POST['year']);
        $month = trim($_POST['month']);
        $categoryId = (int)$_POST['category'];
        $subCategoryId = (int)$_POST['subCategory'];

        // Now we can safely instantiate Payslip
        $payslip = new Payslip();
        $docName = $payslip->generateDocName($month, $year);

        // Check for duplicates
        if ($payslip->payslipExists($docName, $year, $month, $categoryId, $subCategoryId)) {
            throw new Exception("Payslip with the same month and year already exists");
        }

       
        // Use absolute path (safe for deployment)
        $uploadDir = '../uploads/payslips/';
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                throw new Exception("Failed to create upload directory");
            }
        }

        // Verify directory is writable
        if (!is_writable($uploadDir)) {
            throw new Exception("Upload directory is not writable. Please check permissions.");
        }

        $fileExt = 'pdf';
        $fileName = $docName . '.' . $fileExt;
        $targetPath = $uploadDir . $fileName;

        // Debug: Log upload details
        error_log("Attempting to upload file to: " . $targetPath);
        error_log("Temp file location: " . $_FILES['payslipFile']['tmp_name']);

        // Move uploaded file
        if (!move_uploaded_file($_FILES['payslipFile']['tmp_name'], $targetPath)) {
            $error = error_get_last();
            throw new Exception("Failed to move uploaded file: " . ($error['message'] ?? 'Unknown error'));
        }

        // Add to database
        $result = $payslip->uploadPayslip(
            $categoryId,
            $subCategoryId,
            $year,
            $month,
            $targetPath,
            $docName
        );

        if ($result !== true) {
            // Clean up file if DB operation failed
            if (file_exists($targetPath)) {
                unlink($targetPath);
            }
            throw new Exception("The payslip for the selected month already exists.");
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Payslip uploaded successfully!'
        ]);
        
    } catch (Exception $e) {
        error_log("Upload error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Only load these AFTER AJAX handling
require_once '../includes/admin_header.php';
require_once '../includes/Payslip.php';
require_once '../includes/Category.php';
require_once '../includes/SubCategory.php';

// ... rest of your regular page code ...

// Regular page load continues below
$payslip = new Payslip();
$category = new Category();
$subCategory = new SubCategory();

// Get all categories for dropdown
$categories = $category->getAllCategories();
// Maximum file size (50MB in bytes)
// define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB

// Set default values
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
          body {
            background-color: #f8f9fa;
        }
        .form-container {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            margin: 30px auto;
        }
        .form-title {
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 600;
        }
        .required-field::after {
            content: " *";
            color: red;
        }
        .file-upload-wrapper {
    position: relative;
    border: 2px dashed #d1d5db;
    border-radius: 12px;
    background-color: #f8f9fa;
    transition: all 0.3s ease;
    overflow: hidden;
}

.file-upload-wrapper:hover {
    border-color: rgba(35, 195, 120, 0.94);
    background-color: #f0f7ff;
}

.file-upload-wrapper.dragover {
    border-color: rgba(35, 195, 120, 0.94);
    background-color: #ebf4ff;
}

.file-upload-input {
    position: absolute;
    width: 100%;
    height: 100%;
    top: 0;
    left: 0;
    opacity: 0;
    cursor: pointer;
}

.file-upload-content {
    padding: 2rem;
}

.file-upload-icon {
    color: #rgba(35, 195, 120, 0.94);
    transition: transform 0.2s;
}

.file-upload-title {
    color: #1f2937;
    font-weight: 600;
}

.file-upload-text {
    color: #6b7280;
    margin-bottom: 1rem;
}

.file-upload-preview {
    background: #fff;
    border-radius: 8px;
    padding: 12px;
    border: 1px solid #e5e7eb;
    margin-top: 1rem;
}

.file-name {
    font-weight: 500;
    color: #111827;
}

.file-size {
    font-size: 0.8rem;
}

/* Animation when file is selected */
.file-upload-wrapper.has-file .file-upload-icon {
    transform: translateY(-5px);
}

.file-upload-wrapper.has-file .file-upload-title {
    color:rgba(35, 195, 120, 0.94);
}

/* Responsive adjustments */
@media (max-width: 576px) {
    .file-upload-content {
        padding: 1.5rem;
    }
    
    .file-upload-icon i {
        font-size: 3rem;
    }
}
        /* Your existing styles plus the loading overlay styles from send_payslips.php */
        #loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            backdrop-filter: blur(3px);
            animation: fadeIn 0.4s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .spinner {
            width: 60px;
            height: 60px;
            border: 6px solid rgba(0, 0, 0, 0.1);
            border-radius: 50%;
            border-top-color: #28a745;
            animation: spin 1s ease-in-out infinite, glow 1.5s ease-in-out infinite;
            margin-bottom: 20px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 0px #28a745; }
            50% { box-shadow: 0 0 15px #28a745; }
        }
        
        .overlay-content {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .status-text {
            margin-bottom: 20px;
            font-size: 1.2rem;
            color: #333;
            font-weight: 600;
            animation: pulseText 1.5s ease-in-out infinite;
        }
        
        @keyframes pulseText {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        
        .progress-container {
            width: 300px;
            max-width: 90%;
            background-color: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .progress-bar {
            height: 20px;
            background: linear-gradient(90deg, #28a745, #5cb85c);
            width: 0%;
            transition: width 0.4s ease;
            text-align: center;
            color: white;
            font-size: 12px;
            line-height: 20px;
            font-weight: bold;
        }
        
        /* Your existing file upload styles */
    </style>
</head>
<body>
    <!-- Loading Overlay (same as send_payslips.php) -->
    <div id="loading-overlay" style="display: none;">
        <div class="overlay-content">
            <div class="spinner"></div>
            <div class="status-text">Uploading payslip...</div>
            <div class="progress-container">
                <div class="progress-bar" id="progressBar">0%</div>
            </div>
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
                                for ($i = $currentYear; $i >= $currentYear - 12; $i--) {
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
                                        <i class="fas fa-info-circle me-1"></i> Max. 50MB • PDF only
                                    </span>
                                </div>
                                <div class="file-upload-preview mt-3 d-none">
                                    <span class="file-name d-block text-truncate"></span>
                                    <span class="file-size text-muted small"></span>
                                </div>
                            </div>
                        </div>
                    </div>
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
    <script>
        $(document).ready(function() {
            // File upload display
            $('#payslipFile').change(function() {
                const file = this.files[0];
                const wrapper = $(this).closest('.file-upload-wrapper');
                const preview = wrapper.find('.file-upload-preview');
                const fileName = wrapper.find('.file-name');
                const fileSize = wrapper.find('.file-size');
                
                if (file) {
                    wrapper.addClass('has-file');
                    fileName.text(file.name);
                    fileSize.text((file.size / 1024 / 1024).toFixed(2) + ' MB');
                    preview.removeClass('d-none');
                } else {
                    wrapper.removeClass('has-file');
                    preview.addClass('d-none');
                }
            });

            // Drag and drop functionality
            const fileUpload = $('.file-upload-wrapper');
            fileUpload.on('dragover', function(e) {
                e.preventDefault();
                $(this).addClass('dragover');
            });

            fileUpload.on('dragleave drop', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
            });

            fileUpload.on('drop', function(e) {
                e.preventDefault();
                const files = e.originalEvent.dataTransfer.files;
                if (files.length) {
                    $('#payslipFile')[0].files = files;
                    $('#payslipFile').trigger('change');
                }
            });

            // Category change event to load subcategories
            $('#category').change(function() {
    const categoryId = $(this).val();
    const subCategorySelect = $('#subCategory');
    
    if (!categoryId) {
        subCategorySelect.empty().append('<option value="">Select Sub-Category</option>')
                            .prop('disabled', true);
        return;
    }

    // Show loading state
    subCategorySelect.prop('disabled', true)
                   .empty()
                   .append('<option value="">Loading...</option>');
        
    $.ajax({
        url: 'get_subcategories.php',
        type: 'GET',
        data: { category_id: categoryId },
        dataType: 'json',
        success: function(response) {
            subCategorySelect.empty();
            
            if (response.status === 'success' && response.data.length > 0) {
                subCategorySelect.append('<option value="">Select Sub-Category</option>');
                $.each(response.data, function(key, value) {
                    subCategorySelect.append(
                        `<option value="${value.Id}">${value.Sub_Cat_Name}</option>`
                    );
                });
            } else {
                const msg = response.message || 'No subcategories available';
                subCategorySelect.append(
                    `<option value="" disabled>${msg}</option>`
                );
            }
            subCategorySelect.prop('disabled', false);
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText);
            subCategorySelect.empty()
                           .append('<option value="" disabled>Error loading subcategories</option>');
            Swal.fire({
                icon: 'error',
                title: 'Load Error',
                text: 'Could not load subcategories. Please try again.',
                timer: 3000
            });
        }
    });
});

            // Form submission with AJAX
            $('#uploadForm').on('submit', function(e) {
                e.preventDefault();
                
                // Show loading overlay
                $('#loading-overlay').show();
                $('#submitBtn').prop('disabled', true);
                
                // Reset progress bar
                $('#progressBar').css('width', '0%').text('0%');
                
                // Simulate progress (up to 90%)
                let progress = 0;
                const progressInterval = setInterval(() => {
                    progress += Math.random() * 10;
                    if (progress > 90) progress = 90;
                    $('#progressBar').css('width', progress + '%').text(Math.round(progress) + '%');
                }, 300);
                
                // Create FormData object
                const formData = new FormData(this);
                
                // Make the AJAX request
                $.ajax({
                    url: $(this).attr('action'),
                    type: $(this).attr('method'),
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        clearInterval(progressInterval);
                        
                        // Complete the progress bar
                        $('#progressBar').css('width', '100%').text('100%');
                        
                        setTimeout(() => {
                            $('#loading-overlay').hide();
                            $('#submitBtn').prop('disabled', false);
                            
                            if (response.status === 'success') {
                                Swal.fire({
                                    title: 'Success!',
                                    text: response.message,
                                    icon: 'success',
                                    showCancelButton: true,
                                    confirmButtonText: 'Upload Another',
                                    cancelButtonText: 'Close'
                                }).then((result) => {
                                    if (!result.isConfirmed) {
                                        window.location.href = 'upload_payslip.php';
                                    } else {
                                        // Clear form for another submission
                                        $('#uploadForm')[0].reset();
                                        $('.file-upload-preview').addClass('d-none');
                                        $('.file-upload-wrapper').removeClass('has-file');
                                        $('#subCategory').prop('disabled', true).empty()
                                            .append('<option value="">Select Sub-Category</option>');
                                    }
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: response.message,
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        }, 500);
                    },
                    error: function(xhr, status, error) {
                        clearInterval(progressInterval);
                        $('#loading-overlay').hide();
                        $('#submitBtn').prop('disabled', false);
                        
                        let errorMessage = 'An unexpected error occurred. Please try again.';
                        
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message) {
                                errorMessage = response.message;
                            }
                        } catch (e) {
                            if (xhr.responseText) {
                                errorMessage = xhr.responseText;
                            }
                        }
                        
                        Swal.fire({
                            title: 'Error!',
                            text: errorMessage,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>