<?php
// Admin Donations Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';
require_once '../includes/notificator.php';

//Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {  
        switch ($_GET['action']) {
            case 'fetch':
                $category = $_GET['category'] ?? '';
                $type = $_GET['type'] ?? '';
                $status = $_GET['status'] ?? '';
                $search = $_GET['search'] ?? '';
                $expiry = $_GET['expiry'] ?? '';
                $view_archived = isset($_GET['archived']) && $_GET['archived'] === '1';
                
                $sql = "SELECT d.*, u.name as donor_name, u.email as donor_email, 
                        pm.method_name, pm.method_type,
                        pm.account_name, pm.account_number, pm.swift_code, pm.branch_name,
                        pm.gcash_name, pm.gcash_number
                        FROM donations d 
                        LEFT JOIN users u ON d.user_id = u.id 
                        LEFT JOIN payment_methods pm ON d.payment_method_id = pm.id
                        WHERE d.archived = " . ($view_archived ? '1' : '0');
                
                if (!empty($category)) {
                    // Handle 'Others' category to include both 'Others' and 'Other' variants
                    if ($category === 'Others') {
                        $sql .= " AND (d.category = 'Others' OR d.category = 'Other')";
                    } else {
                        $sql .= " AND d.category = :category";
                    }
                }
                
                if (!empty($type)) {
                    // Handle anonymous filter specially
                    if ($type === 'anonymous') {
                        $sql .= " AND (d.user_id IS NULL OR d.donation_type = 'in-kind')";
                        // Filter only anonymous donations (user_id is NULL for anonymous)
                        $sql .= " AND d.user_id IS NULL";
                    } else {
                        $sql .= " AND d.donation_type = :type";
                        // Exclude anonymous donations when filtering other types
                        $sql .= " AND d.user_id IS NOT NULL";
                    }
                }
                
                if (!empty($status)) {
                    $sql .= " AND d.status = :status";
                }
                
                if (!empty($search)) {
                    $sql .= " AND (u.name LIKE :search OR u.email LIKE :search OR d.description LIKE :search OR d.item_name LIKE :search)";
                }
                
                // Expiry date filter
                if (!empty($expiry)) {
                    switch ($expiry) {
                        case 'has_expiry':
                            $sql .= " AND d.expiry_date IS NOT NULL";
                            break;
                        case 'no_expiry':
                            $sql .= " AND d.expiry_date IS NULL";
                            break;
                        case 'expired':
                            $sql .= " AND d.expiry_date IS NOT NULL AND d.expiry_date < CURDATE()";
                            break;
                        case 'expiring_soon':
                            $sql .= " AND d.expiry_date IS NOT NULL AND d.expiry_date >= CURDATE() AND d.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
                            break;
                        case 'expiring_critical':
                            $sql .= " AND d.expiry_date IS NOT NULL AND d.expiry_date >= CURDATE() AND d.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)";
                            break;
                    }
                }
                
                $sql .= " ORDER BY d.created_at DESC";
                
                $stmt = $pdo->prepare($sql);
                
                if (!empty($category) && $category !== 'Others') {
                    $stmt->bindValue(':category', $category);
                }
                if (!empty($type) && $type !== 'anonymous') {
                    $stmt->bindValue(':type', $type);
                }
                if (!empty($status)) {
                    $stmt->bindValue(':status', $status);
                }
                if (!empty($search)) {
                    $stmt->bindValue(':search', '%' . $search . '%');
                }
                
                $stmt->execute();
                $donations = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'data' => $donations]);
                exit();
                
            case 'update_status':
                $id = $_POST['id'] ?? 0;
                $status = $_POST['status'] ?? '';
                
                // Only allow progression statuses (pending is set automatically on creation)
                if (!in_array($status, ['received', 'used', 'completed'])) {
                    throw new Exception('Invalid status');
                }
                
                // Get donation details for notification
                $stmt = $pdo->prepare(
                    "SELECT d.*, u.name as donor_name 
                     FROM donations d 
                     LEFT JOIN users u ON d.user_id = u.id 
                     WHERE d.id = ?"
                );
                $stmt->execute([$id]);
                $donation = $stmt->fetch();
                
                if (!$donation) {
                    throw new Exception('Donation not found');
                }
                
                // Update status
                $stmt = $pdo->prepare("UPDATE donations SET status = ? WHERE id = ?");
                $stmt->execute([$status, $id]);
                
                // Send notification to user (only if not anonymous)
                if ($donation['user_id']) {
                    $status_messages = [
                        'received' => 'has been received',
                        'used' => 'has been used for its intended purpose',
                        'completed' => 'has been completed'
                    ];
                    
                    $donation_description = '';
                    if ($donation['donation_type'] === 'financial') {
                        $donation_description = 'Financial donation of ₱' . number_format($donation['amount'], 2);
                    } else {
                        $donation_description = $donation['item_name'] ?? 'Your donation';
                    }
                    
                    $notification_message = "{$donation_description} {$status_messages[$status]}.";
                    
                    createNotification(
                        $donation['user_id'],
                        $notification_message,
                        'donation'
                    );
                }
                
                echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
                exit();
                
            case 'archive':
                $id = $_POST['id'] ?? 0;
                
                $stmt = $pdo->prepare("UPDATE donations SET archived = 1 WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Donation archived successfully']);
                exit();
                
            case 'restore':
                $id = $_POST['id'] ?? 0;
                
                $stmt = $pdo->prepare("UPDATE donations SET archived = 0 WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Donation restored successfully']);
                exit();
            
            case 'get_transparency_report':
                $donation_id = intval($_GET['donation_id'] ?? 0);
                
                if ($donation_id <= 0) {
                    throw new Exception('Invalid donation ID');
                }
                
                // Get transparency report
                $stmt = $pdo->prepare(
                    "SELECT dur.*, au.name as reported_by_name, e.title as event_title
                     FROM donation_usage_reports dur
                     LEFT JOIN admin_users au ON dur.reported_by = au.id
                     LEFT JOIN events e ON dur.event_id = e.id
                     WHERE dur.donation_id = ?"
                );
                $stmt->execute([$donation_id]);
                $report = $stmt->fetch();
                
                echo json_encode(['success' => true, 'report' => $report]);
                exit();
            
            case 'save_transparency_report':
                $donation_id = intval($_POST['donation_id'] ?? 0);
                $used_for = trim($_POST['used_for'] ?? '');
                $usage_description = trim($_POST['usage_description'] ?? '');
                $distribution_date = $_POST['distribution_date'] ?? null;
                $location = trim($_POST['location'] ?? '');
                $event_id = !empty($_POST['event_id']) ? intval($_POST['event_id']) : null;
                $program_name = trim($_POST['program_name'] ?? '');
                $num_beneficiaries = intval($_POST['num_beneficiaries'] ?? 0);
                $beneficiary_type = trim($_POST['beneficiary_type'] ?? '');
                $impact_description = trim($_POST['impact_description'] ?? '');
                $admin_id = $_SESSION['admin_id'] ?? null;
                
                if ($donation_id <= 0 || empty($used_for)) {
                    throw new Exception('Donation ID and Usage Title are required');
                }
                
                // Handle photo uploads
                $photos = [];
                if (isset($_FILES['photos'])) {
                    $upload_dir = dirname(__DIR__) . '/uploads/transparency/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_count = count($_FILES['photos']['name']);
                    for ($i = 0; $i < $file_count; $i++) {
                        if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_OK) {
                            $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                            if (in_array($_FILES['photos']['type'][$i], $allowed)) {
                                $ext = pathinfo($_FILES['photos']['name'][$i], PATHINFO_EXTENSION);
                                $filename = 'transparency_' . uniqid() . '_' . time() . '.' . $ext;
                                $target = $upload_dir . $filename;
                                
                                if (move_uploaded_file($_FILES['photos']['tmp_name'][$i], $target)) {
                                    $photos[] = $filename;
                                }
                            }
                        }
                    }
                }
                
                // Check if report already exists
                $stmt = $pdo->prepare("SELECT id FROM donation_usage_reports WHERE donation_id = ?");
                $stmt->execute([$donation_id]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // Update existing report
                    $sql = "UPDATE donation_usage_reports SET 
                            used_for = ?, usage_description = ?, distribution_date = ?, location = ?,
                            event_id = ?, program_name = ?, num_beneficiaries = ?, beneficiary_type = ?,
                            impact_description = ?";
                    
                    $params = [
                        $used_for, $usage_description, $distribution_date, $location,
                        $event_id, $program_name, $num_beneficiaries, $beneficiary_type,
                        $impact_description
                    ];
                    
                    if (!empty($photos)) {
                        $sql .= ", photos = ?";
                        $params[] = json_encode($photos);
                    }
                    
                    $sql .= " WHERE id = ?";
                    $params[] = $existing['id'];
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $message = 'Transparency report updated successfully';
                } else {
                    // Insert new report
                    $stmt = $pdo->prepare(
                        "INSERT INTO donation_usage_reports 
                        (donation_id, used_for, usage_description, distribution_date, location, 
                         event_id, program_name, num_beneficiaries, beneficiary_type, impact_description,
                         photos, reported_by, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
                    );
                    
                    $stmt->execute([
                        $donation_id, $used_for, $usage_description, $distribution_date, $location,
                        $event_id, $program_name, $num_beneficiaries, $beneficiary_type, $impact_description,
                        !empty($photos) ? json_encode($photos) : null,
                        $admin_id
                    ]);
                    $message = 'Transparency report created successfully';
                    
                    // Notify user
                    $stmt = $pdo->prepare("SELECT user_id FROM donations WHERE id = ?");
                    $stmt->execute([$donation_id]);
                    $donation = $stmt->fetch();
                    
                    if ($donation && $donation['user_id']) {
                        require_once '../includes/notificator.php';
                        createNotification(
                            $donation['user_id'],
                            "A transparency report has been added for your donation. View it in 'My Impact' section.",
                            'donation'
                        );
                    }
                }
                
                echo json_encode(['success' => true, 'message' => $message]);
                exit();
                
            default:
                throw new Exception('Invalid action: ' . $_GET['action']);
        }
    } catch (PDOException $e) {
        error_log('Donations PDO Error: ' . $e->getMessage());
        error_log('Donations SQL State: ' . $e->getCode());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit();
    } catch (Exception $e) {
        error_log('Donations Error: ' . $e->getMessage());
        error_log('Donations Trace: ' . $e->getTraceAsString());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}  

