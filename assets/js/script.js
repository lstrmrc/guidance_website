// Main JavaScript file for OLSHCO Guidance System

// Document Ready
document.addEventListener('DOMContentLoaded', function() {
    initializeTooltips();
    initializeFormValidation();
    loadNotifications();
    setupAutoRefresh();
    initializeChatbot();
});

// Initialize tooltips
function initializeTooltips() {
    // Simple tooltip implementation
    document.querySelectorAll('[title]').forEach(el => {
        el.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = this.getAttribute('title');
            tooltip.style.position = 'absolute';
            tooltip.style.background = '#333';
            tooltip.style.color = 'white';
            tooltip.style.padding = '5px 10px';
            tooltip.style.borderRadius = '5px';
            tooltip.style.fontSize = '12px';
            tooltip.style.zIndex = '1000';
            
            const rect = this.getBoundingClientRect();
            tooltip.style.top = rect.top - 30 + 'px';
            tooltip.style.left = rect.left + 'px';
            
            document.body.appendChild(tooltip);
            
            this.addEventListener('mouseleave', function() {
                tooltip.remove();
            });
        });
    });
}

// Form validation
function initializeFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                
                // Show error messages
                const invalidInputs = form.querySelectorAll(':invalid');
                invalidInputs.forEach(input => {
                    input.style.borderColor = '#dc3545';
                    
                    // Add error message if not exists
                    let errorMsg = input.parentNode.querySelector('.error-message');
                    if (!errorMsg) {
                        errorMsg = document.createElement('small');
                        errorMsg.className = 'error-message';
                        errorMsg.style.color = '#dc3545';
                        errorMsg.style.fontSize = '12px';
                        errorMsg.style.marginTop = '5px';
                        errorMsg.style.display = 'block';
                        errorMsg.textContent = 'This field is required';
                        input.parentNode.appendChild(errorMsg);
                    }
                });
            }
            
            form.classList.add('was-validated');
        });
    });
}

// Load notifications via AJAX
function loadNotifications() {
    fetch('../api/get_notifications.php')
        .then(response => response.json())
        .then(data => {
            updateNotificationBadge(data.unread_count);
            updateNotificationList(data.notifications);
        })
        .catch(error => console.error('Error loading notifications:', error));
}

// Update notification badge
function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline';
        } else {
            badge.style.display = 'none';
        }
    }
}

// Update notification list
function updateNotificationList(notifications) {
    const list = document.querySelector('.notification-list');
    if (!list) return;
    
    if (!notifications || notifications.length === 0) {
        list.innerHTML = `
            <div class="no-notifications">
                <i class="fas fa-bell-slash"></i>
                <p>No notifications</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    notifications.forEach(notif => {
        html += `
            <div class="notification-item ${notif.is_read ? '' : 'unread'}">
                <div class="notification-icon">
                    <i class="fas ${getNotificationIcon(notif.type)}"></i>
                </div>
                <div class="notification-content">
                    <p>${escapeHtml(notif.message)}</p>
                    <small>${formatDate(notif.created_at)}</small>
                </div>
            </div>
        `;
    });
    
    list.innerHTML = html;
}

// Get notification icon based on type
function getNotificationIcon(type) {
    const icons = {
        'appointment': 'fa-calendar-check',
        'reminder': 'fa-clock',
        'status': 'fa-info-circle',
        'alert': 'fa-exclamation-triangle'
    };
    return icons[type] || 'fa-bell';
}

// Format date for display
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`;
    if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
    if (diffDays < 7) return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
    
    return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Escape HTML to prevent XSS
function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// Auto-refresh data every 30 seconds
function setupAutoRefresh() {
    setInterval(() => {
        if (document.visibilityState === 'visible') {
            refreshData();
        }
    }, 30000);
}

// Refresh dashboard data
function refreshData() {
    // Only refresh if on dashboard pages
    if (window.location.pathname.includes('dashboard')) {
        fetch('../api/get_dashboard_data.php')
            .then(response => response.json())
            .then(data => {
                if (data.stats) {
                    updateStats(data.stats);
                }
                if (data.schedules) {
                    updateSchedules(data.schedules);
                }
            })
            .catch(error => console.error('Error refreshing data:', error));
    }
}

// Update statistics
function updateStats(stats) {
    Object.keys(stats).forEach(key => {
        const element = document.querySelector(`[data-stat="${key}"]`);
        if (element) {
            element.textContent = stats[key];
        }
    });
}

// Update schedules grid
function updateSchedules(schedules) {
    const grid = document.querySelector('.schedules-grid');
    if (!grid) return;
    
    // In production, this would update the DOM with new schedule data
    console.log('Schedules updated:', schedules);
}

// Print function
function printPage() {
    window.print();
}

// Toggle sidebar on mobile
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.classList.toggle('show');
    }
}

