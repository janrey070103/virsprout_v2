<?php
// User Volunteer
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php'; // Secure authentication check - blocks admins

$user_id = $_SESSION['user_id'];

// Fetch user's individual volunteer profile (most recent registration with age and classification)
$volunteer_profile = null;
try {
    $stmt = $pdo->prepare(
        "SELECT individual_age, classification 
         FROM volunteers 
         WHERE user_id = ? AND volunteer_type = 'individual' 
         AND individual_age IS NOT NULL AND classification IS NOT NULL 
         ORDER BY created_at DESC LIMIT 1"
    );
    $stmt->execute([$user_id]);
    $volunteer_profile = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Volunteer profile fetch error: " . $e->getMessage());
}

// DSS recommendation function - matches events based on classification, age, AND event type
function getDSSRecommendations($pdo, $user_id, $classification, $age, $events) {
    $recommendations = [];
    
    // Safety check for empty or null events
    if (empty($events) || !is_array($events)) {
        return $recommendations;
    }
    
    // Event Type Classification Keywords
    $eventTypeKeywords = [
        // Social/Celebration Events - Use inviting language
        'celebration' => ['party', 'celebration', 'christmas', 'birthday', 'anniversary', 'fiesta', 'festival', 
                          'holiday', 'thanksgiving', 'easter', 'new year', 'valentines', 'halloween', 
                          'graduation', 'reunion', 'gathering', 'dinner', 'lunch', 'breakfast', 'banquet'],
        // Service-Oriented Events - Use "We Need You" language  
        'service' => ['volunteer', 'outreach', 'mission', 'relief', 'disaster', 'rebuild', 'repair', 
                      'construction', 'medical', 'dental', 'clinic', 'feeding', 'distribution', 
                      'cleanup', 'planting', 'farming', 'teaching', 'tutoring', 'training'],
        // Fundraising Events - Use supportive language
        'fundraising' => ['fundraising', 'fundraiser', 'charity', 'donation', 'drive', 'campaign', 
                          'auction', 'raffle', 'benefit', 'gala', 'concert', 'show'],
        // Educational Events - Use learning-focused language
        'educational' => ['seminar', 'workshop', 'training', 'learning', 'education', 'school', 
                          'tutorial', 'class', 'lecture', 'orientation']
    ];
    
    // Classification-based keywords mapping to event categories/descriptions
    $classificationKeywords = [
        // Healthcare
        'doctor' => ['medical', 'health', 'clinic', 'hospital', 'care', 'wellness', 'checkup', 'mission'],
        'nurse' => ['medical', 'health', 'clinic', 'hospital', 'care', 'wellness', 'mission'],
        'pharmacist' => ['medical', 'health', 'medicine', 'drug', 'pharmacy'],
        'dentist' => ['dental', 'health', 'teeth', 'oral', 'medical', 'mission'],
        'therapist' => ['therapy', 'mental', 'health', 'wellness', 'counseling'],
        
        // Education
        'teacher' => ['education', 'school', 'learning', 'training', 'youth', 'children', 'tutorial', 'teaching'],
        'professor' => ['education', 'training', 'seminar', 'workshop', 'learning', 'lecture'],
        'tutor' => ['education', 'learning', 'youth', 'children', 'school', 'tutorial'],
        
        // Trades/Manual
        'carpenter' => ['construction', 'building', 'house', 'habitat', 'repair', 'rebuild', 'mission'],
        'electrician' => ['electrical', 'construction', 'installation', 'repair', 'wiring', 'mission'],
        'plumber' => ['plumbing', 'construction', 'water', 'installation', 'repair', 'mission'],
        'farmer' => ['agriculture', 'farming', 'food', 'garden', 'plant', 'harvest', 'feeding', 'farm'],
        'mechanic' => ['vehicle', 'repair', 'maintenance', 'transport'],
        
        // Social Services
        'social worker' => ['community', 'outreach', 'family', 'children', 'support', 'welfare', 'mission'],
        'counselor' => ['mental', 'support', 'counseling', 'youth', 'family'],
        
        // Food Service
        'chef' => ['food', 'feeding', 'kitchen', 'cooking', 'nutrition', 'meal', 'dinner', 'lunch'],
        'cook' => ['food', 'feeding', 'kitchen', 'cooking', 'meal', 'dinner', 'lunch'],
        
        // General
        'student' => ['youth', 'education', 'community', 'outreach', 'volunteer', 'learning'],
        'engineer' => ['construction', 'technical', 'building', 'infrastructure', 'repair'],
        'driver' => ['transport', 'delivery', 'logistics', 'distribution', 'relief'],
        
        // Entertainment/Arts
        'musician' => ['music', 'concert', 'show', 'performance', 'celebration', 'party', 'entertainment'],
        'artist' => ['art', 'creative', 'decoration', 'design', 'celebration', 'party'],
        'photographer' => ['photo', 'documentation', 'celebration', 'party', 'event'],
        
        // Administrative
        'accountant' => ['fundraising', 'finance', 'donation', 'campaign', 'charity'],
        'manager' => ['organization', 'coordination', 'planning', 'event', 'logistics'],
    ];
    
    // Age-based suitability
    $ageGroup = 'adult'; // 26-59
    if ($age < 18) $ageGroup = 'youth';
    elseif ($age >= 18 && $age <= 25) $ageGroup = 'young_adult';
    elseif ($age >= 60) $ageGroup = 'senior';
    
    $classificationLower = strtolower(trim($classification));
    
    foreach ($events as $event) {
        $score = 0;
        $matchReasons = [];
        
        $eventTitle = strtolower($event['title'] ?? '');
        $eventDesc = strtolower($event['description'] ?? '');
        $eventCategory = strtolower($event['category'] ?? '');
        $eventText = $eventTitle . ' ' . $eventDesc . ' ' . $eventCategory;
        
        // Detect Event Type for context-sensitive messaging
        $eventType = 'general'; // default
        $eventTypeScore = 0;
        
        foreach ($eventTypeKeywords as $type => $keywords) {
            $typeMatchCount = 0;
            foreach ($keywords as $keyword) {
                if (stripos($eventText, $keyword) !== false) {
                    $typeMatchCount++;
                }
            }
            if ($typeMatchCount > $eventTypeScore) {
                $eventTypeScore = $typeMatchCount;
                $eventType = $type;
            }
        }
        
        // Check classification matches
        $keywords = $classificationKeywords[$classificationLower] ?? [];
        
        // Direct profession keyword match (highest priority)
        $classWords = explode(' ', $classificationLower);
        foreach ($classWords as $word) {
            if (strlen($word) >= 3 && stripos($eventText, $word) !== false) {
                $score += 20;
                $matchReasons[] = "Your expertise as a {$classification} is valuable here";
                break;
            }
        }
        
        // Classification keyword matching
        foreach ($keywords as $keyword) {
            if (stripos($eventText, $keyword) !== false) {
                $score += 12;
                $matchReasons[] = "Event involves {$keyword} activities";
            }
        }
        
        // Event type-based scoring
        if ($eventType === 'celebration') {
            // Social events - good for community building
            $score += 5;
            if ($ageGroup === 'youth' || $ageGroup === 'young_adult') {
                $score += 3;
                $matchReasons[] = "Great social opportunity";
            }
        } elseif ($eventType === 'service') {
            // Service events - core volunteer work
            $score += 8;
            $matchReasons[] = "Community service opportunity";
        } elseif ($eventType === 'fundraising') {
            // Fundraising - support needed
            $score += 6;
            $matchReasons[] = "Support our fundraising efforts";
        } elseif ($eventType === 'educational') {
            // Educational - knowledge sharing
            $score += 7;
            if (in_array($classificationLower, ['teacher', 'professor', 'tutor', 'student'])) {
                $score += 5;
                $matchReasons[] = "Your educational background fits";
            }
        }
        
        // Age suitability scoring
        if ($ageGroup === 'youth') {
            if (stripos($eventText, 'youth') !== false || stripos($eventText, 'children') !== false) {
                $score += 6;
                $matchReasons[] = "Youth-friendly event";
            }
            if ($eventType === 'celebration') {
                $score += 3; // Young people often enjoy social events
            }
        }
        if ($ageGroup === 'young_adult') {
            if (stripos($eventText, 'community') !== false || $eventType === 'service') {
                $score += 5;
                $matchReasons[] = "Great for active volunteers";
            }
        }
        if ($ageGroup === 'senior') {
            if (stripos($eventText, 'community') !== false || stripos($eventText, 'outreach') !== false) {
                $score += 6;
                $matchReasons[] = "Your experience is valued";
            }
            if ($eventType === 'educational') {
                $score += 4; // Seniors often good at mentoring
                $matchReasons[] = "Share your wisdom";
            }
        }
        
        // Category bonus
        if (stripos($eventCategory, 'volunteer drive') !== false) {
            $score += 4;
        }
        if (stripos($eventCategory, 'community') !== false) {
            $score += 3;
        }
        
        if ($score > 0) {
            $event['dss_score'] = $score;
            $event['dss_event_type'] = $eventType;
            $event['dss_reasons'] = array_unique(array_slice($matchReasons, 0, 3)); // Limit to 3 reasons
            $recommendations[] = $event;
        }
    }
    
    // Sort by score (highest first)
    usort($recommendations, function($a, $b) {
        return $b['dss_score'] - $a['dss_score'];
    });
    
    return $recommendations;
}

