-- =======================================================
-- Rikso Phase 4 Company Management Schema Update
-- Adding missing columns to companies, indexing, and optimization
-- =======================================================

-- 1. Add credit columns to companies table for granular tracking
ALTER TABLE `companies`
  ADD COLUMN `resume_credits` INT DEFAULT 0 AFTER `credits`,
  ADD COLUMN `job_credits` INT DEFAULT 0 AFTER `resume_credits`,
  ADD COLUMN `unlock_credits` INT DEFAULT 0 AFTER `job_credits`,
  ADD COLUMN `seats_purchased` INT DEFAULT 1 AFTER `unlock_credits`;

-- 2. Index fields frequently used in listing search and filters
ALTER TABLE `companies` ADD INDEX `idx_companies_status` (`status`);
ALTER TABLE `companies` ADD INDEX `idx_companies_email` (`email`);
