<?php
// Admin Updates Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Get admin info
$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['user_name'] ?? 'Admin';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_GET['action']) {
            case 'create':
                handleCreateUpdate($pdo, $admin_id, $admin_name);
                break;
            case 'update':
                handleUpdateUpdate($pdo, $admin_id);
                break;
            case 'archive':
                handleArchiveUpdate($pdo, $admin_id);
                break;
            case 'restore':
                handleRestoreUpdate($pdo, $admin_id);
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

function handleCreateUpdate($pdo, $admin_id, $admin_name) {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $date_posted = $_POST['date_posted'] ?? date('Y-m-d H:i:s');
    
    // Convert datetime-local format to MySQL datetime
    if (!empty($date_posted) && strpos($date_posted, 'T') !== false) {
        $date_posted = str_replace('T', ' ', $date_posted) . ':00';
    }
    
    if (empty($title) || empty($content)) {
        throw new Exception('Title and content are required');
    }
    
    // Handle image upload
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image = uploadFile($_FILES['image'], 'image');
    }
    
    // Handle attachment upload
    $attachment = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $attachment = uploadFile($_FILES['attachment'], 'attachment');
    }
    
    $stmt = $pdo->prepare(
        "INSERT INTO charity_updates (title, content, image, attachment, author_id, author_name, date_posted) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    
    $stmt->execute([$title, $content, $image, $attachment, $admin_id, $admin_name, $date_posted]);
    
    logAdminActivity($pdo, 'Created Update', "Update: $title");
    
    // Notify all users about new update
    require_once '../includes/notificator.php';
    $stmt_users = $pdo->query("SELECT id FROM users WHERE archived = 0 AND email_verified = 1");
    $users = $stmt_users->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($users as $user_id) {
        createNotification($user_id, "New update posted: {$title}", 'info');
    }
    
    echo json_encode(['success' => true, 'message' => 'Update created successfully!']);
    exit();
}

function handleUpdateUpdate($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $date_posted = $_POST['date_posted'] ?? date('Y-m-d H:i:s');
    
    // Convert datetime-local format to MySQL datetime
    if (!empty($date_posted) && strpos($date_posted, 'T') !== false) {
        $date_posted = str_replace('T', ' ', $date_posted) . ':00';
    }
    
    if ($id <= 0 || empty($title) || empty($content)) {
        throw new Exception('Invalid update data');
    }
    
    // Get existing files
    $stmt = $pdo->prepare("SELECT image, attachment FROM charity_updates WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    
    $image = $existing['image'];
    $attachment = $existing['attachment'];
    
    // Handle new image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image = uploadFile($_FILES['image'], 'image');
        // Delete old image
        if ($existing['image']) {
            @unlink(__DIR__ . '/../uploads/updates/' . $existing['image']);
        }
    }
    
    // Handle new attachment upload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $attachment = uploadFile($_FILES['attachment'], 'attachment');
        // Delete old attachment
        if ($existing['attachment']) {
            @unlink(__DIR__ . '/../uploads/updates/' . $existing['attachment']);
        }
    }
    
    $stmt = $pdo->prepare(
        "UPDATE charity_updates SET title = ?, content = ?, image = ?, attachment = ?, date_posted = ?, updated_at = NOW() 
         WHERE id = ?"
    );
    
    $stmt->execute([$title, $content, $image, $attachment, $date_posted, $id]);
    
    logAdminActivity($pdo, 'Updated Update', "Update ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'Update updated successfully!']);
    exit();
}

function handleArchiveUpdate($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('Invalid update ID');
    }
    
    $stmt = $pdo->prepare("UPDATE charity_updates SET archived = 1 WHERE id = ?");
    $stmt->execute([$id]);
    
    logAdminActivity($pdo, 'Archived Update', "Update ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'Update archived successfully!']);
    exit();
}

function handleRestoreUpdate($pdo, $admin_id) {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        throw new Exception('Invalid update ID');
    }
    
    $stmt = $pdo->prepare("UPDATE charity_updates SET archived = 0 WHERE id = ?");
    $stmt->execute([$id]);
    
    logAdminActivity($pdo, 'Restored Update', "Update ID: $id");
    
    echo json_encode(['success' => true, 'message' => 'Update restored successfully!']);
    exit();
}

