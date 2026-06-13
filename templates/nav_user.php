<nav class="bg-white shadow-md border-b">
    <div class="container mx-auto flex justify-between p-4 items-center">
        <a href="<?php echo SITE_URL; ?>/user/home.php" class="flex items-center gap-3">
            <img src="<?php echo SITE_URL; ?>/assets/img/logo.png?v=<?php echo time(); ?>" alt="<?php echo SITE_NAME; ?> Logo" class="h-14 w-auto">
            <span class="text-primary font-bold text-xl hidden sm:inline"><?php echo SITE_NAME; ?></span>
        </a>
        <div class="hidden md:flex space-x-6 items-center">
            <a href="<?php echo SITE_URL; ?>/user/home.php" class="text-slate-700 hover:text-primary transition">
                <i class="fa-solid fa-home"></i> Home
            </a>
            <a href="<?php echo SITE_URL; ?>/user/donate.php" class="text-slate-700 hover:text-primary transition">
                <i class="fa-solid fa-hand-holding-dollar"></i> Donate
            </a>
            <a href="<?php echo SITE_URL; ?>/user/volunteer.php" class="text-slate-700 hover:text-primary transition">
                <i class="fa-solid fa-hand-holding-heart"></i> Volunteer
            </a>
            <a href="<?php echo SITE_URL; ?>/user/chat.php" class="text-slate-700 hover:text-primary transition">
                <i class="fa-solid fa-comments"></i> Chat
            </a>
            <a href="<?php echo SITE_URL; ?>/user/recent_activities.php" class="text-slate-700 hover:text-primary transition">
                <i class="fa-solid fa-clock-rotate-left"></i> Activities
            </a>
            <a href="<?php echo SITE_URL; ?>/user/my_impact.php" class="text-slate-700 hover:text-primary transition">
                <i class="fa-solid fa-heart"></i> My Impact
            </a>
            <a href="<?php echo SITE_URL; ?>/user/updates.php" class="text-slate-700 hover:text-primary transition">
                <i class="fa-solid fa-newspaper"></i> Updates
            </a>
            <a href="<?php echo SITE_URL; ?>/user/profile.php" class="text-slate-700 hover:text-primary transition">
                <i class="fa-solid fa-user"></i> Profile
            </a>
            
            <!-- Notification Bell -->
            <div class="relative">
                <button id="notification-btn" class="text-slate-700 hover:text-primary transition relative" onclick="toggleNotificationDropdown()">
                    <i class="fa-solid fa-bell text-xl"></i>
                    <span id="notification-badge" class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center" style="display: none;">0</span>
                </button>
                
                <!-- Notification Dropdown -->
                <div id="notification-dropdown-container" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-xl border border-slate-200 z-50">
                    <div class="p-3 border-b border-slate-200 flex justify-between items-center">
                        <h3 class="font-semibold text-slate-800">Notifications</h3>
                        <button onclick="markAllAsRead()" class="text-xs text-primary hover:text-blue-700">
                            Mark all read
                        </button>
                    </div>
                    <div id="notification-dropdown" class="max-h-96 overflow-y-auto">
                        <div class="p-4 text-center text-slate-500">
                            <i class="fa-solid fa-bell-slash text-2xl mb-2"></i>
                            <p class="text-sm">No new notifications</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <a href="<?php echo SITE_URL; ?>/user/auth/logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition">
                <i class="fa-solid fa-sign-out-alt"></i> Logout
            </a>
        </div>
        <!-- Mobile menu button -->
        <button id="user-mobile-menu-btn" class="md:hidden text-slate-700">
            <i class="fa-solid fa-bars text-2xl"></i>
        </button>
    </div>
    <!-- Mobile menu -->
    <div id="user-mobile-menu" class="hidden md:hidden bg-white border-t">
        <div class="flex flex-col space-y-2 p-4">
            <a href="<?php echo SITE_URL; ?>/user/home.php" class="text-slate-700 hover:text-primary py-2">Home</a>
            <a href="<?php echo SITE_URL; ?>/user/donate.php" class="text-slate-700 hover:text-primary py-2">Donate</a>
            <a href="<?php echo SITE_URL; ?>/user/volunteer.php" class="text-slate-700 hover:text-primary py-2">Volunteer</a>
            <a href="<?php echo SITE_URL; ?>/user/chat.php" class="text-slate-700 hover:text-primary py-2">Chat</a>
            <a href="<?php echo SITE_URL; ?>/user/recent_activities.php" class="text-slate-700 hover:text-primary py-2">Activities</a>
            <a href="<?php echo SITE_URL; ?>/user/my_impact.php" class="text-slate-700 hover:text-primary py-2">My Impact</a>
            <a href="<?php echo SITE_URL; ?>/user/updates.php" class="text-slate-700 hover:text-primary py-2">Updates</a>
            <a href="<?php echo SITE_URL; ?>/user/profile.php" class="text-slate-700 hover:text-primary py-2">Profile</a>
            <a href="<?php echo SITE_URL; ?>/user/auth/logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 text-center">Logout</a>
        </div>
    </div>
</nav>

<!-- User ID Meta Tag for JS -->
<?php if (isset($_SESSION['user_id'])): ?>
<meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">
<?php endif; ?>

<script>
// Mobile menu toggle
document.addEventListener('DOMContentLoaded', function() {
    const menuBtn = document.getElementById('user-mobile-menu-btn');
    const mobileMenu = document.getElementById('user-mobile-menu');
    
    if (menuBtn) {
        menuBtn.addEventListener('click', function() {
            mobileMenu.classList.toggle('hidden');
        });
    }
    
    // Initialize user notification system (with safety wrapper)
    try {
        initUserNotifications();
    } catch (error) {
        console.error('Failed to start user notifications:', error);
        // Continue loading page even if notifications fail
    }
});

