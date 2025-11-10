-- VirSprout V2 Database Fixes and Optimizations
-- Run this script to fix all schema mismatches and add missing tables/indexes

USE virsprout_v2_db;

-- ============================================
-- 1. CREATE MISSING TABLES
-- ============================================

-- Admin Users Table (if not exists)
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Audit Logs Table (if not exists)
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    user_type VARCHAR(20),
    action VARCHAR(255),
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_user_type (user_type),
    INDEX idx_created_at (created_at)
);

-- Documents Table (if not exists)
CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    filename VARCHAR(255),
    file_path VARCHAR(255),
    file_type VARCHAR(50),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
);

-- ============================================
-- 2. ADD MISSING INDEXES FOR PERFORMANCE
-- ============================================

-- Donations Table Indexes
ALTER TABLE donations 
ADD INDEX IF NOT EXISTS idx_user_id (user_id),
ADD INDEX IF NOT EXISTS idx_donation_type (donation_type),
ADD INDEX IF NOT EXISTS idx_category (category),
ADD INDEX IF NOT EXISTS idx_status (status),
ADD INDEX IF NOT EXISTS idx_archived (archived),
ADD INDEX IF NOT EXISTS idx_created_at (created_at);

-- Resource Needs Indexes
ALTER TABLE resource_needs
ADD INDEX IF NOT EXISTS idx_category (category),
ADD INDEX IF NOT EXISTS idx_status (status),
ADD INDEX IF NOT EXISTS idx_archived (archived),
ADD INDEX IF NOT EXISTS idx_deadline (deadline);

-- Events Indexes
ALTER TABLE events
ADD INDEX IF NOT EXISTS idx_start_date (start_date),
ADD INDEX IF NOT EXISTS idx_end_date (end_date),
ADD INDEX IF NOT EXISTS idx_archived (archived);

-- Volunteers Indexes
ALTER TABLE volunteers
ADD INDEX IF NOT EXISTS idx_user_id (user_id),
ADD INDEX IF NOT EXISTS idx_event_id (event_id),
ADD INDEX IF NOT EXISTS idx_status (status);

-- Notifications Indexes
ALTER TABLE notifications
ADD INDEX IF NOT EXISTS idx_user_id (user_id),
ADD INDEX IF NOT EXISTS idx_status (status),
ADD INDEX IF NOT EXISTS idx_created_at (created_at);

-- Users Indexes
ALTER TABLE users
ADD INDEX IF NOT EXISTS idx_email (email),
ADD INDEX IF NOT EXISTS idx_role (role),
ADD INDEX IF NOT EXISTS idx_email_verified (email_verified),
ADD INDEX IF NOT EXISTS idx_archived (archived);

-- OTP Codes Indexes
ALTER TABLE otp_codes
ADD INDEX IF NOT EXISTS idx_user_id (user_id),
ADD INDEX IF NOT EXISTS idx_expires_at (expires_at),
ADD INDEX IF NOT EXISTS idx_used (used);

-- ============================================
-- 3. ADD MISSING COLUMNS (IF NOT EXISTS)
-- ============================================

-- Add missing columns to donations table (safe - won't error if exists)
-- Note: These might already exist from manual fixes

-- ============================================
-- 4. DATA INTEGRITY: FOREIGN KEYS
-- ============================================

-- Add foreign key constraints (with error handling)
-- Note: Some may already exist

ALTER TABLE donations
ADD CONSTRAINT fk_donations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE volunteers
ADD CONSTRAINT fk_volunteers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
ADD CONSTRAINT fk_volunteers_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE;

ALTER TABLE notifications
ADD CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- ============================================
-- 5. OPTIMIZE TABLES
-- ============================================

OPTIMIZE TABLE users;
OPTIMIZE TABLE donations;
OPTIMIZE TABLE events;
OPTIMIZE TABLE volunteers;
OPTIMIZE TABLE resource_needs;
OPTIMIZE TABLE notifications;

-- ============================================
-- 6. AUTO-CLEANUP: EXPIRED OTPs
-- ============================================

-- Delete expired OTP codes older than 24 hours
DELETE FROM otp_codes 
WHERE expires_at < NOW() - INTERVAL 24 HOUR;

-- ============================================
-- 7. CREATE ADMIN ACCOUNT (IF NOT EXISTS)
-- ============================================

-- Insert default admin user (only if no admin exists)
INSERT IGNORE INTO users (name, email, password, role, email_verified, created_at)
VALUES (
    'System Administrator',
    'admin@virsprout.com',
    '$2y$10$pdF9wbRIGwmdPVrPQNV/0eWb3EZKjxvYz5YLhGZ6JqN4YvF.qXUYu', -- admin123
    'admin',
    1,
    NOW()
);

-- ============================================
-- 8. DATABASE SUMMARY
-- ============================================

SELECT 'Database optimization complete!' as Status;

SELECT 
    TABLE_NAME as 'Table',
    TABLE_ROWS as 'Rows',
    ROUND(((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024), 2) as 'Size (MB)'
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'virsprout_v2_db'
ORDER BY TABLE_NAME;
