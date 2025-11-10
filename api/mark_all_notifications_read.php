<?php
// Mark all notifications as read
require_once '../includes/config.php';
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // Mark all notifications as read for this user
    $stmt = $pdo->prepare(
        "UPDATE notifications 
         SET is_read = 1 
         WHERE user_id = ? AND is_read = 0"
    );
    $stmt->execute([$user_id]);
    
    $count = $stmt->rowCount();
    
    echo json_encode([
        'success' => true, 
        'message' => "Marked $count notification(s) as read",
        'count' => $count
    ]);
    
} catch (PDOException $e) {
    error_log("Mark all notifications read error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
