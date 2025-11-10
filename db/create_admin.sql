-- Create test admin account
USE virsprout_v2_db;

-- Insert or update admin account
-- Default credentials: admin@virsprout.com / admin123
INSERT INTO admin_users (username, name, email, password, archived) 
VALUES ('admin', 'System Administrator', 'admin@virsprout.com', '$2y$10$3QNikTf8l6eCpIYyQqrQ4e2iKoM1Js6gGF6DsK7iQ7hd8cTz3YbCu', 0)
ON DUPLICATE KEY UPDATE 
    password = VALUES(password),
    name = VALUES(name),
    archived = 0;

SELECT 'Admin account created successfully!' as message;
SELECT * FROM admin_users WHERE email = 'admin@virsprout.com';
