-- Migration: Add Age Classification Fields to Volunteers Table
-- For Individual volunteers: birthdate/age field
-- For Organization volunteers: age group distribution fields

USE virsprout_v2_db;

-- Add age field for individual volunteers
ALTER TABLE volunteers ADD COLUMN age INT NULL AFTER organization_type;

-- Add birthdate for individual volunteers (optional, for accurate age calculation)
ALTER TABLE volunteers ADD COLUMN birthdate DATE NULL AFTER age;

-- Add age group distribution fields for organizations
-- These allow organizations to specify how many members fall into each age bracket
ALTER TABLE volunteers ADD COLUMN age_children INT DEFAULT 0 COMMENT 'Members aged 0-17' AFTER birthdate;
ALTER TABLE volunteers ADD COLUMN age_young_adults INT DEFAULT 0 COMMENT 'Members aged 18-25' AFTER age_children;
ALTER TABLE volunteers ADD COLUMN age_adults INT DEFAULT 0 COMMENT 'Members aged 26-40' AFTER age_young_adults;
ALTER TABLE volunteers ADD COLUMN age_middle INT DEFAULT 0 COMMENT 'Members aged 41-59' AFTER age_adults;
ALTER TABLE volunteers ADD COLUMN age_seniors INT DEFAULT 0 COMMENT 'Members aged 60+' AFTER age_middle;

-- Verify the changes
DESCRIBE volunteers;