// Check if viewing archived
$view_archived = isset($_GET['archived']) && $_GET['archived'] === '1';

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h2 class="text-3xl font-bold text-primary mb-2">
                <i class="fa-solid fa-gift"></i> Donation Management <?php echo $view_archived ? '- Archived' : ''; ?>
            </h2>
            <p class="text-slate-600">Manage and track all donations</p>
        </div>
        <div class="flex flex-col sm:flex-row items-end sm:items-center gap-3">
            <div class="flex items-center gap-2">
                <input type="text" 
                       id="searchDonation" 
                       placeholder="Search by donor, email, description..." 
                       class="border border-slate-300 px-4 py-2 rounded-lg w-80 focus:outline-none focus:ring-2 focus:ring-primary">
                <button onclick="loadDonations()" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition shadow-sm">
                    <i class="fa-solid fa-search"></i>
                </button>
            </div>
            <?php if ($view_archived): ?>
                <a href="donations.php" class="bg-slate-500 text-white px-4 py-2.5 rounded-lg hover:bg-slate-600 transition flex items-center gap-2 shadow-sm font-medium">
                    <i class="fa-solid fa-list"></i> Active View
                </a>
            <?php else: ?>
                <a href="donations.php?archived=1" class="bg-slate-500 text-white px-4 py-2.5 rounded-lg hover:bg-slate-600 transition flex items-center gap-2 shadow-sm font-medium">
                    <i class="fa-solid fa-archive"></i> Archive View
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-lg shadow-md mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="text-sm font-medium text-slate-700 mb-1 block">
                    <i class="fa-solid fa-filter"></i> Category
                </label>
                <select id="categoryFilter" 
                        class="border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary w-full"
                        onchange="loadDonations()">
                    <option value="">All Categories</option>
                    <option value="Food">Food</option>
                    <option value="Clothes">Clothes</option>
                    <option value="Medicine">Medicine</option>
                    <option value="Hygiene Kits">Hygiene Kits</option>
                    <option value="School Supplies">School Supplies</option>
                    <option value="Electronics">Electronics</option>
                    <option value="Furniture">Furniture</option>
                    <option value="Financial">Financial</option>
                    <option value="Others">Others</option>
                </select>
            </div>
            
            <div>
                <label class="text-sm font-medium text-slate-700 mb-1 block">
                    <i class="fa-solid fa-layer-group"></i> Type
                </label>
                <select id="typeFilter" 
                        class="border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary w-full"
                        onchange="loadDonations()">
                    <option value="">All Types</option>
                    <option value="in-kind">In-Kind</option>
                    <option value="resource">Resource Need</option>
                    <option value="financial">Financial</option>
                    <option value="anonymous">Anonymous</option>
                </select>
            </div>
            
            <div>
                <label class="text-sm font-medium text-slate-700 mb-1 block">
                    <i class="fa-solid fa-clock"></i> Status
                </label>
                <select id="statusFilter" 
                        class="border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary w-full"
                        onchange="loadDonations()">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="received">Received</option>
                    <option value="used">Used</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            
            <div>
                <label class="text-sm font-medium text-slate-700 mb-1 block">
                    <i class="fa-solid fa-clock-rotate-left"></i> Expiry Status
                </label>
                <select id="expiryFilter" 
                        class="border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary w-full"
                        onchange="loadDonations()">
                    <option value="">All Items</option>
                    <option value="has_expiry">Has Expiry Date</option>
                    <option value="no_expiry">No Expiry Date</option>
                    <option value="expired">Expired</option>
                    <option value="expiring_soon">Expiring Soon (7 days)</option>
                    <option value="expiring_critical">Critical (3 days)</option>
                </select>
            </div>
            
            <div class="flex items-end">
                <button onclick="resetFilters()" class="border border-slate-300 px-4 py-2 rounded-lg hover:bg-slate-50 transition w-full">
                    <i class="fa-solid fa-rotate-right"></i> Reset Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Donations Table -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="bg-primary text-white text-left">
                        <th class="p-4 font-semibold">Donor</th>
                        <th class="p-4 font-semibold">Type</th>
                        <th class="p-4 font-semibold">Item Details</th>
                        <th class="p-4 font-semibold">Amount</th>
                        <th class="p-4 font-semibold">Quantity</th>
                        <th class="p-4 font-semibold">Delivery</th>
                        <th class="p-4 font-semibold">Status</th>
                        <th class="p-4 font-semibold">Date</th>
                        <th class="p-4 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody id="donationTable">
                    <tr>
                        <td colspan="9" class="p-8 text-center text-slate-500">
                            <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
                            <p>Loading donations...</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Empty State (will be shown by JS if no data) -->
    <div id="emptyState" class="hidden bg-white rounded-xl shadow-md p-12 text-center">
        <i class="fa-solid fa-inbox text-6xl text-slate-300 mb-4"></i>
        <h3 class="text-xl font-semibold text-slate-700 mb-2">No Donations Found</h3>
        <p class="text-slate-500">There are no donations matching your filters.</p>
    </div>