// Confirm action
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Show loading spinner
function showLoading(show = true) {
    let spinner = document.getElementById('loading-spinner');
    
    if (show) {
        if (!spinner) {
            spinner = document.createElement('div');
            spinner.id = 'loading-spinner';
            spinner.innerHTML = '<div class="spinner"></div>';
            spinner.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 9999;
            `;
            document.body.appendChild(spinner);
        }
    } else {
        if (spinner) {
            spinner.remove();
        }
    }
}

// Handle API errors
function handleApiError(error) {
    console.error('API Error:', error);
    
    // Show error notification
    showNotification({
        type: 'error',
        message: 'An error occurred. Please try again.'
    });
}

// Show notification toast
function showNotification(notification) {
    let toast = document.createElement('div');
    toast.className = `toast-notification toast-${notification.type}`;
    toast.innerHTML = `
        <i class="fas ${notification.type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
        <span>${notification.message}</span>
    `;
    
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${notification.type === 'success' ? '#28a745' : '#dc3545'};
        color: white;
        padding: 15px 25px;
        border-radius: 10px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Validate time range
function validateTimeRange(startTime, endTime) {
    const start = new Date(`1970-01-01T${startTime}`);
    const end = new Date(`1970-01-01T${endTime}`);
    return end > start;
}

// Calculate available slots
function calculateAvailableSlots(maxStudents, booked) {
    return maxStudents - booked;
}

// Debounce function for search inputs
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Search functionality
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('input', debounce(function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const items = document.querySelectorAll('.searchable-item');
        
        items.forEach(item => {
            const text = item.textContent.toLowerCase();
            item.style.display = text.includes(searchTerm) ? 'block' : 'none';
        });
    }, 300));
}

// Handle offline/online status
window.addEventListener('online', updateOnlineStatus);
window.addEventListener('offline', updateOnlineStatus);

function updateOnlineStatus() {
    const status = navigator.onLine ? 'online' : 'offline';
    document.body.classList.toggle('offline', !navigator.onLine);
    
    if (!navigator.onLine) {
        showNotification({
            type: 'warning',
            message: 'You are offline. Some features may be unavailable.'
        });
    }
}

// Initialize chatbot
function initializeChatbot() {
    const toggle = document.querySelector('.chatbot-toggle');
    const panel = document.querySelector('.chatbot-panel');
    const input = document.getElementById('chatInput');
    const sendBtn = document.querySelector('.chatbot-input button');
    
    if (toggle && panel) {
        toggle.addEventListener('click', () => {
            panel.classList.toggle('active');
        });
    }
    
    if (sendBtn && input) {
        sendBtn.addEventListener('click', sendMessage);
        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });
    }
}

// Send message to chatbot
function sendMessage() {
    const input = document.getElementById('chatInput');
    const message = input.value.trim();
    if (!message) return;
    
    addMessage(message, 'user');
    input.value = '';
    
    setTimeout(() => {
        const response = getBotResponse(message);
        addMessage(response, 'bot');
    }, 1000);
}

// Add message to chat
function addMessage(text, sender) {
    const messages = document.getElementById('chatMessages');
    if (!messages) return;
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${sender}`;
    messageDiv.textContent = text;
    messages.appendChild(messageDiv);
    messages.scrollTop = messages.scrollHeight;
}

// Get bot response
function getBotResponse(question) {
    question = question.toLowerCase();
    
    if (question.includes('room') || question.includes('where')) {
        return "The guidance office is located at Room 201, 2nd Floor, Main Building. Our regular hours are Monday-Friday, 8:00 AM - 5:00 PM.";
    } else if (question.includes('time') || question.includes('hour') || question.includes('open')) {
        return "Guidance office hours: Monday to Friday, 8:00 AM to 5:00 PM. Lunch break: 12:00 NN - 1:00 PM.";
    } else if (question.includes('counselor') || question.includes('available')) {
        return "Our guidance counselors are available during office hours. You can schedule an appointment through this system.";
    } else if (question.includes('schedule') || question.includes('appointment')) {
        return "To schedule an appointment, please login to your student account and click on 'Create Appointment'.";
    } else if (question.includes('register') || question.includes('sign up')) {
        return "You can register by clicking the 'Register' button on the homepage.";
    } else if (question.includes('login')) {
        return "Click the 'Login' button to access your account.";
    } else if (question.includes('block') || question.includes('course')) {
        return "We offer courses in BSIT, Hospitality Management, Criminology, Office Administration, and Education with various blocks per year level.";
    } else {
        return "I can help you with room locations, office hours, counselor availability, and scheduling appointments. Please ask me about these topics!";
    }
}

// Initialize on page load
updateOnlineStatus();

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .custom-tooltip {
        position: fixed;
        background: #333;
        color: white;
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 12px;
        z-index: 1000;
        pointer-events: none;
    }
    
    .spinner {
        width: 50px;
        height: 50px;
        border: 5px solid #f3f3f3;
        border-top: 5px solid #800000;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
`;

document.head.appendChild(style);