function uploadFile($file, $type) {
    $upload_dir = __DIR__ . '/../uploads/updates/';
    
    if (!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            throw new Exception('Failed to create upload directory');
        }
    }
    
    if ($type === 'image') {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Invalid image type. Allowed: JPG, PNG, WEBP');
        }
    } else {
        // Allow common attachment types
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 
                         'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Invalid attachment type. Allowed: PDF, DOC, DOCX, XLS, XLSX');
        }
    }
    
    $max_size = 10 * 1024 * 1024; // 10MB
    if ($file['size'] > $max_size) {
        throw new Exception('File too large. Max size: 10MB');
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $type . '_' . time() . '_' . uniqid() . '.' . $ext;
    $destination = $upload_dir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Failed to upload file');
    }
    
    return $filename;
}

// Handle search and archive view
$search = $_GET['search'] ?? '';
$view_archived = isset($_GET['archived']) && $_GET['archived'] === '1';

// Fetch updates
try {
    if ($view_archived) {
        // Show only archived updates
        if (!empty($search)) {
            $stmt = $pdo->prepare(
                "SELECT * FROM charity_updates 
                 WHERE archived = 1 AND (title LIKE ? OR content LIKE ?)
                 ORDER BY date_posted DESC"
            );
            $searchTerm = "%{$search}%";
            $stmt->execute([$searchTerm, $searchTerm]);
        } else {
            $stmt = $pdo->query(
                "SELECT * FROM charity_updates 
                 WHERE archived = 1
                 ORDER BY date_posted DESC"
            );
        }
    } else {
        // Show only active updates
        if (!empty($search)) {
            $stmt = $pdo->prepare(
                "SELECT * FROM charity_updates 
                 WHERE archived = 0 AND (title LIKE ? OR content LIKE ?)
                 ORDER BY date_posted DESC"
            );
            $searchTerm = "%{$search}%";
            $stmt->execute([$searchTerm, $searchTerm]);
        } else {
            $stmt = $pdo->query(
                "SELECT * FROM charity_updates 
                 WHERE archived = 0
                 ORDER BY date_posted DESC"
            );
        }
    }
    $updates = $stmt->fetchAll();
    
    // Statistics
    $stmt = $pdo->query(
        "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN archived = 0 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN archived = 1 THEN 1 ELSE 0 END) as archived
         FROM charity_updates"
    );
    $stats = $stmt->fetch();
    
} catch (PDOException $e) {
    error_log("Updates fetch error: " . $e->getMessage());
    $updates = [];
    $stats = ['total' => 0, 'active' => 0, 'archived' => 0];
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-3xl font-bold text-sky-700 mb-2">
                <i class="fa-solid fa-newspaper"></i> Updates & Announcements Management
            </h2>
            <p class="text-slate-600">Manage charity updates, news, and announcements</p>
        </div>
        <div class="flex items-center gap-3">
            <?php if ($view_archived): ?>
                <a href="updates.php" class="bg-slate-500 text-white px-4 py-2.5 rounded-lg hover:bg-slate-600 transition flex items-center gap-2 shadow-sm font-medium">
                    <i class="fa-solid fa-list"></i> Active View
                </a>
            <?php else: ?>
                <a href="updates.php?archived=1" class="bg-slate-500 text-white px-4 py-2.5 rounded-lg hover:bg-slate-600 transition flex items-center gap-2 shadow-sm font-medium">
                    <i class="fa-solid fa-archive"></i> Archive View
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Action Bar -->
    <div class="mb-6 flex flex-wrap gap-4 items-center justify-between">
        <div class="flex gap-3">
            <button onclick="openAddModal()" 
                    class="bg-sky-500 text-white px-5 py-2.5 rounded-lg hover:bg-sky-600 transition shadow-md hover:shadow-lg font-semibold flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Update
            </button>
        </div>

        <!-- Search Form -->
        <form method="GET" class="flex gap-2">
            <?php if ($view_archived): ?>
                <input type="hidden" name="archived" value="1">
            <?php endif; ?>
            <div class="relative">
                <input type="text" 
                       name="search" 
                       value="<?= htmlspecialchars($search) ?>"
                       placeholder="Search updates..."
                       class="px-4 py-2.5 pr-10 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500 w-64">
                <i class="fa-solid fa-search absolute right-3 top-1/2 transform -translate-y-1/2 text-slate-400"></i>
            </div>
            <button type="submit" 
                    class="bg-sky-500 text-white px-5 py-2.5 rounded-lg hover:bg-sky-600 transition font-semibold">
                <i class="fa-solid fa-search"></i> Search
            </button>
            <?php if (!empty($search)): ?>
                <a href="updates.php<?= $view_archived ? '?archived=1' : '' ?>" 
                   class="bg-slate-300 text-slate-700 px-5 py-2.5 rounded-lg hover:bg-slate-400 transition font-semibold">
                    <i class="fa-solid fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-gradient-to-br from-sky-500 to-sky-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Total Updates</p>
                    <p class="text-3xl font-bold"><?= $stats['total'] ?? 0 ?></p>
                </div>
                <i class="fa-solid fa-newspaper text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-6 rounded-xl shadow-md hover:shadow-lg transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Active Updates</p>
                    <p class="text-3xl font-bold"><?= $stats['active'] ?? 0 ?></p>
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

    <!-- Updates Table -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden p-6">
        <?php if (!empty($search) || $view_archived): ?>
            <div class="mb-4 p-3 bg-sky-50 border-l-4 border-sky-500 rounded">
                <p class="text-sm text-sky-700">
                    <?php if (!empty($search)): ?>
                        <i class="fa-solid fa-search"></i> Searching for: <strong><?= htmlspecialchars($search) ?></strong>
                    <?php endif; ?>
                    <?php if ($view_archived): ?>
                        <i class="fa-solid fa-archive"></i> Viewing: <strong>Archived Updates</strong>
                    <?php else: ?>
                        <i class="fa-solid fa-list"></i> Viewing: <strong>Active Updates</strong>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>

        <div class="overflow-x-auto">
            <table class="table-auto w-full">
                <thead>
                    <tr class="bg-gradient-to-r from-sky-500 to-sky-600 text-white">
                        <th class="text-left p-4 font-semibold">ID</th>
                        <th class="text-left p-4 font-semibold">Title & Description</th>
                        <th class="text-left p-4 font-semibold">Image</th>
                        <th class="text-left p-4 font-semibold">Date Posted</th>
                        <th class="text-left p-4 font-semibold">Author</th>
                        <th class="text-right p-4 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($updates)): ?>
                        <tr>
                            <td colspan="6" class="p-12 text-center text-slate-500">
                                <i class="fa-solid fa-inbox text-6xl mb-3 text-slate-300"></i>
                                <p class="text-lg font-semibold">No updates found</p>
                                <p class="text-sm mt-1">
                                    <?php if (!empty($search)): ?>
                                        Try a different search term
                                    <?php elseif ($view_archived): ?>
                                        No archived updates available
                                    <?php else: ?>
                                        Create your first update to get started!
                                    <?php endif; ?>
                                </p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($updates as $index => $update): ?>
                            <tr class="<?= $index % 2 === 0 ? 'bg-white' : 'bg-slate-50' ?> hover:bg-sky-50 transition">
                                <td class="p-4 text-sm font-semibold text-slate-600">
                                    #<?= $update['id'] ?>
                                </td>
                                <td class="p-4">
                                    <div class="font-semibold text-slate-800 text-sky-700"><?= htmlspecialchars($update['title']) ?></div>
                                    <div class="text-sm text-slate-500 mt-1 line-clamp-2"><?= substr(htmlspecialchars($update['content']), 0, 120) ?>...</div>
                                </td>
                                <td class="p-4 text-sm">
                                    <?php if ($update['image']): ?>
                                        <img src="<?= SITE_URL ?>/uploads/updates/<?= htmlspecialchars($update['image']) ?>" 
                                             alt="Update image"
                                             class="w-16 h-16 object-cover rounded border border-slate-200 cursor-pointer"
                                             onclick="viewImageModal('<?= SITE_URL ?>/uploads/updates/<?= htmlspecialchars($update['image']) ?>')">
                                    <?php else: ?>
                                        <span class="text-slate-400 text-xs">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <div class="font-semibold"><?= date('M d, Y', strtotime($update['date_posted'])) ?></div>
                                    <div class="text-xs text-slate-500"><?= date('g:i A', strtotime($update['date_posted'])) ?></div>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <i class="fa-solid fa-user-shield text-sky-600"></i> <?= htmlspecialchars($update['author_name']) ?>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex gap-2 justify-end">
                                        <?php if ($view_archived): ?>
                                            <button onclick="restoreUpdate(<?= $update['id'] ?>)" 
                                                    class="bg-green-500 text-white px-3 py-1.5 rounded hover:bg-green-600 transition text-sm shadow-sm"
                                                    title="Restore Update">
                                                <i class="fa-solid fa-rotate-left"></i> Restore
                                            </button>
                                        <?php else: ?>
                                            <button onclick="openEditModal(<?= $update['id'] ?>)" 
                                                    data-update='<?= htmlspecialchars(json_encode($update), ENT_QUOTES) ?>'
                                                    class="edit-btn bg-sky-500 text-white px-3 py-1.5 rounded hover:bg-sky-600 transition text-sm shadow-sm"
                                                    title="Edit Update">
                                                <i class="fa-solid fa-edit"></i>
                                            </button>
                                            <button onclick="archiveUpdate(<?= $update['id'] ?>)" 
                                                    class="bg-slate-500 text-white px-3 py-1.5 rounded hover:bg-slate-600 transition text-sm shadow-sm"
                                                    title="Archive Update">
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
        <?php if (!empty($updates)): ?>
            <div class="mt-4 pt-4 border-t border-slate-200 text-sm text-slate-600 text-center">
                Showing <strong><?= count($updates) ?></strong> update(s)
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Image View Modal -->
<div id="imageViewModal" class="fixed inset-0 bg-black bg-opacity-80 hidden z-50 flex items-center justify-center p-4 transition-opacity duration-300" onclick="closeImageModal()">
    <div class="relative max-w-4xl max-h-[90vh]">
        <button onclick="closeImageModal()" class="absolute -top-10 right-0 text-white text-2xl hover:text-slate-300">
            <i class="fa-solid fa-times"></i>
        </button>
        <img id="imageViewSrc" src="" alt="Preview" class="max-w-full max-h-[90vh] rounded-lg shadow-2xl">
    </div>
</div>

<!-- Add/Edit Update Modal -->
<div id="updateModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4 transition-opacity duration-300">
    <div class="bg-white rounded-xl shadow-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-sky-500 to-sky-600 text-white p-6 rounded-t-xl">
            <div class="flex justify-between items-center">
                <h3 class="text-2xl font-bold">
                    <i class="fa-solid fa-newspaper"></i> <span id="modalTitle">Create Update</span>
                </h3>
                <button onclick="closeModal()" class="text-white hover:text-slate-200 text-2xl">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
        </div>

        <form id="updateForm" enctype="multipart/form-data" class="p-6 space-y-6">
            <input type="hidden" id="update_id" name="id">

            <!-- Title -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-heading text-sky-600"></i> Title
                </label>
                <input type="text" 
                       id="title" 
                       name="title" 
                       required 
                       placeholder="e.g., New Donation Drive Launched"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500 transition">
            </div>

            <!-- Description -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-align-left text-sky-600"></i> Description / Body
                </label>
                <textarea id="content" 
                          name="content" 
                          required 
                          rows="6"
                          placeholder="Write the full update content here..."
                          class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500 transition"></textarea>
            </div>

            <!-- Date Posted (Auto-generated) -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-calendar text-sky-600"></i> Date Posted (Auto-generated)
                </label>
                <input type="datetime-local" 
                       id="date_posted" 
                       name="date_posted" 
                       readonly
                       value="<?= date('Y-m-d\TH:i') ?>"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg bg-slate-50 text-slate-600 cursor-not-allowed">
                <p class="text-xs text-slate-500 mt-1">
                    <i class="fa-solid fa-info-circle"></i> Date is automatically set to current time
                </p>
            </div>

            <!-- Image Upload with Preview -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-image text-sky-600"></i> Image (Upload with Preview)
                </label>
                <div class="border-2 border-dashed border-sky-300 rounded-lg p-4 hover:border-sky-500 transition">
                    <input type="file" 
                           id="image" 
                           name="image" 
                           accept="image/*"
                           onchange="previewImage()"
                           class="w-full text-sm">
                    <p class="text-xs text-slate-500 mt-2">
                        <i class="fa-solid fa-info-circle"></i> Supported: JPG, PNG, WEBP (Max 10MB)
                    </p>
                </div>
                <div id="imagePreview" class="mt-3"></div>
            </div>



            <!-- Action Buttons -->
            <div class="flex gap-4 pt-4">
                <button type="submit" 
                        class="flex-1 bg-sky-500 text-white px-6 py-3 rounded-lg hover:bg-sky-600 transition font-semibold shadow-md hover:shadow-lg">
                    <i class="fa-solid fa-save"></i> Save Update
                </button>
                <button type="button" 
                        onclick="closeModal()" 
                        class="px-6 py-3 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-100 transition font-semibold">
                    <i class="fa-solid fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="fixed top-4 right-4 bg-white shadow-lg rounded-lg p-4 z-50 max-w-md hidden">
    <div class="flex items-center gap-3">
        <i id="toastIcon" class="fa-solid fa-check-circle text-green-500 text-2xl"></i>
        <p id="toastMessage" class="text-slate-700 font-medium"></p>
    </div>
</div>

<style>
.fade-in {
    animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<script>
// Modal Functions
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Create Update';
    document.getElementById('updateForm').reset();
    document.getElementById('update_id').value = '';
    document.getElementById('date_posted').value = '<?= date('Y-m-d\TH:i') ?>';
    clearPreviews();
    document.getElementById('updateModal').classList.remove('hidden');
}

function openEditModal(updateId) {
    const button = event.target.closest('.edit-btn');
    const updateData = JSON.parse(button.getAttribute('data-update'));
    
    document.getElementById('modalTitle').textContent = 'Edit Update';
    document.getElementById('update_id').value = updateData.id;
    document.getElementById('title').value = updateData.title;
    document.getElementById('content').value = updateData.content || '';
    
    // Format datetime for input
    const datePosted = new Date(updateData.date_posted);
    const formattedDate = datePosted.getFullYear() + '-' + 
                         String(datePosted.getMonth() + 1).padStart(2, '0') + '-' + 
                         String(datePosted.getDate()).padStart(2, '0') + 'T' +
                         String(datePosted.getHours()).padStart(2, '0') + ':' + 
                         String(datePosted.getMinutes()).padStart(2, '0');
    document.getElementById('date_posted').value = formattedDate;
    
    clearPreviews();
    
    // Show existing files
    if (updateData.image) {
        document.getElementById('imagePreview').innerHTML = 
            `<div class="text-sm text-slate-600"><i class="fa-solid fa-image"></i> Current: ${updateData.image}</div>`;
    }
    
    document.getElementById('updateModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('updateModal').classList.add('hidden');
}

function clearPreviews() {
    document.getElementById('imagePreview').innerHTML = '';
}

function previewImage() {
    const file = document.getElementById('image').files[0];
    const preview = document.getElementById('imagePreview');
    
    if (file) {
        if (file.size > 10 * 1024 * 1024) {
            preview.innerHTML = `<div class="p-3 bg-red-50 border-l-4 border-red-500 text-red-700 text-sm rounded"><i class="fa-solid fa-exclamation-triangle"></i> File too large! Maximum size is 10MB.</div>`;
            document.getElementById('image').value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <div class="relative inline-block">
                    <img src="${e.target.result}" class="w-full max-w-md h-48 object-cover rounded-lg shadow-md border-2 border-sky-200">
                    <div class="mt-2 p-2 bg-sky-50 rounded text-xs text-sky-700">
                        <i class="fa-solid fa-check-circle"></i> Image preview ready (${(file.size / 1024).toFixed(2)} KB)
                    </div>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    }
}

function viewImageModal(imageSrc) {
    document.getElementById('imageViewSrc').src = imageSrc;
    document.getElementById('imageViewModal').classList.remove('hidden');
    document.getElementById('imageViewModal').classList.add('fade-in');
}

function closeImageModal() {
    document.getElementById('imageViewModal').classList.add('hidden');
    document.getElementById('imageViewModal').classList.remove('fade-in');
}

// Form Submission
document.getElementById('updateForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const updateId = document.getElementById('update_id').value;
    const action = updateId ? 'update' : 'create';
    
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
        }
    })
    .catch(error => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        showToast('error', 'An error occurred. Please try again.');
        console.error('Error:', error);
    });
});

// Archive Update
function archiveUpdate(id) {
    if (!confirm('Are you sure you want to archive this update?')) {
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

// Restore Update
function restoreUpdate(id) {
    if (!confirm('Are you sure you want to restore this update?')) {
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
</script>

</div>
<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
