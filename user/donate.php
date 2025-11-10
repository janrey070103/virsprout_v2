<?php
// User Donate
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php'; // Secure authentication check - blocks admins

$user_id = $_SESSION['user_id'];
$success = $_SESSION['donate_success'] ?? '';
$error = $_SESSION['donate_error'] ?? '';
unset($_SESSION['donate_success'], $_SESSION['donate_error']);

// Fetch active resource needs
try {
    $stmt = $pdo->prepare(
        "SELECT id, title, category, description, target_qty, current_qty, deadline, status 
         FROM resource_needs 
         WHERE archived = 0 AND status = 'active'
         ORDER BY created_at DESC"
    );
    $stmt->execute();
    $resource_needs = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Resource needs fetch error: " . $e->getMessage());
    $resource_needs = [];
}

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="container mx-auto px-4 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-slate-800 mb-2">
            <i class="fa-solid fa-hand-holding-heart text-accent"></i> Make a Donation
        </h1>
        <p class="text-slate-600">Your generosity makes a difference. Choose how you'd like to contribute.</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-2 animate-fade-in">
            <i class="fa-solid fa-circle-check"></i>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-2 animate-fade-in">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <!-- Tabs Container -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <!-- Tab Headers -->
        <div class="flex flex-wrap border-b border-slate-200 bg-slate-50">
            <button class="tab-btn active flex-1 px-6 py-4 text-center font-semibold transition-all" data-tab="in-kind">
                <i class="fa-solid fa-box text-lg mb-1"></i>
                <p>In-Kind</p>
            </button>
            <button class="tab-btn flex-1 px-6 py-4 text-center font-semibold transition-all" data-tab="resource-needs">
                <i class="fa-solid fa-clipboard-list text-lg mb-1"></i>
                <p>Resource Needs</p>
            </button>
            <button class="tab-btn flex-1 px-6 py-4 text-center font-semibold transition-all" data-tab="financial">
                <i class="fa-solid fa-peso-sign text-lg mb-1"></i>
                <p>Financial</p>
            </button>
            <button class="tab-btn flex-1 px-6 py-4 text-center font-semibold transition-all" data-tab="anonymous">
                <i class="fa-solid fa-user-secret text-lg mb-1"></i>
                <p>Anonymous</p>
            </button>
        </div>

        <!-- Tab Content -->
        <div class="p-8">
            <!-- In-Kind Tab -->
            <div id="in-kind" class="tab-content active">
                <h2 class="text-2xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-box-open text-accent"></i> In-Kind Donation
                </h2>
                <p class="text-slate-600 mb-6">Donate physical items such as food, clothes, or supplies.</p>
                
                <form method="POST" action="modules/donate_action.php" id="inKindForm" class="bg-gradient-to-br from-blue-50 to-white p-6 rounded-lg shadow-md border border-blue-100">
                    <input type="hidden" name="donation_type" value="in-kind">
                    
                    <div class="mb-4">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-cube text-accent"></i> Item Name
                        </label>
                        <input type="text" 
                               name="item_name" 
                               id="item_name"
                               placeholder="e.g., Rice, Canned Goods, T-Shirts, Notebooks" 
                               required
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-tag text-accent"></i> Category
                        </label>
                        <select name="category" 
                                id="category" 
                                required 
                                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                            <option value="">Select Category</option>
                            <option value="Food">🍞 Food & Beverages</option>
                            <option value="Clothes">👕 Clothes & Apparel</option>
                            <option value="Hygiene Kits">🧼 Hygiene Kits</option>
                            <option value="School Supplies">📚 School Supplies</option>
                            <option value="Medicine">💊 Medicine & Medical Supplies</option>
                            <option value="Electronics">💻 Electronics</option>
                            <option value="Furniture">🪑 Furniture</option>
                            <option value="Others">📦 Others</option>
                        </select>
                    </div>
                    
                    <!-- Food Type Field (ONLY for Food & Beverages) -->
                    <div class="mb-4 hidden" id="food_type_container">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-utensils text-accent"></i> Food Type
                        </label>
                        <select name="food_type" 
                                id="food_type"
                                disabled
                                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                            <option value="">Select Food Type</option>
                            <option value="Wet Goods">💧 Wet Goods (Fresh, Perishable)</option>
                            <option value="Dry Goods">📦 Dry Goods (Canned, Packaged)</option>
                        </select>
                        <p class="text-xs text-slate-500 mt-1">
                            <i class="fa-solid fa-info-circle"></i> Select whether items are wet goods (fresh/perishable) or dry goods (canned/packaged)
                        </p>
                    </div>
                    
                    <!-- Custom Category Field (ONLY for Others) -->
                    <div class="mb-4 hidden" id="custom_category_container">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-pen text-accent"></i> Custom Category
                        </label>
                        <input type="text" 
                               name="custom_category" 
                               id="custom_category"
                               disabled
                               placeholder="e.g., Toys, Books, Kitchen Utensils, Office Supplies" 
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                        <p class="text-xs text-slate-500 mt-1">
                            <i class="fa-solid fa-info-circle"></i> Enter the specific category of your item
                        </p>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-hashtag text-accent"></i> Quantity
                            </label>
                            <input type="number" 
                                   name="quantity" 
                                   placeholder="e.g., 50" 
                                   min="1"
                                   required
                                   class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                        </div>
                        
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-balance-scale text-accent"></i> Unit of Measurement
                            </label>
                            <select name="unit_of_measurement" 
                                    required
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                                <option value="">Select Unit</option>
                                <option value="pcs">Pieces (pcs)</option>
                                <option value="kg">Kilograms (kg)</option>
                                <option value="g">Grams (g)</option>
                                <option value="lbs">Pounds (lbs)</option>
                                <option value="L">Liters (L)</option>
                                <option value="mL">Milliliters (mL)</option>
                                <option value="packs">Packs</option>
                                <option value="boxes">Boxes</option>
                                <option value="bags">Bags</option>
                                <option value="sets">Sets</option>
                                <option value="pairs">Pairs</option>
                                <option value="bottles">Bottles</option>
                                <option value="cans">Cans</option>
                                <option value="units">Units</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-calendar-days text-accent"></i> Preferred Date (Optional)
                        </label>
                        <input type="date" 
                               name="preferred_date" 
                               id="preferred_date"
                               min="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
                        <p class="text-xs text-slate-500 mt-1">
                            <i class="fa-solid fa-info-circle"></i> Select your preferred date for drop-off or pick-up (must be today or later)
                        </p>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-align-left text-accent"></i> Additional Description (Optional)
                        </label>
                        <textarea name="description" 
                                  placeholder="Describe the items in detail (brand, condition, expiry date, etc.)" 
                                  rows="3"
                                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition"></textarea>
                    </div>
                    
                    <button type="submit" class="w-full bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md hover:shadow-lg hover:scale-105">
                        <i class="fa-solid fa-heart"></i> Donate Now
                    </button>
                </form>
            </div>

            <!-- Resource Needs Tab -->
            <div id="resource-needs" class="tab-content">
                <h2 class="text-2xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-hands-helping text-success"></i> Current Resource Needs
                </h2>
                <p class="text-slate-600 mb-6">Help us fulfill these specific needs in our community.</p>
                
                <?php if (empty($resource_needs)): ?>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-8 text-center">
                        <i class="fa-solid fa-inbox text-slate-400 text-5xl mb-4"></i>
                        <p class="text-slate-600">No active resource needs at the moment. Check back later!</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php foreach ($resource_needs as $need): ?>
                            <?php 
                                $percentage = $need['target_qty'] > 0 
                                    ? min(100, ($need['current_qty'] / $need['target_qty']) * 100) 
                                    : 0;
                                $remaining = $need['target_qty'] - $need['current_qty'];
                            ?>
                            <div class="bg-gradient-to-br from-green-50 to-white p-6 rounded-lg shadow-md border border-green-100 hover:shadow-lg transition">
                                <h3 class="text-lg font-bold text-slate-800 mb-2">
                                    <i class="fa-solid fa-bullseye text-success"></i> <?php echo htmlspecialchars($need['title']); ?>
                                </h3>
                                
                                <?php if (!empty($need['category'])): ?>
                                    <div class="mb-3">
                                        <?php 
                                        // Category display with icon (matching admin form)
                                        $category_config = [
                                            'Food' => 'fa-utensils',
                                            'Clothes' => 'fa-shirt',
                                            'Hygiene Kits' => 'fa-soap',
                                            'School Supplies' => 'fa-book',
                                            'Medicine' => 'fa-pills',
                                            'Electronics' => 'fa-laptop',
                                            'Furniture' => 'fa-couch',
                                            'Others' => 'fa-box'
                                        ];
                                        $icon = $category_config[$need['category']] ?? 'fa-tag';
                                        ?>
                                        <span class="inline-flex items-center gap-2 text-sm text-slate-600 bg-white px-3 py-1 rounded-full border border-slate-200">
                                            <i class="fa-solid <?php echo $icon; ?> text-success"></i>
                                            <span><?php echo htmlspecialchars($need['category']); ?></span>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <p class="text-slate-600 text-sm mb-4"><?php echo htmlspecialchars($need['description'] ?? 'No description'); ?></p>
                                
                                <!-- Progress Bar -->
                                <div class="mb-4">
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-slate-600">Progress</span>
                                        <span class="font-semibold text-success"><?php echo number_format($percentage, 0); ?>%</span>
                                    </div>
                                    <div class="w-full bg-slate-200 rounded-full h-3 overflow-hidden">
                                        <div class="bg-gradient-to-r from-success to-green-400 h-full transition-all" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1">
                                        <?php echo $need['current_qty']; ?> of <?php echo $need['target_qty']; ?> received
                                    </p>
                                </div>
                                
                                <form method="POST" action="modules/donate_action.php" class="space-y-3">
                                    <input type="hidden" name="donation_type" value="resource-need">
                                    <input type="hidden" name="resource_id" value="<?php echo $need['id']; ?>">
                                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($need['category']); ?>">
                                    <input type="hidden" name="item_name" value="<?php echo htmlspecialchars($need['title']); ?>">
                                    
                                    <!-- Quantity Input -->
                                    <div>
                                        <label class="block text-slate-700 font-semibold mb-2 text-sm">
                                            <i class="fa-solid fa-hashtag text-success"></i> Amount/Quantity
                                        </label>
                                        <input type="number" 
                                               name="quantity" 
                                               placeholder="How much will you donate?" 
                                               min="1"
                                               max="<?php echo max(1, $remaining); ?>"
                                               required
                                               class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success text-sm">
                                        <p class="text-xs text-slate-500 mt-1">
                                            <i class="fa-solid fa-info-circle"></i> Maximum: <?php echo $remaining; ?> available
                                        </p>
                                    </div>
                                    
                                    <!-- Preferred Date -->
                                    <div>
                                        <label class="block text-slate-700 font-semibold mb-2 text-sm">
                                            <i class="fa-solid fa-calendar-days text-success"></i> Preferred Date
                                        </label>
                                        <input type="date" 
                                               name="preferred_date" 
                                               min="<?php echo date('Y-m-d'); ?>"
                                               max="<?php echo $need['deadline']; ?>"
                                               required
                                               class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success text-sm">
                                        <p class="text-xs text-slate-500 mt-1">
                                            <i class="fa-solid fa-info-circle"></i> Must be before deadline: <?php echo date('M d, Y', strtotime($need['deadline'])); ?>
                                        </p>
                                    </div>
                                    
                                    <!-- Request Type Selection -->
                                    <div>
                                        <label class="block text-slate-700 font-semibold mb-2 text-sm">
                                            <i class="fa-solid fa-truck text-success"></i> Delivery Method
                                        </label>
                                        <select name="request_type" 
                                                id="request_type_<?php echo $need['id']; ?>" 
                                                class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success text-sm"
                                                required>
                                            <option value="drop-off">Drop-off (I'll bring to center)</option>
                                            <option value="pick-up">Pick-up (Collect from my location)</option>
                                        </select>
                                    </div>
                                    
                                    <!-- Pick-up Address Field (Initially Hidden) -->
                                    <div id="pickup_field_<?php echo $need['id']; ?>" class="hidden">
                                        <label class="block text-slate-700 font-semibold mb-2 text-sm">
                                            <i class="fa-solid fa-location-dot text-orange-600"></i> Pick-up Address
                                        </label>
                                        <textarea name="pickup_address" 
                                                  id="pickup_address_<?php echo $need['id']; ?>"
                                                  placeholder="Enter your complete address for collection..." 
                                                  rows="2"
                                                  class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success text-sm"></textarea>
                                        <p class="text-xs text-slate-500 mt-1">
                                            <i class="fa-solid fa-info-circle"></i> Our team will collect from this address
                                        </p>
                                    </div>
                                    
                                    <!-- Submit Button -->
                                    <div>
                                        <button type="submit" class="w-full bg-success text-white px-4 py-2 rounded-lg hover:bg-green-700 transition font-semibold">
                                            <i class="fa-solid fa-check"></i> Donate Now
                                        </button>
                                    </div>
                                </form>
                                
                                <script>
                                (function() {
                                    const select_<?php echo $need['id']; ?> = document.getElementById('request_type_<?php echo $need['id']; ?>');
                                    const field_<?php echo $need['id']; ?> = document.getElementById('pickup_field_<?php echo $need['id']; ?>');
                                    const input_<?php echo $need['id']; ?> = document.getElementById('pickup_address_<?php echo $need['id']; ?>');
                                    
                                    select_<?php echo $need['id']; ?>.addEventListener('change', function() {
                                        if (this.value === 'pick-up') {
                                            field_<?php echo $need['id']; ?>.classList.remove('hidden');
                                            input_<?php echo $need['id']; ?>.required = true;
                                        } else {
                                            field_<?php echo $need['id']; ?>.classList.add('hidden');
                                            input_<?php echo $need['id']; ?>.required = false;
                                            input_<?php echo $need['id']; ?>.value = '';
                                        }
                                    });
                                })();
                                </script>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Financial Tab -->
            <div id="financial" class="tab-content">
                <h2 class="text-2xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-money-bill-wave text-success"></i> Financial Donation
                </h2>
                <p class="text-slate-600 mb-6">Make a monetary contribution to support our programs.</p>
                
                <form method="POST" action="modules/donate_action.php" enctype="multipart/form-data" id="financialForm" class="bg-gradient-to-br from-green-50 to-white p-6 rounded-lg shadow-md border border-green-100">
                    <input type="hidden" name="donation_type" value="financial">
                    <input type="hidden" name="mode_of_payment" value="UnionBank">
                    
                    <!-- UnionBank Payment Details -->
                    <div class="mb-6">
                        <div class="bg-gradient-to-br from-orange-50 to-orange-100 border-2 border-orange-300 rounded-lg p-5 shadow-sm">
                            <h4 class="font-bold text-orange-900 mb-3 flex items-center gap-2">
                                <i class="fa-solid fa-building-columns text-2xl"></i> UnionBank Payment Details
                            </h4>
                            <div class="bg-white rounded-lg p-4 mb-3">
                                <p class="text-sm text-slate-700 mb-2">
                                    <strong class="text-orange-800">Account Name:</strong> Virlanie FAITH, Inc.
                                </p>
                                <p class="text-sm text-slate-700 mb-2">
                                    <strong class="text-orange-800">Account Number:</strong> 000210033290
                                </p>
                                <p class="text-sm text-slate-700 mb-2">
                                    <strong class="text-orange-800">Branch:</strong> Mandalagan Branch
                                </p>
                                <p class="text-sm text-slate-700">
                                    <strong class="text-orange-800">Swift Code:</strong> UBPHPHMM
                                </p>
                            </div>
                            <p class="text-xs text-orange-700 flex items-start gap-2">
                                <i class="fa-solid fa-info-circle mt-0.5"></i>
                                <span>Please transfer to the account above, then fill out the form below with your donation details and proof of payment.</span>
                            </p>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-peso-sign text-success"></i> Amount Donated (PHP)
                        </label>
                        <input type="number" 
                               name="amount" 
                               placeholder="Enter amount you transferred" 
                               min="1"
                               step="0.01"
                               required
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success focus:border-transparent transition">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-hashtag text-success"></i> Transaction/Reference Number
                        </label>
                        <input type="text" 
                               name="transaction_id" 
                               placeholder="Enter transaction or reference number" 
                               required
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success focus:border-transparent transition">
                        <p class="text-xs text-slate-500 mt-1">
                            <i class="fa-solid fa-info-circle"></i> This can be found on your transaction receipt or confirmation
                        </p>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-image text-success"></i> Proof of Payment
                        </label>
                        <input type="file" 
                               name="proof_image" 
                               accept="image/jpeg,image/jpg,image/png,image/webp" 
                               required
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-success focus:border-transparent transition file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-success hover:file:bg-green-100">
                        <p class="text-xs text-slate-500 mt-2">
                            <i class="fa-solid fa-info-circle"></i> Upload a screenshot of your payment confirmation (JPEG, JPG, PNG, or WebP format, max 5MB)
                        </p>
                    </div>
                    
                    <button type="submit" class="w-full bg-success text-white px-6 py-3 rounded-lg hover:bg-green-700 transition font-semibold shadow-md hover:shadow-lg hover:scale-105">
                        <i class="fa-solid fa-paper-plane"></i> Submit Donation
                    </button>
                </form>
            </div>

            <!-- Anonymous Tab -->
            <div id="anonymous" class="tab-content">
                <h2 class="text-2xl font-bold text-slate-800 mb-4">
                    <i class="fa-solid fa-mask text-slate-600"></i> Anonymous Donation
                </h2>
                <p class="text-slate-600 mb-6">Make a donation without revealing your identity.</p>
                
                <form method="POST" action="modules/donate_action.php" enctype="multipart/form-data" id="anonymousForm" class="bg-gradient-to-br from-slate-50 to-white p-6 rounded-lg shadow-md border border-slate-200">
                    <input type="hidden" name="donation_type" value="in-kind">
                    <input type="hidden" name="anonymous" value="1">
                    
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <p class="text-sm text-yellow-800 flex items-start gap-2">
                            <i class="fa-solid fa-shield-halved mt-1"></i>
                            <span>Your identity will remain private. Only admins can see anonymous donor information for verification purposes.</span>
                        </p>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-cube text-slate-600"></i> Item Name
                        </label>
                        <input type="text" 
                               name="item_name" 
                               id="anon_item_name"
                               placeholder="e.g., Rice, Canned Goods, T-Shirts, Notebooks" 
                               required
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent transition">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-tag text-slate-600"></i> Category
                        </label>
                        <select name="category" 
                                id="anon_category" 
                                required 
                                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent transition">
                            <option value="">Select Category</option>
                            <option value="Food">🍞 Food & Beverages</option>
                            <option value="Clothes">👕 Clothes & Apparel</option>
                            <option value="Hygiene Kits">🧼 Hygiene Kits</option>
                            <option value="School Supplies">📚 School Supplies</option>
                            <option value="Medicine">💊 Medicine & Medical Supplies</option>
                            <option value="Electronics">💻 Electronics</option>
                            <option value="Furniture">🪑 Furniture</option>
                            <option value="Others">📦 Others</option>
                        </select>
                    </div>
                    
                    <!-- Food Type Field (ONLY for Food & Beverages) -->
                    <div class="mb-4 hidden" id="anon_food_type_container">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-utensils text-slate-600"></i> Food Type
                        </label>
                        <select name="food_type" 
                                id="anon_food_type"
                                disabled
                                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent transition">
                            <option value="">Select Food Type</option>
                            <option value="Wet Goods">💧 Wet Goods (Fresh, Perishable)</option>
                            <option value="Dry Goods">📦 Dry Goods (Canned, Packaged)</option>
                        </select>
                        <p class="text-xs text-slate-500 mt-1">
                            <i class="fa-solid fa-info-circle"></i> Select whether items are wet goods (fresh/perishable) or dry goods (canned/packaged)
                        </p>
                    </div>
                    
                    <!-- Custom Category Field (ONLY for Others) -->
                    <div class="mb-4 hidden" id="anon_custom_category_container">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-pen text-slate-600"></i> Custom Category
                        </label>
                        <input type="text" 
                               name="custom_category" 
                               id="anon_custom_category"
                               disabled
                               placeholder="e.g., Toys, Books, Kitchen Utensils, Office Supplies" 
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent transition">
                        <p class="text-xs text-slate-500 mt-1">
                            <i class="fa-solid fa-info-circle"></i> Enter the specific category of your item
                        </p>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-hashtag text-slate-600"></i> Quantity
                            </label>
                            <input type="number" 
                                   name="quantity" 
                                   placeholder="e.g., 50" 
                                   min="1"
                                   required
                                   class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent transition">
                        </div>
                        
                        <div>
                            <label class="block text-slate-700 font-semibold mb-2">
                                <i class="fa-solid fa-balance-scale text-slate-600"></i> Unit of Measurement
                            </label>
                            <select name="unit_of_measurement" 
                                    required
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent transition">
                                <option value="">Select Unit</option>
                                <option value="pcs">Pieces (pcs)</option>
                                <option value="kg">Kilograms (kg)</option>
                                <option value="g">Grams (g)</option>
                                <option value="lbs">Pounds (lbs)</option>
                                <option value="L">Liters (L)</option>
                                <option value="mL">Milliliters (mL)</option>
                                <option value="packs">Packs</option>
                                <option value="boxes">Boxes</option>
                                <option value="bags">Bags</option>
                                <option value="sets">Sets</option>
                                <option value="pairs">Pairs</option>
                                <option value="bottles">Bottles</option>
                                <option value="cans">Cans</option>
                                <option value="units">Units</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-calendar-days text-slate-600"></i> Preferred Date (Optional)
                        </label>
                        <input type="date" 
                               name="preferred_date" 
                               id="anon_preferred_date"
                               min="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent transition">
                        <p class="text-xs text-slate-500 mt-1">
                            <i class="fa-solid fa-info-circle"></i> Select your preferred date for drop-off or pick-up (must be today or later)
                        </p>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-slate-700 font-semibold mb-2">
                            <i class="fa-solid fa-align-left text-slate-600"></i> Additional Description (Optional)
                        </label>
                        <textarea name="description" 
                                  placeholder="Describe the items in detail (brand, condition, expiry date, etc.)" 
                                  rows="3"
                                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent transition"></textarea>
                    </div>
                    
                    <button type="submit" class="w-full bg-slate-700 text-white px-6 py-3 rounded-lg hover:bg-slate-800 transition font-semibold shadow-md hover:shadow-lg hover:scale-105">
                        <i class="fa-solid fa-user-secret"></i> Submit Anonymous Donation
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
/* Tab Styles */
.tab-btn {
    color: #64748b;
    border-bottom: 3px solid transparent;
    cursor: pointer;
}

.tab-btn:hover {
    color: #3B82F6;
    background-color: #EFF6FF;
}

.tab-btn.active {
    color: #3B82F6;
    background-color: white;
    border-bottom-color: #3B82F6;
}

.tab-content {
    display: none;
    animation: fadeIn 0.3s ease-in;
}

.tab-content.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<script>
// Tab switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const tabName = this.dataset.tab;
        
        // Remove active class from all buttons and contents
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        // Add active class to clicked button and corresponding content
        this.classList.add('active');
        document.getElementById(tabName).classList.add('active');
    });
});

