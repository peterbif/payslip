 document.addEventListener('DOMContentLoaded', () => {
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggleBtn');
        const mobileToggle = document.getElementById('mobileToggle');
        const desktopToggle = document.getElementById('desktopToggle');
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.querySelector('.theme-icon');
        const themeText = document.querySelector('.theme-text');
        const html = document.documentElement;

        // Initialize theme from session/local storage
        const currentTheme = html.getAttribute('data-bs-theme');
        updateThemeUI(currentTheme);

        // Load saved collapse state
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar.classList.add('collapsed');
            sidebarToggle.querySelector('i').classList.replace('bi-chevron-left', 'bi-chevron-right');
        }

        // Desktop collapse toggle
        sidebarToggle?.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            const icon = sidebarToggle.querySelector('i');
            icon.classList.toggle('bi-chevron-left');
            icon.classList.toggle('bi-chevron-right');
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });

        // Desktop header toggle (same action)
        desktopToggle?.addEventListener('click', () => sidebarToggle.click());

        // Mobile open/close
        mobileToggle?.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });

        // Close mobile sidebar when clicking outside
        document.addEventListener('click', e => {
            if (window.innerWidth > 992) return;
            if (!sidebar.contains(e.target) && !mobileToggle.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        });

      // Theme toggle function with better error handling
themeToggle?.addEventListener('click', async (e) => {
    e.preventDefault();
    
    const currentTheme = html.getAttribute('data-bs-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    // Update UI immediately for instant feedback
    html.setAttribute('data-bs-theme', newTheme);
    updateThemeUI(newTheme);
    localStorage.setItem('theme', newTheme);
    
    // Show immediate feedback
    const themeText = themeToggle.querySelector('.theme-text');
    if (themeText) {
        const originalText = themeText.textContent;
        themeText.textContent = 'Saving...';
        setTimeout(() => {
            themeText.textContent = originalText === 'Dark Mode' ? 'Light Mode' : 'Dark Mode';
        }, 1000);
    }
    
    // Try to save to server
    try {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 5000);
        
        const response = await fetch('save_theme.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `theme=${encodeURIComponent(newTheme)}`,
            signal: controller.signal,
            credentials: 'same-origin'
        });
        
        clearTimeout(timeoutId);
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            // Not JSON - probably an error page
            const text = await response.text();
            console.warn('Non-JSON response:', text.substring(0, 100));
            
            // Still consider it a success for UX
            showNotification('Theme changed', 'success');
            return;
        }
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Theme saved', 'success');
        } else {
            console.warn('Server reported failure:', data.error || 'Unknown error');
            showNotification('Theme changed (saved locally)', 'info');
        }
        
    } catch (error) {
        console.error('Error saving theme:', error);
        
        if (error.name === 'AbortError') {
            showNotification('Theme changed (save timeout)', 'warning');
        } else {
            showNotification('Theme changed (saved locally)', 'info');
        }
    }
});

// Helper function for notifications
function showNotification(message, type = 'info') {
    // Remove existing notification
    const existing = document.querySelector('.theme-notification');
    if (existing) existing.remove();
    
    // Create notification
    const notification = document.createElement('div');
    notification.className = `theme-notification position-fixed top-0 end-0 p-3`;
    notification.style.zIndex = '9999';
    notification.innerHTML = `
        <div class="toast show" role="alert">
            <div class="toast-body d-flex align-items-center">
                <i class="bi ${type === 'success' ? 'bi-check-circle text-success' : 
                               type === 'warning' ? 'bi-exclamation-triangle text-warning' : 
                               'bi-info-circle text-info'} me-2"></i>
                ${message}
                <button type="button" class="btn-close ms-auto" onclick="this.closest('.theme-notification').remove()"></button>
            </div>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}

// Function to update theme UI
function updateThemeUI(theme) {
    const themeIcon = document.querySelector('.theme-icon');
    const themeText = document.querySelector('.theme-text');
    
    if (themeIcon) {
        themeIcon.className = theme === 'dark' ? 'bi bi-sun me-2' : 'bi bi-moon me-2';
    }
    if (themeText) {
        themeText.textContent = theme === 'dark' ? 'Light Mode' : 'Dark Mode';
    }
}
// Check localStorage on page load for instant theme application
// This prevents flash of light theme while page loads
document.addEventListener('DOMContentLoaded', () => {
    // Check localStorage first (fastest)
    const localStorageTheme = localStorage.getItem('theme');
    
    if (localStorageTheme && localStorageTheme !== currentTheme) {
        // Apply from localStorage immediately
        html.setAttribute('data-bs-theme', localStorageTheme);
        updateThemeUI(localStorageTheme);
    }
    
    // Then sync with server (in background)
    syncThemeWithServer();
});

// Function to sync theme with server
async function syncThemeWithServer() {
    const currentTheme = html.getAttribute('data-bs-theme');
    
    // Only sync if different from localStorage
    const localStorageTheme = localStorage.getItem('theme');
    if (localStorageTheme && localStorageTheme !== currentTheme) {
        try {
            const response = await fetch('save_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `theme=${localStorageTheme}`
            });
            
            const data = await response.json();
            if (data.success) {
                console.log('Theme synced with server:', localStorageTheme);
            }
        } catch (error) {
            console.error('Error syncing theme:', error);
        }
    }
}

        // Logout confirmation
        document.querySelectorAll('#logoutBtn, #logoutBtnTop').forEach(btn => {
            btn.addEventListener('click', e => {
                e.preventDefault();
                Swal.fire({
                    title: 'Logout?',
                    text: "You'll be signed out of the system",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Logout'
                }).then(result => {
                    if (result.isConfirmed) window.location = '../logout.php';
                });
            });
        });

        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Auto-hide mobile sidebar on window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
            }
        });
    });