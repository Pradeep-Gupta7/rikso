-- =======================================================
-- Rikso Recruitment Refactoring Schema Update (v6)
-- Adding recruiter assignment mapping, placements table, and default ATS workflow
-- =======================================================

-- 1. Create job_recruiters mapping table if not exists
CREATE TABLE IF NOT EXISTS `job_recruiters` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `type` ENUM('primary', 'secondary') NOT NULL DEFAULT 'secondary',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `uq_job_recruiter` (`job_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Create placements table if not exists
CREATE TABLE IF NOT EXISTS `placements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL UNIQUE,
  `joining_date` DATE NOT NULL,
  `candidate_status` ENUM('Joined', 'Not Joined', 'Retained', 'Exited') NOT NULL DEFAULT 'Joined',
  `retention_status` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `job_applications`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Seed default ats_workflows and ats_stages if empty
INSERT IGNORE INTO `ats_workflows` (`id`, `name`, `description`) VALUES (1, 'Default Pipeline', 'Standard recruitment workflow stages');

INSERT IGNORE INTO `ats_stages` (`id`, `workflow_id`, `stage_name`, `sort_order`) VALUES
(1, 1, 'Applied', 10),
(2, 1, 'Screening', 20),
(3, 1, 'Shortlisted', 30),
(4, 1, 'Interview Round 1', 40),
(5, 1, 'Interview Round 2', 50),
(6, 1, 'Offer', 60),
(7, 1, 'Joined', 70);
