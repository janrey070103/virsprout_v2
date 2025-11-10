<?php
// Root index - Smart redirect based on authentication
session_start();

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    // Regular user - redirect to user home
    header('Location: user/home.php');
} elseif (isset($_SESSION['admin_id'])) {
    // Admin - redirect to admin panel
    header('Location: admin/index.php');
} else {
    // Not logged in - redirect to landing page
    header('Location: landing/index.php');
}
exit();
?>