</section>

<!-- Status Update Modal -->
<div id="statusModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl p-6 max-w-md w-full mx-4">
        <h3 class="text-xl font-bold text-slate-800 mb-4">
            <i class="fa-solid fa-edit"></i> Update Status
        </h3>
        <div class="mb-4">
            <label class="block text-slate-700 font-medium mb-2">Select New Status</label>
            <select id="newStatus" class="w-full border border-slate-300 px-4 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                <option value="received">Received</option>
                <option value="used">Used</option>
                <option value="completed">Completed</option>
            </select>
            <p class="text-xs text-slate-500 mt-2">
                <i class="fa-solid fa-info-circle"></i> Note: All user donations start as "Pending" automatically
            </p>
        </div>
        <div class="flex gap-3">
            <button onclick="closeStatusModal()" class="flex-1 border border-slate-300 px-4 py-2 rounded-lg hover:bg-slate-50 transition">
                Cancel
            </button>
            <button onclick="confirmStatusUpdate()" class="flex-1 bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                Update
            </button>
        </div>
    </div>
</div>

<script>
let currentDonationId = null;

// Load donations on page load
document.addEventListener('DOMContentLoaded', function() {
    loadDonations();
    
    // Search on Enter key
    document.getElementById('searchDonation').addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            loadDonations();
        }
    });
});

