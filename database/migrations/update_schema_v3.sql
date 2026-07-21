-- =======================================================
-- Rikso Phase 3.6 Schema Update
-- Adding missing columns to support Dijit-like 'Add Company' form parameters
-- =======================================================

ALTER TABLE `companies`
  ADD COLUMN `address` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `email` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `phone` VARCHAR(50) DEFAULT NULL,
  ADD COLUMN `location` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `company_description` TEXT DEFAULT NULL,
  ADD COLUMN `recruiter_description` TEXT DEFAULT NULL,
  ADD COLUMN `logo_path` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `gst_no` VARCHAR(100) DEFAULT NULL,
  ADD COLUMN `gst_certificate_path` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `assigned_manager_id` INT DEFAULT NULL,
  ADD COLUMN `assigned_recruiter_id` INT DEFAULT NULL,
  ADD COLUMN `status` VARCHAR(50) DEFAULT 'Inactive',
  ADD COLUMN `payment_type` VARCHAR(50) DEFAULT 'Percentage',
  ADD COLUMN `payout_rate` DECIMAL(10,2) DEFAULT 0.00,
  ADD COLUMN `payment_cycle` VARCHAR(50) DEFAULT '30 Days',
  ADD CONSTRAINT `fk_companies_assigned_manager` FOREIGN KEY (`assigned_manager_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_companies_assigned_recruiter` FOREIGN KEY (`assigned_recruiter_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;
