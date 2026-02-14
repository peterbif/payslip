$(document).ready(function() {
    // Variables for tracking
    let isProcessing = false;
    let isPaused = false;
    let currentStaffIndex = 0;
    let totalStaffCount = 0;
    let selectedMonths = [];
    
    // Get configuration from global variables
    const config = window.staffConfig || {};
    let minId = parseInt(config.minId) || 1;
    let maxId = parseInt(config.maxId) || 1000;
    let totalValidStaff = parseInt(config.totalValidStaff) || 0;
    
    console.log('Configuration loaded:', { minId, maxId, totalValidStaff });
    
    // ========== FORM SETUP & VALIDATION ==========
    
    // Initialize radio buttons
    $('input[name="range_mode"][value="all"]').prop('checked', true);
    
    // Mode switching
    // Mode switching - with initialization flag
let isInitialLoad = true;

$('input[name="range_mode"]').change(function() {
    const mode = $(this).val();
    
    // Hide all mode contents
    $('.range-mode-content').hide();
    
    // Show selected mode content
    $(`#mode_${mode}_content`).show();
    
    // Enable/disable inputs
    if (mode === 'all') {
        $('#start_id, #end_id').prop('disabled', true);
        $('#batch_start_id, #batch_size').prop('disabled', true);
        $('#rangeStats').hide();
    } else if (mode === 'range') {
        $('#start_id, #end_id').prop('disabled', false);
        $('#batch_start_id, #batch_size').prop('disabled', true);
        
        // Only get stats if this is not the initial load
        if (!isInitialLoad) {
            getRangeStats();
        }
    } else if (mode === 'batch') {
        $('#start_id, #end_id').prop('disabled', true);
        $('#batch_start_id, #batch_size').prop('disabled', false);
        
        // Only update preview if this is not the initial load
        if (!isInitialLoad) {
            updateBatchPreview();
        }
    }
    
    // Update submit button text
    updateSubmitButtonText(mode);
    
    // Reset initial load flag
    isInitialLoad = false;
});

// Set initial load flag to false after a short delay
$(document).ready(function() {
    setTimeout(() => {
        isInitialLoad = false;
    }, 1000);
});
    function updateSubmitButtonText(mode) {
        let text = 'Send Bulk Payslips';
        
        switch(mode) {
            case 'all':
                text = `<i class="fas fa-users me-2"></i> Send to All ${totalValidStaff} Staff`;
                break;
            case 'range':
                text = `<i class="fas fa-exchange-alt me-2"></i> Send to Selected Range`;
                break;
            case 'batch':
                text = `<i class="fas fa-layer-group me-2"></i> Send Batch`;
                break;
        }
        
        $('#bulkSubmitBtn').html(text);
    }
    
    // Initialize
    updateSubmitButtonText('all');
    
    // ========== FORM SUBMISSION HANDLER ==========
    
    $('#bulkPayslipForm').on('submit', function(e) {
        e.preventDefault();

         // Get form values
    const category = $('#category').val();
    const subCategory = $('#subCategory').val();
    selectedMonths = $('.month-checkbox:checked').map(function() {
        return $(this).val();
    }).get();
    
    // DEBUG: Check radio button value
    const mode = $('input[name="range_mode"]:checked').val();
    console.log('Radio button checked?', $('input[name="range_mode"]:checked').length);
    console.log('Radio button value:', mode);
    
    // If no radio button is checked, check the DOM
    if (!mode) {
        console.log('Checking all radio buttons:');
        $('input[name="range_mode"]').each(function() {
            console.log(`Radio button ${$(this).val()}: checked=${$(this).prop('checked')}`);
        });
        
        // Force "all" mode if nothing is checked
        const forcedMode = 'all';
        console.log('Forcing mode to:', forcedMode);
        $('input[name="range_mode"][value="all"]').prop('checked', true);
    }
        
        
        // Validation
        if (!mode) {
            Swal.fire({
                icon: 'error',
                title: 'Mode Selection Required',
                text: 'Please select a processing mode',
            });
            return;
        }
        
        if (!category || !subCategory) {
            Swal.fire({
                icon: 'error',
                title: 'Missing Selection',
                text: 'Please select both Category and Sub-Category',
            });
            return;
        }
        
        if (!selectedMonths || selectedMonths.length === 0) {
            Swal.fire('Error', 'Please select at least one month', 'error');
            return;
        }
        
        // Get range parameters based on mode
        let startId, endId;
        
        switch(mode) {
            case 'all':
                // All staff mode
                startId = minId;
                endId = maxId;
                break;
                
            case 'range':
                // Custom range mode
                startId = parseInt($('#start_id').val()) || minId;
                endId = parseInt($('#end_id').val()) || maxId;
                
                if (isNaN(startId) || isNaN(endId)) {
                    Swal.fire('Error', 'Please enter valid Staff ID range', 'error');
                    return;
                }
                
                if (startId > endId) {
                    Swal.fire('Error', 'Start ID cannot be greater than End ID', 'error');
                    return;
                }
                
                if (startId < minId || endId > maxId) {
                    Swal.fire('Error', `Staff ID range must be between ${minId} and ${maxId}`, 'error');
                    return;
                }
                break;
                
            case 'batch':
                // Batch mode
                startId = parseInt($('#batch_start_id').val()) || minId;
                const batchSize = parseInt($('#batch_size').val()) || 100;
                endId = Math.min(startId + batchSize - 1, maxId);
                
                if (isNaN(startId) || isNaN(batchSize)) {
                    Swal.fire('Error', 'Please enter valid batch parameters', 'error');
                    return;
                }
                
                if (batchSize < 1 || batchSize > 1000) {
                    Swal.fire('Error', 'Batch size must be between 1 and 1000', 'error');
                    return;
                }
                break;
                
            default:
                Swal.fire('Error', 'Please select a valid processing mode', 'error');
                return;
        }
        
        // Show confirmation dialog
        showConfirmation(mode, selectedMonths, startId, endId);
    });
    
    function showConfirmation(mode, months, startId, endId) {
        let title, html;
        
        switch(mode) {
            case 'all':
                title = 'Send to All Staff?';
                html = `This will send payslips for <strong>${months.length} month(s)</strong> to <strong>ALL ${totalValidStaff} staff members</strong> with 6-digit IPPIS numbers.<br><br>
                       <small><i class="fas fa-filter me-1"></i>Staff with IPPIS starting with 'P' will be automatically skipped.</small><br><br>
                       This process may take several minutes. Continue?`;
                break;
                
            case 'range':
                title = 'Send to Selected Range?';
                html = `This will send payslips for <strong>${months.length} month(s)</strong><br>
                       Staff Range: <strong>ID ${startId} to ${endId}</strong><br><br>
                       <small><i class="fas fa-filter me-1"></i>Only staff with 6-digit IPPIS will be processed</small><br><br>
                       This process may take several minutes. Continue?`;
                break;
                
            case 'batch':
                title = 'Send Batch?';
                html = `This will send payslips for <strong>${months.length} month(s)</strong><br>
                       Batch: <strong>Starting from ID ${startId}, ${$('#batch_size').val()} staff</strong><br>
                       End ID: <strong>${endId}</strong><br><br>
                       <small><i class="fas fa-filter me-1"></i>Only staff with 6-digit IPPIS will be processed</small><br><br>
                       This process may take several minutes. Continue?`;
                break;
        }
        
        Swal.fire({
            title: title,
            html: html,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Start Processing',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            reverseButtons: true,
            width: 600
        }).then((result) => {
            if (result.isConfirmed) {
                startBulkProcessing(months, startId, endId, mode);
            }
        });
    }
    
    // ========== BULK PROCESSING FUNCTIONS ==========
    
   function startBulkProcessing(months, startId, endId, mode) {
    console.log('Starting bulk processing:', { months, startId, endId, mode });
    
    if (!mode) {
        console.error('Mode is undefined or empty!');
        handleBulkError('Processing mode is required');
        return;
    }
    
    // Disable submit button
    $('#bulkSubmitBtn').prop('disabled', true);
    
    // Show loading overlay
    $('#bulk-loading-overlay').show();
    updateProgressStep(1);
    
    // Prepare data for AJAX request - EXPLICITLY include range_mode
    const formData = {
        start_bulk: '1',
        year: $('#yearSelect').val(),
        months: months.join(','),
        category: $('#category').val(),
        subCategory: $('#subCategory').val(),
        start_id: startId,
        end_id: endId,
        range_mode: mode // THIS IS THE CRITICAL LINE!
    };
    
    console.log('Sending data to server (including range_mode):', formData);
    
    // Start bulk process
    $.ajax({
        url: 'send_bulk_payslips.php',
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            console.log('Server response:', response);
            
            if (response.status === 'ready') {
                totalStaffCount = response.total_staff;
                currentStaffIndex = 0;
                
                // Update stats display
                $('#totalStaff').text(totalStaffCount);
                $('#processedStaff').text('0');
                $('#successStaff').text('0');
                $('#failedStaff').text('0');
                
                // Show mode-specific status
                let statusText = '';
                if (mode === 'all') {
                    statusText = `Processing <strong>ALL ${totalStaffCount} staff</strong> with 6-digit IPPIS`;
                } else {
                    statusText = `Processing range: <strong>ID ${response.range_info.actual_start} to ${response.range_info.actual_end}</strong>`;
                }
                
                $('#bulk-status-text').html(statusText);
                
                // Start processing staff one by one
                updateProgressStep(2);
                processNextStaff(months, startId, endId, mode);
            } else {
                handleBulkError(response.message || 'Unknown error from server');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', status, error, xhr.responseText);
            handleBulkError('Server error: ' + (xhr.responseText || error));
        }
    });
}
    
    function processNextStaff(months, startId, endId, mode) {
       // Check if we've processed all staff
    if (currentStaffIndex >= totalStaffCount) {
        console.log('All staff processed, fetching final results');
        updateProgressStep(4);
        $('#bulk-status-text').text('Processing Complete!');
        
        // Fetch final results
        fetchFinalResults(startId, endId, mode);
        return;
    }
        
        const data = {
            process_staff: '1',
            year: $('#yearSelect').val(),
            months: months.join(','),
            category: $('#category').val(),
            subCategory: $('#subCategory').val(),
            start_id: startId,
            end_id: endId,
            range_mode: mode,
            staff_index: currentStaffIndex,
            staff_total: totalStaffCount
        };
        
        $.ajax({
            url: 'send_bulk_payslips.php',
            method: 'POST',
            data: data,
            dataType: 'json',
            success: function(response) {
                if (response.status === 'processing') {
                    // Update real-time stats
                    updateRealTimeStats(response);
                    
                    // Move to next staff
                    currentStaffIndex++;
                    
                    // Calculate progress
                    const progress = Math.round((response.processed / totalStaffCount) * 100);
                    $('#bulkProgressBar').css('width', progress + '%').text(progress + '%');
                    
                    // Continue with next staff
                    setTimeout(() => {
                        processNextStaff(months, startId, endId, mode);
                    }, 100);
                    
                } else if (response.status === 'complete') {
                    // Processing complete
                    updateRealTimeStats(response);
                    updateProgressStep(4);
                    $('#bulk-status-text').text('Processing Complete!');
                    
                    // Show final results
                    response.range_mode = mode;
                    response.range_info = response.range_info || { start_id: startId, end_id: endId };
                    setTimeout(() => {
                        showBulkResults(response);
                    }, 1000);
                } else {
                    handleBulkError(response.message || 'Processing error');
                }
            },
            error: function(xhr) {
                console.error('Staff processing error:', xhr.responseText);
                
                // Continue with next staff even if this one fails
                currentStaffIndex++;
                
                // Update failed count
                const currentFailed = parseInt($('#failedStaff').text()) || 0;
                $('#failedStaff').text(currentFailed + 1);
                
                // Update processed count
                const currentProcessed = parseInt($('#processedStaff').text()) || 0;
                $('#processedStaff').text(currentProcessed + 1);
                
                // Continue processing
                setTimeout(() => {
                    processNextStaff(months, startId, endId, mode);
                }, 100);
            }
        });
    }

    function fetchFinalResults(startId, endId, mode) {
    console.log('Fetching final results for mode:', mode);
    
    // Prepare data for final results request
    const data = {
        process_staff: '1',
        year: $('#yearSelect').val(),
        months: selectedMonths.join(','),
        category: $('#category').val(),
        subCategory: $('#subCategory').val(),
        start_id: startId,
        end_id: endId,
        range_mode: mode,
        staff_index: totalStaffCount, // Send index beyond total to trigger completion
        staff_total: totalStaffCount
    };
    
    console.log('Requesting final results with data:', data);
    
    $.ajax({
        url: 'send_bulk_payslips.php',
        method: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            console.log('Final results response:', response);
            
            if (response.status === 'complete') {
                // Add range_mode to response if not present
                response.range_mode = mode;
                response.range_info = response.range_info || { start_id: startId, end_id: endId };
                
                // Show final results
                showBulkResults(response);
            } else if (response.status === 'processing') {
                // This shouldn't happen, but handle it
                console.warn('Unexpected processing status in final results');
                
                // Use current stats as fallback
                response = {
                    status: 'complete',
                    total: totalStaffCount,
                    processed: currentStaffIndex,
                    success: parseInt($('#successStaff').text()) || 0,
                    failed: parseInt($('#failedStaff').text()) || 0,
                    range_mode: mode,
                    range_info: { start_id: startId, end_id: endId }
                };
                
                showBulkResults(response);
            } else {
                console.error('Unexpected response status:', response.status);
                
                // Fallback: Use current stats
                const fallbackResponse = {
                    status: 'complete',
                    total: totalStaffCount,
                    processed: currentStaffIndex,
                    success: parseInt($('#successStaff').text()) || 0,
                    failed: parseInt($('#failedStaff').text()) || 0,
                    range_mode: mode,
                    range_info: { start_id: startId, end_id: endId }
                };
                
                showBulkResults(fallbackResponse);
            }
        },
        error: function(xhr, status, error) {
            console.error('Error fetching final results:', error);
            
            // Use current stats as fallback
            const fallbackResponse = {
                status: 'complete',
                total: totalStaffCount,
                processed: currentStaffIndex,
                success: parseInt($('#successStaff').text()) || 0,
                failed: parseInt($('#failedStaff').text()) || 0,
                range_mode: mode,
                range_info: { start_id: startId, end_id: endId }
            };
            
            showBulkResults(fallbackResponse);
        }
    });
}

function showBulkResults(response) {
    console.log('Showing bulk results:', response);
    
    const isMobile = window.innerWidth <= 768;
    const mode = response.range_mode || 'all';
    const rangeInfo = response.range_info || {};
    
    // Check if all were successful or some failed
    if (response.failed === 0) {
        // All successful - show success modal
        showSuccessModal(response, mode, rangeInfo, isMobile);
    } else {
        // Some failed - show warning modal
        showWarningModal(response, mode, rangeInfo, isMobile);
    }
    
    // Hide overlay
    setTimeout(() => {
        $('#bulk-loading-overlay').fadeOut(400);
        $('#bulkSubmitBtn').prop('disabled', false);
    }, 500);
}

function showSuccessModal(response, mode, rangeInfo, isMobile) {
    let title = '', rangeHtml = '';
    
    switch(mode) {
        case 'all':
            title = '🎉 All Staff Processing Complete!';
            rangeHtml = `
                <div class="range-info mb-3">
                    <div class="range-badge bg-success">
                        <i class="fas fa-users me-2"></i>
                        Processed: <strong>ALL ${totalValidStaff} Staff</strong>
                    </div>
                </div>
            `;
            break;
            
        case 'range':
            title = '🎉 Range Processing Complete!';
            rangeHtml = `
                <div class="range-info mb-3">
                    <div class="range-badge">
                        <i class="fas fa-exchange-alt me-2"></i>
                        Range: <strong>ID ${rangeInfo.start_id} to ${rangeInfo.end_id}</strong>
                    </div>
                </div>
            `;
            break;
            
        case 'batch':
            title = '🎉 Batch Processing Complete!';
            rangeHtml = `
                <div class="range-info mb-3">
                    <div class="range-badge bg-info">
                        <i class="fas fa-layer-group me-2"></i>
                        Batch: <strong>Starting from ID ${rangeInfo.start_id}</strong>
                    </div>
                </div>
            `;
            break;
    }
    
    Swal.fire({
        title: `<div class="modern-success-title">${title}</div>`,
        html: `
            <div class="modern-success-container">
                ${rangeHtml}
                <div class="modern-success-animation">
                    <div class="success-circle ${isMobile ? 'mobile-size' : ''}">
                        <div class="checkmark ${isMobile ? 'mobile-checkmark' : ''}"></div>
                    </div>
                </div>
                
                <div class="success-metrics ${isMobile ? 'mobile-metrics' : ''}">
                    <div class="metric-card ${isMobile ? 'mobile-card' : ''}">
                        <div class="metric-icon ${isMobile ? 'mobile-icon' : ''}">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="metric-content">
                            <div class="metric-value ${isMobile ? 'mobile-value' : ''}">${response.total}</div>
                            <div class="metric-label ${isMobile ? 'mobile-label' : ''}">Total Processed</div>
                        </div>
                    </div>
                    
                    <div class="metric-card ${isMobile ? 'mobile-card' : ''}">
                        <div class="metric-icon ${isMobile ? 'mobile-icon' : ''}">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="metric-content">
                            <div class="metric-value ${isMobile ? 'mobile-value' : ''}">${response.success}</div>
                            <div class="metric-label ${isMobile ? 'mobile-label' : ''}">Successfully Sent</div>
                        </div>
                    </div>
                    
                    <div class="metric-card ${isMobile ? 'mobile-card' : ''}">
                        <div class="metric-icon ${isMobile ? 'mobile-icon' : ''}">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="metric-content">
                            <div class="metric-value ${isMobile ? 'mobile-value' : ''}">${selectedMonths.length}</div>
                            <div class="metric-label ${isMobile ? 'mobile-label' : ''}">Month${selectedMonths.length === 1 ? '' : 's'}</div>
                        </div>
                    </div>
                </div>
                
                <div class="quick-stats ${isMobile ? 'mobile-quick-stats' : ''}">
                    <div class="stat-item ${isMobile ? 'mobile-stat-item' : ''}">
                        <i class="fas fa-check-circle text-success"></i>
                        <span>All payslips delivered successfully</span>
                    </div>
                    <div class="stat-item ${isMobile ? 'mobile-stat-item' : ''}">
                        <i class="fas fa-rocket text-primary"></i>
                        <span>${mode === 'all' ? 'All staff processed' : mode === 'range' ? 'Range completed' : 'Batch completed'}</span>
                    </div>
                </div>
            </div>
        `,
        showConfirmButton: true,
        showCancelButton: true,
        confirmButtonText: isMobile ? 
            `<i class="fas fa-redo me-2"></i>Process Again` : 
            `<i class="fas fa-redo me-2"></i>Process Another Batch`,
        cancelButtonText: isMobile ? 
            `<i class="fas fa-home me-2"></i>Bulk` : 
            `<i class="fas fa-home me-2"></i>Return to Payslip Bulk`,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#6b7280',
        width: isMobile ? '90%' : '650px',
        customClass: {
            popup: `modern-swal-popup success-popup ${isMobile ? 'mobile-popup' : ''}`,
            confirmButton: `modern-btn modern-btn-primary ${isMobile ? 'mobile-btn' : ''}`,
            cancelButton: `modern-btn modern-btn-secondary ${isMobile ? 'mobile-btn' : ''}`
        }
    }).then((result) => {
        if (result.isConfirmed) {
            resetForm();
        } else {
            window.location.href = 'send_bulk_payslips.php';
        }
    });
}

function showWarningModal(response, mode, rangeInfo, isMobile) {
    Swal.fire({
        title: '<div class="modern-warning-title">⚠️ Partial Completion</div>',
        html: `
            <div class="modern-warning-container">
                <div class="warning-header">
                    <div class="warning-illustration">
                        <div class="warning-pulse"></div>
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="completion-stats">
                        <div class="completion-rate">
                            <span class="rate-number">${Math.round((response.success/response.total)*100)}%</span>
                            <span class="rate-text">Completion Rate</span>
                        </div>
                        <div class="stats-breakdown">
                            <span class="success-stat">${response.success} success</span>
                            <span class="divider">•</span>
                            <span class="error-stat">${response.failed} failed</span>
                        </div>
                    </div>
                </div>
                
                <div class="action-suggestion">
                    <div class="suggestion-icon">
                        <i class="fas fa-lightbulb"></i>
                    </div>
                    <div class="suggestion-content">
                        <strong>Recommendation:</strong> Check the activity logs for failed deliveries
                    </div>
                </div>
            </div>
        `,
        confirmButtonText: '<i class="fas fa-download me-2"></i>View Logs',
        cancelButtonText: '<i class="fas fa-times me-2"></i>Close',
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#6b7280',
        width: isMobile ? '92%' : '650px'
    }).then((result) => {
        if (result.isConfirmed) {
            window.open('../superadmin/activity_log.php', '_blank');
        }
        resetForm();
    });
}
    function resetForm() {
    $('#bulkPayslipForm')[0].reset();
    $('#subCategory').prop('disabled', true).empty()
        .append('<option value="">Select Sub-Category</option>');
    $('.month-checkbox').prop('checked', false);
    
    // Reset range mode to default
    $('input[name="range_mode"][value="all"]').prop('checked', true);
    $('#range_mode_hidden').val('all');
    
    // Show all staff mode
    $('.range-mode-content').hide();
    $('#mode_all_content').show();
    
    // Reset stats display
    $('#rangeStats').hide();
    
    // Reset processing variables
    isPaused = false;
    currentStaffIndex = 0;
    totalStaffCount = 0;
    selectedMonths = [];
    
    // Update button
    $('#pauseBtn').html('<i class="fas fa-pause me-1"></i> Pause');
    updateSubmitButtonText('all');
}
    // ========== HELPER FUNCTIONS ==========
    
    function updateRealTimeStats(response) {
        // Update counters
        if (response.total) $('#totalStaff').text(response.total);
        if (response.processed !== undefined) $('#processedStaff').text(response.processed);
        if (response.success !== undefined) $('#successStaff').text(response.success);
        if (response.failed !== undefined) $('#failedStaff').text(response.failed);
        
        // Update progress bar
        if (response.progress !== undefined) {
            $('#bulkProgressBar').css('width', response.progress + '%').text(Math.round(response.progress) + '%');
        }
        
        // Show current staff being processed
        if (response.current_staff) {
            showCurrentStaff(response.current_staff);
        }
    }
    
    function showCurrentStaff(staff) {
        $('#currentProcessing').show();
        $('#currentStaffName').text(staff.name || 'Processing...');
        $('#currentStaffIppis').text(staff.ippis ? `(${staff.ippis})` : '');
        
        if (staff.success) {
            $('#currentStatus').html('<i class="fas fa-check-circle text-success me-1"></i> Sent successfully');
            $('#currentProcessing').removeClass('processing').addClass('success');
        } else if (staff.errors && Object.keys(staff.errors).length > 0) {
            $('#currentStatus').html('<i class="fas fa-exclamation-circle text-danger me-1"></i> Failed');
            $('#currentProcessing').removeClass('processing').addClass('failed');
        } else {
            $('#currentStatus').html('<i class="fas fa-sync-alt text-primary me-1"></i> Processing...');
            $('#currentProcessing').addClass('processing').removeClass('success failed');
        }
    }
    
    function updateProgressStep(step) {
        // Reset all steps
        $('.progress-step').removeClass('active');
        
        // Activate up to the specified step
        for (let i = 1; i <= step; i++) {
            $(`#bulk-step-${i}`).addClass('active');
        }
    }
    
    function handleBulkError(errorMessage) {
        $('#bulk-status-text').text('Error Occurred');
        $('#bulkProgressBar').css('width', '0%').text('0%');
        
        Swal.fire({
            icon: 'error',
            title: 'Bulk Processing Failed',
            text: errorMessage,
            confirmButtonText: 'OK'
        }).then(() => {
            $('#bulk-loading-overlay').fadeOut(400);
            $('#bulkSubmitBtn').prop('disabled', false);
        });
    }
    
    // ========== RANGE/BATCH MODE FUNCTIONS ==========
    
    // Batch mode functionality
    function updateBatchPreview() {
        const startId = parseInt($('#batch_start_id').val()) || minId;
        const batchSize = parseInt($('#batch_size').val()) || 100;
        const endId = Math.min(startId + batchSize - 1, maxId);
        
        $('#previewStart').text(startId);
        $('#previewEnd').text(endId);
        
        // Get estimated count
        getBatchStats(startId, endId);
    }
    
    function getBatchStats(startId, endId) {
        $.ajax({
            url: 'send_bulk_payslips.php',
            type: 'GET',
            data: {
                get_range_stats: 1,
                start_id: startId,
                end_id: endId
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    $('#previewCount').text(response.data.valid_ippis_count);
                    showRangeStats(response.data);
                }
            }
        });
    }
    
    // Quick batch buttons
    $('[data-batch]').click(function() {
        const mode = $('input[name="range_mode"]:checked').val();
        const batchSize = parseInt($(this).data('batch'));
        
        if (mode === 'batch') {
            $('#batch_size').val(batchSize);
            updateBatchPreview();
        } else if (mode === 'range') {
            const startId = parseInt($('#start_id').val()) || minId;
            const endId = Math.min(startId + batchSize - 1, maxId);
            $('#end_id').val(endId);
            getRangeStats();
        }
    });
    
    // Batch mode input changes
    $('#batch_start_id, #batch_size').on('input', function() {
        updateBatchPreview();
    });
    
    // Set max button for range mode
    $('#btnSetMax').click(function() {
        $('#end_id').val(maxId);
        getRangeStats();
    });
    
    // Get range statistics
  $('#btnGetRangeStats').click(function() {
    // Only get stats if range mode is active
    const mode = $('input[name="range_mode"]:checked').val();
    if (mode !== 'range') {
        Swal.fire({
            icon: 'info',
            title: 'Not Available',
            text: 'Statistics are only available in Custom Range mode'
        });
        return;
    }
    
    getRangeStats();
});

