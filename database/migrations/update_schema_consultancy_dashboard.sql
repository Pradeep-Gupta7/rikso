-- =======================================================
-- Rikso Consultancy Dashboard Schema Updates
-- =======================================================

USE `rikso_db`;

-- Evolve consultancies profile info columns if not exist
ALTER TABLE `consultancies`
  ADD COLUMN `pan_number` VARCHAR(100) DEFAULT NULL AFTER `gst_number`,
  ADD COLUMN `bank_name` VARCHAR(255) DEFAULT NULL AFTER `pan_number`,
  ADD COLUMN `account_no` VARCHAR(100) DEFAULT NULL AFTER `bank_name`,
  ADD COLUMN `ifsc_code` VARCHAR(100) DEFAULT NULL AFTER `account_no`,
  ADD COLUMN `branding_color` VARCHAR(50) DEFAULT '#6c5ce7' AFTER `ifsc_code`;

-- Create crm_leads table
CREATE TABLE IF NOT EXISTS `crm_leads` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `consultancy_id` INT NOT NULL,
  `company_name` VARCHAR(255) NOT NULL,
  `contact_name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('Lead', 'Contacted', 'Demo', 'Proposal', 'Negotiation', 'Won', 'Lost') NOT NULL DEFAULT 'Lead',
  `lead_value` DECIMAL(10,2) DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`consultancy_id`) REFERENCES `consultancies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create crm_followups table
CREATE TABLE IF NOT EXISTS `crm_followups` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `lead_id` INT NOT NULL,
  `type` ENUM('Call', 'Email', 'Meeting', 'Task') NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `scheduled_at` TIMESTAMP NOT NULL,
  `completed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`lead_id`) REFERENCES `crm_leads`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create recruiter_tasks table
CREATE TABLE IF NOT EXISTS `recruiter_tasks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `consultancy_id` INT NOT NULL,
  `assigned_to` INT NOT NULL, -- user_id (recruiter)
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `priority` ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
  `status` ENUM('Pending', 'In Progress', 'Completed') DEFAULT 'Pending',
  `due_date` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`consultancy_id`) REFERENCES `consultancies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create consultancy_documents table
CREATE TABLE IF NOT EXISTS `consultancy_documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `consultancy_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `doc_type` VARCHAR(100) NOT NULL, -- Contract, Agreement, Offer Letter, Compliance, Resume
  `file_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`consultancy_id`) REFERENCES `consultancies`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
