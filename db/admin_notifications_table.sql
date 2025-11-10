-- Create admin_notifications table
CREATE TABLE IF NOT EXISTS admin_notifications (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    admin_id INT(11) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL COMMENT 'donation, signup, volunteer, etc.',
    reference_id INT(11) DEFAULT NULL COMMENT 'ID of related record',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_id (admin_id),
    INDEX idx_is_read (is_read),
    INDEX idx_type (type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add index for efficient querying
CREATE INDEX idx_admin_unread ON admin_notifications(admin_id, is_read, created_at);
