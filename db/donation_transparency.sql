-- Donation Transparency Reports Table
-- This table stores detailed information about how donations were used
USE virsprout_v2_db;

CREATE TABLE IF NOT EXISTS donation_usage_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donation_id INT NOT NULL,
    
    -- Usage Details
    used_for VARCHAR(255) NOT NULL COMMENT 'Brief title of usage (e.g., "Food Distribution at Barangay Hope")',
    usage_description TEXT COMMENT 'Detailed narrative of how the donation was used',
    distribution_date DATE COMMENT 'When the donation was distributed/used',
    location VARCHAR(255) COMMENT 'Where the donation was used',
    
    -- Link to Programs/Events (optional)
    event_id INT NULL COMMENT 'Link to events table if donation was used for a specific event',
    program_name VARCHAR(255) COMMENT 'Name of the program/initiative',
    
    -- Impact Metrics
    num_beneficiaries INT DEFAULT 0 COMMENT 'Number of people/families who benefited',
    beneficiary_type VARCHAR(100) COMMENT 'Type of beneficiaries (e.g., "Families", "Children", "Seniors")',
    impact_description TEXT COMMENT 'Description of the impact created',
    
    -- Evidence/Media
    photos TEXT COMMENT 'JSON array of photo filenames',
    documents TEXT COMMENT 'JSON array of document filenames',
    
    -- Metadata
    reported_by INT COMMENT 'Admin ID who created this report',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_donation_id (donation_id),
    INDEX idx_distribution_date (distribution_date),
    INDEX idx_event_id (event_id),
    
    -- Foreign Keys
    FOREIGN KEY (donation_id) REFERENCES donations(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_by) REFERENCES admin_users(id) ON DELETE SET NULL
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Stores transparency reports showing how donations were used';
