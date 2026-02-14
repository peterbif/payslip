<?php
require_once 'functions/index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Portal - Login</title>
      <!-- Standard favicon -->
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <!-- Recommended favicon format for most browsers -->
    <link rel="icon" type="image/png" href="/favicon.png">
    <!-- Apple Touch Icon (for iOS devices) -->
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <!-- SVG favicon for modern browsers -->
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <script>
        // Immediately set light mode before any rendering
        document.documentElement.setAttribute('data-force-theme', 'light');
        localStorage.setItem('theme-init', 'light');
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles/index.css">
    <style>
        :root {
            --primary-color:rgb(23, 139, 81);  /* Professional green */
            --secondary-color:rgb(12, 145, 100); /* Darker green */
            --accent-color: #e74c3c;
            --dark-bg: #121212;
    --dark-card: #1e1e1e;
    --dark-text: #e0e0e0;
    --dark-primary: #2d8a67;
    --dark-secondary: #1f6f4e;
        }
        /* Dark Mode Variables */

    </style>
</head>
<body>
    <div class="login-container">
            <div class="particles" id="particles"></div>
<div class="notification-bell pulse" id="notificationBell">
    <i class="fas fa-bell"></i>
    <span class="notification-badge">!</span>
</div>
<!-- Place this near the top of your login container -->
<div class="theme-toggle" id="themeToggle">
    <i class="fas fa-moon " id="themeIcon"></i>
</div>

        <img src="admin/img/UCHLOGO.png" alt="Logo" class="login-logo">
        <h2 class="login-title">Payslip Portal</h2>
        <p class="login-subtitle">Enter your IPPIS / GIFMIS number to access your account</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
       <form method="POST">
    <!-- Hidden CSRF Token -->
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf->getToken()) ?>">

    <div class="mb-4 input-icon input-with-voice">
        <i class="fas fa-user-shield"></i>
        <input 
            type="text" 
            class="form-control" 
            id="ippis" 
            name="ippis" 
            placeholder="Enter IPPIS Number" 
            required
        >
        <button type="button" id="voiceBtn" class="voice-btn pulse">
            <i class="fas fa-microphone"></i>
        </button>
    </div>

    <button type="submit" class="btn btn-primary w-100 btn-login">
        <i class="fas fa-sign-in-alt me-2"></i> Login
    </button>
</form>
        
        <a href="admin/login.php" class="admin-link">
            <i class="fas fa-admin me-1"></i> Admin Login
        </a>
    </div>

<!-- Notification Popup Modal -->
<div class="modal fade" id="notificationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Important Notice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>If you cannot access your payslip, kindly go to <strong>Smart Classroom 1 or 2</strong> to lodge a complaint.</p>
            </div>
           <button type="button" class="btn btn-success" data-bs-dismiss="modal">
  <i class="fas fa-check-circle me-2"></i> Understood
</button>
        </div>
    </div>
</div>

<div class="modal fade" id="voiceUnsupportedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Feature Not Available</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Voice commands are not supported in your browser. Try Chrome or Edge.</p>
            </div>
        </div>
    </div>
</div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script src=js/index.js></script>
</body>
</html>