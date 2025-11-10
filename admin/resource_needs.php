<?php
// Admin Resource Needs Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

$message = '';
$error = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $stmt = $pdo->prepare(
                        "INSERT INTO resource_needs (title, category, description, target_qty, current_qty, deadline, status) 
                         VALUES (?, ?, ?, ?, 0, ?, 'active')"
                    );
                    $stmt->execute([
                        $_POST['title'],
                        $_POST['category'],
                        $_POST['description'] ?? '',
                        $_POST['target_quantity'],
                        $_POST['deadline'] ?? null
                    ]);
                    $message = 'Resource need added successfully!';
                    break;
                    
                case 'edit':
                    // Debug: Log what's being submitted
                    error_log("Edit Resource - ID: {$_POST['id']}, Category: '{$_POST['category']}', Title: {$_POST['title']}");
                    
                    $stmt = $pdo->prepare(
                        "UPDATE resource_needs 
                         SET title = ?, category = ?, description = ?, target_qty = ?, current_qty = ?, deadline = ? 
                         WHERE id = ?"
                    );
                    $stmt->execute([
                        $_POST['title'],
                        $_POST['category'],
                        $_POST['description'] ?? '',
                        $_POST['target_quantity'],
                        $_POST['current_quantity'],
                        $_POST['deadline'] ?? null,
                        $_POST['id']
                    ]);
                    $message = 'Resource need updated successfully!';
                    break;
                    
                case 'archive':
                    $stmt = $pdo->prepare("UPDATE resource_needs SET archived = 1 WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = 'Resource need archived successfully!';
                    break;
                    
                case 'restore':
                    $stmt = $pdo->prepare("UPDATE resource_needs SET archived = 0 WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = 'Resource need restored successfully!';
                    break;
            }
        }
    } catch (PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Fetch Resource Needs
$view_archived = isset($_GET['archived']) && $_GET['archived'] === '1';
$category_filter = $_GET['category'] ?? '';
$sql = "SELECT * FROM resource_needs WHERE archived = " . ($view_archived ? '1' : '0');
if (!empty($category_filter)) {
    $sql .= " AND category = :category";
}
$sql .= " ORDER BY deadline ASC, created_at DESC";

$stmt = $pdo->prepare($sql);
if (!empty($category_filter)) {
    $stmt->bindValue(':category', $category_filter);
}
$stmt->execute();
$resource_needs = $stmt->fetchAll();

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
                    <i class="fa-solid fa-heading text-primary"></i> Resource Title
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
                    <i class="fa-solid fa-tag text-primary"></i> Category
                </label>
                <select name="category" 
                        class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary" 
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
            
            <div>
                <label class="block text-slate-700 font-medium mb-2">
                    <i class="fa-solid fa-bullseye text-primary"></i> Target Quantity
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
            <select onchange="window.location.href='?category='+this.value" 
                    class="border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                <option value="" <?php echo empty($category_filter) ? 'selected' : ''; ?>>All Categories</option>
                <option value="Food" <?php echo $category_filter === 'Food' ? 'selected' : ''; ?>>🍞 Food & Beverages</option>
                <option value="Clothes" <?php echo $category_filter === 'Clothes' ? 'selected' : ''; ?>>👕 Clothes & Apparel</option>
                <option value="Hygiene Kits" <?php echo $category_filter === 'Hygiene Kits' ? 'selected' : ''; ?>>🧼 Hygiene Kits</option>
                <option value="School Supplies" <?php echo $category_filter === 'School Supplies' ? 'selected' : ''; ?>>📚 School Supplies</option>
                <option value="Medicine" <?php echo $category_filter === 'Medicine' ? 'selected' : ''; ?>>💊 Medicine & Medical Supplies</option>
                <option value="Electronics" <?php echo $category_filter === 'Electronics' ? 'selected' : ''; ?>>💻 Electronics</option>
                <option value="Furniture" <?php echo $category_filter === 'Furniture' ? 'selected' : ''; ?>>🪑 Furniture</option>
                <option value="Others" <?php echo $category_filter === 'Others' ? 'selected' : ''; ?>>📦 Others</option>
            </select>
            
            <?php if (!empty($category_filter)): ?>
                <a href="resource_needs.php" class="text-primary hover:underline text-sm">
                    <i class="fa-solid fa-times"></i> Clear Filter
                </a>
            <?php endif; ?>
        </div>
    </div>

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
                        $is_urgent = $resource['deadline'] && strtotime($resource['deadline']) < strtotime('+7 days');
                        $is_completed = $progress >= 100;
                    ?>
                        <div class="bg-white rounded-xl shadow-md hover:shadow-lg transition p-6 <?php echo $is_urgent && !$is_completed ? 'border-l-4 border-orange-500' : ''; ?>">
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
                                        <?php elseif ($is_urgent): ?>
                                            <span class="px-2 py-1 bg-orange-100 text-orange-700 rounded-full text-xs font-medium">
                                                <i class="fa-solid fa-exclamation-triangle"></i> Urgent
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
                                            <span class="inline-flex items-center gap-1 <?php echo $is_urgent ? 'text-orange-600 font-semibold' : ''; ?>">
                                                <i class="fa-solid fa-calendar"></i>
                                                Due: <?php echo date('M d, Y', strtotime($resource['deadline'])); ?>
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

<?php include '../templates/footer_admin.php'; ?>
