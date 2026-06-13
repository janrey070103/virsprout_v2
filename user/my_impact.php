<?php
// My Impact - View Transparency Reports
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php';

$user_id = $_SESSION['user_id'];

// Fetch user's donations with transparency reports
try {
    $stmt = $pdo->prepare(
        "SELECT 
            d.id,
            d.donation_type,
            d.category,
            d.item_name,
            d.quantity,
            d.unit_of_measurement,
            d.amount,
            d.status,
            d.created_at,
            dur.id as report_id,
            dur.used_for,
            dur.usage_description,
            dur.distribution_date,
            dur.location,
            dur.event_id,
            dur.program_name,
            dur.num_beneficiaries,
            dur.beneficiary_type,
            dur.impact_description,
            dur.photos,
            e.title as event_title
         FROM donations d
         LEFT JOIN donation_usage_reports dur ON d.id = dur.donation_id
         LEFT JOIN events e ON dur.event_id = e.id
         WHERE d.user_id = ? AND d.archived = 0
         ORDER BY dur.created_at DESC, d.created_at DESC"
    );
    $stmt->execute([$user_id]);
    $donations = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("My Impact fetch error: " . $e->getMessage());
    $donations = [];
}

// Separate donations with and without reports
$donations_with_reports = [];
$donations_without_reports = [];

