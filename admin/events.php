<?php
// Admin Events Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_GET['action']) {
            case 'create':
                handleCreateEvent($pdo);
                break;
            case 'update':
                handleUpdateEvent($pdo);
                break;
            case 'archive':
                handleArchiveEvent($pdo);
                break;
            case 'restore':
                handleRestoreEvent($pdo);
                break;
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

// Handle GET requests (for fetching data)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_GET['action']) {
            case 'get_participants':
                handleGetParticipants($pdo);
                break;
            case 'get_active_events':
                handleGetActiveEvents($pdo);
                break;
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

function handleCreateEvent($pdo) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '08:00';
    $end_time = $_POST['end_time'] ?? '17:00';
    $location = $_POST['location'] ?? '';
    $category = $_POST['category'] ?? 'Community';
    $status = $_POST['status'] ?? 'upcoming';
    $capacity = intval($_POST['capacity'] ?? 0);
    
    // Debug logging
    error_log("===== CREATE EVENT DEBUG =====");
    error_log("Received POST data:");
    error_log("Start Date: " . $start_date);
    error_log("Start Time: " . $start_time);
    error_log("End Date: " . $end_date);
    error_log("End Time: " . $end_time);
    error_log("POST start_time isset: " . (isset($_POST['start_time']) ? 'YES' : 'NO'));
    error_log("POST start_time value: " . ($_POST['start_time'] ?? 'NOT SET'));
    error_log("POST end_time isset: " . (isset($_POST['end_time']) ? 'YES' : 'NO'));
    error_log("POST end_time value: " . ($_POST['end_time'] ?? 'NOT SET'));
    
    if (empty($title) || empty($start_date) || empty($end_date) || empty($location)) {
        throw new Exception('Please fill in all required fields');
    }
    
    // Combine date and time - ensure proper format
    $start_datetime = $start_date . ' ' . $start_time . ':00';
    $end_datetime = $end_date . ' ' . $end_time . ':00';
    
    error_log("Combined Start DateTime: " . $start_datetime);
    error_log("Combined End DateTime: " . $end_datetime);
    
    // Handle image uploads
    $images = [];
    for ($i = 1; $i <= 4; $i++) {
        if (isset($_FILES["image$i"]) && $_FILES["image$i"]['error'] === UPLOAD_ERR_OK) {
            $images[$i] = uploadEventImage($_FILES["image$i"], $i);
        } else {
            $images[$i] = null;
        }
    }
    
    $stmt = $pdo->prepare(
        "INSERT INTO events (title, description, start_date, end_date, location, category, status, capacity, image1, image2, image3, image4, archived, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NOW())"
    );
    
    $stmt->execute([
        $title, $description, $start_datetime, $end_datetime, $location, $category, $status, $capacity,
        $images[1], $images[2], $images[3], $images[4]
    ]);
    
    logAdminActivity($pdo, 'Created Event', "Event: $title");
    
    // Notify all users about new event
    require_once '../includes/notificator.php';
    $stmt_users = $pdo->query("SELECT id FROM users WHERE archived = 0 AND email_verified = 1");
    $users = $stmt_users->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($users as $user_id) {
        createNotification($user_id, "New event: {$title} on " . date('M d, Y', strtotime($start_datetime)), 'event');
    }
    
    echo json_encode(['success' => true, 'message' => 'Event created successfully!']);
    exit();
}

function handleUpdateEvent($pdo) {
    $id = intval($_POST['id'] ?? 0);
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '08:00';
    $end_time = $_POST['end_time'] ?? '17:00';
    $location = $_POST['location'] ?? '';
    $category = $_POST['category'] ?? 'Community';
    $status = $_POST['status'] ?? 'upcoming';
    $capacity = intval($_POST['capacity'] ?? 0);
    
    // Debug logging
    error_log("===== UPDATE EVENT ID $id DEBUG =====");
    error_log("Received POST data:");
    error_log("Start Date: " . $start_date);
    error_log("Start Time: " . $start_time);
    error_log("End Date: " . $end_date);
    error_log("End Time: " . $end_time);
    error_log("POST start_time isset: " . (isset($_POST['start_time']) ? 'YES' : 'NO'));
    error_log("POST start_time value: " . ($_POST['start_time'] ?? 'NOT SET'));
    error_log("POST end_time isset: " . (isset($_POST['end_time']) ? 'YES' : 'NO'));
    error_log("POST end_time value: " . ($_POST['end_time'] ?? 'NOT SET'));
    
    if ($id <= 0 || empty($title) || empty($location)) {
        throw new Exception('Invalid event data');
    }
    
    // Validate dates are provided
    if (empty($start_date) || empty($end_date)) {
        throw new Exception('Start date and end date are required');
    }
    
    // Combine date and time - ensure proper format
    $start_datetime = $start_date . ' ' . $start_time . ':00';
    $end_datetime = $end_date . ' ' . $end_time . ':00';
    
    error_log("Combined Start DateTime: " . $start_datetime);
    error_log("Combined End DateTime: " . $end_datetime);
    
    // Get existing images
    $stmt = $pdo->prepare("SELECT image1, image2, image3, image4 FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    
    if (!$existing) {
        throw new Exception('Event not found');
    }
    
    // Handle image uploads (keep existing if not uploading new)
    $images = [];
    for ($i = 1; $i <= 4; $i++) {
        if (isset($_FILES["image$i"]) && $_FILES["image$i"]['error'] === UPLOAD_ERR_OK) {
            $images[$i] = uploadEventImage($_FILES["image$i"], $i);
            // Delete old image
            if ($existing["image$i"]) {
                @unlink(__DIR__ . '/../uploads/events/' . $existing["image$i"]);
            }
        } else {
            $images[$i] = $existing["image$i"];
        }
    }
    
    $stmt = $pdo->prepare(
        "UPDATE events SET title = ?, description = ?, start_date = ?, end_date = ?, location = ?, category = ?, status = ?, capacity = ?, image1 = ?, image2 = ?, image3 = ?, image4 = ?, updated_at = NOW() 
         WHERE id = ?"
    );
    
    $stmt->execute([
        $title, $description, $start_datetime, $end_datetime, $location, $category, $status, $capacity,
        $images[1], $images[2], $images[3], $images[4], $id
    ]);
    
    logAdminActivity($pdo, 'Updated Event', "Event ID: $id - Status: $status");
    
    echo json_encode(['success' => true, 'message' => 'Event updated successfully!']);
    exit();
}

function handleArchiveEvent($pdo) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('Invalid event ID');
    }
    
    $stmt = $pdo->prepare("UPDATE events SET archived = 1 WHERE id = ?");
    $stmt->execute([$id]);
    
    logAdminActivity($pdo, 'Archived Event', "Event ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'Event archived successfully!']);
    exit();
}

