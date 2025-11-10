-- VirSprout V2 Seed Data

USE virsprout_v2;

-- Insert Admin User (password: admin123 - hashed)
INSERT INTO admins (username, password, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@virsprout.com');

-- Insert Sample Users
INSERT INTO users (name, email, password, is_verified) VALUES
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', TRUE),
('Jane Smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', TRUE);

-- Insert Sample Events
INSERT INTO events (title, description, event_date, location, status) VALUES
('Community Cleanup Drive', 'Join us for a community cleanup event', '2025-11-15 10:00:00', 'Central Park', 'active'),
('Food Distribution', 'Monthly food distribution for families in need', '2025-11-20 14:00:00', 'Community Center', 'active');

-- Insert Sample Donations
INSERT INTO donations (user_id, amount, payment_method, status) VALUES
(1, 100.00, 'credit_card', 'completed'),
(2, 50.00, 'paypal', 'completed');

-- Insert Sample Updates
INSERT INTO updates (title, content, created_by) VALUES
('Welcome to VirSprout V2', 'We are excited to launch our new platform!', 1),
('November Events Schedule', 'Check out our upcoming events for November.', 1);

-- Insert Sample Resource Needs
INSERT INTO resource_needs (title, description, quantity_needed) VALUES
('Winter Clothing', 'Need winter coats and blankets for the homeless', 100),
('School Supplies', 'Notebooks, pens, and backpacks for students', 50);
