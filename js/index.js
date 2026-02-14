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
        
       // Auto-pulsing bell with click handler
const notificationBell = document.getElementById('notificationBell');
let bellInterval;

// Start pulsing animation
function startPulsing() {
    notificationBell.classList.add('pulse');
}

// Stop pulsing after first click
notificationBell.addEventListener('click', function() {
    const modal = new bootstrap.Modal(document.getElementById('notificationModal'));
    modal.show();
    this.classList.remove('pulse');
    this.style.animation = 'none';
});

// Start animation when page loads
window.addEventListener('load', startPulsing);

// Optional: Auto-show the popup after 5 seconds
// setTimeout(() => {
//     const modal = new bootstrap.Modal(document.getElementById('notificationModal'));
//     modal.show();
// }, 2000);

document.addEventListener("DOMContentLoaded", () => {
  const csrfField = document.querySelector('input[name="csrf_token"]');

  // Auto-refresh CSRF token every 10 minutes (600,000 ms)
  const refreshInterval = 600000;

  async function refreshCsrfToken() {
    try {
      const response = await fetch('admin/includes/refresh_csrf.php', {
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

  // First refresh immediately in case token expired while page was idle
  refreshCsrfToken();

  // Schedule periodic refreshes
  setInterval(refreshCsrfToken, refreshInterval);
});

document.addEventListener('DOMContentLoaded', function() {
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const body = document.body;
    
    // Initialize with light mode
    if (!localStorage.getItem('theme')) {
        localStorage.setItem('theme', 'light');
    }
    
    // Apply saved theme
    if (localStorage.getItem('theme') === 'dark') {
        enableDarkMode();
    }
    
    // Toggle handler
    themeToggle.addEventListener('click', function() {
        if (body.classList.contains('dark-mode')) {
            disableDarkMode();
        } else {
            enableDarkMode();
        }
    });
    
    function enableDarkMode() {
        body.classList.add('dark-mode');
        themeIcon.classList.replace('fa-moon', 'fa-sun');
        localStorage.setItem('theme', 'dark');
        console.log('Dark mode enabled'); // Debug line
    }
    
    function disableDarkMode() {
        body.classList.remove('dark-mode');
        themeIcon.classList.replace('fa-sun', 'fa-moon');
        localStorage.setItem('theme', 'light');
        console.log('Light mode enabled'); // Debug line
    }
    
  const voiceBtn = document.getElementById('voiceBtn');
const ippisInput = document.getElementById('ippis');

if ('SpeechRecognition' in window || 'webkitSpeechRecognition' in window) {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const recognition = new SpeechRecognition();
    
    recognition.continuous = true;
    recognition.interimResults = true;
    recognition.lang = 'en-US';
    recognition.maxAlternatives = 3;

    let speechTimeout;

    // Conversion dictionary
    const symbolMap = {
        'dot': '.',       'period': '.',
        'point': '.',     'decimal': '.',
        'slash': '/',     'backslash': '\\',
        'dash': '-',      'underscore': '_',
        'space': ' ',      'at': '@',
        'hash': '#',       'star': '*',
        'plus': '+',       'minus': '-'
    };

    // Login command triggers
    const loginTriggers = ['login', 'log in', 'sign in', 'enter', 'submit', 'go'];

    voiceBtn.addEventListener('click', toggleVoiceInput);

    recognition.onstart = () => {
        voiceBtn.classList.add('listening');
        ippisInput.placeholder = "Listening... Say your IPPIS then 'login'";
        resetTimeout();
    };

  recognition.onresult = (event) => {
    resetTimeout();
    const rawTranscript = event.results[event.results.length - 1][0].transcript;
    
    // Extract just the numbers/symbols (excluding commands)
    const processedText = extractIppisNumber(rawTranscript);
    
    // Check if transcript contains login command
    const hasLoginCommand = hasLoginTrigger(rawTranscript);
    
    ippisInput.value = processedText;
    
    if (hasLoginCommand && isValidInput(processedText)) {
        triggerAutoLogin();
    }
};


function extractIppisNumber(transcript) {
    // Remove login triggers from the transcript before processing
    const withoutCommands = removeLoginTriggers(transcript);
    return convertSymbols(withoutCommands);
}

function removeLoginTriggers(text) {
    const triggers = ['login', 'log in', 'sign in', 'enter', 'submit', 'go'];
    let cleaned = text.toLowerCase();
    
    triggers.forEach(trigger => {
        cleaned = cleaned.replace(trigger, '');
    });
    
    return cleaned.trim();
}

function hasLoginTrigger(transcript) {
    const triggers = ['login', 'log in', 'sign in', 'enter', 'submit', 'go'];
    return triggers.some(trigger => 
        transcript.toLowerCase().includes(trigger)
    );
}

    function convertSymbols(text) {
        return text
            .toLowerCase()
            .split(/(\s+)/)
            .map(token => {
                if (symbolMap[token]) return symbolMap[token];
                if (token === 'and') return '.';
                return token;
            })
            .join('')
            .replace(/\s+/g, ' ');
    }

    function shouldAutoLogin(transcript) {
        return loginTriggers.some(trigger => 
            transcript.toLowerCase().includes(trigger)
        );
    }

    function isValidInput(value) {
        return value.trim().length >= 6; // Minimum 6 characters
    }

    function triggerAutoLogin() {
        showLoginFeedback();
        
        setTimeout(() => {
            const form = document.querySelector('form');
            if (isValidInput(ippisInput.value)) {
                form.submit();
            } else {
                showError("Please provide a valid IPPIS number first");
            }
        }, 800);
    }

    function showLoginFeedback() {
        const feedback = document.createElement('div');
        feedback.className = 'voice-login-feedback';
        feedback.innerHTML = '<i class="fas fa-check-circle"></i> Processing login...';
        document.querySelector('form').appendChild(feedback);
        setTimeout(() => feedback.remove(), 2000);
    }

    function showError(message) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'alert alert-danger mt-3';
        errorDiv.textContent = message;
        document.querySelector('.login-container').appendChild(errorDiv);
        setTimeout(() => errorDiv.remove(), 3000);
    }

    function toggleVoiceInput() {
        if (voiceBtn.classList.contains('listening')) {
            recognition.stop();
        } else {
            recognition.start();
        }
    }

    function resetTimeout() {
        clearTimeout(speechTimeout);
        speechTimeout = setTimeout(() => {
            recognition.stop();
            ippisInput.placeholder = "Auto-stopped after silence";
        }, 3000);
    }

    recognition.onend = () => {
        voiceBtn.classList.remove('listening');
    };

    recognition.onerror = (event) => {
        console.error('Speech error:', event.error);
        voiceBtn.classList.remove('listening');
        showError("Voice input failed. Please try again.");
    };
} else {
    voiceBtn.style.display = 'none';
    console.warn("Speech recognition not supported");
}
});
