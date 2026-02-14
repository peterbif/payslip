<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');
require_once '../includes/config.php';
require_once '../includes/Staff.php';
require_once '../includes/Payslip.php';
require_once '../includes/Admin.php';

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Handle AJAX request
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    try {
        // Validate required fields
        $required = ['year', 'month', 'category', 'identifier', 'subCategory'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("The {$field} field is required");
            }
        }

        // Get and validate months
        $months = is_array($_POST['month']) ? $_POST['month'] : [$_POST['month']];
        $months = array_map('trim', $months);
        
        $payslip = new Payslip();
        $results = [];
        
         // Sanitize inputs
        $year = trim($_POST['year']);
        $month;
        $category = (int)$_POST['category'];
        $subcategory = (int)$_POST['subCategory']; // Note: matches form field name
        $identifier = trim($_POST['identifier']);
        
        foreach ($months as $month) {
            $result = $payslip->sendIndividualPayslip(
                $year, $month, $category, $subcategory, $identifier
            );
            
            if ($result !== true) {
                throw new Exception("Failed to send payslip for $month: $result");
            }
            
            $results[] = $month;
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Payslips sent for months: ' . implode(', ', $results)
        ]);
        exit;
        
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
        exit;
    }
}

// Keep your existing sendIndividualPayslip method as is
// It should handle one month at a time
// Handle AJAX request
// if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
//     header('Content-Type: application/json');

//     try {
//         $required = ['year', 'month', 'category', 'identifier', 'subCategory']; // Added subCategory
//         foreach ($required as $field) {
//             if (empty($_POST[$field])) {
//                 throw new Exception("The {$field} field is required");
//             }
//         }

//         // Sanitize inputs
//         $year = trim($_POST['year']);
//         $month = (trim($_POST['month']));
//         $category = (int)$_POST['category'];
//         $subcategory = (int)$_POST['subCategory']; // Note: matches form field name
//         $identifier = trim($_POST['identifier']);

//         $payslip = new Payslip();
//         $result = $payslip->sendIndividualPayslip($year, $month, $category, $subcategory, $identifier);

//         if ($result !== true) {
//             throw new Exception($result);
//         }

//         echo json_encode([
//             'status' => 'success',
//             'message' => 'Payslip sent successfully!'
//         ]);
//     } catch (Exception $e) {
//         echo json_encode([
//             'status' => 'error',
//             'message' => $e->getMessage()
//         ]);
//     }
//     exit;
// }

// Regular page load continues below
require_once '../includes/admin_header.php';

// Initialize variables
$categoryId = $_GET['categoryId'] ?? null;
$subCategoryId = $_GET['subCategory'] ?? null;

// Get dropdown data
$payslip = new Payslip();
$years = $payslip->getDistinctYears();
$months = ['January', 'February', 'March', 'April', 'May', 'June', 
           'July', 'August', 'September', 'October', 'November', 'December'];
$categories = $payslip->getDistinctCategories();
$subcategories = [];

// Load subcategories if category is selected
if (!empty($categoryId)) {
    $subcategories = $payslip->getSubCategoriesByCatId($categoryId);
}

// Set default values
$year = date('Y');
$month = date('F');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Payslips to Staff</title>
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
        .info-text {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
          /* Loading Overlay Styles */
       /* Main overlay */
#loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(255, 255, 255, 0.9);
    display: flex; /* Flex layout to center the content */
    justify-content: center;
    align-items: center;
    z-index: 9999;
    backdrop-filter: blur(3px);
    animation: fadeIn 0.4s ease-in-out;
}

/* Fade-in animation */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Spinner with pulse glow */
.spinner {
    width: 60px;
    height: 60px;
    border: 6px solid rgba(0, 0, 0, 0.1);
    border-radius: 50%;
    border-top-color: #28a745;
    animation: spin 1s ease-in-out infinite, glow 1.5s ease-in-out infinite;
    margin-bottom: 20px;
}

/* Spinner rotation */
@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Spinner glowing effect */
@keyframes glow {
    0%, 100% {
        box-shadow: 0 0 0px #28a745;
    }
    50% {
        box-shadow: 0 0 15px #28a745;
    }
}

/* Overlay content alignment */
.overlay-content {
    display: flex;
    flex-direction: column;
    align-items: center;
}

/* Status text */
.status-text {
    margin-bottom: 20px;
    font-size: 1.2rem;
    color: #333;
    font-weight: 600;
    animation: pulseText 1.5s ease-in-out infinite;
}

/* Text pulse animation */
@keyframes pulseText {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
}

