-- Add phone number and Facebook link fields to users table
-- These are optional contact information fields

USE virsprout_v2_db;

-- Add phone number column (optional)
ALTER TABLE `users`
ADD COLUMN `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `email`,
ADD INDEX `idx_phone` (`phone`);

-- Add facebook_link column (optional)
ALTER TABLE `users`
ADD COLUMN `facebook_link` VARCHAR(255) NULL DEFAULT NULL AFTER `phone`,
ADD INDEX `idx_facebook_link` (`facebook_link`);

-- Update comments for documentation
ALTER TABLE `users`
MODIFY COLUMN `phone` VARCHAR(20) NULL DEFAULT NULL COMMENT 'Optional: User phone number for contact',
MODIFY COLUMN `facebook_link` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Optional: User Facebook profile or page URL';
