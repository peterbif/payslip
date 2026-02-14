    // Initialize Select2 for add staff form department field
function initializeAddStaffDepartment() {
    // Destroy existing Select2 if any (clean slate)
    if ($('#addDepartment').hasClass('select2-hidden-accessible')) {
        $('#addDepartment').select2('destroy');
    }
    
    // Small delay to ensure DOM is ready
    setTimeout(() => {
        $('#addDepartment').select2({
            theme: 'bootstrap-5',
            placeholder: "Select or type department name...",
            width: '100%',
            tags: true,
            createTag: function (params) {
                const term = params.term.trim();
                
                if (term === '') {
                    return null;
                }
                
                // Check if term already exists (case insensitive)
                const existingOptions = $('#addDepartment option');
                const exists = Array.from(existingOptions).some(option => 
                    option.text.toLowerCase() === term.toLowerCase() && option.value !== ''
                );
                
                if (exists) {
                    return null;
                }
                
                return {
                    id: term,
                    text: term + ' (new)',
                    isNew: true
                };
            },
            templateResult: function(dept) {
                if (dept.loading) {
                    return dept.text;
                }
                
                if (dept.isNew) {
                    return $(
                        '<span><i class="fas fa-plus-circle text-success me-2"></i>' + 
                        '<strong>' + dept.text + '</strong></span>'
                    );
                }
                
                return $('<span><i class="fas fa-building me-2 text-muted"></i>' + dept.text + '</span>');
            },
            templateSelection: function(dept) {
                if (dept.isNew) {
                    return $('<span><i class="fas fa-building me-2"></i>' + dept.id + '</span>');
                }
                return $('<span><i class="fas fa-building me-2"></i>' + dept.text + '</span>');
            }
        });
        
        console.log('Select2 initialized for addDepartment');
    }, 100);
}

// Enhanced Select2 initialization for edit modal
function initializeEditModalSelect2(currentDepartment = null) {
    // Destroy existing Select2 if any
    if ($('#editDepartment').hasClass('select2-hidden-accessible')) {
        $('#editDepartment').select2('destroy');
    }
    
    // Initialize Select2
    $('#editDepartment').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#editStaffModal'),
        placeholder: "Select or type department name...",
        width: '100%',
        tags: true,
        createTag: function (params) {
            const term = params.term.trim();
            
            if (term === '') {
                return null;
            }
            
            const existingOptions = $('#editDepartment option');
            const exists = Array.from(existingOptions).some(option => 
                option.text.toLowerCase() === term.toLowerCase() && option.value !== ''
            );
            
            if (exists) {
                return null;
            }
            
            return {
                id: term,
                text: term + ' (new)',
                isNew: true
            };
        },
        templateResult: function(dept) {
            if (dept.loading) {
                return dept.text;
            }
            
            if (dept.isNew) {
                return $(
                    '<span><i class="fas fa-plus-circle text-success me-2"></i>' + 
                    '<strong>' + dept.text + '</strong></span>'
                );
            }
            
            return $('<span><i class="fas fa-building me-2 text-muted"></i>' + dept.text + '</span>');
        },
        templateSelection: function(dept) {
            if (dept.isNew) {
                return $('<span><i class="fas fa-building me-2"></i>' + dept.id + '</span>');
            }
            return $('<span><i class="fas fa-building me-2"></i>' + dept.text + '</span>');
        }
    });
    
    // Set the department value after Select2 is initialized
    if (currentDepartment) {
        setTimeout(() => {
            $('#editDepartment').val(currentDepartment).trigger('change');
        }, 100);
    }
}