// Check if page is fully loaded and inputs are ready
function isPageReady() {
    return $('#category').length > 0 && 
           $('#subCategory').length > 0 &&
           $('.month-checkbox').length > 0;
}

// Initialize page
$(document).ready(function() {
    console.log('Page loaded, checking readiness...');
    
    // Wait for everything to be ready
    const checkReady = setInterval(() => {
        if (isPageReady()) {
            clearInterval(checkReady);
            console.log('Page is ready');
            
            // Initialize mode display
            const initialMode = $('input[name="range_mode"]:checked').val() || 'all';
            $(`#mode_${initialMode}_content`).show();
            
            // Update button text
            updateSubmitButtonText(initialMode);
            
            // Set initial load flag to false
            isInitialLoad = false;
        }
    }, 100);
});
    
    function getRangeStats() {
    const startId = parseInt($('#start_id').val()) || minId;
    const endId = parseInt($('#end_id').val()) || maxId;
    
    // Don't make AJAX call if inputs are disabled or values are invalid
    if ($('#start_id').prop('disabled') || $('#end_id').prop('disabled')) {
        console.log('Range inputs are disabled, skipping stats request');
        return;
    }
    
    if (isNaN(startId) || isNaN(endId)) {
        console.log('Invalid start or end ID, skipping stats request');
        return;
    }
    
    if (startId > endId) {
        Swal.fire({
            icon: 'error',
            title: 'Invalid Range',
            text: 'Start ID cannot be greater than End ID'
        });
        return;
    }
    
    if (startId < minId) {
        $('#start_id').val(minId);
        return;
    }
    
    if (endId > maxId) {
        $('#end_id').val(maxId);
        return;
    }
    
    // Show loading
    $('#rangeStats').html('<div class="text-center p-3"><div class="spinner-border spinner-border-sm" role="status"></div> Loading statistics...</div>').show();
    
    $.ajax({
        url: 'send_bulk_payslips.php',
        type: 'GET',
        data: {
            get_range_stats: 1,
            start_id: startId,
            end_id: endId
        },
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                showRangeStats(response.data);
            } else {
                showStatsError(response.message);
            }
        },
        error: function(xhr, status, error) {
            // Don't show error if it's a page load issue
            console.error('Stats AJAX error:', status, error);
            
            // Only show error if user intentionally clicked the stats button
            if (!isInitialLoad) {
                showStatsError('Failed to load statistics');
            }
        }
    });
}
    
    function showRangeStats(stats) {
        $('#rangeStats').html(`
            <div class="stats-header">
                <h6 class="mb-2">
                    <i class="fas fa-chart-pie me-2"></i>Range Statistics
                    <button type="button" class="btn-close float-end" id="closeStats"></button>
                </h6>
            </div>
            <div class="stats-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="stat-item">
                            <span class="stat-label">Total in Range:</span>
                            <span class="stat-value">${stats.total_in_range}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label text-success">6-digit IPPIS:</span>
                            <span class="stat-value">${stats.valid_ippis_count}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stat-item">
                            <span class="stat-label text-muted">GIFMIS (P-):</span>
                            <span class="stat-value">${stats.gifmis_count}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label text-danger">Invalid/Missing:</span>
                            <span class="stat-value">${stats.invalid_count}</span>
                        </div>
                    </div>
                </div>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Only <strong>${stats.valid_ippis_count} staff</strong> with 6-digit IPPIS will be processed
                    </small>
                </div>
            </div>
        `).show();
        
        // Update close button event
        $('#closeStats').click(function() {
            $('#rangeStats').hide();
        });
    }
    
    function showStatsError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: message || 'Failed to get statistics'
        });
    }
    
    // ========== UTILITY FUNCTIONS ==========
    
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
            selectedCount > 0 ? '#3b82f6' : '#dee2e6');
    });
    
    // Category change event
    $('#category').change(function() {
        const categoryId = $(this).val();
        const subCategorySelect = $('#subCategory');
        
        if (!categoryId) {
            subCategorySelect.empty().append('<option value="">Select Sub-Category</option>')
                                .prop('disabled', true);
            return;
        }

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
                    subCategorySelect.append(
                        `<option value="" disabled>No subcategories available</option>`
                    );
                }
                subCategorySelect.prop('disabled', false);
            },
            error: function() {
                subCategorySelect.empty()
                               .append('<option value="" disabled>Error loading subcategories</option>');
            }
        });
    });
    
    // Cancel button handler
    $('#bulkCancelBtn').click(function() {
        Swal.fire({
            title: 'Cancel Bulk Operation?',
            text: 'Are you sure you want to cancel the bulk payslip sending?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Cancel',
            cancelButtonText: 'Continue Processing'
        }).then((result) => {
            if (result.isConfirmed) {
                location.reload();
            }
        });
    });
    
    // Hide overlay on page load
    $('#bulk-loading-overlay').hide();
});