// Fetch active events with volunteer status (exclude cancelled and completed events)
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

// Get DSS recommendations if user has a profile (must be after events are fetched)
$dss_recommendations = [];
if ($volunteer_profile && !empty($events)) {
    $dss_recommendations = getDSSRecommendations(
        $pdo, 
        $user_id, 
        $volunteer_profile['classification'], 
        $volunteer_profile['individual_age'], 
        $events
    );
}

// Fetch all events where the user has applied as volunteer (including completed events)
try {
    $stmt = $pdo->prepare(
        "SELECT e.*, 
                v.status as volunteer_status,
                v.volunteer_type,
                v.organization_name,
                v.created_at as applied_at,
                (SELECT SUM(
                    CASE 
                        WHEN volunteer_type = 'organization' THEN COALESCE(num_members, 1)
                        ELSE 1
                    END
                ) FROM volunteers WHERE event_id = e.id AND status = 'approved') as approved_count
         FROM volunteers v
         JOIN events e ON v.event_id = e.id
         WHERE v.user_id = ? AND e.archived = 0
         ORDER BY e.start_date DESC"
    );
    $stmt->execute([$user_id]);
    $my_volunteer_events = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("My volunteer events fetch error: " . $e->getMessage());
    $my_volunteer_events = [];
}

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 mb-2">
                <i class="fa-solid fa-hand-holding-heart text-success"></i> Volunteer Opportunities
            </h1>
            <p class="text-slate-600">Join our community events and make a difference!</p>
        </div>
        
        <?php if ($volunteer_profile && !empty($dss_recommendations)): ?>
        <!-- DSS Toggle Button -->
        <div class="flex items-center gap-3">
            <div id="dss-profile-info" class="hidden md:block text-xs text-slate-500 text-right">
                <div><i class="fa-solid fa-briefcase text-primary"></i> <?php echo htmlspecialchars($volunteer_profile['classification']); ?></div>
                <div><i class="fa-solid fa-id-badge text-accent"></i> <?php echo $volunteer_profile['individual_age']; ?> years old</div>
            </div>
            <button id="dss-toggle-btn" 
                    onclick="toggleDSSMode()" 
                    class="flex items-center gap-2 bg-gradient-to-r from-green-500 to-emerald-600 text-white px-5 py-3 rounded-xl font-semibold shadow-lg hover:shadow-xl hover:scale-105 transition-all">
                <i class="fa-solid fa-clipboard-check"></i>
                <span id="dss-btn-text">For You</span>
            </button>
        </div>
        <?php endif; ?>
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
        <!-- DSS Recommendations Container (Hidden by default) -->
        <div id="dss-recommendations-container" class="hidden mb-6">
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200 rounded-xl p-4 mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-clipboard-check text-white text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-green-900">Recommended Opportunities For You</h3>
                        <p class="text-sm text-green-700">Based on your skills as <strong><?php echo htmlspecialchars($volunteer_profile['classification'] ?? 'N/A'); ?></strong> (Age: <?php echo $volunteer_profile['individual_age'] ?? 'N/A'; ?>)</p>
                    </div>
                </div>
            </div>
            <div id="dss-recommendations-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- DSS recommendations will be rendered here by JavaScript -->
            </div>
        </div>
        
        <!-- Regular Events Grid -->
        <div id="events-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($events as $event): ?>
                <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition-all duration-300 hover:scale-105 flex flex-col" data-event-id="<?php echo $event['id']; ?>">
                    <!-- Event Image -->
                    <div class="relative h-48 overflow-hidden flex-shrink-0">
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
                        
                        <!-- Status Badges (Joined + Finished) -->
                        <?php
                        // Determine if event is finished for visual ribbon
                        $event_status = $event['status'] ?? 'upcoming';
                        $event_end_ts = !empty($event['end_date']) ? strtotime($event['end_date']) : null;
                        $today_ts = strtotime(date('Y-m-d'));
                        $is_finished_ribbon = in_array($event_status, ['completed', 'cancelled'], true)
                            || ($event_end_ts !== null && $event_end_ts < $today_ts);
                        ?>

                        <?php if ($is_finished_ribbon): ?>
                            <div class="absolute top-3 left-3">
                                <span class="bg-slate-700 bg-opacity-90 text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg">
                                    <i class="fa-solid fa-flag-checkered"></i> Completed
                                </span>
                            </div>
                        <?php endif; ?>

                        <?php if ($event['is_joined']): ?>
                            <div class="absolute top-3 right-3">
                                <?php if ($event['join_status'] === 'approved'): ?>
                                    <span class="bg-success text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg">
                                        <i class="fa-solid fa-check-circle"></i> Accepted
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
                    <div class="p-5 flex flex-col flex-grow">
                        <!-- Fixed height title (2 lines max) -->
                        <h3 class="text-primary text-lg font-bold mb-2 line-clamp-2 h-14">
                            <?php echo htmlspecialchars($event['title']); ?>
                        </h3>
                        
                        <!-- Fixed height description (3 lines max) -->
                        <p class="text-slate-600 text-sm mb-4 line-clamp-3 h-16">
                            <?php echo htmlspecialchars($event['description'] ?? 'No description available'); ?>
                        </p>
                        
                        <!-- Fixed height event details section -->
                        <div class="space-y-2 mb-4 h-20">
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
                        $no_volunteers_needed = $capacity <= 0; // Zero or negative means no volunteers

                        // Determine if event is finished (completed/cancelled or past end date)
                        $event_status = $event['status'] ?? 'upcoming';
                        $event_end_ts = !empty($event['end_date']) ? strtotime($event['end_date']) : null;
                        $today_ts = strtotime(date('Y-m-d'));
                        $is_finished = in_array($event_status, ['completed', 'cancelled'], true)
                            || ($event_end_ts !== null && $event_end_ts < $today_ts);
                        ?>
                        
                        <!-- Fixed height container for progress bar to maintain consistency -->
                        <div class="mb-4 h-16">
                            <?php if ($capacity > 0): ?>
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
                            <?php else: ?>
                                <!-- No volunteers needed -->
                                <div class="flex items-center justify-center h-full">
                                    <p class="text-xs text-slate-400 italic">
                                        <i class="fa-solid fa-user-slash"></i> No volunteers needed
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Spacer to push buttons to bottom -->
                        <div class="flex-grow"></div>
                        
                        <!-- Action Button -->
                        <div class="flex gap-2 mt-auto">
                            <!-- View Event Button -->
                            <button onclick="openEventDetailsModal(<?php echo htmlspecialchars(json_encode($event), ENT_QUOTES, 'UTF-8'); ?>)" 
                                    class="flex-1 bg-primary text-white px-4 py-3 rounded-lg font-semibold hover:bg-blue-700 transition shadow-md hover:shadow-lg">
                                <i class="fa-solid fa-eye"></i> View Event
                            </button>
                            
                            <!-- Volunteer Button Logic -->
                            <?php if ($no_volunteers_needed): ?>
                                <!-- No volunteers needed - Disabled button -->
                                <button disabled class="flex-1 bg-slate-200 text-slate-500 px-4 py-3 rounded-lg font-semibold cursor-not-allowed">
                                    <i class="fa-solid fa-user-slash"></i> Not Accepting
                                </button>
                            <?php elseif ($event['is_joined']): ?>
                                <!-- Already joined -->
                                <button disabled class="flex-1 bg-slate-300 text-slate-600 px-4 py-3 rounded-lg font-semibold cursor-not-allowed">
                                    <i class="fa-solid fa-check-circle"></i> 
                                    <?php echo $event['join_status'] === 'approved' ? 'Accepted' : 'Pending'; ?>
                                </button>
                            <?php elseif ($is_finished): ?>
                                <!-- Event is finished - Disabled button -->
                                <button disabled class="flex-1 bg-slate-200 text-slate-500 px-4 py-3 rounded-lg font-semibold cursor-not-allowed">
                                    <i class="fa-solid fa-flag-checkered"></i> Event Completed
                                </button>
                            <?php elseif ($is_full): ?>
                                <!-- Event is full -->
                                <button disabled class="flex-1 bg-red-100 text-red-600 px-4 py-3 rounded-lg font-semibold cursor-not-allowed border border-red-300">
                                    <i class="fa-solid fa-ban"></i> Full
                                </button>
                            <?php else: ?>
                                <!-- Can volunteer -->
                                <button onclick="openVolunteerModal(<?php echo $event['id']; ?>, '<?php echo addslashes($event['title']); ?>')" 
                                        class="volunteer-btn flex-1 bg-success text-white px-4 py-3 rounded-lg font-semibold hover:bg-green-700 transition shadow-md hover:shadow-lg">
                                    <i class="fa-solid fa-handshake"></i> Volunteer
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- My Volunteer Applications Section -->
    <?php if (!empty($my_volunteer_events)): ?>
    <div class="mt-12">
        <h2 class="text-2xl font-bold text-slate-800 mb-6">
            <i class="fa-solid fa-clipboard-list text-primary"></i> My Volunteer Applications
        </h2>
        
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-primary to-blue-600 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">Event</th>
                            <th class="px-6 py-4 text-left font-semibold">Date</th>
                            <th class="px-6 py-4 text-left font-semibold">Type</th>
                            <th class="px-6 py-4 text-left font-semibold">Applied</th>
                            <th class="px-6 py-4 text-center font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach ($my_volunteer_events as $vol_event): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <?php 
                                    $volEventImage = $vol_event['image1'] ?? $vol_event['image_path'] ?? null;
                                    if ($volEventImage && file_exists(__DIR__ . '/../uploads/events/' . $volEventImage)): 
                                    ?>
                                        <img src="<?php echo SITE_URL; ?>/uploads/events/<?php echo htmlspecialchars($volEventImage); ?>" 
                                             alt="" class="w-12 h-12 rounded-lg object-cover">
                                    <?php else: ?>
                                        <div class="w-12 h-12 bg-gradient-to-br from-success to-green-400 rounded-lg flex items-center justify-center">
                                            <i class="fa-solid fa-calendar text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($vol_event['title']); ?></p>
                                        <p class="text-xs text-slate-500"><?php echo htmlspecialchars($vol_event['location'] ?? 'No location'); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-slate-700"><?php echo date('M d, Y', strtotime($vol_event['start_date'])); ?></p>
                                <p class="text-xs text-slate-500"><?php echo date('g:i A', strtotime($vol_event['start_date'])); ?></p>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($vol_event['volunteer_type'] === 'organization'): ?>
                                    <span class="inline-flex items-center gap-1 text-orange-600">
                                        <i class="fa-solid fa-building"></i>
                                        <?php echo htmlspecialchars($vol_event['organization_name'] ?? 'Organization'); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 text-blue-600">
                                        <i class="fa-solid fa-user"></i> Individual
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-slate-600 text-sm">
                                <?php echo date('M d, Y', strtotime($vol_event['applied_at'])); ?>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php if ($vol_event['volunteer_status'] === 'approved'): ?>
                                    <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-semibold">
                                        <i class="fa-solid fa-check-circle"></i> Accepted
                                    </span>
                                <?php elseif ($vol_event['volunteer_status'] === 'pending'): ?>
                                    <span class="inline-flex items-center gap-1 bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full text-xs font-semibold">
                                        <i class="fa-solid fa-clock"></i> Pending
                                    </span>
                                <?php elseif ($vol_event['volunteer_status'] === 'rejected'): ?>
                                    <span class="inline-flex items-center gap-1 bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-semibold">
                                        <i class="fa-solid fa-times-circle"></i> Rejected
                                    </span>
                                <?php endif; ?>
                                
                                <?php if ($vol_event['status'] === 'completed'): ?>
                                    <span class="inline-flex items-center gap-1 bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-xs font-semibold ml-1">
                                        <i class="fa-solid fa-flag-checkered"></i> Completed
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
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
                    <i class="fa-solid fa-users text-success"></i> Volunteer As <span class="text-red-500">*</span>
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
            
            <!-- Individual Volunteer Fields (Shown by default) -->
            <div id="individual_fields" class="space-y-4 mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h4 class="font-semibold text-blue-900 mb-3">
                    <i class="fa-solid fa-user"></i> Your Profile
                </h4>
                
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-cake-candles text-blue-600"></i> Your Age <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           id="individual_age" 
                           name="individual_age" 
                           placeholder="Enter your age"
                           min="1" 
                           max="120"
                           required
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                    <p class="text-xs text-slate-500 mt-1">Your age helps us match you with suitable opportunities</p>
                </div>
                
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-briefcase text-blue-600"></i> Classification/Profession <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           id="classification" 
                           name="classification" 
                           placeholder="e.g., Doctor, Teacher, Carpenter, Farmer, Student..."
                           required
                           maxlength="100"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                    <p class="text-xs text-slate-500 mt-1">Your profession/role helps us recommend the best volunteer opportunities for your skills</p>
                </div>
            </div>
            
            <!-- Organization Fields (Hidden by default) -->
            <div id="organization_fields" class="hidden space-y-4 mb-6 bg-orange-50 border border-orange-200 rounded-lg p-4">
                <h4 class="font-semibold text-orange-900 mb-3">
                    <i class="fa-solid fa-building"></i> Organization Details
                </h4>
                
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        Organization Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           id="organization_name" 
                           name="organization_name" 
                           placeholder="Enter organization name"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
                
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        Number of Members <span class="text-red-500">*</span>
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
                        Organization Type <span class="text-red-500">*</span>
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

