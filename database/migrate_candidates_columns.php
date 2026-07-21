<?php
/**
 * Run Candidates Table schema evolution
 */
require_once __DIR__ . '/../includes/db.php';

if (!$conn) {
    echo "DB Connection offline\n";
    exit(1);
}

try {
    // Add columns to candidates table if they don't exist
    $sql = "
        ALTER TABLE `candidates`
          ADD COLUMN `availability` VARCHAR(100) DEFAULT NULL AFTER `experience`,
          ADD COLUMN `notice_period` VARCHAR(100) DEFAULT NULL AFTER `availability`,
          ADD COLUMN `current_ctc` DECIMAL(15,2) DEFAULT NULL AFTER `notice_period`,
          ADD COLUMN `expected_ctc` DECIMAL(15,2) DEFAULT NULL AFTER `current_ctc`,
          ADD COLUMN `candidate_notes` TEXT DEFAULT NULL AFTER `expected_ctc`,
          ADD COLUMN `tags` VARCHAR(255) DEFAULT NULL AFTER `candidate_notes`,
          ADD COLUMN `is_favorite` TINYINT(1) DEFAULT 0 AFTER `tags`
    ";
    
    $conn->exec($sql);
    echo "Candidates Table Schema Evolution Completed Successfully.\n";
} catch (\Exception $e) {
    // If column already exists or other error, print it
    echo "Migration notes: " . $e->getMessage() . "\n";
}