function handleRestoreEvent($pdo) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('Invalid event ID');
    }
    
    $stmt = $pdo->prepare("UPDATE events SET archived = 0 WHERE id = ?");
    $stmt->execute([$id]);
    
    logAdminActivity($pdo, 'Restored Event', "Event ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'Event restored successfully!']);
    exit();
}

function handleGetParticipants($pdo) {
    $event_id = intval($_GET['event_id'] ?? 0);
    
    if ($event_id <= 0) {
        throw new Exception('Invalid event ID');
    }
    
    // Get event details
    $stmt = $pdo->prepare(
        "SELECT id, title, description, location, start_date, end_date, capacity, status, category 
         FROM events WHERE id = ?"
    );
    $stmt->execute([$event_id]);
    $event = $stmt->fetch();
    
    if (!$event) {
        throw new Exception('Event not found');
    }
    
    // Get participants with user details
    $stmt = $pdo->prepare(
        "SELECT 
            v.id,
            v.user_id,
            v.volunteer_type,
            v.organization_name,
            v.num_members,
            v.organization_type,
            v.status,
            v.applied_at,
            v.created_at,
            u.name as user_name,
            u.email as user_email,
            u.profile_img
         FROM volunteers v
         INNER JOIN users u ON v.user_id = u.id
         WHERE v.event_id = ? AND v.status != 'archived'
         ORDER BY v.applied_at DESC"
    );
    $stmt->execute([$event_id]);
    $participants = $stmt->fetchAll();
    
    // Calculate statistics
    $stmt = $pdo->prepare(
        "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
         FROM volunteers
         WHERE event_id = ? AND status != 'archived'"
    );
    $stmt->execute([$event_id]);
    $stats = $stmt->fetch();
    
    // Calculate total slots used (with organization multiplier)
    $stmt = $pdo->prepare(
        "SELECT SUM(
            CASE 
                WHEN volunteer_type = 'organization' THEN COALESCE(num_members, 1)
                ELSE 1
            END
        ) as slots_used
        FROM volunteers
        WHERE event_id = ? AND status = 'approved'"
    );
    $stmt->execute([$event_id]);
    $capacity_result = $stmt->fetch();
    $slots_used = intval($capacity_result['slots_used'] ?? 0);
    
    echo json_encode([
        'success' => true,
        'event' => $event,
        'participants' => $participants,
        'stats' => [
            'total' => intval($stats['total'] ?? 0),
            'pending' => intval($stats['pending'] ?? 0),
            'approved' => intval($stats['approved'] ?? 0),
            'rejected' => intval($stats['rejected'] ?? 0),
            'slots_used' => $slots_used
        ]
    ]);
    exit();
}

function handleGetActiveEvents($pdo) {
    $stmt = $pdo->prepare(
        "SELECT id, title, start_date, end_date, location 
         FROM events 
         WHERE archived = 0 AND status IN ('upcoming', 'ongoing')
         ORDER BY start_date ASC"
    );
    $stmt->execute();
    $events = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'events' => $events]);
    exit();
}

function uploadEventImage($file, $index) {
    // Log upload attempt for debugging
    error_log("Attempting to upload image $index: " . print_r($file, true));
    
    $upload_dir = __DIR__ . '/../uploads/events/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            error_log("Failed to create upload directory: $upload_dir");
            throw new Exception('Failed to create upload directory for image ' . $index);
        }
    }
    
    // Check if directory is writable
    if (!is_writable($upload_dir)) {
        error_log("Upload directory not writable: $upload_dir");
        throw new Exception('Upload directory is not writable for image ' . $index);
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
    if (!in_array($file['type'], $allowed_types)) {
        error_log("Invalid file type: " . $file['type'] . " for image $index");
        throw new Exception('Invalid image type for image ' . $index . '. Allowed: JPG, PNG, WEBP');
    }
    
    // Check file size (max 5MB)
    $max_size = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $max_size) {
        error_log("File too large: " . $file['size'] . " bytes for image $index");
        throw new Exception('Image ' . $index . ' is too large. Max size: 5MB');
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'event_' . time() . '_' . $index . '_' . uniqid() . '.' . $ext;
    $destination = $upload_dir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        error_log("Failed to move uploaded file to: $destination");
        error_log("Temp file: " . $file['tmp_name']);
        error_log("Upload error code: " . $file['error']);
        throw new Exception('Failed to upload image ' . $index . '. Please try again.');
    }
    
    error_log("Successfully uploaded image $index to: $filename");
    return $filename;
}

