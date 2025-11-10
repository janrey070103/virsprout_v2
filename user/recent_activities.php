<?php
// Recent Activities - Volunteer Registrations
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php';

$user_id = $_SESSION['user_id'];

// Fetch user's volunteer registrations with event details
try {
    $stmt = $pdo->prepare(
        "SELECT v.*, e.title as event_title, e.start_date, e.location, e.image_path
         FROM volunteers v
         INNER JOIN events e ON v.event_id = e.id
         WHERE v.user_id = ?
         ORDER BY v.created_at DESC"
    );
    $stmt->execute([$user_id]);
    $volunteer_activities = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Volunteer activities fetch error: " . $e->getMessage());
    $volunteer_activities = [];
}

// Fetch user's donation history (in-kind and resource needs)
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
            d.preferred_date,
            d.request_type,
            d.created_at,
            rn.title as resource_title,
            rn.category as resource_category
         FROM donations d
         LEFT JOIN resource_needs rn ON d.donation_type = 'resource-need' AND d.item_name = rn.title
         WHERE d.user_id = ? AND d.archived = 0
         ORDER BY d.created_at DESC"
    );
    $stmt->execute([$user_id]);
    $donation_activities = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Donation activities fetch error: " . $e->getMessage());
    $donation_activities = [];
}

// Merge and sort all activities by created_at
$all_activities = [];

// Add volunteers with type marker
foreach ($volunteer_activities as $volunteer) {
    $volunteer['activity_type'] = 'volunteer';
    $all_activities[] = $volunteer;
}

// Add donations with type marker
foreach ($donation_activities as $donation) {
    $donation['activity_type'] = 'donation';
    $all_activities[] = $donation;
}

