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

function handleCreateEvent($pdo) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '00:00';
    $end_time = $_POST['end_time'] ?? '23:59';
    $location = $_POST['location'] ?? '';
    $category = $_POST['category'] ?? 'Community';
    $status = $_POST['status'] ?? 'upcoming';
    $capacity = intval($_POST['capacity'] ?? 0);
    
    if (empty($title) || empty($start_date) || empty($end_date) || empty($location)) {
        throw new Exception('Please fill in all required fields');
    }
    
    // Combine date and time
    $start_datetime = $start_date . ' ' . $start_time;
    $end_datetime = $end_date . ' ' . $end_time;
    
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
    $start_time = $_POST['start_time'] ?? '00:00';
    $end_time = $_POST['end_time'] ?? '23:59';
    $location = $_POST['location'] ?? '';
    $category = $_POST['category'] ?? 'Community';
    $status = $_POST['status'] ?? 'upcoming';
    $capacity = intval($_POST['capacity'] ?? 0);
    
    if ($id <= 0 || empty($title) || empty($location)) {
        throw new Exception('Invalid event data');
    }
    
    // Combine date and time
    $start_datetime = $start_date . ' ' . $start_time;
    $end_datetime = $end_date . ' ' . $end_time;
    
    // Get existing images
    $stmt = $pdo->prepare("SELECT image1, image2, image3, image4 FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    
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
    if (!empty($filter_status) && in_array($filter_status, ['upcoming', 'ongoing', 'finished', 'cancelled'])) {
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
            SUM(CASE WHEN status = 'finished' AND archived = 0 THEN 1 ELSE 0 END) as finished,
            SUM(CASE WHEN status = 'cancelled' AND archived = 0 THEN 1 ELSE 0 END) as cancelled
         FROM events"
    );
    $status_stats = $stmt->fetch();
    $upcoming_count = $status_stats['upcoming'] ?? 0;
    $ongoing_count = $status_stats['ongoing'] ?? 0;
    $finished_count = $status_stats['finished'] ?? 0;
    $cancelled_count = $status_stats['cancelled'] ?? 0;
    
} catch (PDOException $e) {
    error_log("Events fetch error: " . $e->getMessage());
    $events = [];
    $community_count = 0;
    $volunteer_count = 0;
    $fundraising_count = 0;
    $upcoming_count = 0;
    $ongoing_count = 0;
    $finished_count = 0;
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
        <div class="flex items-center gap-3">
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
                    <p class="text-sm opacity-90">Finished Events</p>
                    <p class="text-3xl font-bold"><?= $finished_count ?></p>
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
                    <option value="finished" <?= $filter_status === 'finished' ? 'selected' : '' ?>>✅ Finished</option>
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
                        <th class="text-left p-4 text-slate-700 font-semibold">#</th>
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
                                'finished' => 'bg-slate-100 text-slate-700',
                                'cancelled' => 'bg-red-100 text-red-700'
                            ];
                            $status_color = $status_colors[$event['status']] ?? 'bg-slate-100 text-slate-700';
                        ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition <?= $event['archived'] ? 'opacity-50' : '' ?>">
                            <td class="p-4 text-slate-600"><?= $index + 1 ?></td>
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
                    <i class="fa-solid fa-heading text-primary"></i> Event Title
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
                    <i class="fa-solid fa-align-left text-primary"></i> Description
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
                        <i class="fa-solid fa-calendar-day text-primary"></i> Start Date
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
                           required 
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-calendar-check text-primary"></i> End Date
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
                           required 
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                </div>
            </div>

            <!-- Location -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-location-dot text-primary"></i> Location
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
                        <i class="fa-solid fa-tag text-primary"></i> Category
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
                        <i class="fa-solid fa-circle-check text-primary"></i> Event Status
                    </label>
                    <select id="status" 
                            name="status" 
                            required 
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary transition">
                        <option value="upcoming">📅 Upcoming</option>
                        <option value="ongoing">▶️ Ongoing</option>
                        <option value="finished">✅ Finished</option>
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
    
    document.getElementById('modalTitle').textContent = 'Edit Event';
    document.getElementById('event_id').value = eventData.id;
    document.getElementById('title').value = eventData.title;
    document.getElementById('description').value = eventData.description || '';
    
    // Split datetime into date and time
    const startDate = eventData.start_date.split(' ')[0];
    const endDate = eventData.end_date.split(' ')[0];
    const startTime = eventData.start_date.split(' ')[1] || '00:00:00';
    const endTime = eventData.end_date.split(' ')[1] || '23:59:59';
    
    document.getElementById('start_date').value = startDate;
    document.getElementById('end_date').value = endDate;
    document.getElementById('start_time').value = startTime.substring(0, 5);
    document.getElementById('end_time').value = endTime.substring(0, 5);
    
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
    
    const formData = new FormData(this);
    const eventId = document.getElementById('event_id').value;
    const action = eventId ? 'update' : 'create';
    
    // Debug: Log form data
    console.log('Submitting form with action:', action);
    for (let pair of formData.entries()) {
        if (pair[1] instanceof File) {
            console.log(pair[0], ':', pair[1].name, pair[1].size, 'bytes');
        } else {
            console.log(pair[0], ':', pair[1]);
        }
    }
    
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
</script>

</div>
<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
