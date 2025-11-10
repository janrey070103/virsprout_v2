<?php
// Admin Chat Management
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

$admin_id = $_SESSION['admin_id'];

include '../templates/header.php';
include '../templates/nav_admin.php';
?>

<!-- Page Content -->
<div class="p-6">
    <div class="container mx-auto">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                <i class="fa-solid fa-messages text-primary"></i>
                Chat Management
            </h1>
            <p class="text-slate-600 mt-1">Manage and respond to user messages</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Conversations List -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-lg">
                    <div class="p-4 border-b">
                        <h2 class="font-bold text-lg text-slate-800">Conversations</h2>
                        <p class="text-xs text-slate-500">Click to view messages</p>
                    </div>
                    <div id="conversations-list" class="overflow-y-auto" style="max-height: 600px;">
                        <!-- Conversations will be loaded here -->
                        <div class="p-4 text-center text-slate-400">
                            <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
                            <p>Loading...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="lg:col-span-2">
                <div id="chat-container" class="bg-white rounded-xl shadow-lg hidden">
                    <!-- Chat Header -->
                    <div class="p-4 border-b flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-primary to-blue-400 rounded-full flex items-center justify-center text-white font-bold">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <div>
                                <h3 id="chat-user-name" class="font-bold text-slate-800"></h3>
                                <p id="chat-user-email" class="text-xs text-slate-500"></p>
                            </div>
                        </div>
                        <button id="close-chat-btn" class="text-slate-400 hover:text-slate-600">
                            <i class="fa-solid fa-times text-xl"></i>
                        </button>
                    </div>

                    <!-- Messages -->
                    <div id="chat-messages" class="h-96 overflow-y-auto p-6 space-y-4 bg-slate-50">
                        <!-- Messages will be loaded here -->
                    </div>

                    <!-- Message Input -->
                    <div class="p-4 border-t">
                        <form id="admin-message-form" class="flex gap-3">
                            <input type="hidden" id="current-conversation-id">
                            <input type="hidden" id="current-user-id">
                            <input type="text" 
                                   id="admin-message-input" 
                                   placeholder="Type your reply..." 
                                   class="flex-1 px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"
                                   required
                                   maxlength="1000">
                            <button type="submit" 
                                    class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition font-semibold flex items-center gap-2">
                                <i class="fa-solid fa-paper-plane"></i>
                                Send
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Empty State -->
                <div id="empty-state" class="bg-white rounded-xl shadow-lg p-12 text-center">
                    <i class="fa-solid fa-comment-dots text-slate-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-slate-600 mb-2">No Conversation Selected</h3>
                    <p class="text-slate-400">Select a conversation from the list to start chatting</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let conversations = [];
let currentConversationId = null;
let currentUserId = null;
let refreshInterval = null;

// Load conversations
async function loadConversations() {
    try {
        const response = await fetch('<?php echo SITE_URL; ?>/api/get_conversations.php');
        const data = await response.json();
        
        console.log('Conversations loaded:', data);
        
        if (data.success) {
            conversations = data.conversations;
            displayConversations(conversations);
        } else {
            console.error('Failed to load conversations:', data.error);
        }
    } catch (error) {
        console.error('Error loading conversations:', error);
    }
}

// Display conversations
function displayConversations(convs) {
    const container = document.getElementById('conversations-list');
    
    if (convs.length === 0) {
        container.innerHTML = `
            <div class="p-8 text-center text-slate-400">
                <i class="fa-solid fa-inbox text-4xl mb-3"></i>
                <p>No conversations yet</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = '';
    convs.forEach(conv => {
        const div = document.createElement('div');
        div.className = 'p-4 border-b hover:bg-blue-50 cursor-pointer transition';
        div.onclick = () => openConversation(conv.id, conv.user_id, conv.user_name, conv.user_email);
        
        const unreadBadge = conv.unread_count > 0 
            ? `<span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full">${conv.unread_count}</span>` 
            : '';
        
        div.innerHTML = `
            <div class="flex items-start justify-between mb-2">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-gradient-to-br from-primary to-blue-400 rounded-full flex items-center justify-center text-white text-sm font-bold">
                        ${conv.user_name ? conv.user_name.charAt(0).toUpperCase() : 'U'}
                    </div>
                    <div>
                        <p class="font-semibold text-sm text-slate-800">${escapeHtml(conv.user_name || 'Unknown User')}</p>
                        <p class="text-xs text-slate-500">${escapeHtml(conv.user_email || '')}</p>
                    </div>
                </div>
                ${unreadBadge}
            </div>
            <p class="text-xs text-slate-600 line-clamp-2">${escapeHtml(conv.last_message || 'No messages yet')}</p>
            <p class="text-xs text-slate-400 mt-1">${formatTime(conv.last_message_at || conv.created_at)}</p>
        `;
        
        container.appendChild(div);
    });
}

