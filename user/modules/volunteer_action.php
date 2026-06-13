<?php
// Volunteer Action Handler
require_once '../../includes/config.php';
require_once '../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON response header
header('Content-Type: application/json');

// Validate session
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to continue.'
    ]);
    exit();
}

// Get user ID from session
$user_id = $_SESSION['user_id'];

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit();
}

// Handle cancel action
if (isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $volunteer_id = intval($_POST['volunteer_id'] ?? 0);
    
    if ($volunteer_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid volunteer ID.'
        ]);
        exit();
    }
    
    try {
        // Verify ownership and get event details before deleting
        $stmt = $pdo->prepare(
            "SELECT v.id, v.user_id, e.title as event_title 
             FROM volunteers v 
             INNER JOIN events e ON v.event_id = e.id 
             WHERE v.id = ? AND v.user_id = ?"
        );
        $stmt->execute([$volunteer_id, $user_id]);
        $volunteer = $stmt->fetch();
        
        if (!$volunteer) {
            echo json_encode([
                'success' => false,
                'message' => 'Volunteer registration not found or you do not have permission to cancel it.'
            ]);
            exit();
        }
        
        // Delete the volunteer record
        $stmt = $pdo->prepare("DELETE FROM volunteers WHERE id = ? AND user_id = ?");
        $stmt->execute([$volunteer_id, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            error_log("Volunteer registration cancelled successfully. Volunteer ID: {$volunteer_id}, User ID: {$user_id}");
            
            echo json_encode([
                'success' => true,
                'message' => 'Your volunteer registration for "' . $volunteer['event_title'] . '" has been cancelled successfully.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Could not cancel registration. Please try again.'
            ]);
        }
    } catch (PDOException $e) {
        error_log("Cancel volunteer error: " . $e->getMessage() . " | User ID: {$user_id} | Volunteer ID: {$volunteer_id}");
        echo json_encode([
            'success' => false,
            'message' => 'A database error occurred while cancelling. Please try again later.'
        ]);
    }
    exit();
}

// Get event registration data
$event_id = intval($_POST['event_id'] ?? 0);
$volunteer_type = $_POST['volunteer_type'] ?? 'individual';
$organization_name = isset($_POST['organization_name']) ? trim($_POST['organization_name']) : null;
$num_members = isset($_POST['num_members']) ? intval($_POST['num_members']) : null;
$organization_type = isset($_POST['organization_type']) ? trim($_POST['organization_type']) : null;

// Individual volunteer fields (age and classification)
$individual_age = isset($_POST['individual_age']) ? intval($_POST['individual_age']) : null;
$classification = isset($_POST['classification']) ? trim($_POST['classification']) : null;

// Validate event ID
if ($event_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid event ID.'
    ]);
    exit();
}

// Validate individual volunteer fields
if ($volunteer_type === 'individual') {
    if (empty($individual_age) || $individual_age < 1 || $individual_age > 120) {
        echo json_encode([
            'success' => false,
            'message' => 'Please enter a valid age (1-120).'
        ]);
        exit();
    }
    
    if (empty($classification)) {
        echo json_encode([
            'success' => false,
            'message' => 'Please enter your profession/classification.'
        ]);
        exit();
    }
    
    // Clear organization fields for individual
    $organization_name = null;
    $num_members = null;
    $organization_type = null;
} else {
    // Clear individual fields for organization
    $individual_age = null;
    $classification = null;
}

try {
    $pdo->beginTransaction();
    
    // Check if event exists and is active
    $stmt = $pdo->prepare("SELECT id, title, status, capacity FROM events WHERE id = ?");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch();
    
    if (!$event) {
        throw new Exception('Event not found.');
    }
    
    // Allow volunteers for upcoming and ongoing events only
    if (!in_array($event['status'], ['upcoming', 'ongoing'])) {
        throw new Exception('This event is no longer accepting volunteers.');
    }
    
    // Check for duplicate registration
    $stmt = $pdo->prepare(
        "SELECT id, status FROM volunteers WHERE user_id = ? AND event_id = ?"
    );
    $stmt->execute([$user_id, $event_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $status_msg = $existing['status'] === 'approved' 
            ? 'You have already joined this event.' 
            : 'Your registration for this event is pending approval.';
        
        throw new Exception($status_msg);
    }
    
    // Validate organization fields if applicable
    if ($volunteer_type === 'organization') {
        if (empty($organization_name) || $num_members <= 0 || empty($organization_type)) {
            throw new Exception('Please fill in all organization details.');
        }
    }
    
    // Check event capacity (if capacity is set)
    if ($event['capacity'] > 0) {
        // Calculate current approved volunteer count
        $stmt = $pdo->prepare(
            "SELECT SUM(
                CASE 
                    WHEN volunteer_type = 'organization' THEN COALESCE(num_members, 1)
                    ELSE 1
                END
            ) as approved_count 
            FROM volunteers 
            WHERE event_id = ? AND status = 'approved'"
        );
        $stmt->execute([$event_id]);
        $result = $stmt->fetch();
        $approved_count = intval($result['approved_count'] ?? 0);
        $remaining_slots = $event['capacity'] - $approved_count;
        
        // Determine slots needed for this registration
        $slots_needed = ($volunteer_type === 'organization') ? $num_members : 1;
        
        // Check if enough slots are available
        if ($remaining_slots <= 0) {
            throw new Exception('This event is already full. No slots remaining.');
        }
        
        if ($slots_needed > $remaining_slots) {
            throw new Exception("Only {$remaining_slots} slot(s) remaining. You requested {$slots_needed} slot(s). Please reduce the number of members.");
        }
    }
    
    // Insert volunteer record
    $stmt = $pdo->prepare(
        "INSERT INTO volunteers (user_id, event_id, volunteer_type, organization_name, num_members, organization_type, individual_age, classification, status, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())"
    );
    $stmt->execute([
        $user_id, 
        $event_id, 
        $volunteer_type, 
        $organization_name, 
        $num_members, 
        $organization_type,
        $individual_age,
        $classification
    ]);
    
    // Get the volunteer ID immediately
    $volunteer_id = $pdo->lastInsertId();
    
    // Get user name for notification
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Create notification for user
    $notification_message = "Your volunteer registration for \"{$event['title']}\" has been submitted and is pending approval.";
    $stmt = $pdo->prepare(
        "INSERT INTO notifications (user_id, message, type, is_read, created_at) 
         VALUES (?, ?, 'info', 0, NOW())"
    );
    $stmt->execute([$user_id, $notification_message]);
    
    // Notify admins about new volunteer application
    require_once '../../includes/admin_notifications.php';
    $volunteer_type_text = $volunteer_type === 'organization' ? "Organization: {$organization_name}" : "Individual";
    $notif_result = notifyAdmins(
        $pdo,
        "New volunteer application from {$user['name']} ({$volunteer_type_text}) for event: {$event['title']}",
        'volunteer',
        $volunteer_id
    );
    
    // Log notification result for debugging
    error_log("Volunteer notification sent: " . ($notif_result ? 'SUCCESS' : 'FAILED'));
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Successfully registered! Your volunteer application is pending approval.'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Volunteer registration error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while processing your request.'
    ]);
}
?>