function loadDonations() {
    const category = document.getElementById('categoryFilter').value;
    const type = document.getElementById('typeFilter').value;
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('searchDonation').value;
    const expiry = document.getElementById('expiryFilter').value;
    const table = document.getElementById('donationTable');
    const urlParams = new URLSearchParams(window.location.search);
    const archived = urlParams.get('archived') || '0';
    
    // Show loading
    table.innerHTML = `
        <tr>
            <td colspan="10" class="p-8 text-center text-slate-500">
                <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
                <p>Loading donations...</p>
            </td>
        </tr>
    `;
    
    const params = new URLSearchParams({
        action: 'fetch',
        category,
        type,
        status,
        search,
        expiry,
        archived
    });
    
    fetch(`?${params.toString()}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                displayDonations(data.data, archived);
            } else {
                console.error('Server error:', data.message);
                showError('Failed to load donations: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showError('An error occurred while loading donations: ' + error.message);
        });
}

function displayDonations(donations, archived) {
    const table = document.getElementById('donationTable');
    const emptyState = document.getElementById('emptyState');
    
    if (donations.length === 0) {
        table.innerHTML = `
            <tr>
                <td colspan="9" class="p-8 text-center text-slate-500">
                    <i class="fa-solid fa-inbox text-4xl mb-2"></i>
                    <p>No donations found</p>
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    donations.forEach((donation, index) => {
        const statusColors = {
            'pending': 'bg-yellow-100 text-yellow-700',
            'received': 'bg-purple-100 text-purple-700',
            'used': 'bg-blue-100 text-blue-700',
            'completed': 'bg-green-100 text-green-700',
            'approved': 'bg-green-100 text-green-700'
        };
        
        const typeIcons = {
            'in-kind': 'fa-box',
            'financial': 'fa-dollar-sign',
            'resource': 'fa-boxes-stacked',
            'anonymous': 'fa-user-secret'
        };
        
        // Parse description if it's JSON (financial donations)
        let displayDescription = donation.description || 'N/A';
        let paymentInfo = '';
        
        try {
            const parsed = JSON.parse(donation.description);
            if (parsed.payment_method) {
                paymentInfo = `${parsed.payment_method} - ${parsed.transaction_ref}`;
                displayDescription = paymentInfo;
            }
        } catch(e) {
            // Not JSON, use as is
        }
        
        // Determine if anonymous (user_id is NULL)
        const isAnonymous = !donation.user_id;
        const displayType = isAnonymous ? 'anonymous' : donation.donation_type;
        
        html += `
            <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                <td class="p-4">
                    <div class="font-medium text-slate-800">${donation.donor_name || 'Anonymous'}</div>
                    <div class="text-xs text-slate-500">${donation.donor_email || 'N/A'}</div>
                </td>
                <td class="p-4">
                    <span class="inline-flex items-center gap-1 text-sm">
                        <i class="fa-solid ${typeIcons[displayType] || 'fa-question'}"></i>
                        ${displayType || 'N/A'}
                    </span>
                </td>
                <td class="p-4">
                    ${donation.donation_type === 'in-kind' || donation.donation_type === 'resource' ? `
                        ${donation.item_name ? `
                            <div class="space-y-1">
                                <div class="font-semibold text-slate-800 flex items-center gap-1">
                                    <i class="fa-solid fa-cube text-primary text-xs"></i>
                                    ${donation.item_name}
                                </div>
                                <div class="flex items-center gap-2 text-xs flex-wrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-50 text-blue-700 rounded">
                                        ${getCategoryIcon(donation.category)}
                                        ${donation.category}
                                    </span>
                                    ${donation.sub_category ? `
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-purple-50 text-purple-700 rounded" title="${donation.category === 'Food' ? 'Food Type' : (donation.category === 'Others' ? 'Custom Category' : 'Sub-category')}">
                                            <i class="fa-solid fa-layer-group"></i>
                                            ${donation.sub_category}
                                        </span>
                                    ` : ''}
                                </div>
                                <button onclick="showDonationDetails(${donation.id}, '${escapeHtml(JSON.stringify(donation))}')"
                                        class="text-xs text-primary hover:underline flex items-center gap-1">
                                    <i class="fa-solid fa-eye"></i>
                                    View Full Details
                                </button>
                            </div>
                        ` : `
                            <div class="space-y-1">
                                <span class="inline-flex items-center gap-1 px-2 py-1 bg-slate-100 text-slate-700 rounded text-sm">
                                    ${getCategoryIcon(donation.category)}
                                    ${donation.category || 'N/A'}
                                </span>
                                ${donation.sub_category ? `
                                    <div class="text-xs text-slate-600">
                                        ${donation.sub_category}
                                    </div>
                                ` : ''}
                            </div>
                        `}
                    ` : `
                        <div class="space-y-1">
                            <span class="inline-flex items-center gap-1 px-2 py-1 bg-slate-100 text-slate-700 rounded text-sm">
                                ${getCategoryIcon(donation.category)}
                                ${donation.category || 'N/A'}
                            </span>
                            ${displayDescription !== 'N/A' ? `
                                <p class="text-xs text-slate-600 truncate max-w-xs" title="${displayDescription}">
                                    ${displayDescription}
                                </p>
                            ` : ''}
                            ${donation.proof_path ? `
                                <button onclick="viewReceipt('${donation.proof_path}', '${escapeHtml(donation.donor_name || 'Anonymous')}')" 
                                        class="text-xs text-purple-600 hover:text-purple-700 hover:underline flex items-center gap-1">
                                    <i class="fa-solid fa-receipt"></i>
                                    View Receipt
                                </button>
                            ` : ''}
                        </div>
                    `}
                </td>
                <td class="p-4">
                    <div class="font-semibold text-slate-800">
                        ${donation.donation_type === 'financial' && donation.amount > 0 
                            ? '₱' + parseFloat(donation.amount || 0).toFixed(2) 
                            : '<span class="text-slate-400 text-sm">N/A</span>'}
                    </div>
                </td>
                <td class="p-4">
                    <div class="space-y-1">
                        ${(donation.donation_type === 'in-kind' || donation.donation_type === 'resource') && donation.quantity ? `
                            <div class="font-semibold text-slate-800">
                                ${donation.quantity}
                            </div>
                            ${donation.unit_of_measurement ? `
                                <div class="text-xs text-slate-500">
                                    <i class="fa-solid fa-balance-scale"></i> ${donation.unit_of_measurement}
                                </div>
                            ` : ''}
                        ` : '<span class="text-slate-400 text-sm">N/A</span>'}
                    </div>
                </td>
                <td class="p-4">
                    ${donation.request_type ? `
                        <div class="flex flex-col gap-1">
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium ${
                                donation.request_type === 'pick-up' 
                                    ? 'bg-orange-100 text-orange-700' 
                                    : 'bg-blue-100 text-blue-700'
                            }">
                                <i class="fa-solid ${
                                    donation.request_type === 'pick-up' ? 'fa-truck' : 'fa-hand-holding-heart'
                                }"></i>
                                ${donation.request_type === 'pick-up' ? 'Pick-up' : 'Drop-off'}
                            </span>
                            ${donation.request_type === 'pick-up' && donation.pickup_address ? `
                                <button onclick="showPickupAddress('${donation.pickup_address.replace(/'/g, "\\'").replace(/\n/g, ' ')}')" 
                                        class="text-xs text-orange-600 hover:underline flex items-center gap-1"
                                        title="View pickup address">
                                    <i class="fa-solid fa-location-dot"></i>
                                    View Address
                                </button>
                            ` : ''}
                        </div>
                    ` : '<span class="text-xs text-slate-400">N/A</span>'}
                </td>
                <td class="p-4">
                    <span class="px-3 py-1 rounded-full text-xs font-medium ${statusColors[donation.status] || 'bg-slate-100 text-slate-700'}">
                        ${donation.status ? donation.status.charAt(0).toUpperCase() + donation.status.slice(1) : 'Unknown'}
                    </span>
                </td>
                <td class="p-4">
                    ${new Date(donation.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                </td>
                <td class="p-4">
                    <div class="flex gap-2 flex-wrap">
                        ${archived === '1' ? `
                            <button onclick="restoreDonation(${donation.id})" 
                                    class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600 transition text-sm"
                                    title="Restore">
                                <i class="fa-solid fa-rotate-left"></i> Restore
                            </button>
                        ` : `
                            <button onclick="openStatusModal(${donation.id}, '${donation.status}')" 
                                    class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition text-sm"
                                    title="Update Status">
                                <i class="fa-solid fa-edit"></i>
                            </button>
                            ${donation.status === 'used' ? `
                                <button onclick="openTransparencyModal(${donation.id})" 
                                        class="bg-purple-500 text-white px-3 py-1 rounded hover:bg-purple-600 transition text-sm"
                                        title="Add/View Transparency Report">
                                    <i class="fa-solid fa-file-contract"></i>
                                </button>
                            ` : ''}
                            <button onclick="archiveDonation(${donation.id})" 
                                    class="bg-orange-500 text-white px-3 py-1 rounded hover:bg-orange-600 transition text-sm"
                                    title="Archive">
                                <i class="fa-solid fa-archive"></i>
                            </button>
                        `}
                    </div>
                </td>
            </tr>
        `;
    });
    
    table.innerHTML = html;
}

function getCategoryIcon(category) {
    const icons = {
        'Food': '<i class="fa-solid fa-utensils"></i>',
        'Foods and Beverages': '<i class="fa-solid fa-utensils"></i>',
        'Clothes': '<i class="fa-solid fa-shirt"></i>',
        'Hygiene': '<i class="fa-solid fa-soap"></i>',
        'Hygiene Kits': '<i class="fa-solid fa-soap"></i>',
        'School Supplies': '<i class="fa-solid fa-book"></i>',
        'Medicine': '<i class="fa-solid fa-pills"></i>',
        'Electronics': '<i class="fa-solid fa-laptop"></i>',
        'Furniture': '<i class="fa-solid fa-couch"></i>',
        'Others': '<i class="fa-solid fa-box"></i>'
    };
    return icons[category] || '<i class="fa-solid fa-box"></i>';
}

function openStatusModal(id, currentStatus) {
    currentDonationId = id;
    const statusDropdown = document.getElementById('newStatus');
    
    // If current status is 'pending' or 'approved', default to 'received'
    // Otherwise, set to current status if it exists in the dropdown
    if (currentStatus === 'pending' || currentStatus === 'approved') {
        statusDropdown.value = 'received';
    } else if (['received', 'used', 'completed'].includes(currentStatus)) {
        statusDropdown.value = currentStatus;
    } else {
        statusDropdown.value = 'received'; // Default fallback
    }
    
    document.getElementById('statusModal').classList.remove('hidden');
}

