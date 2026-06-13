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

// Fetch summary data
try {
    // Total donations
    $stmt = $pdo->query("SELECT COUNT(*) as count, SUM(CASE WHEN donation_type='financial' THEN amount ELSE 0 END) as total_amount FROM donations WHERE archived = 0");
    $donations = $stmt->fetch();
    
    // Total volunteers
    $stmt = $pdo->query("SELECT COUNT(*) as count, SUM(CASE WHEN volunteer_type='organization' THEN COALESCE(num_members, 1) ELSE 1 END) as total_people FROM volunteers WHERE status = 'approved'");
    $volunteers = $stmt->fetch();
    
    // Total events
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM events WHERE archived = 0");
    $events = $stmt->fetch();
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE archived = 0 AND email_verified = 1");
    $users = $stmt->fetch();
} catch (PDOException $e) {
    $donations = ['count' => 0, 'total_amount' => 0];
    $volunteers = ['count' => 0, 'total_people' => 0];
    $events = ['count' => 0];
    $users = ['count' => 0];
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Print Header -->
<div class="print-only print-header">
    <div class="print-letterhead">
        <div class="letterhead-content">
            <div class="letterhead-logo">
                <div class="logo-circle">
                    <span class="logo-icon">🌱</span>
                </div>
            </div>
            <div class="letterhead-info">
                <h1 class="org-name"><?php echo SITE_NAME; ?></h1>
                <p class="org-tagline">Empowering Communities Through Giving</p>
            </div>
        </div>
        <div class="letterhead-divider"></div>
    </div>
    <div class="report-title-section">
        <h2 class="report-main-title">DASHBOARD OVERVIEW REPORT</h2>
        <p class="report-date">Generated: <?php echo date('F d, Y \a\t g:i A'); ?></p>
    </div>
</div>

<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6 no-print">
        <div>
            <h1 class="text-3xl font-bold text-slate-800">
                <i class="fa-solid fa-chart-line text-primary"></i> Dashboard Reports
            </h1>
            <p class="text-slate-600 mt-1">Overview of all system activities and statistics</p>
        </div>
        <div class="flex gap-3">
            <button onclick="window.print()" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md">
                <i class="fa-solid fa-print"></i> Print Report
            </button>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-6 rounded-xl shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90 mb-1">Total Donations</p>
                    <p class="text-3xl font-bold"><?php echo number_format($donations['count']); ?></p>
                    <p class="text-sm opacity-80 mt-1">₱<?php echo number_format($donations['total_amount'] ?? 0, 2); ?> raised</p>
                </div>
                <i class="fa-solid fa-hand-holding-heart text-4xl opacity-50"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-6 rounded-xl shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90 mb-1">Total Volunteers</p>
                    <p class="text-3xl font-bold"><?php echo number_format($volunteers['total_people'] ?? 0); ?></p>
                    <p class="text-sm opacity-80 mt-1"><?php echo number_format($volunteers['count']); ?> applications</p>
                </div>
                <i class="fa-solid fa-users text-4xl opacity-50"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white p-6 rounded-xl shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90 mb-1">Total Events</p>
                    <p class="text-3xl font-bold"><?php echo number_format($events['count']); ?></p>
                    <p class="text-sm opacity-80 mt-1">Community activities</p>
                </div>
                <i class="fa-solid fa-calendar-days text-4xl opacity-50"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white p-6 rounded-xl shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90 mb-1">Registered Users</p>
                    <p class="text-3xl font-bold"><?php echo number_format($users['count']); ?></p>
                    <p class="text-sm opacity-80 mt-1">Verified accounts</p>
                </div>
                <i class="fa-solid fa-user-check text-4xl opacity-50"></i>
            </div>
        </div>
    </div>
    
    <!-- Quick Links -->
    <div class="bg-white rounded-xl shadow-md p-6 no-print">
        <h3 class="text-lg font-semibold text-slate-800 mb-4">
            <i class="fa-solid fa-link text-primary"></i> Quick Report Links
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="../admin/reports.php" class="flex items-center gap-3 p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition">
                <i class="fa-solid fa-chart-bar text-blue-600 text-2xl"></i>
                <div>
                    <p class="font-semibold text-slate-800">Comprehensive Reports</p>
                    <p class="text-sm text-slate-600">Detailed period-based analysis</p>
                </div>
            </a>
            <a href="export_csv.php?type=donations" class="flex items-center gap-3 p-4 bg-green-50 rounded-lg hover:bg-green-100 transition">
                <i class="fa-solid fa-file-csv text-green-600 text-2xl"></i>
                <div>
                    <p class="font-semibold text-slate-800">Export Donations CSV</p>
                    <p class="text-sm text-slate-600">Download donation records</p>
                </div>
            </a>
            <a href="export_csv.php?type=volunteers" class="flex items-center gap-3 p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition">
                <i class="fa-solid fa-file-csv text-purple-600 text-2xl"></i>
                <div>
                    <p class="font-semibold text-slate-800">Export Volunteers CSV</p>
                    <p class="text-sm text-slate-600">Download volunteer records</p>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Print Footer -->
<div class="print-only print-footer">
    <div class="footer-divider"></div>
    <div class="footer-content">
        <p class="footer-org"><?php echo SITE_NAME; ?> © <?php echo date('Y'); ?></p>
        <p class="footer-date">Printed: <script>document.write(new Date().toLocaleDateString())</script></p>
    </div>
</div>

<style>
/* Print-only class */
.print-only {
    display: none;
}

@media print {
    .print-only {
        display: block !important;
    }
    
    .no-print {
        display: none !important;
    }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: #1e293b;
    }
    
    /* Letterhead styles */
    .print-header {
        margin-bottom: 20px;
    }
    
    .letterhead-content {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .logo-circle {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        display: flex;
        align-items: center;
        justify-content: center;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    .logo-icon {
        font-size: 24px;
    }
    
    .org-name {
        font-size: 24pt;
        font-weight: 700;
        color: #3b82f6;
        margin: 0;
    }
    
    .org-tagline {
        font-size: 10pt;
        color: #64748b;
        margin: 0;
    }
    
    .letterhead-divider {
        height: 3px;
        background: linear-gradient(90deg, #3b82f6, #93c5fd);
        margin-top: 12px;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    .report-title-section {
        text-align: center;
        padding: 15px 0;
        margin: 15px 0;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }
    
    .report-main-title {
        font-size: 16pt;
        font-weight: 700;
        color: #1e293b;
        margin: 0 0 5px 0;
        letter-spacing: 1px;
    }
    
    .report-date {
        font-size: 10pt;
        color: #64748b;
        margin: 0;
    }
    
    /* Summary cards for print */
    .grid.grid-cols-1.md\:grid-cols-4 {
        display: flex !important;
        gap: 10px;
    }
    
    .grid.grid-cols-1.md\:grid-cols-4 > div {
        flex: 1;
        padding: 12px !important;
        border-radius: 8px;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    /* Footer */
    .print-footer {
        margin-top: 30px;
        padding-top: 10px;
    }
    
    .footer-divider {
        height: 2px;
        background: linear-gradient(90deg, transparent, #3b82f6, transparent);
        margin-bottom: 10px;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    .footer-content {
        display: flex;
        justify-content: space-between;
        font-size: 9pt;
        color: #64748b;
    }
    
    .footer-org {
        color: #3b82f6;
        font-weight: 600;
    }
}
</style>

<?php include '../templates/footer.php'; ?>
