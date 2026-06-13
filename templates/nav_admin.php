<!-- Admin Sidebar Layout -->
<div class="admin-layout flex h-screen bg-slate-100">
    <!-- Sidebar Overlay for Mobile -->
    <div id="sidebar-overlay"></div>
    
    <!-- Sidebar -->
    <aside id="admin-sidebar" class="bg-gradient-to-b from-primary to-sky-800 text-white w-64 flex-shrink-0 overflow-y-auto transition-all duration-300">
        <!-- Logo Section -->
        <div class="p-6 border-b border-white border-opacity-20">
            <a href="<?php echo SITE_URL; ?>/admin/index.php" class="flex items-center gap-3">
                <img src="<?php echo SITE_URL; ?>/assets/img/logo.png?v=<?php echo time(); ?>" alt="<?php echo SITE_NAME; ?>" class="h-12 w-12 rounded-lg bg-white p-1">
                <div>
                    <span class="font-bold text-lg block"><?php echo SITE_NAME; ?></span>
                    <span class="text-xs opacity-80">Admin Panel</span>
                </div>
            </a>
        </div>
        
        <!-- Navigation Menu -->
        <nav class="p-4">
            <!-- Dashboard -->
            <a href="<?php echo SITE_URL; ?>/admin/index.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-chart-line text-lg w-5"></i>
                <span>Dashboard</span>
            </a>
            
            <!-- Donation Management Section -->
            <div class="mt-4 mb-2">
                <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wider opacity-60">Donation Management</div>
            </div>
            <a href="<?php echo SITE_URL; ?>/admin/donations.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-hand-holding-heart text-lg w-5"></i>
                <span>Donations</span>
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/resource_needs.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-boxes-stacked text-lg w-5"></i>
                <span>Resource Needs</span>
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/sorting_management.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-clock-rotate-left text-lg w-5"></i>
                <span>Sorting Management</span>
            </a>
            
            <!-- Volunteer Management Section -->
            <div class="mt-4 mb-2">
                <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wider opacity-60">Volunteer Management</div>
            </div>
            <a href="<?php echo SITE_URL; ?>/admin/events.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-calendar text-lg w-5"></i>
                <span>Events</span>
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/volunteers.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-users text-lg w-5"></i>
                <span>Volunteers</span>
            </a>
            
            <!-- User Management Section -->
            <div class="mt-4 mb-2">
                <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wider opacity-60">User Management</div>
            </div>
            <a href="<?php echo SITE_URL; ?>/admin/users.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-user-group text-lg w-5"></i>
                <span>Users</span>
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/chat.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-comments text-lg w-5"></i>
                <span>Chat</span>
            </a>
            
            <!-- Content Management -->
            <div class="mt-4 mb-2">
                <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wider opacity-60">Content</div>
            </div>
            <a href="<?php echo SITE_URL; ?>/admin/updates.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-newspaper text-lg w-5"></i>
                <span>Updates</span>
            </a>
            
            <!-- Reports Section -->
            <div class="mt-4 mb-2">
                <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wider opacity-60">Reports</div>
            </div>
            <a href="<?php echo SITE_URL; ?>/admin/reports.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-chart-bar text-lg w-5"></i>
                <span>Summary Reports</span>
            </a>
            
            <!-- System Settings -->
            <div class="mt-4 mb-2">
                <div class="px-4 py-2 text-xs font-semibold uppercase tracking-wider opacity-60">System</div>
            </div>
            <a href="<?php echo SITE_URL; ?>/admin/payment_methods.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-credit-card text-lg w-5"></i>
                <span>Payment Methods</span>
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/audit_logs.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-clipboard-list text-lg w-5"></i>
                <span>Audit Logs</span>
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/settings.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-white hover:bg-opacity-10 transition mb-1">
                <i class="fa-solid fa-gear text-lg w-5"></i>
                <span>Settings</span>
            </a>
            
            <!-- Logout -->
            <div class="mt-6 pt-4 border-t border-white border-opacity-20">
                <a href="<?php echo SITE_URL; ?>/admin/auth/logout.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-red-500 hover:bg-red-600 transition">
                    <i class="fa-solid fa-sign-out-alt text-lg w-5"></i>
                    <span>Logout</span>
                </a>
            </div>
        </nav>
    </aside>
    
    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Header Bar -->
        <header class="bg-white shadow-sm border-b px-6 py-4 flex items-center justify-between">
            <!-- Mobile Menu Toggle -->
            <button id="sidebar-toggle" class="lg:hidden text-slate-700 hover:text-primary">
                <i class="fa-solid fa-bars text-2xl"></i>
            </button>
            
            <!-- Page Title Placeholder -->
            <div class="flex-1 px-4">
                <h1 class="text-xl font-semibold text-slate-800" id="page-title">Admin Panel</h1>
            </div>
            
            <!-- Right Section: Notifications & Profile -->
            <div class="flex items-center gap-4">
                <!-- Notification Bell -->
                <div class="relative">
                    <button id="admin-notif-bell" class="text-slate-700 hover:text-primary transition relative">
                        <i class="fa-solid fa-bell text-2xl"></i>
                        <span id="admin-notif-badge" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-bold">0</span>
                    </button>
                    
                    <!-- Notification Dropdown -->
                    <div id="admin-notif-dropdown" class="hidden absolute right-0 mt-2 w-96 bg-white rounded-lg shadow-xl border border-slate-200 z-50 max-h-96 overflow-y-auto">
                        <div class="p-4 border-b border-slate-200 flex justify-between items-center bg-primary text-white rounded-t-lg">
                            <h3 class="font-bold"><i class="fa-solid fa-bell"></i> Notifications</h3>
                            <button id="mark-all-read-btn" class="text-xs hover:underline">Mark all read</button>
                        </div>
                        <div id="admin-notif-list" class="divide-y divide-slate-100">
                            <div class="p-8 text-center text-slate-500">
                                <i class="fa-solid fa-inbox text-4xl mb-2 opacity-50"></i>
                                <p>No new notifications</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Admin Info -->
                <div class="hidden sm:flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-user-shield text-primary"></i>
                    <span class="text-slate-700"><?php echo htmlspecialchars(getAdminName()); ?></span>
                </div>
            </div>
        </header>
        
        <!-- Main Content Scroll Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50" id="admin-main-content">

