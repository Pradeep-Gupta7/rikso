<?php
/**
 * Rikso — Database Migration Runner for User Settings & Support Tables
 * Safely executes update_schema_settings_v2.sql on the database connection.
 */

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: text/plain; charset=utf-8');

echo "========================================================\n";
echo " Rikso Database Schema Migration Runner — Settings v2\n";
echo "========================================================\n\n";

if (!$conn) {
    echo "CRITICAL: Database connection is offline.\n";
    echo "Error Details: " . $db_connection_error . "\n";
    exit(1);
}

$migrationFile = __DIR__ . '/migrations/update_schema_settings_v2.sql';
if (!file_exists($migrationFile)) {
    echo "ERROR: Migration file update_schema_settings_v2.sql not found at:\n";
    echo $migrationFile . "\n";
    exit(1);
}

echo "Reading schema SQL update file...\n";
$sqlContent = file_get_contents($migrationFile);

// Filter comments and parse SQL statements
$statements = array_filter(
    array_map('trim', explode(';', $sqlContent)),
    function($stmt) {
        return !empty($stmt);
    }
);

echo "Found " . count($statements) . " SQL statements to execute.\n";
echo "Executing statements sequentially...\n\n";

$executed = 0;
$failed = 0;

foreach ($statements as $index => $stmt) {
    $stmtNum = $index + 1;
    $firstLine = strtok($stmt, "\n");
    if (strlen($firstLine) > 75) {
        $firstLine = substr($firstLine, 0, 72) . "...";
    }
    
    echo "[$stmtNum/" . count($statements) . "] Executing: " . $firstLine . "\n";
    
    try {
        $conn->exec($stmt);
        $executed++;
        echo "   -> SUCCESS\n";
    } catch (\PDOException $e) {
        $failed++;
        echo "   -> FAILED: " . $e->getMessage() . "\n";
    }
}

echo "\n========================================================\n";
echo " Migration Complete.\n";
echo " Success: $executed statements executed.\n";
echo " Failed:  $failed statements failed.\n";
echo "========================================================\n";

if ($failed > 0) {
    exit(1);
} else {
    exit(0);
}
?>
