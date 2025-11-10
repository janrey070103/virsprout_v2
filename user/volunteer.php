<?php
// User Volunteer
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php'; // Secure authentication check - blocks admins

$user_id = $_SESSION['user_id'];

// Fetch active events with volunteer status (exclude cancelled and finished events)
try {
    $stmt = $pdo->prepare(
        "SELECT e.*, 
                (SELECT COUNT(*) FROM volunteers WHERE event_id = e.id AND user_id = ?) as is_joined,
                (SELECT status FROM volunteers WHERE event_id = e.id AND user_id = ?) as join_status,
                (SELECT SUM(
                    CASE 
                        WHEN volunteer_type = 'organization' THEN COALESCE(num_members, 1)
                        ELSE 1
                    END
                ) FROM volunteers WHERE event_id = e.id AND status = 'approved') as approved_count
         FROM events e 
         WHERE e.archived = 0 AND e.status IN ('upcoming', 'ongoing')
         ORDER BY e.start_date ASC"
    );
    $stmt->execute([$user_id, $user_id]);
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Events fetch error: " . $e->getMessage());
    $events = [];
}

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-800 mb-2">
            <i class="fa-solid fa-hand-holding-heart text-success"></i> Volunteer Opportunities
        </h1>
        <p class="text-slate-600">Join our community events and make a difference!</p>
    </div>

    <!-- Success/Error Messages -->
    <div id="message-container" class="hidden mb-6"></div>

    <!-- Events Grid -->
    <?php if (empty($events)): ?>
        <div class="bg-white rounded-xl shadow-md p-12 text-center">
            <i class="fa-solid fa-calendar-xmark text-slate-300 text-6xl mb-4"></i>
            <h3 class="text-xl font-semibold text-slate-700 mb-2">No Active Events</h3>
            <p class="text-slate-600">There are no volunteer opportunities at the moment. Check back later!</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($events as $event): ?>
                <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition-all duration-300 hover:scale-105" data-event-id="<?php echo $event['id']; ?>">
                    <!-- Event Image -->
                    <div class="relative h-48 overflow-hidden">
                        <?php 
                        // Check for image1 or image_path
                        $eventImage = $event['image1'] ?? $event['image_path'] ?? null;
                        if ($eventImage && file_exists(__DIR__ . '/../uploads/events/' . $eventImage)): 
                        ?>
                            <img src="<?php echo SITE_URL; ?>/uploads/events/<?php echo htmlspecialchars($eventImage); ?>" 
                                 alt="<?php echo htmlspecialchars($event['title']); ?>" 
                                 class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full bg-gradient-to-br from-success to-green-400 flex items-center justify-center">
                                <i class="fa-solid fa-calendar-days text-white text-6xl opacity-50"></i>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Status Badge -->
                        <?php if ($event['is_joined']): ?>
                            <div class="absolute top-3 right-3">
                                <?php if ($event['join_status'] === 'approved'): ?>
                                    <span class="bg-success text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg">
                                        <i class="fa-solid fa-check-circle"></i> Joined
                                    </span>
                                <?php elseif ($event['join_status'] === 'pending'): ?>
                                    <span class="bg-yellow-500 text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg">
                                        <i class="fa-solid fa-clock"></i> Pending
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Event Content -->
                    <div class="p-5">
                        <h3 class="text-primary text-lg font-bold mb-2 line-clamp-2">
                            <?php echo htmlspecialchars($event['title']); ?>
                        </h3>
                        
                        <p class="text-slate-600 text-sm mb-4 line-clamp-3">
                            <?php echo htmlspecialchars($event['description'] ?? 'No description available'); ?>
                        </p>
                        
                        <!-- Event Details -->
                        <div class="space-y-2 mb-4">
                            <?php if ($event['start_date']): ?>
                                <div class="flex items-center gap-2 text-sm text-slate-600">
                                    <i class="fa-solid fa-calendar text-accent"></i>
                                    <span><?php echo date('M d, Y', strtotime($event['start_date'])); ?></span>
                                </div>
                                <div class="flex items-center gap-2 text-sm text-slate-600">
                                    <i class="fa-solid fa-clock text-accent"></i>
                                    <span><?php echo date('g:i A', strtotime($event['start_date'])); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($event['location']): ?>
                                <div class="flex items-center gap-2 text-sm text-slate-600">
                                    <i class="fa-solid fa-location-dot text-accent"></i>
                                    <span class="line-clamp-1"><?php echo htmlspecialchars($event['location']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Volunteer Progress Bar -->
                        <?php 
                        $capacity = $event['capacity'] ?? 0;
                        $approved_volunteers = $event['approved_count'] ?? 0;
                        $percentage = $capacity > 0 ? min(100, ($approved_volunteers / $capacity) * 100) : 0;
                        $remaining = $capacity > 0 ? max(0, $capacity - $approved_volunteers) : 0;
                        $is_full = $capacity > 0 && $approved_volunteers >= $capacity;
                        ?>
                        
                        <?php if ($capacity > 0): ?>
                            <div class="mb-4">
                                <div class="flex justify-between items-center text-xs mb-1">
                                    <span class="text-slate-600 font-semibold">
                                        <i class="fa-solid fa-users text-success"></i> Volunteers
                                    </span>
                                    <span class="<?php echo $is_full ? 'text-red-600' : 'text-success'; ?> font-bold">
                                        <?php echo $approved_volunteers; ?> / <?php echo $capacity; ?>
                                    </span>
                                </div>
                                <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                                    <div class="<?php echo $is_full ? 'bg-red-500' : 'bg-gradient-to-r from-success to-green-400'; ?> h-full transition-all duration-500" 
                                         style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    <?php if ($is_full): ?>
                                        <i class="fa-solid fa-exclamation-circle text-red-500"></i> Event is full
                                    <?php else: ?>
                                        <i class="fa-solid fa-info-circle"></i> <?php echo $remaining; ?> spots remaining
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Action Button -->
                        <?php if ($event['is_joined']): ?>
                            <button disabled class="w-full bg-slate-300 text-slate-600 px-4 py-3 rounded-lg font-semibold cursor-not-allowed">
                                <i class="fa-solid fa-check-circle"></i> 
                                <?php echo $event['join_status'] === 'approved' ? 'Already Joined' : 'Registration Pending'; ?>
                            </button>
                        <?php elseif ($is_full): ?>
                            <button disabled class="w-full bg-red-100 text-red-600 px-4 py-3 rounded-lg font-semibold cursor-not-allowed border border-red-300">
                                <i class="fa-solid fa-ban"></i> Event Full
                            </button>
                        <?php else: ?>
                            <button onclick="openVolunteerModal(<?php echo $event['id']; ?>, '<?php echo addslashes($event['title']); ?>')" 
                                    class="volunteer-btn w-full bg-success text-white px-4 py-3 rounded-lg font-semibold hover:bg-green-700 transition shadow-md hover:shadow-lg hover:scale-105">
                                <i class="fa-solid fa-handshake"></i> Volunteer Now
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Volunteer Modal -->
<div id="volunteerModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-success to-green-600 text-white px-6 py-4 flex justify-between items-center">
            <h3 class="text-xl font-bold">
                <i class="fa-solid fa-handshake"></i> Volunteer Registration
            </h3>
            <button onclick="closeVolunteerModal()" class="text-white hover:text-gray-200 text-2xl">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
        
        <form id="volunteerForm" class="p-6" onsubmit="submitVolunteer(event)">
            <input type="hidden" id="modal_event_id" name="event_id">
            
            <div class="mb-4 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <p class="text-sm text-blue-800">
                    <i class="fa-solid fa-info-circle"></i> 
                    Event: <strong id="modal_event_title"></strong>
                </p>
            </div>
            
            <!-- Volunteer Type Selection -->
            <div class="mb-6">
                <label class="block text-slate-700 font-semibold mb-3">
                    <i class="fa-solid fa-users text-success"></i> Volunteer As
                </label>
                <div class="grid grid-cols-2 gap-4">
                    <label class="relative cursor-pointer">
                        <input type="radio" name="volunteer_type" value="individual" checked 
                               onchange="toggleOrganizationFields()" 
                               class="peer sr-only">
                        <div class="border-2 border-slate-300 rounded-lg p-4 text-center peer-checked:border-success peer-checked:bg-green-50 transition">
                            <i class="fa-solid fa-user text-3xl text-slate-600 peer-checked:text-success mb-2"></i>
                            <p class="font-semibold text-slate-700">Individual</p>
                        </div>
                    </label>
                    <label class="relative cursor-pointer">
                        <input type="radio" name="volunteer_type" value="organization" 
                               onchange="toggleOrganizationFields()" 
                               class="peer sr-only">
                        <div class="border-2 border-slate-300 rounded-lg p-4 text-center peer-checked:border-success peer-checked:bg-green-50 transition">
                            <i class="fa-solid fa-building text-3xl text-slate-600 peer-checked:text-success mb-2"></i>
                            <p class="font-semibold text-slate-700">Organization</p>
                        </div>
                    </label>
                </div>
            </div>
            
            <!-- Organization Fields (Hidden by default) -->
            <div id="organization_fields" class="hidden space-y-4 mb-6 bg-orange-50 border border-orange-200 rounded-lg p-4">
                <h4 class="font-semibold text-orange-900 mb-3">
                    <i class="fa-solid fa-building"></i> Organization Details
                </h4>
                
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        Organization Name
                    </label>
                    <input type="text" 
                           id="organization_name" 
                           name="organization_name" 
                           placeholder="Enter organization name"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
                
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        Number of Members
                    </label>
                    <input type="number" 
                           id="num_members" 
                           name="num_members" 
                           placeholder="How many people will volunteer?"
                           min="1"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
                
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        Organization Type
                    </label>
                    <select id="organization_type" 
                            name="organization_type"
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                        <option value="">Select Type</option>
                        <option value="Non-Profit Organization">Non-Profit Organization</option>
                        <option value="Corporate/Business">Corporate/Business</option>
                        <option value="Educational Institution">Educational Institution</option>
                        <option value="Religious Group">Religious Group</option>
                        <option value="Community Group">Community Group</option>
                        <option value="Student Organization">Student Organization</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            
            <!-- Submit Button -->
            <div class="flex gap-3">
                <button type="button" 
                        onclick="closeVolunteerModal()" 
                        class="flex-1 bg-slate-200 text-slate-700 px-6 py-3 rounded-lg font-semibold hover:bg-slate-300 transition">
                    <i class="fa-solid fa-times"></i> Cancel
                </button>
                <button type="submit" 
                        id="submitBtn"
                        class="flex-1 bg-success text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-700 transition shadow-md hover:shadow-lg">
                    <i class="fa-solid fa-paper-plane"></i> Submit Application
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Open Volunteer Modal
function openVolunteerModal(eventId, eventTitle) {
    document.getElementById('modal_event_id').value = eventId;
    document.getElementById('modal_event_title').textContent = eventTitle;
    document.getElementById('volunteerModal').classList.remove('hidden');
    document.getElementById('volunteerModal').classList.add('flex');
    document.body.style.overflow = 'hidden';
}

// Close Volunteer Modal
function closeVolunteerModal() {
    document.getElementById('volunteerModal').classList.add('hidden');
    document.getElementById('volunteerModal').classList.remove('flex');
    document.getElementById('volunteerForm').reset();
    toggleOrganizationFields(); // Reset organization fields visibility
    document.body.style.overflow = 'auto';
}

// Toggle Organization Fields
function toggleOrganizationFields() {
    const volunteerType = document.querySelector('input[name="volunteer_type"]:checked').value;
    const orgFields = document.getElementById('organization_fields');
    const orgName = document.getElementById('organization_name');
    const numMembers = document.getElementById('num_members');
    const orgType = document.getElementById('organization_type');
    
    if (volunteerType === 'organization') {
        orgFields.classList.remove('hidden');
        orgName.required = true;
        numMembers.required = true;
        orgType.required = true;
    } else {
        orgFields.classList.add('hidden');
        orgName.required = false;
        numMembers.required = false;
        orgType.required = false;
        orgName.value = '';
        numMembers.value = '';
        orgType.value = '';
    }
}

// Submit Volunteer Form
function submitVolunteer(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const submitBtn = document.getElementById('submitBtn');
    const messageContainer = document.getElementById('message-container');
    
    // Disable submit button
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting...';
    
    // AJAX Request
    fetch('modules/volunteer_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showMessage('success', data.message);
            
            // Close modal
            closeVolunteerModal();
            
            // Reload page to update volunteer status
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            // Show error message
            showMessage('error', data.message);
            
            // Re-enable button
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Submit Application';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('error', 'An error occurred. Please try again.');
        
        // Re-enable button
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Submit Application';
    });
}

// Show Message Function
function showMessage(type, message) {
    const container = document.getElementById('message-container');
    const bgColor = type === 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700';
    const icon = type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
    
    container.className = `${bgColor} border px-4 py-3 rounded-lg mb-6 flex items-center gap-2 animate-fade-in`;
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

// Close modal on outside click
document.getElementById('volunteerModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeVolunteerModal();
    }
});
</script>

<style>
/* Line clamp for text truncation */
.line-clamp-1 {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<?php include '../templates/footer_user.php'; ?>
