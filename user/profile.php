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
        "SELECT id, name, email, province, city, barangay, address_detail, profile_img, created_at 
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
                        <!-- Full Name -->
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-user text-primary"></i> Full Name
                            </label>
                            <input type="text" 
                                   name="name" 
                                   value="<?php echo htmlspecialchars($user['name']); ?>" 
                                   required
                                   class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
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
</script>

<?php include '../templates/footer_user.php'; ?>
