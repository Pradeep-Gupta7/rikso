<?php
/**
 * Rikso — Manager Dashboard Database Migration
 * Creates manager_targets table and adds missing indexes/columns safely.
 */

require_once __DIR__ . '/../includes/db.php';

if (!$conn) {
    die("Database connection failed: " . $db_connection_error . "\n");
}

header('Content-Type: text/plain; charset=utf-8');
echo "=================================================\n";
echo " Rikso Manager Dashboard Migration\n";
echo "=================================================\n\n";

$errors = [];

// ── Helper ──────────────────────────────────────────────────────────────────
function safeExec(PDO $conn, string $sql, string $label): void {
    global $errors;
    try {
        $conn->exec($sql);
        echo "[OK] $label\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false ||
            strpos($e->getMessage(), 'already exists') !== false) {
            echo "[SKIP] $label (already exists)\n";
        } else {
            echo "[WARN] $label -> " . $e->getMessage() . "\n";
            $errors[] = $label . ': ' . $e->getMessage();
        }
    }
}

// ── 1. Add recruiter_status to users table if not present ────────────────────
safeExec($conn,
    "ALTER TABLE `users` ADD COLUMN `recruiter_status` ENUM('active','suspended') DEFAULT 'active' AFTER `role`",
    "Add users.recruiter_status column"
);

// ── 2. Add last_login to users ───────────────────────────────────────────────
safeExec($conn,
    "ALTER TABLE `users` ADD COLUMN `last_login` DATETIME DEFAULT NULL AFTER `recruiter_status`",
    "Add users.last_login column"
);

// ── 3. Index on jobs.status and jobs.employer_id ─────────────────────────────
safeExec($conn,
    "ALTER TABLE `jobs` ADD INDEX `idx_jobs_status` (`status`)",
    "Add index jobs.status"
);
safeExec($conn,
    "ALTER TABLE `jobs` ADD INDEX `idx_jobs_employer_id` (`employer_id`)",
    "Add index jobs.employer_id"
);

// ── 4. Index on interviews.interview_date ───────────────────────────────────
safeExec($conn,
    "ALTER TABLE `interviews` ADD INDEX `idx_interviews_date` (`interview_date`)",
    "Add index interviews.interview_date"
);

// ── 5. Index on job_applications.created_at ─────────────────────────────────
safeExec($conn,
    "ALTER TABLE `job_applications` ADD INDEX `idx_apps_created_at` (`created_at`)",
    "Add index job_applications.created_at"
);

// ── 6. Index on offers.status ────────────────────────────────────────────────
safeExec($conn,
    "ALTER TABLE `offers` ADD INDEX `idx_offers_status` (`status`)",
    "Add index offers.status"
);

// ── 7. Create manager_targets table ─────────────────────────────────────────
safeExec($conn, "
CREATE TABLE IF NOT EXISTS `manager_targets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `manager_id` INT NOT NULL,
    `company_id` INT DEFAULT NULL,
    `period` ENUM('monthly','quarterly','yearly') NOT NULL DEFAULT 'monthly',
    `period_label` VARCHAR(20) NOT NULL DEFAULT '',
    `kpi` VARCHAR(100) NOT NULL,
    `target_value` INT NOT NULL DEFAULT 0,
    `achieved_value` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_targets_manager` (`manager_id`),
    INDEX `idx_targets_period` (`period`, `period_label`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Create manager_targets table");

// ── 8. Add recruiter_id to job_applications if missing ───────────────────────
safeExec($conn,
    "ALTER TABLE `job_applications` ADD COLUMN `recruiter_id` INT DEFAULT NULL AFTER `candidate_id`",
    "Add job_applications.recruiter_id column"
);

echo "\n=================================================\n";
if (empty($errors)) {
    echo " Migration completed successfully.\n";
} else {
    echo " Migration completed with warnings:\n";
    foreach ($errors as $err) echo "  - $err\n";
}
echo "=================================================\n";
