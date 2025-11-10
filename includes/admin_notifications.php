<?php
// Admin Notification Helper Functions

/**
 * Create admin notification for all active admins
 */
function notifyAdmins($pdo, $message, $type, $reference_id = null) {
    try {
        // Get all active admin IDs
        $stmt = $pdo->query("SELECT id FROM admin_users WHERE archived = 0");
        $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Log admin count
        error_log("Notifying " . count($admins) . " admin(s) - Type: $type, Message: $message");
        
        // Insert notification for each admin
        $stmt = $pdo->prepare(
            "INSERT INTO admin_notifications (admin_id, message, type, reference_id, created_at) 
             VALUES (?, ?, ?, ?, NOW())"
        );
        
        $success_count = 0;
        foreach ($admins as $admin_id) {
            if ($stmt->execute([$admin_id, $message, $type, $reference_id])) {
                $success_count++;
            }
        }
        
        error_log("Admin notifications created: $success_count/" . count($admins));
        
        return true;
    } catch (PDOException $e) {
        error_log("Admin notification error: " . $e->getMessage());
        return false;
    }
}

/**
 * Create notification for specific admin
 */
function notifyAdmin($pdo, $admin_id, $message, $type, $reference_id = null) {
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO admin_notifications (admin_id, message, type, reference_id, created_at) 
             VALUES (?, ?, ?, ?, NOW())"
        );
        $stmt->execute([$admin_id, $message, $type, $reference_id]);
        return true;
    } catch (PDOException $e) {
        error_log("Admin notification error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notification count for admin
 */
function getAdminUnreadCount($pdo, $admin_id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM admin_notifications WHERE admin_id = ? AND is_read = 0");
        $stmt->execute([$admin_id]);
        return $stmt->fetch()['count'] ?? 0;
    } catch (PDOException $e) {
        error_log("Get unread count error: " . $e->getMessage());
        return 0;
    }
}
?>
