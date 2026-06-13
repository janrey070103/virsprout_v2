<?php
// User OTP Verification
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';
require_once '../../includes/gmail_client.php';
require_once '../../includes/admin_notifications.php';

session_start();

// Check if user is in verification process
if (!isset($_SESSION['verify_user_id'])) {
    header('Location: signup.php');
    exit();
}

$user_id = $_SESSION['verify_user_id'];
$email = $_SESSION['verify_email'];
$name = $_SESSION['verify_name'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $otp_input = sanitizeInput($_POST['otp'] ?? '');
    
    if (empty($otp_input)) {
        $error = 'Please enter the OTP code.';
    } elseif (!preg_match('/^\d{6}$/', $otp_input)) {
        $error = 'OTP must be exactly 6 digits.';
    } else {
        try {
            // Get the latest unused OTP for this user
            $stmt = $pdo->prepare(
                "SELECT id, code, expires_at FROM otp_codes 
                 WHERE user_id = ? AND used = 0 
                 ORDER BY id DESC LIMIT 1"
            );
            $stmt->execute([$user_id]);
            $otp_record = $stmt->fetch();
            
            if (!$otp_record) {
                $error = 'No valid OTP found. Please request a new one.';
            } elseif (strtotime($otp_record['expires_at']) < time()) {
                $error = 'OTP has expired. Please request a new one.';
            } elseif ($otp_record['code'] !== $otp_input) {
                $error = 'Invalid OTP code. Please try again.';
            } else {
                // OTP is valid - verify user
                $pdo->beginTransaction();
                
                // Mark user as verified
                $stmt = $pdo->prepare("UPDATE users SET email_verified = 1 WHERE id = ?");
                $stmt->execute([$user_id]);
                
                // Mark OTP as used
                $stmt = $pdo->prepare("UPDATE otp_codes SET used = 1 WHERE id = ?");
                $stmt->execute([$otp_record['id']]);
                
                $pdo->commit();
                
                // Notify admins about new user signup
                notifyAdmins(
                    $pdo,
                    "New user signed up: {$name} ({$email})",
                    'signup',
                    $user_id
                );
                
                // Log in the user
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_name'] = $name;
                
                // Use stored first/last name from signup (or parse if not available for backward compatibility)
                $_SESSION['user_first_name'] = $_SESSION['verify_first_name'] ?? '';
                $_SESSION['user_last_name'] = $_SESSION['verify_last_name'] ?? '';
                
                // Fallback: Parse full name if first/last not stored (backward compatibility)
                if (empty($_SESSION['user_first_name'])) {
                    $name_parts = explode(' ', trim($name), 2);
                    $_SESSION['user_first_name'] = $name_parts[0] ?? '';
                    $_SESSION['user_last_name'] = $name_parts[1] ?? '';
                }
                
                $_SESSION['user_role'] = 'user';
                
                // Clear verification session variables
                unset($_SESSION['verify_user_id']);
                unset($_SESSION['verify_email']);
                unset($_SESSION['verify_name']);
                unset($_SESSION['verify_first_name']);
                unset($_SESSION['verify_last_name']);
                
                // Redirect to user home
                header('Location: ../home.php');
                exit();
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("OTP verification error: " . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
    }
}

// Handle resend OTP
if (isset($_POST['resend_otp'])) {
    try {
        // Generate new OTP
        $new_otp = generateOTP(6);
        $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        // Insert new OTP
        $stmt = $pdo->prepare(
            "INSERT INTO otp_codes (user_id, code, expires_at, used) 
             VALUES (?, ?, ?, 0)"
        );
        $stmt->execute([$user_id, $new_otp, $otp_expiry]);
        
        // Send new OTP email
        if (sendOTPEmail($email, $name, $new_otp)) {
            $success = 'A new OTP has been sent to your email.';
        } else {
            $error = 'Failed to send OTP. Please try again.';
        }
    } catch (PDOException $e) {
        error_log("Resend OTP error: " . $e->getMessage());
        $error = 'An error occurred. Please try again.';
    }
}

include '../../templates/header.php';
?>

<div class="min-h-screen bg-background flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full">
        <!-- Logo and Title -->
        <div class="text-center mb-8">
            <div class="flex items-center justify-center gap-2 mb-4">
                <i class="fa-solid fa-envelope-circle-check text-success text-5xl"></i>
            </div>
            <h2 class="text-2xl font-semibold text-slate-800">Verify Your Email</h2>
            <p class="text-slate-600 mt-2">
                We've sent a 6-digit code to<br>
                <span class="font-semibold text-primary"><?php echo htmlspecialchars($email); ?></span>
            </p>
        </div>

        <!-- OTP Form -->
        <div class="bg-white shadow-lg rounded-lg p-8">
            <?php 
            // Development Mode: Show actual OTP
            if (SMTP_USER === 'your-email@gmail.com' || SMTP_PASS === 'your-app-password') {
                // Get the latest OTP for this user
                $stmt = $pdo->prepare(
                    "SELECT code FROM otp_codes 
                     WHERE user_id = ? AND used = 0 
                     ORDER BY id DESC LIMIT 1"
                );
                $stmt->execute([$user_id]);
                $dev_otp = $stmt->fetch();
                
                if ($dev_otp) {
                    echo '
                    <div class="bg-gradient-to-r from-yellow-50 to-orange-50 border-2 border-yellow-400 px-6 py-4 rounded-lg mb-4">
                        <div class="flex items-start gap-3">
                            <i class="fa-solid fa-code text-yellow-600 text-2xl mt-1"></i>
                            <div class="flex-1">
                                <p class="font-bold text-yellow-800 mb-2">
                                    <i class="fa-solid fa-triangle-exclamation"></i> DEVELOPMENT MODE
                                </p>
                                <p class="text-sm text-yellow-700 mb-3">Email sending is disabled in development mode.</p>
                                <div class="bg-white border-2 border-yellow-400 rounded-lg p-4 text-center">
                                    <p class="text-xs text-slate-600 mb-1">Your OTP Code</p>
                                    <p class="text-4xl font-bold text-primary tracking-widest font-mono">' . htmlspecialchars($dev_otp['code']) . '</p>
                                </div>
                                <p class="text-xs text-yellow-600 mt-2">
                                    <i class="fa-solid fa-info-circle"></i> Configure SMTP settings in <code class="bg-yellow-100 px-1 rounded">includes/config.php</code>
                                </p>
                            </div>
                        </div>
                    </div>
                    ';
                }
            }
            ?>
            
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span><?php echo $error; ?></span>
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
                    <label class="block text-slate-700 font-medium mb-2 text-center">
                        Enter 6-Digit OTP Code
                    </label>
                    <input type="text" 
                           name="otp" 
                           maxlength="6"
                           pattern="[0-9]{6}"
                           placeholder="000000" 
                           required
                           autocomplete="off"
                           class="w-full px-4 py-4 border-2 border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent text-center text-2xl font-mono tracking-widest">
                    <p class="text-xs text-slate-500 mt-2 text-center">
                        <i class="fa-solid fa-clock"></i> Code expires in 10 minutes
                    </p>
                </div>

                <button type="submit" 
                        class="w-full bg-success text-white py-3 rounded-lg hover:bg-green-700 transition font-semibold shadow-md">
                    <i class="fa-solid fa-check-circle"></i> Verify Email
                </button>
            </form>

            <!-- Resend OTP -->
            <div class="mt-6 text-center">
                <p class="text-slate-600 mb-3">Didn't receive the code?</p>
                <form method="POST" action="">
                    <button type="submit" 
                            name="resend_otp"
                            class="text-primary font-semibold hover:underline">
                        <i class="fa-solid fa-rotate"></i> Resend OTP
                    </button>
                </form>
            </div>

            <!-- Back to Signup -->
            <div class="mt-4 text-center">
                <a href="signup.php" class="text-sm text-slate-500 hover:text-slate-700">
                    <i class="fa-solid fa-arrow-left"></i> Back to Sign Up
                </a>
            </div>
        </div>

        <!-- Security Notice -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-shield-halved text-primary text-xl mt-0.5"></i>
                <div class="text-sm text-slate-700">
                    <p class="font-semibold mb-1">Security Tips:</p>
                    <ul class="list-disc list-inside space-y-1 text-xs text-slate-600">
                        <li>Never share your OTP code with anyone</li>
                        <li>Our team will never ask for your OTP</li>
                        <li>Check your spam folder if you don't see the email</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>
