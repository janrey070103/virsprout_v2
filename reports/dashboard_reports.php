<?php
// Dashboard Reports
require_once '../includes/config.php';
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../admin/auth/login.php');
    exit();
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-slate-800 mb-6">
        <i class="fa-solid fa-file-chart text-primary"></i> Dashboard Reports
    </h1>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-semibold text-slate-800 mb-4">
                <i class="fa-solid fa-hand-holding-dollar text-accent"></i> Donations Summary
            </h2>
            <p class="text-slate-600">Report data coming soon...</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-semibold text-slate-800 mb-4">
                <i class="fa-solid fa-users text-success"></i> Volunteer Statistics
            </h2>
            <p class="text-slate-600">Report data coming soon...</p>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-slate-800 mb-4">Export Options</h3>
        <div class="flex gap-4">
            <a href="export_csv.php?type=donations" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                <i class="fa-solid fa-file-csv"></i> Export CSV
            </a>
            <a href="export_pdf.php?type=donations" class="bg-accent text-white px-6 py-3 rounded-lg hover:bg-orange-600 transition">
                <i class="fa-solid fa-file-pdf"></i> Export PDF
            </a>
        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>
