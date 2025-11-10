<?php
// User Logout
require_once '../../includes/config.php';
require_once '../../includes/db.php';

session_start();

// Get user info before destroying session (for logging)
$user_id = $_SESSION['user_id'] ?? null;
$user_email = $_SESSION['user_email'] ?? 'Unknown';

// Log logout activity
if ($user_id) {
    try {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $pdo->prepare(
            "INSERT INTO audit_logs (user_id, user_type, action, details, ip_address, user_agent, created_at) 
             VALUES (?, 'user', 'Logout', ?, ?, ?, NOW())"
        );
        $stmt->execute([$user_id, "User logged out: $user_email", $ip_address, $user_agent]);
    } catch (PDOException $e) {
        error_log("Logout audit log error: " . $e->getMessage());
    }
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', false, true);
}

// Destroy the session
session_destroy();

// Prevent caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Redirect to login page
header('Location: login.php?logged_out=1');
exit();
?>
