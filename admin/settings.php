<?php
// Admin Settings
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Get admin info
$admin_id = $_SESSION['admin_id'];

// Fetch current admin details
try {
    $stmt = $pdo->prepare("SELECT id, username, name, email, role FROM admin_users WHERE id = ?");
    $stmt->execute([$admin_id]);
    $current_admin = $stmt->fetch();
    
    if (!$current_admin) {
        header('Location: auth/logout.php');
        exit();
    }
    
    $is_super_admin = ($current_admin['role'] === 'super_admin');
} catch (PDOException $e) {
    error_log("Settings fetch error: " . $e->getMessage());
    $current_admin = null;
    $is_super_admin = false;
}

$message = '';
$error = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'change_password':
                    $current_password = $_POST['current_password'] ?? '';
                    $new_password = $_POST['new_password'] ?? '';
                    $confirm_password = $_POST['confirm_password'] ?? '';
                    
                    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                        throw new Exception('All password fields are required.');
                    }
                    
                    if ($new_password !== $confirm_password) {
                        throw new Exception('New passwords do not match.');
                    }
                    
                    if (strlen($new_password) < 6) {
                        throw new Exception('Password must be at least 6 characters long.');
                    }
                    
                    // Verify current password
                    $stmt = $pdo->prepare("SELECT password FROM admin_users WHERE id = ?");
                    $stmt->execute([$admin_id]);
                    $admin = $stmt->fetch();
                    
                    if (!password_verify($current_password, $admin['password'])) {
                        throw new Exception('Current password is incorrect.');
                    }
                    
                    // Update password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE admin_users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashed_password, $admin_id]);
                    
                    logAdminActivity($pdo, 'Changed Password', 'Admin changed their password');
                    $message = 'Password changed successfully!';
                    break;
                    
                case 'add_staff':
                    // Only super admin can add staff
                    if (!$is_super_admin) {
                        throw new Exception('Unauthorized action.');
                    }
                    
                    $username = trim($_POST['username'] ?? '');
                    $name = trim($_POST['name'] ?? '');
                    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
                    $password = $_POST['password'] ?? '';
                    
                    if (empty($username) || empty($name) || empty($email) || empty($password)) {
                        throw new Exception('All fields are required.');
                    }
                    
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new Exception('Invalid email format.');
                    }
                    
                    if (strlen($password) < 6) {
                        throw new Exception('Password must be at least 6 characters long.');
                    }
                    
                    // Check if username or email already exists
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin_users WHERE username = ? OR email = ?");
                    $stmt->execute([$username, $email]);
                    if ($stmt->fetchColumn() > 0) {
                        throw new Exception('Username or email already exists.');
                    }
                    
                    // Create staff account
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare(
                        "INSERT INTO admin_users (username, name, email, password, role, archived, created_at) 
                         VALUES (?, ?, ?, ?, 'staff', 0, NOW())"
                    );
                    $stmt->execute([$username, $name, $email, $hashed_password]);
                    
                    logAdminActivity($pdo, 'Created Staff Account', "Staff: $username ($email)");
                    $message = 'Staff account created successfully!';
                    break;
                    
                case 'toggle_staff':
                    // Only super admin can toggle staff status
                    if (!$is_super_admin) {
                        throw new Exception('Unauthorized action.');
                    }
                    
                    $staff_id = intval($_POST['staff_id'] ?? 0);
                    if ($staff_id <= 0 || $staff_id == $admin_id) {
                        throw new Exception('Invalid staff ID or cannot modify own account.');
                    }
                    
                    // Check if target is staff (not super_admin)
                    $stmt = $pdo->prepare("SELECT role, archived FROM admin_users WHERE id = ?");
                    $stmt->execute([$staff_id]);
                    $staff = $stmt->fetch();
                    
                    if (!$staff || $staff['role'] === 'super_admin') {
                        throw new Exception('Cannot modify super admin accounts.');
                    }
                    
                    $new_status = $staff['archived'] == 1 ? 0 : 1;
                    $stmt = $pdo->prepare("UPDATE admin_users SET archived = ? WHERE id = ?");
                    $stmt->execute([$new_status, $staff_id]);
                    
                    $action_text = $new_status == 1 ? 'deactivated' : 'activated';
                    logAdminActivity($pdo, 'Staff Account ' . ucfirst($action_text), "Staff ID: $staff_id");
                    $message = "Staff account $action_text successfully!";
                    break;
                    
                case 'delete_staff':
                    // Only super admin can delete staff
                    if (!$is_super_admin) {
                        throw new Exception('Unauthorized action.');
                    }
                    
                    $staff_id = intval($_POST['staff_id'] ?? 0);
                    if ($staff_id <= 0 || $staff_id == $admin_id) {
                        throw new Exception('Invalid staff ID or cannot delete own account.');
                    }
                    
                    // Check if target is staff (not super_admin)
                    $stmt = $pdo->prepare("SELECT role FROM admin_users WHERE id = ?");
                    $stmt->execute([$staff_id]);
                    $staff = $stmt->fetch();
                    
                    if (!$staff || $staff['role'] === 'super_admin') {
                        throw new Exception('Cannot delete super admin accounts.');
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM admin_users WHERE id = ?");
                    $stmt->execute([$staff_id]);
                    
                    logAdminActivity($pdo, 'Deleted Staff Account', "Staff ID: $staff_id");
                    $message = 'Staff account deleted successfully!';
                    break;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all staff members (only for super admin)
$staff_members = [];
if ($is_super_admin) {
    try {
        $stmt = $pdo->query(
            "SELECT id, username, name, email, archived, created_at 
             FROM admin_users 
             WHERE role = 'staff' 
             ORDER BY created_at DESC"
        );
        $staff_members = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Staff fetch error: " . $e->getMessage());
    }
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-6">
        <h2 class="text-3xl font-bold text-primary mb-2">
            <i class="fa-solid fa-gear"></i> Settings
        </h2>
        <p class="text-slate-600">Manage your account and system settings</p>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
            <i class="fa-solid fa-circle-check"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Change Password Card -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-200">
                <i class="fa-solid fa-key text-primary text-xl"></i>
                <h3 class="text-xl font-bold text-slate-800">Change Password</h3>
            </div>
            
            <form method="POST" action="" class="space-y-4">
                <input type="hidden" name="action" value="change_password">
                
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-lock text-primary"></i> Current Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="current_password" 
                               id="admin_current_password"
                               required 
                               class="w-full px-4 py-2 pr-12 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        <button type="button" 
                                onclick="togglePasswordVisibility('admin_current_password', 'toggleCurrentPasswordIcon')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                            <i class="fa-solid fa-eye" id="toggleCurrentPasswordIcon"></i>
                        </button>
                    </div>
                </div>
                
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-lock text-primary"></i> New Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="new_password" 
                               id="admin_new_password"
                               required 
                               minlength="6"
                               class="w-full px-4 py-2 pr-12 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        <button type="button" 
                                onclick="togglePasswordVisibility('admin_new_password', 'toggleNewPasswordIcon')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                            <i class="fa-solid fa-eye" id="toggleNewPasswordIcon"></i>
                        </button>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Minimum 6 characters</p>
                </div>
                
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-lock text-primary"></i> Confirm New Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="confirm_password" 
                               id="admin_confirm_password"
                               required 
                               minlength="6"
                               class="w-full px-4 py-2 pr-12 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        <button type="button" 
                                onclick="togglePasswordVisibility('admin_confirm_password', 'toggleConfirmPasswordIcon')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                            <i class="fa-solid fa-eye" id="toggleConfirmPasswordIcon"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" 
                        class="w-full bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md hover:shadow-lg">
                    <i class="fa-solid fa-save"></i> Change Password
                </button>
            </form>
        </div>

        <!-- Account Information Card -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-200">
                <i class="fa-solid fa-user-circle text-primary text-xl"></i>
                <h3 class="text-xl font-bold text-slate-800">Account Information</h3>
            </div>
            
            <div class="space-y-4">
                <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-user text-primary mt-1"></i>
                    <div class="flex-1">
                        <p class="text-sm text-slate-600">Username</p>
                        <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($current_admin['username']); ?></p>
                    </div>
                </div>
                
                <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-id-card text-primary mt-1"></i>
                    <div class="flex-1">
                        <p class="text-sm text-slate-600">Name</p>
                        <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($current_admin['name']); ?></p>
                    </div>
                </div>
                
                <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-envelope text-primary mt-1"></i>
                    <div class="flex-1">
                        <p class="text-sm text-slate-600">Email</p>
                        <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($current_admin['email']); ?></p>
                    </div>
                </div>
                
                <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-shield text-primary mt-1"></i>
                    <div class="flex-1">
                        <p class="text-sm text-slate-600">Role</p>
                        <p class="font-semibold text-slate-800">
                            <?php if ($is_super_admin): ?>
                                <span class="px-3 py-1 bg-purple-100 text-purple-700 rounded-full text-sm">
                                    <i class="fa-solid fa-crown"></i> Super Admin
                                </span>
                            <?php else: ?>
                                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm">
                                    <i class="fa-solid fa-user-tie"></i> Staff
                                </span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($is_super_admin): ?>
    <!-- Staff Management Section -->
    <div class="mt-6 bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6 border-b border-slate-200 flex justify-between items-center">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-primary text-xl"></i>
                <h3 class="text-xl font-bold text-slate-800">Staff Management</h3>
            </div>
            <button onclick="openAddStaffModal()" 
                    class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition font-semibold shadow-sm">
                <i class="fa-solid fa-user-plus"></i> Add Staff
            </button>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="text-left p-4 text-slate-700 font-semibold">Username</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Name</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Email</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Created</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Status</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($staff_members)): ?>
                        <tr>
                            <td colspan="6" class="p-12 text-center text-slate-500">
                                <i class="fa-solid fa-inbox text-6xl mb-3 text-slate-300"></i>
                                <p class="text-lg font-semibold">No staff accounts</p>
                                <p class="text-sm mt-1">Click "Add Staff" to create staff accounts</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($staff_members as $index => $staff): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="p-4 font-semibold text-slate-800"><?= htmlspecialchars($staff['username']) ?></td>
                                <td class="p-4 text-sm text-slate-600"><?= htmlspecialchars($staff['name']) ?></td>
                                <td class="p-4 text-sm text-slate-600"><?= htmlspecialchars($staff['email']) ?></td>
                                <td class="p-4 text-sm text-slate-600"><?= date('M d, Y', strtotime($staff['created_at'])) ?></td>
                                <td class="p-4">
                                    <?php if ($staff['archived'] == 0): ?>
                                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">
                                            <i class="fa-solid fa-circle-check"></i> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-xs font-semibold">
                                            <i class="fa-solid fa-circle-xmark"></i> Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4">
                                    <div class="flex gap-2">
                                        <form method="POST" action="" class="inline">
                                            <input type="hidden" name="action" value="toggle_staff">
                                            <input type="hidden" name="staff_id" value="<?= $staff['id'] ?>">
                                            <button type="submit" 
                                                    class="<?= $staff['archived'] == 0 ? 'bg-orange-500 hover:bg-orange-600' : 'bg-green-500 hover:bg-green-600' ?> text-white px-3 py-1 rounded hover transition text-sm"
                                                    onclick="return confirm('Are you sure you want to <?= $staff['archived'] == 0 ? 'deactivate' : 'activate' ?> this staff account?')">
                                                <i class="fa-solid fa-<?= $staff['archived'] == 0 ? 'ban' : 'check' ?>"></i> 
                                                <?= $staff['archived'] == 0 ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <form method="POST" action="" class="inline">
                                            <input type="hidden" name="action" value="delete_staff">
                                            <input type="hidden" name="staff_id" value="<?= $staff['id'] ?>">
                                            <button type="submit" 
                                                    class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition text-sm"
                                                    onclick="return confirm('Are you sure you want to permanently delete this staff account? This action cannot be undone.')">
                                                <i class="fa-solid fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Add Staff Modal -->
<div id="staffModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
        <div class="bg-gradient-to-r from-primary to-blue-600 text-white p-6 rounded-t-xl">
            <div class="flex justify-between items-center">
                <h3 class="text-2xl font-bold">
                    <i class="fa-solid fa-user-plus"></i> Add Staff Account
                </h3>
                <button onclick="closeStaffModal()" class="text-white hover:text-slate-200 text-2xl">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        </div>

        <form method="POST" action="" class="p-6 space-y-4">
            <input type="hidden" name="action" value="add_staff">

            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-user text-primary"></i> Username <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       name="username" 
                       required 
                       placeholder="e.g., staff1"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-id-card text-primary"></i> Full Name <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       name="name" 
                       required 
                       placeholder="e.g., John Doe"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-envelope text-primary"></i> Email <span class="text-red-500">*</span>
                </label>
                <input type="email" 
                       name="email" 
                       required 
                       placeholder="e.g., staff@example.com"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-lock text-primary"></i> Password <span class="text-red-500">*</span>
                </label>
                <input type="password" 
                       name="password" 
                       required 
                       minlength="6"
                       placeholder="Minimum 6 characters"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
            </div>

            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                <p class="text-sm text-slate-700">
                    <i class="fa-solid fa-info-circle text-primary"></i>
                    <strong>Note:</strong> Staff accounts can access the admin panel but cannot add other staff members.
                </p>
            </div>

            <div class="flex gap-4 pt-4 border-t border-slate-200">
                <button type="submit" 
                        class="flex-1 bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md hover:shadow-lg">
                    <i class="fa-solid fa-save"></i> Create Staff Account
                </button>
                <button type="button" 
                        onclick="closeStaffModal()" 
                        class="px-6 py-3 border border-slate-300 rounded-lg hover:bg-slate-50 transition font-semibold">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddStaffModal() {
    document.getElementById('staffModal').classList.remove('hidden');
}

function closeStaffModal() {
    document.getElementById('staffModal').classList.add('hidden');
}

// Toggle password visibility
function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>

<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
