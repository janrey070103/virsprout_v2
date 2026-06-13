<?php
// Admin Volunteers Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Get admin info
$admin_id = $_SESSION['admin_id'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_GET['action']) {
            case 'update_status':
                handleUpdateStatus($pdo, $admin_id);
                break;
            case 'assign_event':
                handleAssignEvent($pdo, $admin_id);
                break;
            case 'archive':
                handleArchive($pdo, $admin_id);
                break;
            case 'restore':
                handleRestore($pdo, $admin_id);
                break;
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

function handleUpdateStatus($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    
    if ($id <= 0 || !in_array($status, ['pending', 'approved', 'rejected'])) {
        throw new Exception('Invalid data');
    }
    
    // Get volunteer details for notification
    $stmt = $pdo->prepare(
        "SELECT v.user_id, u.name, e.title as event_title 
         FROM volunteers v 
         LEFT JOIN users u ON v.user_id = u.id 
         LEFT JOIN events e ON v.event_id = e.id 
         WHERE v.id = ?"
    );
    $stmt->execute([$id]);
    $volunteer = $stmt->fetch();
    
    $stmt = $pdo->prepare("UPDATE volunteers SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    logAdminActivity($pdo, 'Updated Volunteer Status', "Volunteer ID: $id - Status: $status");
    
    // Notify user about status change
    if ($volunteer && $volunteer['user_id']) {
        require_once '../includes/notificator.php';
        $event_name = $volunteer['event_title'] ?? 'the event';
        
        if ($status === 'approved') {
            createNotification(
                $volunteer['user_id'],
                "Your volunteer application for '{$event_name}' has been approved! 🎉",
                'success'
            );
        } elseif ($status === 'rejected') {
            createNotification(
                $volunteer['user_id'],
                "Your volunteer application for '{$event_name}' was not accepted this time.",
                'warning'
            );
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Status updated successfully!']);
    exit();
}

function handleAssignEvent($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    $event_id = intval($_POST['event_id'] ?? 0);
    
    if ($id <= 0 || $event_id <= 0) {
        throw new Exception('Invalid data');
    }
    
    $stmt = $pdo->prepare("UPDATE volunteers SET event_id = ?, status = 'approved', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$event_id, $id]);
    
    logAdminActivity($pdo, 'Assigned Volunteer to Event', "Volunteer ID: $id - Event ID: $event_id");
    
    echo json_encode(['success' => true, 'message' => 'Volunteer assigned to event successfully!']);
    exit();
}

function handleArchive($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('Invalid volunteer ID');
    }
    
    $stmt = $pdo->prepare("UPDATE volunteers SET status = 'archived', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    
    logAdminActivity($pdo, 'Archived Volunteer', "Volunteer ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'Volunteer archived successfully!']);
    exit();
}

function handleRestore($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('Invalid volunteer ID');
    }
    
    $stmt = $pdo->prepare("UPDATE volunteers SET status = 'pending', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    
    logAdminActivity($pdo, 'Restored Volunteer', "Volunteer ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'Volunteer restored successfully!']);
    exit();
}

// Get filter parameters
$filter_type = $_GET['type'] ?? '';
$filter_status = $_GET['status'] ?? '';
$tab = $_GET['tab'] ?? 'all';

// Fetch volunteers
try {
    // Base query with event details and user email
    $sql = "SELECT v.*, e.title as event_title, u.name as user_name, u.email as user_email 
            FROM volunteers v 
            LEFT JOIN events e ON v.event_id = e.id 
            LEFT JOIN users u ON v.user_id = u.id 
            WHERE 1=1";
    
    $params = [];
    
    // Tab filtering
    if ($tab === 'pending') {
        $sql .= " AND v.status = 'pending'";
    } elseif ($tab === 'approved') {
        $sql .= " AND v.status = 'approved'";
    } elseif ($tab === 'archived') {
        $sql .= " AND v.status = 'archived'";
    } else {
        // All tab - exclude archived
        $sql .= " AND v.status != 'archived'";
    }
    
    // Type filter
    if (!empty($filter_type) && in_array($filter_type, ['individual', 'organization'])) {
        $sql .= " AND v.volunteer_type = ?";
        $params[] = $filter_type;
    }
    
    // Additional status filter
    if (!empty($filter_status) && in_array($filter_status, ['pending', 'approved', 'rejected'])) {
        $sql .= " AND v.status = ?";
        $params[] = $filter_status;
    }
    
    $sql .= " ORDER BY v.applied_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $volunteers = $stmt->fetchAll();
    
    // Fetch events for assignment dropdown
    $stmt = $pdo->query("SELECT id, title FROM events WHERE archived = 0 AND status != 'cancelled' ORDER BY start_date ASC");
    $events = $stmt->fetchAll();
    
    // Statistics
    $stmt = $pdo->query(
        "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
            SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived,
            SUM(CASE WHEN volunteer_type = 'individual' THEN 1 ELSE 0 END) as individuals,
            SUM(CASE WHEN volunteer_type = 'organization' THEN 1 ELSE 0 END) as organizations
         FROM volunteers 
         WHERE status != 'archived'"
    );
    $stats = $stmt->fetch();
    
} catch (PDOException $e) {
    error_log("Volunteers fetch error: " . $e->getMessage());
    $volunteers = [];
    $events = [];
    $stats = [
        'total' => 0, 'pending' => 0, 'approved' => 0, 
        'rejected' => 0, 'archived' => 0, 
        'individuals' => 0, 'organizations' => 0
    ];
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h2 class="text-3xl font-bold text-primary mb-2">
                <i class="fa-solid fa-users"></i> Volunteer Applications Management
            </h2>
            <p class="text-slate-600">Track and manage volunteer applications for events</p>
        </div>
        <div class="flex items-center gap-2">
            <input type="text" 
                   id="searchVolunteer" 
                   placeholder="Search by name, email, event..." 
                   class="border border-slate-300 px-4 py-2 rounded-lg w-80 focus:outline-none focus:ring-2 focus:ring-primary">
            <button onclick="searchVolunteers()" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                <i class="fa-solid fa-search"></i>
            </button>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Total Applications</p>
                    <p class="text-3xl font-bold"><?= $stats['total'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-clipboard-list text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Pending Review</p>
                    <p class="text-3xl font-bold"><?= $stats['pending'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-clock text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Approved</p>
                    <p class="text-3xl font-bold"><?= $stats['approved'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-check-circle text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-slate-500 to-slate-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Archived</p>
                    <p class="text-3xl font-bold"><?= $stats['archived'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-archive text-4xl opacity-50"></i>
            </div>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="mb-6">
        <div class="border-b border-slate-200">
            <nav class="flex gap-2" aria-label="Tabs">
                <a href="volunteers.php?tab=all" 
                   class="<?= $tab === 'all' ? 'border-primary text-primary' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' ?> whitespace-nowrap py-4 px-6 border-b-2 font-semibold text-sm transition">
                    <i class="fa-solid fa-list"></i> All (<?= $stats['total'] ?>)
                </a>
                <a href="volunteers.php?tab=pending" 
                   class="<?= $tab === 'pending' ? 'border-yellow-500 text-yellow-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' ?> whitespace-nowrap py-4 px-6 border-b-2 font-semibold text-sm transition">
                    <i class="fa-solid fa-clock"></i> Pending (<?= $stats['pending'] ?>)
                </a>
                <a href="volunteers.php?tab=approved" 
                   class="<?= $tab === 'approved' ? 'border-green-500 text-green-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' ?> whitespace-nowrap py-4 px-6 border-b-2 font-semibold text-sm transition">
                    <i class="fa-solid fa-check-circle"></i> Approved (<?= $stats['approved'] ?>)
                </a>
                <a href="volunteers.php?tab=archived" 
                   class="<?= $tab === 'archived' ? 'border-slate-500 text-slate-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' ?> whitespace-nowrap py-4 px-6 border-b-2 font-semibold text-sm transition">
                    <i class="fa-solid fa-archive"></i> Archived (<?= $stats['archived'] ?>)
                </a>
            </nav>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="mb-6 flex flex-wrap gap-4 items-center">
        <form method="GET" class="flex gap-3 flex-wrap items-center">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
            
            <select name="type" 
                    class="px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"
                    onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="individual" <?= $filter_type === 'individual' ? 'selected' : '' ?>>Individual</option>
                <option value="organization" <?= $filter_type === 'organization' ? 'selected' : '' ?>>Organization</option>
            </select>
            
            <?php if ($tab === 'all'): ?>
            <select name="status" 
                    class="px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"
                    onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $filter_status === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
            <?php endif; ?>
            
            <?php if (!empty($filter_type) || !empty($filter_status)): ?>
                <a href="volunteers.php?tab=<?= htmlspecialchars($tab) ?>" 
                   class="px-4 py-2 bg-slate-300 text-slate-700 rounded-lg hover:bg-slate-400 transition">
                    <i class="fa-solid fa-times"></i> Clear Filters
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Volunteers Table -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden p-6">
        <div class="overflow-x-auto">
            <table class="table-auto w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-primary to-blue-600 text-white">
                        <th class="text-left p-4 font-semibold">Type</th>
                        <th class="text-left p-4 font-semibold">Name / Organization</th>
                        <th class="text-left p-4 font-semibold">Email</th>
                        <th class="text-left p-4 font-semibold">Event</th>
                        <th class="text-left p-4 font-semibold">Applied</th>
                        <th class="text-left p-4 font-semibold">Status</th>
                        <th class="text-right p-4 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($volunteers)): ?>
                        <tr>
                            <td colspan="7" class="p-12 text-center text-slate-500">
                                <i class="fa-solid fa-inbox text-6xl mb-3 text-slate-300"></i>
                                <p class="text-lg font-semibold">No volunteer applications found</p>
                                <p class="text-sm mt-1">Applications will appear here when volunteers sign up</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($volunteers as $index => $volunteer): ?>
                            <tr class="<?= $index % 2 === 0 ? 'bg-white' : 'bg-slate-50' ?> hover:bg-blue-50 transition" data-volunteer-card>
                                <td class="p-4">
                                    <?php if ($volunteer['volunteer_type'] === 'individual'): ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                                            <i class="fa-solid fa-user"></i> Individual
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">
                                            <i class="fa-solid fa-building"></i> Organization
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4">
                                    <div class="font-semibold text-slate-800">
                                        <?= htmlspecialchars($volunteer['user_name'] ?? 'N/A') ?>
                                    </div>
                                    <?php if ($volunteer['volunteer_type'] === 'organization' && $volunteer['organization_name']): ?>
                                        <div class="text-sm text-slate-500">
                                            <i class="fa-solid fa-building"></i> <?= htmlspecialchars($volunteer['organization_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <?php 
                                    // Use volunteer email first, fallback to user email from JOIN
                                    $display_email = $volunteer['email'] ?? $volunteer['user_email'] ?? null;
                                    ?>
                                    <?php if ($display_email): ?>
                                        <div class="flex items-center gap-2">
                                            <i class="fa-solid fa-envelope text-primary"></i>
                                            <span><?= htmlspecialchars($display_email) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic">No email</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <?php if ($volunteer['event_id']): ?>
                                        <span class="text-primary font-semibold">
                                            <?= htmlspecialchars($volunteer['event_title'] ?? "Event #{$volunteer['event_id']}") ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <div><?= date('M d, Y', strtotime($volunteer['applied_at'])) ?></div>
                                    <div class="text-xs text-slate-500"><?= date('g:i A', strtotime($volunteer['applied_at'])) ?></div>
                                </td>
                                <td class="p-4">
                                    <?php
                                    $status_colors = [
                                        'pending' => 'bg-yellow-100 text-yellow-700',
                                        'approved' => 'bg-green-100 text-green-700',
                                        'rejected' => 'bg-red-100 text-red-700',
                                        'archived' => 'bg-slate-100 text-slate-700'
                                    ];
                                    $color_class = $status_colors[$volunteer['status']] ?? 'bg-slate-100 text-slate-700';
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $color_class ?>">
                                        <?= ucfirst($volunteer['status']) ?>
                                    </span>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex gap-2 justify-end">
                                        <?php if ($volunteer['status'] === 'archived'): ?>
                                            <button onclick="restoreVolunteer(<?= $volunteer['id'] ?>)" 
                                                    class="bg-green-500 text-white px-3 py-1.5 rounded hover:bg-green-600 transition text-sm shadow-sm"
                                                    title="Restore">
                                                <i class="fa-solid fa-rotate-left"></i> Restore
                                            </button>
                                        <?php else: ?>
                                            <button onclick="openDetailsModal(<?= htmlspecialchars(json_encode($volunteer), ENT_QUOTES) ?>)" 
                                                    class="bg-blue-500 text-white px-3 py-1.5 rounded hover:bg-blue-600 transition text-sm shadow-sm"
                                                    title="View Details">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                            
                                            <?php if ($volunteer['status'] === 'pending'): ?>
                                                <button onclick="updateStatus(<?= $volunteer['id'] ?>, 'approved')" 
                                                        class="bg-green-500 text-white px-3 py-1.5 rounded hover:bg-green-600 transition text-sm shadow-sm"
                                                        title="Approve">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                                <button onclick="updateStatus(<?= $volunteer['id'] ?>, 'rejected')" 
                                                        class="bg-orange-400 text-white px-3 py-1.5 rounded hover:bg-orange-500 transition text-sm shadow-sm"
                                                        title="Reject">
                                                    <i class="fa-solid fa-times"></i>
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button onclick="archiveVolunteer(<?= $volunteer['id'] ?>)" 
                                                    class="bg-slate-400 text-white px-3 py-1.5 rounded hover:bg-slate-500 transition text-sm shadow-sm"
                                                    title="Archive">
                                                <i class="fa-solid fa-archive"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Results Summary -->
        <?php if (!empty($volunteers)): ?>
            <div class="mt-4 pt-4 border-t border-slate-200 text-sm text-slate-600 text-center">
                Showing <strong><?= count($volunteers) ?></strong> application(s)
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Volunteer Details Modal -->
<div id="detailsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-primary to-blue-600 text-white p-6 rounded-t-xl">
            <div class="flex justify-between items-center">
                <h3 class="text-2xl font-bold">
                    <i class="fa-solid fa-user-circle"></i> Volunteer Details
                </h3>
                <button onclick="closeDetailsModal()" class="text-white hover:text-slate-200 text-2xl">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        </div>

        <div id="detailsContent" class="p-6 space-y-4">
            <!-- Content will be populated by JavaScript -->
        </div>

        <div class="p-6 bg-slate-50 border-t border-slate-200">
            <div id="assignEventSection" class="mb-4">
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-calendar"></i> Assign to Event
                </label>
                <div class="flex gap-2">
                    <select id="assign_event_id" class="flex-1 px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="">Select Event...</option>
                        <?php foreach ($events as $event): ?>
                            <option value="<?= $event['id'] ?>"><?= htmlspecialchars($event['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button onclick="assignEvent()" 
                            class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600 transition font-semibold">
                        <i class="fa-solid fa-link"></i> Assign
                    </button>
                </div>
            </div>

            <button onclick="closeDetailsModal()" 
                    class="w-full px-6 py-3 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-100 transition font-semibold">
                <i class="fa-solid fa-times"></i> Close
            </button>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 z-50 max-w-md hidden">
    <div class="flex items-center gap-3">
        <i id="toastIcon" class="fa-solid fa-check-circle text-green-500 text-2xl"></i>
        <p id="toastMessage" class="text-slate-700 font-medium"></p>
    </div>
</div>

<script>
let currentVolunteerId = null;

function openDetailsModal(volunteer) {
    currentVolunteerId = volunteer.id;
    
    const content = document.getElementById('detailsContent');
    content.innerHTML = `
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="text-sm font-semibold text-slate-600">Type</label>
                <p class="text-slate-800">${volunteer.volunteer_type === 'individual' ? '👤 Individual' : '🏢 Organization'}</p>
            </div>
            <div>
                <label class="text-sm font-semibold text-slate-600">Full Name</label>
                <p class="text-slate-800">${volunteer.user_name || 'N/A'}</p>
            </div>
            ${volunteer.organization_name ? `
            <div>
                <label class="text-sm font-semibold text-slate-600">Organization</label>
                <p class="text-slate-800">${volunteer.organization_name}</p>
            </div>
            ` : ''}
            ${volunteer.volunteer_type === 'individual' && volunteer.individual_age ? `
            <div>
                <label class="text-sm font-semibold text-slate-600">Age</label>
                <p class="text-slate-800">${volunteer.individual_age} years old</p>
            </div>
            ` : ''}
            ${volunteer.volunteer_type === 'individual' && volunteer.classification ? `
            <div>
                <label class="text-sm font-semibold text-slate-600">Classification/Profession</label>
                <p class="text-slate-800"><span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-lg text-sm font-medium">${volunteer.classification}</span></p>
            </div>
            ` : ''}
            <div>
                <label class="text-sm font-semibold text-slate-600">Email</label>
                <p class="text-slate-800">${volunteer.email || volunteer.user_email || 'N/A'}</p>
            </div>
            <div>
                <label class="text-sm font-semibold text-slate-600">Status</label>
                <p class="text-slate-800"><span class="px-3 py-1 rounded-full text-xs font-semibold ${getStatusColor(volunteer.status)}">${ucfirst(volunteer.status)}</span></p>
            </div>
            <div>
                <label class="text-sm font-semibold text-slate-600">Applied Date</label>
                <p class="text-slate-800">${new Date(volunteer.applied_at).toLocaleDateString()}</p>
            </div>
        </div>
        
        ${volunteer.message ? `
        <div class="mt-4">
            <label class="text-sm font-semibold text-slate-600">Message</label>
            <div class="mt-1 p-3 bg-slate-50 rounded border border-slate-200 text-slate-700">
                ${volunteer.message}
            </div>
        </div>
        ` : ''}
        
        ${volunteer.event_title ? `
        <div class="mt-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded">
            <p class="text-sm font-semibold text-blue-700">Assigned Event</p>
            <p class="text-blue-600">${volunteer.event_title}</p>
        </div>
        ` : ''}
    `;
    
    // Show/hide assign event section based on status
    const assignSection = document.getElementById('assignEventSection');
    if (volunteer.status === 'archived' || volunteer.event_id) {
        assignSection.style.display = 'none';
    } else {
        assignSection.style.display = 'block';
    }
    
    document.getElementById('detailsModal').classList.remove('hidden');
}

function closeDetailsModal() {
    document.getElementById('detailsModal').classList.add('hidden');
    currentVolunteerId = null;
}

function getStatusColor(status) {
    const colors = {
        'pending': 'bg-yellow-100 text-yellow-700',
        'approved': 'bg-green-100 text-green-700',
        'rejected': 'bg-red-100 text-red-700',
        'archived': 'bg-slate-100 text-slate-700'
    };
    return colors[status] || 'bg-slate-100 text-slate-700';
}

function ucfirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function updateStatus(id, status) {
    const statusText = ucfirst(status);
    if (!confirm(`Are you sure you want to ${status} this application?`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('status', status);
    
    fetch('?action=update_status', {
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

function assignEvent() {
    const eventId = document.getElementById('assign_event_id').value;
    
    if (!eventId) {
        showToast('error', 'Please select an event');
        return;
    }
    
    if (!currentVolunteerId) {
        showToast('error', 'Invalid volunteer ID');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', currentVolunteerId);
    formData.append('event_id', eventId);
    
    fetch('?action=assign_event', {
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

function archiveVolunteer(id) {
    if (!confirm('Are you sure you want to archive this volunteer application?')) {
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

function restoreVolunteer(id) {
    if (!confirm('Are you sure you want to restore this volunteer application?')) {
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
    
    setTimeout(() => toast.classList.add('hidden'), 3000);
}

// Search Volunteers
function searchVolunteers() {
    const searchTerm = document.getElementById('searchVolunteer').value.toLowerCase();
    const cards = document.querySelectorAll('[data-volunteer-card]');
    
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

// Real-time search
document.getElementById('searchVolunteer').addEventListener('input', searchVolunteers);
document.getElementById('searchVolunteer').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchVolunteers();
});
</script>

</div>
<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
