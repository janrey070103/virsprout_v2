<?php
// Admin Notification Stream API (Server-Sent Events)
@ini_set('zlib.output_compression', 0);
@ini_set('implicit_flush', 1);
set_time_limit(0);

// Clear any existing output buffers
while (ob_get_level()) {
    ob_end_clean();
}

// SSE Headers - must be sent before any output
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

// Ensure output is sent immediately
if (function_exists('apache_setenv')) {
    @apache_setenv('no-gzip', '1');
}

require_once '../includes/config.php';
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
$admin_id = $_SESSION['admin_id'] ?? null;

// CRITICAL: Close the session immediately to prevent blocking other requests
session_write_close();

if (!$admin_id) {
    echo "data: " . json_encode(['error' => 'Unauthorized']) . "\n\n";
    flush();
    exit();
}

// Send initial connection confirmation
echo "data: " . json_encode([
    'type' => 'connected',
    'message' => 'Admin notification stream connected',
    'timestamp' => date('Y-m-d H:i:s')
]) . "\n\n";
flush();

// Track which notifications have been sent in this session
$sent_notification_ids = [];

// Continuous streaming loop
$last_check = time();

while (true) {
    try {
        // Check if client is still connected
        if (connection_aborted()) {
            break;
        }
        
        // Get latest notifications for admin
        $stmt = $pdo->prepare(
            "SELECT id, message, type, is_read, created_at, reference_id
             FROM admin_notifications 
             WHERE admin_id = ? AND is_read = 0 
             ORDER BY created_at DESC 
             LIMIT 20"
        );
        $stmt->execute([$admin_id]);
        $notifications = $stmt->fetchAll();
        
        // Get unread count
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM admin_notifications WHERE admin_id = ? AND is_read = 0");
        $stmt->execute([$admin_id]);
        $unread_count = $stmt->fetch()['count'];
        
        // Filter out notifications that have already been sent
        $new_notifications = [];
        if (!empty($notifications)) {
            foreach ($notifications as $notification) {
                if (!in_array($notification['id'], $sent_notification_ids)) {
                    $new_notifications[] = $notification;
                    $sent_notification_ids[] = $notification['id'];
                }
            }
        }
        
        // Clean up sent_notification_ids array - remove IDs that are no longer unread
        $current_unread_ids = array_column($notifications, 'id');
        $sent_notification_ids = array_intersect($sent_notification_ids, $current_unread_ids);
        
        // Send only NEW notifications or count updates
        if (!empty($new_notifications)) {
            echo "data: " . json_encode([
                'type' => 'notifications',
                'notifications' => $new_notifications,
                'unread_count' => $unread_count,
                'timestamp' => date('Y-m-d H:i:s')
            ]) . "\n\n";
            flush();
        }
        
        // Send heartbeat every 30 seconds
        if (time() - $last_check >= 30) {
            echo ": heartbeat\n\n";
            flush();
            $last_check = time();
        }
        
        // Wait 3 seconds before next check
        sleep(3);
        
    } catch (PDOException $e) {
        error_log("Admin SSE Notification Error: " . $e->getMessage());
        
        echo "data: " . json_encode([
            'type' => 'error',
            'message' => 'Database error occurred',
            'timestamp' => date('Y-m-d H:i:s')
        ]) . "\n\n";
        flush();
        
        sleep(5);
    }
}
?>
