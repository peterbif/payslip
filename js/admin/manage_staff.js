function initializeDepartmentFilter() {
    $('#department').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Search or select by department...',
        allowClear: true
    });
    
    // Auto-submit on change
    // $('#department').on('change', function() {
    //     $('.filters-form').submit();
    // });
}

// Enhanced Select2 initialization with tagging for departments
// Updated Select2 initialization function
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
            
            // Check if term already exists (case insensitive)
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
                    '<span><i class="bi bi-plus-circle text-success me-2"></i>' + 
                    '<strong>' + dept.text + '</strong></span>'
                );
            }
            
            return $('<span><i class="bi bi-building me-2 text-muted"></i>' + dept.text + '</span>');
        },
        templateSelection: function(dept) {
            if (dept.isNew) {
                return $('<span><i class="bi bi-building me-2"></i>' + dept.id + '</span>');
            }
            return $('<span><i class="bi bi-building me-2"></i>' + dept.text + '</span>');
        }
    });
    
    // Set the department value after Select2 is initialized
    if (currentDepartment) {
        setTimeout(() => {
            $('#editDepartment').val(currentDepartment).trigger('change');
        }, 100);
    }
    
    // Auto-open dropdown for better UX
    setTimeout(() => {
        $('#editDepartment').select2('open');
    }, 200);
}

