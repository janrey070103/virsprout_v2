<?php
// Admin Payment Methods Management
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
                case 'add_payment_method':
                    $method_type = trim($_POST['method_type'] ?? '');
                    $method_name = trim($_POST['method_name'] ?? '');
                    
                    if (empty($method_type) || empty($method_name)) {
                        throw new Exception('Method type and name are required.');
                    }
                    
                    if ($method_type === 'bank') {
                        $account_name = trim($_POST['account_name'] ?? '');
                        $account_number = trim($_POST['account_number'] ?? '');
                        $swift_code = trim($_POST['swift_code'] ?? '');
                        $branch_name = trim($_POST['branch_name'] ?? '');
                        
                        if (empty($account_name) || empty($account_number)) {
                            throw new Exception('Account name and account number are required for bank.');
                        }
                        
                        $stmt = $pdo->prepare(
                            "INSERT INTO payment_methods (method_type, method_name, account_name, account_number, swift_code, branch_name, is_active, created_at) 
                             VALUES (?, ?, ?, ?, ?, ?, 1, NOW())"
                        );
                        $stmt->execute([$method_type, $method_name, $account_name, $account_number, $swift_code, $branch_name]);
                    } else if ($method_type === 'gcash') {
                        $gcash_name = trim($_POST['gcash_name'] ?? '');
                        $gcash_number = trim($_POST['gcash_number'] ?? '');
                        
                        if (empty($gcash_name) || empty($gcash_number)) {
                            throw new Exception('Account name and phone number are required for GCash.');
                        }
                        
                        $stmt = $pdo->prepare(
                            "INSERT INTO payment_methods (method_type, method_name, gcash_name, gcash_number, is_active, created_at) 
                             VALUES (?, ?, ?, ?, 1, NOW())"
                        );
                        $stmt->execute([$method_type, $method_name, $gcash_name, $gcash_number]);
                    }
                    
                    $message = 'Payment method added successfully!';
                    break;
                    
                case 'update_payment_method':
                    $id = intval($_POST['id'] ?? 0);
                    $method_type = trim($_POST['method_type'] ?? '');
                    $method_name = trim($_POST['method_name'] ?? '');
                    
                    if ($id <= 0 || empty($method_type) || empty($method_name)) {
                        throw new Exception('Invalid payment method or missing data.');
                    }
                    
                    if ($method_type === 'bank') {
                        $account_name = trim($_POST['account_name'] ?? '');
                        $account_number = trim($_POST['account_number'] ?? '');
                        $swift_code = trim($_POST['swift_code'] ?? '');
                        $branch_name = trim($_POST['branch_name'] ?? '');
                        
                        if (empty($account_name) || empty($account_number)) {
                            throw new Exception('Account name and account number are required for bank.');
                        }
                        
                        $stmt = $pdo->prepare(
                            "UPDATE payment_methods 
                             SET method_name = ?, account_name = ?, account_number = ?, swift_code = ?, branch_name = ?, updated_at = NOW() 
                             WHERE id = ?"
                        );
                        $stmt->execute([$method_name, $account_name, $account_number, $swift_code, $branch_name, $id]);
                    } else if ($method_type === 'gcash') {
                        $gcash_name = trim($_POST['gcash_name'] ?? '');
                        $gcash_number = trim($_POST['gcash_number'] ?? '');
                        
                        if (empty($gcash_name) || empty($gcash_number)) {
                            throw new Exception('Account name and phone number are required for GCash.');
                        }
                        
                        $stmt = $pdo->prepare(
                            "UPDATE payment_methods 
                             SET method_name = ?, gcash_name = ?, gcash_number = ?, updated_at = NOW() 
                             WHERE id = ?"
                        );
                        $stmt->execute([$method_name, $gcash_name, $gcash_number, $id]);
                    }
                    
                    $message = 'Payment method updated successfully!';
                    break;
                    
                case 'toggle_status':
                    $id = intval($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new Exception('Invalid payment method ID.');
                    }
                    
                    $stmt = $pdo->prepare("SELECT is_active FROM payment_methods WHERE id = ?");
                    $stmt->execute([$id]);
                    $current = $stmt->fetch();
                    
                    if (!$current) {
                        throw new Exception('Payment method not found.');
                    }
                    
                    $new_status = $current['is_active'] == 1 ? 0 : 1;
                    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$new_status, $id]);
                    
                    $message = 'Payment method status updated!';
                    break;
                    
                case 'delete_payment_method':
                    $id = intval($_POST['id'] ?? 0);
                    if ($id <= 0) {
                        throw new Exception('Invalid payment method ID.');
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    $message = 'Payment method deleted successfully!';
                    break;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Fetch all payment methods
try {
    $stmt = $pdo->query(
        "SELECT * FROM payment_methods ORDER BY method_type, method_name"
    );
    $payment_methods = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Payment methods fetch error: " . $e->getMessage());
    $payment_methods = [];
}

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-6">
        <h2 class="text-3xl font-bold text-primary mb-2">
            <i class="fa-solid fa-credit-card"></i> Payment Methods Management
        </h2>
        <p class="text-slate-600">Manage payment methods for financial donations</p>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if ($message): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-800 p-4 rounded-lg mb-6 shadow-sm flex items-start gap-3">
            <i class="fa-solid fa-circle-check text-xl mt-0.5"></i>
            <div>
                <p class="font-semibold">Success</p>
                <p class="text-sm"><?php echo htmlspecialchars($message); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-lg mb-6 shadow-sm flex items-start gap-3">
            <i class="fa-solid fa-circle-exclamation text-xl mt-0.5"></i>
            <div>
                <p class="font-semibold">Error</p>
                <p class="text-sm"><?php echo htmlspecialchars($error); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Add Payment Method Button -->
    <div class="mb-6">
        <button onclick="openAddModal()" class="bg-success hover:bg-green-700 text-white px-6 py-3 rounded-lg shadow-md transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Add Payment Method
        </button>
    </div>
    
    <!-- Payment Methods List -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php foreach ($payment_methods as $pm): ?>
            <div class="bg-white rounded-lg shadow-md border border-slate-200 p-6 hover:shadow-lg transition">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <?php if ($pm['method_type'] === 'bank'): ?>
                            <div class="bg-orange-100 p-3 rounded-lg">
                                <i class="fa-solid fa-building-columns text-orange-600 text-2xl"></i>
                            </div>
                        <?php else: ?>
                            <div class="bg-blue-100 p-3 rounded-lg">
                                <i class="fa-solid fa-mobile-screen-button text-blue-600 text-2xl"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h3 class="text-lg font-bold text-slate-800"><?php echo htmlspecialchars($pm['method_name']); ?></h3>
                            <p class="text-sm text-slate-500">
                                <?php echo $pm['method_type'] === 'bank' ? 'Bank Transfer' : 'E-Wallet'; ?>
                            </p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $pm['is_active'] ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600'; ?>">
                        <?php echo $pm['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </div>
                
                <div class="bg-slate-50 rounded-lg p-4 mb-4 space-y-2 text-sm">
                    <?php if ($pm['method_type'] === 'bank'): ?>
                        <div class="flex justify-between">
                            <span class="text-slate-600 font-medium">Account Name:</span>
                            <span class="text-slate-800"><?php echo htmlspecialchars($pm['account_name']); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600 font-medium">Account Number:</span>
                            <span class="text-slate-800"><?php echo htmlspecialchars($pm['account_number']); ?></span>
                        </div>
                        <?php if ($pm['branch_name']): ?>
                            <div class="flex justify-between">
                                <span class="text-slate-600 font-medium">Branch:</span>
                                <span class="text-slate-800"><?php echo htmlspecialchars($pm['branch_name']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($pm['swift_code']): ?>
                            <div class="flex justify-between">
                                <span class="text-slate-600 font-medium">Swift Code:</span>
                                <span class="text-slate-800"><?php echo htmlspecialchars($pm['swift_code']); ?></span>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="flex justify-between">
                            <span class="text-slate-600 font-medium">Account Name:</span>
                            <span class="text-slate-800"><?php echo htmlspecialchars($pm['gcash_name']); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600 font-medium">Phone Number:</span>
                            <span class="text-slate-800"><?php echo htmlspecialchars($pm['gcash_number']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="flex gap-2">
                    <button onclick='openEditModal(<?php echo json_encode($pm); ?>)' class="flex-1 bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-lg transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-edit"></i> Edit
                    </button>
                    <form method="POST" class="flex-1" onsubmit="return confirm('Are you sure you want to <?php echo $pm['is_active'] ? 'deactivate' : 'activate'; ?> this payment method?')">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="id" value="<?php echo $pm['id']; ?>">
                        <button type="submit" class="w-full <?php echo $pm['is_active'] ? 'bg-yellow-500 hover:bg-yellow-600' : 'bg-green-500 hover:bg-green-600'; ?> text-white px-4 py-2 rounded-lg transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-<?php echo $pm['is_active'] ? 'ban' : 'check'; ?>"></i>
                            <?php echo $pm['is_active'] ? 'Deactivate' : 'Activate'; ?>
                        </button>
                    </form>
                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this payment method? This action cannot be undone.')">
                        <input type="hidden" name="action" value="delete_payment_method">
                        <input type="hidden" name="id" value="<?php echo $pm['id']; ?>">
                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition flex items-center gap-2">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if (empty($payment_methods)): ?>
            <div class="col-span-2 bg-slate-50 border border-slate-200 rounded-lg p-12 text-center">
                <i class="fa-solid fa-credit-card text-6xl text-slate-300 mb-4"></i>
                <p class="text-slate-600 text-lg">No payment methods configured yet.</p>
                <p class="text-slate-500 text-sm mt-2">Click "Add Payment Method" to get started.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Payment Method Modal -->
<div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between rounded-t-xl">
            <h3 class="text-xl font-bold text-slate-800">
                <i class="fa-solid fa-plus-circle text-success"></i> Add Payment Method
            </h3>
            <button onclick="closeAddModal()" class="text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-times text-2xl"></i>
            </button>
        </div>
        
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="add_payment_method">
            
            <div>
                <label class="block text-slate-700 font-semibold mb-2">Payment Type <span class="text-red-500">*</span></label>
                <select name="method_type" id="add_method_type" required onchange="toggleAddFields()" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                    <option value="">Select Type</option>
                    <option value="bank">Bank Transfer</option>
                    <option value="gcash">GCash</option>
                </select>
            </div>
            
            <div>
                <label class="block text-slate-700 font-semibold mb-2">Method Name <span class="text-red-500">*</span></label>
                <input type="text" name="method_name" required placeholder="e.g., UnionBank, BDO, GCash" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
            </div>
            
            <!-- Bank Fields -->
            <div id="add_bank_fields" class="hidden space-y-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Account Name <span class="text-red-500">*</span></label>
                    <input type="text" name="account_name" placeholder="e.g., Virlanie FAITH, Inc." class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Account Number <span class="text-red-500">*</span></label>
                    <input type="text" name="account_number" placeholder="e.g., 000210033290" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Swift Code</label>
                    <input type="text" name="swift_code" placeholder="e.g., UBPHPHMM (optional)" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Branch Name</label>
                    <input type="text" name="branch_name" placeholder="e.g., Mandalagan Branch (optional)" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
            </div>
            
            <!-- GCash Fields -->
            <div id="add_gcash_fields" class="hidden space-y-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Account Name <span class="text-red-500">*</span></label>
                    <input type="text" name="gcash_name" placeholder="e.g., Virlanie FAITH Inc." class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Phone Number <span class="text-red-500">*</span></label>
                    <input type="text" name="gcash_number" placeholder="e.g., 09171234567" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success">
                </div>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="submit" class="flex-1 bg-success hover:bg-green-700 text-white px-6 py-3 rounded-lg transition font-semibold">
                    <i class="fa-solid fa-check"></i> Add Payment Method
                </button>
                <button type="button" onclick="closeAddModal()" class="px-6 py-3 border border-slate-300 rounded-lg hover:bg-slate-50 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Payment Method Modal -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="sticky top-0 bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between rounded-t-xl">
            <h3 class="text-xl font-bold text-slate-800">
                <i class="fa-solid fa-edit text-sky-500"></i> Edit Payment Method
            </h3>
            <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-times text-2xl"></i>
            </button>
        </div>
        
        <form method="POST" class="p-6 space-y-4" id="editForm">
            <input type="hidden" name="action" value="update_payment_method">
            <input type="hidden" name="id" id="edit_id">
            <input type="hidden" name="method_type" id="edit_method_type">
            
            <div>
                <label class="block text-slate-700 font-semibold mb-2">Method Name <span class="text-red-500">*</span></label>
                <input type="text" name="method_name" id="edit_method_name" required class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            
            <!-- Bank Fields -->
            <div id="edit_bank_fields" class="hidden space-y-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Account Name <span class="text-red-500">*</span></label>
                    <input type="text" name="account_name" id="edit_account_name" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Account Number <span class="text-red-500">*</span></label>
                    <input type="text" name="account_number" id="edit_account_number" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Swift Code</label>
                    <input type="text" name="swift_code" id="edit_swift_code" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Branch Name</label>
                    <input type="text" name="branch_name" id="edit_branch_name" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
            </div>
            
            <!-- GCash Fields -->
            <div id="edit_gcash_fields" class="hidden space-y-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Account Name <span class="text-red-500">*</span></label>
                    <input type="text" name="gcash_name" id="edit_gcash_name" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-2">Phone Number <span class="text-red-500">*</span></label>
                    <input type="text" name="gcash_number" id="edit_gcash_number" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="submit" class="flex-1 bg-sky-500 hover:bg-sky-600 text-white px-6 py-3 rounded-lg transition font-semibold">
                    <i class="fa-solid fa-save"></i> Save Changes
                </button>
                <button type="button" onclick="closeEditModal()" class="px-6 py-3 border border-slate-300 rounded-lg hover:bg-slate-50 transition">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Add Modal
function openAddModal() {
    document.getElementById('addModal').classList.remove('hidden');
    document.getElementById('addModal').classList.add('flex');
}

function closeAddModal() {
    document.getElementById('addModal').classList.add('hidden');
    document.getElementById('addModal').classList.remove('flex');
    document.getElementById('add_method_type').value = '';
    toggleAddFields();
}

function toggleAddFields() {
    const methodType = document.getElementById('add_method_type').value;
    const bankFields = document.getElementById('add_bank_fields');
    const gcashFields = document.getElementById('add_gcash_fields');
    
    if (methodType === 'bank') {
        bankFields.classList.remove('hidden');
        gcashFields.classList.add('hidden');
        // Make bank fields required
        bankFields.querySelectorAll('input[name="account_name"], input[name="account_number"]').forEach(input => {
            input.required = true;
        });
        gcashFields.querySelectorAll('input').forEach(input => {
            input.required = false;
        });
    } else if (methodType === 'gcash') {
        gcashFields.classList.remove('hidden');
        bankFields.classList.add('hidden');
        // Make gcash fields required
        gcashFields.querySelectorAll('input[name="gcash_name"], input[name="gcash_number"]').forEach(input => {
            input.required = true;
        });
        bankFields.querySelectorAll('input').forEach(input => {
            input.required = false;
        });
    } else {
        bankFields.classList.add('hidden');
        gcashFields.classList.add('hidden');
    }
}

// Edit Modal
function openEditModal(payment) {
    document.getElementById('edit_id').value = payment.id;
    document.getElementById('edit_method_type').value = payment.method_type;
    document.getElementById('edit_method_name').value = payment.method_name;
    
    const bankFields = document.getElementById('edit_bank_fields');
    const gcashFields = document.getElementById('edit_gcash_fields');
    
    if (payment.method_type === 'bank') {
        document.getElementById('edit_account_name').value = payment.account_name || '';
        document.getElementById('edit_account_number').value = payment.account_number || '';
        document.getElementById('edit_swift_code').value = payment.swift_code || '';
        document.getElementById('edit_branch_name').value = payment.branch_name || '';
        
        bankFields.classList.remove('hidden');
        gcashFields.classList.add('hidden');
        
        bankFields.querySelectorAll('input[name="account_name"], input[name="account_number"]').forEach(input => {
            input.required = true;
        });
        gcashFields.querySelectorAll('input').forEach(input => {
            input.required = false;
        });
    } else if (payment.method_type === 'gcash') {
        document.getElementById('edit_gcash_name').value = payment.gcash_name || '';
        document.getElementById('edit_gcash_number').value = payment.gcash_number || '';
        
        gcashFields.classList.remove('hidden');
        bankFields.classList.add('hidden');
        
        gcashFields.querySelectorAll('input[name="gcash_name"], input[name="gcash_number"]').forEach(input => {
            input.required = true;
        });
        bankFields.querySelectorAll('input').forEach(input => {
            input.required = false;
        });
    }
    
    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}

// Close modals on outside click
document.getElementById('addModal').addEventListener('click', function(e) {
    if (e.target === this) closeAddModal();
});

document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});
</script>

<?php include '../templates/footer_admin.php'; ?>
