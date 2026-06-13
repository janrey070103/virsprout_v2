<?php
// Admin Resource Needs Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    // Handle custom category
                    $category = $_POST['category'];
                    if ($category === 'Others' && !empty($_POST['custom_category'])) {
                        $category = trim($_POST['custom_category']);
                    }
                    
                    $stmt = $pdo->prepare(
                        "INSERT INTO resource_needs (title, category, description, target_qty, current_qty, deadline, status) 
                         VALUES (?, ?, ?, ?, 0, ?, 'active')"
                    );
                    $stmt->execute([
                        $_POST['title'],
                        $category,
                        $_POST['description'] ?? '',
                        $_POST['target_quantity'],
                        $_POST['deadline'] ?? null
                    ]);
                    
                    // Redirect to prevent duplicate submissions
                    $_SESSION['resource_message'] = 'Resource need added successfully!';
                    header('Location: resource_needs.php');
                    exit();
                    
                case 'edit':
                    // Debug: Log what's being submitted
                    error_log("Edit Resource - ID: {$_POST['id']}, Category: '{$_POST['category']}', Title: {$_POST['title']}");
                    
                    // Handle custom category
                    $category = $_POST['category'];
                    if ($category === 'Others' && !empty($_POST['custom_category'])) {
                        $category = trim($_POST['custom_category']);
                    }
                    
                    $stmt = $pdo->prepare(
                        "UPDATE resource_needs 
                         SET title = ?, category = ?, description = ?, target_qty = ?, current_qty = ?, deadline = ? 
                         WHERE id = ?"
                    );
                    $stmt->execute([
                        $_POST['title'],
                        $category,
                        $_POST['description'] ?? '',
                        $_POST['target_quantity'],
                        $_POST['current_quantity'],
                        $_POST['deadline'] ?? null,
                        $_POST['id']
                    ]);
                    
                    // Redirect to prevent duplicate submissions
                    $_SESSION['resource_message'] = 'Resource need updated successfully!';
                    header('Location: resource_needs.php');
                    exit();
                    
                case 'archive':
                    $stmt = $pdo->prepare("UPDATE resource_needs SET archived = 1 WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    
                    // Redirect to prevent duplicate submissions
                    $_SESSION['resource_message'] = 'Resource need archived successfully!';
                    header('Location: resource_needs.php');
                    exit();
                    
                case 'restore':
                    $stmt = $pdo->prepare("UPDATE resource_needs SET archived = 0 WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    
                    // Redirect to prevent duplicate submissions
                    $_SESSION['resource_message'] = 'Resource need restored successfully!';
                    header('Location: resource_needs.php?archived=1');
                    exit();
            }
        }
    } catch (PDOException $e) {
        $_SESSION['resource_error'] = 'Error: ' . $e->getMessage();
        header('Location: resource_needs.php');
        exit();
    }
}

// Automatically archive resource needs with expired deadlines
try {
    $archive_stmt = $pdo->prepare(
        "UPDATE resource_needs 
         SET archived = 1 
         WHERE archived = 0 
         AND deadline IS NOT NULL 
         AND deadline < CURDATE()"
    );
    $archive_stmt->execute();
    $archived_count = $archive_stmt->rowCount();
    
    // Log if any resources were auto-archived
    if ($archived_count > 0) {
        error_log("Auto-archived $archived_count resource need(s) with expired deadlines");
    }
} catch (PDOException $e) {
    error_log("Auto-archive error: " . $e->getMessage());
}

// Get messages from session and clear them
$message = '';
$error = '';
if (isset($_SESSION['resource_message'])) {
    $message = $_SESSION['resource_message'];
    unset($_SESSION['resource_message']);
}
if (isset($_SESSION['resource_error'])) {
    $error = $_SESSION['resource_error'];
    unset($_SESSION['resource_error']);
}

// Fetch Resource Needs
$view_archived = isset($_GET['archived']) && $_GET['archived'] === '1';
$category_filter = $_GET['category'] ?? '';
$sql = "SELECT * FROM resource_needs WHERE archived = " . ($view_archived ? '1' : '0');
if (!empty($category_filter)) {
    $sql .= " AND category = :category";
}
$sql .= " ORDER BY created_at DESC, deadline ASC";

$stmt = $pdo->prepare($sql);
if (!empty($category_filter)) {
    $stmt->bindValue(':category', $category_filter);
}
$stmt->execute();
$resource_needs = $stmt->fetchAll();

