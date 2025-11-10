<?php
// API: Get Chat Messages
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
session_start();

// Check authentication
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

try {
    $conversation_id = $_GET['conversation_id'] ?? null;
    
    if (!$conversation_id) {
        throw new Exception('Conversation ID required');
    }
    
    // Verify access and mark messages as read
    if (isset($_SESSION['admin_id'])) {
        // Admin can access all conversations (no role check needed - admins table is separate)
        // Mark user messages as read when admin views them
        $stmt = $pdo->prepare(
            "UPDATE chat_messages 
             SET is_read = TRUE 
             WHERE conversation_id = ? AND sender_type = 'user' AND is_read = FALSE"
        );
        $stmt->execute([$conversation_id]);
        
    } elseif (isset($_SESSION['user_id'])) {
        // Regular user - verify they own this conversation
        $stmt = $pdo->prepare("SELECT user_id FROM chat_conversations WHERE id = ?");
        $stmt->execute([$conversation_id]);
        $conv = $stmt->fetch();
        
        if (!$conv || $conv['user_id'] != $_SESSION['user_id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Access denied']);
            exit();
        }
        
        // Mark admin messages as read
        $stmt = $pdo->prepare(
            "UPDATE chat_messages 
             SET is_read = TRUE 
             WHERE conversation_id = ? AND sender_type = 'admin' AND is_read = FALSE"
        );
        $stmt->execute([$conversation_id]);
    }
    
    // Get messages
    $stmt = $pdo->prepare(
        "SELECT id, sender_type, sender_id, sender_name, message, is_read, created_at 
         FROM chat_messages 
         WHERE conversation_id = ? 
         ORDER BY created_at ASC"
    );
    $stmt->execute([$conversation_id]);
    $messages = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
