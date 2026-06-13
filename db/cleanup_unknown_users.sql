-- ============================================
-- CLEANUP SCRIPT: Remove Unknown User Records
-- ============================================
-- This script removes orphaned chat conversations and messages
-- where the user_id doesn't exist in the users table

USE virsprout_v2_db;

-- 1. Display orphaned conversations before deletion
SELECT 
    c.id as conversation_id,
    c.user_id,
    c.subject,
    c.created_at,
    'ORPHANED - User does not exist' as status
FROM chat_conversations c
LEFT JOIN users u ON c.user_id = u.id
WHERE u.id IS NULL;

-- 2. Delete messages from orphaned conversations
DELETE cm FROM chat_messages cm
LEFT JOIN chat_conversations c ON cm.conversation_id = c.id
LEFT JOIN users u ON c.user_id = u.id
WHERE u.id IS NULL;

-- 3. Delete orphaned conversations
DELETE c FROM chat_conversations c
LEFT JOIN users u ON c.user_id = u.id
WHERE u.id IS NULL;

-- 4. Verify cleanup - should return 0 rows
SELECT 
    c.id,
    c.user_id,
    'Should be empty' as verification
FROM chat_conversations c
LEFT JOIN users u ON c.user_id = u.id
WHERE u.id IS NULL;

-- 5. Show remaining valid conversations
SELECT 
    c.id,
    c.user_id,
    u.name as user_name,
    u.email as user_email,
    c.subject,
    c.created_at
FROM chat_conversations c
INNER JOIN users u ON c.user_id = u.id
ORDER BY c.created_at DESC;

-- Success message
SELECT 'Cleanup completed! All Unknown User records have been removed.' as result;
