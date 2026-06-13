<?php
// Admin Users Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Get admin info
$admin_id = $_SESSION['admin_id'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_GET['action']) {
            case 'archive':
                handleArchive($pdo, $admin_id);
                break;
            case 'restore':
                handleRestore($pdo, $admin_id);
                break;
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

function handleArchive($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('Invalid user ID');
    }
    
    // Archive user (users table only contains regular users now)
    $stmt = $pdo->prepare("UPDATE users SET archived = 1 WHERE id = ?");
    $stmt->execute([$id]);
    
    logAdminActivity($pdo, 'Archived User Account', "User ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'User account archived successfully!']);
    exit();
}

function handleRestore($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('Invalid user ID');
    }
    
    // Restore user (users table only contains regular users now)
    $stmt = $pdo->prepare("UPDATE users SET archived = 0 WHERE id = ?");
    $stmt->execute([$id]);
    
    logAdminActivity($pdo, 'Restored User Account', "User ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'User account restored successfully!']);
    exit();
}

// Get tab parameter
$tab = $_GET['tab'] ?? 'active';

// Fetch users based on tab
try {
    $sql = "SELECT u.*, 
            COUNT(DISTINCT d.id) as total_donations,
            COUNT(DISTINCT CASE WHEN d.donation_type = 'in-kind' THEN d.id END) as inkind_count,
            COUNT(DISTINCT CASE WHEN d.donation_type = 'financial' THEN d.id END) as financial_count,
            COUNT(DISTINCT CASE WHEN d.donation_type = 'resource' THEN d.id END) as resource_count,
            COUNT(DISTINCT v.id) as volunteer_count
            FROM users u
            LEFT JOIN donations d ON u.id = d.user_id AND d.archived = 0
            LEFT JOIN volunteers v ON u.id = v.user_id AND v.status = 'approved'
            WHERE 1=1";
    
    if ($tab === 'active') {
        $sql .= " AND u.archived = 0";
    } elseif ($tab === 'archived') {
        $sql .= " AND u.archived = 1";
    }
    
    $sql .= " GROUP BY u.id ORDER BY u.created_at DESC";
    
    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll();
    
    // User statistics (all users are regular users now)
    $stmt = $pdo->query(
        "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN archived = 0 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN archived = 1 THEN 1 ELSE 0 END) as archived,
            SUM(CASE WHEN email_verified = 1 AND archived = 0 THEN 1 ELSE 0 END) as verified
         FROM users"
    );
    $stats = $stmt->fetch();
    
} catch (PDOException $e) {
    error_log("Users fetch error: " . $e->getMessage());
    $users = [];
    $stats = ['total' => 0, 'active' => 0, 'archived' => 0, 'verified' => 0];
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h2 class="text-3xl font-bold text-primary mb-2">
                <i class="fa-solid fa-users"></i> User Management
            </h2>
            <p class="text-slate-600">View and manage registered users and their contributions</p>
        </div>
        <div class="flex items-center gap-2">
            <input type="text" 
                   id="searchUser" 
                   placeholder="Search by name, email..." 
                   class="border border-slate-300 px-4 py-2 rounded-lg w-80 focus:outline-none focus:ring-2 focus:ring-primary">
            <button onclick="searchUsers()" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <i class="fa-solid fa-search"></i>
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Total Users</p>
                    <p class="text-3xl font-bold"><?= $stats['total'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-user-group text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Active Users</p>
                    <p class="text-3xl font-bold"><?= $stats['active'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-user-check text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Verified</p>
                    <p class="text-3xl font-bold"><?= $stats['verified'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-badge-check text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-slate-500 to-slate-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Archived</p>
                    <p class="text-3xl font-bold"><?= $stats['archived'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-archive text-4xl opacity-50"></i>
            </div>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="mb-6">
        <div class="border-b border-slate-200">
            <nav class="flex gap-2" aria-label="Tabs">
                <a href="users.php?tab=active" 
                   class="<?= $tab === 'active' ? 'border-primary text-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' ?> whitespace-nowrap py-4 px-6 border-b-2 font-semibold text-sm transition">
                    <i class="fa-solid fa-user-check"></i> Active Users (<?= $stats['active'] ?>)
                </a>
                <a href="users.php?tab=archived" 
                   class="<?= $tab === 'archived' ? 'border-slate-500 text-slate-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' ?> whitespace-nowrap py-4 px-6 border-b-2 font-semibold text-sm transition">
                    <i class="fa-solid fa-archive"></i> Archived (<?= $stats['archived'] ?>)
                </a>
            </nav>
        </div>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden p-6">
        <div class="overflow-x-auto">
            <table class="table-auto w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-primary to-blue-600 text-white">
                        <th class="text-left p-4 font-semibold">Name</th>
                        <th class="text-left p-4 font-semibold">Email</th>
                        <th class="text-left p-4 font-semibold">Location</th>
                        <th class="text-left p-4 font-semibold">Contributions</th>
                        <th class="text-left p-4 font-semibold">Joined</th>
                        <th class="text-left p-4 font-semibold">Status</th>
                        <th class="text-right p-4 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="p-12 text-center text-slate-500">
                                <i class="fa-solid fa-inbox text-6xl mb-3 text-slate-300"></i>
                                <p class="text-lg font-semibold">No users found</p>
                                <p class="text-sm mt-1">Users will appear here when they register</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $index => $user): ?>
                            <tr class="<?= $index % 2 === 0 ? 'bg-white' : 'bg-slate-50' ?> hover:bg-blue-50 transition">
                                <td class="p-4">
                                    <div class="font-semibold text-slate-800">
                                        <?= htmlspecialchars($user['name']) ?>
                                    </div>
                                    <?php if ($user['email_verified']): ?>
                                        <span class="text-xs text-green-600">
                                            <i class="fa-solid fa-badge-check"></i> Verified
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">
                                            <i class="fa-solid fa-clock"></i> Not verified
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <div class="flex items-center gap-2">
                                        <i class="fa-solid fa-envelope text-primary"></i>
                                        <?= htmlspecialchars($user['email']) ?>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <?php if ($user['city'] || $user['province']): ?>
                                        <div class="flex items-center gap-1">
                                            <i class="fa-solid fa-location-dot text-orange-500"></i>
                                            <?= htmlspecialchars(($user['city'] ?? '') . ($user['city'] && $user['province'] ? ', ' : '') . ($user['province'] ?? '')) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic">Not set</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4">
                                    <div class="flex flex-wrap gap-2">
                                        <?php if ($user['total_donations'] > 0): ?>
                                            <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-xs font-semibold">
                                                <?= $user['total_donations'] ?> donations
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($user['volunteer_count'] > 0): ?>
                                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-semibold">
                                                <?= $user['volunteer_count'] ?> events
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($user['total_donations'] == 0 && $user['volunteer_count'] == 0): ?>
                                            <span class="text-xs text-slate-400 italic">No activity yet</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <div><?= date('M d, Y', strtotime($user['created_at'])) ?></div>
                                    <div class="text-xs text-slate-500"><?= date('g:i A', strtotime($user['created_at'])) ?></div>
                                </td>
                                <td class="p-4">
                                    <?php if ($user['archived']): ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                            Archived
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            Active
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex gap-2 justify-end">
                                        <button onclick="openDetailsModal(<?= htmlspecialchars(json_encode($user), ENT_QUOTES) ?>)" 
                                                class="bg-blue-500 text-white px-3 py-1.5 rounded hover:bg-blue-600 transition text-sm shadow-sm"
                                                title="View Details">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        
                                        <?php if (!$user['archived']): ?>
                                            <button onclick="archiveUser(<?= $user['id'] ?>)" 
                                                    class="bg-slate-400 text-white px-3 py-1.5 rounded hover:bg-slate-500 transition text-sm shadow-sm"
                                                    title="Archive">
                                                <i class="fa-solid fa-archive"></i>
                                            </button>
                                        <?php else: ?>
                                            <button onclick="restoreUser(<?= $user['id'] ?>)" 
                                                    class="bg-green-500 text-white px-3 py-1.5 rounded hover:bg-green-600 transition text-sm shadow-sm"
                                                    title="Restore">
                                                <i class="fa-solid fa-rotate-left"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Results Summary -->
        <?php if (!empty($users)): ?>
            <div class="mt-4 pt-4 border-t border-slate-200 text-sm text-slate-600 text-center">
                Showing <strong><?= count($users) ?></strong> user(s)
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- User Details Modal -->
<div id="detailsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-primary to-blue-600 text-white p-6 rounded-t-xl">
            <div class="flex justify-between items-center">
                <h3 class="text-2xl font-bold">
                    <i class="fa-solid fa-user-circle"></i> User Details & Contributions
                </h3>
                <button onclick="closeDetailsModal()" class="text-white hover:text-slate-200 text-2xl">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        </div>

        <div id="detailsContent" class="p-6">
            <!-- Content will be populated by JavaScript -->
        </div>

        <div class="p-6 bg-slate-50 border-t border-slate-200">
            <button onclick="closeDetailsModal()" 
                    class="w-full px-6 py-3 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-100 transition font-semibold">
                <i class="fa-solid fa-times"></i> Close
            </button>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 z-50 max-w-md hidden">
    <div class="flex items-center gap-3">
        <i id="toastIcon" class="fa-solid fa-check-circle text-green-500 text-2xl"></i>
        <p id="toastMessage" class="text-slate-700 font-medium"></p>
    </div>
</div>

<script>
let currentUserId = null;

function openDetailsModal(user) {
    currentUserId = user.id;
    
    // Fetch detailed contribution data
    fetch(`get_user_contributions.php?user_id=${user.id}`)
        .then(response => response.json())
        .then(data => {
            const content = document.getElementById('detailsContent');
            content.innerHTML = `
                <!-- User Profile Section -->
                <div class="mb-6">
                    <h4 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-user"></i> Profile Information
                    </h4>
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-lg">
                        <div>
                            <label class="text-sm font-semibold text-slate-600">Full Name</label>
                            <p class="text-slate-800">${user.name}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-slate-600">Email</label>
                            <p class="text-slate-800">${user.email}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-slate-600">Phone Number</label>
                            <p class="text-slate-800">
                                ${user.phone ? `<a href="tel:${user.phone}" class="text-primary hover:underline flex items-center gap-1"><i class="fa-solid fa-phone"></i> ${user.phone}</a>` : '<span class="text-slate-400 italic">Not provided</span>'}
                            </p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-slate-600">Facebook</label>
                            <p class="text-slate-800">
                                ${user.facebook_link ? `<a href="${user.facebook_link}" target="_blank" class="text-blue-600 hover:underline flex items-center gap-1"><i class="fa-brands fa-facebook"></i> View Profile</a>` : '<span class="text-slate-400 italic">Not provided</span>'}
                            </p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-slate-600">Verification Status</label>
                            <p class="text-slate-800">
                                ${user.email_verified == 1 ? '<span class="text-green-600"><i class="fa-solid fa-badge-check"></i> Verified</span>' : '<span class="text-slate-400">Not verified</span>'}
                            </p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-slate-600">Location</label>
                            <p class="text-slate-800">${user.city || user.province ? (user.city || '') + (user.city && user.province ? ', ' : '') + (user.province || '') : 'Not set'}</p>
                        </div>
                        <div>
                            <label class="text-sm font-semibold text-slate-600">Joined Date</label>
                            <p class="text-slate-800">${new Date(user.created_at).toLocaleDateString()}</p>
                        </div>
                    </div>
                </div>

                <!-- Contributions Summary -->
                <div class="mb-6">
                    <h4 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie"></i> Contribution Summary
                    </h4>
                    <div class="grid grid-cols-3 gap-4">
                        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                            <p class="text-sm font-semibold text-blue-700">In-Kind Donations</p>
                            <p class="text-2xl font-bold text-blue-600">${user.inkind_count || 0}</p>
                        </div>
                        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded">
                            <p class="text-sm font-semibold text-green-700">Financial Donations</p>
                            <p class="text-2xl font-bold text-green-600">${user.financial_count || 0}</p>
                        </div>
                        <div class="bg-purple-50 border-l-4 border-purple-500 p-4 rounded">
                            <p class="text-sm font-semibold text-purple-700">Volunteer Events</p>
                            <p class="text-2xl font-bold text-purple-600">${user.volunteer_count || 0}</p>
                        </div>
                    </div>
                </div>

                <!-- Detailed Contributions -->
                ${data.donations && data.donations.length > 0 ? `
                <div class="mb-6">
                    <h4 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-hand-holding-heart"></i> Donation History
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-100">
                                <tr>
                                    <th class="text-left p-3 font-semibold">Date</th>
                                    <th class="text-left p-3 font-semibold">Type</th>
                                    <th class="text-left p-3 font-semibold">Item/Category</th>
                                    <th class="text-left p-3 font-semibold">Quantity</th>
                                    <th class="text-left p-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                ${data.donations.map(d => `
                                    <tr class="hover:bg-slate-50">
                                        <td class="p-3">${new Date(d.created_at).toLocaleDateString()}</td>
                                        <td class="p-3">
                                            <span class="px-2 py-1 rounded text-xs ${
                                                d.donation_type === 'in-kind' ? 'bg-blue-100 text-blue-700' :
                                                d.donation_type === 'financial' ? 'bg-green-100 text-green-700' :
                                                'bg-purple-100 text-purple-700'
                                            }">${d.donation_type}</span>
                                        </td>
                                        <td class="p-3">${d.item_name || d.category || 'N/A'}</td>
                                        <td class="p-3">${d.quantity || 1} ${d.unit_of_measurement || ''}</td>
                                        <td class="p-3">
                                            <span class="px-2 py-1 rounded text-xs ${
                                                d.status === 'completed' ? 'bg-green-100 text-green-700' :
                                                d.status === 'pending' ? 'bg-yellow-100 text-yellow-700' :
                                                'bg-slate-100 text-slate-700'
                                            }">${d.status}</span>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
                ` : '<p class="text-slate-500 text-center py-6">No donations yet</p>'}

                ${data.volunteers && data.volunteers.length > 0 ? `
                <div class="mb-6">
                    <h4 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-calendar-check"></i> Volunteer History
                    </h4>
                    <div class="space-y-3">
                        ${data.volunteers.map(v => `
                            <div class="bg-slate-50 p-4 rounded-lg flex justify-between items-center">
                                <div>
                                    <p class="font-semibold text-slate-800">${v.event_title || 'Event #' + v.event_id}</p>
                                    <p class="text-sm text-slate-600">${new Date(v.applied_at).toLocaleDateString()}</p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold ${
                                    v.status === 'approved' ? 'bg-green-100 text-green-700' :
                                    v.status === 'pending' ? 'bg-yellow-100 text-yellow-700' :
                                    'bg-slate-100 text-slate-700'
                                }">${v.status}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
                ` : ''}
            `;
        })
        .catch(error => {
            console.error('Error fetching contributions:', error);
            document.getElementById('detailsContent').innerHTML = '<p class="text-red-500 text-center py-6">Error loading contribution data</p>';
        });
    
    document.getElementById('detailsModal').classList.remove('hidden');
}

function closeDetailsModal() {
    document.getElementById('detailsModal').classList.add('hidden');
    currentUserId = null;
}

function archiveUser(id) {
    if (!confirm('Are you sure you want to archive this user account?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    
    fetch('?action=archive', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', data.message);
        }
    })
    .catch(error => {
        showToast('error', 'An error occurred. Please try again.');
        console.error('Error:', error);
    });
}

function restoreUser(id) {
    if (!confirm('Are you sure you want to restore this user account?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    
    fetch('?action=restore', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', data.message);
        }
    })
    .catch(error => {
        showToast('error', 'An error occurred. Please try again.');
        console.error('Error:', error);
    });
}

function showToast(type, message) {
    const toast = document.getElementById('toast');
    const icon = document.getElementById('toastIcon');
    const msg = document.getElementById('toastMessage');
    
    if (type === 'success') {
        icon.className = 'fa-solid fa-check-circle text-green-500 text-2xl';
        toast.className = 'fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 z-50 max-w-md border-l-4 border-green-500';
    } else {
        icon.className = 'fa-solid fa-exclamation-circle text-red-500 text-2xl';
        toast.className = 'fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 z-50 max-w-md border-l-4 border-red-500';
    }
    
    msg.textContent = message;
    toast.classList.remove('hidden');
    
    setTimeout(() => toast.classList.add('hidden'), 3000);
}

// Search Users
function searchUsers() {
    const searchTerm = document.getElementById('searchUser').value.toLowerCase();
    const rows = document.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Add enter key support for search
document.getElementById('searchUser').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchUsers();
    }
});

// Real-time search
document.getElementById('searchUser').addEventListener('input', searchUsers);
</script>

</div>
<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
