<?php
// User Login
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';

session_start();

// Redirect if already logged in as user
if (isset($_SESSION['user_id'])) {
    header('Location: ../home.php');
    exit();
}

// If admin is logged in, redirect to admin panel
if (isset($_SESSION['admin_id'])) {
    header('Location: ../../admin/index.php');
    exit();
}

$error = '';
$success = $_SESSION['login_success'] ?? '';
unset($_SESSION['login_success']);

// Check for invalid session
if (isset($_GET['session_invalid'])) {
    $error = 'Your session was invalid or incomplete. Please log in again.';
}

// Check for OAuth error from callback
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        try {
            // Query users table (admins are in separate admin_users table)
            $stmt = $pdo->prepare(
                "SELECT id, name, first_name, last_name, email, password, email_verified, archived 
                 FROM users WHERE email = ?"
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $error = 'Invalid email or password.';
            } elseif ($user['archived'] == 1) {
                $error = 'This account has been deactivated. Please contact support.';
            } elseif (!password_verify($password, $user['password'])) {
                $error = 'Invalid email or password.';
            } elseif ($user['email_verified'] == 0) {
                // Email not verified - generate new OTP and redirect
                $otp = generateOTP(6);
                $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                
                // Insert new OTP
                $stmt = $pdo->prepare(
                    "INSERT INTO otp_codes (user_id, code, expires_at, used) 
                     VALUES (?, ?, ?, 0)"
                );
                $stmt->execute([$user['id'], $otp, $otp_expiry]);
                
                // Send OTP email
                require_once '../../includes/gmail_client.php';
                sendOTPEmail($user['email'], $user['name'], $otp);
                
                // Store verification session and redirect
                $_SESSION['verify_user_id'] = $user['id'];
                $_SESSION['verify_email'] = $user['email'];
                $_SESSION['verify_name'] = $user['name'];
                $_SESSION['verify_first_name'] = $user['first_name'] ?? '';
                $_SESSION['verify_last_name'] = $user['last_name'] ?? '';
                
                $error = 'Please verify your email first. We\'ve sent you a new verification code.';
                
                // Redirect after 2 seconds
                header('Refresh: 2; URL=verify_otp.php');
            } else {
                // Successful login - user is verified
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_first_name'] = $user['first_name'] ?? '';
                $_SESSION['user_last_name'] = $user['last_name'] ?? '';
                
                // Set remember me cookie (30 days)
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
                    // TODO: Store token in database for validation
                }
                
                // Redirect to user home
                header('Location: ../home.php');
                exit();
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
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
            <div class="flex items-center justify-center gap-3 mb-4">
                <img src="<?php echo SITE_URL; ?>/assets/img/logo.png?v=<?php echo time(); ?>" alt="<?php echo SITE_NAME; ?> Logo" class="h-20 w-20 object-contain">
                <h1 class="text-3xl font-bold text-primary"><?php echo SITE_NAME; ?></h1>
            </div>
            <h2 class="text-2xl font-semibold text-slate-800">Welcome Back</h2>
            <p class="text-slate-600 mt-2">Sign in to continue making a difference</p>
        </div>

        <!-- Login Form -->
        <div class="bg-white shadow-lg rounded-lg p-8">
            <?php if ($error): ?>
                <?php if (strpos($error, 'verify your email') !== false): ?>
                    <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded-lg mb-4">
                        <div class="flex items-start gap-2">
                            <i class="fa-solid fa-envelope-circle-check text-xl mt-0.5"></i>
                            <div>
                                <p class="font-semibold mb-1">Email Verification Required</p>
                                <p class="text-sm"><?php echo $error; ?></p>
                                <p class="text-xs mt-2">
                                    <i class="fa-solid fa-spinner fa-spin"></i> Redirecting to verification page...
                                </p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                        <div><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                    <i class="fa-solid fa-circle-check mt-0.5"></i>
                    <span><?php echo $success; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-envelope text-primary"></i> Email Address
                    </label>
                    <input type="email" 
                           name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           placeholder="Enter your email" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>

                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-lock text-primary"></i> Password
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="password" 
                               id="login_password"
                               placeholder="Enter your password" 
                               required
                               class="w-full px-4 py-3 pr-12 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                        <button type="button" 
                                onclick="togglePasswordVisibility('login_password', 'togglePasswordIcon')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                            <i class="fa-solid fa-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center">
                        <input type="checkbox" 
                               name="remember" 
                               class="w-4 h-4 text-primary border-slate-300 rounded focus:ring-primary">
                        <span class="ml-2 text-sm text-slate-600">Remember me</span>
                    </label>
                    <a href="forgot_password.php" class="text-sm text-primary hover:underline">Forgot password?</a>
                </div>

                <button type="submit" 
                        class="w-full bg-primary text-white py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md">
                    <i class="fa-solid fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-slate-600">
                    Don't have an account? 
                    <a href="signup.php" class="text-success font-semibold hover:underline">Sign Up</a>
                </p>
            </div>

            <!-- Social Login -->
            <div class="mt-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-slate-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-slate-500">Or continue with</span>
                    </div>
                </div>

                <div class="mt-4">
                    <?php
                    // Check if accessing via IP address (Google OAuth doesn't support IPs)
                    $is_ip_access = preg_match('/^\d+\.\d+\.\d+\.\d+$/', $_SERVER['HTTP_HOST']);
                    
                    if (!$is_ip_access):
                    // Generate Google OAuth URL
                    $google_auth_params = [
                        'client_id' => GOOGLE_CLIENT_ID,
                        'redirect_uri' => GOOGLE_REDIRECT_URI,
                        'response_type' => 'code',
                        'scope' => 'email profile',
                        'access_type' => 'online',
                        'prompt' => 'select_account'
                    ];
                    $google_auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($google_auth_params);
                    ?>
                    <a href="<?php echo htmlspecialchars($google_auth_url); ?>" 
                       class="flex items-center justify-center gap-2 px-4 py-3 border-2 border-slate-300 rounded-lg hover:bg-slate-50 hover:border-primary transition shadow-sm">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M19.6 10.227c0-.709-.064-1.39-.182-2.045H10v3.868h5.382a4.6 4.6 0 01-1.996 3.018v2.51h3.232c1.891-1.742 2.982-4.305 2.982-7.35z" fill="#4285F4"/>
                            <path d="M10 20c2.7 0 4.964-.895 6.618-2.423l-3.232-2.509c-.895.6-2.04.955-3.386.955-2.605 0-4.81-1.76-5.595-4.123H1.064v2.59A9.996 9.996 0 0010 20z" fill="#34A853"/>
                            <path d="M4.405 11.9c-.2-.6-.314-1.24-.314-1.9 0-.66.114-1.3.314-1.9V5.51H1.064A9.996 9.996 0 000 10c0 1.614.386 3.14 1.064 4.49l3.34-2.59z" fill="#FBBC05"/>
                            <path d="M10 3.977c1.468 0 2.786.505 3.823 1.496l2.868-2.868C14.959.99 12.695 0 10 0 6.09 0 2.71 2.24 1.064 5.51l3.34 2.59C5.19 5.736 7.395 3.977 10 3.977z" fill="#EA4335"/>
                        </svg>
                        <span class="text-sm font-semibold text-slate-700">Continue with Google</span>
                    </a>
                    <p class="text-xs text-center text-slate-500 mt-3">
                        <i class="fa-solid fa-shield-halved text-success"></i> 
                        Secure authentication with your Google account
                    </p>
                    <?php else: ?>
                    <!-- Show info message when accessed via IP -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-start gap-2 text-sm text-blue-800">
                            <i class="fa-solid fa-info-circle mt-0.5"></i>
                            <div>
                                <p class="font-semibold mb-1">Google Login Unavailable</p>
                                <p class="text-xs">Google OAuth requires a domain name. Please use email/password login or access via <strong>localhost</strong> for Google login.</p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Back to Home -->
        <div class="mt-6 text-center">
            <a href="<?php echo SITE_URL; ?>/landing/index.php" class="text-slate-600 hover:text-slate-800 text-sm">
                <i class="fa-solid fa-arrow-left"></i> Back to Home
            </a>
        </div>
        
        <!-- Admin Login Link -->
        <div class="mt-3 text-center">
            <a href="<?php echo SITE_URL; ?>/admin/auth/login.php" class="text-slate-500 hover:text-primary text-xs">
                <i class="fa-solid fa-user-shield"></i> Login as Admin
            </a>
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
