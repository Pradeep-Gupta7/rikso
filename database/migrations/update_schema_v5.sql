-- =======================================================
-- Rikso Phase 5 Consultancy Management Schema Update
-- Adding agency details, compliance, and subscription tracking
-- =======================================================

-- 1. Evolve consultancies table
ALTER TABLE `consultancies` 
  ADD COLUMN `owner_name` VARCHAR(255) DEFAULT NULL AFTER `name`,
  ADD COLUMN `email` VARCHAR(255) DEFAULT NULL AFTER `owner_name`,
  ADD COLUMN `mobile` VARCHAR(50) DEFAULT NULL AFTER `email`,
  ADD COLUMN `address` VARCHAR(255) DEFAULT NULL AFTER `mobile`,
  ADD COLUMN `gst_number` VARCHAR(100) DEFAULT NULL AFTER `address`,
  ADD COLUMN `logo_path` VARCHAR(255) DEFAULT NULL AFTER `gst_number`,
  ADD COLUMN `status` ENUM('Active', 'Suspended') NOT NULL DEFAULT 'Active' AFTER `logo_path`,
  ADD COLUMN `credits` INT DEFAULT 0 AFTER `status`,
  ADD COLUMN `resume_credits` INT DEFAULT 0 AFTER `credits`,
  ADD COLUMN `job_credits` INT DEFAULT 0 AFTER `resume_credits`,
  ADD COLUMN `unlock_credits` INT DEFAULT 0 AFTER `job_credits`,
  ADD COLUMN `seats_purchased` INT DEFAULT 1 AFTER `unlock_credits`,
  ADD COLUMN `payment_type` VARCHAR(50) DEFAULT 'Percentage' AFTER `seats_purchased`,
  ADD COLUMN `payout_rate` DECIMAL(10,2) DEFAULT 0.00 AFTER `payment_type`,
  ADD COLUMN `payment_cycle` VARCHAR(50) DEFAULT '30 Days' AFTER `payout_rate`,
  ADD COLUMN `assigned_manager_id` INT DEFAULT NULL AFTER `payment_cycle`,
  ADD COLUMN `assigned_recruiter_id` INT DEFAULT NULL AFTER `assigned_manager_id`,
  ADD CONSTRAINT `fk_consultancies_assigned_manager` FOREIGN KEY (`assigned_manager_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_consultancies_assigned_recruiter` FOREIGN KEY (`assigned_recruiter_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- 2. Modify subscriptions table to support consultancies
ALTER TABLE `subscriptions` MODIFY COLUMN `company_id` INT DEFAULT NULL;
ALTER TABLE `subscriptions` 
  ADD COLUMN `consultancy_id` INT DEFAULT NULL AFTER `company_id`,
  ADD CONSTRAINT `fk_subscriptions_consultancy` FOREIGN KEY (`consultancy_id`) REFERENCES `consultancies`(`id`) ON DELETE CASCADE;

-- 3. Modify invoices table to support consultancies
ALTER TABLE `invoices` MODIFY COLUMN `company_id` INT DEFAULT NULL;
ALTER TABLE `invoices` 
  ADD COLUMN `consultancy_id` INT DEFAULT NULL AFTER `company_id`,
  ADD CONSTRAINT `fk_invoices_consultancy` FOREIGN KEY (`consultancy_id`) REFERENCES `consultancies`(`id`) ON DELETE CASCADE;

-- 4. Evolve consultancy_clients table
ALTER TABLE `consultancy_clients` MODIFY COLUMN `client_name` VARCHAR(255) DEFAULT NULL;
ALTER TABLE `consultancy_clients` 
  ADD COLUMN `company_id` INT DEFAULT NULL AFTER `consultancy_id`,
  ADD COLUMN `contract_status` VARCHAR(50) DEFAULT 'Active' AFTER `contact_email`,
  ADD CONSTRAINT `fk_consultancy_clients_company` FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE;