<!-- Event Details Modal -->
<div id="eventDetailsModal" class="hidden fixed inset-0 bg-black bg-opacity-60 items-center justify-center z-[60] p-4 backdrop-blur-sm">
    <div class="bg-white rounded-3xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden animate-scale-in">
        <!-- Modal Header with Image Background -->
        <div class="relative">
            <div id="detailsModalHeaderImage" class="h-48 bg-gradient-to-br from-success via-green-600 to-green-700 relative overflow-hidden">
                <img id="detailsModalHeaderImageSrc" class="w-full h-full object-cover opacity-0" alt="Event">
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent pointer-events-none"></div>
            </div>
            <button onclick="closeEventDetailsModal()" 
                    class="absolute top-4 right-4 bg-white/10 backdrop-blur-md hover:bg-white/20 text-white rounded-full w-10 h-10 flex items-center justify-center transition-all hover:scale-110 shadow-lg z-50 cursor-pointer">
                <i class="fa-solid fa-times text-lg"></i>
            </button>
            <div class="absolute bottom-0 left-0 right-0 p-6 pointer-events-none">
                <div id="detailsModalStatusBadgeHeader" class="mb-2"></div>
                <h3 id="detailsModalTitle" class="text-3xl font-bold text-white drop-shadow-lg">Event Details</h3>
            </div>
        </div>
        
        <!-- Modal Body with Clean Layout -->
        <div class="p-8 overflow-y-auto" style="max-height: calc(90vh - 12rem);">
            <!-- Image Gallery - Dynamic Grid Layout -->
            <div id="detailsModalImageGallery" class="hidden mb-6"></div>
            
            <!-- Event Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Date & Time -->
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-calendar-days text-blue-600 text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Date & Time</p>
                        <p id="detailsModalDateTime" class="text-slate-900 font-semibold text-sm leading-tight">Loading...</p>
                    </div>
                </div>
                
                <!-- Location -->
                <div id="detailsModalLocationContainer" class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-orange-50 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-location-dot text-orange-600 text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Location</p>
                        <p id="detailsModalLocation" class="text-slate-900 font-semibold text-sm leading-tight">Loading...</p>
                    </div>
                </div>
                
                <!-- Capacity -->
                <div id="detailsModalCapacityContainer" class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-green-50 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-users text-green-600 text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Capacity</p>
                        <p id="detailsModalCapacity" class="text-slate-900 font-semibold text-sm">Loading...</p>
                    </div>
                </div>
                
                <!-- Status -->
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-purple-50 rounded-xl flex items-center justify-center">
                        <i class="fa-solid fa-info-circle text-purple-600 text-xl"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Status</p>
                        <div id="detailsModalStatusBadgeBody"></div>
                    </div>
                </div>
            </div>
            
            <!-- Description Section -->
            <div class="border-t border-slate-200 pt-6">
                <h4 class="text-sm font-bold text-slate-900 uppercase tracking-wide mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-align-left text-slate-400"></i>
                    About This Event
                </h4>
                <p id="detailsModalDescription" class="text-slate-700 leading-relaxed">Loading...</p>
            </div>
            
            <!-- Action Buttons -->
            <div class="mt-8 flex gap-3">
                <button id="detailsModalVolunteerBtn" 
                        onclick="closeEventDetailsModalAndOpenVolunteer()" 
                        class="flex-1 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-6 py-4 rounded-xl font-bold text-center transition-all shadow-lg hover:shadow-xl hover:scale-105 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-hand-holding-heart"></i>
                    <span>Join as Volunteer</span>
                </button>
                <button onclick="closeEventDetailsModal()" 
                        class="px-6 py-4 border-2 border-slate-300 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-all">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentEventDetailsData = null;

