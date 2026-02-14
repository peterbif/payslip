<?php
require_once "../../functions/admin/f_payslip/f_send-payslip.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Payslips to Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../../styles/admin/send_payslip.css" rel="stylesheet">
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
 <!-- Loading Overlay -->
            <div id="loading-overlay">
                <div class="overlay-content">
                    <div class="spinner"></div>
                    <div class="status-text" id="status-text">Processing your request...</div>
                    
                    <div class="progress-steps">
                        <div class="progress-step" id="step-1">
                            <span>Preparing</span>
                        </div>
                        <div class="progress-step" id="step-2">
                            <span>Processing</span>
                        </div>
                        <div class="progress-step" id="step-3">
                            <span>Sending</span>
                        </div>
                        <div class="progress-step" id="step-4">
                            <span>Complete</span>
                        </div>
                    </div>
                    
                    <div class="progress-container">
                        <div class="progress-bar" id="progressBar">0%</div>
                    </div>
                    <button class="cancel-btn" id="cancelBtn">Cancel</button>
                </div>
            </div>
    
    <div class="container">
        <div class="form-container">
            <h4 class="form-title">Send Payslip to Staff</h4>
            <form id="payslipForm" method="POST" autocomplete="off">
                <div class="row g-3 mb-4">
                    <div class="col-md-12">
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
<!--                    <div class="col-md-6">-->
<!--    <div class="form-group">-->
<!--        <label class="required-field">Month(s)</label>-->
<!--        <select name="month[]" class="form-select form-select-lg" multiple required>-->
<!--            <?php foreach ($months as $mth): ?>-->
<!--                <option value="<?= htmlspecialchars($mth) ?>">-->
<!--                    <?= htmlspecialchars($mth) ?>-->
<!--                </option>-->
<!--            <?php endforeach; ?>-->
<!--        </select>-->
<!--        <div class="info-text">You can select multiple months</div>-->
<!--    </div>-->
<!--</div>-->

<div class="col-md-12">
    <div class="form-group animate__animated animate__fadeInRight animate__delay-1s">
        <label class="required-field">Month(s)</label>
        <div class="month-selector-container">
            <div class="month-grid">
                <?php foreach ($months as $mth): ?>
                    <div class="month-option">
                        <input type="checkbox" 
                               id="month-<?= strtolower($mth) ?>" 
                               name="month[]" 
                               value="<?= htmlspecialchars($mth) ?>"
                               class="month-checkbox">
                        <label for="month-<?= strtolower($mth) ?>" class="month-label">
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
            <div class="info-text">You can select multiple months</div>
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
                        <div class="form-group">
                            <label class="required-field">IPPIS/File Number</label>
                            <input type="text" name="identifier" class="form-control form-control-lg" required
                                   placeholder="Enter staff IPPIS number or GIFMIS file number">
                            <div class="info-text">Enter the staff's IPPIS number (for IPPIS category) or File number (for GIFMIS category)</div>
                        </div>
                    </div>
                </div>
                
                <!--<div class="row mb-4">-->
                <!--    <div class="col-12">-->
                <!--        <div class="alert alert-info">-->
                <!--            <strong>Note:</strong> The system will search the uploaded document for the specified IPPIS/File number, -->
                <!--            extract the matching page, and email it to the staff member.-->
                <!--        </div>-->
                <!--    </div>-->
                <!--</div>-->
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="manage_payslips.php" class="btn btn-secondary btn-lg me-md-2">
                        <i class="fas fa-arrow-left me-2"></i> Cancel
                    </a>
                     <!-- Add this new button -->
    <!-- <a href="send_bulk_payslips.php" class="btn btn-primary btn-lg me-md-2">
        <i class="fas fa-users me-2"></i> Send Bulk
    </a> -->
                    <button type="submit" name="submit" class="btn btn-success btn-lg" id="submitBtn">
                        <i class="fas fa-paper-plane me-2"></i> Send Payslip
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <!--<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>-->
    <script src="../../js/admin/send_payslip.js"></script>
</body>
</html>