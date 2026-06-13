<?php
// Donate Action Handler
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';
require_once '../../includes/admin_notifications.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../donate.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$donation_type = sanitizeInput($_POST['donation_type'] ?? '');
$anonymous = isset($_POST['anonymous']) ? 1 : 0;

try {
    $pdo->beginTransaction();
    
    switch ($donation_type) {
        case 'in-kind':
            handleInKindDonation($pdo, $user_id, $anonymous);
            break;
            
        case 'resource-need':
            handleResourceNeedDonation($pdo, $user_id);
            break;
            
        case 'financial':
            handleFinancialDonation($pdo, $user_id, $anonymous);
            break;
            
        case 'anonymous':
            handleAnonymousDonation($pdo, $user_id);
            break;
            
        default:
            throw new Exception('Invalid donation type.');
    }
    
    $pdo->commit();
    $_SESSION['donate_success'] = 'Thank you for your generous donation! Your contribution will be reviewed shortly.';
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Donation error: " . $e->getMessage());
    $_SESSION['donate_error'] = $e->getMessage();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Donation error: " . $e->getMessage());
    $_SESSION['donate_error'] = 'An error occurred while processing your donation.';
}

header('Location: ../donate.php');
exit();

// Handle In-Kind Donation
function handleInKindDonation($pdo, $user_id, $anonymous = 0) {
    $item_name = sanitizeInput($_POST['item_name'] ?? '');
    $category = sanitizeInput($_POST['category'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $unit_of_measurement = sanitizeInput($_POST['unit_of_measurement'] ?? '');
    $preferred_date = sanitizeInput($_POST['preferred_date'] ?? '');
    $request_type = sanitizeInput($_POST['request_type'] ?? 'drop-off');
    $pickup_address = $request_type === 'pick-up' ? sanitizeInput($_POST['pickup_address'] ?? '') : null;
    
    // Handle sub_category based on category
    $sub_category = null;
    if ($category === 'Food') {
        // For Food & Beverages, get food_type
        $sub_category = sanitizeInput($_POST['food_type'] ?? '');
    } elseif ($category === 'Others') {
        // For Others, get custom_category
        $sub_category = sanitizeInput($_POST['custom_category'] ?? '');
    }
    
    // Validate required fields
    if (empty($item_name) || empty($category) || $quantity <= 0 || empty($unit_of_measurement)) {
        $missing = [];
        if (empty($item_name)) $missing[] = 'Item Name';
        if (empty($category)) $missing[] = 'Category';
        if ($quantity <= 0) $missing[] = 'Quantity (must be greater than 0)';
        if (empty($unit_of_measurement)) $missing[] = 'Unit of Measurement';
        
        throw new Exception('Please fill in all required fields: ' . implode(', ', $missing));
    }
    
    // Validate pickup address if request_type is pick-up
    if ($request_type === 'pick-up' && empty($pickup_address)) {
        throw new Exception('Pick-up address is required for pick-up requests.');
    }
    
    // Validate sub_category for Food and Others only
    if ($category === 'Food' && empty($sub_category)) {
        throw new Exception('Please specify the Food Type.');
    }
    if ($category === 'Others' && empty($sub_category)) {
        throw new Exception('Please enter a Custom Category.');
    }
    
    // Categories that require expiry date
    $perishableCategories = ['Food', 'Hygiene Kits', 'Medicine'];
    
    // Handle expiry date for perishable categories
    $expiry_date = sanitizeInput($_POST['expiry_date'] ?? '');
    $expiry_date_value = null;
    
    if (in_array($category, $perishableCategories)) {
        if (empty($expiry_date)) {
            throw new Exception('Expiry date is required for ' . $category . ' donations.');
        }
        
        $expiry_obj = DateTime::createFromFormat('Y-m-d', $expiry_date);
        if (!$expiry_obj || $expiry_obj->format('Y-m-d') !== $expiry_date) {
            throw new Exception('Invalid expiry date format.');
        }
        
        // Expiry date should be in the future (at least today)
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        if ($expiry_obj < $today) {
            throw new Exception('Expiry date must be today or a future date. Expired items cannot be donated.');
        }
        
        $expiry_date_value = $expiry_date;
    }
    
    // Validate preferred_date if provided
    $preferred_date_value = null;
    if (!empty($preferred_date)) {
        $date_obj = DateTime::createFromFormat('Y-m-d', $preferred_date);
        if (!$date_obj || $date_obj->format('Y-m-d') !== $preferred_date) {
            throw new Exception('Invalid preferred date format.');
        }
        
        // Check if date is today or in the future
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        if ($date_obj < $today) {
            throw new Exception('Preferred date must be today or a future date.');
        }
        
        $preferred_date_value = $preferred_date;
    }
    
    // Insert into donations table
    $stmt = $pdo->prepare(
        "INSERT INTO donations 
        (user_id, donation_type, category, item_name, sub_category, description, quantity, unit_of_measurement, preferred_date, expiry_date, request_type, pickup_address, status, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
    );
    
    $stmt->execute([
        $anonymous ? null : $user_id,
        'in-kind',
        $category,
        $item_name,
        $sub_category,
        $description,
        $quantity,
        $unit_of_measurement,
        $preferred_date_value,
        $expiry_date_value,
        $request_type,
        $pickup_address,
        'pending'
    ]);
    
    $donation_id = $pdo->lastInsertId();
    
    // Notify admins about new donation
    $user_name = $anonymous ? 'Anonymous' : $_SESSION['user_name'] ?? 'A user';
    $delivery_info = $request_type === 'pick-up' ? ' - Pick-up requested' : ' - Drop-off';
    notifyAdmins(
        $pdo,
        "New in-kind donation: {$item_name} ({$quantity} {$unit_of_measurement}) from {$user_name}{$delivery_info}",
        'donation',
        $donation_id
    );
}

// Handle Resource Need Donation
function handleResourceNeedDonation($pdo, $user_id) {
    $resource_id = intval($_POST['resource_id'] ?? 0);
    $item_name = sanitizeInput($_POST['item_name'] ?? '');
    $category = sanitizeInput($_POST['category'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $preferred_date = sanitizeInput($_POST['preferred_date'] ?? '');
    $request_type = sanitizeInput($_POST['request_type'] ?? 'drop-off');
    $pickup_address = $request_type === 'pick-up' ? sanitizeInput($_POST['pickup_address'] ?? '') : null;
    
    if ($resource_id <= 0 || $quantity <= 0) {
        throw new Exception('Invalid resource or quantity. Quantity must be greater than 0.');
    }
    
    // Validate pickup address if request_type is pick-up
    if ($request_type === 'pick-up' && empty($pickup_address)) {
        throw new Exception('Pick-up address is required for pick-up requests.');
    }
    
    // Check if resource exists and get deadline
    $stmt = $pdo->prepare("SELECT title, category, target_qty, current_qty, deadline FROM resource_needs WHERE id = ? AND archived = 0 FOR UPDATE");
    $stmt->execute([$resource_id]);
    $resource = $stmt->fetch();
    
    if (!$resource) {
        throw new Exception('Resource not found.');
    }
    
    // Validate preferred date
    if (!empty($preferred_date)) {
        $today = date('Y-m-d');
        $deadline = $resource['deadline'];
        
        if ($preferred_date < $today) {
            throw new Exception('Preferred date cannot be in the past.');
        }
        
        if ($preferred_date > $deadline) {
            throw new Exception('Preferred date cannot be after the resource deadline (' . date('M d, Y', strtotime($deadline)) . ').');
        }
    }
    
    $remaining = $resource['target_qty'] - $resource['current_qty'];
    if ($quantity > $remaining) {
        throw new Exception("Only $remaining items needed for this resource.");
    }
    
    // Update resource_needs
    $stmt = $pdo->prepare(
        "UPDATE resource_needs SET current_qty = current_qty + ? WHERE id = ?"
    );
    $stmt->execute([$quantity, $resource_id]);
    
    // Use resource title as item_name if not provided
    if (empty($item_name)) {
        $item_name = $resource['title'];
    }
    
    // Use resource category if not provided
    if (empty($category)) {
        $category = $resource['category'];
    }
    
    // Build description
    $donation_description = "Resource need donation for: {$resource['title']} (Resource ID: {$resource_id})";
    if ($request_type === 'pick-up') {
        $donation_description .= " - Pick-up requested";
    }
    
    // Insert donation record with preferred_date
    $stmt = $pdo->prepare(
        "INSERT INTO donations (user_id, donation_type, item_name, category, description, quantity, preferred_date, status, request_type, pickup_address, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
    );
    
    $stmt->execute([
        $user_id,
        'resource',
        $item_name,
        $category,
        $donation_description,
        $quantity,
        !empty($preferred_date) ? $preferred_date : null,
        'pending',
        $request_type,
        $pickup_address
    ]);
    
    $donation_id = $pdo->lastInsertId();
    
    // Notify admins about new resource need donation
    $user_name = $_SESSION['user_name'] ?? 'A user';
    notifyAdmins(
        $pdo,
        "New resource need donation: {$item_name} ({$quantity} units) for '{$resource['title']}' from {$user_name}",
        'donation',
        $donation_id
    );
}

// Handle Financial Donation
function handleFinancialDonation($pdo, $user_id, $anonymous = 0) {
    $amount = floatval($_POST['amount'] ?? 0);
    $mode_of_payment = sanitizeInput($_POST['mode_of_payment'] ?? '');
    $payment_method_id = intval($_POST['payment_method_id'] ?? 0);
    $transaction_id = sanitizeInput($_POST['transaction_id'] ?? '');
    
    if ($amount <= 0 || empty($transaction_id) || empty($mode_of_payment) || $payment_method_id <= 0) {
        throw new Exception('Please fill in all required fields including payment method.');
    }
    
    // Handle proof of payment file upload
    $proof_path = null;
    if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['proof_image'];
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Validate file type
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Invalid file type. Only JPEG, JPG, PNG, and WebP images are allowed.');
        }
        
        // Validate file size
        if ($file['size'] > $max_size) {
            throw new Exception('File size exceeds 5MB limit.');
        }
        
        // Create upload directory if it doesn't exist
        $upload_dir = dirname(__DIR__, 2) . '/uploads/proofs/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Generate unique filename
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = 'proof_' . uniqid() . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
            throw new Exception('Failed to upload proof of payment.');
        }
        
        $proof_path = $new_filename;
    } elseif (!$anonymous) {
        // Proof is required for non-anonymous donations
        throw new Exception('Proof of payment is required.');
    }
    
    // Insert donation
    $stmt = $pdo->prepare(
        "INSERT INTO donations (user_id, donation_type, category, description, amount, mode_of_payment, payment_method_id, transaction_ref, proof_path, status, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
    );
    
    $donation_description = "Financial donation via {$mode_of_payment}. Transaction Ref: {$transaction_id}";
    if ($anonymous) {
        $donation_description .= " (Anonymous)";
    }
    
    $stmt->execute([
        $anonymous ? null : $user_id,
        'financial',
        'Financial',
        $donation_description,
        $amount,
        $mode_of_payment,
        $payment_method_id,
        $transaction_id,
        $proof_path,
        'pending'
    ]);
    
    $donation_id = $pdo->lastInsertId();
    
    // Notify admins about new financial donation
    $user_name = $anonymous ? 'Anonymous' : ($_SESSION['user_name'] ?? 'A user');
    notifyAdmins(
        $pdo,
        "New financial donation: ₱" . number_format($amount, 2) . " from {$user_name} via {$mode_of_payment}",
        'donation',
        $donation_id
    );
}

// Handle Anonymous Donation
function handleAnonymousDonation($pdo, $user_id) {
    $anonymous_type = sanitizeInput($_POST['anonymous_type'] ?? '');
    
    if ($anonymous_type === 'in-kind') {
        handleInKindDonation($pdo, $user_id, 1);
    } elseif ($anonymous_type === 'financial') {
        handleFinancialDonation($pdo, $user_id, 1);
    } else {
        throw new Exception('Invalid anonymous donation type.');
    }
}
?>