// ===== EVENT DETAILS MODAL FUNCTIONS =====

// Format date range for display
function formatEventDate(start, end) {
    const startDate = new Date(start);
    const endDate = end ? new Date(end) : null;
    
    const options = { month: 'long', day: 'numeric', year: 'numeric' };
    const timeOptions = { hour: 'numeric', minute: '2-digit', hour12: true };
    
    let dateStr = startDate.toLocaleDateString('en-US', options);
    
    // Add time if available
    if (start.includes('T') || start.includes(' ')) {
        dateStr += ' at ' + startDate.toLocaleTimeString('en-US', timeOptions);
    }
    
    // Add end date if different
    if (endDate && endDate.toDateString() !== startDate.toDateString()) {
        dateStr += ' - ' + endDate.toLocaleDateString('en-US', options);
    }
    
    return dateStr;
}

// Get status badge HTML
function getStatusBadge(status) {
    const badges = {
        'upcoming': '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg text-xs font-bold uppercase tracking-wide"><i class="fa-solid fa-clock"></i> Upcoming</span>',
        'ongoing': '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-100 text-green-700 rounded-lg text-xs font-bold uppercase tracking-wide"><i class="fa-solid fa-circle-dot fa-fade"></i> Ongoing</span>',
        'completed': '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold uppercase tracking-wide"><i class="fa-solid fa-check-circle"></i> Completed</span>'
    };
    return badges[status] || '';
}

