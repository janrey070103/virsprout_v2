<?php
// Forgot Password - Step 3: Reset Password
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';

session_start();

// Check if user has verified OTP
if (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_otp_verified'])) {
    header('Location: forgot_password.php');
    exit();
}

$user_id = $_SESSION['reset_user_id'];
$email = $_SESSION['reset_email'];
$name = $_SESSION['reset_name'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($new_password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        try {
            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            // Clear reset session variables
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_name']);
            unset($_SESSION['reset_otp_verified']);
            
            // Set success message for login page
            $_SESSION['login_success'] = 'Password reset successfully! You can now login with your new password.';
            
            // Redirect to login
            header('Location: login.php');
            exit();
            
        } catch (PDOException $e) {
            error_log("Password reset error: " . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
    }
}

include '../../templates/header.php';
?>

<div class="min-h-screen bg-background flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full">
        <!-- Logo and Title -->
        <div class="text-center mb-8">
            <div class="flex items-center justify-center gap-2 mb-4">
                <i class="fa-solid fa-lock-open text-success text-5xl"></i>
            </div>
            <h2 class="text-2xl font-semibold text-slate-800">Reset Password</h2>
            <p class="text-slate-600 mt-2">
                Create a new password for<br>
                <span class="font-semibold text-primary"><?php echo htmlspecialchars($email); ?></span>
            </p>
        </div>

        <!-- Form -->
        <div class="bg-white shadow-lg rounded-lg p-8">
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-key text-success"></i> New Password
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="new_password" 
                               id="reset_new_password"
                               placeholder="Enter new password" 
                               required
                               minlength="8"
                               class="w-full px-4 py-3 pr-12 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success focus:border-transparent">
                        <button type="button" 
                                onclick="togglePasswordVisibility('reset_new_password', 'toggleNewPasswordIcon')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                            <i class="fa-solid fa-eye" id="toggleNewPasswordIcon"></i>
                        </button>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        <i class="fa-solid fa-info-circle"></i> Minimum 8 characters
                    </p>
                </div>

                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-check-double text-success"></i> Confirm New Password
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="confirm_password" 
                               id="reset_confirm_password"
                               placeholder="Confirm new password" 
                               required
                               minlength="8"
                               class="w-full px-4 py-3 pr-12 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success focus:border-transparent">
                        <button type="button" 
                                onclick="togglePasswordVisibility('reset_confirm_password', 'toggleConfirmPasswordIcon')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                            <i class="fa-solid fa-eye" id="toggleConfirmPasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" 
                        class="w-full bg-success text-white py-3 rounded-lg hover:bg-green-700 transition font-semibold shadow-md mt-6">
                    <i class="fa-solid fa-check-circle"></i> Reset Password
                </button>
            </form>
        </div>

        <!-- Security Notice -->
        <div class="mt-6 bg-green-50 border border-green-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-shield-halved text-success text-xl mt-0.5"></i>
                <div class="text-sm text-slate-700">
                    <p class="font-semibold mb-1">Password Requirements:</p>
                    <ul class="list-disc list-inside space-y-1 text-xs text-slate-600">
                        <li>At least 8 characters long</li>
                        <li>Use a strong, unique password</li>
                        <li>Don't reuse old passwords</li>
                        <li>Keep your password secure and private</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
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

<?php include '../../templates/footer.php'; ?>