function closeStatusModal() {
    currentDonationId = null;
    document.getElementById('statusModal').classList.add('hidden');
}

function confirmStatusUpdate() {
    const newStatus = document.getElementById('newStatus').value;
    
    if (!currentDonationId) return;
    
    const formData = new FormData();
    formData.append('id', currentDonationId);
    formData.append('status', newStatus);
    
    fetch('?action=update_status', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess(data.message);
            closeStatusModal();
            loadDonations();
        } else {
            showError(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('An error occurred while updating status');
    });
}

function archiveDonation(id) {
    if (!confirm('Are you sure you want to archive this donation? This action can be undone later.')) {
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
            showSuccess(data.message);
            loadDonations();
        } else {
            showError(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('An error occurred while archiving donation');
    });
}

function restoreDonation(id) {
    if (!confirm('Are you sure you want to restore this donation?')) {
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
            showSuccess(data.message);
            loadDonations();
        } else {
            showError(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('An error occurred while restoring donation');
    });
}

function resetFilters() {
    document.getElementById('categoryFilter').value = '';
    document.getElementById('typeFilter').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('expiryFilter').value = '';
    document.getElementById('searchDonation').value = '';
    loadDonations();
}

function showSuccess(message) {
    // You can implement a toast notification here
    alert(message);
}

function showError(message) {
    // You can implement a toast notification here
    alert(message);
}

function showPickupAddress(address) {
    const modal = document.getElementById('pickupAddressModal');
    const addressText = document.getElementById('pickupAddressText');
    addressText.textContent = address;
    modal.classList.remove('hidden');
}

function closePickupAddressModal() {
    document.getElementById('pickupAddressModal').classList.add('hidden');
}

function showDonationDetails(id, donationJson) {
    try {
        const donation = JSON.parse(donationJson);
        const modal = document.getElementById('detailsModal');
        const detailsContent = document.getElementById('detailsContent');
        
        // Determine field label based on category
        let subCategoryLabel = null;
        let showSubCategory = false;
        
        if (donation.sub_category) {
            if (donation.category === 'Food' || donation.category === 'Foods and Beverages') {
                subCategoryLabel = 'Food Type';
                showSubCategory = true;
            } else if (donation.category === 'Others') {
                subCategoryLabel = 'Custom Category';
                showSubCategory = true;
            }
            // For all other categories, don't show sub_category field
        }
        
        let html = `
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    ${donation.item_name ? `
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Item Name</p>
                            <p class="font-semibold text-slate-800">${donation.item_name}</p>
                        </div>
                    ` : ''}
                    <div>
                        <p class="text-xs text-slate-500 mb-1">Category</p>
                        <p class="font-semibold text-slate-800">${donation.category || 'N/A'}</p>
                    </div>
                    ${showSubCategory ? `
                        <div>
                            <p class="text-xs text-slate-500 mb-1">${subCategoryLabel}</p>
                            <p class="font-semibold text-slate-800">${donation.sub_category}</p>
                        </div>
                    ` : ''}
                    ${donation.quantity ? `
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Quantity</p>
                            <p class="font-semibold text-slate-800">${donation.quantity} ${donation.unit_of_measurement || ''}</p>
                        </div>
                    ` : ''}
                    ${donation.request_type ? `
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Delivery Method</p>
                            <p class="font-semibold text-slate-800">${donation.request_type === 'pick-up' ? 'Pick-up' : 'Drop-off'}</p>
                        </div>
                    ` : ''}
                </div>
                
                ${donation.pickup_address ? `
                    <div>
                        <p class="text-xs text-slate-500 mb-1">Pick-up Address</p>
                        <p class="text-slate-700 bg-orange-50 p-3 rounded border border-orange-200">${donation.pickup_address}</p>
                    </div>
                ` : ''}
                
                ${donation.description ? `
                    <div>
                        <p class="text-xs text-slate-500 mb-1">Description</p>
                        <p class="text-slate-700 bg-slate-50 p-3 rounded">${donation.description}</p>
                    </div>
                ` : ''}
                
                <div class="grid grid-cols-2 gap-4 pt-3 border-t border-slate-200">
                    <div>
                        <p class="text-xs text-slate-500 mb-1">Donor</p>
                        <p class="font-semibold text-slate-800">${donation.donor_name || 'Anonymous'}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 mb-1">Date</p>
                        <p class="font-semibold text-slate-800">${new Date(donation.created_at).toLocaleDateString()}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 mb-1">Status</p>
                        <p class="font-semibold text-slate-800 capitalize">${donation.status}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 mb-1">Type</p>
                        <p class="font-semibold text-slate-800 capitalize">${donation.donation_type}</p>
                    </div>
                </div>
            </div>
        `;
        
        detailsContent.innerHTML = html;
        modal.classList.remove('hidden');
    } catch(e) {
        console.error('Error parsing donation details:', e);
        showError('Failed to load donation details');
    }
}