// Fetch all unique categories for filter dropdown (including custom categories)
$stmt_categories = $pdo->query("SELECT DISTINCT category FROM resource_needs WHERE archived = 0 ORDER BY category ASC");
$all_categories = $stmt_categories->fetchAll(PDO::FETCH_COLUMN);

// Get editing resource if ID provided
$edit_resource = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM resource_needs WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_resource = $stmt->fetch();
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
                <i class="fa-solid fa-boxes-stacked"></i> Resource Needs Management <?php echo $view_archived ? '- Archived' : ''; ?>
            </h2>
            <p class="text-slate-600">Manage and track resource requirements</p>
        </div>
        <div class="flex items-center gap-3">
            <?php if ($view_archived): ?>
                <a href="resource_needs.php" class="bg-slate-500 text-white px-4 py-2.5 rounded-lg hover:bg-slate-600 transition flex items-center gap-2 shadow-sm font-medium">
                    <i class="fa-solid fa-list"></i> Active View
                </a>
            <?php else: ?>
                <a href="resource_needs.php?archived=1" class="bg-slate-500 text-white px-4 py-2.5 rounded-lg hover:bg-slate-600 transition flex items-center gap-2 shadow-sm font-medium">
                    <i class="fa-solid fa-archive"></i> Archive View
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
            <i class="fa-solid fa-circle-check"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <!-- Add Resource Form -->
    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
        <div class="bg-primary text-white px-4 py-3 rounded-lg mb-4 inline-flex items-center gap-2">
            <i class="fa-solid fa-<?php echo $edit_resource ? 'edit' : 'plus-circle'; ?> text-xl"></i>
            <h3 class="text-lg font-bold">
                <?php echo $edit_resource ? 'Edit' : 'Add New'; ?> Resource Need
            </h3>
        </div>
        
        <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <input type="hidden" name="action" value="<?php echo $edit_resource ? 'edit' : 'add'; ?>">
            <?php if ($edit_resource): ?>
                <input type="hidden" name="id" value="<?php echo $edit_resource['id']; ?>">
            <?php endif; ?>
            
            <div>
                <label class="block text-slate-700 font-medium mb-2">
                    <i class="fa-solid fa-heading text-primary"></i> Resource Title <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       name="title" 
                       value="<?php echo $edit_resource['title'] ?? ''; ?>"
                       placeholder="e.g., Rice Donations" 
                       class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary" 
                       required>
            </div>
            
            <div>
                <label class="block text-slate-700 font-medium mb-2">
                    <i class="fa-solid fa-tag text-primary"></i> Category <span class="text-red-500">*</span>
                </label>
                <select name="category" 
                        id="categorySelect"
                        class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary" 
                        onchange="toggleCustomCategory()"
                        required>
                    <option value="">-- Select a Category --</option>
                    <option value="Food" <?php echo ($edit_resource['category'] ?? '') === 'Food' ? 'selected' : ''; ?>>🍞 Food & Beverages</option>
                    <option value="Clothes" <?php echo ($edit_resource['category'] ?? '') === 'Clothes' ? 'selected' : ''; ?>>👕 Clothes & Apparel</option>
                    <option value="Hygiene Kits" <?php echo ($edit_resource['category'] ?? '') === 'Hygiene Kits' ? 'selected' : ''; ?>>🧼 Hygiene Kits</option>
                    <option value="School Supplies" <?php echo ($edit_resource['category'] ?? '') === 'School Supplies' ? 'selected' : ''; ?>>📚 School Supplies</option>
                    <option value="Medicine" <?php echo ($edit_resource['category'] ?? '') === 'Medicine' ? 'selected' : ''; ?>>💊 Medicine & Medical Supplies</option>
                    <option value="Electronics" <?php echo ($edit_resource['category'] ?? '') === 'Electronics' ? 'selected' : ''; ?>>💻 Electronics</option>
                    <option value="Furniture" <?php echo ($edit_resource['category'] ?? '') === 'Furniture' ? 'selected' : ''; ?>>🪑 Furniture</option>
                    <option value="Others" <?php echo ($edit_resource['category'] ?? '') === 'Others' ? 'selected' : ''; ?>>📦 Others</option>
                </select>
            </div>
            
            <!-- Custom Category Field (Hidden by default) -->
            <div id="customCategoryField" class="hidden">
                <label class="block text-slate-700 font-medium mb-2">
                    <i class="fa-solid fa-pencil text-primary"></i> Custom Category <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       name="custom_category" 
                       id="customCategoryInput"
                       placeholder="Enter custom category name" 
                       class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
            </div>
            
            <div>
                <label class="block text-slate-700 font-medium mb-2">
                    <i class="fa-solid fa-bullseye text-primary"></i> Target Quantity <span class="text-red-500">*</span>
                </label>
                <input type="number" 
                       name="target_quantity" 
                       value="<?php echo $edit_resource['target_qty'] ?? ''; ?>"
                       placeholder="100" 
                       min="1"
                       class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary" 
                       required>
            </div>
            
            <?php if ($edit_resource): ?>
                <div>
                    <label class="block text-slate-700 font-medium mb-2">
                        <i class="fa-solid fa-chart-line text-success"></i> Current Quantity
                    </label>
                    <input type="number" 
                           name="current_quantity" 
                           value="<?php echo $edit_resource['current_qty'] ?? 0; ?>"
                           placeholder="0" 
                           min="0"
                           class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
            <?php endif; ?>
            
            <div>
                <label class="block text-slate-700 font-medium mb-2">
                    <i class="fa-solid fa-calendar text-primary"></i> Deadline (Optional)
                </label>
                <input type="date" 
                       name="deadline" 
                       value="<?php echo $edit_resource['deadline'] ?? ''; ?>"
                       class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
            </div>
            
            <div class="md:col-span-2 lg:col-span-3">
                <label class="block text-slate-700 font-medium mb-2">
                    <i class="fa-solid fa-align-left text-primary"></i> Description (Optional)
                </label>
                <textarea name="description" 
                          placeholder="Describe the resource need details..." 
                          rows="2"
                          class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"><?php echo htmlspecialchars($edit_resource['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="md:col-span-2 lg:col-span-3 flex gap-2">
                <button type="submit" 
                        class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-semibold">
                    <i class="fa-solid fa-<?php echo $edit_resource ? 'save' : 'plus'; ?>"></i>
                    <?php echo $edit_resource ? 'Update' : 'Add'; ?> Resource
                </button>
                
                <?php if ($edit_resource): ?>
                    <a href="resource_needs.php" 
                       class="px-6 py-2 border border-slate-300 rounded-lg hover:bg-slate-50 transition inline-flex items-center">
                        <i class="fa-solid fa-times"></i> Cancel
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Category Filter -->
    <div class="bg-white p-4 rounded-lg shadow-md mb-6">
        <div class="flex items-center gap-4">
            <label class="font-medium text-slate-700">
                <i class="fa-solid fa-filter"></i> Filter by Category:
            </label>
            <select onchange="filterByCategory(this.value)" 
                    class="border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                <option value="" <?php echo empty($category_filter) ? 'selected' : ''; ?>>All Categories</option>
                <?php
                // Predefined categories
                $predefined_categories = [
                    'Food' => '🍞 Food & Beverages',
                    'Clothes' => '👕 Clothes & Apparel',
                    'Hygiene Kits' => '🧼 Hygiene Kits',
                    'School Supplies' => '📚 School Supplies',
                    'Medicine' => '💊 Medicine & Medical Supplies',
                    'Electronics' => '💻 Electronics',
                    'Furniture' => '🪑 Furniture',
                    'Others' => '📦 Others'
                ];
                
                // Show predefined categories
                foreach ($predefined_categories as $cat_value => $cat_label) {
                    $selected = ($category_filter === $cat_value) ? 'selected' : '';
                    echo "<option value=\"" . htmlspecialchars($cat_value) . "\" $selected>$cat_label</option>";
                }
                
                // Show custom categories (not in predefined list)
                if (!empty($all_categories)) {
                    $has_custom = false;
                    foreach ($all_categories as $custom_cat) {
                        if (!array_key_exists($custom_cat, $predefined_categories) && $custom_cat !== 'Others') {
                            if (!$has_custom) {
                                echo '<option disabled>──────────</option>';
                                $has_custom = true;
                            }
                            $selected = ($category_filter === $custom_cat) ? 'selected' : '';
                            echo "<option value=\"" . htmlspecialchars($custom_cat) . "\" $selected>📦 " . htmlspecialchars($custom_cat) . "</option>";
                        }
                    }
                }
                ?>
            </select>
            
            <?php if (!empty($category_filter)): ?>
                <a href="resource_needs.php<?php echo $view_archived ? '?archived=1' : ''; ?>" class="text-primary hover:underline text-sm">
                    <i class="fa-solid fa-times"></i> Clear Filter
                </a>
            <?php endif; ?>
        </div>
    </div>

