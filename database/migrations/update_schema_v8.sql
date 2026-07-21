-- =======================================================
-- Rikso Schema Update (v8) — Recruiter Vendor Module
-- Extends vendor_job_assignments with recruiter fields
-- Creates vendor_messages for recruiter–vendor comms
-- =======================================================

-- 1. Extend vendor_job_assignments with recruiter assignment fields
ALTER TABLE `vendor_job_assignments`
  ADD COLUMN IF NOT EXISTS `assigned_by` INT DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `deadline` DATE DEFAULT NULL AFTER `assigned_by`,
  ADD COLUMN IF NOT EXISTS `candidate_limit` INT DEFAULT 10 AFTER `deadline`,
  ADD COLUMN IF NOT EXISTS `assignment_notes` TEXT DEFAULT NULL AFTER `candidate_limit`;

-- 2. Add FK for assigned_by (safe – skip if already exists)
ALTER TABLE `vendor_job_assignments`
  ADD CONSTRAINT `fk_vja_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- 3. vendor_messages: recruiter–vendor communication history
CREATE TABLE IF NOT EXISTS `vendor_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `vendor_id` INT NOT NULL,
  `sender_id` INT NOT NULL,
  `recipient_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `message_type` ENUM('general','job_update','feedback','interview_details','rejection') NOT NULL DEFAULT 'general',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`recipient_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_vm_vendor` (`vendor_id`),
  INDEX `idx_vm_recipient` (`recipient_id`),
  INDEX `idx_vm_sender` (`sender_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Extend recruiter_profiles with missing profile columns
ALTER TABLE `recruiter_profiles`
  ADD COLUMN IF NOT EXISTS `phone` VARCHAR(50) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `specialization` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `experience_years` VARCHAR(50) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `location` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `bio` TEXT DEFAULT NULL;
