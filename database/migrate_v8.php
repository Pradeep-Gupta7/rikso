<?php
/**
 * Rikso — Database Migration Runner V8
 * Executes update_schema_v8.sql:
 *   - Extends vendor_job_assignments with recruiter columns
 *   - Creates vendor_messages table
 */

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/plain; charset=utf-8');

echo "========================================================\n";
echo " Rikso Database Schema Migration Runner V8\n";
echo "========================================================\n\n";

if (!$conn) {
    echo "CRITICAL: Database connection is offline.\n";
    exit(1);
}

$migrationFile = __DIR__ . '/migrations/update_schema_v8.sql';
if (!file_exists($migrationFile)) {
    echo "ERROR: Migration file update_schema_v8.sql not found.\n";
    exit(1);
}

echo "Reading schema SQL update file...\n";
$sqlContent = file_get_contents($migrationFile);

// Split on semicolons, skip blanks and pure-comment lines
$rawStatements = explode(';', $sqlContent);
$statements = array_filter(array_map('trim', $rawStatements), function ($stmt) {
    if (empty($stmt)) return false;
    // Skip lines that are only comments
    $lines = array_filter(explode("\n", $stmt), fn($l) => !preg_match('/^\s*(--|#|$)/', $l));
    return !empty($lines);
});

echo "Found " . count($statements) . " SQL statements to execute.\n";
echo "Executing statements sequentially...\n\n";

$executed = 0;
$failed   = 0;

foreach (array_values($statements) as $index => $stmt) {
    $stmtNum  = $index + 1;
    $firstLine = strtok(trim($stmt), "\n");
    if (strlen($firstLine) > 75) {
        $firstLine = substr($firstLine, 0, 72) . '...';
    }
    echo "[{$stmtNum}/" . count($statements) . "] Executing: {$firstLine}\n";

    try {
        $conn->exec($stmt);
        $executed++;
        echo "   -> SUCCESS\n";
    } catch (\PDOException $e) {
        $failed++;
        $errMsg = $e->getMessage();
        // Warn-only on "duplicate key" or "already exists" — these are idempotent
        if (stripos($errMsg, 'Duplicate') !== false || stripos($errMsg, 'already exists') !== false) {
            echo "   -> SKIPPED (already applied): {$errMsg}\n";
            $failed--;
            $executed++;
        } else {
            echo "   -> FAILED: {$errMsg}\n";
        }
    }
}

echo "\n========================================================\n";
echo " Migration V8 Complete.\n";
echo " Success: {$executed} statements executed.\n";
echo " Failed:  {$failed} statements failed.\n";
echo "========================================================\n";

exit($failed > 0 ? 1 : 0);
?>