// User Notification System
let userEventSource;
let shownUserNotifications = new Set(); // Track which notifications have been shown as toast
let userConnectionTimeout;

// Load previously shown notifications from localStorage on page load
try {
    const storedShownNotifs = localStorage.getItem('shownUserNotifications');
    if (storedShownNotifs) {
        shownUserNotifications = new Set(JSON.parse(storedShownNotifs));
    }
} catch (e) {
    console.warn('Failed to load notification history:', e);
}

function initUserNotifications() {
    if (userEventSource) {
        userEventSource.close();
    }
    
    // Add connection timeout
    userConnectionTimeout = setTimeout(function() {
        if (userEventSource && userEventSource.readyState !== EventSource.OPEN) {
            console.warn('User notification stream connection timeout');
            if (userEventSource) {
                userEventSource.close();
            }
            // Retry after 30 seconds
            setTimeout(initUserNotifications, 30000);
        }
    }, 5000); // 5 second timeout for initial connection
    
    userEventSource = new EventSource('<?php echo SITE_URL; ?>/api/notify_stream.php');
    
    userEventSource.onopen = function() {
        clearTimeout(userConnectionTimeout);
        console.log('User notification stream connected');
    };
    
    userEventSource.onmessage = function(event) {
        const data = JSON.parse(event.data);
        
        if (data.type === 'connected') {
            console.log('User notifications connected');
        } else if (data.type === 'notification') {
            handleUserNotification(data);
        }
    };
    
    userEventSource.onerror = function(error) {
        clearTimeout(userConnectionTimeout);
        console.error('User notification error:', error);
        if (userEventSource) {
            userEventSource.close();
        }
        // Retry after 30 seconds instead of 10
        setTimeout(initUserNotifications, 30000);
    };
}

let userUnreadNotifications = [];

function handleUserNotification(data) {
    // Only add if not already in the array
    const exists = userUnreadNotifications.find(n => n.id === data.id);
    if (!exists) {
        userUnreadNotifications.push(data);
        
        // Show toast only for newly received notifications
        if (!shownUserNotifications.has(data.id)) {
            showUserNotificationToast(data.message);
            shownUserNotifications.add(data.id);
            
            // Persist to localStorage
            try {
                localStorage.setItem('shownUserNotifications', JSON.stringify([...shownUserNotifications]));
            } catch (e) {
                console.warn('Failed to save notification history:', e);
            }
        }
    }
    
    updateUserNotificationBadge();
    updateUserNotificationDropdown();
}

function updateUserNotificationBadge() {
    const badge = document.getElementById('notification-badge');
    const count = userUnreadNotifications.length;
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
}

function updateUserNotificationDropdown() {
    const dropdown = document.getElementById('notification-dropdown');
    if (!dropdown) return;
    
    if (userUnreadNotifications.length === 0) {
        dropdown.innerHTML = `
            <div class="p-4 text-center text-slate-500">
                <i class="fa-solid fa-bell-slash text-2xl mb-2"></i>
                <p class="text-sm">No new notifications</p>
            </div>
        `;
        return;
    }
    
    dropdown.innerHTML = userUnreadNotifications.map(notif => `
        <div class="p-3 hover:bg-slate-50 border-b cursor-pointer" onclick="markUserNotifRead(${notif.id})">
            <div class="flex gap-2">
                <i class="fa-solid fa-bell text-primary"></i>
                <div class="flex-1">
                    <p class="text-sm text-slate-700">${notif.message}</p>
                    <p class="text-xs text-slate-500 mt-1">${getTimeAgo(notif.created_at)}</p>
                </div>
            </div>
        </div>
    `).join('');
}

function showUserNotificationToast(message) {
    const toast = document.createElement('div');
    toast.className = 'fixed top-20 right-4 bg-primary text-white px-6 py-4 rounded-lg shadow-lg z-50 max-w-sm animate-slide-in';
    toast.innerHTML = `
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-bell text-xl"></i>
            <p class="text-sm">${message}</p>
        </div>
    `;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

function markUserNotifRead(notifId) {
    // Remove from shown set when marked as read
    shownUserNotifications.delete(notifId);
    
    // Update localStorage
    try {
        localStorage.setItem('shownUserNotifications', JSON.stringify([...shownUserNotifications]));
    } catch (e) {
        console.warn('Failed to update notification history:', e);
    }
    
    fetch('<?php echo SITE_URL; ?>/api/mark_notification_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'notification_id=' + notifId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            userUnreadNotifications = userUnreadNotifications.filter(n => n.id !== notifId);
            updateUserNotificationBadge();
            updateUserNotificationDropdown();
        }
    });
}

function getTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
    if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
    return Math.floor(seconds / 86400) + ' days ago';
}

// Toggle notification dropdown
function toggleNotificationDropdown() {
    const dropdown = document.getElementById('notification-dropdown-container');
    dropdown.classList.toggle('hidden');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('notification-dropdown-container');
    const button = document.getElementById('notification-btn');
    
    if (dropdown && !dropdown.contains(event.target) && !button.contains(event.target)) {
        dropdown.classList.add('hidden');
    }
});

// Mark all as read
function markAllAsRead() {
    fetch('<?php echo SITE_URL; ?>/api/mark_all_notifications_read.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            userUnreadNotifications = [];
            shownUserNotifications.clear(); // Clear the shown notifications set
            
            // Clear localStorage
            try {
                localStorage.removeItem('shownUserNotifications');
            } catch (e) {
                console.warn('Failed to clear notification history:', e);
            }
            
            updateUserNotificationBadge();
            updateUserNotificationDropdown();
        }
    });
}
</script>