<script>
function filterByCategory(category) {
    const isArchived = <?php echo $view_archived ? 'true' : 'false'; ?>;
    let url = 'resource_needs.php';
    
    if (category) {
        url += '?category=' + encodeURIComponent(category);
        if (isArchived) {
            url += '&archived=1';
        }
    } else if (isArchived) {
        url += '?archived=1';
    }
    
    window.location.href = url;
}
</script>

    <!-- Resource Cards -->
    <div class="space-y-4">
                <?php if (empty($resource_needs)): ?>
                    <div class="bg-white rounded-xl shadow-md p-12 text-center">
                        <i class="fa-solid fa-inbox text-6xl text-slate-300 mb-4"></i>
                        <h3 class="text-xl font-semibold text-slate-700 mb-2">No Resource Needs Found</h3>
                        <p class="text-slate-500">Add a new resource need to get started.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($resource_needs as $resource): 
                        $progress = $resource['target_qty'] > 0 
                            ? min(100, ($resource['current_qty'] / $resource['target_qty']) * 100) 
                            : 0;
                        
                        // Dynamic deadline status logic
                        $deadline_status = null;
                        $is_urgent = false;
                        $is_low_priority = false;
                        $is_expired = false;
                        
                        if ($resource['deadline']) {
                            $deadline_timestamp = strtotime($resource['deadline']);
                            $current_timestamp = time();
                            $days_until_deadline = ceil(($deadline_timestamp - $current_timestamp) / (60 * 60 * 24));
                            
                            if ($days_until_deadline < 0) {
                                // Deadline has passed
                                $deadline_status = 'expired';
                                $is_expired = true;
                            } elseif ($days_until_deadline > 0) {
                                // Only apply status to future deadlines
                                if ($days_until_deadline <= 7) {
                                    // Urgent: 1 week or less
                                    $deadline_status = 'urgent';
                                    $is_urgent = true;
                                } elseif ($days_until_deadline > 7 && $days_until_deadline <= 30) {
                                    // Low Priority: 7 days to 30 days
                                    $deadline_status = 'low';
                                    $is_low_priority = true;
                                }
                                // No status for deadlines > 30 days
                            }
                        }
                        
                        $is_completed = $progress >= 100;
                    ?>
                        <div class="bg-white rounded-xl shadow-md hover:shadow-lg transition p-6 <?php echo $is_urgent && !$is_completed ? 'border-l-4 border-orange-500' : ($is_expired ? 'border-l-4 border-red-500 bg-red-50' : ''); ?>">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-2">
                                        <h3 class="text-xl font-bold text-slate-800">
                                            <?php echo htmlspecialchars($resource['title']); ?>
                                        </h3>
                                        
                                        <?php if ($is_completed): ?>
                                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">
                                                <i class="fa-solid fa-check-circle"></i> Completed
                                            </span>
                                        <?php elseif ($is_expired): ?>
                                            <span class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs font-medium">
                                                <i class="fa-solid fa-clock"></i> Deadline Passed - Auto-archiving
                                            </span>
                                        <?php elseif ($is_urgent): ?>
                                            <span class="px-2 py-1 bg-orange-100 text-orange-700 rounded-full text-xs font-medium">
                                                <i class="fa-solid fa-exclamation-triangle"></i> Urgent
                                            </span>
                                        <?php elseif ($is_low_priority): ?>
                                            <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-medium">
                                                <i class="fa-solid fa-info-circle"></i> Low Priority
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="flex items-center gap-4 text-sm text-slate-600">
                                        <span class="inline-flex items-center gap-1">
                                            <?php 
                                            $category_icons = [
                                                'Food' => 'fa-utensils',
                                                'Clothes' => 'fa-shirt',
                                                'Hygiene' => 'fa-soap',
                                                'Hygiene Kits' => 'fa-soap',
                                                'School Supplies' => 'fa-book',
                                                'Medicine' => 'fa-pills',
                                                'Electronics' => 'fa-laptop',
                                                'Furniture' => 'fa-couch',
                                                'Others' => 'fa-box'
                                            ];
                                            $icon = $category_icons[$resource['category']] ?? 'fa-box';
                                            ?>
                                            <i class="fa-solid <?php echo $icon; ?>"></i>
                                            <?php echo htmlspecialchars($resource['category']); ?>
                                        </span>
                                        
                                        <?php if ($resource['deadline']): ?>
                                            <span class="inline-flex items-center gap-1 <?php echo $is_urgent ? 'text-orange-600 font-semibold' : ($is_expired ? 'text-red-600 font-semibold' : ''); ?>">
                                                <i class="fa-solid fa-calendar"></i>
                                                Due: <?php echo date('M d, Y', strtotime($resource['deadline'])); ?>
                                                <?php if ($is_expired): ?>
                                                    <span class="text-red-600 ml-1">(Expired)</span>
                                                <?php endif; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="flex gap-2">
                                    <?php if ($view_archived): ?>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Restore this resource need?');">
                                            <input type="hidden" name="action" value="restore">
                                            <input type="hidden" name="id" value="<?php echo $resource['id']; ?>">
                                            <button type="submit" 
                                                    class="bg-green-500 text-white px-3 py-2 rounded-lg hover:bg-green-600 transition text-sm"
                                                    title="Restore">
                                                <i class="fa-solid fa-rotate-left"></i> Restore
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <a href="?edit=<?php echo $resource['id']; ?>" 
                                           class="bg-blue-500 text-white px-3 py-2 rounded-lg hover:bg-blue-600 transition text-sm"
                                           title="Edit">
                                            <i class="fa-solid fa-edit"></i>
                                        </a>
                                        
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Archive this resource need?');">
                                            <input type="hidden" name="action" value="archive">
                                            <input type="hidden" name="id" value="<?php echo $resource['id']; ?>">
                                            <button type="submit" 
                                                    class="bg-orange-500 text-white px-3 py-2 rounded-lg hover:bg-orange-600 transition text-sm"
                                                    title="Archive">
                                                <i class="fa-solid fa-archive"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div class="mb-2">
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="text-slate-600 font-medium">Progress</span>
                                    <span class="font-semibold <?php echo $is_completed ? 'text-green-600' : 'text-primary'; ?>">
                                        <?php echo number_format($resource['current_qty']); ?> / <?php echo number_format($resource['target_qty']); ?>
                                        (<?php echo number_format($progress, 1); ?>%)
                                    </span>
                                </div>
                                <div class="bg-slate-200 rounded-full h-3 overflow-hidden">
                                    <div class="<?php echo $is_completed ? 'bg-green-500' : 'bg-primary'; ?> h-3 rounded-full transition-all duration-500" 
                                         style="width: <?php echo $progress; ?>%"></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</div>
