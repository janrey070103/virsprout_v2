-- Add Google OAuth support to users table
ALTER TABLE users 
ADD COLUMN google_id VARCHAR(255) UNIQUE NULL AFTER email_verified,
ADD COLUMN oauth_provider VARCHAR(50) NULL AFTER google_id;

-- Create index for faster Google ID lookups
CREATE INDEX idx_google_id ON users(google_id);
