<?php
require_once '../functions/admin/login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Payslip System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" 
      integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" 
      crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles/admin/login.css">
    <style>
        :root {
            --admin-primary:rgb(23, 139, 81);  /* Professional green */
            --admin-secondary:rgb(12, 145, 100); /* Darker green */
            --admin-dark: #1a1a2e;
            --admin-light: #f8f9fc;
            --accent-color: #e74c3c;
        }
        
        /* Password toggle eye icon */
.password-toggle {
    position: absolute;
    right: 15px;
    top: 65%;
    transform: translateY(-50%);
    color: #b7b9cc;
    cursor: pointer;
    transition: color 0.3s;
    font-size: 1rem;
    z-index: 10;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: auto !important; /* Force clickable */
}

.password-toggle:hover {
    color: var(--admin-primary);
}

/* Adjust input padding to accommodate eye icon */
.admin-input-icon input {
    padding-left: 45px;
    padding-right: 45px;
}



    </style>
</head>
<body>
     <div class="particles" id="particles"></div>
    <div class="admin-login-container <?php if(!empty($error_message)){ echo 'shake'; } ?>">
        <img src="img/UCHLOGO.png" alt="Institution Logo" class="admin-logo">
        <h1 class="admin-login-title">Admin Portal</h1>
        <p class="admin-login-subtitle">Payslip Management System</p>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger admin-alert alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form action="" method="POST">
            <!-- Hidden CSRF Token -->
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf->getToken()) ?>">
            <div class="mb-4 admin-input-icon">
                <i class="fas fa-user-cog"></i>
                <input type="text" class="form-control admin-form-control" id="username" 
                       placeholder="Enter admin username" name="username" required>
            </div>
<div class="mb-4 admin-input-icon">
    <i class="fas fa-lock"></i>
    <input type="password" class="form-control admin-form-control" id="password" 
           placeholder="Enter password" name="password" required>
    <span class="password-toggle" id="passwordToggle">
        <i class="fas fa-eye"></i>
    </span>
</div>


            <!--<div class="mb-4 admin-input-icon">-->
            <!--    <i class="fas fa-lock"></i>-->
            <!--    <input type="password" class="form-control admin-form-control" id="password" -->
            <!--           placeholder="Enter password" name="password" required>-->
            <!--</div>-->
            <button type="submit" class="btn btn-admin w-100" id="loginBtn">
    <span class="btn-text"><i class="fas fa-sign-in-alt me-2"></i> Login</span>
    <div class="spinner-border spinner-border-sm d-none" id="loginSpinner"></div>
</button>
        </form>
        
        <!-- <div class="admin-footer">
            <p>Need help? <a href="mailto:support@payslip-system.com">Contact support</a></p>
        </div> -->
         <a href="../index.php" class="admin-link">
            <i class="fas fa-staff me-1"></i> Staff Login
        </a>
    </div>
    
    
    

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <!-- Scripts -->
    <script src="../js/admin/login.js"></script>
    <script>
    // LOGIN BUTTON SPINNER
document.querySelector("form").addEventListener("submit", function () {
    let btn = document.getElementById("loginBtn");
    let text = btn.querySelector(".btn-text");
    let spinner = document.getElementById("loginSpinner");

    btn.classList.add("loading");
    text.classList.add("d-none");
    spinner.classList.remove("d-none");
});

document.addEventListener('DOMContentLoaded', function() {
    const passwordToggle = document.getElementById('passwordToggle');
    const passwordInput = document.getElementById('password');

    passwordToggle?.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const eyeIcon = this.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    });
});
    </script>
</body>
</html>