// Check if viewing archived
$view_archived = isset($_GET['archived']) && $_GET['archived'] === '1';

// Get filter parameters
$filter_category = $_GET['filter_category'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';

// Fetch events
try {
    $sql = "SELECT id, title, description, start_date, end_date, location, category, status, capacity, image1, image2, image3, image4, archived, created_at 
            FROM events 
            WHERE archived = " . ($view_archived ? '1' : '0');
    
    $params = [];
    
    // Apply category filter
    if (!empty($filter_category) && in_array($filter_category, ['Community', 'Volunteer Drive', 'Fundraising'])) {
        $sql .= " AND category = ?";
        $params[] = $filter_category;
    }
    
    // Apply status filter
    if (!empty($filter_status) && in_array($filter_status, ['upcoming', 'ongoing', 'completed', 'cancelled'])) {
        $sql .= " AND status = ?";
        $params[] = $filter_status;
    }
    
    $sql .= " ORDER BY start_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
    
    // Event statistics for chart (exclude cancelled and archived)
    $stmt = $pdo->query(
        "SELECT category, COUNT(*) as count 
         FROM events 
         WHERE archived = 0 AND status != 'cancelled'
         GROUP BY category"
    );
    $event_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $community_count = $event_stats['Community'] ?? 0;
    $volunteer_count = $event_stats['Volunteer Drive'] ?? 0;
    $fundraising_count = $event_stats['Fundraising'] ?? 0;
    
    // Status statistics
    $stmt = $pdo->query(
        "SELECT 
            SUM(CASE WHEN status = 'upcoming' AND archived = 0 THEN 1 ELSE 0 END) as upcoming,
            SUM(CASE WHEN status = 'ongoing' AND archived = 0 THEN 1 ELSE 0 END) as ongoing,
            SUM(CASE WHEN status = 'completed' AND archived = 0 THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'cancelled' AND archived = 0 THEN 1 ELSE 0 END) as cancelled
         FROM events"
    );
    $status_stats = $stmt->fetch();
    $upcoming_count = $status_stats['upcoming'] ?? 0;
    $ongoing_count = $status_stats['ongoing'] ?? 0;
    $completed_count = $status_stats['completed'] ?? 0;
    $cancelled_count = $status_stats['cancelled'] ?? 0;
    
} catch (PDOException $e) {
    error_log("Events fetch error: " . $e->getMessage());
    $events = [];
    $community_count = 0;
    $volunteer_count = 0;
    $fundraising_count = 0;
    $upcoming_count = 0;
    $ongoing_count = 0;
    $completed_count = 0;
    $cancelled_count = 0;
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-3xl font-bold text-primary mb-2">
                <i class="fa-solid fa-calendar text-primary"></i> Events Management <?php echo $view_archived ? '- Archived' : ''; ?>
            </h2>
            <p class="text-slate-600">Manage community events, volunteer drives, and fundraisers</p>
        </div>
        <div class="flex flex-col sm:flex-row items-end sm:items-center gap-3">
            <?php if (!$view_archived): ?>
            <button onclick="openAddModal()" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition shadow-md hover:shadow-lg hover:scale-105 font-semibold">
                <i class="fa-solid fa-plus-circle"></i> Add Event
            </button>
            <?php endif; ?>
            <?php if ($view_archived): ?>
                <a href="events.php" class="bg-slate-500 text-white px-4 py-2.5 rounded-lg hover:bg-slate-600 transition flex items-center gap-2 shadow-sm font-medium">
                    <i class="fa-solid fa-list"></i> Active View
                </a>
            <?php else: ?>
                <a href="events.php?archived=1" class="bg-slate-500 text-white px-4 py-2.5 rounded-lg hover:bg-slate-600 transition flex items-center gap-2 shadow-sm font-medium">
                    <i class="fa-solid fa-archive"></i> Archive View
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Event Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Upcoming Events</p>
                    <p class="text-3xl font-bold"><?= $upcoming_count ?></p>
                </div>
                <i class="fa-solid fa-calendar-plus text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Ongoing Events</p>
                    <p class="text-3xl font-bold"><?= $ongoing_count ?></p>
                </div>
                <i class="fa-solid fa-calendar-check text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Completed Events</p>
                    <p class="text-3xl font-bold"><?= $completed_count ?></p>
                </div>
                <i class="fa-solid fa-calendar-xmark text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-red-500 to-red-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Cancelled Events</p>
                    <p class="text-3xl font-bold"><?= $cancelled_count ?></p>
                </div>
                <i class="fa-solid fa-ban text-4xl opacity-50"></i>
            </div>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-4 rounded-lg shadow-md mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="text-sm font-medium text-slate-700 mb-1 block">
                    <i class="fa-solid fa-tag"></i> Category
                </label>
                <select id="categoryFilter" 
                        class="border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary w-full"
                        onchange="applyFilters()">
                    <option value="">All Categories</option>
                    <option value="Community" <?= $filter_category === 'Community' ? 'selected' : '' ?>>🔵 Community</option>
                    <option value="Volunteer Drive" <?= $filter_category === 'Volunteer Drive' ? 'selected' : '' ?>>🟢 Volunteer Drive</option>
                    <option value="Fundraising" <?= $filter_category === 'Fundraising' ? 'selected' : '' ?>>🟠 Fundraising</option>
                </select>
            </div>
            
            <div>
                <label class="text-sm font-medium text-slate-700 mb-1 block">
                    <i class="fa-solid fa-circle-check"></i> Status
                </label>
                <select id="statusFilter" 
                        class="border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary w-full"
                        onchange="applyFilters()">
                    <option value="">All Statuses</option>
                    <option value="upcoming" <?= $filter_status === 'upcoming' ? 'selected' : '' ?>>📅 Upcoming</option>
                    <option value="ongoing" <?= $filter_status === 'ongoing' ? 'selected' : '' ?>>▶️ Ongoing</option>
                    <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>✅ Completed</option>
                    <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>❌ Cancelled</option>
                </select>
            </div>
            
            <div class="flex items-end">
                <button onclick="resetFilters()" class="border border-slate-300 px-4 py-2 rounded-lg hover:bg-slate-50 transition w-full">
                    <i class="fa-solid fa-rotate-right"></i> Reset Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Events Chart -->
    <div class="bg-white p-6 rounded-xl shadow-md mb-6">
        <h3 class="text-xl font-bold text-slate-800 mb-4">
            <i class="fa-solid fa-chart-bar text-primary"></i> Events by Category
        </h3>
        <div class="h-64">
            <canvas id="eventsChart"></canvas>
        </div>
    </div>

    <!-- Events Table -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6 border-b border-slate-200">
            <h3 class="text-xl font-bold text-slate-800">
                <i class="fa-solid fa-list text-primary"></i> All Events
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="text-left p-4 text-slate-700 font-semibold">Event Title</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Category</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Date</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Location</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Capacity</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Event Status</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Archived</th>
                        <th class="text-left p-4 text-slate-700 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="eventsTableBody">
                    <?php foreach ($events as $index => $event): ?>
                        <?php
                            $category_colors = [
                                'Community' => 'bg-blue-100 text-blue-700',
                                'Volunteer Drive' => 'bg-green-100 text-green-700',
                                'Fundraising' => 'bg-orange-100 text-orange-700'
                            ];
                            $color_class = $category_colors[$event['category']] ?? 'bg-slate-100 text-slate-700';
                            
                            $status_colors = [
                                'upcoming' => 'bg-blue-100 text-blue-700',
                                'ongoing' => 'bg-green-100 text-green-700',
                                'completed' => 'bg-slate-100 text-slate-700',
                                'cancelled' => 'bg-red-100 text-red-700'
                            ];
                            $status_color = $status_colors[$event['status']] ?? 'bg-slate-100 text-slate-700';
                        ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition <?= $event['archived'] ? 'opacity-50' : '' ?>">
                            <td class="p-4">
                                <div class="font-semibold text-slate-800"><?= htmlspecialchars($event['title']) ?></div>
                                <div class="text-xs text-slate-500 line-clamp-1"><?= htmlspecialchars(substr($event['description'], 0, 50)) ?>...</div>
                            </td>
                            <td class="p-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $color_class ?>">
                                    <?= htmlspecialchars($event['category']) ?>
                                </span>
                            </td>
                            <td class="p-4 text-sm text-slate-600">
                                <div class="flex items-center gap-1">
                                    <i class="fa-solid fa-calendar-day text-primary"></i>
                                    <?= date('M d, Y', strtotime($event['start_date'])) ?>
                                </div>
                                <div class="text-xs text-slate-500"><?= date('g:i A', strtotime($event['start_date'])) ?></div>
                                <div class="flex items-center gap-1 mt-1">
                                    <i class="fa-solid fa-calendar-check text-success"></i>
                                    <?= date('M d, Y', strtotime($event['end_date'])) ?>
                                </div>
                                <div class="text-xs text-slate-500"><?= date('g:i A', strtotime($event['end_date'])) ?></div>
                            </td>
                            <td class="p-4 text-sm text-slate-600"><?= htmlspecialchars($event['location']) ?></td>
                            <td class="p-4 text-sm text-slate-600"><?= $event['capacity'] ?></td>
                            <td class="p-4">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $status_color ?>">
                                    <?= ucfirst($event['status']) ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <?php if ($event['archived']): ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-200 text-slate-600">
                                        Archived
                                    </span>
                                <?php else: ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                        Active
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4">
                                <div class="flex gap-2">
                                    <?php if ($view_archived): ?>
                                        <button onclick="restoreEvent(<?= $event['id'] ?>)" 
                                                class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600 transition text-sm"
                                                title="Restore Event">
                                            <i class="fa-solid fa-rotate-left"></i> Restore
                                        </button>
                                    <?php else: ?>
                                        <button onclick="openParticipantsModal(<?= $event['id'] ?>)" 
                                                class="bg-purple-500 text-white px-3 py-1 rounded hover:bg-purple-600 transition text-sm"
                                                title="View Participants">
                                            <i class="fa-solid fa-users"></i>
                                        </button>
                                        <button onclick="openEditModal(<?= $event['id'] ?>)" 
                                                data-event='<?= htmlspecialchars(json_encode($event), ENT_QUOTES) ?>'
                                                class="edit-btn bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition text-sm"
                                                title="Edit Event">
                                            <i class="fa-solid fa-edit"></i>
                                        </button>
                                        <button onclick="archiveEvent(<?= $event['id'] ?>)" 
                                                class="bg-orange-500 text-white px-3 py-1 rounded hover:bg-orange-600 transition text-sm"
                                                title="Archive Event">
                                            <i class="fa-solid fa-archive"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Add/Edit Event Modal -->
<div id="eventModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-primary to-blue-600 text-white p-6 rounded-t-xl">
            <div class="flex justify-between items-center">
                <h3 class="text-2xl font-bold">
                    <i class="fa-solid fa-calendar-plus"></i> <span id="modalTitle">Add Event</span>
                </h3>
                <button onclick="closeModal()" class="text-white hover:text-slate-200 text-2xl">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        </div>

        <form id="eventForm" enctype="multipart/form-data" class="p-6 space-y-6">
            <input type="hidden" id="event_id" name="id">

            <!-- Event Title -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-heading text-primary"></i> Event Title <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       id="title" 
                       name="title" 
                       required 
                       placeholder="e.g., Community Clean-up Drive"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
            </div>

            <!-- Description -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-align-left text-primary"></i> Description <span class="text-red-500">*</span>
                </label>
                <textarea id="description" 
                          name="description" 
                          required 
                          rows="4"
                          placeholder="Describe the event details, objectives, and what participants can expect..."
                          class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition"></textarea>
            </div>

            <!-- Date & Time Range -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-calendar-day text-primary"></i> Start Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           id="start_date" 
                           name="start_date" 
                           required 
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-clock text-primary"></i> Start Time
                    </label>
                    <input type="time" 
                           id="start_time" 
                           name="start_time" 
                           value="08:00"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                    <p class="text-xs text-slate-500 mt-1">Default: 8:00 AM</p>
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-calendar-check text-primary"></i> End Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           id="end_date" 
                           name="end_date" 
                           required 
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-clock text-primary"></i> End Time
                    </label>
                    <input type="time" 
                           id="end_time" 
                           name="end_time" 
                           value="17:00"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                    <p class="text-xs text-slate-500 mt-1">Default: 5:00 PM</p>
                </div>
            </div>

            <!-- Location -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-location-dot text-primary"></i> Location <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       id="location" 
                       name="location" 
                       required 
                       placeholder="e.g., Barangay Hall, City Plaza, Community Center"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
            </div>

            <!-- Category & Status -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-tag text-primary"></i> Category <span class="text-red-500">*</span>
                    </label>
                    <select id="category" 
                            name="category" 
                            required 
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                        <option value="Community">🔵 Community</option>
                        <option value="Volunteer Drive">🟢 Volunteer Drive</option>
                        <option value="Fundraising">🟠 Fundraising</option>
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Category determines event color</p>
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-circle-check text-primary"></i> Event Status <span class="text-red-500">*</span>
                    </label>
                    <select id="status" 
                            name="status" 
                            required 
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                        <option value="upcoming">📅 Upcoming</option>
                        <option value="ongoing">▶️ Ongoing</option>
                        <option value="completed">✅ Completed</option>
                        <option value="cancelled">❌ Cancelled</option>
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Cancelled events won't show on user side</p>
                </div>
            </div>

            <!-- Capacity -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-users text-primary"></i> Capacity
                </label>
                <input type="number" 
                       id="capacity" 
                       name="capacity" 
                       min="0"
                       placeholder="e.g., 100"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
            </div>

            <!-- Image Uploads -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-images text-primary"></i> Event Images (Up to 4)
                </label>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                        <div>
                            <label class="block border-2 border-dashed border-slate-300 rounded-lg p-4 text-center cursor-pointer hover:border-primary transition">
                                <input type="file" 
                                       id="image<?= $i ?>" 
                                       name="image<?= $i ?>" 
                                       accept="image/*" 
                                       class="hidden" 
                                       onchange="previewImage(<?= $i ?>)">
                                <div id="preview<?= $i ?>" class="preview-container">
                                    <i class="fa-solid fa-image text-slate-400 text-3xl mb-2"></i>
                                    <p class="text-xs text-slate-500">Image <?= $i ?></p>
                                </div>
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
                <p class="text-xs text-slate-500 mt-2">Recommended: 1200x800px, Max 5MB each</p>
            </div>

            <!-- Submit Button -->
            <div class="flex gap-4 pt-4 border-t border-slate-200">
                <button type="submit" 
                        class="flex-1 bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md hover:shadow-lg">
                    <i class="fa-solid fa-save"></i> Save Event
                </button>
                <button type="button" 
                        onclick="closeModal()" 
                        class="px-6 py-3 border border-slate-300 rounded-lg hover:bg-slate-50 transition font-semibold">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Notification Toast -->
<div id="toast" class="fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 hidden z-50 max-w-md">
    <div class="flex items-start gap-3">
        <i id="toastIcon" class="text-2xl"></i>
        <div class="flex-1">
            <p id="toastMessage" class="font-semibold"></p>
        </div>
        <button onclick="hideToast()" class="text-slate-400 hover:text-slate-600">
            <i class="fa-solid fa-times"></i>
        </button>
    </div>
</div>

<!-- Participants Modal -->
<div id="participantsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-6xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-purple-500 to-purple-600 text-white p-6 rounded-t-xl">
            <div class="flex justify-between items-center">
                <h3 class="text-2xl font-bold">
                    <i class="fa-solid fa-users"></i> Event Participants
                </h3>
                <button onclick="closeParticipantsModal()" class="text-white hover:text-slate-200 text-2xl">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
            <p id="participantsEventTitle" class="text-purple-100 mt-2"></p>
        </div>

        <div class="p-6">
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-4 rounded-lg">
                    <p class="text-sm opacity-90">Total Applications</p>
                    <p id="stat_total" class="text-3xl font-bold">0</p>
                </div>
                <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 text-white p-4 rounded-lg">
                    <p class="text-sm opacity-90">Pending</p>
                    <p id="stat_pending" class="text-3xl font-bold">0</p>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-4 rounded-lg">
                    <p class="text-sm opacity-90">Approved</p>
                    <p id="stat_approved" class="text-3xl font-bold">0</p>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white p-4 rounded-lg">
                    <p class="text-sm opacity-90">Slots Used</p>
                    <p id="stat_slots" class="text-3xl font-bold">0</p>
                    <p id="stat_capacity" class="text-xs opacity-90 mt-1">/ 0 capacity</p>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="mb-4 border-b border-slate-200">
                <nav class="flex gap-2" aria-label="Tabs">
                    <button onclick="filterParticipants('all')" 
                            data-tab="all"
                            class="participant-tab border-b-2 border-primary text-primary py-3 px-4 font-semibold text-sm">
                        <i class="fa-solid fa-list"></i> All (<span id="count_all">0</span>)
                    </button>
                    <button onclick="filterParticipants('pending')" 
                            data-tab="pending"
                            class="participant-tab border-b-2 border-transparent text-slate-500 hover:text-slate-700 py-3 px-4 font-semibold text-sm">
                        <i class="fa-solid fa-clock"></i> Pending (<span id="count_pending">0</span>)
                    </button>
                    <button onclick="filterParticipants('approved')" 
                            data-tab="approved"
                            class="participant-tab border-b-2 border-transparent text-slate-500 hover:text-slate-700 py-3 px-4 font-semibold text-sm">
                        <i class="fa-solid fa-check-circle"></i> Approved (<span id="count_approved">0</span>)
                    </button>
                    <button onclick="filterParticipants('rejected')" 
                            data-tab="rejected"
                            class="participant-tab border-b-2 border-transparent text-slate-500 hover:text-slate-700 py-3 px-4 font-semibold text-sm">
                        <i class="fa-solid fa-times-circle"></i> Rejected (<span id="count_rejected">0</span>)
                    </button>
                </nav>
            </div>

            <!-- Participants Table -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="text-left p-3 text-slate-700 font-semibold">Volunteer</th>
                            <th class="text-left p-3 text-slate-700 font-semibold">Type</th>
                            <th class="text-left p-3 text-slate-700 font-semibold">Organization Details</th>
                            <th class="text-left p-3 text-slate-700 font-semibold">Contact</th>
                            <th class="text-left p-3 text-slate-700 font-semibold">Status</th>
                            <th class="text-left p-3 text-slate-700 font-semibold">Registered</th>
                        </tr>
                    </thead>
                    <tbody id="participantsTableBody">
                        <tr>
                            <td colspan="6" class="p-12 text-center text-slate-500">
                                <i class="fa-solid fa-spinner fa-spin text-4xl mb-3"></i>
                                <p>Loading participants...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="p-6 bg-slate-50 border-t border-slate-200">
            <button onclick="closeParticipantsModal()" 
                    class="w-full px-6 py-3 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-100 transition font-semibold">
                <i class="fa-solid fa-times"></i> Close
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Events Chart
const ctx = document.getElementById('eventsChart').getContext('2d');
const eventsChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Community', 'Volunteer Drive', 'Fundraising'],
        datasets: [{
            label: 'Number of Events',
            data: [<?= $community_count ?>, <?= $volunteer_count ?>, <?= $fundraising_count ?>],
            backgroundColor: [
                'rgba(59, 130, 246, 0.8)',
                'rgba(16, 185, 129, 0.8)',
                'rgba(245, 158, 11, 0.8)'
            ],
            borderColor: [
                'rgb(59, 130, 246)',
                'rgb(16, 185, 129)',
                'rgb(245, 158, 11)'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                titleFont: {
                    size: 14
                },
                bodyFont: {
                    size: 13
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Modal Functions
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add Event';
    document.getElementById('eventForm').reset();
    document.getElementById('event_id').value = '';
    
    // Set default times
    document.getElementById('start_time').value = '08:00';
    document.getElementById('end_time').value = '17:00';
    
    clearPreviews();
    
    // Reset all file inputs
    for (let i = 1; i <= 4; i++) {
        document.getElementById(`image${i}`).value = '';
    }
    
    document.getElementById('eventModal').classList.remove('hidden');
}

function openEditModal(eventId) {
    // Find the button that was clicked and get its data
    const button = event.target.closest('.edit-btn');
    const eventData = JSON.parse(button.getAttribute('data-event'));
    
    console.log('Opening edit modal for event:', eventData);
    console.log('Start date from DB:', eventData.start_date);
    console.log('End date from DB:', eventData.end_date);
    
    document.getElementById('modalTitle').textContent = 'Edit Event';
    document.getElementById('event_id').value = eventData.id;
    document.getElementById('title').value = eventData.title;
    document.getElementById('description').value = eventData.description || '';
    
    // Split datetime into date and time with better handling
    let startDate = '';
    let startTime = '08:00';
    let endDate = '';
    let endTime = '17:00';
    
    // Parse start_date
    if (eventData.start_date) {
        const startParts = eventData.start_date.split(' ');
        startDate = startParts[0] || '';
        if (startParts[1]) {
            // Extract HH:MM from HH:MM:SS
            startTime = startParts[1].substring(0, 5);
        }
        console.log('Parsed start - Date:', startDate, 'Time:', startTime);
    }
    
    // Parse end_date
    if (eventData.end_date) {
        const endParts = eventData.end_date.split(' ');
        endDate = endParts[0] || '';
        if (endParts[1]) {
            // Extract HH:MM from HH:MM:SS
            endTime = endParts[1].substring(0, 5);
        }
        console.log('Parsed end - Date:', endDate, 'Time:', endTime);
    }
    
    // Set the values
    document.getElementById('start_date').value = startDate;
    document.getElementById('end_date').value = endDate;
    document.getElementById('start_time').value = startTime;
    document.getElementById('end_time').value = endTime;
    
    console.log('Form fields set - Start Time:', document.getElementById('start_time').value, 'End Time:', document.getElementById('end_time').value);
    
    document.getElementById('location').value = eventData.location || '';
    document.getElementById('category').value = eventData.category || 'Community';
    document.getElementById('status').value = eventData.status || 'upcoming';
    document.getElementById('capacity').value = eventData.capacity || '';
    
    // Clear image previews
    clearPreviews();
    
    document.getElementById('eventModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('eventModal').classList.add('hidden');
}

function clearPreviews() {
    for (let i = 1; i <= 4; i++) {
        document.getElementById(`preview${i}`).innerHTML = `
            <i class="fa-solid fa-image text-slate-400 text-3xl mb-2"></i>
            <p class="text-xs text-slate-500">Image ${i}</p>
        `;
    }
}

function previewImage(index) {
    const file = document.getElementById(`image${index}`).files[0];
    const preview = document.getElementById(`preview${index}`);
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `<img src="${e.target.result}" class="w-full h-24 object-cover rounded">`;
        };
        reader.readAsDataURL(file);
    }
}

// Form Submission
document.getElementById('eventForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // CRITICAL: Check time values BEFORE creating FormData
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    
    console.log('=== PRE-SUBMIT TIME CHECK ===');
    console.log('Start Time Input Value:', startTimeInput.value);
    console.log('End Time Input Value:', endTimeInput.value);
    console.log('Start Time Input Element:', startTimeInput);
    console.log('End Time Input Element:', endTimeInput);
    
    // If time inputs are empty, set defaults
    if (!startTimeInput.value || startTimeInput.value === '') {
        console.warn('Start time is empty! Setting default to 08:00');
        startTimeInput.value = '08:00';
    }
    if (!endTimeInput.value || endTimeInput.value === '') {
        console.warn('End time is empty! Setting default to 17:00');
        endTimeInput.value = '17:00';
    }
    
    const formData = new FormData(this);
    const eventId = document.getElementById('event_id').value;
    const action = eventId ? 'update' : 'create';
    
    // Debug: Log form data
    console.log('=== FORM SUBMISSION ===');
    console.log('Submitting form with action:', action);
    console.log('Form Data Contents:');
    for (let pair of formData.entries()) {
        if (pair[1] instanceof File) {
            console.log(pair[0], ':', pair[1].name, pair[1].size, 'bytes');
        } else {
            console.log(pair[0], ':', pair[1]);
        }
    }
    
    // Double-check time values in FormData
    console.log('=== TIME VALUES IN FORMDATA ===');
    console.log('FormData start_time:', formData.get('start_time'));
    console.log('FormData end_time:', formData.get('end_time'));
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
    
    fetch(`?action=${action}`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        if (data.success) {
            showToast('success', data.message);
            closeModal();
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', data.message);
            console.error('Server error:', data);
        }
    })
    .catch(error => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        showToast('error', 'An error occurred. Please check console for details.');
        console.error('Fetch error:', error);
    });
});

// Archive Event
function archiveEvent(id) {
    if (!confirm('Are you sure you want to archive this event?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    
    fetch('?action=archive', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', data.message);
        }
    })
    .catch(error => {
        showToast('error', 'An error occurred. Please try again.');
        console.error('Error:', error);
    });
}

// Restore Event
function restoreEvent(id) {
    if (!confirm('Are you sure you want to restore this event?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    
    fetch('?action=restore', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message);
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('error', data.message);
        }
    })
    .catch(error => {
        showToast('error', 'An error occurred. Please try again.');
        console.error('Error:', error);
    });
}

