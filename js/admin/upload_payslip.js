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

    // Cancel button handler (moved outside form submission)
    $('#cancelBtn').on('click', function() {
        $('#loading-overlay').hide();
        $('#submitBtn').prop('disabled', false);
        $('#progressBar').css('width', '0%').text('0%');
        $('.progress-step').removeClass('active');
        
        Swal.fire({
            title: 'Cancelled',
            text: 'The operation was cancelled',
            icon: 'info',
            confirmButtonText: 'OK'
        });
    });

    // Form submission with AJAX - FIXED VERSION
    $('#uploadForm').on('submit', function(e) {
        e.preventDefault();

        // Show loading overlay
        $('#loading-overlay').show();
        $('#submitBtn').prop('disabled', true);
        
        // Reset progress steps
        $('.progress-step').removeClass('active');
        $('#step-1').addClass('active');
        
        // Initialize progress variable - THIS WAS MISSING
        let progress = 0;
        $('#progressBar').css('width', '0%').text('0%');
        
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
                $('#progressBar').css('width', '100%').text('100%');
                $('.progress-step').removeClass('active');
                $('#step-4').addClass('active');
                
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
                            cancelButtonText: 'View Payslips',
                            confirmButtonColor: '#0ea75b',
                            cancelButtonColor: '#6c757d',
                            customClass: {
                                confirmButton: 'btn btn-success',
                                cancelButton: 'btn btn-secondary'
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Clear form for another submission WITHOUT refreshing page
                                $('#uploadForm')[0].reset();
                                $('.file-upload-preview').addClass('d-none');
                                $('.file-upload-wrapper').removeClass('has-file');
                                $('#subCategory').prop('disabled', true).empty()
                                    .append('<option value="">Select Sub-Category</option>');
                            } else if (result.dismiss === Swal.DismissReason.cancel) {
                                // Redirect to manage payslips page only if user chooses to
                                window.location.href = 'manage_payslips.php';
                            }
                            // If user just closes the dialog, stay on the same page
                        });
                    } else {
                        Swal.fire({
                            title: 'Upload Failed!',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'Try Again',
                            confirmButtonColor: '#0ea75b'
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
                    title: 'Upload Error!',
                    text: errorMessage,
                    icon: 'error',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0ea75b'
                });
            }
        });
    });
});