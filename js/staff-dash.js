$(document).ready(function() {
        // Hide loading overlay initially
        $('#loading-overlay').hide();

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
                url: '../admin/payslip/get_subcategories2.php',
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

        // Form submission handler
$('#payslipForm').on('submit', function(e) {
    e.preventDefault();
    
    const form = $(this);
    
    // Get all form values
    const year = $('#year').val();
    const category = $('#category').val();
    const subCategory = $('#subCategory').val();
    const selectedMonths = $('.month-checkbox:checked').map(function() {
        return $(this).val();
    }).get();
    
    // Client-side validation
    if (!year || !category || !subCategory) {
        Swal.fire('Error', 'Please fill all required fields', 'error');
        return;
    }
    
    if (selectedMonths.length === 0) {
        Swal.fire('Error', 'Please select at least one month', 'error');
        return;
    }
    
    // Show loading overlay - FIXED VERSION
    $('#loading-overlay').css({
        'display': 'flex',
        'opacity': '1'
    });
    $('#submitBtn').prop('disabled', true);
    
    // Initialize progress tracking
    let progress = 0;
    const totalMonths = selectedMonths.length;
    let successCount = 0;
    let errorMessages = [];
    let ajaxRequest;
    
    // Reset progress steps
    $('.progress-step').removeClass('active');
    $('#step-1').addClass('active');
    
    const progressInterval = setInterval(() => {
        if (progress < 90) {
            progress += Math.random() * 15; // random 0-15% increase
            if (progress > 90) progress = 90;
            $('#progressBar').css('width', progress + '%').text(Math.round(progress) + '%');
            
            // Update progress steps based on progress
            if (progress >= 25 && progress < 50) {
                $('.progress-step').removeClass('active');
                $('#step-2').addClass('active');
            } else if (progress >= 50 && progress < 75) {
                $('.progress-step').removeClass('active');
                $('#step-3').addClass('active');
            }
        } else {
            clearInterval(progressInterval);
        }
    }, 300);
    
    // Process each month sequentially
    const processMonth = (index) => {
        if (index >= totalMonths) {
            clearInterval(progressInterval);
            
            // Enhanced progress completion with smooth animation
            $('#progressBar').animate({ width: '100%' }, 300, () => {
                $('#progressBar').text('100%');
            });
            
            setTimeout(() => {
                // Hide loading overlay - FIXED VERSION
                $('#loading-overlay').css({
                    'display': 'none',
                    'opacity': '0'
                });
                $('#submitBtn').prop('disabled', false).addClass('btn-pulse');
                
                // Check if mobile device
                const isMobile = window.innerWidth <= 768;
                
                if (errorMessages.length === 0) {
                    // SUCCESS MODAL - Responsive Design
                    Swal.fire({
                        title: '<div class="modern-success-title">🎉 Delivery Successful!</div>',
                        html: `
                            <div class="modern-success-container">
                                <!-- Animated Success Illustration -->
                                <div class="modern-success-animation">
                                    <div class="success-circle ${isMobile ? 'mobile-size' : ''}">
                                        <div class="checkmark ${isMobile ? 'mobile-checkmark' : ''}"></div>
                                    </div>
                                    ${!isMobile ? `
                                    <div class="floating-particles">
                                        <div class="particle"></div>
                                        <div class="particle"></div>
                                        <div class="particle"></div>
                                        <div class="particle"></div>
                                        <div class="particle"></div>
                                    </div>
                                    ` : ''}
                                </div>
                                
                                <!-- Success Metrics -->
                                <div class="success-metrics ${isMobile ? 'mobile-metrics' : ''}">
                                    <div class="metric-card ${isMobile ? 'mobile-card' : ''}">
                                        <div class="metric-icon ${isMobile ? 'mobile-icon' : ''}">
                                            <i class="fas fa-paper-plane"></i>
                                        </div>
                                        <div class="metric-content">
                                            <div class="metric-value ${isMobile ? 'mobile-value' : ''}">${successCount}</div>
                                            <div class="metric-label ${isMobile ? 'mobile-label' : ''}">Payslip${successCount === 1 ? '' : 's'} Delivered</div>
                                        </div>
                                    </div>
                                    
                                    <div class="metric-card ${isMobile ? 'mobile-card' : ''}">
                                        <div class="metric-icon ${isMobile ? 'mobile-icon' : ''}">
                                            <i class="fas fa-calendar-alt"></i>
                                        </div>
                                        <div class="metric-content">
                                            <div class="metric-value ${isMobile ? 'mobile-value' : ''}">${selectedMonths.length}</div>
                                            <div class="metric-label ${isMobile ? 'mobile-label' : ''}">Month${selectedMonths.length === 1 ? '' : 's'} Processed</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Quick Stats -->
                                <div class="quick-stats ${isMobile ? 'mobile-quick-stats' : ''}">
                                    <div class="stat-item ${isMobile ? 'mobile-stat-item' : ''}">
                                        <i class="fas fa-check-circle text-success"></i>
                                        <span>All operations completed successfully</span>
                                    </div>
                                    <div class="stat-item ${isMobile ? 'mobile-stat-item' : ''}">
                                        <i class="fas fa-rocket text-primary"></i>
                                        <span>Completed just now</span>
                                    </div>
                                </div>
                            </div>
                        `,
                        showConfirmButton: true,
                        showCancelButton: true,
                        confirmButtonText: isMobile ? '<i class="fas fa-plus me-2"></i>More' : '<i class="fas fa-plus-circle me-2"></i>Send More',
                        cancelButtonText: isMobile ? '<i class="fas fa-thumbs-up me-2"></i>Great!' : '<i class="fas fa-thumbs-up me-2"></i>Great!',
                        confirmButtonColor: '#10b981',
                        cancelButtonColor: '#6b7280',
                        width: isMobile ? '90%' : '580px',
                        padding: isMobile ? '1.5rem' : '2.5rem',
                        customClass: {
                            popup: `modern-swal-popup success-popup ${isMobile ? 'mobile-popup' : ''}`,
                            title: 'modern-swal-title',
                            actions: `modern-swal-actions ${isMobile ? 'mobile-actions' : ''}`,
                            confirmButton: `modern-btn modern-btn-primary ${isMobile ? 'mobile-btn' : ''}`,
                            cancelButton: `modern-btn modern-btn-secondary ${isMobile ? 'mobile-btn' : ''}`
                        },
                        backdrop: 'rgba(15, 23, 42, 0.7)',
                        showClass: {
                            popup: 'swal2-show-modern'
                        },
                        hideClass: {
                            popup: 'swal2-hide-modern'
                        }
                    }).then((result) => {
                        setTimeout(() => {
                            if (!result.isConfirmed) {
                                window.location.href = 'staff_dashboard.php';
                            } else {
                                // Enhanced form reset with animation
                                form.addClass('form-resetting').fadeOut(300, function() {
                                    $(this)[0].reset();
                                    $('#subCategory').prop('disabled', true)
                                        .empty()
                                        .append('<option value="">Select Sub-Category</option>');
                                }).fadeIn(300).removeClass('form-resetting');
                            }
                        }, 200);
                    });
                } else {
                    // WARNING MODAL - Responsive Design
                    Swal.fire({
                        title: '<div class="modern-warning-title">⚠️ Completed with Notes</div>',
                        html: `
                            <div class="modern-warning-container">
                                <!-- Warning Header -->
                                <div class="warning-header ${isMobile ? 'mobile-warning-header' : ''}">
                                    <div class="warning-illustration ${isMobile ? 'mobile-warning-illustration' : ''}">
                                        <div class="warning-pulse"></div>
                                        <i class="fas fa-exclamation-triangle ${isMobile ? 'mobile-warning-icon' : ''}"></i>
                                    </div>
                                    <div class="completion-stats ${isMobile ? 'mobile-completion-stats' : ''}">
                                        <div class="completion-rate">
                                            <span class="rate-number ${isMobile ? 'mobile-rate-number' : ''}">${Math.round((successCount/totalMonths)*100)}%</span>
                                            <span class="rate-text ${isMobile ? 'mobile-rate-text' : ''}">Completion Rate</span>
                                        </div>
                                        <div class="stats-breakdown ${isMobile ? 'mobile-breakdown' : ''}">
                                            <span class="success-stat">${successCount} success</span>
                                            <span class="divider">•</span>
                                            <span class="error-stat">${errorMessages.length} failed</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Error Details -->
                                <div class="error-section">
                                    <div class="section-header ${isMobile ? 'mobile-section-header' : ''}">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <span>Attention Required:</span>
                                    </div>
                                    <div class="error-scroll-container ${isMobile ? 'mobile-error-scroll' : ''}">
                                        ${errorMessages.map((error, idx) => `
                                            <div class="modern-error-item ${isMobile ? 'mobile-error-item' : ''}" style="animation-delay: ${idx * 0.1}s">
                                                <div class="error-badge ${isMobile ? 'mobile-error-badge' : ''}">${idx + 1}</div>
                                                <div class="error-content">
                                                    <div class="error-message ${isMobile ? 'mobile-error-message' : ''}">${error}</div>
                                                    ${!isMobile ? `<div class="error-suggestion">Check employee data and try again</div>` : ''}
                                                </div>
                                                ${!isMobile ? `
                                                <div class="error-action">
                                                    <i class="fas fa-chevron-right"></i>
                                                </div>
                                                ` : ''}
                                            </div>
                                        `).join('')}
                                    </div>
                                </div>
                                
                                <!-- Action Suggestion -->
                                <div class="action-suggestion ${isMobile ? 'mobile-suggestion' : ''}">
                                    <div class="suggestion-icon ${isMobile ? 'mobile-suggestion-icon' : ''}">
                                        <i class="fas fa-lightbulb"></i>
                                    </div>
                                    <div class="suggestion-content ${isMobile ? 'mobile-suggestion-content' : ''}">
                                        <strong>Recommendation:</strong> ${isMobile ? 'Retry failed items or contact support' : 'You may want to retry the failed months or contact support.'}
                                    </div>
                                </div>
                            </div>
                        `,
                        confirmButtonText: isMobile ? '<i class="fas fa-redo me-2"></i>Retry' : '<i class="fas fa-redo me-2"></i>Retry Failed',
                        cancelButtonText: isMobile ? '<i class="fas fa-check me-2"></i>Continue' : '<i class="fas fa-check me-2"></i>Continue Anyway',
                        showCancelButton: true,
                        confirmButtonColor: '#f59e0b',
                        cancelButtonColor: '#6b7280',
                        width: isMobile ? '92%' : '620px',
                        padding: isMobile ? '1.2rem' : '2rem',
                        customClass: {
                            popup: `modern-swal-popup warning-popup ${isMobile ? 'mobile-popup' : ''}`,
                            confirmButton: `modern-btn modern-btn-warning ${isMobile ? 'mobile-btn' : ''}`,
                            cancelButton: `modern-btn modern-btn-secondary ${isMobile ? 'mobile-btn' : ''}`
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Implement retry logic for failed items
                            retryFailedItems();
                        } else {
                            // Continue to dashboard or next action
                            window.location.href = 'staff_dashboard.php';
                        }
                    });
                }
            }, 500);
            return;
        }
        // Prepare data for current month
        const monthData = {
            year: year,
            month: selectedMonths[index],
            category: category,
            subCategory: subCategory
        };
        
        // Make AJAX request
        ajaxRequest = $.ajax({
            url: form.attr('action'),
            type: form.attr('method'),
            data: monthData,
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
                errorMessages.push(`${selectedMonths[index]}: Request failed`);
                processMonth(index + 1);
            }
        });
    };
    
    // Start processing
    processMonth(0);
});

// Cancel button handler - FIXED VERSION
$('#cancelBtn').on('click', function() {
    $('#loading-overlay').css({
        'display': 'none',
        'opacity': '0'
    });
    $('#submitBtn').prop('disabled', false);
    $('#progressBar').css('width', '0%').text('0%');
    
    Swal.fire({
        title: 'Cancelled',
        text: 'The operation was cancelled',
        icon: 'info',
        confirmButtonText: 'OK'
    });
});

        // Month selection controls
        $('.select-all-months').click(function() {
            $('.month-checkbox').prop('checked', true).trigger('change');
        });
        
        $('.clear-months').click(function() {
            $('.month-checkbox').prop('checked', false).trigger('change');
        });
        
        $('.month-checkbox').change(function() {
            const selectedCount = $('.month-checkbox:checked').length;
            $('.month-selector-container').css('border-color', 
                selectedCount > 0 ? '#0ea75b' : '#dee2e6');
        });
        
        // Logout button handler
        $('#logoutBtn').on('click', function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Logout Confirmation',
                text: 'Are you sure you want to logout?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0ea75b',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Logout',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '../logout.php';
                }
            });
        });
    });