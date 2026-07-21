<?php
/**
 * Rikso — Candidate Management Module Migration Runner
 * Safely adds new tables and columns for Global Candidate Management.
 * This script is idempotent — safe to run multiple times.
 */
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: text/plain; charset=utf-8');

echo "========================================================\n";
echo " Rikso Global Candidate Management Migration\n";
echo "========================================================\n\n";

if (!$conn) {
    echo "CRITICAL: Database connection is offline.\n";
    exit(1);
}

$executed = 0;
$failed   = 0;

function safeExec($conn, $label, $sql) {
    global $executed, $failed;
    echo "Running: $label ... ";
    try {
        $conn->exec($sql);
        $executed++;
        echo "OK\n";
    } catch (\PDOException $e) {
        // Ignore duplicate column/table errors (1060, 1061, 1068, 1050)
        $code = $e->errorInfo[1] ?? 0;
        if (in_array($code, [1060, 1061, 1068, 1050])) {
            echo "SKIPPED (already exists)\n";
        } else {
            $failed++;
            echo "FAILED: " . $e->getMessage() . "\n";
        }
    }
}

// ── Step 1: New columns on candidates ───────────────────────────────────────
$alterCols = [
    'phone'                => "ALTER TABLE `candidates` ADD COLUMN `phone` VARCHAR(20) DEFAULT NULL AFTER `user_id`",
    'location'             => "ALTER TABLE `candidates` ADD COLUMN `location` VARCHAR(255) DEFAULT NULL",
    'current_company'      => "ALTER TABLE `candidates` ADD COLUMN `current_company` VARCHAR(255) DEFAULT NULL",
    'linkedin_url'         => "ALTER TABLE `candidates` ADD COLUMN `linkedin_url` VARCHAR(255) DEFAULT NULL",
    'source'               => "ALTER TABLE `candidates` ADD COLUMN `source` VARCHAR(100) DEFAULT 'Direct'",
    'status'               => "ALTER TABLE `candidates` ADD COLUMN `status` ENUM('active','placed','blacklisted','inactive') NOT NULL DEFAULT 'active'",
    'company_id'           => "ALTER TABLE `candidates` ADD COLUMN `company_id` INT DEFAULT NULL",
    'consultancy_id'       => "ALTER TABLE `candidates` ADD COLUMN `consultancy_id` INT DEFAULT NULL",
    'ats_stage_id'         => "ALTER TABLE `candidates` ADD COLUMN `ats_stage_id` INT DEFAULT NULL",
    'assigned_recruiter_id'=> "ALTER TABLE `candidates` ADD COLUMN `assigned_recruiter_id` INT DEFAULT NULL",
    // These may already exist from older migrations — safe to skip
    'availability'         => "ALTER TABLE `candidates` ADD COLUMN `availability` VARCHAR(100) DEFAULT NULL",
    'notice_period'        => "ALTER TABLE `candidates` ADD COLUMN `notice_period` VARCHAR(100) DEFAULT NULL",
    'current_ctc'          => "ALTER TABLE `candidates` ADD COLUMN `current_ctc` DECIMAL(15,2) DEFAULT NULL",
    'expected_ctc'         => "ALTER TABLE `candidates` ADD COLUMN `expected_ctc` DECIMAL(15,2) DEFAULT NULL",
    'candidate_notes_col'  => "ALTER TABLE `candidates` ADD COLUMN `candidate_notes` TEXT DEFAULT NULL",
    'tags'                 => "ALTER TABLE `candidates` ADD COLUMN `tags` VARCHAR(255) DEFAULT NULL",
    'is_favorite'          => "ALTER TABLE `candidates` ADD COLUMN `is_favorite` TINYINT(1) DEFAULT 0",
];

foreach ($alterCols as $col => $sql) {
    safeExec($conn, "Add column `$col`", $sql);
}

// ── Step 2: candidate_timeline table ────────────────────────────────────────
safeExec($conn, "Create candidate_timeline", "
CREATE TABLE IF NOT EXISTS `candidate_timeline` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `candidate_id` INT NOT NULL,
  `user_id` INT DEFAULT NULL,
  `event_type` ENUM(
    'created','updated','note_added','stage_moved','resume_uploaded',
    'assigned','interview_scheduled','offer_made','placed','status_changed',
    'favorited','exported','document_uploaded'
  ) NOT NULL DEFAULT 'updated',
  `event_label` VARCHAR(255) DEFAULT NULL,
  `event_data` JSON DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_cand_timeline` (`candidate_id`),
  FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// ── Step 3: candidate_notes table ───────────────────────────────────────────
safeExec($conn, "Create candidate_notes", "
CREATE TABLE IF NOT EXISTS `candidate_notes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `candidate_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `note_type` ENUM('general','interview','offer','reference','warning','internal') NOT NULL DEFAULT 'general',
  `note_text` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_cand_notes` (`candidate_id`),
  FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// ── Step 4: candidate_assignments table ─────────────────────────────────────
safeExec($conn, "Create candidate_assignments", "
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// ── Step 5: candidate_documents table ───────────────────────────────────────
safeExec($conn, "Create candidate_documents", "
CREATE TABLE IF NOT EXISTS `candidate_documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `candidate_id` INT NOT NULL,
  `uploaded_by` INT DEFAULT NULL,
  `doc_type` ENUM('resume','id_proof','offer_letter','experience_cert','other') NOT NULL DEFAULT 'resume',
  `file_path` VARCHAR(255) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_size` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_cd_candidate` (`candidate_id`),
  FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

echo "\n========================================================\n";
echo " Migration Complete. Success: $executed | Failed: $failed\n";
echo "========================================================\n";
exit($failed > 0 ? 1 : 0);
