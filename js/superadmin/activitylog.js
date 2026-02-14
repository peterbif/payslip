     // View toggle
        function toggleView(view) {
            const timeline = document.getElementById('timelineView');
            const table = document.getElementById('tableView');
            const timelineBtn = document.querySelector('button[onclick="toggleView(\'timeline\')"]');
            const tableBtn = document.querySelector('button[onclick="toggleView(\'table\')"]');
            
            if (view === 'timeline') {
                timeline.classList.remove('d-none');
                table.classList.add('d-none');
                timelineBtn.classList.add('active');
                tableBtn.classList.remove('active');
            } else {
                timeline.classList.add('d-none');
                table.classList.remove('d-none');
                timelineBtn.classList.remove('active');
                tableBtn.classList.add('active');
            }
        }
        
        // Initialize Bootstrap tooltips
// $(document).ready(function() {
//     var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
//     var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
//         return new bootstrap.Tooltip(tooltipTriggerEl);
//     });
// });

// function toggleDetails(id) {
//     const shortDiv = document.getElementById('details-' + id);
//     const fullDiv = document.getElementById('full-details-' + id);
    
//     if (shortDiv.style.display === 'none') {
//         shortDiv.style.display = 'block';
//         fullDiv.style.display = 'none';
//     } else {
//         shortDiv.style.display = 'none';
//         fullDiv.style.display = 'block';
//     }
// }

function showActivityDetails(element) {
    // Get data from data attribute
    const log = JSON.parse(element.getAttribute('data-activity'));
    
    // Extract and format data
    const username = log.username || 'Unknown';
    const timestamp = log.created_at ? formatDateTime(log.created_at) : 'Not available';
    const action = formatAction(log.action || 'unknown');
    const details = formatDetails(log.activity_details);
    const activityId = log.id || 'N/A';

    // Update modal
    document.getElementById('modalUsername').textContent = username;
    document.getElementById('modalTimestamp').textContent = timestamp;
    document.getElementById('modalAction').textContent = action;
    document.getElementById('modalDetails').innerHTML = details;
    document.getElementById('modalActivityId').textContent = activityId;

    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('activityDetailsModal'));
    modal.show();
}

// Helper function to format details
function formatDetails(details) {
    if (!details) return '<div class="text-muted">No details available</div>';
    
    // If details is a string, check if it's JSON
    if (typeof details === 'string') {
        try {
            // Try to parse as JSON
            const parsed = JSON.parse(details);
            return formatObject(parsed);
        } catch (e) {
            // Not JSON, return as plain text
            return `<div class="text-monospace">${escapeHtml(details)}</div>`;
        }
    }
    
    // If details is already an object/array
    if (typeof details === 'object') {
        return formatObject(details);
    }
    
    // Fallback
    return `<div>${escapeHtml(String(details))}</div>`;
}

// Format object as HTML
function formatObject(obj) {
    if (!obj) return '<div class="text-muted">No details</div>';
    
    // If array
    if (Array.isArray(obj)) {
        if (obj.length === 0) return '<div class="text-muted">Empty array</div>';
        
        let html = '<ul class="list-unstyled mb-0">';
        obj.forEach(item => {
            html += `<li class="mb-1">
                <span class="text-muted">•</span> 
                <span>${escapeHtml(JSON.stringify(item))}</span>
            </li>`;
        });
        html += '</ul>';
        return html;
    }
    
    // If object
    let html = '';
    for (const [key, value] of Object.entries(obj)) {
        const formattedKey = key.replace(/_/g, ' ')
            .replace(/([A-Z])/g, ' $1')
            .toLowerCase()
            .replace(/^\w/, c => c.toUpperCase());
        
        let formattedValue = value;
        if (typeof value === 'object') {
            formattedValue = `<code>${escapeHtml(JSON.stringify(value, null, 2))}</code>`;
        } else {
            formattedValue = escapeHtml(String(value));
        }
        
        html += `<div class="mb-2">
            <span class="text-muted small">${formattedKey}:</span>
            <div class="fw-medium ms-2 mt-1">${formattedValue}</div>
        </div>`;
    }
    
    return html || '<div class="text-muted">Empty object</div>';
}

// Helper to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Other helper functions remain the same
function formatDateTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatAction(action) {
    return action
        .replace(/_/g, ' ')
        .replace(/([A-Z])/g, ' $1')
        .toLowerCase()
        .replace(/^\w/, c => c.toUpperCase());
}

function copyActivityDetails() {
    const username = document.getElementById('modalUsername').textContent;
    const timestamp = document.getElementById('modalTimestamp').textContent;
    const action = document.getElementById('modalAction').textContent;
    const details = document.getElementById('modalDetails').textContent;
    
    const summary = `User: ${username}\n` +
                   `Time: ${timestamp}\n` +
                   `Action: ${action}\n\n` +
                   `Details:\n${details}`;

    navigator.clipboard.writeText(summary).then(() => {
        const btn = document.querySelector('[onclick="copyActivityDetails()"]');
        const originalText = btn.innerHTML;
        
        btn.innerHTML = '<i class="fas fa-check me-1"></i>Copied!';
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-success');
        
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-primary');
        }, 1500);
    }).catch(err => {
        console.error('Copy failed:', err);
        alert('Failed to copy. Please try again.');
    });
}
        
        
        // Auto-refresh every 60 seconds
        setTimeout(() => {
            window.location.reload();
        }, 60000);
