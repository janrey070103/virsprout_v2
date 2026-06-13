-- Add expiry_date column to donations table for perishable items
-- This supports the Sorting Management DSS (Decision Support System)

ALTER TABLE `donations` 
ADD COLUMN `expiry_date` DATE NULL DEFAULT NULL AFTER `preferred_date`;

-- Add index for efficient querying of expiry dates
ALTER TABLE `donations` 
ADD INDEX `idx_expiry_date` (`expiry_date`);

-- Comment: Categories that support expiry dates:
-- - Food (Foods & Beverages)
-- - Hygiene Kits  
-- - Medicine (Medicine & Medical Supplies)