function closeDetailsModal() {
    document.getElementById('detailsModal').classList.add('hidden');
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function resetFilters() {
    document.getElementById('categoryFilter').value = '';
    document.getElementById('typeFilter').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('expiryFilter').value = '';
    document.getElementById('searchDonation').value = '';
    loadDonations();
}

function showPickupAddress(address) {
    document.getElementById('pickupAddressText').textContent = address;
    document.getElementById('pickupAddressModal').classList.remove('hidden');
}

function closePickupAddressModal() {
    document.getElementById('pickupAddressModal').classList.add('hidden');
}

// ============================================
// FINANCIAL DONATION DETAILS WITH RECEIPT
// ============================================

function viewFinancialDonationDetails(id, donationJson) {
    try {
        const donation = JSON.parse(donationJson);
        const modal = document.getElementById('detailsModal');
        const detailsContent = document.getElementById('detailsContent');
        
        // Build comprehensive details with receipt
        let html = `
            <div class="space-y-6">
                <!-- Donation Information -->
                <div class="bg-gradient-to-r from-purple-50 to-blue-50 rounded-lg p-4 border border-purple-200">
                    <h4 class="font-bold text-lg text-purple-800 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-money-bill-wave"></i>
                        Donation Information
                    </h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-slate-600 mb-1">Amount</p>
                            <p class="font-bold text-2xl text-green-600">₱${parseFloat(donation.amount || 0).toFixed(2)}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-600 mb-1">Category</p>
                            <p class="font-semibold text-slate-800">${donation.category || 'Financial'}</p>
                        </div>
                        ${donation.transaction_ref ? `
                            <div>
                                <p class="text-xs text-slate-600 mb-1">Transaction Reference</p>
                                <p class="font-mono text-sm text-slate-700 bg-white px-2 py-1 rounded border">${donation.transaction_ref}</p>
                            </div>
                        ` : ''}
                        <div>
                            <p class="text-xs text-slate-600 mb-1">Payment Method</p>
                            <p class="font-semibold text-slate-800">${donation.method_name || 'N/A'}</p>
                        </div>
                    </div>
                    
                    ${donation.method_type === 'bank' && (donation.account_number || donation.branch_name) ? `
                        <div class="mt-3 pt-3 border-t border-purple-200">
                            <p class="text-xs text-slate-600 mb-2">Bank Details</p>
                            <div class="bg-white rounded p-3 space-y-1">
                                ${donation.account_number ? `
                                    <p class="text-sm"><span class="text-slate-600">Account:</span> <span class="font-semibold">${donation.account_number}</span></p>
                                ` : ''}
                                ${donation.branch_name ? `
                                    <p class="text-sm"><span class="text-slate-600">Branch:</span> <span class="font-semibold">${donation.branch_name}</span></p>
                                ` : ''}
                            </div>
                        </div>
                    ` : ''}
                    
                    ${donation.method_type === 'ewallet' && donation.account_number ? `
                        <div class="mt-3 pt-3 border-t border-purple-200">
                            <p class="text-xs text-slate-600 mb-2">E-Wallet Details</p>
                            <div class="bg-white rounded p-3">
                                <p class="text-sm"><span class="text-slate-600">Number:</span> <span class="font-semibold">${donation.account_number}</span></p>
                            </div>
                        </div>
                    ` : ''}
                    
                    ${donation.description ? `
                        <div class="mt-3">
                            <p class="text-xs text-slate-600 mb-1">Message/Note</p>
                            <p class="text-sm text-slate-700 bg-white p-3 rounded border">${donation.description}</p>
                        </div>
                    ` : ''}
                </div>
                
                <!-- Donor Information -->
                <div>
                    <h4 class="font-bold text-slate-800 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-user"></i>
                        Donor Information
                    </h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Name</p>
                            <p class="font-semibold text-slate-800">${donation.donor_name || 'Anonymous'}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Email</p>
                            <p class="text-slate-700">${donation.donor_email || 'N/A'}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Date Submitted</p>
                            <p class="font-semibold text-slate-800">${new Date(donation.created_at).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500 mb-1">Status</p>
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-medium ${
                                donation.status === 'received' ? 'bg-green-100 text-green-700' :
                                donation.status === 'pending' ? 'bg-yellow-100 text-yellow-700' :
                                donation.status === 'approved' ? 'bg-blue-100 text-blue-700' :
                                'bg-slate-100 text-slate-700'
                            }">
                                ${donation.status.charAt(0).toUpperCase() + donation.status.slice(1)}
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Receipt -->
                <div>
                    <h4 class="font-bold text-slate-800 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-receipt"></i>
                        Payment Receipt
                    </h4>
                    <div id="receiptPreview" class="bg-slate-50 rounded-lg p-4 border-2 border-dashed border-slate-300">
                        ${donation.proof_path ? `
                            <div class="text-center">
                                <i class="fa-solid fa-spinner fa-spin text-3xl text-purple-500 mb-2"></i>
                                <p class="text-slate-600 text-sm">Loading receipt...</p>
                            </div>
                        ` : `
                            <div class="text-center py-8">
                                <i class="fa-solid fa-file-circle-xmark text-4xl text-slate-400 mb-2"></i>
                                <p class="text-slate-600 font-semibold">No receipt uploaded</p>
                                <p class="text-slate-500 text-sm">The donor did not upload a payment proof</p>
                            </div>
                        `}
                    </div>
                    ${donation.proof_path ? `
                        <div class="mt-3 text-center">
                            <button onclick="downloadFinancialReceipt('${donation.proof_path}')" 
                                    class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition font-semibold text-sm">
                                <i class="fa-solid fa-download"></i> Download Receipt
                            </button>
                        </div>
                    ` : ''}
                </div>
            </div>
        `;
        
        detailsContent.innerHTML = html;
        modal.classList.remove('hidden');
        
        // Load receipt if available
        if (donation.proof_path) {
            loadReceiptPreview(donation.proof_path);
        }
    } catch(e) {
        console.error('Error parsing donation details:', e);
        showError('Failed to load donation details');
    }
}

function loadReceiptPreview(proofPath) {
    const receiptPreview = document.getElementById('receiptPreview');
    const fileExtension = proofPath.split('.').pop().toLowerCase();
    const receiptUrl = `../uploads/proofs/${proofPath}`;
    
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileExtension)) {
        // Display as image
        const img = new Image();
        img.onload = function() {
            receiptPreview.innerHTML = `
                <div class="w-full">
                    <img src="${receiptUrl}" 
                         alt="Payment Receipt" 
                         class="w-full h-auto rounded-lg shadow-lg max-h-[500px] object-contain mx-auto"
                         onclick="window.open('${receiptUrl}', '_blank')" 
                         style="cursor: pointer;"
                         title="Click to view full size">
                    <p class="text-center text-xs text-slate-500 mt-2">
                        <i class="fa-solid fa-search-plus"></i> Click image to view full size
                    </p>
                </div>
            `;
        };
        img.onerror = function() {
            receiptPreview.innerHTML = `
                <div class="text-center py-8">
                    <i class="fa-solid fa-exclamation-triangle text-4xl text-red-500 mb-2"></i>
                    <p class="text-slate-700 font-semibold">Failed to load receipt</p>
                    <p class="text-slate-500 text-sm">The file may be missing or corrupted</p>
                </div>
            `;
        };
        img.src = receiptUrl;
    } else if (fileExtension === 'pdf') {
        // Display PDF viewer
        receiptPreview.innerHTML = `
            <div class="w-full">
                <iframe src="${receiptUrl}" 
                        class="w-full rounded-lg shadow-lg" 
                        style="height: 500px; border: none;"
                        title="Payment Receipt PDF">
                </iframe>
                <p class="text-center text-xs text-slate-500 mt-2">
                    <i class="fa-solid fa-file-pdf"></i> PDF Document
                </p>
            </div>
        `;
    } else {
        // Unsupported file type
        receiptPreview.innerHTML = `
            <div class="text-center py-8">
                <i class="fa-solid fa-file text-4xl text-slate-400 mb-2"></i>
                <p class="text-slate-700 font-semibold">Preview not available</p>
                <p class="text-slate-500 text-sm mb-4">File type: .${fileExtension}</p>
                <button onclick="downloadFinancialReceipt('${proofPath}')" 
                        class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 font-semibold">
                    <i class="fa-solid fa-download"></i> Download to View
                </button>
            </div>
        `;
    }
}