// Toast Notification
function showToast(type, message) {
    const toast = document.getElementById('toast');
    const icon = document.getElementById('toastIcon');
    const msg = document.getElementById('toastMessage');
    
    if (type === 'success') {
        icon.className = 'fa-solid fa-check-circle text-green-500 text-2xl';
        toast.className = 'fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 z-50 max-w-md border-l-4 border-green-500';
    } else {
        icon.className = 'fa-solid fa-exclamation-circle text-red-500 text-2xl';
        toast.className = 'fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 z-50 max-w-md border-l-4 border-red-500';
    }
    
    msg.textContent = message;
    toast.classList.remove('hidden');
    
    setTimeout(hideToast, 3000);
}

function hideToast() {
    document.getElementById('toast').classList.add('hidden');
}

// Search Events
function searchEvents() {
    const searchTerm = document.getElementById('searchEvent').value.toLowerCase();
    const rows = document.querySelectorAll('#eventsTableBody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Filter Functions
function applyFilters() {
    const category = document.getElementById('categoryFilter').value;
    const status = document.getElementById('statusFilter').value;
    const archived = new URLSearchParams(window.location.search).get('archived') || '';
    
    let url = 'events.php?';
    const params = [];
    
    if (archived) params.push(`archived=${archived}`);
    if (category) params.push(`filter_category=${encodeURIComponent(category)}`);
    if (status) params.push(`filter_status=${encodeURIComponent(status)}`);
    
    url += params.join('&');
    window.location.href = url;
}

function resetFilters() {
    const archived = new URLSearchParams(window.location.search).get('archived') || '';
    const url = archived ? `events.php?archived=${archived}` : 'events.php';
    window.location.href = url;
}

// Real-time search
if (document.getElementById('searchEvent')) {
    document.getElementById('searchEvent').addEventListener('input', searchEvents);
    document.getElementById('searchEvent').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') searchEvents();
    });
}