// Clean up when modal closes
$('#editStaffModal').on('hidden.bs.modal', function() {
    if ($('#editDepartment').hasClass('select2-hidden-accessible')) {
        $('#editDepartment').select2('destroy');
    }
});

   
// Toggle individual staff status - UPDATED VERSION
function toggleStaffStatus(staffId, currentStatus, buttonElement) {
    console.log("Toggle status called:", staffId, currentStatus);
    
    const action = currentStatus === 'Active' ? 'deactivate' : 'activate';
    const newStatus = currentStatus === 'Active' ? 'Inactive' : 'Active';
    
    Swal.fire({
        title: `${action.charAt(0).toUpperCase() + action.slice(1)} this staff member?`,
        text: `Are you sure you want to ${action} this staff member?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: currentStatus === 'Active' ? '#ffc107' : '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: `Yes, ${action}!`,
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading state
            Swal.fire({
                title: 'Updating...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Send AJAX request to update status
            const formData = new FormData();
            formData.append('action', 'toggle_staff_status');
            formData.append('id', staffId);
            formData.append('current_status', currentStatus);
            formData.append('new_status', newStatus);
            
            fetch('', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                Swal.close();
                
                if (data.success) {
                    // Update the UI without refreshing
                    updateStaffStatusInUI(staffId, newStatus, buttonElement);
                    
                    // Swal.fire({
                    //     icon: 'success',
                    //     title: 'Success!',
                    //     text: data.message,
                    //     timer: 1000,
                    //     showConfirmButton: false
                    // });
Swal.fire({
    title: '✓ Success',
    text: data.message,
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
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message || 'Failed to update staff status',
                        timer: 3000
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Failed to update staff status: ' + error.message,
                    timer: 1000
                });
            });
        }
    });
}

// Update staff status in UI without refresh
function updateStaffStatusInUI(staffId, newStatus, buttonElement) {
    // Find the row containing this staff member
    const row = document.querySelector(`tr[id="row-${staffId}"]`) || buttonElement.closest('tr');
    if (!row) return;
    
    // Update status badge
    const statusBadge = row.querySelector('.status-badge');
    if (statusBadge) {
        // Remove existing status classes
        statusBadge.classList.remove('status-active', 'status-inactive');
        
        // Update text and add new class
        statusBadge.textContent = newStatus;
        statusBadge.classList.add(`status-${newStatus.toLowerCase()}`);
    }
    
    // Update button title
    const toggleButton = row.querySelector('.btn-toggle-status');
    if (toggleButton) {
        const newAction = newStatus === 'Active' ? 'Deactivate' : 'Activate';
        toggleButton.title = `${newAction} Staff`;
    }
}

// Update the openEditModal function
function openEditModal(staff) {
    try {
        let staffData;
        if (typeof staff === 'string') {
            staffData = JSON.parse(staff);
        } else {
            staffData = staff;
        }
        
        // Populate form fields FIRST
        document.getElementById('editStaffId').value = staffData.Id || '';
        document.getElementById('editIppis').value = staffData.IppisNo || '';
        document.getElementById('editEmail').value = staffData.Email || '';
        document.getElementById('editFirstName').value = staffData.FirstName || '';
        document.getElementById('editMiddleName').value = staffData.MiddleName || '';
        document.getElementById('editSurname').value = staffData.Surname || '';
        document.getElementById('editStatus').value = staffData.Status || 'Active';
        
        // Set department value in the native select FIRST
        if (staffData.Department) {
            document.getElementById('editDepartment').value = staffData.Department;
        }
        
        // Show the modal
        const editModal = new bootstrap.Modal(document.getElementById('editStaffModal'));
        editModal.show();
        
        // Initialize Select2 immediately after showing modal
        initializeEditModalSelect2(staffData.Department);
        
    } catch (error) {
        console.error('Error opening edit modal:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'Failed to load staff data for editing',
            timer: 3000
        });
    }
}
function confirmDelete(id, staffName) {
    Swal.fire({
        title: 'Delete Staff Member?',
        html: `Are you sure you want to delete <strong>${staffName}</strong>?<br>This action cannot be undone!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete!',
        cancelButtonText: 'Cancel',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return fetch('delete_staff.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${id}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (!data.success) {
                    throw new Error(data.message);
                }
                return data;
            })
            .catch(error => {
                Swal.showValidationMessage(`Request failed: ${error.message}`);
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Find the row using the existing ID
            const row = document.getElementById(`row-${id}`);
            
            if (row) {
                // Add fade-out animation
                row.style.transition = 'all 0.3s ease';
                row.style.opacity = '0';
                row.style.transform = 'translateX(-100px)';
                
                // Remove the row after animation
                setTimeout(() => {
                    row.remove();
                    
                    // Update record count
                    updateRecordCount(-1);
                    
                    // Show success message
                    Swal.fire({
                        title: 'Deleted!',
                        text: result.value.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }, 300);
            } else {
                // Fallback if row not found
                Swal.fire({
                    title: 'Deleted!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            }
        }
    });
}

// Function to update record count
function updateRecordCount(change) {
    const recordCountElement = document.querySelector('.record-count, .total-records, [class*="count"]');
    if (recordCountElement) {
        const currentText = recordCountElement.textContent;
        const match = currentText.match(/(\d+)\s+records?/);
        if (match) {
            const currentCount = parseInt(match[1]);
            const newCount = Math.max(0, currentCount + change);
            recordCountElement.textContent = currentText.replace(
                /\d+\s+records?/, 
                `${newCount} record${newCount !== 1 ? 's' : ''}`
            );
        }
    }
    
    // Also update search results count if it exists
    const searchResultsElement = document.querySelector('[class*="search-results"], [class*="results"]');
    if (searchResultsElement) {
        const currentText = searchResultsElement.textContent;
        const match = currentText.match(/(\d+)\s+results?/);
        if (match) {
            const currentCount = parseInt(match[1]);
            const newCount = Math.max(0, currentCount + change);
            searchResultsElement.textContent = currentText.replace(
                /\d+\s+results?/, 
                `${newCount} result${newCount !== 1 ? 's' : ''}`
            );
        }
    }
}

// Update staff row after edit without refresh
function updateStaffRowAfterEdit(formData) {
    const staffId = formData.get('id');
    const row = document.querySelector(`tr[id="row-${staffId}"]`);
    if (!row) return;
    
    // Update IPPIS number
    const ippisElement = row.querySelector('.ippis-no');
    if (ippisElement) {
        ippisElement.textContent = formData.get('ippisNo');
    }
    
    // Update full name
    const firstName = formData.get('firstName');
    const middleName = formData.get('middleName');
    const surname = formData.get('surname');
    const fullName = `${firstName}${middleName ? ' ' + middleName : ''} ${surname}`;
    
    const fullnameElement = row.querySelector('.fullname');
    if (fullnameElement) {
        fullnameElement.textContent = fullName;
    }
    
    // Update department
    const departmentElement = row.querySelector('.department');
    if (departmentElement) {
        departmentElement.textContent = formData.get('department');
    }
    
    // Update email
    const emailElement = row.querySelector('.email');
    if (emailElement) {
        emailElement.textContent = formData.get('email');
    }
    
    // Update status
    const newStatus = formData.get('status');
    const statusBadge = row.querySelector('.status-badge');
    if (statusBadge) {
        // Remove existing status classes
        statusBadge.classList.remove('status-active', 'status-inactive');
        
        // Update text and add new class
        statusBadge.textContent = newStatus;
        statusBadge.classList.add(`status-${newStatus.toLowerCase()}`);
    }
    
    // Update toggle button title
    const toggleButton = row.querySelector('.btn-toggle-status');
    if (toggleButton) {
        const newAction = newStatus === 'Active' ? 'Deactivate' : 'Activate';
        toggleButton.title = `${newAction} Staff`;
    }
    
    // Update edit button data attributes for future edits
    const editButton = row.querySelector('.btn-edit');
    if (editButton) {
        editButton.setAttribute('data-ippis', formData.get('ippisNo'));
        editButton.setAttribute('data-firstname', firstName);
        editButton.setAttribute('data-middlename', middleName);
        editButton.setAttribute('data-surname', surname);
        editButton.setAttribute('data-department', formData.get('department'));
        editButton.setAttribute('data-email', formData.get('email'));
        editButton.setAttribute('data-status', newStatus);
    }
}

// Bulk actions - UPDATED WITH DELETE FUNCTIONALITY
function applyBulkAction() {
    const action = document.getElementById('bulkAction').value;
    const checkedBoxes = document.querySelectorAll('.staff-checkbox:checked');
    const checkedCount = checkedBoxes.length;
    
    if (!action) {
        Swal.fire('Error', 'Please select an action first', 'error');
        return;
    }
    
    if (checkedCount === 0) {
        Swal.fire('Error', 'Please select at least one staff member', 'error');
        return;
    }
    
    // Configure confirmation dialog based on action
    let confirmConfig = {};
    
    if (action === 'delete') {
        confirmConfig = {
            title: 'Delete Selected Staff',
            html: `This will permanently delete <strong>${checkedCount}</strong> staff member(s).<br><br><strong class="text-danger">This action cannot be undone!</strong>`,
            icon: 'warning',
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete permanently',
            showCancelButton: true,
            cancelButtonText: 'Cancel'
        };
    } else {
        const actionText = action === 'activate' ? 'activate' : 'deactivate';
        const newStatus = action === 'activate' ? 'Active' : 'Inactive';
        
        confirmConfig = {
            title: `Confirm ${actionText}`,
            text: `This will ${actionText} ${checkedCount} selected staff member(s)`,
            icon: 'warning',
            confirmButtonColor: '#3085d6',
            confirmButtonText: `Yes, ${actionText}`,
            showCancelButton: true,
            cancelButtonText: 'Cancel'
        };
    }
    
    Swal.fire(confirmConfig).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we process your request',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Collect staff IDs and store the checkboxes for UI updates
            const staffIds = Array.from(checkedBoxes).map(checkbox => checkbox.value);
            const staffRows = Array.from(checkedBoxes).map(checkbox => checkbox.closest('tr'));
            
            // Send AJAX request
            const formData = new FormData();
            formData.append('bulk_action', action);
            staffIds.forEach(id => {
                formData.append('staff_ids[]', id);
            });
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                Swal.close();
                
                if (data.success) {
                    // Update the UI without refreshing
                    if (action === 'delete') {
                        updateBulkDeleteUI(staffIds, staffRows);
                    } else {
                        const newStatus = action === 'activate' ? 'Active' : 'Inactive';
                        updateBulkActionUI(staffIds, newStatus, checkedBoxes);
                    }
                    
                    // Success message with appropriate styling
                    const successConfig = {
                        title: 'Success!',
                        text: data.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    };
                    
                    if (action === 'delete') {
                        successConfig.background = '#f8d7da';
                        successConfig.iconColor = '#721c24';
                        successConfig.color = '#721c24';
                    } else {
                        successConfig.background = '#d1eddd';
                        successConfig.iconColor = '#0f5132';
                        successConfig.color = '#0f5132';
                    }
                    
                    Swal.fire(successConfig);
                    
                    // Clear bulk action selection
                    document.getElementById('bulkAction').value = '';
                    document.getElementById('selectAll').checked = false;
                    document.getElementById('selectAllRows').checked = false;
                    
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: data.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            })
            .catch(error => {
                Swal.close();
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error',
                    text: 'An error occurred while processing the bulk action',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
        }
    });
}

// Enhanced bulk action UI updates for status changes
function updateBulkActionUI(staffIds, newStatus, checkedBoxes) {
    let updatedCount = 0;
    
    staffIds.forEach((staffId, index) => {
        const row = checkedBoxes[index].closest('tr');
        if (!row) return;
        
        // Update status badge with animation
        const statusBadge = row.querySelector('.status-badge');
        if (statusBadge) {
            // Add update animation
            statusBadge.style.transform = 'scale(0.8)';
            statusBadge.style.opacity = '0.6';
            
            setTimeout(() => {
                // Remove existing status classes
                statusBadge.classList.remove('status-active', 'status-inactive');
                
                // Update text and add new class
                statusBadge.textContent = newStatus;
                statusBadge.classList.add(`status-${newStatus.toLowerCase()}`);
                
                // Restore appearance with animation
                statusBadge.style.transform = 'scale(1)';
                statusBadge.style.opacity = '1';
                statusBadge.style.transition = 'all 0.3s ease';
            }, 150);
        }
        
        // Update toggle button
        const toggleButton = row.querySelector('.btn-toggle-status');
        if (toggleButton) {
            const newAction = newStatus === 'Active' ? 'Deactivate' : 'Activate';
            toggleButton.title = `${newAction} Staff`;
            
            // Update onclick with new status
            toggleButton.setAttribute('onclick', `toggleStaffStatus(${staffId}, '${newStatus}', this)`);
        }
        
        // Uncheck with animation
        const checkbox = row.querySelector('.staff-checkbox');
        if (checkbox) {
            checkbox.checked = false;
            // Add visual feedback
            row.style.backgroundColor = '#f8fff9';
            setTimeout(() => {
                row.style.backgroundColor = '';
                row.style.transition = 'background-color 0.5s ease';
            }, 1000);
        }
        
        updatedCount++;
    });
    
    // Update select all state
    updateSelectAllState();
}

// New function for bulk delete UI updates
function updateBulkDeleteUI(staffIds, staffRows) {
    let deletedCount = 0;
    
    staffIds.forEach((staffId, index) => {
        const row = staffRows[index];
        if (!row) return;
        
        // Add fade-out animation
        row.style.transition = 'all 0.3s ease';
        row.style.opacity = '0';
        row.style.transform = 'translateX(-100px)';
        row.style.height = row.offsetHeight + 'px';
        
        // Remove the row after animation
        setTimeout(() => {
            row.style.height = '0';
            row.style.paddingTop = '0';
            row.style.paddingBottom = '0';
            row.style.margin = '0';
            row.style.border = 'none';
            row.style.overflow = 'hidden';
        }, 200);
        
        setTimeout(() => {
            row.remove();
            deletedCount++;
            
            // Update record count after all animations
            if (deletedCount === staffIds.length) {
                updateRecordCount(-deletedCount);
            }
        }, 500);
    });
    
    // Update select all state immediately
    updateSelectAllState();
}

// Helper function to update select all state
function updateSelectAllState() {
    const allCheckboxes = document.querySelectorAll('.staff-checkbox');
    const checkedCount = document.querySelectorAll('.staff-checkbox:checked').length;
    
    const selectAll = document.getElementById('selectAll');
    const selectAllRows = document.getElementById('selectAllRows');
    
    if (selectAll) {
        selectAll.checked = checkedCount === allCheckboxes.length && allCheckboxes.length > 0;
        selectAll.indeterminate = checkedCount > 0 && checkedCount < allCheckboxes.length;
    }
    
    if (selectAllRows) {
        selectAllRows.checked = checkedCount === allCheckboxes.length && allCheckboxes.length > 0;
        selectAllRows.indeterminate = checkedCount > 0 && checkedCount < allCheckboxes.length;
    }
}

// Update record count function (make sure it exists)
// function updateRecordCount(change) {
//     const recordCountElement = document.querySelector('.record-count, .total-records, [class*="count"]');
//     if (recordCountElement) {
//         const currentText = recordCountElement.textContent;
//         const match = currentText.match(/(\d+)\s+records?/);
//         if (match) {
//             const currentCount = parseInt(match[1]);
//             const newCount = Math.max(0, currentCount + change);
//             recordCountElement.textContent = currentText.replace(
//                 /\d+\s+records?/, 
//                 `${newCount} record${newCount !== 1 ? 's' : ''}`
//             );
//         }
//     }
//}
// Activate all staff
function activateAllStaff() {
    Swal.fire({
        title: 'Activate all staff?',
        text: 'This will activate all staff members. Are you sure?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        confirmButtonText: 'Yes, activate all!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?action=activate_all';
        }
    });
}

// Deactivate all staff
function deactivateAllStaff() {
    Swal.fire({
        title: 'Deactivate all staff?',
        text: 'This will deactivate all staff members. Are you sure?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Yes, deactivate all!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?action=deactivate_all';
        }
    });
}

