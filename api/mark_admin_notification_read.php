<?php
// Mark Admin Notification as Read
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

header('Content-Type: application/json');

$admin_id = $_SESSION['admin_id'];
$notification_id = $_POST['id'] ?? 0;

try {
    if ($notification_id > 0) {
        $stmt = $pdo->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ? AND admin_id = ?");
        $stmt->execute([$notification_id, $admin_id]);
        
        echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
    }
} catch (PDOException $e) {
    error_log("Mark notification read error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