function downloadFinancialReceipt(proofPath) {
    const receiptUrl = `../uploads/proofs/${proofPath}`;
    const link = document.createElement('a');
    link.href = receiptUrl;
    link.download = proofPath;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// ============================================
// RECEIPT VIEWING FUNCTIONS (OLD - KEPT FOR COMPATIBILITY)
// ============================================

let currentReceiptPath = null;

function viewReceipt(proofPath, donorName) {
    if (!proofPath) {
        showError('No receipt available for this donation');
        return;
    }
    
    currentReceiptPath = proofPath;
    const modal = document.getElementById('receiptModal');
    const receiptContent = document.getElementById('receiptContent');
    const donorNameEl = document.getElementById('receiptDonorName');
    
    // Set donor name
    donorNameEl.textContent = `Donor: ${donorName}`;
    
    // Show loading state
    receiptContent.innerHTML = `
        <div class="text-center py-8">
            <i class="fa-solid fa-spinner fa-spin text-3xl text-purple-500 mb-2"></i>
            <p class="text-slate-600 text-sm">Loading receipt...</p>
        </div>
    `;
    
    // Open modal
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Determine file type and display accordingly
    const fileExtension = proofPath.split('.').pop().toLowerCase();
    const receiptUrl = `../uploads/proofs/${proofPath}`;
    
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileExtension)) {
        // Display as image
        const img = new Image();
        img.onload = function() {
            receiptContent.innerHTML = `
                <div class="w-full">
                    <img src="${receiptUrl}" 
                         alt="Payment Receipt" 
                         class="w-full h-auto rounded-lg shadow-lg max-h-[500px] object-contain"
                         onclick="window.open('${receiptUrl}', '_blank')" 
                         style="cursor: pointer;"
                         title="Click to view full size">
                    <p class="text-center text-xs text-slate-500 mt-2">
                        <i class="fa-solid fa-search-plus"></i> Click image to view full size
                    </p>
                </div>
            `;
        };
        img.onerror = function() {
            receiptContent.innerHTML = `
                <div class="text-center py-8">
                    <i class="fa-solid fa-exclamation-triangle text-3xl text-red-500 mb-2"></i>
                    <p class="text-slate-700 font-semibold mb-1">Failed to load receipt</p>
                    <p class="text-slate-500 text-sm mb-3">The file may be missing or corrupted</p>
                    <button onclick="downloadReceipt()" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 text-sm">
                        <i class="fa-solid fa-download"></i> Try Download
                    </button>
                </div>
            `;
        };
        img.src = receiptUrl;
    } else if (fileExtension === 'pdf') {
        // Display PDF viewer
        receiptContent.innerHTML = `
            <div class="w-full">
                <iframe src="${receiptUrl}" 
                        class="w-full rounded-lg shadow-lg" 
                        style="height: 500px; border: none;"
                        title="Payment Receipt PDF">
                </iframe>
                <p class="text-center text-xs text-slate-500 mt-2">
                    <i class="fa-solid fa-file-pdf"></i> PDF Document
                </p>
            </div>
        `;
    } else {
        // Unsupported file type - offer download only
        receiptContent.innerHTML = `
            <div class="text-center py-8">
                <i class="fa-solid fa-file text-3xl text-slate-400 mb-2"></i>
                <p class="text-slate-700 font-semibold mb-1">Preview not available</p>
                <p class="text-slate-500 text-sm mb-3">File type: .${fileExtension}</p>
                <button onclick="downloadReceipt()" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 font-semibold text-sm">
                    <i class="fa-solid fa-download"></i> Download Receipt
                </button>
            </div>
        `;
    }
}

