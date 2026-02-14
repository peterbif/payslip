  function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = field.nextElementSibling.querySelector('i');
        
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    // Password strength checker
    function checkPasswordStrength(password, type = 'add') {
        let strength = 0;
        const strengthBar = document.getElementById(type === 'edit' ? 'editPasswordStrength' : 'passwordStrength');
        const strengthText = document.getElementById(type === 'edit' ? 'editStrengthText' : 'strengthText');
        
        if (password.length >= 8) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        const strengthLabels = ['Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
        const strengthColors = ['danger', 'warning', 'warning', 'success', 'success'];
        
        strengthBar.className = 'password-strength strength-' + strength;
        strengthBar.style.backgroundColor = strengthColors[strength];
        strengthText.textContent = strengthLabels[strength];
        strengthText.className = 'text-' + strengthColors[strength];
        
        // Check password match
        if (type === 'add') {
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('passwordMatch');
            
            if (confirmPassword) {
                if (password === confirmPassword) {
                    matchDiv.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Passwords match</span>';
                } else {
                    matchDiv.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
                }
            }
        }
    }

    // Filter functions
    function removeFilter(filterName) {
        const url = new URL(window.location.href);
        url.searchParams.delete(filterName);
        window.location.href = url.toString();
    }

    function clearAllFilters() {
        window.location.href = window.location.pathname;
    }

    // Set edit modal data
    function setEditData(id, username, adminLevel, isActive) {
        document.getElementById('editAdminId').value = id;
        document.getElementById('editUsername').value = username;
        document.getElementById('editAdminLevel').value = adminLevel;
        
        if (isActive == 1) {
            document.getElementById('editActive1').checked = true;
        } else {
            document.getElementById('editActive0').checked = true;
        }
        
        // Reset password field
        document.getElementById('editPassword').value = '';
        document.getElementById('editPasswordStrength').className = 'password-strength strength-0';
        document.getElementById('editStrengthText').textContent = 'None';
        document.getElementById('editStrengthText').className = '';
    }

    // Confirmation functions
    function confirmDelete(id, username) {
        Swal.fire({
            title: 'Delete Admin?',
            html: `<div class="text-center">
                    <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                    <p>Are you sure you want to delete <strong>${username}</strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone!</small></p>
                   </div>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-trash me-2"></i>Yes, delete it!',
            cancelButtonText: '<i class="fas fa-times me-2"></i>Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'delete_admin.php?id=' + id;
            }
        });
    }

    function confirmActivate(id, username) {
        Swal.fire({
            title: 'Activate Admin?',
            html: `<div class="text-center">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <p>Activate <strong>${username}</strong>?</p>
                    <p class="text-muted"><small>This admin will be able to login again.</small></p>
                   </div>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-check me-2"></i>Yes, activate!',
            cancelButtonText: '<i class="fas fa-times me-2"></i>Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'activate_admin.php?id=' + id;
            }
        });
    }

    function confirmDeactivate(id, username) {
        Swal.fire({
            title: 'Deactivate Admin?',
            html: `<div class="text-center">
                    <i class="fas fa-eye-slash fa-3x text-warning mb-3"></i>
                    <p>Deactivate <strong>${username}</strong>?</p>
                    <p class="text-danger"><small>This admin will no longer be able to login.</small></p>
                   </div>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-ban me-2"></i>Yes, deactivate!',
            cancelButtonText: '<i class="fas fa-times me-2"></i>Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'deactivate_admin.php?id=' + id;
            }
        });
    }

    // Form validation
    document.getElementById('addAdminForm').addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (password !== confirmPassword) {
            e.preventDefault();
            Swal.fire({
                title: 'Password Mismatch',
                text: 'Passwords do not match. Please try again.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'k') {
            e.preventDefault();
            document.querySelector('input[name="search"]').focus();
        }
        if (e.key === 'Escape') {
            const modals = document.querySelectorAll('.modal.show');
            if (modals.length > 0) {
                bootstrap.Modal.getInstance(modals[0]).hide();
            }
        }
    });