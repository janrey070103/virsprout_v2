<?php
// User Profile
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';
require_once '../includes/user_auth.php'; // Secure authentication check - blocks admins

$user_id = $_SESSION['user_id'];
$success = $_SESSION['profile_success'] ?? '';
$error = $_SESSION['profile_error'] ?? '';
unset($_SESSION['profile_success'], $_SESSION['profile_error']);

// Fetch user data
try {
    $stmt = $pdo->prepare(
        "SELECT id, name, first_name, last_name, email, phone, facebook_link, province, city, barangay, address_detail, profile_img, created_at 
         FROM users WHERE id = ?"
    );
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: auth/login.php');
        exit();
    }
} catch (PDOException $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    $error = 'Failed to load profile data.';
}

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-800 mb-2">
            <i class="fa-solid fa-user-circle text-primary"></i> My Profile
        </h1>
        <p class="text-slate-600">Manage your personal information and settings</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-2 animate-fade-in">
            <i class="fa-solid fa-circle-check"></i>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-2 animate-fade-in">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profile Preview Card -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-md p-6 sticky top-4">
                <div class="text-center">
                    <div class="relative inline-block mb-4">
                        <div class="w-32 h-32 mx-auto rounded-full overflow-hidden border-4 border-primary shadow-lg">
                            <?php if ($user['profile_img'] && file_exists(__DIR__ . '/../uploads/profiles/' . $user['profile_img'])): ?>
                                <img src="<?php echo SITE_URL; ?>/uploads/profiles/<?php echo htmlspecialchars($user['profile_img']); ?>" 
                                     alt="Profile" 
                                     class="w-full h-full object-cover"
                                     id="preview-image">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-primary to-blue-600 flex items-center justify-center">
                                    <span class="text-white text-4xl font-bold"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="absolute bottom-0 right-0 w-10 h-10 bg-success rounded-full border-4 border-white flex items-center justify-center">
                            <i class="fa-solid fa-check text-white text-sm"></i>
                        </div>
                    </div>
                    
                    <h2 class="text-xl font-bold text-slate-800 mb-1"><?php echo htmlspecialchars($user['name']); ?></h2>
                    <p class="text-slate-600 text-sm mb-4"><?php echo htmlspecialchars($user['email']); ?></p>
                    
                    <div class="bg-blue-50 rounded-lg p-4 mb-4">
                        <div class="flex items-center justify-between text-sm mb-2">
                            <span class="text-slate-600">Member Since</span>
                            <span class="font-semibold text-slate-800"><?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-600">Account Status</span>
                            <span class="text-success font-semibold">Active</span>
                        </div>
                    </div>
                    
                    <div class="text-left space-y-2 text-sm">
                        <div class="flex items-start gap-2 text-slate-600">
                            <i class="fa-solid fa-location-dot text-accent mt-1"></i>
                            <div>
                                <?php if ($user['province']): ?>
                                    <p class="font-medium text-slate-800"><?php echo htmlspecialchars($user['province']); ?></p>
                                    <p><?php echo htmlspecialchars($user['city'] ?? ''); ?>, <?php echo htmlspecialchars($user['barangay'] ?? ''); ?></p>
                                <?php else: ?>
                                    <p class="text-slate-400">Address not set</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($user['phone']): ?>
                        <div class="flex items-center gap-2 text-slate-600">
                            <i class="fa-solid fa-phone text-primary mt-1"></i>
                            <a href="tel:<?php echo htmlspecialchars($user['phone']); ?>" class="text-primary hover:underline font-medium">
                                <?php echo htmlspecialchars($user['phone']); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($user['facebook_link']): ?>
                        <div class="flex items-center gap-2 text-slate-600">
                            <i class="fa-brands fa-facebook text-blue-600 mt-1"></i>
                            <a href="<?php echo htmlspecialchars($user['facebook_link']); ?>" target="_blank" class="text-blue-600 hover:underline font-medium">
                                View Facebook Profile
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Edit Form -->
        <div class="lg:col-span-2">
            <form method="POST" action="modules/update_profile.php" enctype="multipart/form-data" class="bg-white rounded-xl shadow-md p-8">
                <h3 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-primary"></i>
                    Edit Profile Information
                </h3>
                
                <!-- Personal Information Section -->
                <div class="mb-8">
                    <h4 class="text-lg font-semibold text-slate-700 mb-4 pb-2 border-b border-slate-200">
                        Personal Information
                    </h4>
                    
                    <div class="space-y-4">
                        <!-- Name Fields - Side by Side -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-slate-700 font-semibold mb-2">
                                    <i class="fa-solid fa-user text-primary"></i> First Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       name="first_name" 
                                       value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" 
                                       required
                                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                            </div>
                            <div>
                                <label class="block text-slate-700 font-semibold mb-2">
                                    <i class="fa-solid fa-user text-primary"></i> Last Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       name="last_name" 
                                       value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" 
                                       required
                                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                            </div>
                        </div>

                        <!-- Email (Read-only) -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-envelope text-primary"></i> Email Address
                            </label>
                            <div class="relative">
                                <input type="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" 
                                       readonly
                                       class="w-full px-4 py-3 bg-slate-100 border border-slate-300 rounded-lg text-slate-600 cursor-not-allowed">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">
                                    <i class="fa-solid fa-lock"></i> Read-only
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Email cannot be changed for security reasons</p>
                        </div>

                        <!-- Contact Information - Optional Fields -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-slate-700 font-semibold mb-2">
                                    <i class="fa-solid fa-phone text-primary"></i> Phone Number
                                    <span class="text-slate-400 text-xs">(Optional)</span>
                                </label>
                                <input type="tel" 
                                       name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                       placeholder="e.g., 09123456789" 
                                       maxlength="20"
                                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                            </div>
                            <div>
                                <label class="block text-slate-700 font-semibold mb-2">
                                    <i class="fa-brands fa-facebook text-primary"></i> Facebook Link
                                    <span class="text-slate-400 text-xs">(Optional)</span>
                                </label>
                                <input type="url" 
                                       name="facebook_link" 
                                       value="<?php echo htmlspecialchars($user['facebook_link'] ?? ''); ?>" 
                                       placeholder="https://facebook.com/yourprofile" 
                                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Change Password Section -->
                <div class="mb-8">
                    <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-200">
                        <h4 class="text-lg font-semibold text-slate-700">
                            Change Password
                        </h4>
                        <button type="button" 
                                id="togglePasswordSection"
                                onclick="togglePasswordFields()"
                                class="text-primary hover:text-blue-600 transition font-semibold text-sm flex items-center gap-2">
                            <i class="fa-solid fa-edit"></i> <span id="togglePasswordText">Update Password</span>
                        </button>
                    </div>
                    
                    <div id="passwordFields" class="hidden space-y-4">
                        <!-- Current Password -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-lock text-primary"></i> Current Password
                            </label>
                            <div class="relative">
                                <input type="password" 
                                       name="current_password" 
                                       id="current_password"
                                       class="w-full px-4 py-3 pr-10 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                                <button type="button" 
                                        onclick="togglePasswordVisibility('current_password', 'toggleCurrentIcon')"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <i class="fa-solid fa-eye" id="toggleCurrentIcon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- New Password -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-key text-success"></i> New Password
                            </label>
                            <div class="relative">
                                <input type="password" 
                                       name="new_password" 
                                       id="new_password"
                                       minlength="8"
                                       class="w-full px-4 py-3 pr-10 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                                <button type="button" 
                                        onclick="togglePasswordVisibility('new_password', 'toggleNewIcon')"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <i class="fa-solid fa-eye" id="toggleNewIcon"></i>
                                </button>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                <i class="fa-solid fa-info-circle"></i> Minimum 8 characters
                            </p>
                        </div>

                        <!-- Confirm New Password -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-check-double text-success"></i> Confirm New Password
                            </label>
                            <div class="relative">
                                <input type="password" 
                                       name="confirm_password" 
                                       id="confirm_password"
                                       minlength="8"
                                       class="w-full px-4 py-3 pr-10 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                                <button type="button" 
                                        onclick="togglePasswordVisibility('confirm_password', 'toggleConfirmIcon')"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <i class="fa-solid fa-eye" id="toggleConfirmIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm text-slate-700">
                            <i class="fa-solid fa-shield-halved text-primary"></i> 
                            Leave password fields empty if you don't want to change your password
                        </div>
                    </div>
                </div>

                <!-- Address Section -->
                <div class="mb-8">
                    <h4 class="text-lg font-semibold text-slate-700 mb-4 pb-2 border-b border-slate-200">
                        Address Information
                    </h4>
                    
                    <div class="space-y-4">
                        <!-- Province (Read-only) -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-map text-accent"></i> Province
                            </label>
                            <input type="text" 
                                   value="<?php echo htmlspecialchars($user['province'] ?? 'Not set'); ?>" 
                                   readonly
                                   class="w-full px-4 py-3 bg-slate-100 border border-slate-300 rounded-lg text-slate-600 cursor-not-allowed">
                        </div>

                        <!-- City (Read-only) -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-building text-accent"></i> City/Municipality
                            </label>
                            <input type="text" 
                                   value="<?php echo htmlspecialchars($user['city'] ?? 'Not set'); ?>" 
                                   readonly
                                   class="w-full px-4 py-3 bg-slate-100 border border-slate-300 rounded-lg text-slate-600 cursor-not-allowed">
                        </div>

                        <!-- Barangay (Read-only) -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-location-dot text-accent"></i> Barangay
                            </label>
                            <input type="text" 
                                   value="<?php echo htmlspecialchars($user['barangay'] ?? 'Not set'); ?>" 
                                   readonly
                                   class="w-full px-4 py-3 bg-slate-100 border border-slate-300 rounded-lg text-slate-600 cursor-not-allowed">
                        </div>

                        <!-- Detailed Address (Editable) -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-home text-accent"></i> Street / Building / Unit
                            </label>
                            <input type="text" 
                                   name="address_detail" 
                                   value="<?php echo htmlspecialchars($user['address_detail'] ?? ''); ?>" 
                                   placeholder="Block, Lot, Street, Building, Unit No."
                                   class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                            <p class="text-xs text-slate-500 mt-1">You can update your detailed address</p>
                        </div>
                    </div>
                </div>

                <!-- Profile Photo Section -->
                <div class="mb-8">
                    <h4 class="text-lg font-semibold text-slate-700 mb-4 pb-2 border-b border-slate-200">
                        Profile Photo
                    </h4>
                    
                    <div>
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-image text-success"></i> Upload New Photo
                        </label>
                        <div class="flex items-center gap-4">
                            <input type="file" 
                                   name="profile_img" 
                                   accept="image/*"
                                   id="profile-upload"
                                   class="flex-1 px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                        </div>
                        <p class="text-xs text-slate-500 mt-2">
                            <i class="fa-solid fa-info-circle"></i> Accepted formats: JPG, PNG, GIF (Max 5MB)
                        </p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-4 pt-6 border-t border-slate-200">
                    <button type="submit" 
                            class="flex-1 bg-success text-white px-6 py-3 rounded-lg hover:bg-green-700 transition font-semibold shadow-md hover:shadow-lg hover:scale-105">
                        <i class="fa-solid fa-save"></i> Save Changes
                    </button>
                    <a href="home.php" 
                       class="px-6 py-3 bg-slate-200 text-slate-700 rounded-lg hover:bg-slate-300 transition font-semibold text-center">
                        <i class="fa-solid fa-xmark"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Image preview
document.getElementById('profile-upload').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('preview-image');
            if (previewImg) {
                previewImg.src = e.target.result;
            }
        };
        reader.readAsDataURL(file);
    }
});

// Toggle password fields visibility
function togglePasswordFields() {
    const passwordFields = document.getElementById('passwordFields');
    const toggleText = document.getElementById('togglePasswordText');
    
    if (passwordFields.classList.contains('hidden')) {
        passwordFields.classList.remove('hidden');
        toggleText.textContent = 'Cancel';
    } else {
        passwordFields.classList.add('hidden');
        toggleText.textContent = 'Update Password';
        // Clear password fields
        document.getElementById('current_password').value = '';
        document.getElementById('new_password').value = '';
        document.getElementById('confirm_password').value = '';
    }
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

<?php include '../templates/footer_user.php'; ?>
