<?php
// Notification Stream API (Server-Sent Events)
// Disable output buffering and compression for SSE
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
header('X-Accel-Buffering: no'); // Disable Nginx buffering

// Ensure output is sent immediately
if (function_exists('apache_setenv')) {
    @apache_setenv('no-gzip', '1');
}

require_once '../includes/config.php';
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get user ID from session
$user_id = $_SESSION['user_id'] ?? null;

// CRITICAL: Close the session immediately to prevent blocking other requests
session_write_close();

if (!$user_id) {
    echo "data: " . json_encode(['error' => 'Unauthorized']) . "\n\n";
    flush();
    exit();
}

// Send initial connection confirmation
echo "data: " . json_encode([
    'type' => 'connected',
    'message' => 'Notification stream connected',
    'timestamp' => date('Y-m-d H:i:s')
]) . "\n\n";
flush();

// Track which notifications have been sent in this session
$sent_notification_ids = [];

// Continuous streaming loop
while (true) {
    try {
        // Check if client is still connected
        if (connection_aborted()) {
            break;
        }
        
        // Fetch unread notifications for the user
        $stmt = $pdo->prepare(
            "SELECT id, message, type, is_read, created_at 
             FROM notifications 
             WHERE user_id = ? AND is_read = 0 
             ORDER BY created_at DESC 
             LIMIT 10"
        );
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll();
        
        // Send only NEW notifications that haven't been sent yet
        if (!empty($notifications)) {
            foreach ($notifications as $notification) {
                // Only send if not already sent in this stream session
                if (!in_array($notification['id'], $sent_notification_ids)) {
                    // Send individual notification
                    echo "data: " . json_encode([
                        'type' => 'notification',
                        'id' => $notification['id'],
                        'message' => $notification['message'],
                        'notification_type' => $notification['type'],
                        'created_at' => $notification['created_at'],
                        'timestamp' => date('Y-m-d H:i:s')
                    ]) . "\n\n";
                    flush();
                    
                    // Track that we've sent this notification
                    $sent_notification_ids[] = $notification['id'];
                }
            }
        }
        
        // Clean up sent_notification_ids array - remove IDs that are no longer unread
        $current_unread_ids = array_column($notifications, 'id');
        $sent_notification_ids = array_intersect($sent_notification_ids, $current_unread_ids);
        
        // Send heartbeat to keep connection alive
        echo ": heartbeat\n\n";
        flush();
        
        // Wait 5 seconds before next check
        sleep(5);
        
    } catch (PDOException $e) {
        error_log("SSE Notification Error: " . $e->getMessage());
        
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