// Initialize everything when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize department filter
    initializeDepartmentFilter();
    // Form submission handler for edit form
    const editForm = document.getElementById('editStaffForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Saving...';
            submitBtn.disabled = true;
            
            // Get all form data
            const formData = new FormData(this);
            formData.append('action', 'update_staff');
            
            fetch('', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Update the UI without refreshing
                    updateStaffRowAfterEdit(formData);
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        const modal = bootstrap.Modal.getInstance(document.getElementById('editStaffModal'));
                        modal.hide();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message || 'Failed to update staff member',
                        timer: 3000
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Failed to update staff member: ' + error.message,
                    timer: 3000
                });
            })
            .finally(() => {
                // Restore button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }

    // Records per page change handler
    const recordsPerPage = document.getElementById('recordsPerPage');
    if (recordsPerPage) {
        recordsPerPage.addEventListener('change', function() {
            const limit = this.value;
            const url = new URL(window.location.href);
            url.searchParams.set('limit', limit);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        });
    }

    // Select all checkboxes functionality
    const selectAllRows = document.getElementById('selectAllRows');
    const selectAll = document.getElementById('selectAll');
    
    if (selectAllRows) {
        selectAllRows.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.staff-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.staff-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            if (selectAllRows) {
                selectAllRows.checked = this.checked;
            }
        });
    }

    // Show success message if exists
    if (typeof successMessage !== 'undefined' && successMessage) {
        Swal.fire({
            title: 'Success!',
            text: successMessage,
            icon: 'success'
        });
    }

    // Auto-focus on search input when page loads
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput) {
        searchInput.focus();
    }
});