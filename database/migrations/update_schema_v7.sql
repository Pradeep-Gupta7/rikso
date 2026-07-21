-- =======================================================
-- Rikso Schema Update (v7) — Applications Management Extension
-- =======================================================

-- 1. Alter job_applications to support candidate priority, sources, archiving, tags, and notes
ALTER TABLE `job_applications` 
  ADD COLUMN `source` VARCHAR(100) DEFAULT 'Direct',
  ADD COLUMN `priority` ENUM('High', 'Medium', 'Low') DEFAULT 'Medium',
  ADD COLUMN `is_archived` TINYINT(1) DEFAULT 0,
  ADD COLUMN `tags` VARCHAR(255) DEFAULT '',
  ADD COLUMN `notes` TEXT DEFAULT NULL;

-- 2. Modify enum values in offers status
ALTER TABLE `offers` 
  MODIFY COLUMN `status` ENUM('draft', 'sent', 'accepted', 'declined', 'expired', 'withdrawn') NOT NULL DEFAULT 'draft';

-- 3. Alter interviews to support feedback approval status
ALTER TABLE `interviews` 
  ADD COLUMN `feedback_approved` TINYINT(1) DEFAULT 0;

-- 4. Alter placements to support background check and documentation status
ALTER TABLE `placements`
  ADD COLUMN `bgv_status` VARCHAR(100) DEFAULT 'Pending',
  ADD COLUMN `documentation_status` VARCHAR(100) DEFAULT 'Pending';
