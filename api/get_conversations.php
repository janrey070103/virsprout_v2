<?php
// API: Get Chat Conversations
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
session_start();

// Check authentication (users and admins are separate)
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

try {
    // Check if admin (admins and users are now separate - no role field)
    if (isset($_SESSION['admin_id'])) {
        // Admin: Get all conversations
        $stmt = $pdo->prepare(
            "SELECT 
                c.id,
                c.user_id,
                u.name as user_name,
                u.email as user_email,
                c.subject,
                c.status,
                c.last_message_at,
                c.created_at,
                (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = c.id AND sender_type = 'user' AND is_read = FALSE) as unread_count,
                (SELECT message FROM chat_messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message
             FROM chat_conversations c
             LEFT JOIN users u ON c.user_id = u.id
             ORDER BY COALESCE(c.last_message_at, c.created_at) DESC"
        );
        $stmt->execute();
        
    } elseif (isset($_SESSION['user_id'])) {
        // Regular User: Get their conversations only
        $stmt = $pdo->prepare(
            "SELECT 
                c.id, 
                c.subject, 
                c.status, 
                c.last_message_at,
                c.created_at,
                (SELECT COUNT(*) FROM chat_messages WHERE conversation_id = c.id AND sender_type = 'admin' AND is_read = FALSE) as unread_count
             FROM chat_conversations c
             WHERE c.user_id = ?
             ORDER BY c.last_message_at DESC"
        );
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        throw new Exception('Invalid session');
    }
    
    $conversations = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'conversations' => $conversations
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