// Open conversation
async function openConversation(convId, userId, userName, userEmail) {
    currentConversationId = convId;
    currentUserId = userId;
    
    document.getElementById('current-conversation-id').value = convId;
    document.getElementById('current-user-id').value = userId;
    document.getElementById('chat-user-name').textContent = userName;
    document.getElementById('chat-user-email').textContent = userEmail;
    
    document.getElementById('empty-state').classList.add('hidden');
    document.getElementById('chat-container').classList.remove('hidden');
    
    await loadMessages(convId);
    
    // Start auto-refresh
    if (refreshInterval) clearInterval(refreshInterval);
    refreshInterval = setInterval(() => loadMessages(convId), 3000);
}

// Load messages
async function loadMessages(convId) {
    try {
        const response = await fetch(`<?php echo SITE_URL; ?>/api/get_messages.php?conversation_id=${convId}`);
        const data = await response.json();
        
        if (data.success) {
            displayMessages(data.messages);
        }
    } catch (error) {
        console.error('Error loading messages:', error);
    }
}

// Display messages
function displayMessages(messages) {
    const container = document.getElementById('chat-messages');
    container.innerHTML = '';
    
    messages.forEach(msg => {
        const isAdmin = msg.sender_type === 'admin';
        const div = document.createElement('div');
        div.className = `flex ${isAdmin ? 'justify-end' : 'justify-start'}`;
        
        div.innerHTML = `
            <div class="max-w-xs lg:max-w-md">
                <div class="${isAdmin ? 'bg-primary text-white' : 'bg-white border border-slate-200'} rounded-lg p-4 shadow-sm">
                    ${!isAdmin ? `<p class="font-semibold text-sm text-primary mb-1">${escapeHtml(msg.sender_name)}</p>` : ''}
                    <p class="text-sm ${isAdmin ? 'text-white' : 'text-slate-700'}">${escapeHtml(msg.message)}</p>
                    <p class="text-xs ${isAdmin ? 'text-blue-100' : 'text-slate-400'} mt-2">
                        ${formatTime(msg.created_at)}
                    </p>
                </div>
            </div>
        `;
        
        container.appendChild(div);
    });
    
    container.scrollTop = container.scrollHeight;
}

// Send message
document.getElementById('admin-message-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const input = document.getElementById('admin-message-input');
    const message = input.value.trim();
    
    if (!message || !currentConversationId) return;
    
    try {
        const response = await fetch('<?php echo SITE_URL; ?>/api/send_message.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                message: message,
                conversation_id: currentConversationId,
                user_id: currentUserId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            input.value = '';
            await loadMessages(currentConversationId);
            await loadConversations(); // Refresh conversation list
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        console.error('Error sending message:', error);
        alert('Failed to send message');
    }
});

// Close chat
document.getElementById('close-chat-btn').addEventListener('click', () => {
    document.getElementById('chat-container').classList.add('hidden');
    document.getElementById('empty-state').classList.remove('hidden');
    if (refreshInterval) clearInterval(refreshInterval);
    currentConversationId = null;
    currentUserId = null;
});

// Utility functions
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(datetime) {
    if (!datetime) return '';
    const date = new Date(datetime);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffMins < 1440) return `${Math.floor(diffMins / 60)}h ago`;
    
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}

// Initial load
loadConversations();

// Refresh conversations every 10 seconds
setInterval(loadConversations, 10000);
</script>

    </div>
</div>
<!-- End Page Content -->

<?php include '../templates/footer_admin.php'; ?>
