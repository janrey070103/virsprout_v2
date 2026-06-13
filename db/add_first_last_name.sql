-- Migration: Add first_name and last_name columns to users table
-- This supports the separate storage of first and last name while maintaining backward compatibility

-- Add first_name column
ALTER TABLE `users` 
ADD COLUMN `first_name` VARCHAR(100) NULL DEFAULT NULL AFTER `name`;

-- Add last_name column  
ALTER TABLE `users` 
ADD COLUMN `last_name` VARCHAR(100) NULL DEFAULT NULL AFTER `first_name`;

-- Migrate existing data: Parse the 'name' column into first_name and last_name
-- Format expected: "First Last" or "First Middle Last"
-- First word becomes first_name, remaining words become last_name
UPDATE `users` 
SET 
    first_name = SUBSTRING_INDEX(name, ' ', 1),
    last_name = CASE 
        WHEN LOCATE(' ', name) > 0 THEN TRIM(SUBSTRING(name, LOCATE(' ', name) + 1))
        ELSE NULL
    END
WHERE name IS NOT NULL AND name != '';

-- Add index for faster searching by name components
ALTER TABLE `users` 
ADD INDEX `idx_first_name` (`first_name`),
ADD INDEX `idx_last_name` (`last_name`);

-- Note: The 'name' column is kept for backward compatibility
-- It will be updated along with first_name and last_name on profile updates
