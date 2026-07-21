-- =======================================================
-- Rikso Database Schema
-- Standard SQL format for MySQL/MariaDB database setup
-- =======================================================

-- Create Database if not exists
CREATE DATABASE IF NOT EXISTS `rikso_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rikso_db`;

-- -------------------------------------------------------
-- 1. Table: users
-- Holds authentication & role details for all types of users
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('candidate', 'employer', 'recruiter', 'vendor', 'admin') NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 2. Table: companies
-- Holds profile details for employer & vendor companies
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `companies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `company_name` VARCHAR(255) NOT NULL,
  `website` VARCHAR(255) DEFAULT NULL,
  `company_size` VARCHAR(100) DEFAULT NULL,
  `industry` VARCHAR(100) DEFAULT NULL,
  `is_verified` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 3. Table: jobs
-- Holds parameters from the 5-step job creation wizard
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employer_id` INT DEFAULT NULL,
  `role_type` VARCHAR(100) DEFAULT 'Company/Business', -- Company/Business vs Consultancy
  `company_name` VARCHAR(255) NOT NULL,
  `hiring_for_company` VARCHAR(255) DEFAULT NULL,
  `hide_company` TINYINT(1) DEFAULT 0,
  `job_title` VARCHAR(255) NOT NULL,
  
  -- Experience & Compensation
  `min_experience` INT DEFAULT NULL,
  `max_experience` INT DEFAULT NULL,
  `freshers_allowed` TINYINT(1) DEFAULT 0,
  `min_salary` INT DEFAULT NULL,
  `max_salary` INT DEFAULT NULL,
  `perks` TEXT DEFAULT NULL, -- Comma-separated or JSON list of selected perks

  -- Candidate preferences
  `department` VARCHAR(255) DEFAULT NULL,
  `job_role` VARCHAR(255) DEFAULT NULL,
  `job_locations` TEXT DEFAULT NULL, -- Comma-separated list or JSON array of locations
  `qualification` VARCHAR(255) DEFAULT NULL,
  `degrees` TEXT DEFAULT NULL, -- JSON array of allowed degrees
  `gender_preference` VARCHAR(100) DEFAULT 'Any',
  `skills` TEXT DEFAULT NULL, -- Comma-separated or JSON list of skills
  `candidate_industries` TEXT DEFAULT NULL, -- Comma-separated or JSON list
  `languages` TEXT DEFAULT NULL, -- Comma-separated or JSON list

  -- Screening
  `screening_questions` TEXT DEFAULT NULL, -- JSON array of questions and choice options

  -- Job description & details
  `job_description` TEXT DEFAULT NULL,
  `about_company` TEXT DEFAULT NULL,

  -- Communication preferences
  `allow_direct_calls` TINYINT(1) DEFAULT 1,
  `recruiter_name` VARCHAR(255) DEFAULT NULL,
  `recruiter_phone` VARCHAR(20) DEFAULT NULL,
  `call_time_from` VARCHAR(50) DEFAULT NULL,
  `call_time_to` VARCHAR(50) DEFAULT NULL,
  `call_days` VARCHAR(255) DEFAULT NULL,

  `status` VARCHAR(50) DEFAULT 'active', -- active, closed, draft
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`employer_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 4. Table: candidates
-- Holds resume details and preferences for candidate profiles
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `candidates` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `skills` TEXT DEFAULT NULL,
  `education` TEXT DEFAULT NULL,
  `experience` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 5. Table: contact_messages
-- Stores submissions from contact.php
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
