<?php
// User Documents
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php'; // Secure authentication check - blocks admins

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-slate-800 mb-6">
        <i class="fa-solid fa-file-lines text-primary"></i> My Documents
    </h1>
    <div class="bg-white rounded-lg shadow-md p-6">
        <p class="text-slate-600">Documents content coming soon...</p>
    </div>
</div>

<?php include '../templates/footer_user.php'; ?>
