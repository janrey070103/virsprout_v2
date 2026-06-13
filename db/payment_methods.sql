-- Payment Methods Table for Dynamic Bank/GCash Details
USE virsprout_v2_db;

CREATE TABLE IF NOT EXISTS payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    method_type ENUM('bank', 'gcash') NOT NULL,
    method_name VARCHAR(100) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    
    -- Bank-specific fields
    account_name VARCHAR(255) DEFAULT NULL,
    account_number VARCHAR(100) DEFAULT NULL,
    swift_code VARCHAR(50) DEFAULT NULL,
    branch_name VARCHAR(255) DEFAULT NULL,
    
    -- GCash-specific fields
    gcash_name VARCHAR(255) DEFAULT NULL,
    gcash_number VARCHAR(20) DEFAULT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_method_type (method_type),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default payment methods
INSERT INTO payment_methods (method_type, method_name, account_name, account_number, swift_code, branch_name, is_active) VALUES
('bank', 'UnionBank', 'Virlanie FAITH, Inc.', '000210033290', 'UBPHPHMM', 'Mandalagan Branch', 1);

INSERT INTO payment_methods (method_type, method_name, gcash_name, gcash_number, is_active) VALUES
('gcash', 'GCash', 'Virlanie FAITH Inc.', '09772648523', 1);
