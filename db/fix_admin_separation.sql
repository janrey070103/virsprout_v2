-- Fix Admin/User Separation
USE virsprout_v2_db;

-- Remove role field from users table (users should NOT have admin role)
ALTER TABLE users DROP COLUMN IF EXISTS role;

-- Ensure admin_users table has all needed fields
ALTER TABLE admin_users 
ADD COLUMN IF NOT EXISTS name VARCHAR(255) AFTER username,
ADD COLUMN IF NOT EXISTS archived BOOLEAN DEFAULT FALSE AFTER email,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;