function closeReceiptModal() {
    const modal = document.getElementById('receiptModal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
    currentReceiptPath = null;
}

function downloadReceipt() {
    if (!currentReceiptPath) {
        showError('No receipt available to download');
        return;
    }
    
    const downloadUrl = `../uploads/proofs/${currentReceiptPath}`;
    const link = document.createElement('a');
    link.href = downloadUrl;
    link.download = currentReceiptPath;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showSuccess('Receipt download started');
}

// ============================================
// TRANSPARENCY REPORT FUNCTIONS
// ============================================

let currentTransparencyDonationId = null;

// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', function() {
    // Load active events for dropdown
    fetch('../admin/events.php?action=get_active_events')
        .then(res => res.json())
        .then(data => {
            if (data.success && data.events) {
                const select = document.getElementById('event_id');
                if (select) {
                    data.events.forEach(event => {
                        const option = document.createElement('option');
                        option.value = event.id;
                        option.textContent = event.title;
                        select.appendChild(option);
                    });
                }
            }
        })
        .catch(err => console.error('Failed to load events:', err));
    
    // Handle form submission
    const transparencyForm = document.getElementById('transparencyForm');
    if (transparencyForm) {
        transparencyForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            
            fetch('?action=save_transparency_report', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showSuccess(data.message);
                    closeTransparencyModal();
                    loadDonations(); // Reload the donations table
                } else {
                    showError(data.message || 'Failed to save transparency report');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                showError('An error occurred while saving the report');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-save"></i> Save Report';
            });
        });
    }
    
    // Photo preview
    const photosInput = document.getElementById('photos');
    if (photosInput) {
        photosInput.addEventListener('change', function(e) {
            const preview = document.getElementById('photoPreview');
            if (preview) {
                preview.innerHTML = '';
                
                Array.from(e.target.files).forEach((file, index) => {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const div = document.createElement('div');
                            div.className = 'relative';
                            div.innerHTML = `
                                <img src="${e.target.result}" class="w-full h-24 object-cover rounded-lg border border-slate-300">
                                <div class="absolute top-1 right-1 bg-purple-500 text-white text-xs px-2 py-1 rounded">
                                    ${index + 1}
                                </div>
                            `;
                            preview.appendChild(div);
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
        });
    }
});

function openTransparencyModal(donationId) {
    currentTransparencyDonationId = donationId;
    document.getElementById('transparency_donation_id').value = donationId;
    document.getElementById('transparencyModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Try to load existing report
    fetch(`?action=get_transparency_report&donation_id=${donationId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.report) {
                populateTransparencyForm(data.report);
            } else {
                // Reset form for new report
                document.getElementById('transparencyForm').reset();
                document.getElementById('transparency_donation_id').value = donationId;
            }
        })
        .catch(err => console.error('Failed to load report:', err));
}

function closeTransparencyModal() {
    document.getElementById('transparencyModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
    document.getElementById('transparencyForm').reset();
    currentTransparencyDonationId = null;
}

function populateTransparencyForm(report) {
    document.getElementById('used_for').value = report.used_for || '';
    document.getElementById('usage_description').value = report.usage_description || '';
    document.getElementById('distribution_date').value = report.distribution_date || '';
    document.getElementById('location').value = report.location || '';
    document.getElementById('event_id').value = report.event_id || '';
    document.getElementById('program_name').value = report.program_name || '';
    document.getElementById('num_beneficiaries').value = report.num_beneficiaries || 0;
    document.getElementById('beneficiary_type').value = report.beneficiary_type || '';
    document.getElementById('impact_description').value = report.impact_description || '';
}

</script>

<!-- Pick-up Address Modal -->
<div id="pickupAddressModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl p-6 max-w-md w-full mx-4">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-slate-800">
                <i class="fa-solid fa-location-dot text-orange-600"></i> Pick-up Address
            </h3>
            <button onclick="closePickupAddressModal()" class="text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-times text-xl"></i>
            </button>
        </div>
        
        <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
            <p id="pickupAddressText" class="text-slate-700 whitespace-pre-line"></p>
        </div>
        
        <div class="mt-4">
            <button onclick="closePickupAddressModal()" 
                    class="w-full bg-slate-500 text-white px-4 py-2 rounded-lg hover:bg-slate-600 transition">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Donation Details Modal -->
<div id="detailsModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-xl p-6 max-w-2xl w-full mx-4">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold text-slate-800">
                <i class="fa-solid fa-info-circle text-primary"></i> Donation Details
            </h3>
            <button onclick="closeDetailsModal()" class="text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-times text-xl"></i>
            </button>
        </div>
        
        <div id="detailsContent" class="bg-slate-50 border border-slate-200 rounded-lg p-4">
            <!-- Details will be populated by JavaScript -->
        </div>
        
        <div class="mt-4">
            <button onclick="closeDetailsModal()" 
                    class="w-full bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div id="receiptModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-3xl w-full max-h-[85vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-purple-500 to-purple-600 text-white p-4 rounded-t-xl">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold">
                    <i class="fa-solid fa-receipt"></i> Payment Receipt
                </h3>
                <button onclick="closeReceiptModal()" class="text-white hover:text-slate-200 transition">
                    <i class="fa-solid fa-times text-xl"></i>
                </button>
            </div>
            <p id="receiptDonorName" class="text-purple-100 text-sm mt-1"></p>
        </div>
        
        <div class="p-4">
            <div id="receiptContent" class="flex items-center justify-center bg-slate-50 rounded-lg min-h-[300px]">
                <!-- Receipt image/PDF will be loaded here -->
            </div>
        </div>
        
        <div class="p-4 bg-slate-50 border-t border-slate-200 flex gap-2">
            <button onclick="downloadReceipt()" 
                    class="flex-1 bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition font-semibold text-sm">
                <i class="fa-solid fa-download"></i> Download
            </button>
            <button onclick="closeReceiptModal()" 
                    class="flex-1 bg-slate-500 text-white px-4 py-2 rounded-lg hover:bg-slate-600 transition font-semibold text-sm">
                <i class="fa-solid fa-times"></i> Close
            </button>
        </div>
    </div>
</div>

<!-- Transparency Report Modal -->
<div id="transparencyModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-gradient-to-r from-purple-500 to-purple-600 text-white p-6 rounded-t-xl z-10">
            <div class="flex items-center justify-between">
                <h3 class="text-2xl font-bold">
                    <i class="fa-solid fa-file-contract"></i> Transparency Report
                </h3>
                <button onclick="closeTransparencyModal()" class="text-white hover:text-slate-200 transition">
                    <i class="fa-solid fa-times text-2xl"></i>
                </button>
            </div>
            <p class="text-purple-100 text-sm mt-2">Document how this donation was used to help the community</p>
        </div>
        
        <form id="transparencyForm" class="p-6 space-y-6" enctype="multipart/form-data">
            <input type="hidden" id="transparency_donation_id" name="donation_id">
            
            <!-- Usage Title -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-heading text-purple-600"></i> Usage Title <span class="text-red-500">*</span>
                </label>
                <input type="text" name="used_for" id="used_for" required
                       placeholder="e.g., Food Distribution at Barangay Hope"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>
            
            <!-- Two Columns -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Distribution Date -->
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-calendar text-purple-600"></i> Distribution Date
                    </label>
                    <input type="date" name="distribution_date" id="distribution_date"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
                
                <!-- Location -->
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-location-dot text-purple-600"></i> Location
                    </label>
                    <input type="text" name="location" id="location"
                           placeholder="e.g., Barangay Hope, Bacolod City"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
            </div>
            
            <!-- Usage Description -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-align-left text-purple-600"></i> Usage Description
                </label>
                <textarea name="usage_description" id="usage_description" rows="4"
                          placeholder="Describe in detail how the donation was used..."
                          class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
            </div>
            
            <!-- Program/Event Link -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-link text-purple-600"></i> Link to Event (Optional)
                    </label>
                    <select name="event_id" id="event_id"
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">-- Not linked to any event --</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">
                        <i class="fa-solid fa-folder text-purple-600"></i> Program Name
                    </label>
                    <input type="text" name="program_name" id="program_name"
                           placeholder="e.g., Community Feeding Program"
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
            </div>
            
            <!-- Impact Metrics -->
            <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                <h4 class="font-bold text-purple-800 mb-4">
                    <i class="fa-solid fa-chart-line"></i> Impact Metrics
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-users text-purple-600"></i> Number of Beneficiaries
                        </label>
                        <input type="number" name="num_beneficiaries" id="num_beneficiaries" min="0" value="0"
                               placeholder="e.g., 50"
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    </div>
                    
                    <div>
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-user-tag text-purple-600"></i> Beneficiary Type
                        </label>
                        <select name="beneficiary_type" id="beneficiary_type"
                                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="">Select type...</option>
                            <option value="Families">Families</option>
                            <option value="Children">Children</option>
                            <option value="Seniors">Seniors</option>
                            <option value="Youth">Youth</option>
                            <option value="Women">Women</option>
                            <option value="Community Members">Community Members</option>
                            <option value="Students">Students</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Impact Description -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-heart text-purple-600"></i> Impact Description
                </label>
                <textarea name="impact_description" id="impact_description" rows="3"
                          placeholder="Describe the positive impact created by this donation..."
                          class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
            </div>
            
            <!-- Photo Upload -->
            <div>
                <label class="block text-slate-700 font-semibold mb-2">
                    <i class="fa-solid fa-camera text-purple-600"></i> Photos (Optional)
                </label>
                <input type="file" name="photos[]" id="photos" multiple accept="image/*"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500
                              file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold
                              file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100">
                <p class="text-xs text-slate-500 mt-2">
                    <i class="fa-solid fa-info-circle"></i> Upload photos showing the distribution/usage (JPG, PNG, WebP)
                </p>
                <div id="photoPreview" class="mt-3 grid grid-cols-3 gap-2"></div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex gap-3 pt-4 border-t border-slate-200">
                <button type="button" onclick="closeTransparencyModal()" 
                        class="flex-1 border border-slate-300 px-6 py-3 rounded-lg hover:bg-slate-50 transition font-semibold">
                    <i class="fa-solid fa-times"></i> Cancel
                </button>
                <button type="submit" 
                        class="flex-1 bg-purple-500 text-white px-6 py-3 rounded-lg hover:bg-purple-600 transition font-semibold">
                    <i class="fa-solid fa-save"></i> Save Report
                </button>
            </div>
        </form>
    </div>
</div>

</div>
<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
