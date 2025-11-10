<?php
// Development OTP Viewer - REMOVE IN PRODUCTION
require_once '../../includes/config.php';
require_once '../../includes/db.php';

// Only work in development mode
if (SMTP_USER !== 'your-email@gmail.com' && SMTP_PASS !== 'your-app-password') {
    die('This page is only available in development mode.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get recent OTPs
$stmt = $pdo->prepare(
    "SELECT o.code, o.expires_at, o.used, o.created_at, u.email, u.name 
     FROM otp_codes o 
     JOIN users u ON o.user_id = u.id 
     ORDER BY o.created_at DESC 
     LIMIT 10"
);
$stmt->execute();
$otps = $stmt->fetchAll();

include '../../templates/header.php';
?>

<div class="min-h-screen bg-background py-12 px-4">
    <div class="container mx-auto max-w-4xl">
        <div class="bg-gradient-to-r from-yellow-400 to-orange-400 text-white p-6 rounded-t-lg">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-code text-4xl"></i>
                <div>
                    <h1 class="text-3xl font-bold">Development OTP Viewer</h1>
                    <p class="text-yellow-100">⚠️ This page should be removed in production</p>
                </div>
            </div>
        </div>

        <div class="bg-white shadow-lg rounded-b-lg p-6">
            <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <p class="text-sm text-slate-700">
                    <i class="fa-solid fa-info-circle text-primary"></i>
                    <strong>Quick Access:</strong> Recent OTPs are displayed below. Copy and paste into the verification form.
                </p>
            </div>

            <?php if (empty($otps)): ?>
                <div class="text-center py-12 text-slate-500">
                    <i class="fa-solid fa-inbox text-6xl mb-4"></i>
                    <p>No OTPs generated yet. Sign up to create one.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($otps as $otp): ?>
                        <?php 
                        $isExpired = strtotime($otp['expires_at']) < time();
                        $isUsed = $otp['used'] == 1;
                        $statusColor = $isUsed ? 'gray' : ($isExpired ? 'red' : 'green');
                        $statusText = $isUsed ? 'Used' : ($isExpired ? 'Expired' : 'Valid');
                        ?>
                        <div class="border-2 border-slate-200 rounded-lg p-4 hover:border-primary transition">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <span class="text-3xl font-bold font-mono text-primary tracking-wider">
                                            <?php echo htmlspecialchars($otp['code']); ?>
                                        </span>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-<?php echo $statusColor; ?>-100 text-<?php echo $statusColor; ?>-700">
                                            <?php echo $statusText; ?>
                                        </span>
                                    </div>
                                    <div class="text-sm text-slate-600 space-y-1">
                                        <p>
                                            <i class="fa-solid fa-user text-primary"></i>
                                            <strong><?php echo htmlspecialchars($otp['name']); ?></strong> 
                                            (<?php echo htmlspecialchars($otp['email']); ?>)
                                        </p>
                                        <p>
                                            <i class="fa-solid fa-clock text-accent"></i>
                                            Created: <?php echo date('M d, Y h:i A', strtotime($otp['created_at'])); ?>
                                        </p>
                                        <p>
                                            <i class="fa-solid fa-hourglass-end text-slate-400"></i>
                                            Expires: <?php echo date('M d, Y h:i A', strtotime($otp['expires_at'])); ?>
                                        </p>
                                    </div>
                                </div>
                                <button onclick="copyOTP('<?php echo htmlspecialchars($otp['code']); ?>')" 
                                        class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-blue-700 transition">
                                    <i class="fa-solid fa-copy"></i> Copy
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="mt-8 border-t pt-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <a href="signup.php" class="bg-success text-white px-6 py-3 rounded-lg hover:bg-green-700 transition text-center font-semibold">
                        <i class="fa-solid fa-user-plus"></i> Go to Signup
                    </a>
                    <a href="verify_otp.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition text-center font-semibold">
                        <i class="fa-solid fa-check-circle"></i> Go to Verification
                    </a>
                </div>
            </div>

            <div class="mt-6 bg-red-50 border border-red-200 rounded-lg p-4">
                <p class="text-sm text-red-700">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <strong>Security Warning:</strong> Delete this file (<code>dev_otp_viewer.php</code>) before deploying to production!
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function copyOTP(code) {
    navigator.clipboard.writeText(code).then(() => {
        // Show success message
        const toast = document.createElement('div');
        toast.className = 'fixed top-4 right-4 bg-success text-white px-6 py-3 rounded-lg shadow-lg z-50';
        toast.innerHTML = '<i class="fa-solid fa-check-circle"></i> OTP copied to clipboard!';
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }).catch(err => {
        alert('Failed to copy: ' + err);
    });
}
</script>

<?php include '../../templates/footer.php'; ?>
