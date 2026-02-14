// Enhanced Delete Functionality
// Enhanced Delete Functionality
let currentPayslipId = null;

function confirmDelete(id, year, month, category, subCategory, docName) {
    console.log('Delete clicked - ID:', id, 'Data:', {year, month, category, subCategory, docName});
    
    currentPayslipId = id;
    
    // Validate ID
    if (!id || id <= 0) {
        Swal.fire({
            title: 'Error!',
            text: 'Invalid payslip ID',
            icon: 'error',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    // Set payslip details in modal
    document.getElementById('deleteYear').textContent = year;
    document.getElementById('deleteMonth').textContent = month;
    document.getElementById('deleteCategory').textContent = category;
    document.getElementById('deleteSubCategory').textContent = subCategory;
    document.getElementById('deleteDocName').textContent = docName;
    
    // Reset form
    document.getElementById('superadminUsername').value = '';
    document.getElementById('confirmDeleteBtn').disabled = true;
    
    // Show modal
    const deleteModal = new bootstrap.Modal(document.getElementById('deletePayslipModal'));
    deleteModal.show();
}

// Enable delete button only when "superadmin" is entered
document.getElementById('superadminUsername').addEventListener('input', function(e) {
    const deleteBtn = document.getElementById('confirmDeleteBtn');
    deleteBtn.disabled = e.target.value.toLowerCase() !== 'superadmin';
});

// Handle delete confirmation
document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
    if (!currentPayslipId || currentPayslipId <= 0) {
        Swal.fire({
            title: 'Error!',
            text: 'Invalid payslip ID',
            icon: 'error',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    const deleteBtn = this;
    const originalText = deleteBtn.innerHTML;
    
    // Show loading state
    deleteBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Deleting...';
    deleteBtn.disabled = true;
    
    // Send delete request with proper headers
    fetch('../includes/ajax_delete_payslip.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id=' + encodeURIComponent(currentPayslipId)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Delete response:', data);
        
        if (data.success) {
            // Close modal
            const deleteModal = bootstrap.Modal.getInstance(document.getElementById('deletePayslipModal'));
            deleteModal.hide();
            
            // Remove row from table with animation
            const row = document.querySelector(`tr[data-payslip-id="${currentPayslipId}"]`);
            if (row) {
                row.style.transition = 'all 0.3s ease';
                row.style.opacity = '0';
                row.style.transform = 'translateX(-100px)';
                
                setTimeout(() => {
                    row.remove();
                    
                    // Show success message
                    Swal.fire({
                        title: 'Deleted!',
                        text: data.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false,
                        background: '#d1eddd',
                        iconColor: '#0f5132'
                    });
                    
                    // Update record count
                    updateRecordCount();
                    
                    // If no rows left, reload the page
                    const remainingRows = document.querySelectorAll('tbody tr[data-payslip-id]');
                    if (remainingRows.length === 0) {
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    }
                }, 300);
            } else {
                // Row not found, reload page
                Swal.fire({
                    title: 'Deleted!',
                    text: data.message,
                    icon: 'success',
                    confirmButtonText: 'OK'
                }).then(() => {
                    window.location.reload();
                });
            }
        } else {
            throw new Error(data.message || 'Unknown error occurred');
        }
    })
    .catch(error => {
        console.error('Delete error:', error);
        Swal.fire({
            title: 'Error!',
            text: error.message || 'Failed to delete payslip. Please try again.',
            icon: 'error',
            confirmButtonText: 'OK'
        });
        
        // Reset button
        deleteBtn.innerHTML = originalText;
        deleteBtn.disabled = false;
    });
});

// Update record count after deletion
function updateRecordCount() {
    const recordCountElements = document.querySelectorAll('.records-info span');
    recordCountElements.forEach(element => {
        const text = element.textContent;
        const match = text.match(/(\d+)\s+records?/);
        if (match) {
            const currentCount = parseInt(match[1]);
            const newCount = Math.max(0, currentCount - 1);
            element.textContent = text.replace(
                /\d+\s+records?/, 
                `${newCount} record${newCount !== 1 ? 's' : ''}`
            );
        }
    });
}

// View payslip function
function viewPayslip(id) {
    // Implement view functionality here
    Swal.fire({
        title: 'View Payslip',
        text: 'View functionality to be implemented',
        icon: 'info'
    });
}

// Edit modal function
function openEditModal(data) {
    // Your existing edit modal code
    console.log('Edit payslip:', data);
}

// Records per page selector
document.querySelector('select[name="limit"]').addEventListener('change', function() {
    this.form.submit();
});

// Temporary debug function
function debugPayslipData() {
    const rows = document.querySelectorAll('tr[data-payslip-id]');
    console.log('Total payslip rows:', rows.length);
    rows.forEach(row => {
        const id = row.getAttribute('data-payslip-id');
        const deleteBtn = row.querySelector('.btn-delete');
        console.log('Row ID:', id, 'Delete button:', deleteBtn);
    });
}

// Run debug on page load
document.addEventListener('DOMContentLoaded', function() {
    debugPayslipData();
});