<script>
// Mobile menu toggle
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('admin-sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    
    // Handle responsive behavior on window resize
    function handleResize() {
        if (window.innerWidth >= 1024) {
            // Desktop mode - ensure sidebar is visible and overlay is hidden
            sidebar.classList.remove('show');
            if (sidebarOverlay) {
                sidebarOverlay.classList.remove('show');
            }
        }
    }
    
    // Listen to window resize
    window.addEventListener('resize', handleResize);
    
    // Initial check
    handleResize();
    
    if (sidebarToggle && sidebar) {
        // Toggle sidebar
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('show');
            if (sidebarOverlay) {
                sidebarOverlay.classList.toggle('show');
            }
        });
        
        // Close sidebar when clicking overlay
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
            });
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 1024) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('show');
                    if (sidebarOverlay) {
                        sidebarOverlay.classList.remove('show');
                    }
                }
            }
        });
    }
    
    // Admin Notification System
    const notifBell = document.getElementById('admin-notif-bell');
    const notifDropdown = document.getElementById('admin-notif-dropdown');
    const notifBadge = document.getElementById('admin-notif-badge');
    const notifList = document.getElementById('admin-notif-list');
    const markAllReadBtn = document.getElementById('mark-all-read-btn');
    
    let eventSource;
    let shownNotifications = new Set(); // Track which notifications have been shown as toast
    let currentNotifications = []; // Track current notifications in dropdown
    
    // Load previously shown notifications from localStorage on page load
    try {
        const storedShownNotifs = localStorage.getItem('shownAdminNotifications');
        if (storedShownNotifs) {
            shownNotifications = new Set(JSON.parse(storedShownNotifs));
        }
    } catch (e) {
        console.warn('Failed to load admin notification history:', e);
    }
    
    // Toggle notification dropdown
    if (notifBell) {
        notifBell.addEventListener('click', function(e) {
            e.stopPropagation();
            notifDropdown.classList.toggle('hidden');
        });
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!notifDropdown.contains(e.target) && !notifBell.contains(e.target)) {
            notifDropdown.classList.add('hidden');
        }
    });
    
    // Mark all as read
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function() {
            fetch('<?php echo SITE_URL; ?>/api/mark_all_admin_notifications_read.php', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    shownNotifications.clear(); // Clear the shown notifications set
                    currentNotifications = []; // Clear current notifications
                    
                    // Clear localStorage
                    try {
                        localStorage.removeItem('shownAdminNotifications');
                    } catch (e) {
                        console.warn('Failed to clear admin notification history:', e);
                    }
                    
                    notifBadge.textContent = '0';
                    notifBadge.classList.add('hidden');
                    notifList.innerHTML = '<div class="p-8 text-center text-slate-500"><i class="fa-solid fa-inbox text-4xl mb-2 opacity-50"></i><p>No new notifications</p></div>';
                }
            });
        });
    }
    
    // Start notification stream
    function startNotificationStream() {
        if (eventSource) {
            eventSource.close();
        }
        
        // Add connection timeout
        let connectionTimeout = setTimeout(function() {
            if (eventSource && eventSource.readyState !== EventSource.OPEN) {
                console.warn('Admin notification stream connection timeout');
                eventSource.close();
                // Retry after 30 seconds instead of 10
                setTimeout(startNotificationStream, 30000);
            }
        }, 5000); // 5 second timeout for initial connection
        
        eventSource = new EventSource('<?php echo SITE_URL; ?>/api/admin_notify_stream.php');
        
        eventSource.onopen = function() {
            clearTimeout(connectionTimeout);
            console.log('Admin notification stream connected');
        };
        
        eventSource.onmessage = function(event) {
            const data = JSON.parse(event.data);
            
            if (data.type === 'notifications' || data.type === 'count') {
                updateNotificationBadge(data.unread_count);
                
                if (data.notifications && data.notifications.length > 0) {
                    // Merge new notifications with existing ones (avoid duplicates)
                    data.notifications.forEach(newNotif => {
                        const exists = currentNotifications.find(n => n.id === newNotif.id);
                        if (!exists) {
                            currentNotifications.push(newNotif);
                        }
                    });
                    
                    // Sort by creation date (newest first)
                    currentNotifications.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
                    
                    // Render all current notifications
                    renderNotifications(currentNotifications);
                    
                    // Show toast only for NEW notifications that haven't been shown yet
                    data.notifications.forEach(notif => {
                        if (!shownNotifications.has(notif.id)) {
                            showNotificationToast(notif.message);
                            shownNotifications.add(notif.id);
                            
                            // Persist to localStorage
                            try {
                                localStorage.setItem('shownAdminNotifications', JSON.stringify([...shownNotifications]));
                            } catch (e) {
                                console.warn('Failed to save admin notification history:', e);
                            }
                        }
                    });
                }
            }
        };
        
        eventSource.onerror = function(error) {
            clearTimeout(connectionTimeout);
            console.error('Notification stream error:', error);
            if (eventSource) {
                eventSource.close();
            }
            // Reconnect after 30 seconds instead of 10
            setTimeout(startNotificationStream, 30000);
        };
    }
    
    // Update badge count
    function updateNotificationBadge(count) {
        if (count > 0) {
            notifBadge.textContent = count > 99 ? '99+' : count;
            notifBadge.classList.remove('hidden');
        } else {
            notifBadge.classList.add('hidden');
        }
    }
    
    // Render notifications in dropdown
    function renderNotifications(notifications) {
        if (notifications.length === 0) {
            notifList.innerHTML = '<div class="p-8 text-center text-slate-500"><i class="fa-solid fa-inbox text-4xl mb-2 opacity-50"></i><p>No new notifications</p></div>';
            return;
        }
        
        notifList.innerHTML = notifications.map(notif => {
            const icon = getNotificationIcon(notif.type);
            const timeAgo = getTimeAgo(notif.created_at);
            
            return `
                <div class="p-4 hover:bg-slate-50 cursor-pointer transition" onclick="markAsRead(${notif.id})">
                    <div class="flex gap-3">
                        <div class="flex-shrink-0">
                            <i class="${icon} text-primary text-xl"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-slate-700">${notif.message}</p>
                            <p class="text-xs text-slate-500 mt-1">${timeAgo}</p>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }
    
    // Get icon based on notification type
    function getNotificationIcon(type) {
        const icons = {
            'donation': 'fa-solid fa-hand-holding-heart',
            'signup': 'fa-solid fa-user-plus',
            'volunteer': 'fa-solid fa-handshake',
            'event': 'fa-solid fa-calendar',
            'default': 'fa-solid fa-bell'
        };
        return icons[type] || icons.default;
    }
    
    // Calculate time ago
    function getTimeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);
        
        if (seconds < 60) return 'Just now';
        if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
        if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
        return Math.floor(seconds / 86400) + ' days ago';
    }
    
    // Show toast notification
    function showNotificationToast(message) {
        // Create toast element
        const toast = document.createElement('div');
        toast.className = 'fixed top-20 right-4 bg-primary text-white px-6 py-4 rounded-lg shadow-lg z-50 max-w-sm animate-slide-in';
        toast.innerHTML = `
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-bell text-xl"></i>
                <p class="text-sm">${message}</p>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }
    
    // Mark notification as read
    window.markAsRead = function(notifId) {
        // Remove from shown set when marked as read
        shownNotifications.delete(notifId);
        
        // Remove from current notifications list
        currentNotifications = currentNotifications.filter(n => n.id !== notifId);
        
        // Update localStorage
        try {
            localStorage.setItem('shownAdminNotifications', JSON.stringify([...shownNotifications]));
        } catch (e) {
            console.warn('Failed to update admin notification history:', e);
        }
        
        fetch('<?php echo SITE_URL; ?>/api/mark_admin_notification_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + notifId
        });
    };
    
    // Start the notification stream (with safety wrapper)
    try {
        startNotificationStream();
    } catch (error) {
        console.error('Failed to start notification stream:', error);
        // Continue loading page even if notifications fail
    }
});
    
    // Sidebar toggle for mobile
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('admin-sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('-translate-x-full');
            sidebar.classList.toggle('fixed');
            sidebar.classList.toggle('z-50');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 1024) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.add('-translate-x-full');
                }
            }
        });
    }
    
    // Highlight active menu item
    const currentPath = window.location.pathname;
    const menuLinks = document.querySelectorAll('#admin-sidebar nav a');
    
    menuLinks.forEach(link => {
        const linkPath = new URL(link.href).pathname;
        if (currentPath === linkPath || currentPath.includes(linkPath.split('/').pop())) {
            link.classList.add('active', 'bg-white', 'bg-opacity-20', 'border-l-4', 'border-white');
        }
    });
</script>
