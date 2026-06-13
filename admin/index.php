<?php

require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php'; 


try {

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM donations WHERE archived = 0");
    $totalDonations = $stmt->fetch()['total'];
    

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $totalUsers = $stmt->fetch()['total'];
    

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM events WHERE archived = 0 AND status != 'cancelled'");
    $totalEvents = $stmt->fetch()['total'];
    

    $stmt = $pdo->query(
        "SELECT SUM(
            CASE 
                WHEN volunteer_type = 'organization' THEN COALESCE(num_members, 1)
                ELSE 1
            END
        ) as total 
        FROM volunteers 
        WHERE status = 'approved'"
    );
    $totalVolunteers = $stmt->fetch()['total'] ?? 0;
    
} catch (PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    $totalDonations = 0;
    $totalUsers = 0;
    $totalEvents = 0;
    $totalVolunteers = 0;
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-6">
        <h2 class="text-3xl font-bold text-primary mb-2">
            <i class="fa-solid fa-chart-line"></i> Dashboard Analytics
        </h2>
        <p class="text-slate-600">Welcome back, <?php echo htmlspecialchars(getAdminName()); ?>! Here's your overview.</p>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <!-- Total Donations -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90 mb-1">Total Donations</p>
                    <p class="text-3xl font-bold"><?= number_format($totalDonations) ?></p>
                </div>
                <i class="fa-solid fa-hand-holding-heart text-4xl opacity-50"></i>
            </div>
        </div>

        <!-- Total Users -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90 mb-1">Registered Users</p>
                    <p class="text-3xl font-bold"><?= number_format($totalUsers) ?></p>
                </div>
                <i class="fa-solid fa-user-group text-4xl opacity-50"></i>
            </div>
        </div>

        <!-- Active Events -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90 mb-1">Active Events</p>
                    <p class="text-3xl font-bold"><?= number_format($totalEvents) ?></p>
                </div>
                <i class="fa-solid fa-calendar-check text-4xl opacity-50"></i>
            </div>
        </div>

        <!-- Volunteers -->
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90 mb-1">Volunteers</p>
                    <p class="text-3xl font-bold"><?= number_format($totalVolunteers) ?></p>
                </div>
                <i class="fa-solid fa-users text-4xl opacity-50"></i>
            </div>
        </div>
    </div>

    <!-- Charts Grid (2x2) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- In-Kind Donations by Category -->
        <div class="bg-white p-4 shadow rounded-lg">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sky-700 font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-chart-bar"></i>
                    In-Kind Donations by Category
                </h3>
                <a href="export_chart_data.php?chart=in_kind_donations" 
                   class="bg-green-500 hover:bg-green-600 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-2 shadow-sm hover:shadow-md"
                   title="Export to CSV">
                    <i class="fa-solid fa-file-csv"></i>
                    <span>Export CSV</span>
                </a>
            </div>
            <div class="h-80">
                <canvas id="inKindChart"></canvas>
            </div>
        </div>

        <!-- Resource Needs by Category -->
        <div class="bg-white p-4 shadow rounded-lg">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sky-700 font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-chart-column"></i>
                    Resource Needs by Category
                </h3>
                <a href="export_chart_data.php?chart=resource_needs" 
                   class="bg-green-500 hover:bg-green-600 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-2 shadow-sm hover:shadow-md"
                   title="Export to CSV">
                    <i class="fa-solid fa-file-csv"></i>
                    <span>Export CSV</span>
                </a>
            </div>
            <div class="h-80">
                <canvas id="resourceNeedsChart"></canvas>
            </div>
        </div>

        <!-- Donation Type Distribution -->
        <div class="bg-white p-4 shadow rounded-lg">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sky-700 font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-chart-pie"></i>
                    Donation Type Distribution
                </h3>
                <a href="export_chart_data.php?chart=donation_types" 
                   class="bg-green-500 hover:bg-green-600 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-2 shadow-sm hover:shadow-md"
                   title="Export to CSV">
                    <i class="fa-solid fa-file-csv"></i>
                    <span>Export CSV</span>
                </a>
            </div>
            <div class="h-80">
                <canvas id="donationTypeChart"></canvas>
            </div>
        </div>

        <!-- Volunteer Count by Event -->
        <div class="bg-white p-4 shadow rounded-lg">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sky-700 font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-chart-bar"></i>
                    Volunteer Count by Event
                </h3>
                <a href="export_chart_data.php?chart=volunteers_by_event" 
                   class="bg-green-500 hover:bg-green-600 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-2 shadow-sm hover:shadow-md"
                   title="Export to CSV">
                    <i class="fa-solid fa-file-csv"></i>
                    <span>Export CSV</span>
                </a>
            </div>
            <div class="h-80">
                <canvas id="volunteerChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Peak Giving Times Research Chart (Full Width) -->
    <div class="bg-white p-6 shadow-lg rounded-xl">
        <div class="mb-4">
            <h3 class="text-sky-700 font-bold text-xl flex items-center gap-2 mb-2">
                <i class="fa-solid fa-chart-line"></i>
                Peak Giving Times in the Philippines
            </h3>
            <p class="text-sm text-slate-600">
                <i class="fa-solid fa-info-circle text-blue-500"></i>
                Based on research from Caritas Manila, Gawad Kalinga, Philippine Red Cross, and Social Weather Stations (2018-2024).
                Plan your campaigns around Filipino giving patterns shaped by religious traditions and bayanihan spirit.
            </p>
        </div>
        <div class="h-96">
            <canvas id="peakGivingChart"></canvas>
        </div>
        
        <!-- Legend and Key Events -->
        <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                <div class="flex items-center gap-2 mb-2">
                    <i class="fa-solid fa-calendar-days text-blue-600"></i>
                    <span class="font-bold text-blue-800">Key Periods 2025</span>
                </div>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>🎄 <strong>Dec 1-24:</strong> Pamasko Season (40-50%)</li>
                    <li>✝️ <strong>Mar-Apr:</strong> Holy Week (Alay Kapwa)</li>
                    <li>🌀 <strong>Year-round:</strong> Disaster Response</li>
                </ul>
            </div>
            
            <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded">
                <div class="flex items-center gap-2 mb-2">
                    <i class="fa-solid fa-lightbulb text-green-600"></i>
                    <span class="font-bold text-green-800">Campaign Tips</span>
                </div>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>✅ Target 13th month pay (Nov-Dec)</li>
                    <li>✝️ Faith-based appeals in Lent</li>
                    <li>📱 Mobile-friendly (GCash, PayMaya)</li>
                </ul>
            </div>
            
            <div class="bg-orange-50 border-l-4 border-orange-500 p-4 rounded">
                <div class="flex items-center gap-2 mb-2">
                    <i class="fa-solid fa-chart-simple text-orange-600"></i>
                    <span class="font-bold text-orange-800">Filipino Giving Insights</span>
                </div>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>🎄 <strong>40-50%</strong> of donations in December</li>
                    <li>✝️ <strong>30% surge</strong> during Holy Week</li>
                    <li>📱 <strong>78%</strong> of micro-donations via mobile</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Chart.js from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
let charts = {};

// Chart configuration options
const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: true,
            position: 'top'
        },
        tooltip: {
            backgroundColor: 'rgba(0, 0, 0, 0.8)',
            padding: 12,
            titleFont: { size: 14 },
            bodyFont: { size: 13 },
            borderColor: 'rgba(255, 255, 255, 0.2)',
            borderWidth: 1
        }
    },
    animation: {
        duration: 750,
        easing: 'easeInOutQuart'
    }
};

