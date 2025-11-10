<?php
// Admin Login
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';

session_start();

// Redirect if already logged in as admin
if (isset($_SESSION['admin_id'])) {
    header('Location: ../index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        try {
            // Query admin_users table only (users and admins are now separate)
            $stmt = $pdo->prepare(
                "SELECT id, username, email, password, name, archived 
                 FROM admin_users WHERE email = ?"
            );
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            
            if (!$admin) {
                $error = 'Invalid credentials or not an admin account.';
            } elseif ($admin['archived'] == 1) {
                $error = 'This account has been deactivated.';
            } elseif (!password_verify($password, $admin['password'])) {
                $error = 'Invalid credentials or not an admin account.';
            } else {
                // Successful admin login - set ADMIN session variables only
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_name'] = $admin['name'] ?? $admin['username'];
                $_SESSION['admin_username'] = $admin['username'];
                
                header('Location: ../index.php');
                exit();
            }
        } catch (PDOException $e) {
            error_log("Admin login error: " . $e->getMessage());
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
                <i class="fa-solid fa-user-shield text-primary text-4xl"></i>
                <h1 class="text-3xl font-bold text-primary"><?php echo SITE_NAME; ?></h1>
            </div>
            <h2 class="text-2xl font-semibold text-slate-800">Admin Login</h2>
            <p class="text-slate-600 mt-2">Access the admin dashboard</p>
        </div>

        <!-- Login Form -->
        <div class="bg-white shadow-lg rounded-lg p-8">
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-envelope text-primary"></i> Admin Email
                    </label>
                    <input type="email" 
                           name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           placeholder="Enter admin email" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>

                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-lock text-primary"></i> Password
                    </label>
                    <input type="password" 
                           name="password" 
                           placeholder="Enter password" 
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>

                <button type="submit" 
                        class="w-full bg-primary text-white py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md">
                    <i class="fa-solid fa-sign-in-alt"></i> Sign In as Admin
                </button>
            </form>

            <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <p class="text-sm text-slate-700">
                    <i class="fa-solid fa-info-circle text-primary"></i>
                    <strong>Note:</strong> This is for administrators only.
                </p>
            </div>
        </div>

        <!-- Back to Home -->
        <div class="mt-6 text-center">
            <a href="<?php echo SITE_URL; ?>/landing/index.php" class="text-slate-600 hover:text-slate-800 text-sm">
                <i class="fa-solid fa-arrow-left"></i> Back to Home
            </a>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>