<!-- End Page Content -->

<script>
// Toggle custom category field based on selection
function toggleCustomCategory() {
    const categorySelect = document.getElementById('categorySelect');
    const customField = document.getElementById('customCategoryField');
    const customInput = document.getElementById('customCategoryInput');
    
    if (categorySelect.value === 'Others') {
        customField.classList.remove('hidden');
        customInput.required = true;
    } else {
        customField.classList.add('hidden');
        customInput.required = false;
        customInput.value = '';
    }
}

// Check on page load if editing and category is custom
window.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.getElementById('categorySelect');
    const editResource = <?php echo $edit_resource ? 'true' : 'false'; ?>;
    const currentCategory = '<?php echo $edit_resource['category'] ?? ''; ?>';
    
    // Check if we're editing and the category is not in the predefined list
    if (editResource && currentCategory) {
        const predefinedCategories = ['Food', 'Clothes', 'Hygiene Kits', 'School Supplies', 'Medicine', 'Electronics', 'Furniture', 'Others'];
        
        if (!predefinedCategories.includes(currentCategory)) {
            // This is a custom category
            categorySelect.value = 'Others';
            document.getElementById('customCategoryField').classList.remove('hidden');
            document.getElementById('customCategoryInput').value = currentCategory;
            document.getElementById('customCategoryInput').required = true;
        } else if (currentCategory === 'Others') {
            toggleCustomCategory();
        }
    }
});
</script>

<?php include '../templates/footer_admin.php'; ?>
