<?php
// Admin Comprehensive Reports
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Handle AJAX request for report data
if (isset($_GET['action']) && $_GET['action'] === 'get_report') {
    header('Content-Type: application/json');
    
    $period = $_GET['period'] ?? 'month'; // week, month, year
    $year = intval($_GET['year'] ?? date('Y'));
    $month = intval($_GET['month'] ?? date('n'));
    $week = intval($_GET['week'] ?? 1);
    
    try {
        $report = generateReport($pdo, $period, $year, $month, $week);
        echo json_encode(['success' => true, 'data' => $report]);
    } catch (Exception $e) {
        error_log('Report generation error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

function generateReport($pdo, $period, $year, $month, $week) {
    // Calculate date range based on period
    switch ($period) {
        case 'week':
            $startDate = date('Y-m-d', strtotime("$year-W" . str_pad($week, 2, '0', STR_PAD_LEFT)));
            $endDate = date('Y-m-d', strtotime($startDate . ' +6 days'));
            break;
        case 'month':
            // Ensure month is zero-padded (e.g., 7 becomes 07)
            $monthPadded = str_pad($month, 2, '0', STR_PAD_LEFT);
            $startDate = date('Y-m-d', strtotime("$year-$monthPadded-01"));
            $endDate = date('Y-m-t', strtotime($startDate));
            break;
        case 'year':
            $startDate = date('Y-01-01', strtotime("$year-01-01"));
            $endDate = date('Y-12-31', strtotime("$year-12-31"));
            break;
        default:
            throw new Exception('Invalid period');
    }
    
    // Debug: Log the date range being queried
    error_log("Report Query - Period: $period, Year: $year, Month: $month, Start: $startDate, End: $endDate");
    
    $report = [
        'period' => $period,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'donations' => getDonationsSummary($pdo, $startDate, $endDate),
        'volunteers' => getVolunteersSummary($pdo, $startDate, $endDate),
        'volunteers_list' => getVolunteersList($pdo, $startDate, $endDate),
        'events' => getEventsSummary($pdo, $startDate, $endDate),
        'users' => getUsersSummary($pdo, $startDate, $endDate),
        'financial' => getFinancialSummary($pdo, $startDate, $endDate),
    ];
    
    return $report;
}

function getDonationsSummary($pdo, $startDate, $endDate) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_count,
            COUNT(CASE WHEN donation_type = 'in-kind' THEN 1 END) as inkind_count,
            COUNT(CASE WHEN donation_type = 'financial' THEN 1 END) as financial_count,
            COUNT(CASE WHEN donation_type IN ('resource', 'resource-need') THEN 1 END) as resource_count,
            COUNT(CASE WHEN user_id IS NULL THEN 1 END) as anonymous_count,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = 'received' THEN 1 END) as received_count,
            COUNT(CASE WHEN status = 'used' THEN 1 END) as used_count,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
            SUM(CASE WHEN donation_type = 'financial' THEN amount ELSE 0 END) as total_financial_amount
        FROM donations 
        WHERE archived = 0 
        AND created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $summary = $stmt->fetch();
    
    // Debug log
    error_log("Donations Query: $startDate to $endDate, Found: " . ($summary['total_count'] ?? 0));
    
    // Get category breakdown
    $stmt = $pdo->prepare("
        SELECT category, COUNT(*) as count 
        FROM donations 
        WHERE archived = 0 
        AND created_at BETWEEN ? AND ?
        AND category IS NOT NULL
        AND category != ''
        GROUP BY category
        ORDER BY count DESC
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $summary['by_category'] = $stmt->fetchAll();
    
    // Ensure all values are set to avoid null issues
    $summary['total_count'] = intval($summary['total_count'] ?? 0);
    $summary['inkind_count'] = intval($summary['inkind_count'] ?? 0);
    $summary['financial_count'] = intval($summary['financial_count'] ?? 0);
    $summary['resource_count'] = intval($summary['resource_count'] ?? 0);
    $summary['anonymous_count'] = intval($summary['anonymous_count'] ?? 0);
    $summary['pending_count'] = intval($summary['pending_count'] ?? 0);
    $summary['received_count'] = intval($summary['received_count'] ?? 0);
    $summary['used_count'] = intval($summary['used_count'] ?? 0);
    $summary['completed_count'] = intval($summary['completed_count'] ?? 0);
    $summary['total_financial_amount'] = floatval($summary['total_financial_amount'] ?? 0);
    
    // Get detailed donation items list
    $stmt = $pdo->prepare("
        SELECT 
            d.id,
            d.donation_type,
            d.category,
            d.item_name,
            d.quantity,
            d.unit_of_measurement,
            d.amount,
            d.status,
            d.created_at,
            COALESCE(u.name, 'Anonymous') as donor_name,
            u.email as donor_email
        FROM donations d
        LEFT JOIN users u ON d.user_id = u.id
        WHERE d.archived = 0 
        AND d.created_at BETWEEN ? AND ?
        ORDER BY d.created_at DESC
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $summary['detailed_items'] = $stmt->fetchAll();
    
    return $summary;
}

function getVolunteersSummary($pdo, $startDate, $endDate) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_applications,
            COUNT(CASE WHEN volunteer_type = 'individual' THEN 1 END) as individual_count,
            COUNT(CASE WHEN volunteer_type = 'organization' THEN 1 END) as organization_count,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
            COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count,
            SUM(CASE WHEN volunteer_type = 'organization' THEN COALESCE(num_members, 1) ELSE 1 END) as total_volunteers
        FROM volunteers 
        WHERE created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $result = $stmt->fetch();
    
    // Ensure all values are set
    return [
        'total_applications' => intval($result['total_applications'] ?? 0),
        'individual_count' => intval($result['individual_count'] ?? 0),
        'organization_count' => intval($result['organization_count'] ?? 0),
        'pending_count' => intval($result['pending_count'] ?? 0),
        'approved_count' => intval($result['approved_count'] ?? 0),
        'rejected_count' => intval($result['rejected_count'] ?? 0),
        'total_volunteers' => intval($result['total_volunteers'] ?? 0),
    ];
}

function getVolunteersList($pdo, $startDate, $endDate) {
    $stmt = $pdo->prepare("
        SELECT 
            v.id,
            v.volunteer_type,
            v.full_name,
            v.email,
            v.phone,
            v.organization_name,
            v.num_members,
            v.organization_type,
            v.message,
            v.status,
            v.created_at,
            u.name as user_name
        FROM volunteers v
        LEFT JOIN users u ON v.user_id = u.id
        WHERE v.created_at BETWEEN ? AND ?
        ORDER BY v.created_at DESC
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    return $stmt->fetchAll();
}

function getEventsSummary($pdo, $startDate, $endDate) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_events,
            COUNT(CASE WHEN status = 'upcoming' THEN 1 END) as upcoming_count,
            COUNT(CASE WHEN status = 'ongoing' THEN 1 END) as ongoing_count,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_count,
            SUM(CASE WHEN capacity IS NOT NULL THEN capacity ELSE 0 END) as total_capacity
        FROM events 
        WHERE archived = 0 
        AND (
            (start_date BETWEEN ? AND ?) OR 
            (end_date BETWEEN ? AND ?) OR
            (start_date <= ? AND end_date >= ?)
        )
    ");
    // Check if event starts, ends, or spans the period
    $stmt->execute([
        $startDate, $endDate,  // start_date in range
        $startDate, $endDate,  // end_date in range
        $startDate, $endDate   // event spans the entire period
    ]);
    $result = $stmt->fetch();
    
    // Debug log
    error_log("Events Query (by event dates): $startDate to $endDate, Found: " . ($result['total_events'] ?? 0));
    
    // Ensure all values are set
    return [
        'total_events' => intval($result['total_events'] ?? 0),
        'upcoming_count' => intval($result['upcoming_count'] ?? 0),
        'ongoing_count' => intval($result['ongoing_count'] ?? 0),
        'completed_count' => intval($result['completed_count'] ?? 0),
        'cancelled_count' => intval($result['cancelled_count'] ?? 0),
        'total_capacity' => intval($result['total_capacity'] ?? 0),
    ];
}

function getUsersSummary($pdo, $startDate, $endDate) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as new_users,
            COUNT(CASE WHEN email_verified = 1 THEN 1 END) as verified_users,
            COUNT(CASE WHEN email_verified = 0 THEN 1 END) as unverified_users
        FROM users 
        WHERE archived = 0 
        AND created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $result = $stmt->fetch();
    
    // Ensure all values are set
    return [
        'new_users' => intval($result['new_users'] ?? 0),
        'verified_users' => intval($result['verified_users'] ?? 0),
        'unverified_users' => intval($result['unverified_users'] ?? 0),
    ];
}

function getFinancialSummary($pdo, $startDate, $endDate) {
    $stmt = $pdo->prepare("
        SELECT 
            SUM(amount) as total_amount,
            COUNT(*) as transaction_count,
            AVG(amount) as average_amount,
            MIN(amount) as min_amount,
            MAX(amount) as max_amount
        FROM donations 
        WHERE donation_type = 'financial' 
        AND archived = 0 
        AND created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $result = $stmt->fetch();
    
    // Ensure all values are set
    return [
        'total_amount' => floatval($result['total_amount'] ?? 0),
        'transaction_count' => intval($result['transaction_count'] ?? 0),
        'average_amount' => floatval($result['average_amount'] ?? 0),
        'min_amount' => floatval($result['min_amount'] ?? 0),
        'max_amount' => floatval($result['max_amount'] ?? 0),
    ];
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<div class="p-6">
    <!-- Page Header -->
    <div class="mb-6">
        <h2 class="text-3xl font-bold text-primary mb-2">
            <i class="fa-solid fa-chart-bar"></i> Comprehensive Reports
        </h2>
        <p class="text-slate-600">Generate detailed summary reports for different time periods</p>
    </div>

    <!-- Filter Controls -->
    <div class="bg-white rounded-xl shadow-md p-6 mb-6 no-print">
        <h3 class="text-lg font-bold text-slate-800 mb-4">
            <i class="fa-solid fa-filter"></i> Report Filters
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Period Selection -->
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Period</label>
                <select id="period" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary">
                    <option value="week">Weekly</option>
                    <option value="month" selected>Monthly</option>
                    <option value="year">Yearly</option>
                </select>
            </div>

            <!-- Year Selection -->
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Year</label>
                <select id="year" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary">
                    <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Month Selection -->
            <div id="month-selector">
                <label class="block text-sm font-semibold text-slate-700 mb-2">Month</label>
                <select id="month" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary">
                    <?php 
                    $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
                    foreach ($months as $i => $m): 
                    ?>
                        <option value="<?php echo $i + 1; ?>" <?php echo ($i + 1 == date('n')) ? 'selected' : ''; ?>><?php echo $m; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Week Selection -->
            <div id="week-selector" class="hidden">
                <label class="block text-sm font-semibold text-slate-700 mb-2">Week</label>
                <select id="week" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary">
                    <?php for ($w = 1; $w <= 53; $w++): ?>
                        <option value="<?php echo $w; ?>">Week <?php echo $w; ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Generate Button -->
            <div class="flex items-end">
                <button id="generate-report" class="w-full bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md">
                    <i class="fa-solid fa-chart-line"></i> Generate Report
                </button>
            </div>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div id="loading-indicator" class="hidden bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg mb-6 no-print">
        <i class="fa-solid fa-spinner fa-spin"></i> Generating report...
    </div>

    <!-- Professional Print Header (only visible when printing) -->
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
            <h2 class="report-main-title">COMPREHENSIVE SUMMARY REPORT</h2>
            <div class="report-meta">
                <div class="meta-item">
                    <span class="meta-label">Generated:</span>
                    <span class="meta-value"><?php echo date('F d, Y \a\t g:i A'); ?></span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">Report ID:</span>
                    <span class="meta-value">#<?php echo strtoupper(substr(md5(time()), 0, 8)); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Display Area -->
    <div id="report-container" class="hidden">
        <!-- Report Header -->
        <div class="bg-gradient-to-r from-primary to-blue-600 text-white rounded-t-xl p-6 mb-0 no-print">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="text-2xl font-bold mb-1">Summary Report</h3>
                    <p id="report-period" class="text-blue-100"></p>
                </div>
                <div class="flex gap-3">
                    <button onclick="printReport()" class="bg-white text-primary px-4 py-2 rounded-lg hover:bg-blue-50 transition font-semibold">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                    <button onclick="exportReportCSV()" class="bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition font-semibold">
                        <i class="fa-solid fa-file-csv"></i> Export CSV
                    </button>
                </div>
            </div>
        </div>

        <!-- Print Header for Report Period -->
        <div class="print-only bg-slate-100 p-4 mb-4 rounded border border-slate-300">
            <h3 class="text-xl font-bold text-slate-800 mb-1">Report Period</h3>
            <p id="report-period-print" class="text-slate-600"></p>
        </div>

        <!-- Summary Cards -->
        <div class="bg-white shadow-xl p-6 mb-6">
            <h4 class="text-lg font-bold text-slate-800 mb-4">Overview</h4>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-4 rounded-lg">
                    <div class="text-sm opacity-90 mb-1">Total Donations</div>
                    <div id="total-donations" class="text-3xl font-bold">0</div>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-4 rounded-lg">
                    <div class="text-sm opacity-90 mb-1">Total Volunteers</div>
                    <div id="total-volunteers" class="text-3xl font-bold">0</div>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white p-4 rounded-lg">
                    <div class="text-sm opacity-90 mb-1">Events in Period</div>
                    <div id="total-events" class="text-3xl font-bold">0</div>
                </div>
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white p-4 rounded-lg">
                    <div class="text-sm opacity-90 mb-1">New Users</div>
                    <div id="new-users" class="text-3xl font-bold">0</div>
                </div>
            </div>
        </div>

        <!-- Detailed Reports -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Donations Breakdown -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h4 class="text-lg font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-hand-holding-heart text-accent"></i> Donations Breakdown
                </h4>
                <div class="space-y-3" id="donations-breakdown"></div>
            </div>

            <!-- Financial Summary -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h4 class="text-lg font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-peso-sign text-success"></i> Financial Summary
                </h4>
                <div class="space-y-3" id="financial-summary"></div>
            </div>

            <!-- Volunteers Breakdown -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h4 class="text-lg font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-users text-success"></i> Volunteers Breakdown
                </h4>
                <div class="space-y-3" id="volunteers-breakdown"></div>
            </div>

            <!-- Events Breakdown -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h4 class="text-lg font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-calendar text-primary"></i> Events Breakdown
                </h4>
                <p class="text-xs text-slate-500 mb-3 italic">
                    <i class="fa-solid fa-info-circle"></i> Shows events happening during the selected period (by event start/end dates)
                </p>
                <div class="space-y-3" id="events-breakdown"></div>
            </div>
        </div>

        <!-- Category Breakdown Table -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <h4 class="text-lg font-bold text-slate-800 mb-4">
                <i class="fa-solid fa-chart-pie text-accent"></i> Donation Categories
            </h4>
            <div class="overflow-x-auto">
                <table class="w-full" id="category-table">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-slate-700">Category</th>
                            <th class="px-4 py-3 text-right text-sm font-semibold text-slate-700">Count</th>
                            <th class="px-4 py-3 text-right text-sm font-semibold text-slate-700">Percentage</th>
                        </tr>
                    </thead>
                    <tbody id="category-tbody" class="divide-y divide-slate-200"></tbody>
                </table>
            </div>
        </div>

        <!-- Detailed Donations List -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <h4 class="text-lg font-bold text-slate-800 mb-4">
                <i class="fa-solid fa-box-open text-primary"></i> Detailed Donation Items
            </h4>
            <div class="overflow-x-auto">
                <table class="w-full" id="donations-detail-table">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Date</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Donor</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Type</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Category</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Item</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold text-slate-700">Quantity</th>
                            <th class="px-3 py-3 text-right text-xs font-semibold text-slate-700">Amount</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Status</th>
                        </tr>
                    </thead>
                    <tbody id="donations-detail-tbody" class="divide-y divide-slate-200 text-sm"></tbody>
                </table>
            </div>
        </div>

        <!-- Detailed Volunteers List -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <h4 class="text-lg font-bold text-slate-800 mb-4">
                <i class="fa-solid fa-users text-green-600"></i> Volunteer Applications
            </h4>
            <div class="overflow-x-auto">
                <table class="w-full" id="volunteers-detail-table">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Date</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Type</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Name</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Organization</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Org Type</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Contact</th>
                            <th class="px-3 py-3 text-center text-xs font-semibold text-slate-700">Members</th>
                            <th class="px-3 py-3 text-left text-xs font-semibold text-slate-700">Status</th>
                        </tr>
                    </thead>
                    <tbody id="volunteers-detail-tbody" class="divide-y divide-slate-200 text-sm"></tbody>
                </table>
            </div>
        </div>

        <!-- Professional Print Footer -->
        <div class="print-only print-footer">
            <div class="footer-divider"></div>
            <div class="footer-content">
                <div class="footer-left">
                    <p class="confidential"><i class="fa-solid fa-lock"></i> CONFIDENTIAL - For Internal Use Only</p>
                </div>
                <div class="footer-center">
                    <p class="org-info"><?php echo SITE_NAME; ?> &copy; <?php echo date('Y'); ?></p>
                </div>
                <div class="footer-right">
                    <p class="print-date">Printed: <script>document.write(new Date().toLocaleDateString('en-US', {month: 'short', day: 'numeric', year: 'numeric'}))</script></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentReportData = null;

// Period change handler
document.getElementById('period').addEventListener('change', function() {
    const period = this.value;
    const monthSelector = document.getElementById('month-selector');
    const weekSelector = document.getElementById('week-selector');
    
    if (period === 'week') {
        monthSelector.classList.add('hidden');
        weekSelector.classList.remove('hidden');
    } else if (period === 'month') {
        monthSelector.classList.remove('hidden');
        weekSelector.classList.add('hidden');
    } else {
        monthSelector.classList.add('hidden');
        weekSelector.classList.add('hidden');
    }
});

// Generate report
document.getElementById('generate-report').addEventListener('click', generateReport);

function generateReport() {
    const period = document.getElementById('period').value;
    const year = document.getElementById('year').value;
    const month = document.getElementById('month').value;
    const week = document.getElementById('week').value;
    
    console.log('=== GENERATE REPORT CALLED ===');
    console.log('Period:', period);
    console.log('Year:', year);
    console.log('Month:', month);
    console.log('Week:', week);
    
    const loadingIndicator = document.getElementById('loading-indicator');
    const reportContainer = document.getElementById('report-container');
    
    loadingIndicator.classList.remove('hidden');
    reportContainer.classList.add('hidden');
    
    const url = `?action=get_report&period=${period}&year=${year}&month=${month}&week=${week}`;
    
    console.log('Fetching report with URL:', url);
    
    fetch(url)
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Report data received:', data);
            loadingIndicator.classList.add('hidden');
            
            if (data.success) {
                currentReportData = data.data;
                displayReport(data.data);
                reportContainer.classList.remove('hidden');
            } else {
                console.error('Report error:', data.message);
                alert('Error generating report: ' + data.message);
            }
        })
        .catch(error => {
            loadingIndicator.classList.add('hidden');
            console.error('Fetch error:', error);
            alert('Error generating report. Please check browser console for details.');
        });
}

function displayReport(data) {
    // Update period text
    const periodText = `${formatDate(data.start_date)} - ${formatDate(data.end_date)}`;
    document.getElementById('report-period').textContent = periodText;
    
    // Update print-only period text
    const printPeriod = document.getElementById('report-period-print');
    if (printPeriod) {
        printPeriod.textContent = periodText;
    }
    
    // Update summary cards
    document.getElementById('total-donations').textContent = data.donations.total_count || 0;
    document.getElementById('total-volunteers').textContent = data.volunteers.total_volunteers || 0;
    document.getElementById('total-events').textContent = data.events.total_events || 0;
    document.getElementById('new-users').textContent = data.users.new_users || 0;
    
    // Donations breakdown
    const donationsHTML = `
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">In-Kind Donations</span>
            <span class="font-bold text-slate-800">${data.donations.inkind_count || 0}</span>
        </div>
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Financial Donations</span>
            <span class="font-bold text-slate-800">${data.donations.financial_count || 0}</span>
        </div>
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Resource Needs Fulfilled</span>
            <span class="font-bold text-slate-800">${data.donations.resource_count || 0}</span>
        </div>
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Anonymous Donations</span>
            <span class="font-bold text-slate-800">${data.donations.anonymous_count || 0}</span>
        </div>
        <div class="mt-4 pt-4 border-t-2">
            <div class="text-sm font-semibold text-slate-700 mb-2">Status Distribution</div>
            <div class="grid grid-cols-2 gap-2 text-sm">
                <div class="bg-yellow-50 px-3 py-2 rounded">
                    <div class="text-yellow-800">Pending: ${data.donations.pending_count || 0}</div>
                </div>
                <div class="bg-blue-50 px-3 py-2 rounded">
                    <div class="text-blue-800">Received: ${data.donations.received_count || 0}</div>
                </div>
                <div class="bg-purple-50 px-3 py-2 rounded">
                    <div class="text-purple-800">Used: ${data.donations.used_count || 0}</div>
                </div>
                <div class="bg-green-50 px-3 py-2 rounded">
                    <div class="text-green-800">Completed: ${data.donations.completed_count || 0}</div>
                </div>
            </div>
        </div>
    `;
    document.getElementById('donations-breakdown').innerHTML = donationsHTML;
    
    // Financial summary
    const totalAmount = parseFloat(data.financial.total_amount) || 0;
    const avgAmount = parseFloat(data.financial.average_amount) || 0;
    const financialHTML = `
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Total Amount</span>
            <span class="font-bold text-green-600 text-xl">₱${totalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
        </div>
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Transaction Count</span>
            <span class="font-bold text-slate-800">${data.financial.transaction_count || 0}</span>
        </div>
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Average Donation</span>
            <span class="font-bold text-slate-800">₱${avgAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
        </div>
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Smallest Donation</span>
            <span class="font-semibold text-slate-700">₱${(parseFloat(data.financial.min_amount) || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
        </div>
        <div class="flex justify-between items-center py-2">
            <span class="text-slate-600">Largest Donation</span>
            <span class="font-semibold text-slate-700">₱${(parseFloat(data.financial.max_amount) || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
        </div>
    `;
    document.getElementById('financial-summary').innerHTML = financialHTML;
    
    // Volunteers breakdown
    const volunteersHTML = `
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Total Applications</span>
            <span class="font-bold text-slate-800">${data.volunteers.total_applications || 0}</span>
        </div>
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Individual Volunteers</span>
            <span class="font-bold text-slate-800">${data.volunteers.individual_count || 0}</span>
        </div>
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Organizations</span>
            <span class="font-bold text-slate-800">${data.volunteers.organization_count || 0}</span>
        </div>
        <div class="mt-4 pt-4 border-t-2">
            <div class="text-sm font-semibold text-slate-700 mb-2">Application Status</div>
            <div class="grid grid-cols-3 gap-2 text-sm">
                <div class="bg-yellow-50 px-3 py-2 rounded text-center">
                    <div class="text-yellow-800 font-semibold">${data.volunteers.pending_count || 0}</div>
                    <div class="text-xs text-yellow-600">Pending</div>
                </div>
                <div class="bg-green-50 px-3 py-2 rounded text-center">
                    <div class="text-green-800 font-semibold">${data.volunteers.approved_count || 0}</div>
                    <div class="text-xs text-green-600">Approved</div>
                </div>
                <div class="bg-red-50 px-3 py-2 rounded text-center">
                    <div class="text-red-800 font-semibold">${data.volunteers.rejected_count || 0}</div>
                    <div class="text-xs text-red-600">Rejected</div>
                </div>
            </div>
        </div>
    `;
    document.getElementById('volunteers-breakdown').innerHTML = volunteersHTML;
    
    // Events breakdown
    const eventsHTML = `
        <div class="flex justify-between items-center py-2 border-b">
            <span class="text-slate-600">Total Capacity</span>
            <span class="font-bold text-slate-800">${data.events.total_capacity || 0} volunteers</span>
        </div>
        <div class="mt-4">
            <div class="text-sm font-semibold text-slate-700 mb-2">Event Status</div>
            <div class="grid grid-cols-2 gap-2 text-sm">
                <div class="bg-blue-50 px-3 py-2 rounded">
                    <div class="text-blue-800">Upcoming: ${data.events.upcoming_count || 0}</div>
                </div>
                <div class="bg-green-50 px-3 py-2 rounded">
                    <div class="text-green-800">Ongoing: ${data.events.ongoing_count || 0}</div>
                </div>
                <div class="bg-slate-50 px-3 py-2 rounded">
                    <div class="text-slate-800">Completed: ${data.events.completed_count || 0}</div>
                </div>
                <div class="bg-red-50 px-3 py-2 rounded">
                    <div class="text-red-800">Cancelled: ${data.events.cancelled_count || 0}</div>
                </div>
            </div>
        </div>
    `;
    document.getElementById('events-breakdown').innerHTML = eventsHTML;
    
    // Category breakdown table
    const categories = data.donations.by_category || [];
    const totalDonations = data.donations.total_count || 1;
    
    let categoryHTML = '';
    categories.forEach(cat => {
        const percentage = ((cat.count / totalDonations) * 100).toFixed(1);
        categoryHTML += `
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-slate-700">${cat.category || 'Unknown'}</td>
                <td class="px-4 py-3 text-right font-semibold text-slate-800">${cat.count}</td>
                <td class="px-4 py-3 text-right text-slate-600">${percentage}%</td>
            </tr>
        `;
    });
    
    if (categories.length === 0) {
        categoryHTML = '<tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">No donation categories for this period</td></tr>';
    }
    
        document.getElementById('category-tbody').innerHTML = categoryHTML;
    
    // Populate detailed donations table
    displayDetailedDonations(data.donations.detailed_items || []);
    
    // Populate detailed volunteers table
    displayDetailedVolunteers(data.volunteers_list || []);
}

function displayDetailedDonations(items) {
    const tbody = document.getElementById('donations-detail-tbody');
    
    if (!items || items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No donations in this period</td></tr>';
        return;
    }
    
    let html = '';
    items.forEach(item => {
        const date = new Date(item.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        const donorName = item.donor_name || 'Anonymous';
        const itemName = item.item_name || '-';
        const qty = item.quantity ? `${item.quantity} ${item.unit_of_measurement || ''}`.trim() : '-';
        const amount = item.amount ? `₱${parseFloat(item.amount).toLocaleString('en-US', {minimumFractionDigits: 2})}` : '-';
        const statusClass = {
            'pending': 'bg-yellow-100 text-yellow-800',
            'received': 'bg-blue-100 text-blue-800',
            'used': 'bg-green-100 text-green-800',
            'completed': 'bg-green-100 text-green-800'
        }[item.status] || 'bg-slate-100 text-slate-800';
        
        html += `
            <tr class="hover:bg-slate-50">
                <td class="px-3 py-2 text-slate-600">${date}</td>
                <td class="px-3 py-2 text-slate-800 font-medium">${donorName}</td>
                <td class="px-3 py-2">
                    <span class="inline-block px-2 py-1 text-xs rounded-full bg-blue-50 text-blue-700">
                        ${item.donation_type}
                    </span>
                </td>
                <td class="px-3 py-2 text-slate-600">${item.category || '-'}</td>
                <td class="px-3 py-2 text-slate-800">${itemName}</td>
                <td class="px-3 py-2 text-right text-slate-600">${qty}</td>
                <td class="px-3 py-2 text-right text-slate-800 font-semibold">${amount}</td>
                <td class="px-3 py-2">
                    <span class="inline-block px-2 py-1 text-xs rounded-full ${statusClass}">
                        ${item.status}
                    </span>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

function displayDetailedVolunteers(volunteers) {
    const tbody = document.getElementById('volunteers-detail-tbody');
    
    if (!volunteers || volunteers.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No volunteer applications in this period</td></tr>';
        return;
    }
    
    let html = '';
    volunteers.forEach(vol => {
        const date = new Date(vol.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        const name = vol.full_name || vol.user_name || 'N/A';
        const org = vol.organization_name || '-';
        const orgType = vol.organization_type || '-';
        const contact = vol.email || vol.phone || '-';
        const members = vol.volunteer_type === 'organization' ? (vol.num_members || 1) : '1';
        const statusClass = {
            'pending': 'bg-yellow-100 text-yellow-800',
            'approved': 'bg-green-100 text-green-800',
            'rejected': 'bg-red-100 text-red-800',
            'archived': 'bg-slate-100 text-slate-800'
        }[vol.status] || 'bg-slate-100 text-slate-800';
        
        html += `
            <tr class="hover:bg-slate-50">
                <td class="px-3 py-2 text-slate-600">${date}</td>
                <td class="px-3 py-2">
                    <span class="inline-block px-2 py-1 text-xs rounded-full ${
                        vol.volunteer_type === 'organization' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700'
                    }">
                        ${vol.volunteer_type}
                    </span>
                </td>
                <td class="px-3 py-2 text-slate-800 font-medium">${name}</td>
                <td class="px-3 py-2 text-slate-600">${org}</td>
                <td class="px-3 py-2 text-slate-600 text-xs">${orgType}</td>
                <td class="px-3 py-2 text-slate-600 text-xs">${contact}</td>
                <td class="px-3 py-2 text-center text-slate-800 font-semibold">${members}</td>
                <td class="px-3 py-2">
                    <span class="inline-block px-2 py-1 text-xs rounded-full ${statusClass}">
                        ${vol.status}
                    </span>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
}

function printReport() {
    window.print();
}

function exportReportCSV() {
    if (!currentReportData) return;
    
    const data = currentReportData;
    let csv = 'VirSprout Comprehensive Report\n';
    csv += `Period: ${data.start_date} to ${data.end_date}\n\n`;
    
    csv += 'OVERVIEW\n';
    csv += `Total Donations,${data.donations.total_count}\n`;
    csv += `Total Volunteers,${data.volunteers.total_volunteers}\n`;
    csv += `Events in Period,${data.events.total_events}\n`;
    csv += `New Users,${data.users.new_users}\n\n`;
    
    csv += 'DONATIONS BREAKDOWN\n';
    csv += `In-Kind,${data.donations.inkind_count}\n`;
    csv += `Financial,${data.donations.financial_count}\n`;
    csv += `Resource Needs,${data.donations.resource_count}\n`;
    csv += `Anonymous,${data.donations.anonymous_count}\n\n`;
    
    csv += 'FINANCIAL SUMMARY\n';
    csv += `Total Amount,${data.financial.total_amount || 0}\n`;
    csv += `Transaction Count,${data.financial.transaction_count || 0}\n`;
    csv += `Average Amount,${data.financial.average_amount || 0}\n\n`;
    
    csv += 'CATEGORY BREAKDOWN\n';
    csv += 'Category,Count,Percentage\n';
    const totalDonations = data.donations.total_count || 1;
    (data.donations.by_category || []).forEach(cat => {
        const percentage = ((cat.count / totalDonations) * 100).toFixed(1);
        csv += `${cat.category},${cat.count},${percentage}%\n`;
    });
    
    // Add detailed donations list
    csv += '\n\nDETAILED DONATION ITEMS\n';
    csv += 'Date,Donor,Type,Category,Item,Quantity,Amount,Status\n';
    (data.donations.detailed_items || []).forEach(item => {
        const date = new Date(item.created_at).toLocaleDateString('en-US');
        const donor = (item.donor_name || 'Anonymous').replace(/,/g, ';');
        const itemName = (item.item_name || '-').replace(/,/g, ';');
        const qty = item.quantity ? `${item.quantity} ${item.unit_of_measurement || ''}`.trim() : '-';
        const amount = item.amount || '-';
        csv += `${date},${donor},${item.donation_type},${item.category || '-'},${itemName},${qty},${amount},${item.status}\n`;
    });
    
    // Add detailed volunteers list
    csv += '\n\nVOLUNTEER APPLICATIONS\n';
    csv += 'Date,Type,Name,Organization,Org Type,Contact,Members,Status\n';
    (data.volunteers_list || []).forEach(vol => {
        const date = new Date(vol.created_at).toLocaleDateString('en-US');
        const name = (vol.full_name || vol.user_name || 'N/A').replace(/,/g, ';');
        const org = (vol.organization_name || '-').replace(/,/g, ';');
        const orgType = (vol.organization_type || '-').replace(/,/g, ';');
        const contact = (vol.email || vol.phone || '-').replace(/,/g, ';');
        const members = vol.volunteer_type === 'organization' ? (vol.num_members || 1) : '1';
        csv += `${date},${vol.volunteer_type},${name},${org},${orgType},${contact},${members},${vol.status}\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `virsprout_report_${data.start_date}_to_${data.end_date}.csv`;
    a.click();
    window.URL.revokeObjectURL(url);
}

// Auto-generate report on page load with current month
window.addEventListener('DOMContentLoaded', function() {
    // Ensure all elements are loaded before generating report
    setTimeout(function() {
        console.log('Auto-generating initial report...');
        generateReport();
    }, 1000);
});
</script>

<style>
/* ==========================================
   PROFESSIONAL PRINT STYLES FOR REPORTS
   ========================================== */

/* Print-specific utility class */
.print-only {
    display: none;
}

@media print {
    /* === RESET & BASIC PRINT SETUP === */
    * {
        box-sizing: border-box;
    }
    
    @page {
        margin: 1cm 1.5cm;
        size: A4;
    }
    
    body, html {
        margin: 0;
        padding: 0;
        overflow: visible !important;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        font-size: 11pt;
        line-height: 1.4;
        color: #1e293b;
        background: white !important;
    }
    
    /* === HIDE UI ELEMENTS === */
    #admin-sidebar,
    #sidebar-overlay,
    header,
    nav,
    .no-print,
    button,
    #generate-report,
    #loading-indicator,
    .admin-layout aside,
    .bg-white.shadow-sm.border-b,
    .bg-gradient-to-r.from-primary.to-blue-600 {
        display: none !important;
    }
    
    /* === LAYOUT === */
    .admin-layout {
        display: block !important;
        overflow: visible !important;
    }
    
    #admin-main-content, main {
        overflow: visible !important;
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        height: auto !important;
    }
    
    .p-6 {
        padding: 0 !important;
    }
    
    #report-container {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    .print-only {
        display: block !important;
    }
    
    /* === PROFESSIONAL LETTERHEAD === */
    .print-header {
        margin-bottom: 25px;
    }
    
    .print-letterhead {
        padding-bottom: 15px;
    }
    
    .letterhead-content {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .letterhead-logo {
        flex-shrink: 0;
    }
    
    .logo-circle {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        display: flex;
        align-items: center;
        justify-content: center;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    .logo-icon {
        font-size: 28px;
    }
    
    .letterhead-info {
        flex-grow: 1;
    }
    
    .org-name {
        font-size: 28pt;
        font-weight: 700;
        color: #3b82f6;
        margin: 0 0 3px 0;
        letter-spacing: -0.5px;
    }
    
    .org-tagline {
        font-size: 11pt;
        color: #64748b;
        margin: 0;
        font-style: italic;
    }
    
    .letterhead-divider {
        height: 4px;
        background: linear-gradient(90deg, #3b82f6 0%, #60a5fa 50%, #93c5fd 100%);
        margin-top: 15px;
        border-radius: 2px;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    /* === REPORT TITLE SECTION === */
    .report-title-section {
        text-align: center;
        padding: 20px 0;
        margin-bottom: 20px;
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    .report-main-title {
        font-size: 18pt;
        font-weight: 700;
        color: #1e293b;
        margin: 0 0 12px 0;
        letter-spacing: 2px;
    }
    
    .report-meta {
        display: flex;
        justify-content: center;
        gap: 40px;
    }
    
    .meta-item {
        font-size: 10pt;
    }
    
    .meta-label {
        color: #64748b;
    }
    
    .meta-value {
        color: #1e293b;
        font-weight: 600;
    }
    
    /* === PRINT PERIOD HEADER === */
    .print-only.bg-slate-100 {
        background: #f1f5f9 !important;
        border: 2px solid #3b82f6 !important;
        border-radius: 8px;
        padding: 12px 16px !important;
        margin-bottom: 20px !important;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    /* === SUMMARY CARDS === */
    .bg-white.shadow-xl.p-6.mb-6 {
        background: #ffffff !important;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 16px !important;
        margin-bottom: 20px !important;
        page-break-inside: avoid;
    }
    
    .bg-white.shadow-xl.p-6.mb-6 h4 {
        font-size: 14pt;
        font-weight: 700;
        color: #1e293b;
        border-bottom: 2px solid #3b82f6;
        padding-bottom: 8px;
        margin-bottom: 16px;
    }
    
    /* Overview cards grid */
    .grid.grid-cols-1.md\:grid-cols-4 {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 12px !important;
        margin: 0 !important;
    }
    
    .grid.grid-cols-1.md\:grid-cols-4 > div {
        flex: 1 1 calc(25% - 9px) !important;
        min-width: 120px !important;
        margin: 0 !important;
        padding: 12px !important;
        border-radius: 6px;
        text-align: center;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    .grid.grid-cols-1.md\:grid-cols-4 > div .text-sm {
        font-size: 9pt;
        opacity: 0.9;
    }
    
    .grid.grid-cols-1.md\:grid-cols-4 > div .text-3xl {
        font-size: 22pt;
        font-weight: 700;
    }
    
    /* Preserve gradient colors */
    .bg-gradient-to-br.from-blue-500.to-blue-600,
    .bg-gradient-to-br.from-green-500.to-green-600,
    .bg-gradient-to-br.from-purple-500.to-purple-600,
    .bg-gradient-to-br.from-orange-500.to-orange-600 {
        print-color-adjust: exact !important;
        -webkit-print-color-adjust: exact !important;
        color-adjust: exact !important;
    }
    
    /* === BREAKDOWN SECTIONS === */
    .grid.grid-cols-1.lg\:grid-cols-2 {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 16px !important;
        margin-bottom: 20px !important;
    }
    
    .grid.grid-cols-1.lg\:grid-cols-2 > div {
        flex: 1 1 calc(50% - 8px) !important;
        min-width: 280px !important;
    }
    
    .bg-white.rounded-xl.shadow-md.p-6 {
        background: #ffffff !important;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px !important;
        margin-bottom: 16px !important;
        page-break-inside: avoid;
    }
    
    .bg-white.rounded-xl.shadow-md.p-6 h4 {
        font-size: 12pt;
        font-weight: 700;
        color: #1e293b;
        padding-bottom: 8px;
        margin-bottom: 12px;
        border-bottom: 2px solid #e2e8f0;
    }
    
    .bg-white.rounded-xl.shadow-md.p-6 h4 i {
        margin-right: 6px;
    }
    
    /* === TABLE STYLING === */
    table {
        width: 100% !important;
        border-collapse: collapse;
        font-size: 9pt;
        page-break-inside: auto;
    }
    
    thead {
        background: linear-gradient(180deg, #f1f5f9 0%, #e2e8f0 100%) !important;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    thead th {
        background: #f1f5f9 !important;
        font-weight: 700;
        color: #334155;
        padding: 10px 8px !important;
        text-align: left;
        border-bottom: 2px solid #3b82f6;
        font-size: 9pt;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    tbody tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }
    
    tbody tr:nth-child(even) {
        background: #f8fafc !important;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    tbody tr:hover {
        background: none !important;
    }
    
    tbody td {
        padding: 8px !important;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }
    
    /* Status badges in tables */
    .inline-block.px-2.py-1.text-xs.rounded-full {
        padding: 3px 8px !important;
        font-size: 8pt;
        border-radius: 10px;
        font-weight: 600;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    /* === BREAKDOWN ITEMS === */
    .space-y-3 > div {
        padding: 8px 0 !important;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .space-y-3 > div:last-child {
        border-bottom: none;
    }
    
    /* Status distribution boxes */
    .grid.grid-cols-2.gap-2,
    .grid.grid-cols-3.gap-2 {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 6px !important;
    }
    
    .grid.grid-cols-2.gap-2 > div,
    .grid.grid-cols-3.gap-2 > div {
        flex: 1 1 auto !important;
        min-width: 60px !important;
        padding: 6px 8px !important;
        border-radius: 4px;
        font-size: 9pt;
        text-align: center;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    .bg-yellow-50, .bg-blue-50, .bg-green-50, .bg-purple-50, .bg-red-50, .bg-slate-50 {
        print-color-adjust: exact !important;
        -webkit-print-color-adjust: exact !important;
    }
    
    /* === PROFESSIONAL FOOTER === */
    .print-footer {
        margin-top: 30px;
        padding-top: 15px;
    }
    
    .footer-divider {
        height: 2px;
        background: linear-gradient(90deg, transparent 0%, #3b82f6 50%, transparent 100%);
        margin-bottom: 12px;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    
    .footer-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 9pt;
        color: #64748b;
    }
    
    .footer-left, .footer-center, .footer-right {
        flex: 1;
    }
    
    .footer-left {
        text-align: left;
    }
    
    .footer-center {
        text-align: center;
    }
    
    .footer-right {
        text-align: right;
    }
    
    .confidential {
        color: #dc2626;
        font-weight: 600;
        font-size: 8pt;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    
    .confidential i {
        margin-right: 4px;
    }
    
    .org-info {
        color: #3b82f6;
        font-weight: 600;
    }
    
    .print-date {
        font-style: italic;
    }
    
    /* === MISC PRINT OPTIMIZATIONS === */
    .mb-6 {
        margin-bottom: 16px !important;
    }
    
    /* Hide italic helper text */
    .text-xs.text-slate-500.mb-3.italic {
        display: none;
    }
    
    /* Font awesome icons */
    i.fa-solid {
        font-size: 0.9em;
    }
    
    /* Ensure proper page breaks */
    h4 {
        page-break-after: avoid;
    }
    
    .bg-white.rounded-xl.shadow-md.p-6:last-child {
        page-break-after: avoid;
    }
}
</style>

<?php include '../templates/footer_admin.php'; ?>