$(document).ready(function() {
    console.log('Document ready - initializing Select2');
    
    // Initialize department select2 for add staff form
    initializeAddStaffDepartment();
    
    // Alternative: Try multiple initialization methods
    setTimeout(() => {
        if (!$('#addDepartment').hasClass('select2-hidden-accessible')) {
            console.log('Select2 not initialized, retrying...');
            initializeAddStaffDepartment();
        }
    }, 500);
    
    // Force re-initialization if still not working
    setTimeout(() => {
        if (!$('#addDepartment').hasClass('select2-hidden-accessible')) {
            console.log('Select2 still not initialized, forcing...');
            $('#addDepartment').select2('destroy');
            initializeAddStaffDepartment();
        }
    }, 1000);

    // Handle add staff form submission
    $('#addStaffForm').submit(function(e) {
        e.preventDefault();
        
        const submitBtn = $('#submitBtn');
        const originalText = submitBtn.html();
        
        // Show loading state
        submitBtn.html('<i class="fas fa-spinner fa-spin me-2"></i> Saving...');
        submitBtn.prop('disabled', true);
        
        // Get form data
        const formData = new FormData(this);
        formData.append('action', 'add_staff');
        
        // Send AJAX request
        $.ajax({
            url: '',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    // Show success message
                    Swal.fire({
                        title: 'Success!',
                        text: response.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false,
                        background: '#fff',
                        position: 'center',
                        showClass: {
                            popup: 'animate__animated animate__zoomIn'
                        },
                        hideClass: {
                            popup: 'animate__animated animate__zoomOut'
                        }
                    });
                    
                    // Clear form fields but keep the department in the dropdown
                    const currentDepartment = $('#addDepartment').val();
                    $('#addStaffForm')[0].reset();
                    
                    // Re-initialize Select2 to maintain the department list
                    setTimeout(() => {
                        initializeAddStaffDepartment();
                        if (currentDepartment) {
                            // Add the newly used department to the dropdown if it was new
                            const $select = $('#addDepartment');
                            if (!$select.find('option[value="' + currentDepartment + '"]').length) {
                                const newOption = new Option(currentDepartment, currentDepartment);
                                $select.append(newOption);
                            }
                        }
                    }, 100);
                    
                } else {
                    // Show error message
                    Swal.fire({
                        title: 'Error!',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'An error occurred while saving staff. Please try again.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            },
            complete: function() {
                // Restore button state
                submitBtn.html(originalText);
                submitBtn.prop('disabled', false);
            }
        });
    });

    // Rest of your existing code remains the same...
    $('#checkStaffStats').on('click', function(e) {
        e.preventDefault();
        
        console.log("Fetching staff stats...");
        
        $.ajax({
            url: 'get_last_id.php',
            type: 'GET',
            dataType: 'json',
            beforeSend: function() {
                Swal.fire({
                    title: 'Loading',
                    html: 'Fetching staff statistics...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            success: function(response) {
                Swal.close();
                if (response.success) {
                    Swal.fire({
                        title: '<span style="font-size: 1.5rem; color: #2c3e50;">Staff Database Statistics</span>',
                        html: `
                            <div style="text-align: center; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
                                <div style="background: #f8f9fa; border-radius: 10px; padding: 20px; margin-bottom: 15px;">
                                    <div style="font-size: 2.5rem; color: #3498db; font-weight: bold; margin-bottom: 5px;">
                                        ${response.totalStaff}
                                    </div>
                                    <div style="color: #7f8c8d; font-size: 1rem;">Total Staff Members</div>
                                </div>
                                
                                <div style="background: #f8f9fa; border-radius: 10px; padding: 15px; margin-bottom: 15px;">
                                    <div style="display: flex; justify-content: center; align-items: center; gap: 10px;">
                                        <span style="color: #7f8c8d;">Last Staff ID:</span>
                                        <span style="font-weight: bold; color: #e74c3c; font-size: 1.2rem;">
                                            ${response.lastId}
                                        </span>
                                    </div>
                                </div>
                                
                                <div style="font-size: 0.8rem; color: #95a5a6; margin-top: 15px; font-style: italic;">
                                    <i class="fas fa-info-circle" style="margin-right: 5px;"></i>
                                    Note: Last ID may be higher due to deleted records
                                </div>
                            </div>
                        `,
                        icon: 'info',
                        confirmButtonText: 'Got It',
                        confirmButtonColor: '#3498db',
                        width: '450px',
                        background: '#ffffff',
                        customClass: {
                            popup: 'animated bounceIn'
                        }
                    });
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                Swal.fire({
                    title: 'Request Failed',
                    text: 'Error: ' + error,
                    icon: 'error'
                });
                console.error("AJAX Error:", status, error);
            }
        });
    });

    // Handle import form submission
    $('#importForm').submit(function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        
        Swal.fire({
            title: 'Importing Staff',
            text: 'Please wait while we process your file...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: 'import_staff.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                try {
                    if (typeof response === 'string') {
                        response = JSON.parse(response);
                    }
                    
                    if (response.success) {
                        Swal.fire({
                            title: 'Success!',
                            html: response.message + 
                                 (response.errors ? '<br><br>Errors:<br>' + response.errors.join('<br>') : ''),
                            icon: 'success'
                        });
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: response.message,
                            icon: 'error'
                        });
                    }
                } catch (e) {
                    console.error('Invalid JSON:', response);
                    Swal.fire({
                        title: 'Error',
                        text: 'Invalid server response: ' + response,
                        icon: 'error'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error:", status, error, xhr.responseText);
                Swal.fire({
                    title: 'Error',
                    html: `Failed to connect to server<br>
                          <small>Status: ${status}<br>
                          Error: ${error}<br>
                          Response: ${xhr.responseText}</small>`,
                    icon: 'error'
                });
            }
        });
    });
});

// Additional initialization on window load as backup
window.addEventListener('load', function() {
    console.log('Window loaded - checking Select2');
    setTimeout(() => {
        if (!$('#addDepartment').hasClass('select2-hidden-accessible')) {
            console.log('Select2 not initialized on window load, initializing now...');
            initializeAddStaffDepartment();
        }
    }, 200);
});