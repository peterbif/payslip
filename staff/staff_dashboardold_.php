<?php
require_once '../admin/includes/config.php';
require_once '../admin/includes/Staff.php';
require_once '../admin/includes/Payslip.php';

// Check staff authentication
if (!isset($_SESSION['staff_id'])) {
    header('Location: ../index.php');
    exit;
}

// Handle AJAX request
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    try {
        // Validate required fields
        if (empty($_POST['year']) || empty($_POST['month']) || empty($_POST['category'])) {
            throw new Exception('All required fields must be filled');
        }

        $payslip = new Payslip();
        $result = $payslip->sendIndividualPayslip(
            trim($_POST['year']),
            trim($_POST['month']),
            trim($_POST['category']),
            trim($_POST['subcategory'] ?? ''),
            trim($_SESSION['staff_ippis']) // Use session IPPIS instead of form field
        );

        if ($result !== true) {
            throw new Exception($result);
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Payslip requested successfully!'
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Regular page load continues below
require_once 'staff_header.php';

$db = new Database();
$staff = new Staff($db);
$payslip = new Payslip($db);

// Get staff details
$staffData = $staff->getByIppis($_SESSION['staff_ippis']);

// Get categoryId from POST or existing data
$categoryId = $_POST['categoryId'] ?? ($_GET['categoryId'] ?? null);
$subCategoryId = $_POST['subCategory'] ?? ($_GET['subCategory'] ?? null);

// Validate categoryId exists before using it
$subcategories = [];
if (!empty($categoryId)) {
    $subcategories = $payslip->getSubCategoriesByCatId($categoryId);
}

// Fetch distinct years, months, categories for dropdowns
$years = $payslip->getDistinctYears();
$months = ['January', 'February', 'March', 'April', 'May', 'June', 
           'July', 'August', 'September', 'October', 'November', 'December'];
$categories = $payslip->getDistinctCategories();

// Form fields with default values
$year = date('Y');
$month = date('F');
$category = '';
$subcategory = '';
$identifier = $_SESSION['staff_ippis']; // Auto-populate with logged-in staff's IPPIS
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Payslip Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #d4edda;
            --secondary-color: #c3e6cb;
            --accent-green: #28a745;
            --dark-green: #218838;
        }
        
        body {
            background: linear-gradient(135deg, 
                rgba(212, 237, 218, 0.9), 
                rgba(169, 226, 198, 0.9),
                rgba(162, 224, 195, 0.9));
            background-attachment: fixed;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }
        
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            max-width: 800px;
            margin: 30px auto;
            border: 1px solid rgba(0, 0, 0, 0.05);
            backdrop-filter: blur(4px);
            transition: all 0.5s ease;
        }
        
        .form-title {
            color: var(--dark-green);
            margin-bottom: 30px;
            text-align: center;
            font-weight: 700;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .hover-grow {
        transition: all 0.3s ease;
    }
    
    .hover-grow:hover {
        transform: scale(1.05);
        box-shadow: 0 5px 15px rgba(0, 200, 83, 0.4);
    }
        
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        
        .info-text {
            font-size: 0.9rem;
            color: #5a5c69;
            margin-top: 0.25rem;
        }
        
        .staff-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(245,247,250,0.9) 100%);
            border-left: 4px solid var(--primary);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
        
        .staff-card h6 {
            color: var(--primary-dark);
            font-weight: 600;
        }
        
        .divider {
            color: rgba(0,0,0,0.1);
            font-weight: bold;
        }
        
        
        .info-text {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            color: #333;
        }
        
        .info-text .divider {
            color: #999;
            font-weight: bold;
        }
        
        /* Button styling */
        .btn-success {
            background-color: var(--accent-green);
            border: none;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            background-color: var(--dark-green);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        /* Form select styling */
        .form-select-lg {
            border-radius: 8px;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d3e2;
            transition: all 0.3s ease;
        }
        
        .form-select-lg:focus {
            border-color: var(--accent-green);
            /* box-shadow: 0 0 0 0.25rem rgba(40, 167, 69, 0.25); */
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
        }
        .form-control-lg {
        transition: all 0.3s ease;
    }
    .form-control-lg:focus {
        transform: translateY(-2px);
        box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
    }
     /* Animation classes */
     .animate__animated {
        animation-duration: 0.5s;
    }
    
    .animate__delay-1s {
        animation-delay: 0.1s;
    }
    
    .animate__delay-2s {
        animation-delay: 0.2s;
    }
    
    .animate__delay-3s {
        animation-delay: 0.3s;
    }
    
    .animate__delay-4s {
        animation-delay: 0.4s;
    }
        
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
    <!-- Loading Overlay -->
    <div id="loading-overlay">
        <div class="overlay-content">
            <div class="spinner"></div>
            <div class="status-text">Sending payslip...</div>
            <div class="progress-container">
                <div class="progress-bar" id="progressBar">0%</div>
            </div>
            <button class="cancel-btn" id="cancelBtn">Cancel</button>
        </div>
    </div>

    <div class="container py-5">
        <!-- Staff Card -->
        <div class="staff-card p-4 mb-4">
            <div class="d-flex align-items-center mb-3">
                <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="fas fa-user text-primary" style="font-size: 1.5rem;"></i>
                </div>
                <div>
                    <h6 class="mb-0">Staff Information</h6>
                    <small class="text-muted">Your profile details</small>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3">
                <div class="d-flex align-items-center">
                    <i class="fas fa-user-circle text-muted me-2"></i>
                    <span><strong>Name:</strong> <?= htmlspecialchars($staffData['FullName']) ?></span>
                </div>
                <span class="divider">|</span>
                <div class="d-flex align-items-center">
                    <i class="fas fa-envelope text-muted me-2"></i>
                    <span><strong>Email:</strong> <?= htmlspecialchars($staffData['Email']) ?></span>
                </div>
                <span class="divider">|</span>
                <div class="d-flex align-items-center">
                    <i class="fas fa-id-card text-muted me-2"></i>
                    <span><strong>IPPIS:</strong> <?= htmlspecialchars($staffData['IppisNo']) ?></span>
                </div>
                <span class="divider">|</span>
                <div class="d-flex align-items-center">
                    <i class="fas fa-building text-muted me-2"></i>
                    <span><strong>Dept:</strong> <?= htmlspecialchars($staffData['Department']) ?></span>
                </div>
            </div>
        </div>
        
        <div class="form-container animate__animated animate__fadeIn">
    <h4 class="form-title animate__animated animate__fadeInDown">Request Payslip</h4>
    <form id="payslipForm" method="POST" autocomplete="off">
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="form-group animate__animated animate__fadeInLeft animate__delay-1s">
                    <label class="required-field">Year</label>
                    <select name="year" class="form-select form-select-lg" required>
                        <option value="">Select Year</option>
                        <?php foreach ($years as $yr): ?>
                            <option value="<?= htmlspecialchars($yr) ?>" <?= $year == $yr ? 'selected' : '' ?>>
                                <?= htmlspecialchars($yr) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group animate__animated animate__fadeInRight animate__delay-1s">
                    <label class="required-field">Month</label>
                    <select name="month" class="form-select form-select-lg" required>
                        <option value="">Select Month</option>
                        <?php foreach ($months as $mth): ?>
                            <option value="<?= htmlspecialchars($mth) ?>" <?= $month == $mth ? 'selected' : '' ?>>
                                <?= htmlspecialchars($mth) ?>
                            </option>
                        <?php endforeach; ?>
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
                <div class="form-group animate__animated animate__fadeInUp animate__delay-3s">
                    <label>IPPIS Number</label>
                    <input type="text" value="<?= htmlspecialchars($identifier) ?>" 
                           class="form-control form-control-lg" readonly
                           placeholder="Your IPPIS number">
                </div>
            </div>
        </div>
        
        <div class="d-grid gap-2 d-md-flex justify-content-md-end animate__animated animate__fadeInUp animate__delay-4s">
            <button type="submit" id="submitBtn" class="btn btn-success btn-lg hover-grow">
                <i class="fas fa-paper-plane me-2"></i> Request Payslip
            </button>
        </div>
    </form>
</div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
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
        url: '../admin/payslip/get_subcategories.php',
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
        $(document).ready(function () {
    // Ensure loader is hidden on page load
    $('#loading-overlay').hide();

    let progressInterval;
    let ajaxRequest;

    $('#payslipForm').on('submit', function (e) {
        e.preventDefault();

        // Show loading overlay
        $('#loading-overlay').css('display', 'flex');
        $('#submitBtn').prop('disabled', true);

        // Reset progress bar
        $('#progressBar').css('width', '0%').text('0%');
        let progress = 0;

        // Simulate progress (up to 90%)
        progressInterval = setInterval(() => {
            progress += Math.random() * 10;
            if (progress > 90) progress = 90;
            $('#progressBar').css('width', progress + '%').text(Math.round(progress) + '%');
        }, 300);

        // AJAX Submission
        ajaxRequest = $.ajax({
            url: $(this).attr('action'),
            method: $(this).attr('method'),
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                clearInterval(progressInterval);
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
                            confirmButtonText: 'Request Another',
                            cancelButtonText: 'Close'
                        }).then((result) => {
                            if (!result.isConfirmed) {
                                window.location.href = 'staff_dashboard.php';
                            } else {
                                // Reset form
                                $('#payslipForm')[0].reset();
                                $('#subCategory').prop('disabled', true).empty()
                                    .append('<option value="">Select Sub-Category</option>');
                            }
                        });
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                }, 500);
            },
            error: function (xhr) {
                clearInterval(progressInterval);
                $('#loading-overlay').hide();
                $('#submitBtn').prop('disabled', false);

                let errorMessage = 'An unexpected error occurred. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    errorMessage = xhr.responseText;
                }

                Swal.fire('Error!', errorMessage, 'error');
            }
        });
    });

    // Handle cancel click
    $('#cancelBtn').on('click', function () {
        clearInterval(progressInterval);
        if (ajaxRequest) ajaxRequest.abort();
        $('#loading-overlay').hide();
        $('#submitBtn').prop('disabled', false);
        $('#progressBar').css('width', '0%').text('0%');

        Swal.fire({
            title: 'Cancelled',
            text: 'The operation was cancelled',
            icon: 'info',
            confirmButtonText: 'OK'
        });
    });
});

    });

    </script>
</body>
</html>