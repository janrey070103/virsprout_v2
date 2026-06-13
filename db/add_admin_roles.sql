-- Add role system to admin_users table
USE virsprout_v2_db;

-- Add role column to admin_users table
ALTER TABLE admin_users 
ADD COLUMN IF NOT EXISTS role ENUM('super_admin', 'staff') DEFAULT 'staff' AFTER email;

-- Update existing admins to super_admin
UPDATE admin_users SET role = 'super_admin' WHERE email = 'admin@virsprout.com' OR username = 'admin';

-- Ensure admin_users table has all required fields
ALTER TABLE admin_users 
MODIFY COLUMN username VARCHAR(100) UNIQUE NOT NULL,
MODIFY COLUMN email VARCHAR(255) UNIQUE NOT NULL,
MODIFY COLUMN password VARCHAR(255) NOT NULL;

SELECT 'Admin role system added successfully!' as message;
SELECT id, username, name, email, role, archived FROM admin_users;
