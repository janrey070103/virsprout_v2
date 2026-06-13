-- Add age and classification fields for individual volunteers
-- Classification: Profession/Role description (e.g., doctor, carpenter, farmer)

ALTER TABLE volunteers ADD COLUMN individual_age INT NULL COMMENT 'Age of individual volunteer' AFTER organization_type;
ALTER TABLE volunteers ADD COLUMN classification VARCHAR(100) NULL COMMENT 'Profession/Role of individual volunteer (e.g., doctor, carpenter)' AFTER individual_age;

-- Add index for classification-based DSS queries
CREATE INDEX idx_volunteer_classification ON volunteers(classification);
CREATE INDEX idx_volunteer_individual_age ON volunteers(individual_age);
