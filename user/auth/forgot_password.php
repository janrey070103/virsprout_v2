<?php
// Forgot Password - Step 1: Email Verification
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';
require_once '../../includes/gmail_client.php';

session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        try {
            // Check if email exists and is verified
            $stmt = $pdo->prepare(
                "SELECT id, name, email, email_verified, archived 
                 FROM users WHERE email = ?"
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $error = 'No account found with this email address.';
            } elseif ($user['archived'] == 1) {
                $error = 'This account has been deactivated. Please contact support.';
            } elseif ($user['email_verified'] == 0) {
                $error = 'Your account is not verified. Please complete email verification first before resetting password.';
            } else {
                // Generate OTP
                $otp = generateOTP(6);
                $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                
                // Store OTP in database
                $stmt = $pdo->prepare(
                    "INSERT INTO otp_codes (user_id, code, expires_at, used) 
                     VALUES (?, ?, ?, 0)"
                );
                $stmt->execute([$user['id'], $otp, $otp_expiry]);
                
                // Send OTP email
                if (sendPasswordResetOTP($email, $user['name'], $otp)) {
                    // Store reset session
                    $_SESSION['reset_user_id'] = $user['id'];
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['reset_name'] = $user['name'];
                    
                    // Redirect to OTP verification
                    header('Location: verify_reset_otp.php');
                    exit();
                } else {
                    $error = 'Failed to send verification email. Please try again or contact support.';
                }
            }
        } catch (PDOException $e) {
            error_log("Forgot password error: " . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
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
                <i class="fa-solid fa-key text-primary text-5xl"></i>
            </div>
            <h2 class="text-2xl font-semibold text-slate-800">Forgot Password</h2>
            <p class="text-slate-600 mt-2">
                Enter your verified email address to receive a password reset code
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

            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                    <i class="fa-solid fa-circle-check mt-0.5"></i>
                    <span><?php echo $success; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-envelope text-primary"></i> Email Address
                    </label>
                    <input type="email" 
                           name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           placeholder="Enter your registered email" 
                           required
                           autocomplete="email"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    <p class="text-xs text-slate-500 mt-2">
                        <i class="fa-solid fa-info-circle"></i> This email must be verified in our system
                    </p>
                </div>

                <button type="submit" 
                        class="w-full bg-primary text-white py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md">
                    <i class="fa-solid fa-paper-plane"></i> Send Reset Code
                </button>
            </form>

            <!-- Back to Login -->
            <div class="mt-6 text-center">
                <a href="login.php" class="text-sm text-primary hover:underline">
                    <i class="fa-solid fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>

        <!-- Security Notice -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-shield-halved text-primary text-xl mt-0.5"></i>
                <div class="text-sm text-slate-700">
                    <p class="font-semibold mb-1">Security Requirements:</p>
                    <ul class="list-disc list-inside space-y-1 text-xs text-slate-600">
                        <li>Your email must be verified to reset password</li>
                        <li>OTP code is valid for 10 minutes only</li>
                        <li>Never share your OTP code with anyone</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>
