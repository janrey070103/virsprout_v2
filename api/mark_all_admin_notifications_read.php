<?php
// Mark All Admin Notifications as Read
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

header('Content-Type: application/json');

$admin_id = $_SESSION['admin_id'];

try {
    $stmt = $pdo->prepare("UPDATE admin_notifications SET is_read = 1 WHERE admin_id = ? AND is_read = 0");
    $stmt->execute([$admin_id]);
    
    echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
} catch (PDOException $e) {
    error_log("Mark all notifications read error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