// Sort by created_at DESC
usort($all_activities, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-800 mb-2">
            <i class="fa-solid fa-clock-rotate-left text-primary"></i> Recent Activities
        </h1>
        <p class="text-slate-600">View your volunteer registrations and donation history</p>
    </div>

    <!-- Filter Tabs -->
    <div class="mb-6 flex flex-wrap gap-2">
        <button onclick="filterActivities('all')" class="filter-btn active px-4 py-2 rounded-lg font-semibold transition" data-filter="all">
            <i class="fa-solid fa-list"></i> All Activities
        </button>
        <button onclick="filterActivities('volunteer')" class="filter-btn px-4 py-2 rounded-lg font-semibold transition" data-filter="volunteer">
            <i class="fa-solid fa-handshake"></i> Volunteers (<?php echo count($volunteer_activities); ?>)
        </button>
        <button onclick="filterActivities('donation')" class="filter-btn px-4 py-2 rounded-lg font-semibold transition" data-filter="donation">
            <i class="fa-solid fa-hand-holding-heart"></i> Donations (<?php echo count($donation_activities); ?>)
        </button>
    </div>

    <!-- Success/Error Messages -->
    <div id="message-container" class="hidden mb-6"></div>

    <!-- Activities List -->
    <?php if (empty($all_activities)): ?>
        <div class="bg-white rounded-xl shadow-md p-12 text-center">
            <i class="fa-solid fa-inbox text-slate-300 text-6xl mb-4"></i>
            <h3 class="text-xl font-semibold text-slate-700 mb-2">No Activities Yet</h3>
            <p class="text-slate-600 mb-6">You haven't made any donations or volunteer registrations.</p>
            <div class="flex gap-3 justify-center">
                <a href="donate.php" class="inline-block bg-accent text-white px-6 py-3 rounded-lg font-semibold hover:bg-orange-600 transition">
                    <i class="fa-solid fa-hand-holding-heart"></i> Make a Donation
                </a>
                <a href="volunteer.php" class="inline-block bg-success text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-700 transition">
                    <i class="fa-solid fa-handshake"></i> Volunteer
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="space-y-4" id="activities-container">
            <?php foreach ($all_activities as $activity): ?>
                <?php if ($activity['activity_type'] === 'volunteer'): ?>
                    <!-- VOLUNTEER ACTIVITY CARD -->
                <?php
                    // Determine status badge
                    $statusBadge = '';
                    $statusColor = '';
                    $canCancel = false;
                    
                    switch($activity['status']) {
                        case 'pending':
                            $statusBadge = '<i class="fa-solid fa-clock"></i> Awaiting Confirmation';
                            $statusColor = 'bg-yellow-100 text-yellow-800 border-yellow-300';
                            $canCancel = true;
                            break;
                        case 'approved':
                            $statusBadge = '<i class="fa-solid fa-check-circle"></i> Accepted';
                            $statusColor = 'bg-green-100 text-green-800 border-green-300';
                            $canCancel = false;
                            break;
                        case 'rejected':
                            $statusBadge = '<i class="fa-solid fa-times-circle"></i> Declined';
                            $statusColor = 'bg-red-100 text-red-800 border-red-300';
                            $canCancel = true;
                            break;
                        default:
                            $statusBadge = '<i class="fa-solid fa-question-circle"></i> Unknown';
                            $statusColor = 'bg-slate-100 text-slate-800 border-slate-300';
                    }
                ?>
                
                <div class="activity-card volunteer-card bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition" data-volunteer-id="<?php echo $activity['id']; ?>" data-activity-type="volunteer">
                    <div class="md:flex">
                        <!-- Event Image -->
                        <div class="md:w-48 h-48 md:h-auto relative overflow-hidden">
                            <?php if ($activity['image_path'] && file_exists(__DIR__ . '/../uploads/events/' . $activity['image_path'])): ?>
                                <img src="<?php echo SITE_URL; ?>/uploads/events/<?php echo htmlspecialchars($activity['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($activity['event_title']); ?>" 
                                     class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-success to-green-400 flex items-center justify-center">
                                    <i class="fa-solid fa-calendar-days text-white text-5xl opacity-50"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Content -->
                        <div class="flex-1 p-6">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="text-xl font-bold text-primary mb-1">
                                        <?php echo htmlspecialchars($activity['event_title']); ?>
                                    </h3>
                                    <p class="text-sm text-slate-500">
                                        <i class="fa-solid fa-clock"></i> Registered on <?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?>
                                    </p>
                                </div>
                                
                                <!-- Status Badge -->
                                <span class="<?php echo $statusColor; ?> border px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap">
                                    <?php echo $statusBadge; ?>
                                </span>
                            </div>
                            
                            <!-- Event Details -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                                <?php if ($activity['start_date']): ?>
                                    <div class="flex items-center gap-2 text-sm text-slate-600">
                                        <i class="fa-solid fa-calendar text-accent"></i>
                                        <span><?php echo date('M d, Y', strtotime($activity['start_date'])); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($activity['location']): ?>
                                    <div class="flex items-center gap-2 text-sm text-slate-600">
                                        <i class="fa-solid fa-location-dot text-accent"></i>
                                        <span><?php echo htmlspecialchars($activity['location']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="flex items-center gap-2 text-sm text-slate-600">
                                    <i class="fa-solid fa-user text-success"></i>
                                    <span class="capitalize"><?php echo htmlspecialchars($activity['volunteer_type']); ?></span>
                                </div>
                                
                                <?php if ($activity['volunteer_type'] === 'organization'): ?>
                                    <div class="flex items-center gap-2 text-sm text-slate-600">
                                        <i class="fa-solid fa-building text-success"></i>
                                        <span><?php echo htmlspecialchars($activity['organization_name']); ?></span>
                                    </div>
                                    <div class="flex items-center gap-2 text-sm text-slate-600">
                                        <i class="fa-solid fa-users text-success"></i>
                                        <span><?php echo $activity['num_members']; ?> members</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-sm text-slate-600">
                                        <i class="fa-solid fa-tag text-success"></i>
                                        <span><?php echo htmlspecialchars($activity['organization_type']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="flex gap-3">
                                <?php if ($canCancel): ?>
                                    <button onclick="cancelVolunteer(<?php echo $activity['id']; ?>, '<?php echo addslashes($activity['event_title']); ?>')" 
                                            class="cancel-btn bg-red-500 text-white px-4 py-2 rounded-lg font-semibold hover:bg-red-600 transition text-sm">
                                        <i class="fa-solid fa-times"></i> Cancel Registration
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($activity['status'] === 'rejected' || $activity['status'] === 'approved'): ?>
                                    <a href="volunteer.php" 
                                       class="bg-success text-white px-4 py-2 rounded-lg font-semibold hover:bg-green-700 transition text-sm">
                                        <i class="fa-solid fa-eye"></i> View Other Events
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php else: ?>
                    <!-- DONATION ACTIVITY CARD -->
                    <?php
                        // Determine donation type display
                        $donationType = ucfirst(str_replace('-', ' ', $activity['donation_type']));
                        
                        // Determine status badge
                        $statusBadge = '';
                        $statusColor = '';
                        
                        switch($activity['status']) {
                            case 'pending':
                                $statusBadge = '<i class="fa-solid fa-clock"></i> Pending Review';
                                $statusColor = 'bg-yellow-100 text-yellow-800 border-yellow-300';
                                break;
                            case 'received':
                                $statusBadge = '<i class="fa-solid fa-box-open"></i> Received';
                                $statusColor = 'bg-purple-100 text-purple-800 border-purple-300';
                                break;
                            case 'used':
                                $statusBadge = '<i class="fa-solid fa-check"></i> Used';
                                $statusColor = 'bg-blue-100 text-blue-800 border-blue-300';
                                break;
                            case 'completed':
                                $statusBadge = '<i class="fa-solid fa-check-double"></i> Completed';
                                $statusColor = 'bg-green-100 text-green-800 border-green-300';
                                break;
                            default:
                                $statusBadge = '<i class="fa-solid fa-question-circle"></i> Unknown';
                                $statusColor = 'bg-slate-100 text-slate-800 border-slate-300';
                        }
                        
                        // Category icon
                        $category_icons = [
                            'Food' => 'fa-utensils',
                            'Clothes' => 'fa-shirt',
                            'Hygiene Kits' => 'fa-soap',
                            'School Supplies' => 'fa-book',
                            'Medicine' => 'fa-pills',
                            'Electronics' => 'fa-laptop',
                            'Furniture' => 'fa-couch',
                            'Others' => 'fa-box'
                        ];
                        $categoryIcon = $category_icons[$activity['category']] ?? 'fa-tag';
                    ?>
                    
                    <div class="activity-card donation-card bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition" data-activity-type="donation">
                        <div class="md:flex">
                            <!-- Icon Section -->
                            <div class="md:w-48 h-48 md:h-auto relative overflow-hidden">
                                <div class="w-full h-full bg-gradient-to-br from-accent to-orange-400 flex items-center justify-center">
                                    <i class="fa-solid fa-hand-holding-heart text-white text-5xl opacity-50"></i>
                                </div>
                            </div>
                            
                            <!-- Content -->
                            <div class="flex-1 p-6">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <h3 class="text-xl font-bold text-accent mb-1">
                                            <?php if ($activity['donation_type'] === 'financial'): ?>
                                                Financial Donation - ₱<?php echo number_format($activity['amount'], 2); ?>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($activity['item_name']); ?>
                                            <?php endif; ?>
                                        </h3>
                                        <p class="text-sm text-slate-500">
                                            <i class="fa-solid fa-clock"></i> Donated on <?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?>
                                        </p>
                                    </div>
                                    
                                    <!-- Status Badge -->
                                    <span class="<?php echo $statusColor; ?> border px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap">
                                        <?php echo $statusBadge; ?>
                                    </span>
                                </div>
                                
                                <!-- Donation Details -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                                    <div class="flex items-center gap-2 text-sm text-slate-600">
                                        <i class="fa-solid fa-layer-group text-accent"></i>
                                        <span class="font-semibold"><?php echo $donationType; ?></span>
                                    </div>
                                    
                                    <?php if ($activity['donation_type'] !== 'financial'): ?>
                                        <div class="flex items-center gap-2 text-sm text-slate-600">
                                            <i class="fa-solid <?php echo $categoryIcon; ?> text-accent"></i>
                                            <span><?php echo htmlspecialchars($activity['category']); ?></span>
                                        </div>
                                        
                                        <?php if ($activity['quantity']): ?>
                                            <div class="flex items-center gap-2 text-sm text-slate-600">
                                                <i class="fa-solid fa-hashtag text-accent"></i>
                                                <span><?php echo $activity['quantity']; ?> <?php echo htmlspecialchars($activity['unit_of_measurement'] ?? 'units'); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php if ($activity['preferred_date']): ?>
                                        <div class="flex items-center gap-2 text-sm text-slate-600">
                                            <i class="fa-solid fa-calendar text-accent"></i>
                                            <span><?php echo date('M d, Y', strtotime($activity['preferred_date'])); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($activity['request_type']): ?>
                                        <div class="flex items-center gap-2 text-sm text-slate-600">
                                            <i class="fa-solid fa-truck text-accent"></i>
                                            <span class="capitalize"><?php echo str_replace('-', ' ', $activity['request_type']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="flex gap-3">
                                    <?php if ($activity['status'] === 'pending'): ?>
                                        <span class="text-sm text-slate-600">
                                            <i class="fa-solid fa-info-circle"></i> Your donation is being reviewed by our team.
                                        </span>
                                    <?php elseif ($activity['status'] === 'completed'): ?>
                                        <span class="text-sm text-green-600 font-semibold">
                                            <i class="fa-solid fa-heart"></i> Thank you for your generous contribution!
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
// Filter Activities
function filterActivities(type) {
    const allCards = document.querySelectorAll('.activity-card');
    const filterBtns = document.querySelectorAll('.filter-btn');
    
    // Update button states
    filterBtns.forEach(btn => {
        if (btn.dataset.filter === type) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
    
    // Filter cards
    allCards.forEach(card => {
        if (type === 'all') {
            card.style.display = '';
        } else {
            const activityType = card.dataset.activityType;
            card.style.display = activityType === type ? '' : 'none';
        }
    });
}

// Cancel Volunteer Registration
function cancelVolunteer(volunteerId, eventTitle) {
    if (!confirm(`Are you sure you want to cancel your volunteer registration for "${eventTitle}"?\n\nYou can register again later.`)) {
        return;
    }
    
    const card = document.querySelector(`[data-volunteer-id="${volunteerId}"]`);
    const cancelBtn = card.querySelector('.cancel-btn');
    
    // Disable button
    if (cancelBtn) {
        cancelBtn.disabled = true;
        cancelBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Cancelling...';
    }
    
    // AJAX Request
    fetch('modules/volunteer_action.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=cancel&volunteer_id=${volunteerId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showMessage('success', data.message);
            
            // Remove card with animation
            card.style.opacity = '0';
            card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                card.remove();
                
                // Check if no more activities
                const remainingCards = document.querySelectorAll('[data-volunteer-id]');
                if (remainingCards.length === 0) {
                    location.reload();
                }
            }, 300);
        } else {
            // Show error message
            showMessage('error', data.message);
            
            // Re-enable button
            if (cancelBtn) {
                cancelBtn.disabled = false;
                cancelBtn.innerHTML = '<i class="fa-solid fa-times"></i> Cancel Registration';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('error', 'An error occurred. Please try again.');
        
        // Re-enable button
        if (cancelBtn) {
            cancelBtn.disabled = false;
            cancelBtn.innerHTML = '<i class="fa-solid fa-times"></i> Cancel Registration';
        }
    });
}

// Show Message Function
function showMessage(type, message) {
    const container = document.getElementById('message-container');
    const bgColor = type === 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700';
    const icon = type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
    
    container.className = `${bgColor} border px-4 py-3 rounded-lg mb-6 flex items-center gap-2`;
    container.innerHTML = `
        <i class="fa-solid ${icon}"></i>
        <span>${message}</span>
    `;
    
    // Scroll to top
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        container.classList.add('hidden');
    }, 5000);
}
</script>

<style>
/* Smooth transitions */
.activity-card {
    transition: opacity 0.3s, transform 0.3s;
}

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
    background: #3B82F6;
    color: white;
    border-color: #3B82F6;
}

/* Volunteer card marker */
.volunteer-card {
    border-left: 4px solid #10B981;
}

/* Donation card marker */
.donation-card {
    border-left: 4px solid #F59E0B;
}
</style>

<?php include '../templates/footer_user.php'; ?>
