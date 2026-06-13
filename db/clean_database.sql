-- Clean Database Script
-- This script removes all data except the super admin account
-- and updates the admin name to "Erica"

-- Disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- Clean user-related tables
TRUNCATE TABLE notifications;
TRUNCATE TABLE chat_messages;
TRUNCATE TABLE volunteers;
TRUNCATE TABLE donations;
TRUNCATE TABLE users;

-- Clean event-related tables
TRUNCATE TABLE events;

-- Clean resource needs
TRUNCATE TABLE resource_needs;

-- Clean donation transparency reports
TRUNCATE TABLE donation_usage_reports;

-- Clean admin notifications
TRUNCATE TABLE admin_notifications;

-- Clean updates
TRUNCATE TABLE updates;

-- Keep only super admin and update name to "Erica"
-- Delete all other admin accounts
DELETE FROM admin_users WHERE role != 'super_admin';

-- Update super admin name to "Erica"
UPDATE admin_users 
SET name = 'Erica', 
    updated_at = NOW() 
WHERE role = 'super_admin';

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- Show remaining admin account
SELECT id, name, email, role FROM admin_users;

SELECT 'Database cleaned successfully! Only super admin (Erica) remains.' as status;