// In-Kind Form: Category-based field toggling
const categorySelect = document.getElementById('category');
const foodTypeContainer = document.getElementById('food_type_container');
const customCategoryContainer = document.getElementById('custom_category_container');
const foodTypeInput = document.getElementById('food_type');
const customCategoryInput = document.getElementById('custom_category');
const inKindForm = document.getElementById('inKindForm');

if (categorySelect) {
    categorySelect.addEventListener('change', function() {
        const selectedCategory = this.value;
        
        // Hide both containers by default
        foodTypeContainer.classList.add('hidden');
        customCategoryContainer.classList.add('hidden');
        
        // Disable and clear both fields
        foodTypeInput.disabled = true;
        customCategoryInput.disabled = true;
        foodTypeInput.removeAttribute('required');
        customCategoryInput.removeAttribute('required');
        foodTypeInput.value = '';
        customCategoryInput.value = '';
        
        // Show appropriate field based on category
        if (selectedCategory === 'Food') {
            // ONLY for Food & Beverages - show Food Type field
            foodTypeContainer.classList.remove('hidden');
            foodTypeInput.disabled = false;
            foodTypeInput.setAttribute('required', 'required');
        } else if (selectedCategory === 'Others') {
            // ONLY for Others - show Custom Category field
            customCategoryContainer.classList.remove('hidden');
            customCategoryInput.disabled = false;
            customCategoryInput.setAttribute('required', 'required');
        }
        // All other categories (Clothes, Hygiene Kits, School Supplies, Medicine, Electronics, Furniture) = NO sub-category field
    });
    
    // Handle form submission
    if (inKindForm) {
        inKindForm.addEventListener('submit', function(e) {
            const selectedCategory = categorySelect.value;
            
            // Validate Food Type for Food category
            if (selectedCategory === 'Food') {
                if (!foodTypeInput.value || foodTypeInput.value.trim() === '') {
                    e.preventDefault();
                    alert('Please specify the Food Type');
                    return false;
                }
            }
            
            // Validate Custom Category for Others
            if (selectedCategory === 'Others') {
                if (!customCategoryInput.value || customCategoryInput.value.trim() === '') {
                    e.preventDefault();
                    alert('Please enter a Custom Category');
                    return false;
                }
            }
        });
    }
}

