<?php
/**
 * Run Consultancy Dashboard migration
 */
require_once __DIR__ . '/../includes/db.php';

if (!$conn) {
    echo "DB Connection offline\n";
    exit(1);
}

try {
    $sql = file_get_contents(__DIR__ . '/migrations/update_schema_consultancy_dashboard.sql');
    $conn->exec($sql);
    echo "Consultancy Dashboard Database Schema Migrations Completed Successfully.\n";
} catch (\Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
