<?php
// User Chat Interface
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/user_auth.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Get user's conversation
$stmt = $pdo->prepare("SELECT id FROM chat_conversations WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$conversation = $stmt->fetch();
$conversation_id = $conversation['id'] ?? null;

include '../templates/header.php';
include '../templates/nav_user.php';
?>

<div class="min-h-screen bg-background py-8">
    <div class="container mx-auto px-4 max-w-4xl">
        <!-- Header -->
        <div class="bg-white rounded-t-xl shadow-lg p-6 border-b">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-primary bg-opacity-10 rounded-full flex items-center justify-center">
                        <i class="fa-solid fa-comments text-primary text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-slate-800">Chat with Admin</h1>
                        <p class="text-sm text-slate-500">Get help and support from our team</p>
                    </div>
                </div>
                <span id="online-status" class="flex items-center gap-2 text-sm text-success">
                    <span class="w-2 h-2 bg-success rounded-full animate-pulse"></span>
                    Online
                </span>
            </div>
        </div>

        <!-- Chat Messages Container -->
        <div class="bg-white shadow-lg">
            <div id="chat-messages" class="h-96 overflow-y-auto p-6 space-y-4 bg-slate-50">
                <!-- Messages will be loaded here -->
                <div class="text-center text-slate-400 py-8">
                    <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
                    <p>Loading messages...</p>
                </div>
            </div>
        </div>

        <!-- Message Input -->
        <div class="bg-white rounded-b-xl shadow-lg p-4">
            <form id="message-form" class="flex gap-3">
                <input type="text" 
                       id="message-input" 
                       placeholder="Type your message..." 
                       class="flex-1 px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                       required
                       maxlength="1000">
                <button type="submit" 
                        class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-semibold shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span class="hidden sm:inline">Send</span>
                </button>
            </form>
            <p class="text-xs text-slate-400 mt-2">
                <i class="fa-solid fa-info-circle"></i> Press Enter to send
            </p>
        </div>

        <!-- Chat Guidelines -->
        <div class="mt-6 bg-blue-50 border-l-4 border-primary p-4 rounded-r-lg">
            <h3 class="font-semibold text-slate-800 mb-2">
                <i class="fa-solid fa-lightbulb text-primary"></i> Chat Guidelines
            </h3>
            <ul class="text-sm text-slate-600 space-y-1">
                <li>• Be respectful and courteous</li>
                <li>• Provide clear and specific information about your inquiry</li>
                <li>• Response time may vary based on availability</li>
                <li>• For urgent matters, please contact us directly</li>
            </ul>
        </div>
    </div>
</div>

<script>
let conversationId = <?php echo $conversation_id ? $conversation_id : 'null'; ?>;
let isLoading = false;
let lastMessageId = 0;

// Load messages
async function loadMessages() {
    if (!conversationId || isLoading) return;
    
    isLoading = true;
    try {
        const response = await fetch(`<?php echo SITE_URL; ?>/api/get_messages.php?conversation_id=${conversationId}`);
        const data = await response.json();
        
        if (data.success) {
            displayMessages(data.messages);
        }
    } catch (error) {
        console.error('Error loading messages:', error);
    }
    isLoading = false;
}

// Display messages
function displayMessages(messages) {
    const container = document.getElementById('chat-messages');
    
    if (messages.length === 0) {
        container.innerHTML = `
            <div class="text-center text-slate-400 py-8">
                <i class="fa-solid fa-comment-dots text-4xl mb-3"></i>
                <p>No messages yet. Start a conversation!</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = '';
    messages.forEach(msg => {
        const isUser = msg.sender_type === 'user';
        const messageDiv = document.createElement('div');
        messageDiv.className = `flex ${isUser ? 'justify-end' : 'justify-start'}`;
        
        messageDiv.innerHTML = `
            <div class="max-w-xs lg:max-w-md">
                <div class="${isUser ? 'bg-primary text-white' : 'bg-white border border-slate-200'} rounded-lg p-4 shadow-sm">
                    ${!isUser ? `<p class="font-semibold text-sm text-primary mb-1">${escapeHtml(msg.sender_name)}</p>` : ''}
                    <p class="text-sm ${isUser ? 'text-white' : 'text-slate-700'}">${escapeHtml(msg.message)}</p>
                    <p class="text-xs ${isUser ? 'text-blue-100' : 'text-slate-400'} mt-2">
                        ${formatTime(msg.created_at)}
                    </p>
                </div>
            </div>
        `;
        
        container.appendChild(messageDiv);
    });
    
    // Scroll to bottom
    container.scrollTop = container.scrollHeight;
    
    if (messages.length > 0) {
        lastMessageId = messages[messages.length - 1].id;
    }
}

// Send message
document.getElementById('message-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const input = document.getElementById('message-input');
    const message = input.value.trim();
    
    if (!message) return;
    
    try {
        const response = await fetch('<?php echo SITE_URL; ?>/api/send_message.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                message: message,
                conversation_id: conversationId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            if (!conversationId) {
                conversationId = data.conversation_id;
            }
            input.value = '';
            loadMessages();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        console.error('Error sending message:', error);
        alert('Failed to send message. Please try again.');
    }
});

// Auto-refresh messages every 3 seconds
setInterval(() => {
    if (conversationId) {
        loadMessages();
    }
}, 3000);

// Initial load
if (conversationId) {
    loadMessages();
}

// Utility functions
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(datetime) {
    const date = new Date(datetime);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffMins < 1440) return `${Math.floor(diffMins / 60)}h ago`;
    
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}

// Enter key to send
document.getElementById('message-input').addEventListener('keypress', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        document.getElementById('message-form').dispatchEvent(new Event('submit'));
    }
});
</script>

<?php include '../templates/footer_user.php'; ?>
