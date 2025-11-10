-- Migration Script: Fix Schema Issues
-- Run this to update existing database to fix schema-code mismatches
-- Date: 2025-11-03

USE virsprout_v2_db;

-- Fix 1: Make user_id nullable in donations for anonymous donations
ALTER TABLE donations MODIFY user_id INT NULL;

-- Fix 2: Add ON DELETE SET NULL to donations foreign key
ALTER TABLE donations DROP FOREIGN KEY donations_ibfk_1;
ALTER TABLE donations 
    ADD CONSTRAINT donations_ibfk_1 
    FOREIGN KEY (user_id) REFERENCES users(id) 
    ON DELETE SET NULL;

-- Fix 3: Add missing otp_codes table if not exists
CREATE TABLE IF NOT EXISTS otp_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    code VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Fix 4: Update notifications table to use is_read instead of status
-- First, check if the status column exists and migrate data
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'virsprout_v2_db' 
    AND TABLE_NAME = 'notifications' 
    AND COLUMN_NAME = 'status'
);

-- If status column exists, add is_read and migrate data
SET @sql = IF(@column_exists > 0,
    'ALTER TABLE notifications ADD COLUMN is_read BOOLEAN DEFAULT FALSE AFTER type;
     UPDATE notifications SET is_read = CASE WHEN status = "seen" THEN 1 ELSE 0 END;
     ALTER TABLE notifications DROP COLUMN status;',
    'SELECT "Column status does not exist, skipping migration" AS message;'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Fix 5: Ensure events table has correct date columns
-- Add start_date and end_date if they don't exist
ALTER TABLE events 
    ADD COLUMN IF NOT EXISTS start_date DATE AFTER description,
    ADD COLUMN IF NOT EXISTS end_date DATE AFTER start_date,
    ADD COLUMN IF NOT EXISTS capacity INT AFTER location,
    ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) AFTER image_url,
    ADD COLUMN IF NOT EXISTS archived TINYINT(1) DEFAULT 0 AFTER image_path;

-- Migrate event_date to start_date if event_date exists
SET @event_date_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'virsprout_v2_db' 
    AND TABLE_NAME = 'events' 
    AND COLUMN_NAME = 'event_date'
);

SET @sql = IF(@event_date_exists > 0,
    'UPDATE events SET start_date = DATE(event_date), end_date = DATE(event_date) WHERE event_date IS NOT NULL;
     ALTER TABLE events DROP COLUMN event_date;',
    'SELECT "Column event_date does not exist, skipping migration" AS message;'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Fix 6: Add image_path to charity_updates if missing
ALTER TABLE charity_updates 
    ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) DEFAULT NULL AFTER image,
    ADD COLUMN IF NOT EXISTS admin_id INT AFTER author_name;

-- Fix 7: Update foreign keys to include CASCADE/SET NULL behavior
ALTER TABLE notifications DROP FOREIGN KEY IF EXISTS notifications_ibfk_1;
ALTER TABLE notifications 
    ADD CONSTRAINT notifications_ibfk_1 
    FOREIGN KEY (user_id) REFERENCES users(id) 
    ON DELETE CASCADE;

-- Add indexes for better performance
CREATE INDEX IF NOT EXISTS idx_user_id ON donations(user_id);
CREATE INDEX IF NOT EXISTS idx_is_read ON notifications(is_read);
CREATE INDEX IF NOT EXISTS idx_otp_user_id ON otp_codes(user_id);
CREATE INDEX IF NOT EXISTS idx_otp_expires ON otp_codes(expires_at);
CREATE INDEX IF NOT EXISTS idx_preferred_date ON donations(preferred_date);

-- Fix 8: Add preferred_date and mode_of_payment columns to donations table
ALTER TABLE donations 
    ADD COLUMN IF NOT EXISTS preferred_date DATE NULL AFTER unit_of_measurement,
    ADD COLUMN IF NOT EXISTS mode_of_payment ENUM('GCash', 'UnionBank', 'Other') NULL AFTER preferred_date,
    ADD COLUMN IF NOT EXISTS transaction_ref VARCHAR(255) AFTER mode_of_payment;

-- Summary of changes
SELECT 'Migration completed successfully!' AS status;
SELECT 'Please verify all tables match schema_v2.sql' AS next_step;
