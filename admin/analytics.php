<?php
// Admin Analytics
require_once '../includes/config.php';
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    header('Location: auth/login.php');
    exit();
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-slate-800 mb-6">
        <i class="fa-solid fa-chart-line text-primary"></i> Analytics Dashboard
    </h1>
    <div class="bg-white rounded-lg shadow-md p-6">
        <p class="text-slate-600">Analytics content coming soon...</p>
    </div>
</div>

<?php include '../templates/footer_admin.php'; ?>
