<?php
require_once '../functions/staff-dash.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Payslip Portal</title>
    
    <!-- CSS Imports -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="../styles/staff-dash.css" rel="stylesheet">
    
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
    <div class="page-wrapper">
        <!-- BEAUTIFUL WELCOME CARD -->
        <div class="main-content-container">
            <div class="welcome-card-wrapper animate-fade-in">
                <div class="card modern-card welcome-card">
                    <div class="card-body p-4">
                        <div class="welcome-content">
                            <!-- Avatar Section -->
                            <div class="avatar-section">
                                <div class="user-avatar animate-float">
                                    <i class="bi bi-person-check"></i>
                                </div>
                                <div class="status-badge">
                                    <i class="bi bi-check-lg"></i>
                                </div>
                            </div>

                            <!-- Text & Info Section -->
                            <div class="welcome-text">
                                <!-- Greeting -->
                                <div class="greeting">
                                    <h3>Welcome back, <?= htmlspecialchars($staffData['FullName'] ?? 'Staff') ?>! 👋</h3>
                                    <p>
                                        <i class="bi bi-person-badge"></i>
                                        <strong>Staff Information Portal</strong>
                                    </p>
                                </div>

                                <!-- Staff Information Grid -->
                                <div class="staff-info-grid">
                                    <div class="info-item">
                                        <div class="info-icon">
                                            <i class="bi bi-credit-card-2-front"></i>
                                        </div>
                                        <div class="info-content">
                                            <div class="info-label">IPPIS Number</div>
                                            <div class="info-value"><?= htmlspecialchars($staffData['IppisNo'] ?? 'N/A') ?></div>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-icon">
                                            <i class="bi bi-building"></i>
                                        </div>
                                        <div class="info-content">
                                            <div class="info-label">Department</div>
                                            <div class="info-value"><?= htmlspecialchars($staffData['Department'] ?? 'N/A') ?></div>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-icon">
                                            <i class="bi bi-envelope-at"></i>
                                        </div>
                                        <div class="info-content">
                                            <div class="info-label">Email Address</div>
                                            <div class="info-value"><?= htmlspecialchars($staffData['Email'] ?? 'N/A') ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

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

            <!-- Request Payslip Form -->
            <div class="form-container animate-fade-in">
                <div class="card-header card-header-modern">
                    <h4 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Request Payslip</h4>
                </div>
                <div class="card-body p-4">
                    <form id="payslipForm" method="POST" autocomplete="off">
                        <div class="row g-4 mb-4">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="form-label required-field">Year</label>
                                    <select name="year" id="year" class="form-select form-select-lg" required>
                                        <?php
                                        $currentYear = date('Y');
                                        for ($i = $currentYear; $i >= $currentYear - 23; $i--) {
                                            echo "<option value=\"$i\"" . ($year == $i ? ' selected' : '') . ">$i</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="form-label required-field">Month(s)</label>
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
                                        <div class="mt-3">
                                            <button type="button" class="btn btn-sm btn-outline-success select-all-months me-2">
                                                <i class="bi bi-check-all me-1"></i> Select All
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger clear-months">
                                                <i class="bi bi-x-circle me-1"></i> Clear
                                            </button>
                                        </div>
                                        <div class="form-text">You can select multiple months</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label required-field">Category</label>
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
                                    <label class="form-label required-field">Sub-Category</label>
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
                        
                        <div class="row g-4 mb-4">
                            <div class="col-12">
                                <div class="form-group">
                                    <label class="form-label">IPPIS Number</label>
                                    <input type="text" value="<?= htmlspecialchars($identifier) ?>" 
                                           class="form-control form-control-lg" readonly
                                           placeholder="Your IPPIS number">
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" id="submitBtn" class="btn btn-success btn-lg">
                                <i class="bi bi-send me-2"></i> Request Payslip
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/staff-dash.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add staggered animation to welcome card elements
        const welcomeCard = document.querySelector('.welcome-card');
        const infoItems = document.querySelectorAll('.info-item');
        
        if (welcomeCard) {
            // Add animation delay
            setTimeout(() => {
                welcomeCard.style.opacity = '1';
                welcomeCard.style.transform = 'translateY(0)';
            }, 100);
            
            // Animate info items with delay
            infoItems.forEach((item, index) => {
                setTimeout(() => {
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, 300 + (index * 100));
            });
        }
        
        // Initialize month checkboxes with animation
        const monthCheckboxes = document.querySelectorAll('.month-checkbox');
        monthCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const label = this.nextElementSibling;
                if (this.checked) {
                    label.style.transform = 'translateY(-2px) scale(1.05)';
                    setTimeout(() => {
                        label.style.transform = 'translateY(-2px)';
                    }, 150);
                } else {
                    label.style.transform = '';
                }
            });
        });
        
        // Add click animation to submit button
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.addEventListener('click', function(e) {
                this.style.transform = 'scale(0.98)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 200);
            });
        }
    });
    </script>
</body>
</html>