// Build images array from event data
function buildEventImages(event) {
    const images = [];
    const siteUrl = '<?php echo SITE_URL; ?>';
    
    // Check all image fields (image1, image2, image3, image4, image_path, image_url)
    ['image1', 'image2', 'image3', 'image4'].forEach(field => {
        if (event[field]) {
            const isUrl = event[field].startsWith('http');
            images.push({
                type: isUrl ? 'url' : 'file',
                value: event[field]
            });
        }
    });
    
    // Add legacy image_path if exists
    if (event.image_path && !images.some(img => img.value === event.image_path)) {
        images.push({
            type: 'file',
            value: event.image_path
        });
    }
    
    // Add legacy image_url if exists
    if (event.image_url && !images.some(img => img.value === event.image_url)) {
        images.push({
            type: 'url',
            value: event.image_url
        });
    }
    
    return images;
}

// Open event details modal
function openEventDetailsModal(eventData) {
    currentEventDetailsData = eventData;
    
    // Set title
    document.getElementById('detailsModalTitle').textContent = eventData.title;
    
    // Build dynamic image gallery
    const galleryContainer = document.getElementById('detailsModalImageGallery');
    const images = buildEventImages(eventData);
    
    if (images.length > 0) {
        // Determine gallery layout class based on image count
        let layoutClass = 'single';
        if (images.length === 2) layoutClass = 'double';
        else if (images.length === 3) layoutClass = 'triple';
        else if (images.length === 4) layoutClass = 'quad';
        else if (images.length >= 5) layoutClass = 'multiple';
        
        // Build gallery HTML
        let galleryHTML = `<div class="image-gallery ${layoutClass}">`;
        
        images.forEach((img, index) => {
            const imgSrc = img.type === 'url' 
                ? img.value 
                : '<?php echo SITE_URL; ?>/uploads/events/' + img.value;
            
            galleryHTML += `
                <div class="gallery-image">
                    <img src="${imgSrc}" 
                         alt="Event Image ${index + 1}" 
                         class="loading"
                         onload="this.classList.remove('loading')">
                </div>
            `;
        });
        
        galleryHTML += '</div>';
        galleryContainer.innerHTML = galleryHTML;
        galleryContainer.classList.remove('hidden');
        
        // Set header image (use first image)
        const headerImageSrc = document.getElementById('detailsModalHeaderImageSrc');
        const firstImgSrc = images[0].type === 'url' 
            ? images[0].value 
            : '<?php echo SITE_URL; ?>/uploads/events/' + images[0].value;
        headerImageSrc.src = firstImgSrc;
        headerImageSrc.classList.remove('opacity-0');
        headerImageSrc.classList.add('opacity-100');
    } else {
        galleryContainer.classList.add('hidden');
        const headerImageSrc = document.getElementById('detailsModalHeaderImageSrc');
        headerImageSrc.classList.remove('opacity-100');
        headerImageSrc.classList.add('opacity-0');
    }
    
    // Set status badges
    const status = eventData.status || 'upcoming';
    const statusBadgeHTML = getStatusBadge(status);
    document.getElementById('detailsModalStatusBadgeHeader').innerHTML = statusBadgeHTML;
    document.getElementById('detailsModalStatusBadgeBody').innerHTML = statusBadgeHTML;
    
    // Set date & time
    document.getElementById('detailsModalDateTime').textContent = formatEventDate(
        eventData.start_date, 
        eventData.end_date
    );
    
    // Set location
    const locationContainer = document.getElementById('detailsModalLocationContainer');
    const location = eventData.location || '';
    if (location && location.trim() !== '') {
        document.getElementById('detailsModalLocation').textContent = location;
        locationContainer.classList.remove('hidden');
    } else {
        locationContainer.classList.add('hidden');
    }
    
    // Set capacity
    const capacityContainer = document.getElementById('detailsModalCapacityContainer');
    const capacity = parseInt(eventData.capacity) || 0;
    const approvedCount = parseInt(eventData.approved_count) || 0;
    if (capacity > 0) {
        document.getElementById('detailsModalCapacity').textContent = approvedCount + ' / ' + capacity + ' volunteers joined';
        capacityContainer.classList.remove('hidden');
    } else {
        capacityContainer.classList.add('hidden');
    }
    
    // Set description
    const description = eventData.description || 'No description available for this event.';
    document.getElementById('detailsModalDescription').textContent = description;
    
    // Handle volunteer button visibility
    const volunteerBtn = document.getElementById('detailsModalVolunteerBtn');
    const isJoined = parseInt(eventData.is_joined) > 0;
    const joinStatus = eventData.join_status || null;
    const isFull = capacity > 0 && approvedCount >= capacity;

    const now = new Date();
    const hasEndDate = !!eventData.end_date;
    const endDateObj = hasEndDate ? new Date(eventData.end_date) : null;
    const isPast = endDateObj && endDateObj < now;
    const isFinished = status === 'completed' || status === 'cancelled' || isPast;
    
    if (isJoined) {
        volunteerBtn.disabled = true;
        volunteerBtn.classList.remove('bg-gradient-to-r', 'from-green-500', 'to-green-600', 'hover:from-green-600', 'hover:to-green-700');
        volunteerBtn.classList.add('cursor-not-allowed');
        
        // Show correct status based on join_status
        if (joinStatus === 'approved') {
            volunteerBtn.classList.remove('bg-yellow-400', 'bg-red-400');
            volunteerBtn.classList.add('bg-slate-400');
            volunteerBtn.innerHTML = '<i class="fa-solid fa-check-circle"></i> <span>Already Accepted</span>';
        } else if (joinStatus === 'pending') {
            volunteerBtn.classList.remove('bg-slate-400', 'bg-red-400');
            volunteerBtn.classList.add('bg-yellow-400');
            volunteerBtn.innerHTML = '<i class="fa-solid fa-clock"></i> <span>Pending Approval</span>';
        } else if (joinStatus === 'rejected') {
            volunteerBtn.classList.remove('bg-slate-400', 'bg-yellow-400');
            volunteerBtn.classList.add('bg-red-400');
            volunteerBtn.innerHTML = '<i class="fa-solid fa-times-circle"></i> <span>Application Rejected</span>';
        } else {
            volunteerBtn.classList.add('bg-slate-400');
            volunteerBtn.innerHTML = '<i class="fa-solid fa-check-circle"></i> <span>Already Applied</span>';
        }
    } else if (isFinished) {
        volunteerBtn.disabled = true;
        volunteerBtn.classList.remove('bg-gradient-to-r', 'from-green-500', 'to-green-600', 'hover:from-green-600', 'hover:to-green-700');
        volunteerBtn.classList.add('bg-slate-400', 'cursor-not-allowed');
        volunteerBtn.innerHTML = '<i class="fa-solid fa-flag-checkered"></i> <span>Event Completed</span>';
    } else if (isFull) {
        volunteerBtn.disabled = true;
        volunteerBtn.classList.remove('bg-gradient-to-r', 'from-green-500', 'to-green-600', 'hover:from-green-600', 'hover:to-green-700');
        volunteerBtn.classList.add('bg-red-400', 'cursor-not-allowed');
        volunteerBtn.innerHTML = '<i class="fa-solid fa-ban"></i> <span>Event Full</span>';
    } else {
        volunteerBtn.disabled = false;
        volunteerBtn.classList.remove('bg-slate-400', 'bg-red-400', 'cursor-not-allowed');
        volunteerBtn.classList.add('bg-gradient-to-r', 'from-green-500', 'to-green-600', 'hover:from-green-600', 'hover:to-green-700');
        volunteerBtn.innerHTML = '<i class="fa-solid fa-hand-holding-heart"></i> <span>Join as Volunteer</span>';
    }
    
    // Show modal with animation
    const modal = document.getElementById('eventDetailsModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

// Close event details modal
function closeEventDetailsModal() {
    const modal = document.getElementById('eventDetailsModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = 'auto';
    currentEventDetailsData = null;
}

// Close event details and open volunteer modal
function closeEventDetailsModalAndOpenVolunteer() {
    if (currentEventDetailsData) {
        const eventId = currentEventDetailsData.id;
        const eventTitle = currentEventDetailsData.title;
        closeEventDetailsModal();
        // Small delay to ensure smooth transition
        setTimeout(() => {
            openVolunteerModal(eventId, eventTitle);
        }, 200);
    }
}

// Close modal when clicking outside
document.getElementById('eventDetailsModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeEventDetailsModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        if (currentEventDetailsData && document.getElementById('eventDetailsModal').classList.contains('flex')) {
            closeEventDetailsModal();
        }
    }
});

