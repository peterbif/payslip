        // Create floating particles
        const particlesContainer = document.getElementById('particles');
        const particleCount = 20;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.classList.add('particle');
            
            // Random size between 2px and 6px
            const size = Math.random() * 4 + 2;
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            
            // Random position
            particle.style.left = `${Math.random() * 100}%`;
            particle.style.top = `${Math.random() * 100}%`;
            
            // Random animation duration and delay
            const duration = Math.random() * 20 + 10;
            const delay = Math.random() * 5;
            particle.style.animation = `float ${duration}s linear ${delay}s infinite`;
            
            // Random opacity
            particle.style.opacity = Math.random() * 0.4 + 0.2;
            
            particlesContainer.appendChild(particle);
        }
        
        // Add simple animation to form inputs on focus
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentNode.querySelector('label').style.color = 'var(--accent-color)';
                this.parentNode.querySelector('i').style.color = 'var(--secondary-color)';
            });
            
            input.addEventListener('blur', function() {
                this.parentNode.querySelector('label').style.color = 'white';
                this.parentNode.querySelector('i').style.color = 'var(--primary-color)';
            });
        });
        
        // Close alert button functionality
        document.querySelectorAll('.btn-close').forEach(button => {
            button.addEventListener('click', function() {
                this.parentNode.style.display = 'none';
            });
        });
        
        document.addEventListener("DOMContentLoaded", () => {
  const csrfField = document.querySelector('input[name="csrf_token"]');

  // Auto-refresh CSRF token every 10 minutes (600,000 ms)
  const refreshInterval = 600000;

  async function refreshCsrfToken() {
    try {
      const response = await fetch('includes/refresh_csrf.php', {
        method: 'GET',
        headers: { 'Cache-Control': 'no-cache' }
      });
      const data = await response.json();

      if (data.token && csrfField) {
        csrfField.value = data.token;
        console.log('CSRF token refreshed at ' + new Date().toLocaleTimeString());
      }
    } catch (error) {
      console.warn('CSRF token refresh failed:', error);
    }
  }

  // Initial refresh (useful if page idle or restored from cache)
  refreshCsrfToken();

  // Periodic refresh
  setInterval(refreshCsrfToken, refreshInterval);
});