// Anonymous Form: Category-based field toggling
const anonCategorySelect = document.getElementById('anon_category');
const anonFoodTypeContainer = document.getElementById('anon_food_type_container');
const anonCustomCategoryContainer = document.getElementById('anon_custom_category_container');
const anonFoodTypeInput = document.getElementById('anon_food_type');
const anonCustomCategoryInput = document.getElementById('anon_custom_category');
const anonymousForm = document.getElementById('anonymousForm');

if (anonCategorySelect) {
    anonCategorySelect.addEventListener('change', function() {
        const selectedCategory = this.value;
        
        // Hide both containers by default
        anonFoodTypeContainer.classList.add('hidden');
        anonCustomCategoryContainer.classList.add('hidden');
        
        // Disable and clear both fields
        anonFoodTypeInput.disabled = true;
        anonCustomCategoryInput.disabled = true;
        anonFoodTypeInput.removeAttribute('required');
        anonCustomCategoryInput.removeAttribute('required');
        anonFoodTypeInput.value = '';
        anonCustomCategoryInput.value = '';
        
        // Show appropriate field based on category
        if (selectedCategory === 'Food') {
            // ONLY for Food & Beverages - show Food Type field
            anonFoodTypeContainer.classList.remove('hidden');
            anonFoodTypeInput.disabled = false;
            anonFoodTypeInput.setAttribute('required', 'required');
        } else if (selectedCategory === 'Others') {
            // ONLY for Others - show Custom Category field
            anonCustomCategoryContainer.classList.remove('hidden');
            anonCustomCategoryInput.disabled = false;
            anonCustomCategoryInput.setAttribute('required', 'required');
        }
    });
    
    // Handle form submission
    if (anonymousForm) {
        anonymousForm.addEventListener('submit', function(e) {
            const selectedCategory = anonCategorySelect.value;
            
            // Validate Food Type for Food category
            if (selectedCategory === 'Food') {
                if (!anonFoodTypeInput.value || anonFoodTypeInput.value.trim() === '') {
                    e.preventDefault();
                    alert('Please specify the Food Type');
                    return false;
                }
            }
            
            // Validate Custom Category for Others
            if (selectedCategory === 'Others') {
                if (!anonCustomCategoryInput.value || anonCustomCategoryInput.value.trim() === '') {
                    e.preventDefault();
                    alert('Please enter a Custom Category');
                    return false;
                }
            }
        });
    }
}

</script>

<?php include '../templates/footer_user.php'; ?>
