-- =======================================================
-- Rikso Phase 8 VMS Schema Update
-- Evolving tables and mapping vendor management settings
-- =======================================================

-- 1. Evolve vendors table
ALTER TABLE `vendors` ADD COLUMN `contact_person` VARCHAR(255) DEFAULT NULL AFTER `agency_name`;
ALTER TABLE `vendors` ADD COLUMN `mobile` VARCHAR(50) DEFAULT NULL AFTER `contact_person`;
ALTER TABLE `vendors` ADD COLUMN `address` VARCHAR(255) DEFAULT NULL AFTER `mobile`;
ALTER TABLE `vendors` ADD COLUMN `gst_number` VARCHAR(100) DEFAULT NULL AFTER `address`;
ALTER TABLE `vendors` ADD COLUMN `pan_number` VARCHAR(100) DEFAULT NULL AFTER `gst_number`;
ALTER TABLE `vendors` ADD COLUMN `rating` DECIMAL(3,2) DEFAULT 5.00 AFTER `status`;

-- To safely update the enum status, we change it to VARCHAR first, update data, then back to ENUM
ALTER TABLE `vendors` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Pending';
UPDATE `vendors` SET `status` = 'Pending' WHERE `status` = 'pending';
UPDATE `vendors` SET `status` = 'Approved' WHERE `status` = 'active';
UPDATE `vendors` SET `status` = 'Suspended' WHERE `status` = 'inactive';
ALTER TABLE `vendors` MODIFY COLUMN `status` ENUM('Pending', 'Approved', 'Rejected', 'Suspended') NOT NULL DEFAULT 'Pending';

-- 2. Evolve vendor_client_mapping table
ALTER TABLE `vendor_client_mapping` MODIFY COLUMN `company_id` INT DEFAULT NULL;
ALTER TABLE `vendor_client_mapping` ADD COLUMN `consultancy_id` INT DEFAULT NULL AFTER `company_id`;
ALTER TABLE `vendor_client_mapping` ADD COLUMN `assignment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER `status`;
ALTER TABLE `vendor_client_mapping` ADD CONSTRAINT `fk_vendor_client_consultancy` FOREIGN KEY (`consultancy_id`) REFERENCES `consultancies`(`id`) ON DELETE CASCADE;

-- 3. Evolve vendor_submissions table
ALTER TABLE `vendor_submissions` ADD COLUMN `candidate_id` INT DEFAULT NULL AFTER `job_id`;
ALTER TABLE `vendor_submissions` ADD COLUMN `recruiter_feedback` TEXT DEFAULT NULL AFTER `current_stage`;
ALTER TABLE `vendor_submissions` ADD COLUMN `submission_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER `created_at`;
ALTER TABLE `vendor_submissions` ADD CONSTRAINT `fk_submissions_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE SET NULL;
ALTER TABLE `vendor_submissions` MODIFY COLUMN `current_stage` ENUM('Submitted', 'Under Review', 'Shortlisted', 'Interview Scheduled', 'Rejected', 'Offered', 'Joined') NOT NULL DEFAULT 'Submitted';

-- 4. Create vendor_job_assignments table
CREATE TABLE IF NOT EXISTS `vendor_job_assignments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `vendor_id` INT NOT NULL,
  `job_id` INT NOT NULL,
  `company_id` INT DEFAULT NULL,
  `priority` ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
  `status` ENUM('Open', 'In Progress', 'Closed') DEFAULT 'Open',
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE SET NULL,
  UNIQUE KEY `uq_vendor_job` (`vendor_id`, `job_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Create vendor_payments table
CREATE TABLE IF NOT EXISTS `vendor_payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_number` VARCHAR(100) NOT NULL UNIQUE,
  `vendor_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `gst_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending', 'Paid', 'Overdue') DEFAULT 'Pending',
  `due_date` DATE NOT NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
