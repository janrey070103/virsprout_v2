<?php
// User Home
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php'; // Secure authentication check - blocks admins

// Validate session integrity - if critical session data is missing, force re-login
if (!isset($_SESSION['user_name']) || !isset($_SESSION['user_email']) || empty($_SESSION['user_name']) || empty($_SESSION['user_email'])) {
    // Session is incomplete - destroy and redirect to login
    session_destroy();
    header('Location: auth/login.php?session_invalid=1');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Fetch recent activities (donations and volunteer registrations)
try {
    // Get recent donations
    $stmt = $pdo->prepare(
        "SELECT 'donation' as activity_type, 
                donation_type, 
                category, 
                item_name, 
                quantity, 
                unit_of_measurement, 
                amount, 
                status, 
                created_at 
         FROM donations 
         WHERE user_id = ? AND archived = 0 
         ORDER BY created_at DESC 
         LIMIT 5"
    );
    $stmt->execute([$user_id]);
    $donations = $stmt->fetchAll();
    
    // Get recent volunteer registrations
    $stmt = $pdo->prepare(
        "SELECT 'volunteer' as activity_type, 
                v.volunteer_type, 
                v.organization_name, 
                v.num_members, 
                v.status, 
                v.created_at, 
                e.title as event_title, 
                e.start_date as event_date 
         FROM volunteers v 
         LEFT JOIN events e ON v.event_id = e.id 
         WHERE v.user_id = ? 
         ORDER BY v.created_at DESC 
         LIMIT 5"
    );
    $stmt->execute([$user_id]);
    $volunteers = $stmt->fetchAll();
    
    // Merge and sort activities by date
    $activities = array_merge($donations, $volunteers);
    usort($activities, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    // Limit to 3 most recent for home page preview
    $activities = array_slice($activities, 0, 3);
    
} catch (PDOException $e) {
    error_log("Recent activities fetch error: " . $e->getMessage());
    $activities = [];
}

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-primary to-blue-600 text-white rounded-2xl p-8 mb-8 shadow-lg">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center">
                <i class="fa-solid fa-user text-3xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h1>
                <p class="text-blue-100 mt-1">
                    <i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($user_email); ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <a href="donate.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition transform hover:-translate-y-1">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-accent bg-opacity-10 rounded-full flex items-center justify-center">
                    <i class="fa-solid fa-hand-holding-dollar text-accent text-2xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-800">Make a Donation</h3>
                    <p class="text-sm text-slate-600">Support our cause</p>
                </div>
            </div>
        </a>

        <a href="volunteer.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition transform hover:-translate-y-1">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-success bg-opacity-10 rounded-full flex items-center justify-center">
                    <i class="fa-solid fa-hand-holding-heart text-success text-2xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-800">Volunteer</h3>
                    <p class="text-sm text-slate-600">Join upcoming events</p>
                </div>
            </div>
        </a>

        <a href="updates.php" class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition transform hover:-translate-y-1">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-primary bg-opacity-10 rounded-full flex items-center justify-center">
                    <i class="fa-solid fa-newspaper text-primary text-2xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-slate-800">Latest Updates</h3>
                    <p class="text-sm text-slate-600">Stay informed</p>
                </div>
            </div>
        </a>
    </div>

    <!-- Recent Activity -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-2xl font-bold text-slate-800 mb-4">
            <i class="fa-solid fa-clock-rotate-left text-primary"></i> Your Recent Activity
        </h2>
        
        <?php if (empty($activities)): ?>
            <div class="text-center py-12 text-slate-500">
                <i class="fa-solid fa-inbox text-6xl text-slate-300 mb-4"></i>
                <p>No recent activity to display</p>
                <p class="text-sm mt-2">Start by making a donation or volunteering for an event!</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($activities as $activity): ?>
                    <?php if ($activity['activity_type'] === 'donation'): ?>
                        <!-- Donation Activity -->
                        <div class="flex items-start gap-4 p-4 bg-gradient-to-r from-blue-50 to-white rounded-lg border border-blue-100 hover:shadow-md transition">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-accent bg-opacity-20 rounded-full flex items-center justify-center">
                                    <i class="fa-solid fa-hand-holding-dollar text-accent text-xl"></i>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                                            <span>Donation</span>
                                            <span class="px-2 py-0.5 text-xs rounded-full <?php 
                                                echo $activity['status'] === 'completed' ? 'bg-green-100 text-green-700' : 
                                                    ($activity['status'] === 'received' ? 'bg-purple-100 text-purple-700' : 
                                                    ($activity['status'] === 'used' ? 'bg-blue-100 text-blue-700' : 'bg-yellow-100 text-yellow-700')); 
                                            ?>">
                                                <?php echo ucfirst($activity['status']); ?>
                                            </span>
                                        </h3>
                                        <div class="mt-1 space-y-1">
                                            <?php if ($activity['donation_type'] === 'financial'): ?>
                                                <p class="text-sm text-slate-600">
                                                    <i class="fa-solid fa-peso-sign text-success"></i>
                                                    <strong>₱<?php echo number_format($activity['amount'], 2); ?></strong>
                                                    <span class="text-slate-500">- Financial Donation</span>
                                                </p>
                                            <?php else: ?>
                                                <p class="text-sm text-slate-600">
                                                    <i class="fa-solid fa-box text-primary"></i>
                                                    <strong><?php echo htmlspecialchars($activity['item_name'] ?? 'Item'); ?></strong>
                                                    <?php if ($activity['quantity']): ?>
                                                        <span class="text-slate-500">
                                                            - <?php echo $activity['quantity']; ?> <?php echo htmlspecialchars($activity['unit_of_measurement'] ?? ''); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </p>
                                                <p class="text-xs text-slate-500">
                                                    <i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($activity['category'] ?? 'N/A'); ?>
                                                    <span class="mx-1">•</span>
                                                    <i class="fa-solid fa-layer-group"></i> <?php echo ucfirst(str_replace('-', ' ', $activity['donation_type'])); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-right flex-shrink-0">
                                        <p class="text-xs text-slate-500">
                                            <i class="fa-solid fa-clock"></i>
                                            <?php echo date('M d, Y', strtotime($activity['created_at'])); ?>
                                        </p>
                                        <p class="text-xs text-slate-400">
                                            <?php echo date('g:i A', strtotime($activity['created_at'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    <?php else: ?>
                        <!-- Volunteer Activity -->
                        <div class="flex items-start gap-4 p-4 bg-gradient-to-r from-green-50 to-white rounded-lg border border-green-100 hover:shadow-md transition">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-success bg-opacity-20 rounded-full flex items-center justify-center">
                                    <i class="fa-solid fa-hand-holding-heart text-success text-xl"></i>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                                            <span>Volunteer Registration</span>
                                            <span class="px-2 py-0.5 text-xs rounded-full <?php 
                                                echo $activity['status'] === 'approved' ? 'bg-green-100 text-green-700' : 
                                                    ($activity['status'] === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700'); 
                                            ?>">
                                                <?php echo ucfirst($activity['status']); ?>
                                            </span>
                                        </h3>
                                        <div class="mt-1 space-y-1">
                                            <p class="text-sm text-slate-600">
                                                <i class="fa-solid fa-calendar-days text-primary"></i>
                                                <strong><?php echo htmlspecialchars($activity['event_title'] ?? 'Event'); ?></strong>
                                            </p>
                                            <?php if ($activity['event_date']): ?>
                                                <p class="text-xs text-slate-500">
                                                    <i class="fa-solid fa-calendar"></i> Event Date: <?php echo date('M d, Y', strtotime($activity['event_date'])); ?>
                                                </p>
                                            <?php endif; ?>
                                            <p class="text-xs text-slate-500">
                                                <?php if ($activity['volunteer_type'] === 'organization'): ?>
                                                    <i class="fa-solid fa-building"></i> Organization: <?php echo htmlspecialchars($activity['organization_name']); ?>
                                                    <?php if ($activity['num_members']): ?>
                                                        <span class="mx-1">•</span>
                                                        <i class="fa-solid fa-users"></i> <?php echo $activity['num_members']; ?> members
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <i class="fa-solid fa-user"></i> Individual Volunteer
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right flex-shrink-0">
                                        <p class="text-xs text-slate-500">
                                            <i class="fa-solid fa-clock"></i>
                                            <?php echo date('M d, Y', strtotime($activity['created_at'])); ?>
                                        </p>
                                        <p class="text-xs text-slate-400">
                                            <?php echo date('g:i A', strtotime($activity['created_at'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            
            <!-- View More Link -->
            <div class="mt-6 text-center">
                <a href="recent_activities.php" class="inline-flex items-center gap-2 text-primary hover:text-blue-700 font-semibold transition">
                    <span>View All Activities</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../templates/footer_user.php'; ?>
