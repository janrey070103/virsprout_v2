-- Migration: Add address and profile fields to users table
USE virsprout_v2;

-- Add province field if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS province VARCHAR(100) AFTER phone;

-- Add city field if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS city VARCHAR(100) AFTER province;

-- Add barangay field if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS barangay VARCHAR(100) AFTER city;

-- Add address_detail field if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS address_detail VARCHAR(255) AFTER barangay;

-- Add profile_img field if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_img VARCHAR(255) AFTER address_detail;

-- Add role field if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS role VARCHAR(20) DEFAULT 'user' AFTER profile_img;

-- Add email_verified field if not exists (rename is_verified if it exists)
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified BOOLEAN DEFAULT FALSE AFTER role;

-- Add archived field if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS archived BOOLEAN DEFAULT FALSE AFTER email_verified;

-- Update is_verified to email_verified if is_verified exists
-- UPDATE users SET email_verified = is_verified WHERE is_verified IS NOT NULL;

SELECT 'Migration completed successfully!' as status;