foreach ($donations as $donation) {
    if ($donation['report_id']) {
        $donations_with_reports[] = $donation;
    } else {
        $donations_without_reports[] = $donation;
    }
}

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-800 mb-2">
            <i class="fa-solid fa-heart text-accent"></i> My Impact
        </h1>
        <p class="text-slate-600">See how your donations are making a difference in the community</p>
    </div>

    <!-- Statistics Overview -->
    <?php if (!empty($donations_with_reports)): ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm mb-1">Donations with Reports</p>
                        <p class="text-4xl font-bold"><?php echo count($donations_with_reports); ?></p>
                    </div>
                    <i class="fa-solid fa-file-contract text-5xl opacity-20"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm mb-1">People Helped</p>
                        <p class="text-4xl font-bold">
                            <?php 
                            $total_beneficiaries = array_sum(array_column($donations_with_reports, 'num_beneficiaries'));
                            echo number_format($total_beneficiaries);
                            ?>
                        </p>
                    </div>
                    <i class="fa-solid fa-users text-5xl opacity-20"></i>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm mb-1">Total Donations</p>
                        <p class="text-4xl font-bold"><?php echo count($donations); ?></p>
                    </div>
                    <i class="fa-solid fa-hand-holding-heart text-5xl opacity-20"></i>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tab Navigation -->
    <div class="mb-6 flex flex-wrap gap-2">
        <button onclick="filterReports('with-reports')" class="filter-btn active px-4 py-2 rounded-lg font-semibold transition" data-filter="with-reports">
            <i class="fa-solid fa-file-contract"></i> With Transparency Reports (<?php echo count($donations_with_reports); ?>)
        </button>
        <button onclick="filterReports('without-reports')" class="filter-btn px-4 py-2 rounded-lg font-semibold transition" data-filter="without-reports">
            <i class="fa-solid fa-clock"></i> Pending Reports (<?php echo count($donations_without_reports); ?>)
        </button>
    </div>

    <!-- Donations WITH Reports -->
    <div id="with-reports-section" class="reports-section">
        <?php if (empty($donations_with_reports)): ?>
            <div class="bg-white rounded-xl shadow-md p-12 text-center">
                <i class="fa-solid fa-file-circle-xmark text-slate-300 text-6xl mb-4"></i>
                <h3 class="text-xl font-semibold text-slate-700 mb-2">No Transparency Reports Yet</h3>
                <p class="text-slate-600 mb-6">Your donations are being processed. Transparency reports will appear here once they're created by our team.</p>
                <a href="donate.php" class="inline-block bg-accent text-white px-6 py-3 rounded-lg font-semibold hover:bg-orange-600 transition">
                    <i class="fa-solid fa-hand-holding-heart"></i> Make Another Donation
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($donations_with_reports as $donation): ?>
                    <?php
                    $photos = json_decode($donation['photos'], true) ?: [];
                    
                    // Determine donation title
                    if ($donation['donation_type'] === 'financial') {
                        $donation_title = 'Financial Donation - ₱' . number_format($donation['amount'], 2);
                    } else {
                        $donation_title = $donation['item_name'] . ' (' . $donation['quantity'] . ' ' . $donation['unit_of_measurement'] . ')';
                    }
                    ?>
                    
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-xl transition">
                        <!-- Header -->
                        <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white p-6">
                            <div class="flex items-start justify-between">
                                <div>
                                    <h3 class="text-2xl font-bold mb-2"><?php echo htmlspecialchars($donation_title); ?></h3>
                                    <p class="text-purple-100 text-sm">
                                        <i class="fa-solid fa-calendar"></i> Donated on <?php echo date('M d, Y', strtotime($donation['created_at'])); ?>
                                    </p>
                                </div>
                                <span class="px-4 py-2 bg-white/20 rounded-full text-sm font-semibold">
                                    <i class="fa-solid fa-check-circle"></i> Report Available
                                </span>
                            </div>
                        </div>
                        
                        <!-- Content -->
                        <div class="p-6">
                            <!-- Usage Title -->
                            <div class="mb-6">
                                <h4 class="text-xl font-bold text-purple-800 mb-2">
                                    <i class="fa-solid fa-bullseye"></i> <?php echo htmlspecialchars($donation['used_for']); ?>
                                </h4>
                                <?php if ($donation['distribution_date'] || $donation['location']): ?>
                                    <div class="flex flex-wrap gap-4 text-sm text-slate-600">
                                        <?php if ($donation['distribution_date']): ?>
                                            <span>
                                                <i class="fa-solid fa-calendar-check text-purple-600"></i>
                                                <?php echo date('M d, Y', strtotime($donation['distribution_date'])); ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($donation['location']): ?>
                                            <span>
                                                <i class="fa-solid fa-location-dot text-purple-600"></i>
                                                <?php echo htmlspecialchars($donation['location']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Usage Description -->
                            <?php if ($donation['usage_description']): ?>
                                <div class="mb-6">
                                    <h5 class="font-semibold text-slate-800 mb-2">
                                        <i class="fa-solid fa-align-left text-purple-600"></i> How it was used:
                                    </h5>
                                    <p class="text-slate-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($donation['usage_description'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Impact Metrics -->
                            <?php if ($donation['num_beneficiaries'] > 0 || $donation['beneficiary_type']): ?>
                                <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                                    <h5 class="font-semibold text-green-800 mb-3">
                                        <i class="fa-solid fa-chart-line"></i> Impact Metrics
                                    </h5>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <?php if ($donation['num_beneficiaries'] > 0): ?>
                                            <div class="flex items-center gap-3">
                                                <div class="w-12 h-12 bg-green-500 rounded-full flex items-center justify-center text-white">
                                                    <i class="fa-solid fa-users text-xl"></i>
                                                </div>
                                                <div>
                                                    <p class="text-2xl font-bold text-green-800"><?php echo number_format($donation['num_beneficiaries']); ?></p>
                                                    <p class="text-xs text-green-600">People Helped</p>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($donation['beneficiary_type']): ?>
                                            <div class="flex items-center gap-3">
                                                <div class="w-12 h-12 bg-green-500 rounded-full flex items-center justify-center text-white">
                                                    <i class="fa-solid fa-user-tag text-xl"></i>
                                                </div>
                                                <div>
                                                    <p class="text-lg font-bold text-green-800"><?php echo htmlspecialchars($donation['beneficiary_type']); ?></p>
                                                    <p class="text-xs text-green-600">Beneficiary Type</p>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Impact Description -->
                            <?php if ($donation['impact_description']): ?>
                                <div class="bg-purple-50 border border-purple-200 rounded-lg p-4 mb-6">
                                    <h5 class="font-semibold text-purple-800 mb-2">
                                        <i class="fa-solid fa-heart"></i> The Impact You Made:
                                    </h5>
                                    <p class="text-purple-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($donation['impact_description'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Program/Event Link -->
                            <?php if ($donation['program_name'] || $donation['event_title']): ?>
                                <div class="mb-6">
                                    <h5 class="font-semibold text-slate-800 mb-2">
                                        <i class="fa-solid fa-link text-purple-600"></i> Program/Event:
                                    </h5>
                                    <div class="flex flex-wrap gap-2">
                                        <?php if ($donation['program_name']): ?>
                                            <span class="inline-flex items-center gap-2 px-4 py-2 bg-blue-100 text-blue-800 rounded-lg">
                                                <i class="fa-solid fa-folder"></i>
                                                <?php echo htmlspecialchars($donation['program_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($donation['event_title']): ?>
                                            <span class="inline-flex items-center gap-2 px-4 py-2 bg-green-100 text-green-800 rounded-lg">
                                                <i class="fa-solid fa-calendar-days"></i>
                                                <?php echo htmlspecialchars($donation['event_title']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Photos -->
                            <?php if (!empty($photos)): ?>
                                <div>
                                    <h5 class="font-semibold text-slate-800 mb-3">
                                        <i class="fa-solid fa-camera text-purple-600"></i> Photo Evidence:
                                    </h5>
                                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                                        <?php foreach ($photos as $photo): ?>
                                            <div class="group relative overflow-hidden rounded-lg shadow-md hover:shadow-xl transition cursor-pointer"
                                                 onclick="openPhotoModal('<?php echo SITE_URL; ?>/uploads/transparency/<?php echo htmlspecialchars($photo); ?>')">
                                                <img src="<?php echo SITE_URL; ?>/uploads/transparency/<?php echo htmlspecialchars($photo); ?>" 
                                                     alt="Impact Photo" 
                                                     class="w-full h-48 object-cover group-hover:scale-110 transition duration-300">
                                                <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition flex items-center justify-center">
                                                    <i class="fa-solid fa-search-plus text-white text-3xl opacity-0 group-hover:opacity-100 transition"></i>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Footer -->
                        <div class="bg-slate-50 px-6 py-4 border-t border-slate-200">
                            <p class="text-center text-slate-600">
                                <i class="fa-solid fa-hands-holding-heart text-accent"></i>
                                <strong>Thank you for your generous donation!</strong> Your contribution is making a real difference in people's lives.
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Donations WITHOUT Reports -->
    <div id="without-reports-section" class="reports-section hidden">
        <?php if (empty($donations_without_reports)): ?>
            <div class="bg-white rounded-xl shadow-md p-12 text-center">
                <i class="fa-solid fa-check-circle text-green-500 text-6xl mb-4"></i>
                <h3 class="text-xl font-semibold text-slate-700 mb-2">All Donations Have Reports!</h3>
                <p class="text-slate-600">Great! All your donations have transparency reports.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($donations_without_reports as $donation): ?>
                    <?php
                    // Determine donation title
                    if ($donation['donation_type'] === 'financial') {
                        $donation_title = 'Financial Donation - ₱' . number_format($donation['amount'], 2);
                    } else {
                        $donation_title = $donation['item_name'] . ' (' . $donation['quantity'] . ' ' . $donation['unit_of_measurement'] . ')';
                    }
                    
                    // Status colors
                    $statusColors = [
                        'pending' => 'bg-yellow-100 text-yellow-700',
                        'received' => 'bg-purple-100 text-purple-700',
                        'used' => 'bg-blue-100 text-blue-700',
                        'completed' => 'bg-green-100 text-green-700'
                    ];
                    $statusColor = $statusColors[$donation['status']] ?? 'bg-slate-100 text-slate-700';
                    ?>
                    
                    <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <h4 class="text-lg font-semibold text-slate-800 mb-1"><?php echo htmlspecialchars($donation_title); ?></h4>
                                <p class="text-sm text-slate-600">
                                    <i class="fa-solid fa-calendar"></i> Donated on <?php echo date('M d, Y', strtotime($donation['created_at'])); ?>
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold <?php echo $statusColor; ?>">
                                    <?php echo ucfirst($donation['status']); ?>
                                </span>
                                <p class="text-xs text-slate-500 mt-2">
                                    <i class="fa-solid fa-clock"></i> Report pending
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <p class="text-blue-800 text-sm">
                    <i class="fa-solid fa-info-circle"></i>
                    <strong>Note:</strong> Transparency reports will be added by our admin team once your donations have been distributed and used. Thank you for your patience!
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Photo Modal -->
<div id="photoModal" class="hidden fixed inset-0 bg-black bg-opacity-90 z-50 flex items-center justify-center p-4" onclick="closePhotoModal()">
    <button onclick="closePhotoModal()" class="absolute top-4 right-4 text-white hover:text-slate-300 text-4xl z-10">
        <i class="fa-solid fa-times"></i>
    </button>
    <img id="photoModalImg" src="" alt="Full Size Photo" class="max-w-full max-h-full rounded-lg shadow-2xl">
</div>

<script>
// Filter reports
function filterReports(type) {
    const sections = document.querySelectorAll('.reports-section');
    const buttons = document.querySelectorAll('.filter-btn');
    
    // Update button states
    buttons.forEach(btn => {
        if (btn.dataset.filter === type) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
    
    // Show/hide sections
    if (type === 'with-reports') {
        document.getElementById('with-reports-section').classList.remove('hidden');
        document.getElementById('without-reports-section').classList.add('hidden');
    } else {
        document.getElementById('with-reports-section').classList.add('hidden');
        document.getElementById('without-reports-section').classList.remove('hidden');
    }
}

// Photo modal
function openPhotoModal(imageSrc) {
    event.stopPropagation();
    document.getElementById('photoModalImg').src = imageSrc;
    document.getElementById('photoModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closePhotoModal() {
    document.getElementById('photoModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
}

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePhotoModal();
    }
});
</script>

<style>
/* Filter buttons */
.filter-btn {
    background: white;
    color: #64748b;
    border: 2px solid #e2e8f0;
}

.filter-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}

.filter-btn.active {
    background: #8B5CF6;
    color: white;
    border-color: #8B5CF6;
}

/* Animations */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.reports-section {
    animation: fadeIn 0.3s ease-in;
}
</style>

<?php include '../templates/footer_user.php'; ?>
