// Real-time Notification System using Server-Sent Events (SSE)

let notificationSource = null;
let reconnectTimeout = null;
let unreadNotifications = [];

// Initialize notification stream
function initNotificationStream() {
    // Check if user is logged in (assumes session exists)
    if (!document.body.dataset.userId) {
        console.log('User not logged in, skipping notification stream');
        return;
    }
    
    // Close existing connection if any
    if (notificationSource) {
        notificationSource.close();
    }
    
    // Create new EventSource connection
    notificationSource = new EventSource('/api/notify_stream.php');
    
    // Handle incoming messages
    notificationSource.onmessage = function(event) {
        try {
            const data = JSON.parse(event.data);
            
            switch(data.type) {
                case 'connected':
                    console.log('✅ Notification stream connected');
                    break;
                    
                case 'notification':
                    handleNewNotification(data);
                    break;
                    
                case 'error':
                    console.error('❌ Notification error:', data.message);
                    break;
            }
        } catch (error) {
            console.error('Failed to parse notification:', error);
        }
    };
    
    // Handle connection open
    notificationSource.onopen = function() {
        console.log('🔔 Notification stream opened');
        clearTimeout(reconnectTimeout);
    };
    
    // Handle errors and reconnection
    notificationSource.onerror = function(error) {
        console.error('🔴 Notification stream error:', error);
        
        // Close the connection
        notificationSource.close();
        
        // Attempt to reconnect after 10 seconds
        reconnectTimeout = setTimeout(() => {
            console.log('🔄 Attempting to reconnect...');
            initNotificationStream();
        }, 10000);
    };
}

// Handle new notification
function handleNewNotification(data) {
    console.log('📬 New notification:', data);
    
    // Add to unread list
    unreadNotifications.push(data);
    
    // Update notification badge
    updateNotificationBadge();
    
    // Show toast notification
    showToastNotification(data);
    
    // Update notification dropdown if exists
    updateNotificationDropdown();
    
    // Play notification sound (optional)
    playNotificationSound();
}

// Update notification badge count
function updateNotificationBadge() {
    const badge = document.getElementById('notification-badge');
    if (badge) {
        const count = unreadNotifications.length;
        badge.textContent = count;
        badge.style.display = count > 0 ? 'inline-block' : 'none';
        
        if (count > 0) {
            badge.classList.add('animate-pulse');
        }
    }
}

// Show toast notification
function showToastNotification(data) {
    // Create toast container if it doesn't exist
    let toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toast-container';
        toastContainer.className = 'fixed top-20 right-4 z-50 space-y-2';
        document.body.appendChild(toastContainer);
    }
    
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `bg-white border-l-4 rounded-lg shadow-lg p-4 max-w-sm animate-slide-in ${getNotificationColor(data.notification_type)}`;
    
    toast.innerHTML = `
        <div class="flex items-start gap-3">
            <div class="flex-shrink-0">
                ${getNotificationIcon(data.notification_type)}
            </div>
            <div class="flex-1">
                <p class="text-sm font-semibold text-slate-800 mb-1">${getNotificationTitle(data.notification_type)}</p>
                <p class="text-sm text-slate-600">${escapeHtml(data.message)}</p>
                <p class="text-xs text-slate-400 mt-1">${formatNotificationTime(data.created_at)}</p>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(400px)';
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

// Update notification dropdown list
function updateNotificationDropdown() {
    const dropdown = document.getElementById('notification-dropdown');
    if (!dropdown) return;
    
    if (unreadNotifications.length === 0) {
        dropdown.innerHTML = `
            <div class="p-4 text-center text-slate-500">
                <i class="fa-solid fa-bell-slash text-2xl mb-2"></i>
                <p class="text-sm">No new notifications</p>
            </div>
        `;
        return;
    }
    
    dropdown.innerHTML = unreadNotifications.map(notif => `
        <div class="notification-item p-3 hover:bg-slate-50 border-b border-slate-100 cursor-pointer" onclick="markAsRead(${notif.id})">
            <div class="flex items-start gap-2">
                <div class="flex-shrink-0 mt-1">
                    ${getNotificationIcon(notif.notification_type, 'small')}
                </div>
                <div class="flex-1">
                    <p class="text-sm text-slate-800">${escapeHtml(notif.message)}</p>
                    <p class="text-xs text-slate-500 mt-1">${formatNotificationTime(notif.created_at)}</p>
                </div>
            </div>
        </div>
    `).join('');
}

// Mark notification as read
function markAsRead(notificationId) {
    fetch('/api/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `notification_id=${notificationId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove from unread list
            unreadNotifications = unreadNotifications.filter(n => n.id !== notificationId);
            updateNotificationBadge();
            updateNotificationDropdown();
        }
    })
    .catch(error => console.error('Error marking notification as read:', error));
}

// Mark all notifications as read
function markAllAsRead() {
    fetch('/api/mark_all_notifications_read.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            unreadNotifications = [];
            updateNotificationBadge();
            updateNotificationDropdown();
        }
    })
    .catch(error => console.error('Error marking all as read:', error));
}

// Get notification icon based on type
function getNotificationIcon(type, size = 'normal') {
    const iconSize = size === 'small' ? 'text-sm' : 'text-xl';
    const icons = {
        'info': `<i class="fa-solid fa-info-circle ${iconSize} text-blue-500"></i>`,
        'success': `<i class="fa-solid fa-check-circle ${iconSize} text-green-500"></i>`,
        'warning': `<i class="fa-solid fa-exclamation-triangle ${iconSize} text-yellow-500"></i>`,
        'error': `<i class="fa-solid fa-times-circle ${iconSize} text-red-500"></i>`,
        'donation': `<i class="fa-solid fa-hand-holding-heart ${iconSize} text-green-500"></i>`,
        'volunteer': `<i class="fa-solid fa-handshake ${iconSize} text-blue-500"></i>`,
        'event': `<i class="fa-solid fa-calendar ${iconSize} text-purple-500"></i>`
    };
    return icons[type] || icons['info'];
}

// Get notification border color
function getNotificationColor(type) {
    const colors = {
        'info': 'border-blue-500',
        'success': 'border-green-500',
        'warning': 'border-yellow-500',
        'error': 'border-red-500',
        'donation': 'border-green-500',
        'volunteer': 'border-blue-500',
        'event': 'border-purple-500'
    };
    return colors[type] || colors['info'];
}

// Get notification title
function getNotificationTitle(type) {
    const titles = {
        'info': 'Information',
        'success': 'Success',
        'warning': 'Warning',
        'error': 'Error',
        'donation': 'Donation Update',
        'volunteer': 'Volunteer Update',
        'event': 'Event Notification'
    };
    return titles[type] || 'Notification';
}

// Format notification time
function formatNotificationTime(timestamp) {
    const date = new Date(timestamp);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`;
    
    const diffHours = Math.floor(diffMins / 60);
    if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
    
    const diffDays = Math.floor(diffHours / 24);
    if (diffDays < 7) return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
    
    return date.toLocaleDateString();
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Play notification sound (optional)
function playNotificationSound() {
    // Uncomment to enable sound
    // const audio = new Audio('/assets/sounds/notification.mp3');
    // audio.play().catch(e => console.log('Sound play failed:', e));
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Add user ID to body for session check
    const userIdMeta = document.querySelector('meta[name="user-id"]');
    if (userIdMeta) {
        document.body.dataset.userId = userIdMeta.content;
        initNotificationStream();
    }
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (notificationSource) {
        notificationSource.close();
    }
});