// ===== VOLUNTEER MODAL FUNCTIONS =====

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
    const indFields = document.getElementById('individual_fields');
    const orgName = document.getElementById('organization_name');
    const numMembers = document.getElementById('num_members');
    const orgType = document.getElementById('organization_type');
    const indAge = document.getElementById('individual_age');
    const classification = document.getElementById('classification');
    
    if (volunteerType === 'organization') {
        // Show organization fields, hide individual fields
        orgFields.classList.remove('hidden');
        indFields.classList.add('hidden');
        orgName.required = true;
        numMembers.required = true;
        orgType.required = true;
        // Disable individual field validation
        indAge.required = false;
        classification.required = false;
        indAge.value = '';
        classification.value = '';
    } else {
        // Show individual fields, hide organization fields
        orgFields.classList.add('hidden');
        indFields.classList.remove('hidden');
        orgName.required = false;
        numMembers.required = false;
        orgType.required = false;
        orgName.value = '';
        numMembers.value = '';
        orgType.value = '';
        // Enable individual field validation
        indAge.required = true;
        classification.required = true;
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

// ===== DSS RECOMMENDATION SYSTEM =====
let dssMode = false;

// Store DSS recommendations from PHP
const dssRecommendations = <?php echo json_encode($dss_recommendations ?? []); ?>;

// Toggle DSS Mode
function toggleDSSMode() {
    dssMode = !dssMode;
    const btn = document.getElementById('dss-toggle-btn');
    const btnText = document.getElementById('dss-btn-text');
    const eventsGrid = document.getElementById('events-grid');
    const dssContainer = document.getElementById('dss-recommendations-container');
    
    if (dssMode) {
        // Switch to DSS mode
        btn.classList.remove('from-green-500', 'to-emerald-600');
        btn.classList.add('from-gray-500', 'to-gray-600');
        btnText.textContent = 'Show All';
        
        // Hide regular grid, show DSS recommendations
        if (eventsGrid) eventsGrid.classList.add('hidden');
        if (dssContainer) {
            dssContainer.classList.remove('hidden');
            renderDSSRecommendations();
        }
    } else {
        // Switch back to normal mode
        btn.classList.remove('from-gray-500', 'to-gray-600');
        btn.classList.add('from-green-500', 'to-emerald-600');
        btnText.textContent = 'For You';
        
        // Show regular grid, hide DSS recommendations
        if (eventsGrid) eventsGrid.classList.remove('hidden');
        if (dssContainer) dssContainer.classList.add('hidden');
    }
}

// Render DSS Recommendations
function renderDSSRecommendations() {
    const container = document.getElementById('dss-recommendations-list');
    if (!container) return;
    
    if (dssRecommendations.length === 0) {
        container.innerHTML = `
            <div class="col-span-full text-center py-12">
                <i class="fa-solid fa-search text-slate-300 text-6xl mb-4"></i>
                <h3 class="text-xl font-semibold text-slate-700 mb-2">No Matching Opportunities</h3>
                <p class="text-slate-600">We couldn't find events matching your profile. Check back later!</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = dssRecommendations.map(event => {
        const score = event.dss_score || 0;
        const reasons = event.dss_reasons || [];
        const eventType = event.dss_event_type || 'general';
        
        // Context-sensitive badge text based on event type and score
        let matchLevel, matchIcon;
        
        if (eventType === 'celebration') {
            // Social/Celebration events - invitation style
            if (score >= 30) {
                matchLevel = 'You\'re Invited!';
                matchIcon = 'fa-gift';
            } else if (score >= 20) {
                matchLevel = 'Join the Celebration';
                matchIcon = 'fa-champagne-glasses';
            } else {
                matchLevel = 'Come Celebrate With Us';
                matchIcon = 'fa-party-horn';
            }
        } else if (eventType === 'service') {
            // Service-oriented events - volunteer-focused language
            if (score >= 30) {
                matchLevel = 'We Need You';
                matchIcon = 'fa-hand-holding-heart';
            } else if (score >= 20) {
                matchLevel = 'Your Skills Are Needed';
                matchIcon = 'fa-hands-helping';
            } else {
                matchLevel = 'Lend a Helping Hand';
                matchIcon = 'fa-handshake-angle';
            }
        } else if (eventType === 'fundraising') {
            // Fundraising events - supportive language
            if (score >= 30) {
                matchLevel = 'Support Our Cause';
                matchIcon = 'fa-heart';
            } else if (score >= 20) {
                matchLevel = 'Help Us Raise Funds';
                matchIcon = 'fa-hand-holding-dollar';
            } else {
                matchLevel = 'Be Part of Something Good';
                matchIcon = 'fa-circle-dollar-to-slot';
            }
        } else if (eventType === 'educational') {
            // Educational events - learning-focused
            if (score >= 30) {
                matchLevel = 'Share Your Knowledge';
                matchIcon = 'fa-chalkboard-user';
            } else if (score >= 20) {
                matchLevel = 'Help Educate Others';
                matchIcon = 'fa-book-open-reader';
            } else {
                matchLevel = 'Learn & Contribute';
                matchIcon = 'fa-graduation-cap';
            }
        } else {
            // General/default - humble inviting language
            if (score >= 30) {
                matchLevel = 'We Need You';
                matchIcon = 'fa-hand-holding-heart';
            } else if (score >= 20) {
                matchLevel = 'Your Help Matters';
                matchIcon = 'fa-heart';
            } else {
                matchLevel = 'Consider Joining';
                matchIcon = 'fa-user-plus';
            }
        }
        
        // Badge color based on score
        const matchColor = score >= 30 ? 'bg-green-500' : score >= 20 ? 'bg-blue-500' : 'bg-orange-500';
        
        const eventImage = event.image1 || event.image_path || null;
        const imageHtml = eventImage 
            ? `<img src="<?php echo SITE_URL; ?>/uploads/events/${eventImage}" alt="${escapeHtml(event.title)}" class="w-full h-full object-cover">`
            : `<div class="w-full h-full bg-gradient-to-br from-success to-green-400 flex items-center justify-center">
                   <i class="fa-solid fa-calendar-days text-white text-6xl opacity-50"></i>
               </div>`;
        
        const isJoined = parseInt(event.is_joined) > 0;
        const joinStatus = event.join_status || null;
        const capacity = parseInt(event.capacity) || 0;
        const approvedCount = parseInt(event.approved_count) || 0;
        const isFull = capacity > 0 && approvedCount >= capacity;
        const percentage = capacity > 0 ? Math.min(100, (approvedCount / capacity) * 100) : 0;
        const remaining = capacity > 0 ? Math.max(0, capacity - approvedCount) : 0;
        
        // DSS Recommendation badge - ALWAYS show with context-sensitive message and icon
        let recommendBadge = `<span class="${matchColor} text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg"><i class="fa-solid ${matchIcon}"></i> ${matchLevel}</span>`;
        
        // Status badge for joined events (shown separately)
        let statusBadge = '';
        if (isJoined) {
            if (joinStatus === 'approved') {
                statusBadge = `<span class="bg-success text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg"><i class="fa-solid fa-check-circle"></i> Accepted</span>`;
            } else if (joinStatus === 'pending') {
                statusBadge = `<span class="bg-yellow-500 text-white px-3 py-1 rounded-full text-xs font-semibold shadow-lg"><i class="fa-solid fa-clock"></i> Pending</span>`;
            }
        }
        
        // Progress bar HTML
        let progressHtml = '';
        if (capacity > 0) {
            const progressColor = isFull ? 'bg-red-500' : 'bg-gradient-to-r from-success to-green-400';
            const countColor = isFull ? 'text-red-600' : 'text-success';
            const statusText = isFull 
                ? '<i class="fa-solid fa-exclamation-circle text-red-500"></i> Event is full'
                : `<i class="fa-solid fa-info-circle"></i> ${remaining} spots remaining`;
            
            progressHtml = `
                <div class="flex justify-between items-center text-xs mb-1">
                    <span class="text-slate-600 font-semibold"><i class="fa-solid fa-users text-success"></i> Volunteers</span>
                    <span class="${countColor} font-bold">${approvedCount} / ${capacity}</span>
                </div>
                <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                    <div class="${progressColor} h-full transition-all duration-500" style="width: ${percentage}%"></div>
                </div>
                <p class="text-xs text-slate-500 mt-1">${statusText}</p>
            `;
        } else {
            progressHtml = `
                <div class="flex items-center justify-center h-full">
                    <p class="text-xs text-slate-400 italic"><i class="fa-solid fa-user-slash"></i> No volunteers needed</p>
                </div>
            `;
        }
        
        // Action button
        let actionButton = '';
        if (capacity <= 0) {
            actionButton = `<button disabled class="flex-1 bg-slate-200 text-slate-500 px-4 py-3 rounded-lg font-semibold cursor-not-allowed"><i class="fa-solid fa-user-slash"></i> Not Accepting</button>`;
        } else if (isJoined) {
            const statusLabel = joinStatus === 'approved' ? 'Accepted' : 'Pending';
            actionButton = `<button disabled class="flex-1 bg-slate-300 text-slate-600 px-4 py-3 rounded-lg font-semibold cursor-not-allowed"><i class="fa-solid fa-check-circle"></i> ${statusLabel}</button>`;
        } else if (isFull) {
            actionButton = `<button disabled class="flex-1 bg-red-100 text-red-600 px-4 py-3 rounded-lg font-semibold cursor-not-allowed border border-red-300"><i class="fa-solid fa-ban"></i> Full</button>`;
        } else {
            actionButton = `<button onclick="openVolunteerModal(${event.id}, '${escapeHtml(event.title).replace(/'/g, "\\'")}')" class="volunteer-btn flex-1 bg-success text-white px-4 py-3 rounded-lg font-semibold hover:bg-green-700 transition shadow-md hover:shadow-lg"><i class="fa-solid fa-handshake"></i> Volunteer</button>`;
        }
        
        // Format date and time
        const startDate = event.start_date ? new Date(event.start_date) : null;
        const dateStr = startDate ? startDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : 'TBA';
        const timeStr = startDate ? startDate.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true }) : '';
        
        return `
            <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition-all duration-300 hover:scale-105 flex flex-col" data-event-id="${event.id}">
                <!-- Event Image -->
                <div class="relative h-48 overflow-hidden flex-shrink-0">
                    ${imageHtml}
                    <!-- DSS Recommendation Badge - ALWAYS visible on left -->
                    <div class="absolute top-3 left-3">
                        ${recommendBadge}
                    </div>
                    <!-- Status Badge - Only if joined, on right -->
                    ${statusBadge ? `<div class="absolute top-3 right-3">${statusBadge}</div>` : ''}
                </div>
                
                <!-- Event Content -->
                <div class="p-5 flex flex-col flex-grow">
                    <!-- Fixed height title (2 lines max) -->
                    <h3 class="text-primary text-lg font-bold mb-2 line-clamp-2 h-14">${escapeHtml(event.title)}</h3>
                    
                    <!-- Fixed height description (3 lines max) -->
                    <p class="text-slate-600 text-sm mb-4 line-clamp-3 h-16">${escapeHtml(event.description || 'No description available')}</p>
                    
                    <!-- Fixed height event details section -->
                    <div class="space-y-2 mb-4 h-20">
                        ${startDate ? `
                            <div class="flex items-center gap-2 text-sm text-slate-600">
                                <i class="fa-solid fa-calendar text-accent"></i>
                                <span>${dateStr}</span>
                            </div>
                            <div class="flex items-center gap-2 text-sm text-slate-600">
                                <i class="fa-solid fa-clock text-accent"></i>
                                <span>${timeStr}</span>
                            </div>
                        ` : ''}
                        ${event.location ? `
                            <div class="flex items-center gap-2 text-sm text-slate-600">
                                <i class="fa-solid fa-location-dot text-accent"></i>
                                <span class="line-clamp-1">${escapeHtml(event.location)}</span>
                            </div>
                        ` : ''}
                    </div>
                    
                    <!-- Volunteer Progress Bar -->
                    <div class="mb-4 h-16">
                        ${progressHtml}
                    </div>
                    
                    <!-- Spacer to push buttons to bottom -->
                    <div class="flex-grow"></div>
                    
                    <!-- Action Buttons -->
                    <div class="flex gap-2 mt-auto">
                        <button onclick='openEventDetailsModal(${JSON.stringify(event).replace(/'/g, "&apos;")})' 
                                class="flex-1 bg-primary text-white px-4 py-3 rounded-lg font-semibold hover:bg-blue-700 transition shadow-md hover:shadow-lg">
                            <i class="fa-solid fa-eye"></i> View Event
                        </button>
                        ${actionButton}
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

// Helper function for DSS
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateStr) {
    if (!dateStr) return 'TBA';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}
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

/* Modal animations */
@keyframes scale-in {
    from {
        transform: scale(0.9);
        opacity: 0;
    }
    to {
        transform: scale(1);
        opacity: 1;
    }
}

.animate-scale-in {
    animation: scale-in 0.3s ease-out;
}

/* Dynamic Image Gallery Layouts */
.image-gallery {
    display: grid;
    gap: 0.5rem;
    border-radius: 1rem;
    overflow: hidden;
}

/* Single Image: Full Width */
.image-gallery.single {
    grid-template-columns: 1fr;
}

/* Two Images: Side by Side */
.image-gallery.double {
    grid-template-columns: 1fr 1fr;
}

/* Three Images: Hero + 2 Stack */
.image-gallery.triple {
    grid-template-columns: 1fr 1fr;
    grid-template-rows: 1fr 1fr;
}

.image-gallery.triple .gallery-image:first-child {
    grid-row: span 2;
}

/* Four Images: 2×2 Grid */
.image-gallery.quad {
    grid-template-columns: repeat(2, 1fr);
    grid-template-rows: repeat(2, 1fr);
}

/* Five+ Images: Pinterest-style */
.image-gallery.multiple {
    grid-template-columns: repeat(3, 1fr);
}

.image-gallery.multiple .gallery-image:first-child {
    grid-column: span 2;
    grid-row: span 2;
}

/* Gallery Image Styling */
.gallery-image {
    position: relative;
    overflow: hidden;
    background: #F1F5F9;
    aspect-ratio: 4/3;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.gallery-image:hover {
    transform: scale(1.02);
    z-index: 1;
}

.gallery-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: opacity 0.3s ease;
}

.gallery-image img.loading {
    opacity: 0.5;
}

/* Responsive Gallery */
@media (max-width: 768px) {
    .image-gallery.double,
    .image-gallery.triple,
    .image-gallery.quad,
    .image-gallery.multiple {
        grid-template-columns: 1fr;
        grid-template-rows: auto;
    }
    
    .image-gallery .gallery-image:first-child {
        grid-column: 1;
        grid-row: 1;
    }
}
</style>

<?php include '../templates/footer_user.php'; ?>
