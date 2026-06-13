<?php
// Admin Audit Logs Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Pagination settings
$records_per_page = 15;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Filter parameters
$filter_user_type = $_GET['user_type'] ?? '';
$filter_action = $_GET['action'] ?? '';
$filter_user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
try {
    $sql = "SELECT al.*, 
            CASE 
                WHEN al.user_type = 'admin' THEN au.name
                WHEN al.user_type = 'user' THEN u.name
                ELSE 'Unknown'
            END as user_name,
            CASE 
                WHEN al.user_type = 'admin' THEN au.email
                WHEN al.user_type = 'user' THEN u.email
                ELSE NULL
            END as user_email
            FROM audit_logs al
            LEFT JOIN admin_users au ON al.user_id = au.id AND al.user_type = 'admin'
            LEFT JOIN users u ON al.user_id = u.id AND al.user_type = 'user'
            WHERE 1=1";
    
    $params = [];
    
    // User type filter
    if (!empty($filter_user_type) && in_array($filter_user_type, ['admin', 'user'])) {
        $sql .= " AND al.user_type = ?";
        $params[] = $filter_user_type;
    }
    
    // Action filter
    if (!empty($filter_action)) {
        $sql .= " AND al.action LIKE ?";
        $params[] = '%' . $filter_action . '%';
    }
    
    // User ID filter
    if (!empty($filter_user_id)) {
        $sql .= " AND al.user_id = ?";
        $params[] = intval($filter_user_id);
    }
    
    // Date range filter
    if (!empty($date_from)) {
        $sql .= " AND DATE(al.created_at) >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $sql .= " AND DATE(al.created_at) <= ?";
        $params[] = $date_to;
    }
    
    // Search filter
    if (!empty($search)) {
        $sql .= " AND (al.action LIKE ? OR al.details LIKE ? OR al.ip_address LIKE ?)";
        $search_term = '%' . $search . '%';
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    // Count total records for pagination
    $count_sql = "SELECT COUNT(*) as total FROM (" . $sql . ") as filtered_logs";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $records_per_page);
    
    // Add sorting and pagination
    $sql .= " ORDER BY al.created_at DESC LIMIT " . intval($records_per_page) . " OFFSET " . intval($offset);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
    
    // Get unique actions for filter dropdown
    $actions_stmt = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action ASC");
    $unique_actions = $actions_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Statistics
    $stats_stmt = $pdo->query(
        "SELECT 
            COUNT(*) as total_logs,
            SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) as admin_actions,
            SUM(CASE WHEN user_type = 'user' THEN 1 ELSE 0 END) as user_actions,
            COUNT(DISTINCT user_id) as unique_users,
            COUNT(DISTINCT DATE(created_at)) as active_days
         FROM audit_logs"
    );
    $stats = $stats_stmt->fetch();
    
} catch (PDOException $e) {
    error_log("Audit logs fetch error: " . $e->getMessage());
    $logs = [];
    $total_records = 0;
    $total_pages = 0;
    $unique_actions = [];
    $stats = ['total_logs' => 0, 'admin_actions' => 0, 'user_actions' => 0, 'unique_users' => 0, 'active_days' => 0];
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-6">
        <h2 class="text-3xl font-bold text-primary mb-2">
            <i class="fa-solid fa-clipboard-list"></i> Audit Logs
        </h2>
        <p class="text-slate-600">Track all system activities and user actions</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-6">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Total Logs</p>
                    <p class="text-3xl font-bold"><?= number_format($stats['total_logs']) ?></p>
                </div>
                <i class="fa-solid fa-list text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Admin Actions</p>
                    <p class="text-3xl font-bold"><?= number_format($stats['admin_actions']) ?></p>
                </div>
                <i class="fa-solid fa-user-shield text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">User Actions</p>
                    <p class="text-3xl font-bold"><?= number_format($stats['user_actions']) ?></p>
                </div>
                <i class="fa-solid fa-users text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Unique Users</p>
                    <p class="text-3xl font-bold"><?= number_format($stats['unique_users']) ?></p>
                </div>
                <i class="fa-solid fa-user-group text-4xl opacity-50"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-teal-500 to-teal-600 text-white p-6 rounded-xl shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Active Days</p>
                    <p class="text-3xl font-bold"><?= number_format($stats['active_days']) ?></p>
                </div>
                <i class="fa-solid fa-calendar-days text-4xl opacity-50"></i>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-md p-6 mb-6">
        <h3 class="text-xl font-bold text-slate-800 mb-4">
            <i class="fa-solid fa-filter text-primary"></i> Filters
        </h3>
        
        <form method="GET" action="" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- User Type Filter -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">
                        <i class="fa-solid fa-user-tag"></i> User Type
                    </label>
                    <select name="user_type" 
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="">All Types</option>
                        <option value="admin" <?= $filter_user_type === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="user" <?= $filter_user_type === 'user' ? 'selected' : '' ?>>User</option>
                    </select>
                </div>

                <!-- Action Filter -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">
                        <i class="fa-solid fa-bolt"></i> Action
                    </label>
                    <select name="action" 
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="">All Actions</option>
                        <?php foreach ($unique_actions as $action): ?>
                            <option value="<?= htmlspecialchars($action) ?>" 
                                    <?= $filter_action === $action ? 'selected' : '' ?>>
                                <?= htmlspecialchars($action) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">
                        <i class="fa-solid fa-calendar-day"></i> Date From
                    </label>
                    <input type="date" 
                           name="date_from" 
                           value="<?= htmlspecialchars($date_from) ?>"
                           class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">
                        <i class="fa-solid fa-calendar-check"></i> Date To
                    </label>
                    <input type="date" 
                           name="date_to" 
                           value="<?= htmlspecialchars($date_to) ?>"
                           class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                </div>

                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">
                        <i class="fa-solid fa-magnifying-glass"></i> Search
                    </label>
                    <input type="text" 
                           name="search" 
                           value="<?= htmlspecialchars($search) ?>"
                           placeholder="Action, details, IP address..."
                           class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                </div>

                <!-- User ID -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">
                        <i class="fa-solid fa-id-badge"></i> User ID
                    </label>
                    <input type="number" 
                           name="user_id" 
                           value="<?= htmlspecialchars($filter_user_id) ?>"
                           placeholder="Filter by user ID"
                           class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" 
                        class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md">
                    <i class="fa-solid fa-filter"></i> Apply Filters
                </button>
                <a href="audit_logs.php" 
                   class="border border-slate-300 text-slate-700 px-6 py-2 rounded-lg hover:bg-slate-50 transition font-semibold">
                    <i class="fa-solid fa-rotate-right"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="p-6 border-b border-slate-200 flex justify-between items-center">
            <h3 class="text-xl font-bold text-slate-800">
                <i class="fa-solid fa-table text-primary"></i> Audit Trail 
                <span class="text-sm font-normal text-slate-500">(Showing <?= count($logs) ?> of <?= number_format($total_records) ?> entries)</span>
            </h3>
            <div class="text-sm text-slate-600">
                Page <?= $current_page ?> of <?= $total_pages ?>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="text-left p-4 text-slate-700 font-semibold text-sm">User</th>
                        <th class="text-left p-4 text-slate-700 font-semibold text-sm">Type</th>
                        <th class="text-left p-4 text-slate-700 font-semibold text-sm">Action</th>
                        <th class="text-left p-4 text-slate-700 font-semibold text-sm">Details</th>
                        <th class="text-left p-4 text-slate-700 font-semibold text-sm">Date & Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" class="p-12 text-center text-slate-500">
                                <i class="fa-solid fa-inbox text-6xl mb-3 text-slate-300"></i>
                                <p class="text-lg font-semibold">No audit logs found</p>
                                <p class="text-sm mt-1">Try adjusting your filters</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 bg-gradient-to-br <?= $log['user_type'] === 'admin' ? 'from-purple-500 to-purple-600' : 'from-blue-500 to-blue-600' ?> rounded-full flex items-center justify-center text-white text-xs font-bold">
                                            <?= strtoupper(substr($log['user_name'] ?? 'U', 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-slate-800 text-sm">
                                                <?= htmlspecialchars($log['user_name'] ?? 'Unknown') ?>
                                            </div>
                                            <?php if ($log['user_email']): ?>
                                                <div class="text-xs text-slate-500">
                                                    <?= htmlspecialchars($log['user_email']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $log['user_type'] === 'admin' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' ?>">
                                        <?= ucfirst($log['user_type']) ?>
                                    </span>
                                </td>
                                <td class="p-4">
                                    <span class="font-semibold text-slate-800 text-sm">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td class="p-4">
                                    <div class="text-sm text-slate-600 max-w-md">
                                        <?= htmlspecialchars($log['details'] ?: '-') ?>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-slate-600">
                                    <div class="flex items-center gap-1">
                                        <i class="fa-solid fa-calendar text-primary"></i>
                                        <?= date('M d, Y', strtotime($log['created_at'])) ?>
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        <i class="fa-solid fa-clock"></i>
                                        <?= date('g:i A', strtotime($log['created_at'])) ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="p-6 bg-slate-50 border-t border-slate-200">
                <div class="flex justify-between items-center">
                    <div class="text-sm text-slate-600">
                        Showing <?= $offset + 1 ?> to <?= min($offset + $records_per_page, $total_records) ?> of <?= number_format($total_records) ?> entries
                    </div>
                    
                    <div class="flex gap-2">
                        <!-- Previous Button -->
                        <?php if ($current_page > 1): ?>
                            <a href="?page=<?= $current_page - 1 ?><?= !empty($filter_user_type) ? '&user_type=' . urlencode($filter_user_type) : '' ?><?= !empty($filter_action) ? '&action=' . urlencode($filter_action) : '' ?><?= !empty($date_from) ? '&date_from=' . urlencode($date_from) : '' ?><?= !empty($date_to) ? '&date_to=' . urlencode($date_to) : '' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($filter_user_id) ? '&user_id=' . urlencode($filter_user_id) : '' ?>" 
                               class="px-4 py-2 border border-slate-300 rounded-lg hover:bg-slate-100 transition text-sm font-medium">
                                <i class="fa-solid fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>

                        <!-- Page Numbers -->
                        <?php
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <a href="?page=<?= $i ?><?= !empty($filter_user_type) ? '&user_type=' . urlencode($filter_user_type) : '' ?><?= !empty($filter_action) ? '&action=' . urlencode($filter_action) : '' ?><?= !empty($date_from) ? '&date_from=' . urlencode($date_from) : '' ?><?= !empty($date_to) ? '&date_to=' . urlencode($date_to) : '' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($filter_user_id) ? '&user_id=' . urlencode($filter_user_id) : '' ?>" 
                               class="px-4 py-2 border rounded-lg text-sm font-medium transition <?= $i === $current_page ? 'bg-primary text-white border-primary' : 'border-slate-300 hover:bg-slate-100' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <!-- Next Button -->
                        <?php if ($current_page < $total_pages): ?>
                            <a href="?page=<?= $current_page + 1 ?><?= !empty($filter_user_type) ? '&user_type=' . urlencode($filter_user_type) : '' ?><?= !empty($filter_action) ? '&action=' . urlencode($filter_action) : '' ?><?= !empty($date_from) ? '&date_from=' . urlencode($date_from) : '' ?><?= !empty($date_to) ? '&date_to=' . urlencode($date_to) : '' ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?><?= !empty($filter_user_id) ? '&user_id=' . urlencode($filter_user_id) : '' ?>" 
                               class="px-4 py-2 border border-slate-300 rounded-lg hover:bg-slate-100 transition text-sm font-medium">
                                Next <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../templates/footer_admin.php'; ?>