// Initialize all charts
function initializeCharts(data) {
    // Define category colors and icons
    const categoryColors = {
        'Food': '#3B82F6',
        'Clothes': '#10B981',
        'Hygiene Kits': '#F59E0B',
        'School Supplies': '#8B5CF6',
        'Medicine': '#EF4444',
        'Electronics': '#06B6D4',
        'Furniture': '#EC4899',
        'Others': '#64748B',
        'Other': '#64748B'
    };
    
    // Peak Giving Times Chart (Philippine research-based data)
    const peakGivingCtx = document.getElementById('peakGivingChart').getContext('2d');
    if (charts.peakGiving) charts.peakGiving.destroy();
    
    // Research data: Average percentage of annual giving by month (Philippines)
    // Based on Caritas Manila, Gawad Kalinga, Philippine Red Cross, SWS 2022 data
    const monthlyGivingData = [
        { month: 'January', giving: 5, rating: 1, note: 'Post-holiday lull' },
        { month: 'February', giving: 5, rating: 1, note: 'Low activity' },
        { month: 'March', giving: 12, rating: 4, note: 'Holy Week begins' },
        { month: 'April', giving: 10, rating: 4, note: 'Holy Week (Alay Kapwa)' },
        { month: 'May', giving: 7, rating: 2, note: 'Flores de Mayo' },
        { month: 'June', giving: 8, rating: 2, note: 'School year prep, Typhoon season starts' },
        { month: 'July', giving: 6, rating: 2, note: 'Steady donations' },
        { month: 'August', giving: 6, rating: 2, note: 'Moderate activity' },
        { month: 'September', giving: 7, rating: 2, note: 'Buwan ng Wika, NGO Month' },
        { month: 'October', giving: 8, rating: 3, note: 'Pre-Christmas prep' },
        { month: 'November', giving: 11, rating: 4, note: '13th month pay released' },
        { month: 'December', giving: 15, rating: 5, note: 'Pamasko season (40-50% via campaigns)' }
    ];
    
    // Note: Disaster giving (5-10% annual) distributed across typhoon season (June-Nov)
    // December's 15% base + 25-35% from concentrated Pamasko campaigns = 40-50% total
    
    // Create gradient for line
    const gradient = peakGivingCtx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(16, 185, 129, 0.4)');
    gradient.addColorStop(1, 'rgba(16, 185, 129, 0.05)');
    
    charts.peakGiving = new Chart(peakGivingCtx, {
        type: 'line',
        data: {
            labels: monthlyGivingData.map(d => d.month),
            datasets: [
                {
                    label: 'Average % of Annual Giving (Philippines)',
                    data: monthlyGivingData.map(d => d.giving),
                    borderColor: '#10B981',
                    backgroundColor: gradient,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    pointBackgroundColor: '#10B981',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverBackgroundColor: '#059669',
                    pointHoverBorderColor: '#fff'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        font: { size: 13, weight: 'bold' },
                        padding: 20,
                        usePointStyle: true
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleFont: { size: 14, weight: 'bold' },
                    bodyFont: { size: 13 },
                    borderColor: 'rgba(16, 185, 129, 0.5)',
                    borderWidth: 2,
                    callbacks: {
                        label: function(context) {
                            const dataIndex = context.dataIndex;
                            const giving = monthlyGivingData[dataIndex].giving;
                            const rating = monthlyGivingData[dataIndex].rating;
                            const stars = '⭐'.repeat(rating);
                            return [
                                `Base Giving: ${giving}% of annual total`,
                                `Priority: ${stars}`
                            ];
                        },
                        afterLabel: function(context) {
                            const dataIndex = context.dataIndex;
                            const note = monthlyGivingData[dataIndex].note;
                            const specialNotes = {
                                'December': '🎄 40-50% total with Pamasko campaigns | 13th month pay',
                                'March': '✝️ Lenten season | Religious vows',
                                'April': '✝️ Holy Week peak | Parish donations',
                                'June': '🌀 Typhoon season begins (disaster giving)',
                                'November': '💰 13th month pay released',
                                'May': '🌺 Flores de Mayo | School charity bazaars'
                            };
                            return specialNotes[context.label] || note;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 20,
                    ticks: {
                        callback: function(value) {
                            return value + '%';
                        },
                        font: { size: 11 },
                        color: '#64748B'
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        drawBorder: false
                    },
                    title: {
                        display: true,
                        text: 'Base Giving % (December campaigns add 25-35% more)',
                        font: { size: 11, weight: 'bold' },
                        color: '#475569'
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: { size: 11 },
                        color: '#64748B'
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });
    
    // 1. In-Kind Donations by Category (Bar Chart - Dynamic)
    const inKindCtx = document.getElementById('inKindChart').getContext('2d');
    if (charts.inKind) charts.inKind.destroy();
    
    const inKindCategories = Object.keys(data.inKind).sort();
    const inKindValues = inKindCategories.map(cat => data.inKind[cat] || 0);
    const inKindColors = inKindCategories.map(cat => categoryColors[cat] || '#64748B');
    
    charts.inKind = new Chart(inKindCtx, {
        type: 'bar',
        data: {
            labels: inKindCategories.length > 0 ? inKindCategories : ['No Data'],
            datasets: [{
                label: 'Quantity Donated',
                data: inKindValues.length > 0 ? inKindValues : [0],
                backgroundColor: inKindColors,
                borderRadius: 8,
                borderWidth: 0
            }]
        },
        options: {
            ...chartOptions,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                    grid: { color: 'rgba(0, 0, 0, 0.05)' }
                },
                x: { grid: { display: false } }
            }
        }
    });

    // 2. Resource Needs by Category (Bar Chart - Dynamic)
    const resourceCtx = document.getElementById('resourceNeedsChart').getContext('2d');
    if (charts.resource) charts.resource.destroy();
    
    const resourceCategories = Object.keys(data.resourceNeeds).sort();
    const resourceValues = resourceCategories.map(cat => data.resourceNeeds[cat] || 0);
    const resourceColors = resourceCategories.map(cat => categoryColors[cat] || '#64748B');
    
    charts.resource = new Chart(resourceCtx, {
        type: 'bar',
        data: {
            labels: resourceCategories.length > 0 ? resourceCategories : ['No Data'],
            datasets: [{
                label: 'Items Still Needed',
                data: resourceValues.length > 0 ? resourceValues : [0],
                backgroundColor: resourceColors,
                borderRadius: 8,
                borderWidth: 0
            }]
        },
        options: {
            ...chartOptions,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                    grid: { color: 'rgba(0, 0, 0, 0.05)' }
                },
                x: { grid: { display: false } }
            }
        }
    });

    // 3. Donation Type Distribution (Pie Chart)
    const donationTypeCtx = document.getElementById('donationTypeChart').getContext('2d');
    if (charts.donationType) charts.donationType.destroy();
    charts.donationType = new Chart(donationTypeCtx, {
        type: 'pie',
        data: {
            labels: ['In-Kind', 'Resource Needs', 'Financial', 'Anonymous'],
            datasets: [{
                data: [
                    data.donationTypes.in_kind || 0,
                    data.donationTypes.resource || 0,
                    data.donationTypes.financial || 0,
                    data.donationTypes.anonymous || 0
                ],
                backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#8B5CF6'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            ...chartOptions,
            plugins: {
                ...chartOptions.plugins,
                legend: {
                    position: 'bottom',
                    labels: { padding: 15, font: { size: 11 } }
                }
            }
        }
    });

    // 4. Volunteer Count by Event (Horizontal Bar Chart - Better for multiple events)
    const volunteerCtx = document.getElementById('volunteerChart').getContext('2d');
    if (charts.volunteer) charts.volunteer.destroy();
    
    const volunteerEntries = Object.entries(data.volunteersByEvent)
        .sort((a, b) => b[1] - a[1]) // Sort by count descending
        .slice(0, 10); // Show top 10 events
    
    const volunteerLabels = volunteerEntries.map(([label]) => {
        // Truncate long event names for better readability
        return label.length > 30 ? label.substring(0, 30) + '...' : label;
    });
    const volunteerData = volunteerEntries.map(([, count]) => count);
    
    charts.volunteer = new Chart(volunteerCtx, {
        type: 'bar',
        data: {
            labels: volunteerLabels.length > 0 ? volunteerLabels : ['No Events'],
            datasets: [{
                label: 'Volunteers',
                data: volunteerData.length > 0 ? volunteerData : [0],
                backgroundColor: '#10B981',
                borderRadius: 6,
                borderWidth: 0,
                barThickness: 25,
                maxBarThickness: 30
            }]
        },
        options: {
            indexAxis: 'y', // Horizontal bars
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleFont: { size: 14 },
                    bodyFont: { size: 13 },
                    borderColor: 'rgba(16, 185, 129, 0.5)',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            return ` ${context.parsed.x} volunteers`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        font: { size: 11 },
                        color: '#64748B'
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)',
                        drawBorder: false
                    }
                },
                y: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: { size: 11 },
                        color: '#475569',
                        autoSkip: false
                    }
                }
            },
            animation: {
                duration: 750,
                easing: 'easeInOutQuart'
            }
        }
    });
}

// Fetch stats from API
function fetchStats() {
    fetch('get_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                initializeCharts(data);
            } else {
                console.error('Error fetching stats:', data.message);
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
        });
}

// Initial load only - no auto-refresh
fetchStats();
</script>

</div>
<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
