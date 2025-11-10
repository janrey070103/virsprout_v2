<?php
// API: Send Chat Message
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['message'])) {
        throw new Exception('Message cannot be empty');
    }
    
    $message = trim($data['message']);
    $conversation_id = $data['conversation_id'] ?? null;
    
    // Determine sender type and info (admins and users are now separate)
    if (isset($_SESSION['admin_id'])) {
        // Admin sending message
        $sender_type = 'admin';
        $sender_id = $_SESSION['admin_id'];
        $user_id = $data['user_id'] ?? null;
        
        // Get admin name from admin_users table
        $stmt = $pdo->prepare("SELECT name, username FROM admin_users WHERE id = ?");
        $stmt->execute([$sender_id]);
        $admin = $stmt->fetch();
        $sender_name = $admin['name'] ?? $admin['username'] ?? 'Admin';
        
        if (!$conversation_id || !$user_id) {
            throw new Exception('Conversation ID and User ID required for admin');
        }
        
    } elseif (isset($_SESSION['user_id'])) {
        // User sending message
        $sender_type = 'user';
        $sender_id = $_SESSION['user_id'];
        $user_id = $_SESSION['user_id'];
        
        // Get user name from users table
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$sender_id]);
        $user = $stmt->fetch();
        $sender_name = $user['name'];
        
        // Create conversation if doesn't exist
        if (!$conversation_id) {
            $stmt = $pdo->prepare(
                "INSERT INTO chat_conversations (user_id, subject, status, last_message_at) 
                 VALUES (?, 'General Inquiry', 'open', NOW())"
            );
            $stmt->execute([$user_id]);
            $conversation_id = $pdo->lastInsertId();
        }
    } else {
        throw new Exception('Invalid session');
    }
    
    // Insert message
    $stmt = $pdo->prepare(
        "INSERT INTO chat_messages (conversation_id, sender_type, sender_id, sender_name, message, is_read) 
         VALUES (?, ?, ?, ?, ?, FALSE)"
    );
    $stmt->execute([$conversation_id, $sender_type, $sender_id, $sender_name, $message]);
    
    // Update conversation last_message_at
    $stmt = $pdo->prepare("UPDATE chat_conversations SET last_message_at = NOW() WHERE id = ?");
    $stmt->execute([$conversation_id]);
    
    // Create notification for recipient
    if ($sender_type === 'admin') {
        // Notify user
        $stmt = $pdo->prepare(
            "INSERT INTO notifications (user_id, message, type) 
             VALUES (?, ?, 'info')"
        );
        $stmt->execute([$user_id, "Admin replied to your message: " . substr($message, 0, 50) . "..."]);
    } else {
        // User sent message - notify all admins
        require_once '../includes/admin_notifications.php';
        notifyAdmins(
            $pdo,
            "New message from {$sender_name}: " . substr($message, 0, 50) . "...",
            'message',
            $conversation_id
        );
    }
    
    echo json_encode([
        'success' => true,
        'conversation_id' => $conversation_id,
        'message' => 'Message sent successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