/* Progress container */
.progress-container {
    width: 300px;
    max-width: 90%;
    background-color: #e0e0e0;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

/* Progress bar */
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

/* Cancel button */
.cancel-btn {
    padding: 10px 30px;
    background-color: #dc3545;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1rem;
    transition: background-color 0.3s ease, transform 0.2s ease;
}

.cancel-btn:hover {
    background-color: #c82333;
    transform: scale(1.05);
}

    </style>
</head>
<body>
<div id="loading-overlay">
    <div class="overlay-content">
        <div class="spinner"></div>
        <div>Sending payslip...</div>
        <div class="progress-container">
            <div class="progress-bar" id="progressBar">0%</div>
        </div>
        <!-- <button class="cancel-btn" id="cancelBtn">Cancel</button> -->
    </div>
</div>
    
    <div class="container">
        <div class="form-container">
            <h4 class="form-title">Send Payslip to Staff</h4>
            <form id="payslipForm" method="POST" autocomplete="off">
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
        <label class="required-field">Month(s)</label>
        <select name="month[]" class="form-select form-select-lg" multiple required>
            <?php foreach ($months as $mth): ?>
                <option value="<?= htmlspecialchars($mth) ?>">
                    <?= htmlspecialchars($mth) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="info-text">You can select multiple months</div>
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
                                <?php foreach ($subcategories as $sub): ?>
                                    <option value="<?= $sub['Id'] ?>" <?= $subCategoryId == $sub['Id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($sub['Sub_Cat_Name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <div class="form-group">
                            <label class="required-field">IPPIS/File Number</label>
                            <input type="text" name="identifier" class="form-control form-control-lg" required
                                   placeholder="Enter staff IPPIS number or GIFMIS file number">
                            <div class="info-text">Enter the staff's IPPIS number (for IPPIS category) or File number (for GIFMIS category)</div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="alert alert-info">
                            <strong>Note:</strong> The system will search the uploaded document for the specified IPPIS/File number, 
                            extract the matching page, and email it to the staff member.
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="manage_payslips.php" class="btn btn-secondary btn-lg me-md-2">
                        <i class="fas fa-arrow-left me-2"></i> Cancel
                    </a>
                    <button type="submit" name="submit" class="btn btn-success btn-lg" id="submitBtn">
                        <i class="fas fa-paper-plane me-2"></i> Send Payslip
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
   $(document).ready(function() {
    // Declare progressInterval at a higher scope
    let progressInterval;
    let ajaxRequest;

   // Category change event to load subcategories - ENHANCED VERSION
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


// Form submission validation - NEW
// $('form').submit(function(e) {
//     const category = $('#category').val();
//     const subCategory = $('#subCategory').val();
    
//     if (!category || !subCategory) {
//         e.preventDefault();
//         Swal.fire({
//             icon: 'error',
//             title: 'Missing Selection',
//             text: 'Please select both Category and Sub-Category',
//         });
//         return false;
//     }
    
//     return true;
// });

    // Form submission handler
   $('#payslipForm').on('submit', function(e) {
    e.preventDefault();
    
    const formData = $(this).serializeArray();
    const selectedMonths = $('select[name="month[]"]').val();
    
    if (!selectedMonths || selectedMonths.length === 0) {
        Swal.fire('Error', 'Please select at least one month', 'error');
        return;
    }
    
    // Show loading overlay
    $('#loading-overlay').show();
    $('#submitBtn').prop('disabled', true);
    
    // Initialize progress tracking
    let progress = 0;
    const totalMonths = selectedMonths.length;
    let successCount = 0;
    let errorMessages = [];
    
    // Progress interval
    const progressInterval = setInterval(() => {
        // Don't go over 90% until all are complete
        const calculatedProgress = 90 * (successCount / totalMonths);
        if (calculatedProgress > progress) {
            progress = calculatedProgress;
            $('#progressBar').css('width', progress + '%').text(Math.round(progress) + '%');
        }
    }, 300);
    
    // Process each month sequentially
    const processMonth = (index) => {
        if (index >= totalMonths) {
            // All months processed
            clearInterval(progressInterval);
            $('#progressBar').css('width', '100%').text('100%');
            
            setTimeout(() => {
                $('#loading-overlay').hide();
                $('#submitBtn').prop('disabled', false);
                
                if (errorMessages.length === 0) {
                    Swal.fire({
                        title: 'Success!',
                        text: `Successfully sent ${successCount} payslips`,
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonText: 'Send Another',
                        cancelButtonText: 'Close'
                    }).then((result) => {
                        if (!result.isConfirmed) {
                            window.location.href = 'send_payslips.php';
                        } else {
                            // Clear form for another submission
                            $('#payslipForm')[0].reset();
                            $('#subCategory').prop('disabled', true).empty()
                                .append('<option value="">Select Sub-Category</option>');
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Completed with errors',
                        html: `Sent ${successCount} payslips successfully.<br><br>
                              <strong>Errors:</strong><br>${errorMessages.join('<br>')}`,
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });
                }
            }, 500);
            return;
        }
        
        // Create single month request data
        const monthData = formData.map(item => {
            if (item.name === 'month[]') {
                return { name: 'month', value: selectedMonths[index] };
            }
            return item;
        });
        
        $.ajax({
            url: $(this).attr('action'),
            method: $(this).attr('method'),
            data: $.param(monthData),
            dataType: 'json',
            success: (response) => {
                if (response.status === 'success') {
                    successCount++;
                } else {
                    errorMessages.push(`${selectedMonths[index]}: ${response.message}`);
                }
                processMonth(index + 1);
            },
            error: (xhr) => {
                errorMessages.push(`${selectedMonths[index]}: Failed to process`);
                processMonth(index + 1);
            }
        });
    };
    
    // Start processing
    processMonth(0);
});
});
document.addEventListener("DOMContentLoaded", function () {
    // Ensure the loader stays hidden on page load
    document.getElementById("loading-overlay").style.display = "none";
});
document.getElementById("cancelBtn").addEventListener("click", function () {
    document.getElementById("loading-overlay").style.display = "none";
});


    </script>
</body>
</html>