// ============================================
// PARTICIPANTS MODAL FUNCTIONS
// ============================================

let currentEventParticipants = [];
let currentParticipantsFilter = 'all';

function openParticipantsModal(eventId) {
    document.getElementById('participantsModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    loadParticipants(eventId);
}

function closeParticipantsModal() {
    document.getElementById('participantsModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
    currentEventParticipants = [];
    currentParticipantsFilter = 'all';
}

function loadParticipants(eventId) {
    // Show loading state
    document.getElementById('participantsTableBody').innerHTML = `
        <tr>
            <td colspan="6" class="p-12 text-center text-slate-500">
                <i class="fa-solid fa-spinner fa-spin text-4xl mb-3"></i>
                <p>Loading participants...</p>
            </td>
        </tr>
    `;
    
    fetch(`?action=get_participants&event_id=${eventId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentEventParticipants = data.participants;
                displayParticipants(data);
            } else {
                showToast('error', data.message || 'Failed to load participants');
                closeParticipantsModal();
            }
        })
        .catch(error => {
            console.error('Error loading participants:', error);
            showToast('error', 'An error occurred while loading participants');
            closeParticipantsModal();
        });
}

function displayParticipants(data) {
    const event = data.event;
    const participants = data.participants;
    const stats = data.stats;
    
    // Update event title
    document.getElementById('participantsEventTitle').textContent = `
        📍 ${event.location} | 📅 ${new Date(event.start_date).toLocaleDateString()}
    `;
    
    // Update statistics
    document.getElementById('stat_total').textContent = stats.total;
    document.getElementById('stat_pending').textContent = stats.pending;
    document.getElementById('stat_approved').textContent = stats.approved;
    document.getElementById('stat_slots').textContent = stats.slots_used;
    document.getElementById('stat_capacity').textContent = `/ ${event.capacity || 'Unlimited'} capacity`;
    
    // Update tab counts
    document.getElementById('count_all').textContent = stats.total;
    document.getElementById('count_pending').textContent = stats.pending;
    document.getElementById('count_approved').textContent = stats.approved;
    
    // Count rejected
    const rejectedCount = stats.rejected || 0;
    document.getElementById('count_rejected').textContent = rejectedCount;
    
    // Render participants table
    renderParticipantsTable(participants);
}

function renderParticipantsTable(participants) {
    const tbody = document.getElementById('participantsTableBody');
    
    // Filter participants based on current filter
    let filteredParticipants = participants;
    if (currentParticipantsFilter !== 'all') {
        filteredParticipants = participants.filter(p => p.status === currentParticipantsFilter);
    }
    
    if (filteredParticipants.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="p-12 text-center text-slate-500">
                    <i class="fa-solid fa-inbox text-6xl mb-3 text-slate-300"></i>
                    <p class="text-lg font-semibold">No participants found</p>
                    <p class="text-sm mt-1">No volunteers have registered for this event yet</p>
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = filteredParticipants.map(p => {
        const statusColors = {
            'pending': 'bg-yellow-100 text-yellow-700',
            'approved': 'bg-green-100 text-green-700',
            'rejected': 'bg-red-100 text-red-700'
        };
        const statusColor = statusColors[p.status] || 'bg-slate-100 text-slate-700';
        
        const typeIcon = p.volunteer_type === 'organization' 
            ? '<i class="fa-solid fa-building text-purple-600"></i>' 
            : '<i class="fa-solid fa-user text-blue-600"></i>';
        
        const orgDetails = p.volunteer_type === 'organization' ? `
            <div class="text-sm">
                <strong>${escapeHtml(p.organization_name || 'N/A')}</strong>
            </div>
            <div class="text-xs text-slate-500">
                ${escapeHtml(p.organization_type || 'N/A')}
            </div>
            <div class="text-xs text-slate-500">
                <i class="fa-solid fa-users"></i> ${p.num_members || 0} members
            </div>
        ` : '<span class="text-slate-400 text-sm">-</span>';
        
        return `
            <tr class="border-b border-slate-100 hover:bg-slate-50">
                <td class="p-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-primary to-blue-600 rounded-full flex items-center justify-center text-white font-bold">
                            ${p.user_name ? p.user_name.charAt(0).toUpperCase() : '?'}
                        </div>
                        <div>
                            <div class="font-semibold text-slate-800">${escapeHtml(p.user_name || 'Unknown')}</div>
                        </div>
                    </div>
                </td>
                <td class="p-3">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold ${
                        p.volunteer_type === 'organization' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'
                    }">
                        ${typeIcon} ${p.volunteer_type === 'organization' ? 'Organization' : 'Individual'}
                    </span>
                </td>
                <td class="p-3">
                    ${orgDetails}
                </td>
                <td class="p-3">
                    <div class="text-sm text-slate-600">
                        ${p.user_email ? `<div><i class="fa-solid fa-envelope text-primary"></i> ${escapeHtml(p.user_email)}</div>` : '<span class="text-slate-400">No email</span>'}
                    </div>
                </td>
                <td class="p-3">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold ${statusColor}">
                        ${p.status.charAt(0).toUpperCase() + p.status.slice(1)}
                    </span>
                </td>
                <td class="p-3">
                    <div class="text-sm text-slate-600">
                        ${new Date(p.applied_at || p.created_at).toLocaleDateString()}
                    </div>
                    <div class="text-xs text-slate-500">
                        ${new Date(p.applied_at || p.created_at).toLocaleTimeString()}
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function filterParticipants(status) {
    currentParticipantsFilter = status;
    
    // Update tab styles
    document.querySelectorAll('.participant-tab').forEach(tab => {
        if (tab.dataset.tab === status) {
            tab.className = 'participant-tab border-b-2 border-primary text-primary py-3 px-4 font-semibold text-sm';
        } else {
            tab.className = 'participant-tab border-b-2 border-transparent text-slate-500 hover:text-slate-700 py-3 px-4 font-semibold text-sm';
        }
    });
    
    // Re-render table with filter
    renderParticipantsTable(currentEventParticipants);
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text ? text.replace(/[&<>"']/g, m => map[m]) : '';
}
</script>

</div>
<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
