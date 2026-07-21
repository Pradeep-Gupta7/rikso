-- =======================================================
-- Rikso Global Candidate Management Module Migration
-- =======================================================

-- 1. Add missing columns to candidates table
ALTER TABLE `candidates`
  ADD COLUMN IF NOT EXISTS `phone` VARCHAR(20) DEFAULT NULL AFTER `user_id`,
  ADD COLUMN IF NOT EXISTS `location` VARCHAR(255) DEFAULT NULL AFTER `phone`,
  ADD COLUMN IF NOT EXISTS `current_company` VARCHAR(255) DEFAULT NULL AFTER `location`,
  ADD COLUMN IF NOT EXISTS `linkedin_url` VARCHAR(255) DEFAULT NULL AFTER `current_company`,
  ADD COLUMN IF NOT EXISTS `source` VARCHAR(100) DEFAULT "Direct" AFTER `linkedin_url`,
  ADD COLUMN IF NOT EXISTS `status` ENUM("active","placed","blacklisted","inactive") NOT NULL DEFAULT "active" AFTER `source`,
  ADD COLUMN IF NOT EXISTS `company_id` INT DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `consultancy_id` INT DEFAULT NULL AFTER `company_id`,
  ADD COLUMN IF NOT EXISTS `ats_stage_id` INT DEFAULT NULL AFTER `consultancy_id`,
  ADD COLUMN IF NOT EXISTS `assigned_recruiter_id` INT DEFAULT NULL AFTER `ats_stage_id`;

-- 2. Candidate Timeline
CREATE TABLE IF NOT EXISTS `candidate_timeline` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `candidate_id` INT NOT NULL,
  `user_id` INT DEFAULT NULL,
  `event_type` ENUM("created","updated","note_added","stage_moved","resume_uploaded","assigned","interview_scheduled","offer_made","placed","status_changed","favorited","exported","document_uploaded") NOT NULL DEFAULT "updated",
  `event_label` VARCHAR(255) DEFAULT NULL,
  `event_data` JSON DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_cand_timeline` (`candidate_id`),
  FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Candidate Notes
CREATE TABLE IF NOT EXISTS `candidate_notes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `candidate_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `note_type` ENUM("general","interview","offer","reference","warning","internal") NOT NULL DEFAULT "general",
  `note_text` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_cand_notes` (`candidate_id`),
  FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Candidate Assignments
CREATE TABLE IF NOT EXISTS `candidate_assignments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `candidate_id` INT NOT NULL,
  `recruiter_id` INT DEFAULT NULL,
  `company_id` INT DEFAULT NULL,
  `consultancy_id` INT DEFAULT NULL,
  `vendor_id` INT DEFAULT NULL,
  `assigned_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ca_candidate` (`candidate_id`),
  INDEX `idx_ca_recruiter` (`recruiter_id`),
  UNIQUE KEY `uq_cand_recruiter` (`candidate_id`, `recruiter_id`),
  FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`recruiter_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Candidate Documents
CREATE TABLE IF NOT EXISTS `candidate_documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `candidate_id` INT NOT NULL,
  `uploaded_by` INT DEFAULT NULL,
  `doc_type` ENUM("resume","id_proof","offer_letter","experience_cert","other") NOT NULL DEFAULT "resume",
  `file_path` VARCHAR(255) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_size` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_cd_candidate` (`candidate_id`),
  FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
